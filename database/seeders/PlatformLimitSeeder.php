<?php

namespace Database\Seeders;

use App\Models\PlatformLimit;
use Illuminate\Database\Seeder;

class PlatformLimitSeeder extends Seeder
{
    /**
     * Seed the platform-wide defaults the SuperAdmin can later edit via the
     * PlatformLimitResource (T196). Idempotent — re-running updates nothing
     * because PlatformLimit::set is firstOrCreate-ish.
     *
     * Keys derived from tasks.md T018, contracts/payment-split-resolution
     * (split levels), and the post-analyze hygiene (heatmap + webhook).
     */
    public function run(): void
    {
        $defaults = [
            // Withdrawals (FR-054, FR-055)
            ['withdrawal_min_cents', '5000', 'Mínimo de saque em centavos (R$ 50,00)'],
            ['withdrawal_cooldown_hours', '24', 'Cooldown entre saques do mesmo destinatário'],

            // Architectural limits (FR-043)
            ['max_installments', '24', 'Máximo de parcelas por compra parcelada'],
            ['custom_categories_cap', '30', 'Categorias customizadas por usuário'],

            // Gestor signup mode (FR-042)
            ['gestor_signup_mode', 'manual', 'auto-approve | manual'],

            // Commission split defaults (FR-025 level 3 — global fallback)
            ['split_super_admin_default_pct', '30', 'Default % SuperAdmin no split global'],
            ['split_gestor_default_pct', '60', 'Default % Gestor no split global'],
            ['split_affiliate_default_pct', '10', 'Default % Afiliado no split global'],

            // Engagement (FR-045 + heatmap)
            ['cao_de_guarda_threshold_pct', '80', 'Limiar % de orçamento para alertar (Cão de Guarda)'],
            ['heatmap_quente_max_days', '3', 'Dias desde último acesso para "quente"'],
            ['heatmap_frio_min_days', '7', 'Dias desde último acesso para "frio"'],

            // Webhook anti-abuse (EC06)
            ['webhook_invalid_signature_alert_threshold', '10', 'Falhas de assinatura/hora antes de alertar SuperAdmin'],
        ];

        foreach ($defaults as [$key, $value, $description]) {
            PlatformLimit::set($key, $value, $description);
        }
    }
}
