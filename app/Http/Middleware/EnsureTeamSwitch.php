<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the authenticated user has a `current_team_id` set. Required by
 * Principle I global scope (BelongsToCurrentTeam denies queries when
 * current_team_id is null).
 *
 * If the user is a member of teams but somehow has no current_team_id, we
 * switch them to their first team. If they belong to no team at all (rare —
 * Jetstream always creates a personal team), we 409 with an explanatory
 * message rather than silently allowing unscoped queries.
 */
class EnsureTeamSwitch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        if ($user->current_team_id === null) {
            // Jetstream's $user->teams() returns only attached non-personal
            // teams (team_user pivot). For Principle I we also accept the
            // user's personal team as a fallback scope; ::allTeams() combines
            // both.
            $firstTeam = $user->allTeams()->first();
            if ($firstTeam === null) {
                abort(
                    Response::HTTP_CONFLICT,
                    'Usuário sem team associado — não é possível resolver o escopo multi-tenant.'
                );
            }
            $user->forceFill(['current_team_id' => $firstTeam->id])->save();
        }

        return $next($request);
    }
}
