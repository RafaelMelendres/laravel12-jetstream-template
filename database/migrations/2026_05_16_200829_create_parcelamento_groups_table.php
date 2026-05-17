<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parcelamento_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('description', 160);
            $table->smallInteger('total_installments');
            $table->bigInteger('installment_amount_cents');
            $table->bigInteger('total_amount_cents');
            $table->date('purchased_at');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->timestamps();

            $table->index(['team_id', 'user_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE parcelamento_groups ADD CONSTRAINT parcelamento_installments_min CHECK (total_installments >= 2)');
            DB::statement('ALTER TABLE parcelamento_groups ADD CONSTRAINT parcelamento_amounts_positive CHECK (installment_amount_cents > 0 AND total_amount_cents > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parcelamento_groups');
    }
};
