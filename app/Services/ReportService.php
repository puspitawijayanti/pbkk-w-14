<?php

namespace App\Services;

use Config\Database;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportService
{
    public const TYPES = [
        'events'       => 'Daftar Acara',
        'sales'        => 'Penjualan Tiket',
        'payments'     => 'Transaksi Pembayaran',
        'revenue'      => 'Pendapatan per Acara',
        'categories'   => 'Penjualan per Kategori Tiket',
        'participants' => 'Daftar Peserta',
        'attendance'   => 'Kehadiran Peserta',
    ];

    /** Organizer hanya melihat acara miliknya. Admin melihat semua. */
    private function scope($builder, string $col, array $user)
    {
        if ($user['role'] === 'organizer') {
            $builder->where($col, $user['id']);
        }
        return $builder;
    }

    /** @return array{title:string, headers:string[], rows:array[]} */
    public function build(string $type, array $user, ?string $from = null, ?string $to = null, ?int $eventId = null): array
    {
        $db = Database::connect();
        $title = self::TYPES[$type] ?? 'Laporan';

        switch ($type) {
            case 'events':
                $q = $db->table('events e')
                    ->select('e.event_name, c.category_name, e.event_date, e.venue, e.status, u.name AS organizer')
                    ->join('event_categories c', 'c.id = e.category_id', 'left')
                    ->join('users u', 'u.id = e.organizer_id')
                    ->where('e.deleted_at', null);
                $this->scope($q, 'e.organizer_id', $user);
                $this->range($q, 'e.event_date', $from, $to);
                if ($eventId) {
                    $q->where('e.id', $eventId);
                }
                $rows = array_map(static fn ($r) => [$r['event_name'], $r['category_name'], $r['event_date'], $r['venue'], $r['organizer'], $r['status']],
                    $q->orderBy('e.event_date', 'DESC')->get()->getResultArray());
                return ['title' => $title, 'headers' => ['Acara', 'Kategori', 'Tanggal', 'Lokasi', 'Organizer', 'Status'], 'rows' => $rows];

            case 'sales':
                $q = $db->table('bookings b')
                    ->select('b.booking_code, b.booking_date, e.event_name, b.buyer_name, b.subtotal, b.admin_fee, b.total_amount, b.status')
                    ->join('events e', 'e.id = b.event_id');
                $this->scope($q, 'e.organizer_id', $user);
                $this->range($q, 'DATE(b.booking_date)', $from, $to);
                if ($eventId) {
                    $q->where('e.id', $eventId);
                }
                $rows = array_map(static fn ($r) => [$r['booking_code'], $r['booking_date'], $r['event_name'], $r['buyer_name'], (float) $r['subtotal'], (float) $r['admin_fee'], (float) $r['total_amount'], $r['status']],
                    $q->orderBy('b.booking_date', 'DESC')->get()->getResultArray());
                return ['title' => $title, 'headers' => ['Kode Booking', 'Tanggal', 'Acara', 'Pemesan', 'Subtotal', 'Biaya Admin', 'Total', 'Status'], 'rows' => $rows];

            case 'payments':
                $q = $db->table('payments p')
                    ->select('p.payment_reference, b.booking_code, e.event_name, p.payment_method, p.amount, p.payment_status, p.paid_at, p.created_at')
                    ->join('bookings b', 'b.id = p.booking_id')
                    ->join('events e', 'e.id = b.event_id');
                $this->scope($q, 'e.organizer_id', $user);
                $this->range($q, 'DATE(p.created_at)', $from, $to);
                if ($eventId) {
                    $q->where('e.id', $eventId);
                }
                $rows = array_map(static fn ($r) => [$r['payment_reference'], $r['booking_code'], $r['event_name'], $r['payment_method'], (float) $r['amount'], $r['payment_status'], $r['paid_at'] ?? '-'],
                    $q->orderBy('p.created_at', 'DESC')->get()->getResultArray());
                return ['title' => $title, 'headers' => ['Referensi', 'Booking', 'Acara', 'Metode', 'Nominal', 'Status', 'Dibayar'], 'rows' => $rows];

            case 'revenue':
                $sql = "SELECT e.event_name,
                               (SELECT COUNT(*) FROM bookings b WHERE b.event_id = e.id AND b.status = 'Paid' %s) AS trx,
                               (SELECT COALESCE(SUM(bi.quantity),0) FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id WHERE b.event_id = e.id AND b.status = 'Paid' %s) AS qty,
                               (SELECT COALESCE(SUM(b.total_amount),0) FROM bookings b WHERE b.event_id = e.id AND b.status = 'Paid' %s) AS revenue
                          FROM events e WHERE e.deleted_at IS NULL %s ORDER BY revenue DESC";
                $dateCond = '';
                if ($from) {
                    $dateCond .= ' AND DATE(b.booking_date) >= ?';
                }
                if ($to) {
                    $dateCond .= ' AND DATE(b.booking_date) <= ?';
                }
                $params = [];
                for ($i = 0; $i < 3; $i++) {
                    if ($from) {
                        $params[] = $from;
                    }
                    if ($to) {
                        $params[] = $to;
                    }
                }
                $evCond = '';
                if ($user['role'] === 'organizer') {
                    $evCond   .= ' AND e.organizer_id = ?';
                    $params[]  = $user['id'];
                }
                if ($eventId) {
                    $evCond   .= ' AND e.id = ?';
                    $params[]  = $eventId;
                }
                $res  = $db->query(sprintf($sql, $dateCond, $dateCond, $dateCond, $evCond), $params)->getResultArray();
                $rows = array_map(static fn ($r) => [$r['event_name'], (int) $r['trx'], (int) $r['qty'], (float) $r['revenue']], $res);
                return ['title' => $title, 'headers' => ['Acara', 'Transaksi Lunas', 'Tiket Terjual', 'Pendapatan'], 'rows' => $rows];

            case 'categories':
                $q = $db->table('ticket_categories t')
                    ->select('e.event_name, t.ticket_name, t.price, t.quota, t.sold_qty, t.reserved_qty')
                    ->join('events e', 'e.id = t.event_id')
                    ->where('t.deleted_at', null);
                $this->scope($q, 'e.organizer_id', $user);
                if ($eventId) {
                    $q->where('e.id', $eventId);
                }
                $rows = array_map(static fn ($r) => [$r['event_name'], $r['ticket_name'], (float) $r['price'], (int) $r['quota'], (int) $r['sold_qty'], (int) $r['reserved_qty'], max(0, $r['quota'] - $r['sold_qty'] - $r['reserved_qty']), (float) $r['price'] * (int) $r['sold_qty']],
                    $q->orderBy('e.event_name')->get()->getResultArray());
                return ['title' => $title, 'headers' => ['Acara', 'Kategori', 'Harga', 'Kuota', 'Terjual', 'Direservasi', 'Tersedia', 'Pendapatan Tiket'], 'rows' => $rows];

            case 'participants':
            case 'attendance':
                $q = $db->table('e_tickets t')
                    ->select('t.ticket_code, t.attendee_name, t.attendee_email, tc.ticket_name, e.event_name, t.status,
                              (SELECT MAX(ci.checkin_time) FROM check_ins ci WHERE ci.e_ticket_id = t.id AND ci.status = "Success") AS checkin_time', false)
                    ->join('booking_items bi', 'bi.id = t.booking_item_id')
                    ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
                    ->join('bookings b', 'b.id = bi.booking_id')
                    ->join('events e', 'e.id = b.event_id')
                    ->where('b.status', 'Paid');
                $this->scope($q, 'e.organizer_id', $user);
                $this->range($q, 'DATE(t.issued_at)', $from, $to);
                if ($eventId) {
                    $q->where('e.id', $eventId);
                }
                if ($type === 'attendance') {
                    $q->where('t.status', 'Used');
                }
                $res  = $q->orderBy('e.event_name')->orderBy('t.attendee_name')->get()->getResultArray();
                $rows = array_map(static fn ($r) => [$r['ticket_code'], $r['attendee_name'], $r['attendee_email'], $r['event_name'], $r['ticket_name'], $r['status'], $r['checkin_time'] ?? '-'], $res);
                return ['title' => $title, 'headers' => ['Kode Tiket', 'Peserta', 'Email', 'Acara', 'Kategori', 'Status', 'Waktu Check-in'], 'rows' => $rows];
        }

        return ['title' => $title, 'headers' => [], 'rows' => []];
    }

    private function range($q, string $col, ?string $from, ?string $to): void
    {
        if ($from) {
            $q->where("$col >=", $from);
        }
        if ($to) {
            $q->where("$col <=", $to);
        }
    }

    public function pdf(array $data, string $periode): string
    {
        $pdf = new Dompdf();
        $pdf->loadHtml(view('pdf/report', $data + ['periode' => $periode]));
        $pdf->setPaper('A4', count($data['headers']) > 6 ? 'landscape' : 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    public function xlsx(array $data): string
    {
        $sheet = new Spreadsheet();
        $ws    = $sheet->getActiveSheet();
        $ws->setTitle(mb_substr($data['title'], 0, 30));
        $ws->fromArray([$data['headers']], null, 'A1');
        $ws->fromArray($data['rows'], null, 'A2');
        $ws->getStyle('A1:' . $ws->getHighestColumn() . '1')->getFont()->setBold(true);
        foreach (range('A', $ws->getHighestColumn()) as $c) {
            $ws->getColumnDimension($c)->setAutoSize(true);
        }
        ob_start();
        (new Xlsx($sheet))->save('php://output');
        return (string) ob_get_clean();
    }
}
