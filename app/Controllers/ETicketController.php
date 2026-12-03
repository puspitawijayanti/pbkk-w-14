<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Services\TicketService;

class ETicketController extends BaseController
{
    public function index()
    {
        $tickets = (new ETicketModel())->full()
            ->where('bookings.user_id', (int) session()->get('user_id'))
            ->where('bookings.status', 'Paid')
            ->orderBy('events.event_date', 'DESC')->orderBy('e_tickets.id')->findAll();

        return view('customer/tickets', ['tickets' => $tickets]);
    }

    /** PDF satu tiket (ticket_code) atau seluruh tiket satu booking (booking_code). */
    public function pdf(string $code)
    {
        $m = (new ETicketModel())->full()
            ->where('bookings.user_id', (int) session()->get('user_id'))
            ->where('bookings.status', 'Paid');
        $tickets = str_starts_with($code, 'BK-')
            ? $m->where('bookings.booking_code', $code)->findAll()
            : $m->where('e_tickets.ticket_code', $code)->findAll();

        if (! $tickets) {
            return redirect()->to('/customer/tickets')->with('error', 'Tiket tidak ditemukan.');
        }
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $code . '.pdf"')
            ->setBody((new TicketService())->pdf($tickets));
    }

    public function email(string $code)
    {
        $b = (new BookingModel())->where('booking_code', $code)->where('user_id', (int) session()->get('user_id'))->where('status', 'Paid')->first();
        if (! $b) {
            return redirect()->back()->with('error', 'Booking tidak ditemukan.');
        }
        $ok = (new TicketService())->sendEmail((int) $b['id']);
        return redirect()->back()->with($ok ? 'success' : 'error', $ok
            ? 'E-ticket dikirim ke ' . $b['buyer_email'] . '.'
            : 'Pengiriman email belum aktif / gagal. Silakan unduh PDF.');
    }
}
