<?php

namespace App\Models;

use App\Leave\LeaveDayTypes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveApplicationDate extends Model
{
    protected $fillable = [
        'date', 'portion', 'day_type', 'credit_value', 'status', 'credit_source', 'held_units', 'paid_units', 'reason', 'cancellation_reason',
    ];

    /** @return BelongsTo<LeaveApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(LeaveApplication::class, 'leave_application_id');
    }

    public function units(): int
    {
        return (int) round($this->credit_value * LeaveDayTypes::UNITS_PER_CREDIT);
    }
}
