# Riscos & Follow-ups Conhecidos

**Branch**: `001-pwa-wallet-core`
**Aberto**: 2026-05-16 (revisão pós-Phase 1 Setup)
**Mantenedor**: atualizar este arquivo conforme cada item é fechado.

Lista viva de riscos / dívida técnica visíveis que **não bloqueiam Phase 2**, mas
precisam ser fechados antes de produção (ou em janelas específicas marcadas
abaixo). Itens aparecem ordenados por severidade × proximidade.

---

## ~~R15 — Spatie Permission `'teams' => false` por padrão~~ (FECHADO em Phase 2 Commit 1 + Commit 3)

**Resolução**: `'teams' => true` ativado em `config/permission.php` ANTES de
a migration Spatie rodar. Resultado: as tabelas `roles`, `model_has_roles`
e `model_has_permissions` carregam `team_id`. Assignments são per-team
(`model_has_roles.team_id` é NOT NULL e parte da PK composta — Spatie força
isso).

**Implicação documentada**: `super_admin` é assinado ao SuperAdmin via
`team_id = Matriz.id` em vez de globalmente. Checks de autorização em código
da app DEVEM usar `$user->is_super_admin` (flag boolean) como canônico, NÃO
`$user->hasRole('super_admin')` — pois `hasRole` requer contexto de team
explícito (via `PermissionRegistrar::setPermissionsTeamId`). A role Spatie
serve para agrupar permissões; o check de SuperAdmin é o flag.

**Histórico (preservado para auditoria)**:

**Severidade**: MEDIUM
**Janela de fix**: **OBRIGATÓRIO em T019** (RolesAndPermissionsSeeder, Phase 2)
**Onde**: `config/permission.php` linha do array `'teams' => false`

**Problema**: o config publicado pelo `php artisan vendor:publish` em T002 vem com
`'teams' => false`. Se a gente seedar roles em T019 nesse estado, um usuário com
role `gestor` na team A teria automaticamente role `gestor` na team B — vazamento
cross-tenant, viola Constitution Principle I (NON-NEGOTIABLE).

**Fix em T019**:

1. Mudar `'teams' => true` em `config/permission.php`.
2. Confirmar que `'team_foreign_key' => 'team_id'` (já é o default, OK).
3. Regenerar as migrations Spatie ou editar a migration `2026_05_16_040351_create_permission_tables.php` para incluir a coluna `team_id` nas tabelas `model_has_roles`, `model_has_permissions`, `roles` antes de rodar `php artisan migrate`.
4. Adicionar a seguinte linha **antes** de qualquer atribuição de role: `app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($team_id);`.
5. Test cross-tenant explícito: role `gestor` atribuído na team A não vale na team B.

**Detectado**: revisão R15 pós-Phase 1, 2026-05-16.

---

## R7 — Horizon gate vazio

**Severidade**: LOW
**Janela de fix**: **OBRIGATÓRIO antes de qualquer deploy non-local** (Phase Polish ou setup de produção)
**Onde**: `app/Providers/HorizonServiceProvider.php` método `gate()`

**Problema**: o método retorna `Gate::define('viewHorizon', fn($user) => in_array($user->email, []))`.
Em `local`, Horizon permite todos por padrão — sem impacto. Em `production`/`staging`,
NINGUÉM consegue acessar `/horizon` até preencher a lista.

**Fix**: substituir a lógica por checagem de role:

```php
Gate::define('viewHorizon', function ($user = null) {
    return $user?->is_super_admin === true;
});
```

Depende do FR-005 e do flag `is_super_admin` que vamos adicionar em T010.

**Detectado**: revisão R7 pós-Phase 1, 2026-05-16.

---

## R3 — `league/commonmark` 2 medium advisories

**Severidade**: LOW (atualmente sem exposição prática)
**Janela de fix**: **Phase Polish ou quando Laravel framework atualizar**
**Onde**: `composer.lock` (dependência transitiva via `laravel/framework`)

**Problema**: `composer audit` reporta 2 medium severity advisories:

- PKSA-21fb-n1x5-5nf7 (CVE-2026-33347): embed extension allowed_domains bypass.
- PKSA-2cx9-ynrq-qdk3 (CVE-2026-30838): DisallowedRawHtml bypass via whitespace.

Afetam `>=2.3.0, <=2.8.1`. A versão instalada está nessa faixa. Vem
transitivamente de `laravel/framework ^v12.53.0 requires league/commonmark ^2.7`.

**Por que é LOW para nós**: ambos exploits só fazem dano se a aplicação
renderiza **markdown vindo do usuário final**. V1 não tem markdown user-input
(nem em transações, metas, suporte WhatsApp ou em conteúdo da Central de
Educação — esse último é curado pelo SuperAdmin, com HTML pre-sanitizado).

**Fix**:

1. Tentar `composer update league/commonmark` — se Laravel framework permitir
   `^2.8.2+`, fix imediato.
2. Caso contrário, aguardar `laravel/framework` bumpar o constraint.
3. Como medida defensiva, NUNCA chamar `Str::markdown()` sobre input não
   confiável em V1.

**Detectado**: `composer audit` pós-T001, 2026-05-16.

---

## R9 — Sem traduções pt-BR

**Severidade**: LOW (UX, não funcional)
**Janela de fix**: **Phase Polish (T182+ ou novo)**
**Onde**: `lang/` não existe; `APP_LOCALE=pt_BR` no `.env`

**Problema**: Laravel faz fallback para mensagens em inglês quando o arquivo de
tradução pt_BR não existe. Erros de validação, password reset, etc. saem em
inglês — quebra a UX prometida pelo memory `user-language-preference`.

**Fix**:

```bash
composer require --dev caouecs/laravel-lang:^16
php artisan lang:add pt_BR
```

Ou criar manualmente `lang/pt_BR/{auth,validation,passwords,pagination}.php`
baseados nos defaults Laravel.

Filament 5 também tem traduções via `filament/translations` ou
`flowframe/laravel-trend` — verificar quando o painel for ativado em T024/T025.

**Detectado**: revisão R9 pós-Phase 1, 2026-05-16.

---

## R-Senha-Supabase — Senha do banco compartilhada em chat

**Severidade**: HIGH (operacional, não código)
**Janela de fix**: **Antes da próxima sessão / fim desta**
**Onde**: dashboard Supabase Project Settings → Database → Reset database password

**Problema**: a senha do projeto `sxhtzdkeusfofxjawnbw` foi colada em texto puro
no chat 2× em 2026-05-16. O conteúdo do chat fica gravado em telemetria.
Considerar a senha comprometida.

**Fix**:

1. Supabase dashboard → Reset database password → gerar nova.
2. Atualizar `DB_PASSWORD` no `.env` local com a nova senha (única alteração).
3. Confirmar que `php artisan db:show` ainda conecta.

**Detectado**: 2026-05-16 (avisado ao usuário no momento da partilha).

---

## Quando este arquivo deve mudar

- **Cada item fechado**: marcar como `~~Fechado em <SHA>~~` em vez de remover (histórico
  de auditoria).
- **Cada análise nova** (`/speckit-analyze` em revisões futuras): adicionar novos itens
  com a mesma estrutura.
- **Promotion para produção**: itens HIGH e MEDIUM precisam estar fechados antes
  do primeiro deploy non-local.
