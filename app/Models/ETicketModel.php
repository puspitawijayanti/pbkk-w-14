<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table         = 'e_tickets';
    protected $allowedFields = ['booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email', 'qr_token', 'status', 'issued_at'];

    /** E-ticket lengkap dengan info acara, booking, dan kategori tiket. */
    public function full(): self
    {
        return $this->select('e_tickets.*, ticket_categories.ticket_name, bookings.booking_code, bookings.user_id,
                bookings.status AS booking_status, events.id AS event_id, events.event_name, events.event_date,
                events.start_time, events.end_time, events.venue, events.address, events.organizer_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id');
    }
}
