<?php

namespace Tests\Feature\Onboarding;

use App\Models\CampaignTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\Support\MultiTenantTestCase;

/**
 * US1 T034 + T035 — social login via Google / Apple (FR-002).
 *
 * Both providers use Socialite; tests mock the Socialite facade so the
 * tests do not actually hit Google/Apple OAuth. We pin two contracts:
 *
 *   1. New user via OAuth — creates a User with social_provider +
 *      social_subject_id, attaches to the resolved tenant (signup_tag
 *      cookie if present, else Matriz), and authenticates them.
 *   2. Returning user via OAuth — looks up by (provider, subject_id) and
 *      logs them in WITHOUT creating a duplicate User.
 *
 * Edge cases covered:
 *   - Unsupported provider → 404.
 *   - Email collision with an existing non-social user → redirect to
 *     /login with a flash error (no silent account hijack).
 *   - Gestor-tag cookie on a social signup → user lands in Gestor tenant.
 */
class SocialLoginTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_t034_google_new_user_signs_up_and_lands_in_matriz(): void
    {
        $matriz = $this->freshMatriz();

        $this->mockSocialiteUser('google', '11111-google-sub', 'alice@example.test', 'Alice Google');

        $response = $this->get('/oauth/google/callback');

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@example.test')->firstOrFail();
        $this->assertSame('google', $user->social_provider);
        $this->assertSame('11111-google-sub', $user->social_subject_id);
        $this->assertSame($matriz->id, $user->current_team_id);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_t034_google_with_gestor_tag_cookie_attaches_to_gestor(): void
    {
        $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        CampaignTag::factory()->create([
            'team_id' => $team->id,
            'code' => 'social-tag',
            'created_by_user_id' => $gestor->id,
        ]);

        $this->mockSocialiteUser('google', 'sub-bob', 'bob@example.test', 'Bob');

        $this->withCookies(['signup_tag' => 'social-tag'])
            ->get('/oauth/google/callback')
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'bob@example.test')->firstOrFail();
        $this->assertSame($team->id, $user->current_team_id);
    }

    public function test_t035_apple_new_user_signs_up_and_lands_in_matriz(): void
    {
        $matriz = $this->freshMatriz();

        $this->mockSocialiteUser('apple', 'apple-sub-001', 'carol@privaterelay.appleid.com', 'Carol Apple');

        $this->get('/oauth/apple/callback')
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'carol@privaterelay.appleid.com')->firstOrFail();
        $this->assertSame('apple', $user->social_provider);
        $this->assertSame('apple-sub-001', $user->social_subject_id);
        $this->assertSame($matriz->id, $user->current_team_id);
    }

    public function test_returning_user_logs_in_without_duplicate(): void
    {
        $this->freshMatriz();
        $existing = User::factory()->withPersonalTeam()->create([
            'name' => 'Existing',
            'email' => 'existing@example.test',
            'social_provider' => 'google',
            'social_subject_id' => 'existing-google-sub',
        ]);

        $this->mockSocialiteUser('google', 'existing-google-sub', 'existing@example.test', 'Existing');

        $this->get('/oauth/google/callback')
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::where('email', 'existing@example.test')->count());
    }

    public function test_email_collision_with_non_social_user_redirects_to_login(): void
    {
        $this->freshMatriz();
        User::factory()->withPersonalTeam()->create([
            'email' => 'collision@example.test',
            // No social_provider / social_subject_id — password-only user.
        ]);

        $this->mockSocialiteUser('google', 'new-sub-clash', 'collision@example.test', 'Clashy');

        $response = $this->get('/oauth/google/callback');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unsupported_provider_returns_404(): void
    {
        $this->get('/oauth/twitter/redirect')->assertNotFound();
        $this->get('/oauth/twitter/callback')->assertNotFound();
    }

    public function test_redirect_endpoint_invokes_socialite(): void
    {
        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf();
        Socialite::shouldReceive('redirect')
            ->andReturn(redirect('https://accounts.google.com/oauth/test'));

        $this->get('/oauth/google/redirect')
            ->assertRedirect('https://accounts.google.com/oauth/test');
    }

    /**
     * Build a Socialite user mock and bind it via the facade.
     */
    protected function mockSocialiteUser(
        string $provider,
        string $subjectId,
        ?string $email,
        ?string $name
    ): void {
        $user = Mockery::mock(SocialiteUser::class);
        $user->shouldReceive('getId')->andReturn($subjectId);
        $user->shouldReceive('getEmail')->andReturn($email);
        $user->shouldReceive('getName')->andReturn($name);
        $user->shouldReceive('getNickname')->andReturn(null);

        Socialite::shouldReceive('driver')
            ->with($provider)
            ->andReturnSelf();
        Socialite::shouldReceive('user')
            ->andReturn($user);
    }
}
