# Milestone 4 — Partner Program

The IB/affiliate program. Full §19 scope per your direction — partners, commission plans, tree splits, client rebates, IB wallets, partner panel, tracking links, commission calculator. The largest single feature in the system after the trading platform abstraction.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: M3 complete (consumes Internal Wallet platform from 3.4 for IB wallets; consumes auto-approval engine from 3.3 for partner_application + partner_payout; consumes TradeClosed events from 3.5 for commission calculation)
- **Enables**: Partner-driven client acquisition at launch; M5 (compliance floor extends partner attribution to compliance checks)
- **Epics**: 3

## Spec references

- §19 Partners (IB & Affiliates) — primary
- §6 Leads + Attribution Tracking — partner_id + partner_click_id fields land here
- §13 Transactions + PSP Abstraction — auto-approval engine extension for partner_payout
- §15 Trading Platforms — Internal Wallet platform for IB wallets

## Epics

### Epic 4.1 — Partners core + commission plans + applications

**Purpose**: Partner entity (1:1 with client), partner application flow, commission plan model with rule-based formulas, plan boundaries.

**Scope**:
- In: Partners table, multi-tier hierarchy support (parent_partner_id), partner application via §10 forms + document requirements + auto-approval engine integration, commission plans (CPA/CPL/revshare/volume_rebate/hybrid), commission_plan_rules with Rule Engine, plan boundary settings.
- Out: tree splits + cascade composition (4.2); client rebates (4.2); commission calculator (4.2); partner panel + tracking links (4.3).

**Deliverables**:
- Migrations:
  - `partners` per (brand × client): client_id FK (1:1 unique), partner_code (unique within brand, used in tracking links), parent_partner_id (nullable, multi-tier), commission_plan_id, status enum (pending_application/active/suspended/closed), application_data_json (snapshot of submitted form), application_decided_at, application_decided_by_user_id, settings_json (preferences, branding for tracking pages, etc.)
  - `commission_plans` per brand: code, name (translatable), description, plan_kind enum (cpa/cpl/revshare/volume_rebate/hybrid), is_active, boundary_settings_json (`max_tier_override_rate`, `min_partner_keep_rate`, `max_client_rebate_rate`, `total_partner_pool_cap`, `commission_hold_days`, `clawback_eligible_days`)
  - `commission_plan_rules` per commission_plan: event_trigger_code (e.g. `trade.closed`, `transaction.deposit_completed`, `client.verified`), condition (Rule Engine — eligibility), formula_json (calculation specification — fixed_amount / percentage_of_volume / percentage_of_revenue / tiered_by_volume), mode enum (first_match / additive), priority, is_active, currency_code (for fixed-amount), per_event_cap, monthly_cap
- Models: `Partner`, `CommissionPlan`, `CommissionPlanRule` with traits
- Register `partner_application` operation type with AutoApprovalEngine from 3.3:
  - `PartnerApplicationApprovalHandler` implementing `ApprovalOperationHandler` interface
  - Approval rules evaluable on the partner application (e.g., "auto-approve if client.verification_level >= full AND client.country_code in [...]")
- Filament: Partners admin resource (list with filters; detail with tabs for Profile, Commission Plan, Tree Position, IB Wallet [4.2 wires this], Commissions, Tracking Links [4.3], Banners [4.3]); Applications queue (pending partner_applications via the auto-approval queue)
- Filament: Commission Plans admin (CRUD with rule builder consuming §11; boundary validation enforced at save)
- Portal: "Become a Partner" page — links to partner application form (defined in §10 forms with default seed; brand-customizable)
- Application flow: portal client submits "Partner Application" form (defined via M2.1 — seeded for brands that enable partners) → form submission triggers partner application creation → AutoApprovalEngine evaluates → on approval, `partners.status = active`
- Plan boundary validation:
  - When admin assigns a commission_plan to a partner, validate the partner's tree position is compatible
  - When admin edits a commission_plan with active partners assigned, step-up required (`commission_plan_change` sensitive op from §22)
- Eloquent observer: on Partner creation, generate unique `partner_code` (e.g., 8-char alphanumeric, brand-prefixed)
- API:
  - `GET/POST/PUT /api/admin/v1/partners`
  - `GET/POST/PUT /api/admin/v1/commission-plans`
  - `POST /api/admin/v1/partners/{id}/approve`
  - `POST /api/admin/v1/partners/{id}/reject`
  - `POST /api/portal/v1/me/partner-application` (client applies)
  - `GET /api/portal/v1/me/partner-status`
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=PartnerResource` + `CommissionPlanResource` + `CommissionPlanRuleResource`. Custom permissions: `partner.approve_application`, `partner.reject_application`, `partner.suspend`, `partner.reassign_parent`, `commission_plan.change_boundaries` (high-impact change requiring `commission_plan_change` step-up in M5). Update role seeder.

**UI/UX**:
- **Partners resource (admin, full-width)**:
  - **Table**: columns `partner_code` (badge with copy icon), `client_name` (linked to Client detail), `status` (badge: pending_application/active/suspended/closed), `parent_partner` (linked or "Top level"), commission_plan name, total accrued (this month), referred clients count, `created_at`. Filters: status (default active), commission_plan, has-downline, has-conversions-this-month, country (via Client). Search: partner_code, client name/email. Default sort: `created_at` desc. Per-row actions: edit, "Approve application" (when pending; opens modal with reviewer notes; step-up triggered in M5), "Reject application" (with reason), "Suspend" (with confirmation + reason), "Reassign parent" (modal), view downline tree.
  - **Form** (2-section): Section "Identity": `client_id` (Searchable Select), `partner_code` (auto-generated, read-only), `parent_partner_id` (Searchable Select within plan boundaries). Section "Assignment": `commission_plan_id` (Select), `settings_json` (KeyValue). Read-only on `status` (managed by actions). Validation: live on parent_partner choice for circular-reference protection.
  - **Infolist** (view page, full-width): identity + commission plan + tree position visualization (mini tree) + referred clients summary + this-month/lifetime stats + recent commission accruals timeline.
  - **Applications queue page** (custom Filament Page): tab inside Partners resource showing `status = pending_application` partners; reviewer can approve/reject/request-more-info; bulk approve with confirmation.
  - **Empty state**: "No partners yet — partners apply via the portal once they're verified clients."
- **CommissionPlans resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `name`, `plan_kind` (badge: CPA/CPL/revshare/volume_rebate/hybrid), `is_active`, partners-assigned count (badge linked to filtered Partners list), `created_at`. Filter: plan_kind, active/inactive. Search: code, name. Default sort: `name` asc. Per-row: edit (step-up required if active partners assigned), duplicate (creates draft copy), soft-delete (only if zero partners assigned). Bulk: deactivate.
  - **Form** (3-section): Section "Definition": `code` (snake_case-forced, unique-validated live), `name` (translatable), `description`, `plan_kind` (Select with reactive form sections below). Section "Boundary settings" (KeyValue widget with typed inputs): `max_tier_override_rate` (percent 0-100), `min_partner_keep_rate` (percent), `max_client_rebate_rate` (percent), `total_partner_pool_cap` (Money), `commission_hold_days` (number, default 30), `clawback_eligible_days` (number, default 90). Section "Rules": Repeater of CommissionPlanRule — each row has `event_trigger_code` (Select: trade.closed / transaction.deposit_completed / client.verified / etc.), `condition` (embedded **RuleBuilder** from M1.5), `formula_json` (reactive per plan_kind — fixed_amount inputs / percentage inputs / tiered Repeater), `currency_code` (for fixed amounts), `per_event_cap`, `monthly_cap`, `is_active` toggle.
  - **Infolist**: shows boundaries + rules in a clean read-only format; "Simulate" action (test the plan against synthetic trade events).
  - **Empty state**: "No commission plans defined — create one to start onboarding partners."
- **Portal "Become a Partner" page** (in portal panel for authenticated Clients):
  - Visible only to verified clients (`verification_level >= full`) and not already partners
  - Section 1: explainer copy about the partner program (configurable per brand)
  - Section 2: application form (renders the seeded "Partner Application" form via M2.1's form-rendering)
  - On submit: confirmation + status page showing "Pending review"
  - For applicants in review: status banner with last-update timestamp; can withdraw application

**Dependencies**: 3.3 (auto-approval engine for partner_application), M2 (forms for application + verification level gating), M1 (Rule Engine for commission plan rules).

**Provides**: Partner records consumed by 4.2 (tree splits, IB wallets, commission calculator) and 4.3 (partner panel + tracking).

**Decision points**:
- **Initial seeded commission plan** — what's the default? Recommend: one "Standard CPA" plan ($150 USD per FTD where client.first_deposit_amount >= $500) + one "Standard Revshare" plan (20% of trading revenue). Brand admins customize.
- **Partner application form fields** — minimum recommended: business name (optional), website (optional), country (required), preferred commission model (CPA/Revshare/Hybrid), expected monthly referrals, marketing experience description.
- **Partner application step-up** — `partner_application_approval` sensitive op enforced from M5. In M4, the action exists but step-up doesn't engage until M5's auth+sensitive-ops infrastructure lands.
- **Suspended partners** — keep tracking links active (suspended pending review) vs deactivate immediately? Recommend deactivate immediately (clicks rejected with 410 Gone).

**Acceptance criteria**:
- Portal client submits partner application → admin sees in Applications queue
- Admin approves; `partners.status` becomes `active`; `partner_code` assigned
- Admin creates a CPA commission plan with a rule "$150 per first deposit ≥ $500"; rule validation works
- Plan boundary edit attempt with active partners triggers warning (step-up wires in M5)
- API tests cover happy path, validation, cross-brand isolation

---

### Epic 4.2 — Tree splits + client rebates + IB wallets + commission calculator

**Purpose**: The commission engine. Multi-tier cascade. Client rebates. IB wallets via Internal Wallet platform. Real-time accrual subscribing to TradeClosed and Transaction events.

**Scope**:
- In: `partner_tree_splits` (parent→child edge with override rate), cascade composition hop-by-hop, `partner_client_rebates` per referred client, commission calculator subscribing to events, cascade flow (P0 resolution → eligibility → P0 rule evaluation → client rebate → upline cascade → pool-cap check → persist + immediate wallet credit), commission_records lifecycle (pending → approved → paid + clawback), IB wallets via Internal Wallet platform with auto-create + bucket promotion job, cashback wallets for client rebates.
- Out: partner panel UI (4.3); tracking links (4.3); commission reports (4.3).

**Deliverables**:
- Migrations:
  - `partner_tree_splits` per (parent_partner × child_partner): override_rate (percentage 0-100), is_active, set_by_user_id, effective_from, effective_until (nullable; null means current)
  - `partner_client_rebates` per (partner × client): rebate_rate (percentage 0-100), is_active, set_by_user_id, effective_from
  - `commission_records` per accrual event: brand_id, recipient_type enum (partner / client_rebate), recipient_partner_id (when partner), recipient_client_id (when client_rebate), source_event_type (trade_closed / transaction_deposit / client_verified / etc.), source_event_id (polymorphic FK to trade/transaction/etc.), source_event_data_json (snapshot), parent_commission_record_id (nullable, links to the P0 record for cascade descendants), cascade_chain_json (full chain summary), partner_tree_split_id (nullable, the edge that produced this hop's amount), partner_client_rebate_id (nullable), commission_plan_id, commission_plan_rule_id, calculated_amount, calculated_currency_code, accrued_at, status enum (pending / approved / paid / clawback_initiated / clawback_completed / void), promoted_at (when credit→balance moved on the wallet), wallet_credit_transaction_id (FK to the §13 transaction recording the wallet impact)
- `CommissionCalculator` service that subscribes to:
  - `TradeClosed` event (from 3.5) — evaluates partner_application-eligible TradeClosed against commission plan rules
  - `Transaction::completed` event for deposits (CPA on FTD; revshare on trading-related fees later)
  - `Client::verified` event (when a client's verification level changes — for CPL-like rules)
  - Cascade flow per §19:
    1. **Resolve P0** (the closest partner): walk `lead_attribution` → find partner_id → load Partner
    2. **Eligibility**: evaluate `commission_plan_rules.condition` against the event context
    3. **P0 rule evaluation**: compute base amount per `formula_json`; apply per-event and monthly caps
    4. **Client rebate carve-out**: if `partner_client_rebates` exists for (P0, client), peel off rebate_rate% of the P0 amount → create `client_rebate` commission_record + credit client's cashback wallet
    5. **Upline cascade**: for each ancestor partner via `parent_partner_id`, evaluate the (parent → previous-step's partner) `partner_tree_splits.override_rate`; remaining amount continues up
    6. **Pool-cap check**: if `total_partner_pool_cap` would be exceeded, proportionally scale all hops in this cascade
    7. **Persist**: write commission_records for each hop with `cascade_chain_json`; trigger immediate IB-wallet credit
- `CreditCommissionToIbWalletAction(CommissionRecord)`:
  - Resolves or creates the partner's IB wallet (an account_type `kind=wallet` linked to `InternalWalletPlatform`) — auto-create on first commission per partner per currency
  - Posts credit transaction (§13) to `credit` bucket of the IB wallet
  - Updates `commission_records.wallet_credit_transaction_id`
- For client rebates: same flow but to `cashback_wallet` account (a special wallet account_type, also via InternalWalletPlatform) — auto-create on first rebate
- `PromoteApprovedCommissionsJob` scheduled daily: for each commission_record with `status = approved AND promoted_at IS NULL AND accrued_at < now() - commission_hold_days days`, transfer credit-bucket → balance-bucket on the wallet, set `promoted_at`
- `ClawbackCommissionAction(CommissionRecord, reason)`: writes inverse transaction to wallet (negative-balance allowance per §19 `ib_wallet_negative_balance_policy` brand setting); admin alert when wallet goes negative
- Tree-edge editing UI: a partner can adjust their downline partner's split rate within plan boundaries; admin can override any edge (audit-logged)
- Eloquent observer: lead conversion (M1.2 `ConvertLeadToClientAction`) writes `partner_id` from `lead_attribution.partner_id` (filled by 4.3 tracking link resolver, but the column lives in `lead_attribution` from M1.1) to the new Client record
- Filament: IB Wallets admin (per-partner balances per currency; manual adjustment with audit), Commission Records admin (filter, search, drill into cascade), Cashback Wallets admin
- API:
  - `GET /api/admin/v1/partners/{id}/commission-records`
  - `GET /api/admin/v1/partners/{id}/ib-wallet`
  - `POST /api/admin/v1/partners/{id}/ib-wallet/adjust` (manual adjustment, audit logged)
  - `POST /api/admin/v1/commission-records/{id}/clawback`
  - `GET /api/admin/v1/clients/{id}/cashback-wallet`
- Domain events:
  - `App\Events\Partners\CommissionAccrued`
  - `App\Events\Partners\CommissionPromoted`
  - `App\Events\Partners\CommissionClawedBack`
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=CommissionRecordResource` + `PartnerTreeSplitResource` + `PartnerClientRebateResource` + `IbWalletResource` (read view of trading_accounts where kind=wallet for partners). Custom permissions: `commission_record.clawback`, `commission_record.manual_adjust`, `ib_wallet.manual_adjust`, `cashback_wallet.manual_adjust`, `partner_tree_split.override` (admin overrides partner-set rates). Update role seeder.

**UI/UX**:
- **Commission Records resource (admin, full-width)**:
  - **Table**: columns `accrued_at`, `recipient_type` (badge: partner / client_rebate), recipient name (linked), source_event (badge), source event timestamp, `calculated_amount` + currency, `status` (colored badge: pending / approved / paid / clawed_back / void), `promoted_at`. Filters: status, recipient_type, currency, source_event_type, accrual date range, partner_id (if focused), commission_plan_id. Search: recipient name. Default sort: `accrued_at` desc. Per-row actions: view cascade detail (modal — see below), clawback (with reason; requires `commission_record.clawback` permission), manual adjust (with reason; high-step-up). Bulk: CSV export.
  - **Cascade detail modal**: visualizes `cascade_chain_json` as a vertical flow — "Trade closed by Client X → P0 [partner_code] received $A → split [rate]% to upline [partner_code] received $B → split [rate]% to upline [partner_code] received $C". Each hop is linked to the relevant CommissionRecord. Shows pool-cap scaling factor if applied.
  - **Infolist** (view page): full cascade visualization + linked transactions + clawback history if any.
  - **Empty state**: "No commission records yet — commissions accrue when referred clients trade or transact."
- **IB Wallets admin page** (custom Filament Page tied to TradingAccounts where kind=wallet, partner-context, full-width):
  - **Table**: columns partner (linked), `currency_code`, `credit_bucket_amount`, `balance_bucket_amount`, `total`, last_credit_at, last_promotion_at. Filter: currency, partner. Default sort: balance desc. Per-row: view transactions (drill to wallet account's full transaction history), manual adjust (modal with debit/credit + reason; `ib_wallet.manual_adjust` permission + audit).
- **Cashback Wallets admin page** (similar structure for client cashback wallets, full-width).
- **Partner Tree Splits resource (admin, full-width)**:
  - **Table**: columns parent_partner (linked), child_partner (linked), `override_rate` (percentage badge), `is_active`, set_by_user (avatar), `effective_from`, `effective_until`. Filter: by parent or child partner, active/inactive. Default sort: `effective_from` desc. Per-row: edit (admin override; audit-logged), expire (sets effective_until to now).
- **Partner Client Rebates resource (admin, full-width)**: similar structure for (partner × client) rebate rates.
- **Empty/error states**: clear messages where wallets haven't been created yet; "Auto-creates on first commission accrual" cue.

**Dependencies**: 4.1 (partners + commission plans); 3.4 (Internal Wallet platform for IB + cashback wallets); 3.5 (TradeClosed events drive accrual); 3.3 (auto-approval engine for partner_payout — registered here).

**Provides**: Commission accrual + wallets consumed by 4.3 (partner panel shows balances + withdraw); subscribed-to by future bonus engine for partner-referred client bonuses (M8).

**Decision points**:
- **`commission_hold_days` default** — 30 days (industry standard for chargeback window)? Tunable per commission_plan.
- **Clawback negative-balance policy** — `block_with_alert` (default, safest) / `allow_with_alert` / `disable_partner` (extreme). Per `ib_wallet_negative_balance_policy` brand setting.
- **Cashback wallet existence** — confirmed per your earlier prompt that this lands at MVP. Recommend single cashback wallet per client (one wallet account, multi-currency-capable internal wallet platform).
- **Multi-tier depth** — hard cap recommended (e.g., 5 levels) to limit cascade complexity. Configurable per brand.

**Acceptance criteria**:
- A test client (referred by partner P_A who is downline of P_B) deposits → no commission (deposit alone doesn't trigger CPA by default)
- Same client closes their first trade → commission cascade:
  - P_A gets `partner` commission per their plan
  - Cashback (if `partner_client_rebates` configured for P_A→client) carved off P_A's amount
  - P_B gets `partner` commission per the (P_B → P_A) split rate
- Commission records written with full `cascade_chain_json`
- Credits land in IB wallet's `credit` bucket immediately
- After `commission_hold_days`, `PromoteApprovedCommissionsJob` moves credit → balance
- Clawback writes inverse; balance can go negative if policy allows
- Pool-cap proportional scaling test: rule with cap of $100, cascade naturally produces $150 across 3 hops → each hop scaled to ⅔ of natural
- Pest tests: cascade composition, eligibility, pool-cap scaling, clawback, idempotency

---

### Epic 4.3 — Partner panel + tracking links + payouts

**Purpose**: The partner-facing UI. Tracking link infrastructure. Banners. Withdrawal from IB wallet via the standard withdrawal flow. Legacy partner_payouts for batch disbursements.

**Scope**:
- In: Partner Filament panel (`/partner/{brand-slug}`) **authenticated as `Client`** (not `Partner` — see Panel auth notes below), with Dashboard / Links / Banners / Downline / Conversions / Commissions / IB Wallet / Profile; tracking link resolver; partner_clicks partitioned table; first-party cookie attribution; banners via Media Library; partner withdrawal flow; batch payouts for admin; auto-approval engine partner_payout operation type.
- Out: deep partner analytics (M13); cross-brand partner accounts (out of scope).

**Panel auth setup (in this epic)**:
- The partner panel uses **`Client`** as the authenticatable model (same as portal — confirmed in README cross-cutting conventions)
- Add middleware `EnsureClientIsPartner` on the partner panel: checks that the authenticated `Client` has an associated, active `Partner` record; otherwise returns 403 with a "Become a partner" link to the portal application page
- `->maxContentWidth(MaxWidth::Full)` on the partner panel
- Partner-specific theme: between portal (light, client-facing) and admin (denser); emphasizes data visualization (downline tree, commission tables)
- Auth flow: a Client logs into the portal as themselves; if they're an approved Partner, the portal includes a "Partner Dashboard" link that opens `/partner/{brand-slug}` (same session — Filament sees the same `Client` authenticated)
- Tenancy on partner panel against `Brand` (same tenant model as admin + portal)

**Deliverables**:
- Migrations:
  - `partner_tracking_links` per partner: slug (unique within partner), destination_url, campaign_metadata_json (UTM defaults), is_active, click_count_cached, conversion_count_cached
  - `partner_banners` per brand: title, media_library_uuid (banner image/HTML), dimensions, is_active, target_partner_ids_json (nullable — null means all partners)
  - `partner_clicks` partitioned by clicked_at month: partner_id, partner_tracking_link_id, clicked_at, ip, user_agent, referrer, landing_page, utm_*_snapshot, cookie_id (for attribution session linking), country_code_resolved (from GeoIP)
  - `partner_payouts` per (partner × period): brand_id, total_amount, currency_code, period_start, period_end, status enum, initiated_by_user_id, initiated_at, decided_at, decided_by_user_id, payout_method enum (bank_wire / crypto / other), payout_details_encrypted_json, related_commission_record_ids_json
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=PartnerTrackingLinkResource` + `PartnerBannerResource` + `PartnerPayoutResource`. Custom permissions: `partner_payout.execute`, `partner.edit_downline_rate`, `partner.edit_client_rebate`. Update role seeder.
- Filament Partner panel mounted at `/partner/{brand-slug}` (auth: Client; `EnsureClientIsPartner` middleware) with the spec'd pages:
  - **Dashboard**: balance summary (IB wallet credit + balance per currency); recent activity; this-month commission accrual; click → registration → FTD funnel
  - **Tracking Links**: list + create + edit; copy-link button; per-link clicks + conversions
  - **Banners**: gallery view of available banners; copy embed HTML per banner
  - **Downline**: tree visualization (depth ≤ 5); per-edge split rate editor (within plan boundaries)
  - **Conversions**: referred clients list with status (lead/client/verified/funded/active) + per-client rebate editor
  - **Commissions**: full commission_records list with filters; per-record drilldown with cascade_chain
  - **IB Wallet**: balance display + withdraw button; per-currency transactions
  - **Profile**: edit non-restricted fields; brand-configurable PII masking for downline views (e.g., show referred-client first-initials only)

**UI/UX**:
- **Partner panel chrome**: distinct theme from admin; primary color from brand palette; full-width layout; top-bar shows partner's name (the Client's name) + partner_code badge + brand tenant switcher (if Client is approved partner in multiple brands)
- **Dashboard page** (full-width grid, 4 columns on desktop, 2 on tablet, 1 on mobile):
  - Top row: 4 stat cards — IB wallet balance per currency / pending commissions count / this-month accrual / lifetime commission earned
  - Funnel widget: clicks → leads → clients → verified → funded — horizontal bar funnel with percentages
  - Recent activity feed: last 20 commission accruals + tracking link clicks + downline changes
  - Empty state: "Welcome! Start by creating your first tracking link from the Links page."
- **Tracking Links page**:
  - **Table**: columns `slug`, `destination_url` (truncated + tooltip full), click_count_cached (badge), conversion_count_cached (badge), `is_active` (toggle), `created_at`. Filter: active/inactive. Search: `slug`. Default sort: `click_count_cached` desc. Per-row actions: edit, "Copy link" (shows full URL + copy-to-clipboard), QR-code generator (modal), soft-delete.
  - **Form**: `slug` (auto-suggested from partner_code + slug), `destination_url`, `campaign_metadata_json` (key-value: UTM defaults), `is_active` toggle.
  - **Empty state**: "No tracking links yet — your first link will start sending traffic to your referrals."
- **Banners page** (grid layout, full-width):
  - Card per available banner: thumbnail preview, dimensions, "Copy embed HTML" button, "Download" button
  - Filter: by dimensions, by campaign tag
- **Downline page** (full-width):
  - Tree visualization (D3 or recharts-style) showing partner + up to 5 levels deep with each node showing name (masked per brand setting) + active client count
  - Click a node → side panel with edge edit form: split rate slider (within plan boundaries, with min/max indicators), effective_from datepicker
  - Confirmation modal on save with "this change applies to all future commissions" warning
- **Conversions page**:
  - **Table**: columns referred_client_name (PII-masked per brand setting), country (flag), status (badge: lead/client/verified/funded/active), first_deposit_amount (if funded), lifetime_volume, joined_at, last_active. Filters: status, country, joined date range. Search: by masked name. Default sort: `joined_at` desc. Per-row action: "Set rebate rate" (modal with slider within `max_client_rebate_rate` plan boundary).
  - **Empty state**: "No referrals yet — share your tracking links to start referring clients."
- **Commissions page**:
  - **Table**: columns `accrued_at`, source event (badge: trade_closed / deposit_completed / etc.), referred client (masked), calculated_amount (with currency), status (badge: pending / approved / paid / clawed_back), promoted_at. Filters: status, source_event_type, currency, accrual date range. Search: by client name. Default sort: `accrued_at` desc.
  - **Per-row drilldown** (modal): shows `cascade_chain_json` as a readable diagram — "Trade closed by Client X → P0 partner Y received $A → split to upline Z received $B"
  - CSV export action
- **IB Wallet page**:
  - Per-currency cards: each card shows credit-bucket + balance-bucket + total; "Withdraw" button (only enabled on balance > min threshold)
  - Transactions table below: filterable by currency, type (commission_credit / promotion / withdrawal / clawback), date range
  - Withdraw flow: opens modal with currency / amount / withdrawal method (Select from PSP routing) / confirmation; uses M3.3 WithdrawalService
- **Profile page**:
  - Identity + locale + address (mirrored from portal but partner-context-tagged)
  - Notification preferences for partner-category notifications
- **Empty state convention**: every partner-panel table has a partner-specific empty state with a primary action ("Create tracking link", "View banners", etc.)
- **Mobile considerations**: tree visualization gracefully degrades to a list view on <768px; cards stack single-column; modals become full-screen

- Tracking link resolver: `/r/{partner_code}/{slug}` route on `app-web`:
  - Records click in `partner_clicks` (async via queue to avoid blocking redirect)
  - Sets first-party cookie `_pa_partner_click_id` (90-day window, configurable)
  - 302-redirects to `destination_url` with UTM params merged from `campaign_metadata_json`
- Lead attribution integration: when JS tracker fires (from M1.1), check cookie → populate `lead_attributions.partner_id` + `partner_click_id`; from then, the client's conversion flows attribute correctly
- Partner withdrawal flow: partner uses Partner panel → withdraw → reuses M3.3 WithdrawalService with `withdrawal_target = ib_wallet` context → PSP routing per usual + approval engine; partner withdraws from `balance` bucket only (credit can't be withdrawn — see M3.4)
- Legacy partner_payouts (admin-initiated bulk): admin Filament page to bulk-process pending commissions for selected partners → creates `partner_payout` rows → AutoApprovalEngine evaluates `partner_payout` operation type → on approval, executes payout (bank wire / crypto) outside the standard PSP flow (since these are typically off-PSP)
- Register `partner_payout` operation type with AutoApprovalEngine
- API (partner panel — `/api/partner/v1/*`):
  - `GET /api/partner/v1/me` (partner profile + plan summary)
  - `GET/POST/PUT /api/partner/v1/me/tracking-links`
  - `GET /api/partner/v1/me/banners`
  - `GET /api/partner/v1/me/downline`
  - `PUT /api/partner/v1/me/downline/{child_partner_id}/split-rate`
  - `GET /api/partner/v1/me/conversions`
  - `PUT /api/partner/v1/me/conversions/{client_id}/rebate-rate`
  - `GET /api/partner/v1/me/commission-records`
  - `GET /api/partner/v1/me/ib-wallet`
  - `POST /api/partner/v1/me/withdrawals`
- API (admin):
  - `GET/POST/PUT /api/admin/v1/partner-banners`
  - `GET /api/admin/v1/partner-payouts`
  - `POST /api/admin/v1/partner-payouts/batch` (generate payouts for selected partners + period)
  - `POST /api/admin/v1/partner-payouts/{id}/approve`
  - `POST /api/admin/v1/partner-payouts/{id}/execute`
- Analytics events emitted (consumed by M7 analytics): `partners.click_recorded`, `partners.tracking_link_created`, `partners.banner_used`, `partners.withdrawal_initiated`, `partners.batch_payout_initiated`

**Dependencies**: 4.1 (partners), 4.2 (commission records + IB wallets), 3.2 (PSP for withdrawals), 3.3 (auto-approval engine — partner_payout op registers here).

**Provides**: Working partner program. Lead attribution from tracking → click → registration → commission complete.

**Decision points**:
- **Tracking cookie window** — 90 days default? (Industry varies 30-180 days)
- **First-party cookie domain** — per brand or per top-level domain? Per-brand for isolation.
- **Banner formats** — HTML iframes only, or also static images with download? Both; HTML enables dynamic UTM injection.
- **Partner withdrawal min amount** — same as client withdrawal min? Usually higher; configurable per brand. Recommend $50 minimum for partner withdrawal.
- **PII masking in downline views** — first-initials only / full name / configurable per brand? Configurable; default first-initials.

**Acceptance criteria**:
- Partner creates a tracking link → copies URL → opens in incognito browser
- Click is recorded; cookie set; redirect works
- A registration through the JS tracker links the new lead to the partner via cookie
- Lead → client conversion preserves the partner attribution
- Client closes a trade → cascade flows → IB wallet credited
- Partner withdraws from IB wallet → standard withdrawal flow with PSP → admin approves → funds disbursed
- Admin initiates batch payout for 5 partners → AutoApprovalEngine evaluates → admin approves each → executes
- Pest tests: click attribution, cookie handling, downline split editing within bounds, withdrawal flow, batch payout creation

---

## Cross-milestone decision points

- **Commission plan templates** — recommended initial seeds covered in 4.1
- **Cashback wallet** — confirmed in MVP per your prompt
- **Multi-tier depth cap** — recommend 5 per brand; tunable
- **PII masking in partner downline views** — security-vs-utility trade-off

## Gate criteria — end of M4

- [ ] Partner applies via portal; admin reviews; approved
- [ ] Partner generates tracking link; click is recorded; cookie persists
- [ ] Click → lead capture → lead-to-client conversion preserves partner attribution
- [ ] Client closes trade → commission cascade computes correctly (P0 + upline + rebate)
- [ ] IB wallet credit lands immediately; bucket promotion after hold days works
- [ ] Partner withdraws from IB wallet; PSP path completes; approval engine engaged
- [ ] Admin batch-payout flow creates partner_payouts; AutoApprovalEngine handles
- [ ] Clawback negative-balance behavior matches configured policy
- [ ] All M4 API endpoints documented
- [ ] Pest suite green; commission cascade tests cover all branches
- [ ] Cross-brand isolation verified

## Risks & considerations

- **Commission cascade is the most complex single piece of logic in MVP.** Each branch — eligibility, rule evaluation, rebate carve-out, upline iteration, pool-cap scaling — has subtle correctness requirements. Write the test cases before the code. Aim for 90%+ branch coverage on `CommissionCalculator`.
- **Idempotency on TradeClosed-driven commissions**: a TradeClosed event firing twice (replay, retry) must not double-credit. Use the (event_type, source_event_id) tuple as the dedupe key on commission_records.
- **Tree-split UX**: partners editing their downline's split rate within plan boundaries is a delicate UX. Validation messages must explain WHY a rate is rejected ("Would push downline below their plan's `min_partner_keep_rate` of 20%"). Don't just show "invalid".
- **Click table volume**: `partner_clicks` will be the highest-volume table after `analytics_events`. Partitioning by month is essential. Plan retention (defaults to 2 years, configurable per brand).
- **Cookie handling across browsers**: third-party cookie blocking is universal. First-party cookies survive but require the redirect to land on the brand's own domain. Document this requirement clearly for partners using their own landing pages.
- **Multi-currency commissions**: a partner downline might have clients trading in different currencies. Commissions accrue in the source currency (client's trading-account currency or transaction currency) but the IB wallet is multi-currency-bucket; conversion happens only on withdrawal. Don't pre-convert.
- **Pool-cap scaling with rebates**: if both rebates and pool-cap are in play, order matters. Rebates come out FIRST (from P0's natural amount), THEN pool-cap applies to the surviving cascade. Document this clearly in the calculator's tests.
