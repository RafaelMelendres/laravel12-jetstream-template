# Contract — Domain Events

**Branch**: `001-pwa-wallet-core`

Eventos internos que atravessam módulos. Implementados via Laravel Events +
Listeners. Cada evento tem: payload, listeners obrigatórios, side-effects, e
quem dispara.

## Lista de eventos

| Evento | Disparado por | Listeners | Side-effects |
|--------|---------------|-----------|--------------|
| `App\Events\PaymentConfirmed` | `ProcessAsaasWebhookJob` quando Payment vira `confirmed` | `ResolveSplitListener`, `CreatePendingWalletEntriesListener`, `ActivateSubscriptionListener`, `AwardFirstPaymentTrophyListener` | Cria PaymentSplit + WalletEntry pending; ativa Subscription; pode gerar trophy |
| `App\Events\PaymentRefunded` | Webhook job | `ZeroOutWalletEntriesListener`, `CancelSubscriptionListener` (se aplicável) | Zera entries pending; cancela subscription se em período de teste |
| `App\Events\PendingWalletEntriesPromoted` | `PromoteWalletEntriesJob` (cron horário) | `NotifyWalletAvailabilityListener` | Notifica recipients que seu saldo virou disponível |
| `App\Events\WithdrawalRequested` | `Actions\Withdrawals\RequestWithdrawal` | `NotifySuperAdminWithdrawalTicketListener`, `DeductWalletAvailableListener` | Cria ticket; debita wallet |
| `App\Events\WithdrawalSettled` | `Actions\Withdrawals\SettleWithdrawal` | `NotifyWithdrawalRecipientListener`, `AppendWalletDebitListener` | Notifica destinatário; registra debit row |
| `App\Events\WithdrawalRejected` | `Actions\Withdrawals\RejectWithdrawal` | `RestoreWalletAvailableListener`, `NotifyWithdrawalRecipientListener` | Restaura saldo; notifica |
| `App\Events\MonetaryAccessRequested` | `Actions\Gestor\RequestMonetaryAccess` | `NotifyUsuarioFinalAccessRequestListener` | Envia notificação ao Usuário Final |
| `App\Events\MonetaryAccessGranted` | `Livewire\MonetaryAccessApproval@grant` | `RecordAuditMonetaryGrantListener`, `NotifyGestorAccessGrantedListener` | Audit log (FR-019); notifica Gestor |
| `App\Events\MonetaryAccessRevoked` | `Livewire\MonetaryAccessApproval@revoke` | `RecordAuditMonetaryRevokeListener`, `InvalidateGestorCachedAccessListener` | Audit log; invalida cache |
| `App\Events\GestorBlocked` | `Actions\Admin\BlockGestor` | `MigrateGestorUsersToMatrizListener`, `RecordAuditGestorBlockListener`, `NotifyBlockedGestorListener` | Migra users invisivelmente (FR-039); audit; notifica Gestor |
| `App\Events\TransactionMutated` | `Transaction::saved`/`deleted` observer | `RecalculateMonthlyClosesListener` | Re-calcula MonthlyClose para meses ≥ `occurred_at` |
| `App\Events\GoalAchieved` | `Actions\Goals\UpdateProgress` quando accumulated ≥ target | `AwardGoalTrophyListener`, `NotifyGestorForPraiseButtonListener` | Trophy; sinaliza para botão de elogio |
| `App\Events\BudgetThresholdCrossed` | `CaoDeGuardaAlertJob` | `NotifyUserBudgetWarningListener` | Notificação push/email (FR-045) |
| `App\Events\DeletionRequested` | `Livewire\Account\RequestDeletion` | `ScheduleAnonymizationListener`, `NotifyUserDeletionScheduledListener` | Agenda `AnonymizeUserPiiJob` para 15 dias |
| `App\Events\UserAnonymized` | `AnonymizeUserPiiJob` ao terminar | `RecordAuditAnonymizationListener`, `NotifyUserAnonymizationDoneListener` | Audit (FR-053) |
| `App\Events\WrappedGenerated` | `GenerateWrappedJob` | `NotifyUserWrappedReadyListener` | Notifica usuário |

## Convenções

- Todos os eventos são **post-condition** (disparados *depois* da transação DB).
- Listeners que mutam estado são `ShouldQueue` (não bloqueiam o request).
- Listeners de notificação são `ShouldQueue` na fila `notifications`.
- Listeners de audit são síncronos (na mesma transação) quando a regulação exige
  (LGPD, financeiro). Usam `RecordAuditEntry` action.

## Erros e dead-letter

- Listener `ShouldQueue` que falhar 3 vezes vai para `failed_jobs`; alerta
  SuperAdmin via Horizon.
- Eventos críticos (`PaymentConfirmed`, `PaymentRefunded`, `WithdrawalSettled`)
  têm reconciliação diária (`ReconcileDailyJob`) que detecta divergências entre
  webhooks recebidos e estado do DB.

## Quem NÃO é evento (chamadas diretas)

- `Actions\Payments\ResolveSplit` é uma **action** invocada por listener, não um
  evento.
- Filament `Action`s do Gestor/SuperAdmin chamam `Actions\` diretamente; o
  evento é gerado pela Action ao final.

## Test discipline

- Cada listener tem feature test que dispara o evento via `Event::fake([Event::class])`
  / `Event::assertDispatched(Event::class)`.
- Para eventos que devem evitar duplicação (Webhook idempotência), test
  verifica que dispatch duplo cria efeito único.
