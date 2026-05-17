<?php

namespace Tests\Feature\MultiTenant;

use App\Models\EmergencyReserve;
use App\Models\Goal;
use App\Models\ParcelamentoGroup;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MultiTenantTestCase;

/**
 * Cross-tenant denial — Constitution Principle I (NON-NEGOTIABLE).
 *
 * For every model that uses the BelongsToCurrentTeam global scope, a
 * Usuario Final authenticated in tenant T1 must not see records from
 * tenant T2 — not via Eloquent queries, not via direct ::find(), not
 * via relationships. Cobre T054.
 */
class UsuarioFinalCannotReadOtherTenantTransactionsTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    public function test_transactions_of_other_tenant_are_invisible(): void
    {
        ['user' => $userA, 'team' => $teamA] = $this->freshTeamWithUser();
        ['user' => $userB, 'team' => $teamB] = $this->freshTeamWithUser();

        $foreign = Transaction::factory()->expense()->create([
            'team_id' => $teamB->id,
            'user_id' => $userB->id,
            'amount_cents' => 99_999,
        ]);

        $this->actingAsUserOfTeam($userA, $teamA);

        $this->assertSame(0, Transaction::query()->count());
        $this->assertNull(Transaction::query()->find($foreign->id));
    }

    public function test_goals_of_other_tenant_are_invisible(): void
    {
        ['user' => $userA, 'team' => $teamA] = $this->freshTeamWithUser();
        ['user' => $userB, 'team' => $teamB] = $this->freshTeamWithUser();

        $foreign = Goal::factory()->create([
            'team_id' => $teamB->id,
            'user_id' => $userB->id,
        ]);

        $this->actingAsUserOfTeam($userA, $teamA);

        $this->assertSame(0, Goal::query()->count());
        $this->assertNull(Goal::query()->find($foreign->id));
    }

    public function test_emergency_reserves_of_other_tenant_are_invisible(): void
    {
        ['user' => $userA, 'team' => $teamA] = $this->freshTeamWithUser();
        ['user' => $userB, 'team' => $teamB] = $this->freshTeamWithUser();

        $foreign = EmergencyReserve::factory()->create([
            'team_id' => $teamB->id,
            'user_id' => $userB->id,
        ]);

        $this->actingAsUserOfTeam($userA, $teamA);

        $this->assertSame(0, EmergencyReserve::query()->count());
        $this->assertNull(EmergencyReserve::query()->find($foreign->id));
    }

    public function test_parcelamento_groups_of_other_tenant_are_invisible(): void
    {
        ['user' => $userA, 'team' => $teamA] = $this->freshTeamWithUser();
        ['user' => $userB, 'team' => $teamB] = $this->freshTeamWithUser();

        $foreign = ParcelamentoGroup::factory()->create([
            'team_id' => $teamB->id,
            'user_id' => $userB->id,
        ]);

        $this->actingAsUserOfTeam($userA, $teamA);

        $this->assertSame(0, ParcelamentoGroup::query()->count());
        $this->assertNull(ParcelamentoGroup::query()->find($foreign->id));
    }

    public function test_unauthenticated_user_sees_nothing(): void
    {
        ['user' => $user, 'team' => $team] = $this->freshTeamWithUser();
        Transaction::factory()->expense()->create([
            'team_id' => $team->id,
            'user_id' => $user->id,
        ]);

        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(0, Goal::query()->count());
        $this->assertSame(0, EmergencyReserve::query()->count());
    }

    public function test_creating_record_auto_fills_current_team_id(): void
    {
        ['user' => $user, 'team' => $team] = $this->freshTeamWithUser();
        $this->actingAsUserOfTeam($user, $team);

        $tx = Transaction::factory()->expense()->create([
            'team_id' => null,
            'user_id' => $user->id,
        ]);

        $this->assertSame($team->id, $tx->team_id);
    }

    public function test_policy_denies_cross_tenant_record_view(): void
    {
        ['user' => $userA, 'team' => $teamA] = $this->freshTeamWithUser();
        ['user' => $userB, 'team' => $teamB] = $this->freshTeamWithUser();

        $foreignTx = Transaction::query()->withoutGlobalScope('current_team')
            ->create([
                'team_id' => $teamB->id,
                'user_id' => $userB->id,
                'kind' => 'expense',
                'amount_cents' => 10_000,
                'occurred_at' => now(),
            ]);

        $this->assertFalse($userA->can('view', $foreignTx));
        $this->assertTrue($userB->can('view', $foreignTx));
    }
}
