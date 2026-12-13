<?php

namespace App\Models;

use Database\Factories\LeaveApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<string>|null $working_dates
 * @property array<string, array{total: float|int, less: float|int, balance: float|int}>|null $credit_snapshot
 * @property array{paid: float|int, unpaid: float|int, other: ?string, reasons: list<string>}|null $final_decision
 * @property array{vacation: int, sick: int}|null $credit_only_allocation
 */
class LeaveApplication extends Model
{
    public const PENDING_STATUSES = ['pending', 'department_reviewed', 'hr_validated'];

    /** @use HasFactory<LeaveApplicationFactory> */
    use HasFactory;

    protected $table = 'leave_applications';

    protected $fillable = [
        'employee_id', 'leave_type_id', 'start_date', 'end_date', 'days_requested', 'reason', 'commutation',
        'status', 'approved_by', 'working_dates', 'filing_date', 'late_filed', 'filed_on_behalf_by', 'recommended_by',
        'recommendation', 'recommendation_remarks', 'credit_only', 'attachment_path', 'inclusive_dates',
        'short_dates', 'credit_snapshot', 'final_decision', 'credit_only_allocation',
    ];

    protected function casts(): array
    {
        return [
            'commutation' => 'boolean', 'late_filed' => 'boolean', 'working_dates' => 'array',
            'credit_snapshot' => 'array', 'final_decision' => 'array', 'credit_only_allocation' => 'array',
        ];
    }

    /** @return HasMany<LeaveApplicationDate, $this> */
    public function dates(): HasMany
    {
        return $this->hasMany(LeaveApplicationDate::class)->orderBy('date');
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<LeaveType, $this> */
    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
