<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLeaveRequest;
use App\Leave\LeaveCalendar;
use App\Leave\LeaveForm;
use App\Leave\LeaveLedger;
use App\Leave\LeaveSettings;
use App\Leave\LeaveWorkflow;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeaveApplicationController extends Controller
{
    public function create(Request $request): Response
    {
        abort_unless(LeaveWorkflow::canReview($request->user()), 403);

        $employees = LeaveSettings::onBehalfEmployees()
            ->with([
                'department:id,name',
                'position:id,title',
                'plantillaItem:employee_id,department_name,position_title',
            ])
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->get()
            ->map(fn (Employee $employee): array => LeaveForm::applicant($employee, includeSalary: false) + [
                'id' => $employee->id, 'employeeNumber' => $employee->employee_number,
            ])->values();

        return Inertia::render('hris/leave-applications/create', [
            'employees' => $employees,
            'leaveTypes' => LeaveForm::types(),
            'filingDate' => now('Asia/Manila')->toDateString(),
            'independentReview' => LeaveSettings::enabled('on_behalf_independent_review'),
            'unlinkedOnly' => ! config('leave.hrmo_can_file_for_any_employee'),
            'demo' => config('leave.demo'),
            'leaveAllowed' => $request->user()->role?->name === 'HRMO Head',
            'initialRequestType' => $request->routeIs('hris.travel-requests.create') || $request->query('request_type') === 'travel' ? 'travel' : 'leave',
        ]);
    }

    public function store(SubmitLeaveRequest $request, LeaveWorkflow $workflow): RedirectResponse
    {
        $this->authorizeHead($request);
        $user = $request->user();
        $data = $request->validated();
        $employee = Employee::query()->findOrFail((int) $data['employee_id']);
        $workflow->submit($employee, $user, $data, true);

        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => 'Leave application created and sent for review.']);

        return to_route('hris.resources.index', ['resource' => 'leave-applications']);
    }

    public function quote(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'request_type' => ['nullable', 'in:leave,travel'],
            'employee_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
            'dates' => ['nullable', 'array', 'list', 'max:366'],
            'dates.*' => ['array:date,portion'],
            'dates.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'dates.*.portion' => ['required', 'in:whole,am,pm'],
        ]);
        $travel = ($data['request_type'] ?? 'leave') === 'travel';
        $onBehalf = $user->role?->name === 'HRMO Head' || ($travel && $user->role?->name === 'HR Office');
        abort_unless($user->is_active && ($onBehalf || $user->role?->name === 'Employee'), 403);
        $employee = $onBehalf ? LeaveSettings::onBehalfEmployees()
            ->findOrFail((int) ($data['employee_id'] ?? 0)) : $user->employee;
        abort_unless($employee && ($onBehalf || $employee->user_id === $user->id), 403);

        $rows = LeaveCalendar::ordered($data['dates'] ?? []);
        $added = [];
        $skipped = [];
        if (isset($data['from'], $data['to'])) {
            $start = Carbon::parse($data['from']);
            if ($start->diffInDays($data['to']) >= 366) {
                throw ValidationException::withMessages(['dates' => 'Choose a range of up to 366 calendar days.']);
            }
            $holidays = LeaveCalendar::holidays($data['from'], $data['to']);
            $blocked = LeaveWorkflow::blockedDates($employee, $data['from'], $data['to']);
            $selected = array_column($rows, 'portion', 'date');
            foreach ($start->daysUntil($data['to']) as $day) {
                $date = $day->toDateString();
                $reason = $holidays->get($date) ?? match (true) {
                    $day->isWeekend() => 'Weekend',
                    isset($blocked[$date]) => 'Overlaps '.$blocked[$date],
                    isset($selected[$date]) => 'Already added',
                    default => null,
                };
                if ($reason !== null) {
                    $skipped[$date] = $reason;
                } else {
                    $added[] = ['date' => $date, 'portion' => 'whole'];
                }
            }
        }

        $rows = LeaveCalendar::ordered([...$rows, ...$added]);
        if (count($rows) > 366) {
            throw ValidationException::withMessages(['dates' => 'An application can contain up to 366 dates.']);
        }
        $labels = LeaveCalendar::format($rows, LeaveSettings::enabled('bridge_nonworking_days'));

        return response()->json([
            'dates' => $rows, 'skipped' => (object) $skipped,
            'days' => array_sum(array_map(fn (array $day) => $day['portion'] === 'whole' ? 1 : 0.5, $rows)),
            'inclusive' => $labels['inclusive'],
            ...($travel ? [] : ['balances' => LeaveLedger::balances($employee->id)]),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function authorizeHead(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->role?->name === 'HRMO Head', 403);
    }
}
