<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveApplicationDate extends Model
{
    protected $fillable = [
        'date', 'portion', 'status', 'credit_source', 'held_units', 'paid_units', 'reason', 'cancellation_reason',
    ];

    /** @return BelongsTo<LeaveApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(LeaveApplication::class, 'leave_application_id');
    }

    public function units(): int
    {
        return $this->portion === 'whole' ? 100 : 50;
    }
}
