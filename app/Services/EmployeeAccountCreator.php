<?php

namespace App\Services;

use App\Attendance\Models\BiometricLink;
use App\Attendance\Services\AttendanceRecomputer;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type PasswordSlip array{employee_number: string, name: string, department: string, temporary_password: string, expires_at: string}
 */
class EmployeeAccountCreator
{
    public function __construct(private AttendanceRecomputer $attendance, private BiometricLinkVerifier $verifier, private TemporaryPasswordService $passwords) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return PasswordSlip
     */
    public function create(array $attributes, ?string $email, User $actor): array
    {
        return DB::transaction(function () use ($attributes, $email, $actor): array {
            $department = Department::query()->find($attributes['department_id'] ?? null);
            if ($department === null) {
                throw ValidationException::withMessages(['department_id' => 'Select an existing department.']);
            }

            $bioId = $attributes['biometric_id'] ?? null;
            unset($attributes['biometric_id']);
            abort_if($bioId !== null && ! in_array($actor->role?->name, ['HR Office', 'HRMO Head'], true), 403);
            if ($bioId !== null && (
                Employee::query()->where('biometric_id', $bioId)->exists()
                || BiometricLink::query()->where('biometric_id', $bioId)->exists()
            )) {
                throw ValidationException::withMessages(['biometric_id' => 'This Bio ID has an existing link. Assign its effective dates in the Bio ID workflow.']);
            }

            $employee = Employee::query()->create($attributes)->setRelation('department', $department);
            $role = Role::query()->where('name', 'Employee')->where('guard_name', 'web')->firstOrFail();
            $name = trim($employee->first_name.' '.$employee->last_name);
            $account = new User(['name' => $name, 'email' => $email, 'password' => null]);
            $account->forceFill([
                'username' => $employee->employee_number,
                'employee_id' => $employee->id,
                'role_id' => $role->id,
            ])->save();
            $employee->forceFill(['user_id' => $account->id, 'biometric_id' => $bioId])->save();

            if ($bioId !== null) {
                $link = $employee->biometricLinks()->create(['biometric_id' => $bioId, 'recorded_by' => $actor->id]);
                AuditLog::query()->create([
                    'user_id' => $actor->id, 'action' => 'employee.biometric_link_updated',
                    'model_type' => BiometricLink::class, 'model_id' => $link->id,
                ]);
                $this->verifier->verifyPending($actor, $employee->id);
                $this->attendance->recompute($employee->id);
            }

            AuditLog::query()->create([
                'user_id' => $actor->id, 'action' => 'employee.account_created',
                'model_type' => Employee::class, 'model_id' => $employee->id,
            ]);

            return $this->issuePassword($employee, $account);
        });
    }

    /** @return PasswordSlip */
    public function issuePassword(Employee $employee, User $account): array
    {
        $password = $this->passwords->assign($account);

        return [
            'employee_number' => $employee->employee_number,
            'name' => $employee->last_name.', '.$employee->first_name,
            'department' => $employee->department->name ?? '',
            'temporary_password' => $password,
            'expires_at' => ($account->temp_password_expires_at ?? throw new \LogicException('Temporary password expiry was not saved.'))
                ->copy()->timezone(config('attendance.timezone'))->format('Y-m-d H:i P'),
        ];
    }
}
