<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property Carbon $accepted_at */
class EmployeePrivacyNoticeAcceptance extends Model
{
    protected $fillable = ['employee_id', 'notice_version_id', 'accepted_at'];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<EmployeePrivacyNoticeVersion, $this> */
    public function noticeVersion(): BelongsTo
    {
        return $this->belongsTo(EmployeePrivacyNoticeVersion::class, 'notice_version_id');
    }
}
