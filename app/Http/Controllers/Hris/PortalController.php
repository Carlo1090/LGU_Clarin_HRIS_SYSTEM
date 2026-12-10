<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Services\DailyPunchDisplay;
use App\Http\Controllers\Controller;
use App\Models\AttendancePunch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    private const PAGES = [
        'Employee' => [
            'my-profile' => 'My profile',
            'my-attendance' => 'My attendance',
            'my-leave-credits' => 'My leave credits',
            'my-leave-requests' => 'My leave requests',
            'my-payslips' => 'My payslips',
        ],
        'HRMO Head' => [
            'staffing' => 'Staffing overview',
            'plantilla-summary' => 'Plantilla overview',
        ],
    ];

    /** @return list<array{title: string, href: string}> */
    public static function navigation(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        $items = [];
        foreach (self::PAGES[$user->role?->name] ?? [] as $page => $title) {
            $items[] = $page === 'my-profile'
                ? ['title' => 'My HR profile', 'href' => route('hris.my-profile', absolute: false)]
                : ['title' => $title, 'href' => route('hris.portal', $page, false)];
        }

        return $items;
    }

    public function submitLeave(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->is_active && $user->role?->name === 'Employee', 403);
        $employee = $user->employee;
        abort_unless($employee && $employee->user_id === $user->id, 403);

        $data = $request->validate([
            'leave_type_id' => ['required', 'integer', Rule::exists('leave_types', 'id')->where('is_active', true)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'days_requested' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
            'commutation' => ['sometimes', 'boolean'],
        ]);

        $calendarDays = Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
        if ($data['days_requested'] > $calendarDays) {
            throw ValidationException::withMessages(['days_requested' => 'Requested days cannot exceed the selected date range.']);
        }

        DB::transaction(function () use ($employee, $data): void {
            $lockedEmployee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($lockedEmployee->user_id === $employee->user_id, 403);

            $overlaps = $lockedEmployee->leaveApplications()
                ->whereIn('status', ['pending', 'department_reviewed', 'hr_validated', 'approved'])
                ->where('start_date', '<=', $data['end_date'])
                ->where('end_date', '>=', $data['start_date'])
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages(['start_date' => 'These dates overlap an existing leave request under review or already approved.']);
            }

            $lockedEmployee->leaveApplications()->create($data + ['commutation' => false, 'status' => 'pending']);
        });

        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => 'Leave request submitted.']);

        return to_route('hris.portal', ['page' => 'my-leave-requests']);
    }

    public function __invoke(Request $request, string $page): Response
    {
        $user = $request->user();
        $title = self::PAGES[$user->role?->name][$page] ?? null;
        abort_if($title === null || ! $user->is_active, 403);

        if ($page === 'staffing') {
            $records = Department::query()
                ->withCount('employees')
                ->withCount(['vacancies as open_vacancies_count' => fn ($query) => $query->where('status', 'open')])
                ->orderBy('name')->orderBy('id')->simplePaginate(20);
            $records->setCollection($records->getCollection()->map(fn (Department $department) => [
                $department->name, $department->code,
                $department->getAttribute('employees_count'), $department->getAttribute('open_vacancies_count'),
            ]));

            return Inertia::render('hris/portal', [
                'title' => $title,
                'description' => 'Municipal headcount and open vacancy postings by department.',
                'columns' => ['Department', 'Code', 'Employees', 'Open vacancy postings'],
                'records' => $records,
            ]);
        }

        if ($page === 'plantilla-summary') {
            $records = Department::query()
                ->withSum(['plantillaItems as allocated' => fn ($query) => $query->where('fiscal_year', now()->year)->where('status', 'active')], 'allocated_count')
                ->withSum(['plantillaItems as filled' => fn ($query) => $query->where('fiscal_year', now()->year)->where('status', 'active')], 'filled_count')
                ->orderBy('name')->orderBy('id')->simplePaginate(20)
                ->through(function (Department $department) {
                    $allocated = (int) $department->getAttribute('allocated');
                    $filled = (int) $department->getAttribute('filled');

                    return [$department->name, $allocated, $filled, max(0, $allocated - $filled)];
                });

            return Inertia::render('hris/portal', [
                'title' => $title,
                'description' => 'Active plantilla positions by department for fiscal year '.now()->year.'.',
                'columns' => ['Department', 'Allocated', 'Filled', 'Vacant'],
                'records' => $records,
            ]);
        }

        $employee = $user->employee;
        // Both links must agree before any personnel data is returned.
        if ($employee && $employee->user_id !== $user->id) {
            $employee = null;
        }

        [$description, $columns, $records] = match ($page) {
            'my-payslips' => ['Gross and net pay from your released payslips.', ['Payroll period', 'Gross pay (PHP)', 'Net pay (PHP)'],
                $employee ? Payslip::query()->releasedForEmployee($employee->id)
                    ->with('payroll.payrollPeriod')->latest('generated_at')->latest('id')->simplePaginate(20)
                    ->through(fn (Payslip $row) => [
                        $row->payroll?->payrollPeriod?->code,
                        $row->payroll ? number_format((float) $row->payroll->gross_pay, 2) : null,
                        $row->payroll ? number_format((float) $row->payroll->net_pay, 2) : null,
                    ]) : null],
            'my-profile' => ['Your employment information on file with HRMO.', ['Employee number', 'Name', 'Department', 'Position', 'Status'], null],
            'my-attendance' => ['Your daily time records.', ['Date', 'First recorded time', 'Last recorded time', 'Hours', 'Status'],
                $employee ? $this->attendance($employee) : null],
            'my-leave-credits' => ['Your recorded leave balances by year.', ['Year', 'Leave type', 'Earned', 'Used', 'Remaining'],
                $employee?->leaveCredits()->with('leaveType')->orderByDesc('year')->orderByDesc('id')->simplePaginate(20)
                    ->through(fn ($row) => [$row->year, $row->leaveType?->name, $row->earned_days, $row->used_days, $row->remaining_days])],
            'my-leave-requests' => ['Track the status of your recorded leave applications.', ['Leave type', 'From', 'To', 'Days', 'Status'],
                $employee?->leaveApplications()->with('leaveType')->latest('id')->simplePaginate(20)
                    ->through(fn ($row) => [$row->leaveType?->name, $row->start_date, $row->end_date, $row->days_requested, $row->status])],
            default => abort(403),
        };

        return Inertia::render('hris/portal', [
            'title' => $title,
            'description' => $description,
            'columns' => $columns,
            'records' => $records,
            'profile' => $page === 'my-profile' && $employee ? [
                $employee->employee_number,
                trim("$employee->first_name $employee->last_name"),
                $employee->department?->name,
                $employee->position?->title,
                $employee->employment_status,
            ] : null,
            'missingEmployee' => $employee === null,
            'dtrPreviewUrl' => $page === 'my-attendance' && $employee ? route('hris.attendance.dtr', $employee, false) : null,
            'dtrDemoUrl' => $page === 'my-attendance' ? route('hris.attendance.dtr.demo', absolute: false) : null,
            'correctionsUrl' => $page === 'my-attendance' && $employee
                ? route('hris.attendance-corrections.index', absolute: false) : null,
            'leaveApplicant' => $page === 'my-leave-requests' && $employee ? [
                'firstName' => $employee->first_name,
                'middleName' => $employee->middle_name,
                'lastName' => $employee->last_name,
                'suffix' => $employee->suffix,
                'department' => $employee->plantillaItem->department_name ?? $employee->department?->name,
                'position' => $employee->plantillaItem->position_title ?? $employee->position?->title,
                'salary' => $employee->plantillaItem?->actual_annual_salary === null
                    ? null
                    : number_format((float) $employee->plantillaItem->actual_annual_salary / 12, 2),
            ] : null,
            'filingDate' => $page === 'my-leave-requests' ? now('Asia/Manila')->format('F j, Y') : null,
            'leaveTypes' => $page === 'my-leave-requests' && $employee
                ? LeaveType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'description'])
                : null,
        ]);
    }

    private function attendance(Employee $employee): Paginator
    {
        $manualRecords = $employee->attendanceRecords();
        $punches = AttendancePunch::query()->included()->ownedBy($employee->id);
        $manualDates = (clone $manualRecords)->select('attendance_date as work_date')->toBase();
        $punchDates = (clone $punches)->selectRaw('DATE(punched_at) as work_date')->toBase();
        $days = DB::query()->fromSub($manualDates->union($punchDates), 'attendance_dates')
            ->orderByDesc('work_date')->simplePaginate(20);
        $dates = $days->getCollection()->pluck('work_date');
        if ($dates->isEmpty()) {
            return $days;
        }

        $manual = $manualRecords->whereIn('attendance_date', $dates)->latest('id')->get()->unique('attendance_date')->keyBy('attendance_date');
        $imported = $punches->whereBetween('punched_at', [$dates->last().' 00:00:00', $dates->first().' 23:59:59'])
            ->orderBy('punched_at')->pluck('punched_at')
            ->groupBy(fn (string $time) => substr($time, 0, 10));

        return $days->through(function (object $day) use ($manual, $imported): array {
            $date = $day->work_date;
            $record = $manual->get($date);
            if ($record) {
                return [$date, $record->time_in, $record->time_out, $record->total_hours, $record->status];
            }

            $times = $imported->get($date, collect())->map(fn (string $time) => substr($time, 11, 8))->all();
            $minutes = DailyPunchDisplay::workedMinutes($times);

            return [
                $date,
                $times[0] ?? null,
                count($times) > 1 ? end($times) : null,
                $minutes === null ? null : number_format($minutes / 60, 2, '.', ''),
                $minutes === null ? 'needs_review' : 'complete',
            ];
        });
    }
}
