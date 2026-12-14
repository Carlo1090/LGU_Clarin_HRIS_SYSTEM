<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Leave\LeaveWorkflow;
use App\Leave\TravelWorkflow;
use App\Models\Employee;
use App\Models\TravelOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TravelRequestController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        abort_unless(LeaveWorkflow::canReview($request->user()), 403);

        return to_route('hris.resources.index', ['resource' => 'leave-applications', 'request_type' => 'travel'] + $request->only(['status', 'date', 'q', 'column', 'page']));
    }

    public function store(Request $request, TravelWorkflow $workflow): RedirectResponse
    {
        $actor = $request->user();
        $onBehalf = $request->routeIs('hris.travel-requests.on-behalf');
        abort_unless($actor->is_active && ($onBehalf ? LeaveWorkflow::canReview($actor) : $actor->role?->name === 'Employee'), 403);
        $data = $request->validate([
            'employee_id' => $onBehalf ? ['required', 'integer', 'exists:employees,id'] : ['exclude'],
            'location' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:2000'],
            'dates' => ['required', 'array', 'list', 'min:1', 'max:366'],
            'dates.*' => ['array:date,portion'],
            'dates.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'dates.*.portion' => ['required', 'in:whole,am,pm'],
        ]);
        $employee = $onBehalf ? Employee::query()->findOrFail($request->integer('employee_id')) : $actor->employee;
        abort_unless($employee !== null, 403);
        $travel = $workflow->submit($employee, $actor, $data, $onBehalf);
        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => "Travel request {$travel->travel_order_no} submitted."]);

        return $onBehalf
            ? to_route('hris.resources.index', ['resource' => 'leave-applications', 'request_type' => 'travel'])
            : back();
    }

    public function recommend(Request $request, TravelOrder $travel, TravelWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HR Office', 403);
        $data = $request->validate([
            'recommendation' => ['required', 'in:approval,disapproval'],
            'remarks' => ['nullable', 'required_if:recommendation,disapproval', 'string', 'max:1000'],
        ]);
        $workflow->recommend($travel, $request->user(), $data['recommendation'], $data['remarks'] ?? null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Travel recommendation saved.']);

        return back();
    }

    public function review(Request $request, TravelOrder $travel, TravelWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'dates' => ['required', 'array', 'list', 'min:1', 'max:366'],
            'dates.*' => ['array:id,status,reason'],
            'dates.*.id' => ['required', 'integer', 'distinct'],
            'dates.*.status' => ['required', 'in:approved,rejected'],
            'dates.*.reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $workflow->decide($travel, $request->user(), $data['dates']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Travel decisions saved.']);

        return back();
    }

    public function cancel(Request $request, TravelOrder $travel, TravelWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'date_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $workflow->cancel($travel, $request->user(), $data['date_id'] ?? null, $data['reason']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Travel cancellation saved.']);

        return back();
    }
}
