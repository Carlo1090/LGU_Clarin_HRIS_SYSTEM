<?php

namespace App\Leave;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class LeaveAccrual
{
    /** @return Builder<Employee> */
    public static function regularEmployees(): Builder
    {
        return Employee::query()->where(function (Builder $query) {
            $query->whereRaw('LOWER(TRIM(employment_status)) = ?', ['regular'])
                ->orWhere(fn (Builder $active) => $active
                    ->whereRaw('LOWER(TRIM(employment_status)) IN (?, ?)', ['active', 'on leave'])
                    ->where(fn (Builder $regular) => $regular->where('leave_regular_eligible', true)
                        ->orWhere(fn (Builder $inferred) => $inferred->whereNull('leave_regular_eligible')->where('appointment_status', 'P'))));
        })->where(function (Builder $query) {
            $query->whereNull('leave_regular_eligible')->orWhere('leave_regular_eligible', true);
        });
    }

    public static function run(string $month): int
    {
        if (! preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month)
            || $month >= now('Asia/Manila')->format('Y-m')) {
            throw ValidationException::withMessages(['month' => 'Choose a completed month in YYYY-MM format.']);
        }

        $rates = [];
        foreach (LeaveLedger::SOURCES as $source) {
            $rate = LeaveSettings::value("monthly_{$source}_rate");
            if ($rate === null || ! preg_match('/^[0-9]{1,3}(\.[0-9]{1,3})?$/D', $rate)) {
                throw ValidationException::withMessages(['month' => "Set a valid monthly {$source} accrual rate first."]);
            }
            $rates[$source] = (int) round((float) $rate * LeaveDayTypes::UNITS_PER_CREDIT);
        }
        $start = Carbon::parse($month.'-01', 'Asia/Manila');
        $end = $start->copy()->endOfMonth()->startOfDay();
        $count = 0;
        foreach (self::regularEmployees()->lazyById() as $employee) {
            $serviceStart = max($employee->date_hired?->toDateString() ?? '', $employee->date_regularized?->toDateString() ?? '');
            if ($serviceStart > $end->toDateString()) {
                continue;
            }
            $days = $serviceStart <= $start->toDateString()
                ? 30
                : (int) Carbon::parse($serviceStart, 'Asia/Manila')->diffInDays($end) + 1;
            $credits = array_map(fn (int $rate) => LeaveCreditConversion::serviceDays($days, $rate), $rates);
            $count += LeaveLedger::accrue($employee, $month, $credits);
        }

        return $count;
    }
}
