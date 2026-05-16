# Phase 0 — Research & Decisions

**Branch**: `001-pwa-wallet-core` | **Date**: 2026-05-15 | **Plan**: [./plan.md](./plan.md)

Resolve cada incógnita técnica do plano antes de Phase 1. Cada decisão tem: o que
foi escolhido, por quê, e as alternativas avaliadas. Decisões que tocam Laravel
ecosystem foram cruzadas com Laravel Boost (Principle VII).

---

## D-01 — Afiliado: capability vs. quarto papel canônico

**Decisão**: Afiliado é modelado como **capability** (flag + permission set) sobre
um User, não como um quarto papel canônico paralelo a SuperAdmin / Gestor /
UsuárioFinal.

**Rationale**:

- Constitution v2.0.0 Principle II declara explicitamente "three canonical roles".
  Introduzir um quarto papel rompe a letra.
- Spec/Clarify Q2 lockou: Afiliado pode coexistir com UsuárioFinal; Afiliado +
  Gestor exige aprovação manual auditada do SuperAdmin. Esse padrão "Afiliado
  acoplado a outro papel" cabe naturalmente em um modelo de capability.
- Autorização permanece "keyed to three canonical roles": toda policy/gate começa
  perguntando "qual papel?" e, secundariamente, "tem a capability X?". Tests de
  denial role-based continuam diretos.
- Implementacionalmente: `spatie/laravel-permission` permite atribuir o role
  `affiliate` a qualquer User; permissions agregadas (`issue_coupon`,
  `receive_commission`, `withdraw_balance`) ficam ligadas a esse role; a
  combinação `affiliate + gestor` requer um Permission gate (`approved_dual_role`)
  registrado pelo SuperAdmin.

**Alternativas rejeitadas**:

- *Quarto papel* (Affiliate como Role com `users.role = 'affiliate'`): rompe a
  constitution; força reescrita de toda a matriz de policies.
- *Afiliado = Gestor "lite"*: confunde o modelo de tenant (Afiliado não tem
  carteira de Usuários Finais), gera dead-fields no `Team`.
- *Sem distinção formal* (qualquer User pode emitir cupom de afiliado): perde
  audit trail; impossibilita SLA do SC-008 e o controle de `is_affiliate`
  pedido pela spec.

**Impacto cross-spec**: FR-005 (2FA) precisa cobrir Afiliado pela capability, não
pelo papel. FR-048 (role-combination) é reformulado: "User MUST NOT hold
Affiliate-capability + Gestor-role simultaneously sem dual-role approval auditado".

---

## D-02 — Asaas: SDK oficial vs. cliente HTTP próprio

**Decisão**: Cliente HTTP próprio em `App\Services\Payments\AsaasClient`, usando
`Illuminate\Support\Facades\Http` (constitution Principle IV: "Outbound HTTP MUST
use Laravel's native HTTP client").

**Rationale**:

- A integração Asaas que precisamos cobrir em V1 é restrita: criar charge (PIX +
  cartão), receber webhook (PAID / REFUNDED / CHARGEBACK), buscar payment status.
- Asaas não publica um SDK PHP oficial well-maintained (apenas wrappers de
  terceiros com cobertura parcial); o cliente HTTP nativo do Laravel cobre
  retry, timeout, e tracing sem dependência adicional.
- Wrapper interno isolável atrás de uma interface (`PaymentGateway`) facilita
  swap futuro para Pagar.me / Mercado Pago sem reescrever o domínio.

**Alternativas rejeitadas**:

- *SDK terceiro* (e.g., `gleibsondev/asaas-php`): manutenção instável; cobertura
  parcial; trazer dependency só para 3 endpoints é overhead.
- *cURL puro*: rejeita Principle IV; sem retry/timeout/circuit-breaker
  configuráveis nativos.

---

## D-03 — PDF: spatie/laravel-pdf vs. dompdf vs. browser-shot

**Decisão**: `spatie/laravel-pdf` (Playwright/Headless Chrome) com fallback de
emergência para `barryvdh/laravel-dompdf` se a infra de Chromium não estiver
disponível em produção.

**Rationale**:

- `spatie/laravel-pdf` (na verdade `spatie/laravel-browsershot`-based) renderiza
  via Chromium real, suportando Tailwind 4 (incluindo CSS variables para
  white-label) sem quirks de dompdf (que não suporta CSS Grid, vars CSS modernas
  e fontes web custom).
- Templates de PDF passam a ser Blade comum + Tailwind, reduzindo divergência
  entre o que o usuário vê na tela e o que sai no PDF (relevante para o
  "Wrapped").
- Spatie é tier-1 no ecossistema Laravel; bem documentado, well-maintained.

**Alternativas rejeitadas**:

- *dompdf direto*: incompatível com Tailwind 4 e CSS moderno; produz divergência
  visual com o app.
- *browser-shot direto sem o wrapper Spatie*: sem helpers de Laravel; reinventa
  o que o pacote já cobre.
- *Headless screenshot de URL do extrato*: bom DX mas requer route pública
  temporária + autenticação cookie repassada → maior superfície de ataque.

**Trade-off operacional**: requer Chromium na imagem Docker de produção. Quickstart
documenta o passo de instalação.

---

## D-04 — PWA: vite-plugin-pwa vs. service worker manual

**Decisão**: Service worker custom + manifest renderizado por Laravel
(`PwaManifestController`) que injeta o branding por tenant em runtime.

**Rationale**:

- White-label (FR-024 do spec, Gestor define brand) exige que o manifest seja
  dinâmico por tenant — name, theme_color, icons mudam.
- `vite-plugin-pwa` produz manifest estático no build; não suporta
  per-tenant customization sem hacks.
- Service worker custom é pequeno (< 100 linhas) e cobre os 2 cenários V1: cache
  do app shell e queue offline para transações (EC: "PWA offline behavior").
- Workbox poderia ser adicionado depois sem reescrita.

**Alternativas rejeitadas**:

- *vite-plugin-pwa*: estática; não suporta white-label dinâmico.
- *Sem service worker* (PWA "mínimo" sem offline): rompe o EC "PWA offline
  behavior" registrado na spec.

---

## D-05 — Social Login Apple/Google: Socialite

**Decisão**: `laravel/socialite` para Google; extensão da comunidade
`socialiteproviders/apple` para Apple. Fluxo integrado na rota
`/login/{provider}/redirect` + `/callback`, atribuindo o User à Team da tag
salva em cookie de sessão (FR-003).

**Rationale**:

- Socialite é o padrão Laravel. Boost docs recomendam para qualquer fluxo OAuth.
- A extensão Apple cuida do "Sign in with Apple" (JWT + privacidade de email).
- A combinação cobre 100% do mercado mobile pt-BR (Android Google + iOS Apple).

**Alternativas rejeitadas**:

- *Firebase Auth*: traria SDK JS adicional, autenticação fora do guard Sanctum;
  perderíamos o controle do binding tag → team.
- *Implementar OAuth manual*: reinventa Socialite.

**Dependência adicionada**: `composer require laravel/socialite socialiteproviders/apple`.

---

## D-06 — Money type: brick/money

**Decisão**: `brick/money` armazenado como inteiro (centavos) em coluna `BIGINT`;
casts em models via `BrickMoneyCast` custom.

**Rationale**:

- `brick/money` traz `Money::ofMinor()`, allocation strategies
  (`Money::allocate([70, 20, 10])`) que tratam o "centavo perdido" via
  largest-remainder — crítico para SC-001.
- 100% compatível com o cenário V1 (BRL only) e extensível para multi-currency
  no futuro.
- API explícita (não pode somar Money de moedas diferentes; força conversão
  consciente).

**Alternativas rejeitadas**:

- *float*: rejeitado por imprecisão (clássico erro IEEE-754).
- *moneyphp/money*: API maior, mais opcional; brick/money é mais leve e tem
  rounding strategies modernas.
- *int puro sem lib*: split de 100¢ em 3 destinatários iguais (33,33%) gera
  bug; precisamos da allocation strategy.

---

## D-07 — Audit log: spatie/activitylog

**Decisão**: `spatie/laravel-activitylog` como backbone do audit log
(FR-019/053/059, EC06-08). Wrapper interno em `Actions\Audit\RecordAuditEntry`
adiciona campos exigidos pela LGPD (correlation_id, actor_role, target_team_id)
no payload `properties` do activitylog.

**Rationale**:

- Spatie/activitylog é tier-1, já-cobrado-em-prod, append-only por design (não
  expõe método `update()` no log entry pelo padrão).
- Reutiliza a tabela `activity_log`; evita migration duplicada.
- Conveniências: `causedBy()`, `performedOn()`, `withProperties()`, fácil de
  testar.

**Alternativas rejeitadas**:

- *Tabela própria* (`audit_logs`): reinventa o que activitylog faz; perde os
  helpers Eloquent (`subject()`, `causer()`).
- *Eventos + listeners apenas (sem persistir)*: rompe FR-019 "immutable audit
  log visible to the SuperAdmin".

**Cuidado**: a obrigação LGPD de retenção 5 anos para registros financeiros
implica que activity_log entries vinculadas a pagamentos NÃO podem ser purgadas
por job genérico. Job `PurgeExpiredFinancialRecordsJob` cuida disso.

---

## D-08 — Multi-tenant scoping: global scope manual

**Decisão**: Global scope manual (`BelongsToCurrentTeam`) em todo model
tenant-bound; trait reusável + middleware `EnsureTeamSwitch`.

**Rationale**:

- Spec descreve um único modelo de tenant ("Team do Jetstream") com tabelas
  compartilhadas (não DB-per-tenant nem schema-per-tenant). Esse modelo
  shared-database é o caso de uso simples que NÃO precisa de package adicional.
- `stancl/tenancy` é overkill: traz DB-per-tenant, file storage isolation,
  central database — complexidade que não atende nosso modelo.
- Global scope + policy + `current_team_id` (Jetstream) cobre 100% do que
  precisamos. SuperAdmin acessa cross-tenant via gate explícito que **bypass**
  o scope (com auditoria via D-07).

**Alternativas rejeitadas**:

- *stancl/tenancy*: complexidade desnecessária; não cobre nosso modelo melhor
  que o global scope.
- *Sem global scope* (filtrar `team_id` em toda query manualmente): rompe
  Principle I (NON-NEGOTIABLE) — bug-prone, fácil de esquecer em uma query.

**Padrão**:

```php
trait BelongsToCurrentTeam {
    protected static function bootBelongsToCurrentTeam(): void {
        static::addGlobalScope('current_team', function (Builder $query) {
            if ($user = auth()->user()) {
                $query->where($this->getTable().'.team_id', $user->current_team_id);
            }
        });
        static::creating(function ($model) {
            if (! $model->team_id && $user = auth()->user()) {
                $model->team_id = $user->current_team_id;
            }
        });
    }
}
```

Bypass para SuperAdmin via `Model::withoutGlobalScope('current_team')`, sempre
acompanhado de `Audit::record('cross_tenant_read', ...)`.

---

## D-09 — Permission engine: spatie/permission

**Decisão**: `spatie/laravel-permission` para roles globais (SuperAdmin) +
capabilities transversais (Afiliado). Jetstream team-roles (`admin`, `editor`,
etc.) ficam DENTRO do tenant para fins de futura granularidade (V1: todos os
Usuários Finais são `member` do team do Gestor; o Gestor é `owner` do team).

**Rationale**:

- Jetstream sozinho não cobre roles globais (cross-tenant). SuperAdmin precisa
  de role global.
- spatie/permission integra com Filament Shield (D-XX se for adotado depois) e
  é well-known.
- A capability "afiliado" (D-01) cabe naturalmente no modelo de roles do
  spatie.

**Alternativas rejeitadas**:

- *Gates closures puras*: sem registry; 14+ permissions ficam difíceis de
  manter.
- *Pacote menos popular* (silber/bouncer): equivalente em features, menor
  comunidade.

---

## D-10 — White-label theming: CSS variables runtime + Filament theme override

**Decisão**: Cada Team possui colunas `brand_primary_color`, `brand_secondary_color`,
`brand_logo_path`. Layout principal injeta `:root { --brand-primary: ...; }` no
`<head>` baseado em `auth()->user()->currentTeam`. Tailwind 4 lê essas vars via
`color: var(--brand-primary)` em utility classes custom (`bg-brand-primary`,
etc.).

**Rationale**:

- Tailwind 4 suporta CSS variables nativamente (`@theme` directive). Trocar
  uma var em runtime troca toda a UI instantaneamente.
- Filament 5 permite custom theme via `FilamentColor::register(...)` no Panel
  provider — também ancorado nas vars do tenant.
- Sem build per-tenant: tudo dinâmico.

**Alternativas rejeitadas**:

- *Build per-tenant*: requer pipeline CI por tenant, inviável.
- *Inline `<style>` por página*: violation de CSP; mais lento.

---

## D-11 — Hold de 7 dias: scheduled job diário (não delayed dispatch)

**Decisão**: Job único `PromoteWalletEntriesJob` rodando 1× por hora (ou no
mínimo 1× por dia) que promove TODAS as `wallet_entries` com `pending_until <=
now()`. Sem `dispatch()->delay()` por payment.

**Rationale**:

- `dispatch()->delay()` requer driver de queue persistente (database/redis) e
  é frágil: se o worker estiver caído por horas, os promotions ficam
  atrasados. Pior: replay de jobs duplica promotion.
- Job único + `pending_until` indexado é simples, idempotente, e
  re-executável seguramente.
- Permite reconciliação manual (`PromoteWalletEntriesJob::dispatchSync()`) em
  caso de incidente.

**Alternativas rejeitadas**:

- *Delayed dispatch por payment*: fragilidade descrita acima.
- *Migration trigger PostgreSQL*: amarra lógica de domínio ao DB; difícil de
  testar e auditar.

**Cron**: `routes/console.php` registra `Schedule::job(new PromoteWalletEntriesJob)->hourlyAt(7)`.

---

## D-12 — Webhook idempotency store: tabela `webhook_events` com unique index

**Decisão**: Tabela `webhook_events` com `unique(gateway_event_id)`; inserção
dentro de transação; `INSERT ... ON CONFLICT DO NOTHING` (suporte PostgreSQL) +
verificação do affected-rows determina se o evento é novo ou duplicata.

**Rationale**:

- Storage durável (não evapora como cache lock); permite auditoria histórica e
  reconciliação (SC-014).
- O DB já é a fonte da verdade; usar Redis cache lock adiciona dependência
  para algo que o DB faz bem.
- O índice unique sobre `gateway_event_id` é a garantia atômica de
  idempotência (FR-057).

**Alternativas rejeitadas**:

- *Cache lock* (`Cache::lock($event_id)`): efêmero; um restart do Redis perde
  histórico; sem auditoria.
- *Sem store de idempotência*: rejeita FR-057.

**Schema**: `webhook_events(id, gateway, gateway_event_id UNIQUE, event_type,
payload JSONB, signature, signature_valid BOOLEAN, processed_at, correlation_id,
created_at)`.

---

## D-13 — CLAUDE.md vs. composer.json mismatch: reconciliar

**Decisão**: Atualizar CLAUDE.md como parte do Phase 1 agent-context update
para refletir o estado real do composer.json e package.json:

- `livewire/livewire`: v3 → **v4.1** (real).
- `tailwindcss`: v3 → **v4.2** (real).
- Adicionar à lista de pacotes principais: `filament/forms` ^5.2,
  `filament/tables` ^5.2, `filament/actions` ^5.2, `filament/infolists` ^5.2,
  `filament/notifications` ^5.2, `laravel/jetstream` ^5.3, `laravel/pennant`
  ^1.19, `laravel/ai` ^0.2, `archtechx/laravel-seo` ^0.10.3, `laravel/boost`
  ^2.1.

Resolver TODOs abertos da constitution:

- `TODO(TAILWIND_VERSION)`: confirmado v4.2.
- Sync Impact Report ⚠ pending para CLAUDE.md: resolvido.

**Rationale**: Constitution v2.0.0 e CLAUDE.md são consultados pelo agente em
toda iteração; manter desinformados gera retrabalho. Esta é a única decisão
que atravessa Phase 1 (atualização de arquivo do agente).

---

## Sumário das dependências a adicionar

| Pacote | Versão | Razão (D-#) |
|--------|--------|-------------|
| `laravel/socialite` | latest | D-05 |
| `socialiteproviders/apple` | latest | D-05 |
| `laravel/horizon` | latest | constitution (filas em produção) |
| `spatie/laravel-permission` | latest | D-09 |
| `brick/money` | latest | D-06 |
| `spatie/laravel-pdf` | latest | D-03 |
| `spatie/laravel-activitylog` | latest | D-07 |
| `barryvdh/laravel-dompdf` | latest (opcional fallback) | D-03 fallback |

Total: 8 pacotes adicionais. Todos justificados, todos Laravel-first.

## Decisões deferidas para futuras iterações

- **Compaction de tabelas legadas** (ex.: monthly_closes históricos): não V1.
- **Multi-currency**: não V1.
- **AI-driven recommendations além do Posso Comprar?**: spec já marcou como
  out-of-scope.
- **Filament Shield** (sync policies/permissions auto): avaliar pós-MVP. V1
  usa Gates/Policies escritos manualmente (mais auditável durante red-green).
