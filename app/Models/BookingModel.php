<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'buyer_name', 'buyer_email', 'buyer_phone',
        'booking_date', 'subtotal', 'admin_fee', 'discount', 'total_amount', 'status', 'expired_at',
    ];

    public function withEvent(): self
    {
        return $this->select('bookings.*, events.event_name, events.slug AS event_slug, events.event_date, events.organizer_id')
            ->join('events', 'events.id = bookings.event_id');
    }
}
