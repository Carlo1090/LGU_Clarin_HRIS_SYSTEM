<?php

namespace App\Http\Controllers\Hris;

use App\Attendance\Models\BiometricLink;
use App\Attendance\Services\AttendanceRecomputer;
use App\Http\Requests\Hris\UpdateBiometricLinkRequest;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Services\BiometricLinkVerifier;
use App\Support\HrisPasswordConfirmation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BiometricLinkController
{
    public function __invoke(UpdateBiometricLinkRequest $request, Employee $employee, BiometricLinkVerifier $verifier, AttendanceRecomputer $attendance): RedirectResponse
    {
        $input = $request->validated('biometric_id');
        $id = $input === null ? null : (int) $input;

        $checking = $request->boolean('verify_only');
        try {
            $changed = DB::transaction(function () use ($request, $employee, $id, $verifier, $attendance): bool {
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
                $old = $employee->biometric_id;

                if ($request->boolean('verify_only')) {
                    if ($id === null || $old !== $id) {
                        throw ValidationException::withMessages(['biometric_id' => __('onboarding.biometric_stale')]);
                    }
                    $verifier->check($request->user(), $employee);

                    return false;
                }

                $redating = $old !== null && $old === $id && $request->boolean('update_effective_from');
                if ($old !== $id || $redating) {
                    if ($employee->biometric_locked) {
                        throw ValidationException::withMessages(['biometric_id' => __('onboarding.biometric_unlock_first')]);
                    }

                    $correction = $old !== null && $id !== null && $request->boolean('correct_existing_link');
                    $from = $this->effectiveDate($request, 'effective_from');
                    $to = $this->effectiveDate($request, 'effective_to');
                    $cutoff = null;
                    $previous = null;
                    if ($old !== null) {
                        $hasPunches = AttendancePunch::query()->where('biometric_id', $old)->exists();
                        abort_if($hasPunches && $request->user()->role?->name !== 'HRMO Head', 403);
                        HrisPasswordConfirmation::require($request);
                        $previous = $employee->biometricLinks()->where('biometric_id', $old)->latest('id')->lockForUpdate()->first();
                        if ($redating) {
                            $to = $previous?->effective_to;
                        } elseif ($correction) {
                            $from = $previous?->effective_from;
                            $to = $previous?->effective_to;
                        } elseif ($previous?->effective_to === null) {
                            $cutoff = $this->effectiveDate($request, 'previous_effective_to') ?? $from ?? now(config('attendance.timezone'));
                            if ($previous?->effective_from !== null && $cutoff->toDateTimeString() <= $previous->effective_from->toDateTimeString()) {
                                throw ValidationException::withMessages(['previous_effective_to' => __('onboarding.biometric_end_after_start')]);
                            }
                            if ($previous === null) {
                                $previous = $employee->biometricLinks()->create([
                                    'biometric_id' => $old, 'effective_to' => $cutoff, 'recorded_by' => $request->user()->id,
                                ]);
                            } else {
                                $previous->update(['effective_to' => $cutoff]);
                            }
                        }
                    }

                    if ($id !== null) {
                        if (! $correction && ! $redating && $from === null) {
                            $lastCutoff = $employee->biometricLinks()->max('effective_to');
                            $from = is_string($lastCutoff)
                                ? Carbon::parse($lastCutoff, config('attendance.timezone'))
                                : now(config('attendance.timezone'))->startOfDay();
                        }
                        if ($from !== null && $to !== null && $to->toDateTimeString() <= $from->toDateTimeString()) {
                            throw ValidationException::withMessages(['effective_to' => __('onboarding.biometric_end_after_start')]);
                        }
                        $overlaps = BiometricLink::query()
                            ->where(fn ($query) => $query->where('biometric_id', $id)->orWhere('employee_id', $employee->id))
                            ->when(($correction || $redating) && $previous !== null, fn ($query) => $query->whereKeyNot($previous->id))
                            ->when($from !== null, fn ($query) => $query->where(fn ($end) => $end->whereNull('effective_to')->orWhere('effective_to', '>', $from)))
                            ->when($to !== null, fn ($query) => $query->where(fn ($start) => $start->whereNull('effective_from')->orWhere('effective_from', '<', $to)))
                            ->orderByRaw('CASE WHEN employee_id = ? THEN 1 ELSE 0 END', [$employee->id])
                            ->orderBy('effective_from')->orderBy('id')->lockForUpdate()->first();
                        if ($overlaps !== null) {
                            throw $this->linkConflict($overlaps->employee, $overlaps->biometric_id, $overlaps, $employee->id);
                        }
                        if ($request->user()->role?->name !== 'HRMO Head'
                            && BiometricLink::query()->where('biometric_id', $id)->where('employee_id', '!=', $employee->id)->exists()
                            && AttendancePunch::query()->where('biometric_id', $id)->exists()) {
                            abort(403);
                        }
                        $values = [
                            'biometric_id' => $id, 'effective_from' => $from, 'effective_to' => $to, 'recorded_by' => $request->user()->id,
                        ];
                        if (($correction || $redating) && $previous !== null) {
                            $previous->update($values);
                        } else {
                            $employee->biometricLinks()->create($values);
                        }
                    }

                    $employee->forceFill(['biometric_id' => $id]);
                    $employee->biometric_status = 'pending';
                    $employee->biometric_note = null;
                    $employee->biometric_verified_at = null;
                    $employee->biometric_verified_by = null;
                    $employee->save();

                    AuditLog::query()->create([
                        'user_id' => $request->user()->id,
                        'action' => 'employee.biometric_link_updated',
                        'model_type' => Employee::class,
                        'model_id' => $employee->id,
                        'metadata' => json_encode([
                            'operation' => $redating ? 'redate' : ($old === null ? 'assign' : ($id === null ? 'remove' : 'change')),
                            'old' => $old, 'new' => $id, 'correct_existing_link' => $correction, 'effective_from' => $from?->toDateTimeString(),
                            'effective_to' => ($id === null ? ($cutoff ?? $previous?->effective_to) : $to)?->toDateTimeString(),
                            'previous_effective_to' => $cutoff?->toDateTimeString(),
                            'previous_link_id' => $cutoff ? $previous->id : null,
                        ], JSON_THROW_ON_ERROR),
                    ]);
                }

                if ($old !== $id || $redating) {
                    $attendance->recompute($employee->id);
                }

                return $old !== $id || $redating;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $owner = Employee::query()->where('biometric_id', $id)->first();
            if ($owner === null || $id === null) {
                throw $exception;
            }

            $link = $owner->biometricLinks()->where('biometric_id', $id)->latest('id')->first();

            throw $this->linkConflict($owner, $id, $link, $employee->id);
        }

        if ($checking || $changed) {
            $message = $checking ? 'biometric_checked' : ($id === null ? 'biometric_removed' : 'biometric_saved');
            Inertia::flash('toast', ['type' => 'success', 'message' => __('onboarding.'.$message)]);
        }

        return back();
    }

    private function effectiveDate(UpdateBiometricLinkRequest $request, string $field): ?Carbon
    {
        $value = $request->validated($field);

        return $value === null ? null : Carbon::parse($value, config('attendance.timezone'));
    }

    private function linkConflict(Employee $owner, int $id, ?BiometricLink $link, int $employeeId): ValidationException
    {
        return ValidationException::withMessages([
            'biometric_id' => __('onboarding.'.($owner->id === $employeeId ? 'biometric_own_conflict' : 'biometric_other_conflict'), [
                'id' => $id,
                'name' => $owner->biometricDisplayName(),
                'from' => $link?->effective_from?->locale(app()->getLocale())->translatedFormat('M j, Y g:i A') ?? __('onboarding.biometric_unknown_start'),
                'to' => $link?->effective_to?->locale(app()->getLocale())->translatedFormat('M j, Y g:i A') ?? __('onboarding.biometric_now'),
            ]),
            'biometric_conflict_id' => (string) $id,
        ]);
    }

    public function history(Request $request, Employee $employee): JsonResponse
    {
        abort_unless(in_array($request->user()->role?->name, ['HR Office', 'HRMO Head'], true), 403);
        $data = $request->validate(['biometric_id' => ['sometimes', 'integer', 'between:1,4294967295']]);
        $query = isset($data['biometric_id'])
            ? BiometricLink::query()->where('biometric_id', $data['biometric_id'])
            : $employee->biometricLinks();
        $links = $query->with(['employee', 'recorder:id,name'])->orderBy('effective_from')->orderBy('id')->get();
        $closedBy = AuditLog::query()->with('user:id,name')->where('action', 'employee.biometric_link_updated')
            ->whereIn('metadata->previous_link_id', $links->modelKeys())->oldest('id')->get()
            ->mapWithKeys(fn (AuditLog $audit) => [json_decode($audit->metadata, true)['previous_link_id'] => $audit->user?->name]);

        return response()->json($links->map(fn (BiometricLink $link) => [
            'id' => $link->id,
            'biometric_id' => $link->biometric_id,
            'employee' => $link->employee->biometricDisplayName(),
            'from' => $link->effective_from?->format('Y-m-d\TH:i:s'),
            'to' => $link->effective_to?->format('Y-m-d\TH:i:s'),
            'recorder' => $link->recorder?->name,
            'closed_by' => $closedBy->get($link->id),
        ]))->header('Cache-Control', 'private, no-store');
    }

    public function setLock(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless(in_array($request->user()->role?->name, ['HR Office', 'HRMO Head'], true), 403);
        $data = $request->validate(['locked' => ['required', 'boolean']]);
        $locked = (bool) $data['locked'];

        DB::transaction(function () use ($request, $employee, $locked): void {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->biometric_locked === $locked) {
                return;
            }
            if ($locked && $employee->biometric_id === null) {
                throw ValidationException::withMessages(['locked' => 'Save a biometric ID before locking it.']);
            }

            $employee->biometric_locked = $locked;
            $employee->save();

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => $locked ? 'employee.biometric_link_locked' : 'employee.biometric_link_unlocked',
                'model_type' => Employee::class,
                'model_id' => $employee->id,
            ]);
        }, attempts: 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => $locked ? 'Biometric ID locked.' : 'Biometric ID unlocked. You can edit it now.']);

        return back();
    }
}
