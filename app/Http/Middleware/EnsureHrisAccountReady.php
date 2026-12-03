<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHrisAccountReady
{
    public function handle(Request $request, Closure $next, ?string $emailPolicy = null): Response
    {
        $user = $request->user();
        abort_unless($user->is_active, 403);

        if ($emailPolicy === 'verify-legacy' && $user->role?->name !== 'Employee'
            && ! in_array($user->role?->name, ['HRMO Head', 'HR Office'], true) && ! $user->hasVerifiedEmail()) {
            return app(EnsureEmailIsVerified::class)->handle($request, $next);
        }

        return $next($request);
    }
}
