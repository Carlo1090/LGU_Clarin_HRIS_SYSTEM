<?php

namespace App\Leave;

use App\Attendance\Services\DtrRemarks;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveApplicationDate;
use App\Models\LeaveType;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveWorkflow
{
    public const CREDIT_ONLY = ['Monetization of Leave Credits', 'Terminal Leave'];

    public const STUDY_OPTIONS = ['Completion of Master’s Degree', 'BAR/Board Examination Review'];

    public static function canReview(User $actor): bool
    {
        return $actor->is_active && in_array($actor->role?->name, ['HR Office', 'HRMO Head'], true);
    }

    /** @param array<string, mixed> $data */
    public function submit(Employee $employee, User $actor, array $data, bool $onBehalf): LeaveApplication
    {
        return DB::transaction(function () use ($employee, $actor, $data, $onBehalf): LeaveApplication {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($onBehalf && ! LeaveSettings::onBehalfEmployees()->whereKey($employee->id)->exists()) {
                throw ValidationException::withMessages(['employee_id' => LeaveSettings::onBehalfEmployeeMessage()]);
            }
            abort_unless($onBehalf || $employee->user_id === $actor->id, 403);

            $type = LeaveType::query()->where('is_active', true)->findOrFail((int) $data['leave_type_id']);
            $code = LeaveEntitlements::code($type->name);
            if ($code !== null && ! LeaveEntitlements::isEligible($employee, $code)) {
                throw ValidationException::withMessages(['leave_type_id' => 'The employee is not eligible for this leave type.']);
            }
            $source = match ($code) {
                'vacation', 'forced' => 'vacation',
                'sick' => 'sick',
                'wellness', 'special_privilege', 'solo_parent', 'maternity' => $code,
                default => $type->credit_source,
            };
            $creditOnly = in_array($data['reason'], self::CREDIT_ONLY, true) ? $data['reason'] : null;
            $rows = [];
            if ($creditOnly === null) {
                $dates = $data['dates'] ?? [];
                LeaveCalendar::validateCountedDates($dates);
                $rows = LeaveDayTypes::snapshot(LeaveCalendar::ordered($dates));
            }
            $today = now('Asia/Manila')->toDateString();
            $filed = $onBehalf ? ($data['filing_date'] ?? $today) : $today;
            $balances = LeaveLedger::balances($employee->id);
            $used = ['vacation' => 0, 'sick' => 0];
            $annualRemaining = [];
            $allocation = [];

            $units = 0;
            if ($creditOnly === null) {
                $from = $rows[0]['date'];
                $to = $rows[count($rows) - 1]['date'];
                $holidays = LeaveCalendar::holidays($from, $to);
                $workingWeekdays = LeaveSettings::workingWeekdays();
                $blocked = [];
                foreach ($rows as $row) {
                    $date = $row['date'];
                    $portion = $row['portion'];
                    $blocked[$portion] ??= self::blockedDates($employee, $from, $to, $portion);
                    if ($holidays->has($date) || ! in_array(Carbon::parse($date)->dayOfWeekIso, $workingWeekdays, true)) {
                        throw ValidationException::withMessages(['dates' => $date.' is '.($holidays->get($date) ?? 'a nonworking day').'. Remove it and retry.']);
                    }
                    if (isset($blocked[$portion][$date])) {
                        throw ValidationException::withMessages(['dates' => $date.' overlaps '.$blocked[$portion][$date].'.']);
                    }
                    $length = (int) round($row['credit_value'] * LeaveDayTypes::UNITS_PER_CREDIT);
                    $units += $length;
                    $paid = $type->is_paid ? $length : 0;
                    $hold = 0;
                    if (array_key_exists($source, $balances)) {
                        $hold = min($length, max(0, $balances[$source] - $used[$source]));
                        $paid = $hold;
                        $used[$source] += $hold;
                    } elseif ($source !== 'none') {
                        $year = $source === 'maternity' ? (int) substr($filed, 0, 4) : (int) substr($date, 0, 4);
                        if (! isset($annualRemaining[$year])) {
                            $entitlement = collect(LeaveEntitlements::rows($employee, $year))->firstWhere('code', $source);
                            $annualRemaining[$year] = (int) round(($entitlement['balance'] ?? 0) * LeaveDayTypes::UNITS_PER_CREDIT);
                        }
                        $hold = min($length, max(0, $annualRemaining[$year]));
                        $paid = $hold;
                        $annualRemaining[$year] -= $hold;
                    }
                    if ($source !== 'none' && $paid < $length && ! ($data['allow_unpaid'] ?? false)) {
                        throw ValidationException::withMessages(['allow_unpaid' => 'Available credits are insufficient. Allow Leave Without Pay for the shortfall or change your dates.']);
                    }
                    $allocation[] = $row + ['credit_source' => $source, 'held_units' => $hold, 'paid_units' => $paid];
                }
            }

            $dates = LeaveCalendar::format($rows, LeaveSettings::enabled('bridge_nonworking_days'));
            $reason = filled($data['reason_details'] ?? null) ? $data['reason'].' - '.$data['reason_details'] : $data['reason'];
            $leave = $employee->leaveApplications()->create([
                'leave_type_id' => $type->id, 'start_date' => $rows[0]['date'] ?? null,
                'end_date' => $rows === [] ? null : $rows[array_key_last($rows)]['date'],
                'days_requested' => $units / LeaveDayTypes::UNITS_PER_CREDIT, 'reason' => $reason, 'commutation' => $data['commutation'] ?? false,
                'status' => 'pending', 'filing_date' => $filed, 'late_filed' => $filed < $today,
                'filed_on_behalf_by' => $onBehalf ? $actor->id : null, 'credit_only' => $creditOnly,
                'inclusive_dates' => $dates['inclusive'], 'short_dates' => $dates['short'],
                'credit_snapshot' => self::snapshot($balances, $used),
            ]);

            foreach ($allocation as $row) {
                $day = $leave->dates()->create($row);
                if ($day->held_units > 0) {
                    LeaveLedger::post($employee->id, $source, 'hold', -$day->held_units, $actor, $leave, $day);
                }
            }
            self::audit($actor, 'submitted', $leave);
            if ($onBehalf) {
                self::audit($actor, 'created_on_behalf', $leave, ['employee_id' => $employee->id, 'late_filed' => $leave->late_filed]);
            }
            Notification::forEmployee($employee, $leave, 'leave', 'Leave request filed',
                sprintf('Leave request LR-%04d was filed and is waiting for review.', $leave->id));

            return $leave;
        }, 3);
    }

    /** @return array<string, string> */
    public static function blockedDates(Employee $employee, string $from, string $to, string $portion = 'whole'): array
    {
        $dates = LeaveApplicationDate::query()->whereIn('status', ['pending', 'approved'])->whereBetween('date', [$from, $to])
            ->when($portion !== 'whole', fn ($query) => $query->whereIn('portion', ['whole', $portion]))
            ->whereHas('application', fn ($query) => $query->where('employee_id', $employee->id))
            ->with('application:id,filed_on_behalf_by')->get()
            ->mapWithKeys(fn (LeaveApplicationDate $day) => [$day->date => self::conflictLabel($day->application)])->all();

        foreach ($employee->leaveApplications()->whereNull('filing_date')->whereIn('status', [...LeaveApplication::PENDING_STATUSES, 'approved'])
            ->where('start_date', '<=', $to)->where('end_date', '>=', $from)->get() as $legacy) {
            foreach (LeaveCalendar::legacyDates($legacy, $from, $to) as $date) {
                $dates[$date] ??= 'historical application LR-'.str_pad((string) $legacy->id, 4, '0', STR_PAD_LEFT);
            }
        }

        return $dates + TravelWorkflow::blockedDates($employee, $from, $to, $portion);
    }

    private static function conflictLabel(LeaveApplication $leave): string
    {
        return ($leave->filed_on_behalf_by === null ? 'employee-filed application ' : 'application filed on behalf ')
            .'LR-'.str_pad((string) $leave->id, 4, '0', STR_PAD_LEFT);
    }

    public function recommend(LeaveApplication $leave, User $actor, string $recommendation, ?string $remarks): void
    {
        DB::transaction(function () use ($leave, $actor, $recommendation, $remarks): void {
            $entry = $this->lock($leave, $actor);
            abort_unless(self::canReview($actor), 403);
            abort_if(LeaveSettings::enabled('on_behalf_independent_review') && $entry->filed_on_behalf_by === $actor->id, 403);
            if ($entry->filing_date === null || ! in_array($entry->status, LeaveApplication::PENDING_STATUSES, true) || $entry->recommended_by !== null) {
                throw ValidationException::withMessages(['recommendation' => 'This application cannot receive another recommendation.']);
            }
            $entry->update([
                'status' => 'hr_validated', 'recommended_by' => $actor->id,
                'recommendation' => $recommendation, 'recommendation_remarks' => $remarks,
            ]);
            self::audit($actor, 'recommended', $entry, ['recommendation' => $recommendation, 'remarks' => $remarks]);
            Notification::forEmployee($entry->employee, $entry, 'leave', 'Leave request reviewed',
                sprintf('A recommendation was recorded for LR-%04d. The final decision is still pending.', $entry->id));
        }, 3);
    }

    /** @param array<string, mixed> $data */
    public function finalize(LeaveApplication $leave, User $actor, array $data): void
    {
        DB::transaction(function () use ($leave, $actor, $data): void {
            $entry = $this->lock($leave, $actor);
            abort_unless(self::canReview($actor), 403);
            abort_if(LeaveSettings::enabled('on_behalf_independent_review') && $entry->filed_on_behalf_by === $actor->id, 403);
            if (! in_array($entry->status, LeaveApplication::PENDING_STATUSES, true)) {
                throw ValidationException::withMessages(['decision' => 'This application has already been decided.']);
            }
            if ($entry->filing_date === null) {
                throw ValidationException::withMessages(['decision' => 'This historical request has no verified date rows. Refile it with the confirmed dates.']);
            }

            $previousRemarks = $this->dtrRemarks($entry);
            $before = LeaveLedger::balances($entry->employee_id);
            $less = ['vacation' => 0, 'sick' => 0];
            $decision = ['paid' => 0, 'unpaid' => 0, 'other' => null, 'reasons' => []];
            $approved = false;
            if ($entry->credit_only) {
                if (! isset($data['decision'])) {
                    throw ValidationException::withMessages(['decision' => 'Choose a decision for the application.']);
                }
                $approved = $data['decision'] === 'approved';
                $reason = $data['reason'] ?? null;
                $this->requireRejectionReason($approved, $reason);
                foreach (LeaveLedger::undatedDebits($entry) as $source => $units) {
                    $before[$source] += $units;
                    LeaveLedger::post($entry->employee_id, $source, 'release', $units, $actor, $entry);
                }
                if ($approved) {
                    $decision['other'] = $entry->credit_only;
                } else {
                    $decision['reasons'][] = $reason;
                }
                self::audit($actor, $approved ? 'approved' : 'rejected', $entry, ['reason' => $reason]);
            } else {
                $days = $entry->dates()->where('status', 'pending')->get();
                $choices = array_column($data['dates'] ?? [], null, 'id');
                if ($days->modelKeys() === [] || $days->count() !== count($choices) || $days->contains(fn ($day) => ! isset($choices[$day->id]))) {
                    throw ValidationException::withMessages(['decision' => 'Choose a decision for each pending date. Refresh the record if it changed.']);
                }
                foreach ($days as $day) {
                    $choice = $choices[$day->id];
                    $accept = $choice['status'] === 'approved';
                    $reason = $choice['reason'] ?? null;
                    $this->requireRejectionReason($accept, $reason);
                    $day->update(['status' => $choice['status'], 'reason' => $accept ? null : $reason]);
                    if ($day->held_units > 0 && $day->credit_source !== 'none') {
                        $source = $day->credit_source;
                        if (array_key_exists($source, $before)) {
                            $before[$source] += $day->held_units;
                        }
                        $this->resolveHold($entry, $actor, $source, $day->held_units, $accept, $day, $reason);
                        if ($accept && array_key_exists($source, $less)) {
                            $less[$source] += $day->held_units;
                        }
                    }
                    if ($accept) {
                        $approved = true;
                        $decision['paid'] += $day->paid_units / LeaveDayTypes::UNITS_PER_CREDIT;
                        $decision['unpaid'] += ($day->units() - $day->paid_units) / LeaveDayTypes::UNITS_PER_CREDIT;
                    } else {
                        $decision['reasons'][] = $day->date.($day->portion === 'whole' ? '' : ' ('.strtoupper($day->portion).')').': '.$reason;
                    }
                    self::audit($actor, $accept ? 'approved' : 'rejected', $entry, ['date' => $day->date, 'reason' => $reason]);
                }
            }

            $entry->update([
                'status' => $approved ? 'approved' : 'rejected', 'approved_by' => $approved ? $actor->id : null,
                'credit_snapshot' => self::snapshot($before, $less), 'final_decision' => $decision,
            ]);
            self::audit($actor, 'finalized', $entry, ['status' => $entry->status]);
            DtrRemarks::auditChanges($entry, $entry->employee_id, $actor->id, $previousRemarks, $this->dtrRemarks($entry));
            Notification::forEmployee($entry->employee, $entry, 'leave', 'Leave decision available',
                sprintf('A decision was recorded for LR-%04d. Open My Leave Requests for the details.', $entry->id));
        }, 3);
    }

    public function cancel(LeaveApplication $leave, User $actor, ?int $dateId, string $reason): void
    {
        DB::transaction(function () use ($leave, $actor, $dateId, $reason): void {
            $entry = $this->lock($leave, $actor);
            abort_unless($actor->role?->name === 'HRMO Head', 403);
            if (! in_array($entry->status, [...LeaveApplication::PENDING_STATUSES, 'approved'], true)
                || ($entry->filing_date === null && ($entry->status === 'approved' || $dateId !== null))) {
                throw ValidationException::withMessages(['reason' => 'This application cannot be cancelled without reconciling its historical decision.']);
            }

            $previousRemarks = $this->dtrRemarks($entry);
            if ($entry->credit_only) {
                abort_if($dateId !== null, 404);
                foreach (LeaveLedger::undatedDebits($entry) as $source => $units) {
                    LeaveLedger::post($entry->employee_id, $source, $entry->status === 'approved' ? 'reversal' : 'release', $units, $actor, $entry, reason: $reason);
                }
            } elseif ($entry->filing_date !== null) {
                $active = $entry->dates()->whereIn('status', ['pending', 'approved']);
                $days = (clone $active)->when($dateId !== null, fn ($query) => $query->whereKey($dateId))->get();
                if ($days->isEmpty()) {
                    throw ValidationException::withMessages(['reason' => 'No active leave dates match this cancellation.']);
                }
                foreach ($days as $day) {
                    if ($day->held_units > 0) {
                        LeaveLedger::post($entry->employee_id, $day->credit_source, $day->status === 'approved' ? 'reversal' : 'release',
                            $day->held_units, $actor, $entry, $day, $reason);
                    }
                    $day->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
                }
                if (! $active->exists()) {
                    $entry->update(['status' => 'cancelled']);
                }
            }
            if ($entry->credit_only || $entry->filing_date === null) {
                $entry->update(['status' => 'cancelled']);
            }
            self::audit($actor, 'cancelled', $entry, ['date_id' => $dateId, 'reason' => $reason]);
            DtrRemarks::auditChanges($entry, $entry->employee_id, $actor->id, $previousRemarks, $this->dtrRemarks($entry));
            Notification::forEmployee($entry->employee, $entry, 'leave', 'Leave cancellation recorded',
                sprintf('HR recorded a cancellation for LR-%04d. Open My Leave Requests for the affected dates.', $entry->id));
        }, 3);
    }

    /** @return array<string, list<string>> */
    private function dtrRemarks(LeaveApplication $leave): array
    {
        if ($leave->start_date === null || $leave->end_date === null) {
            return [];
        }

        return DtrRemarks::approvedLabels($leave->employee, $leave->start_date, $leave->end_date);
    }

    private function lock(LeaveApplication $leave, User $actor): LeaveApplication
    {
        $employee = $leave->employee()->lockForUpdate()->firstOrFail();
        abort_if(! $actor->is_active || $employee->user_id === $actor->id || $actor->employee_id === $employee->id, 403);

        return LeaveApplication::query()->lockForUpdate()->findOrFail($leave->id);
    }

    private function requireRejectionReason(bool $approved, ?string $reason): void
    {
        if (! $approved && blank($reason)) {
            throw ValidationException::withMessages(['decision' => 'Enter a reason for each rejection.']);
        }
    }

    private function resolveHold(LeaveApplication $leave, User $actor, string $source, int $units, bool $approved, ?LeaveApplicationDate $day, ?string $reason): void
    {
        LeaveLedger::post($leave->employee_id, $source, 'release', $units, $actor, $leave, $day, $reason);
        if ($approved) {
            LeaveLedger::post($leave->employee_id, $source, 'deduction', -$units, $actor, $leave, $day);
        }
    }

    /**
     * @param  array<string, int>  $before
     * @param  array<string, int>  $less
     * @return array<string, array{total: float|int, less: float|int, balance: float|int}>
     */
    private static function snapshot(array $before, array $less): array
    {
        $snapshot = [];
        foreach (LeaveLedger::SOURCES as $source) {
            $snapshot[$source] = [
                'total' => $before[$source] / LeaveDayTypes::UNITS_PER_CREDIT,
                'less' => $less[$source] / LeaveDayTypes::UNITS_PER_CREDIT,
                'balance' => ($before[$source] - $less[$source]) / LeaveDayTypes::UNITS_PER_CREDIT,
            ];
        }

        return $snapshot;
    }

    /** @param array<string, mixed> $metadata */
    public static function audit(User $actor, string $action, Model $model, array $metadata = []): void
    {
        AuditLog::create([
            'user_id' => $actor->id, 'action' => 'leave.'.$action, 'model_type' => $model::class,
            'model_id' => $model->getKey(), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
        ]);
    }
}
