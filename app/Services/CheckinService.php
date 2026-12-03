<?php

namespace App\Services;

use Config\Database;

class CheckinService
{
    /** Apakah user berhak melakukan scan untuk event ini. */
    public static function canScan(int $userId, string $role, int $eventId): bool
    {
        if ($role === 'admin') {
            return true;
        }
        $db = Database::connect();
        if ($role === 'officer') {
            return $db->table('event_officers')->where('event_id', $eventId)->where('officer_id', $userId)->countAllResults() > 0;
        }
        if ($role === 'organizer') {
            return $db->table('events')->where('id', $eventId)->where('organizer_id', $userId)->where('deleted_at', null)->countAllResults() > 0;
        }
        return false;
    }

    /**
     * Validasi QR dan lakukan check-in secara atomik.
     *
     * @return array{ok:bool, result:string, message:string, ticket?:array}
     */
    public function validate(string $token, int $eventId, int $officerId, string $role): array
    {
        $token = trim($token);
        if (! self::canScan($officerId, $role, $eventId)) {
            return ['ok' => false, 'result' => 'forbidden', 'message' => 'Anda tidak ditugaskan pada acara ini.'];
        }
        if ($token === '') {
            return ['ok' => false, 'result' => 'invalid', 'message' => 'QR Code kosong.'];
        }

        $db = Database::connect();
        $db->transStart();

        // Kunci baris tiket agar dua petugas tidak bisa memvalidasi bersamaan.
        $t = $db->query(
            'SELECT e.*, tc.ticket_name, b.booking_code, b.status AS booking_status, b.event_id, ev.event_name
               FROM e_tickets e
               JOIN booking_items bi ON bi.id = e.booking_item_id
               JOIN ticket_categories tc ON tc.id = bi.ticket_category_id
               JOIN bookings b ON b.id = bi.booking_id
               JOIN events ev ON ev.id = b.event_id
              WHERE e.qr_token = ? FOR UPDATE',
            [$token]
        )->getRowArray();

        if (! $t) {
            $db->transComplete();
            return ['ok' => false, 'result' => 'invalid', 'message' => 'Tiket tidak dikenali / palsu.'];
        }

        $now = date('Y-m-d H:i:s');
        $log = static fn (string $status) => $db->table('check_ins')->insert([
            'e_ticket_id' => $t['id'], 'officer_id' => $officerId, 'checkin_time' => $now, 'status' => $status,
        ]);

        if ((int) $t['event_id'] !== $eventId) {
            $log('WrongEvent');
            $db->transComplete();
            return ['ok' => false, 'result' => 'wrong_event', 'message' => 'Tiket ini untuk acara lain: ' . $t['event_name'], 'ticket' => $t];
        }
        if ($t['booking_status'] !== 'Paid') {
            $log('Unpaid');
            $db->transComplete();
            return ['ok' => false, 'result' => 'unpaid', 'message' => 'Tiket belum dibayar / tidak aktif.', 'ticket' => $t];
        }
        if ($t['status'] === 'Cancelled') {
            $log('Cancelled');
            $db->transComplete();
            return ['ok' => false, 'result' => 'cancelled', 'message' => 'Tiket telah dibatalkan.', 'ticket' => $t];
        }
        if ($t['status'] === 'Used') {
            $log('Duplicate');
            $db->transComplete();
            return ['ok' => false, 'result' => 'used', 'message' => 'Tiket SUDAH DIGUNAKAN.', 'ticket' => $t];
        }

        $db->query("UPDATE e_tickets SET status = 'Used' WHERE id = ? AND status = 'Valid'", [$t['id']]);
        if ($db->affectedRows() !== 1) {
            $db->transComplete();
            return ['ok' => false, 'result' => 'used', 'message' => 'Tiket SUDAH DIGUNAKAN.', 'ticket' => $t];
        }
        $log('Success');
        $db->transComplete();

        $t['status'] = 'Used';
        log_activity('checkin', 'Check-in ' . $t['ticket_code'], $officerId);
        return ['ok' => true, 'result' => 'success', 'message' => 'Check-in berhasil.', 'ticket' => $t];
    }
}
