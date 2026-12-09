<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control (NFR-2, G4, I-04). 401 without login, 403 for wrong role.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            abort(401);
        }

        if ($roles !== [] && ! $user->hasRole(...$roles)) {
            abort(403);
        }

        return $next($request);
    }
}
