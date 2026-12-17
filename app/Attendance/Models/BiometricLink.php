<?php

namespace App\Attendance\Models;

use App\Models\Employee;
use App\Models\User;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

/**
 * @property-read CarbonInterface|null $effective_from
 * @property-read CarbonInterface|null $effective_to
 */
class BiometricLink extends Model
{
    protected $table = 'attendance_biometric_links';

    public static function historyAvailable(): bool
    {
        return Schema::hasTable('attendance_biometric_links');
    }

    protected $fillable = ['employee_id', 'biometric_id', 'effective_from', 'effective_to', 'recorded_by'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function effectiveAt(Builder $query, DateTimeInterface $punchedAt): void
    {
        $query->where(fn (Builder $start) => $start->whereNull('effective_from')->orWhere('effective_from', '<=', $punchedAt))
            ->where(fn (Builder $end) => $end->whereNull('effective_to')->orWhere('effective_to', '>', $punchedAt));
    }
}
