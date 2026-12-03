<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Services\BookingService;
use Config\Database;

class DashboardController extends BaseController
{
    public function redirect()
    {
        return has_role('customer')
            ? redirect()->to('/customer/dashboard')
            : redirect()->to('/admin/dashboard');
    }

    public function customer()
    {
        (new BookingService())->expirePending();
        $uid = (int) session()->get('user_id');
        $db  = Database::connect();

        $upcoming = (new ETicketModel())->full()
            ->where('bookings.user_id', $uid)->where('bookings.status', 'Paid')
            ->where('e_tickets.status', 'Valid')->where('events.event_date >=', date('Y-m-d'))
            ->orderBy('events.event_date')->findAll(3);

        return view('customer/dashboard', [
            'recent'   => (new BookingModel())->withEvent()->where('bookings.user_id', $uid)->orderBy('bookings.id', 'DESC')->findAll(5),
            'upcoming' => $upcoming,
            'stats'    => [
                'bookings' => $db->table('bookings')->where('user_id', $uid)->countAllResults(),
                'pending'  => $db->table('bookings')->where('user_id', $uid)->where('status', 'Pending')->countAllResults(),
                'tickets'  => (new ETicketModel())->full()->where('bookings.user_id', $uid)->where('bookings.status', 'Paid')->countAllResults(),
            ],
        ]);
    }
}
