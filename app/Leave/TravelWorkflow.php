<?php

namespace App\Leave;

use App\Attendance\Services\DtrRemarks;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TravelWorkflow
{
    /** @return array<string, string> */
    public static function blockedDates(Employee $employee, string $from, string $to): array
    {
        $blocked = [];
        $orders = $employee->travelOrders()->with('dates')
            ->whereIn('status', [...TravelOrder::PENDING_STATUSES, 'approved'])
            ->where('departure_date', '<=', $to)->where('return_date', '>=', $from)
            ->orderBy('id')->get();
        foreach ($orders as $order) {
            foreach (array_keys($order->portionsBetween($from, $to, approvedOnly: false)) as $day) {
                $blocked[$day] ??= 'travel request '.$order->travel_order_no;
            }
        }

        return $blocked;
    }

    /** @param array{location: string, purpose: string, dates: list<array{date: string, portion: string}>} $data */
    public function submit(Employee $employee, User $actor, array $data, bool $onBehalf): TravelOrder
    {
        abort_unless($actor->is_active && ($onBehalf ? LeaveWorkflow::canReview($actor) : $actor->role?->name === 'Employee'), 403);

        return DB::transaction(function () use ($employee, $actor, $data, $onBehalf) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($onBehalf && ! LeaveSettings::onBehalfEmployees()->whereKey($employee->id)->exists()) {
                throw ValidationException::withMessages(['employee_id' => LeaveSettings::onBehalfEmployeeMessage()]);
            }
            abort_unless($onBehalf || ($employee->user_id === $actor->id && $actor->employee_id === $employee->id), 403);
            $rows = LeaveCalendar::ordered($data['dates']);
            if ($rows === []) {
                throw ValidationException::withMessages(['dates' => 'Add at least one travel date before submitting.']);
            }
            $from = $rows[0]['date'];
            $to = $rows[count($rows) - 1]['date'];
            $holidays = LeaveCalendar::holidays($from, $to);
            $blocked = LeaveWorkflow::blockedDates($employee, $from, $to);
            foreach ($rows as $row) {
                $date = $row['date'];
                $reason = $holidays->get($date) ?? match (true) {
                    Carbon::parse($date)->isWeekend() => 'Weekend',
                    isset($blocked[$date]) => 'Overlaps '.$blocked[$date],
                    default => null,
                };
                if ($reason !== null) {
                    throw ValidationException::withMessages(['dates' => "$date: $reason."]);
                }
            }

            $order = $employee->travelOrders()->create([
                'travel_order_no' => 'PENDING-'.Str::uuid(),
                'destination' => $data['location'], 'purpose' => $data['purpose'],
                'departure_date' => $from, 'return_date' => $to,
                'status' => 'pending', 'filing_date' => now('Asia/Manila')->toDateString(),
                'filed_on_behalf_by' => $onBehalf ? $actor->id : null,
            ]);
            $number = sprintf('TO-%04d', $order->id);
            for ($suffix = 1; TravelOrder::query()->where('travel_order_no', $number)->exists(); $suffix++) {
                $number = sprintf('TO-%04d-%d', $order->id, $suffix);
            }
            $order->update(['travel_order_no' => $number]);
            $order->dates()->createMany($rows);
            self::audit($actor, $order, 'submitted', ['on_behalf' => $onBehalf]);

            return $order;
        }, 3);
    }

    public function recommend(TravelOrder $travel, User $actor, string $recommendation, ?string $remarks): void
    {
        DB::transaction(function () use ($travel, $actor, $recommendation, $remarks): void {
            [$order] = $this->lock($travel, $actor, 'HR Office');
            if ($order->status !== 'pending') {
                throw ValidationException::withMessages(['recommendation' => 'This travel request is no longer awaiting recommendation.']);
            }
            $order->update([
                'status' => 'hr_validated', 'recommended_by' => $actor->id,
                'recommendation' => $recommendation, 'recommendation_remarks' => $remarks,
            ]);
            self::audit($actor, $order, 'recommended', ['recommendation' => $recommendation, 'remarks' => $remarks]);
        }, 3);
    }

    /** @param list<array{id: int, status: string, reason?: string|null}> $choices */
    public function decide(TravelOrder $travel, User $actor, array $choices): void
    {
        DB::transaction(function () use ($travel, $actor, $choices): void {
            [$order, $employee] = $this->lock($travel, $actor, 'HRMO Head');
            abort_if($order->recommended_by === $actor->id, 403);
            if ($order->status !== 'hr_validated' || $order->recommended_by === null) {
                throw ValidationException::withMessages(['dates' => 'An HR Office reviewer must recommend this travel request before a decision.']);
            }
            $dates = $order->dates()->where('status', 'pending')->get();
            $choicesById = array_column($choices, null, 'id');
            if ($dates->isEmpty() || $dates->count() !== count($choicesById) || $dates->contains(fn ($day) => ! isset($choicesById[$day->id]))) {
                throw ValidationException::withMessages(['dates' => 'Choose a decision for each pending travel date.']);
            }
            $before = DtrRemarks::approvedLabels($employee, $order->departure_date, $order->return_date);
            $approved = false;
            foreach ($dates as $day) {
                $choice = $choicesById[$day->id];
                $accepted = $choice['status'] === 'approved';
                $reason = $accepted ? null : ($choice['reason'] ?? null);
                if (! $accepted && blank($reason)) {
                    throw ValidationException::withMessages(['dates' => 'Enter a reason for each rejected travel date.']);
                }
                $day->update(['status' => $choice['status'], 'reason' => $reason]);
                self::audit($actor, $order, $choice['status'], ['date' => $day->date, 'reason' => $reason]);
                $approved = $approved || $accepted;
            }
            $order->update(['status' => $approved ? 'approved' : 'rejected', 'decided_by' => $actor->id]);
            DtrRemarks::auditChanges($order, $employee->id, $actor->id, $before,
                DtrRemarks::approvedLabels($employee, $order->departure_date, $order->return_date));
        }, 3);
    }

    public function cancel(TravelOrder $travel, User $actor, ?int $dateId, string $reason): void
    {
        DB::transaction(function () use ($travel, $actor, $dateId, $reason): void {
            [$order, $employee] = $this->lock($travel, $actor, 'HRMO Head', independent: false);
            if ($order->status !== 'approved') {
                throw ValidationException::withMessages(['reason' => 'Only approved travel can be cancelled.']);
            }
            $approved = $order->dates()->where('status', 'approved');
            $dates = (clone $approved)->when($dateId !== null, fn ($query) => $query->whereKey($dateId))->get();
            if ($dates->isEmpty()) {
                throw ValidationException::withMessages(['reason' => 'No approved travel dates match this cancellation.']);
            }
            $before = DtrRemarks::approvedLabels($employee, $order->departure_date, $order->return_date);
            foreach ($dates as $day) {
                $day->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
                self::audit($actor, $order, 'cancelled', ['date' => $day->date, 'reason' => $reason]);
            }
            if (! $approved->exists()) {
                $order->update(['status' => 'cancelled']);
            }
            DtrRemarks::auditChanges($order, $employee->id, $actor->id, $before,
                DtrRemarks::approvedLabels($employee, $order->departure_date, $order->return_date));
        }, 3);
    }

    /** @return array{TravelOrder, Employee} */
    private function lock(TravelOrder $travel, User $actor, string $role, bool $independent = true): array
    {
        abort_unless($actor->is_active && $actor->role?->name === $role, 403);
        $employee = $travel->employee()->lockForUpdate()->firstOrFail();
        abort_if($employee->user_id === $actor->id || $actor->employee_id === $employee->id, 403);
        $order = TravelOrder::query()->lockForUpdate()->findOrFail($travel->id);
        abort_if($independent && LeaveSettings::enabled('on_behalf_independent_review') && $order->filed_on_behalf_by === $actor->id, 403);
        if ($order->filing_date === null) {
            throw ValidationException::withMessages(['dates' => 'Refile this historical travel order with confirmed dates.']);
        }

        return [$order, $employee];
    }

    /** @param array<string, mixed> $metadata */
    private static function audit(User $actor, TravelOrder $order, string $event, array $metadata): void
    {
        AuditLog::query()->create([
            'user_id' => $actor->id, 'action' => 'travel.'.$event,
            'model_type' => TravelOrder::class, 'model_id' => $order->id,
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
        ]);
    }
}
