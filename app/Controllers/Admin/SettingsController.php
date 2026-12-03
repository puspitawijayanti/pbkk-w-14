<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Services\SettingsService;

class SettingsController extends AdminController
{
    public function index()
    {
        return view('admin/settings', ['s' => SettingsService::all()]);
    }

    public function save()
    {
        if (! $this->validate([
            'app_name'               => 'required|max_length[60]',
            'contact_email'          => 'required|valid_email',
            'admin_fee'              => 'required|numeric|greater_than_equal_to[0]',
            'payment_expiry_minutes' => 'required|is_natural_no_zero|less_than_equal_to[1440]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        SettingsService::save([
            'app_name'               => trim($this->request->getPost('app_name')),
            'contact_email'          => trim($this->request->getPost('contact_email')),
            'admin_fee'              => (float) $this->request->getPost('admin_fee'),
            'payment_expiry_minutes' => (int) $this->request->getPost('payment_expiry_minutes'),
            'require_approval'       => $this->request->getPost('require_approval') ? 1 : 0,
        ]);
        log_activity('settings.save', 'Konfigurasi diperbarui');
        return redirect()->back()->with('success', 'Konfigurasi disimpan.');
    }

    public function logs()
    {
        $m = (new ActivityLogModel())->select('activity_logs.*, users.name')->join('users', 'users.id = activity_logs.user_id', 'left');
        return view('admin/logs', ['logs' => $m->orderBy('activity_logs.id', 'DESC')->paginate(30), 'pager' => $m->pager]);
    }
}
