<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Global key/value store controlled by the SuperAdmin (FR-043).
     * Examples: withdrawal_min_cents, withdrawal_cooldown_hours,
     * max_installments, split_*_default_pct, heatmap thresholds.
     * Not tenant-bound — applies platform-wide.
     */
    public function up(): void
    {
        Schema::create('platform_limits', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value');
            $table->string('description', 500)->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_limits');
    }
};
