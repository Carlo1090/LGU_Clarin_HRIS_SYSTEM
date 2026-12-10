<?php

namespace App\Attendance\Services;

use App\Models\AttendanceCorrection;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EmployeeAttendanceMonth
{
    public function __construct(
        private ScheduleResolver $schedules,
        private AttendanceRecomputer $attendance,
        private PunchClassifier $classifier,
    ) {}

    /** @param list<string> $openStatuses */
    public function forEmployee(Employee $employee, string $month, array $openStatuses): array
    {
        $start = Carbon::parse($month.'-01');
        $end = $start->copy()->endOfMonth();
        $from = $start->toDateString();
        $to = $end->toDateString();

        $manual = $employee->attendanceRecords()->whereBetween('attendance_date', [$from, $to])
            ->latest('id')->get()->unique('attendance_date')->keyBy('attendance_date');
        $corrections = $employee->attendanceCorrections()->forWorkDates($from, $to)
            ->with('attendanceRecord:id,attendance_date')->latest('id')->get()
            ->groupBy(fn (AttendanceCorrection $row): string => $row->work_date
                ?? $row->attendanceRecord?->attendance_date ?? substr($row->proposed_time_in ?? '', 0, 10));

        $earlyDays = $this->attendance->earlyDays();
        $lateDays = $this->attendance->lateDays();
        $firstPunchDate = $start->copy()->subDays($earlyDays);
        $lastPunchDate = $end->copy()->addDays($lateDays);
        $firstSchedule = $firstPunchDate->copy()->subDays($lateDays)->toDateString();
        $lastSchedule = $lastPunchDate->copy()->addDays($earlyDays)->toDateString();
        $schedules = $this->schedules->forPeriod($employee->id, $firstSchedule, $lastSchedule);
        $windows = [];
        foreach (Carbon::parse($firstSchedule)->daysUntil($lastSchedule) as $date) {
            $key = $date->toDateString();
            $windows[$key] = isset($schedules[$key]) ? $this->classifier->boundaries($key, $schedules[$key]) : null;
        }
        $punches = AttendancePunch::query()->included()->ownedBy($employee->id)
            ->whereBetween('punched_at', [$firstPunchDate->startOfDay(), $lastPunchDate->endOfDay()])
            ->orderBy('punched_at')->orderBy('id')->pluck('punched_at')
            ->groupBy(function (string $timestamp) use ($employee, &$windows): string {
                return $this->attendance->workDateFor($employee->id, $timestamp, $windows);
            });

        $punctuality = config('attendance.self_service_punctuality');
        $days = [];
        $summary = ['days_with_punches' => 0, 'minutes_worked' => 0, 'needs_review' => 0, 'corrections_pending' => 0];
        for ($date = $end->copy()->startOfDay(); $date->gte($start); $date->subDay()) {
            $key = $date->toDateString();
            $record = $manual->get($key);
            $timestamps = $punches->get($key, collect())->all();
            $requests = $corrections->get($key, collect());
            if ($record === null && $timestamps === [] && $requests->isEmpty()) {
                continue;
            }
            $pending = $requests->whereIn('status', $openStatuses);
            $day = $this->day($key, $record, $timestamps, $schedules[$key] ?? null, $requests, $pending, $punctuality);
            $days[] = $day;
            $summary['days_with_punches'] += (int) ($day['first_punch'] !== null);
            $summary['minutes_worked'] += $day['minutes_worked'] ?? 0;
            $summary['needs_review'] += (int) ($day['review_reason'] !== null && $pending->isEmpty());
            $summary['corrections_pending'] += $pending->count();
        }

        $lastImport = AttendancePunch::query()->included()
            ->whereExists(fn ($imports) => $imports->selectRaw('1')->from('attendance_imports')
                ->where('status', 'completed')
                ->where(fn ($batch) => $batch->whereColumn('attendance_imports.id', 'attendance_punches.attendance_import_id')
                    ->orWhereColumn('attendance_imports.id', 'attendance_punches.import_batch_id')))
            ->max('punched_at');

        return [
            'month' => $month,
            'days' => $days,
            'summary' => $summary,
            'meta' => [
                'last_import_date' => $lastImport === null ? null : substr($lastImport, 0, 10),
                'holidays' => (object) DB::table('attendance_holidays')->whereBetween('date', [$from, $to])->pluck('name', 'date')->all(),
                'punctuality' => $punctuality,
            ],
        ];
    }

    /**
     * @param  list<string>  $timestamps
     * @param  Collection<int, AttendanceCorrection>  $requests
     * @param  Collection<int, AttendanceCorrection>  $pending
     */
    private function day(string $date, ?AttendanceRecord $record, array $timestamps, ?array $schedule, Collection $requests, Collection $pending, bool $punctuality): array
    {
        $recorded = array_filter([
            'am_in' => $record?->time_in, 'am_out' => $record?->am_out,
            'pm_in' => $record?->pm_in, 'pm_out' => $record?->time_out,
        ]);
        $overrides = $requests->where('status', 'approved')->reverse()
            ->whereNotNull('slot')->whereNotNull('proposed_at')->pluck('proposed_at', 'slot')->all();
        $manual = $record !== null && $overrides === [];
        $reference = $schedule ?? PunchClassifier::DAYTIME_REFERENCE;
        $bounds = $this->classifier->boundaries($date, $reference);
        $raw = array_map(fn (string $time): array => ['punched_at' => $time], $timestamps);
        $result = $this->classifier->classify($raw, $reference, $date, $overrides, $recorded);
        $slots = $manual ? array_replace(array_fill_keys(AttendanceCorrection::SLOTS, null), $recorded) : $result['slots'];
        $expected = $manual && ! isset($recorded['am_out'], $recorded['pm_in'])
            ? ['am_in', 'pm_out'] : AttendanceCorrection::SLOTS;
        $missing = array_diff($expected, array_keys(array_filter($slots)));
        $offDuty = $manual && in_array(str_replace([' ', '-'], '_', strtolower(trim($record->status))), [
            'leave', 'on_leave', 'holiday', 'rest_day', 'day_off',
        ], true);
        $minutes = match (true) {
            $offDuty || $missing !== [] => null,
            $manual => $record->total_hours === null ? null : (int) round($record->total_hours * 60),
            default => $this->workedMinutes($slots),
        };
        $review = match (true) {
            $offDuty, $minutes !== null, $manual && $missing === [] => null,
            $recorded === [] && $timestamps === [] && $overrides === [] => 'no_punches',
            in_array('pm_in', $missing, true) && in_array('pm_out', $missing, true) => 'no_afternoon',
            in_array('am_in', $missing, true) && in_array('am_out', $missing, true) => 'no_morning',
            $missing !== [] => 'missing_punches',
            default => 'inconsistent_punches',
        };
        $correction = $pending->first() ?? $requests->first();
        $status = match (true) {
            $pending->isNotEmpty() => 'correction_pending',
            in_array($correction?->status, ['approved', 'rejected', 'returned'], true) => 'correction_'.$correction->status,
            $review !== null => 'needs_review',
            $offDuty => 'no_record',
            default => 'complete',
        };

        $clock = fn (?string $timestamp): ?string => $timestamp === null ? null : substr($timestamp, -8);
        $times = $timestamps === [] ? array_values($recorded) : $timestamps;
        sort($times);
        $punches = array_map(function (string $time) use ($bounds, $result, $clock): array {
            $slot = $this->classifier->slotForTimestamp($time, $bounds);
            if (substr($time, -8) >= '18:00:00'
                && ($slot === null || ($slot === 'pm_out' && $result['slots']['pm_out'] !== $time))) {
                $slot = 'evening';
            }

            return ['time' => $clock($time), 'slot' => $slot ?? 'other'];
        }, $timestamps);

        $metrics = $punctuality && $schedule !== null && ! $offDuty
            ? ($manual ? $this->classifier->classify([], $schedule, $date, recordedSlots: $recorded) : $result)
            : null;

        return [
            'date' => $date,
            'punches' => $punches,
            'slots' => array_map($clock, $slots),
            'expected_slots' => $offDuty ? [] : $expected,
            'first_punch' => $clock($times[0] ?? null),
            'last_punch' => count($times) > 1 ? $clock(end($times)) : null,
            'minutes_worked' => $minutes,
            'status' => $status,
            'review_reason' => $review,
            'correction' => $correction === null ? null : ['id' => $correction->id, 'status' => $correction->status],
            ...($punctuality ? [
                'late_minutes' => $metrics === null ? null : $metrics['late_minutes_am'] + $metrics['late_minutes_pm'],
                'undertime_minutes' => $metrics['undertime_minutes'] ?? null,
            ] : []),
        ];
    }

    /** @param array<string, string|null> $slots */
    private function workedMinutes(array $slots): ?int
    {
        $ordered = array_values(array_map(fn (string $time): int => Carbon::parse($time)->timestamp, $slots));
        [$amIn, $amOut, $pmIn, $pmOut] = $ordered;

        return $amIn <= $amOut && $amOut <= $pmIn && $pmIn <= $pmOut
            ? intdiv($amOut - $amIn + $pmOut - $pmIn, 60)
            : null;
    }
}
