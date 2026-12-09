<?php

namespace App\Attendance\Services;

use App\Models\AttendancePunch;

class DailyPunchDisplay
{
    public static function isProblem(int $count): bool
    {
        return $count > 0 && $count !== AttendancePunch::DTR_PUNCH_COUNT;
    }

    public static function hasProblemOn(int $employeeId, string $date): bool
    {
        return self::isProblem(AttendancePunch::query()->included()->ownedBy($employeeId)
            ->whereBetween('punched_at', [$date.' 00:00:00', $date.' 23:59:59'])->count());
    }

    /**
     * @param  list<string>  $orderedTimes
     * @return array{}|array{amIn: string, amOut: string, pmIn: string, pmOut: string}
     */
    public static function slots(array $orderedTimes): array
    {
        if (count($orderedTimes) !== AttendancePunch::DTR_PUNCH_COUNT) {
            return [];
        }

        [$amIn, $amOut, $pmIn, $pmOut] = $orderedTimes;

        return compact('amIn', 'amOut', 'pmIn', 'pmOut');
    }

    /** @param list<string> $orderedTimes */
    public static function workedMinutes(array $orderedTimes): ?int
    {
        $slots = self::slots($orderedTimes);
        if ($slots === []) {
            return null;
        }

        $seconds = array_map(static function (string $time): int {
            [$hours, $minutes, $seconds] = explode(':', $time);

            return (int) $hours * 3600 + (int) $minutes * 60 + (int) $seconds;
        }, $slots);

        return intdiv($seconds['amOut'] - $seconds['amIn'] + $seconds['pmOut'] - $seconds['pmIn'], 60);
    }
}
