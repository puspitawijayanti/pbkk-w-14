<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentLogModel extends Model
{
    protected $table         = 'payment_logs';
    protected $allowedFields = ['payment_id', 'gateway_event_id', 'payload', 'signature_valid', 'processed_at'];
}
