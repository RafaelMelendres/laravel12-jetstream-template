# Phase 1 — Data Model

**Branch**: `001-pwa-wallet-core` | **Date**: 2026-05-15

24 entidades. Cada uma documenta: campos, FKs, índices, constraints, state
transitions (se houver), e a regra de scoping para Principle I.

Convenções:

- **Tenant-bound** = a entidade pertence a um `Team` (Gestor tenant ou Matriz).
  Toda tabela tenant-bound carrega `team_id BIGINT NOT NULL` + FK para `teams.id`
  + global scope `BelongsToCurrentTeam`.
- **Money** = `BIGINT NOT NULL CHECK (amount_cents >= 0)` armazenando centavos,
  com cast custom para `brick/money`.
- **Audit** = mutação relevante registra entry via `Actions\Audit\RecordAuditEntry`.
- **State machine** = transições explicitamente permitidas; transições proibidas
  lançam `IllegalStateTransition`.

---

## 1. Team (estendido)

**Tabela**: `teams` (já existe do Jetstream)
**Tenant-bound**: N/A (é o próprio tenant)

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | já existe |
| `user_id` | bigint | FK users(id) | dono (Gestor ou SuperAdmin para Matriz) — já existe |
| `name` | varchar | not null | já existe |
| `personal_team` | boolean | not null default false | já existe |
| `is_matriz` | boolean | not null default false | **novo** — só true para a Team Matriz |
| `is_blocked` | boolean | not null default false | **novo** — FR-039 |
| `blocked_at` | timestamp | nullable | **novo** |
| `blocked_reason` | varchar | nullable | **novo** — texto livre |
| `brand_primary_color` | varchar(7) | nullable | **novo** — hex, white-label (FR-Gestor) |
| `brand_secondary_color` | varchar(7) | nullable | **novo** |
| `brand_logo_path` | varchar | nullable | **novo** — disk `public` |
| `support_whatsapp` | varchar | nullable | **novo** — número E.164 (FR-015) |
| `default_split_super_admin_pct` | smallint | nullable, check 0..100 | **novo** — per-Gestor default split SuperAdmin (FR-025 nível 2) |
| `default_split_gestor_pct` | smallint | nullable, check 0..100 | **novo** — per-Gestor default split Gestor |
| `default_split_affiliate_pct` | smallint | nullable, check 0..100 | **novo** — per-Gestor default split Afiliado |
| `created_at` / `updated_at` | timestamp | | já existem |

**Índices**: já existe `(user_id)`. Novo: `unique partial idx where is_matriz = true`
(só uma Matriz no banco).

**Migration adicional**: `add_branding_to_teams_table`,
`add_blocked_status_to_teams_table`, `add_default_split_to_teams_table` (T201).

**Invariantes**:

- Exatamente uma Team com `is_matriz = true`.
- `is_blocked = true` impede o login do User dono (Gestor) — middleware
  `RejectBlockedGestor`.
- **Default-split tri-state (FR-025 nível 2)**: as três colunas
  `default_split_*_pct` formam um conjunto. Ou todas as três são NULL (nesse
  caso `ResolveSplit` cai para o global_default — nível 3), ou todas as três
  são NOT NULL e a soma é exatamente 100. Validado em check constraint composta
  e em `Actions\Admin\SetGestorDefaultSplit`. Matriz NÃO carrega defaults (são
  sempre NULL na Matriz).

---

## 2. User (estendido)

**Tabela**: `users` (já existe do Jetstream)
**Tenant-bound**: cross-tenant (User pertence ao seu `current_team_id` mas pode
trocar entre Teams via Jetstream).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | já existe |
| `name` | varchar | not null | já existe |
| `pronouns` | varchar | nullable | **novo** — "ela/dela", "ele/dele", etc. |
| `preferred_name` | varchar | nullable | **novo** — "como quer ser chamado" |
| `email` | varchar | unique not null | já existe |
| `password` | varchar | nullable | já existe (nullable porque social login) |
| `social_provider` | varchar | nullable | **novo** — 'google' / 'apple' / null |
| `social_subject_id` | varchar | nullable | **novo** — sub claim, anonimizado em deletion |
| `is_super_admin` | boolean | not null default false | **novo** — promovido por seed |
| `is_affiliate` | boolean | not null default false | **novo** — capability (D-01) |
| `affiliate_approved_dual_role` | boolean | not null default false | **novo** — Q2: Afiliado + Gestor exige aprovação |
| `affiliate_referrer_id` | bigint | nullable, FK users(id) | **novo** — para chain de referrals end-user |
| `current_team_id` | bigint | nullable, FK teams(id) | já existe |
| `two_factor_*` | … | | já existem |
| `anonymized_at` | timestamp | nullable | **novo** — FR-050 |
| `deletion_requested_at` | timestamp | nullable | **novo** |
| `created_at` / `updated_at` | timestamp | | já existem |

**Índices**: já existe `unique(email)`. Novo: `(social_provider, social_subject_id)`
unique partial; `(is_affiliate)` (filter); `(anonymized_at)` (cleanup queries).

**Migration**: `add_capability_flags_to_users_table`.

**Regras**:

- `is_super_admin = true` e dono de Team `is_matriz` → SuperAdmin canônico.
- Combinação proibida: `is_super_admin = true` + dono de qualquer Team com
  `is_matriz = false` (validado em FR-048).
- Combinação proibida: `is_affiliate = true` + dono de Team `is_matriz = false`
  sem `affiliate_approved_dual_role = true` (FR-048, Q2).

---

## 3. CampaignTag

**Tabela**: `campaign_tags`
**Tenant-bound**: Sim (criado por Gestor) **ou** plataforma (criado pelo
SuperAdmin com `team_id` = Matriz).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) not null | tenant-bound |
| `code` | varchar | unique not null | string opaca usada na URL (slug) |
| `campaign_label` | varchar | nullable | "Campanha Black Friday" — UX |
| `created_by_user_id` | bigint | FK users(id) | |
| `bound_to_user_id` | bigint | nullable, FK users(id) | quando tag pertence a Afiliado específico |
| `expires_at` | timestamp | nullable | |
| `created_at` / `updated_at` | timestamp | | |

**Índices**: `unique(code)`, `(team_id)`, `(bound_to_user_id)`.

**Regra de resolução** (FR-003): URL `/signup/{code}` → busca
`CampaignTag::where('code', $code)->first()`. Se `bound_to_user_id` é Afiliado
→ guarda referrer. Se `team_id` é team de Gestor não-bloqueado → vincula User à
Team. Se Gestor bloqueado ou tag expirada → fallback Matriz silencioso (EC
"Tag for a blocked Gestor").

---

## 4. Goal

**Tabela**: `goals`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) not null | |
| `user_id` | bigint | FK users(id) not null | dono |
| `name` | varchar(120) | not null | |
| `target_amount_cents` | bigint | not null check ≥ 0 | money |
| `accumulated_amount_cents` | bigint | not null default 0 | money |
| `due_date` | date | nullable | |
| `archived_at` | timestamp | nullable | soft archive (não delete) |
| `created_at` / `updated_at` | timestamp | | |

**Índices**: `(team_id, user_id)`, partial `where archived_at is null`.

---

## 5. EmergencyReserve

**Tabela**: `emergency_reserves`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) not null | |
| `user_id` | bigint | FK users(id) unique not null | 1 reserva por usuário |
| `target_amount_cents` | bigint | not null | |
| `accumulated_amount_cents` | bigint | not null default 0 | |
| `created_at` / `updated_at` | timestamp | | |

**Unique**: `(user_id)`.

---

## 6. ParcelamentoGroup

**Tabela**: `parcelamento_groups`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `user_id` | bigint | FK users(id) | |
| `description` | varchar | | "Geladeira Brastemp 12x" |
| `total_installments` | smallint | not null check ≥ 2 | |
| `installment_amount_cents` | bigint | not null | |
| `total_amount_cents` | bigint | not null | |
| `purchased_at` | date | not null | mês da compra original |
| `category_id` | bigint | nullable, FK categories(id) | |
| `created_at` / `updated_at` | timestamp | | |

---

## 7. Transaction

**Tabela**: `transactions`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) not null | |
| `user_id` | bigint | FK users(id) not null | |
| `kind` | varchar | not null check in ('income','expense') | |
| `amount_cents` | bigint | not null check > 0 | money |
| `occurred_at` | date | not null | data efetiva (não created_at) |
| `category_id` | bigint | nullable | |
| `parcelamento_group_id` | bigint | nullable, FK parcelamento_groups(id) | |
| `installment_number` | smallint | nullable | qual parcela (1..N) |
| `notes` | text | nullable | |
| `created_at` / `updated_at` | timestamp | | |

**Índices críticos**: `(team_id, user_id, occurred_at)` — queries de
recálculo retroativo (FR-008). Partial `where parcelamento_group_id is not null`
para edição de parcelas (FR-009).

**Regras**:

- Edição/delete de transação com `parcelamento_group_id != null` requer modal
  com escolha "esta parcela / esta + futuras" (FR-009).
- Recálculo trigger: qualquer mutação dispara recálculo de `MonthlyClose` para
  todos os meses ≥ `occurred_at`.

---

## 8. MonthlyClose

**Tabela**: `monthly_closes`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `user_id` | bigint | FK users(id) | |
| `month` | date | not null | sempre dia 1 do mês (YYYY-MM-01) |
| `opening_balance_cents` | bigint | not null | sobra do mês anterior (≥ 0; FR-010) |
| `total_income_cents` | bigint | not null default 0 | |
| `total_expense_cents` | bigint | not null default 0 | |
| `closing_balance_cents` | bigint | not null | calculado |
| `sobra_carry_forward_cents` | bigint | not null default 0 | max(closing, 0) |
| `goals_progress_snapshot` | jsonb | not null default '[]' | snapshot Wrapped |
| `wrapped_generated_at` | timestamp | nullable | quando o Wrapped foi gerado |
| `created_at` / `updated_at` | timestamp | | |

**Unique**: `(user_id, month)`.

**Estado**: re-gerado a cada edição retroativa de Transaction (idempotente).

---

## 9. Trophy

**Tabela**: `trophies`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `user_id` | bigint | FK users(id) | |
| `slug` | varchar | not null | "first_goal", "30_day_streak", etc. |
| `earned_at` | timestamp | not null | |
| `metadata` | jsonb | not null default '{}' | dados específicos do troféu |

**Unique**: `(user_id, slug)` — mesmo troféu não duplica.

---

## 10. EngagementEvent

**Tabela**: `engagement_events`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `user_id` | bigint | FK users(id) | |
| `event_type` | varchar | not null | "login", "transaction_added", "goal_progress" |
| `occurred_at` | timestamp | not null | |
| `properties` | jsonb | not null default '{}' | |

**Índices**: `(team_id, user_id, occurred_at desc)` — heatmap quente/frio
(US-3 acceptance #1).

**Política de retenção**: aggregate-only para LGPD (D-07).

---

## 11. MonetaryAccessGrant

**Tabela**: `monetary_access_grants`
**Tenant-bound**: Sim (pertence ao Team do Gestor solicitante).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | Team do Gestor |
| `gestor_user_id` | bigint | FK users(id) | quem pediu |
| `subject_user_id` | bigint | FK users(id) | quem vê o pedido |
| `status` | varchar | not null check in ('pending','granted','rejected','revoked') | |
| `requested_at` | timestamp | not null | |
| `decided_at` | timestamp | nullable | |
| `revoked_at` | timestamp | nullable | |
| `expires_at` | timestamp | nullable | opcional: TTL automática |

**Índices**: `(team_id, subject_user_id, status)`.

**State machine** (FR-016..019):

```text
                    +-> granted -> revoked
pending --decide ---|
                    +-> rejected
```

- `granted → revoked` permitido.
- `rejected → *` proibido (criar um novo pedido se desejado).
- `revoked → *` proibido (idem).
- Todo transição grava AuditLog (FR-019).

---

## 12. Subscription

**Tabela**: `subscriptions`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `user_id` | bigint | FK users(id) | titular |
| `plan_slug` | varchar | not null | "monthly", "yearly" |
| `price_cents` | bigint | not null | |
| `status` | varchar | not null check in ('pending','active','canceled','past_due') | |
| `current_period_start` | timestamp | nullable | |
| `current_period_end` | timestamp | nullable | |
| `originating_gestor_team_id` | bigint | nullable, FK teams(id) | atribuição (FR-025 #2) |
| `originating_affiliate_user_id` | bigint | nullable, FK users(id) | atribuição (FR-025 #1) |
| `applied_coupon_id` | bigint | nullable, FK coupons(id) | |
| `gateway_subscription_id` | varchar | nullable | id Asaas |
| `canceled_at` | timestamp | nullable | |
| `created_at` / `updated_at` | timestamp | | |

**Índices**: `(user_id, status)`, `(originating_gestor_team_id)`,
`(originating_affiliate_user_id)`.

---

## 13. Coupon

**Tabela**: `coupons`
**Tenant-bound**: Sim — criado por SuperAdmin (team_id = Matriz), Gestor (team
do Gestor) ou Afiliado (team_id do criador). SuperAdmin vê todos via gate
`view_global_coupons`.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | dono |
| `created_by_user_id` | bigint | FK users(id) | |
| `code` | varchar | unique not null | "PRIMEIRACOMPRA" |
| `discount_type` | varchar | not null check in ('percentage','fixed') | |
| `discount_value` | int | not null check > 0 | percentage: 1..100; fixed: centavos |
| `floor_cents` | bigint | not null default 0 | cobrança mínima (FR-024) |
| `valid_from` | timestamp | nullable | |
| `valid_until` | timestamp | nullable | |
| `usage_cap` | int | nullable | total redenções permitidas |
| `usage_count` | int | not null default 0 | quantas redenções já houve |
| `split_super_admin_pct` | smallint | nullable | override split — Q1 nível 1 |
| `split_gestor_pct` | smallint | nullable | |
| `split_affiliate_pct` | smallint | nullable | |
| `created_at` / `updated_at` | timestamp | | |

**Constraints**:

- Se algum `split_*_pct` é não-null, todos os 3 devem ser e a soma = 100.
- `unique(code)`.
- `discount_value <= 100` quando `discount_type = 'percentage'`.

---

## 14. Payment

**Tabela**: `payments`
**Tenant-bound**: Sim (Team do `subscription.team_id`).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `subscription_id` | bigint | FK subscriptions(id) | |
| `gateway_payment_id` | varchar | unique not null | id Asaas |
| `gross_amount_cents` | bigint | not null check > 0 | |
| `discount_amount_cents` | bigint | not null default 0 | |
| `applied_coupon_id` | bigint | nullable, FK coupons(id) | |
| `method` | varchar | not null check in ('pix','credit_card') | |
| `status` | varchar | not null check in ('pending','confirmed','refunded','chargeback','failed') | |
| `confirmed_at` | timestamp | nullable | tempo zero do hold (FR-027) |
| `refunded_at` | timestamp | nullable | |
| `idempotency_key` | varchar | unique nullable | |
| `created_at` / `updated_at` | timestamp | | |

**Unique**: `gateway_payment_id` (FR-057).

**State machine**:

```text
pending --confirmed--> confirmed --refunded--> refunded
                              \--chargeback--> chargeback
pending --failed--> failed
```

---

## 15. PaymentSplit

**Tabela**: `payment_splits`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `payment_id` | bigint | FK payments(id) not null | |
| `recipient_user_id` | bigint | FK users(id) not null | SuperAdmin / Gestor / Afiliado |
| `recipient_role` | varchar | not null check in ('super_admin','gestor','affiliate') | |
| `percentage` | smallint | not null check 0..100 | |
| `amount_cents` | bigint | not null check ≥ 0 | brick/money allocation |
| `precedence_level` | varchar | not null check in ('coupon','gestor_default','global_default') | qual regra venceu (FR-025) |
| `created_at` | timestamp | | |

**Soma invariante**: `SUM(amount_cents) = payment.gross_amount_cents` ±1¢
(largest-remainder rounding).

**Trigger de criação**: `Actions\Payments\ResolveSplit` (ver
`contracts/payment-split-resolution.md`).

---

## 16. Wallet

**Tabela**: `wallets`
**Tenant-bound**: SIM para Gestor/Afiliado (team_id do dono); para SuperAdmin
fica na Team Matriz.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `owner_user_id` | bigint | FK users(id) unique | 1 wallet por User |
| `created_at` / `updated_at` | timestamp | | |

**Unique**: `(owner_user_id)`.

**Saldos derivados** (não persistidos):

- `pending_cents = SUM(entries where status='pending' and direction='credit')`
- `available_cents = SUM(entries where status='available' and direction='credit') - SUM(entries where direction='debit')`

(Computado via `Wallet::balances()`; cache opcional via Redis.)

---

## 17. WalletEntry

**Tabela**: `wallet_entries`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `wallet_id` | bigint | FK wallets(id) | |
| `direction` | varchar | not null check in ('credit','debit') | |
| `status` | varchar | not null check in ('pending','available','zeroed','withdrawn') | |
| `amount_cents` | bigint | not null check ≥ 0 | |
| `source_type` | varchar | not null check in ('payment_split','withdrawal','refund_zero','adjustment') | |
| `source_payment_split_id` | bigint | nullable, FK payment_splits(id) | |
| `source_withdrawal_id` | bigint | nullable, FK withdrawals(id) | |
| `pending_until` | timestamp | nullable | FR-027 — 8º dia |
| `promoted_at` | timestamp | nullable | quando virou available |
| `zeroed_at` | timestamp | nullable | FR-028 refund |
| `correlation_id` | varchar | nullable | tracing |
| `created_at` | timestamp | not null | append-only |

**Append-only**: sem `updated_at`. Transições de status são feitas via UPDATE
controlado por `Actions\Wallet\PromotePendingToAvailable` /
`Actions\Wallet\ZeroOutOnRefund` em transação com lock.

**State machine**:

```text
pending --8º dia--> available --withdrawn--> withdrawn (debit linked)
pending --refund--> zeroed
```

**Índices**: `(wallet_id, status)`, `(pending_until)` partial where status='pending'.

---

## 18. Withdrawal

**Tabela**: `withdrawals`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `wallet_id` | bigint | FK wallets(id) | |
| `requester_user_id` | bigint | FK users(id) | |
| `amount_cents` | bigint | not null check ≥ 5000 | mínimo R$ 50 (FR-054) |
| `status` | varchar | not null check in ('awaiting_matriz_payment','settled','rejected','canceled') | |
| `bank_account_id` | bigint | FK bank_accounts(id) | snapshot do PIX |
| `bank_account_snapshot` | jsonb | not null | imutável mesmo se o cadastro mudar |
| `requested_at` | timestamp | not null | |
| `settled_at` | timestamp | nullable | |
| `settled_by_user_id` | bigint | nullable, FK users(id) | SuperAdmin que liquidou |
| `rejected_at` | timestamp | nullable | |
| `rejected_reason` | varchar | nullable | |
| `created_at` / `updated_at` | timestamp | | |

**State machine** (detalhado em `contracts/withdrawal-lifecycle.md`):

```text
awaiting_matriz_payment --confirm--> settled
                       --reject---> rejected
                       --cancel---> canceled (requester antes da liquidação)
```

**Anti-abuso**:

- Cooldown 24h (FR-055): app valida antes de criar.
- Mínimo R$ 50 (FR-054): check constraint + validation.

---

## 19. BankAccount

**Tabela**: `bank_accounts`
**Tenant-bound**: Sim (team do dono).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `owner_user_id` | bigint | FK users(id) | |
| `pix_key_type` | varchar | not null check in ('cpf','email','phone','random') | |
| `pix_key` | varchar | not null | criptografado em rest (cast `encrypted`) |
| `holder_name` | varchar | not null | |
| `holder_document` | varchar | not null | CPF/CNPJ — criptografado |
| `verified_at` | timestamp | nullable | V1: sem verificação automática |
| `created_at` / `updated_at` | timestamp | | |

**LGPD**: `pix_key` e `holder_document` são PII; anonimizados em deletion (FR-050).

---

## 20. PlatformLimit

**Tabela**: `platform_limits`
**Tenant-bound**: N/A (global, controlado pelo SuperAdmin).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `key` | varchar | unique not null | "max_installments", "custom_categories_cap", "withdrawal_min_cents", "withdrawal_cooldown_hours", "gestor_signup_mode" |
| `value` | varchar | not null | JSON-string ou numeric, conforme key |
| `description` | varchar | | UX |
| `updated_at` / `updated_by_user_id` | | | |

**Defaults seed**:

- `max_installments` = 24
- `custom_categories_cap` = 30
- `withdrawal_min_cents` = 5000 (R$ 50)
- `withdrawal_cooldown_hours` = 24
- `gestor_signup_mode` = `'manual'` (FR-042)
- `cao_de_guarda_threshold_pct` = 80

---

## 21. EducationContent

**Tabela**: `education_contents`
**Tenant-bound**: N/A (global, criado pelo SuperAdmin).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `title` | varchar | not null | |
| `slug` | varchar | unique not null | |
| `body_html` | text | not null | curado pelo SuperAdmin |
| `audience` | varchar | not null check in ('end_user','gestor','both') | |
| `published_at` | timestamp | nullable | |
| `created_at` / `updated_at` | timestamp | | |

---

## 22. WebhookEvent

**Tabela**: `webhook_events`
**Tenant-bound**: N/A.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `gateway` | varchar | not null | "asaas" |
| `gateway_event_id` | varchar | not null | UNIQUE (FR-057) |
| `event_type` | varchar | not null | "PAYMENT_CONFIRMED", "PAYMENT_REFUNDED", … |
| `payload` | jsonb | not null | |
| `signature` | varchar | not null | |
| `signature_valid` | boolean | not null | FR-056 |
| `received_at` | timestamp | not null | |
| `processed_at` | timestamp | nullable | |
| `correlation_id` | varchar | not null | UUID v7 |
| `created_at` | timestamp | | |

**Unique**: `(gateway, gateway_event_id)`.

**Strategy**: idempotência via INSERT ON CONFLICT DO NOTHING (D-12).

---

## 23. DeletionRequest

**Tabela**: `deletion_requests`
**Tenant-bound**: N/A (LGPD; o User pode estar em qualquer Team).

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `user_id` | bigint | FK users(id) | |
| `requested_at` | timestamp | not null | |
| `anonymized_at` | timestamp | nullable | FR-050 ≤ 15 dias |
| `financial_retention_until` | date | not null | FR-051: requested_at + 5 anos |
| `purge_completed_at` | timestamp | nullable | quando SuperAdmin purgou os registros pós-5 anos |
| `notes` | text | nullable | |

**Trigger**: ao criar, agendar `AnonymizeUserPiiJob` para ≤ 15 dias depois.

---

## 24. Category (categorias customizadas)

**Tabela**: `categories`
**Tenant-bound**: Sim.

| Campo | Tipo | Restrições | Notas |
|-------|------|------------|-------|
| `id` | bigint | PK | |
| `team_id` | bigint | FK teams(id) | |
| `user_id` | bigint | nullable, FK users(id) | null = categoria global do tenant |
| `name` | varchar | not null | |
| `kind` | varchar | not null check in ('income','expense','both') | |
| `icon_slug` | varchar | nullable | |
| `is_system` | boolean | not null default false | criadas pelo seed |
| `created_at` / `updated_at` | timestamp | | |

**Limite**: por User, contagem ≤ `PlatformLimit('custom_categories_cap')`
(FR-043). Validado em `Actions\Categories\Create`.

---

## Diagrama de relações (resumo)

```text
Team (Gestor tenant ou Matriz)
 ├── owns: User (Gestor) / Users (UsuariosFinais via team_user)
 ├── has: CampaignTag, Goal, EmergencyReserve, Transaction, MonthlyClose,
 │        Trophy, EngagementEvent, MonetaryAccessGrant, Subscription,
 │        Coupon, Payment, PaymentSplit, Wallet, WalletEntry, Withdrawal,
 │        BankAccount, Category
 └── (Matriz only) hosts: Education / Platform-level Coupons

User
 ├── current_team_id (Jetstream switch)
 ├── owns Wallet (1)
 ├── owns BankAccount (0..N)
 ├── creates Coupon (0..N via team)
 ├── is causer of AuditLog entries
 └── has DeletionRequest (0..1)

Payment ─split─> PaymentSplit ─credits─> WalletEntry (pending → available → withdrawn)
Subscription ─attribution─> originating_gestor / originating_affiliate
```

## Global scopes registrados

| Model | Scope | Bypass |
|-------|-------|--------|
| Goal, EmergencyReserve, Transaction, MonthlyClose, Trophy, EngagementEvent, MonetaryAccessGrant, Subscription, Coupon, Payment, PaymentSplit, Wallet, WalletEntry, Withdrawal, BankAccount, Category, ParcelamentoGroup, CampaignTag | `BelongsToCurrentTeam` | SuperAdmin via `Model::withoutGlobalScope('current_team')` + audit |
| User, Team | (sem scope) | controle por policy |
| PlatformLimit, EducationContent, WebhookEvent, DeletionRequest, AuditLog | (sem scope) | controle por policy |

## Validações cruzadas (testes obrigatórios)

1. **Cross-tenant denial**: para cada model com `BelongsToCurrentTeam`, um teste
   feature que cria 2 Teams T1 e T2, autentica como user de T1, tenta acessar
   recurso de T2, espera 403/404.
2. **Soma do split**: para cada Payment, `SUM(payment_splits.amount_cents)` ==
   `payment.gross_amount_cents` (test invariant).
3. **Wallet ledger**: para cada Wallet,
   `(SUM credits available) - (SUM debits) == available_cents` derivado.
4. **Idempotência webhook**: 2 webhooks com mesmo `gateway_event_id` produzem
   exatamente 1 Payment row.
5. **Hold 7 dias**: `WalletEntry::status='pending'` com `pending_until > now()`
   nunca pode ser sacada.
