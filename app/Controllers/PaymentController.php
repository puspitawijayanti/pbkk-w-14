<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;

class PaymentController extends BaseController
{
    public function store()
    {
        $booking = (new BookingModel())
            ->where('booking_code', (string) $this->request->getPost('booking_code'))
            ->where('user_id', (int) session()->get('user_id'))->first();
        if (! $booking) {
            return redirect()->to('/customer/bookings')->with('error', 'Booking tidak ditemukan.');
        }

        $res = (new PaymentService())->create($booking, (string) $this->request->getPost('method'));
        if (! $res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->to('/customer/payments/' . $res['payment']['payment_reference']);
    }

    /** Halaman pembayaran (sandbox gateway). */
    public function show(string $ref)
    {
        $payment = $this->own($ref);
        if (! $payment) {
            return redirect()->to('/customer/bookings')->with('error', 'Pembayaran tidak ditemukan.');
        }
        if ($payment['payment_status'] === 'Paid') {
            return redirect()->to('/customer/bookings/' . $payment['booking_code'])->with('success', 'Pembayaran sudah lunas.');
        }
        return view('customer/payment', ['payment' => $payment, 'methods' => PaymentService::METHODS]);
    }

    public function simulate(string $ref)
    {
        $payment = $this->own($ref);
        if (! $payment) {
            return redirect()->to('/customer/bookings')->with('error', 'Pembayaran tidak ditemukan.');
        }
        $status = $this->request->getPost('result');
        if (! in_array($status, ['paid', 'failed', 'expired'], true)) {
            return redirect()->back()->with('error', 'Hasil simulasi tidak valid.');
        }

        $res = (new PaymentService())->simulate($payment, $status);
        if (! $res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }
        $msg = $status === 'paid' ? 'Pembayaran berhasil! E-ticket Anda sudah terbit.' : 'Pembayaran ditandai ' . $status . '.';
        return redirect()->to('/customer/bookings/' . $payment['booking_code'])->with($status === 'paid' ? 'success' : 'error', $msg);
    }

    /** Bukti transaksi (dapat dicetak / disimpan PDF dari browser). */
    public function receipt(string $ref)
    {
        $payment = $this->own($ref);
        if (! $payment || $payment['payment_status'] !== 'Paid') {
            return redirect()->to('/customer/bookings')->with('error', 'Bukti transaksi hanya tersedia untuk pembayaran lunas.');
        }
        return view('customer/receipt', ['payment' => $payment, 'booking' => (new BookingModel())->withEvent()->find($payment['booking_id'])]);
    }

    /** Webhook payment gateway: tanpa sesi, wajib signature. */
    public function webhook()
    {
        $raw = (string) $this->request->getBody();
        $res = (new PaymentService())->handleCallback($raw, $this->request->getHeaderLine('X-Signature') ?: null);
        return $this->response->setStatusCode($res['code'])->setJSON(['status' => $res['ok'] ? 'ok' : 'error', 'message' => $res['message']]);
    }

    private function own(string $ref): ?array
    {
        return (new PaymentModel())->select('payments.*, bookings.booking_code, bookings.expired_at, bookings.status AS booking_status')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->where('payments.payment_reference', $ref)
            ->where('bookings.user_id', (int) session()->get('user_id'))->first();
    }
}
