<?php

namespace App\Leave;

use App\Models\Employee;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class LeaveSettings
{
    /** @return Builder<Employee> */
    public static function onBehalfEmployees(): Builder
    {
        $employees = Employee::query();

        return config('leave.hrmo_can_file_for_any_employee')
            ? $employees->whereRaw('LOWER(employment_status) = ?', ['active'])
            : $employees->whereNull('user_id')->whereNotExists(
                User::query()->selectRaw('1')->whereColumn('users.employee_id', 'employees.id')->toBase()
            );
    }

    public static function onBehalfEmployeeMessage(): string
    {
        return config('leave.hrmo_can_file_for_any_employee')
            ? 'Choose an active employee.'
            : 'Choose an employee without a linked system account.';
    }

    public static function enabled(string $key): bool
    {
        return filter_var(self::value($key) ?? 'true', FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true;
    }

    public static function value(string $key): ?string
    {
        return SystemSetting::query()->where('key', 'leave.'.$key)->where('is_active', true)->value('value');
    }

    public const DEFAULT_MAX_DATES = 90;

    public const MAX_SUPPORTED_DATES = 366;

    public static function maxDates(): int
    {
        return filter_var(self::value('max_dates_per_application'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_SUPPORTED_DATES],
        ]) ?: self::DEFAULT_MAX_DATES;
    }

    /** @return list<int> */
    public static function workingWeekdays(): array
    {
        $days = json_decode(self::value('working_weekdays') ?? 'null', true);

        return is_array($days) && $days !== [] ? array_values($days) : [1, 2, 3, 4, 5];
    }

    public static function isWorkingDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, self::workingWeekdays(), true);
    }
}
