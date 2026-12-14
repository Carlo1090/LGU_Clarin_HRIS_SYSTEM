<?php

use App\Leave\LeaveLedger;
use App\Leave\LeaveSettings;
use App\Models\Employee;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('leave:accrue {month? : Completed Manila month in YYYY-MM format}', function () {
    $current = now('Asia/Manila')->format('Y-m');
    $month = $this->argument('month') ?? now('Asia/Manila')->subMonthNoOverflow()->format('Y-m');
    if (! is_string($month) || ! preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month) || $month >= $current) {
        $this->error('Choose a completed month in YYYY-MM format.');

        return 1;
    }

    $rates = [];
    foreach (LeaveLedger::SOURCES as $source) {
        $rate = LeaveSettings::value("monthly_{$source}_rate");
        if ($rate === null || ! preg_match('/^[0-9]{1,3}(\.[0-9]{1,2})?$/D', $rate)) {
            $this->error("Set a valid leave.monthly_{$source}_rate before accruing credits.");

            return 1;
        }
        $rates[$source] = (int) round((float) $rate * 100);
    }
    $monthEnd = Carbon::parse($month.'-01', 'Asia/Manila')->endOfMonth()->toDateString();
    $count = 0;
    foreach (Employee::query()->whereRaw('LOWER(employment_status) in (?, ?)', ['active', 'on leave'])
        ->where(fn ($query) => $query->whereNull('date_hired')->orWhere('date_hired', '<=', $monthEnd))
        ->lazyById() as $employee) {
        $count += LeaveLedger::accrue($employee, $month, $rates);
    }
    $this->info("Posted {$count} credit entries for {$month}.");

    return 0;
})->purpose('Post monthly Vacation and Sick leave credits once per employee and source');
