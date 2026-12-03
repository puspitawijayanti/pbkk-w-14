<?php

use App\Models\ActivityLogModel;

if (! function_exists('rupiah')) {
    function rupiah($n): string
    {
        return 'Rp' . number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('tgl_id')) {
    function tgl_id(?string $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t     = strtotime($date);
        $out   = date('d', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
        return $withTime ? $out . ', ' . date('H:i', $t) : $out;
    }
}

if (! function_exists('current_user')) {
    function current_user(): ?array
    {
        if (! session()->get('user_id')) {
            return null;
        }
        return [
            'id'   => (int) session()->get('user_id'),
            'name' => session()->get('name'),
            'role' => session()->get('role'),
        ];
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return in_array(session()->get('role'), $roles, true);
    }
}

if (! function_exists('log_activity')) {
    function log_activity(string $activity, ?string $description = null, ?int $userId = null): void
    {
        try {
            (new ActivityLogModel())->insert([
                'user_id'     => $userId ?? session()->get('user_id'),
                'activity'    => $activity,
                'description' => $description,
                'ip_address'  => service('request')->getIPAddress(),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'activity log gagal: ' . $e->getMessage());
        }
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = [
            'Pending' => 'warning', 'Paid' => 'success', 'Expired' => 'secondary', 'Cancelled' => 'danger',
            'Refunded' => 'info', 'Failed' => 'danger', 'Valid' => 'success', 'Used' => 'secondary',
            'draft' => 'secondary', 'pending' => 'warning', 'published' => 'success', 'archived' => 'dark',
            'active' => 'success', 'inactive' => 'secondary', 'Success' => 'success',
        ];
        $c = $map[$status] ?? 'light';
        return '<span class="badge text-bg-' . $c . '">' . esc($status) . '</span>';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): ?string
    {
        return $poster ? base_url('uploads/posters/' . $poster) : null;
    }
}

if (! function_exists('poster_gradient')) {
    function poster_gradient(int $id): string
    {
        $g = [
            'linear-gradient(135deg,#7c3aed,#2563eb)', 'linear-gradient(135deg,#0ea5e9,#123B72)',
            'linear-gradient(135deg,#f59e0b,#ef4444)', 'linear-gradient(135deg,#10b981,#0f766e)',
            'linear-gradient(135deg,#ec4899,#7c3aed)', 'linear-gradient(135deg,#6366f1,#0ea5e9)',
        ];
        return $g[$id % count($g)];
    }
}

if (! function_exists('setting')) {
    /** Konfigurasi aplikasi sederhana (writable/settings.json). */
    function setting(string $key, $default = null)
    {
        return \App\Services\SettingsService::get($key, $default);
    }
}

if (! function_exists('qr_data_uri')) {
    function qr_data_uri(string $data, int $size = 240): string
    {
        return \App\Services\QRCodeService::dataUri($data, $size);
    }
}
