<?php

namespace App\Leave;

use Illuminate\Support\Facades\DB;

class LeaveCreditConversion
{
    public static function serviceDays(int $days, int $monthlyUnits): int
    {
        if ($days <= 0) {
            return 0;
        }

        $tableUnits = self::lookup('service_days', min(30, $days));
        $fullMonthUnits = self::lookup('service_days', 30);

        return (int) round($tableUnits * $monthlyUnits / $fullMonthUnits);
    }

    public static function time(int $hours, int $minutes, int $workdayMinutes): int
    {
        if ($workdayMinutes !== 480) {
            $total = ($hours * 60 + $minutes) * LeaveDayTypes::UNITS_PER_CREDIT;

            return intdiv(2 * $total + $workdayMinutes - 1, 2 * $workdayMinutes);
        }

        return intdiv($hours, 8) * self::lookup('hours', 8)
            + self::lookup('hours', $hours % 8) + self::lookup('minutes', $minutes);
    }

    private static function lookup(string $basis, int $quantity): int
    {
        if ($quantity === 0) {
            return 0;
        }

        return (int) DB::table('leave_credit_reference_values')->where('basis', $basis)
            ->where('quantity', $quantity)->firstOrFail()->units;
    }
}
