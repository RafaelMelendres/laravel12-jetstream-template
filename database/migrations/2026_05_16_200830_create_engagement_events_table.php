<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engagement_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 60);
            $table->timestamp('occurred_at');
            $table->json('properties');

            $table->index(['team_id', 'user_id', 'occurred_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE engagement_events ALTER COLUMN properties TYPE jsonb USING properties::jsonb');
            DB::statement("ALTER TABLE engagement_events ALTER COLUMN properties SET DEFAULT '{}'::jsonb");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_events');
    }
};
