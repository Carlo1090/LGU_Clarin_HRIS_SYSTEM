<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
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
        abort_unless(TravelWorkflow::canCreate($request->user()), 403);

        return to_route('hris.resources.index', ['resource' => 'leave-applications', 'request_type' => 'travel'] + $request->only(['status', 'date', 'q', 'column', 'page']));
    }

    public function store(Request $request, TravelWorkflow $workflow): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($request->routeIs('hris.travel-requests.on-behalf') && TravelWorkflow::canCreate($actor), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'location' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:2000'],
            'dates' => ['required', 'array', 'list', 'min:1', 'max:366'],
            'dates.*' => ['array:date,portion'],
            'dates.*.date' => ['required', 'date_format:Y-m-d', 'distinct'],
            'dates.*.portion' => ['required', 'in:whole,am,pm'],
        ]);
        $employee = Employee::query()->findOrFail($request->integer('employee_id'));
        $travel = $workflow->submit($employee, $actor, $data);
        Inertia::flash('toast', ['type' => 'success', 'kind' => 'create', 'message' => "Travel request {$travel->travel_order_no} submitted."]);

        return to_route('hris.resources.index', ['resource' => 'leave-applications', 'request_type' => 'travel']);
    }

    public function recommend(): never
    {
        abort(403);
    }

    public function review(Request $request, TravelOrder $travel, TravelWorkflow $workflow): RedirectResponse
    {
        abort_unless(TravelWorkflow::canApprove($travel, $request->user()), 403);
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
        abort_unless(TravelWorkflow::canCreate($request->user()) && $request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'date_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $workflow->cancel($travel, $request->user(), $data['date_id'] ?? null, $data['reason']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Travel cancellation saved.']);

        return back();
    }
}
