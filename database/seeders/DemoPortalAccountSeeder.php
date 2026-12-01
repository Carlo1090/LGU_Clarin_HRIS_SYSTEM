<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoPortalAccountSeeder extends Seeder
{
    private const ACCOUNTS = [
        'demo-employee@example.com' => 'Employee',
        'hr-office@example.com' => 'HR Office',
        'hrmo-head@example.com' => 'HRMO Head',
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        DB::transaction(function (): void {
            foreach (self::ACCOUNTS as $email => $name) {
                if (User::query()->where('email', $email)->exists()) {
                    continue;
                }

                $role = Role::firstOrCreate(['name' => $name], ['guard_name' => 'web']);

                User::factory()->create([
                    'name' => "Demo {$name}",
                    'email' => $email,
                    'role_id' => $role->id,
                    'password' => 'password',
                ]);
            }
        });
    }
}
