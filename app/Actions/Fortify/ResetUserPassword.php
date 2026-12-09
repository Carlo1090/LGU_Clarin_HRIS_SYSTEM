<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        if ($user->password === null || $user->role?->name === 'Employee') {
            throw ValidationException::withMessages(['email' => __('onboarding.contact_hr')]);
        }

        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            $user->forceFill([
                'password' => $input['password'],
                'password_changed_at' => now(),
            ])->save();

            AuditLog::query()->create([
                'user_id' => $user->id, 'action' => 'auth.password_reset',
                'model_type' => User::class, 'model_id' => $user->id,
            ]);
        });
    }
}
