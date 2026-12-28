<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Role-based authorization middleware: role:creator / role:user,creator
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['error' => 'Not authenticated'], 401);
        }
        if (! in_array($user->role, $roles)) {
            return response()->json(['error' => 'Forbidden: requires role ' . implode(' or ', $roles)], 403);
        }
        return $next($request);
    }
}
