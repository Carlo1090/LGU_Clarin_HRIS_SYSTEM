<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property Carbon $expires_at */
class EmployeeActivationCode extends Model
{
    protected $fillable = ['user_id', 'issued_by', 'code_hash', 'expires_at', 'used_at', 'revoked_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
