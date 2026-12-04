<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        // Admins also use the owner area.
        $allowed = $user && ($user->role === $role || ($role === 'owner' && $user->role === 'admin'));
        if (! $allowed) {
            abort($user ? 403 : 401, 'You do not have access to this page.');
        }

        return $next($request);
    }
}
