<?php

namespace App\Attendance\Services;

use App\Attendance\Contracts\EmployeeDirectory;
use App\Attendance\Models\DepartmentSchedule;
use App\Attendance\Models\EmployeeScheduleOverride;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * @phpstan-type ResolvedSchedule array{schedule_source: 'override'|'department', schedule_id: int, am_in: string, am_out: string, pm_in: string, pm_out: string, grace_minutes: int, crosses_midnight: bool}
 */
class ScheduleResolver
{
    public function __construct(private EmployeeDirectory $employees) {}

    /** @return ResolvedSchedule|null */
    public function resolve(int $employeeId, string $date): ?array
    {
        $workDate = Carbon::parse($date)->toDateString();

        $override = EmployeeScheduleOverride::query()
            ->where('employee_id', $employeeId)
            ->where('effective_from', '<=', $workDate)
            ->where(function ($query) use ($workDate) {
                $query->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $workDate);
            })
            ->latest('effective_from')
            ->latest('id')
            ->first();

        if ($override) {
            return $this->payload('override', $override);
        }

        $employee = $this->employees->find($employeeId);
        $departmentId = $employee['department_id'] ?? null;
        if ($departmentId === null) {
            return null;
        }

        $department = DepartmentSchedule::query()
            ->where('department_id', $departmentId)
            ->where('effective_from', '<=', $workDate)
            ->where(function ($query) use ($workDate) {
                $query->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $workDate);
            })
            ->latest('effective_from')
            ->latest('id')
            ->first();

        return $department ? $this->payload('department', $department) : null;
    }

    /** @return array<string, ResolvedSchedule> */
    public function forPeriod(int $employeeId, string $start, string $end): array
    {
        $overrides = $this->overlapping(EmployeeScheduleOverride::query()->where('employee_id', $employeeId), $start, $end);
        $departmentId = $this->employees->find($employeeId)['department_id'] ?? null;
        $department = $departmentId === null ? [] : $this->overlapping(
            DepartmentSchedule::query()->where('department_id', $departmentId), $start, $end,
        );
        $candidates = [...$overrides, ...$department];

        $schedules = [];
        foreach (Carbon::parse($start)->daysUntil($end) as $date) {
            foreach ($candidates as $candidate) {
                if (Carbon::parse($candidate->effective_from)->lte($date)
                    && ($candidate->effective_to === null || Carbon::parse($candidate->effective_to)->gte($date))) {
                    $source = $candidate instanceof EmployeeScheduleOverride ? 'override' : 'department';
                    $schedules[$date->toDateString()] = $this->payload($source, $candidate);
                    break;
                }
            }
        }

        return $schedules;
    }

    /**
     * @param  Builder<EmployeeScheduleOverride>|Builder<DepartmentSchedule>  $query
     * @return list<EmployeeScheduleOverride|DepartmentSchedule>
     */
    private function overlapping(Builder $query, string $start, string $end): array
    {
        return array_values($query->where('effective_from', '<=', $end)
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $start))
            ->latest('effective_from')->latest('id')->get()->all());
    }

    /** @return ResolvedSchedule */
    private function payload(string $source, DepartmentSchedule|EmployeeScheduleOverride $schedule): array
    {
        $scheduleSource = $source === 'override' ? 'override' : 'department';

        return [
            'schedule_source' => $scheduleSource,
            'schedule_id' => (int) $schedule->id,
            'am_in' => substr((string) $schedule->am_in, 0, 5),
            'am_out' => substr((string) $schedule->am_out, 0, 5),
            'pm_in' => substr((string) $schedule->pm_in, 0, 5),
            'pm_out' => substr((string) $schedule->pm_out, 0, 5),
            'grace_minutes' => (int) $schedule->grace_minutes,
            'crosses_midnight' => (bool) $schedule->crosses_midnight,
        ];
    }
}
