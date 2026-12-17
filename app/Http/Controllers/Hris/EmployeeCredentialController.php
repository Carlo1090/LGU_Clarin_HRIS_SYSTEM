<?php

namespace App\Http\Controllers\Hris;

use App\Http\Responses\EmployeePasswordSlips;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeAccountCreator;
use App\Services\EmployeeAccountDeactivation;
use App\Support\HrisPasswordConfirmation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EmployeeCredentialController
{
    public function deactivate(Request $request, Employee $employee, EmployeeAccountDeactivation $accounts): Response
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate([
            'password' => ['required', 'string'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $accounts->deactivate($request->user(), $employee->user()->firstOrFail(), $data['password'], $data['reason']);

        return to_route('hris.profile-review.index');
    }

    public function reactivate(Request $request, Employee $employee, EmployeeAccountDeactivation $accounts): Response
    {
        abort_unless($request->user()->role?->name === 'HRMO Head', 403);
        $data = $request->validate(['password' => ['required', 'string']]);

        return EmployeePasswordSlips::respond($request, [$accounts->reactivate($request->user(), $employee, $data['password'])], reissued: true);
    }

    public function resetPassword(Request $request, Employee $employee, EmployeeAccountCreator $accounts, EmployeeAccountDeactivation $sessions): Response
    {
        abort_unless(in_array($request->user()->role?->name, ['HR Office', 'HRMO Head'], true), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [
            'reason.required' => __('onboarding.reset_reason_required'),
        ]);
        HrisPasswordConfirmation::require($request);

        $slip = DB::transaction(function () use ($accounts, $employee, $request, $data, $sessions): array {
            $account = $employee->user()->lockForUpdate()->firstOrFail();
            abort_unless($account->role?->name === 'Employee' && $account->is_active, 422, __('onboarding.reset_inactive_account'));
            $revoked = $sessions->revokeSessions($account);
            $slip = $accounts->issuePassword($employee, $account);
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'employee.password_reset',
                'model_type' => User::class,
                'model_id' => $account->id,
                'metadata' => json_encode(['reason' => $data['reason'], 'sessions_revoked' => $revoked], JSON_THROW_ON_ERROR),
            ]);
            $account->notifications()->create([
                'title' => 'Temporary password issued',
                'message' => 'HR issued a temporary password for your account. Contact HR if this was unexpected.',
                'type' => 'account',
            ]);

            return $slip;
        }, attempts: 3);

        return EmployeePasswordSlips::respond($request, [$slip], reissued: true);
    }
}
