<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Leave\LeaveWorkflow;
use App\Models\LeaveApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeaveReviewController extends Controller
{
    /** @return array<string, array{string, string}> */
    public static function stages(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        return match ($user->role?->name) {
            'HR Office' => array_fill_keys(LeaveApplication::PENDING_STATUSES, ['recommendation', 'Record recommendation']),
            'HRMO Head' => ['hr_validated' => ['final', 'Finalize decisions']],
            default => [],
        };
    }

    public function recommend(Request $request, LeaveApplication $leave, LeaveWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HR Office', 403);
        $data = $request->validate([
            'recommendation' => ['required', 'in:approval,disapproval'],
            'remarks' => ['nullable', 'required_if:recommendation,disapproval', 'string', 'max:1000'],
        ]);

        $workflow->recommend($leave, $request->user(), $data['recommendation'], $data['remarks'] ?? null);
        Inertia::flash('toast', ['type' => 'success', 'message' => '7.B recommendation saved.']);

        return back();
    }

    public function __invoke(Request $request, LeaveApplication $leave, LeaveWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'decision' => ['nullable', 'in:approved,rejected'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'dates' => ['nullable', 'array', 'list', 'max:366'],
            'dates.*' => ['array:id,status,reason'],
            'dates.*.id' => ['required', 'integer', 'distinct'],
            'dates.*.status' => ['required', 'in:approved,rejected'],
            'dates.*.reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $workflow->finalize($leave, $request->user(), $data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Leave decisions finalized.']);

        return back();
    }

    public function cancel(Request $request, LeaveApplication $leave, LeaveWorkflow $workflow): RedirectResponse
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'date_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $workflow->cancel($leave, $request->user(), $data['date_id'] ?? null, $data['reason']);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Leave cancellation saved.']);

        return back();
    }
}
