<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->bigInteger('target_amount_cents');
            $table->bigInteger('accumulated_amount_cents')->default(0);
            $table->date('due_date')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'user_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE goals ADD CONSTRAINT goals_target_non_negative CHECK (target_amount_cents >= 0)');
            DB::statement('ALTER TABLE goals ADD CONSTRAINT goals_accumulated_non_negative CHECK (accumulated_amount_cents >= 0)');
            DB::statement('CREATE INDEX goals_active_idx ON goals (team_id, user_id) WHERE archived_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
