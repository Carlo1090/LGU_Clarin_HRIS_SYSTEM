<?php

namespace App\Models;

use App\Attendance\Services\DtrRemarks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelOrder extends Model
{
    protected $table = 'travel_orders';

    protected $fillable = ['employee_id', 'travel_order_no', 'destination', 'departure_date', 'return_date', 'purpose', 'status'];

    public function save(array $options = [])
    {
        if ($this->status !== 'approved' && $this->getOriginal('status') !== 'approved') {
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
}
