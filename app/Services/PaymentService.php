<?php

namespace App\Services;

use App\Models\PaymentModel;
use Config\Database;

/**
 * Payment gateway sandbox internal. Alur callback identik dengan gateway sungguhan
 * (signature HMAC, idempotency, pencocokan nominal) sehingga mudah diganti gateway asli.
 */
class PaymentService
{
    public const METHODS = [
        'va'       => 'Virtual Account',
        'qris'     => 'QRIS',
        'ewallet'  => 'E-Wallet',
        'transfer' => 'Transfer Bank',
    ];

    public static function secret(): string
    {
        return (string) env('tiketin.webhookSecret', 'tiketin-sandbox-secret-change-me');
    }

    public static function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, self::secret());
    }

    /** Buat transaksi pembayaran untuk booking Pending. */
    public function create(array $booking, string $method): array
    {
        if (! isset(self::METHODS[$method])) {
            return ['ok' => false, 'message' => 'Metode pembayaran tidak valid.'];
        }
        if ($booking['status'] !== 'Pending' || $booking['expired_at'] < date('Y-m-d H:i:s')) {
            return ['ok' => false, 'message' => 'Booking sudah tidak dapat dibayar.'];
        }

        $payments = new PaymentModel();
        // Pakai kembali percobaan Pending dengan metode sama.
        $existing = $payments->where('booking_id', $booking['id'])->where('payment_status', 'Pending')->first();
        if ($existing) {
            $payments->update($existing['id'], ['payment_method' => $method, 'payment_code' => $this->code($method)]);
            return ['ok' => true, 'payment' => $payments->find($existing['id'])];
        }

        $payments->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4))),
            'payment_method'    => $method,
            'payment_code'      => $this->code($method),
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'Pending',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        log_activity('payment.create', 'Pembayaran dibuat untuk ' . $booking['booking_code']);
        return ['ok' => true, 'payment' => $payments->find($payments->getInsertID())];
    }

    private function code(string $method): string
    {
        return match ($method) {
            'va'       => '8808' . random_int(1000000000, 9999999999),
            'qris'     => 'QRIS-' . strtoupper(bin2hex(random_bytes(8))),
            'ewallet'  => '0812' . random_int(10000000, 99999999),
            default    => '1234567890 a.n. PT TIKETIN SANDBOX',
        };
    }

    /**
     * Proses callback gateway. $raw = body mentah, $signature = header X-Signature.
     *
     * @return array{ok:bool, code:int, message:string}
     */
    public function handleCallback(string $raw, ?string $signature): array
    {
        $db      = Database::connect();
        $payload = json_decode($raw, true);
        $valid   = $signature !== null && hash_equals(self::sign($raw), $signature);

        $eventId = is_array($payload) ? (string) ($payload['gateway_event_id'] ?? '') : '';
        if ($eventId === '' || ! is_array($payload)) {
            return ['ok' => false, 'code' => 400, 'message' => 'Payload tidak valid.'];
        }

        // Idempotency: gateway_event_id unik.
        $db->transStart();
        $dup = $db->query('SELECT id FROM payment_logs WHERE gateway_event_id = ? FOR UPDATE', [$eventId])->getRowArray();
        if ($dup) {
            $db->transComplete();
            return ['ok' => true, 'code' => 200, 'message' => 'Event sudah diproses (duplikat diabaikan).'];
        }

        $payment = $db->query(
            'SELECT * FROM payments WHERE payment_reference = ? FOR UPDATE',
            [(string) ($payload['payment_reference'] ?? '')]
        )->getRowArray();

        $db->table('payment_logs')->insert([
            'payment_id'       => $payment['id'] ?? null,
            'gateway_event_id' => $eventId,
            'payload'          => $raw,
            'signature_valid'  => $valid ? 1 : 0,
            'processed_at'     => date('Y-m-d H:i:s'),
        ]);

        if (! $valid) {
            $db->transComplete();
            return ['ok' => false, 'code' => 401, 'message' => 'Signature tidak valid.'];
        }
        if (! $payment) {
            $db->transComplete();
            return ['ok' => false, 'code' => 404, 'message' => 'Referensi pembayaran tidak ditemukan.'];
        }
        // Transisi sah hanya dari Pending.
        if ($payment['payment_status'] !== 'Pending') {
            $db->transComplete();
            return ['ok' => true, 'code' => 200, 'message' => 'Status pembayaran sudah final.'];
        }
        if (round((float) $payload['amount'], 2) !== round((float) $payment['amount'], 2)) {
            $db->transComplete();
            return ['ok' => false, 'code' => 422, 'message' => 'Nominal tidak cocok.'];
        }

        $booking = $db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$payment['booking_id']])->getRowArray();
        $status  = (string) ($payload['status'] ?? '');
        $now     = date('Y-m-d H:i:s');

        if ($status === 'paid') {
            if ($booking['status'] !== 'Pending') {
                // Pembayaran masuk setelah booking kedaluwarsa/batal: stok sudah dilepas, tandai untuk refund.
                $db->table('payments')->where('id', $payment['id'])->update(['payment_status' => 'Refunded', 'paid_at' => $now]);
                $db->transComplete();
                return ['ok' => true, 'code' => 200, 'message' => 'Booking tidak aktif; pembayaran ditandai refund.'];
            }
            $db->table('payments')->where('id', $payment['id'])->update(['payment_status' => 'Paid', 'paid_at' => $now]);
            $db->table('bookings')->where('id', $booking['id'])->update(['status' => 'Paid', 'updated_at' => $now]);
            // reserved -> sold
            foreach ($db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray() as $it) {
                $db->query(
                    'UPDATE ticket_categories SET reserved_qty = GREATEST(0, reserved_qty - ?), sold_qty = sold_qty + ? WHERE id = ?',
                    [$it['quantity'], $it['quantity'], $it['ticket_category_id']]
                );
            }
            (new TicketService())->issueForBooking((int) $booking['id']);
        } elseif ($status === 'failed' || $status === 'expired') {
            $db->table('payments')->where('id', $payment['id'])
                ->update(['payment_status' => $status === 'failed' ? 'Failed' : 'Expired']);
        } else {
            $db->transComplete();
            return ['ok' => false, 'code' => 400, 'message' => 'Status tidak dikenali.'];
        }

        $db->transComplete();
        if (! $db->transStatus()) {
            return ['ok' => false, 'code' => 500, 'message' => 'Gagal memproses callback.'];
        }

        if ($status === 'paid') {
            log_activity('payment.paid', 'Pembayaran ' . $payment['payment_reference'] . ' lunas', (int) $booking['user_id']);
            (new TicketService())->sendEmail((int) $booking['id']);
        }
        return ['ok' => true, 'code' => 200, 'message' => 'OK'];
    }

    /** Dipakai halaman sandbox: bentuk payload bertanda tangan lalu proses sebagai callback. */
    public function simulate(array $payment, string $status): array
    {
        $raw = json_encode([
            'gateway_event_id'  => 'EVT-' . bin2hex(random_bytes(8)),
            'payment_reference' => $payment['payment_reference'],
            'status'            => $status,
            'amount'            => (float) $payment['amount'],
        ]);
        return $this->handleCallback($raw, self::sign($raw));
    }
}
