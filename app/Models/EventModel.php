<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'address', 'status',
    ];

    /** Event + nama kategori + harga mulai dari + sisa tiket. */
    public function listing(): self
    {
        return $this->select('events.*, event_categories.category_name,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = "active" AND tc.deleted_at IS NULL) AS min_price,
                (SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.status = "active" AND tc.deleted_at IS NULL) AS available', false)
            ->join('event_categories', 'event_categories.id = events.category_id', 'left');
    }

    public function makeSlug(string $name, ?int $ignoreId = null): string
    {
        helper('text');
        $base = url_title($name, '-', true) ?: 'event';
        $slug = $base;
        $i    = 2;
        while (true) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if (! $q->first()) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
