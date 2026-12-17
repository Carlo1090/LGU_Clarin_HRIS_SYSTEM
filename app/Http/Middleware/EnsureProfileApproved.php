<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->needsProfileApproval()
            || $request->routeIs('hris.my-profile', 'hris.my-profile.*', 'temporary-password.*', 'logout',
                'security.edit', 'password.confirm*', 'two-factor.*', 'passkey.*', 'notifications.*')) {
            return $next($request);
        }

        return to_route('hris.my-profile', status: $request->isMethodSafe() ? 302 : 303);
    }
}
