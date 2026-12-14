<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SETTINGS = [
        'leave.working_weekdays' => '[1,2,3,4,5]',
        'leave.hours_per_workday' => '8',
        'leave.charge_late_and_undertime' => 'false',
        'leave.low_vacation_balance' => '2',
    ];

    public function up(): void
    {
        Schema::create('leave_credit_reference_values', function (Blueprint $table) {
            $table->string('basis');
            $table->unsignedTinyInteger('quantity');
            $table->unsignedSmallInteger('units');
            $table->primary(['basis', 'quantity']);
        });

        $rows = [];
        foreach (range(1, 30) as $days) {
            $rows[] = ['basis' => 'service_days', 'quantity' => $days, 'units' => (int) round($days * 1250 / 30)];
        }
        foreach (range(1, 8) as $hours) {
            $rows[] = ['basis' => 'hours', 'quantity' => $hours, 'units' => $hours * 125];
        }
        foreach (range(1, 60) as $minutes) {
            $rows[] = ['basis' => 'minutes', 'quantity' => $minutes, 'units' => intdiv($minutes * 2000 + 479, 960)];
        }
        DB::table('leave_credit_reference_values')->insert($rows);

        foreach (self::SETTINGS as $key => $value) {
            DB::table('system_settings')->insertOrIgnore([
                'key' => $key, 'value' => $value, 'category' => 'leave', 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('system_settings')->whereIn('key', array_keys(self::SETTINGS))->delete();
        Schema::dropIfExists('leave_credit_reference_values');
    }
};
