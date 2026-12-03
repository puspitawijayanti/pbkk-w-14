<?php

namespace App\Controllers;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\BookingService;

class BookingController extends BaseController
{
    /** Ringkasan pilihan tiket sebelum mengisi data pemesan. */
    public function checkout(string $slug)
    {
        $event = (new EventModel())->where('slug', $slug)->where('status', 'published')->first();
        if (! $event) {
            return redirect()->to('/events')->with('error', 'Acara tidak tersedia.');
        }

        $qty   = array_map('intval', (array) $this->request->getGet('qty'));
        $lines = [];
        $sub   = 0;
        foreach ((new TicketCategoryModel())->where('event_id', $event['id'])->whereIn('id', array_keys($qty) ?: [0])->findAll() as $tc) {
            $n = $qty[$tc['id']] ?? 0;
            if ($n < 1) {
                continue;
            }
            $lines[] = ['tc' => $tc, 'qty' => $n, 'subtotal' => $n * (float) $tc['price']];
            $sub    += $n * (float) $tc['price'];
        }
        if (! $lines) {
            return redirect()->to('/events/' . $slug)->with('error', 'Pilih minimal satu tiket.');
        }

        $fee = $sub > 0 ? (float) setting('admin_fee', 0) : 0;
        return view('customer/checkout', [
            'event' => $event,
            'lines' => $lines,
            'sub'   => $sub,
            'fee'   => $fee,
            'total' => $sub + $fee,
            'user'  => (new UserModel())->find((int) session()->get('user_id')),
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'event_id'    => 'required|is_natural_no_zero',
            'buyer_name'  => 'required|min_length[3]|max_length[120]',
            'buyer_email' => 'required|valid_email|max_length[150]',
            'buyer_phone' => 'permit_empty|regex_match[/^[0-9+\- ]{8,20}$/]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $res = (new BookingService())->create(
            (int) session()->get('user_id'),
            (int) $this->request->getPost('event_id'),
            (array) $this->request->getPost('qty'),
            [
                'name'  => trim($this->request->getPost('buyer_name')),
                'email' => strtolower(trim($this->request->getPost('buyer_email'))),
                'phone' => $this->request->getPost('buyer_phone'),
            ],
            (array) $this->request->getPost('attendees')
        );

        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }
        return redirect()->to('/customer/bookings/' . $res['booking']['booking_code'])
            ->with('success', 'Booking dibuat. Selesaikan pembayaran sebelum batas waktu.');
    }

    public function index()
    {
        (new BookingService())->expirePending();
        $m = (new BookingModel())->withEvent()->where('bookings.user_id', (int) session()->get('user_id'));
        $status = $this->request->getGet('status');
        if (in_array($status, ['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'], true)) {
            $m->where('bookings.status', $status);
        }
        return view('customer/bookings', [
            'bookings' => $m->orderBy('bookings.id', 'DESC')->paginate(10),
            'pager'    => $m->pager,
            'status'   => $status,
        ]);
    }

    public function show(string $code)
    {
        $booking = $this->own($code);
        if (! $booking) {
            return redirect()->to('/customer/bookings')->with('error', 'Booking tidak ditemukan.');
        }
        (new BookingService())->expirePending((int) $booking['id']);
        $booking = $this->own($code);

        $items = (new BookingItemModel())->select('booking_items.*, ticket_categories.ticket_name')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->where('booking_id', $booking['id'])->findAll();

        return view('customer/booking_show', [
            'booking'  => $booking,
            'items'    => $items,
            'payments' => (new PaymentModel())->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->own($code);
        if (! $booking || $booking['status'] !== 'Pending') {
            return redirect()->back()->with('error', 'Booking tidak dapat dibatalkan.');
        }
        (new BookingService())->cancel((int) $booking['id']);
        log_activity('booking.cancel', 'Booking ' . $code . ' dibatalkan');
        return redirect()->to('/customer/bookings')->with('success', 'Booking dibatalkan dan stok dikembalikan.');
    }

    private function own(string $code): ?array
    {
        return (new BookingModel())->withEvent()
            ->where('bookings.booking_code', $code)
            ->where('bookings.user_id', (int) session()->get('user_id'))->first();
    }
}
