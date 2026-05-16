<?php

namespace App\Http\Controllers;

use App\Actions\TenantBinding\ResolveSignupTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Public landing for tagged signup links: `GET /signup/{code?}`.
 *
 * The action only:
 *  1. Resolves the tag via ResolveSignupTag (silent fallback to Matriz).
 *  2. Stores the result in a short-lived cookie `signup_tag` so the
 *     standard Fortify registration form (mounted at /register) can read
 *     it back when CreateNewUser runs.
 *  3. Redirects to /register so the user sees the same UI regardless of
 *     entry path.
 *
 * Constraint: the resolved decision is ALSO included as cookie metadata
 * so CreateNewUser can audit-log the source (gestor / affiliate / matriz /
 * matriz_fallback) without re-resolving.
 *
 * Cookie lifetime: 60 minutes — enough for a slow signup, short enough
 * that abandoned tags don't pollute future sessions.
 */
class SignupTagController extends Controller
{
    public function __invoke(Request $request, ?string $code = null): RedirectResponse
    {
        $resolution = ResolveSignupTag::run($code);

        $cookieMinutes = 60;
        $payload = [
            'code' => $code,
            'team_id' => $resolution->team_id,
            'affiliate_referrer_id' => $resolution->affiliate_referrer_id,
            'source' => $resolution->source,
            'original_tag_id' => $resolution->original_tag_id,
        ];

        return redirect()->route('register')
            ->cookie('signup_tag', $code ?? '', $cookieMinutes, '/', null, false, true)
            ->cookie('signup_tag_resolution', json_encode($payload), $cookieMinutes, '/', null, false, true);
    }
}
