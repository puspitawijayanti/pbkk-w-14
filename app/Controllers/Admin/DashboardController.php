<?php

namespace App\Controllers\Admin;

use App\Services\BookingService;
use Config\Database;

class DashboardController extends AdminController
{
    public function index()
    {
        (new BookingService())->expirePending();
        $db  = Database::connect();
        $ids = $this->accessibleEventIds() ?: [0];

        if (has_role('officer')) {
            $events = $db->table('events')->whereIn('id', $ids)->orderBy('event_date')->get()->getResultArray();
            foreach ($events as &$e) {
                $e['issued']  = $db->query('SELECT COUNT(*) c FROM e_tickets t JOIN booking_items bi ON bi.id=t.booking_item_id JOIN bookings b ON b.id=bi.booking_id WHERE b.event_id=? AND b.status="Paid"', [$e['id']])->getRow()->c;
                $e['checked'] = $db->query('SELECT COUNT(*) c FROM e_tickets t JOIN booking_items bi ON bi.id=t.booking_item_id JOIN bookings b ON b.id=bi.booking_id WHERE b.event_id=? AND t.status="Used"', [$e['id']])->getRow()->c;
            }
            return view('admin/dashboard_officer', ['events' => $events]);
        }

        $in = implode(',', $ids);

        $stats = [
            'events'  => $db->query("SELECT COUNT(*) c FROM events WHERE deleted_at IS NULL AND id IN ($in)")->getRow()->c,
            'quota'   => $db->query("SELECT COALESCE(SUM(quota),0) c FROM ticket_categories WHERE deleted_at IS NULL AND event_id IN ($in)")->getRow()->c,
            'sold'    => $db->query("SELECT COALESCE(SUM(sold_qty),0) c FROM ticket_categories WHERE deleted_at IS NULL AND event_id IN ($in)")->getRow()->c,
            'trx'     => $db->query("SELECT COUNT(*) c FROM bookings WHERE event_id IN ($in)")->getRow()->c,
            'revenue' => $db->query("SELECT COALESCE(SUM(total_amount),0) c FROM bookings WHERE status='Paid' AND event_id IN ($in)")->getRow()->c,
            'checked' => $db->query("SELECT COUNT(*) c FROM e_tickets t JOIN booking_items bi ON bi.id=t.booking_item_id JOIN bookings b ON b.id=bi.booking_id WHERE t.status='Used' AND b.event_id IN ($in)")->getRow()->c,
            'issued'  => $db->query("SELECT COUNT(*) c FROM e_tickets t JOIN booking_items bi ON bi.id=t.booking_item_id JOIN bookings b ON b.id=bi.booking_id WHERE b.status='Paid' AND b.event_id IN ($in)")->getRow()->c,
        ];
        $stats['available'] = max(0, (int) $stats['quota'] - (int) $stats['sold']);

        // Penjualan 14 hari terakhir.
        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $series[date('Y-m-d', strtotime("-$i days"))] = ['revenue' => 0, 'tickets' => 0];
        }
        $rows = $db->query("SELECT DATE(b.booking_date) d, SUM(b.total_amount) rev, SUM((SELECT SUM(quantity) FROM booking_items WHERE booking_id=b.id)) qty
                              FROM bookings b WHERE b.status='Paid' AND b.event_id IN ($in) AND b.booking_date >= ? GROUP BY DATE(b.booking_date)",
            [date('Y-m-d', strtotime('-13 days'))])->getResultArray();
        foreach ($rows as $r) {
            if (isset($series[$r['d']])) {
                $series[$r['d']] = ['revenue' => (float) $r['rev'], 'tickets' => (int) $r['qty']];
            }
        }

        return view('admin/dashboard', [
            'stats'   => $stats,
            'series'  => $series,
            'latest'  => $db->query("SELECT b.booking_code, b.buyer_name, b.total_amount, b.status, b.booking_date, e.event_name
                                       FROM bookings b JOIN events e ON e.id=b.event_id WHERE b.event_id IN ($in) ORDER BY b.id DESC LIMIT 6")->getResultArray(),
            'popular' => $db->query("SELECT e.event_name, e.slug, COALESCE(SUM(tc.sold_qty),0) sold, COALESCE(SUM(tc.quota),0) quota
                                       FROM events e LEFT JOIN ticket_categories tc ON tc.event_id=e.id AND tc.deleted_at IS NULL
                                      WHERE e.deleted_at IS NULL AND e.id IN ($in) GROUP BY e.id ORDER BY sold DESC LIMIT 5")->getResultArray(),
        ]);
    }
}
