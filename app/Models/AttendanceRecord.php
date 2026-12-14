<?php

namespace App\Models;

use App\Attendance\Services\AttendanceRecomputer;
use App\Leave\LeavePunctualityCredits;
use Database\Factories\AttendanceRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    /** @use HasFactory<AttendanceRecordFactory> */
    use HasFactory;

    protected $table = 'attendance_records';

    protected $fillable = ['employee_id', 'attendance_date', 'time_in', 'am_out', 'pm_in', 'time_out', 'total_hours', 'status', 'source', 'overtime_hours'];

    protected static function booted(): void
    {
        static::saved(function (AttendanceRecord $record): void {
            if (! LeavePunctualityCredits::enabled()) {
                return;
            }
            $attendance = app(AttendanceRecomputer::class);
            $attendance->recomputeEmployeeDay($record->employee_id, $record->attendance_date);
            if ($record->wasChanged(['employee_id', 'attendance_date'])) {
                $attendance->recomputeEmployeeDay($record->getOriginal('employee_id'), $record->getOriginal('attendance_date'));
            }
        });
        static::deleted(function (AttendanceRecord $record): void {
            if (LeavePunctualityCredits::enabled()) {
                app(AttendanceRecomputer::class)->recomputeEmployeeDay($record->employee_id, $record->attendance_date);
            }
        });
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }
}
