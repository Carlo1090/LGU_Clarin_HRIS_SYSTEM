<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('two-factor.login.store') && ($id = $request->session()->get('login.id'))) {
            $challenged = is_numeric($id) ? User::query()->find((int) $id) : null;
            $locked = $challenged?->locked_at !== null;
            $fingerprint = $request->session()->get('login.password_fingerprint');
            $expired = $challenged?->must_change_password && $challenged->temp_password_expires_at?->isPast();
            if (! $challenged?->is_active || $locked || $expired
                || ! is_string($fingerprint) || ! hash_equals($fingerprint, hash('sha256', (string) $challenged->password))) {
                $request->session()->forget(['login.id', 'login.remember', 'login.password_fingerprint']);

                $response = to_route('login');
                if ($locked || $expired) {
                    $response->withErrors(['email' => __($locked ? 'auth.locked' : 'auth.temporary_password_expired')]);
                }

                return $response;
            }
        }

        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $required = in_array($user->role?->name, config('auth.require_2fa_roles'), true);
        if ($request->routeIs('two-factor.disable')) {
            if ($required) {
                throw ValidationException::withMessages(['current_password' => __('onboarding.two_factor_required')]);
            }
            $request->validate(['current_password' => ['required', 'current_password:web']]);
        }
        if ($required && ! $user->hasEnabledTwoFactorAuthentication()
            && ! $request->routeIs('security.edit', 'password.confirm*', 'two-factor.*', 'passkey.confirm*', 'logout',
                'temporary-password.*')) {
            return to_route('security.edit', status: $request->isMethodSafe() ? 302 : 303);
        }

        return $next($request);
    }
}
