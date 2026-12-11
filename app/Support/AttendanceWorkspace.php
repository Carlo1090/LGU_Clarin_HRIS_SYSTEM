<?php

namespace App\Support;

use App\Http\Controllers\Hris\AttendanceCorrectionController;
use App\Models\AttendanceCorrection;
use App\Models\TravelOrder;

class AttendanceWorkspace
{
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
