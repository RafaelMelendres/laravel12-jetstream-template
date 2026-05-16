# Contract — Withdrawal Lifecycle

**Branch**: `001-pwa-wallet-core`
**Referência spec**: US-6, FR-030..034, FR-054, FR-055, EC02, EC04, EC05.

State machine de `Withdrawal` + invariantes da carteira.

## Estados

```text
[awaiting_matriz_payment] --confirm--> [settled]
                          --reject---> [rejected]
                          --cancel---> [canceled]   (apenas requester antes de settle)
```

Sem estado `pending` à parte: o saque é criado já em
`awaiting_matriz_payment` (a Action que cria já debita do wallet pelo modelo
"hold pessimista" — ver invariantes abaixo).

## Transições e ações

### `*` → `awaiting_matriz_payment` (criação)

**Quem**: Gestor ou Afiliado autenticado, via
`Actions\Withdrawals\RequestWithdrawal`.

**Pré-condições** (todas obrigatórias):

1. Requester tem `BankAccount` com `pix_key` cadastrado e válido (FR-032, EC02).
2. Saldo Disponível ≥ `amount_cents` (FR-033).
3. `amount_cents ≥ PlatformLimit('withdrawal_min_cents')` — default R$ 50
   (FR-054, EC04).
4. Última solicitação do requester foi há ≥ `PlatformLimit('withdrawal_cooldown_hours')`
   horas — default 24h (FR-055, EC05).
5. Requester tem 2FA ativo (FR-005).
6. Wallet ledger consistente (validação pessimista com `SELECT FOR UPDATE`).

**Side effects** (atômicos em transação DB):

- Cria `Withdrawal` em `awaiting_matriz_payment`.
- Snapshot do `BankAccount` em `bank_account_snapshot` JSONB (imutável daqui).
- Cria `WalletEntry` direction='debit', status='available' (debita imediato).
- Dispara `WithdrawalRequested` event.

**Rejeições antes de criar** (HTTP 422 + mensagem amigável):

- Sem PIX → modal de redirect para cadastro (EC02).
- Abaixo do mínimo → "Mínimo R$ 50,00. Você tem R$ X,XX disponível." (EC04).
- Dentro do cooldown → "Próximo saque permitido em HH:MM." (EC05).
- Acima do disponível → "Você tem R$ X,XX disponível." (FR-033).
- 2FA inativo → modal de ativação.

### `awaiting_matriz_payment` → `settled` (SuperAdmin liquida)

**Quem**: SuperAdmin via Filament `WithdrawalResource::Action('settle')`.

**Pré-condições**:

- Withdrawal está em `awaiting_matriz_payment`.
- Acting user tem `is_super_admin = true`.
- 2FA do SuperAdmin ativo (FR-005).

**Side effects**:

- `Withdrawal.status = 'settled'`
- `Withdrawal.settled_at = now()`
- `Withdrawal.settled_by_user_id = $superAdmin->id`
- A `WalletEntry` debit criada na requisição já cobre o débito; aqui marcamos
  `wallet_entry.status = 'withdrawn'`.
- Marca `wallet_entries available` linkadas (que financiaram o saque) com
  `status = 'withdrawn'` (consumidas).
- Dispara `WithdrawalSettled` event → notificação ao recipient.
- AuditLog `withdrawal_settled` com `correlation_id`.

### `awaiting_matriz_payment` → `rejected` (SuperAdmin rejeita)

**Quem**: SuperAdmin.

**Pré-condições**: status == `awaiting_matriz_payment` + 2FA ativo.

**Input**: motivo (string obrigatório, ≤ 500 chars).

**Side effects**:

- `Withdrawal.status = 'rejected'`
- `Withdrawal.rejected_at = now()`
- `Withdrawal.rejected_reason = $motivo`
- **Restaura saldo**: WalletEntry debit é revertida via nova entry credit de
  compensação (ou marcação `zeroed`).
- Dispara `WithdrawalRejected` event → notificação ao recipient.
- AuditLog `withdrawal_rejected`.

### `awaiting_matriz_payment` → `canceled` (requester cancela)

**Quem**: O próprio requester (Gestor ou Afiliado).

**Pré-condições**:

- Status == `awaiting_matriz_payment`.
- Withdrawal ainda não foi liquidado.
- Janela de cancelamento: até 1 hora após `requested_at` (anti-fraude — evita
  o requester cancelar e refazer para resetar cooldown).

**Side effects**: idem rejeição (restaura saldo).

## Estados terminais (sem saída)

- `settled` — saque concluído; só audit.
- `rejected` — recipient pode criar nova solicitação após cooldown.
- `canceled` — idem.

## Invariantes de carteira

1. **Sem dupla contagem**: para cada `Withdrawal` em `awaiting_matriz_payment`,
   existe **exatamente uma** `WalletEntry` debit com
   `source_withdrawal_id = withdrawal.id`.
2. **Reversão correta em reject/cancel**: a `WalletEntry` debit é compensada
   (não deletada — ledger é append-only).
3. **Disponível nunca negativo**:
   `SUM(credits available status='available') ≥ SUM(debits status='available')`.
4. **Pending intocável**: nenhuma `WalletEntry` com `status='pending'` pode
   ser referenciada por uma `Withdrawal` (FR-029).

## Concorrência

- Lock pessimista (`SELECT ... FOR UPDATE`) no Wallet ao iniciar a request.
- Cooldown verificado com lock para evitar race: duas requests simultâneas →
  segunda falha por cooldown.

## Testes obrigatórios

```text
tests/Feature/Withdrawal/
├── HappyPathRequestThenSettleTest.php
├── RejectsBelowMinimumTest.php              # EC04
├── RejectsWithinCooldownTest.php            # EC05
├── RejectsWithoutBankAccountTest.php        # EC02
├── RejectsAboveAvailableTest.php
├── RejectsWithoutTwoFactorTest.php          # FR-005
├── SuperAdminCanRejectAndRestoresBalanceTest.php
├── RequesterCanCancelWithinOneHourTest.php
├── RequesterCannotCancelAfterOneHourTest.php
├── ConcurrentRequestsLoseToCooldownTest.php
└── CrossTenantSettlementDeniedTest.php      # Principle I
```

## Métricas

- SC-008 — Withdrawal Settlement SLA: 95% dos `settled` em ≤ 1 dia útil.
  Dashboard SuperAdmin mostra "tickets > 1 dia útil" em vermelho.
