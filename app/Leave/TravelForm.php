<?php

namespace App\Leave;

use App\Models\TravelOrder;
use App\Models\User;

class TravelForm
{
    /** @return array<string, mixed> */
    public static function record(TravelOrder $travel, User $actor): array
    {
        $own = $travel->employee->user_id === $actor->id || $actor->employee_id === $travel->employee_id;
        $filer = $travel->filed_on_behalf_by === $actor->id;
        $modern = $travel->filing_date !== null;
        $reviewer = TravelWorkflow::canAccessQueue($actor);
        $head = TravelWorkflow::canCreate($actor) && ! $own && $actor->role?->name === 'HRMO Head';
        $pending = in_array($travel->status, TravelOrder::PENDING_STATUSES, true);
        $canReview = $pending && $modern && TravelWorkflow::canApprove($travel, $actor);
        $portions = $modern ? $travel->dates->pluck('portion', 'date')->all()
            : $travel->portionsBetween($travel->departure_date, $travel->return_date);
        $labels = LeaveCalendar::format(array_map(
            fn (string $date, string $portion) => ['date' => $date, 'portion' => $portion],
            array_keys($portions), array_values($portions),
        ), LeaveSettings::enabled('bridge_nonworking_days'));

        return [
            'id' => $travel->id,
            'reference' => $travel->travel_order_no,
            'employee' => trim($travel->employee->first_name.' '.$travel->employee->last_name),
            'location' => $travel->destination,
            'purpose' => $travel->purpose,
            'status' => $travel->status,
            'dateLabel' => $labels['short'],
            'days' => array_sum(array_map(fn (string $portion) => $portion === 'whole' ? 1 : 0.5, $portions)),
            'dates' => $travel->dates->map(fn ($date) => $date->only('id', 'date', 'portion', 'status', 'reason', 'cancellation_reason'))->values(),
            'filedOnBehalf' => $travel->filed_on_behalf_by !== null,
            'filedBy' => $travel->filedBy?->name,
            'filedByRole' => $travel->filed_by_role ?? $travel->filedBy?->role?->name,
            'canReview' => $canReview,
            'canCancel' => $modern && $head && $travel->status === 'approved',
            'reviewNotice' => $pending && $reviewer
                ? match (true) {
                    $own => 'Another reviewer must decide your own travel request.',
                    ! $modern => 'Refile this historical travel order with confirmed dates before making a decision.',
                    $filer => 'Waiting for an authorized approver. The filer cannot decide this request.',
                    ! $canReview => 'Waiting for an authorized approver.',
                    default => null,
                } : null,
        ];
    }
}
