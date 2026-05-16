<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the per-Gestor default commission split columns to the teams table
     * (G11 fix from /speckit-analyze, clarify Q1 — level 2 of FR-025
     * precedence). Resolves the gap where contracts/payment-split-resolution
     * referenced these fields with no storage.
     *
     * Tri-state invariant: either ALL three columns are NULL (fall through
     * to global default), or ALL three are NOT NULL and sum to 100.
     * Matriz never carries these (always NULL).
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->smallInteger('default_split_super_admin_pct')
                ->nullable()
                ->after('blocked_reason');
            $table->smallInteger('default_split_gestor_pct')
                ->nullable()
                ->after('default_split_super_admin_pct');
            $table->smallInteger('default_split_affiliate_pct')
                ->nullable()
                ->after('default_split_gestor_pct');
        });

        // ALTER TABLE ... ADD CONSTRAINT is PostgreSQL syntax. SQLite (used
        // in fast feature tests) doesn't support adding constraints
        // post-CREATE — invariants there are enforced at the application
        // layer via Actions\Admin\SetGestorDefaultSplit. Production Postgres
        // gets the belt-and-suspenders DB-level safety net.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE teams ADD CONSTRAINT teams_default_split_sa_pct_range '.
                'CHECK (default_split_super_admin_pct IS NULL OR (default_split_super_admin_pct >= 0 AND default_split_super_admin_pct <= 100))'
            );
            DB::statement(
                'ALTER TABLE teams ADD CONSTRAINT teams_default_split_gestor_pct_range '.
                'CHECK (default_split_gestor_pct IS NULL OR (default_split_gestor_pct >= 0 AND default_split_gestor_pct <= 100))'
            );
            DB::statement(
                'ALTER TABLE teams ADD CONSTRAINT teams_default_split_affiliate_pct_range '.
                'CHECK (default_split_affiliate_pct IS NULL OR (default_split_affiliate_pct >= 0 AND default_split_affiliate_pct <= 100))'
            );

            DB::statement(<<<'SQL'
                ALTER TABLE teams ADD CONSTRAINT teams_default_split_tri_state CHECK (
                    (
                        default_split_super_admin_pct IS NULL
                        AND default_split_gestor_pct IS NULL
                        AND default_split_affiliate_pct IS NULL
                    )
                    OR
                    (
                        default_split_super_admin_pct IS NOT NULL
                        AND default_split_gestor_pct IS NOT NULL
                        AND default_split_affiliate_pct IS NOT NULL
                        AND default_split_super_admin_pct
                            + default_split_gestor_pct
                            + default_split_affiliate_pct = 100
                    )
                )
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE teams DROP CONSTRAINT IF EXISTS teams_default_split_tri_state');
            DB::statement('ALTER TABLE teams DROP CONSTRAINT IF EXISTS teams_default_split_sa_pct_range');
            DB::statement('ALTER TABLE teams DROP CONSTRAINT IF EXISTS teams_default_split_gestor_pct_range');
            DB::statement('ALTER TABLE teams DROP CONSTRAINT IF EXISTS teams_default_split_affiliate_pct_range');
        }

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn([
                'default_split_super_admin_pct',
                'default_split_gestor_pct',
                'default_split_affiliate_pct',
            ]);
        });
    }
};
