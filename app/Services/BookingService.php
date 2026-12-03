<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use Config\Database;

class BookingService
{
    /**
     * Buat booking + reservasi stok secara atomik.
     *
     * @param array $items     [ticket_category_id => qty]
     * @param array $attendees [ticket_category_id => [nama, nama, ...]]
     *
     * @return array{ok:bool, message?:string, booking?:array}
     */
    public function create(int $userId, int $eventId, array $items, array $buyer, array $attendees = []): array
    {
        $items = array_filter(array_map('intval', $items), static fn ($q) => $q > 0);
        if (! $items) {
            return ['ok' => false, 'message' => 'Pilih minimal satu tiket.'];
        }

        $event = (new EventModel())->find($eventId);
        if (! $event || $event['status'] !== 'published') {
            return ['ok' => false, 'message' => 'Acara tidak tersedia.'];
        }
        if ($event['event_date'] < date('Y-m-d')) {
            return ['ok' => false, 'message' => 'Acara sudah berlalu.'];
        }

        $db = Database::connect();
        $db->transStart();

        $lines    = [];
        $subtotal = 0;
        $error    = null;

        // Urutkan id agar urutan lock konsisten (hindari deadlock).
        ksort($items);
        foreach ($items as $tcId => $qty) {
            $tc = $db->query(
                'SELECT * FROM ticket_categories WHERE id = ? AND event_id = ? AND deleted_at IS NULL FOR UPDATE',
                [$tcId, $eventId]
            )->getRowArray();

            if (! $tc) {
                $error = 'Kategori tiket tidak ditemukan.';
                break;
            }
            $now = date('Y-m-d H:i:s');
            if ($tc['status'] !== 'active') {
                $error = "Tiket {$tc['ticket_name']} tidak aktif.";
                break;
            }
            if (($tc['sale_start'] && $tc['sale_start'] > $now) || ($tc['sale_end'] && $tc['sale_end'] < $now)) {
                $error = "Penjualan tiket {$tc['ticket_name']} di luar periode penjualan.";
                break;
            }
            if ($qty > (int) $tc['max_per_order']) {
                $error = "Maksimal pembelian {$tc['ticket_name']} adalah {$tc['max_per_order']} tiket per pesanan.";
                break;
            }
            $avail = (int) $tc['quota'] - (int) $tc['reserved_qty'] - (int) $tc['sold_qty'];
            if ($qty > $avail) {
                $error = $avail > 0
                    ? "Stok tiket {$tc['ticket_name']} tersisa {$avail}."
                    : "Tiket {$tc['ticket_name']} sudah habis.";
                break;
            }

            $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$qty, $tcId]);

            $line       = (float) $tc['price'] * $qty;
            $subtotal  += $line;
            $lines[]    = ['tc' => $tc, 'qty' => $qty, 'subtotal' => $line];
        }

        if ($error) {
            $db->transRollback();
            return ['ok' => false, 'message' => $error];
        }

        $fee    = $subtotal > 0 ? (float) setting('admin_fee', 0) : 0;
        $total  = $subtotal + $fee;
        $expiry = (int) setting('payment_expiry_minutes', 15);

        $bookings = new BookingModel();
        $bookings->insert([
            'booking_code' => $this->newCode(),
            'user_id'      => $userId,
            'event_id'     => $eventId,
            'buyer_name'   => $buyer['name'],
            'buyer_email'  => $buyer['email'],
            'buyer_phone'  => $buyer['phone'] ?? null,
            'booking_date' => date('Y-m-d H:i:s'),
            'subtotal'     => $subtotal,
            'admin_fee'    => $fee,
            'discount'     => 0,
            'total_amount' => $total,
            'status'       => 'Pending',
            'expired_at'   => date('Y-m-d H:i:s', strtotime("+{$expiry} minutes")),
        ]);
        $bookingId = $bookings->getInsertID();

        $itemModel = new BookingItemModel();
        foreach ($lines as $l) {
            $names = $attendees[$l['tc']['id']] ?? [];
            $list  = [];
            for ($i = 0; $i < $l['qty']; $i++) {
                $n      = trim((string) ($names[$i] ?? ''));
                $list[] = $n !== '' ? mb_substr($n, 0, 120) : $buyer['name'];
            }
            $itemModel->insert([
                'booking_id'         => $bookingId,
                'ticket_category_id' => $l['tc']['id'],
                'quantity'           => $l['qty'],
                'unit_price'         => $l['tc']['price'], // snapshot harga
                'subtotal'           => $l['subtotal'],
                'attendees'          => json_encode($list),
            ]);
        }

        $db->transComplete();
        if (! $db->transStatus()) {
            return ['ok' => false, 'message' => 'Gagal membuat pemesanan, silakan coba lagi.'];
        }

        log_activity('booking.create', 'Booking dibuat', $userId);
        return ['ok' => true, 'booking' => $bookings->find($bookingId)];
    }

    /** Batalkan booking Pending yang melewati batas waktu dan lepas stok. Mengembalikan jumlah booking. */
    public function expirePending(?int $bookingId = null): int
    {
        $db = Database::connect();
        $q  = $db->table('bookings')->select('id')->where('status', 'Pending')->where('expired_at <', date('Y-m-d H:i:s'));
        if ($bookingId) {
            $q->where('id', $bookingId);
        }
        $count = 0;
        foreach ($q->get()->getResultArray() as $row) {
            if ($this->release((int) $row['id'], 'Expired')) {
                $count++;
            }
        }
        return $count;
    }

    /** Batalkan booking oleh customer. */
    public function cancel(int $bookingId): bool
    {
        return $this->release($bookingId, 'Cancelled');
    }

    private function release(int $bookingId, string $newStatus): bool
    {
        $db = Database::connect();
        $db->transStart();

        $b = $db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
        if (! $b || $b['status'] !== 'Pending') {
            $db->transComplete();
            return false;
        }

        foreach ($db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray() as $it) {
            $db->query(
                'UPDATE ticket_categories SET reserved_qty = GREATEST(0, reserved_qty - ?) WHERE id = ?',
                [$it['quantity'], $it['ticket_category_id']]
            );
        }
        $db->table('bookings')->where('id', $bookingId)->update(['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')]);
        $db->table('payments')->where('booking_id', $bookingId)->where('payment_status', 'Pending')
            ->update(['payment_status' => $newStatus === 'Expired' ? 'Expired' : 'Failed']);

        $db->transComplete();
        return $db->transStatus();
    }

    private function newCode(): string
    {
        return 'BK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
