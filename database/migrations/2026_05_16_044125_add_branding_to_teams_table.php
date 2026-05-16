<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Matriz marker, white-label branding columns, and Gestor support
     * channel to the teams table (data-model.md §1, FR-Gestor white-label,
     * FR-015 support routing).
     *
     * A partial unique index enforces exactly one Matriz team.
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->boolean('is_matriz')->default(false)->after('personal_team');
            $table->string('brand_primary_color', 7)->nullable()->after('is_matriz');
            $table->string('brand_secondary_color', 7)->nullable()->after('brand_primary_color');
            $table->string('brand_logo_path')->nullable()->after('brand_secondary_color');
            $table->string('support_whatsapp')->nullable()->after('brand_logo_path');
        });

        DB::statement(
            'CREATE UNIQUE INDEX teams_only_one_matriz '.
            'ON teams (is_matriz) WHERE is_matriz = true'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS teams_only_one_matriz');

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn([
                'is_matriz',
                'brand_primary_color',
                'brand_secondary_color',
                'brand_logo_path',
                'support_whatsapp',
            ]);
        });
    }
};
