# Contract — Payment Split Resolution

**Branch**: `001-pwa-wallet-core`
**Referência spec**: FR-025 + Clarification Q1 (precedência travada 2026-05-15).

Resolve o split de comissão de um Payment confirmado. Saída: linhas em
`payment_splits` somando exatamente o valor bruto, com tag de qual nível de
precedência foi usado.

## Inputs

```text
Action: Actions\Payments\ResolveSplit
Input:
  payment: Payment (status='confirmed')
  payment->subscription->originating_gestor_team_id  (nullable)
  payment->subscription->originating_affiliate_user_id  (nullable)
  payment->applied_coupon  (nullable)
  Gestor team default split columns (on Team table, when originating_gestor_team is set):
    teams.default_split_super_admin_pct
    teams.default_split_gestor_pct
    teams.default_split_affiliate_pct
    (tri-state: all NULL → fall through to global; all NOT NULL → use; sum must be 100)
  PlatformLimit (global default — nível 3):
    split_super_admin_default_pct  (default 30)
    split_gestor_default_pct       (default 60)
    split_affiliate_default_pct    (default 10)
```

## Algoritmo

```text
function resolveSplit(Payment $payment): array<PaymentSplit> {
    $gross = Money::ofMinor($payment->gross_amount_cents, 'BRL');
    $recipients = [];

    // 1. Precedência: cupom > gestor > global.
    if ($payment->applied_coupon && $payment->applied_coupon->hasCustomSplit()) {
        $level = 'coupon';
        $sa_pct = $coupon->split_super_admin_pct;
        $gestor_pct = $coupon->split_gestor_pct;
        $aff_pct = $coupon->split_affiliate_pct;
    } else if ($team = $payment->subscription->originating_gestor_team
               && $team->default_split_super_admin_pct !== null) {
        $level = 'gestor_default';
        // O Gestor configura os 3 percentuais no Team dele (não no User).
        // Tri-state: ou os 3 são NULL (fall through), ou os 3 são NOT NULL.
        $sa_pct = $team->default_split_super_admin_pct;
        $gestor_pct = $team->default_split_gestor_pct;
        $aff_pct = $team->default_split_affiliate_pct;
    } else {
        $level = 'global_default';
        // PlatformLimits define default da plataforma
        $sa_pct = PlatformLimit::get('split_super_admin_default_pct'); // e.g., 30
        $gestor_pct = PlatformLimit::get('split_gestor_default_pct');  // e.g., 60
        $aff_pct = PlatformLimit::get('split_affiliate_default_pct');  // e.g., 10
    }

    // 2. Se não há Gestor na cadeia, gestor_pct vai para SuperAdmin.
    if (! $payment->subscription->originating_gestor_team_id) {
        $sa_pct += $gestor_pct;
        $gestor_pct = 0;
    }
    // 3. Se não há Afiliado na cadeia, aff_pct vai para SuperAdmin.
    if (! $payment->subscription->originating_affiliate_user_id) {
        $sa_pct += $aff_pct;
        $aff_pct = 0;
    }

    // Soma deve ser 100 — invariante validado por test.
    assert($sa_pct + $gestor_pct + $aff_pct === 100);

    // 4. Allocate via largest-remainder para garantir soma exata.
    $allocations = $gross->allocate([$sa_pct, $gestor_pct, $aff_pct]);
    // $allocations[0] -> SuperAdmin (sempre presente)
    // $allocations[1] -> Gestor (zero se gestor_pct=0)
    // $allocations[2] -> Afiliado (zero se aff_pct=0)

    // 5. Criar PaymentSplit rows (skip zero rows).
    $recipients[] = makeSplit(
        role: 'super_admin',
        user: matrizSuperAdmin(),
        percentage: $sa_pct,
        amount: $allocations[0],
        level: $level,
    );
    if ($gestor_pct > 0) {
        $recipients[] = makeSplit(
            role: 'gestor',
            user: $payment->subscription->originating_gestor_team->owner,
            percentage: $gestor_pct,
            amount: $allocations[1],
            level: $level,
        );
    }
    if ($aff_pct > 0) {
        $recipients[] = makeSplit(
            role: 'affiliate',
            user: $payment->subscription->originating_affiliate_user,
            percentage: $aff_pct,
            amount: $allocations[2],
            level: $level,
        );
    }
    return $recipients;
}
```

## Invariantes (testes)

1. **Soma exata**: `SUM(payment_splits.amount_cents) === payment.gross_amount_cents`.
2. **Sem split negativo**: cada `amount_cents ≥ 0`.
3. **SuperAdmin sempre presente**: pelo menos uma linha com `recipient_role='super_admin'`.
4. **Precedência respeitada**: para cada cenário:
   - Cupom com split → `precedence_level='coupon'`.
   - Gestor com default + cupom sem split → `precedence_level='gestor_default'`.
   - Nenhum dos dois → `precedence_level='global_default'`.
5. **Sem Gestor na cadeia**: `gestor_pct` re-roteado para `super_admin`.
6. **Sem Afiliado na cadeia**: `aff_pct` re-roteado para `super_admin`.

## Casos de teste obrigatórios (`SplitResolutionTest.php`)

| Caso | Cupom split? | Gestor na cadeia? | Gestor default? | Afiliado na cadeia? | Precedence esperado | Distribuição (sa/gestor/aff) |
|------|--------------|-------------------|-----------------|---------------------|---------------------|------------------------------|
| C1   | Sim 10/70/20 | Sim | * | Sim | coupon | 10/70/20 |
| C2   | Não | Sim | Sim 30/60/10 | Sim | gestor_default | 30/60/10 |
| C3   | Não | Sim | Não | Sim | global_default | 30/60/10 (default) |
| C4   | Não | Sim | Sim 30/60/10 | Não | gestor_default | **40**/60/0 (aff vira sa) |
| C5   | Não | Não | — | Sim | global_default | 90/0/10 |
| C6   | Não | Não | — | Não | global_default | 100/0/0 |
| C7   | Cupom split + gestor_default + ambos atribuídos | Sim 50/30/20 | Sim 20/70/10 | Sim | coupon | 50/30/20 (cupom vence) |
| C8   | Rounding edge: R$ 100,00 split 33/33/34 | Sim | * | Sim | * | 33/33/34 centavos (largest-remainder) |
| C9   | Rounding edge: R$ 1,00 split 50/50/0 com aff ausente | Sim | * | Não | * | 100/0/0 (aff vira sa); 1,00 inteiro para sa |

## Configuração default

Seed inicial em `PlatformLimitSeeder`:

```php
PlatformLimit::set('split_super_admin_default_pct', 30);
PlatformLimit::set('split_gestor_default_pct',      60);
PlatformLimit::set('split_affiliate_default_pct',   10);
```

Editável só pelo SuperAdmin via Filament Resource `PlatformLimitResource`.
