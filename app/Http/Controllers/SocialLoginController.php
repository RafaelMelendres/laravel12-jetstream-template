<?php

namespace App\Http\Controllers;

use App\Actions\TenantBinding\AttachUserToResolvedTenant;
use App\Actions\TenantBinding\ResolveSignupTag;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

/**
 * OAuth signup/login via Socialite (FR-002, US1 T034 + T035).
 *
 *   GET /oauth/{provider}/redirect  →  Socialite redirect to provider.
 *   GET /oauth/{provider}/callback  →  Socialite user retrieval + match
 *                                       or create our User, attach to the
 *                                       resolved tenant (cookie from prior
 *                                       /signup), login.
 *
 * Providers wired in V1: `google`, `apple`.
 */
class SocialLoginController extends Controller
{
    private const SUPPORTED_PROVIDERS = ['google', 'apple'];

    public function redirect(string $provider): SymfonyRedirectResponse
    {
        $this->assertSupportedProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->assertSupportedProvider($provider);

        $socialUser = Socialite::driver($provider)->user();
        $subjectId = (string) $socialUser->getId();
        $email = $socialUser->getEmail();

        // Primary lookup: known social fingerprint.
        $user = User::query()
            ->where('social_provider', $provider)
            ->where('social_subject_id', $subjectId)
            ->first();

        if ($user === null && $email !== null) {
            // Email collision policy (V1): if email already exists with a
            // different fingerprint (or no social linking), reject login
            // and ask the user to log in via password first. Auto-linking
            // is V1.1.
            $existing = User::query()->where('email', $email)->first();
            if ($existing !== null) {
                return redirect()
                    ->route('login')
                    ->with('error', 'Já existe uma conta com esse e-mail. Faça login com senha para vincular '.ucfirst($provider).'.');
            }
        }

        if ($user === null) {
            $user = $this->createUserFromSocial($request, $provider, $subjectId, $socialUser);
        }

        Auth::login($user->fresh(), remember: true);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    protected function createUserFromSocial(
        Request $request,
        string $provider,
        string $subjectId,
        \Laravel\Socialite\Contracts\User $socialUser
    ): User {
        $resolution = ResolveSignupTag::run($request->cookie('signup_tag'));

        return DB::transaction(function () use ($provider, $subjectId, $socialUser, $resolution) {
            $email = $socialUser->getEmail() ?? $subjectId.'@'.$provider.'.local';
            $name = $socialUser->getName() ?? $socialUser->getNickname() ?? 'Usuário '.$provider;

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => null, // social-only user (V1: no password fallback).
                'social_provider' => $provider,
                'social_subject_id' => $subjectId,
                'affiliate_referrer_id' => $resolution->affiliate_referrer_id,
            ]);

            // email_verified_at is intentionally NOT mass-fillable on User.
            // OAuth providers verify the email; forceFill captures that here.
            $user->forceFill(['email_verified_at' => now()])->save();

            // Jetstream convention: every user has a personal team.
            $user->ownedTeams()->save(Team::forceCreate([
                'user_id' => $user->id,
                'name' => explode(' ', $user->name, 2)[0]."'s Team",
                'personal_team' => true,
            ]));

            AttachUserToResolvedTenant::run($user, $resolution);

            return $user;
        });
    }

    protected function assertSupportedProvider(string $provider): void
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            abort(404, 'Provider não suportado.');
        }
    }
}
