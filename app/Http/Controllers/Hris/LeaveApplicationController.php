<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitLeaveRequest;
use App\Leave\LeaveCalendar;
use App\Leave\LeaveDayTypes;
use App\Leave\LeaveEntitlements;
use App\Leave\LeaveForm;
use App\Leave\LeaveLedger;
use App\Leave\LeaveSettings;
use App\Leave\LeaveWorkflow;
use App\Leave\TravelWorkflow;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeaveApplicationController extends Controller
{
    public function create(Request $request): Response
    {
        abort_unless(LeaveWorkflow::canReview($request->user()), 403);
        $travelAllowed = TravelWorkflow::canCreate($request->user());
        $initialTravel = $request->query('request_type') === 'travel';
        abort_if($initialTravel && ! $travelAllowed, 403);

        $employeeOptions = fn ($query) => $query->with([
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
            'employees' => $employeeOptions(LeaveSettings::onBehalfEmployees()),
            'travelEmployees' => $travelAllowed ? $employeeOptions(TravelWorkflow::eligibleEmployees($request->user())) : [],
            'leaveTypes' => LeaveForm::types(),
            'filingDate' => now('Asia/Manila')->toDateString(),
            'independentReview' => LeaveSettings::enabled('on_behalf_independent_review'),
            'unlinkedOnly' => ! config('leave.hrmo_can_file_for_any_employee'),
            'demo' => config('leave.demo'),
            'leaveAllowed' => true,
            'travelAllowed' => $travelAllowed,
            'initialRequestType' => $initialTravel ? 'travel' : 'leave',
        ]);
    }

    public function store(SubmitLeaveRequest $request, LeaveWorkflow $workflow): RedirectResponse
    {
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
            'from' => ['nullable', 'required_with:to,working_day_count', 'date_format:Y-m-d'],
            'to' => ['nullable', Rule::requiredIf($request->filled('from') && ! $request->filled('working_day_count')), 'prohibits:working_day_count', 'date_format:Y-m-d', 'after_or_equal:from'],
            'working_day_count' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.LeaveSettings::MAX_SUPPORTED_DATES],
            'preview_count' => ['sometimes', 'boolean'],
            'dates' => ['nullable', 'array', 'list', 'max:366'],
            'changed_dates' => ['sometimes', 'array', 'list', 'max:366'],
            'changed_dates.*' => ['required', 'date_format:Y-m-d', 'distinct'],
            'range_day_type' => ['sometimes', 'required', 'string', 'max:32'],
            'range_portion' => ['sometimes', 'required', 'in:whole,am,pm'],
            'dates.*' => ['array:date,portion,day_type,counted'],
            ...LeaveCalendar::countedDateRules(),
            'dates.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'dates.*.portion' => ['required', 'in:whole,am,pm'],
            'dates.*.day_type' => ['sometimes', 'required', 'string', 'max:32'],
        ]);
        $travel = ($data['request_type'] ?? 'leave') === 'travel';
        abort_if($travel && ! TravelWorkflow::canCreate($user), 403);
        $onBehalf = LeaveWorkflow::canReview($user);
        abort_unless($user->is_active && ($onBehalf || $user->role?->name === 'Employee'), 403);
        $employee = $onBehalf ? ($travel ? TravelWorkflow::eligibleEmployees($user) : LeaveSettings::onBehalfEmployees())
            ->findOrFail((int) ($data['employee_id'] ?? 0)) : $user->employee;
        abort_unless($employee && ($onBehalf || $employee->user_id === $user->id), 403);

        $rows = LeaveCalendar::ordered($data['dates'] ?? []);
        $added = [];
        $skipped = [];
        $endsOn = null;
        if (isset($data['working_day_count'])) {
            $count = (int) $data['working_day_count'];
            LeaveCalendar::validateDateCount($count);
            $dates = LeaveCalendar::datesByCount($data['from'], $count);
            $endsOn = $dates[$count - 1];
            if ($data['preview_count'] ?? false) {
                return response()->json(['endsOn' => $endsOn])->header('Cache-Control', 'private, no-store');
            }

            $row = ['date' => $dates[0], 'portion' => 'whole'];
            $dayType = $travel ? null : ($data['range_day_type'] ?? 'regular');
            if ($dayType !== null && LeaveDayTypes::snapshot([$row + ['day_type' => $dayType]])[0]['portion'] !== 'whole') {
                throw ValidationException::withMessages(['dates' => 'Choose a whole-day type when adding dates by count.']);
            }

            $blocked = LeaveWorkflow::blockedDates($employee, $dates[0], $endsOn);
            $selected = array_fill_keys(array_column($rows, 'date'), 'Already added');
            $conflicts = array_intersect_key($selected + $blocked, array_fill_keys($dates, true));
            if ($conflicts !== []) {
                $datesWithConflicts = array_keys($conflicts);
                sort($datesWithConflicts);
                throw ValidationException::withMessages(['dates' => 'These dates overlap existing dates: '.implode(', ', $datesWithConflicts).'.']);
            }

            foreach ($dates as $index => $date) {
                $added[] = ['date' => $date, 'portion' => 'whole', 'counted' => ['from' => $data['from'], 'position' => $index + 1]]
                    + ($dayType === null ? [] : ['day_type' => $dayType]);
            }
        } elseif (isset($data['from'], $data['to'])) {
            $start = Carbon::parse($data['from']);
            if ($start->diffInDays($data['to']) >= 366) {
                throw ValidationException::withMessages(['dates' => 'Choose a range of up to 366 calendar days.']);
            }
            $holidays = LeaveCalendar::holidays($data['from'], $data['to']);
            $workingWeekdays = LeaveSettings::workingWeekdays();
            $rangeRow = ['date' => $data['from'], 'portion' => $travel ? ($data['range_portion'] ?? 'whole') : 'whole'];
            if (! $travel) {
                $rangeRow = LeaveDayTypes::snapshot([
                    $rangeRow + ['day_type' => $data['range_day_type'] ?? 'regular'],
                ])[0];
            }
            $blocked = LeaveWorkflow::blockedDates($employee, $data['from'], $data['to'], $rangeRow['portion']);
            $selected = array_column($rows, 'portion', 'date');
            foreach ($start->daysUntil($data['to']) as $day) {
                $date = $day->toDateString();
                $reason = $holidays->get($date) ?? match (true) {
                    ! in_array($day->dayOfWeekIso, $workingWeekdays, true) => $day->isWeekend() ? 'Weekend' : 'Nonworking day',
                    isset($blocked[$date]) => 'Overlaps '.$blocked[$date],
                    isset($selected[$date]) => 'Already added',
                    default => null,
                };
                if ($reason !== null) {
                    $skipped[$date] = $reason;
                } else {
                    $added[] = ['date' => $date, 'portion' => $rangeRow['portion']]
                        + ($travel ? [] : ['day_type' => $rangeRow['day_type']]);
                }
            }
        }

        $rows = LeaveCalendar::ordered([...$rows, ...$added]);
        LeaveCalendar::validateDateCount(count($rows));
        if (! $travel) {
            $rows = array_map(
                fn (array $snapshot, array $row) => $snapshot + array_intersect_key($row, ['counted' => true]),
                LeaveDayTypes::snapshot($rows),
                $rows,
            );
        }
        $changedDates = array_fill_keys($data['changed_dates'] ?? [], true);
        $changedRows = array_filter($rows, fn (array $row) => isset($changedDates[$row['date']]));
        if ($changedRows !== []) {
            $from = $changedRows[array_key_first($changedRows)]['date'];
            $to = $changedRows[array_key_last($changedRows)]['date'];
            $blocked = [];
            $conflicts = [];
            foreach ($changedRows as $row) {
                $portion = $row['portion'];
                $date = $row['date'];
                $blocked[$portion] ??= LeaveWorkflow::blockedDates($employee, $from, $to, $portion);
                if (isset($blocked[$portion][$date])) {
                    $conflicts[] = $date.' overlaps '.$blocked[$portion][$date].'.';
                }
            }
            if ($conflicts !== []) {
                throw ValidationException::withMessages(['dates' => implode(' ', $conflicts)]);
            }
        }
        $labels = LeaveCalendar::format($rows, LeaveSettings::enabled('bridge_nonworking_days'));
        $days = $travel
            ? array_sum(array_map(fn (array $day) => $day['portion'] === 'whole' ? 1 : 0.5, $rows))
            : round(array_sum(array_column($rows, 'credit_value')), 3);
        $creditProps = [];
        if (! $travel) {
            $balances = LeaveLedger::balances($employee->id);
            $creditQuote = [];
            foreach ($balances as $source => $balance) {
                $charge = min(max(0, $balance), (int) round($days * LeaveDayTypes::UNITS_PER_CREDIT));
                $creditQuote[$source] = ['thisApplication' => $charge, 'remaining' => $balance - $charge];
            }
            $creditProps = [
                'balances' => $balances,
                'creditQuote' => $creditQuote,
                'creditRows' => LeaveEntitlements::formRows($employee, (int) now('Asia/Manila')->year, $balances),
                'unavailableLeaveTypes' => LeaveEntitlements::unavailableLeaveTypes($employee),
                'dayTypes' => DB::table('leave_day_types')->where('is_active', true)
                    ->orderBy('schedule', 'desc')->orderByRaw("CASE portion WHEN 'whole' THEN 0 WHEN 'am' THEN 1 ELSE 2 END")
                    ->get(['code', 'label', 'credit_value', 'portion']),
            ];
        }

        return response()->json([
            'dates' => $rows, 'skipped' => (object) $skipped,
            'days' => $days,
            'inclusive' => $labels['inclusive'],
            'endsOn' => $endsOn,
            ...$creditProps,
        ])->header('Cache-Control', 'private, no-store');
    }
}
