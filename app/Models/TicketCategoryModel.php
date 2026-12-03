<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table          = 'ticket_categories';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'event_id', 'ticket_name', 'price', 'quota', 'reserved_qty', 'sold_qty',
        'max_per_order', 'sale_start', 'sale_end', 'status',
    ];

    public static function available(array $t): int
    {
        return max(0, (int) $t['quota'] - (int) $t['reserved_qty'] - (int) $t['sold_qty']);
    }

    /** Apakah kategori sedang dijual (status, periode, stok). */
    public static function onSale(array $t): bool
    {
        $now = date('Y-m-d H:i:s');
        return $t['status'] === 'active'
            && self::available($t) > 0
            && (empty($t['sale_start']) || $t['sale_start'] <= $now)
            && (empty($t['sale_end']) || $t['sale_end'] >= $now);
    }
}
