<?php

namespace App\Leave;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveDayTypes
{
    public const UNITS_PER_CREDIT = 1000;

    /** @param list<array{date: string, portion: string, day_type?: string}> $rows
     * @return list<array{date: string, portion: string, day_type: string, credit_value: float}>
     */
    public static function snapshot(array $rows): array
    {
        $types = DB::table('leave_day_types')->where('is_active', true)->get()->keyBy('code');

        return array_map(function (array $row) use ($types): array {
            $code = $row['day_type'] ?? match ($row['portion']) {
                'am' => 'regular_am',
                'pm' => 'regular_pm',
                default => 'regular',
            };
            $type = $types->get($code);
            if ($type === null) {
                throw ValidationException::withMessages(['dates' => 'Choose an active leave day type for '.$row['date'].'.']);
            }

            return [
                'date' => $row['date'], 'portion' => $type->portion,
                'day_type' => $code, 'credit_value' => (float) $type->credit_value,
            ];
        }, $rows);
    }
}
