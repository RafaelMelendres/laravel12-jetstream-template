<?php

namespace Tests\Unit\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MultiTenantTestCase;
use Tests\Support\TestScopedItem;

/**
 * Constitution Principle I (NON-NEGOTIABLE) — cross-tenant isolation.
 *
 * Every tenant-bound model uses the BelongsToCurrentTeam trait. The
 * contract under test:
 *  - Authenticated user sees only rows of their current team.
 *  - User of team A cannot read rows of team B.
 *  - No authenticated user → empty result by default (deny posture).
 *  - withoutGlobalScope('current_team') bypasses (system / SuperAdmin).
 *  - On create(), team_id is auto-stamped from current user.
 */
class BelongsToCurrentTeamTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('test_scoped_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_scoped_items');
        parent::tearDown();
    }

    public function test_authenticated_user_sees_only_their_current_team_rows(): void
    {
        ['team' => $teamA] = $this->actingInFreshTenant();

        TestScopedItem::create(['name' => 'alpha']);
        TestScopedItem::create(['name' => 'beta']);

        $this->assertCount(2, TestScopedItem::all());
        $this->assertEquals($teamA->id, TestScopedItem::first()->team_id);
    }

    public function test_user_of_team_a_cannot_read_team_b_rows(): void
    {
        ['team' => $teamB] = $this->freshTeamWithUser();
        TestScopedItem::withoutGlobalScope('current_team')->create([
            'team_id' => $teamB->id,
            'name' => 'team-b-secret',
        ]);

        ['user' => $userA] = $this->freshTeamWithUser();
        $this->actingAsUserOfTeam($userA);

        $this->assertCount(0, TestScopedItem::all());
        $this->assertNull(TestScopedItem::where('name', 'team-b-secret')->first());
    }

    public function test_unauthenticated_query_returns_nothing(): void
    {
        ['team' => $teamA] = $this->freshTeamWithUser();
        TestScopedItem::withoutGlobalScope('current_team')->create([
            'team_id' => $teamA->id,
            'name' => 'orphan',
        ]);

        $this->assertNull(auth()->user());
        $this->assertCount(0, TestScopedItem::all());
    }

    public function test_without_global_scope_bypasses_for_super_admin_code(): void
    {
        ['team' => $teamA] = $this->freshTeamWithUser();
        ['team' => $teamB] = $this->freshTeamWithUser();
        TestScopedItem::withoutGlobalScope('current_team')->create([
            'team_id' => $teamA->id,
            'name' => 'a',
        ]);
        TestScopedItem::withoutGlobalScope('current_team')->create([
            'team_id' => $teamB->id,
            'name' => 'b',
        ]);

        $this->assertCount(2, TestScopedItem::withoutGlobalScope('current_team')->get());
    }

    public function test_create_auto_stamps_team_id_from_current_user(): void
    {
        ['team' => $team] = $this->actingInFreshTenant();

        $item = TestScopedItem::create(['name' => 'auto-stamped']);

        $this->assertSame($team->id, $item->team_id);
    }

    public function test_explicit_team_id_on_create_is_respected(): void
    {
        ['team' => $teamA] = $this->actingInFreshTenant();
        $otherTeamId = $teamA->id + 999;

        // Pre-create an unrelated team so the FK is satisfied.
        ['team' => $teamB] = $this->freshTeamWithUser();

        $item = TestScopedItem::withoutGlobalScope('current_team')->create([
            'team_id' => $teamB->id,
            'name' => 'explicit',
        ]);

        $this->assertSame($teamB->id, $item->team_id);
    }
}
