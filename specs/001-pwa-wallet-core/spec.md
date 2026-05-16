# Feature Specification: PWA Wallet Core — Multi-Tenant Finance Platform (V1 + Sales Upgrade)

**Feature Branch**: `001-pwa-wallet-core`
**Created**: 2026-05-15
**Status**: Draft
**Input**: User description: SDD brief for "Plataforma de Gestão Financeira B2B2C com Marketing Integrado" (V1 + Upgrade de Vendas), plus the directive to build on the existing Jetstream user/team/auth scaffolding rather than reinvent it.

## Clarifications

### Session 2026-05-15

- Q: Precedência das regras de split de comissão entre níveis global, por Gestor e por Cupom? → A: Opção A — split do Cupom vence; senão, padrão do Gestor; senão, padrão global do SuperAdmin.
- Q: Quais combinações de papéis (SuperAdmin / Gestor / Afiliado / UsuárioFinal) são permitidas por usuário? → A: Opção A — SuperAdmin xor Gestor; Afiliado coexiste livremente com UsuárioFinal; Afiliado+Gestor exige aprovação explícita e auditada do SuperAdmin.
- Q: Política de retenção / direito ao esquecimento (LGPD)? → A: Opção D — tiered: PII anonimizado sob demanda; registros financeiros (transações, pagamentos, wallet entries, saques) retidos 5 anos para obrigação fiscal/CDC; métricas agregadas anonimizadas mantidas indefinidamente para BI/CS.
- Q: Limites antiabuso de saque (mínimo, cooldown, teto)? → A: Opção A — mínimo R$ 50,00 por saque; cooldown de 24h entre solicitações do mesmo destinatário; sem teto superior além da Saldo Disponível.
- Q: Como tratar webhooks do Asaas (duplicação, ordem, assinatura)? → A: Opção A — idempotência por `payment_id` e `refund_id`; verificação obrigatória da assinatura HMAC; tolerância a chegada fora de ordem (estado canônico da fatura é a fonte da verdade, não a sequência de eventos).

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Multi-Tenant Onboarding via Tagged Signup Links (Priority: P1)

A prospective end user clicks an invitation/signup URL carrying a tag that identifies the
originating Gestor or Afiliado. The system creates the user's account, attaches them to
that Gestor's tenant wallet (or attributes the affiliate referral), and starts the
onboarding flow. If no tag is present, the user is silently attached to the platform's
default tenant ("Matriz").

**Why this priority**: Without tag-based attribution there is no B2B2C distribution
model. This is the seam that makes every other feature multi-tenant.

**Independent Test**: Open three distinct URLs — one with a Gestor tag, one with an
Afiliado tag, one with no tag — complete signup on each; verify the resulting accounts
are bound to the Gestor wallet, attributed to the Afiliado, and attached to Matriz
respectively.

**Acceptance Scenarios**:

1. **Given** a Gestor-tagged signup URL, **When** the end user completes registration,
   **Then** the account is bound to that Gestor's tenant and the Gestor sees the user
   in their wallet.
2. **Given** an Afiliado-tagged signup URL, **When** the end user completes
   registration, **Then** the user is attached to the Matriz tenant for service AND the
   Afiliado is recorded as the referrer for future commission attribution.
3. **Given** a signup URL with no tag, **When** the user registers, **Then** the user is
   silently attached to the Matriz tenant and no Gestor/Afiliado attribution is recorded.
4. **Given** an invalid or expired tag, **When** the user attempts to register, **Then**
   the system falls back to Matriz attribution and does not show an error to the user.

---

### User Story 2 — End-User Financial Core (Goals, Transactions, Monthly Carryover) (Priority: P1)

A signed-in end user creates one or more financial goals (name + target amount), defines
an emergency-reserve target, registers daily income/expense transactions, and sees their
month-to-month balance evolve. They can edit or delete past transactions, including
across previous months, and the system recalculates every affected month so the current
balance stays consistent.

**Why this priority**: This is the product's reason to exist for the end user. Nothing
else delivers value without it.

**Independent Test**: A user account (created manually) can register at least one goal,
log income and expenses across at least two months, edit a transaction from a prior
month, and observe that the current-month balance recalculates correctly.

**Acceptance Scenarios**:

1. **Given** a first-time user, **When** they finish onboarding, **Then** they have at
   least one goal and one emergency-reserve target recorded.
2. **Given** a user with transactions in month M-3, **When** they edit the value of a
   transaction in month M-3, **Then** the system recalculates the closing balance of
   months M-3, M-2, M-1, and the live balance of the current month M.
3. **Given** a transaction that is part of a multi-installment purchase, **When** the
   user edits or deletes it, **Then** the system asks whether the change applies to
   this installment only or to all future installments and behaves accordingly.
4. **Given** the close of a month, **When** the user opens the app on the next month,
   **Then** any positive leftover ("sobra") from the prior month is carried forward as
   an opening balance.

---

### User Story 3 — Privacy-Hybrid Gestor Panel with Monetary-Access Request (Priority: P1)

A signed-in Gestor opens their tenant wallet and sees, by default, only engagement
signals for each end user: last-access heatmap (quente/frio), percentage progress on
goals, trophy counts, and the ability to send a praise message. To see actual amounts,
the Gestor sends a "Solicitação de Acesso Monetário" to a specific end user; the user
must explicitly approve via a button before the Gestor can view monetary detail, and the
approval can be revoked.

**Why this priority**: Privacy is non-negotiable for end-user trust in a B2B2C product;
the Gestor's role must add value via engagement without exposing private financial
detail by default.

**Independent Test**: A Gestor logs in and sees only engagement data for their wallet.
They send a monetary-access request to one user; until that user taps "Aprovar", the
Gestor cannot see amounts. After approval, amounts become visible. Revoking removes
visibility.

**Acceptance Scenarios**:

1. **Given** a Gestor and a user in their wallet, **When** the Gestor opens the user's
   profile, **Then** only engagement and % goal progress are visible, never amounts.
2. **Given** the Gestor has requested monetary access and the user has not yet acted,
   **When** the Gestor opens the user's profile, **Then** monetary fields remain masked
   and the request is shown as "Pending".
3. **Given** the user taps "Aprovar Acesso Monetário", **When** the Gestor refreshes the
   user's profile, **Then** monetary detail is now visible and the audit log records
   the grant.
4. **Given** monetary access was granted, **When** the user revokes it, **Then** the
   Gestor immediately loses visibility on the next page load.

---

### User Story 4 — Subscription Purchase via Payment Gateway with Coupon Engine (Priority: P2)

A logged-in (or guest) end user enters the subscription page (often arriving via an
Afiliado or Gestor link), optionally applies a coupon code, and completes payment via
PIX or credit card through the platform's payment gateway. The discount is computed
before the gateway charge is generated, so the gateway processes the discounted amount.

**Why this priority**: This unlocks the revenue stream. P2 because the V1 core (Stories
1-3) can be operated as a free platform during early validation.

**Independent Test**: Three guest checkouts: one with no coupon (full price charged),
one with a percentage coupon (discounted price charged), one with an invalid coupon
(checkout proceeds at full price after rejecting the code). All three result in valid
subscription records.

**Acceptance Scenarios**:

1. **Given** an end user on the subscription page via an Afiliado link with coupon
   `PRIMEIRACOMPRA`, **When** they apply the coupon and complete payment, **Then** the
   gateway charges the discounted amount AND the payment record carries the Afiliado
   attribution and the coupon's commission rules.
2. **Given** a percentage-based coupon, **When** applied at checkout, **Then** the
   displayed total drops by the configured percentage before payment is initiated.
3. **Given** a fixed-amount coupon larger than the subscription price, **When** applied,
   **Then** the charge is reduced to a non-negative minimum (zero or a configured floor)
   and never produces a negative invoice.
4. **Given** an expired or invalid coupon code, **When** the user attempts to apply it,
   **Then** the system rejects the code with a clear message and the user can still
   complete checkout at full price.
5. **Given** payment confirmation arrives from the gateway, **When** the system
   processes the webhook, **Then** the subscription becomes active and the
   commission-split process (Story 5) begins.

---

### User Story 5 — Commission Split and Wallet with 7-Day Hold (Lei dos 7 Dias) (Priority: P2)

When a paid subscription is confirmed, the system divides the received amount according
to the configured percentages for SuperAdmin, the originating Gestor (if any), and the
originating Afiliado (if any). The recipients' shares enter their Carteira Digital as
"Saldo Pendente" and are automatically promoted to "Saldo Disponível" exactly on the
8th day after the payment confirmation.

**Why this priority**: This is the revenue-sharing mechanism that motivates Gestores and
Afiliados to distribute the platform. P2 because Story 4 must exist first for any money
to split.

**Independent Test**: Confirm a paid subscription with a known commission split,
inspect the Gestor's and Afiliado's wallets immediately (expect "Saldo Pendente"),
advance the system clock 8 days, and verify the balance has moved to "Saldo Disponível".

**Acceptance Scenarios**:

1. **Given** a confirmed payment of R$ 100,00 with a configured split of 70% Gestor,
   20% Afiliado, 10% SuperAdmin, **When** the system processes the confirmation,
   **Then** the three wallets each show their respective share as "Saldo Pendente".
2. **Given** the Gestor's wallet contains a "Saldo Pendente" entry, **When** the Gestor
   attempts to request a withdrawal of that amount, **Then** the system prevents the
   withdrawal and surfaces the hold period.
3. **Given** 8 days have elapsed since payment confirmation, **When** the recipient
   opens their wallet, **Then** the previously-pending entry has moved to "Saldo
   Disponível" and is eligible for withdrawal.
4. **Given** a refund or chargeback is reported by the gateway during the 7-day hold,
   **When** the system processes the refund, **Then** the corresponding "Saldo
   Pendente" entries are zeroed in every recipient's wallet, no withdrawal is allowed
   on those amounts, and an audit entry is recorded.

---

### User Story 6 — Manual Withdrawal Request with SuperAdmin Settlement (Priority: P2)

A Gestor or Afiliado registers their PIX bank-data, then requests a withdrawal of any
amount up to their "Saldo Disponível". The system deducts the amount from the wallet
and creates a ticket in status "Aguardando Pagamento da Matriz". The SuperAdmin pays
externally (their own PIX), then marks the ticket "Confirmar Pagamento" in the panel,
which transitions the ticket to "Concluído" and writes the outflow to the recipient's
wallet ledger.

**Why this priority**: Closes the money loop end-to-end. P2 because it depends on
Story 5 having delivered "Saldo Disponível".

**Independent Test**: A Gestor with available balance and registered PIX details
requests a withdrawal; the SuperAdmin sees the ticket, marks it paid; the Gestor's
wallet shows the deduction in the ledger and the ticket status is "Concluído".

**Acceptance Scenarios**:

1. **Given** a Gestor with R$ 200 in "Saldo Disponível" and registered PIX details,
   **When** they request a R$ 150 withdrawal, **Then** the wallet shows R$ 50 available
   and a ticket with status "Aguardando Pagamento da Matriz" appears in the SuperAdmin
   panel.
2. **Given** the SuperAdmin marks the ticket "Confirmar Pagamento", **When** the action
   completes, **Then** the ticket status becomes "Concluído", the recipient's ledger
   records the outflow, and a notification is delivered to the recipient.
3. **Given** a recipient has no PIX details registered, **When** they attempt to
   request a withdrawal, **Then** the system blocks the action and opens a modal
   prompting them to register their bank data first.
4. **Given** a recipient requests a withdrawal larger than their "Saldo Disponível",
   **When** they submit, **Then** the request is rejected and the available amount is
   restated.

---

### User Story 7 — PDF Reports with SuperAdmin-Toggled Permissions (Priority: P3)

End users export a monthly transaction statement and Gestores export a wallet/commission
statement as a `.pdf` file, when (and only when) the SuperAdmin has globally enabled the
relevant export permission. The SuperAdmin can also export global platform reports.

**Why this priority**: Useful for accountability and audit but not required for the
money flow itself.

**Independent Test**: With PDF export disabled globally, neither an end user nor a
Gestor sees a working export button. Enable the toggle and confirm both can download
formatted PDFs with the expected content.

**Acceptance Scenarios**:

1. **Given** the SuperAdmin has enabled "Exportar Extrato Mensal (Usuário Final)",
   **When** the end user closes a month and taps "Baixar Extrato PDF", **Then** the
   system compiles entradas, saídas, and goal status for the month and returns a
   downloadable PDF.
2. **Given** the SuperAdmin has enabled "Exportar Extrato de Comissões (Gestor)",
   **When** the Gestor opens their wallet and taps "Exportar PDF", **Then** the wallet
   ledger for the requested period is rendered as a downloadable PDF.
3. **Given** a month with no transactions for the user, **When** they request the PDF,
   **Then** the document is still generated and displays a friendly empty-state message
   instead of an error.
4. **Given** the SuperAdmin disables the toggle, **When** any non-SuperAdmin user
   refreshes the export page, **Then** the export action becomes unavailable.

---

### User Story 8 — Delinquency Protection (Silent Migration to Matriz) (Priority: P3)

When the SuperAdmin blocks a Gestor (typically because the Gestor is inadimplente on
their own infrastructure subscription), the end users in that Gestor's wallet are
silently re-attached to the Matriz tenant so their access continues without
interruption. End users see no banner, no logout, and no service degradation.

**Why this priority**: Protects end-user trust during commercial disputes between
SuperAdmin and Gestor; failure of this story is reputationally damaging but not
launch-blocking.

**Independent Test**: With a Gestor wallet containing N users, the SuperAdmin clicks
"Bloquear Gestor"; verify each end user can still log in, see their goals and
transactions, and contact a (default Matriz) support channel.

**Acceptance Scenarios**:

1. **Given** a Gestor with 3 end users in their wallet, **When** the SuperAdmin blocks
   the Gestor, **Then** each end user's tenant attribution silently changes to Matriz
   and no service interruption is observable to those users.
2. **Given** a Gestor was blocked and later reactivated, **When** the SuperAdmin
   restores the Gestor, **Then** the original end users are reattached to that Gestor
   only if the SuperAdmin explicitly confirms the reattachment (no automatic
   reattachment).
3. **Given** a blocked Gestor, **When** they attempt to log in, **Then** the system
   informs them of the block and points them to the SuperAdmin support channel.

---

### User Story 9 — "Em Breve" Markers for Future Marketing Channels (Priority: P3)

The SuperAdmin panel displays the buttons for "E-mail Marketing" and "WhatsApp" with a
visually disabled state and an "Em Breve" badge, so the placement and visual identity
of the future capability are established without committing to the underlying delivery
provider in V1.

**Why this priority**: Pure UX scaffolding; can ship after the money loop.

**Independent Test**: The SuperAdmin sees the two buttons in their dashboard, both are
visibly disabled, hovering or tapping shows an "Em Breve" tooltip, and no requests are
fired.

**Acceptance Scenarios**:

1. **Given** the SuperAdmin is on their dashboard, **When** the page renders, **Then**
   "E-mail Marketing" and "WhatsApp" buttons appear in the disabled state with an "Em
   Breve" badge.
2. **Given** the disabled buttons, **When** the SuperAdmin taps them, **Then** no
   network request fires and a tooltip or modal explains the feature is upcoming.

---

### Edge Cases

- **Refund during 7-day hold (EC01)**: A gateway-reported refund or chargeback during
  the hold zeros every recipient's "Saldo Pendente" tied to that payment and prevents
  withdrawal. Refund AFTER the hold (when funds are already "Disponível" or already
  withdrawn) is out of scope for V1 and must be handled manually by the SuperAdmin.
- **Withdrawal without bank data (EC02)**: The withdrawal action is blocked at the UI
  level and a modal directs the recipient to register PIX details first.
- **Withdrawal under minimum (EC04)**: Attempts below the configured minimum (default
  R$ 50,00) are rejected with a clear message naming the minimum and the user's
  current Saldo Disponível.
- **Withdrawal during cooldown (EC05)**: Attempts within the 24-hour cooldown window
  are rejected and the UI shows the remaining time until the next eligible request.
- **PDF for an empty month (EC03)**: The PDF is generated with a friendly empty-state
  message ("Nenhuma movimentação registrada neste período. O mês foi tranquilo!")
  instead of failing.
- **Tag attribution ambiguity**: If a URL carries both a Gestor tag and an Afiliado
  tag, Gestor attribution wins for tenant binding and Afiliado attribution is recorded
  only for the commission/referral attribution.
- **Tag for a blocked Gestor**: A signup URL bound to a currently-blocked Gestor falls
  back to Matriz attribution and silently records the original Gestor tag for audit.
- **Concurrent edits to a parcelamento**: If two devices edit the same parcelamento at
  once, the system applies last-write-wins to the affected installments and shows the
  latest values on next refresh.
- **Negative monthly carryover**: If the user closes a month in deficit, the carryover
  to the next month is zero (never negative), and the deficit is logged as a warning
  in the closing summary.
- **Onboarding abandonment**: A user who creates an account but does not complete
  onboarding (no first goal) is allowed to log in and resume; the system does not
  block access on incomplete onboarding.
- **Two-factor requirement for SuperAdmin/Gestor**: SuperAdmin and Gestor roles MUST
  have 2FA enabled before they can manage wallets or trigger withdrawals; end users
  may but are not required to.
- **PWA offline behavior**: If the device is offline, transaction entries created
  locally are queued and submitted on reconnect; goals and balances reflect the
  last-known synced state until reconnection.
- **Webhook with invalid signature (EC06)**: Discarded after logging the truncated
  payload; no wallet/subscription state mutates; an audit entry is created. The
  SuperAdmin MUST be alerted if invalid-signature webhooks exceed a configurable
  hourly threshold (potential intrusion attempt).
- **Duplicate webhook (EC07)**: Acknowledged with success but produces no state
  change beyond the original processing; the duplicate is recorded with a
  reference to the original event id for audit.
- **Out-of-order webhook (EC08)**: A REFUND or CHARGEBACK arriving before its
  corresponding PAID is parked in a pending-events buffer and reconciled once the
  PAID is observed (or the buffer is purged after the gateway's retry window
  elapses, with an audit alert).

## Requirements *(mandatory)*

### Functional Requirements

#### Core Platform & Multi-Tenant Onboarding

- **FR-001**: The system MUST be delivered as a responsive, mobile-first Progressive
  Web App installable on iOS and Android.
- **FR-002**: The system MUST allow account creation and login via email/password and
  via social login (Google and Apple), reusing the existing user/authentication
  scaffolding present in the codebase.
- **FR-003**: The system MUST route a signup URL with a Gestor tag to bind the new
  user to that Gestor's tenant wallet, an Afiliado tag to record affiliate attribution
  while attaching the user to Matriz, and a missing/invalid/expired tag to silently
  attach the user to Matriz.
- **FR-004**: The system MUST enforce that every user-owned record (goals,
  transactions, reserves, trophies, wallet entries) is scoped to its owning tenant and
  MUST deny cross-tenant reads and writes.
- **FR-005**: Users in the SuperAdmin role, users in the Gestor role, and any user
  carrying the Afiliado capability MUST have two-factor authentication active before
  performing wallet-affecting actions (split configuration, coupons that carry a
  custom split, withdrawals, settlement confirmation). The wording is keyed to the
  canonical three-role model from the constitution Principle II — Afiliado is a
  capability, not a fourth canonical role (see plan.md → Complexity Tracking and
  research.md D-01).
- **FR-048**: The system MUST enforce role-combination rules at the action layer
  (not only in the UI): a single user MUST NOT simultaneously hold SuperAdmin and
  Gestor roles; a single user MUST NOT simultaneously hold Afiliado and Gestor roles
  unless a SuperAdmin-issued, audited dual-role approval exists for that user. Any
  attempt to assign a forbidden combination MUST be rejected and recorded in the
  audit log.

#### End-User Financial Core

- **FR-006**: End users MUST be able to create one or more goals (name + target
  amount) and define an emergency-reserve target during onboarding and afterward.
- **FR-007**: End users MUST be able to record income and expense transactions on any
  date, including past dates.
- **FR-008**: End users MUST be able to edit or delete any of their transactions,
  including past-month transactions; the system MUST recalculate every affected
  month's closing balance and the current live balance after such an edit.
- **FR-009**: When editing or deleting a transaction that belongs to a multi-installment
  purchase, the system MUST prompt the user to choose between "this installment only"
  and "this and all future installments", and apply the choice accordingly.
- **FR-010**: At month close, the system MUST carry any non-negative leftover into the
  next month as an opening balance; deficits MUST roll forward as zero (never as
  negative carryover).
- **FR-011**: The system MUST produce an engaging month-close summary ("Wrapped"-style)
  highlighting the user's progress on goals and emergency reserve.
- **FR-012**: The system MUST award trophies and constancy rewards for sustained
  active use and goal achievement, and surface them in the user's profile.
- **FR-013**: The system MUST offer a "Posso Comprar?" simulator that previews the
  impact of a hypothetical purchase on the user's current goals and reserve.
- **FR-014**: End users MUST be able to recover their password autonomously from the
  login screen.
- **FR-015**: End users MUST be able to request support, the request being routed to
  the WhatsApp contact of their owning Gestor (or to Matriz if attached to Matriz).

#### Privacy & Gestor Panel

- **FR-016**: A Gestor's view of any end user in their wallet MUST default to
  engagement-only signals (last access, % goal progress, trophy counts) and MUST mask
  all monetary amounts.
- **FR-017**: A Gestor MUST be able to send a "Solicitação de Acesso Monetário" to a
  specific user; the user MUST receive an explicit prompt and MUST act on it (approve
  or reject) before any monetary data is revealed.
- **FR-018**: The end user MUST be able to revoke a previously granted monetary
  access at any time; revocation MUST take effect by the next page load for the
  Gestor.
- **FR-019**: Every grant and revocation of monetary access MUST be recorded in an
  immutable audit log visible to the SuperAdmin.
- **FR-020**: A Gestor MUST be able to send a "Botão de Elogio" praise message to any
  user in their wallet who has met a goal, without requiring monetary access.

#### Subscription Sales, Coupons & Wallet

- **FR-021**: The system MUST integrate with the configured payment gateway (Asaas)
  to charge subscriptions via PIX or credit card.
- **FR-022**: The system MUST support coupons created by SuperAdmin, Gestor, or
  Afiliado, expressed as either a percentage discount or a fixed-amount discount,
  with optional validity windows and usage caps.
- **FR-023**: Coupons MUST be applied at checkout BEFORE the gateway charge is
  created, so the gateway processes only the discounted amount.
- **FR-024**: A coupon discount MUST NOT cause the final charge to be negative; a
  coupon larger than the price MUST cap the charge at a configurable floor (default
  zero) rather than refunding the difference.
- **FR-025**: On confirmed payment, the system MUST split the gross amount across
  SuperAdmin, originating Gestor (if any), and originating Afiliado (if any) using
  configured commission percentages, resolved by this precedence: (1) the applied
  Coupon's split (if the Coupon defines one) takes priority; otherwise (2) the
  originating Gestor's default split (if defined on the Gestor); otherwise (3) the
  global SuperAdmin default split. If neither a Gestor nor an Afiliado participates in
  the attribution chain, 100% of the gross MUST be routed to the SuperAdmin's wallet.
  The system MUST persist the per-line split (including which precedence level was
  used) as part of the payment record.
- **FR-026**: Each non-zero recipient share MUST be created in the recipient's wallet
  as a "Saldo Pendente" entry referencing the source payment.
- **FR-027**: Exactly 8 days after a payment's confirmation timestamp, every related
  "Saldo Pendente" entry MUST be converted to "Saldo Disponível" automatically and
  atomically.
- **FR-028**: A refund or chargeback reported by the gateway during the 7-day hold
  MUST zero every related "Saldo Pendente" entry and MUST prevent any withdrawal of
  those amounts.
- **FR-029**: A Gestor or Afiliado MUST NOT be able to request a withdrawal of any
  "Saldo Pendente" entry.
- **FR-056**: Every inbound webhook from the payment gateway MUST be authenticated
  by verifying the gateway-provided HMAC signature against a shared secret stored
  outside source control. Webhooks failing signature verification MUST be rejected,
  logged with their payload truncated, and MUST NOT mutate any wallet, payment, or
  subscription state.
- **FR-057**: Webhook processing MUST be idempotent. The system MUST deduplicate
  incoming events by their gateway-issued identifiers (at minimum `payment_id` for
  payment-confirmation events and `refund_id` for refund/chargeback events).
  Receiving the same event identifier more than once MUST result in at most one
  state mutation; subsequent receipts MUST acknowledge with success but produce no
  side effects.
- **FR-058**: Webhook processing MUST tolerate out-of-order delivery. The canonical
  state of a payment (e.g., PAID, REFUNDED, FAILED) MUST be derived from the
  gateway's authoritative payment status, not from the arrival sequence of events.
  A late-arriving "PAID" after a "REFUNDED" MUST be ignored; an early-arriving
  "REFUNDED" before a "PAID" MUST be queued and resolved once the corresponding
  payment is observed.
- **FR-059**: Webhook receipt, verification result, idempotency decision, and
  resulting state transition MUST each be recorded in the audit log with a
  correlation identifier so a SuperAdmin can trace an end-to-end payment lifecycle
  from gateway event to wallet entry.

#### Manual Withdrawal Flow

- **FR-030**: A Gestor or Afiliado MUST be able to register PIX bank data in their
  account settings and update it at any time.
- **FR-031**: A Gestor or Afiliado MUST be able to request a withdrawal of any amount
  up to their current "Saldo Disponível"; the request MUST immediately deduct the
  amount from the wallet and create a ticket in status "Aguardando Pagamento da
  Matriz" visible to the SuperAdmin.
- **FR-032**: A withdrawal request MUST be blocked at the action layer if the
  requester has no registered PIX details; the UI MUST surface a modal directing
  them to register first.
- **FR-033**: A withdrawal request MUST be rejected if the requested amount exceeds
  the current "Saldo Disponível".
- **FR-034**: The SuperAdmin MUST be able to mark a withdrawal ticket as "Confirmar
  Pagamento" after performing the external PIX; the action MUST transition the
  ticket to "Concluído" and append an outflow row to the recipient's ledger.
- **FR-054**: A withdrawal request MUST be rejected if the requested amount is
  below the configured minimum (default R$ 50,00). The minimum MUST be exposed as a
  SuperAdmin-configurable platform setting.
- **FR-055**: A withdrawal request MUST be rejected if the same recipient has
  already submitted a withdrawal request within the last 24 hours (cooldown window).
  The cooldown window MUST be exposed as a SuperAdmin-configurable platform setting
  and MUST default to 24 hours. The rejection message MUST surface the remaining
  cooldown time to the user.

#### Reports & Permissions

- **FR-035**: The system MUST generate `.pdf` exports of (a) the end user's monthly
  transaction statement (entradas, saídas, goal status) and (b) the Gestor's
  wallet/commission statement for a requested period.
- **FR-036**: PDF export availability for Gestor and end-user roles MUST be
  controlled by a SuperAdmin toggle; when disabled, the export action MUST be
  unavailable.
- **FR-037**: The PDF for a period with no transactions MUST still be generated and
  MUST display a friendly empty-state message rather than failing.
- **FR-038**: The SuperAdmin MUST be able to export global platform reports
  unconditionally (their export is not gated by the toggle).

#### Tenant Lifecycle, Marketing Placeholders, Limits

- **FR-039**: The SuperAdmin MUST be able to block and unblock a Gestor; blocking
  MUST silently migrate all end users in that Gestor's wallet to Matriz with no
  observable service interruption.
- **FR-040**: Reactivation of a blocked Gestor MUST NOT automatically reattach the
  migrated users; reattachment MUST require an explicit SuperAdmin confirmation per
  user or per batch.
- **FR-041**: The SuperAdmin panel MUST display "E-mail Marketing" and "WhatsApp"
  controls in a visually disabled "Em Breve" state in V1; clicking them MUST NOT
  trigger any network request.
- **FR-042**: The SuperAdmin MUST be able to toggle Gestor signup mode between
  "auto-approve on registration" and "create as inactive, await manual activation".
- **FR-043**: The SuperAdmin MUST be able to configure architectural limits — at
  minimum, the maximum number of installments permitted in a single multi-installment
  purchase, and the maximum number of custom categories a user can create — and
  these limits MUST be enforced everywhere they apply.
- **FR-044**: The SuperAdmin MUST be able to send a direct congratulatory message to
  any Gestor's panel.
- **FR-045**: The system MUST proactively notify end users approaching configured
  budgetary thresholds (the "Cão de Guarda"); thresholds MUST be configurable per
  user and per category.

#### Cross-Cutting Engagement

- **FR-046**: End users MUST be able to generate and share a personal referral link
  (an end-user signup tag) to invite new users.
- **FR-047**: End users and Gestores MUST be able to access a "Central de Educação
  Financeira" with short-form learning content embedded in the panel.

#### Data Retention & Privacy (LGPD)

- **FR-049**: Any user (in any role) MUST be able to submit a self-service
  "Solicitar Exclusão de Conta" request from their account settings. The request MUST
  trigger the tiered retention policy defined in FR-050 through FR-052.
- **FR-050**: On a confirmed deletion request, the system MUST anonymize the user's
  personally identifiable information (name, email, phone, profile photo, pronouns,
  social-login subject IDs, PIX bank details) within 15 days of the request
  (LGPD-aligned SLA), replacing identifiers with non-reversible anonymized tokens.
- **FR-051**: The system MUST retain financial records (Transactions, Subscriptions,
  Payments, Coupons applied, WalletEntries, Withdrawals, AuditLog entries) for a
  minimum of 5 years from the date of the originating event, in compliance with
  Brazilian tax and consumer-defense (CDC) obligations. After 5 years, retained
  financial records MUST be purgeable on SuperAdmin action.
- **FR-052**: The system MUST retain anonymized aggregate metrics (counts, sums,
  rates, cohort statistics) indefinitely for SuperAdmin BI and Customer Success
  reporting. Aggregate metrics MUST NOT contain any direct or quasi-identifier that
  could re-identify an anonymized user.
- **FR-053**: Every step of a deletion request (submission, anonymization completion,
  financial-record retention notice, and any subsequent purge) MUST be recorded in
  the audit log and made visible to the SuperAdmin.

### Key Entities

- **Tenant**: A unit of multi-tenant isolation. Two kinds: Gestor tenants (one per
  Gestor) and the single Matriz tenant (the SuperAdmin default). Owns users, wallet
  entries (for Gestor tenants), branding, and architectural defaults.
- **User**: An authenticated person. Plays at least one role: SuperAdmin, Gestor,
  Afiliado, or UsuarioFinal. Has profile (name, pronouns/how-they-want-to-be-called),
  optional 2FA, and a primary tenant binding. Built on the existing user/team
  scaffolding.
- **Role**: SuperAdmin / Gestor / Afiliado / UsuarioFinal. Defines permissions on
  tenant and platform-level actions. Combination rules (locked 2026-05-15):
  SuperAdmin and Gestor MUST be mutually exclusive on the same user; Afiliado MAY
  co-exist with UsuarioFinal; a user MUST NOT simultaneously hold Afiliado and
  Gestor roles unless the SuperAdmin has granted an explicit, audited dual-role
  approval for that user.
- **CampaignTag (campanha_id)**: A persistent attribution token attached to a signup
  URL. Identifies the originating Gestor and/or Afiliado plus an optional campaign
  identifier created by the SuperAdmin.
- **Goal**: A user-owned financial objective (name, target amount, progress, optional
  deadline). Each user can have many.
- **EmergencyReserve**: A user-owned target amount and current accumulated value.
- **Transaction**: A user-owned monetary movement (income or expense), with date,
  amount, category, optional parcelamento group, and optional notes.
- **MonthlyClose**: A per-user, per-month snapshot capturing closing balance, sobra
  carried forward, and the data used to render the "Wrapped" summary.
- **Trophy / EngagementEvent**: Earned rewards and constancy events used for
  gamification and the engagement heatmap.
- **Subscription**: A paid plan held by an end user (or potentially by a Gestor for
  their seat package), with status, renewal cadence, and commission-split snapshot
  attached at activation.
- **Coupon**: A discount rule created by SuperAdmin, Gestor, or Afiliado. Carries
  type (percentage or fixed), value, validity window, usage cap, and optional
  override commission-split.
- **Payment**: A confirmed charge from the gateway, with gross amount, applied
  coupon, per-recipient split snapshot, and timestamp used to compute the 7-day hold.
- **Wallet**: A SuperAdmin/Gestor/Afiliado virtual account. Holds Saldo Pendente and
  Saldo Disponível separately and supports an immutable ledger.
- **WalletEntry**: A single ledger row (pending credit, available credit, debit) tied
  to a Payment or Withdrawal, with state transitions audited.
- **Withdrawal**: A request by a Gestor or Afiliado to receive available balance.
  Carries amount, recipient, PIX target, and status: "Aguardando Pagamento da
  Matriz" → "Concluído" (or "Rejeitado").
- **MonetaryAccessGrant**: A user-issued, revocable permission allowing a specific
  Gestor to view that user's monetary detail.
- **AuditLog**: Immutable record of permission grants, blocks, withdrawals settled,
  refunds, and other commercially-significant actions.
- **PlatformLimit**: A SuperAdmin-configured ceiling (max installments, max custom
  categories, Gestor signup mode, etc.).
- **EducationContent**: A short-form learning artifact (pílula) available to end
  users and Gestores in the Central de Educação Financeira.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001 — Zero Financial Leakage**: 100% of confirmed payments produce a complete
  split whose component shares sum exactly to the gross amount minus rounding (≤ R$
  0,01 total rounding tolerance per payment), with no orphan or duplicate wallet
  entries — verified by an automated reconciliation report run daily.
- **SC-002 — Hold-Period Integrity**: 100% of refunds/chargebacks reported during
  the 7-day hold zero the matching pending balances within 15 minutes of the gateway
  event, with zero withdrawals of refunded amounts in any reporting period.
- **SC-003 — Coupon-Driven Acquisition**: At least 30% of new paid subscriptions in
  the first 90 days of operation arrive via a Gestor- or Afiliado-issued coupon code.
- **SC-004 — PDF Report Adoption**: At least 15% of monthly active Gestores use the
  PDF export at least once per calendar month within the first 6 months of
  availability.
- **SC-005 — Onboarding Time-to-First-Goal**: New end users complete onboarding
  (first goal recorded) in under 3 minutes for the 75th percentile.
- **SC-006 — Privacy Default Adherence**: 0 unauthorized monetary views by Gestores
  in any audit period (i.e., every monetary view must trace to an unrevoked,
  user-issued MonetaryAccessGrant).
- **SC-007 — Tenant Boundary Adherence**: 0 cross-tenant data leaks detected in
  automated boundary tests run on every deployment.
- **SC-008 — Withdrawal Settlement SLA**: 95% of withdrawal tickets transition from
  "Aguardando Pagamento da Matriz" to "Concluído" within 1 business day of
  submission.
- **SC-009 — Retroactive Recalculation Correctness**: After any retroactive
  transaction edit, the recomputed balances match an independent recomputation of
  the same period for 100% of audited cases.
- **SC-010 — Engagement Constancy Lift**: 7-day retention of new end users exceeds
  40% after the gamification surface (trophies, "Wrapped", "Cão de Guarda" alerts)
  is enabled.
- **SC-011 — LGPD Deletion SLA**: 100% of user-initiated deletion requests complete
  PII anonymization within 15 calendar days of submission, with the financial-record
  retention notice delivered to the user in the same response.
- **SC-012 — Anonymization Irreversibility**: 0 cases of anonymized users being
  re-identified from the retained financial records or aggregate metrics, verified
  by a quarterly internal audit.
- **SC-013 — Webhook Signature Integrity**: 100% of inbound webhooks are verified
  against the shared HMAC secret before any state mutation; 0 wallet entries
  originate from an unsigned or invalid-signature webhook in any reporting period.
- **SC-014 — Webhook Idempotency**: 0 duplicate wallet entries are produced from
  retried or replayed webhooks, verified by reconciliation of webhook receipt logs
  against wallet ledger creations.

## Assumptions

- **Existing user/team scaffolding is the foundation**: The codebase already
  provides user accounts, authentication (email/password + 2FA), team membership,
  and team invitations. This specification reuses those primitives:
  - The "Gestor tenant" maps onto an existing team owned by the Gestor user.
  - "UsuarioFinal membership in a Gestor's wallet" maps onto team membership.
  - "Matriz" is a single distinguished team owned by the SuperAdmin.
  - This feature does NOT re-implement signup, login, password reset, 2FA, team
    creation, or team invitations beyond the additions explicitly required (social
    login providers, tag-aware signup attribution, monetary-access grants).
- **Roles co-existence**: Locked in clarification session 2026-05-15
  (see `## Clarifications`). Codified in the Role entity description and FR-048.
- **Commission split configuration**: Locked in clarification session 2026-05-15
  (see `## Clarifications`). Codified in FR-025.
- **Gestor block trigger**: For V1, Gestor blocking is a manual SuperAdmin action.
  Automated blocking on Asaas-reported inadimplência is out of V1 scope and will be
  considered post-launch.
- **Currency and locale**: All monetary values are BRL (R$). All dates and
  time-based rules (the 7-day hold, monthly close) run in America/Sao_Paulo timezone.
- **PWA scope**: The first release ships as a responsive web app + installable PWA;
  native iOS/Android app store distribution is out of V1 scope.
- **Email Marketing / WhatsApp**: V1 only renders the placeholder "Em Breve"
  controls; no delivery provider is selected, integrated, or configured in V1.
- **Two-factor enforcement**: All wallet-affecting actions (configuring splits,
  requesting withdrawals, settling withdrawals) require active 2FA on the actor;
  this is enforced at the action layer, not only in the UI.
- **Refund window**: Only refunds within the 7-day hold are handled automatically.
  Refunds after the hold are out of V1 scope and must be reconciled manually.
- **Audit immutability**: AuditLog rows are append-only for V1; physical deletion
  is out of scope and requires SuperAdmin database access.
- **LGPD compliance posture**: The platform is positioned as a Brazilian fintech
  subject to LGPD (Lei 13.709/2018) and to CDC / Receita Federal financial-record
  retention. Deletion handling follows a tiered policy locked in clarification
  session 2026-05-15 (see FR-049 through FR-053 and SC-011/SC-012). Appointment of
  a DPO (Encarregado) is an organizational concern outside the scope of this
  feature.

## Out of Scope (V1)

- Email-marketing delivery and WhatsApp messaging (only "Em Breve" placeholders).
- Automated blocking on payment-gateway-reported inadimplência.
- Post-hold (post-day-7) refund automation.
- Native mobile applications (iOS/Android store distribution).
- Multi-currency support.
- Reattachment-on-reactivation automation (must remain a manual SuperAdmin action).
- Real-time chat between Gestor and end users (WhatsApp deep-link is sufficient).
- AI-driven financial recommendations beyond the existing assistant scaffolding.
- Right-to-portability data export (machine-readable export of the user's full
  history) is out of V1 scope; only PDF statements are provided.
- Cross-border data transfer controls (LGPD Art. 33) are out of V1 scope; all data
  is processed in Brazilian hosting regions per the deployment configuration.

## Dependencies

- The payment gateway (Asaas) is provisioned and reachable, with a sandbox
  environment for development and tests.
- The existing user/team/auth scaffolding remains operational and is not refactored
  in parallel with this feature.
- A queue worker is available to run delayed jobs (the 7-day hold promotion, "Cão
  de Guarda" alerts, "Wrapped" month-close generation, PDF exports).
- A feature-flag mechanism is available to gate rollout of social login, PDF
  exports, and engagement surfaces.
- A scheduler/cron is available to run daily reconciliation (SC-001) and the
  per-payment 7-day timer.
