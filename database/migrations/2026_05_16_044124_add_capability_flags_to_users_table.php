<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add capability flags, profile extras, social-login fingerprint, and
     * LGPD-related timestamps to the existing users table.
     *
     * See data-model.md §2 + research D-01 (Afiliado-as-capability) +
     * clarify Q3 (LGPD deletion).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pronouns')->nullable()->after('name');
            $table->string('preferred_name')->nullable()->after('pronouns');

            $table->string('social_provider')->nullable()->after('password');
            $table->string('social_subject_id')->nullable()->after('social_provider');

            $table->boolean('is_super_admin')->default(false)->after('remember_token');
            $table->boolean('is_affiliate')->default(false)->after('is_super_admin');
            $table->boolean('affiliate_approved_dual_role')->default(false)->after('is_affiliate');

            $table->foreignId('affiliate_referrer_id')
                ->nullable()
                ->after('affiliate_approved_dual_role')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('anonymized_at')->nullable()->after('updated_at');
            $table->timestamp('deletion_requested_at')->nullable()->after('anonymized_at');

            $table->index('is_affiliate', 'users_is_affiliate_idx');
            $table->index('anonymized_at', 'users_anonymized_at_idx');
        });

        // Partial unique index: social fingerprint is unique only when both
        // columns are present. Cannot express via Eloquent migration builder.
        DB::statement(
            'CREATE UNIQUE INDEX users_social_fingerprint_uniq '.
            'ON users (social_provider, social_subject_id) '.
            'WHERE social_provider IS NOT NULL AND social_subject_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_social_fingerprint_uniq');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_is_affiliate_idx');
            $table->dropIndex('users_anonymized_at_idx');
            $table->dropForeign(['affiliate_referrer_id']);
            $table->dropColumn([
                'pronouns',
                'preferred_name',
                'social_provider',
                'social_subject_id',
                'is_super_admin',
                'is_affiliate',
                'affiliate_approved_dual_role',
                'affiliate_referrer_id',
                'anonymized_at',
                'deletion_requested_at',
            ]);
        });
    }
};
