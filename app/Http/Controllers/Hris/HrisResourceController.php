<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Models\AttendanceDaily;
use App\Attendance\Models\DepartmentSchedule;
use App\Attendance\Services\AttendanceRecomputer;
use App\Attendance\Services\ScheduleResolver;
use App\Casts\EmployeeIdentifier;
use App\Http\Controllers\Controller;
use App\Http\Responses\EmployeePasswordSlips;
use App\Leave\LeaveForm;
use App\Leave\LeaveWorkflow;
use App\Leave\TravelForm;
use App\Leave\TravelWorkflow;
use App\Models\Announcement;
use App\Models\AttendanceCorrection;
use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeePrivacyNoticeAcceptance;
use App\Models\EmployeePrivacyNoticeVersion;
use App\Models\EmployeeProfileDraft;
use App\Models\EmployeeProfileRevision;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\PlantillaItem;
use App\Models\Position;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\TravelOrder;
use App\Models\User;
use App\Services\EmployeeAccountCreator;
use App\Support\AttendanceWorkspace;
use App\Support\EmployeeImportTemplate;
use App\Support\HrisPasswordConfirmation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class HrisResourceController extends Controller
{
    private const EMPLOYMENT_STATUS_OPTIONS = [
        'job order' => 'Job Order', 'regular' => 'Regular',
        'contract of service' => 'Contract of Service',
    ];

    private const WITHOUT_APPOINTMENT = ['job order', null];

    private const APPOINTMENT_STATUS_OPTIONS = [
        'P' => 'Permanent', 'E' => 'Elected', 'T' => 'Temporary', 'S' => 'Substitute',
        'CT' => 'Coterminous', 'PA' => 'Presidential Appointee', 'FT' => 'Fixed Term',
    ];

    private const PLANTILLA_FIELDS = [
        ['name' => 'organizational_unit', 'label' => 'Organizational Unit'],
        ['name' => 'item_number', 'label' => 'Item Number'],
        ['name' => 'position_title', 'label' => 'Position Title'],
        ['name' => 'salary_grade', 'label' => 'Salary Grade'],
        ['name' => 'authorized_annual_salary', 'label' => 'Authorized Annual Salary'],
        ['name' => 'actual_annual_salary', 'label' => 'Actual Annual Salary'],
        ['name' => 'step', 'label' => 'Step'],
        ['name' => 'area_code', 'label' => 'Area Code'],
        ['name' => 'area_type', 'label' => 'Area Type'],
        ['name' => 'level', 'label' => 'Level'],
        ['name' => 'last_name', 'label' => 'Last Name'],
        ['name' => 'first_name', 'label' => 'First Name'],
        ['name' => 'middle_name', 'label' => 'Middle Name'],
        ['name' => 'sex', 'label' => 'Sex'],
        ['name' => 'date_of_birth', 'label' => 'Date of Birth'],
        ['name' => 'age', 'label' => 'Age'],
        ['name' => 'tin', 'label' => 'TIN'],
        ['name' => 'date_of_original_appointment', 'label' => 'Date of Original Appointment'],
        ['name' => 'date_of_last_promotion_appointment', 'label' => 'Date of Last Promotion/Appointment'],
        ['name' => 'appointment_status', 'label' => 'Status'],
        ['name' => 'civil_service_eligibility', 'label' => 'Civil Service Eligibility'],
        ['name' => 'comment_annotation', 'label' => 'Comment/Annotation'],
        ['name' => 'pwd', 'label' => 'PWD (Y)'],
        ['name' => 'indigenous_people', 'label' => 'Indigenous People (Y)'],
        ['name' => 'solo_parent_id_number', 'label' => 'Solo Parent (ID Number)'],
        ['name' => 'abolished', 'label' => 'Abolished'],
        ['name' => 'dissolved', 'label' => 'Dissolved'],
        ['name' => 'gsis_bp_number', 'label' => 'GSIS BP Number'],
        ['name' => 'position_classification', 'label' => 'Position Classification'],
    ];

    private const RESOURCES = [
        'roles' => [
            'title' => 'Roles',
            'model' => Role::class,
            'fields' => [
                ['name' => 'name', 'label' => 'Role name', 'type' => 'text', 'required' => true],
                ['name' => 'guard_name', 'label' => 'Guard', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ],
            'rules' => ['name' => 'required|string|max:255', 'guard_name' => 'required|string|max:255', 'description' => 'nullable|string'],
            'unique' => ['name'],
        ],
        'departments' => [
            'title' => 'Departments',
            'model' => Department::class,
            'fields' => [
                ['name' => 'name', 'label' => 'Department name', 'type' => 'text', 'required' => true],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => true],
                ['name' => 'parent_department_id', 'label' => 'Parent department', 'type' => 'select', 'options' => 'departments'],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ],
            'rules' => ['name' => 'required|string|max:255', 'code' => 'required|string|max:255', 'parent_department_id' => 'nullable|exists:departments,id', 'description' => 'nullable|string'],
            'unique' => ['code'],
        ],
        'positions' => [
            'title' => 'Positions',
            'model' => Position::class,
            'fields' => [
                ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'options' => 'departments'],
                ['name' => 'title', 'label' => 'Position title', 'type' => 'text', 'required' => true],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => true],
                ['name' => 'job_grade', 'label' => 'Salary grade', 'type' => 'text'],
                ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox'],
            ],
            'rules' => ['department_id' => 'required|exists:departments,id', 'title' => 'required|string|max:255', 'code' => 'required|string|max:255', 'job_grade' => 'nullable|string|max:255', 'is_active' => 'boolean'],
            'unique' => ['code'],
        ],
        'plantilla-items' => [
            'title' => 'Plantilla items',
            'model' => PlantillaItem::class,
            'fields' => [
                ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'options' => 'departments'],
                ['name' => 'position_id', 'label' => 'Position', 'type' => 'select', 'required' => true, 'options' => 'positions'],
                ['name' => 'item_number', 'label' => 'Item number', 'type' => 'text'],
                ['name' => 'allocated_count', 'label' => 'Allocated positions', 'type' => 'number', 'required' => true],
                ['name' => 'filled_count', 'label' => 'Filled positions', 'type' => 'number', 'required' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'text', 'required' => true],
                ['name' => 'fiscal_year', 'label' => 'Fiscal year', 'type' => 'number', 'required' => true],
            ],
            'rules' => ['department_id' => 'required|exists:departments,id', 'position_id' => 'required|exists:positions,id', 'item_number' => 'nullable|string|max:255', 'allocated_count' => 'required|integer|min:0', 'filled_count' => 'required|integer|min:0', 'status' => 'required|string|max:255', 'fiscal_year' => 'required|integer|min:2000|max:2100'],
            'unique' => [],
        ],
        'employees' => [
            'title' => 'Employees',
            'model' => Employee::class,
            'fields' => [
                ['name' => 'employee_number', 'label' => 'Employee number', 'type' => 'text', 'required' => true],
                ['name' => 'first_name', 'label' => 'First name', 'type' => 'text', 'required' => true],
                ['name' => 'middle_name', 'label' => 'Middle name', 'type' => 'text'],
                ['name' => 'last_name', 'label' => 'Last name', 'type' => 'text', 'required' => true],
                ['name' => 'suffix', 'label' => 'Suffix', 'type' => 'text'],
                ['name' => 'gender', 'label' => 'Gender', 'type' => 'text'],
                ['name' => 'birth_date', 'label' => 'Birth date', 'type' => 'date'],
                ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'options' => 'departments'],
                ['name' => 'position_id', 'label' => 'Position', 'type' => 'select', 'options' => 'positions'],
                ['name' => 'employment_status', 'label' => 'Employment status', 'type' => 'select', 'options' => 'employment-statuses'],
                ['name' => 'appointment_status', 'label' => 'Appointment status', 'type' => 'select', 'options' => 'appointment-statuses'],
                ['name' => 'date_hired', 'label' => 'Date hired', 'type' => 'date'],
                ['name' => 'date_regularized', 'label' => 'Date regularized', 'type' => 'date'],
            ],
            'rules' => ['employee_number' => 'required|string|max:255', 'first_name' => 'required|string|max:255', 'middle_name' => 'nullable|string|max:255', 'last_name' => 'required|string|max:255', 'suffix' => 'nullable|string|max:255', 'gender' => 'nullable|string|max:255', 'birth_date' => 'nullable|date', 'department_id' => 'required|exists:departments,id', 'position_id' => 'nullable|exists:positions,id', 'appointment_status' => 'nullable|in:P,E,T,S,CT,PA,FT', 'employment_status' => 'required|string|max:255', 'date_hired' => 'nullable|date', 'date_regularized' => 'nullable|date'],
            'unique' => ['employee_number'],
        ],
        'attendance' => [
            'title' => 'Attendance records',
            'model' => AttendanceRecord::class,
            'fields' => [
                ['name' => 'employee_id', 'label' => 'Employee', 'type' => 'select', 'required' => true, 'options' => 'employees'],
                ['name' => 'attendance_date', 'label' => 'Attendance date', 'type' => 'date', 'required' => true],
                ['name' => 'time_in', 'label' => 'Time in', 'type' => 'datetime-local'],
                ['name' => 'time_out', 'label' => 'Time out', 'type' => 'datetime-local'],
                ['name' => 'total_hours', 'label' => 'Total hours', 'type' => 'number', 'required' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'text', 'required' => true],
                ['name' => 'source', 'label' => 'Source', 'type' => 'text', 'required' => true],
                ['name' => 'overtime_hours', 'label' => 'Overtime hours', 'type' => 'number', 'required' => true],
            ],
            'rules' => ['employee_id' => 'required|exists:employees,id', 'attendance_date' => 'required|date', 'time_in' => 'nullable|date', 'time_out' => 'nullable|date|after_or_equal:time_in', 'total_hours' => 'required|numeric|min:0', 'status' => 'required|string|max:255', 'source' => 'required|string|max:255', 'overtime_hours' => 'required|numeric|min:0'],
            'unique' => [],
        ],
        'leave-types' => [
            'title' => 'Leave types',
            'model' => LeaveType::class,
            'fields' => [
                ['name' => 'name', 'label' => 'Leave name', 'type' => 'text', 'required' => true],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => true],
                ['name' => 'credit_source', 'label' => 'Credit source', 'type' => 'select', 'options' => [
                    ['value' => 'none', 'label' => 'None'], ['value' => 'vacation', 'label' => 'Vacation'], ['value' => 'sick', 'label' => 'Sick'],
                ]],
                ['name' => 'default_days', 'label' => 'Default days', 'type' => 'number', 'required' => true],
                ['name' => 'is_paid', 'label' => 'Paid leave', 'type' => 'checkbox'],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox'],
            ],
            'rules' => ['name' => 'required|string|max:255', 'code' => 'required|string|max:255', 'default_days' => 'required|integer|min:0', 'credit_source' => 'sometimes|required|in:none,vacation,sick', 'is_paid' => 'boolean', 'description' => 'nullable|string', 'is_active' => 'boolean'],
            'unique' => ['code'],
        ],
        'leave-applications' => [
            'title' => 'Leave applications',
            'model' => LeaveApplication::class,
            'fields' => [
                ['name' => 'employee_id', 'label' => 'Employee', 'type' => 'select', 'required' => true, 'options' => 'employees'],
                ['name' => 'leave_type_id', 'label' => 'Leave type', 'type' => 'select', 'required' => true, 'options' => 'leave-types'],
                ['name' => 'short_dates', 'label' => 'Dates', 'type' => 'text'],
                ['name' => 'days_requested', 'label' => 'Days requested', 'type' => 'number', 'required' => true],
                ['name' => 'recommendation_remarks', 'label' => 'Remarks', 'type' => 'textarea'],
                ['name' => 'commutation', 'label' => 'Commutation requested', 'type' => 'checkbox'],
                ['name' => 'status', 'label' => 'Status', 'type' => 'text', 'required' => true],
            ],
            'rules' => [],
            'unique' => [],
        ],
        'payroll-periods' => [
            'title' => 'Payroll periods',
            'model' => PayrollPeriod::class,
            'fields' => [
                ['name' => 'code', 'label' => 'Period code', 'type' => 'text', 'required' => true],
                ['name' => 'start_date', 'label' => 'Start date', 'type' => 'date', 'required' => true],
                ['name' => 'end_date', 'label' => 'End date', 'type' => 'date', 'required' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'text', 'required' => true],
            ],
            'rules' => ['code' => 'required|string|max:255', 'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date', 'status' => 'required|string|max:255'],
            'unique' => ['code'],
        ],
        'payrolls' => [
            'title' => 'Payrolls',
            'model' => Payroll::class,
            'fields' => [
                ['name' => 'employee_id', 'label' => 'Employee', 'type' => 'select', 'required' => true, 'options' => 'employees'],
                ['name' => 'payroll_period_id', 'label' => 'Payroll period', 'type' => 'select', 'required' => true, 'options' => 'payroll-periods'],
                ['name' => 'gross_pay', 'label' => 'Gross pay', 'type' => 'number', 'required' => true],
                ['name' => 'net_pay', 'label' => 'Net pay', 'type' => 'number', 'required' => true],
                ['name' => 'status', 'label' => 'Status', 'type' => 'text', 'required' => true],
            ],
            'rules' => ['employee_id' => 'required|exists:employees,id', 'payroll_period_id' => 'required|exists:payroll_periods,id', 'gross_pay' => 'required|numeric|min:0', 'net_pay' => 'required|numeric|min:0', 'status' => 'required|string|max:255'],
            'unique' => [],
        ],
        'announcements' => [
            'title' => 'Announcements',
            'model' => Announcement::class,
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'content', 'label' => 'Message', 'type' => 'textarea', 'required' => true],
                ['name' => 'starts_at', 'label' => 'Starts at (Manila time)', 'type' => 'datetime-local'],
                ['name' => 'ends_at', 'label' => 'Ends at (Manila time)', 'type' => 'datetime-local'],
                ['name' => 'is_published', 'label' => 'Publish on dashboard (leave start empty to show immediately)', 'type' => 'checkbox'],
            ],
            'rules' => ['title' => 'required|string|max:255', 'content' => 'required|string', 'starts_at' => 'nullable|date_format:Y-m-d\TH:i', 'ends_at' => 'nullable|date_format:Y-m-d\TH:i', 'is_published' => 'boolean'],
            'unique' => [],
        ],
        'system-settings' => [
            'title' => 'System settings',
            'model' => SystemSetting::class,
            'fields' => [
                ['name' => 'key', 'label' => 'Setting key', 'type' => 'text', 'required' => true],
                ['name' => 'value', 'label' => 'Value', 'type' => 'textarea'],
                ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox'],
            ],
            'rules' => ['key' => 'required|string|max:255', 'value' => 'nullable|string', 'category' => 'required|string|max:255', 'description' => 'nullable|string', 'is_active' => 'boolean'],
            'unique' => ['key'],
        ],
    ];

    /** @return list<array{title: string, href: string}> */
    public static function navigation(): array
    {
        $items = [];

        foreach (self::RESOURCES as $key => $config) {
            if (Gate::allows('view-hris-resource', $key)) {
                $items[] = ['title' => $key === 'attendance' ? __('attendance_workspace.records') : $config['title'], 'href' => '/hris/'.$key];
                if ($key === 'leave-applications') {
                    $items[] = ['title' => 'Leave credits', 'href' => '/hris/leave/credits'];
                }
            }
        }

        if (auth()->user()?->role?->name === 'HRMO Head') {
            $items[] = ['title' => 'Travel permissions', 'href' => '/hris/roles'];
        }

        return $items;
    }

    private function attendanceOverview(Request $request, string $term, bool $canManageAttendance): Response
    {
        $filters = $request->validate([
            'month' => ['sometimes', 'required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            'workplace' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:complete,review,empty'],
        ]);
        $month = $filters['month'] ?? now(config('attendance.timezone'))->format('Y-m');
        $from = $month.'-01';
        $to = Date::parse($from)->endOfMonth()->toDateString();
        $range = [$from.' 00:00:00', $to.' 23:59:59'];
        $status = $filters['status'] ?? '';
        $workplace = isset($filters['workplace']) ? (int) $filters['workplace'] : null;
        $attendance = app(AttendanceRecomputer::class);
        $employees = Employee::query()
            ->when($workplace, fn ($query) => $query->where('department_id', $workplace))
            ->with([
                'department:id,name',
                'attendanceRecords' => fn ($query) => $query->whereBetween('attendance_date', [$from, $to])
                    ->latest('id')->select(['id', 'employee_id', 'attendance_date', 'time_in', 'time_out', 'status']),
            ])
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->select(['id', 'employee_number', 'first_name', 'last_name', 'suffix', 'department_id']);
        foreach (preg_split('/[\s,]+/u', $term, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $pattern = '%'.$part.'%';
            $employees->where(fn ($match) => $match->whereLike('first_name', $pattern)
                ->orWhereLike('last_name', $pattern)->orWhereLike('employee_number', $pattern));
        }

        $ownedPunches = AttendancePunch::query()->included()->whereBetween('punched_at', [
            Date::parse($from)->subDays($attendance->earlyDays())->toDateTimeString(),
            Date::parse($to)->addDays($attendance->lateDays())->endOfDay()->toDateTimeString(),
        ])->selectRaw(AttendancePunch::employeeIdSql().' as owner_id, punched_at');
        $punchesByOwner = [];
        foreach (DB::query()->fromSub($ownedPunches, 'owned_punches')
            ->whereIn('owner_id', (clone $employees)->reorder()->select('id'))
            ->select(['owner_id', 'punched_at'])->distinct()->orderBy('punched_at')->cursor() as $punch) {
            $punchesByOwner[$punch->owner_id][] = $punch->punched_at;
        }

        $counts = ['all' => 0, 'complete' => 0, 'review' => 0, 'empty' => 0];
        $rows = [];
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $matched = 0;
        foreach ($employees->lazy(100)->chunk(100) as $chunk) {
            $daily = AttendanceDaily::query()->whereIn('employee_id', $chunk->pluck('id'))
                ->whereBetween('work_date', [$from, $to])->get()->groupBy('employee_id');
            foreach ($chunk as $employee) {
                $timestamps = $punchesByOwner[$employee->id] ?? [];
                $workDates = $timestamps === [] ? [] : array_keys($attendance->recordedPunchesByWorkDate($employee->id, $from, $to, $timestamps));
                $summary = $attendance->reviewSummary($employee, $from, $to, $daily->get($employee->id, collect()), $workDates);
                $flagged = count($summary['flagged']);
                $classification = $flagged > 0 ? 'review' : ($summary['complete'] > 0 ? 'complete' : 'empty');
                $counts['all']++;
                $counts[$classification]++;
                if ($status !== '' && $classification !== $status) {
                    continue;
                }
                $matched++;
                if ($matched <= ($page - 1) * $perPage || count($rows) >= $perPage) {
                    continue;
                }
                $rows[$employee->id] = [
                    'id' => $employee->id,
                    'name' => trim("{$employee->last_name}, {$employee->first_name} {$employee->suffix}"),
                    'employee_number' => $employee->employee_number,
                    'department' => $employee->department?->name,
                    'status' => $classification,
                    'attendance_complete_days' => $summary['complete'],
                    'present_days' => $summary['present'],
                    'attendance_review_days' => $flagged,
                    'missing_days' => count(array_filter($summary['flagged'], fn (string $finding) => in_array($finding, ['incomplete', 'absent'], true))),
                    'late_minutes' => $summary['late_minutes'],
                    'undertime_minutes' => $summary['undertime_minutes'],
                    'requests_pending' => 0,
                ];
            }
        }

        if (AttendanceCorrectionController::available($request->user()) && $rows !== []) {
            $requests = AttendanceCorrection::query()->whereIn('employee_id', array_keys($rows))
                ->forWorkDates($from, $to)->whereIn('status', AttendanceCorrectionController::OPEN_STATUSES)
                ->selectRaw('employee_id, COUNT(*) as pending')->groupBy('employee_id')->pluck('pending', 'employee_id');
            foreach ($requests as $id => $pending) {
                $rows[$id]['requests_pending'] = (int) $pending;
            }
        }

        return Inertia::render('hris/resources/index', [
            'resource' => 'attendance',
            'title' => __('attendance_workspace.records'),
            'attendanceDirectory' => true,
            'attendanceMonth' => $month,
            'canManageAttendance' => $canManageAttendance,
            'filters' => ['q' => $term, 'status' => $status, 'workplace' => $workplace],
            'statusCounts' => $counts,
            'pendingCount' => function () use ($request, $from, $to): int {
                if (! AttendanceCorrectionController::available($request->user())) {
                    return 0;
                }

                return array_sum(AttendanceWorkspace::pending($from, $to));
            },
            'unlinkedMachineIds' => fn () => AttendancePunch::query()->included()->unassigned()->whereBetween('punched_at', $range)
                ->distinct()->count('machine_user_id'),
            'workplaces' => fn () => Department::query()->orderBy('name')->get(['id', 'name']),
            'records' => (new LengthAwarePaginator(array_values($rows), $matched, $perPage, $page, ['path' => $request->url()]))
                ->appends(['month' => $month] + $request->query()),
        ]);
    }

    public function index(Request $request, string $resource): Response
    {
        Gate::authorize('view-hris-resource', $resource);
        $config = $this->resourceConfig($resource);
        $search = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'column' => ['nullable', 'string', 'max:64'],
            'assign_biometric_id' => ['nullable', 'integer', 'between:1,4294967295'],
        ]);
        $term = trim($search['q'] ?? '');
        $column = $search['column'] ?? '';
        $assignBiometricId = isset($search['assign_biometric_id']) ? (int) $search['assign_biometric_id'] : null;
        if ($resource === 'plantilla-items') {
            $records = PlantillaItem::query()->with(['department', 'employee' => fn ($query) => $query->addSelect(['avatar' => Employee::accountAvatarQuery()])])
                ->when($term !== '', function ($query) use ($term, $column) {
                    $query->where(function ($match) use ($term, $column) {
                        foreach (['position' => 'position_title', 'item' => 'item_number', 'department' => 'department_name', 'grade' => 'salary_grade'] as $key => $attribute) {
                            if ($column === '' || $column === $key) {
                                $match->orWhereLike($attribute, '%'.$term.'%');
                            }
                        }
                        if ($column === '' || $column === 'department') {
                            $match->orWhereHas('department', fn ($office) => $office->whereLike('name', '%'.$term.'%')->orWhereLike('code', '%'.$term.'%'));
                        }
                        if ($column === '' || $column === 'employee') {
                            $match->orWhereHas('employee', fn ($person) => $person->whereLike('employee_number', '%'.$term.'%')->orWhereLike('first_name', '%'.$term.'%')->orWhereLike('last_name', '%'.$term.'%'));
                        }
                    });
                })->orderBy('item_number')->orderBy('id')->paginate(20)->withQueryString()->through(
                    fn (PlantillaItem $record) => ['id' => $record->id, 'department_code' => $record->department_code ?? $record->department?->code,
                        'department_name' => $record->department_name ?? $record->department?->name,
                        'employee_number' => $record->employee?->employee_number, 'avatar' => $record->employee?->avatar]
                        + collect(self::PLANTILLA_FIELDS)->mapWithKeys(fn (array $field) => [$field['name'] => $this->plantillaValue($record, $field['name'])])->all(),
                );

            return Inertia::render('hris/plantilla-items', [
                'title' => $config['title'],
                'fields' => self::PLANTILLA_FIELDS,
                'records' => $records,
            ]);
        }
        $canManageAttendance = in_array($resource, ['attendance', 'employees'], true) && Gate::allows('manage-hris-resource', 'attendance');
        $canLinkBiometricIds = $resource === 'employees' && in_array($request->user()->role?->name, ['HR Office', 'HRMO Head'], true);
        if ($resource === 'attendance' && $request->query('view') !== 'entries') {
            return $this->attendanceOverview($request, $term, $canManageAttendance);
        }

        $fields = $this->fieldsWithOptions($config['fields'], null);
        $model = $config['model'];
        $query = $model::query();
        if ($resource === 'employees' && $assignBiometricId !== null) {
            $query->whereNull('biometric_id');
        }

        if ($resource === 'departments') {
            $today = now(config('attendance.timezone'))->toDateString();
            $schedules = DepartmentSchedule::query()->where('effective_from', '<=', $today)
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $today))
                ->latest('effective_from')->latest('id')->get()->unique('department_id')->keyBy('department_id');
            $records = Department::query()->orderBy('name')->get()->map(fn (Department $department) => [
                'id' => $department->id, 'name' => $department->name, 'code' => $department->code,
                'parent_department_id' => $department->parent_department_id, 'description' => $department->description,
                'canManage' => in_array($department->code, array_keys(Department::PLANTILLA_OFFICES), true),
                'work_schedule' => $schedules->has($department->id) ? $this->scheduleHours($schedules->get($department->id)) : null,
            ]);
            $officeNames = $records->pluck('name', 'id');
            $fields = array_map(fn ($field) => $field['name'] === 'parent_department_id'
                ? array_merge($field, ['options' => $officeNames->map(fn ($label, $value) => compact('label', 'value'))->values()])
                : $field, $config['fields']);
            if ($term !== '') {
                $records = $records->filter(function ($row) use ($column, $term, $officeNames) {
                    $row['parent_department_id'] = $officeNames->get($row['parent_department_id']);
                    $values = $column === '' ? collect($row)->except('canManage') : collect($row)->only($column);

                    return $values->contains(fn ($value) => Str::contains((string) $value, $term, ignoreCase: true));
                })->values();
            }

            return Inertia::render('hris/resources/index', [
                'resource' => $resource, 'title' => $config['title'],
                'canManage' => false,
                'canManageSchedules' => Gate::allows('manage-attendance-schedules'),
                'records' => ['data' => $records, 'links' => []], 'editing' => null,
                'officeDirectory' => true,
                'fields' => [...$fields, ['name' => 'work_schedule', 'label' => 'Work schedule', 'type' => 'text']],
            ]);
        }

        $statusSummary = $resource === 'employees'
            ? (clone $query)->select('employment_status', DB::raw('count(*) as total'))->groupBy('employment_status')->orderByRaw("CASE LOWER(employment_status) WHEN 'active' THEN 1 WHEN 'on leave' THEN 2 WHEN 'inactive' THEN 3 WHEN 'terminated' THEN 4 ELSE 5 END")->orderBy('employment_status')->toBase()->get()
                ->map(fn ($status) => ['status' => self::EMPLOYMENT_STATUS_OPTIONS[$status->employment_status] ?? $status->employment_status ?? 'None', 'total' => $status->total])->values()
            : [];

        $employeeFilters = [];
        if ($resource === 'employees') {
            $employeeFilters = $request->validate([
                'status' => ['nullable', Rule::in(['active', 'on leave', 'job order'])],
                'department' => ['nullable', 'integer', 'min:1'],
                'no_biometric_id' => ['nullable', 'boolean'],
            ]);
            $employeeFilters += ['status' => null, 'department' => null, 'no_biometric_id' => false];
            $employeeFilters['noBiometricCount'] = $canLinkBiometricIds
                ? (clone $query)->whereNull('biometric_id')->count()
                : 0;
            if ($employeeFilters['status']) {
                $query->whereRaw('LOWER(employment_status) = ?', [$employeeFilters['status']]);
            }
            if ($employeeFilters['department']) {
                $query->where('department_id', $employeeFilters['department']);
            }
            $employeeFilters['no_biometric_id'] = $canLinkBiometricIds && (bool) $employeeFilters['no_biometric_id'];
            if ($employeeFilters['no_biometric_id']) {
                $query->whereNull('biometric_id');
            }
        }

        $reminders = collect();
        if ($resource === 'announcements') {
            $reminders = Announcement::query()->where('is_published', true)->where('audience', 'all')
                ->where('ends_at', '>', now())->get(['id', 'title', 'ends_at'])
                ->map(fn (Announcement $notice) => [
                    'id' => 'announcement-'.$notice->id,
                    'title' => $notice->title,
                    'category' => 'Announcement deadline',
                    'deadline' => Date::parse($notice->ends_at)->toISOString(),
                ]);

            if (Gate::allows('view-hris-resource', 'payroll-periods')) {
                $periods = PayrollPeriod::query()->whereNull('released_at')
                    ->where('end_date', '>=', now(Announcement::TIMEZONE)->toDateString())
                    ->get(['id', 'code', 'end_date']);
                foreach ($periods as $period) {
                    $reminders->push([
                        'id' => 'payroll-'.$period->id,
                        'title' => $period->code,
                        'category' => 'Payroll period end',
                        'deadline' => Date::parse($period->end_date, Announcement::TIMEZONE)->endOfDay()->toISOString(),
                    ]);
                }
            }
        }

        if ($term !== '') {
            $terms = $column === '' ? (preg_split($resource === 'employees' ? '/[\s,]+/u' : '/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [$term]) : [$term];
            foreach ($terms as $word) {
                if ($resource === 'employees' && $column === '') {
                    $query->where(fn ($match) => $match->whereLike('first_name', '%'.$word.'%')
                        ->orWhereLike('last_name', '%'.$word.'%')
                        ->orWhereLike('middle_name', '%'.$word.'%')
                        ->orWhereLike('employee_number', '%'.$word.'%'));

                    continue;
                }
                $query->where(function ($match) use ($fields, $column, $word, $resource) {
                    foreach ($fields as $field) {
                        $name = $field['name'];
                        if ($column !== '' && $column !== $name) {
                            continue;
                        }
                        $match->orWhereLike($name, '%'.$word.'%');
                        if ($name === 'recommendation_remarks' && $resource === 'leave-applications') {
                            $match->orWhereLike('recommendation', '%'.$word.'%')
                                ->orWhereHas('dates', fn ($days) => $days->whereLike('reason', '%'.$word.'%'));
                        }
                        if (isset($field['options']) && is_iterable($field['options'])) {
                            $values = collect($field['options'])->filter(fn ($option) => Str::contains((string) $option['label'], $word, ignoreCase: true))->pluck('value');
                            $match->orWhereIn($name, $values);
                        } elseif ($field['type'] === 'checkbox' && in_array(strtolower($word), ['yes', 'no'], true)) {
                            $match->orWhere($name, strtolower($word) === 'yes');
                        }
                    }
                    if ($column === '' || $column === 'id') {
                        $match->orWhereLike('id', '%'.$word.'%');
                    }
                });
            }
        }

        if ($resource === 'employees') {
            $query->with('department:id,name');
            $query->orderByRaw("CASE LOWER(employment_status) WHEN 'active' THEN 1 WHEN 'on leave' THEN 2 WHEN 'inactive' THEN 3 WHEN 'terminated' THEN 4 ELSE 5 END")
                ->orderBy('employment_status')->orderBy('last_name')->orderBy('first_name');
        }

        $canManage = $resource !== 'leave-applications' && Gate::allows('manage-hris-resource', $resource);
        $canEditEmployeeEmail = $resource === 'employees' && $canManage;
        $canResetPasswords = $resource === 'employees' && in_array($request->user()->role?->name, ['HR Office', 'HRMO Head'], true);
        if ($canEditEmployeeEmail) {
            $query->with('user:id,email,role_id,password,is_active', 'user.role:id,name');
        }

        $leaveStatus = $request->query('status');
        if (! in_array($leaveStatus, ['approved', 'rejected'], true)) {
            $leaveStatus = 'pending';
        }
        $leaveDate = null;
        $leaveSummary = [];
        $requestType = 'all';
        $travelAllowed = $resource === 'leave-applications' && TravelWorkflow::canAccessQueue($request->user());
        $travelQuery = null;
        if ($resource === 'leave-applications') {
            $filters = $request->validate([
                'date' => ['nullable', 'date_format:Y-m-d'],
                'request_type' => ['nullable', 'in:all,leave,travel'],
            ]);
            $leaveDate = $filters['date'] ?? null;
            abort_if(($filters['request_type'] ?? null) === 'travel' && ! $travelAllowed, 403);
            $requestType = $travelAllowed ? ($filters['request_type'] ?? 'all') : 'leave';
            if ($leaveDate) {
                $query->where(fn ($match) => $match->whereHas('dates', fn ($dates) => $dates->where('date', $leaveDate))
                    ->orWhere(fn ($legacy) => $legacy->whereNull('filing_date')->where('start_date', '<=', $leaveDate)->where('end_date', '>=', $leaveDate)
                        ->where(fn ($days) => $days->whereNull('working_dates')->orWhereJsonContains('working_dates', $leaveDate))));
            }
            $totals = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            $leaveSummary = [
                'pending' => $totals->only(LeaveApplication::PENDING_STATUSES)->sum(),
                'approved' => (int) $totals->get('approved'),
                'rejected' => (int) $totals->get('rejected') + (int) $totals->get('cancelled'),
            ];
            if ($requestType !== 'leave') {
                $travelQuery = $this->travelRequests($leaveDate, $term, $column);
                $travelTotals = (clone $travelQuery)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
                $travelSummary = [
                    'pending' => $travelTotals->only(TravelOrder::PENDING_STATUSES)->sum(),
                    'approved' => (int) $travelTotals->get('approved'),
                    'rejected' => (int) $travelTotals->get('rejected') + (int) $travelTotals->get('cancelled'),
                ];
                foreach ($travelSummary as $stage => $count) {
                    $leaveSummary[$stage] = $count + ($requestType === 'all' ? $leaveSummary[$stage] : 0);
                }
                $travelQuery->whereIn('status', match ($leaveStatus) {
                    'pending' => TravelOrder::PENDING_STATUSES,
                    'rejected' => ['rejected', 'cancelled'],
                    default => ['approved'],
                });
            }
            $query->whereIn('status', match ($leaveStatus) {
                'pending' => LeaveApplication::PENDING_STATUSES,
                'rejected' => ['rejected', 'cancelled'],
                default => ['approved'],
            })->with(['employee.department', 'employee.position', 'employee.plantillaItem', 'leaveType:id,name', 'dates']);
        }

        if ($canLinkBiometricIds) {
            $query->withMax(['biometricLinks as biometric_linked_since' => fn ($links) => $links->whereColumn('attendance_biometric_links.biometric_id', 'employees.biometric_id')], 'effective_from')
                ->withMax('biometricLinks as biometric_last_end', 'effective_to');
        }

        $records = $travelQuery !== null
            ? $this->combinedRequests($query, $travelQuery, $requestType)
            : ($resource === 'employees' ? $query : $query->latest('id'))->paginate(20)->withQueryString();

        $employeeIds = $resource === 'employees'
            ? $records->getCollection()->modelKeys()
            : $records->getCollection()->pluck('employee_id')->filter();
        $avatars = Employee::query()->whereKey($employeeIds)->select('employees.id')->addSelect(['avatar' => Employee::accountAvatarQuery()])->pluck('avatar', 'id');
        $accountFields = array_column(array_filter($fields, fn ($field) => $field['account'] ?? false), 'name');
        $accountIds = collect($accountFields)->flatMap(fn ($field) => $records->getCollection()->pluck($field))->filter()->unique();
        $accountAvatars = $accountIds->isEmpty() ? collect() : User::query()->whereKey($accountIds)->pluck('avatar', 'id');
        $scheduleLabels = $resource === 'employees' ? $records->getCollection()->filter(fn (Model $record) => $record instanceof Employee)->mapWithKeys(function (Employee $employee): array {
            $schedule = app(ScheduleResolver::class)->resolve($employee->id, now(config('attendance.timezone'))->toDateString());

            return [$employee->id => match ($schedule['schedule_source'] ?? null) {
                'override' => 'Override',
                'department' => 'From '.$employee->department?->name,
                default => null,
            }];
        }) : collect();

        $travelForms = $records->getCollection()->whereInstanceOf(TravelOrder::class)
            ->mapWithKeys(fn (TravelOrder $travel) => [$travel->id => TravelForm::record($travel, $request->user())]);

        return Inertia::render('hris/resources/index', [
            'resource' => $resource,
            'title' => $config['title'],
            'canManage' => $canManage,
            'canReviewEmployeeProfiles' => $resource === 'employees' && $request->user()->role?->name === 'HRMO Head',
            ...($resource === 'announcements' ? ['scheduledReminders' => $reminders->sortBy('deadline')->values()] : []),
            'leaveReviewStages' => $resource === 'leave-applications' ? LeaveReviewController::stages($request->user()) : [],
            ...($resource === 'leave-applications' ? [
                'leaveStatus' => $leaveStatus,
                'leaveDate' => $leaveDate,
                'leaveSummary' => $leaveSummary,
                'requestType' => $requestType,
                'travelForms' => $travelForms,
                'leaveForms' => $records->getCollection()->whereInstanceOf(LeaveApplication::class)
                    ->mapWithKeys(fn (LeaveApplication $leave) => [$leave->id => LeaveForm::submitted($leave, $request->user())]),
            ] : []),
            'canCreateLeaveOnBehalf' => $resource === 'leave-applications' && LeaveWorkflow::canReview($request->user()),
            'canManageLeaveSettings' => $resource === 'leave-applications' && $request->user()->role?->name === 'HRMO Head',
            'canViewTravelRequests' => $travelAllowed,
            'canFileTravelOnBehalf' => $resource === 'leave-applications' && TravelWorkflow::canCreate($request->user()),
            'canImport' => $resource === 'employees' && $request->user()->role?->name === 'HRMO Head',
            'canManageAttendance' => $canManageAttendance,
            'canManageSchedules' => $resource === 'employees' && Gate::allows('manage-attendance-schedules'),
            'canLinkBiometricIds' => $canLinkBiometricIds,
            'statusSummary' => $statusSummary,
            ...($resource === 'employees' ? ['employeeFilters' => $employeeFilters] : []),
            'assignBiometricId' => $resource === 'employees' ? $assignBiometricId : null,
            'fields' => $fields,
            'records' => $records->through(fn (Model $record) => $record instanceof TravelOrder ? [
                'id' => 'travel-'.$record->id,
                'travel_id' => $record->id,
                'reference' => $record->travel_order_no,
                'request_type' => 'Travel',
                'avatar' => $avatars->get($record->employee_id),
                'employee_id' => $record->employee_id,
                'short_dates' => $travelForms[$record->id]['dateLabel'],
                'days_requested' => $travelForms[$record->id]['days'],
                'recommendation_remarks' => $record->recommendation_remarks,
                'commutation' => null,
                'status' => $record->status,
            ] : ['id' => $record->getKey(), 'avatar' => $avatars->get($resource === 'employees' ? $record->getKey() : $record->getAttribute('employee_id'))]
                + collect($accountFields)->mapWithKeys(fn ($field) => [$field.'_avatar' => $accountAvatars->get($record->getAttribute($field))])->all()
                + ($canLinkBiometricIds ? $record->only(['biometric_id', 'biometric_status', 'biometric_note', 'biometric_locked', 'biometric_linked_since', 'biometric_last_end']) : [])
                + ($canEditEmployeeEmail && $record instanceof Employee && $record->user?->role?->name === 'Employee' ? ['account_email' => $record->user->email] : [])
                + ($canResetPasswords && $record instanceof Employee && $record->user?->role?->name === 'Employee' && $record->user->is_active ? [
                    'can_reset_password' => true,
                    'can_deactivate_account' => $request->user()->role->name === 'HRMO Head',
                ] : [])
                + ($record instanceof Employee ? ['work_schedule' => $scheduleLabels->get($record->getKey()), 'employee_display_name' => $record->biometricDisplayName()] : [])
                + ($record instanceof LeaveApplication ? [
                    'request_type' => $travelAllowed ? 'Leave' : null,
                    'short_dates' => $record->credit_only ?? $record->short_dates ?? implode(' – ', array_filter([$record->start_date, $record->end_date])),
                    'days_requested' => $record->credit_only ? null : $record->days_requested,
                    'day_type_summary' => $record->dates->map(fn ($day) => $day->date.' · '
                        .(str_starts_with($day->day_type, 'four_day_week') ? '4-day week' : 'Regular')
                        .($day->portion === 'whole' ? '' : ' '.strtoupper($day->portion))
                        .' ('.(float) $day->credit_value.')')->implode("\n"),
                    'recommendation_remarks' => ! empty($record->final_decision['reasons'])
                        ? implode(' / ', $record->final_decision['reasons'])
                        : ($record->recommendation_remarks ?? ($record->recommendation ? 'For '.$record->recommendation : null)),
                ] : [])
                + collect($config['fields'])->mapWithKeys(fn (array $field) => [$field['name'] => $record instanceof Announcement && $field['type'] === 'datetime-local'
                    ? $record->getAttribute($field['name'])?->setTimezone(Announcement::TIMEZONE)->format('Y-m-d\TH:i')
                    : $record->getAttribute($field['name'])])->all()),
            'editing' => $request->integer('edit') ?: null,
        ]);
    }

    /** @return Builder<TravelOrder> */
    private function travelRequests(?string $date, string $term, string $column): Builder
    {
        return TravelOrder::query()
            ->when($date !== null, fn ($query) => $query->where(fn ($match) => $match->whereHas('dates', fn ($days) => $days->where('date', $date))
                ->orWhere(fn ($legacy) => $legacy->whereNull('filing_date')->where('departure_date', '<=', $date)->where('return_date', '>=', $date))))
            ->when($term !== '', function ($query) use ($term, $column): void {
                foreach (preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                    $needle = '%'.$word.'%';
                    $query->where(function ($match) use ($needle, $column, $word): void {
                        if ($column === '' || $column === 'employee_id') {
                            $match->orWhereHas('employee', fn ($employee) => $employee->whereLike('first_name', $needle)->orWhereLike('last_name', $needle)->orWhereLike('employee_number', $needle));
                        }
                        if (in_array($column, ['', 'id', 'leave_type_id'], true)) {
                            $match->orWhereLike('travel_order_no', $needle)->orWhereLike('destination', $needle);
                            if (Str::contains('Travel', $word, ignoreCase: true)) {
                                $match->orWhereNotNull('id');
                            }
                        }
                        if ($column === '' || $column === 'short_dates') {
                            $match->orWhereHas('dates', fn ($date) => $date->whereLike('date', $needle))
                                ->orWhereLike('departure_date', $needle)->orWhereLike('return_date', $needle);
                        }
                        if ($column === '' || $column === 'recommendation_remarks') {
                            $match->orWhereLike('recommendation_remarks', $needle)->orWhereLike('purpose', $needle);
                        }
                        if ($column === '' || $column === 'status') {
                            $match->orWhereLike('status', $needle);
                        }
                        if (in_array($column, ['days_requested', 'commutation'], true)) {
                            $match->whereRaw('1 = 0');
                        }
                    });
                }
            });
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $leaves
     * @param  Builder<TravelOrder>  $travel
     * @return LengthAwarePaginator<int, T|TravelOrder>
     */
    private function combinedRequests(Builder $leaves, Builder $travel, string $type): LengthAwarePaginator
    {
        $travelIds = (clone $travel)->selectRaw("id, created_at, 'travel' AS request_kind")->toBase();
        $keys = $type === 'travel' ? $travelIds : (clone $leaves)
            ->selectRaw("id, created_at, 'leave' AS request_kind")->toBase()->unionAll($travelIds);
        $page = DB::query()->fromSub($keys, 'requests')
            ->orderByDesc('created_at')->orderByDesc('id')->orderBy('request_kind')->paginate(20)->withQueryString();
        $leaveRows = (clone $leaves)->whereKey($page->getCollection()->where('request_kind', 'leave')->pluck('id')->all())->get()->keyBy('id');
        $travelRows = $travel->whereKey($page->getCollection()->where('request_kind', 'travel')->pluck('id')->all())
            ->with(['dates', 'employee', 'filedBy:id,name,role_id', 'filedBy.role:id,name'])->get()->keyBy('id');
        $rows = $page->getCollection()->map(fn ($key) => $key->request_kind === 'travel'
            ? $travelRows->get($key->id) : $leaveRows->get($key->id))->filter()->values();

        return new LengthAwarePaginator($rows, $page->total(), $page->perPage(), $page->currentPage(), $page->getOptions());
    }

    private function scheduleHours(DepartmentSchedule $schedule): string
    {
        return implode(' / ', [
            substr($schedule->am_in, 0, 5).'-'.substr($schedule->am_out, 0, 5),
            substr($schedule->pm_in, 0, 5).'-'.substr($schedule->pm_out, 0, 5),
        ]);
    }

    public function myProfile(Request $request): Response
    {
        $employee = $request->user()->employee;
        abort_unless($employee !== null, 404);
        $employee->load(['department', 'plantillaItem.department']);
        $item = $employee->plantillaItem;
        $waitingForReview = $employee->profile_review_status === 'submitted';
        $draft = $request->user()->role?->name === 'Employee' && ! $waitingForReview
            ? (EmployeeProfileDraft::query()->find($employee->id)->values ?? [])
            : null;
        $privateDraftFields = ['tin', 'gsis_bp_number', 'pwd_id_number', 'solo_parent_id_number'];
        $notice = $draft === null ? null : EmployeePrivacyNoticeVersion::query()->orderByDesc('version')->first();
        $noticeCanBeAccepted = $notice !== null
            && (! $notice->is_development_placeholder || app()->environment(['local', 'testing']));
        $legacyNotice = $draft === null ? null : SystemSetting::query()->where('key', 'employee_profile.privacy_notice')
            ->where('is_active', true)->value('value');
        $acceptedAt = $notice === null ? null : EmployeePrivacyNoticeAcceptance::query()
            ->where('employee_id', $employee->id)->where('notice_version_id', $notice->id)->first()?->accepted_at;

        return Inertia::render('hris/my-profile', [
            'reviewStatusMessage' => $waitingForReview ? __('onboarding.waiting_for_review') : null,
            'identifierRevealEmployeeId' => $request->user()->role?->name === 'Employee' && ! $request->user()->needsProfileApproval() ? $employee->id : null,
            'draft' => $draft === null ? null : collect($draft)->except($privateDraftFields)->all(),
            'savedPrivateDraftFields' => $draft === null ? [] : collect($draft)->only($privateDraftFields)->filter()->keys()->all(),
            'reviewFields' => $draft === null ? [] : EmployeeProfileRevision::query()->where('employee_id', $employee->id)
                ->latest('id')->get(['id', 'field', 'status', 'reason'])->unique('field')->keyBy('field'),
            'eligibilities' => $draft === null ? [] : EmployeeProfileReviewController::eligibilities(),
            'naFields' => $draft === null ? [] : EmployeeProfileReviewController::naFields($employee),
            'privacyNotice' => $draft === null ? null : [
                'id' => $noticeCanBeAccepted ? $notice->id : null,
                'version' => $notice?->version,
                'content' => $notice->content ?? $legacyNotice,
                'isDevelopmentPlaceholder' => $notice->is_development_placeholder ?? false,
            ],
            'privacyNoticeAcceptedAt' => $noticeCanBeAccepted ? $acceptedAt?->toIso8601String() : null,
            'employee' => [
                'employee_number' => $employee->employee_number,
                'first_name' => $employee->first_name,
                'middle_name' => $employee->middle_name,
                'last_name' => $employee->last_name,
                'suffix' => $employee->suffix,
                'gender' => $employee->gender,
                'birth_date' => $employee->birth_date?->format('Y-m-d'),
                'date_hired' => $employee->date_hired?->format('Y-m-d'),
                'date_regularized' => $employee->date_regularized?->format('Y-m-d'),
                'age' => $employee->age,
                'tin' => EmployeeIdentifier::mask($employee->tin),
                'date_of_original_appointment' => $employee->date_of_original_appointment?->format('Y-m-d'),
                'date_of_last_promotion_appointment' => $employee->date_of_last_promotion_appointment?->format('Y-m-d'),
                'appointment_status' => $employee->appointment_status,
                'employment_status' => $employee->employment_status,
                'civil_service_eligibility' => $employee->civil_service_eligibility,
                'comment_annotation' => $employee->comment_annotation,
                'pwd' => $employee->pwd,
                'indigenous_people' => $employee->indigenous_people,
                'solo_parent_id_number' => $employee->solo_parent_id_number,
                'gsis_bp_number' => EmployeeIdentifier::mask($employee->gsis_bp_number),
                'department' => $item->department_name ?? $item->department->name ?? $employee->department?->name,
                'organizational_unit' => $item?->organizational_unit,
                'item_number' => $item?->item_number,
                'position_title' => $item->position_title ?? $employee->position?->title,
                'salary_grade' => $item?->salary_grade,
                'authorized_annual_salary' => $item?->authorized_annual_salary,
                'actual_annual_salary' => $item?->actual_annual_salary,
                'step' => $item?->step,
                'area_code' => $item?->area_code,
                'area_type' => $item?->area_type,
                'level' => $item?->level,
                'abolished' => $item?->abolished,
                'dissolved' => $item?->dissolved,
                'position_classification' => $item?->position_classification,
            ],
            'customFields' => collect(app(EmployeeImportTemplate::class)->columns())
                ->filter(fn ($column) => str_starts_with($column['key'], 'custom_'))
                ->map(fn ($column) => ['label' => $column['label'], 'value' => $employee->custom_fields[$column['key']] ?? null])
                ->values(),
        ]);
    }

    public function downloadPlantillaWorkbook(): BinaryFileResponse
    {
        Gate::authorize('view-hris-resource', 'plantilla-items');
        $path = storage_path('app/private/TEMPLATE_HRMO-AND-PLANTILLA-IMPORT.xlsx');
        abort_unless(is_file($path), 404, 'The Plantilla workbook has not been uploaded to storage.');

        return response()->download($path, 'TEMPLATE_HRMO-AND-PLANTILLA-IMPORT.xlsx');
    }

    public function store(Request $request, string $resource, EmployeeAccountCreator $accounts): HttpResponse
    {
        abort_if($resource === 'leave-applications', 403);
        Gate::authorize('manage-hris-resource', $resource);
        if ($resource === 'plantilla-items') {
            DB::transaction(function () use ($request): void {
                $data = $this->validatedPlantillaData($request);
                $employee = $this->resolvePlantillaEmployee($data);
                $this->savePlantillaEmployee($employee, $request->all());
                foreach (['employee_number', ...$this->employeePlantillaFields()] as $field) {
                    unset($data[$field]);
                }
                PlantillaItem::query()->create($data + ['employee_id' => $employee?->id]);
            });
            Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => 'Plantilla position record created.']);

            return to_route('hris.resources.index', ['resource' => $resource]);
        }
        if ($resource === 'employees') {
            $bioId = $request->input('biometric_id');
            if (is_string($bioId) && ctype_digit($bioId)) {
                $request->merge(['biometric_id' => ltrim($bioId, '0') ?: '0']);
            }
            $input = $request->validate($this->validationRules($this->resourceConfig($resource)) + [
                'account_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
                'biometric_id' => ['nullable', 'integer', 'between:1,4294967295'],
            ]);
            $input['employment_status'] ??= null;
            if (in_array($input['employment_status'], self::WITHOUT_APPOINTMENT, true)) {
                $input['appointment_status'] = null;
            }
            HrisPasswordConfirmation::require($request);
            $email = filled($input['account_email'] ?? null) ? Str::lower($input['account_email']) : null;
            unset($input['account_email']);

            return EmployeePasswordSlips::respond($request, [$accounts->create($input, $email, $request->user())]);
        }
        $config = $this->resourceConfig($resource);
        $model = $config['model'];
        $data = $request->validate($this->validationRules($config));
        if ($resource === 'announcements') {
            $data = $this->announcementSchedule($data) + ['posted_by' => $request->user()->id, 'audience' => 'all'];
        }
        if ($model === Payroll::class) {
            DB::transaction(function () use ($data): void {
                $this->requireEditablePayrollPeriods([(int) $data['payroll_period_id']], 'payroll_period_id');
                Payroll::query()->create($data);
            }, attempts: 3);
        } else {
            $model::query()->create($data);
        }

        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => $config['title'].' record created.']);

        return $this->resourceIndexAfterMutation($resource);
    }

    public function update(Request $request, string $resource, int $record): RedirectResponse
    {
        abort_if($resource === 'leave-applications', 403);
        Gate::authorize('manage-hris-resource', $resource);
        if ($resource === 'plantilla-items') {
            $item = PlantillaItem::query()->findOrFail($record);
            DB::transaction(function () use ($request, $item): void {
                $data = $this->validatedPlantillaData($request, $item);
                $employee = $this->resolvePlantillaEmployee($data, $item);
                $this->savePlantillaEmployee($employee, $request->all());
                foreach (['employee_number', ...$this->employeePlantillaFields()] as $field) {
                    unset($data[$field]);
                }
                $item->update($data + ['employee_id' => $employee?->id]);
            });
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Plantilla position record updated.']);

            return to_route('hris.resources.index', ['resource' => $resource]);
        }
        $config = $this->resourceConfig($resource);
        $model = $config['model'];
        $entry = $model::query()->findOrFail($record);
        $data = $request->validate($this->validationRules($config, $entry));
        if ($entry instanceof Employee && in_array(
            array_key_exists('employment_status', $data) ? $data['employment_status'] : $entry->employment_status,
            self::WITHOUT_APPOINTMENT,
            true,
        )) {
            $data['appointment_status'] = null;
        }
        if ($entry instanceof Announcement) {
            $data = $this->announcementSchedule($data, $entry);
        }
        if ($entry instanceof Employee && $request->has('account_email')) {
            DB::transaction(function () use ($entry, $request, $data): void {
                $account = $entry->user()->lockForUpdate()->first();
                if ($account?->role?->name !== 'Employee') {
                    throw ValidationException::withMessages(['account_email' => 'Email can only be edited for a linked Employee account.']);
                }

                $email = $request->input('account_email');
                $validated = validator([
                    'account_email' => is_string($email) ? Str::lower($email) : $email,
                ], [
                    'account_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account)],
                ])->validate();

                $account->email = $validated['account_email'];
                if ($account->isDirty('email')) {
                    $account->email_verified_at = null;
                    $account->save();
                }

                $entry->update($data);
            });
        } elseif ($entry instanceof Payroll || $entry instanceof PayrollPeriod) {
            DB::transaction(function () use ($entry, $data): void {
                $current = $entry->newQuery()->lockForUpdate()->findOrFail($entry->id);
                if ($current instanceof Payroll) {
                    $this->requireEditablePayrollPeriods([
                        $current->payroll_period_id, (int) $data['payroll_period_id'],
                    ], 'payroll_period_id');
                } else {
                    $this->requireEditablePayrollPeriods([$current->id], 'status');
                }
                $current->update($data);
            }, attempts: 3);
        } else {
            $entry->update($data);
        }

        Inertia::flash('toast', $entry instanceof Employee
            ? ['type' => 'success', 'message' => trim($entry->first_name.' '.$entry->last_name).' details updated', 'description' => 'Employee record '.$entry->employee_number.' was saved.']
            : ['type' => 'success', 'message' => $config['title'].' record updated.']);

        return $this->resourceIndexAfterMutation($resource);
    }

    public function destroy(string $resource, int $record): RedirectResponse
    {
        abort_if($resource === 'leave-applications', 403);
        Gate::authorize('manage-hris-resource', $resource);
        $config = $this->resourceConfig($resource);
        $model = $config['model'];
        DB::transaction(function () use ($model, $record): void {
            $entry = $model::query()->lockForUpdate()->findOrFail($record);
            if ($entry instanceof Employee) {
                throw ValidationException::withMessages([
                    'record' => 'Employee records are retained. Update the employment status or ask HRMO Head to deactivate the linked account.',
                ]);
            }
            $periods = match (true) {
                $entry instanceof Payroll => [$entry->payroll_period_id],
                $entry instanceof PayrollPeriod => [$entry->id],
                default => [],
            };
            $this->requireEditablePayrollPeriods($periods, 'record');
            $entry->delete();
        }, attempts: 3);

        Inertia::flash('toast', ['type' => 'success', 'kind' => 'delete', 'message' => $config['title'].' record deleted.']);

        return $this->resourceIndexAfterMutation($resource);
    }

    /** @param list<int> $ids */
    private function requireEditablePayrollPeriods(array $ids, string $field): void
    {
        if ($ids === []) {
            return;
        }

        foreach (PayrollPeriod::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get() as $period) {
            if (strtolower(trim($period->status)) === 'closed'
                || ($period->released_at !== null && Date::parse($period->released_at)->lte(now()))) {
                throw ValidationException::withMessages([$field => 'Closed or released payroll periods and their records cannot be changed or deleted.']);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function announcementSchedule(array $data, ?Announcement $announcement = null): array
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = Date::parse($data[$field], Announcement::TIMEZONE)->utc();
            }
        }

        $start = array_key_exists('starts_at', $data) ? $data['starts_at'] : $announcement?->starts_at;
        $end = array_key_exists('ends_at', $data) ? $data['ends_at'] : $announcement?->ends_at;
        if ($start && $end && $end <= $start) {
            throw ValidationException::withMessages(['ends_at' => 'The end time must be after the start time.']);
        }

        return $data;
    }

    private function resourceIndexAfterMutation(string $resource): RedirectResponse
    {
        $parameters = ['resource' => $resource];
        if ($resource === 'attendance') {
            $parameters['view'] = 'entries';
        }

        return to_route('hris.resources.index', $parameters);
    }

    /** @return array{model: class-string<Model>, title: string, fields: list<array{name: string, label: string, type: string, required?: bool, options?: string}>, rules: array<string, string>, unique: list<string>} */
    private function resourceConfig(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);

        return self::RESOURCES[$resource];
    }

    /** @return Collection<string, string> */
    private function plantillaDepartments(): Collection
    {
        return collect(Department::PLANTILLA_OFFICES)->union(
            Department::query()->whereNotIn('code', array_keys(Department::PLANTILLA_OFFICES))->orderBy('name')->pluck('name', 'code'),
        );
    }

    /** @return array<string, mixed> */
    private function validatedPlantillaData(Request $request, ?PlantillaItem $record = null): array
    {
        $departmentOptions = $this->plantillaDepartments();
        $data = $request->validate([
            'department_code' => ['required', 'string', Rule::in($departmentOptions->keys()->all())],
            'employee_number' => ['nullable', 'string', 'exists:employees,employee_number'],
            'organizational_unit' => ['required', 'string', 'max:255'],
            'item_number' => ['nullable', 'string', 'max:255', Rule::unique('plantilla_items', 'item_number')
                ->where(fn ($query) => $query->where('department_code', $request->input('department_code')))
                ->ignore($record?->id)],
            'position_title' => ['required', 'string', 'max:255'],
            'salary_grade' => ['nullable', 'numeric', 'min:0', 'max:31'],
            'authorized_annual_salary' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'actual_annual_salary' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'step' => ['nullable', 'numeric', 'min:0', 'max:8'],
            'area_code' => ['nullable', 'string', 'max:50'],
            'area_type' => ['nullable', Rule::in(['R', 'P', 'D', 'M', 'F'])],
            'level' => ['nullable', Rule::in(['K', 'A', 'S', 'T'])],
            'last_name' => ['nullable', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'sex' => ['nullable', Rule::in(['M', 'F'])],
            'date_of_birth' => ['nullable', 'date'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'tin' => ['nullable', 'string', 'max:64'],
            'date_of_original_appointment' => ['nullable', 'date'],
            'date_of_last_promotion_appointment' => ['nullable', 'date'],
            'appointment_status' => ['required', Rule::in(['P', 'E', 'T', 'S', 'CT', 'PA', 'FT'])],
            'civil_service_eligibility' => ['required', 'string', 'max:255'],
            'comment_annotation' => ['nullable', 'string', 'max:10000'],
            'pwd' => ['nullable', Rule::in(['Y'])],
            'indigenous_people' => ['nullable', Rule::in(['Y'])],
            'solo_parent_id_number' => ['nullable', 'string', 'max:255'],
            'abolished' => ['nullable', 'string', 'max:255'],
            'dissolved' => ['nullable', 'string', 'max:255'],
            'gsis_bp_number' => ['nullable', 'string', 'max:100'],
            'position_classification' => ['nullable', Rule::in(['1st Level', '2nd Level', 'Executive/Managerial (appointment by authorities other than the President)', '3rd Level (appointment by the President)'])],
        ]);
        foreach ($this->employeePlantillaFields() as $field) {
            $data[$field] = $data[$field] ?? null;
        }
        $data['department_name'] = $departmentOptions[$data['department_code']];
        $data['department_id'] = Department::query()->where('code', $data['department_code'])->value('id');

        return $data;
    }

    /** @return list<string> */
    private function employeePlantillaFields(): array
    {
        return ['last_name', 'first_name', 'middle_name', 'sex', 'date_of_birth', 'age', 'tin', 'date_of_original_appointment', 'date_of_last_promotion_appointment', 'appointment_status', 'civil_service_eligibility', 'comment_annotation', 'pwd', 'indigenous_people', 'solo_parent_id_number', 'gsis_bp_number'];
    }

    /** @param array<string, mixed> $data */
    private function resolvePlantillaEmployee(array $data, ?PlantillaItem $record = null): ?Employee
    {
        $number = $data['employee_number'] ?? null;
        if (! $number) {
            return null;
        }

        $employee = Employee::query()->where('employee_number', $number)->firstOrFail();
        abort_if(PlantillaItem::query()->where('employee_id', $employee->id)->when($record, fn ($query) => $query->whereKeyNot($record->id))->exists(), 422, 'This employee is already linked to another Plantilla position.');

        return $employee;
    }

    /** @param array<string, mixed> $input */
    private function savePlantillaEmployee(?Employee $employee, array $input): void
    {
        if (! $employee) {
            return;
        }

        $employee->fill([
            'last_name' => $input['last_name'] ?? null,
            'first_name' => $input['first_name'] ?? null,
            'middle_name' => $input['middle_name'] ?? null,
            'gender' => $input['sex'] ?? null,
            'birth_date' => $input['date_of_birth'] ?? null,
            'age' => $input['age'] ?? null,
            'date_of_original_appointment' => $input['date_of_original_appointment'] ?? null,
            'date_of_last_promotion_appointment' => $input['date_of_last_promotion_appointment'] ?? null,
            'appointment_status' => $input['appointment_status'] ?? null,
            'civil_service_eligibility' => $input['civil_service_eligibility'] ?? null,
            'comment_annotation' => $input['comment_annotation'] ?? null,
            'pwd' => $input['pwd'] ?? null,
            'indigenous_people' => $input['indigenous_people'] ?? null,
            'solo_parent_id_number' => $input['solo_parent_id_number'] ?? null,
        ]);
        foreach (['tin', 'gsis_bp_number'] as $field) {
            $value = $input[$field] ?? null;
            if (is_string($value) && $value !== '' && ! str_starts_with($value, '••••')) {
                $employee->setAttribute($field, $value);
            }
        }
        $employee->save();
    }

    private function plantillaValue(PlantillaItem $record, string $field): mixed
    {
        return match ($field) {
            'employee_number' => $record->employee?->employee_number,
            'last_name' => $record->employee?->last_name,
            'first_name' => $record->employee?->first_name,
            'middle_name' => $record->employee?->middle_name,
            'sex' => $record->employee?->gender,
            'date_of_birth' => $record->employee?->birth_date?->format('Y-m-d'),
            'tin', 'gsis_bp_number' => EmployeeIdentifier::mask($record->employee?->getAttribute($field)),
            'age', 'date_of_original_appointment', 'date_of_last_promotion_appointment', 'appointment_status', 'civil_service_eligibility', 'comment_annotation', 'pwd', 'indigenous_people', 'solo_parent_id_number' => $record->employee?->getAttribute($field),
            default => $record->getAttribute($field),
        };
    }

    /**
     * @param  array{model: class-string<Model>, rules: array<string, string>, unique: list<string>}  $config
     * @return array<string, string|list<string|Unique>>
     */
    private function validationRules(array $config, ?Model $record = null): array
    {
        $rules = $config['rules'];

        if ($config['model'] === Employee::class) {
            $statuses = array_keys(self::EMPLOYMENT_STATUS_OPTIONS);
            if ($record instanceof Employee && is_string($record->employment_status)) {
                $statuses[] = $record->employment_status;
            }
            $rules['employment_status'] = 'nullable|string|'.Rule::in($statuses);
            $rules['appointment_status'] = 'nullable|in:'.implode(',', array_keys(self::APPOINTMENT_STATUS_OPTIONS));
        }

        foreach ($config['unique'] as $field) {
            $rules[$field] = [
                ...explode('|', $config['rules'][$field]),
                Rule::unique($record?->getTable() ?? (new $config['model'])->getTable(), $field)->ignore($record?->getKey()),
            ];
        }

        return $rules;
    }

    /**
     * @param  list<array{name: string, label: string, type: string, required?: bool, options?: string}>  $fields
     * @return list<array<string, mixed>>
     */
    private function fieldsWithOptions(array $fields, ?int $departmentId): array
    {
        $optionQueries = [
            'departments' => Department::query()->orderBy('name')->pluck('name', 'id'),
            'positions' => Position::query()->orderBy('title')->pluck('title', 'id'),
            'employees' => Employee::query()->when($departmentId !== null, fn ($query) => $query->where('department_id', $departmentId))->orderBy('employee_number')->get()->mapWithKeys(fn (Employee $employee) => [
                $employee->id => $employee->employee_number.' — '.$employee->first_name.' '.$employee->last_name,
            ]),
            'leave-types' => LeaveType::query()->orderBy('name')->pluck('name', 'id'),
            'payroll-periods' => PayrollPeriod::query()->orderByDesc('start_date')->pluck('code', 'id'),
            'employment-statuses' => collect(self::EMPLOYMENT_STATUS_OPTIONS),
            'appointment-statuses' => collect(self::APPOINTMENT_STATUS_OPTIONS),
        ];

        return array_map(function (array $field) use ($optionQueries): array {
            if (is_string($field['options'] ?? null)) {
                if ($field['options'] === 'users') {
                    $field['account'] = true;
                }
                $field['options'] = $optionQueries[$field['options']]->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();
            }

            return $field;
        }, $fields);
    }
}
