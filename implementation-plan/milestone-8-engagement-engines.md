# Milestone 8 — Engagement Engines

Post-launch growth + retention features. Bonuses to incentivize trading. Marketing campaigns for nurture + retention. Duplicate detection because real clients try to game new-account bonuses. WhatsApp + Telegram channels for richer engagement.

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7 complete (production launch — real users + real transactions = real data for these engines to work against)
- **Enables**: M9 (branding polish improves marketing campaign visuals); M11 (workflow engine can wrap bonus and marketing actions as steps)
- **Epics**: 4

## Spec references

- §20 Bonuses & Promotions
- §25 Marketing Campaigns (Audiences + Sequences)
- §23 Duplicate Account Detection
- §18 Notifications — WhatsApp + Telegram extension

## Epics

### Epic 8.1 — Bonuses & Promotions

**Purpose**: Configurable bonus campaigns with full wagering, lifecycle, withdrawal policies, manual revocation.

**Scope**:
- In: All 16 bonus kinds (welcome / no_deposit / first_deposit / redeposit / every_deposit / tiered_deposit / cumulative_deposit / cashback / volume_milestone / birthday / anniversary / inactive_wakeup / referral_client / compensation / promo_code / tournament_prize / vip_tier), bonus_grants with state machine, wagering engine subscribing to TradeClosed, cashback engine, promo codes (shared + unique), withdrawal-policy enforcement, manual revocation with `BonusRevocationCandidate` watcher, admin Bonuses cluster, portal active-bonuses + history.
- Out: A/B testing of bonus campaigns (M13 marketing maturity covers this); auto-clawback on chargebacks (creates revocation candidate; admin decides).

**Deliverables**:
- Migrations per §20 (bonus_campaigns, bonus_grants, bonus_wagering_progress, promo_codes, promo_code_redemptions)
- Bonus campaigns with Rule Engine eligibility, formula, wagering, lifecycle, withdrawal policy specs
- Wagering engine subscribing to `TradeClosed`: per-trade contribution to wagering progress with symbol-category multipliers, anti-abuse rules, configurable windows + pause modes
- Cashback engine (per-trade or per-period aggregation; credits to client cashback wallet via internal_transfer through M3.4 InternalWalletPlatform)
- Withdrawal-policy enforcement at withdrawal-request time per §13: full forfeit / proportional / block / deposit-only / pro-rata; auto-flag for review above threshold
- `BonusRevocationCandidate` watcher on chargeback + KYC-failure events (manual revocation only; no auto-clawback per §20)
- Filament Bonuses cluster: campaigns / grants / codes / redemption log / revocation alerts / reports (liability, conversion rate, ROI, completion histogram, cohort analysis)
- Portal: active-bonuses widget, history page, T&C viewer, promo-code entry form
- `bonus_revocation` + `manual_bonus_grant_above_threshold` step-up wires to M5 sensitive ops
- Analytics events: `bonuses.granted`, `bonuses.wagering_progress`, `bonuses.wagering_completed`, `bonuses.converted_to_balance`, `bonuses.expired`, `bonuses.revoked`
- Rule Engine bonus attributes: `client.has_active_bonus`, `client.lifetime_bonuses_*`, etc.
- Seeded `bonuses.*` notification templates: granted / wagering-milestone / completion / new-campaign / cashback-period-closed
- Integration with §19 partner commissions per plan: bonus-related transactions can opt-in/out of commission accrual
- API: full admin + portal endpoints per §20

**Dependencies**: M3.4 (Internal Wallet platform for cashback); M3.5 (TradeClosed events drive wagering); M4 (partner-commission integration); M5 (step-up for revocation + manual-grant); M6 (notification templates).

**Decision points**:
- **Initial bonus campaigns** at brand level — welcome bonus typical; brand customizes
- **Default wagering multipliers** — symbol-category-based (per §20 typical: FX majors 100%, FX exotics 50%, indices 75%, etc.)
- **Withdrawal-policy default** — `proportional` is industry-standard; safer than `full_forfeit`
- **Manual revocation step-up threshold** — every revocation step-up-required (per §22 default); brands could relax

**Acceptance criteria**:
- Welcome bonus campaign created; client registers → grant fires; wagering tracks; completion converts to balance
- Trade with multiplied symbol contributes accordingly
- Withdrawal during wagering-in-progress triggers configured policy
- Manual revocation flow requires step-up
- Cashback period-end credits cashback wallet
- Pest tests cover lifecycle + wagering edge cases + withdrawal policy branches

---

### Epic 8.2 — Marketing Campaigns

**Purpose**: Audiences + sequences + A/B testing + conversion attribution + consent-withdrawal cascade. Connects to M6 notifications for delivery.

**Scope**:
- In: marketing_campaigns with status state machine + schedule_type + audience_segment_id + ab_arms_json + conversion_goal + exit conditions + send window + pacing + consent gating; marketing_campaign_steps with conditional sends; marketing_campaign_step_templates; marketing_campaign_enrollments (sticky arm); marketing_campaign_step_sends (append-only); MarketingCampaignEngineJob per-brand tick; A/B sticky assignment; conversion attribution; consent-withdrawal cascade; admin Marketing cluster; mass-send step-up via §22.
- Out: holdout arms (M13); scheduled_recurrence (M13); cross-campaign anti-fatigue advanced (M13); recursive segment composition advanced (M13).

**Deliverables**: Full §25 scope minus the M13-deferred items above
- §17 audience segments (basic segments — full segmentation in M13) — minimum needed: rule-based segments at this milestone, full segment library in M13
- `marketing_campaign_activate` + `marketing_campaign_edit_while_running` step-up enforcement
- Tipping-off restriction (M5) blocks enrollment + exits in-flight
- `requires_marketing_consent` flag enforces consent gate
- One-click unsubscribe routes through M5 consent withdrawal
- Activate / pause / resume / cancel actions
- Test-send and manual enroll/exit overrides

**Dependencies**: M6 (notifications), M5 (consent + tipping-off), M7 (analytics events for triggers).

**Decision points**: Initial seeded campaign templates; pacing defaults; send-window defaults; A/B arm-count cap.

**Acceptance criteria**: Campaign launches; clients enrolled per segment; sequence sends per schedule; A/B sticky; conversion attribution windowed correctly; consent withdrawal cascades.

---

### Epic 8.3 — Duplicate Account Detection

**Purpose**: Detect clients gaming new-account bonuses, second-chance evasion, etc. Configurable rule-based scoring + merge workflow.

**Scope**: Full §23 scope
- `duplicate_detection_rules` with field strategies (exact/case-insensitive/normalized email/phone/soundex/metaphone/levenshtein/etc.)
- Seed defaults (same email = 95, same phone = 80, etc.)
- `duplicate_score_thresholds` per brand (informational / review / block)
- `client_duplicate_index` precomputed match keys
- Detection triggers (synchronous on creation, Eloquent observer on updates, nightly backfill, manual)
- `duplicate_candidates` pair records
- Admin queue + merge wizard with primary selection + per-field reconciliation + step-up
- `client_merges` audit table
- Auto-block at threshold reuses M5 `processing_restricted` flag with `restriction_reason_code = duplicate_suspicion`
- `client_merge` + `client_merge_reverse` step-up
- Rule Engine attributes (`client.duplicate_suspicion_score`, etc.)
- `compliance.duplicates.*` analytics events
- Seeded notification templates

**Dependencies**: M5 (`processing_restricted` flag + step-up).

**Decision points**: Initial threshold tuning; phonetic-match libraries (use `php-soundex` / `phpetic`); match strategy weights.

**Acceptance criteria**: Two clients with same email + phone detected at score >= 95; merge wizard reassigns related records correctly per §23 merge consequences.

---

### Epic 8.4 — WhatsApp + Telegram channels

**Purpose**: Add the two highest-value rich-engagement channels to the M6 notification system.

**Scope**: Per §18
- **WhatsApp**: Twilio WhatsApp reference; template registry with provider sync for Meta-approved templates; `whatsapp_conversations` 24-hour-window tracking; template-vs-freeform send gating; stubs for Meta Cloud API / 360Dialog / MessageBird
- **Telegram**: direct Bot API; per-brand bot configuration; bot webhook handler for `/start`/`/stop`; `telegram_links` table; portal Connect-Telegram linking flow with signed deep-link tokens
- Updates to M6 notification engine to support these channels; rich-media + interactive-button fields in templates
- Per-channel preferences in `client_notification_preferences`

**Dependencies**: M6 channel abstraction.

**Decision points**: WhatsApp provider (Twilio fastest; Meta Cloud cheapest at scale); Telegram bot vs channel approach.

**Acceptance criteria**: Approved Meta template sent via Twilio reaches recipient; Telegram /start links portal account; rich-media renders.

## Gate criteria — end of M8

- [ ] Bonus engine operating; first campaign live; wagering tracks; withdrawal policy enforced
- [ ] Marketing engine running campaigns; A/B working; consent cascade verified
- [ ] Duplicate detection flagging real cases; merge wizard tested
- [ ] WhatsApp + Telegram delivering to test recipients
- [ ] Pest suite green; coverage on bonus / marketing / duplicate logic
- [ ] All M8 API endpoints documented

## Risks & considerations

- **Bonus abuse** is a constant arms race; the manual `BonusRevocationCandidate` watcher is intentionally conservative — admin reviews per-case
- **WhatsApp template approval lead time** — Meta takes 1-3 days to approve templates; plan campaign launches accordingly
- **Duplicate merge irreversibility window** — 30 days default; document UX consequence
- **Marketing-channel rate limits** — per-client (anti-fatigue) and per-brand (provider quotas) both matter
- **Cross-campaign coordination** — at M8 there's no anti-fatigue across campaigns; M13 adds it. Watch for "spam-y" experience in M8 if multiple campaigns enroll same client.
