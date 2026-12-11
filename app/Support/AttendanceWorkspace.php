<?php

namespace App\Support;

use App\Attendance\Models\AttendanceDaily;
use App\Http\Controllers\Hris\AttendanceCorrectionController;
use App\Models\AttendanceCorrection;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\TravelOrder;

class AttendanceWorkspace
{
    /** @return list<string> */
    public static function months(bool $includeManual = false, bool $includeExcluded = false): array
    {
        $months = AttendancePunch::query()->when(! $includeExcluded, fn ($query) => $query->included())
            ->selectRaw('SUBSTR(punched_at, 1, 7) as month')->distinct()->pluck('month');
        if ($includeManual) {
            $months = $months->merge(AttendanceRecord::query()
                ->selectRaw('SUBSTR(attendance_date, 1, 7) as month')->distinct()->pluck('month'))
                ->merge(AttendanceDaily::query()
                    ->selectRaw('SUBSTR(work_date, 1, 7) as month')->distinct()->pluck('month'));
        }
        $current = now(config('attendance.timezone'))->startOfMonth();
        for ($offset = 0; $offset < 12; $offset++) {
            $months->push($current->copy()->subMonths($offset)->format('Y-m'));
        }

        return array_values($months->unique()->sortDesc()->all());
    }

    /** @return array{corrections: int, officialBusiness: int} */
    public static function pending(string $from, string $to): array
    {
        return [
            'corrections' => AttendanceCorrection::query()->forWorkDates($from, $to)
                ->whereIn('status', AttendanceCorrectionController::OPEN_STATUSES)->count(),
            'officialBusiness' => TravelOrder::query()->where('status', 'pending')
                ->where('departure_date', '<=', $to)->where('return_date', '>=', $from)->count(),
        ];
    }
}
