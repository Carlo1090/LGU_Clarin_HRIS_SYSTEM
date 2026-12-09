<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password
            && ! $request->routeIs('temporary-password.edit', 'temporary-password.update', 'logout')) {
            return to_route('temporary-password.edit', status: $request->isMethodSafe() ? 302 : 303);
        }

        return $next($request);
    }
}
