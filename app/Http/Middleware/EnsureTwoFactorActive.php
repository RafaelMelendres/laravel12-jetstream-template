<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-005 — wallet-affecting actions require 2FA. Closes G4 from
 * /speckit-analyze (Pacote A, T199).
 *
 * Attach to: Filament WithdrawalResource Settle/Reject actions,
 * CouponResource (when split custom configured), and the Livewire
 * RequestWithdrawal flow. Authenticated users without two_factor_confirmed_at
 * get redirected (HTML) or 403 (JSON).
 */
class EnsureTwoFactorActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(Response::HTTP_FORBIDDEN, 'Auth required.');
        }
        if ($user->two_factor_confirmed_at === null) {
            if ($request->expectsJson()) {
                abort(Response::HTTP_FORBIDDEN, 'Two-factor authentication is required for this action.');
            }

            return redirect()->route('profile.show')
                ->with('warning', 'Ative a autenticação em dois fatores antes de operar a carteira.');
        }

        return $next($request);
    }
}
