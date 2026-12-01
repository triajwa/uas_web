<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        if (! $user->is_active) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Your account is inactive.'], 403)
                : abort(403, 'Your account is inactive.');
        }

        if (! $user->hasRole(...$roles)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Forbidden. You do not have permission for this action.'], 403)
                : abort(403, 'Forbidden. You do not have permission for this action.');
        }

        return $next($request);
    }
}
