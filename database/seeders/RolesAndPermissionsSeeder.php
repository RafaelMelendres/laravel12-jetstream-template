<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the canonical roles + permissions for Principle II (RBAC):
     *
     *   super_admin (global)  — runs the platform.
     *   gestor      (global)  — owns a tenant; gets the role attached
     *                           per-team via model_has_roles.team_id.
     *   affiliate   (global)  — capability flag (research D-01); assigned
     *                           to users with `users.is_affiliate=true`.
     *   end_user    (global)  — default for any non-special user.
     *
     * spatie/permission `teams=true` means each role record carries a
     * nullable team_id. We create GLOBAL roles (team_id=null) and scope
     * the assignment via model_has_roles.team_id. To create global roles
     * we toggle the registrar's team context to null.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId(null);

        $permissions = [
            'issue_coupon',
            'view_monetary',
            'settle_withdrawal',
            'request_withdrawal',
            'manage_platform_limits',
            'manage_gestor_block',
            'manage_campaign_tags',
            'request_deletion',
            'view_audit_log',
            'view_horizon',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $gestor = Role::findOrCreate('gestor', 'web');
        $affiliate = Role::findOrCreate('affiliate', 'web');
        $endUser = Role::findOrCreate('end_user', 'web');

        $superAdmin->syncPermissions($permissions);

        $gestor->syncPermissions([
            'issue_coupon',
            'manage_campaign_tags',
            'manage_gestor_block',
            'request_withdrawal',
            'request_deletion',
        ]);

        $affiliate->syncPermissions([
            'issue_coupon',
            'request_withdrawal',
            'request_deletion',
        ]);

        $endUser->syncPermissions([
            'request_deletion',
        ]);

        $registrar->forgetCachedPermissions();
    }
}
