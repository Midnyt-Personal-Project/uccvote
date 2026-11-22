<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:admin') or ->middleware('role:admin,verification_officer')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            Log::warning('Blocked request for wrong role', [
                'path' => $request->path(),
                'user_id' => $user?->id,
                'role' => $user?->role,
                'required' => $roles,
                'ip' => $request->ip(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'You are not allowed to do that.'], 403);
            }

            abort(403, 'You are not allowed to access this page.');
        }

        return $next($request);
    }
}
