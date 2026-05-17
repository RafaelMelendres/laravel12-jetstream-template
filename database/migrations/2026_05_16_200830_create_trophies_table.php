<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trophies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('slug', 60);
            $table->timestamp('earned_at');
            $table->json('metadata');
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
            $table->index(['team_id', 'user_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE trophies ALTER COLUMN metadata TYPE jsonb USING metadata::jsonb');
            DB::statement("ALTER TABLE trophies ALTER COLUMN metadata SET DEFAULT '{}'::jsonb");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trophies');
    }
};
