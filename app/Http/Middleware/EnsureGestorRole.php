<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Constitution Principle II — Gestor canonical role check.
 *
 * "Gestor" = owner of a non-Matriz, non-personal team that is currently
 * the user's `current_team_id`. This is the canonical definition; spatie
 * `hasRole('gestor')` could shadow this but would require team scoping —
 * we instead derive role directly from `teams.user_id` to avoid drift.
 */
class EnsureGestorRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(Response::HTTP_FORBIDDEN, 'Auth required.');
        }
        $team = $user->currentTeam;
        if ($team === null
            || $team->user_id !== $user->id
            || $team->is_matriz
            || $team->personal_team) {
            abort(Response::HTTP_FORBIDDEN, 'Gestor role required.');
        }

        return $next($request);
    }
}
