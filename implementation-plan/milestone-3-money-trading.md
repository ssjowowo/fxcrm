# Milestone 3 — Money + Trading Foundation

The revenue path. After this milestone, clients can deposit, trade (against the mock platform), and withdraw. The Internal Wallet platform is built here because M4 (Partner Program) consumes it for IB wallets.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: M2 complete (verification level gating consumed by deposit/withdraw; document types consumed by source-of-funds)
- **Enables**: M4 (Partner Program — needs Internal Wallet platform); M5 (compliance floor extends auto-approval); M7 (real trading platform integration replaces MockTradingPlatform)
- **Epics**: 5
- **Critical note**: The real trading platform decision is deferred to M7.3. This milestone ships with `MockTradingPlatform` so all dependent work (commission calculator, trade sync, account opening) can build and test.

## Spec references

- §13 Transactions + PSP Abstraction (incl. auto-approval engine)
- §14 Currencies & Conversion
- §15 Trading Accounts + Platform Abstraction (incl. Internal Wallet platform)

## Epics

### Epic 3.1 — Currencies + Conversion

**Purpose**: Foundation for all money operations. Currency definitions, exchange rates, conversion service.

**Scope**:
- In: Currencies table, exchange rate providers (interface + one reference), per-brand currency configurations, conversion service.
- Out: per-currency UI formatting beyond the M0 `Format` helper; FX hedge management (out of scope per §14).

**Deliverables**:
- Migrations:
  - `currencies` global table (ISO 4217 currencies seeded; code, name, symbol, decimal_places, is_crypto bool)
  - `brand_currency_configurations` per (brand × currency) with `is_enabled`, `is_deposit_enabled`, `is_withdrawal_enabled`, `is_base_currency` (exactly one per brand)
  - `exchange_rates` table (from_currency_code, to_currency_code, rate, source_provider, fetched_at, expires_at; unique on (from, to, fetched_at))
  - `exchange_rate_provider_configurations` per brand (provider_code, credentials_encrypted_json, settings_json, priority for fallback chain)
- Models with appropriate traits
- `ExchangeRateProvider` interface: `fetchRate(string $from, string $to): RateResult`, `capabilities()`
- Reference implementations: `ExchangeRateHostProvider` (free, broad coverage — for dev/light use), `OpenExchangeRatesProvider` (paid, production-grade); also `ManualExchangeRateProvider` (admin enters rates manually)
- `CurrencyConverter` service: `convert(Money $amount, string $toCurrency, ?Carbon $atTime = null): Money` — uses cached rates, hits provider on miss, supports historical rates
- `RefreshExchangeRatesJob` scheduled hourly: refreshes all (from, to) pairs for currencies enabled on any brand, with provider failover
- Filament: Currencies admin (list + edit per-brand enablement), Exchange Rates admin (list + history + manual entry + refresh-now button), Exchange Rate Providers configuration
- API:
  - `GET /api/admin/v1/currencies`
  - `PUT /api/admin/v1/brand-currency-configurations`
  - `GET /api/admin/v1/exchange-rates?from=USD&to=EUR&at=...`
  - `POST /api/admin/v1/exchange-rates/refresh`
- **Policies (Shield-generated)**: `CurrencyResource`, `BrandCurrencyConfigurationResource`, `ExchangeRateResource`, `ExchangeRateProviderConfigurationResource`. Custom permissions: `exchange_rate.manual_entry`, `exchange_rate.force_refresh`, `currency_provider.edit_credentials` (step-up). Update role seeder.

**UI/UX**:
- **Currencies resource (admin, full-width)**: `code` (badge), `name`, `symbol`, `decimal_places`, `is_crypto`. Default sort: `code` asc. ISO 4217 codes pre-seeded — admin only flips per-brand enablement.
- **Brand Currency Configurations** (relation manager on Brand detail, full-width): per-currency toggles (`is_enabled`, `is_deposit_enabled`, `is_withdrawal_enabled`); radio "base currency" (exactly one). Inline-editable table.
- **Exchange Rates resource (admin, full-width)**:
  - **Table**: `from_currency` (badge), `to_currency` (badge), `rate` (formatted to 6 decimals), `source_provider` (badge), `fetched_at` (since). Filter: from currency, to currency, source. Search: by currency code. Default sort: `fetched_at` desc.
  - **Page-header actions**: "Refresh now" (forces provider call; spinner during; success notification with count refreshed), "Manual entry" (modal: from/to/rate/note + audit-logged).
- **Exchange Rate Provider Configurations resource (admin, full-width)**: provider list with priority (drag-to-reorder), `is_active`, last-successful-fetch timestamp. Per-row: edit (credentials masked), test connection.
- **Empty states**: Exchange Rates empty: "No rates fetched yet — refresh now or wait for the hourly job."

**Dependencies**: M0 (provider gateway middleware from 0.4 wraps external rate-provider calls for health snapshots).

**Provides**: `CurrencyConverter` consumed by 3.2 (deposit/withdraw amounts in different currencies), 3.3 (internal transfers cross-currency), 3.4 (trading account base currency choices), 3.5 (trade PnL conversion), M4 (commission accrual currency conversion), M8 bonuses (bonus currency conversion).

**Decision points**:
- **Primary exchange rate provider for production** — ExchangeRateHost (free) / OpenExchangeRates / fixer.io / Wise / OANDA. Recommend OpenExchangeRates for production reliability.
- **Initial brand base currency** — USD typical; EUR for EU brands.
- **Initial enabled deposit/withdraw currencies** — start with USD + EUR + GBP; expand based on jurisdictional needs.
- **Rate cache TTL** — 1 hour default for fiat; 5 minutes for crypto (when applicable, later).

**Acceptance criteria**:
- `CurrencyConverter::convert($100_USD, 'EUR')` returns the right amount using current rate
- Hourly refresh job updates `exchange_rates` table
- Provider failover works (kill primary provider, verify secondary picks up)
- Historical rate query returns the rate at the requested time
- Cross-brand isolation: brand A's enabled currencies don't leak to brand B

---

### Epic 3.2 — PSP abstraction + reference + deposits/withdrawals

**Purpose**: Payment Service Provider integration. One reference implementation (recommend Stripe for breadth and ease). Portal deposit + withdraw flows. Verification level gating.

**Scope**:
- In: PSP interface, one reference adapter, per-brand PSP configurations, portal deposit + withdraw UI, verification level enforcement, PSP webhooks.
- Out: more PSPs (M9); crypto-specific PSPs (M9); refund flows beyond basic chargeback handling (M10 advanced compliance hooks into chargebacks).

**Deliverables**:
- Migrations:
  - `psp_configurations` per brand: provider_code, display_name, is_active, priority, mode (sandbox/live), credentials_encrypted_json, settings_json (supported_currencies, supported_countries, deposit_limits, withdrawal_limits), eligibility_rules_json (Rule Engine — which clients route to this PSP), supports_deposit, supports_withdrawal
  - `psp_transactions` per (transaction × psp_configuration): external_reference, status_log_json, raw_response_encrypted_json, fee_amount, fee_currency
- `PspProvider` interface in `App\Domain\Psp\`:
  - `initiateDeposit(Client $client, Money $amount, array $context): DepositInitiation` (returns provider-hosted URL or embedded form params)
  - `initiateWithdrawal(Transaction $transaction): WithdrawalInitiation`
  - `getTransactionStatus(string $externalReference): PspTransactionStatus`
  - `handleWebhook(Request $request): WebhookResult`
  - `capabilities(): array` (supported_currencies, supported_countries, min/max amounts, etc.)
- Reference implementation: `StripePspAdapter`
- Webhook receiver: `/webhooks/psp/{provider}/{brand_slug}` with signature verification
- Portal: Deposit page (amount + currency + PSP picker if multiple eligible; verification level checked first)
- Portal: Withdraw page (amount + currency + PSP/method picker; balance check + verification level check + open-trade check)
- Filament: PSP Configurations resource, PSP Transactions read-only view
- `PspRouter` service: given (client, operation, amount, currency) returns the eligible PSPs in priority order
- `DepositService::initiate(Client, Money, ?Psp): DepositInitiation` — picks PSP if not specified, creates pending Transaction (which lands in 3.3), returns redirect or embedded params
- `WithdrawalService::initiate(Client, Money, withdrawal_method_details): Transaction` — creates pending transaction in needs-approval status (3.3's approval engine evaluates)
- API:
  - `GET /api/admin/v1/psp-configurations`
  - `POST/PUT /api/admin/v1/psp-configurations`
  - `POST /api/portal/v1/me/deposits` (initiate)
  - `GET /api/portal/v1/me/deposits/{id}/status`
  - `POST /api/portal/v1/me/withdrawals` (initiate)
  - `GET /api/portal/v1/me/withdrawals`
- **Policies (Shield-generated)**: `PspConfigurationResource` + `PspTransactionResource`. Custom permissions: `psp_config.edit_credentials` (`psp_credentials_change` step-up in M5), `psp_transaction.view_raw_response` (full provider response — sensitive). Update role seeder.

**UI/UX**:
- **PSP Configurations resource (admin, full-width)**:
  - **Table**: columns provider (badge with logo), display_name, mode (sandbox/live badge with distinct color), `is_active`, supports_deposit (icon), supports_withdrawal (icon), `priority` (sort key), last-30d transaction count. Filter: provider, mode, active. Default sort: `priority` asc. Per-row: edit (step-up on credentials change), test connection, view recent transactions.
  - **Form** (full-width, 4-section): Section "Provider": `provider_code` (Select), `display_name`, `mode` (radio with prominent warning when "live" selected). Section "Credentials" (encrypted, masked on display): provider-specific fields. Section "Capabilities": `supports_deposit` toggle, `supports_withdrawal` toggle, `supported_currencies` (multi-select), `supported_countries` (multi-select), `deposit_limits` (KeyValue: min/max), `withdrawal_limits` (KeyValue). Section "Routing": `priority` (number), `eligibility_rules_json` (embedded RuleBuilder — which clients route to this PSP).
- **PSP Transactions resource (admin read-mostly, full-width)**:
  - **Table**: columns external_reference, transaction (linked to §13 Transaction), provider, status (badge), fee_amount, fetched_at. Filters: provider, status, date range. Search: external_reference. Per-row: view raw response (modal — gated by `psp_transaction.view_raw_response`).
- **Portal Deposit page** (full-width, in portal panel):
  - Top: balance summary (current wallet balance per currency)
  - Form: amount input (with currency selector defaulting to brand base), PSP picker (radio cards showing logo + supported methods + estimated processing time; auto-pick the priority-1 eligible PSP)
  - Pre-check banner if not eligible: "Complete verification to deposit" with CTA → KYC page; "Deposit blocked — contact support" if compliance-restricted
  - On submit: redirects to PSP-hosted page or embeds form; success page after webhook confirms
- **Portal Withdraw page** (full-width):
  - Top: withdrawable balance summary (excludes pending; excludes bonus credits if relevant — M8)
  - Form: amount + currency + withdrawal method (radio cards per eligible PSP/method). Includes "Add new method" (saves details for future use).
  - Pre-check: open trades warning ("X trades open — close before withdrawing or proceed with partial"), KYC-level gate, min/max enforcement, bonus-wagering check (M8).
  - On submit: confirmation modal with summary → withdrawal pending screen with approval timeline
  - History tab: recent withdrawals with status badges
- **Empty/Loading/Error states**: deposit-failed page with error code + retry button; withdrawal-rejected page with sanitized reason + contact support link

**Dependencies**: 3.1 (currencies), M2 (verification levels for gating).

**Provides**: Money in/out path consumed by 3.3 (transactions) and M4 (partner IB-wallet withdrawals reuse the standard withdrawal flow).

**Decision points**:
- **Initial PSP** — Stripe (broad currency support, well-documented, sandbox-friendly) vs. a regional choice if the broker has specific local needs.
- **Stripe mode** — Card payments only initially? Or include ACH / SEPA? Recommend cards first; bank methods in M9.
- **Min/max amounts** — defaults of $10 min / $50k max per deposit; tune later.
- **PSP routing strategy** — if multiple PSPs eligible, do we show all to the client (PSP picker) or auto-pick by priority? Recommend auto-pick with override available.

**Acceptance criteria**:
- Portal client (verified to `basic` level) can initiate a $100 USD deposit via Stripe; redirected to Stripe-hosted page; on success, webhook updates transaction status
- Portal client can initiate a withdrawal request; pending status until approval engine in 3.3 evaluates
- Verification-level gate blocks unverified clients (returns structured error)
- Cross-brand isolation; cross-currency conversion works (deposit in EUR vs brand base USD)
- Stripe webhook signature verification rejects forged requests
- Pest tests cover happy path + verification gate + invalid amount + idempotency

---

### Epic 3.3 — Transactions + internal transfers + auto-approval engine

**Purpose**: Transaction state machine, internal transfers between accounts, auto-approval engine that evaluates rules for deposit/withdraw/transfer. The auto-approval engine is extensible — partner_payout, client_closure, and other operation types register later.

**Scope**:
- In: Transactions table, internal transfers (cross-currency, atomic), auto-approval engine with the three core operation types (deposit/withdrawal/internal_transfer), approval rules, approval decisions audit, manual review queue.
- Out: partner_payout operation type (M4 registers it); client_closure operation type (M5 registers it); compliance hooks (M5).

**Deliverables**:
- Migrations:
  - `transactions` polymorphic to subject (client/partner): brand_id, type enum (deposit/withdrawal/internal_transfer/bonus_credit/bonus_debit/commission_credit/dormancy_fee/manual_adjustment), status state machine (`pending`/`awaiting_approval`/`approved`/`rejected`/`completed`/`failed`/`cancelled`/`refunded`), amount, currency_code, base_amount (converted to brand base), base_currency_code, conversion_rate_used, target enum (`balance` / `credit_bucket` / specific account/wallet ID), psp_configuration_id (nullable), psp_transaction_id (nullable), internal_transfer_id (nullable — groups transfer legs), `requires_approval` (bool), `approval_decision_id` (nullable)
  - `internal_transfers`: from_account_id, to_account_id, amount, currency_code, status, compensation_required (bool, set on partial completion)
  - `approval_rules` per (brand × operation_type): condition (Rule Engine), action enum (auto_approve / require_review / auto_reject), priority, is_active, notification_config_json
  - `approval_settings` per (brand × operation_type): default_action, reviewer_role_required, sla_hours, escalation_chain_json
  - `approval_decisions` audit: operation_type, target_record_id, decision, decided_by_user_id, decided_at, evaluated_rules_json (snapshot), decision_notes, step_up_token_id (nullable — wires in M5)
- `Transaction` model with state machine via `spatie/laravel-model-states`
- Internal transfer atomic compensation: a database transaction creates the debit leg + credit leg; if either fails, both roll back; if cross-currency, the conversion happens before both legs are written
- `AutoApprovalEngine` service:
  - `evaluate(string $operationType, Model $target): ApprovalDecision`
  - Loads brand's approval_rules for that operation_type, evaluates each via Rule Engine in priority order
  - First matching rule's action applied (auto_approve / require_review / auto_reject)
  - If no rule matches, falls back to `approval_settings.default_action`
- Extensibility: operation_types are an enum registered in code via `AutoApprovalOperationRegistry::register('partner_payout', PartnerPayoutApprovalHandler::class)`. M4 registers `partner_payout`; M5 registers `client_closure`.
- Filament: Transactions admin (list + filters + detail), Internal Transfers admin, Approval Rules per operation type, Approval Settings, Manual Review Queue (per-operation tabs, action buttons: approve / reject / request more info / escalate)
- Portal: Transactions history page; Internal transfer initiation page (move funds between wallet ↔ trading accounts; uses 3.4's wallet platform)
- Withdrawal flow: portal initiates → `WithdrawalService` creates pending transaction → AutoApprovalEngine evaluates → if auto-approve, PSP is called to release funds; if review, transaction sits in queue
- API:
  - `GET /api/admin/v1/transactions`
  - `POST /api/admin/v1/transactions/{id}/approve`
  - `POST /api/admin/v1/transactions/{id}/reject`
  - `GET /api/admin/v1/approval-rules?operation_type=withdrawal`
  - `POST/PUT /api/admin/v1/approval-rules`
  - `GET /api/portal/v1/me/transactions`
  - `POST /api/portal/v1/me/internal-transfers`
- Eloquent observer: on `transactions.completed`, update `client.last_deposit_completed_at` or `last_withdrawal_completed_at` (used by M5 dormancy)
- **Policies (Shield-generated)**: `TransactionResource`, `InternalTransferResource`, `ApprovalRuleResource`, `ApprovalSettingResource`, `ApprovalDecisionResource`. Custom permissions: `transaction.approve_low_risk`, `transaction.approve_high_value` (>$10k equivalent — separate permission to gate junior reviewers), `transaction.reject`, `transaction.force_delete` (`force_delete` step-up), `transaction.refund`, `approval_rule.edit` (changes monetary-impact rules), `internal_transfer.create_admin` (admin-initiated transfers). Update role seeder.

**UI/UX**:
- **Transactions resource (admin, full-width)**:
  - **Table**: columns subject (linked to Client/Partner), `type` (badge: deposit/withdrawal/internal_transfer/bonus_credit/etc.), `amount` + currency, `base_amount` (in brand base), `status` (colored badge with state-machine-aware colors), `requires_approval` (icon), PSP (badge if applicable), `created_at` (since), completed_at. Filters: type (multi-select default deposit+withdrawal), status (multi-select default awaiting_approval+pending), currency, amount range (slider), date range, subject_type, has-approval-decision, by-PSP. Search: by subject name/email, by external_reference, by transaction ID. Default sort: `created_at` desc. Per-row actions: view detail, approve (if awaiting_approval; permission-gated by amount band; step-up if `withdrawal_approval` in M5), reject (with reason), force-refund (rare; permission + double-confirmation). Bulk: CSV export, bulk approve (small-amount only).
  - **Detail page** (full-width): left two-thirds = transaction info + linked PSP transaction + raw response (gated); right one-third sidebar = subject quick view + recent transactions + risk indicators + approval action buttons + decision audit timeline.
  - **Empty state**: "No transactions yet — clients deposit via the portal to generate transactions."
- **Manual Review Queue page** (custom Filament Page, full-width, admin only):
  - Top: tabs per operation_type (Withdrawals / Internal Transfers / Partner Payouts (M4) / Client Closures (M5) / Bonus Revocations (M8) / etc.) with badge counts
  - Within each tab: pre-filtered Transactions list (or relevant table for non-transaction operation types) showing items in `awaiting_approval` status; sorted by SLA-deadline (most urgent first)
  - Per-row inline approve/reject buttons + reviewer-notes textarea on each card
  - Page-header action: "Bulk approve all under $X" (gated, with confirmation)
  - Empty state per tab: "No pending {operation_type} reviews — queue is clear."
- **Approval Rules resource (admin, full-width, per operation_type)**:
  - **Table**: columns `priority` (sortable; drag-to-reorder), name, `action` (badge: auto_approve / require_review / auto_reject), `is_active`, last-30d-applied count. Default sort: `priority` asc.
  - **Form**: `name`, `description`, `operation_type` (Select), `priority`, embedded **RuleBuilder** for condition, `action` (Select), `notification_config_json` (KeyValue for notification routing on match), `is_active`.
  - "Simulate" page-header action: paste a sample transaction → see which rule matches and what action would be applied. Critical for testing rules before activating.
- **Approval Settings resource (admin)**: per-operation_type configuration (default_action when no rule matches, reviewer_role_required, sla_hours, escalation_chain_json with sequential admin user picks).
- **Internal Transfers resource (admin, read-mostly)**: list view with from/to accounts visualization; failed/compensation states clearly marked.
- **Portal Transactions history page** (full-width):
  - **Table**: `type` (badge with friendly labels), `amount`+currency, `status` (badge with friendly labels — "Pending" / "Approved" / "Completed" — internal states hidden), `created_at`. Filters: type, status, currency, date range. Search: by reference. Default sort: `created_at` desc.
  - Empty state: "No transactions yet — start with a deposit."
- **Portal Internal Transfer page** (full-width):
  - "From" account selector (radio cards showing balance per account) → "To" account selector (filtered to compatible) → amount + currency input (auto-converted preview if cross-currency)
  - Submit shows confirmation modal with exchange-rate disclosure (if cross-currency)
  - Success page: updated balances on both sides

**Dependencies**: 3.1 (currencies + conversion), 3.2 (PSP for deposit/withdrawal), M1 (Rule Engine for approval rules), 3.4 forthcoming (internal transfers reference accounts — for now, internal_transfer code paths can use Internal Wallet accounts created by 3.4).

**Provides**: Transaction state machine consumed by everything money-related. AutoApprovalEngine consumed by M4 (partner_payout), M5 (client_closure), M10 (advanced compliance hooks).

**Decision points**:
- **Default approval thresholds** — auto-approve deposits up to $X, require review above? Recommend: auto-approve all deposits (low risk), require review for withdrawals above $1,000 USD-equivalent (configurable per brand).
- **Approval SLA** — default 24 hours for withdrawals? 48h for partner payouts (in M4)?
- **Withdrawal rejection client-visible reason** — full reason vs sanitized "Contact support"? Recommend sanitized; full reason in internal notes.
- **Order of operations on withdrawal** — funds held immediately on initiation (good for budgeting), or held on approval (better for cancellation UX)? Recommend held on initiation.

**Acceptance criteria**:
- Successful Stripe deposit auto-completes a `deposit` transaction; client balance reflects
- Withdrawal request creates `awaiting_approval` transaction; appears in admin Manual Review Queue
- Admin approves → PSP withdrawal initiated → on completion, transaction completes
- Cross-currency internal transfer between wallets in different currencies works atomically
- AutoApprovalEngine: matching rule's action wins; rule priority respected
- Approval decisions log to audit table with rule snapshot
- Pest tests cover state-machine transitions, approval rule matching, atomic transfer compensation on failure
- Cross-brand isolation maintained

---

### Epic 3.4 — Trading platform abstraction + Internal Wallet platform + MockTradingPlatform

**Purpose**: The trading platform abstraction layer. Internal Wallet platform reference implementation (required by M4 IB wallets). MockTradingPlatform for dev/testing. Real platform integration is deferred to M7.3.

**Scope**:
- In: Trading platform interface, symbols/groups schema, account types, account-opening flow, group assignment, Internal Wallet platform reference implementation, MockTradingPlatform with synthetic-but-realistic behavior.
- Out: real platform integration (M7.3); platform-specific advanced features (deferred to platform-integration epic per platform).

**Deliverables**:
- Migrations:
  - `platform_configurations` per brand × platform: platform_code (mt4 / mt5 / dxtrade / ctrader / internal_wallet / mock), display_name, is_active, mode (sandbox/live), credentials_encrypted_json, settings_json, priority, capabilities_json (cached from `capabilities()` call)
  - `platform_symbols` per (platform_configuration × symbol): symbol_code, display_name, asset_class, contract_size, leverage_max, spread_baseline, sync_status, raw_metadata_json
  - `platform_groups` per (platform_configuration × group): group_code, display_name, base_currency_code, leverage_default, commission_model_json, swap_model_json, sync_status, raw_metadata_json
  - `account_types` per brand: code, name (translatable), description, kind enum (`trading` / `wallet`), platform_configuration_id, visibility_rules_json (Rule Engine), permissions_json (per-action verified/unverified rules), allowed_group_codes_json, group_assignment_rules_json, opening_strategy, login_range_start, login_range_end, reporting_dividers_json, custom_notification_template_codes_json, is_active
  - `trading_accounts` per (client × account_type): external_login (from platform), platform_configuration_id, base_currency_code, status enum, opening_balance, current_balance_cached, current_equity_cached, current_margin_cached, opened_at, closed_at
  - `internal_wallet_balances` per (trading_account where kind='wallet') × bucket: bucket enum (`balance` / `credit`), amount, currency_code (one row per (account, bucket); enforced via unique constraint)
- `TradingPlatform` interface in `App\Domain\TradingPlatforms\`:
  - `fetchSymbols(): array<PlatformSymbol>`
  - `fetchGroups(): array<PlatformGroup>`
  - `createAccount(AccountOpeningRequest): AccountCreationResult`
  - `getAccountBalance(string $externalLogin): BalanceSnapshot`
  - `executeInternalTransfer(string $fromLogin, string $toLogin, Money $amount): TransferResult` (when `SupportsInternalTransfers`)
  - `capabilities(): array`
- Honest capability interfaces — wallets implement money ops only, throw `UnsupportedOperation` on trade-related methods
- `InternalWalletPlatform` reference implementation: stores balances in `internal_wallet_balances`; supports atomic debit/credit per bucket; supports cross-bucket transfers; throws `UnsupportedOperation` on `fetchSymbols`, `fetchGroups`
- `MockTradingPlatform` reference implementation: simulates MT5-like behavior with in-memory state stored in `platform_symbols` (10 seeded synthetic symbols like EURUSD_MOCK, GBPUSD_MOCK, BTCUSD_MOCK) and `platform_groups` (Standard / Pro / VIP); accounts get fake-but-deterministic logins; balance changes via `executeInternalTransfer`; trade-like operations succeed instantly (full trade-simulation handled in 3.5)
- Filament: Platforms admin (list + per-platform detail with Fetch Symbols / Fetch Groups actions + diff view), Account Types admin (CRUD with visibility rule builder + group assignment rule builder), Trading Accounts admin
- `ResolveAccountTypesForClientAction(Client): array<AccountType>` — evaluates each account type's visibility rules
- `ResolveGroupForNewAccountAction(Client, AccountType): PlatformGroup` — evaluates `group_assignment_rules_json` against client
- `OpenTradingAccountAction(Client, AccountType, ?PlatformGroup): TradingAccount` — orchestrates account creation
- `CreateAccountOnPlatformJob` — async job that calls `TradingPlatform::createAccount()` honoring per-account-type autocreate flag
- Portal: Open Account page (shows eligible account types per ResolveAccountTypesForClientAction; client picks; account opens)
- Portal: Accounts list page (shows opened accounts with balance, equity, margin)
- Internal Wallet specifics: wallets are a kind of account that uses `InternalWalletPlatform`; cashback wallet for clients (M4 client rebates), IB wallet for partners (M4 partner commissions)
- API:
  - `GET/POST/PUT /api/admin/v1/platforms`
  - `POST /api/admin/v1/platforms/{id}/fetch-symbols`
  - `POST /api/admin/v1/platforms/{id}/fetch-groups`
  - `GET/POST/PUT /api/admin/v1/account-types`
  - `GET /api/portal/v1/me/eligible-account-types`
  - `POST /api/portal/v1/me/accounts` (open one)
  - `GET /api/portal/v1/me/accounts`
- **Policies (Shield-generated)**: `PlatformConfigurationResource`, `PlatformSymbolResource`, `PlatformGroupResource`, `AccountTypeResource`, `TradingAccountResource`, `InternalWalletBalanceResource`. Custom permissions: `platform.edit_credentials` (step-up — high impact on live trades), `platform.fetch_symbols`, `platform.fetch_groups`, `trading_account.close`, `trading_account.force_close`, `wallet.manual_adjust` (audited, super-step-up). Update role seeder.

**UI/UX**:
- **Platforms resource (admin, full-width)**:
  - **Table**: `platform_code` (badge with logo), `display_name`, mode (sandbox/live badge), `is_active`, capabilities summary (icons for symbols/groups/trades/transfers support), priority. Default sort: priority asc. Per-row: edit (step-up on credentials), "Fetch symbols" (action with progress notification), "Fetch groups", view symbols (drilldown), view groups (drilldown), test connection.
  - **Form** (full-width, 3-section): Section "Identity": `platform_code` (Select: mt5/mt4/ctrader/dxtrade/internal_wallet/mock), `display_name`, `mode` (radio), `is_active`. Section "Credentials" (encrypted, masked): platform-specific connection fields. Section "Configuration": `settings_json` (KeyValue), `priority`.
  - **Fetch Symbols/Groups action**: opens a side-by-side diff view (current DB state vs newly-fetched) before commit; admin approves changes; bulk import.
- **Account Types resource (admin, tenant-scoped, full-width)**:
  - **Table**: `code` (badge), `name`, `kind` (badge: trading/wallet), platform (linked), allowed groups summary, accounts-opened count, `is_active`. Filter: kind, platform, active. Default sort: name asc.
  - **Form** (full-width, 4-section): Section "Identity": `code`, `name`, `description`, `kind` (radio), `platform_configuration_id` (Select filtered by kind). Section "Visibility": embedded **RuleBuilder** with Client context (`visibility_rules_json` — which clients see this account type). Section "Group assignment": `allowed_group_codes_json` (multi-select), embedded **RuleBuilder** for `group_assignment_rules_json` (which group gets assigned per client context). Section "Behavior": `permissions_json` (KeyValue for per-action permissions), `opening_strategy` (Select: auto / on_first_deposit / manual), `login_range_start/end`, `reporting_dividers_json`, `custom_notification_template_codes_json` (KeyValue).
- **Trading Accounts resource (admin, full-width)**:
  - **Table**: subject (linked), `external_login`, `account_type` (badge), platform (badge), `base_currency_code`, `current_balance_cached` + `current_equity_cached` + `current_margin_cached`, `status` (colored badge), opened_at. Filter: status, account_type, platform, currency, owns-balance, has-open-trades-cached (placeholder until M3.5). Search: external_login, subject name. Default sort: opened_at desc. Per-row: view, "Refresh from platform" (action), close account (step-up).
- **Portal "Open Account" page** (full-width, portal panel):
  - Card grid of eligible account types per `ResolveAccountTypesForClientAction`
  - Each card: account type name, key specs (leverage, base currency options, commission model), "Open" button
  - Modal on Open: confirm base currency selection + group (if multiple eligible) + ToS acceptance → submit
  - Pending state: "Your account is being created — typically takes 30 seconds"
  - Error state: clear retry path or contact support
  - Empty state: "Complete verification to be eligible for account opening" → CTA to KYC
- **Portal "My Accounts" page** (full-width):
  - Per-account card: external_login (with copy icon), account type badge, base currency, balance / equity / margin (live-refreshing every 30s via polling), platform login credentials (revealed on click with re-auth), "Deposit to this account" CTA, "Transfer" CTA, "Trades" link (M3.5)
  - Empty state: "No accounts yet — open your first account to start trading."

**Dependencies**: 3.1 (currencies), 3.2 (PSP for funding accounts), 3.3 (transactions and internal_transfer for moving money in/out of accounts), M1 (Rule Engine for visibility + group assignment rules), M2 (verification levels for account-type gating).

**Provides**: Trading accounts + Internal Wallet platform consumed by M4 (IB wallets), 3.5 (trade sync uses platform_configurations), M7.3 (real platform replaces mock); cashback wallet creation infrastructure used by M4 client rebates.

**Decision points**:
- **Initial account types** — Standard / Pro / VIP / Demo / Wallet. Brand-specific configurations beyond seeds.
- **Mock platform realism** — pure stub vs basic price-simulation? Recommend basic price simulation (random walks within configured volatility) so M3.5 trade sync has realistic data to test against.
- **Wallet bucket enum** — `balance` and `credit` cover the cases identified; do not add more without strong justification.

**Acceptance criteria**:
- Admin defines account types via Filament; visibility rules work
- Portal client opens a Standard account; `CreateAccountOnPlatformJob` runs against MockTradingPlatform; external_login assigned
- Client deposits → internal transfer from wallet to trading account; balance reflects
- Internal Wallet platform handles atomic bucket operations; credit bucket conversion to balance works
- Cross-brand isolation
- Pest tests: account opening, group resolution, wallet operations, capability checks (mock platform throws on unsupported ops)

---

### Epic 3.5 — Trades + sync

**Purpose**: Trades recorded against accounts. Sync from platform with watermark-based incremental fetching. Domain events on trade lifecycle that M4 commission calculator consumes.

**Scope**:
- In: Trades table, trade_sync_states, sync jobs with cadence tiers, watermark-based incremental fetch of closed trades, bulk-fetch on-demand, backoff + circuit breaker, backfill job, trade lifecycle events (TradeOpened / TradeModified / TradeClosed), portal + admin views.
- Out: real-time trade streaming (deferred — sync is polling-based); platform-specific trade analytics (later milestones).

**Deliverables**:
- Migrations:
  - `trades` per (trading_account × external_ticket): platform_configuration_id, symbol_code, type enum (buy/sell), volume, open_price, open_time, close_price (nullable), close_time (nullable), commission, swap, profit, status enum (open/closed/cancelled), raw_metadata_json
  - `trade_sync_states` per trading_account: last_synced_at, last_closed_trade_at_watermark, last_open_trade_check_at, sync_cadence_tier enum (`active` / `dormant` / `paused`), consecutive_failures, paused_until
- `SyncAccountTradesAction(TradingAccount): SyncResult`:
  - Determines watermark from `trade_sync_states.last_closed_trade_at_watermark`
  - Calls `TradingPlatform::fetchClosedTradesSince($watermark)` (for closed trades — incremental)
  - Calls `TradingPlatform::fetchOpenTrades($accountLogin)` (for open trades — full snapshot, less frequent)
  - Persists new/updated trades; emits `TradeOpened` / `TradeModified` / `TradeClosed` events; updates watermark
- Scheduled jobs:
  - `SyncActiveAccountTradesJob` runs every 1 minute against active-cadence accounts
  - `SyncDormantAccountTradesJob` runs every 15 minutes against dormant-cadence accounts
  - Cadence auto-adjusts: an account with no new trades for 7 days → dormant; one open trade or recent close → active
- Backoff + circuit breaker per platform_configuration: consecutive failures pause sync; admin can resume
- `BackfillAccountTradesJob` — admin-triggered full re-fetch of an account's trade history (rebuilds watermarks)
- Eloquent observer on `Trade::closed`: update `client.last_trade_closed_at` (used by M5 dormancy)
- MockTradingPlatform implementation of `fetchClosedTradesSince` + `fetchOpenTrades` — generates synthetic trades on demand (configurable: realistic time-of-day distributions, win/loss patterns) so commission flow and analytics have data
- Filament: Trades admin (filterable list, per-account drilldown, per-symbol aggregates), Trade Sync States dashboard (sync health per platform/account)
- Portal: Trades page (open trades + closed history per account)
- Domain events:
  - `App\Events\Trading\TradeOpened`
  - `App\Events\Trading\TradeModified`
  - `App\Events\Trading\TradeClosed`
- Analytics events emitted alongside (per §17 — full analytics infrastructure in M7, but emit events now so M7 can backfill): `trading.trade_opened`, `trading.trade_modified`, `trading.trade_closed`
- API:
  - `GET /api/admin/v1/clients/{id}/trades`
  - `GET /api/admin/v1/trading-accounts/{id}/trades`
  - `POST /api/admin/v1/trading-accounts/{id}/backfill-trades`
  - `GET /api/portal/v1/me/trades`
- **Policies (Shield-generated)**: `TradeResource`, `TradeSyncStateResource`. Custom permissions: `trade.backfill` (initiates expensive backfill), `trade_sync.force_resume` (resume paused sync). Update role seeder.

**UI/UX**:
- **Trades resource (admin, full-width)**:
  - **Table**: columns trading_account (linked to client), `symbol_code` (badge), `type` (buy/sell badge), `volume`, `open_price`, `close_price` (or "—" if open), `profit` (colored: green positive / red negative), `commission`, `swap`, `open_time`, `close_time` (or "—"), `status` (badge: open/closed/cancelled). Filters: status (default closed), symbol, type, account, profit range (slider), date range, by-platform. Search: by trading account login, by symbol. Default sort: `close_time` desc (nulls last so open trades surface). Per-row: view detail (modal with full raw_metadata).
  - **Aggregates panel** (top of table): totals for current filter — total volume, total profit, win count, loss count, profit factor
  - **Per-account drilldown page** (full-width): from Trading Account detail, "Trades" tab opens this filtered list pinned to that account
  - **Empty state**: "No trades yet — clients trade once accounts are funded."
- **Trade Sync States dashboard** (custom Filament Page, full-width, admin):
  - **Table**: account (linked), platform (badge), `sync_cadence_tier` (badge: active/dormant/paused), `last_synced_at` (relative + tooltip absolute), `consecutive_failures` (badge), `paused_until` (if paused). Filters: tier, has-recent-failures, by-platform. Default sort: `last_synced_at` asc (least recent first — surfaces stale). Per-row: view sync history modal, "Force resume" (if paused; permission-gated), "Trigger backfill" (action).
- **Portal "My Trades" page** (full-width, in portal panel):
  - Tabs: Open Trades / Trade History
  - **Open Trades table**: account (selector at top filters), `symbol`, `type`, `volume`, `open_price`, `current P&L` (live every 30s via polling), `open_time`. Empty state per tab.
  - **Trade History table**: `symbol`, `type`, `volume`, `open_price`, `close_price`, `profit`, `commission`, `swap`, `close_time`. Filters: account, symbol, date range. Default sort: `close_time` desc. Export to CSV action.

**Dependencies**: 3.4 (platform abstraction + trading accounts).

**Provides**: Trade events consumed by M4 commission calculator; trades data consumed by M7 analytics; closure dependency for M5 dormancy.

**Decision points**:
- **Sync cadence tiers** — active 1min / dormant 15min / paused. Tunable per brand.
- **Backfill scope limits** — admin can backfill up to 1 year of trades by default? Higher requires step-up?
- **Trade event idempotency** — `TradeClosed` fires once per close; idempotency key = (account_login, ticket).

**Acceptance criteria**:
- Account opens; sync runs against MockTradingPlatform; synthetic trades appear
- Closed trade emits `TradeClosed` event (verified by registering a test listener)
- Cadence tier auto-adjusts based on activity
- Backoff: simulated platform failure pauses sync after threshold
- `client.last_trade_closed_at` updates on close
- Pest tests cover watermark advancement, event emission, idempotency
- Performance: sync job for an active account completes in < 5 seconds

---

## Cross-milestone decision points

- **Real trading platform decision** (deferred to M7.3) — not blocked by M3
- **PSP for production** (3.2) — if not Stripe, adapter work moves to M3.2
- **Initial account types and group strategy** (3.4) — drives M4 commission calculation
- **Default approval thresholds** (3.3) — security/compliance posture

## Gate criteria — end of M3

- [ ] Portal client deposits via PSP → balance reflects in wallet account
- [ ] Client opens a trading account → external login assigned (MockTradingPlatform) → internal transfer from wallet to trading account
- [ ] MockTradingPlatform generates trades → sync job persists → TradeClosed event fires
- [ ] Client withdraws → approval engine evaluates → admin approves → PSP withdrawal completes
- [ ] Cross-currency conversion works end-to-end (EUR deposit → USD-base brand → trading in USD)
- [ ] Internal transfer between wallet and trading account is atomic (failure on either leg rolls back)
- [ ] All M3 API endpoints documented in OpenAPI
- [ ] All Filament resources work; cross-brand isolation verified
- [ ] Pest suite green; coverage > 70% on transaction state machine, approval engine, sync

## Risks & considerations

- **Decimal precision in money operations**: use `brick/money` or equivalent throughout. Never `float`. Currency-aware rounding.
- **State machine edge cases**: a deposit can be `pending` → `failed` (PSP failure) → no retry vs `pending` → `awaiting_approval` (rare, when approval engine flags a deposit) → `approved` → `completed`. Test each branch.
- **Internal transfer atomicity is non-negotiable**: use database transactions with `LOCK FOR UPDATE` on both account rows. If platform call fails mid-way, compensation is needed (queued reversal job with admin alert if compensation also fails).
- **PSP webhooks can be delayed or duplicated**: idempotency on the external_reference is critical. The webhook handler must be safe to invoke multiple times for the same event.
- **AutoApprovalEngine extensibility**: M4 will add `partner_payout`, M5 will add `client_closure`. The registration mechanism must work cleanly. Don't hard-code the operation_type enum — use a registry.
- **MockTradingPlatform realism trade-off**: too simple = M4 commission calculator and M7 analytics have unrealistic data; too realistic = effort sink. Mid-ground: random walks within configured volatility, deterministic with a seed for reproducibility.
- **Sync watermarks need careful handling around platform-clock-vs-our-clock**: don't use our `now()` for the watermark; use the platform's reported close_time of the last fetched trade. Clock skew between systems is a known bug source.
