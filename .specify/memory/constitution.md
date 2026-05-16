<!--
Sync Impact Report (latest)
- Version change: 2.0.0 → 2.0.1 (PATCH, 2026-05-15)
- Bump rationale: clarifying refinement — confirms Tailwind CSS major version
  (resolves prior TODO(TAILWIND_VERSION)) and folds reconciliation of
  CLAUDE.md/composer.json into the resolved set. No principle changes, no
  governance changes, no removed sections — qualifies as PATCH per the
  Versioning Policy.
- Modified sections:
  - Technology Stack Constraints: "Tailwind CSS (existing project version — see
    TODO(TAILWIND_VERSION))" → "Tailwind CSS 4.2 (canonical; aligned with
    package.json)".
  - Sync Impact Report (this block): TODO(TAILWIND_VERSION) and the CLAUDE.md
    reconciliation TODO moved to "Resolved" below.
- Resolved (previously deferred):
  - TODO(TAILWIND_VERSION): Tailwind CSS 4.2 confirmed (`package.json` ^4.2.0).
  - CLAUDE.md vs. composer.json drift: SPECKIT block updated 2026-05-15 with a
    note advising `php artisan boost:install` to refresh the foundational
    snapshot (Livewire 4.1, Tailwind 4.2, Filament 5.2).
- Templates requiring updates:
  - No template changes.
- Follow-up TODOs: TODO(PRODUCT_BRAND_NAME) remains open from v2.0.0 Sync Impact
  Report.

Sync Impact Report (v2.0.0, archived)
- Version change: 1.4.0 → 2.0.0
- Bump rationale: MAJOR. Project identity transitions from a generic Laravel 12 Jetstream
  starter template into a specific multi-tenant B2B2C financial-management product.
  Two new NON-NEGOTIABLE principles (Multi-Tenant Isolation, Role-Based Access Control)
  are introduced as foundational invariants. Product Context section is added. Existing
  technical principles are preserved but renumbered and tightened.
- Modified principles:
  - I. Laravel 12 First → IV. Laravel 12 First & Stack Coherence (merged with Reactive UI)
  - II. Reactive UI via Livewire 4 + Filament → merged into IV
  - III. Test-First Delivery (NON-NEGOTIABLE) → III. Test-First Delivery (NON-NEGOTIABLE) (unchanged)
  - IV. PostgreSQL Data Integrity → VI. PostgreSQL Data Integrity & Migrations (unchanged content)
  - V. Boost-Guided, Minimal Changes → VII. Boost-Guided, Minimal Changes (unchanged content)
  - VI. Production-Ready Integrations → folded into Technology Stack Constraints and Workflow gates
- Added principles:
  - I. Multi-Tenant Isolation (NON-NEGOTIABLE)
  - II. Three-Tier Role-Based Access Control
  - V. Engagement-Driven UX (Gamification, Nudges, Constancy)
- Added sections:
  - Product Context (personas, business model, module map)
- Removed sections:
  - None (Production-Ready Integrations promoted from principle to constraint inside the
    Technology Stack section)
- Templates requiring updates:
  - ✅ updated: .specify/memory/constitution.md (this file)
  - ⚠ pending: .specify/templates/plan-template.md (re-validate Constitution Check items
    against new Principles I, II, V)
  - ⚠ pending: .specify/templates/spec-template.md (add explicit fields for tenant/role
    scope and engagement implications)
  - ⚠ pending: .specify/templates/tasks-template.md (ensure task categories cover
    tenant-isolation, RBAC enforcement, gamification, and proactive-alert tasks)
  - ⚠ pending: .specify/templates/checklist-template.md (add tenant/role coverage check)
  - ✅ no change required: .specify/templates/commands/*.md (directory absent)
  - ⚠ pending: CLAUDE.md (states Livewire 3 / Tailwind 3, but composer.json ships
    Livewire 4 and Filament 5 — reconcile before next feature implementation)
- Follow-up TODOs:
  - TODO(PRODUCT_BRAND_NAME): user has not yet provided a commercial brand name for the
    product. Constitution currently uses the descriptive working title.
  - TODO(TAILWIND_VERSION): confirm the Tailwind CSS major version in package.json and
    align CLAUDE.md + constitution.
-->

# Plataforma de Gestão Financeira Multi-Tenant — Constitution

<!-- Working title. See TODO(PRODUCT_BRAND_NAME) in Sync Impact Report. -->

## Core Principles

### I. Multi-Tenant Isolation (NON-NEGOTIABLE)

The platform is a B2B2C tenant hierarchy: Super Admin → Gestor (tenant) → Usuário Final.
Every persisted record that is owned by, derived from, or visible to a Gestor or Usuário
Final MUST be scoped to its owning tenant. Queries MUST filter by tenant scope by default
(via global scopes, policies, or middleware) and tests MUST prove cross-tenant access is
denied. Tenant scope MUST NOT be bypassed by `DB::` raw queries or unscoped Eloquent
calls. Super Admin reads aggregated/global metrics; access to a specific user's private
financial detail MUST be auditable and justified.

Rationale: Data leakage between Gestores destroys the franchise/B2B2C trust model and is
the highest-severity defect class for this product.

### II. Three-Tier Role-Based Access Control

Authorization MUST be expressed through Laravel policies, gates, and route middleware,
keyed to three canonical roles:

- **Super Admin** — global controls (campaigns, architectural limits, Gestor approval
  rules, CS dashboards, mass marketing).
- **Gestor (Group Manager / Reseller)** — manages their own wallet of Usuários Finais
  (creation, signup-link generation, vínculo categorization, block/unblock, white-label,
  praise messages, access heatmap).
- **Usuário Final** — sees ONLY their own profile, goals, transactions, trophies, and
  the WhatsApp support channel to their owning Gestor.

Every new action, route, Livewire component, and Filament resource MUST declare which
role(s) may invoke it; tests MUST cover at least one allowed and one denied role per
endpoint.

Rationale: The three personas have different commercial relationships and legal exposure;
permission drift between them creates both privacy and revenue-leakage risks.

### III. Test-First Delivery (NON-NEGOTIABLE)

Every behavioral change MUST be covered by automated tests. Work MUST follow a
red-green-refactor cycle: write or update a failing test first, implement, then pass.
Feature-level behavior MUST be validated in PHPUnit Feature tests; unit tests MUST be
used for isolated domain logic. Cross-tenant denial paths (Principle I) and role denial
paths (Principle II) MUST always be tested, not only happy paths.

Rationale: Prevents regressions and keeps delivery confidence high while evolving the
system; the multi-tenant/RBAC invariants are silent failure modes without tests.

### IV. Laravel 12 First & Stack Coherence

All backend implementation MUST follow Laravel 12 conventions and native framework
patterns. Routing, middleware, exceptions, and console configuration MUST use
`bootstrap/app.php` and `routes/console.php` as applicable. Features MUST prefer Eloquent
relationships, Form Requests, policies, named routes, and framework commands over custom
infrastructure. Interactive UI MUST be built with Blade + Alpine + Livewire 4 on top of
the Jetstream design system. Administrative and data-heavy UIs (Super Admin and Gestor
dashboards, CS panels, campaign management, user wallets) MUST use Filament 5 Forms and
Filament 5 Tables before custom alternatives. Styling MUST use Tailwind CSS utilities
and the existing project design tokens.

Rationale: A single, declarative stack reduces accidental complexity and prevents
fragmented frontend/backend patterns across the three role-specific surfaces.

### V. Engagement-Driven UX (Gamification, Nudges, Constancy)

The product is positioned as "the Duolingo of finances." Engagement is a load-bearing
feature, not a polish task. Therefore:

- New flows for Usuários Finais MUST consider constancy rewards (trophies, motivational
  messages, streaks) where applicable.
- Budget-impacting actions MUST surface the "Posso Comprar?" simulator pathway when the
  user is at or near goal/reserve thresholds.
- The system MUST proactively notify ("Cão de Guarda") users approaching budgetary
  limits — alerts are part of the feature, not optional add-ons.
- Month-close MUST produce an engaging "Wrapped"-style summary of the user's financial
  evolution.
- Gestores MUST be able to send the "Botão de Elogio" praise message when a client hits
  a goal.

Engagement features MUST NOT compromise Principles I or II (no cross-tenant leaderboards,
no role boundary breaks).

Rationale: Retention and word-of-mouth growth are the explicit business strategy; if
gamification is treated as optional, the product devolves into a generic finance tracker.

### VI. PostgreSQL Data Integrity & Migrations

Persistent data MUST target PostgreSQL. Schema changes MUST ship through Laravel
migrations with explicit constraints, indexes, and foreign keys, including the tenant
foreign key required by Principle I. Data access MUST prefer Eloquent/query builder and
MUST avoid bypassing model integrity rules. Migration files MUST be named in English and
follow Laravel's migration naming conventions.

Rationale: Protects data correctness and performance while keeping migrations auditable
and reviewable.

### VII. Boost-Guided, Minimal Changes

For Laravel ecosystem decisions, implementation MUST consult Laravel Boost documentation
search before coding. Any question about framework, package, or system behavior MUST
treat Laravel Boost as the primary source of truth (internal MCP). Changes MUST be
minimal, scoped, and compatible with existing structure; dependency additions or major
architectural changes REQUIRE explicit approval.

Rationale: Ensures version-correct implementation choices and reduces risk from broad
refactors that conflict with this constitution.

## Technology Stack Constraints

The canonical application stack is:

- PHP 8.3
- Laravel 12
- Laravel Jetstream 5 (Livewire stack)
- Livewire 4 + Blade + Alpine.js
- Filament 5 (forms, tables, actions, infolists, notifications)
- Tailwind CSS 4.2 (canonical; aligned with `package.json`)
- Laravel Sanctum 4 (API tokens / SPA auth)
- Laravel Pennant (feature flags / architectural limits configured by Super Admin)
- Laravel AI (assistant/copilot capabilities, e.g., onboarding helper, "Posso Comprar?")
- Laravel Boost (developer tooling / docs MCP)
- PostgreSQL (primary datastore)
- Laravel Queues + (Horizon when introduced) for background processing
- Laravel HTTP Client for outbound HTTP (WhatsApp gateway, email provider, etc.)

Additional binding constraints (promoted from prior "Production-Ready Integrations"):

1. Background processing MUST use queued jobs (`ShouldQueue`) for time-consuming
   operations — notably WhatsApp dispatch, email marketing, "Wrapped" generation, and
   proactive alerts.
2. Outbound HTTP MUST use Laravel's native HTTP client.
3. Environment-specific configuration MUST be read via `config()` from config files;
   `env()` MUST NOT be called outside config files.
4. Feature flags and architectural limits (max number of parcelas, ceiling on
   customizable categories, Gestor approval mode) MUST be exposed through Pennant and
   surfaced in the Super Admin panel — not hard-coded.
5. WhatsApp and email marketing integrations MUST be implemented as swappable services
   behind interfaces so the provider can change without rewriting domain logic.

Any proposal that introduces an additional framework or service for a capability already
covered by this stack MUST include written justification and explicit approval before
implementation.

## Product Context

This section is binding for spec/plan/tasks reviews. New features that contradict the
context below MUST either update this section first (constitution amendment) or be
rejected at the Constitution Check gate.

### Personas

- **Super Admin (Platform Owner)** — runs the platform, sells access in atacado/franchise
  packages to Gestores, controls global campaigns, CS dashboards, growth metrics, and
  architectural limits. Owns Gestor approval mode (auto-approve vs. manual activation).
- **Gestor de Grupo / Vendedor (Tenant Operator)** — buys access, distributes seats to
  end users (paid clients, courtesy, employees, family). Manages their wallet:
  signup-link generation with campaign tag, vínculo categorization, block/unblock,
  access heatmap ("quente/frio"), praise button, white-label branding.
- **Usuário Final (End User)** — uses the gamified app to set goals, register income and
  expenses, simulate purchases, build emergency reserve, accumulate "sobra" month over
  month, earn trophies, get proactive alerts, and request WhatsApp support from their
  Gestor.

### Business Model

Wholesale / franchise pricing: Super Admin charges Gestores a fixed price for seat
packages. Gestores are FREE to price (or gift) to their Usuários Finais. The system MUST
NOT bake in assumptions about end-user pricing, but MUST support Gestor-driven
block/unblock for inadimplência.

### Module Map

1. **Financial & Goals Module** (Usuário Final) — onboarding to first goal; profile and
   pronouns; goals; emergency reserve; daily income/expense entries; transaction
   edit/delete with parcelamento-aware prompts (this month only vs. all future
   installments); month-end "sobra" carryover; trophies; "Posso Comprar?" simulator;
   "Wrapped"-style month-close; WhatsApp support to owning Gestor; self-service password
   reset.
2. **Gestor Module** — manual user creation; campaign-tagged signup links;
   vínculo categorization (Cliente Pagante, Cortesia, Funcionário, Família);
   block/unblock; access heatmap; praise button; white-label (brand, colors, own data).
3. **Super Admin Module** — Gestor approval mode toggle; campaign tag generation
   (campanha_id); CS panels (usage + growth); segmented email + WhatsApp campaigns to
   global base; direct congratulations to high-performing Gestores; configuration of
   architectural limits (max parcelas, max custom categories).
4. **Cross-Cutting Growth & Engagement** — Proactive alerts ("Cão de Guarda"); referral
   link generation by Usuários Finais and Gestores; Central de Educação Financeira
   (knowledge pills) accessible to both Gestores and Usuários Finais.

## Development Workflow & Quality Gates

1. Specification artifacts (`spec.md`, `plan.md`, `tasks.md`) MUST explicitly map to
   constitution principles, including which role(s) and tenant boundary the feature
   touches.
2. Constitution check gates in planning MUST pass before implementation begins and MUST
   be re-validated after design.
3. Pull requests MUST document: scope, tests executed, tenant/role coverage, migration
   impact, and principle compliance.
4. New endpoints, Livewire components, Filament resources, or jobs MUST include test
   coverage for the happy path, at least one role-denial path, and at least one
   cross-tenant denial path where applicable.
5. Formatting and static quality tooling configured by the repository MUST run on
   changed files before finalization (notably `vendor/bin/pint --dirty --format agent`).
6. Migration files MUST be named in English and follow Laravel's migration naming
   conventions.
7. When creating a new screen or interface, clarifying questions MUST ask the user for
   their desired UI direction before implementation. For features that span multiple
   personas, clarifications MUST also confirm which persona(s) the screen serves.
8. Any feature that triggers outbound user-facing messaging (email, WhatsApp, in-app
   push) MUST be routed through a queued job and MUST be feature-flagged via Pennant for
   safe rollout.

## Governance

This constitution supersedes local workflow preferences when conflict exists.

Amendment Process:

- Propose changes in a documented update that includes rationale, affected principles,
  and migration/transition impact.
- Obtain maintainer approval before merging amendments.
- Record all amendments with a semantic version update and update the Sync Impact Report
  at the top of this file.

Versioning Policy:

- MAJOR: Backward-incompatible governance changes, removed principles, principle
  redefinitions, or shifts in product identity/scope.
- MINOR: New principle/section added or materially expanded governance guidance.
- PATCH: Clarifications, wording improvements, and non-semantic refinements.

Compliance Review Expectations:

- Every implementation plan MUST include a Constitution Check that explicitly addresses
  Principles I (tenant isolation), II (RBAC), III (test-first), and V (engagement
  implications) where applicable.
- Every task list MUST include explicit testing tasks, including cross-tenant and
  role-denial tasks for any feature touching protected data.
- Every pull request review MUST verify constitutional compliance prior to approval.

**Version**: 2.0.1 | **Ratified**: 2026-02-19 | **Last Amended**: 2026-05-15
