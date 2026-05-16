<?php

return [

    /*
    |--------------------------------------------------------------------------
    | LGPD Compliance (clarify session 2026-05-15, Opção D — tiered retention)
    |--------------------------------------------------------------------------
    |
    | FR-049..053, SC-011, SC-012. PII anonimizado sob demanda em até
    | `anonymization_deadline_days`; registros financeiros mantidos por
    | `financial_retention_years` para obrigação fiscal/CDC; métricas agregadas
    | mantidas indefinidamente.
    |
    */

    'anonymization_deadline_days' => (int) env(
        'LGPD_ANONYMIZATION_DEADLINE_DAYS',
        15
    ),

    'financial_retention_years' => (int) env(
        'LGPD_FINANCIAL_RETENTION_YEARS',
        5
    ),

    /*
    | Lista canônica de campos PII no User que serão substituídos por tokens
    | não-reversíveis na ação App\Actions\Lgpd\AnonymizeUserPii (FR-050).
    | Adicionar nova coluna PII? Adicione aqui.
    */
    'pii_fields' => [
        'name',
        'email',
        'preferred_name',
        'pronouns',
        'social_subject_id',
        // Photo path lives outside of users — handled by AnonymizeUserPii directly.
    ],

    /*
    | Tabelas cujos registros entram no balde de "retenção financeira de 5 anos"
    | (FR-051). Job App\Jobs\AnonymizeUserPiiJob preserva linhas dessas tabelas
    | mesmo quando o User é anonimizado.
    */
    'financial_record_tables' => [
        'transactions',
        'subscriptions',
        'payments',
        'payment_splits',
        'coupons',
        'wallet_entries',
        'withdrawals',
        'activity_log',
    ],

];
