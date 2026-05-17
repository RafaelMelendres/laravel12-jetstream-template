<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_reserves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->bigInteger('target_amount_cents');
            $table->bigInteger('accumulated_amount_cents')->default(0);
            $table->timestamps();

            $table->unique('user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE emergency_reserves ADD CONSTRAINT er_target_non_negative CHECK (target_amount_cents >= 0)');
            DB::statement('ALTER TABLE emergency_reserves ADD CONSTRAINT er_accumulated_non_negative CHECK (accumulated_amount_cents >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_reserves');
    }
};
