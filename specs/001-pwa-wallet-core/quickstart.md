# Quickstart — Dev Setup

**Branch**: `001-pwa-wallet-core` | **Date**: 2026-05-15

Passo-a-passo para um dev novo subir o ambiente da feature `001-pwa-wallet-core`,
rodar a suíte de testes inicial (todos vermelhos — Principle III), e ver a
plataforma funcionando ponta-a-ponta com sandbox do Asaas.

> Pré-requisitos: PHP 8.3.30, Composer 2, Node 20, PostgreSQL 16 rodando local,
> Git, Docker (opcional — só pra Horizon/Redis). Para PDF, Chromium ou
> Playwright instalado (D-03).

---

## 0. Sanity check do ambiente

```bash
php -v                # 8.3.30 ou superior
composer --version
node -v               # 20.x
psql --version        # 16.x
git status            # deve estar em branch 001-pwa-wallet-core
```

## 1. Instalar dependências base (já no composer.json)

```bash
composer install
npm install
```

## 2. Adicionar dependências decididas em research.md

```bash
composer require \
  laravel/socialite \
  socialiteproviders/apple \
  laravel/horizon \
  spatie/laravel-permission \
  brick/money \
  spatie/laravel-pdf \
  spatie/laravel-activitylog

# Opcional fallback PDF (só se não puder rodar Chromium em prod):
# composer require barryvdh/laravel-dompdf
```

## 3. Publicar configs e migrations dos novos pacotes

```bash
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
php artisan vendor:publish --provider="Spatie\LaravelPdf\PdfServiceProvider"
php artisan horizon:install
```

## 4. Configurar `.env`

```env
APP_NAME="Plataforma de Gestão Financeira"
APP_TIMEZONE="America/Sao_Paulo"
APP_LOCALE=pt_BR
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=wallet_core_local
DB_USERNAME=postgres
DB_PASSWORD=

QUEUE_CONNECTION=database  # ou redis se Horizon em uso
SESSION_DRIVER=database
CACHE_STORE=database

# Asaas (sandbox)
ASAAS_BASE_URL=https://sandbox.asaas.com/api/v3
ASAAS_API_KEY=__obtenha_no_painel_sandbox__
ASAAS_WEBHOOK_SECRET=__defina_e_replique_no_painel_asaas__

# Socialite — Google
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/oauth/google/callback"

# Socialite — Apple
APPLE_CLIENT_ID=
APPLE_CLIENT_SECRET=
APPLE_REDIRECT_URI="${APP_URL}/oauth/apple/callback"

# LGPD
LGPD_ANONYMIZATION_DEADLINE_DAYS=15
LGPD_FINANCIAL_RETENTION_YEARS=5
```

## 5. Criar database e rodar migrations

```bash
createdb wallet_core_local
php artisan migrate:fresh --seed
```

O seed cria:

- 1 SuperAdmin (`super@local`, senha `password`, 2FA off — ativar antes de operar wallets).
- 1 Team Matriz (`is_matriz = true`).
- 1 Gestor exemplo (`gestor@local`, senha `password`).
- 1 UsuárioFinal exemplo já vinculado ao Gestor.
- `PlatformLimit` defaults (mínimo R$ 50, cooldown 24h, splits 30/60/10, etc.).
- 3 conteúdos da Central de Educação Financeira de teste.

## 6. Construir frontend

```bash
npm run dev          # vite watch (desenvolvimento)
# OU
npm run build        # one-shot para verificar PWA manifest
```

## 7. Rodar Horizon + queue

```bash
# Em um terminal:
php artisan horizon
# Em outro:
php artisan schedule:work
```

## 8. Subir o app

```bash
php artisan serve
# OU usar o composer dev script existente:
composer run dev
```

Abra `http://localhost:8000`.

## 9. Painéis Filament

- **SuperAdmin**: `http://localhost:8000/super` (após o panel provider ser
  registrado em Phase 2 / tasks.md).
- **Gestor**: `http://localhost:8000/gestor`.
- **Usuário Final**: `http://localhost:8000/dashboard` (Livewire/Jetstream
  default).

## 10. Configurar webhook Asaas (sandbox)

1. Painel Asaas sandbox → Integrações → Webhooks.
2. URL: `https://<seu-tunnel>/webhook/asaas` (use `php artisan serve` + ngrok
   ou cloudflared para expor local).
3. Token (header `asaas-access-token`): cole exatamente o valor de
   `ASAAS_WEBHOOK_SECRET`.
4. Eventos: marque `PAYMENT_CONFIRMED`, `PAYMENT_REFUNDED`,
   `PAYMENT_CHARGEBACK_REQUESTED`.

## 11. Rodar testes — devem estar **vermelhos** no início (Principle III)

```bash
php artisan test --compact
```

O fluxo `/speckit-tasks` (próximo comando) vai gerar a lista de testes
failing-first que devem ser escritos ANTES da implementação. Espere bastante
vermelho no início — é por design.

Quando houver código, rodar focado:

```bash
php artisan test --compact tests/Feature/Webhook/Asaas/
php artisan test --compact --filter=SplitResolution
```

## 12. Pint antes de finalizar qualquer mudança

```bash
vendor/bin/pint --dirty --format agent
```

## 13. Smoke tests manuais (após Phase 2)

| Cenário | Como |
|---------|------|
| Tag-based signup | abrir `http://localhost:8000/signup/<code-do-seed>`; registrar; verificar `current_team_id` aponta para Team do Gestor seed |
| Transação retroativa | logar como UsuárioFinal seed; criar transação em mês -2; editar; verificar recálculo |
| Privacidade híbrida | logar como Gestor; abrir perfil do UsuárioFinal; verificar máscara monetária |
| Solicitar acesso monetário | Gestor solicita; logar como UsuárioFinal; aprovar; logar como Gestor; verificar monetário visível |
| Checkout sandbox | UsuárioFinal vai para `/checkout`; aplicar cupom seed; pagar com PIX sandbox |
| Webhook | usar Asaas sandbox "Simular Webhook" → ver `webhook_events` table populada + `Payment.status='confirmed'` |
| Hold 7 dias | rodar `php artisan tinker` → `Carbon::setTestNow(now()->addDays(8)); App\Jobs\PromoteWalletEntriesJob::dispatchSync();` → verificar `wallet_entries.status='available'` |
| Saque | logar como Gestor; cadastrar PIX; solicitar saque; logar como SuperAdmin; liquidar ticket |
| PDF | Usuário tira extrato — espere PDF estilizado com Tailwind |
| LGPD | UsuárioFinal pede deletion → ver `DeletionRequest` criada + job agendado |

## 14. Quando algo dá errado

- **Vite manifest error**: rodar `npm run build` ou `npm run dev`.
- **Filament panel 404**: verificar registro do PanelProvider em
  `bootstrap/providers.php`.
- **Webhook não chega**: verificar tunnel (ngrok) ativo + token bate com env.
- **PDF em branco**: Chromium não instalado; instalar via
  `npx playwright install chromium` ou usar dompdf fallback.
- **Money rounding bizarro**: garantir que toda soma usa `brick/money`, nunca
  `+ int` direto.
- **Cross-tenant leak**: rodar
  `php artisan test --compact tests/Feature/MultiTenant/` — deve estar verde.

## 15. Recursos de referência

- [`./plan.md`](./plan.md)
- [`./research.md`](./research.md)
- [`./data-model.md`](./data-model.md)
- [`./contracts/`](./contracts/)
- [`./spec.md`](./spec.md)
- [Constitution v2.0.0](../../.specify/memory/constitution.md)
- Laravel Boost MCP — `search-docs` (Principle VII)
