<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Order is significant:
     *  1. PlatformLimit defaults (no deps).
     *  2. Roles + Permissions definitions (no deps).
     *  3. Matriz + SuperAdmin (depends on roles existing).
     */
    public function run(): void
    {
        $this->call([
            PlatformLimitSeeder::class,
            RolesAndPermissionsSeeder::class,
            MatrizTeamSeeder::class,
        ]);
    }
}
