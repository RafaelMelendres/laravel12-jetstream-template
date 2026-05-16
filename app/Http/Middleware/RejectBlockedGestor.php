<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-039 — when a Gestor is blocked, their access to Gestor surfaces is
 * denied. End users in the blocked Gestor's wallet are silently migrated
 * to Matriz (handled by the GestorBlocked listener) and never see this
 * middleware fire.
 */
class RejectBlockedGestor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null) {
            $team = $user->currentTeam;
            if ($team !== null
                && $team->user_id === $user->id
                && $team->is_blocked) {
                abort(Response::HTTP_FORBIDDEN, 'Conta suspensa. Entre em contato com a Matriz.');
            }
        }

        return $next($request);
    }
}
