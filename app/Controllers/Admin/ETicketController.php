<?php

namespace App\Controllers\Admin;

use App\Models\ETicketModel;

class ETicketController extends AdminController
{
    public function index()
    {
        $m = (new ETicketModel())->full();
        $this->scopeOrganizer($m, 'events.organizer_id');
        if ($s = $this->request->getGet('status')) {
            $m->where('e_tickets.status', $s);
        }
        if ($q = trim((string) $this->request->getGet('q'))) {
            $m->groupStart()->like('e_tickets.ticket_code', $q)->orLike('e_tickets.attendee_name', $q)->orLike('bookings.booking_code', $q)->groupEnd();
        }
        return view('admin/etickets', [
            'tickets' => $m->orderBy('e_tickets.id', 'DESC')->paginate(20),
            'pager'   => $m->pager,
        ]);
    }

    /** Batalkan tiket (mis. refund yang disetujui). Tiket yang sudah dipakai tidak bisa dibatalkan. */
    public function cancel(int $id)
    {
        $m = (new ETicketModel())->full();
        $this->scopeOrganizer($m, 'events.organizer_id');
        $t = $m->find($id);
        if (! $t || $t['status'] !== 'Valid') {
            return redirect()->back()->with('error', 'Tiket tidak dapat dibatalkan.');
        }
        (new ETicketModel())->update($id, ['status' => 'Cancelled']);
        log_activity('eticket.cancel', $t['ticket_code']);
        return redirect()->back()->with('success', 'Tiket dibatalkan.');
    }
}
