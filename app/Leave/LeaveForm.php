<?php

namespace App\Leave;

use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class LeaveForm
{
    /** @return Collection<int, LeaveType> */
    public static function types(): Collection
    {
        return LeaveType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'description', 'credit_source']);
    }

    /** @return array<string, mixed> */
    public static function applicant(Employee $employee, bool $includeSalary = true): array
    {
        return [
            'firstName' => $employee->first_name,
            'middleName' => $employee->middle_name,
            'lastName' => $employee->last_name,
            'suffix' => $employee->suffix,
            'department' => $employee->plantillaItem->department_name ?? $employee->department?->name,
            'position' => $employee->plantillaItem->position_title ?? $employee->position?->title,
            'salary' => ! $includeSalary || $employee->plantillaItem?->actual_annual_salary === null
                ? null
                : number_format((float) $employee->plantillaItem->actual_annual_salary / 12, 2),
        ];
    }

    /** @return array<string, mixed> */
    public static function submitted(LeaveApplication $leave, User $actor): array
    {
        $own = $leave->employee->user_id === $actor->id || $actor->employee_id === $leave->employee_id;
        $pending = in_array($leave->status, LeaveApplication::PENDING_STATUSES, true);
        $independent = LeaveSettings::enabled('on_behalf_independent_review');
        $isFiler = $independent && $leave->filed_on_behalf_by === $actor->id;
        $head = $actor->role?->name === 'HRMO Head' && ! $own;
        $approvalBlockedReason = match (true) {
            ! $pending || $actor->role?->name !== 'HRMO Head' => null,
            $own => 'Another HRMO Head must review your own leave application.',
            $leave->filing_date === null => 'This historical application must be refiled with confirmed leave dates.',
            $isFiler && $leave->recommended_by === null => 'An HR Office reviewer must save the 7.B recommendation. Another HRMO Head must then finalize this application because you filed it on behalf of the employee.',
            $isFiler => 'Another HRMO Head must finalize this application because you filed it on behalf of the employee.',
            $leave->status !== 'hr_validated' || $leave->recommended_by === null => 'An HR Office reviewer must save the 7.B recommendation before you can approve this application.',
            $leave->recommended_by === $actor->id => 'Another HRMO Head must finalize this application because you recorded the recommendation.',
            default => null,
        };

        return [
            'applicant' => self::applicant($leave->employee),
            'filingDate' => $leave->filing_date ? Carbon::parse($leave->filing_date)->format('F j, Y')
                : ($leave->created_at?->copy()->setTimezone('Asia/Manila')->format('F j, Y') ?? ''),
            'leaveType' => $leave->leaveType->name,
            'inclusiveDates' => $leave->inclusive_dates ?? implode(' – ', array_filter([$leave->start_date, $leave->end_date])),
            'daysRequested' => $leave->credit_only ? '' : (string) (float) $leave->days_requested,
            'reason' => self::displayReason($leave->reason),
            'commutation' => (bool) $leave->commutation,
            'dates' => $leave->dates->map(fn ($date) => $date->only('id', 'date', 'portion', 'status', 'reason', 'cancellation_reason', 'paid_units'))->values(),
            'credits' => $leave->credit_snapshot,
            'recommendation' => $leave->recommendation,
            'recommendationRemarks' => $leave->recommendation_remarks,
            'decision' => $leave->credit_only && isset($leave->final_decision['other'])
                ? array_replace($leave->final_decision, ['other' => $leave->credit_only])
                : $leave->final_decision,
            'creditOnly' => (bool) $leave->credit_only,
            'filedOnBehalf' => $leave->filed_on_behalf_by !== null,
            'lateFiled' => $leave->late_filed,
            'demo' => config('leave.demo'),
            'canRecommend' => $pending && ! $own && ! $isFiler && $actor->role?->name === 'HR Office' && $leave->recommended_by === null && $leave->filing_date !== null,
            'canFinalize' => $head && $pending && $approvalBlockedReason === null,
            'approvalBlockedReason' => $approvalBlockedReason,
            'canCancel' => $head && ($pending || ($leave->status === 'approved' && $leave->filing_date !== null)),
        ];
    }

    private static function displayReason(?string $reason): ?string
    {
        foreach ([...LeaveWorkflow::CREDIT_ONLY, ...LeaveWorkflow::STUDY_OPTIONS] as $option) {
            if (str_starts_with($reason ?? '', $option.' - ')) {
                return $option;
            }
        }

        return $reason;
    }
}
