<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Models\AttendanceDaily;
use App\Attendance\Services\AttendanceRecomputer;
use App\Attendance\Services\DailyPunchDisplay;
use App\Attendance\Services\PunchClassifier;
use App\Attendance\Services\ScheduleResolver;
use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DailyTimeRecordController extends Controller
{
    private const MAYOR_NAME_SETTING = 'attendance.dtr_mayor_name';

    public function __invoke(Request $request, Employee $employee, ScheduleResolver $schedules, PunchClassifier $classifier, AttendanceRecomputer $attendanceDays): Response|JsonResponse
    {
        $user = $request->user();
        $selfService = $user->role?->name === 'Employee';

        if ($selfService) {
            abort_unless($user->employee_id === $employee->id && $employee->user_id === $user->id, 403);
        } else {
            Gate::authorize('view-hris-resource', 'attendance');
        }

        $filters = $request->validate([
            'month' => ['sometimes', 'required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'period' => ['sometimes', 'required', 'in:full,first,second'],
        ]);

        $attendance = $employee->attendanceRecords();
        $punches = AttendancePunch::query()->included()->ownedBy($employee->id);
        $workspace = ! $selfService && ! $request->wantsJson();
        $month = $filters['month'] ?? null;
        $period = $filters['period'] ?? 'full';
        $latestDate = null;
        if ($month === null) {
            $lastPunch = (clone $punches)->max('punched_at');
            $windows = [];
            $latestDate = max(
                (clone $attendance)->max('attendance_date'),
                $lastPunch ? $attendanceDays->workDateFor($employee->id, $lastPunch, $windows) : null,
            );
        }
        $calendar = Date::parse($month ? $month.'-01' : ($latestDate ?? now(config('attendance.timezone'))))->startOfMonth();
        $from = $calendar->toDateString();
        $to = $calendar->endOfMonth()->toDateString();
        $punchesByDate = $attendanceDays->recordedPunchesByWorkDate($employee->id, $from, $to);
        if ($workspace && ! isset($filters['period'])) {
            $latestDate ??= max(
                (clone $attendance)->whereBetween('attendance_date', [$from, $to])->max('attendance_date'),
                $punchesByDate === [] ? null : max(array_keys($punchesByDate)),
            );
            $period = $latestDate && (int) substr($latestDate, -2) <= 15 ? 'first' : 'second';
        }
        $firstDay = $period === 'second' ? 16 : 1;
        $lastDay = $period === 'first' ? 15 : $calendar->daysInMonth;
        $periodLabel = $period === 'full'
            ? $calendar->format('F Y')
            : $calendar->format('F')." {$firstDay}–{$lastDay}, ".$calendar->year;
        $startDate = $calendar->day($firstDay)->toDateString();
        $endDate = $calendar->day($lastDay)->toDateString();
        $records = $attendance
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->latest('id')
            ->get(['attendance_date', 'time_in', 'am_out', 'pm_in', 'time_out', 'status'])
            ->unique('attendance_date')
            ->keyBy(fn (AttendanceRecord $record) => (int) substr($record->attendance_date, -2))
            ->map(fn (AttendanceRecord $record) => [
                'amIn' => $record->time_in ? Date::parse($record->time_in)->format('H:i') : null,
                'amOut' => $record->am_out ? Date::parse($record->am_out)->format('H:i') : null,
                'pmIn' => $record->pm_in ? Date::parse($record->pm_in)->format('H:i') : null,
                'pmOut' => $record->time_out ? Date::parse($record->time_out)->format('H:i') : null,
                'slotTimes' => [
                    'amIn' => $record->time_in ? Date::parse($record->time_in)->format('H:i:s') : null,
                    'amOut' => $record->am_out ? Date::parse($record->am_out)->format('H:i:s') : null,
                    'pmIn' => $record->pm_in ? Date::parse($record->pm_in)->format('H:i:s') : null,
                    'pmOut' => $record->time_out ? Date::parse($record->time_out)->format('H:i:s') : null,
                ],
                'remarks' => $record->status === 'present' ? null : ucfirst(str_replace('_', ' ', $record->status)),
            ])->all();

        $punchTimes = collect($punchesByDate)
            ->filter(fn (array $times, string $date) => $date >= $startDate && $date <= $endDate)
            ->mapWithKeys(fn (array $times, string $date) => [
                (int) substr($date, 8, 2) => array_map(fn (string $time) => substr($time, 11, 8), $times),
            ]);
        $punchProblems = [];
        foreach ($punchTimes as $day => $times) {
            $slots = DailyPunchDisplay::slots($times);
            if (DailyPunchDisplay::isProblem(count($times))) {
                $punchProblems[$day] = true;

                continue;
            }
            $records[$day] = [
                ...($records[$day] ?? []),
                ...array_map(fn (string $time) => substr($time, 0, 5), $slots),
                'slotTimes' => $slots,
            ];
        }

        $leaves = $employee->leaveApplications()->with('leaveType:id,code,name')
            ->where('status', 'approved')->where('start_date', '<=', $endDate)->where('end_date', '>=', $startDate)
            ->orderBy('id')->get();
        foreach ($leaves as $leave) {
            $remark = $leave->leaveType?->code ?: $leave->leaveType?->name ?: 'On leave';
            foreach (Date::parse(max($startDate, $leave->start_date))->daysUntil(min($endDate, $leave->end_date)) as $date) {
                $records[$date->day]['remarks'] = $remark;
                $records[$date->day]['approvedRemark'] = $remark;
            }
        }

        $corrected = AttendanceDaily::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startDate, $endDate])->whereNotNull('flags->correction_slots')->get();
        $approvals = $employee->attendanceCorrections()->with('approvedBy:id,name')
            ->whereBetween('work_date', [$startDate, $endDate])->where('status', 'approved')
            ->whereNotNull('slot')->whereNotNull('proposed_at')->orderBy('id')->get()->groupBy('work_date');
        $labels = ['am_in' => 'AM in', 'am_out' => 'AM out', 'pm_in' => 'PM in', 'pm_out' => 'PM out'];
        foreach ($corrected as $day) {
            $notes = $approvals->get($day->work_date->toDateString(), collect())->keyBy('slot')
                ->map(fn (AttendanceCorrection $approval) => sprintf(
                    '%s %s corrected by %s on %s',
                    $labels[$approval->slot] ?? 'Attendance slot',
                    Date::parse($approval->proposed_at)->format('H:i'),
                    $approval->approvedBy->name ?? 'an unavailable approver',
                    $approval->approved_at ? Date::parse($approval->approved_at)->timezone('Asia/Manila')->format('Y-m-d') : 'an unrecorded date',
                ));
            $number = $day->work_date->day;
            $slotTimes = [
                'amIn' => $day->am_in_at?->format('H:i:s'),
                'amOut' => $day->am_out_at?->format('H:i:s'),
                'pmIn' => $day->pm_in_at?->format('H:i:s'),
                'pmOut' => $day->pm_out_at?->format('H:i:s'),
            ];
            $orderedSlots = DailyPunchDisplay::slots($punchTimes->get($number, []));
            if ($orderedSlots !== []) {
                foreach (['am_in' => 'amIn', 'am_out' => 'amOut', 'pm_in' => 'pmIn', 'pm_out' => 'pmOut'] as $slot => $name) {
                    $slotTimes[$name] = $notes->has($slot) ? ($slotTimes[$name] ?? $orderedSlots[$name]) : $orderedSlots[$name];
                }
            }
            $records[$number] = [
                ...array_map(fn (?string $time) => $time === null ? null : substr($time, 0, 5), $slotTimes),
                'slotTimes' => $slotTimes,
                'remarks' => $records[$number]['remarks'] ?? null,
                'approvedRemark' => $records[$number]['approvedRemark'] ?? null,
                'correctionNotes' => (object) $notes->all(),
            ];
            if ($day->am_in_at && $day->am_out_at && $day->pm_in_at && $day->pm_out_at) {
                unset($punchProblems[$number]);
            }
        }

        $givenNames = implode(' ', array_filter([$employee->first_name, $employee->middle_name, $employee->suffix]));
        $assigned = $schedules->forPeriod($employee->id, $startDate, $endDate);
        $reviewSlots = [];
        foreach (array_keys($punchProblems) as $day) {
            $date = $calendar->copy()->day($day)->toDateString();
            $punchesForDay = array_map(fn (string $time) => ['punched_at' => $time], $punchesByDate[$date]);
            // Use standard daytime slots for the preview when no work schedule is assigned.
            $schedule = $assigned[$date] ?? PunchClassifier::DAYTIME_REFERENCE;
            $slots = $classifier->classify($punchesForDay, $schedule, $date)['slots'];
            $reviewSlots[$day] = array_map(fn (?string $time) => $time === null ? null : substr($time, 11, 5), $slots);
        }

        $preview = [
            'name' => "{$employee->last_name}, {$givenNames}",
            'month' => $calendar->format('Y-m'),
            'period' => $period,
            'periodLabel' => $periodLabel,
            'records' => (object) $records,
            'punchTimes' => (object) $punchTimes->all(),
            'punchProblems' => (object) $punchProblems,
            'reviewSlots' => (object) $reviewSlots,
            'mayorName' => $this->mayorName(),
            'mayorSettingsUrl' => Gate::allows('manage-hris-resource', 'system-settings')
                ? route('hris.attendance.dtr.mayor.update', absolute: false)
                : null,
            'hasSchedule' => $assigned !== [],
            'scheduleEmployeeId' => Gate::allows('manage-attendance-schedules') ? $employee->id : null,
            'correctionsUrl' => AttendanceCorrectionController::available($user)
                ? route('hris.attendance-corrections.index', ['employee' => $employee->id, 'month' => $calendar->format('Y-m')], false)
                : null,
            'previewUrl' => route('hris.attendance.dtr', $employee, false),
            'backUrl' => $selfService
                ? route('hris.portal', ['page' => 'my-attendance', 'month' => $calendar->format('Y-m')], false)
                : route('hris.resources.index', $workspace
                    ? ['resource' => 'attendance', 'month' => $calendar->format('Y-m'), 'period' => $period]
                    : 'attendance', false),
        ];

        $startSchedule = $assigned[$startDate] ?? null;
        if ($startSchedule && count($assigned) === $lastDay - $firstDay + 1 && ! array_filter($assigned, fn (array $schedule) => $schedule !== $startSchedule)) {
            $preview['officialHours'] = sprintf('%s–%s / %s–%s', $startSchedule['am_in'], $startSchedule['am_out'], $startSchedule['pm_in'], $startSchedule['pm_out']);
        }

        if ($workspace) {
            $preview['workspace'] = [
                'employeeNumber' => $employee->employee_number,
                'biometricId' => $employee->biometric_id,
                'department' => $employee->department?->name,
                'reviewDays' => (object) collect($punchProblems)->mapWithKeys(fn (bool $problem, int $day) => [
                    $calendar->copy()->day($day)->toDateString() => 'incomplete',
                ])->all(),
                'importUrl' => $request->user()->can('manage-hris-resource', 'attendance')
                    ? route('hris.attendance-logs.index', ['month' => $calendar->format('Y-m')], false)
                    : null,
            ];
        }

        return $request->wantsJson()
            ? response()->json($preview)->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept')
            : Inertia::render('hris/daily-time-record', $preview);
    }

    public function updateMayor(Request $request): JsonResponse
    {
        Gate::authorize('manage-hris-resource', 'system-settings');

        $data = $request->validate(['mayor_name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/']]);
        $name = $data['mayor_name'];

        DB::transaction(function () use ($request, $name): void {
            $setting = SystemSetting::query()->updateOrCreate(['key' => self::MAYOR_NAME_SETTING], [
                'value' => $name,
                'category' => 'attendance',
                'description' => 'Municipal Mayor name printed on Civil Service Form 48.',
                'is_active' => true,
            ]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'attendance.dtr_mayor_updated',
                'model_type' => SystemSetting::class,
                'model_id' => $setting->id,
            ]);
        });

        return response()->json(['mayorName' => $name]);
    }

    private function mayorName(): string
    {
        $name = SystemSetting::query()->where('key', self::MAYOR_NAME_SETTING)->where('is_active', true)->value('value');

        return $name ?: 'Engr. Eugeniano E. Ibarra';
    }

    public function demo(Request $request): Response|JsonResponse
    {
        $selfService = $request->user()->role?->name === 'Employee';
        if (! $selfService) {
            Gate::authorize('view-hris-resource', 'attendance');
        }

        $preview = [
            'demo' => true,
            'name' => 'Reyes, Alex M.',
            'periodLabel' => 'October 16–31, 2026',
            'officialHours' => '08:00–12:00 / 13:00–17:00',
            'mayorName' => $this->mayorName(),
            'records' => [
                17 => ['remarks' => 'Saturday'],
                18 => ['remarks' => 'Sunday'],
                19 => ['amIn' => '07:55', 'amOut' => '12:02', 'pmIn' => '12:58', 'pmOut' => '17:05'],
                20 => ['amIn' => '07:57', 'amOut' => '12:00', 'pmIn' => '12:59', 'pmOut' => '16:40', 'undertimeHours' => 0, 'undertimeMinutes' => 20],
                21 => ['amIn' => '07:56', 'amOut' => '12:00', 'remarks' => 'PM vacation leave'],
                22 => ['remarks' => 'Sick leave'],
            ],
            'backUrl' => $selfService
                ? route('hris.portal', 'my-attendance', false)
                : route('hris.resources.index', 'attendance', false),
        ];

        return $request->wantsJson()
            ? response()->json($preview)->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept')
            : Inertia::render('hris/daily-time-record', $preview);
    }
}
