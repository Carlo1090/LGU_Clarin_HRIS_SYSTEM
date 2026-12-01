<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = [
            'Employee' => 'Personal profile, attendance, leave credits, payslips, and requests.',
            'HR Office' => 'Employee records, attendance, leave requests, and HR operations.',
            'HRMO Head' => 'Full HR administration and oversight.',
        ];

        foreach ($roles as $name => $description) {
            DB::table('roles')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $description, 'updated_at' => now(), 'created_at' => now()],
            );
        }

        $hrOfficeId = DB::table('roles')->where('name', 'HR Office')->value('id');
        $employeeId = DB::table('roles')->where('name', 'Employee')->value('id');

        DB::table('users')
            ->whereIn('role_id', DB::table('roles')->whereIn('name', ['Department Head', 'HR Officer'])->pluck('id'))
            ->update(['role_id' => $hrOfficeId]);

        DB::table('users')
            ->whereIn('role_id', DB::table('roles')->whereNotIn('name', ['Employee', 'HR Office', 'HRMO Head'])->pluck('id'))
            ->update(['role_id' => $employeeId]);

        DB::table('roles')
            ->whereNotIn('name', ['Employee', 'HR Office', 'HRMO Head'])
            ->delete();
    }

    public function down(): void
    {
        // Legacy role definitions are intentionally not recreated.
    }
};
