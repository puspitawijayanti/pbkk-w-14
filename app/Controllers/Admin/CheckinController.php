<?php

namespace App\Controllers\Admin;

use App\Models\EventModel;
use App\Services\CheckinService;
use Config\Database;

class CheckinController extends AdminController
{
    public function index()
    {
        $ids    = $this->accessibleEventIds() ?: [0];
        $events = (new EventModel())->whereIn('id', $ids)->whereIn('status', ['published', 'archived'])->orderBy('event_date', 'DESC')->findAll();
        $selected = (int) $this->request->getGet('event') ?: ($events[0]['id'] ?? 0);
        if ($selected && ! in_array($selected, $ids, true)) {
            $selected = $events[0]['id'] ?? 0;
        }

        $history = [];
        if ($selected) {
            $history = Database::connect()->query(
                'SELECT c.checkin_time, c.status, t.ticket_code, t.attendee_name, tc.ticket_name, u.name AS officer
                   FROM check_ins c
                   JOIN e_tickets t ON t.id = c.e_ticket_id
                   JOIN booking_items bi ON bi.id = t.booking_item_id
                   JOIN ticket_categories tc ON tc.id = bi.ticket_category_id
                   JOIN bookings b ON b.id = bi.booking_id
                   JOIN users u ON u.id = c.officer_id
                  WHERE b.event_id = ? ORDER BY c.id DESC LIMIT 20',
                [$selected]
            )->getResultArray();
        }
        return view('admin/checkin', ['events' => $events, 'selected' => $selected, 'history' => $history, 'recap' => $selected ? $this->recapData($selected) : null]);
    }

    /** Endpoint JSON dipakai scanner kamera & input manual. */
    public function validateQr()
    {
        $res = (new CheckinService())->validate(
            (string) $this->request->getPost('token'),
            (int) $this->request->getPost('event_id'),
            $this->uid(),
            (string) session()->get('role')
        );
        $t = $res['ticket'] ?? null;
        return $this->response->setJSON([
            'ok'      => $res['ok'],
            'result'  => $res['result'],
            'message' => $res['message'],
            'ticket'  => $t ? [
                'code' => $t['ticket_code'], 'attendee' => $t['attendee_name'], 'category' => $t['ticket_name'],
                'booking' => $t['booking_code'], 'status' => $t['status'],
            ] : null,
            'csrf'    => csrf_hash(),
        ]);
    }

    public function recap(int $eventId)
    {
        if (! in_array($eventId, $this->accessibleEventIds(), true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }
        return $this->response->setJSON($this->recapData($eventId));
    }

    private function recapData(int $eventId): array
    {
        $r = Database::connect()->query(
            "SELECT COUNT(*) AS issued, SUM(t.status = 'Used') AS checked
               FROM e_tickets t JOIN booking_items bi ON bi.id = t.booking_item_id JOIN bookings b ON b.id = bi.booking_id
              WHERE b.event_id = ? AND b.status = 'Paid' AND t.status <> 'Cancelled'",
            [$eventId]
        )->getRowArray();
        return ['issued' => (int) $r['issued'], 'checked' => (int) $r['checked']];
    }
}
