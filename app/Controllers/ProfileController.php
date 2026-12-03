<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;

class ProfileController extends BaseController
{
    public function index()
    {
        $uid = (int) session()->get('user_id');
        return view('customer/profile', [
            'user' => (new UserModel())->find($uid),
            'logs' => (new ActivityLogModel())->where('user_id', $uid)->orderBy('id', 'DESC')->findAll(10),
        ]);
    }

    public function update()
    {
        $uid = (int) session()->get('user_id');
        if (! $this->validate([
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new UserModel())->update($uid, [
            'name'  => trim($this->request->getPost('name')),
            'phone' => $this->request->getPost('phone'),
        ]);
        session()->set('name', trim($this->request->getPost('name')));
        log_activity('profile.update', 'Profil diperbarui');
        return redirect()->back()->with('success', 'Profil diperbarui.');
    }

    public function password()
    {
        $uid  = (int) session()->get('user_id');
        $user = (new UserModel())->find($uid);
        if (! $this->validate([
            'current_password' => 'required',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini salah.');
        }
        (new UserModel())->update($uid, ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        log_activity('profile.password', 'Password diubah');
        return redirect()->back()->with('success', 'Password berhasil diubah.');
    }
}
