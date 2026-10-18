<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, $role): Response
    {
        $user = $request->user();
        
        if (!$user || $user->role !== $role) {
            return response()->json([
                'message' => 'Access Denied: You do not have the required role.'
            ], 403);
        }

        return $next($request);
    }
}
