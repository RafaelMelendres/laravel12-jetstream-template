# Tasks: PWA Wallet Core — Multi-Tenant Finance Platform (V1 + Sales Upgrade)

**Input**: Design documents from `/specs/001-pwa-wallet-core/`
**Prerequisites**: [plan.md](./plan.md), [spec.md](./spec.md), [research.md](./research.md), [data-model.md](./data-model.md), [contracts/](./contracts/)
**Tests**: REQUIRED por Constitution Principle III (Test-First Delivery, NON-NEGOTIABLE). Cada User Story tem bloco de testes que DEVE falhar antes da implementação.

**Organization**: Tasks agrupadas por User Story (US1..US9) para permitir entrega incremental e independente. MVP = Setup + Foundational + US1+US2+US3 (todas P1).

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Pode rodar em paralelo (arquivos diferentes, sem dependência).
- **[Story]**: a qual User Story pertence (US1..US9). Setup, Foundational e Polish não levam tag de Story.
- Cada task aponta para arquivo(s) específico(s) seguindo a estrutura de [plan.md](./plan.md).

## Path Conventions (Laravel monolito)

- Models: `app/Models/*.php`
- Filament: `app/Filament/{SuperAdmin,Gestor}/{Pages,Resources}/*.php`
- Livewire: `app/Livewire/{Module}/*.php`
- Actions: `app/Actions/{Module}/*.php`
- Jobs: `app/Jobs/*.php`
- Policies: `app/Policies/*.php`
- Services: `app/Services/{Module}/*.php`
- Controllers: `app/Http/Controllers/*.php`
- Migrations: `database/migrations/2026_05_15_*_*.php`
- Tests: `tests/Feature/{Module}/*.php`, `tests/Unit/{Module}/*.php`

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Inicialização do projeto, dependências, configuração de ambiente.

- [x] T001 Adicionar dependências do Phase 0 com `composer require laravel/socialite socialiteproviders/apple laravel/horizon spatie/laravel-permission brick/money spatie/laravel-pdf spatie/laravel-activitylog` e atualizar `composer.json` / `composer.lock`.
- [x] T002 [P] Publicar configs e migrations vendor: `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`, `--provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"`, `--provider="Spatie\LaravelPdf\PdfServiceProvider"`.
- [x] T003 [P] Instalar Horizon: `php artisan horizon:install` e revisar `config/horizon.php` para usar driver `database` em local / `redis` em produção.
- [x] T004 [P] Criar `config/asaas.php` com `base_url`, `api_key`, `webhook_secret`, todos lidos de env via `env()` (apenas dentro do config).
- [x] T005 [P] Criar `config/pwa.php` (manifest defaults) e `config/lgpd.php` (`anonymization_deadline_days = 15`, `financial_retention_years = 5`).
- [x] T006 [P] Atualizar `.env.example` com bloco Asaas/Socialite/LGPD conforme [quickstart.md §4](./quickstart.md).
- [x] T007 Refresh do Laravel Boost foundational context (`php artisan boost:install` ou re-run do snapshot) para alinhar CLAUDE.md com `livewire/livewire ^4.1`, `tailwindcss ^4.2`, `filament/* ^5.2`. Confirma TODOs da constitution Sync Impact Report.
- [x] T008 Configurar `bootstrap/providers.php` para registrar os futuros `FilamentSuperAdminPanelProvider` e `FilamentGestorPanelProvider` (a serem criados na Phase 2). Comentar como pendente até T024.
- [x] T009 [P] Adicionar suporte a SQLite-em-memória para testes não-financeiros e Postgres para testes financeiros: configurar `phpunit.xml` com `<server name="DB_CONNECTION" value="pgsql"/>` para suite "financial" e SQLite para "feature_quick".

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Infraestrutura compartilhada por **todas** as User Stories. NENHUMA US pode começar até este bloco estar verde.

**⚠️ CRITICAL**: Constitution Principle I (Multi-Tenant Isolation NON-NEGOTIABLE) é implementada aqui (T015) e qualquer task subsequente deve respeitar.

- [x] T010 Criar migration `2026_05_15_100100_add_capability_flags_to_users_table.php` adicionando `pronouns`, `preferred_name`, `social_provider`, `social_subject_id`, `is_super_admin`, `is_affiliate`, `affiliate_approved_dual_role`, `affiliate_referrer_id`, `anonymized_at`, `deletion_requested_at` conforme [data-model.md §2](./data-model.md).
- [x] T011 Criar migration `2026_05_15_102200_add_branding_to_teams_table.php` adicionando `is_matriz`, `brand_primary_color`, `brand_secondary_color`, `brand_logo_path`, `support_whatsapp` em `teams`.
- [x] T012 Criar migration `2026_05_15_102300_add_blocked_status_to_teams_table.php` adicionando `is_blocked`, `blocked_at`, `blocked_reason` em `teams` com índice partial em `(is_matriz)` unique.
- [x] T013 [P] Estender `app/Models/User.php` com fillables/casts/relations dos novos campos (cast `anonymized_at`, `deletion_requested_at` como `datetime`), e helpers `isSuperAdmin()`, `isAffiliate()`.
- [x] T014 [P] Estender `app/Models/Team.php` com cast `is_matriz`, `is_blocked` booleans, relacionamento `bankAccount`, `support_whatsapp` accessor.
- [x] T015 [P] Criar trait `app/Concerns/BelongsToCurrentTeam.php` com global scope (D-08), conforme pseudo-código em [research.md](./research.md), e teste unit em `tests/Unit/Concerns/BelongsToCurrentTeamTest.php` validando scoping + bypass auditado.
- [x] T016 [P] Criar `app/Casts/BrickMoneyCast.php` que converte `BIGINT` (centavos) ↔ `Brick\Money\Money` (BRL), com unit tests em `tests/Unit/Money/BrickMoneyCastTest.php`.
- [x] T017 [P] Criar migration `2026_05_15_101800_create_platform_limits_table.php` (`key`, `value`, `description`, `updated_by_user_id`) + model `app/Models/PlatformLimit.php` com helpers estáticos `PlatformLimit::get($key)` e `set($key, $value)`.
- [x] T018 [P] Criar `database/seeders/PlatformLimitSeeder.php` com defaults: `withdrawal_min_cents=5000`, `withdrawal_cooldown_hours=24`, `max_installments=24`, `custom_categories_cap=30`, `gestor_signup_mode='manual'`, `split_super_admin_default_pct=30`, `split_gestor_default_pct=60`, `split_affiliate_default_pct=10`, `cao_de_guarda_threshold_pct=80`, `webhook_invalid_signature_alert_threshold=10`, `heatmap_quente_max_days=3`, `heatmap_frio_min_days=7`.
- [x] T019 [P] Criar `database/seeders/RolesAndPermissionsSeeder.php` (spatie/permission) com roles `super_admin`, `gestor`, `affiliate`, `end_user` e permissions (`issue_coupon`, `view_monetary`, `settle_withdrawal`, `request_withdrawal`, `manage_platform_limits`, `manage_gestor_block`, `request_deletion`, …).
- [x] T020 [P] Criar `database/seeders/MatrizTeamSeeder.php` que cria User SuperAdmin (`super@local`) + Team Matriz (`is_matriz=true`), e atribui role `super_admin` via spatie. Atualizar `DatabaseSeeder` para chamar Matriz, PlatformLimit, RolesAndPermissions.
- [x] T021 Criar `app/Actions/Audit/RecordAuditEntry.php` invólucro do spatie/activitylog que aceita `event_name`, `subject`, `causer`, `properties` (incluindo `correlation_id`), e força `causer_id` + `team_id` em todas as entradas.
- [x] T022 [P] Criar `tests/Feature/Audit/RecordAuditEntryTest.php` validando: (a) cria activity log com propriedades corretas, (b) é append-only (não permite update via API pública), (c) carrega `correlation_id`.
- [x] T023 Criar middleware `app/Http/Middleware/EnsureTeamSwitch.php` que verifica `auth()->user()->current_team_id` não nulo; redireciona para selector se o user pertence a múltiplos teams. Registrar em `bootstrap/app.php`.
- [x] T024 [P] Criar `app/Providers/FilamentSuperAdminPanelProvider.php` apontando para `/super`, com auth guard `web` + middleware `EnsureSuperAdmin`. Registrar em `bootstrap/providers.php`. Implementação mínima (panel vazio); recursos virão por US.
- [x] T025 [P] Criar `app/Providers/FilamentGestorPanelProvider.php` apontando para `/gestor`, com auth + middleware `EnsureGestorRole` + `RejectBlockedGestor`. Panel mínimo.
- [x] T026 [P] Criar middleware `app/Http/Middleware/EnsureSuperAdmin.php` (verifica `is_super_admin`) e `app/Http/Middleware/EnsureGestorRole.php` (verifica role `gestor` via spatie) e `app/Http/Middleware/RejectBlockedGestor.php` (verifica `team.is_blocked` do owner). Registrar em `bootstrap/app.php`.
- [x] T027 [P] Criar manifest renderer `app/Services/Pwa/ManifestRenderer.php` + controller `app/Http/Controllers/PwaManifestController.php` em route `GET /manifest.webmanifest` que injeta branding do `currentTeam`. Service worker em `resources/views/pwa/service-worker.blade.php` registrado por `resources/js/pwa.js`.
- [x] T028 [P] Criar test trait `tests/Support/MultiTenantTestCase.php` com helpers `actingAsUserOfTeam($team)`, `assertCannotAccessOtherTeam($model)`, `freshTeamWithUser()` para usar em todos os testes cross-tenant.

**Checkpoint Foundational**: Migrations rodam (`php artisan migrate:fresh --seed`), seeders criam SuperAdmin + Matriz + roles + limits, painéis Filament respondem em `/super` e `/gestor` mesmo vazios, audit log opera. **A partir daqui, US1..US9 podem prosseguir em paralelo (se houver capacidade).**

---

## Phase 3: User Story 1 — Onboarding Multi-Tenant via Tags (Priority: P1) 🎯 MVP

**Goal**: Tag de URL determina se novo usuário vai para Gestor (tenant), Afiliado (attribution + Matriz) ou Matriz (fallback). Login social Google/Apple.

**Independent Test**: três URLs distintas (`/signup/{gestor_tag}`, `/signup/{afiliado_tag}`, `/signup` sem tag); cada cadastro produz binding correto (3 testes).

### Tests for User Story 1 ⚠️ (escrever antes da implementação)

- [x] T029 [P] [US1] Feature test `tests/Feature/Onboarding/GestorTagBindsUserToTenantTest.php` cobrindo Acceptance #1 da US1.
- [ ] T030 [P] [US1] Feature test `tests/Feature/Onboarding/AffiliateTagRecordsReferrerAndAttachesMatrizTest.php` (US1 #2).
- [x] T031 [P] [US1] Feature test `tests/Feature/Onboarding/NoTagBindsUserToMatrizTest.php` (US1 #3).
- [x] T032 [P] [US1] Feature test `tests/Feature/Onboarding/InvalidOrExpiredTagFallsBackToMatrizTest.php` (US1 #4).
- [x] T033 [P] [US1] Feature test `tests/Feature/Onboarding/BlockedGestorTagFallsBackToMatrizTest.php` (edge case "Tag for a blocked Gestor").
- [ ] T034 [P] [US1] Feature test `tests/Feature/Onboarding/SocialLoginGoogleTest.php` mockando Socialite (provider Google) — usuário novo + binding por cookie da tag.
- [ ] T035 [P] [US1] Feature test `tests/Feature/Onboarding/SocialLoginAppleTest.php` analogamente para Apple via `socialiteproviders/apple`.

### Implementation for User Story 1

- [x] T036 [US1] Criar migration `2026_05_15_100000_create_campaign_tags_table.php` conforme [data-model.md §3](./data-model.md) + model `app/Models/CampaignTag.php` (`BelongsToCurrentTeam` aplicado seletivamente: SuperAdmin pode ver Matriz tags global) + factory.
- [x] T037 [P] [US1] Criar `app/Actions/TenantBinding/ResolveSignupTag.php` que: lê código da URL, busca CampaignTag, valida não-expirada e Gestor não-bloqueado, retorna `('team_id', 'affiliate_referrer_id')`. Fallback Matriz silencioso.
- [ ] T038 [US1] Criar controller `app/Http/Controllers/SignupTagController.php` em `GET /signup/{code?}` que salva o resultado de `ResolveSignupTag` em cookie de sessão `signup_tag` e renderiza a view de cadastro existente (Jetstream).
- [ ] T039 [US1] Estender `app/Actions/Fortify/CreateNewUser.php` (já existe) para ler o cookie `signup_tag`, criar User, atribuir ao Team resolvido (via `Team::find()->users()->attach()` + `forceSwitchTeam()`), gravar `affiliate_referrer_id` quando aplicável, e gravar AuditLog `user_signup_tag_resolved`.
- [ ] T040 [P] [US1] Criar `config/services.php` entries para `google` e `apple` (client id/secret/redirect) + registrar `SocialiteProviders\Apple\AppleExtendSocialite` no `app/Providers/AppServiceProvider.php::boot()`.
- [ ] T041 [P] [US1] Criar controller `app/Http/Controllers/SocialLoginController.php` com métodos `redirect($provider)` e `callback($provider)` honrando o cookie `signup_tag` para o binding. Rotas: `GET /oauth/{provider}/redirect`, `GET /oauth/{provider}/callback`.
- [ ] T042 [P] [US1] Atualizar views Blade da Jetstream `resources/views/auth/login.blade.php` e `register.blade.php` para mostrar botões "Continuar com Google" / "Continuar com Apple". Usar Pennant flag `social-login` (configurar em `app/Pennant/features.php`) para gating gradual.
- [ ] T043 [US1] Criar `app/Filament/SuperAdmin/Resources/CampaignTagResource.php` (CRUD para SuperAdmin) e `app/Filament/Gestor/Resources/CampaignTagResource.php` (Gestor só vê suas próprias tags). Inclui actions "Copiar link" e "Compartilhar".
- [x] T044 [US1] Criar policy `app/Policies/CampaignTagPolicy.php` cobrindo: Gestor cria/edita só tags do seu team; SuperAdmin cria/edita global; Afiliado pode emitir tags ligadas ao próprio `user_id` (capability check via spatie/permission `issue_coupon`/`issue_tag`).

**Checkpoint US1**: Usuário cria conta via tag de Gestor, Afiliado ou sem tag; bindings corretos no DB; login social funciona. Painéis Filament listam CampaignTags conforme papel. Testes T029-T035 todos verdes. **Pode demonstrar em isolation.**

---

## Phase 4: User Story 2 — Núcleo Financeiro do Usuário Final (Priority: P1) 🎯 MVP

**Goal**: Usuário cria metas + reserva de emergência, registra transações, edita retroativamente com recálculo de meses subsequentes, vê "Posso Comprar?", "Wrapped" mensal, troféus, recebe alertas "Cão de Guarda".

**Independent Test**: criar 2 metas, lançar transações em 3 meses, editar uma de M-2; verificar `monthly_closes` re-gerado e saldo atual correto.

### Tests for User Story 2 ⚠️

- [ ] T045 [P] [US2] Feature test `tests/Feature/Onboarding/FirstGoalWizardTest.php` cobrindo US2 #1 (onboarding deixa pelo menos 1 goal + reserva).
- [ ] T046 [P] [US2] Feature test `tests/Feature/Financial/RetroactiveEditRecalculatesMonthsTest.php` (US2 #2) — verifica recálculo em cascata.
- [ ] T047 [P] [US2] Feature test `tests/Feature/Financial/ParcelamentoEditPromptsScopeChoiceTest.php` (US2 #3 + EC concurrent parcelamento).
- [ ] T048 [P] [US2] Feature test `tests/Feature/Financial/MonthlyCarryoverIsNonNegativeTest.php` (US2 #4 + edge "Negative monthly carryover").
- [ ] T049 [P] [US2] Feature test `tests/Feature/Financial/PossoComprarSimulatorTest.php` (FR-013).
- [ ] T050 [P] [US2] Feature test `tests/Feature/Financial/WrappedSummaryGeneratedAtMonthCloseTest.php` (FR-011).
- [ ] T051 [P] [US2] Feature test `tests/Feature/Engagement/TrophyAwardedOnFirstGoalTest.php` (FR-012).
- [ ] T052 [P] [US2] Feature test `tests/Feature/Engagement/CaoDeGuardaAlertFiresAtThresholdTest.php` (FR-045).
- [ ] T053 [P] [US2] Feature test `tests/Feature/Financial/PasswordResetSelfServiceTest.php` (FR-014; já coberto por Fortify — apenas confirmar funcionamento).
- [ ] T054 [P] [US2] Feature test `tests/Feature/MultiTenant/UsuarioFinalCannotReadOtherTenantTransactionsTest.php` (cross-tenant denial obrigatório — Constitution I).
- [ ] T055 [P] [US2] Feature test `tests/Feature/Financial/SupportRequestRoutesToOwningGestorWhatsappTest.php` (FR-015).

### Implementation for User Story 2

- [ ] T056 [P] [US2] Migrations + models + factories — em paralelo (arquivos distintos):
  - `2026_05_15_100200_create_goals_table.php` → `app/Models/Goal.php`
  - `2026_05_15_100300_create_emergency_reserves_table.php` → `app/Models/EmergencyReserve.php`
  - `2026_05_15_100400_create_parcelamento_groups_table.php` → `app/Models/ParcelamentoGroup.php`
  - `2026_05_15_100500_create_transactions_table.php` → `app/Models/Transaction.php`
  - `2026_05_15_100600_create_monthly_closes_table.php` → `app/Models/MonthlyClose.php`
  - `2026_05_15_100700_create_trophies_table.php` → `app/Models/Trophy.php`
  - `2026_05_15_100800_create_engagement_events_table.php` → `app/Models/EngagementEvent.php`
  - Categories: `2026_05_15_100050_create_categories_table.php` → `app/Models/Category.php`
  - Aplicar trait `BelongsToCurrentTeam` em todos. Money casts via `BrickMoneyCast`.
- [ ] T057 [P] [US2] Policies em paralelo (arquivos distintos): `GoalPolicy`, `EmergencyReservePolicy`, `TransactionPolicy`, `ParcelamentoGroupPolicy`, `CategoryPolicy`. Cada policy retorna `false` em cross-tenant; valida `team_id == auth user current_team_id`.
- [ ] T058 [US2] Criar `app/Actions/Onboarding/CompleteFirstGoalWizard.php` que cria primeira `Goal` + `EmergencyReserve` em transação, aplica `PlatformLimit('custom_categories_cap')`, dispara evento `GoalCreated`.
- [ ] T059 [US2] Criar Livewire component `app/Livewire/Onboarding/FirstGoalWizard.php` + view Blade — wizard de 3 passos (perfil/pronouns, goal, reserva), com Pennant flag `onboarding-v2` para futuras variações A/B.
- [ ] T060 [P] [US2] Criar Livewire components em paralelo: `app/Livewire/Goals/Manager.php`, `app/Livewire/Transactions/Editor.php` (com modal escolha "esta parcela / esta + futuras"), `app/Livewire/Simulator/PossoComprar.php`. Views Blade correspondentes.
- [ ] T061 [US2] Criar observer `app/Observers/TransactionObserver.php` registrado no `AppServiceProvider`; dispara evento `App\Events\TransactionMutated` no afterSave/afterDelete.
- [ ] T062 [US2] Criar listener `app/Listeners/RecalculateMonthlyClosesListener.php` (`ShouldQueue`, fila `recalcs`) que para `TransactionMutated` recomputa MonthlyClose dos meses `>= occurred_at` do user em loop idempotente. Garante carry-over não-negativo (FR-010).
- [ ] T063 [P] [US2] Criar `app/Actions/Financial/RecalculateMonthlyClose.php` (action pura, testável em unit) usada pelo listener acima.
- [ ] T064 [P] [US2] Criar job `app/Jobs/GenerateWrappedJob.php` (`ShouldQueue`, fila `engagement`) — executa por user no fechamento do mês; popula `goals_progress_snapshot`, `wrapped_generated_at`. Disparado pelo scheduler em `routes/console.php` (`Schedule::job(GenerateWrappedJob::class)->monthlyOn(1, '08:00')`).
- [ ] T065 [P] [US2] Criar Livewire component `app/Livewire/Wrapped/MonthClose.php` que mostra o Wrapped do mês fechado (cards estilizados Spotify-Wrapped, Tailwind 4 + animação CSS).
- [ ] T066 [P] [US2] Criar `app/Actions/Engagement/AwardTrophy.php` que dado `User` + `slug` cria `Trophy` (unique por user+slug) e dispara `TrophyAwarded` event. Catálogo inicial de slugs: `first_goal`, `30_day_streak`, `first_emergency_reserve`, `wrapped_first_month`.
- [ ] T067 [P] [US2] Criar listener `app/Listeners/AwardFirstGoalTrophyListener.php` ouvindo `GoalCreated`; aciona `AwardTrophy::run($user, 'first_goal')`.
- [ ] T068 [US2] Criar job `app/Jobs/CaoDeGuardaAlertJob.php` (`ShouldQueue`, fila `notifications`) — executa diariamente; para cada user calcula percentual de progresso do mês corrente em cada categoria; dispara `BudgetThresholdCrossed` quando `>= PlatformLimit('cao_de_guarda_threshold_pct')`. Notificação via banco + (futuro: WhatsApp).
- [ ] T069 [P] [US2] Criar `app/Services/Engagement/SupportLinkBuilder.php` que monta WhatsApp deep-link `https://wa.me/{phone}?text=...` lendo `team.support_whatsapp` do owning Gestor (ou suporte Matriz para users em Matriz). Componente Blade `<x-support-button/>`.
- [ ] T070 [US2] Criar Livewire component `app/Livewire/Account/Profile.php` que estende perfil Jetstream com `pronouns`, `preferred_name`. Pequenos campos via Form Request `UpdateProfileExtras`.

**Checkpoint US2**: Usuário Final cria conta, completa onboarding, registra/edita transações com recálculo correto, vê Wrapped no fechamento, recebe alertas, ganha troféus. Tests T045-T055 verdes. **MVP ainda mais consistente.**

---

## Phase 5: User Story 3 — Painel Privacidade-Híbrida do Gestor (Priority: P1) 🎯 MVP

**Goal**: Gestor vê só engajamento por padrão; pedido de acesso monetário precisa de aprovação do Usuário Final; aprovação revogável; tudo auditado.

**Independent Test**: Gestor abre perfil do user em sua wallet → só engajamento visível. Pede acesso monetário → user vê pedido → aprova → Gestor agora vê valores. User revoga → Gestor perde visibilidade no próximo refresh.

### Tests for User Story 3 ⚠️

- [ ] T071 [P] [US3] Feature test `tests/Feature/Privacy/GestorViewDefaultsToEngagementOnlyTest.php` (US3 #1, FR-016).
- [ ] T072 [P] [US3] Feature test `tests/Feature/Privacy/MonetaryAccessRequestPendingMasksDataTest.php` (US3 #2, FR-017).
- [ ] T073 [P] [US3] Feature test `tests/Feature/Privacy/MonetaryAccessGrantedRevealsAmountsAndAuditsTest.php` (US3 #3, FR-019).
- [ ] T074 [P] [US3] Feature test `tests/Feature/Privacy/MonetaryAccessRevokedHidesAmountsTest.php` (US3 #4, FR-018).
- [ ] T075 [P] [US3] Feature test `tests/Feature/Privacy/AuditLogVisibleToSuperAdminTest.php` (FR-019).
- [ ] T076 [P] [US3] Feature test `tests/Feature/Engagement/BotaoDeElogioWorksWithoutMonetaryAccessTest.php` (FR-020).
- [ ] T077 [P] [US3] Feature test `tests/Feature/MultiTenant/GestorCannotRequestAccessToOtherTenantUserTest.php` (cross-tenant denial — Constitution I).

### Implementation for User Story 3

- [ ] T078 [US3] Migration `2026_05_15_100900_create_monetary_access_grants_table.php` + model `app/Models/MonetaryAccessGrant.php` com state machine (pending/granted/rejected/revoked), trait `BelongsToCurrentTeam`, factory.
- [ ] T079 [US3] Policy `app/Policies/MonetaryAccessPolicy.php` cobrindo: only Gestor of the Team can `create` (request); only subject User can `decide` ou `revoke`; SuperAdmin sempre pode ver via `view_audit`.
- [ ] T080 [US3] Action `app/Actions/Gestor/RequestMonetaryAccess.php` que cria grant pending, dispara `MonetaryAccessRequested`, grava audit, notifica usuário.
- [ ] T081 [P] [US3] Action `app/Actions/UsuarioFinal/DecideMonetaryAccess.php` (grant/reject) + `app/Actions/UsuarioFinal/RevokeMonetaryAccess.php`. Cada uma dispara o evento correspondente e grava audit.
- [ ] T082 [US3] Livewire component `app/Livewire/MonetaryAccessApproval.php` (botões "Aprovar" / "Recusar" / "Revogar") + Blade view com call-to-action proeminente no dashboard do user.
- [ ] T083 [P] [US3] Filament `app/Filament/Gestor/Resources/UserResource.php` com infolist customizada que mascara colunas monetárias por padrão; tabela mostra: nome, % goal, último acesso, contagem de troféus, heatmap quente/frio. Coluna monetária só renderiza se `MonetaryAccessGrant::active($gestor, $user)`.
- [ ] T084 [US3] Filament `app/Filament/Gestor/Pages/RequestMonetaryAccess.php` — botão na UserResource page que chama `RequestMonetaryAccess` action.
- [ ] T085 [P] [US3] Filament `app/Filament/Gestor/Actions/SendPraiseAction.php` ("Botão de Elogio") que envia notificação ao user; gated por listener `GoalAchieved` (Gestor pode mandar quando user atingiu meta).
- [ ] T086 [P] [US3] Filament `app/Filament/SuperAdmin/Resources/AuditLogResource.php` lendo `activity_log`; filtros por `event`, `causer`, `subject_team`. Read-only.

**Checkpoint US3**: Gestor opera com privacidade-default; usuário tem controle; SuperAdmin tem visibilidade auditiva. Tests T071-T077 verdes. **MVP P1 completo.**

---

## Phase 6: User Story 4 — Checkout Asaas + Cupons (Priority: P2)

**Goal**: Usuário paga assinatura via Asaas (PIX/cartão); cupons aplicados antes do gateway; webhook trata confirmação, refund, chargeback de forma idempotente e assinada.

**Independent Test**: 3 checkouts: sem cupom, com cupom percentual, com cupom inválido; webhook PAID simulado dispara split (Phase 7 valida).

### Tests for User Story 4 ⚠️

- [ ] T087 [P] [US4] Feature test `tests/Feature/Checkout/CouponDiscountAppliedBeforeGatewayTest.php` (US4 #1, FR-023).
- [ ] T088 [P] [US4] Feature test `tests/Feature/Checkout/PercentageCouponShowsDiscountedTotalTest.php` (US4 #2).
- [ ] T089 [P] [US4] Feature test `tests/Feature/Checkout/FixedCouponDoesNotProduceNegativeChargeTest.php` (US4 #3, FR-024).
- [ ] T090 [P] [US4] Feature test `tests/Feature/Checkout/InvalidCouponRejectedFullPriceProceedsTest.php` (US4 #4).
- [ ] T091 [P] [US4] Feature test `tests/Feature/Webhook/Asaas/ValidSignatureProcessesPaymentTest.php` (FR-056, [contracts/asaas-webhook.md](./contracts/asaas-webhook.md)).
- [ ] T092 [P] [US4] Feature test `tests/Feature/Webhook/Asaas/InvalidSignatureLogsAndReturns200Test.php` (EC06).
- [ ] T093 [P] [US4] Feature test `tests/Feature/Webhook/Asaas/DuplicateEventIsIdempotentTest.php` (FR-057, EC07).
- [ ] T094 [P] [US4] Feature test `tests/Feature/Webhook/Asaas/OutOfOrderRefundBeforeConfirmedTest.php` (FR-058, EC08).
- [ ] T095 [P] [US4] Feature test `tests/Feature/Webhook/Asaas/UnknownEventTypeIsLoggedAndIgnoredTest.php`.

### Implementation for User Story 4

- [ ] T096 [P] [US4] Migrations + models + factories em paralelo:
  - `2026_05_15_101000_create_subscriptions_table.php` → `app/Models/Subscription.php`
  - `2026_05_15_101100_create_coupons_table.php` → `app/Models/Coupon.php` (com método `hasCustomSplit()`)
  - `2026_05_15_101200_create_payments_table.php` → `app/Models/Payment.php`
  - `2026_05_15_102000_create_webhook_events_table.php` → `app/Models/WebhookEvent.php` (unique index em `(gateway, gateway_event_id)`).
  - Aplicar `BelongsToCurrentTeam` quando apropriado; Payment é tenant-bound.
- [ ] T097 [P] [US4] Policies `CouponPolicy`, `SubscriptionPolicy`, `PaymentPolicy` cobrindo papel + scope. Afiliado pode criar Coupon ligado a si mesmo via capability `issue_coupon`.
- [ ] T098 [US4] Service `app/Services/Payments/AsaasClient.php` usando `Http::baseUrl(config('asaas.base_url'))->withToken(config('asaas.api_key'))`; métodos `createCharge($payload)`, `getPayment($id)`, `refund($id)`. Retry + timeout.
- [ ] T099 [US4] Service `app/Services/Payments/AsaasWebhookVerifier.php` com método `verify(Request $request): bool` usando `hash_equals(config('asaas.webhook_secret'), $request->header('asaas-access-token'))`.
- [ ] T100 [US4] Controller `app/Http/Controllers/AsaasWebhookController.php` em rota `POST /webhook/asaas` (sem CSRF, sem auth): valida payload via Form Request, insere em `webhook_events` com `INSERT ... ON CONFLICT DO NOTHING`, dispara `ProcessAsaasWebhookJob` se nova, retorna 200 sempre. Excluir CSRF em `bootstrap/app.php`.
- [ ] T101 [P] [US4] Form Request `app/Http/Requests/AsaasWebhookPayloadRequest.php` com regras do [contracts/asaas-webhook.md §5](./contracts/asaas-webhook.md).
- [ ] T102 [US4] Job `app/Jobs/ProcessAsaasWebhookJob.php` (`ShouldQueue`, fila `webhooks`, `tries=3`) que carrega `webhook_events` row, aplica transição idempotente em `Payment`, dispara `PaymentConfirmed` / `PaymentRefunded` / `PaymentChargeback`, marca `processed_at`. Tolerância out-of-order (estado canônico). Audit log a cada passo.
- [ ] T103 [P] [US4] Livewire component `app/Livewire/Checkout/SubscriptionCheckout.php` — formulário com plano, código cupom, método (PIX/cartão); ação `submit` chama `AsaasClient::createCharge` e redireciona para tela de status.
- [ ] T104 [P] [US4] Action `app/Actions/Checkout/ApplyCoupon.php` que valida código, validade, usage_cap, calcula desconto, aplica `floor_cents`, retorna `($discount_cents, $final_cents)`.
- [ ] T105 [P] [US4] Filament `app/Filament/SuperAdmin/Resources/CouponResource.php` (CRUD global) e `app/Filament/Gestor/Resources/CouponResource.php` (Gestor/Afiliado só vê próprios cupons).
- [ ] T106 [US4] Listener `app/Listeners/Webhook/AlertSuperAdminOnExcessiveInvalidSignaturesListener.php` que conta `webhook_events.signature_valid=false` na última hora; se exceder `PlatformLimit('webhook_invalid_signature_alert_threshold')` (default 10/hora), envia notificação Filament para SuperAdmin (EC06).

**Checkpoint US4**: Checkout via Asaas funciona; webhooks idempotentes + assinados + out-of-order tolerantes. Tests T087-T095 verdes. **Pronto para US5 fazer o split.**

---

## Phase 7: User Story 5 — Split de Comissão + Carteira com Hold de 7 Dias (Priority: P2)

**Goal**: Pagamento confirmado dispara split (precedência Q1: cupom > gestor_default > global); entries entram em wallet como pendente; cron promove para disponível no 8º dia; refund zera pendente.

**Independent Test**: pagamento R$100 com split 70/20/10 → 3 wallets com pendente; avançar `Carbon::setTestNow(+8d)` → entries disponíveis.

### Tests for User Story 5 ⚠️

- [ ] T107 [P] [US5] Unit test `tests/Unit/Payments/SplitResolutionTest.php` cobrindo todos os 9 casos C1-C9 de [contracts/payment-split-resolution.md](./contracts/payment-split-resolution.md).
- [ ] T108 [P] [US5] Feature test `tests/Feature/Wallet/SplitOnConfirmedPaymentCreatesPendingEntriesTest.php` (US5 #1).
- [ ] T109 [P] [US5] Feature test `tests/Feature/Wallet/PendingEntryCannotBeWithdrawnTest.php` (US5 #2, FR-029).
- [ ] T110 [P] [US5] Feature test `tests/Feature/Wallet/PendingPromotedToAvailableOnDay8Test.php` (US5 #3, FR-027).
- [ ] T111 [P] [US5] Feature test `tests/Feature/Wallet/RefundDuringHoldZerosPendingTest.php` (US5 #4, FR-028, EC01).
- [ ] T112 [P] [US5] Unit test `tests/Unit/Money/SplitRoundingTest.php` (C8/C9: largest-remainder allocation com `brick/money`).
- [ ] T113 [P] [US5] Feature test `tests/Feature/Wallet/SumOfSplitsEqualsGrossAmountTest.php` (invariante 1 de data-model).
- [ ] T114 [P] [US5] Feature test `tests/Feature/MultiTenant/WalletEntryNeverVisibleToOtherTenantTest.php` (cross-tenant).

### Implementation for User Story 5

- [ ] T115 [P] [US5] Migrations + models em paralelo:
  - `2026_05_15_101300_create_payment_splits_table.php` → `app/Models/PaymentSplit.php`
  - `2026_05_15_101400_create_wallets_table.php` → `app/Models/Wallet.php` (com método `balances()` derivado)
  - `2026_05_15_101500_create_wallet_entries_table.php` → `app/Models/WalletEntry.php` (append-only, sem `updated_at`)
- [ ] T116 [P] [US5] Policies `WalletPolicy`, `PaymentSplitPolicy`, `WalletEntryPolicy`.
- [ ] T117 [US5] Action `app/Actions/Payments/ResolveSplit.php` implementando exatamente o pseudo-código de [contracts/payment-split-resolution.md](./contracts/payment-split-resolution.md) usando `brick/money` allocate. **Depende de T201** (colunas `default_split_*_pct` no `teams`) — o nível 2 de precedência lê dessas colunas no Team do Gestor de origem.
- [ ] T118 [US5] Action `app/Actions/Payments/CreatePendingWalletEntries.php` que para cada PaymentSplit cria `WalletEntry direction='credit' status='pending' pending_until=confirmed_at+7d`.
- [ ] T119 [P] [US5] Event `app/Events/PaymentConfirmed` + Listener `app/Listeners/Payments/ResolveSplitListener.php` (síncrono, dentro da mesma transação do webhook job).
- [ ] T120 [P] [US5] Listener `app/Listeners/Payments/CreatePendingWalletEntriesListener.php` (também síncrono).
- [ ] T121 [P] [US5] Job `app/Jobs/PromoteWalletEntriesJob.php` que faz `WalletEntry::where('status','pending')->where('pending_until','<=',now())->each->promote()`. Idempotente. Loga contagem.
- [ ] T122 [US5] Action `app/Actions/Wallet/PromotePendingToAvailable.php` (chamada por job e disponível para reconciliação manual) que dentro de transação faz update + grava AuditLog `wallet_entry_promoted`.
- [ ] T123 [US5] Action `app/Actions/Wallet/ZeroOutOnRefund.php` que para `payment_id` zera todas as `wallet_entries` pendentes vinculadas + grava audit. Listener `app/Listeners/Payments/ZeroOutWalletEntriesListener.php`.
- [ ] T124 [US5] Registrar no scheduler em `routes/console.php`: `Schedule::job(PromoteWalletEntriesJob::class)->hourlyAt(7)` (configurável).

**Checkpoint US5**: Split + hold operacionais; SC-001 e SC-002 sustentáveis. Tests T107-T114 verdes.

---

## Phase 8: User Story 6 — Saque Manual + Liquidação SuperAdmin (Priority: P2)

**Goal**: Gestor/Afiliado cadastra PIX, solicita saque (mínimo R$50, cooldown 24h); SuperAdmin liquida externamente e marca "Confirmar Pagamento"; ledger atualizado.

**Independent Test**: Gestor com R$200 disponível solicita R$150 → ticket "Aguardando Pagamento da Matriz"; SuperAdmin liquida → status "Concluído", recipient notificado.

### Tests for User Story 6 ⚠️

- [ ] T125 [P] [US6] Feature test `tests/Feature/Withdrawal/HappyPathRequestThenSettleTest.php` (US6 #1, #2).
- [ ] T126 [P] [US6] Feature test `tests/Feature/Withdrawal/RejectsBelowMinimumTest.php` (US6 + EC04 + FR-054).
- [ ] T127 [P] [US6] Feature test `tests/Feature/Withdrawal/RejectsWithinCooldownTest.php` (FR-055 + EC05).
- [ ] T128 [P] [US6] Feature test `tests/Feature/Withdrawal/RejectsWithoutBankAccountTest.php` (US6 #3 + EC02 + FR-032).
- [ ] T129 [P] [US6] Feature test `tests/Feature/Withdrawal/RejectsAboveAvailableTest.php` (US6 #4 + FR-033).
- [ ] T130 [P] [US6] Feature test `tests/Feature/Withdrawal/RejectsWithoutTwoFactorTest.php` (FR-005).
- [ ] T131 [P] [US6] Feature test `tests/Feature/Withdrawal/SuperAdminCanRejectAndRestoresBalanceTest.php`.
- [ ] T132 [P] [US6] Feature test `tests/Feature/Withdrawal/RequesterCanCancelWithinOneHourTest.php`.
- [ ] T133 [P] [US6] Feature test `tests/Feature/Withdrawal/RequesterCannotCancelAfterOneHourTest.php`.
- [ ] T134 [P] [US6] Feature test `tests/Feature/Withdrawal/ConcurrentRequestsLoseToCooldownTest.php` (concorrência + lock).
- [ ] T135 [P] [US6] Feature test `tests/Feature/MultiTenant/CrossTenantSettlementDeniedTest.php` (Constitution I).

### Implementation for User Story 6

- [ ] T136 [P] [US6] Migrations + models:
  - `2026_05_15_101600_create_withdrawals_table.php` → `app/Models/Withdrawal.php` (state machine via enum cast)
  - `2026_05_15_101700_create_bank_accounts_table.php` → `app/Models/BankAccount.php` (cast `pix_key`, `holder_document` como `encrypted`)
- [ ] T137 [P] [US6] Policy `app/Policies/WithdrawalPolicy.php` + `app/Policies/BankAccountPolicy.php`.
- [ ] T138 [US6] Action `app/Actions/Withdrawals/RequestWithdrawal.php` implementando todas as pré-condições de [contracts/withdrawal-lifecycle.md §criação](./contracts/withdrawal-lifecycle.md): PIX cadastrado, saldo, mínimo, cooldown, 2FA. Dentro de transação com `SELECT FOR UPDATE` na Wallet. Cria `WalletEntry debit`. Dispara `WithdrawalRequested`.
- [ ] T139 [US6] Action `app/Actions/Withdrawals/SettleWithdrawal.php` — só SuperAdmin com 2FA; transiciona para `settled`, marca `wallet_entries` linkadas como `withdrawn`, dispara `WithdrawalSettled`.
- [ ] T140 [P] [US6] Action `app/Actions/Withdrawals/RejectWithdrawal.php` — transiciona para `rejected`, cria entry credit compensatória, dispara `WithdrawalRejected`.
- [ ] T141 [P] [US6] Action `app/Actions/Withdrawals/CancelWithdrawal.php` — só requester, janela 1h, igual a Reject mas marca `canceled`.
- [ ] T142 [P] [US6] Livewire `app/Livewire/Wallet/PortalGestor.php` e `app/Livewire/Wallet/PortalAfiliado.php` mostrando Saldo Pendente / Disponível, próximas datas de promoção, histórico do ledger.
- [ ] T143 [P] [US6] Livewire `app/Livewire/Withdrawal/Request.php` — formulário com modal "cadastre PIX primeiro" (EC02) e validações inline.
- [ ] T144 [P] [US6] Livewire `app/Livewire/BankAccount/Form.php` para CRUD de `BankAccount`.
- [ ] T145 [US6] Filament `app/Filament/SuperAdmin/Resources/WithdrawalResource.php` com actions `Confirmar Pagamento` (calls `SettleWithdrawal`) e `Rejeitar` (calls `RejectWithdrawal` com modal de motivo).
- [ ] T146 [P] [US6] Listener `app/Listeners/Withdrawal/NotifyRecipientListener.php` para `WithdrawalSettled` / `WithdrawalRejected` / `WithdrawalRequested` → notificações in-app + (futuro) email.
- [ ] T147 [P] [US6] Dashboard widget `app/Filament/SuperAdmin/Widgets/WithdrawalSlaWidget.php` mostrando tickets > 1 dia útil em vermelho (suporte a SC-008).

**Checkpoint US6**: Fluxo financeiro fechado ponta-a-ponta. Tests T125-T135 verdes. **Bloco P2 completo.**

---

## Phase 9: User Story 7 — Relatórios PDF com Toggle SuperAdmin (Priority: P3)

**Goal**: Extrato mensal de Usuário Final e extrato de carteira do Gestor exportáveis em PDF, gated por toggle SuperAdmin.

**Independent Test**: SuperAdmin desliga toggle → botões somem; liga → PDFs baixáveis com conteúdo formatado.

### Tests for User Story 7 ⚠️

- [ ] T148 [P] [US7] Feature test `tests/Feature/Reports/Pdf/UsuarioFinalMonthlyStatementWhenEnabledTest.php` (US7 #1).
- [ ] T149 [P] [US7] Feature test `tests/Feature/Reports/Pdf/GestorWalletStatementWhenEnabledTest.php` (US7 #2).
- [ ] T150 [P] [US7] Feature test `tests/Feature/Reports/Pdf/EmptyMonthShowsFriendlyEmptyStateTest.php` (US7 #3 + EC03 + FR-037).
- [ ] T151 [P] [US7] Feature test `tests/Feature/Reports/Pdf/ExportUnavailableWhenToggleOffTest.php` (US7 #4).
- [ ] T152 [P] [US7] Feature test `tests/Feature/Reports/Pdf/SuperAdminCanAlwaysExportGlobalReportsTest.php` (FR-038).

### Implementation for User Story 7

- [ ] T153 [P] [US7] Pennant features em `app/Pennant/features.php`: `pdf-export-usuario-final`, `pdf-export-gestor`. Filament toggle em `app/Filament/SuperAdmin/Pages/FeatureToggles.php`.
- [ ] T154 [P] [US7] Service `app/Services/Pdf/StatementRenderer.php` usando `Spatie\LaravelPdf\Facades\Pdf`. Métodos `usuarioFinalMonth($user, $month)` e `gestorWallet($gestor, $range)`.
- [ ] T155 [P] [US7] Templates Blade em `resources/views/pdf/`:
  - `usuario-final-statement.blade.php` (Tailwind 4 + CSS vars do tenant).
  - `gestor-wallet-statement.blade.php`.
  - `_empty-state.blade.php` partial para meses vazios.
- [ ] T156 [P] [US7] Job `app/Jobs/GeneratePdfReportJob.php` (`ShouldQueue`, fila `reports`) para geração assíncrona quando o user é grande; download via signed URL temporária.
- [ ] T157 [US7] Controller `app/Http/Controllers/StatementDownloadController.php` em rotas `GET /statements/usuario-final/{user}/{month}.pdf` (autenticada, gated por Pennant + policy) e `GET /statements/gestor/{team}/{from}-{to}.pdf` (Gestor only).
- [ ] T158 [P] [US7] Livewire `app/Livewire/Statements/DownloadButton.php` (mostra botão só quando Pennant ativo) consumido pelo dashboard do user e do Gestor.

**Checkpoint US7**: PDFs estilizados; toggle global respeitado. Tests T148-T152 verdes.

---

## Phase 10: User Story 8 — Proteção a Inadimplência (Migração Silenciosa para Matriz) (Priority: P3)

**Goal**: SuperAdmin bloqueia Gestor → users do tenant viram users da Matriz invisivelmente; reativação não re-binda automaticamente.

**Independent Test**: Gestor com 3 users → bloquear → cada user faz login sem perceber, vê goals/transações intactos, suporte aponta para Matriz.

### Tests for User Story 8 ⚠️

- [ ] T159 [P] [US8] Feature test `tests/Feature/Admin/BlockGestorMigratesUsersToMatrizSilentlyTest.php` (US8 #1, FR-039).
- [ ] T160 [P] [US8] Feature test `tests/Feature/Admin/ReactivationDoesNotAutoRebindTest.php` (US8 #2, FR-040).
- [ ] T161 [P] [US8] Feature test `tests/Feature/Admin/BlockedGestorCannotLoginTest.php` (US8 #3).
- [ ] T162 [P] [US8] Feature test `tests/Feature/MultiTenant/MigratedUsersDataIntactAfterBlockTest.php`.

### Implementation for User Story 8

- [ ] T163 [P] [US8] Action `app/Actions/Admin/BlockGestor.php` que marca `team.is_blocked`, dispara `GestorBlocked`, grava audit `gestor_blocked`.
- [ ] T164 [P] [US8] Action `app/Actions/Admin/UnblockGestor.php` que desmarca; **não** rebinda usuários (FR-040).
- [ ] T165 [US8] Listener `app/Listeners/Admin/MigrateGestorUsersToMatrizListener.php` (`ShouldQueue`) que para cada user na Team do Gestor: faz `team_user pivot` ponto-a-ponto reapontar para Matriz e atualiza `current_team_id`. Mantém histórico em audit (`tenant_migrated_to_matriz`).
- [ ] T166 [P] [US8] Filament `app/Filament/SuperAdmin/Actions/BlockGestorAction.php` + `UnblockGestorAction` + `ReattachUsersToGestorAction` (este último abre modal de seleção de users para reattach manual, FR-040).
- [ ] T167 [P] [US8] Notificação para Gestor bloqueado: email + página de login que detecta `is_blocked` e mostra "Conta suspensa — entre em contato com a Matriz" (US8 #3).

**Checkpoint US8**: Bloqueio silencioso opera; reativação manual preserva controle. Tests T159-T162 verdes.

---

## Phase 11: User Story 9 — Marcadores "Em Breve" para Canais Futuros (Priority: P3)

**Goal**: Dashboard SuperAdmin mostra botões "E-mail Marketing" e "WhatsApp" visualmente desabilitados com badge "Em Breve".

**Independent Test**: SuperAdmin abre dashboard → vê os 2 botões disabled; clicar não dispara request.

### Tests for User Story 9 ⚠️

- [ ] T168 [P] [US9] Feature test `tests/Feature/Admin/ComingSoonButtonsRenderedDisabledTest.php` (US9 #1, FR-041).
- [ ] T169 [P] [US9] Feature test `tests/Feature/Admin/ComingSoonButtonsFireNoNetworkOnClickTest.php` (US9 #2).

### Implementation for User Story 9

- [ ] T170 [US9] Atualizar `app/Filament/SuperAdmin/Pages/Dashboard.php` para incluir widget `app/Filament/SuperAdmin/Widgets/ComingSoonChannelsWidget.php` com botões disabled + tooltip "Em Breve" + ícones (email, whatsapp).

**Checkpoint US9**: Placeholders renderizados. Tests T168-T169 verdes. **Toda a P3 entregue.**

---

## Phase 12: Polish & Cross-Cutting Concerns

**Purpose**: LGPD, white-label theming, audit, reconciliação, education center, referrals, qualidade.

- [ ] T171 [P] Migration `2026_05_15_102100_create_deletion_requests_table.php` + model `app/Models/DeletionRequest.php` + factory.
- [ ] T172 [P] Feature test `tests/Feature/Lgpd/DeletionRequestSchedulesAnonymizationTest.php` (FR-049, FR-050).
- [ ] T173 [P] Feature test `tests/Feature/Lgpd/AnonymizationCompletesWithin15DaysTest.php` (SC-011 — usar `Carbon::setTestNow` para avançar tempo).
- [ ] T174 [P] Feature test `tests/Feature/Lgpd/FinancialRecordsRetainedFiveYearsTest.php` (FR-051).
- [ ] T175 [P] Feature test `tests/Feature/Lgpd/AggregateMetricsRetainedIndefinitelyTest.php` (FR-052).
- [ ] T176 Livewire `app/Livewire/Account/RequestDeletion.php` na página de configurações da conta — confirmação dupla + agendamento.
- [ ] T177 Action `app/Actions/Lgpd/AnonymizeUserPii.php` que substitui name/email/phone/preferred_name/social_subject_id/PIX por tokens não-reversíveis (`anonymized_{uuid}`); dispara `UserAnonymized`.
- [ ] T178 Job `app/Jobs/AnonymizeUserPiiJob.php` (`ShouldQueue`, fila `lgpd`) — chama action acima; agendado por listener `ScheduleAnonymizationListener` ao receber `DeletionRequested` (delay até `min(deadline, now+15d)`).
- [ ] T179 [P] Action `app/Actions/Lgpd/PurgeExpiredFinancialRecords.php` — só executável pelo SuperAdmin via Filament action; deleta registros financeiros vinculados a `DeletionRequest.financial_retention_until <= today` e marca `purge_completed_at`.
- [ ] T180 [P] Job `app/Jobs/ReconcileDailyJob.php` (`ShouldQueue`, fila `reconciliation`) que diariamente verifica SC-001 (soma de splits == gross de cada payment confirmado), SC-002 (refunds processados no SLA), SC-013/014 (assinatura e idempotência de webhook). Notifica SuperAdmin em discrepância.
- [ ] T181 Registrar no scheduler (`routes/console.php`): `Schedule::job(ReconcileDailyJob::class)->dailyAt('03:00')`.
- [ ] T182 [P] White-label theming: criar `app/View/Components/BrandingStyle.php` que renderiza `<style>:root{--brand-primary:{{ $color }};…}</style>` no head do app shell. Tailwind config `tailwind.config.js` adicionar `'brand-primary': 'rgb(var(--brand-primary) / <alpha-value>)'` etc.
- [ ] T183 [P] Filament theme: registrar `FilamentColor::register(['primary' => fn() => team()->brand_primary_color ?? '#5856EB'])` no Panel provider do Gestor (cada Gestor vê sua cor).
- [ ] T184 [P] Migration `2026_05_15_101900_create_education_contents_table.php` + model + seeder com ≥ 5 conteúdos iniciais (FR-047).
- [ ] T185 [P] Livewire `app/Livewire/EducationCenter/Index.php` listando conteúdos filtrados por `audience` (`end_user`, `gestor`, `both`).
- [ ] T186 [P] Filament `app/Filament/SuperAdmin/Resources/EducationContentResource.php` para curadoria.
- [ ] T187 [P] Action `app/Actions/Referral/GenerateUserReferralLink.php` (FR-046) que cria uma CampaignTag ligada ao próprio user com prefixo `ref_`; Livewire `app/Livewire/Referral/Generator.php`.
- [ ] T188 Adicionar widget de KPIs globais ao `Dashboard` do SuperAdmin: total gestores ativos, taxa de cupons (suporte SC-003), adoção PDF (SC-004), uso de gamificação (SC-010).
- [ ] T189 [P] Rodar `vendor/bin/pint --dirty --format agent` em todos os arquivos modificados; corrigir qualquer violação.
- [ ] T190 [P] Atualizar `database/seeders/DatabaseSeeder.php` para encadear todos os seeders criados ao longo das fases.
- [ ] T191 Rodar suíte completa: `php artisan test --compact`; corrigir falhas residuais.
- [ ] T192 Smoke tests manuais conforme [quickstart.md §13](./quickstart.md); documentar resultados em PR description.
- [ ] T193 [P] Garantir que toda Filament Resource carrega a policy correta (audit checklist) — Constitution Principle II + III.
- [ ] T194 [P] Verificar que toda nova rota web/api está coberta pelo middleware adequado (`auth`, `EnsureSuperAdmin`, `EnsureGestorRole`, `RejectBlockedGestor`).
- [ ] T195 Re-validar a Constitution Check final no PR description antes de mergear.

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sem dependências.
- **Foundational (Phase 2)**: Depende de Setup. **Bloqueia** todas as US.
- **US1 / US2 / US3 (P1)**: Dependem só de Foundational. Podem ser paralelizadas entre times.
- **US4 / US5 / US6 (P2)**: Dependem de Foundational. US5 depende de US4 ter modelos `Payment`/`Coupon` prontos (ou usar mocks). US6 depende de US5 para wallet/wallet_entries existirem (ou mocks).
- **US7 / US8 / US9 (P3)**: Dependem de Foundational. US7 idealmente após US2 (templates Wrapped) e US5 (wallet statement). US8 depende de US2 (users em tenant). US9 é puramente UI.
- **Polish (Phase 12)**: Depende das demais; LGPD pode começar em paralelo após Foundational.

### User Story Dependencies (em detalhe)

- **US1 (Onboarding via Tags) P1**: independente. Bloqueia ninguém.
- **US2 (Núcleo Financeiro) P1**: independente. Precisa de Foundational.
- **US3 (Privacidade Gestor) P1**: depende de US2 (Gestor olha goals/engagement de users do tenant). Pode usar fixtures em test.
- **US4 (Checkout Asaas) P2**: independente. Webhook isolado.
- **US5 (Split + Hold) P2**: depende de US4 (Payment model + webhook).
- **US6 (Saque) P2**: depende de US5 (wallet com saldo disponível).
- **US7 (PDF) P3**: depende de US2 (transactions/goals data) e US5 (wallet data).
- **US8 (Migração Matriz) P3**: depende de US2 (users no tenant) e US3 (privacy semântica preservada após migração).
- **US9 (Em Breve) P3**: independente.

### Within Each User Story

- **Constitution Principle III (NON-NEGOTIABLE)**: TESTES escritos primeiro → RODADOS em vermelho → IMPLEMENTAÇÃO → TESTES em verde → REFACTOR.
- Modelos/Migrations antes de Actions; Actions antes de Livewire/Filament; Listeners depois de Events.
- Cross-tenant denial test é OBRIGATÓRIO em toda US que toca tabela tenant-bound.

### Parallel Opportunities

- Em Setup: T002-T006, T009 podem rodar em paralelo.
- Em Foundational: migrations independentes (T010-T012), models extensions (T013, T014), trait/cast/seeder (T015-T020), middlewares (T026), panel providers (T024, T025) podem ser paralelos.
- Dentro de cada US: todos os testes preliminares têm [P] (arquivos distintos). Migrations independentes [P]. Policies [P]. Livewire components [P].

---

## Parallel Example: User Story 5 (Split + Hold)

```text
# 1. Todos os testes em paralelo (arquivos distintos):
Task: tests/Unit/Payments/SplitResolutionTest.php
Task: tests/Feature/Wallet/SplitOnConfirmedPaymentCreatesPendingEntriesTest.php
Task: tests/Feature/Wallet/PendingEntryCannotBeWithdrawnTest.php
Task: tests/Feature/Wallet/PendingPromotedToAvailableOnDay8Test.php
Task: tests/Feature/Wallet/RefundDuringHoldZerosPendingTest.php
Task: tests/Unit/Money/SplitRoundingTest.php
Task: tests/Feature/Wallet/SumOfSplitsEqualsGrossAmountTest.php
Task: tests/Feature/MultiTenant/WalletEntryNeverVisibleToOtherTenantTest.php

# 2. Migrations + Models em paralelo:
Task: create_payment_splits_table + PaymentSplit.php
Task: create_wallets_table + Wallet.php
Task: create_wallet_entries_table + WalletEntry.php

# 3. Policies em paralelo:
Task: WalletPolicy
Task: PaymentSplitPolicy
Task: WalletEntryPolicy

# 4. Implementação sequencial (precedem-se):
Task: ResolveSplit action (T117)
  └─ Task: CreatePendingWalletEntries action (T118)
       └─ Task: ResolveSplitListener (T119)
            └─ Task: PromoteWalletEntriesJob (T121)
                 └─ Task: PromotePendingToAvailable action (T122)
                      └─ Task: ZeroOutOnRefund action (T123)
                           └─ Task: Scheduler registration (T124)
```

---

## Implementation Strategy

### MVP First (US1 + US2 + US3 — todas P1)

1. Phase 1: Setup
2. Phase 2: Foundational
3. Phase 3: US1 (Onboarding via Tags)
4. Phase 4: US2 (Núcleo Financeiro)
5. Phase 5: US3 (Privacidade Híbrida)
6. **STOP and VALIDATE**: Plataforma operável como produto **gratuito** (Gestores podem distribuir, usuários podem usar, Gestores podem engajar com privacidade). Sem cobrança ainda.

### Incremental Delivery (Vendas Upgrade)

7. Phase 6: US4 (Checkout Asaas)
8. Phase 7: US5 (Split + Hold) — agora há receita compartilhada.
9. Phase 8: US6 (Saque) — fluxo de caixa fechado ponta-a-ponta.
10. Phase 9: US7 (PDF) — accountability.
11. Phase 10: US8 (Migração Matriz) — proteção a inadimplência.
12. Phase 11: US9 (Em Breve) — placeholder de marketing.

### Polish in parallel

- Phase 12 pode rodar em paralelo desde que Foundational esteja pronto (LGPD, audit, theming, education).

### Parallel Team Strategy

- **Time A** (P1 first): US1 → US3 (Privacidade).
- **Time B** (P1 first): US2 (Núcleo Financeiro).
- Após P1 fechar:
  - **Time A**: US4 → US7.
  - **Time B**: US5 → US6.
- Final:
  - **Time A**: US8 + US9.
  - **Time B**: Polish + LGPD.

---

## Notes

- **Constitution Principle III (NON-NEGOTIABLE)**: NUNCA implementar antes de ter testes failing. Cada bloco "Tests for User Story N" deve estar VERMELHO antes do bloco "Implementation".
- **Constitution Principle I (NON-NEGOTIABLE)**: Cada US com modelo tenant-bound DEVE ter pelo menos 1 teste cross-tenant denial.
- **Constitution Principle V**: US2 + US3 carregam o coração do engajamento; não cortar troféus/Wrapped/Cão de Guarda em pressa.
- **[P]** = arquivos distintos, sem dependência declarada.
- **Money**: NUNCA `float`. Sempre `brick/money` + `BIGINT` centavos.
- **Commit cadence**: commit por task ou grupo de [P] paralelas. Evitar commits gigantes "wip".
- **Cooldown e mínimo de saque** (FR-054/055): testar com `Carbon::setTestNow` para precisão.
- **Webhook tests**: usar `Asaas Webhook Simulator` (sandbox) para smoke; nos testes unit/feature, montar payload manualmente e assinar com `hash_hmac` matching `config('asaas.webhook_secret')`.
- **Re-evaluar Constitution Check** no fim de cada US no PR (Principle II resolução: Afiliado-como-capability).

## Phase 13: Post-Analyze Hygiene (issues HIGH do /speckit-analyze)

**Purpose**: tapar buracos detectados pelo `/speckit-analyze` 2026-05-15. Cada task tem nota de **em qual fase prévia** ela logicamente pertence — execute alinhada com aquela fase, não no fim.

- [ ] T196 Filament `app/Filament/SuperAdmin/Resources/PlatformLimitResource.php` (CRUD para SuperAdmin alterar `withdrawal_min_cents`, `withdrawal_cooldown_hours`, `max_installments`, `custom_categories_cap`, `gestor_signup_mode`, splits default, thresholds de heatmap/Cão de Guarda/webhook). Form em Filament Forms + Table com edit-inline. Policy: só `is_super_admin`. **Resolve issues G1 + G2 (FR-042, FR-043). Executar junto com Polish T188.**
- [ ] T197 Action `app/Actions/Roles/EnforceRoleCombination.php` que, dado um User + intenção de adicionar role/capability, valida as regras lockadas em clarify Q2: (a) SuperAdmin xor Gestor; (b) Afiliado capability + Gestor role exige `users.affiliate_approved_dual_role = true`. Em violação, lança `ForbiddenRoleCombinationException` e grava AuditLog `role_combination_denied`. **Resolve issue G3 (FR-048). Executar junto com Foundational T019 (antes de qualquer US começar).**
- [ ] T198 [P] Feature test `tests/Feature/Roles/EnforceRoleCombinationTest.php` cobrindo: (a) tentar promover Gestor a SuperAdmin é bloqueado; (b) atribuir Afiliado capability a um Gestor sem `affiliate_approved_dual_role` é bloqueado; (c) com flag true, é permitido; (d) audit log é gravado em cada denial. **Resolve issue G3 (FR-048). Executar junto com T197.**
- [x] T199 Middleware `app/Http/Middleware/EnsureTwoFactorActive.php` que rejeita request com 403 + redirect para `/profile/two-factor-authentication` quando `auth()->user()->two_factor_confirmed_at` é null e a rota carrega o middleware. Registrar em `bootstrap/app.php` como alias `2fa`. Aplicar nas Filament `WithdrawalResource` actions (Settle/Reject), `CouponResource` (criação com split custom), e nas Livewire actions de saque. **Resolve issue G4 (FR-005). Executar junto com Foundational T026 (antes de US5/US6).**
- [ ] T200 [P] Feature test `tests/Feature/TwoFactor/EnforceTwoFactorOnWalletAffectingActionsTest.php` cobrindo: (a) `SettleWithdrawal` action falha sem 2FA (`SuperAdmin sem 2FA`); (b) criar Coupon com split custom falha sem 2FA; (c) `RequestWithdrawal` falha sem 2FA (já coberto por T130 — afirmar coexistência). **Resolve issue G4 amplo (FR-005 cobertura de todas as portas, não só withdrawal). Executar junto com US5/US6.**
- [x] T201 Migration `2026_05_16_100000_add_default_split_to_teams_table.php` adicionando 3 colunas `default_split_super_admin_pct`, `default_split_gestor_pct`, `default_split_affiliate_pct` (smallint nullable, check 0..100 individual + check composta: ou todas NULL ou todas NOT NULL com soma = 100). Action `app/Actions/Admin/SetGestorDefaultSplit.php` para Gestor configurar via Filament + Filament `app/Filament/Gestor/Pages/DefaultSplitSettings.php` (com `EnsureTwoFactorActive` middleware, FR-005). Atualizar `Team` model com cast + relacionamento. **Resolve issue G11 (FR-025 nível 2 sem storage). Executar ANTES de T117 (ResolveSplit depende disso) — alinhar com Foundational ou início de US5.**

**Checkpoint Hygiene**: os 4 HIGH issues + G11 do análise estão fechados; spec/plan/tasks/contracts consistentes. Pode ir para `/speckit-implement` com segurança.

---

## Resumo

- **Total**: 201 tasks numeradas (T001..T201).
- **Setup**: 9 tasks (T001-T009).
- **Foundational**: 19 tasks (T010-T028).
- **US1 (P1, MVP)**: 16 tasks (T029-T044) — 7 testes + 9 implementação.
- **US2 (P1, MVP)**: 26 tasks (T045-T070) — 11 testes + 15 implementação.
- **US3 (P1, MVP)**: 16 tasks (T071-T086) — 7 testes + 9 implementação.
- **US4 (P2)**: 20 tasks (T087-T106) — 9 testes + 11 implementação.
- **US5 (P2)**: 18 tasks (T107-T124) — 8 testes + 10 implementação.
- **US6 (P2)**: 23 tasks (T125-T147) — 11 testes + 12 implementação.
- **US7 (P3)**: 11 tasks (T148-T158) — 5 testes + 6 implementação.
- **US8 (P3)**: 9 tasks (T159-T167) — 4 testes + 5 implementação.
- **US9 (P3)**: 3 tasks (T168-T170) — 2 testes + 1 implementação.
- **Polish (LGPD + cross-cutting)**: 25 tasks (T171-T195).
- **Post-Analyze Hygiene** (fecha G1-G4 + G11 do `/speckit-analyze`): 6 tasks (T196-T201). Cada uma anotada com a fase em que deve ser executada (T196 = Polish; T197/T198 = Foundational; T199 = Foundational; T200 = US5/US6; **T201 = antes de T117 / início de US5** — pré-requisito do split per-Gestor).
