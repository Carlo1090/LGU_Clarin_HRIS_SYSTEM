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
        $filer = LeaveSettings::enabled('on_behalf_independent_review') && $travel->filed_on_behalf_by === $actor->id;
        $modern = $travel->filing_date !== null;
        $officer = $actor->is_active && ! $own && $actor->role?->name === 'HR Office';
        $head = $actor->is_active && ! $own && $actor->role?->name === 'HRMO Head';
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
            'recommendation' => $travel->recommendation,
            'recommendationRemarks' => $travel->recommendation_remarks,
            'canRecommend' => $modern && $officer && ! $filer && $travel->status === 'pending',
            'canReview' => $modern && $head && ! $filer && $travel->status === 'hr_validated'
                && $travel->recommended_by !== null && $travel->recommended_by !== $actor->id,
            'canCancel' => $modern && $head && $travel->status === 'approved',
            'reviewNotice' => $modern && in_array($travel->status, TravelOrder::PENDING_STATUSES, true) && ($head || $officer)
                ? match (true) {
                    $filer => 'Another reviewer must act because you filed this request on behalf of the employee.',
                    $head && $travel->status === 'pending' => 'An HR Office reviewer must save a recommendation first.',
                    $officer && $travel->status === 'hr_validated' => 'Awaiting a decision from HRMO Head.',
                    default => null,
                } : null,
        ];
    }
}
