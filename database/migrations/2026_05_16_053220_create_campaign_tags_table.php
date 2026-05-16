<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CampaignTag (data-model.md §3) — the attribution token attached to a
     * signup URL. Every tag belongs to a Team (Matriz for SuperAdmin-issued
     * platform-wide campaigns, a Gestor team for Gestor-issued, or
     * `bound_to_user_id` set for Afiliado-personal tags).
     */
    public function up(): void
    {
        Schema::create('campaign_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('campaign_label')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bound_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['team_id'], 'campaign_tags_team_idx');
            $table->index(['bound_to_user_id'], 'campaign_tags_bound_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_tags');
    }
};
