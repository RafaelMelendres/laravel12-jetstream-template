<?php

namespace Tests\Feature\Middleware;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Support\MultiTenantTestCase;

/**
 * Feature tests pinning the contracts of the 5 middleware aliases
 * registered in bootstrap/app.php:
 *   super_admin, gestor, reject_blocked_gestor, team_switch, 2fa.
 *
 * Each middleware is exercised via a per-test inline route to avoid
 * coupling tests to production routing.
 */
class MiddlewareGatesTest extends MultiTenantTestCase
{
    use RefreshDatabase;

    /* ---------------------------------------------------------------
     * super_admin
     * ------------------------------------------------------------- */

    public function test_super_admin_middleware_allows_users_with_flag(): void
    {
        Route::middleware(['web', 'auth', 'super_admin'])
            ->get('/__test/super', fn () => 'ok');

        $superAdmin = User::factory()->withPersonalTeam()->create(['is_super_admin' => true]);

        $this->actingAs($superAdmin)
            ->get('/__test/super')
            ->assertOk()
            ->assertSee('ok');
    }

    public function test_super_admin_middleware_denies_users_without_flag(): void
    {
        Route::middleware(['web', 'auth', 'super_admin'])
            ->get('/__test/super', fn () => 'ok');

        $regular = User::factory()->withPersonalTeam()->create(['is_super_admin' => false]);

        $this->actingAs($regular)
            ->get('/__test/super')
            ->assertForbidden();
    }

    /* ---------------------------------------------------------------
     * gestor
     * ------------------------------------------------------------- */

    public function test_gestor_middleware_allows_owner_of_non_matriz_team(): void
    {
        Route::middleware(['web', 'auth', 'gestor'])
            ->get('/__test/gestor', fn () => 'ok');

        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $this->assertFalse((bool) $team->is_matriz);
        $this->assertFalse((bool) $team->personal_team);

        $this->actingAs($gestor)
            ->get('/__test/gestor')
            ->assertOk();
    }

    public function test_gestor_middleware_denies_when_current_team_is_personal(): void
    {
        Route::middleware(['web', 'auth', 'gestor'])
            ->get('/__test/gestor', fn () => 'ok');

        $user = User::factory()->withPersonalTeam()->create();
        // current_team_id points at the personal team by default.

        $this->actingAs($user)
            ->get('/__test/gestor')
            ->assertForbidden();
    }

    public function test_gestor_middleware_denies_when_user_is_not_team_owner(): void
    {
        Route::middleware(['web', 'auth', 'gestor'])
            ->get('/__test/gestor', fn () => 'ok');

        ['team' => $team] = $this->freshTeamWithUser();
        $member = User::factory()->withPersonalTeam()->create();
        $member->teams()->attach($team, ['role' => 'editor']);
        $member->forceFill(['current_team_id' => $team->id])->save();

        $this->actingAs($member->fresh())
            ->get('/__test/gestor')
            ->assertForbidden();
    }

    /* ---------------------------------------------------------------
     * reject_blocked_gestor
     * ------------------------------------------------------------- */

    public function test_reject_blocked_gestor_denies_when_owned_team_is_blocked(): void
    {
        Route::middleware(['web', 'auth', 'reject_blocked_gestor'])
            ->get('/__test/blocked', fn () => 'ok');

        ['user' => $gestor, 'team' => $team] = $this->freshTeamWithUser();
        $team->forceFill(['is_blocked' => true])->save();

        $this->actingAs($gestor->fresh())
            ->get('/__test/blocked')
            ->assertForbidden();
    }

    public function test_reject_blocked_gestor_passes_when_team_is_not_blocked(): void
    {
        Route::middleware(['web', 'auth', 'reject_blocked_gestor'])
            ->get('/__test/blocked', fn () => 'ok');

        ['user' => $gestor] = $this->freshTeamWithUser();

        $this->actingAs($gestor)
            ->get('/__test/blocked')
            ->assertOk();
    }

    /* ---------------------------------------------------------------
     * team_switch
     * ------------------------------------------------------------- */

    public function test_team_switch_auto_assigns_first_team_when_current_is_null(): void
    {
        Route::middleware(['web', 'auth', 'team_switch'])
            ->get('/__test/team', fn () => auth()->user()->current_team_id);

        $user = User::factory()->withPersonalTeam()->create();
        $user->forceFill(['current_team_id' => null])->save();
        $firstTeamId = $user->allTeams()->first()->id;

        $this->actingAs($user->fresh())
            ->get('/__test/team')
            ->assertOk()
            ->assertSee((string) $firstTeamId);
    }

    /* ---------------------------------------------------------------
     * 2fa
     * ------------------------------------------------------------- */

    public function test_two_factor_middleware_allows_users_with_confirmed_2fa(): void
    {
        Route::middleware(['web', 'auth', '2fa'])
            ->get('/__test/2fa', fn () => 'ok');

        $user = User::factory()->withPersonalTeam()->create([
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/__test/2fa')
            ->assertOk();
    }

    public function test_two_factor_middleware_redirects_html_users_without_2fa(): void
    {
        Route::middleware(['web', 'auth', '2fa'])
            ->get('/__test/2fa', fn () => 'ok');

        $user = User::factory()->withPersonalTeam()->create([
            'two_factor_confirmed_at' => null,
        ]);

        $this->actingAs($user)
            ->get('/__test/2fa')
            ->assertRedirect(route('profile.show'));
    }

    public function test_two_factor_middleware_returns_403_for_json_users_without_2fa(): void
    {
        Route::middleware(['web', 'auth', '2fa'])
            ->get('/__test/2fa', fn () => response()->json(['ok' => true]));

        $user = User::factory()->withPersonalTeam()->create([
            'two_factor_confirmed_at' => null,
        ]);

        $this->actingAs($user)
            ->getJson('/__test/2fa')
            ->assertForbidden();
    }
}
