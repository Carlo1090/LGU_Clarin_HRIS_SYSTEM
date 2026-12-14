<?php

namespace App\Models;

use App\Attendance\Services\DtrRemarks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class TravelOrder extends Model
{
    public const PENDING_STATUSES = ['pending', 'hr_validated'];

    protected $table = 'travel_orders';

    protected $fillable = [
        'employee_id', 'travel_order_no', 'destination', 'departure_date', 'return_date', 'purpose', 'status',
        'filing_date', 'filed_on_behalf_by', 'filed_by_role', 'recommended_by', 'recommendation', 'recommendation_remarks', 'decided_by',
    ];

    public function save(array $options = [])
    {
        if ($this->filing_date !== null || ($this->status !== 'approved' && $this->getOriginal('status') !== 'approved')) {
            return parent::save($options);
        }

        return $this->getConnection()->transaction(function () use ($options) {
            $originalEmployee = $this->getOriginal('employee_id');
            $employees = Employee::query()->whereIn('id', array_filter([$originalEmployee, $this->employee_id]))
                ->orderBy('id')->lockForUpdate()->get();
            $from = min($this->getOriginal('departure_date') ?? $this->departure_date, $this->departure_date);
            $to = max($this->getOriginal('return_date') ?? $this->return_date, $this->return_date);
            $before = $employees->mapWithKeys(fn (Employee $employee) => [
                $employee->id => DtrRemarks::approvedLabels($employee, $from, $to),
            ]);
            $saved = parent::save($options);
            if ($saved) {
                $actor = auth()->user();
                foreach ($employees as $employee) {
                    DtrRemarks::auditChanges($this, $employee->id, $actor instanceof User ? $actor->id : null, $before[$employee->id],
                        DtrRemarks::approvedLabels($employee, $from, $to));
                }
            }

            return $saved;
        });
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return HasMany<TravelOrderDate, $this> */
    public function dates(): HasMany
    {
        return $this->hasMany(TravelOrderDate::class)->orderBy('date');
    }

    /** @return array<string, string> */
    public function portionsBetween(string $from, string $to, bool $approvedOnly = true): array
    {
        if ($this->filing_date !== null) {
            $statuses = $approvedOnly ? ['approved'] : ['pending', 'approved'];

            return $this->dates->whereIn('status', $statuses)->whereBetween('date', [$from, $to])->pluck('portion', 'date')->all();
        }

        $dates = [];
        for ($day = Carbon::parse(max($from, $this->departure_date)); $day->toDateString() <= min($to, $this->return_date); $day->addDay()) {
            $dates[$day->toDateString()] = 'whole';
        }

        return $dates;
    }

    /** @return BelongsTo<User, $this> */
    public function filedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filed_on_behalf_by');
    }
}
