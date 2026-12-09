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
        if (! $user->is_active) {
            return [];
        }

        $stages = match ($user->role?->name) {
            'HR Office' => ['pending' => ['hr_validated', 'Validate leave']],
            'HRMO Head' => ['hr_validated' => ['approved', 'Approve leave']],
            default => [],
        };

        if (isset($stages['hr_validated']) && ! User::query()->where('is_active', true)->whereRelation('role', 'name', 'HR Office')->exists()) {
            $stages['pending'] = $stages['hr_validated'];
        }

        return $stages;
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
            if (in_array($next, ['hr_validated', 'approved'], true) && $entry->leaveType?->is_paid) {
                $year = (int) substr($entry->start_date, 0, 4);
                if ($year !== (int) substr($entry->end_date, 0, 4)) {
                    throw ValidationException::withMessages(['decision' => 'Split this paid leave request into separate requests for each calendar year.']);
                }

                $credits = $employee->leaveCredits()
                    ->where('leave_type_id', $entry->leave_type_id)->where('year', $year)
                    ->lockForUpdate()->get();

                if ($credits->count() !== 1 || $credits->first()->remaining_days < $entry->days_requested) {
                    throw ValidationException::withMessages(['decision' => "This request needs one {$year} balance with at least {$entry->days_requested} days available for {$entry->leaveType->name}."]);
                }

                if ($next === 'approved') {
                    $credit = $credits->first();
                    $credit->update([
                        'remaining_days' => $credit->remaining_days - $entry->days_requested,
                        'used_days' => $credit->used_days + $entry->days_requested,
                    ]);
                }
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
