<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Constitution Principle II — SuperAdmin canonical role check.
 *
 * Uses the `users.is_super_admin` boolean flag as the source of truth
 * (NOT spatie's hasRole, since super_admin is scoped to Matriz team_id
 * and would need an explicit team context to query). 403 otherwise.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $user->is_super_admin) {
            abort(Response::HTTP_FORBIDDEN, 'SuperAdmin role required.');
        }

        return $next($request);
    }
}
