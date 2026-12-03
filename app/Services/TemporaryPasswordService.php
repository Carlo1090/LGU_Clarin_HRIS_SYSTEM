<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TemporaryPasswordService
{
    public function generate(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $password = '';
        for ($index = 0; $index < 10; $index++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }

    public function assign(User $user): string
    {
        $password = $this->generate();
        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => true,
            'temp_password_expires_at' => now()->addDays(config('auth.temp_password_ttl_days')),
            'failed_login_attempts' => 0,
            'locked_at' => null,
            'remember_token' => Str::random(60),
        ])->save();

        return $password;
    }
}
