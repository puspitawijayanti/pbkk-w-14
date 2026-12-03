<?php

namespace App\Services;

use App\Models\BookingItemModel;
use App\Models\ETicketModel;
use Config\Database;
use Dompdf\Dompdf;
use Dompdf\Options;

class TicketService
{
    /** Terbitkan e-ticket untuk booking yang sudah Paid. Idempoten: tidak menerbitkan ganda. */
    public function issueForBooking(int $bookingId): int
    {
        $db      = Database::connect();
        $tickets = new ETicketModel();
        $created = 0;

        $items = (new BookingItemModel())->where('booking_id', $bookingId)->findAll();
        $b     = $db->table('bookings')->where('id', $bookingId)->get()->getRowArray();

        foreach ($items as $item) {
            $exists = $tickets->where('booking_item_id', $item['id'])->countAllResults();
            if ($exists >= (int) $item['quantity']) {
                continue;
            }
            $names = json_decode((string) $item['attendees'], true) ?: [];
            for ($i = $exists; $i < (int) $item['quantity']; $i++) {
                $tickets->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => 'TKT-' . strtoupper(bin2hex(random_bytes(5))),
                    'attendee_name'   => $names[$i] ?? $b['buyer_name'],
                    'attendee_email'  => $b['buyer_email'],
                    'qr_token'        => QRCodeService::newToken(),
                    'status'          => 'Valid',
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);
                $created++;
            }
        }
        return $created;
    }

    /** PDF e-ticket (satu halaman per tiket) untuk satu booking atau satu tiket. */
    public function pdf(array $tickets): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('pdf/eticket', ['tickets' => $tickets]));
        $pdf->setPaper('A5', 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    public function sendEmail(int $bookingId): bool
    {
        if (! filter_var(env('tiketin.sendEmail', false), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }
        try {
            $tickets = (new ETicketModel())->full()->where('bookings.id', $bookingId)->findAll();
            if (! $tickets) {
                return false;
            }
            $email = service('email');
            $email->setTo($tickets[0]['attendee_email']);
            $email->setSubject('E-Ticket ' . $tickets[0]['event_name'] . ' - ' . $tickets[0]['booking_code']);
            $email->setMessage('Terima kasih telah memesan di TIKETIN. E-ticket Anda terlampir pada email ini.');
            $email->attach($this->pdf($tickets), 'attachment', $tickets[0]['booking_code'] . '.pdf', 'application/pdf');
            return $email->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Kirim e-ticket gagal: ' . $e->getMessage());
            return false;
        }
    }
}
