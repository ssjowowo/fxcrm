# Forex CRM — Feature Catalog

A numbered catalog of every feature defined in the system. Use this for status tracking, stakeholder communication, scope discussions, and verifying nothing is missed.

## Legend

- **(MVP)** = ships before production launch (Milestones 0–7)
- **(Post-MVP)** = ships after launch (Milestones 8+)
- **§N** = canonical reference section in `forex-crm-kickoff.md`
- **M.N** = milestone in `implementation-plan/`

---

## 1. Multi-Tenancy, Brands & Jurisdictions

1.1 **Per-brand data isolation** (MVP, §4, M0.5) — Filament-native tenancy with `brand_id` on every record + global scope enforcement
1.2 **Brand creation & lifecycle** (MVP, §4, M0.5) — Admin creates brands; each operates with isolated users, clients, partners, configurations
1.3 **Tenant switcher across all panels** (MVP, §4, M0.5) — Users with multi-brand access switch via picker in admin/portal/partner
1.4 **Per-brand jurisdiction definitions** (MVP, §4, M0.5) — Each brand defines its operating jurisdictions
1.5 **Country → jurisdiction mapping** (MVP, §4, M0.5) — Per-brand country mapping with `is_blocked_for_registration` flag
1.6 **Unmapped-country admin alert** (MVP, §4, M0.5) — Widget shows countries without jurisdiction assignment
1.7 **JurisdictionResolver service** (MVP, §4, M0.5) — Per-request cache of country → jurisdiction → metadata
1.8 **Brand themes & visual identity** (Post-MVP, §4, M9.1) — Per-brand color tokens, typography, spacing, radii
1.9 **Custom CSS per brand** (Post-MVP, §4, M9.1) — Sanitized via sabberworm parser; whitelist + scope-rewrite + size cap
1.10 **Brand logo management** (Post-MVP, §4, M9.1) — Variants (primary/dark/favicon/email-header/pdf-header)
1.11 **Theme versioning & rollback** (Post-MVP, §4, M9.1) — Draft → publish → revert with step-up

## 2. Identity, Access & Teams

2.1 **Users with locale preference** (MVP, §5, M0.5) — Per-user `locale` for UI + email rendering
2.2 **Spatie permissions with tenant integration** (MVP, §5, M0.5) — Per-brand roles + permissions
2.3 **Team-based access scoping** (MVP, §5, M0.5) — TeamAccessScope global scope hides records from non-team members
2.4 **i18n foundation with RTL support** (MVP, §1, M0.1) — Multi-locale UI; spatie/laravel-translatable; Filament translatable plugin
2.5 **Locale-detection middleware** (MVP, §1, M0.1) — Auto-detects from header / user pref / brand default
2.6 **Format helper** (MVP, §1, M0.1) — Locale-aware money / date / number formatting

## 3. Authentication & Security

3.1 **Email + password authentication** (MVP, §22, M0.1) — Filament's default; hardened by M5
3.2 **TOTP factor enrollment** (MVP, §22, M5.1) — QR-code scan; verified via 6-digit code
3.3 **Recovery codes** (MVP, §22, M5.1) — 10 single-use codes per batch (argon2id-hashed)
3.4 **OTP delivery (email/SMS)** (MVP, §22, M5.1) — Fallback factor with expiry windows
3.5 **Per-brand 2FA policy enforcement** (MVP, §22, M5.1) — Optional / encouraged / mandatory with grace period
3.6 **Step-up tokens** (MVP, §22, M5.1) — Bound to (subject, operation, target) with TTL
3.7 **Sensitive operations registry** (MVP, §22, M5.1) — 33 ops with per-op allowed-factors + TTL config
3.8 **Factor reset workflow** (MVP, §22, M5.1) — Admin approval + audit trail
3.9 **Layered rate limiting** (MVP, §22, M5.1) — Password / 2FA / OTP / step-up / recovery code attempts
3.10 **Session security** (MVP, §22, M5.1) — Active sessions view; force-logout-all
3.11 **Security notification suite** (MVP, §22, M5.1) — Non-unsubscribable: new device / password change / 2FA / suspicious login
3.12 **Security activity log** (MVP, §22, M5.1) — Portal/partner-visible recent events
3.13 **WebAuthn factor** (M14+, §22) — Schema present from M5; UI activation later

## 4. Lead Capture & Attribution

4.1 **Public lead capture endpoint** (MVP, §6, M1.1) — `POST /api/portal/v1/leads/capture` (no auth, rate-limited)
4.2 **Portal JS tracker** (MVP, §6, M1.1) — Anonymous → identified; page views + form submissions
4.3 **UTM + referrer + landing attribution** (MVP, §6, M1.1) — `lead_attributions` polymorphic table
4.4 **First-party cookie management** (MVP, §6, M1.1) — Cross-session continuity
4.5 **Partner-click attribution linking** (MVP, §6 + §19, M4.3) — `partner_id` + `partner_click_id` on lead
4.6 **Manual lead creation by admin** (MVP, §6, M1.1) — Filament CRUD
4.7 **Lead-to-client conversion** (MVP, §6, M1.2) — Locale + address propagated
4.8 **Bot detection + rate limits** (MVP, §6, M1.1) — Capture-endpoint protection
4.9 **Jurisdiction-blocked country rejection** (MVP, §6, M1.1) — Pre-capture validation

## 5. Address Management

5.1 **Inline residential address** (MVP, §6, M1.1) — Single address per lead/client/partner (no polymorphic table)
5.2 **Address validation provider abstraction** (MVP, §6, M1.1) — Google Maps / Loqate / Smartystreets / None
5.3 **Country-aware address formatting** (MVP, §6, M1.1) — Format service for ~50 countries
5.4 **Address verification status tracking** (MVP, §6, M1.1) — Unverified / verified_by_provider / verified_by_kyc_provider / etc.
5.5 **Address change audit history** (MVP, §6, M1.1) — Via spatie/laravel-activitylog
5.6 **Geolocation lookup** (MVP, §6, M1.1) — Lat/lng captured during validation
5.7 **Tax residence + US-tax-resident tracking** (MVP, §6, M1.1) — FATCA-relevant fields
5.8 **KYC address mismatch policy** (MVP, §6 + §12, M2.3) — flag_for_review / auto_overwrite / prompt_client

## 6. Clients

6.1 **Client record** (MVP, §6, M1.2) — Subject fields, locale, assignment, full identity
6.2 **Per-client locale preference** (MVP, §6, M1.2) — Propagates from lead conversion
6.3 **Client status state machine** (MVP, §21, M5.2) — active / dormant / suspended / closed
6.4 **Per-signal "last activity" tracking** (MVP, §21, M1.2) — login / trade / deposit / withdraw / transfer / admin / support
6.5 **Has-open-trades cache flag** (MVP, §21, M5.2) — Drives dormancy + closure logic
6.6 **Processing-restricted flag with reason codes** (MVP, §21, M5.2) — manual / duplicate_suspicion / compliance_review / gdpr_article_18
6.7 **Per-client cashback wallet** (MVP, §19, M4.2) — Via Internal Wallet platform
6.8 **Client custom field values** (MVP, §8, M1.4) — Per-brand schema applied

## 7. Activities & Communication Touchpoints

7.1 **Activities timeline** (MVP, §7, M1.3) — Polymorphic to lead/client/partner
7.2 **Notes** (MVP, §7, M1.3) — Free-text records
7.3 **Reminders** (MVP, §7, M1.3) — With due dates
7.4 **Tasks with Kanban view** (MVP, §7, M1.3) — Drag-drop status; priorities
7.5 **Manual call logging** (MVP, §7, M1.3) — Subject + duration + outcome
7.6 **Call recording upload** (MVP, §7, M1.3) — Via Media Library; signed-URL playback
7.7 **Activity assignment** (MVP, §7, M1.3) — Per-user; team-scoped visibility
7.8 **System-event activities** (MVP, §7, M1.3) — Auto-generated from domain events
7.9 **Real telephony provider integration** (Post-MVP, §7, M12.2) — Twilio Voice / Vonage; replaces stubs
7.10 **Click-to-call from admin** (Post-MVP, §7, M12.2) — Auto-creates call activity
7.11 **Call transcription** (Post-MVP, §7, M12.2) — Whisper / cloud STT

## 8. Custom Fields & Layouts

8.1 **Per-brand custom field definitions** (MVP, §8, M1.4) — 12+ field types (text/number/date/file/address/etc.)
8.2 **Field-type-aware validation** (MVP, §8, M1.4) — Per-type rules + Rule Engine expressions
8.3 **Custom fields per (brand × model)** (MVP, §8, M1.4) — Leads / Clients / Partners / Activities
8.4 **Layout management per (model × role)** (MVP, §8, M1.4) — Sections + ordering
8.5 **Custom fields in Rule Engine** (MVP, §8 + §11, M1.4) — `client.custom.{code}` attributes
8.6 **Custom fields in API responses** (MVP, §8, M1.4) — Read + write via `custom_fields: {}` envelope
8.7 **Soft-delete preserves values** (MVP, §8, M1.4) — Audit / compliance protection

## 9. Forms & Submissions

9.1 **Form definitions per brand** (MVP, §10, M2.1) — Code + name + version + field defs
9.2 **12+ field types** (MVP, §10, M2.1) — Inc. address type from M1.1
9.3 **Per-field validation rules** (MVP, §10, M2.1) — Inc. Rule Engine expressions
9.4 **Submission state machine** (MVP, §10, M2.1) — Draft / submitted / under_review / approved / rejected / needs_revision
9.5 **Multi-step form support** (MVP, §10, M2.1) — Save-and-resume
9.6 **Form approval workflow** (MVP, §10, M2.1) — Admin review queue
9.7 **Submission versioning** (MVP, §10, M2.1) — Form-version snapshot at submission
9.8 **Visual form designer** (M14+, §10) — Drag-drop UI

## 10. Onboarding

10.1 **Per-brand onboarding flow definitions** (MVP, §9, M2.2) — Multi-step routing config
10.2 **Step types** (MVP, §9, M2.2) — form_submission / document_upload / kyc_verification / consent_acceptance
10.3 **Rule-Engine-driven flow routing** (MVP, §9, M2.2) — Entry rules determine which flow new client enters
10.4 **First-login portal redirect** (MVP, §9, M2.2) — Forces onboarding completion
10.5 **Progress tracking** (MVP, §9, M2.2) — `client_onboarding_progress` with step completion
10.6 **Abandonment detection** (MVP, §9, M2.2) — 30-day auto-abandon with alert
10.7 **Onboarding admin dashboard** (MVP, §9, M2.2) — In-progress / abandoned / completion rate
10.8 **Flow versioning** (MVP, §9, M2.2) — Clients complete on entry-version

## 11. Documents

11.1 **Document types per brand** (MVP, §12, M2.3) — Allowed MIME, max size, expiry handling
11.2 **Document requirements via Rule Engine** (MVP, §12, M2.3) — Per-subject conditional requirements
11.3 **Document upload** (MVP, §12, M2.3) — Portal + admin
11.4 **Document review workflow** (MVP, §12, M2.3) — Approve / reject with reason / side-by-side diff
11.5 **Document version history** (MVP, §12, M2.3) — Superseded status preserves audit trail
11.6 **Document expiry tracking** (MVP, §12, M2.3) — `expiry_date` + warning days
11.7 **Document expiry → verification downgrade** (Post-MVP, §12, M9.3) — Auto-downgrade with grace period
11.8 **Document purposes** (MVP, §12, M2.3) — identity_proof / proof_of_address / source_of_funds / bank_statement / corporate / other

## 12. KYC & Verification

12.1 **KYC provider abstraction** (MVP, §12, M2.3) — Sumsub or Onfido at MVP
12.2 **BundlesScreeningResults interface** (MVP, §12 + §24, M2.3) — KYC adapter exposes sanctions / PEP / adverse-media findings
12.3 **KYC webhook handling** (MVP, §12, M2.3) — Signature verification per provider
12.4 **Nightly KYC reconciliation** (MVP, §12, M2.3) — Safety net for missed webhooks
12.5 **Verification levels per brand** (MVP, §12, M2.3) — unverified / basic / full (refinable)
12.6 **Auto-promotion of verification levels** (MVP, §12, M2.3) — VerificationLevelEvaluator runs on events
12.7 **Per-level transaction limits** (Post-MVP, §12, M9.3) — Deposit / withdraw / open-trade volume caps
12.8 **Re-verification triggers** (Post-MVP, §12, M9.3) — Address change / dormancy reactivation / large-tx
12.9 **Enhanced Due Diligence workflow** (Post-MVP, §12 + §24, M10.3) — High-risk client additional requirements
12.10 **Source of Funds documentation flow** (Post-MVP, §24, M10.3) — Request / upload / review / outcome
12.11 **Manual screening attestation** (MVP, §22 + §24, M5.3) — Step-up'd attestation for brands without provider

## 13. Rule Engine

13.1 **Attribute registry** (MVP, §11, M1.5) — Cross-domain registration mechanism
13.2 **20+ operators** (MVP, §11, M1.5) — equals / in / regex_match / within_last_days / etc.
13.3 **Type-aware operator validation** (MVP, §11, M1.5) — Numeric ops on numeric attributes etc.
13.4 **Boolean composition** (MVP, §11, M1.5) — AND / OR / NOT trees
13.5 **Visual RuleBuilder component** (MVP, §11, M1.5) — Filament form with auto-completion
13.6 **Per-request attribute caching** (MVP, §11, M1.5) — Sub-millisecond evaluation typical
13.7 **Pest test helpers for rules** (MVP, §11, M1.5) — `assertRuleEvaluatesTrue($rule, $subject)`
13.8 **JSON-tree storage format** (MVP, §11, M1.5) — Portable, diff-able

## 14. Currencies & Conversion

14.1 **Multi-currency support** (MVP, §14, M3.1) — ISO 4217 seeded; crypto-capable
14.2 **Per-brand currency configuration** (MVP, §14, M3.1) — Enabled / deposit-enabled / withdraw-enabled / base
14.3 **Exchange rate provider abstraction** (MVP, §14, M3.1) — ExchangeRateHost / OpenExchangeRates / ManualEntry / etc.
14.4 **Currency conversion service** (MVP, §14, M3.1) — Cached + provider-failover
14.5 **Historical rate lookup** (MVP, §14, M3.1) — At-time queries supported
14.6 **Hourly refresh job** (MVP, §14, M3.1) — Per-pair scheduled refresh

## 15. Payments — PSPs, Transactions, Internal Transfers

15.1 **PSP abstraction** (MVP, §13, M3.2) — Interface + per-brand configurations
15.2 **Stripe reference adapter** (MVP, §13, M3.2) — Cards at MVP
15.3 **Additional PSPs (Adyen / regional / crypto)** (Post-MVP, §13, M9.2) — 3–5 more adapters
15.4 **PSP routing** (MVP, §13, M3.2) — Eligibility rules + priority
15.5 **Cost + success-rate-aware routing** (Post-MVP, §13, M9.2) — Smarter PSP selection
15.6 **PSP routing simulator** (Post-MVP, §13, M9.2) — Admin diagnostic
15.7 **Deposit flow** (MVP, §13, M3.2) — Portal-initiated; PSP-hosted
15.8 **Withdrawal flow** (MVP, §13, M3.2) — With approval engine integration
15.9 **PSP webhook handling** (MVP, §13, M3.2) — Signature verification per provider
15.10 **Verification level gating** (MVP, §12 + §13, M3.2) — Blocks unverified clients
15.11 **Transaction state machine** (MVP, §13, M3.3) — pending / awaiting_approval / approved / rejected / completed / failed / cancelled / refunded
15.12 **Internal transfer (atomic)** (MVP, §13, M3.3) — Wallet ↔ trading account; cross-currency safe
15.13 **Auto-approval engine** (MVP, §13, M3.3) — Rule-driven; extensible operation types
15.14 **Manual review queue** (MVP, §13, M3.3) — Per-operation-type tabs
15.15 **Approval rules per operation type** (MVP, §13, M3.3) — Per-(brand × operation) ruleset
15.16 **Approval SLA tracking** (MVP, §13, M3.3) — sla_due_at + escalation
15.17 **Approval audit log** (MVP, §13, M3.3) — Rule snapshot preserved
15.18 **Bank methods (ACH / SEPA / wire)** (Post-MVP, §13, M9.2) — Method-specific handling
15.19 **Crypto on/off-ramp** (Post-MVP, §13, M9.2) — Address derivation + confirmation thresholds

## 16. Trading Platforms

16.1 **Platform abstraction interface** (MVP, §15, M3.4) — TradingPlatform contract
16.2 **MockTradingPlatform** (MVP, §15, M3.4) — Realistic-enough simulation for dev/CI
16.3 **InternalWalletPlatform** (MVP, §15, M3.4) — Reference implementation for non-trading "wallet" accounts
16.4 **Real platform integration at launch** (MVP, §15, M7.3) — MT5 / MT4 / cTrader / dxTrade (decision deferred to M7.3)
16.5 **Symbols sync** (MVP, §15, M3.4) — Per-platform-config; diff view
16.6 **Groups sync** (MVP, §15, M3.4) — Per-platform-config
16.7 **Account types per brand** (MVP, §15, M3.4) — Visibility rules + group assignment rules
16.8 **Account opening flow** (MVP, §15, M3.4) — Eligibility-rule-driven
16.9 **Trade sync with watermarks** (MVP, §15, M3.5) — Incremental closed-trade fetch
16.10 **Open-trade snapshot** (MVP, §15, M3.5) — Full snapshot less frequently
16.11 **Backfill on-demand** (MVP, §15, M3.5) — Admin-triggered full re-fetch
16.12 **Cadence tiers** (MVP, §15, M3.5) — active / dormant / paused
16.13 **Backoff + circuit breaker** (MVP, §15, M3.5) — Per-platform failure handling
16.14 **Trade lifecycle events** (MVP, §15, M3.5) — TradeOpened / TradeModified / TradeClosed
16.15 **Additional platform adapters** (M14+, §15) — Beyond first chosen platform
16.16 **Cross-platform position aggregation** (M14+, §15) — Unified view

## 17. Partner Program (IB / Affiliates)

17.1 **Partner entity** (MVP, §19, M4.1) — 1:1 with client; multi-tier `parent_partner_id`
17.2 **Partner application flow** (MVP, §19, M4.1) — Via §10 forms + auto-approval engine
17.3 **5 commission plan kinds** (MVP, §19, M4.1) — CPA / CPL / revshare / volume_rebate / hybrid
17.4 **Commission plan rules** (MVP, §19, M4.1) — Rule Engine eligibility + formula + caps
17.5 **Plan boundary settings** (MVP, §19, M4.1) — max_tier_override_rate / min_partner_keep_rate / max_client_rebate_rate / total_partner_pool_cap
17.6 **Tree splits per parent→child edge** (MVP, §19, M4.2) — `partner_tree_splits` with override rates
17.7 **Client rebates per referred client** (MVP, §19, M4.2) — Per-(partner × client) rebate rate
17.8 **IB wallets** (MVP, §19, M4.2) — Via Internal Wallet platform; auto-create on first commission
17.9 **Commission calculator** (MVP, §19, M4.2) — TradeClosed / TransactionCompleted subscribers
17.10 **Cascade flow** (MVP, §19, M4.2) — P0 → eligibility → rule → rebate → upline → cap → persist
17.11 **Commission records lifecycle** (MVP, §19, M4.2) — pending → approved → paid + clawback
17.12 **Credit → balance promotion** (MVP, §19, M4.2) — Daily job moves credits after hold days
17.13 **Clawback support** (MVP, §19, M4.2) — Negative-balance policy per brand setting
17.14 **Pool-cap proportional scaling** (MVP, §19, M4.2) — When natural cascade exceeds cap
17.15 **Partner panel** (MVP, §19, M4.3) — Separate Filament panel at `/partner/{brand}`
17.16 **Tracking links** (MVP, §19, M4.3) — Per-partner with UTM defaults
17.17 **Partner clicks tracking** (MVP, §19, M4.3) — Partitioned by month
17.18 **First-party cookie attribution** (MVP, §19, M4.3) — 90-day window default
17.19 **Banners** (MVP, §19, M4.3) — Media Library; HTML + image
17.20 **Downline tree visualization** (MVP, §19, M4.3) — Multi-tier display in partner panel
17.21 **Per-edge split rate editing** (MVP, §19, M4.3) — Within plan boundaries
17.22 **Per-client rebate rate editing** (MVP, §19, M4.3) — Within plan boundaries
17.23 **PII masking in downline views** (MVP, §19, M4.3) — Configurable per brand
17.24 **Partner withdrawal from IB wallet** (MVP, §19, M4.3) — Standard withdrawal flow
17.25 **Batch partner payouts** (MVP, §19, M4.3) — Admin bulk-process

## 18. Bonuses & Promotions (Post-MVP)

18.1 **16 bonus kinds** (Post-MVP, §20, M8.1) — welcome / no_deposit / first_deposit / redeposit / every_deposit / tiered_deposit / cumulative_deposit / cashback / volume_milestone / birthday / anniversary / inactive_wakeup / referral_client / compensation / promo_code / tournament_prize / vip_tier
18.2 **Bonus campaigns with eligibility** (Post-MVP, §20, M8.1) — Rule Engine
18.3 **Bonus grant state machine** (Post-MVP, §20, M8.1) — Lifecycle from grant to completion
18.4 **Wagering engine** (Post-MVP, §20, M8.1) — TradeClosed-driven progress
18.5 **Per-symbol wagering multipliers** (Post-MVP, §20, M8.1) — Symbol-category contribution rates
18.6 **Anti-abuse rules** (Post-MVP, §20, M8.1) — Pattern detection during wagering
18.7 **Wagering windows + pause modes** (Post-MVP, §20, M8.1) — Configurable per campaign
18.8 **Cashback engine** (Post-MVP, §20, M8.1) — Per-trade or per-period aggregation
18.9 **Promo codes** (Post-MVP, §20, M8.1) — Shared + unique-per-client variants
18.10 **Withdrawal policy enforcement** (Post-MVP, §20, M8.1) — forfeit / proportional / block / deposit-only / pro-rata
18.11 **Manual revocation** (Post-MVP, §20, M8.1) — Watcher candidates + step-up-protected action
18.12 **Bonus liability reporting** (Post-MVP, §20, M8.1) — Outstanding bonus liability per period
18.13 **Bonus ROI analysis** (Post-MVP, §20, M8.1) — Per-campaign conversion + LTV
18.14 **T&C versioning** (Post-MVP, §20, M8.1) — Per-grant snapshot

## 19. Marketing Campaigns (Post-MVP)

19.1 **Campaign state machine** (Post-MVP, §25, M8.2) — Draft → scheduled → active → paused → completed
19.2 **Audience segments** (Post-MVP, §25, M8.2) — Rule-based + behavioral
19.3 **Multi-step sequences** (Post-MVP, §25, M8.2) — Conditional step sends
19.4 **A/B testing arms** (Post-MVP, §25, M8.2) — Sticky per-subject assignment
19.5 **Conversion goals & attribution** (Post-MVP, §25, M8.2) — Windowed attribution
19.6 **Exit conditions** (Post-MVP, §25, M8.2) — Goal achieved / unsubscribe / restriction
19.7 **Send windows & pacing** (Post-MVP, §25, M8.2) — Per-brand quiet hours; rate per-period
19.8 **Consent gating** (Post-MVP, §25, M8.2) — Marketing-consent enforcement
19.9 **Test sends + manual overrides** (Post-MVP, §25, M8.2) — Admin tools
19.10 **Mass-send step-up** (Post-MVP, §25, M8.2) — `marketing_campaign_activate` sensitive op
19.11 **Tipping-off suppression** (Post-MVP, §25, M8.2) — Compliance-restricted clients excluded
19.12 **Holdout arms** (Post-MVP, §25, M13.2) — Control groups; lift measurement
19.13 **Cross-campaign anti-fatigue** (Post-MVP, §25, M13.2) — Max sends per period across all campaigns
19.14 **Recursive segment composition** (Post-MVP, §25, M13.2) — Segments of segments
19.15 **Scheduled recurrence** (Post-MVP, §25, M13.2) — Cron-like repeats
19.16 **Statistical significance reporting** (Post-MVP, §25, M13.2) — Per-arm confidence intervals
19.17 **Multi-armed bandit optimization** (M14+, §25) — Beyond A/B
19.18 **Send-time ML optimization** (M14+, §25) — Per-client best-send-time

## 20. Duplicate Account Detection (Post-MVP)

20.1 **Configurable rule-based scoring** (Post-MVP, §23, M8.3) — Per-field strategies + weights
20.2 **Multiple match strategies** (Post-MVP, §23, M8.3) — exact / normalized / phonetic (soundex/metaphone) / edit-distance / etc.
20.3 **Per-brand thresholds** (Post-MVP, §23, M8.3) — informational / review / block bands
20.4 **Pre-computed match index** (Post-MVP, §23, M8.3) — `client_duplicate_index`
20.5 **Sync detection on registration** (Post-MVP, §23, M8.3) — Block at threshold
20.6 **Observer-driven detection on update** (Post-MVP, §23, M8.3) — Field-change-triggered
20.7 **Nightly backfill detection** (Post-MVP, §23, M8.3) — Catches non-real-time signals
20.8 **Duplicate candidate queue** (Post-MVP, §23, M8.3) — Admin review workflow
20.9 **Merge wizard** (Post-MVP, §23, M8.3) — Primary selection + per-field reconciliation
20.10 **Merge audit + 30-day reversibility window** (Post-MVP, §23, M8.3) — `client_merges` table
20.11 **Auto-block at threshold** (Post-MVP, §23, M8.3) — Sets `processing_restricted`

## 21. Compliance & Risk Monitoring

21.1 **5 universal transaction monitoring rules** (MVP, §24, M5.3) — large_tx / rapid_deposit_withdrawal / beneficiary_mismatch / just_below_threshold / first_withdraw_exceeds_deposits
21.2 **Sanctions match review queue** (MVP, §12 + §24, M5.3) — From KYC-bundled screening
21.3 **Compliance alerts** (MVP, §24, M5.3) — Per-rule firing
21.4 **Compliance cases** (MVP, §24, M5.3) — Multi-alert containers with investigation log
21.5 **Compliance roles seeded** (MVP, §24, M5.3) — compliance_officer / compliance_manager / mlro / compliance_auditor
21.6 **Tipping-off enforcement** (MVP, §24, M5.3) — Suppresses marketing / closure / agent contact
21.7 **STR drafting wizard (generic)** (MVP, §24, M5.3) — PDF output
21.8 **Risk scoring stub** (MVP, §24, M5.3) — Returns placeholder; real algo at M10
21.9 **MLRO sign-off workflow** (MVP, §24, M5.3) — Step-up'd STR submission
21.10 **Full transaction monitoring rule editor** (Post-MVP, §24, M10.1) — Custom rules + simulator
21.11 **Trading abuse rules** (Post-MVP, §24, M10.1) — Latency arbitrage / hedging / bonus abuse / scalping
21.12 **Real risk scoring algorithm** (Post-MVP, §24, M10.1) — Multi-factor weighted score
21.13 **Per-risk-band rescreening schedules** (Post-MVP, §24, M10.1) — 30 / 90 / 365 days
21.14 **Standalone screening providers** (Post-MVP, §24, M10.2) — ComplyAdvantage / Refinitiv / Dow Jones / LexisNexis
21.15 **Ongoing screening subscriptions** (Post-MVP, §24, M10.2) — Webhook on list updates
21.16 **Jurisdiction-specific STR templates** (Post-MVP, §24, M10.3) — UK SARS / EU goAML / US FinCEN / MAS / etc.
21.17 **CRM-internal sanctions screening** (M14+, §24) — OFAC / EU / UN / UK HMT lists
21.18 **Automated regulator STR submission** (M14+, §24) — Per-regulator API integration
21.19 **FATCA / CRS reporting** (M14+, §24) — Tax-information regulatory reporting

## 22. Account Lifecycle, Dormancy & Privacy

22.1 **Closure flow** (MVP, §21, M5.2) — Admin + portal initiated
22.2 **Closure blocker detection** (MVP, §21, M5.2) — Open trades / balance / partner downline / IB wallet
22.3 **Closure cool-down** (MVP, §21, M5.2) — Configurable cancellation window
22.4 **Closure receipt PDF** (MVP, §21, M5.2) — Generated + attached
22.5 **Balance return on closure** (MVP, §21, M5.2) — Standard withdrawal flow
22.6 **Partner-aware closure** (MVP, §21, M5.2) — Downline reassignment + IB wallet finalization
22.7 **Dormancy detection** (MVP, §21, M5.2) — Per-signal scheduled job
22.8 **Configurable active-client criteria** (MVP, §21, M5.2) — `active_client_criteria_json` per brand
22.9 **Dormancy warnings** (MVP, §21, M5.2) — 270 / 335 / 365-day thresholds (default)
22.10 **Dormancy fees** (MVP, §21, M5.2) — Where allowed by jurisdiction
22.11 **Auto-reactivation** (MVP, §21, M5.2) — Activity signal restores status
22.12 **GDPR DSAR** (MVP, §21, M5.2) — ZIP archive generation + signed URL
22.13 **GDPR rectification** (MVP, §21, M5.2) — Sensitive-field correction workflow
22.14 **GDPR erasure** (MVP, §21, M5.2) — Regulatory-hold-aware partial → scheduled complete
22.15 **Consent management** (MVP, §21, M5.2) — Versioned consent purposes; re-consent on version change
22.16 **Retention categories** (MVP, §21, M5.2) — Per-category windows with jurisdiction overrides
22.17 **Breach incident workflow** (MVP, §21, M5.2) — Severity / containment / regulator notification

## 23. Notifications

23.1 **Channel abstraction** (MVP, §18, M6.1) — Provider-pluggable per channel
23.2 **Email channel** (MVP, §18, M6.1) — SendGrid reference; SES/Mailgun/Postmark stubs
23.3 **SMS channel** (MVP, §18, M6.1) — Twilio reference
23.4 **WhatsApp channel** (Post-MVP, §18, M8.4) — Twilio WhatsApp + Meta Cloud / 360Dialog / MessageBird stubs
23.5 **Telegram channel** (Post-MVP, §18, M8.4) — Direct Bot API
23.6 **MJML email templates** (MVP, §18, M6.1) — Per-locale; pre-compiled
23.7 **Twig variable templating** (MVP, §18, M6.1) — Sandboxed; declared schemas
23.8 **Live preview + test send** (MVP, §18, M6.1) — Admin tooling
23.9 **Delivery log** (MVP, §18, M6.1) — Per-send status tracking
23.10 **Provider webhooks** (MVP, §18, M6.1) — Open / click / bounce / complaint
23.11 **Suppression list** (MVP, §18, M6.1) — Hard-bounce / complaint auto-suppress
23.12 **Per-subject preferences** (MVP, §18, M6.1) — Per (category × channel) toggle
23.13 **Quiet hours** (MVP, §18, M6.1) — Time-zone-aware per brand setting
23.14 **Layered rate limits** (MVP, §18, M6.1) — Per-brand + per-client
23.15 **50+ seeded triggers** (MVP, §18, M6.2) — Lifecycle / payments / trading / security / privacy / compliance / partner / support
23.16 **Tipping-off restriction** (MVP, §18 + §24, M6.2) — Suppresses marketing-style sends
23.17 **Visual MJML designer** (M14+, §18) — Drag-drop replacement for Monaco

## 24. Customer Support

24.1 **External provider integration** (MVP, §26, M6.3) — Zendesk OR Freshdesk
24.2 **Bidirectional ticket sync** (MVP, §26, M6.3) — Webhook + nightly reconciliation
24.3 **SSO deep-links** (MVP, §26, M6.3) — "Open in {provider}" jumps to ticket
24.4 **Agent mapping** (MVP, §26, M6.3) — CRM users ↔ external agents
24.5 **Per-client ticket history** (MVP, §26, M6.3) — Embedded on client detail
24.6 **Portal ticket submission** (MVP, §26, M6.3) — Inline form
24.7 **Portal display modes** (MVP, §26, M6.3) — crm_native / provider_redirect / provider_embed
24.8 **Tipping-off enforcement** (MVP, §26, M6.3) — Reply composer step-up requirement
24.9 **Escalate-to-compliance-case** (MVP, §26, M6.3) — Creates linked compliance case
24.10 **GDPR integration** (MVP, §26, M6.3) — Tickets in DSAR; PII scrubbed on erasure
24.11 **Activity timeline integration** (MVP, §26, M6.3) — Ticket events surface
24.12 **Native ticket mode** (Post-MVP, §26, M12.2) — Replace/augment external provider
24.13 **IMAP email-to-ticket** (Post-MVP, §26, M12.2) — Inbox polling pipeline
24.14 **SLA tracking + escalation** (Post-MVP, §26, M12.2) — Per-priority targets
24.15 **Macros + canned responses** (Post-MVP, §26, M12.2) — Agent productivity
24.16 **CSAT survey delivery + capture** (Post-MVP, §26, M12.2) — Via notification templates
24.17 **AI agent for support** (M14+, §26) — Auto-respond to common categories

## 25. Analytics

25.1 **Event capture (partitioned)** (MVP, §17, M7.1) — `analytics_events` by month
25.2 **Event definitions registry** (MVP, §17, M7.1) — Per-event property schemas + PII fields
25.3 **DomainEventToAnalyticsSubscriber** (MVP, §17, M7.1) — Auto-emits from domain events
25.4 **Portal JS SDK** (MVP, §17, M7.1) — identify / track / page; batched
25.5 **Ingestion endpoint** (MVP, §17, M7.1) — `POST /api/portal/v1/events/batch`
25.6 **Identity resolution** (MVP, §17, M7.1) — Anonymous → identified linking
25.7 **Backfill identity job** (MVP, §17, M7.1) — Retroactive subject_id assignment
25.8 **Per-event PII handling** (MVP, §17, M7.1) — Schema-declared PII fields scrubbed
25.9 **Consent gating** (MVP, §17, M7.1) — Marketing-purpose events require consent
25.10 **Daily aggregates** (MVP, §17, M7.1) — Pre-computed for fast dashboards
25.11 **Never-export tag** (MVP, §17, M7.1) — Compliance / privacy events not forwarded externally
25.12 **Overview dashboard** (MVP, §17, M7.2) — Brand-level KPIs
25.13 **Client lifecycle dashboard** (MVP, §17, M7.2) — Leads → clients → verified → funded → active funnel
25.14 **Transaction volume dashboard** (MVP, §17, M7.2) — Deposits / withdrawals over time
25.15 **KYC funnel dashboard** (MVP, §17, M7.2) — Submission → decision flow
25.16 **Partner performance dashboard** (MVP, §17, M7.2) — Clicks / conversions / commissions
25.17 **Trading activity dashboard** (MVP, §17, M7.2) — Volume / active accounts
25.18 **CSV export** (MVP, §17, M7.2) — Per-dashboard download
25.19 **Funnel analysis** (Post-MVP, §17, M13.1) — Admin-defined multi-step funnels
25.20 **Audience segments** (Post-MVP, §17, M13.1) — Rule-based + behavioral
25.21 **External destinations** (Post-MVP, §17, M13.1) — Segment / Mixpanel / Amplitude / custom webhook
25.22 **Retention analysis** (Post-MVP, §17, M13.1) — Cohort retention curves
25.23 **Cohort analysis** (Post-MVP, §17, M13.1) — Time-based cohort tracking
25.24 **Custom dashboards** (Post-MVP, §17, M13.1) — Admin-defined widget compositions
25.25 **ML-driven predictive analytics** (M14+, §17) — Churn / LTV / propensity

## 26. Runtime Health & Operations

26.1 **Three health endpoints** (MVP, §27, M0.4) — `/health/live` / `/ready` / `/deep` per container role
26.2 **Container heartbeats** (MVP, §27, M0.4) — Per-container freshness
26.3 **Scheduled task health** (MVP, §27, M0.4) — Overdue detection
26.4 **Provider health snapshots** (MVP, §27, M0.4) — Per (brand × provider) state
26.5 **Queue health snapshots** (MVP, §27, M0.4) — Per-queue depth tracking
26.6 **System Status admin page** (MVP, §27, M0.4) — Live data per area
26.7 **Sentry integration** (MVP, §3, M0.3) — PII-scrubbed; brand-scoped
26.8 **New Relic APM** (MVP, §3, M0.3) — Per-container-role apps
26.9 **Synthetic checks** (Post-MVP, §27, M12.3) — Continuously-executed E2E flows
26.10 **NR alert policy library** (Post-MVP, §27, M12.3) — Comprehensive alert tuning
26.11 **KEDA autoscaling tuning** (Post-MVP, §27, M12.3) — Queue-depth-driven
26.12 **On-call runbook** (Post-MVP, §27, M12.3) — Per-alert diagnosis playbooks

## 27. Release Engineering

27.1 **Multi-stage Dockerfile** (MVP, §3 + §28, M0.2) — Single image, role-driven entrypoint
27.2 **Queue topology declaration** (MVP, §3, M0.2) — Per-job-class viaQueue
27.3 **CI/CD pipeline** (MVP, §28, M0.2) — Lint + static + tests + image build + auto-deploy staging
27.4 **MySQL-aware migration linter** (MVP, §28, M0.2) — Rejects unsafe ALTER TABLE without annotation
27.5 **Expand-contract schema migrations** (MVP, §28, M0.2) — Multi-deploy for rename / drop / type-change
27.6 **Long-running backfills as jobs** (MVP, §28, M0.2) — `data_backfill_runs` with resumability
27.7 **API versioning** (MVP, §28, M0.6) — URL-path versioning + Deprecation headers
27.8 **gh-ost / pt-online-schema-change integration** (MVP, §28, M0.2) — For risky DDL
27.9 **Feature flags** (Post-MVP, §28, M12.1) — Pennant with Rule Engine targeting
27.10 **Canary deployments** (Post-MVP, §28, M12.1) — Traffic-split with auto-rollback
27.11 **Blue-green deployments** (Post-MVP, §28, M12.1) — For incompatible schema cutovers
27.12 **Three-tier rollback strategy** (Post-MVP, §28, M12.1) — Pennant / image / data-correction
27.13 **Maintenance window protocol** (MVP, §28, M0.2) — Rare-event handling

## 28. Workflow Engine (Post-MVP)

28.1 **Workflow definitions per brand** (Post-MVP, §29, M11.1) — Versioned; full step graph
28.2 **Multi-step state with execution context** (Post-MVP, §29, M11.1) — Variables across steps
28.3 **20 step types** (Post-MVP, §29, M11.1 + M11.3) — Trigger / logic / wait / action / terminal categories
28.4 **Concurrent-instance prevention** (Post-MVP, §29, M11.1) — Per (workflow, subject) uniqueness
28.5 **Retry with backoff per step** (Post-MVP, §29, M11.1) — Exponential / linear / fixed
28.6 **Dead-letter handling** (Post-MVP, §29, M11.1) — Max retry → fail
28.7 **Manual intervention slots** (Post-MVP, §29, M11.1) — Human-task assignment
28.8 **Visual designer** (Post-MVP, §29, M11.2) — Drag-drop with validation
28.9 **Form-based wizard** (Post-MVP, §29, M11.1) — JSON-config alternative
28.10 **Version strategies** (Post-MVP, §29, M11.2) — in-flight-continue / migrate
28.11 **Per-execution debugger** (Post-MVP, §29, M11.2) — Step-by-step timeline
28.12 **Definition drift handling** (Post-MVP, §29, M11.1) — Pause on missing steps with admin alert
28.13 **send_notification step** (Post-MVP, §29, M11.3) — Via M6 dispatch
28.14 **call_internal_action step** (Post-MVP, §29, M11.3) — Whitelisted via per-brand setting
28.15 **call_external_api step** (Post-MVP, §29, M11.3) — HTTP request with response capture
28.16 **create_activity step** (Post-MVP, §29, M11.3) — Via M1.3 LogActivityAction
28.17 **wait_for_form_submission step** (Post-MVP, §29, M11.3) — Via M2.1
28.18 **request_approval_from_role step** (Post-MVP, §29, M11.3) — Extension of manual intervention
28.19 **Auto-approval engine integration** (Post-MVP, §29, M11.3) — submit_to_approval_queue step

## 29. API Surface

29.1 **Three API surfaces** (MVP, §16, M0.6) — `/api/admin/v1/*` / `/api/portal/v1/*` / `/api/partner/v1/*`
29.2 **Sanctum + OAuth bearer authentication** (MVP, §16, M0.6) — Per-surface auth strategy
29.3 **Brand context resolution** (MVP, §16, M0.6) — From `X-Brand` header or path
29.4 **Standard error envelope** (MVP, §16, M0.6) — `{error: {code, message, details, request_id}}`
29.5 **Rate limiting per endpoint class** (MVP, §16, M0.6) — Redis-backed counters; `X-RateLimit-*` headers
29.6 **Idempotency-key support** (MVP, §16, M0.6) — 24h default dedupe
29.7 **Request-ID correlation** (MVP, §16, M0.6) — Through Sentry / NR / logs
29.8 **OpenAPI generation** (MVP, §16, M0.6) — Auto-generated; CI-published
29.9 **Webhook receivers** (MVP, §16, M0.6) — Signature-verified per provider
29.10 **PII-aware logging** (MVP, §16, M0.6) — Via PiiAttributeScrubber
29.11 **API coverage 95%+** (Post-MVP, §16, M13.3) — Parity with admin features
29.12 **PHP SDK** (Post-MVP, §16, M13.3) — Composer-installable
29.13 **Node.js SDK** (Post-MVP, §16, M13.3) — npm-installable
29.14 **Public documentation site** (Post-MVP, §16, M13.3) — Auto-generated + curated
29.15 **API consumer onboarding** (Post-MVP, §16, M13.3) — Token generation + docs walkthrough
29.16 **GraphQL surface** (M14+, §16) — Alongside REST
29.17 **WebSocket / SSE real-time API** (M14+, §16) — Push notifications + real-time feeds
29.18 **gRPC API** (M14+, §16) — For high-throughput partners
29.19 **Webhook subscription management for consumers** (M14+, §16) — Consumer-side event subscription

## 30. Specialization (M14+)

30.1 **VIP tier program** — Automated client tiering with progressive benefits
30.2 **Loyalty / points program** — Points earning + redemption
30.3 **Gamification** — Badges / levels / leaderboards
30.4 **Read replica routing** — MySQL read replicas with smart routing
30.5 **Horizontal sharding by brand** — When single instance can't hold all brands
30.6 **Cross-region deployment** — Multi-region active-active for latency + DR
30.7 **Event sourcing for compliance audit** — Append-only event log
30.8 **SCIM provisioning** — Automated user provisioning from SSO IdP
30.9 **SSO (SAML / OIDC)** — Corporate IdP integration for admin access
30.10 **Privileged access management** — JIT admin elevation + session recording
30.11 **Native mobile apps (iOS / Android)** — Consumes portal API
30.12 **White-labeled mobile apps per brand** — Per-brand app store presence
30.13 **Voice IVR** — Automated voice menu
30.14 **Video support sessions** — For VIP clients
30.15 **In-app chat with agent** — Live chat alternative to tickets
30.16 **Per-jurisdiction compliance packs** — Bundled FCA / ASIC / CySEC / FINMA / MAS / etc. configurations
30.17 **MiFID II / best execution reporting** — Trade reporting for EU brokers
30.18 **Cross-broker information sharing** — Industry-level sanctions sharing

---

## Counts

- **Total features cataloged**: ~280
- **MVP features**: ~170 (60%)
- **Post-MVP features (M8–M13)**: ~85 (30%)
- **Specialization (M14+)**: ~25 (10%)

## How to use this catalog

- **Project tracking**: copy IDs into your issue tracker; flag each as not-started / in-progress / done
- **Scope conversations**: "we're not doing 18.x in MVP, those land in M8"
- **Sales / marketing**: high-level summary of capabilities
- **Onboarding new engineers**: scan the catalog to understand system breadth before diving in
- **Spec verification**: when the spec changes, update this catalog to keep them in sync (or regenerate it)
