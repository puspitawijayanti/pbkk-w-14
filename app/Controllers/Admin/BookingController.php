<?php

namespace App\Controllers\Admin;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\BookingService;

class BookingController extends AdminController
{
    public function index()
    {
        (new BookingService())->expirePending();
        $m = (new BookingModel())->withEvent()->select('users.name AS customer')->join('users', 'users.id = bookings.user_id');
        $this->scopeOrganizer($m, 'events.organizer_id');
        if ($s = $this->request->getGet('status')) {
            $m->where('bookings.status', $s);
        }
        if ($q = trim((string) $this->request->getGet('q'))) {
            $m->groupStart()->like('bookings.booking_code', $q)->orLike('bookings.buyer_name', $q)->orLike('events.event_name', $q)->groupEnd();
        }
        return view('admin/bookings', [
            'bookings' => $m->orderBy('bookings.id', 'DESC')->paginate(15),
            'pager'    => $m->pager,
        ]);
    }

    public function show(string $code)
    {
        $m = (new BookingModel())->withEvent()->where('bookings.booking_code', $code);
        $this->scopeOrganizer($m, 'events.organizer_id');
        $booking = $m->first();
        if (! $booking) {
            return redirect()->to('/admin/bookings')->with('error', 'Booking tidak ditemukan.');
        }
        return view('admin/booking_show', [
            'booking'  => $booking,
            'items'    => (new BookingItemModel())->select('booking_items.*, ticket_categories.ticket_name')
                ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
                ->where('booking_id', $booking['id'])->findAll(),
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
        ]);
    }
}
