<?php

namespace Tests\Support;

use App\Models\Team;
use App\Models\User;
use Tests\TestCase;

/**
 * Base test case for any test that exercises multi-tenant isolation
 * (Principle I, NON-NEGOTIABLE).
 *
 * Provides helpers to:
 *  - spin up a User + Team pair with the user already switched to that team.
 *  - act as a user belonging to a specific team.
 *  - assert that a model is invisible to a user from a different team.
 */
abstract class MultiTenantTestCase extends TestCase
{
    /**
     * Create a fresh Team owned by a fresh User, with the User's
     * `current_team_id` already pointing at the team. Returns both.
     *
     * @return array{user: User, team: Team}
     */
    protected function freshTeamWithUser(array $userAttrs = [], array $teamAttrs = []): array
    {
        $user = User::factory()->withPersonalTeam()->create($userAttrs);

        $team = Team::factory()->create(array_merge([
            'user_id' => $user->id,
            'personal_team' => false,
        ], $teamAttrs));

        $user->teams()->attach($team, ['role' => 'admin']);
        $user->forceFill(['current_team_id' => $team->id])->save();
        $user->refresh();

        return ['user' => $user, 'team' => $team];
    }

    /**
     * Authenticate as the given User and ensure `current_team_id` points at
     * the provided team (or the user's existing current team).
     */
    protected function actingAsUserOfTeam(User $user, ?Team $team = null): self
    {
        if ($team !== null && $user->current_team_id !== $team->id) {
            $user->forceFill(['current_team_id' => $team->id])->save();
        }

        $this->actingAs($user->fresh());

        return $this;
    }

    /**
     * Convenience: spin up a brand-new tenant, log in, and return the
     * tuple — useful when the test only needs ONE tenant.
     *
     * @return array{user: User, team: Team}
     */
    protected function actingInFreshTenant(array $userAttrs = [], array $teamAttrs = []): array
    {
        $ctx = $this->freshTeamWithUser($userAttrs, $teamAttrs);
        $this->actingAsUserOfTeam($ctx['user'], $ctx['team']);

        return $ctx;
    }

    /**
     * Idempotent Matriz fixture: ensures exactly one is_matriz=true team
     * exists in the DB and returns it. Owner is a fresh SuperAdmin user
     * (not authenticated by default).
     *
     * Tests that need the Matriz binding (US1 ResolveSignupTag, US8
     * migration to Matriz) call this in setUp or per-test.
     */
    protected function freshMatriz(): Team
    {
        $existing = Team::query()->withoutGlobalScope('current_team')
            ->where('is_matriz', true)
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        $superAdmin = User::factory()->create([
            'name' => 'Matriz SuperAdmin',
            'is_super_admin' => true,
        ]);

        return Team::factory()->create([
            'user_id' => $superAdmin->id,
            'name' => 'Matriz',
            'personal_team' => false,
            'is_matriz' => true,
        ]);
    }
}
