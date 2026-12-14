<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Models\AttendanceDaily;
use App\Attendance\Services\AttendanceRecomputer;
use App\Leave\LeaveCalendar;
use App\Models\AttendancePunch;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @phpstan-type SlotPunch array{id: int, time: string, is_duplicate: bool, primary: bool, slot: string}
 * @phpstan-type RawPunch array{id: int, punched_at: string, punch_state: int|null, verify_mode: int|null, verify_label: string, device_id: int|null, work_code: int|null, derived_slot: string|null, is_duplicate: bool, flags: array<string, bool|string>}
 * @phpstan-type DailyRow array{
 *     key: string,
 *     machine_user_id: int,
 *     date: string,
 *     employee_id: int|null,
 *     employee_name: string|null,
 *     employee_number: string|null,
 *     department_name: string|null,
 *     slots: array{AM_IN: list<SlotPunch>, LUNCH_OUT: list<SlotPunch>, PM_IN: list<SlotPunch>, PM_OUT: list<SlotPunch>},
 *     punches: list<RawPunch>,
 *     flags: array{missing: bool, missing_slots: list<string>, no_schedule: bool, duplicate: bool, pin_verify: bool, unlinked: bool},
 *     flag_labels: list<string>
 * }
 */
class DailyPunchController
{
    private const SLOT_NAMES = ['am_in' => 'AM_IN', 'am_out' => 'LUNCH_OUT', 'pm_in' => 'PM_IN', 'pm_out' => 'PM_OUT'];

    public function index(Request $request): Response
    {
        Gate::authorize('view-hris-resource', 'attendance');
        $sessionKey = 'attendance.daily_filters.'.$request->user()->id;
        $explicit = $request->hasAny(['start_date', 'end_date', 'employee', 'department', 'flags_only'])
            || ($request->has('month') && ! $request->has('month_default'));
        if (! $explicit && ($saved = $request->session()->get($sessionKey))) {
            if (isset($saved['employee']) && ! Employee::query()->whereKey($saved['employee'])->exists()) {
                unset($saved['employee']);
            }
            if (isset($saved['department']) && ! Department::query()->whereKey($saved['department'])->exists()) {
                unset($saved['department']);
            }

            return to_route('hris.attendance.daily-punches.index', $saved)
                ->header('Cache-Control', 'private, no-store');
        }
        $data = $this->pageData($request);
        unset($data['allRows']);
        $bounds = AttendancePunch::query()->included()->toBase()
            ->selectRaw('MIN(punched_at) AS first_punch, MAX(punched_at) AS last_punch')->first();
        $data['dataRange'] = $bounds?->last_punch === null ? null : [
            'from' => substr($bounds->first_punch, 0, 10),
            'to' => substr($bounds->last_punch, 0, 10),
        ];
        if ($explicit) {
            $request->session()->put($sessionKey, array_filter($data['filters'], static fn ($value) => $value !== null));
        }

        $response = Inertia::render('hris/daily-punches', $data)->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function dateFromGroupKey(string $key): string
    {
        $parts = explode('|', $key);

        return $parts[count($parts) - 1];
    }

    private function linkedEmployee(?AttendancePunch $punch): ?Employee
    {
        $employee = $punch?->getRelationValue('effectiveEmployee');

        return $employee instanceof Employee ? $employee : null;
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('view-hris-resource', 'attendance');
        $data = $this->pageData($request);
        $xml = $this->workbook($data['allRows'], $data['filters']['start_date'].' to '.$data['filters']['end_date'], $data['timezone']);
        $filename = 'attendance-punches-'.$data['filters']['start_date'].'-to-'.$data['filters']['end_date'].'.xml';

        return response()->streamDownload(
            static fn () => print $xml,
            $filename,
            ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8'],
        );
    }

    /**
     * @return array{
     *     rows: array{data: list<DailyRow>, current_page: int, last_page: int, total: int, links: list<array{url: string|null, label: string, active: bool}>},
     *     allRows: list<DailyRow>,
     *     filters: array{start_date: string, end_date: string, employee: int|null, department: int|null, flags_only: string|null},
     *     employees: Collection<int, array{id: int, name: string}>,
     *     departments: Collection<int, array{id: int, name: string}>,
     *     canManage: bool,
     *     departmentUnavailable: bool,
     *     timezone: string
     * }
     */
    private function pageData(Request $request): array
    {
        $user = $request->user();
        $input = $request->validate([
            'start_date' => ['sometimes', 'required', 'date_format:Y-m-d', 'regex:/^[1-9][0-9]{3}-/'],
            'end_date' => ['sometimes', 'required', 'date_format:Y-m-d', 'regex:/^[1-9][0-9]{3}-/'],
            'month' => ['sometimes', 'required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'employee' => ['nullable', 'integer', 'min:1', 'exists:employees,id'],
            'department' => ['nullable', 'integer', 'min:1', 'exists:departments,id'],
            'flags_only' => ['nullable', 'in:missing,no_schedule,duplicate,pin_verify,unlinked'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        if (isset($input['start_date'], $input['end_date']) && $input['start_date'] > $input['end_date']) {
            throw ValidationException::withMessages(['end_date' => 'End date must be on or after the start date.']);
        }

        $attendance = app(AttendanceRecomputer::class);
        $owner = DB::raw(AttendancePunch::employeeIdSql());
        $query = AttendancePunch::query()->included()->withEffectiveEmployee()
            ->with('effectiveEmployee.department')
            ->when(isset($input['employee']), fn (Builder $builder) => $builder->ownedBy((int) $input['employee']))
            ->when(isset($input['department']), fn (Builder $builder) => $builder->whereIn($owner, Employee::query()->select('id')->where('department_id', $input['department'])))
            ->orderBy('machine_user_id')->orderBy('punched_at')->orderBy('id');

        $windows = [];
        $workDateFor = function (AttendancePunch $punch) use ($attendance, &$windows): string {
            $employee = $this->linkedEmployee($punch);
            if ($employee === null) {
                return substr($punch->punched_at, 0, 10);
            }

            $windows[$employee->id] ??= [];

            return $attendance->workDateFor($employee->id, $punch->punched_at, $windows[$employee->id]);
        };
        $fallbackDate = now(config('attendance.timezone'))->toDateString();
        $explicitMonth = $request->has('month_default') ? null : ($input['month'] ?? null);
        if (! isset($input['start_date']) && ! isset($input['end_date']) && $explicitMonth === null) {
            $latest = AttendancePunch::query()->included()->withEffectiveEmployee()->latest('punched_at')->first();
            $fallbackDate = $latest === null ? $fallbackDate : $workDateFor($latest);
        }
        $monthStart = ($explicitMonth ?? substr($fallbackDate, 0, 7)).'-01';
        $startDate = (string) ($input['start_date'] ?? $input['end_date'] ?? $monthStart);
        $endDate = (string) ($input['end_date'] ?? $input['start_date'] ?? Date::parse($monthStart)->endOfMonth()->toDateString());

        $groups = $query->whereBetween('punched_at', [
            Date::parse($startDate)->subDays($attendance->earlyDays())->startOfDay(),
            Date::parse($endDate)->addDays($attendance->lateDays())->endOfDay(),
        ])->get()
            ->groupBy(fn (AttendancePunch $punch): string => ($this->linkedEmployee($punch) === null
                ? 'machine-'.$punch->machine_user_id
                : 'employee-'.$this->linkedEmployee($punch)->id).'|'.$workDateFor($punch))
            ->filter(fn ($group, string $key): bool => $this->dateFromGroupKey($key) >= $startDate && $this->dateFromGroupKey($key) <= $endDate);
        $calendar = $this->calendarContext($groups);
        $employeeScope = Employee::query()->select('id')
            ->when(isset($input['employee']), fn ($query) => $query->whereKey($input['employee']))
            ->when(isset($input['department']), fn ($query) => $query->where('department_id', $input['department']));
        $absent = AttendanceDaily::query()
            ->where(fn ($query) => $query->where('status', 'absent')->orWhereNotNull('flags->correction_slots'))
            ->whereBetween('work_date', [$startDate, $endDate])
            ->whereIn('employee_id', clone $employeeScope)->get(['employee_id', 'work_date']);
        $leaveDates = LeaveCalendar::approvedForEmployees($employeeScope->pluck('id'), $startDate, $endDate);
        $employeesById = Employee::query()->with('department:id,name')
            ->whereKey([...$absent->pluck('employee_id')->all(), ...array_keys($leaveDates)])->get()->keyBy('id');
        $absentEmployees = [];
        foreach ($absent as $entry) {
            $employee = $employeesById->get($entry->employee_id);
            if ($employee === null) {
                continue;
            }
            $key = 'employee-'.$employee->id.'|'.$entry->work_date->toDateString();
            if (! $groups->has($key)) {
                $groups->put($key, collect());
                $absentEmployees[$key] = $employee;
            }
        }

        foreach ($leaveDates as $employeeId => $dates) {
            $employee = $employeesById->get($employeeId);
            if ($employee === null) {
                continue;
            }
            foreach (array_keys($dates) as $date) {
                $key = 'employee-'.$employeeId.'|'.$date;
                if (! $groups->has($key)) {
                    $groups->put($key, collect());
                    $absentEmployees[$key] = $employee;
                }
            }
        }

        $rows = $groups->map(function (Collection $dayPunches, string $key) use ($calendar, $attendance, $absentEmployees, $leaveDates): array {
            $date = $this->dateFromGroupKey($key);
            $employee = $absentEmployees[$key] ?? $this->linkedEmployee($dayPunches->first());
            $machineUserId = $dayPunches->first()->machine_user_id ?? $employee?->biometric_id;
            $day = $employee === null ? null : $attendance->employeeDay($employee->id, $date);
            $leave = $leaveDates[$employee?->id][$date] ?? null;
            $slots = array_fill_keys(self::SLOT_NAMES, []);
            $correctionTimes = [];
            $missing = [];
            foreach (self::SLOT_NAMES as $field => $slot) {
                if (in_array($field, $day['flags']['correction_slots'] ?? [], true)) {
                    $timestamp = $day['slots'][$field];
                    $correctionTimes[$slot] = substr($timestamp, 0, 10) === $date ? substr($timestamp, 11) : $timestamp;
                }
                if ($leave === null && ($day['flags']['missing_'.$field] ?? false)) {
                    $missing[] = $slot;
                }
            }

            $assigned = collect($day['punches'] ?? [])->keyBy('id');
            $allPunches = [];
            foreach ($dayPunches as $punch) {
                $assignment = $assigned->get($punch->id);
                $field = $assignment['slot'] ?? null;
                $slot = self::SLOT_NAMES[$field] ?? null;
                $duplicate = $assignment['merged_duplicate'] ?? false;
                if ($slot !== null && $punch->punched_at === $day['slots'][$field]) {
                    $slots[$slot][] = [
                        'id' => $punch->id,
                        'time' => substr($punch->punched_at, 0, 10) === $date ? substr($punch->punched_at, 11) : $punch->punched_at,
                        'is_duplicate' => false,
                        'primary' => true,
                        'slot' => $slot,
                    ];
                }
                $verifyMode = $punch->verify_mode ?? $punch->raw_5;
                $allPunches[] = [
                    'id' => $punch->id,
                    'punched_at' => $punch->punched_at,
                    'punch_state' => $punch->raw_status ?? $punch->punch_state ?? $punch->raw_4,
                    'verify_mode' => $verifyMode,
                    'verify_label' => $verifyMode === 1 ? 'Fingerprint' : ($verifyMode === 0 ? 'PIN' : 'Mode '.$verifyMode),
                    'device_id' => $punch->device_id ?? $punch->raw_3,
                    'work_code' => $punch->work_code ?? $punch->raw_6,
                    'derived_slot' => $slot,
                    'is_duplicate' => $duplicate,
                    'flags' => $duplicate ? ['duplicate_merged' => true] : [],
                ];
            }

            $flags = [
                'missing' => $missing !== [],
                'missing_slots' => $missing,
                'no_schedule' => $leave === null && ($day['status'] ?? null) === 'no_schedule',
                'duplicate' => (bool) ($day['flags']['duplicate_merged'] ?? false),
                'pin_verify' => in_array(0, array_column($allPunches, 'verify_mode'), true),
                'unlinked' => $employee === null,
            ];
            $labels = array_map(fn (string $slot): string => 'Missing '.$slot, $missing);
            foreach (['no_schedule' => 'No schedule', 'duplicate' => 'Duplicate merged', 'pin_verify' => 'PIN verification', 'unlinked' => 'Unlinked machine ID'] as $flag => $label) {
                if ($flags[$flag]) {
                    $labels[] = $label;
                }
            }

            if ($leave !== null && $leave !== 'whole') {
                $labels[] = 'Leave portion: '.strtoupper($leave);
            }

            return [
                'key' => $key,
                'machine_user_id' => (int) $machineUserId,
                'date' => $date,
                'employee_id' => $employee?->id,
                'employee_name' => $employee ? "{$employee->last_name}, {$employee->first_name}" : null,
                'employee_number' => $employee?->employee_number,
                'department_name' => $employee?->department?->name,
                'slots' => $slots,
                'correction_times' => (object) $correctionTimes,
                'punches' => $allPunches,
                'flags' => $flags,
                'flag_labels' => [...$labels, ...($calendar[0][$date] ?? []), ...($calendar[$employee?->id][$date] ?? [])],
                'status' => $leave === null ? ($day['status'] ?? null) : 'on_leave',
                'late_minutes_am' => $day['late_minutes_am'] ?? null,
                'late_minutes_pm' => $day['late_minutes_pm'] ?? null,
                'undertime_minutes' => $day['undertime_minutes'] ?? null,
                'schedule_source' => $day['schedule_source'] ?? null,
                'schedule_id' => $day['schedule_id'] ?? null,
            ];
        })->values();

        if (($input['flags_only'] ?? null) !== null) {
            $filter = $input['flags_only'];
            $rows = $rows->filter(fn (array $row): bool => match ($filter) {
                'unlinked' => $row['flags']['unlinked'],
                'missing' => $row['flags']['missing'],
                default => (bool) $row['flags'][$filter],
            })->values();
        }

        $page = (int) ($input['page'] ?? 1);
        $perPage = 25;
        $lastPage = max(1, (int) ceil($rows->count() / $perPage));
        $firstLink = max(1, $page - 2);
        $lastLink = min($lastPage, $page + 2);
        $filters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'employee' => isset($input['employee']) ? (int) $input['employee'] : null,
            'department' => isset($input['department']) ? (int) $input['department'] : null,
            'flags_only' => $input['flags_only'] ?? null,
        ];
        $pageUrl = static function (int $number) use ($request, $filters): string {
            $query = [...$filters, 'page' => $number];

            return $request->url().'?'.http_build_query($query);
        };
        $links = [[
            'url' => $page > 1 ? $pageUrl($page - 1) : null,
            'label' => '&laquo; Previous',
            'active' => false,
        ]];
        for ($number = $firstLink; $number <= $lastLink; $number++) {
            $links[] = ['url' => $pageUrl($number), 'label' => (string) $number, 'active' => $number === $page];
        }
        $links[] = [
            'url' => $page < $lastPage ? $pageUrl($page + 1) : null,
            'label' => 'Next &raquo;',
            'active' => false,
        ];
        $paginated = [
            'data' => array_values($rows->slice(($page - 1) * $perPage, $perPage)->all()),
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $rows->count(),
            'links' => $links,
        ];

        $departments = Department::query()
            ->orderBy('name')->get(['id', 'name'])->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->name,
            ]);
        $employees = Employee::query()
            ->when(isset($input['department']), fn (Builder $builder) => $builder->where('department_id', $input['department']))
            ->orderBy('last_name')->orderBy('first_name')
            ->get(['id', 'employee_number', 'first_name', 'last_name'])
            ->map(fn (Employee $employee): array => [
                'id' => $employee->id,
                'name' => "{$employee->last_name}, {$employee->first_name} ({$employee->employee_number})",
            ]);

        $data = [
            'rows' => $paginated,
            'filters' => $filters,
            'employees' => $employees,
            'departments' => $departments,
            'departmentUnavailable' => false,
            'canManage' => $user->can('manage-hris-resource', 'attendance'),
            'timezone' => (string) config('attendance.timezone', 'Asia/Manila'),
        ];
        $data['allRows'] = array_values($rows->all());

        return $data;
    }

    /**
     * @param  Collection<array-key, EloquentCollection<int, AttendancePunch>>  $groups
     * @return array<int, array<string, list<string>>>
     */
    private function calendarContext(Collection $groups): array
    {
        $employeeIds = $groups->flatten(1)->map(fn (AttendancePunch $punch): ?int => $this->linkedEmployee($punch)?->id)->filter()->unique()->values();
        $dates = $groups->keys()->map(fn (string|int $key): string => $this->dateFromGroupKey((string) $key))->unique()->values();
        if ($employeeIds->isEmpty() || $dates->isEmpty()) {
            return [];
        }
        $start = $dates->min();
        $end = $dates->max();
        $result = [];

        foreach (DB::table('attendance_holidays')->whereBetween('date', [$start, $end])->get(['date', 'name']) as $holiday) {
            $result[0][$holiday->date][] = 'Holiday: '.$holiday->name;
        }

        foreach (DB::table('travel_orders')->whereIn('employee_id', $employeeIds)->where('status', 'approved')
            ->where('departure_date', '<=', $end)->where('return_date', '>=', $start)->get(['employee_id', 'departure_date', 'return_date']) as $travel) {
            foreach ($dates as $date) {
                if ($travel->departure_date <= $date && $travel->return_date >= $date) {
                    $result[$travel->employee_id][$date][] = 'Approved travel order';
                }
            }
        }

        $departmentIds = $groups->flatten(1)->map(fn (AttendancePunch $punch): ?int => $this->linkedEmployee($punch)?->department_id)->filter()->unique();
        $schedules = DB::table('attendance_schedules')
            ->where('effective_from', '<=', $end)
            ->where(fn ($query) => $query->whereNull('effective_until')->orWhere('effective_until', '>=', $start))
            ->where(function ($query) use ($employeeIds, $departmentIds): void {
                $query->whereIn('employee_id', $employeeIds);
                if ($departmentIds->isNotEmpty()) {
                    $query->orWhereIn('department_id', $departmentIds);
                }
            })->orderBy('effective_from')->get();

        foreach ($groups as $key => $punches) {
            $employee = $this->linkedEmployee($punches->first());
            if ($employee === null) {
                continue;
            }
            $date = $this->dateFromGroupKey($key);
            $applicable = $schedules->filter(fn ($schedule): bool => $schedule->effective_from <= $date
                && ($schedule->effective_until === null || $schedule->effective_until >= $date)
                && ($schedule->employee_id === $employee->id || ($schedule->employee_id === null && $schedule->department_id === $employee->department_id)))
                ->sortByDesc(fn ($schedule): string => ($schedule->employee_id === $employee->id ? '1' : '0').$schedule->effective_from)
                ->first();
            if ($applicable === null) {
                continue;
            }
            $workdays = json_decode($applicable->workdays, true);
            if (! is_array($workdays)) {
                continue;
            }
            $localDate = Date::parse($date);
            $day = strtolower($localDate->format('l'));
            $dayNumber = (string) $localDate->dayOfWeek;
            $dayNames = array_map(static fn ($value): string => strtolower((string) $value), $workdays);
            $dayNumbers = array_map('strval', $workdays);
            $worksToday = in_array($day, $dayNames, true)
                || in_array($dayNumber, $dayNumbers, true)
                || in_array($localDate->dayOfWeek, $workdays, true);
            if (! $worksToday) {
                $result[$employee->id][$date][] = 'Scheduled non-working day';
            }
        }

        return $result;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function workbook(array $rows, string $period, string $timezone): string
    {
        $daily = [['Employee', 'Employee No.', 'Department', 'Date', 'Morning in', 'Morning / lunch out', 'Afternoon in', 'Afternoon / evening out', 'AM late (min)', 'PM late (min)', 'Undertime (min)', 'Status', 'Schedule', 'Flags']];
        $raw = [['Employee', 'Employee No.', 'Machine User ID', 'Date and Time', 'Punch State', 'Verify Mode', 'Device ID', 'Work Code', 'Derived Slot', 'Duplicate', 'Flags']];

        foreach ($rows as $row) {
            $slotValues = [];
            foreach (self::SLOT_NAMES as $slot) {
                $slotValues[$slot] = $row['correction_times']->{$slot} ?? implode(', ', array_column($row['slots'][$slot], 'time'));
            }
            $daily[] = [
                $row['employee_name'] ?? 'Unlinked ID '.$row['machine_user_id'],
                $row['employee_number'] ?? '',
                $row['department_name'] ?? '',
                $row['date'],
                $slotValues['AM_IN'],
                $slotValues['LUNCH_OUT'],
                $slotValues['PM_IN'],
                $slotValues['PM_OUT'],
                (string) ($row['late_minutes_am'] ?? ''),
                (string) ($row['late_minutes_pm'] ?? ''),
                (string) ($row['undertime_minutes'] ?? ''),
                $row['status'] ?? '',
                $row['schedule_id'] === null ? '' : $row['schedule_source'].' #'.$row['schedule_id'],
                implode('; ', $row['flag_labels']),
            ];
            foreach ($row['punches'] as $punch) {
                $raw[] = [
                    $row['employee_name'] ?? 'Unlinked ID '.$row['machine_user_id'],
                    $row['employee_number'] ?? '',
                    (string) $row['machine_user_id'],
                    $punch['punched_at'],
                    (string) ($punch['punch_state'] ?? ''),
                    $punch['verify_label'],
                    (string) ($punch['device_id'] ?? ''),
                    (string) ($punch['work_code'] ?? ''),
                    (string) ($punch['derived_slot'] ?? ''),
                    $punch['is_duplicate'] ? 'Yes' : 'No',
                    implode(', ', array_map(
                        static fn (string|int $key, mixed $value): string => is_bool($value) ? (string) $key : $key.': '.$value,
                        array_keys($punch['flags']),
                        array_values($punch['flags']),
                    )),
                ];
            }
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            .'<Styles>'
            .'<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center" ss:WrapText="1"/><Font ss:FontName="Arial" ss:Size="11" ss:Color="#183028"/></Style>'
            .'<Style ss:ID="Title"><Font ss:Size="15" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#174934" ss:Pattern="Solid"/></Style>'
            .'<Style ss:ID="Note"><Font ss:Color="#416052"/></Style>'
            .'<Style ss:ID="Group"><Font ss:Bold="1"/><Interior ss:Color="#DCEBE2" ss:Pattern="Solid"/></Style>'
            .'<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#286049" ss:Pattern="Solid"/></Style>'
            .'<Style ss:ID="Stripe"><Interior ss:Color="#F0F6F2" ss:Pattern="Solid"/></Style>'
            .'</Styles>'
            .$this->worksheet('Daily Punches', "$period | $timezone", $daily,
                [145, 90, 125, 81, 78, 94, 78, 100, 65, 65, 72, 94, 105, 170],
                ['Employee and date' => 4, 'Scheduled punch slots' => 4, 'Time exceptions (minutes)' => 3, 'Status and review' => 3],
            )
            .$this->worksheet('Raw Punches', "$period | $timezone", $raw,
                [145, 90, 86, 120, 75, 85, 65, 70, 85, 66, 170],
                ['Employee and timestamp' => 4, 'Device details' => 4, 'Review details' => 3],
            )
            .'</Workbook>';
    }

    /**
     * @param  list<list<string>>  $rows
     * @param  list<int>  $widths
     * @param  array<string, int>  $groups
     */
    private function worksheet(string $name, string $subtitle, array $rows, array $widths, array $groups): string
    {
        $columns = count($widths);
        $xml = '<Worksheet ss:Name="'.$this->xml($name).'"><Table ss:DefaultRowHeight="19">';
        foreach ($widths as $width) {
            $xml .= '<Column ss:AutoFitWidth="0" ss:Width="'.$width.'"/>';
        }
        $xml .= '<Row ss:Height="28">'.$this->cell($name, 'Title', $columns).'</Row>'
            .'<Row ss:Height="22">'.$this->cell($subtitle, 'Note', $columns).'</Row>'
            .'<Row ss:Height="23">';
        foreach ($groups as $label => $span) {
            $xml .= $this->cell($label, 'Group', $span);
        }
        $xml .= '</Row>';

        foreach ($rows as $index => $row) {
            $style = $index === 0 ? 'Header' : ($index % 2 === 1 ? 'Stripe' : 'Default');
            $xml .= $index === 0 ? '<Row ss:Height="34">' : '<Row>';
            foreach ($row as $value) {
                $xml .= $this->cell($value, $style);
            }
            $xml .= '</Row>';
        }

        $hasRecords = count($rows) > 1;
        if (! $hasRecords) {
            $xml .= '<Row ss:Height="25">'.$this->cell('No attendance punches match the selected filters.', 'Note', $columns).'</Row>';
        }

        $xml .= '</Table><WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">';
        if ($hasRecords) {
            $xml .= '<FreezePanes/><FrozenNoSplit/><SplitHorizontal>4</SplitHorizontal><TopRowBottomPane>4</TopRowBottomPane><ActivePane>2</ActivePane>';
        }
        $xml .= '<DoNotDisplayGridlines/></WorksheetOptions>';

        if ($hasRecords) {
            $xml .= '<AutoFilter x:Range="R4C1:R'.(count($rows) + 3).'C'.$columns.'" xmlns="urn:schemas-microsoft-com:office:excel"/>';
        }

        return $xml.'</Worksheet>';
    }

    private function cell(string $value, string $style, int $span = 1): string
    {
        $merge = $span > 1 ? ' ss:MergeAcross="'.($span - 1).'"' : '';

        return '<Cell ss:StyleID="'.$style.'"'.$merge.'><Data ss:Type="String">'.$this->xml($value).'</Data></Cell>';
    }

    private function xml(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
