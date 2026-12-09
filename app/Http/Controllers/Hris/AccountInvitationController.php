<?php

namespace App\Http\Controllers\Hris;

use App\Http\Responses\EmployeePasswordSlips;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Notifications\HrisAccountSetup;
use App\Services\EmployeeAccountCreator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AccountInvitationController
{
    private const INVITABLE_ROLES = [
        'Employee', 'HR Office', 'HRMO Head',
    ];

    public function create(Request $request): Response
    {
        $this->authorize($request);

        return Inertia::render('hris/invite-account', [
            'roles' => self::INVITABLE_ROLES,
        ]);
    }

    public function store(Request $request, EmployeeAccountCreator $accounts): HttpResponse
    {
        $this->authorize($request);

        $input = $request->validate([
            'employee_number' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'role' => ['required', Rule::in(self::INVITABLE_ROLES)],
            'approval_reference' => ['required', 'string', 'max:100'],
        ]);
        $email = isset($input['email']) && $input['email'] !== '' ? Str::lower($input['email']) : null;
        $isEmployee = $input['role'] === 'Employee';
        if (! $email && ! $isEmployee) {
            return back()->withErrors(['email' => 'A secure no-email account setup process is still required.']);
        }

        $slip = DB::transaction(function () use ($request, $input, $email, $isEmployee, $accounts): ?array {
            $employee = Employee::query()->with('department')
                ->where('employee_number', $input['employee_number'])->lockForUpdate()->first();

            if (! $employee || ! isset(Department::PLANTILLA_OFFICES[$employee->department?->code])) {
                throw ValidationException::withMessages(['employee_number' => 'Select an employee assigned to a recognized plantilla office.']);
            }

            $role = Role::query()->where('name', $input['role'])->where('guard_name', 'web')->first();
            abort_unless($role !== null, 409, 'The approved roles must be configured before inviting users.');

            $user = $email === null ? null : User::query()->where('email', $email)->first();
            if (! $isEmployee && $employee->user_id && $user?->id === $employee->user_id
                && $user->employee_id === $employee->id && $user->role_id === $role->id
                && $user->requires_mfa && $user->is_active && ! $user->hasVerifiedEmail()) {
                return null;
            }

            if ($user || $employee->user_id || User::query()->where('employee_id', $employee->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'That email or employee is already linked to an account.']);
            }

            $user = new User([
                'name' => trim($employee->first_name.' '.$employee->last_name),
                'email' => $email,
                'password' => $isEmployee ? null : Str::random(64),
            ]);
            $user->forceFill([
                'role_id' => $role->id, 'employee_id' => $employee->id,
                'requires_mfa' => ! $isEmployee,
                'username' => $isEmployee ? $employee->employee_number : null,
            ])->save();
            $employee->forceFill(['user_id' => $user->id])->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'account.invitation_created',
                'model_type' => User::class,
                'model_id' => $user->id,
                'metadata' => json_encode(['role' => $role->name, 'approval_reference' => $input['approval_reference']], JSON_THROW_ON_ERROR),
            ]);

            return $isEmployee ? $accounts->issuePassword($employee, $user) : null;
        });

        if ($slip !== null) {
            return EmployeePasswordSlips::respond($request, [$slip]);
        }

        $status = HrisAccountSetup::sendTo($email);

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors(['email' => __($status)]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Account setup email sent.']);

        return back();
    }

    private function authorize(Request $request): void
    {
        $user = $request->user();
        abort_unless($user->role?->name === 'HRMO Head', 403);
    }
}
