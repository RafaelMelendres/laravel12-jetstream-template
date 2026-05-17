<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_closes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('month');
            $table->bigInteger('opening_balance_cents');
            $table->bigInteger('total_income_cents')->default(0);
            $table->bigInteger('total_expense_cents')->default(0);
            $table->bigInteger('closing_balance_cents');
            $table->bigInteger('sobra_carry_forward_cents')->default(0);
            $table->json('goals_progress_snapshot');
            $table->timestamp('wrapped_generated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'month']);
            $table->index(['team_id', 'user_id', 'month']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE monthly_closes ALTER COLUMN goals_progress_snapshot TYPE jsonb USING goals_progress_snapshot::jsonb');
            DB::statement("ALTER TABLE monthly_closes ALTER COLUMN goals_progress_snapshot SET DEFAULT '[]'::jsonb");
            DB::statement('ALTER TABLE monthly_closes ADD CONSTRAINT mc_opening_non_negative CHECK (opening_balance_cents >= 0)');
            DB::statement('ALTER TABLE monthly_closes ADD CONSTRAINT mc_carry_non_negative CHECK (sobra_carry_forward_cents >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_closes');
    }
};
