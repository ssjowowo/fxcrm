# Milestone 13 — Analytics + Marketing + API Completion

Maturity-tier features. Advanced analytics (funnels, segments, destinations). Marketing maturity (holdout arms, advanced anti-fatigue, recursive segments). API completion (full coverage, SDKs, public documentation site).

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7 launched; analytics events flowing for months; marketing campaigns running; API consumed by internal + external partners
- **Enables**: Data-driven growth decisions; sophisticated marketing operations; partner integrations beyond manual API consumption
- **Epics**: 3

## Spec references

- §17 Product Analytics — advanced scope (M7 basics)
- §25 Marketing Campaigns — maturity items (M8 baseline)
- §16 REST APIs — completion + SDK + docs site

## Epics

### Epic 13.1 — Analytics: Funnels + segments + destinations

**Purpose**: Funnel analysis. Behavioral segments. External destinations (Segment / Mixpanel / Amplitude / customer data platform).

**Scope**:
- In: Funnel analysis (admin-defined step sequences with conversion + drop-off + cohort comparison), audience segments (rule-based + behavioral via event history), event-stream destinations (Segment / Mixpanel / Amplitude / custom HTTP webhook), retention analysis, cohort analysis, custom dashboards.
- Out: ML-driven predictive analytics (M14+); cross-brand views (per §17 out of scope for v1).

**Deliverables**:
- Migrations:
  - `analytics_funnels` per brand: code, name, step_definitions_json (ordered event codes + conditions per step), window_hours, audience_segment_id (optional initial cohort filter)
  - `analytics_funnel_runs` per (funnel × period): computed_at, step_completion_counts_json, drop_off_reasons_json, sample_subjects_json
  - `audience_segments` per brand: code, name, definition_json (rule-based + behavioral), is_dynamic bool, size_cached
  - `audience_segment_memberships` per (segment × subject): subject_type, subject_id, joined_at, left_at
  - `analytics_destinations` per brand: destination_type enum (segment_io / mixpanel / amplitude / custom_webhook), credentials_encrypted_json, settings_json (event filtering, property mapping, pii rules), is_active
  - `analytics_destination_dispatches` log: destination_id, event_id (or batch_id), status, sent_at
- Funnel computation:
  - `ComputeFunnelStepsJob` nightly: per funnel, walks `analytics_events` per subject, computes per-step completion
  - Filament: funnel visualizer (step bars + conversion percentages + per-step drop-off drilldown)
  - Cohort comparison: funnels can be sliced by audience segment for comparison
- Audience segments:
  - Rule-based: Rule Engine condition + behavioral predicates (`has_event(code, in_last=N_days)`, `event_count(code, in_last) > threshold`, etc.)
  - Static vs dynamic: dynamic recomputes nightly; static is one-time snapshot
  - Filament: segment editor, member preview, recompute action
- Event-stream destinations:
  - `AnalyticsDestinationProvider` interface per destination type
  - Reference: Segment.com adapter (most common forwarder); Mixpanel / Amplitude / custom-webhook adapters
  - Per-destination event filtering (which events forward), property mapping (rename properties), PII rules (which properties scrub)
  - **Never-export tag honored** — compliance + privacy events excluded automatically
  - Tipping-off restriction (M5) blocks compliance-tagged events from forwarding
  - Batch dispatch + retry with backoff
- Retention analysis: per-event-code cohort retention curves (X% of users who triggered event A on day 0 trigger event B on day N)
- Cohort analysis: user cohorts by registration week / first deposit week / etc. with metric tracking over time
- Custom dashboards: admin-defined widget compositions; saved per role
- Filament Analytics cluster significantly expanded

**Dependencies**: M7.1 (events stream).

**Decision points**: Initial destinations supported; default destination property mappings; segment-cardinality caps (segments larger than 1M members may need different handling).

**Acceptance criteria**: Funnel computes correctly + visualizes; rule-based segment populates correctly + dynamic recompute works; Segment.com destination forwards events with property mapping + PII scrubbing; never-export events excluded; tipping-off restriction respected.

---

### Epic 13.2 — Marketing maturity

**Purpose**: Advanced marketing features per §25 — holdout arms, cross-campaign anti-fatigue, recursive segment composition, A/B testing maturity, scheduled recurrence, advanced reporting.

**Scope**:
- In: Holdout arms (control groups receiving no marketing); cross-campaign anti-fatigue (max N campaign sends per week per client across all campaigns); recursive segment composition (segments-of-segments); A/B arm statistical significance reporting; scheduled_recurrence campaigns (e.g., "every Tuesday at 10am"); advanced conversion reporting with confidence intervals.
- Out: Multi-armed bandit (M14+); send-time optimization ML (M14+).

**Deliverables**:
- Holdout arms: campaigns can include a holdout percentage receiving no message; conversion attribution measures lift over holdout
- Cross-campaign anti-fatigue:
  - Brand-level setting: max marketing sends per (subject × period)
  - Per-subject queue: when threshold approaching, deprioritize lower-priority campaigns
  - Configurable per category (marketing) — security, transactional, compliance not subject to fatigue
- Recursive segment composition: segments can reference other segments (`include`, `exclude`, `intersect`); cycle detection
- A/B arm statistical significance: per-arm conversion rate + sample size + confidence interval + winner detection
- Scheduled_recurrence: campaigns can repeat per cron-like schedule
- Advanced campaign reporting: ROI per campaign, customer LTV impact, audience overlap analysis
- Filament: enhanced marketing cluster with all these features

**Dependencies**: M8.2 (marketing baseline).

**Decision points**: Fatigue thresholds; statistical-significance default thresholds (typically 95% confidence); holdout arm size defaults.

**Acceptance criteria**: Campaign with holdout arm measures lift correctly; cross-campaign fatigue deprioritizes; nested segment composes correctly; scheduled recurrence triggers on schedule; A/B winner detection reports correctly.

---

### Epic 13.3 — API completion + SDK + docs site

**Purpose**: Full API coverage across all features. Versioned SDKs for partners. Public documentation site.

**Scope**:
- In: API coverage audit + completion (every Filament feature has API equivalent), versioning policy applied across endpoints, deprecation timeline tracker, SDK packages (PHP via composer, Node.js via npm — recommended initial targets), public docs site (auto-generated from OpenAPI + curated content), API consumer onboarding flow (create org → generate API token → docs walkthrough).
- Out: GraphQL surface (separate effort); WebSocket realtime API (M14+); gRPC (M14+).

**Deliverables**:
- API coverage audit:
  - Inventory every admin Filament action; map to API endpoint; identify gaps
  - Fill gaps; ensure every action is callable via API
- Per-endpoint versioning + deprecation:
  - `Deprecation` + `Sunset` headers per §16
  - Filament admin page: Deprecated Endpoints tracker (with usage stats from access logs)
  - Email notifications to consumers using deprecated endpoints
- SDK packages:
  - PHP SDK (composer-installable; covers admin / portal / partner APIs)
  - Node.js SDK (npm-installable; same coverage)
  - Auto-generated from OpenAPI; hand-curated convenience methods
  - Versioned with semver; CI publishes on release tags
- Public docs site:
  - Auto-generated reference from OpenAPI (recommend `redocly` or `mintlify`)
  - Curated guides (auth, common workflows, webhook patterns, rate limits, error handling, pagination)
  - Interactive try-it-now (against sandbox)
  - Hosted at `docs.forexcrm.example.com` (or per brand)
- API consumer onboarding:
  - "Developers" section in admin Filament: create API consumer org, generate token, view rate limits, view docs
  - Token rotation flow with step-up
  - Per-consumer rate-limit overrides

**Dependencies**: M0.6 (API foundation); all subsequent milestones' endpoints.

**Decision points**: SDK languages supported (PHP + Node.js recommended; Python / Go optional later); docs hosting platform; sandbox provisioning approach.

**Acceptance criteria**: API coverage audit shows 95%+ parity with admin features; PHP SDK installs + authenticates + makes representative calls; Node.js SDK same; docs site renders + try-it-now works against sandbox; deprecated endpoint usage tracked + notifications fire.

## Gate criteria — end of M13

- [ ] Funnels + segments + destinations operational
- [ ] Marketing maturity features live + measurable
- [ ] API coverage at 95%+
- [ ] SDKs published + working
- [ ] Public docs site live
- [ ] No regressions; existing dashboards continue to work
- [ ] All M13 API endpoints documented

## Risks & considerations

- **External destinations + PII**: easy to leak; the "never-export" + per-destination PII rules are critical. Test destination dispatch with synthetic events containing PII; verify scrubbing.
- **Funnel computation cost**: nightly compute over full event history is expensive; incremental compute (only new events since last run) needed at scale.
- **SDK maintenance burden**: each SDK is a long-term commitment. Start with 1-2 languages; expand based on demand.
- **Docs site freshness**: auto-generation prevents drift; CI must regenerate on every API change.
- **Marketing-fatigue threshold tuning**: too aggressive = campaigns starved; too lax = client annoyance. A/B test the threshold itself.
