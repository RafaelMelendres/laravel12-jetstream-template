<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Gestor block lifecycle columns to the teams table (FR-039).
     * Trigger: middleware RejectBlockedGestor (created in T026) reads
     * is_blocked to deny login for the Gestor owner; users in the team
     * are silently migrated to Matriz by the GestorBlocked event handler.
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->boolean('is_blocked')->default(false)->after('support_whatsapp');
            $table->timestamp('blocked_at')->nullable()->after('is_blocked');
            $table->string('blocked_reason', 500)->nullable()->after('blocked_at');

            $table->index('is_blocked', 'teams_is_blocked_idx');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex('teams_is_blocked_idx');
            $table->dropColumn(['is_blocked', 'blocked_at', 'blocked_reason']);
        });
    }
};
