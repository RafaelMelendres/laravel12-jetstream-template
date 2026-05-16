<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class MatrizTeamSeeder extends Seeder
{
    /**
     * Bootstrap the platform's "Matriz" team (the SuperAdmin's default tenant)
     * and seed a SuperAdmin user that owns it. Idempotent: re-running keeps
     * the existing rows.
     *
     * Constitution Principle I/II implication: Matriz exists exactly once
     * (partial unique idx teams_only_one_matriz enforces). All users with
     * no tag-based attribution land here (FR-003).
     */
    public function run(): void
    {
        $superAdmin = User::firstOrNew(['email' => 'super@local']);
        if (! $superAdmin->exists) {
            $superAdmin->forceFill([
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ])->save();
        }

        $matriz = Team::firstOrNew(['is_matriz' => true]);
        if (! $matriz->exists) {
            $matriz->forceFill([
                'user_id' => $superAdmin->id,
                'name' => 'Matriz',
                'personal_team' => false,
                'is_matriz' => true,
            ])->save();
        }

        // Attach SuperAdmin to Matriz with admin role at the membership level
        // (Jetstream's team role, not spatie). Skip duplicates.
        if (! $superAdmin->belongsToTeam($matriz)) {
            $superAdmin->teams()->attach($matriz, ['role' => 'admin']);
        }

        // Set Matriz as SuperAdmin's current team.
        if ($superAdmin->current_team_id !== $matriz->id) {
            $superAdmin->forceFill(['current_team_id' => $matriz->id])->save();
        }

        // Assign super_admin role scoped to the Matriz team. With
        // spatie/permission `teams=true`, the `model_has_roles.team_id` is
        // part of a composite primary key (NOT NULL) — every role assignment
        // must be team-scoped. We use Matriz as the canonical "platform"
        // tenant for SuperAdmin's role. Authorization in app code uses
        // `$user->is_super_admin` (the boolean flag) as the canonical
        // SuperAdmin check; the spatie role is for permission grouping
        // (e.g., `$user->can('manage_platform_limits')`).
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($matriz->id);
        if (! $superAdmin->hasRole('super_admin')) {
            $superAdmin->assignRole('super_admin');
        }
        $registrar->forgetCachedPermissions();

        $this->command?->info('Matriz team + SuperAdmin (super@local / password) ready.');
    }
}
