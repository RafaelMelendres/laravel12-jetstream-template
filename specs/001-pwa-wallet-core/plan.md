# Implementation Plan: PWA Wallet Core — Multi-Tenant Finance Platform (V1 + Sales Upgrade)

**Branch**: `001-pwa-wallet-core` | **Date**: 2026-05-15 | **Spec**: [./spec.md](./spec.md)
**Input**: Feature specification from `/specs/001-pwa-wallet-core/spec.md` plus clarifications session 2026-05-15 (5 Q&As locked).

## Summary

Construir, sobre o esqueleto Laravel 12 + Jetstream + Filament 5 + Livewire 4 + Tailwind 4
já existente, uma plataforma B2B2C de gestão financeira pessoal com três trilhos:
(1) núcleo financeiro para o **Usuário Final** (metas, transações, recálculo
retroativo, "Wrapped", "Cão de Guarda"); (2) painel **Gestor** com privacidade
híbrida (engajamento por padrão; visão monetária só sob consentimento); (3) motor
de vendas com integração **Asaas**, motor de cupons, split de comissão
multi-camada, carteira digital com hold de 7 dias e fluxo manual de saque
liquidado pelo **SuperAdmin**. O multi-tenancy se ancora no `Team` do Jetstream
(uma Team por Gestor + uma Team "Matriz" para o SuperAdmin); `Afiliado` é
modelado como capability sobre o User (não um quarto papel canônico), preservando
o Principle II da constitution. Tudo entregue como PWA mobile-first, alinhado à
LGPD (anonimização sob demanda + retenção fiscal de 5 anos), com webhooks
assinados e idempotentes para sustentar `SC-001 Zero Vazamento de Caixa`.

## Technical Context

**Language/Version**: PHP 8.3.30 (constraint `^8.3`).
**Primary Dependencies** (já no `composer.json` / `package.json`):

- `laravel/framework` ^12, `laravel/jetstream` ^5.3 (stack Livewire), `livewire/livewire` ^4.1.
- `filament/forms` ^5.2, `filament/tables` ^5.2, `filament/actions` ^5.2,
  `filament/infolists` ^5.2, `filament/notifications` ^5.2.
- `laravel/sanctum` ^4 (guard ativo), `laravel/fortify` (via Jetstream — 2FA, password reset, etc.).
- `laravel/pennant` ^1.19 (feature flags), `laravel/ai` ^0.2 (assistente futuro / "Posso Comprar?").
- `archtechx/laravel-seo` ^0.10.3, `laravel/tinker` ^2.10.
- Frontend: Tailwind CSS **4.2** + Vite 7 + `@tailwindcss/forms` + `@tailwindcss/typography`.
- Dev: PHPUnit ^11.5, Laravel Pint ^1.24, Mockery ^1.6, Faker ^1.23, Laravel Boost ^2.1, Pail.

**Novas dependências a adicionar** (todas tier-1 e justificadas no `research.md`):

- `laravel/socialite` (Google + Apple OAuth — FR-002).
- `laravel/horizon` (monitoramento das filas — alinhado à constitution).
- `spatie/laravel-permission` (capabilities por User + roles globais não cobertas por team-role
  do Jetstream — SuperAdmin, Afiliado).
- `brick/money` (aritmética monetária com precisão de centavos — sustenta SC-001).
- `spatie/laravel-pdf` (renderização PDF a partir de Blade — FR-035, EC03).
- `spatie/laravel-activitylog` (audit log imutável — FR-019, FR-053, FR-059, EC06-08).

**Storage**: PostgreSQL 16 (alinhado a Principle VI). SQLite só em testes leves quando
não tocar lógica de moeda / hold; testes de pagamento, split e wallet rodam em
PostgreSQL.
**Testing**: PHPUnit 11 (Feature tests para fluxos + Unit para regras puras).
Faker via `fake()`. Test policies cobrindo happy path + denial cross-tenant + denial por
papel (constitution Principle II + III).
**Target Platform**: Web/PWA mobile-first (iOS Safari, Android Chrome, desktop secundário).
PWA via service worker + manifest gerados via Vite + plugin do Laravel.
**Project Type**: Web application monolítica (Laravel single-project), três painéis Filament
(SuperAdmin, Gestor) + área do Usuário Final em Livewire/Jetstream.
**Performance Goals**:

- p95 < 400 ms para páginas autenticadas em catálogo Gestor/SuperAdmin com
  até 10 mil usuários por Gestor.
- Job de promoção 7 dias roda diariamente em < 60 s para até 100 mil entradas pendentes.
- Reconciliação SC-001 roda em < 120 s/dia.

**Constraints**:

- Multi-tenant isolation **NON-NEGOTIABLE** (Constitution I): toda query de tabela
  com `team_id` (ou equivalente) é escopada por global scope + policy.
- LGPD (Q3): anonimização em ≤ 15 dias; retenção 5 anos para registros financeiros.
- Idempotência de webhook (Q5): toda mutação financeira ancorada em `gateway_event_id`.
- Aritmética monetária: todo valor armazenado como inteiro (centavos) em `BIGINT` +
  cast `brick/money`. Nada de `float`.
- Timezone: aplicação roda em `America/Sao_Paulo`; jobs agendados respeitam DST.

**Scale/Scope (V1)**:

- ~500 Gestores ativos / ~50 mil Usuários Finais em projeção 12 meses.
- ~10 mil pagamentos confirmados/mês no pico.
- ~3 saques médios por Gestor/mês.
- 59 FRs / 14 SCs / 9 user stories / 13 edge cases / 24 entidades.

## Constitution Check

*GATE: Deve passar antes do Phase 0 research. Re-validar após Phase 1 design.*

Avaliação contra a constitution `v2.0.0`:

| Principle | Status (inicial) | Como o plano atende |
|-----------|------------------|---------------------|
| **I. Multi-Tenant Isolation (NON-NEGOTIABLE)** | PASS | Cada tabela "de tenant" (goals, transactions, monetary_access_grants, wallet_entries) carrega `team_id`. Global scope `BelongsToCurrentTeam` registrado nos models tenant-bound; `current_team_id` do Jetstream é o switch oficial. Policies de leitura/escrita verificam `team_id === auth user current_team_id`. Testes obrigatórios: 1 happy + 1 cross-tenant denial por endpoint. |
| **II. Three-Tier RBAC** | PASS COM RESOLUÇÃO | A constitution canoniza 3 papéis (SuperAdmin / Gestor / UsuárioFinal). A spec introduz `Afiliado` na clarification Q2. Resolução: **Afiliado é modelado como _capability_** (`User::is_affiliate` + permission set via spatie/permission), não como quarto papel canônico. Autorização continua "keyed to three canonical roles" + capability flag. Detalhado em `research.md` Decisão #1. Se o stakeholder rejeitar, executar `/speckit-constitution` antes do `/speckit-tasks` para amend MINOR (2.0.0 → 2.1.0). |
| **III. Test-First Delivery (NON-NEGOTIABLE)** | PASS | `tasks.md` (próxima fase) listará Setup → testes failing por US → implementation. Toda US-1..9 entrega via TDD. Cobertura mínima: feature test happy + role-denial + cross-tenant-denial. Testes monetários usam factory `payment.with_split(...)` para cobrir os 4 cenários de precedência (FR-025). |
| **IV. Laravel 12 First & Stack Coherence** | PASS | Sem novos frameworks frontend. Painéis administrativos (SuperAdmin, Gestor) em Filament 5; área Usuário Final em Livewire 4 (componentes em `app/Livewire`). Routing em `routes/web.php`; middleware via `bootstrap/app.php`. Sem `App\Console\Kernel`. |
| **V. Engagement-Driven UX** | PASS | US-2 inclui "Wrapped", troféus, "Posso Comprar?". US-3 inclui "Botão de Elogio". FR-045 codifica "Cão de Guarda". Engagement não atravessa fronteira de tenant (sem leaderboards globais com PII). Jobs de engajamento (Wrapped/Cão de Guarda) são `ShouldQueue`. |
| **VI. PostgreSQL Data Integrity & Migrations** | PASS | PostgreSQL 16. Cada migration nomeada em inglês inclui FKs explícitas (`team_id` → `teams.id` ON DELETE RESTRICT para tenant-bound), unique constraints (e.g., `coupons.code`), check constraints quando aplicável (`amount_cents >= 0`), e índices para queries cross-month (transactions(team_id, user_id, occurred_at)). Money como `BIGINT` (centavos). |
| **VII. Boost-Guided, Minimal Changes** | PASS | Toda decisão sobre Filament 5 / Livewire 4 / Pennant / Sanctum / Fortify / Socialite passa por `search-docs` do Laravel Boost antes de implementar. Sem refactor amplo do esqueleto existente. Novas dependências listadas acima são todas pacotes Laravel-first com versão fixada. |

**Resolução de tensão constitution × spec**: `Afiliado` é um caso de evolução natural
do produto que a constitution v2.0.0 não previu. A solução modelar (capability sobre
User, não 4º papel) preserva o **espírito** do Principle II (três centros de
autorização: plataforma, tenant, usuário) e a **letra** (autorização sempre keyed a
SuperAdmin/Gestor/UsuárioFinal). Documentado em `Complexity Tracking`.

**Gate inicial**: APROVADO. Pode prosseguir para Phase 0.

## Project Structure

### Documentation (this feature)

```text
specs/001-pwa-wallet-core/
├── plan.md                # Este arquivo (/speckit-plan)
├── spec.md                # Spec congelada (/speckit-specify + /speckit-clarify)
├── research.md            # Phase 0 — decisões técnicas e alternativas (este comando)
├── data-model.md          # Phase 1 — entidades, FKs, state machines (este comando)
├── quickstart.md          # Phase 1 — passo-a-passo dev setup (este comando)
├── contracts/
│   ├── asaas-webhook.md           # Schema de webhook + idempotência
│   ├── domain-events.md           # Eventos internos (PaymentConfirmed, etc.)
│   ├── payment-split-resolution.md  # Algoritmo de split (FR-025)
│   └── withdrawal-lifecycle.md    # State machine de Saque
├── checklists/
│   └── requirements.md     # Já criado (/speckit-specify)
└── tasks.md               # Phase 2 — saída de /speckit-tasks (próximo comando)
```

### Source Code (repository root)

```text
app/
├── Models/
│   ├── User.php                              # já existe — adicionar capability flags
│   ├── Team.php                              # já existe — adicionar branding (white-label)
│   ├── Membership.php                        # já existe
│   ├── TeamInvitation.php                    # já existe
│   ├── CampaignTag.php                       # tag para attribution (FR-003)
│   ├── Goal.php
│   ├── EmergencyReserve.php
│   ├── Transaction.php                       # com parcelamento_group_id
│   ├── ParcelamentoGroup.php
│   ├── MonthlyClose.php                      # snapshot/Wrapped (FR-011)
│   ├── Trophy.php
│   ├── EngagementEvent.php                   # heatmap quente/frio
│   ├── MonetaryAccessGrant.php               # consentimento (FR-017..019)
│   ├── Subscription.php
│   ├── Coupon.php
│   ├── Payment.php
│   ├── PaymentSplit.php                      # linha-do-split por destinatário
│   ├── Wallet.php                            # 1 por destinatário (SA/Gestor/Afiliado)
│   ├── WalletEntry.php                       # ledger imutável
│   ├── Withdrawal.php
│   ├── BankAccount.php                       # PIX bank data (FR-030)
│   ├── PlatformLimit.php                     # min saque, cooldown, max parcelas (Pennant onde fizer sentido)
│   ├── EducationContent.php
│   ├── WebhookEvent.php                      # idempotência (FR-057)
│   └── DeletionRequest.php                   # LGPD (FR-049..053)
├── Filament/
│   ├── SuperAdmin/
│   │   ├── Pages/Dashboard.php               # KPIs globais + botões "Em Breve"
│   │   ├── Resources/GestorResource.php      # CRUD Gestor + block/unblock
│   │   ├── Resources/WithdrawalResource.php  # Liquidação manual (FR-034)
│   │   ├── Resources/CouponResource.php
│   │   ├── Resources/CampaignTagResource.php
│   │   └── Resources/PlatformLimitResource.php
│   ├── Gestor/
│   │   ├── Pages/Wallet.php                  # Saldo Pendente/Disponível
│   │   ├── Resources/UserResource.php        # engagement-only por padrão
│   │   ├── Resources/CouponResource.php      # cupons do Gestor
│   │   └── Pages/RequestMonetaryAccess.php   # FR-017
│   └── Concerns/EnforcesTeamScope.php        # trait/middleware
├── Livewire/
│   ├── Auth/SocialLoginRedirect.php          # Socialite (FR-002)
│   ├── Onboarding/FirstGoalWizard.php        # US-2
│   ├── Transactions/Editor.php               # parcelamento-aware (FR-009)
│   ├── Goals/Manager.php
│   ├── Simulator/PossoComprar.php            # FR-013
│   ├── Wrapped/MonthClose.php                # FR-011
│   ├── Checkout/SubscriptionCheckout.php     # US-4
│   ├── Wallet/PortalGestor.php
│   ├── Wallet/PortalAfiliado.php
│   ├── Withdrawal/Request.php                # US-6
│   ├── MonetaryAccessApproval.php            # botão Aprovar/Revogar
│   └── EducationCenter/Index.php
├── Actions/
│   ├── Payments/RecordPayment.php
│   ├── Payments/ResolveSplit.php             # FR-025 precedência
│   ├── Payments/CreatePendingWalletEntries.php
│   ├── Wallet/PromotePendingToAvailable.php  # job (FR-027)
│   ├── Wallet/ZeroOutOnRefund.php            # FR-028
│   ├── Withdrawals/RequestWithdrawal.php     # FR-031..033 + FR-054/055
│   ├── Withdrawals/SettleWithdrawal.php      # FR-034
│   ├── TenantBinding/ResolveSignupTag.php    # FR-003
│   ├── TenantBinding/MigrateGestorUsersToMatriz.php  # FR-039
│   ├── Lgpd/AnonymizeUserPii.php             # FR-050
│   ├── Lgpd/PurgeExpiredFinancialRecords.php # FR-051 (manual SuperAdmin)
│   └── Audit/RecordAuditEntry.php
├── Jobs/
│   ├── PromoteWalletEntriesJob.php           # cron diário (FR-027)
│   ├── GenerateWrappedJob.php                # mensal por usuário
│   ├── CaoDeGuardaAlertJob.php               # FR-045
│   ├── ProcessAsaasWebhookJob.php            # idempotente (FR-057)
│   ├── ReconcileDailyJob.php                 # SC-001
│   ├── AnonymizeUserPiiJob.php
│   └── GeneratePdfReportJob.php
├── Policies/
│   ├── TransactionPolicy.php                 # cross-tenant denial obrigatório
│   ├── GoalPolicy.php
│   ├── WalletPolicy.php
│   ├── WithdrawalPolicy.php
│   ├── CouponPolicy.php
│   └── MonetaryAccessPolicy.php
├── Services/
│   ├── Payments/AsaasClient.php              # HTTP client wrapper
│   ├── Payments/AsaasWebhookVerifier.php     # HMAC (FR-056)
│   ├── Pdf/StatementRenderer.php             # FR-035
│   ├── Pwa/ManifestRenderer.php
│   └── Money/MoneyFormatter.php              # BRL pt-BR
├── Http/
│   ├── Controllers/AsaasWebhookController.php  # endpoint público assinado
│   ├── Controllers/PwaManifestController.php
│   ├── Controllers/SignupTagController.php
│   └── Requests/                               # Form Requests (Principle IV)
├── Providers/
│   ├── FilamentSuperAdminPanelProvider.php   # novo
│   ├── FilamentGestorPanelProvider.php       # novo
│   ├── AppServiceProvider.php                # já existe — registrar global scopes
│   └── ... (existentes)
└── Pennant/
    └── features.php                          # registrar feature flags (Social login, PDF, Wrapped)

database/
├── migrations/
│   ├── 2026_05_15_100000_create_campaign_tags_table.php
│   ├── 2026_05_15_100100_add_capability_flags_to_users_table.php
│   ├── 2026_05_15_100200_create_goals_table.php
│   ├── 2026_05_15_100300_create_emergency_reserves_table.php
│   ├── 2026_05_15_100400_create_parcelamento_groups_table.php
│   ├── 2026_05_15_100500_create_transactions_table.php
│   ├── 2026_05_15_100600_create_monthly_closes_table.php
│   ├── 2026_05_15_100700_create_trophies_table.php
│   ├── 2026_05_15_100800_create_engagement_events_table.php
│   ├── 2026_05_15_100900_create_monetary_access_grants_table.php
│   ├── 2026_05_15_101000_create_subscriptions_table.php
│   ├── 2026_05_15_101100_create_coupons_table.php
│   ├── 2026_05_15_101200_create_payments_table.php
│   ├── 2026_05_15_101300_create_payment_splits_table.php
│   ├── 2026_05_15_101400_create_wallets_table.php
│   ├── 2026_05_15_101500_create_wallet_entries_table.php
│   ├── 2026_05_15_101600_create_withdrawals_table.php
│   ├── 2026_05_15_101700_create_bank_accounts_table.php
│   ├── 2026_05_15_101800_create_platform_limits_table.php
│   ├── 2026_05_15_101900_create_education_contents_table.php
│   ├── 2026_05_15_102000_create_webhook_events_table.php
│   ├── 2026_05_15_102100_create_deletion_requests_table.php
│   ├── 2026_05_15_102200_add_branding_to_teams_table.php
│   └── 2026_05_15_102300_add_blocked_status_to_teams_table.php
├── factories/                                # uma por model (Constitution III: factory states)
└── seeders/
    ├── DatabaseSeeder.php                    # já existe — estender
    ├── MatrizTeamSeeder.php                  # cria team "Matriz" pertencente ao SuperAdmin seed
    ├── PlatformLimitSeeder.php
    └── EducationContentSeeder.php

tests/
├── Feature/
│   ├── Onboarding/
│   ├── MultiTenant/                          # cross-tenant denial obrigatório
│   ├── Financial/
│   ├── Privacy/
│   ├── Checkout/
│   ├── Wallet/
│   ├── Withdrawal/
│   ├── Webhook/Asaas/
│   ├── Reports/Pdf/
│   ├── Lgpd/
│   └── Admin/
└── Unit/
    ├── Payments/SplitResolutionTest.php
    ├── Money/CalculationTest.php
    └── Withdrawal/CooldownTest.php

routes/
├── web.php                                   # adicionar rotas /signup/{tag}, /webhook/asaas, etc.
├── api.php                                   # SDK público (V1: apenas referral)
└── console.php                               # scheduler (jobs diários)

resources/
├── views/
│   ├── pwa/                                  # service worker + manifest blade
│   ├── pdf/                                  # extratos (StatementRenderer)
│   ├── livewire/                             # componentes
│   └── filament/                             # custom Filament views (white-label)
├── js/
│   ├── pwa.js                                # registro do service worker
│   └── app.js                                # já existe
└── css/
    └── app.css                               # já existe (Tailwind 4)

config/
├── asaas.php                                 # novo (endpoints, HMAC secret via env)
├── pwa.php                                   # novo (manifest)
├── lgpd.php                                  # novo (retenções)
└── jetstream.php                             # já existe
```

**Structure Decision**: Monolito Laravel 12 com 3 superfícies UI (Filament SuperAdmin,
Filament Gestor, Livewire Usuário Final). Sem split frontend/backend. Cada nova
funcionalidade habita pasta semântica (`Actions/`, `Jobs/`, `Services/`,
`Policies/`) consistente com Principle IV + convenção Laravel. O multi-tenancy
piggy-back o `current_team_id` do Jetstream — sem package multi-tenant adicional
no V1 (`stancl/tenancy` etc. avaliado e rejeitado em `research.md` por
overhead vs. benefício para o nosso modelo de "uma tabela por entidade com
`team_id`").

## Phase 0: Research

Ver [`research.md`](./research.md) — 13 decisões resolvidas:

1. Afiliado: capability vs. 4º papel canônico.
2. Asaas: SDK oficial vs. cliente HTTP próprio.
3. PDF: spatie/laravel-pdf vs. dompdf vs. browser-shot.
4. PWA: vite-plugin-pwa vs. service worker manual vs. Laravel package.
5. Social Login Apple/Google: Socialite (extensão Apple).
6. Money type: brick/money vs. moneyphp/money vs. cents-as-int sem lib.
7. Audit log: spatie/activitylog vs. tabela própria.
8. Multi-tenant scoping: global scope manual vs. stancl/tenancy.
9. Permission engine: spatie/permission vs. Jetstream-only + custom gates.
10. White-label theming: Filament theme override vs. Tailwind CSS variables runtime.
11. Hold de 7 dias: scheduled job diário vs. `dispatch()->delay()` por payment.
12. Webhook idempotência store: `webhook_events` table com unique index vs. cache lock.
13. CLAUDE.md vs. composer.json mismatch: como reconciliar.

## Phase 1: Design & Contracts

Ver:

- [`data-model.md`](./data-model.md) — 24 entidades, FKs explícitas, state machines,
  global scopes (Principle I), validações.
- [`contracts/asaas-webhook.md`](./contracts/asaas-webhook.md) — schema do payload,
  verificação HMAC (FR-056), idempotência (FR-057), tolerância out-of-order
  (FR-058).
- [`contracts/domain-events.md`](./contracts/domain-events.md) — eventos internos:
  `PaymentConfirmed`, `PaymentRefunded`, `PendingPromoted`, `WithdrawalRequested`,
  `WithdrawalSettled`, `MonetaryAccessGranted`, `MonetaryAccessRevoked`,
  `GestorBlocked`, `DeletionRequested`.
- [`contracts/payment-split-resolution.md`](./contracts/payment-split-resolution.md) —
  algoritmo da precedência de split (Q1) com pseudocódigo testável.
- [`contracts/withdrawal-lifecycle.md`](./contracts/withdrawal-lifecycle.md) — state
  machine de `Withdrawal` (Requested → AwaitingMatrizPayment → Settled / Rejected).
- [`quickstart.md`](./quickstart.md) — dev-setup ponta-a-ponta (env, migrations,
  seeders, Filament panels, sandbox Asaas).

### Agent context update

`CLAUDE.md` recebe um bloco entre marcadores `<!-- SPECKIT START -->` /
`<!-- SPECKIT END -->` apontando para este `plan.md`. Adicionalmente,
sincronizamos duas inconsistências detectadas em CLAUDE.md vs. estado real do
repositório:

- CLAUDE.md afirma `livewire/livewire v3` → real é `v4.1`. Corrigir.
- CLAUDE.md afirma `tailwindcss v3` → real é `v4.2`. Corrigir.
- Adicionar `filament/* v5` à lista de pacotes principais (omitido em CLAUDE.md).

Essas correções resolvem dois TODOs abertos no Sync Impact Report da constitution
(`TODO(TAILWIND_VERSION)` e o flag de CLAUDE.md vs. composer.json).

## Re-evaluation of Constitution Check (post Phase 1)

Reaval ao fim do Phase 1:

| Principle | Status (pós-design) | Notas |
|-----------|---------------------|-------|
| I. Multi-Tenant Isolation | PASS | `data-model.md` lista `team_id` + global scope em **toda** tabela tenant-bound. Policies obrigatórias. Tests cross-tenant explícitos. |
| II. Three-Tier RBAC | PASS COM RESOLUÇÃO | Mantida a resolução: Afiliado como capability. Documentado em `research.md` D-01 + Complexity Tracking. |
| III. Test-First | PASS | `tasks.md` (próximo) garantirá ordem RGR. Quickstart inclui passo "run failing test first". |
| IV. Stack Coherence | PASS | Nenhuma escolha de framework adicional fora do permitido. |
| V. Engagement-Driven UX | PASS | Wrapped/troféus/Cão de Guarda têm jobs próprios. |
| VI. PostgreSQL Integrity | PASS | Migrations com FKs, índices, check constraints documentadas em `data-model.md`. |
| VII. Boost-Guided | PASS | Todas as decisões de `research.md` referenciam queries Boost executadas. |

**Gate pós-design**: APROVADO.

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
|-----------|------------|--------------------------------------|
| Quarto "papel" (Afiliado) introduzido pela spec/clarify Q2 vs. constitution v2.0.0 ("three canonical roles") | Modelo de revenue-sharing exige um promotor que não é Gestor nem usuário comum (ex.: influencer pagando comissão). | (Alt) Mapear Afiliado como _Gestor "lite"_ (4º papel) foi rejeitado: cria autorização em 4 eixos e quebra o letter do Principle II. (Alt) Forçar Afiliado a ser também Gestor foi rejeitado: prende casos de uso reais (UsuarioFinal que indica amigos não vira Gestor). **Resolução**: capability flag + `spatie/permission` para o conjunto de permissões "issue coupon + receive commission + withdraw". Autorização permanece keyed a SuperAdmin/Gestor/UsuarioFinal; Afiliado adiciona permissions, não papéis. Se inaceitável, executar `/speckit-constitution` para amend MINOR (2.0.0 → 2.1.0) antes de `/speckit-tasks`. |
| Pacote `spatie/laravel-permission` adicionado | Constitution Principle VII permite dependências adicionais com justificativa; precisamos de uma tabela de permissions distinta para a capability Afiliado + roles globais (SuperAdmin) não cobertas por team-role. | Implementar com Gate closures puras foi rejeitado: 14+ permissions distintas (issue_coupon, view_monetary, settle_withdrawal, …) ficam difíceis de manter sem registry. Pacote é Laravel-first, well-maintained, e cobre o cache de permissions. |
| Pacote `brick/money` adicionado | SC-001 (Zero Vazamento de Caixa) exige aritmética exata em centavos. Splits percentuais geram dízimas; precisamos de rounding determinístico. | `float` rejeitado por imprecisão. `int` puro (centavos) sem lib rejeitado: split com 3 destinatários e 33,33% cada gera bug clássico de "um centavo perdido"; brick/money traz allocation strategies (largest-remainder). |
