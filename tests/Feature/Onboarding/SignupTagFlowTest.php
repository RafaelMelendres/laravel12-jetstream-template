<?php

namespace Tests\Feature\Onboarding;

use App\Models\CampaignTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\MultiTenantTestCase;

/**
 * US1 HTTP-level integration: a user clicks a tagged URL, completes the
 * Fortify register flow, and lands inside the resolved tenant scope.
 *
 *   - SignupTagController stores the cookie.
 *   - Fortify Register POST + CreateNewUser reads it.
 *   - User is attached to the right Team with current_team_id set.
 *   - affiliate_referrer_id is recorded when applicable.
 *   - An audit row is written tying the user to the resolution source.
 */
class SignupTagFlowTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    public function test_t029_full_flow_gestor_tag_signup_lands_user_in_gestor_tenant(): void
    {
        $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        CampaignTag::factory()->create([
            'team_id' => $team->id,
            'code' => 'gestor-abc',
            'created_by_user_id' => $gestor->id,
        ]);

        // 1. User lands on /signup/{code} — controller redirects to /register
        //    and drops the cookies.
        $landing = $this->get('/signup/gestor-abc');
        $landing->assertRedirect(route('register'));
        $landing->assertCookie('signup_tag', 'gestor-abc');

        // 2. Submit the Fortify register form, carrying the cookies.
        $response = $this->withCookies([
            'signup_tag' => 'gestor-abc',
        ])->post('/register', [
            'name' => 'New Customer',
            'email' => 'new@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ]);

        $response->assertRedirect();

        // 3. The User exists, has no affiliate referrer, and is attached to
        //    the Gestor's team with current_team_id pointing at it.
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertNull($user->affiliate_referrer_id);
        $this->assertSame($team->id, $user->current_team_id);
        $this->assertTrue($user->fresh()->belongsToTeam($team));

        // 4. Audit row recorded.
        $this->assertSame(
            1,
            Activity::query()->where('event', 'user.signup_tag_resolved')
                ->where('subject_id', $user->id)->count()
        );
        $audit = Activity::query()->where('event', 'user.signup_tag_resolved')
            ->where('subject_id', $user->id)->first();
        $this->assertSame('gestor', $audit->properties['tag_source']);
        $this->assertSame($team->id, $audit->properties['bound_team_id']);
    }

    public function test_t030_full_flow_affiliate_tag_attaches_to_matriz_and_records_referrer(): void
    {
        $matriz = $this->freshMatriz();
        $affiliate = User::factory()->create(['is_affiliate' => true]);
        CampaignTag::factory()->create([
            'team_id' => $matriz->id,
            'code' => 'ref-aff',
            'created_by_user_id' => $affiliate->id,
            'bound_to_user_id' => $affiliate->id,
        ]);

        $this->get('/signup/ref-aff')->assertRedirect(route('register'));

        $this->withCookies(['signup_tag' => 'ref-aff'])->post('/register', [
            'name' => 'Referred User',
            'email' => 'referred@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ])->assertRedirect();

        $user = User::where('email', 'referred@example.test')->firstOrFail();
        $this->assertSame($affiliate->id, $user->affiliate_referrer_id);
        $this->assertSame($matriz->id, $user->current_team_id);

        $audit = Activity::query()->where('event', 'user.signup_tag_resolved')
            ->where('subject_id', $user->id)->first();
        $this->assertSame('affiliate', $audit->properties['tag_source']);
        $this->assertSame($affiliate->id, $audit->properties['affiliate_referrer_id']);
    }

    public function test_t031_full_flow_no_tag_register_attaches_user_to_matriz(): void
    {
        $matriz = $this->freshMatriz();

        // No /signup detour — user goes directly to /register (no cookie).
        $this->post('/register', [
            'name' => 'Direct Signup',
            'email' => 'direct@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ])->assertRedirect();

        $user = User::where('email', 'direct@example.test')->firstOrFail();
        $this->assertSame($matriz->id, $user->current_team_id);
        $this->assertNull($user->affiliate_referrer_id);

        $audit = Activity::query()->where('event', 'user.signup_tag_resolved')
            ->where('subject_id', $user->id)->first();
        $this->assertSame('matriz', $audit->properties['tag_source']);
    }

    public function test_t033_full_flow_blocked_gestor_tag_silently_falls_back_to_matriz(): void
    {
        $matriz = $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $tag = CampaignTag::factory()->create([
            'team_id' => $team->id,
            'code' => 'blocked-tag',
            'created_by_user_id' => $gestor->id,
        ]);
        $team->forceFill(['is_blocked' => true, 'blocked_at' => now()])->save();

        $this->get('/signup/blocked-tag')->assertRedirect(route('register'));

        $this->withCookies(['signup_tag' => 'blocked-tag'])->post('/register', [
            'name' => 'Unlucky User',
            'email' => 'unlucky@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ])->assertRedirect();

        $user = User::where('email', 'unlucky@example.test')->firstOrFail();
        $this->assertSame($matriz->id, $user->current_team_id);

        $audit = Activity::query()->where('event', 'user.signup_tag_resolved')
            ->where('subject_id', $user->id)->first();
        $this->assertSame('matriz_fallback', $audit->properties['tag_source']);
        $this->assertSame($tag->id, $audit->properties['original_tag_id']);
    }
}
