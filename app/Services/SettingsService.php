<?php

namespace App\Services;

class SettingsService
{
    private static ?array $cache = null;

    private const DEFAULTS = [
        'app_name'               => 'TIKETIN',
        'contact_email'          => 'support@tiketin.test',
        'admin_fee'              => 5000,
        'payment_expiry_minutes' => 15,
        'require_approval'       => 0,
    ];

    private static function path(): string
    {
        return WRITEPATH . 'settings.json';
    }

    public static function all(): array
    {
        if (self::$cache === null) {
            $saved = is_file(self::path()) ? (json_decode((string) file_get_contents(self::path()), true) ?: []) : [];
            self::$cache = array_merge(self::DEFAULTS, $saved);
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        return self::all()[$key] ?? $default;
    }

    public static function save(array $values): void
    {
        $merged = array_merge(self::all(), array_intersect_key($values, self::DEFAULTS));
        file_put_contents(self::path(), json_encode($merged, JSON_PRETTY_PRINT));
        self::$cache = $merged;
    }
}
