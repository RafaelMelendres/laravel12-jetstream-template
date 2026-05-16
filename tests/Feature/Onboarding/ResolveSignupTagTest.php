<?php

namespace Tests\Feature\Onboarding;

use App\Actions\TenantBinding\ResolveSignupTag;
use App\Actions\TenantBinding\SignupTagResolution;
use App\Models\CampaignTag;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MultiTenantTestCase;

/**
 * US1 — Acceptance scenarios for the signup-tag resolution (FR-003).
 *
 * Each test pins one row of the decision table in
 * Actions\TenantBinding\ResolveSignupTag.
 *
 *   T029 — Gestor tag binds user to the Gestor's tenant.
 *   T030 — Affiliate tag attaches user to Matriz AND records the referrer.
 *   T031 — No tag attaches user to Matriz silently.
 *   T032 — Invalid / expired tag falls back to Matriz silently.
 *   T033 — Tag pointing at a blocked Gestor falls back to Matriz.
 *   T029a (G7 from /speckit-analyze) — When the tag is BOTH Gestor-team-
 *           owned AND Affiliate-bound, Gestor binding wins for the team
 *           AND affiliate referral is recorded.
 */
class ResolveSignupTagTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    public function test_t029_gestor_tag_binds_user_to_gestor_tenant(): void
    {
        $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $tag = CampaignTag::withoutGlobalScope('current_team')->create([
            'team_id' => $team->id,
            'code' => 'wallet-acme-2026',
            'campaign_label' => 'Acme Q1',
            'created_by_user_id' => $gestor->id,
        ]);

        $result = ResolveSignupTag::run($tag->code);

        $this->assertInstanceOf(SignupTagResolution::class, $result);
        $this->assertSame($team->id, $result->team_id);
        $this->assertNull($result->affiliate_referrer_id);
        $this->assertSame('gestor', $result->source);
        $this->assertSame($tag->id, $result->original_tag_id);
    }

    public function test_t030_affiliate_tag_attaches_to_matriz_and_records_referrer(): void
    {
        $matriz = $this->freshMatriz();
        // Affiliate tag lives on the Matriz team (SuperAdmin-issued
        // platform-wide tag) and is bound_to_user_id=affiliate.
        $affiliate = User::factory()->create([
            'is_affiliate' => true,
            'name' => 'Affiliate One',
        ]);
        $tag = CampaignTag::withoutGlobalScope('current_team')->create([
            'team_id' => $matriz->id,
            'code' => 'ref-affil-one',
            'created_by_user_id' => $affiliate->id,
            'bound_to_user_id' => $affiliate->id,
        ]);

        $result = ResolveSignupTag::run($tag->code);

        $this->assertSame($matriz->id, $result->team_id);
        $this->assertSame($affiliate->id, $result->affiliate_referrer_id);
        $this->assertSame('affiliate', $result->source);
    }

    public function test_t031_no_tag_attaches_user_to_matriz(): void
    {
        $matriz = $this->freshMatriz();

        $result = ResolveSignupTag::run(null);

        $this->assertSame($matriz->id, $result->team_id);
        $this->assertNull($result->affiliate_referrer_id);
        $this->assertSame('matriz', $result->source);
        $this->assertNull($result->original_tag_id);
    }

    public function test_t031b_empty_string_tag_also_attaches_to_matriz(): void
    {
        $matriz = $this->freshMatriz();

        $result = ResolveSignupTag::run('   ');

        $this->assertSame($matriz->id, $result->team_id);
        $this->assertSame('matriz', $result->source);
    }

    public function test_t032_invalid_tag_falls_back_to_matriz_silently(): void
    {
        $matriz = $this->freshMatriz();

        $result = ResolveSignupTag::run('this-tag-does-not-exist');

        $this->assertSame($matriz->id, $result->team_id);
        $this->assertNull($result->affiliate_referrer_id);
        $this->assertSame('matriz_fallback', $result->source);
        $this->assertNull($result->original_tag_id);
    }

    public function test_t032b_expired_tag_falls_back_to_matriz_silently(): void
    {
        $matriz = $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $tag = CampaignTag::factory()
            ->expired()
            ->create([
                'team_id' => $team->id,
                'code' => 'expired-tag',
                'created_by_user_id' => $gestor->id,
            ]);

        $result = ResolveSignupTag::run('expired-tag');

        $this->assertSame($matriz->id, $result->team_id);
        $this->assertSame('matriz_fallback', $result->source);
        $this->assertSame($tag->id, $result->original_tag_id);
    }

    public function test_t033_tag_for_blocked_gestor_falls_back_to_matriz(): void
    {
        $matriz = $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $tag = CampaignTag::factory()->create([
            'team_id' => $team->id,
            'code' => 'blocked-gestor-tag',
            'created_by_user_id' => $gestor->id,
        ]);
        $team->forceFill(['is_blocked' => true, 'blocked_at' => now()])->save();

        $result = ResolveSignupTag::run('blocked-gestor-tag');

        $this->assertSame($matriz->id, $result->team_id);
        $this->assertSame('matriz_fallback', $result->source);
        // Original tag id preserved for audit (so SuperAdmin can see WHICH
        // blocked Gestor's tag the user had clicked).
        $this->assertSame($tag->id, $result->original_tag_id);
    }

    public function test_g7_dual_tag_gestor_wins_team_and_affiliate_recorded(): void
    {
        // Spec edge case "Tag attribution ambiguity": URL carries a tag that
        // BOTH belongs to a Gestor's team AND is bound to an Affiliate.
        // Gestor wins the tenant binding; Affiliate referral is preserved.
        $this->freshMatriz();
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $affiliate = User::factory()->create(['is_affiliate' => true]);

        $tag = CampaignTag::factory()->create([
            'team_id' => $team->id,
            'code' => 'dual-tag',
            'created_by_user_id' => $gestor->id,
            'bound_to_user_id' => $affiliate->id,
        ]);

        $result = ResolveSignupTag::run('dual-tag');

        $this->assertSame($team->id, $result->team_id);
        $this->assertSame($affiliate->id, $result->affiliate_referrer_id);
        $this->assertSame('gestor', $result->source);
    }

    public function test_throws_when_matriz_is_missing(): void
    {
        // TestCase::setUp seeds Matriz to mirror production reality. To
        // exercise the invariant violation we explicitly delete it.
        Team::withoutGlobalScope('current_team')
            ->where('is_matriz', true)
            ->delete();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Matriz team is missing/');

        ResolveSignupTag::run(null);
    }
}
