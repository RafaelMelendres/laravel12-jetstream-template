<?php

namespace Tests\Feature\Panels;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MultiTenantTestCase;

/**
 * Filament panel access — guards every protected URL behind the right
 * middleware chain.
 *
 *   /super  — SuperAdminPanelProvider
 *     Authenticate → EnsureSuperAdmin
 *   /gestor — GestorPanelProvider
 *     Authenticate → EnsureTeamSwitch → EnsureGestorRole → RejectBlockedGestor
 *
 * Filament redirects unauthenticated requests to its panel-scoped login
 * page (/super/login, /gestor/login). Authenticated-but-forbidden return 403.
 */
class PanelAccessTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    public function test_super_panel_redirects_anonymous_to_login(): void
    {
        $this->get('/super')->assertRedirect('/super/login');
    }

    public function test_super_panel_403s_authenticated_non_super_admin(): void
    {
        $regular = User::factory()->withPersonalTeam()->create(['is_super_admin' => false]);

        $this->actingAs($regular)
            ->get('/super')
            ->assertForbidden();
    }

    public function test_super_panel_serves_super_admin(): void
    {
        $super = User::factory()->withPersonalTeam()->create(['is_super_admin' => true]);

        $this->actingAs($super)
            ->get('/super')
            ->assertOk();
    }

    public function test_gestor_panel_redirects_anonymous_to_login(): void
    {
        $this->get('/gestor')->assertRedirect('/gestor/login');
    }

    public function test_gestor_panel_serves_team_owner(): void
    {
        ['user' => $gestor] = $this->freshTeamWithUser();

        $this->actingAs($gestor)
            ->get('/gestor')
            ->assertOk();
    }

    public function test_gestor_panel_403s_authenticated_non_team_owner(): void
    {
        $solo = User::factory()->withPersonalTeam()->create();
        // current_team_id points at personal_team — which means owner check
        // passes but personal_team rejects in EnsureGestorRole.

        $this->actingAs($solo)
            ->get('/gestor')
            ->assertForbidden();
    }

    public function test_gestor_panel_403s_when_team_is_blocked(): void
    {
        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $team->forceFill(['is_blocked' => true])->save();

        $this->actingAs($gestor->fresh())
            ->get('/gestor')
            ->assertForbidden();
    }
}
