<?php

namespace App\Controllers\Admin;

use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\PaymentService;

class PaymentController extends AdminController
{
    public function index()
    {
        (new BookingService())->expirePending();
        $m = (new PaymentModel())->select('payments.*, bookings.booking_code, bookings.buyer_name, events.event_name')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id');
        $this->scopeOrganizer($m, 'events.organizer_id');
        if ($s = $this->request->getGet('status')) {
            $m->where('payments.payment_status', $s);
        }
        return view('admin/payments', [
            'payments' => $m->orderBy('payments.id', 'DESC')->paginate(15),
            'pager'    => $m->pager,
        ]);
    }

    /** Konfirmasi manual (opsional) untuk pembayaran Pending, mis. transfer bank. */
    public function confirm(int $id)
    {
        $m = (new PaymentModel())->select('payments.*, events.organizer_id')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id');
        $this->scopeOrganizer($m, 'events.organizer_id');
        $payment = $m->find($id);
        if (! $payment || $payment['payment_status'] !== 'Pending') {
            return redirect()->back()->with('error', 'Pembayaran tidak dapat dikonfirmasi.');
        }
        $res = (new PaymentService())->simulate($payment, 'paid');
        log_activity('payment.manual_confirm', $payment['payment_reference'] . ': ' . $res['message']);
        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Pembayaran dikonfirmasi, e-ticket diterbitkan.' : $res['message']);
    }
}
