<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Middleware\ExpireIdleHrisSession;
use App\Models\AuditLog;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passkeys::authorizeLoginUsing(function (Request $request, PasskeyUser $user): bool {
            if (! $user instanceof User || ! $user->is_active || $user->locked_at || $user->must_change_password) {
                return false;
            }

            if (isset(ExpireIdleHrisSession::MINUTES[$user->role->name ?? ''])) {
                $request->merge(['remember' => false]);
            }

            if ($user->hasEnabledTwoFactorAuthentication() && Features::enabled(Features::twoFactorAuthentication())) {
                $request->session()->regenerate();
                $request->session()->put(['login.id' => $user->id, 'login.remember' => false]);
                TwoFactorAuthenticationChallenged::dispatch($user);

                throw new HttpResponseException($request->wantsJson()
                    ? response()->json(['redirect' => route('two-factor.login')])
                    : to_route('two-factor.login'));
            }

            return true;
        });

        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;
            if (! $user instanceof User || $event->guard !== 'web') {
                return;
            }

            User::query()->whereKey($user->id)->whereNull('locked_at')->update(['failed_login_attempts' => 0]);
            $this->auditLogin('auth.login_success', $user);
            if (request()->hasSession()) {
                request()->session()->forget('login.password_fingerprint');
            }
            if (isset(ExpireIdleHrisSession::MINUTES[$user->role->name ?? '']) && ! $event->remember) {
                $request = request();
                if ($request->hasSession()) {
                    $request->session()->put(ExpireIdleHrisSession::LAST_ACTIVITY, now()->timestamp);
                }
                LoginActivity::query()->create(['user_id' => $user->id, 'login_at' => now(), 'status' => 'success']);
            }
        });

        Event::listen(TwoFactorAuthenticationChallenged::class, function (TwoFactorAuthenticationChallenged $event): void {
            request()->session()->put('login.password_fingerprint', hash('sha256', (string) $event->user->password));
        });

        Event::listen(TwoFactorAuthenticationFailed::class, function (TwoFactorAuthenticationFailed $event): void {
            DB::transaction(function () use ($event): void {
                $user = User::query()->lockForUpdate()->findOrFail($event->user->id);
                if ($user->is_active && ! $user->locked_at) {
                    $this->recordFailedLogin($user);
                }
            }, attempts: 3);
        });

        Fortify::authenticateUsing(function (Request $request): ?User {
            if ($request->attributes->has('verifiedLoginAccount')) {
                return $request->attributes->get('verifiedLoginAccount');
            }

            $account = $this->loginAccount($request);
            if ($account === null) {
                $this->auditLogin('auth.login_failed', null);

                return null;
            }

            [$user, $error] = DB::transaction(function () use ($account, $request): array {
                $user = User::query()->lockForUpdate()->findOrFail($account->id);
                if ($user->locked_at) {
                    $this->auditLogin('auth.login_failed', $user);

                    return [null, __('auth.locked')];
                }

                if (! $user->is_active || ! $user->password || ! Hash::check((string) $request->input('password'), $user->password)) {
                    $this->recordFailedLogin($user);

                    return [null, $user->locked_at ? __('auth.locked') : null];
                }

                if ($user->must_change_password && $user->temp_password_expires_at?->isPast()) {
                    $this->auditLogin('auth.login_failed', $user);

                    return [null, __('auth.temporary_password_expired')];
                }

                return [$user, null];
            }, attempts: 3);

            if ($error !== null) {
                throw ValidationException::withMessages([Fortify::username() => $error]);
            }
            if ($user !== null && ($user->must_change_password || isset(ExpireIdleHrisSession::MINUTES[$account->role->name ?? '']))) {
                $request->merge(['remember' => false]);
            }

            $request->attributes->set('verifiedLoginAccount', $user);

            return $user;
        });
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    private function loginAccount(Request $request): ?User
    {
        if (! $request->attributes->has(User::class)) {
            $login = Str::lower(trim((string) $request->input(Fortify::username())));
            $request->attributes->set(User::class, User::query()->with('role')->where('email', $login)
                ->orWhereHas('employee', fn ($query) => $query->whereRaw('LOWER(employee_number) = ?', [$login]))->first());
        }

        return $request->attributes->get(User::class);
    }

    private function auditLogin(string $action, ?User $user): void
    {
        AuditLog::query()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'model_type' => User::class,
            'model_id' => $user?->id,
            'ip_address' => request()->ip(),
        ]);
    }

    private function recordFailedLogin(User $user): void
    {
        $this->auditLogin('auth.login_failed', $user);
        if ($user->is_active) {
            if (++$user->failed_login_attempts >= 5) {
                $user->locked_at = now();
                $this->auditLogin('employee.login_locked', $user);
            }
            $user->save();
        }
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canSignInWithGoogle' => GoogleLoginController::configured(),
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'contactHr' => __('onboarding.contact_hr'),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $identifier = Str::transliterate(Str::lower(trim((string) $request->input(Fortify::username()))));

            return [
                Limit::perMinute(10)->by($identifier.'|'.$request->ip()),
                Limit::perMinute(100)->by($request->ip()),
            ];
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
