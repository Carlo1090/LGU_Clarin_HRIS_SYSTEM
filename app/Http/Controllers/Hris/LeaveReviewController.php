<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LeaveApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class LeaveReviewController extends Controller
{
    /** @return array<string, array{string, string}> */
    public static function stages(User $user): array
    {
        if (! $user->is_active || ! in_array($user->role?->name, ['HR Office', 'HRMO Head'], true)) {
            return [];
        }

        return array_fill_keys(['pending', 'department_reviewed', 'hr_validated'], ['approved', 'Approve leave']);
    }

    public function __invoke(Request $request, LeaveApplication $leave): RedirectResponse
    {
        $user = $request->user();
        $stages = self::stages($user);
        abort_if($stages === [], 403);
        $data = $request->validate(['decision' => ['required', 'in:advance,reject']]);

        DB::transaction(function () use ($user, $stages, $data, $leave): void {
            $employee = $leave->employee()->lockForUpdate()->firstOrFail();
            $entry = LeaveApplication::query()->lockForUpdate()->findOrFail($leave->id);
            abort_if($employee->user_id === $user->id || (int) $user->employee_id === (int) $employee->id, 403);

            $previous = $entry->status;
            $stage = $stages[$previous] ?? null;
            if ($stage === null) {
                throw ValidationException::withMessages(['decision' => 'This request is not at a stage your account can review.']);
            }

            $next = $data['decision'] === 'reject' ? 'rejected' : $stage[0];
            if ($next === 'approved' && $entry->leaveType?->is_paid) {
                $leaveType = $entry->leaveType->name;
                $year = (int) substr($entry->start_date, 0, 4);
                $endYear = (int) substr($entry->end_date, 0, 4);
                if ($year !== $endYear) {
                    throw ValidationException::withMessages(['decision' => "This {$leaveType} request spans {$year} and {$endYear}. Paid leave is deducted from one calendar year's balance. Ask the employee to submit a separate request for each year."]);
                }

                $credits = $employee->leaveCredits()
                    ->where('leave_type_id', $entry->leave_type_id)->where('year', $year)
                    ->lockForUpdate()->get();

                if ($credits->isEmpty()) {
                    throw ValidationException::withMessages(['decision' => "No {$year} leave-credit balance is recorded for this employee's {$leaveType}. The request requires {$entry->days_requested} days. Verify and record the employee's balance before retrying approval."]);
                }

                if ($credits->count() > 1) {
                    throw ValidationException::withMessages(['decision' => "Found {$credits->count()} {$year} balances for this employee's {$leaveType}. The system needs one verified balance to deduct the requested {$entry->days_requested} days. Reconcile the duplicate balances before retrying approval."]);
                }

                $credit = $credits->first();
                if ($credit->remaining_days < $entry->days_requested) {
                    $shortfall = $entry->days_requested - $credit->remaining_days;
                    throw ValidationException::withMessages(['decision' => "The {$year} {$leaveType} balance covers {$credit->remaining_days} of the {$entry->days_requested} days requested. The request exceeds the balance by {$shortfall}. Verify the balance or ask the employee to submit a request within their available days."]);
                }

                $credit->update([
                    'remaining_days' => $credit->remaining_days - $entry->days_requested,
                    'used_days' => $credit->used_days + $entry->days_requested,
                ]);
            }

            $entry->update(['status' => $next, 'approved_by' => $next === 'approved' ? $user->id : null]);
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'leave.'.$next,
                'model_type' => LeaveApplication::class,
                'model_id' => $entry->id,
                'metadata' => json_encode(['from' => $previous, 'to' => $next], JSON_THROW_ON_ERROR),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Leave decision saved.']);

        return back();
    }
}
