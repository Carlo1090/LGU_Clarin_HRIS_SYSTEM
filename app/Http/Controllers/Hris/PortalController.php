<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Services\EmployeeAttendanceMonth;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLeaveRequest;
use App\Leave\LeaveForm;
use App\Leave\LeaveLedger;
use App\Leave\LeaveWorkflow;
use App\Leave\TravelForm;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\Payslip;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
            'my-travel-requests' => 'My travel requests',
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
                : ['title' => $page === 'my-attendance' ? trans('attendance.title') : $title, 'href' => route('hris.portal', $page, false)];
        }

        return $items;
    }

    public function submitLeave(SubmitLeaveRequest $request, LeaveWorkflow $workflow): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;
        abort_unless($employee && $employee->user_id === $user->id, 403);
        $workflow->submit($employee, $user, $request->validated(), false);

        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => 'Leave request submitted.']);

        return to_route('hris.portal', ['page' => 'my-leave-requests']);
    }

    public function __invoke(Request $request, string $page): Response|JsonResponse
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

        if ($page === 'my-attendance') {
            return $this->attendance($request, $employee);
        }

        $leaveRequests = $page === 'my-leave-requests'
            ? $employee?->leaveApplications()->with('leaveType', 'dates', 'employee.department', 'employee.position', 'employee.plantillaItem')->latest('id')->simplePaginate(20)
            : null;
        $leaveForms = $leaveRequests?->getCollection()->mapWithKeys(fn (LeaveApplication $leave) => [$leave->id => LeaveForm::submitted($leave, $user)]);
        $travelRequests = $page === 'my-travel-requests'
            ? $employee?->travelOrders()->with('dates', 'filedBy:id,name', 'employee')->latest('id')->simplePaginate(20)
            : null;
        $travelForms = $travelRequests?->getCollection()->mapWithKeys(fn (TravelOrder $travel) => [$travel->id => TravelForm::record($travel, $user)]);
        $requestPage = in_array($page, ['my-leave-requests', 'my-travel-requests'], true);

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
            'my-leave-credits' => ['Your available balances and credit transactions.', ['Date', 'Credit', 'Entry', 'Application', 'Days', 'Running balance'],
                $employee ? LeaveLedger::history($employee->id) : null],
            'my-leave-requests' => ['Track the status of your leave applications.', ['Leave type', 'Dates', 'Days requested', 'Status', 'Application'],
                $leaveRequests?->through(fn (LeaveApplication $row) => [
                    $row->leaveType?->name,
                    $row->credit_only ?? $row->short_dates ?? implode(' – ', array_filter([$row->start_date, $row->end_date])),
                    $row->credit_only ? null : $row->days_requested, $row->status, $row->id,
                ])],
            'my-travel-requests' => ['Track the status of your travel requests.', ['Reference', 'Dates', 'Days', 'Status', 'Application'],
                $travelRequests?->through(fn (TravelOrder $row) => [
                    $row->travel_order_no, $travelForms[$row->id]['dateLabel'],
                    $travelForms[$row->id]['days'], $row->status, $row->id,
                ])],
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
            'balances' => $employee && ($requestPage || $page === 'my-leave-credits')
                ? LeaveLedger::balances($employee->id) : null,
            'leaveApplicant' => $requestPage && $employee ? LeaveForm::applicant($employee) : null,
            'filingDate' => $requestPage ? now('Asia/Manila')->toDateString() : null,
            'leaveTypes' => $requestPage && $employee ? LeaveForm::types() : null,
            'initialRequestType' => $page === 'my-travel-requests' ? 'travel' : 'leave',
            'demo' => config('leave.demo'),
            'leaveForms' => $leaveForms,
            'travelForms' => $travelForms,
        ]);
    }

    private function attendance(Request $request, ?Employee $employee): Response|JsonResponse
    {
        $today = now('Asia/Manila')->toDateString();
        if ($employee !== null) {
            Gate::authorize('view-own-attendance', $employee);
        }

        if ($request->wantsJson()) {
            abort_if($employee === null || $request->has('employee'), 403);
            $filters = $request->validate([
                'month' => ['sometimes', 'required', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
            ]);

            return response()->json(app(EmployeeAttendanceMonth::class)->forEmployee(
                $employee,
                $filters['month'] ?? substr($today, 0, 7),
                AttendanceCorrectionController::OPEN_STATUSES,
            ))->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept');
        }

        return Inertia::render('hris/my-attendance', [
            'today' => $today,
            'copy' => trans('attendance'),
            'locale' => app()->getLocale(),
            'attendanceUrl' => route('hris.portal', ['page' => 'my-attendance'], false),
            'dtrPreviewUrl' => $employee ? route('hris.attendance.dtr', $employee, false) : null,
            'correctionsUrl' => $employee ? route('hris.attendance-corrections.index', absolute: false) : null,
        ]);
    }
}
