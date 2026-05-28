# Milestone 7 — Analytics Foundation + MVP Launch

The last milestone before production. Analytics event capture (so launch metrics start accumulating from day one). Basic dashboards. **Real trading platform integration** replacing the MockTradingPlatform. Pre-production polish. Production launch.

## Position in plan

- **Phase**: MVP — final milestone before launch
- **Prerequisites**: M6 complete (notifications operating; support infrastructure operating)
- **Enables**: Production launch. Post-MVP milestones (M8+).
- **Epics**: 3

## Spec references

- §15 Trading Accounts + Platform Abstraction — real provider integration
- §17 Product Analytics & Event Tracking — capture + basic dashboards (funnels + segments in M13)
- §27 Runtime Health — pre-prod polish
- §28 Release Engineering — pre-prod polish

## Epics

### Epic 7.1 — Analytics event capture

**Purpose**: The event-stream foundation. Every domain event becomes an analytics event. Portal JS SDK captures user-side events. Identity resolution links anonymous → identified.

**Scope**:
- In: `analytics_events` table (monthly partitioned), event_definitions registry, `RecordAnalyticsEvent` action, `DomainEventToAnalyticsSubscriber`, portal JS SDK, ingestion endpoint, IdentityResolver, `BackfillIdentityJob`, PII handling, consent gating, retention policy.
- Out: funnels / segments / retention analysis (M7.2 only basic dashboards; advanced in M13); external destinations (Segment / Mixpanel) (M13); per-brand event taxonomy customization (use the seeded core taxonomy + admin custom in M13).

**Deliverables**:
- Migrations:
  - `analytics_events` partitioned by occurred_at month: event_code, subject (polymorphic), brand_id, occurred_at, properties_json, source enum (server / client_js / mobile / system), anonymous_id (nullable), client_session_id (nullable), ip_hashed (per PII scrubbing), user_agent_hashed
  - `event_definitions` registry: code (PK), display_name, description, category, expected_properties_json (declared schema), pii_fields_json (which properties are PII), seeded_or_custom enum
  - `analytics_identities` per (anonymous_id × subject_id): subject_type, subject_id, anonymous_id, linked_at
- Model events: `AnalyticsEvent` with high-volume index strategy
- `RecordAnalyticsEvent(event_code, subject, properties)` action — single canonical entry point; respects PII scrubbing + consent gating
- `DomainEventToAnalyticsSubscriber`: listens to every domain event from M1-M6; maps to corresponding analytics events
- Portal JS SDK:
  - `window.analytics.identify(client_id, traits)`
  - `window.analytics.track(event_code, properties)`
  - `window.analytics.page(name, properties)` (auto-fires on page navigation)
  - Anonymous_id stored in first-party cookie (matches partner click cookie behavior from M4.3)
  - Batched track sends (5-second window or 20-event buffer)
  - Auto-capture: page views, link clicks (configurable), form submissions
  - Privacy: respects DNT header; respects portal consent toggle (M5 consents)
- `POST /api/portal/v1/events/batch` ingestion endpoint (batched track from JS SDK; auth via session cookie + CSRF)
- `IdentityResolver`:
  - At login/registration, fires `IdentityResolved` event linking anonymous_id → subject_id
  - `BackfillIdentityJob` retroactively updates historical analytics_events with subject_id when anonymous_id matches
- `daily_event_aggregates` materialized view via `RefreshDailyAggregatesJob` nightly: pre-computed daily counts per (brand × event_code × dimensions) for fast dashboard rendering
- Seeded `event_definitions` for core taxonomy (every event referenced in M1-M6 + this milestone):
  - `lifecycle.*` (registration, conversion, status changes)
  - `auth.*` (login, 2FA, step-up)
  - `security.*`
  - `payments.*` (transactions)
  - `trading.*` (account opening, trades)
  - `engagement.*` (notifications)
  - `partner.*` (clicks, applications, commissions, payouts)
  - `support.*` (tickets)
  - `compliance.*` (alerts, cases, STR — tagged never-export)
  - `privacy.*` (DSAR, erasure, consent)
- PII handling:
  - `event_definitions.pii_fields_json` declares which properties are PII
  - `PiiAttributeScrubber` (from M0.3) consulted before persistence
  - Hashed IP / UA only stored (one-way hash with brand-secret salt)
- Consent gating:
  - Marketing-purpose events (track for marketing analysis) require `client.has_consent('analytics_marketing')` per M5 consent purposes
  - Operational events (logins, transactions) don't require consent (legitimate-interest basis)
  - `event_definitions` declares the consent basis per event
- Retention:
  - `analytics_events` retention category: `analytics_data`, default 730 days (2 years), tunable per jurisdiction
  - `RetentionPolicyEnforcementJob` from M5 cascades — purges expired partitions
- Filament:
  - Analytics Cluster (admin):
    - Event Definitions browser (search / filter by category / view declared properties)
    - Recent Events stream (filterable by subject / brand / category — debugging tool)
- API:
  - `GET /api/admin/v1/analytics/event-definitions`
  - `GET /api/admin/v1/analytics/events` (filterable; paginated; admin-only)
  - `POST /api/portal/v1/events/batch` (ingestion)
- **Policies (Shield-generated)**: `EventDefinitionResource`, `AnalyticsEventResource` (read-only by default), `AnalyticsIdentityResource`. Custom permissions: `analytics_event.view_pii_fields` (gated to compliance roles for compliance investigations), `event_definition.edit` (changes to PII tagging — high-impact, gated to brand_admin+). Update role seeder.

**UI/UX**:
- **Event Definitions browser** (admin, full-width, read-mostly):
  - **Table**: `code` (badge), `display_name`, `category` (badge), `pii_fields_count` (icon if > 0), `seeded_or_custom` (badge). Filter: category, has-pii, custom-only. Search: `code`, `display_name`. Default sort: `category` + `code`. Per-row: view (modal showing full `expected_properties_json` schema + sample event).
- **Recent Events stream** (admin, full-width, debugging tool):
  - **Table**: `event_code` (badge), subject (linked or "anonymous + cookie hash"), brand (badge), `occurred_at` (relative + tooltip absolute), source (badge: server/client_js/mobile/system). Filters: event_code, subject, source, date range. Search: subject name. Default sort: occurred_at desc. Auto-refresh option (poll every 10s).
  - Per-row: view detail (modal showing full `properties_json` pretty-printed with PII fields masked for non-permitted roles).
  - **Empty state**: "No events captured yet — install the portal JS tracker."
- **Portal JS tracker behavior**:
  - Auto-shows a "Cookie & analytics" banner on first visit (per brand config + GDPR jurisdiction)
  - Banner: "Analytics" / "Marketing" toggles + "Accept all" / "Accept essential" / "Customize"
  - Banner doesn't block portal use; defaults reflect brand settings
- **Empty/Loading/Error**: "Stream paused — no recent events" if no events in last 5 minutes (debug helpful); ingestion-error toast if endpoint fails

**Dependencies**: M1-M6 (events to subscribe to).

**Provides**: Event stream consumed by 7.2 (dashboards), M8 (marketing campaign conversion attribution), M13 (advanced analytics + destinations).

**Decision points**:
- **JS SDK auto-capture** — page views and link clicks on by default; form submissions off (PII risk). Tunable per brand.
- **Anonymous_id cookie duration** — 1 year default (matches partner cookie); shorter for privacy-strict brands.
- **Daily aggregate refresh time** — 02:00 UTC default; brand can shift per primary timezone.
- **Retention** — 730 days default; some jurisdictions require shorter (e.g., 13 months in EU under certain interpretations).

**Acceptance criteria**:
- Portal page load fires `pageview` event; arrives in `analytics_events` within 5 seconds
- Domain event (e.g., `Transaction::completed`) auto-emits `payments.deposit_completed` analytics event
- Identity resolution: anonymous browsing → registration → historical events backfilled with new subject_id
- PII fields stripped before persist
- Marketing-consent toggle off → marketing-purpose events not captured
- Daily aggregates job runs; counts match raw event-table counts
- Compliance events tagged never-export
- Pest tests: action invocation, PII scrubbing, consent gating, identity backfill

---

### Epic 7.2 — Basic dashboards

**Purpose**: First-pass dashboards consumed by admins from day one of launch. Not advanced funnels / segments / cohorts (those wait for M13). Just the metrics that matter for launch.

**Scope**:
- In: Per-brand Overview dashboard, Client Lifecycle counts, Transaction Volume, KYC Funnel, Partner Conversion + Commission Accrual, Trade Volume + Activity. Powered by `daily_event_aggregates` + direct queries where appropriate.
- Out: Custom dashboards / saved-views (M13); cross-brand views (M13); destination integrations Mixpanel/Segment (M13); behavioral segmentation (M13).

**Deliverables**:
- Filament Analytics Cluster widgets:
  - **Overview widget set** (brand-level):
    - New leads (today / 7-day / 30-day)
    - New clients (today / 7-day / 30-day; with conversion rate from leads)
    - Active clients (per current criteria from M5)
    - Total deposits + withdrawals (today / 7-day / 30-day; in brand base currency)
    - Open trades count
    - Open compliance cases
    - Open support tickets
  - **Client Lifecycle** dashboard page:
    - Funnel-style cards: Leads → Clients → Verified (KYC) → Funded (first deposit) → Active Trader → Dormant
    - Per-period filter (7d / 30d / 90d / custom range)
    - Per-source breakdown (organic / partner-referred / specific UTM)
  - **Transaction Volume** dashboard:
    - Deposits + Withdrawals over time (line chart with daily/weekly/monthly grain)
    - Per-PSP breakdown
    - Per-currency breakdown
    - Average deposit / withdrawal size
    - Success rate per PSP
  - **KYC Funnel** dashboard:
    - Submitted → Auto-approved by provider → Manually reviewed → Approved → Rejected
    - Time-to-decision averages
    - Per-provider breakdown
  - **Partner Performance** dashboard:
    - Total clicks (per partner / per source)
    - Click → Lead conversion rate
    - Lead → Client conversion rate
    - Per-partner commission accrual (current month)
    - Top 10 partners by FTD count
  - **Trading Activity** dashboard:
    - Total trade volume (lots / notional)
    - Active accounts (with at least one trade in window)
    - Per-platform breakdown
    - Win/loss aggregate stats
- Each widget uses `daily_event_aggregates` for fast rendering; falls back to direct queries with appropriate caching for ad-hoc time ranges
- All dashboards respect brand scoping + user role permissions
- Per-widget loading state with optimistic skeletons (Filament's built-in)
- Export each dashboard's data to CSV (admin action)
- API:
  - `GET /api/admin/v1/analytics/dashboards/overview`
  - `GET /api/admin/v1/analytics/dashboards/lifecycle?period=30d`
  - `GET /api/admin/v1/analytics/dashboards/transactions?period=30d`
  - `GET /api/admin/v1/analytics/dashboards/kyc`
  - `GET /api/admin/v1/analytics/dashboards/partners`
  - `GET /api/admin/v1/analytics/dashboards/trading`
  - `POST /api/admin/v1/analytics/dashboards/{code}/export`
- **Policies**: dashboards rendered via Filament Pages (not Resources); per-page Filament authorization (`canAccess()`) wired to Shield permissions: `dashboard.overview.view`, `dashboard.lifecycle.view`, `dashboard.transactions.view`, `dashboard.kyc.view`, `dashboard.partners.view`, `dashboard.trading.view`, `dashboard.export_csv`. Update role seeder — `super_admin` and `brand_admin` get all dashboard permissions; `compliance_officer` gets transactions + KYC + partners; `team_manager` gets lifecycle + trading; `member` gets overview only.

**UI/UX**:
- **All dashboards full-width** (`MaxWidth::Full`); responsive grid: 4 columns desktop / 2 columns tablet / 1 column mobile
- **Common dashboard chrome**:
  - Top bar: period picker (chips: 7d / 30d / 90d / custom range), brand-tenant indicator (informational), "Refresh now" button (forces cache flush), "Export CSV" button (page-action; gated)
  - Auto-refresh every 5 minutes via `->poll('5m')` on widgets
  - Last-updated timestamp visible per widget
- **Overview dashboard** (default landing for admin):
  - Top row stat cards (each with delta-vs-prior-period arrow): new leads / new clients / active clients / total deposits volume / total withdrawals volume / open compliance cases / open support tickets
  - Mid: line chart of new clients per day (last 30d) with smoothed trendline
  - Bottom: recent alerts feed (compliance + system + dormancy warnings)
- **Client Lifecycle dashboard**:
  - Funnel widget: horizontal stacked bar — Leads → Clients → Verified → Funded → Active Trader → Dormant, with absolute counts + conversion percentages between stages
  - Filter pills above: per-period, per-UTM-source, per-country
  - Drilldown: clicking a stage opens a filtered Clients/Leads list in a new tab
- **Transaction Volume dashboard**:
  - Stacked area chart of deposits + withdrawals over time (color-coded; deposit green, withdrawal blue)
  - Per-PSP breakdown bar chart
  - Per-currency breakdown pie chart with legend
  - Stat row: avg deposit / avg withdrawal / success rate per PSP / total fees
- **KYC Funnel dashboard**:
  - Funnel: Submitted → Auto-approved by provider → Manually reviewed → Approved → Rejected
  - Stat row: avg time-to-decision (provider-side), avg time-to-decision (manual review), approval rate by document type
  - Per-provider breakdown (when multiple KYC providers configured)
- **Partner Performance dashboard**:
  - Top row stats: total clicks (last 30d) / click→lead conversion / lead→client conversion / total commission accrued (this month) / commission paid (this month)
  - Top 10 partners by FTD count: bar chart (horizontal) with partner-code labels
  - Commission accrual over time: line chart
- **Trading Activity dashboard**:
  - Stat row: total trade volume / active accounts / total profit (broker side) / avg trades per active client
  - Per-platform breakdown (when multiple platforms registered): stacked bar
  - Win/loss aggregate stats: pie chart + numerical breakdown
- **Loading/Empty/Error states**:
  - Skeleton loaders on first paint
  - Empty state per widget when no data: "No data for this period — check filters" with helpful tip per dashboard
  - Error state: "Could not load — retry" with provider-name hint when applicable
- **CSV export**: page-header action; modal asking which range + columns to export; success notification with download link
- **Mobile responsiveness**: all charts have a mobile-collapsed view (single-column with smaller text); long tables scroll horizontally with sticky-first-column

**Dependencies**: 7.1.

**Provides**: Day-one operational visibility for launch.

**Decision points**:
- **Default period grain** — 7d / 30d / 90d common; admin can set per-dashboard preference
- **Cache TTL** — 5 min default for dashboard data; admin "refresh now" button
- **Top-N limits** — top-10 partners; top-20 currencies. Tunable.

**Acceptance criteria**:
- Each dashboard loads in < 2 seconds on staging with 30 days of data
- Filters (period, source, etc.) work correctly
- CSV export downloads a valid file
- Cross-brand isolation: admin in brand A sees only brand A's data
- Pest tests cover dashboard data assembly + filter combinations + role-based access

---

### Epic 7.3 — Real trading platform integration + Pre-production polish

**Purpose**: Replace the MockTradingPlatform with the real chosen trading platform. Pre-production polish: audit log review, security audit, performance pass, monitoring alerts, smoke tests. Production launch.

**Scope**:
- In: Real trading platform adapter (MT4 / MT5 / cTrader / dxTrade / etc.), audit log review, soft-delete coverage check, security audit, performance pass, NR alert policies live, Sentry release tracking active, Pest coverage > 70%, load test against staging at 2× expected scale, end-to-end smoke tests, production deployment + cutover.
- Out: parallel-running mock for E2E tests in dev (keep MockTradingPlatform alongside in non-prod envs).

**Deliverables**:

**Part A — Real trading platform integration:**
- Decide and implement adapter (e.g., `Mt5Platform`):
  - Implement `TradingPlatform` interface from M3.4
  - `fetchSymbols()`, `fetchGroups()` against provider's manager API
  - `createAccount()` calling provider's account-creation endpoint
  - `getAccountBalance()` syncing balance from provider
  - `fetchClosedTradesSince()` (incremental — uses provider's trade history endpoint with watermark)
  - `fetchOpenTrades()` (full snapshot)
  - `executeInternalTransfer()` (deposit/withdraw against trading account via provider's balance ops — for cases where the platform handles its own books)
  - `capabilities()` declares supports for the various features
- Provider-specific concerns:
  - **MT4/MT5**: Manager API access via the broker's MT4/MT5 server installation; connection management; long-poll vs polling; account login range coordination
  - **cTrader**: REST + WebSocket; OAuth flow for broker manager access
  - **dxTrade**: REST API; different authentication model
- Per-platform configuration UI in Filament (uses the M3.4 generic Platforms admin)
- Per-account-type `platform_configuration_id` updated to point at the real platform
- Migration of any existing test accounts (no production data yet — just staging cleanup)
- Mock platform is **NOT** removed — stays available for dev/CI; the real platform takes over staging/prod
- Comprehensive integration tests with real platform sandbox (provider-side sandbox where available)
- Failover handling: if real platform unreachable, queue operations with retry + circuit breaker (per §27)

**Part B — Pre-production polish:**
- **Audit log review** — verify every sensitive operation writes to audit; verify every state transition is logged
- **Soft-delete coverage check** — Pest test from §28 enumerates all `App\Models\*` Eloquent models, asserts each either uses `SoftDeletes` trait or is in the explicit exception set
- **Cross-brand isolation audit** — Pest test attempting cross-brand access on every API surface; expect 404s/403s
- **Shield permissions audit** — every Filament Resource has a Shield-generated policy; every page/widget has explicit `canAccess()` or implicit Resource-policy-gated visibility; no resource accessible without a corresponding role permission; super_admin can perform every action; member sees no destructive actions
- **UI/UX audit** (explicit pass; do not skip):
  - **Visual consistency**: spot-check every panel for color/icon convention adherence (success/warning/danger/info conventions; same icon for same concept across resources)
  - **Empty states**: every resource list, every dashboard widget, every relation manager has a non-default empty-state message
  - **Loading states**: every async action has visible feedback (spinner, skeleton, progress); no "frozen" UI moments
  - **Error states**: every error path has user-friendly copy; no raw 500s leak to users; structured error responses match the §16 envelope
  - **Mobile QA**: full registration → KYC → deposit → trade → withdrawal flow tested on iOS Safari + Android Chrome
  - **Accessibility audit**: axe DevTools clean across all three panels; keyboard navigation walks every primary flow without trapping; ARIA labels on all icon-only buttons; sufficient color contrast in light + dark mode
  - **Notification copy review**: every seeded notification template reviewed for clarity, tone, brand voice; placeholder variables verified to interpolate correctly across locales
  - **Help cues**: every non-obvious form field has `->helperText()`; tooltips on table-column headers with non-obvious meaning; in-context onboarding cues on new admin dashboards
  - **Full-width verification**: all panels confirmed using `MaxWidth::Full`; no centered narrow content unless intentional (e.g., login page)
  - **Localization smoke test**: switch admin + portal to a non-English locale (e.g., Arabic for RTL); verify layout doesn't break, dates/times format correctly, translatable strings load
  - **Visual regression baseline**: capture screenshots of key pages (admin lists, portal pages, partner panel) to a tool (Percy / Chromatic / custom) for future regression detection
- **Security audit checklist**:
  - SQL injection vectors (Eloquent parameter binding verified)
  - XSS in Filament + portal (CSP enforced per §3)
  - CSRF tokens on all state-changing forms
  - Session security (httpOnly, secure, sameSite)
  - Sensitive operations all step-up-protected
  - Webhook signature verification on every receiver
  - Idempotency keys honored where required
  - Rate limits configured per endpoint class
  - File-upload validation (mime type + size + scanning hooks)
- **Performance pass**:
  - N+1 queries audited (Laravel Debugbar / Telescope in staging)
  - Eager loading verified on hot paths
  - Indexed columns verified per use cases
  - `daily_event_aggregates` refresh time within window
  - Notification dispatch latency < 30 seconds for 99th percentile
- **NR alert policies live**:
  - High error rate per container role
  - Slow request rate
  - Queue depth above threshold
  - Health check failure rate
  - Provider failure rate (KYC / PSP / trading platform / email / SMS / support)
  - Approval queue SLA breaches
  - Compliance case SLA breaches
- **Sentry release tracking**:
  - Source-maps uploaded per deploy
  - Release markers per deploy with version tag
- **Pest coverage** target > 70% overall; 90%+ on critical paths (auth, transactions, commission calculator, compliance rules)
- **Load test against staging** at 2× expected launch scale:
  - 1000 concurrent portal sessions
  - 100 deposits / hour
  - 10 trades / second across all accounts
  - 50 KYC submissions / hour
- **End-to-end smoke test suite** (Playwright):
  - Full registration → KYC → deposit → trade → withdrawal flow
  - Partner flow: apply → tracking link → click → conversion → commission → withdraw
  - Admin flows: approve withdrawal, review KYC, close client account
- **Production deployment**:
  - Production environment provisioned per M0.2 architecture
  - DNS + TLS configured
  - Secrets stored in chosen secret manager (AWS Secrets Manager / GCP Secret Manager / Vault)
  - Production-grade MySQL + Redis instances (Aurora MySQL or RDS MySQL recommended; managed Redis via ElastiCache / MemoryStore)
  - Real provider credentials populated in production secrets
  - Initial brand + admin user seeded
  - Smoke test against production with synthetic user
- **30-minute on-call watch** post-launch per §28
- **Decision log** finalized for M0-M7 decisions

**Dependencies**: M0-M6 complete; trading platform decision made.

**Provides**: Production launch.

**Decision points**:
- **Real trading platform** — final decision required before this epic starts: MT4 (legacy, popular among existing brokerages, retail) / MT5 (modern, growing, more asset classes) / cTrader (different user experience, ECN-friendly) / dxTrade (newer, less common). MT5 is the most common choice for new forex brokers.
- **Launch brand** — the single brand from M0.5 likely; verify it's the right launch identity
- **Launch jurisdiction confirmation** — confirm any specific compliance posture overrides needed for the actual license
- **Production deployment date** — gates this epic's completion
- **Post-launch on-call rotation** — who's watching during the first 30 days

**Acceptance criteria**:
- Real trading platform sandbox account opens; trades sync; balance reflects
- Mock platform still works in dev/CI
- All audit logs verified
- Soft-delete coverage check passes in CI
- Security audit checklist 100% green
- N+1 queries minimized to acceptable baseline
- NR alerts firing as expected on synthetic failures
- Sentry release markers visible per deploy
- Pest coverage threshold met
- Load test runs without errors at 2× scale
- All smoke tests green
- Production deploy successful; synthetic user can complete full flow
- 30-minute post-launch watch concludes without sev-1 issues
- **Production launch announced**

---

## Cross-milestone decision points

- **Trading platform** — final decision in 7.3 (defer all the way until needed; mock keeps everything else moving)
- **Launch brand identity** — confirm
- **Production environment provisioning** — gate on infra readiness

## Gate criteria — end of M7 = MVP LAUNCH

- [ ] All M0-M6 features operational in production
- [ ] Real trading platform integrated; sandbox tested + production credentials configured
- [ ] Audit log + soft-delete + cross-brand isolation all verified clean
- [ ] Security checklist 100%
- [ ] Performance pass complete; load test passed
- [ ] All NR alerts configured + tested
- [ ] All M7 API endpoints documented
- [ ] Pest coverage threshold met
- [ ] Smoke tests green
- [ ] Production deployment successful
- [ ] First real client onboards + deposits + trades + withdraws (synthetic, internal QA)
- [ ] Decision log captured for M0-M7
- [ ] **PRODUCTION LIVE for first real client cohort**

## Risks & considerations

- **Real trading platform integration is the highest-risk single epic in MVP.** Provider APIs are messy; sandbox environments often lag features; the broker's MT4/MT5 server itself may have its own config gotchas. Budget extra time; pair-program with someone who's done MT5/MT4 integration if possible.
- **Migration from MockTradingPlatform to real platform**: any clients or accounts created in staging on the mock platform need cleanup before cutover. Document the cleanup script.
- **Production secrets management**: don't reuse staging credentials. Don't commit to repo. Use the secret manager from M0.2.
- **Synthetic-user smoke test on production**: necessary but careful. Create one synthetic user, run the flow, then close the account. Document the cleanup for ongoing post-deploy smoke tests.
- **Trading platform sync lag in production**: the real platform's trade history endpoint may have its own watermarks / pagination quirks. Test the M3.5 watermark advancement logic against real provider data before production.
- **Post-launch monitoring obligation**: NR alerts must be actively monitored for the first 30 days. Brand-new systems surface unknown failure modes. Have a rollback plan ready (per §28 three-tier rollback) for sev-1 issues.
- **Don't add features in M7**: scope creep here is fatal. If something's not in the M0-M6 plan, it's M8+. Resist additions. Polish only.
- **MVP launch is not "feature freeze forever"**: M8 starts immediately after launch. The bonus engine, marketing automation, branding polish, advanced compliance — these are the next quarter's work. Communicate this clearly to stakeholders to avoid pressure to bolt on Post-MVP features pre-launch.
