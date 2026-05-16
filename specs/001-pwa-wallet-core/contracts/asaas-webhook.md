# Contract — Asaas Webhook

**Endpoint**: `POST /webhook/asaas`
**Auth**: HMAC signature header (não session)
**Idempotência**: por `gateway_event_id` (vide D-12)
**Resposta**: sempre `200 OK` em ≤ 5 s, mesmo para duplicatas/inválidos
(rationale: Asaas retira o evento da fila ao receber 200; sinalização de erro
fica no nosso audit log, não na resposta).

## 1. Headers obrigatórios

| Header | Notas |
|--------|-------|
| `Content-Type: application/json` | |
| `asaas-access-token` | secret compartilhado; verificação via comparação constante (`hash_equals`) |
| `User-Agent: AsaasWebhook/X.Y` | usado só em logs |

**FR-056**: a verificação HMAC compara o header `asaas-access-token` com o
secret `config('asaas.webhook_secret')` (env `ASAAS_WEBHOOK_SECRET`). Falha →
status `signature_valid = false` no `webhook_events` + retorna 200 sem mutar
estado.

## 2. Payload base

```json
{
  "id": "evt_8a82be09-b9c4-4f...",
  "event": "PAYMENT_CONFIRMED",
  "dateCreated": "2026-05-15T14:32:11-03:00",
  "payment": {
    "id": "pay_3f5e07e2...",
    "customer": "cus_000...",
    "subscription": "sub_000...",
    "value": 4990,
    "netValue": 4790,
    "billingType": "PIX",
    "status": "CONFIRMED",
    "dueDate": "2026-05-15",
    "paymentDate": "2026-05-15",
    "originalValue": 5990,
    "discount": { "value": 1000, "limitDate": null, "type": "FIXED" },
    "externalReference": "subscription_id=42;coupon_id=7"
  }
}
```

**`event` types tratados em V1**:

- `PAYMENT_CONFIRMED` → cria/atualiza `Payment.status='confirmed'`; dispara
  `Actions\Payments\ResolveSplit` + `Actions\Payments\CreatePendingWalletEntries`.
- `PAYMENT_REFUNDED` → `Payment.status='refunded'`; dispara
  `Actions\Wallet\ZeroOutOnRefund` para todas as `wallet_entries pending`
  vinculadas. Se houver entries já `available`, ainda permitido por LGPD/CDC
  (refund pós-hold é out-of-scope, vide spec).
- `PAYMENT_CHARGEBACK_REQUESTED` → mesmo tratamento que refund + flag
  `chargeback_at` no Payment.
- `PAYMENT_DELETED` / `PAYMENT_RESTORED` → logged, no-op em V1.
- `SUBSCRIPTION_*` → V1: armazena em audit; não muta `subscriptions` table
  (será V1.1).

**`event` types ignorados (log only)**: todos os demais.

## 3. Fluxo de processamento (idempotente)

```text
1. Receber request.
2. Inserir em webhook_events com INSERT ... ON CONFLICT DO NOTHING
   (unique gateway_event_id).
3. Se 0 rows afetadas → duplicata; gravar AuditLog 'webhook_duplicate'; return 200.
4. Se signature inválida → marcar signature_valid=false; AuditLog
   'webhook_signature_invalid'; return 200. Alerta SuperAdmin se >
   N falhas/hora.
5. Disparar ProcessAsaasWebhookJob com webhook_events.id.
6. Job:
   a. Carregar webhook_events row.
   b. Buscar Payment por gateway_payment_id; se não existir, criar (status
      'pending').
   c. Aplicar transição de status conforme tabela (idempotente: SETA o status
      esperado pelo evento; não muta se já está em estado final).
   d. Em transação DB:
      - se status virou 'confirmed': ResolveSplit + CreatePendingWalletEntries.
      - se status virou 'refunded'|'chargeback': ZeroOutOnRefund.
   e. UPDATE webhook_events.processed_at.
   f. AuditLog 'webhook_processed' com correlation_id.
7. return 200.
```

## 4. Tolerância out-of-order (FR-058)

| Cenário | Comportamento |
|---------|---------------|
| `PAYMENT_REFUNDED` chega antes de `PAYMENT_CONFIRMED` | Payment é criado com `status='refunded'`. Quando o `PAYMENT_CONFIRMED` chega depois, o handler vê status já é terminal e ignora (idempotente). |
| `PAYMENT_CONFIRMED` chega 2x (retry Asaas) | A 2ª inserção em `webhook_events` falha por unique constraint → tratada como duplicata. |
| `PAYMENT_CHARGEBACK` chega antes de `PAYMENT_CONFIRMED` (raríssimo) | Mesmo padrão do refund out-of-order. |

**Princípio**: o **estado canônico** do pagamento é determinado pelo conjunto
de eventos recebidos, não pela ordem. Resolução por prioridade do tipo:
`chargeback > refunded > confirmed > pending > failed`.

## 5. Schema de validação (Form Request)

```php
return [
    'id' => ['required', 'string', 'max:64'],
    'event' => ['required', 'string', 'max:64'],
    'dateCreated' => ['required', 'date'],
    'payment.id' => ['required_with:payment', 'string', 'max:64'],
    'payment.value' => ['required_with:payment', 'integer', 'min:0'],
    'payment.status' => ['required_with:payment', 'string'],
    'payment.externalReference' => ['nullable', 'string'],
];
```

Falha de validação retorna 200 + AuditLog `webhook_invalid_payload`.

## 6. Erros e alertas

| Condição | Ação |
|----------|------|
| Asaas inacessível durante consulta de status (raro: webhook traz tudo) | retry com backoff exponencial; circuit breaker abre após 5 falhas/min |
| Signature inválida > 10/hora | trigger alerta SuperAdmin via notification (potencial intrusão — EC06) |
| Out-of-order além de 7 dias (refund chega antes do confirmed e confirmed nunca chega) | Job de reconciliação diário (`ReconcileDailyJob`) detecta órfãos e gera ticket de exception manual |

## 7. Testes de contrato (feature tests obrigatórios)

```text
tests/Feature/Webhook/Asaas/
├── ValidSignatureProcessesPaymentTest.php
├── InvalidSignatureLogsAndReturns200Test.php
├── DuplicateEventIsIdempotentTest.php
├── OutOfOrderRefundBeforeConfirmedTest.php
├── PaymentConfirmedTriggersSplitTest.php
├── PaymentRefundedZerosWalletPendingTest.php
└── UnknownEventTypeIsLoggedAndIgnoredTest.php
```
