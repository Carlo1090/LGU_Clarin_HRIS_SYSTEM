<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_day_types', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->string('label');
            $table->string('portion');
            $table->string('schedule');
            $table->decimal('credit_value', 6, 3);
            $table->boolean('is_active')->default(true);
        });

        foreach ([
            ['regular', 'Regular', 'whole', 'regular', '1.000'],
            ['regular_am', 'Regular AM', 'am', 'regular', '0.500'],
            ['regular_pm', 'Regular PM', 'pm', 'regular', '0.500'],
            ['four_day_week', '4-day week', 'whole', 'four_day_week', '1.250'],
            ['four_day_week_am', '4-day week AM', 'am', 'four_day_week', '0.625'],
            ['four_day_week_pm', '4-day week PM', 'pm', 'four_day_week', '0.625'],
        ] as [$code, $label, $portion, $schedule, $credit]) {
            DB::table('leave_day_types')->insert([
                'code' => $code, 'label' => $label, 'portion' => $portion,
                'schedule' => $schedule, 'credit_value' => $credit,
            ]);
        }

        Schema::table('leave_applications', function (Blueprint $table) {
            $table->decimal('days_requested', 9, 3)->default(0)->change();
        });
        Schema::table('leave_application_dates', function (Blueprint $table) {
            $table->string('day_type')->default('regular');
            $table->decimal('credit_value', 6, 3)->default(1);
            $table->unsignedInteger('held_units')->default(0)->change();
            $table->unsignedInteger('paid_units')->default(0)->change();
        });
        DB::table('leave_application_dates')->whereIn('portion', ['am', 'pm'])->update([
            'day_type' => DB::raw("CASE WHEN portion = 'am' THEN 'regular_am' ELSE 'regular_pm' END"),
            'credit_value' => '0.500',
        ]);
        DB::table('leave_application_dates')->update([
            'held_units' => DB::raw('held_units * 10'),
            'paid_units' => DB::raw('paid_units * 10'),
        ]);
        DB::table('leave_credit_ledger')->update(['units' => DB::raw('units * 10')]);
    }

    public function down(): void
    {
        if (DB::table('leave_application_dates')->whereNotIn('day_type', ['regular', 'regular_am', 'regular_pm'])->exists()
            || DB::table('leave_credit_ledger')->whereRaw('units % 10 <> 0')->exists()
            || DB::table('leave_application_dates')->whereRaw('credit_value * 1000 % 10 <> 0')->exists()) {
            throw new RuntimeException('Restore a verified backup to roll back fractional leave credit transactions.');
        }

        DB::table('leave_credit_ledger')->update(['units' => DB::raw('units / 10')]);
        DB::table('leave_application_dates')->update([
            'held_units' => DB::raw('held_units / 10'),
            'paid_units' => DB::raw('paid_units / 10'),
        ]);
        Schema::table('leave_application_dates', function (Blueprint $table) {
            $table->dropColumn(['day_type', 'credit_value']);
            $table->unsignedSmallInteger('held_units')->default(0)->change();
            $table->unsignedSmallInteger('paid_units')->default(0)->change();
        });
        Schema::table('leave_applications', function (Blueprint $table) {
            $table->decimal('days_requested', 8, 2)->default(0)->change();
        });
        Schema::dropIfExists('leave_day_types');
    }
};
