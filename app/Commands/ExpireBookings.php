<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'tiketin:expire';
    protected $description = 'Kedaluwarsakan booking Pending yang lewat batas waktu dan lepas stok tiket.';

    public function run(array $params)
    {
        $n = (new BookingService())->expirePending();
        CLI::write("Booking kedaluwarsa diproses: {$n}", 'green');
    }
}
