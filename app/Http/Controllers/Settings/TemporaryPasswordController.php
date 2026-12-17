<?php

namespace App\Http\Controllers\Settings;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TemporaryPasswordController
{
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return to_route('dashboard');
        }

        return Inertia::render('auth/change-temporary-password', [
            'labels' => trans('onboarding.change_password'),
            'logoutLabel' => __('onboarding.log_out'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['bail', 'required', 'string', 'confirmed', 'different:current_password', Password::min(10)->uncompromised()],
        ], [
            'current_password.required' => __('onboarding.current_password_required'),
            'password.required' => __('onboarding.new_password_required'),
            'password.confirmed' => __('onboarding.password_confirmation_mismatch'),
            'password.different' => __('onboarding.temporary_password_reuse'),
        ]);

        $user = DB::transaction(function () use ($request, $data): User {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->is_active && $user->must_change_password && ! $user->locked_at, 403);

            if ($user->temp_password_expires_at?->isPast()) {
                throw ValidationException::withMessages(['current_password' => __('auth.temporary_password_expired')]);
            }
            if (! $user->password || ! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => __('auth.password')]);
            }
            $employeeNumber = $user->employee?->employee_number;
            if ($employeeNumber !== null && strcasecmp(trim($data['password']), $employeeNumber) === 0) {
                throw ValidationException::withMessages(['password' => __('onboarding.employee_number_password')]);
            }

            $user->forceFill([
                'password' => $data['password'],
                'must_change_password' => false,
                'temp_password_expires_at' => null,
                'password_changed_at' => now(),
                'is_active' => true,
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }

            AuditLog::query()->create([
                'user_id' => $user->id, 'action' => 'auth.password_changed',
                'model_type' => User::class, 'model_id' => $user->id,
            ]);
            Notification::passwordChanged($user);

            return $user;
        }, attempts: 3);

        Auth::guard('web')->setUser($user);
        $request->session()->regenerate(true);

        return $user->role?->name === 'Employee' ? to_route('hris.my-profile') : to_route('dashboard');
    }
}
