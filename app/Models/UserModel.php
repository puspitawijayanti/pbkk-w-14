<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['role_id', 'name', 'email', 'password', 'phone', 'status', 'reset_token', 'reset_expires'];

    public function withRole(): self
    {
        return $this->select('users.*, roles.role_name')->join('roles', 'roles.id = users.role_id');
    }
}
