<?php

namespace App\Models;

use App\Attendance\Models\BiometricLink;
use App\Attendance\Models\DepartmentAssignment;
use App\Casts\EmployeeIdentifier;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property-read string|null $avatar Account photo selected by accountAvatarQuery().
 * @property-read PlantillaItem|null $plantillaItem
 * @property-read Carbon|null $birth_date
 * @property-read Carbon|null $date_hired
 * @property-read Carbon|null $date_regularized
 * @property-read Carbon|null $date_of_original_appointment
 * @property-read Carbon|null $date_of_last_promotion_appointment
 * @property-read array<string, string>|null $custom_fields
 */
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected $hidden = ['tin', 'gsis_bp_number'];

    protected $fillable = ['user_id', 'department_id', 'position_id', 'employee_number', 'first_name', 'middle_name', 'last_name', 'suffix', 'gender', 'birth_date', 'employment_status', 'date_hired', 'date_regularized', 'photo_path', 'age', 'tin', 'date_of_original_appointment', 'date_of_last_promotion_appointment', 'appointment_status', 'civil_service_eligibility', 'comment_annotation', 'pwd', 'indigenous_people', 'solo_parent_id_number', 'gsis_bp_number', 'custom_fields'];

    protected function casts(): array
    {
        return ['birth_date' => 'date:Y-m-d', 'date_hired' => 'date:Y-m-d', 'date_regularized' => 'date:Y-m-d', 'date_of_original_appointment' => 'date:Y-m-d', 'date_of_last_promotion_appointment' => 'date:Y-m-d', 'age' => 'integer', 'biometric_id' => 'integer', 'biometric_locked' => 'boolean', 'custom_fields' => 'array', 'tin' => EmployeeIdentifier::class, 'gsis_bp_number' => EmployeeIdentifier::class];
    }

    /**
     * Resolve both account links used by existing employee records.
     *
     * @return Builder<User>
     */
    public static function accountAvatarQuery(string $table = 'employees'): Builder
    {
        return User::query()->select('users.avatar')
            ->whereColumn('users.id', $table.'.user_id')
            ->orWhere(fn ($query) => $query->whereNull($table.'.user_id')->whereColumn('users.employee_id', $table.'.id'))
            ->orderBy('users.id')->limit(1);
    }

    public function referenceCode(): string
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $this->first_name) ?? '';

        return mb_strtoupper(mb_substr($letters, 0, 3, 'UTF-8'), 'UTF-8').$this->employee_number;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return HasMany<BiometricLink, $this> */
    public function biometricLinks(): HasMany
    {
        return $this->hasMany(BiometricLink::class);
    }

    public function biometricDisplayName(): string
    {
        $parts = array_filter([$this->first_name, $this->middle_name],
            fn (?string $part): bool => $part !== null && trim($part) !== '' && strtoupper(trim($part)) !== 'N/A');
        $name = mb_convert_case(implode(', ', array_filter([$this->last_name, implode(' ', $parts)])), MB_CASE_TITLE, 'UTF-8');
        $suffix = trim($this->suffix ?? '');
        if ($suffix !== '' && strtoupper($suffix) !== 'N/A') {
            $name .= ' '.(preg_match('/^[IVX]+$/i', $suffix) ? strtoupper($suffix) : mb_convert_case($suffix, MB_CASE_TITLE, 'UTF-8'));
        }

        return $name;
    }

    /** @return HasMany<DepartmentAssignment, $this> */
    public function departmentAssignments(): HasMany
    {
        return $this->hasMany(DepartmentAssignment::class);
    }

    /** @return BelongsTo<Position, $this> */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /** @return HasOne<User, $this> */
    public function userProfile(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id');
    }

    /** @return HasOne<PlantillaItem, $this> */
    public function plantillaItem(): HasOne
    {
        return $this->hasOne(PlantillaItem::class);
    }

    /** @return HasMany<EmployeeEducation, $this> */
    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class);
    }

    /** @return HasMany<EmployeeWorkExperience, $this> */
    public function workExperiences(): HasMany
    {
        return $this->hasMany(EmployeeWorkExperience::class);
    }

    /** @return HasMany<EmployeeDependent, $this> */
    public function dependents(): HasMany
    {
        return $this->hasMany(EmployeeDependent::class);
    }

    /** @return HasMany<EmployeeTraining, $this> */
    public function trainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class);
    }

    /** @return HasMany<EmployeeSalaryHistory, $this> */
    public function salaryHistory(): HasMany
    {
        return $this->hasMany(EmployeeSalaryHistory::class);
    }

    /** @return HasMany<EmployeeAppointmentChange, $this> */
    public function appointmentChanges(): HasMany
    {
        return $this->hasMany(EmployeeAppointmentChange::class);
    }

    /** @return HasMany<EmployeeDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    /** @return HasMany<DisciplinaryRecord, $this> */
    public function disciplinaryRecords(): HasMany
    {
        return $this->hasMany(DisciplinaryRecord::class);
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /** @return HasMany<AttendancePunch, $this> */
    public function attendancePunches(): HasMany
    {
        return $this->hasMany(AttendancePunch::class, 'biometric_id', 'biometric_id');
    }

    /** @return HasMany<AttendanceCorrection, $this> */
    public function attendanceCorrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    /** @return HasMany<OvertimeCtoRecord, $this> */
    public function overtimeCtoRecords(): HasMany
    {
        return $this->hasMany(OvertimeCtoRecord::class);
    }

    /** @return HasMany<TravelOrder, $this> */
    public function travelOrders(): HasMany
    {
        return $this->hasMany(TravelOrder::class);
    }

    /** @return HasMany<LeaveCredit, $this> */
    public function leaveCredits(): HasMany
    {
        return $this->hasMany(LeaveCredit::class);
    }

    /** @return HasMany<LeaveApplication, $this> */
    public function leaveApplications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class);
    }

    /** @return HasMany<Payroll, $this> */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /** @return HasMany<PerformanceCommitment, $this> */
    public function performanceCommitments(): HasMany
    {
        return $this->hasMany(PerformanceCommitment::class);
    }

    /** @return HasMany<PerformanceReview, $this> */
    public function performanceReviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class);
    }

    /** @return HasMany<PrivacyRequest, $this> */
    public function privacyRequests(): HasMany
    {
        return $this->hasMany(PrivacyRequest::class);
    }
}
