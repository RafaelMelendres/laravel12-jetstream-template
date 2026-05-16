<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Asaas Gateway
    |--------------------------------------------------------------------------
    |
    | Configuração da integração com o gateway de pagamentos Asaas
    | (FR-021, contratos/asaas-webhook.md). Tudo é lido de variáveis de
    | ambiente; valores literais NÃO devem ser commitados aqui.
    |
    */

    'base_url' => env('ASAAS_BASE_URL', 'https://sandbox.asaas.com/api/v3'),

    'api_key' => env('ASAAS_API_KEY'),

    /*
    | Segredo HMAC do webhook (header `asaas-access-token`). Verificado em
    | App\Services\Payments\AsaasWebhookVerifier (FR-056) com `hash_equals`.
    */
    'webhook_secret' => env('ASAAS_WEBHOOK_SECRET'),

    /*
    | Timeouts (segundos) para o cliente HTTP. Outbound HTTP usa
    | Illuminate\Support\Facades\Http (constitution Principle IV).
    */
    'http' => [
        'timeout' => env('ASAAS_HTTP_TIMEOUT', 8),
        'connect_timeout' => env('ASAAS_HTTP_CONNECT_TIMEOUT', 3),
        'retry' => [
            'times' => env('ASAAS_HTTP_RETRY_TIMES', 3),
            'sleep_ms' => env('ASAAS_HTTP_RETRY_SLEEP_MS', 250),
        ],
    ],

    /*
    | Lista de eventos de webhook que processamos em V1
    | (contratos/asaas-webhook.md §2). Eventos fora dessa lista são logados
    | e ignorados (idempotência preservada).
    */
    'webhook_events' => [
        'PAYMENT_CONFIRMED',
        'PAYMENT_REFUNDED',
        'PAYMENT_CHARGEBACK_REQUESTED',
    ],

];
