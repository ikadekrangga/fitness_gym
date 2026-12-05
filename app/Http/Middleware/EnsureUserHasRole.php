<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Usage: ->middleware('role:admin') or ->middleware('role:admin,staff').
 *
 * Also blocks deactivated accounts, so disabling a staff member takes effect
 * immediately even if they still hold a valid token or session.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_map(fn (string $role) => UserRole::from($role), $roles);

        if (! $user || ! $user->is_active || ! $user->hasRole(...$allowed)) {
            throw new AccessDeniedHttpException;
        }

        return $next($request);
    }
}
