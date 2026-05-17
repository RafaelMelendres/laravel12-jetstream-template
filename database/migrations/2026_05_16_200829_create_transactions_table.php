<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 16);
            $table->bigInteger('amount_cents');
            $table->date('occurred_at');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('parcelamento_group_id')->nullable()->constrained('parcelamento_groups')->cascadeOnDelete();
            $table->smallInteger('installment_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'user_id', 'occurred_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE transactions ADD CONSTRAINT tx_kind_check CHECK (kind IN ('income','expense'))");
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT tx_amount_positive CHECK (amount_cents > 0)');
            DB::statement('CREATE INDEX tx_parcelamento_idx ON transactions (parcelamento_group_id) WHERE parcelamento_group_id IS NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
