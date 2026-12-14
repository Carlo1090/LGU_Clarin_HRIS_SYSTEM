<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('system_settings')->insertOrIgnore([
            'key' => 'attendance.dtr_flag_leave_with_punches',
            'value' => 'true',
            'category' => 'attendance',
            'description' => 'Flag a DTR day when whole-day approved leave overlaps biometric punches.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('system_settings')->where('key', 'attendance.dtr_flag_leave_with_punches')->delete();
    }
};
