<?php

namespace App\Controllers\Admin;

use App\Models\RoleModel;
use App\Models\UserModel;

class UserController extends AdminController
{
    public function index()
    {
        $m = (new UserModel())->withRole();
        if ($role = $this->request->getGet('role')) {
            $m->where('roles.role_name', $role);
        }
        if ($q = trim((string) $this->request->getGet('q'))) {
            $m->groupStart()->like('users.name', $q)->orLike('users.email', $q)->groupEnd();
        }
        return view('admin/users/index', [
            'users' => $m->orderBy('users.id', 'DESC')->paginate(15),
            'pager' => $m->pager,
            'roles' => (new RoleModel())->findAll(),
        ]);
    }

    public function new()
    {
        return view('admin/users/form', ['user' => null, 'roles' => (new RoleModel())->findAll()]);
    }

    public function create()
    {
        if (! $this->validate([
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'role_id'  => 'required|is_not_unique[roles.id]',
            'password' => 'required|min_length[8]|max_length[72]',
            'phone'    => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $m = new UserModel();
        $m->insert([
            'role_id'  => (int) $this->request->getPost('role_id'),
            'name'     => trim($this->request->getPost('name')),
            'email'    => strtolower(trim($this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
        ]);
        log_activity('user.create', 'Membuat pengguna #' . $m->getInsertID());
        return redirect()->to('/admin/users')->with('success', 'Pengguna dibuat.');
    }

    public function edit(int $id)
    {
        $user = (new UserModel())->find($id);
        if (! $user) {
            return redirect()->to('/admin/users')->with('error', 'Pengguna tidak ditemukan.');
        }
        return view('admin/users/form', ['user' => $user, 'roles' => (new RoleModel())->findAll()]);
    }

    public function update(int $id)
    {
        $m    = new UserModel();
        $user = $m->find($id);
        if (! $user) {
            return redirect()->to('/admin/users')->with('error', 'Pengguna tidak ditemukan.');
        }
        if (! $this->validate([
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => "required|valid_email|is_unique[users.email,id,{$id}]",
            'role_id'  => 'required|is_not_unique[roles.id]',
            'password' => 'permit_empty|min_length[8]|max_length[72]',
            'phone'    => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = [
            'role_id' => (int) $this->request->getPost('role_id'),
            'name'    => trim($this->request->getPost('name')),
            'email'   => strtolower(trim($this->request->getPost('email'))),
            'phone'   => $this->request->getPost('phone'),
            'status'  => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
        ];
        if ($id === $this->uid()) { // jangan kunci diri sendiri
            $data['status'] = 'active';
            $data['role_id'] = $user['role_id'];
        }
        if ($pw = $this->request->getPost('password')) {
            $data['password'] = password_hash((string) $pw, PASSWORD_DEFAULT);
        }
        $m->update($id, $data);
        log_activity('user.update', 'Mengubah pengguna #' . $id);
        return redirect()->to('/admin/users')->with('success', 'Pengguna diperbarui.');
    }

    public function toggle(int $id)
    {
        $m    = new UserModel();
        $user = $m->find($id);
        if (! $user || $id === $this->uid()) {
            return redirect()->back()->with('error', 'Aksi tidak diizinkan.');
        }
        $new = $user['status'] === 'active' ? 'inactive' : 'active';
        $m->update($id, ['status' => $new]);
        log_activity('user.toggle', "Pengguna #{$id} menjadi {$new}");
        return redirect()->back()->with('success', 'Status akun diubah menjadi ' . $new . '.');
    }

    public function delete(int $id)
    {
        if ($id === $this->uid()) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }
        (new UserModel())->delete($id); // soft delete
        log_activity('user.delete', 'Menghapus pengguna #' . $id);
        return redirect()->back()->with('success', 'Pengguna dihapus.');
    }
}
