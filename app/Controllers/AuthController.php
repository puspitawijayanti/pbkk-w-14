<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    public function processLogin()
    {
        $ok = $this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required',
        ]);
        if (! $ok) {
            return redirect()->back()->withInput()->with('error', 'Email dan password wajib diisi dengan benar.');
        }

        // Pembatasan percobaan login sederhana (5x / 60 detik).
        $fails = (int) session()->get('login_fails');
        $until = (int) session()->get('login_block_until');
        if ($until > time()) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . ($until - time()) . ' detik.');
        }

        $user = (new UserModel())->withRole()->where('users.email', strtolower(trim($this->request->getPost('email'))))->first();

        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            $fails++;
            session()->set('login_fails', $fails);
            if ($fails >= 5) {
                session()->set(['login_block_until' => time() + 60, 'login_fails' => 0]);
            }
            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        session()->regenerate(true);
        session()->set([
            'user_id' => (int) $user['id'],
            'name'    => $user['name'],
            'role'    => $user['role_name'],
        ]);
        log_activity('auth.login', 'Login berhasil', (int) $user['id']);

        $to = session()->get('redirect_after_login') ?: site_url('dashboard');
        session()->remove('redirect_after_login');
        return redirect()->to($to)->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    public function register()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/register');
    }

    public function processRegister()
    {
        $ok = $this->validate([
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ], [
            'email' => ['is_unique' => 'Email sudah terdaftar.'],
        ]);
        if (! $ok) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role  = (new RoleModel())->where('role_name', 'customer')->first();
        $users = new UserModel();
        $users->insert([
            'role_id'  => $role['id'],
            'name'     => trim($this->request->getPost('name')),
            'email'    => strtolower(trim($this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        log_activity('auth.register', 'Registrasi akun baru', $users->getInsertID());

        return redirect()->to('/login')->with('success', 'Akun berhasil dibuat. Silakan login.');
    }

    public function logout()
    {
        log_activity('auth.logout', 'Logout');
        session()->destroy();
        return redirect()->to('/')->with('success', 'Anda telah logout.');
    }

    // ------------------------------------------------------------ Lupa & reset password
    public function forgot()
    {
        return view('auth/forgot');
    }

    public function processForgot()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->with('error', 'Masukkan email yang valid.');
        }
        $users = new UserModel();
        $user  = $users->where('email', strtolower(trim($this->request->getPost('email'))))->first();

        $msg = 'Jika email terdaftar, tautan reset password telah dikirim.';
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $users->update($user['id'], [
                'reset_token'   => hash('sha256', $token),
                'reset_expires' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            ]);
            $link = site_url('reset-password/' . $token);
            $sent = false;
            if (filter_var(env('tiketin.sendEmail', false), FILTER_VALIDATE_BOOLEAN)) {
                try {
                    $mail = service('email');
                    $mail->setTo($user['email']);
                    $mail->setSubject('Reset Password TIKETIN');
                    $mail->setMessage("Klik tautan berikut untuk mengatur ulang password (berlaku 1 jam):\n{$link}");
                    $sent = $mail->send(false);
                } catch (\Throwable $e) {
                    log_message('error', 'Email reset gagal: ' . $e->getMessage());
                }
            }
            // Mode development tanpa SMTP: tampilkan tautan agar fitur tetap dapat diuji.
            if (! $sent && ENVIRONMENT === 'development') {
                return redirect()->back()->with('success', $msg)->with('dev_link', $link);
            }
        }
        return redirect()->back()->with('success', $msg);
    }

    public function reset(string $token)
    {
        if (! $this->findByToken($token)) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        return view('auth/reset', ['token' => $token]);
    }

    public function processReset()
    {
        $token = (string) $this->request->getPost('token');
        $user  = $this->findByToken($token);
        if (! $user) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]|max_length[72]', 'password_confirm' => 'required|matches[password]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        (new UserModel())->update($user['id'], [
            'password'      => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);
        log_activity('auth.reset', 'Password direset', (int) $user['id']);
        return redirect()->to('/login')->with('success', 'Password berhasil diubah. Silakan login.');
    }

    private function findByToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return (new UserModel())->where('reset_token', hash('sha256', $token))->where('reset_expires >', date('Y-m-d H:i:s'))->first();
    }
}
