<?php

namespace App\Leave;

use App\Attendance\Services\DtrRemarks;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Notification;
use App\Models\TravelOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TravelWorkflow
{
    public static function canCreate(User $actor): bool
    {
        return $actor->is_active && ($actor->role?->canCreateTravel() ?? false);
    }

    public static function canAccessQueue(User $actor): bool
    {
        return $actor->is_active && ($actor->role?->canCreateTravel() || $actor->role?->canApproveTravel());
    }

    public static function canApprove(TravelOrder $order, User $actor): bool
    {
        return $actor->is_active
            && ($actor->role?->canApproveTravel() ?? false)
            && $order->filed_on_behalf_by !== $actor->id
            && $order->employee->user_id !== $actor->id
            && $actor->employee_id !== $order->employee_id
            && (($order->filed_by_role ?? $order->filedBy?->role?->name) !== 'HR Office' || $actor->role->name === 'HRMO Head');
    }

    /** @return Builder<Employee> */
    public static function eligibleEmployees(User $actor): Builder
    {
        return Employee::query()->whereRaw('LOWER(TRIM(employment_status)) IN (?, ?)', ['active', 'regular'])
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $actor->id))
            ->when($actor->employee_id !== null, fn (Builder $query) => $query->whereKeyNot($actor->employee_id));
    }

    /** @return array<string, string> */
    public static function blockedDates(Employee $employee, string $from, string $to, string $portion = 'whole'): array
    {
        $blocked = [];
        $orders = $employee->travelOrders()->with('dates')
            ->whereIn('status', [...TravelOrder::PENDING_STATUSES, 'approved'])
            ->where('departure_date', '<=', $to)->where('return_date', '>=', $from)
            ->orderBy('id')->get();
        foreach ($orders as $order) {
            foreach ($order->portionsBetween($from, $to, approvedOnly: false) as $day => $reserved) {
                if ($portion !== 'whole' && $reserved !== 'whole' && $reserved !== $portion) {
                    continue;
                }
                $blocked[$day] ??= 'travel request '.$order->travel_order_no;
            }
        }

        return $blocked;
    }

    /** @param array{location: string, purpose: string, dates: list<array{date: string, portion: string}>} $data */
    public function submit(Employee $employee, User $actor, array $data): TravelOrder
    {
        abort_unless(self::canCreate($actor), 403);

        return DB::transaction(function () use ($employee, $actor, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (! self::eligibleEmployees($actor)->whereKey($employee->id)->exists()) {
                throw ValidationException::withMessages(['employee_id' => 'Choose another active employee.']);
            }
            LeaveCalendar::validateCountedDates($data['dates']);
            $rows = LeaveCalendar::ordered($data['dates']);
            if ($rows === []) {
                throw ValidationException::withMessages(['dates' => 'Add at least one travel date before submitting.']);
            }
            $from = $rows[0]['date'];
            $to = $rows[count($rows) - 1]['date'];
            $holidays = LeaveCalendar::holidays($from, $to);
            $workingWeekdays = LeaveSettings::workingWeekdays();
            $blocked = [];
            foreach ($rows as $row) {
                $date = $row['date'];
                $portion = $row['portion'];
                $blocked[$portion] ??= LeaveWorkflow::blockedDates($employee, $from, $to, $portion);
                $reason = $holidays->get($date) ?? match (true) {
                    ! in_array(Carbon::parse($date)->dayOfWeekIso, $workingWeekdays, true) => 'Nonworking day',
                    isset($blocked[$portion][$date]) => 'Overlaps '.$blocked[$portion][$date],
                    default => null,
                };
                if ($reason !== null) {
                    throw ValidationException::withMessages(['dates' => "$date: $reason."]);
                }
            }

            $before = DtrRemarks::approvedLabels($employee, $from, $to);
            $order = $employee->travelOrders()->create([
                'travel_order_no' => 'PENDING-'.Str::uuid(),
                'destination' => $data['location'], 'purpose' => $data['purpose'],
                'departure_date' => $from, 'return_date' => $to,
                'status' => 'approved', 'filing_date' => now('Asia/Manila')->toDateString(),
                'filed_on_behalf_by' => $actor->id,
                'filed_by_role' => $actor->role?->name,
                'decided_by' => $actor->id,
            ]);
            $number = sprintf('TO-%04d', $order->id);
            for ($suffix = 1; TravelOrder::query()->where('travel_order_no', $number)->exists(); $suffix++) {
                $number = sprintf('TO-%04d-%d', $order->id, $suffix);
            }
            $order->update(['travel_order_no' => $number]);
            $order->dates()->createMany(array_map(
                fn (array $row) => ['date' => $row['date'], 'portion' => $row['portion'], 'status' => 'approved'],
                $rows,
            ));
            self::audit($actor, $order, 'submitted', ['on_behalf' => true, 'filed_by_role' => $actor->role?->name]);
            foreach ($rows as $row) {
                self::audit($actor, $order, 'approved', ['date' => $row['date'], 'approval_mode' => 'on_filing']);
            }
            DtrRemarks::auditChanges($order, $employee->id, $actor->id, $before, DtrRemarks::approvedLabels($employee, $from, $to));
            Notification::forEmployee($employee, $order, 'travel', 'Travel request approved',
                "{$actor->name} ({$order->filed_by_role}) filed travel request {$order->travel_order_no} on your behalf. It was approved on filing.");

            return $order;
        }, 3);
    }

    /** @param list<array{id: int, status: string, reason?: string|null}> $choices */
    public function decide(TravelOrder $travel, User $actor, array $choices): void
    {
        DB::transaction(function () use ($travel, $actor, $choices): void {
            [$order, $employee] = $this->lock($travel, $actor);
            if (! in_array($order->status, TravelOrder::PENDING_STATUSES, true)) {
                throw ValidationException::withMessages(['dates' => 'This travel request has already been decided.']);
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
            $filer = $order->filedBy?->name;
            $filingNote = $filer ? " Filed by {$filer}." : '';
            Notification::forEmployee($employee, $order, 'travel', 'Travel decision recorded',
                "{$actor->name} ({$actor->role?->name}) recorded a decision for travel request {$order->travel_order_no}.{$filingNote} Contact HR for the details.");
            DtrRemarks::auditChanges($order, $employee->id, $actor->id, $before,
                DtrRemarks::approvedLabels($employee, $order->departure_date, $order->return_date));
        }, 3);
    }

    public function cancel(TravelOrder $travel, User $actor, ?int $dateId, string $reason): void
    {
        DB::transaction(function () use ($travel, $actor, $dateId, $reason): void {
            abort_unless($actor->role?->name === 'HRMO Head', 403);
            [$order, $employee] = $this->lock($travel, $actor, independent: false);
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
            Notification::forEmployee($employee, $order, 'travel', 'Travel cancellation recorded',
                "HR recorded a cancellation for travel request {$order->travel_order_no}. Contact HR for the affected dates.");
            DtrRemarks::auditChanges($order, $employee->id, $actor->id, $before,
                DtrRemarks::approvedLabels($employee, $order->departure_date, $order->return_date));
        }, 3);
    }

    /** @return array{TravelOrder, Employee} */
    private function lock(TravelOrder $travel, User $actor, bool $independent = true): array
    {
        abort_if(! $independent && ! self::canCreate($actor), 403);
        $employee = $travel->employee()->lockForUpdate()->firstOrFail();
        abort_if($employee->user_id === $actor->id || $actor->employee_id === $employee->id, 403);
        $order = TravelOrder::query()->lockForUpdate()->findOrFail($travel->id);
        abort_if($independent && ! self::canApprove($order, $actor), 403);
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
