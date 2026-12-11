<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;

class BiometricLinkVerifier
{
    public function check(User $actor, Employee $employee): void
    {
        $firstPunch = Employee::query()
            ->withMin(['attendancePunches as first_punch' => fn ($punches) => $punches->matchesCurrentOwner()], 'punched_at')
            ->findOrFail($employee->id)->getAttribute('first_punch');
        $note = match (true) {
            ! is_string($firstPunch) => $employee->attendancePunches()->exists()
                ? 'biometric_outside_link'
                : 'biometric_no_match',
            $employee->date_hired && substr($firstPunch, 0, 10) < $employee->date_hired->toDateString() => 'biometric_before_hire',
            default => 'employee_matching_logs',
        };
        $verified = $note === 'employee_matching_logs';

        $employee->forceFill([
            'biometric_status' => $verified ? 'verified' : 'pending',
            'biometric_note' => $note,
            'biometric_verified_at' => $verified ? now() : null,
            'biometric_verified_by' => $verified ? $actor->id : null,
        ])->save();

        AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'employee.biometric_link_checked',
            'model_type' => Employee::class,
            'model_id' => $employee->id,
            'metadata' => json_encode([
                'biometric_id' => $employee->biometric_id,
                'status' => $employee->biometric_status,
                'result' => $note,
            ], JSON_THROW_ON_ERROR),
        ]);
    }
}
