# Milestone 12 — Operational Maturity

Production-operations features that became necessary as the system scaled. Feature flags for safer deploys. Native customer support replacing or augmenting external provider. Real telephony provider integration replacing the M1.3 stubs. Full release engineering polish (canary deployments, blue-green, rollback automation). Full runtime health monitoring.

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7 launched; operations team has accumulated experience with the system; specific pain points identified
- **Enables**: Higher-velocity deployment cadence with safety; richer support operations; full operational maturity
- **Epics**: 3

## Spec references

- §28 Release Engineering — full scope (M0.2 only basics)
- §26 Customer Support — native mode (M6 only external)
- §7 Activities + Telephony — real provider (M1.3 stubs only)
- §27 Runtime Health — full polish (M0.4 only scaffold)

## Epics

### Epic 12.1 — Feature flags + release engineering polish

**Purpose**: Per-brand feature flags for gradual rollouts. Canary deployment infrastructure. Blue-green deployment with automated cutover. Three-tier rollback automation.

**Scope**:
- In: `feature_flags` table per brand × code with Rule Engine targeting + percentage rollouts, helper trait/facade for feature-flag checks (`feature('x.feature_code')->isEnabled($subject)`), Filament editor with step-up for production changes (`feature_flag_change_in_production`), canary deployment configuration in Helm + per-deploy traffic split, blue-green deployment with automated health gate before cutover, three-tier rollback per §28 (revert + redeploy / forward-fix migration / hot-patch path) with automation scripts.
- Out: A/B testing via feature flags (M13 marketing-A/B is separate; feature flags here are deployment-control); per-user (vs per-subject-type) flags (use `subject` resolution).

**Deliverables**:
- Migrations: `feature_flags` (brand_id, code, name, description, status enum [enabled/disabled/percentage_rollout/targeted], targeting_rule_json, percentage, audit_log_json)
- Trait: `Feature` facade + `@feature('code')` Blade directive + `feature('code')->isEnabled($subject)` helper
- Filament: Feature Flags resource with audit log, percentage slider, targeting rule editor (Rule Engine); `feature_flag_change_in_production` step-up on production-environment toggles
- Canary deployment: Helm config supporting per-deploy traffic split (e.g., 10% / 50% / 100% over time); automated rollback if error rate or alert threshold breached
- Blue-green deployment: deploy new version to blue/green environment; smoke test; cut over DNS or LB; old environment kept warm for 24h
- Three-tier rollback automation:
  - Tier 1 (revert + redeploy): preferred; works if no migrations
  - Tier 2 (forward-fix migration): apply compensating migration; redeploy
  - Tier 3 (hot-patch path): apply a code-only patch with no migration; deploy
- Documentation: rollback decision tree; on-call runbook update

**Dependencies**: M0.2 (deployment scaffold), M5 (sensitive ops).

**Decision points**: Canary traffic split schedule defaults; rollback automation degree (fully-automated vs human-approved); feature flag code naming convention.

**Acceptance criteria**: Feature flag percentage-rollout serves correctly; production flag change requires step-up; canary deployment with intentional regression triggers automated rollback; blue-green cutover completes in under 5 minutes.

---

### Epic 12.2 — Native customer support + telephony

**Purpose**: Replace or augment external support provider with native ticket system. Real telephony provider replacing M1.3 stubs.

**Scope**:
- In: Native ticket system (parallel to M6.3 external; admins switch mode per brand setting `support_mode = native`), full agent UX (assignment / macros / SLA tracking / canned responses / internal collaboration), IMAP email-to-ticket pipeline, CSAT delivery (via M6 templates), SLA escalation, real telephony provider integration (Twilio Voice / Vonage / etc.) replacing telephony stubs from M1.3.
- Out: voice IVR (M14+); video support (M14+); WhatsApp-as-channel (M8 covered general WhatsApp; ticket-mapping is here).

**Deliverables**:
- Native ticket model extending M6.3's `support_tickets` to operate in `native` mode:
  - Internal assignment + SLA + macros + tags + canned responses
  - Agent collaboration via internal notes (already supported in M6.3 model; UI exposes more fully now)
  - Bulk actions (bulk-assign, bulk-close, bulk-tag)
- IMAP email-to-ticket pipeline:
  - Per-brand IMAP configuration
  - Polling job per brand processes inbox
  - Subject-line / from-address matching to existing tickets; new ticket creation
  - Reply-by-email loops back as ticket message
- SLA tracking:
  - `sla_policies` per brand: per-priority + per-category SLA targets (first response, resolution)
  - SLA at-risk + breach detection via scheduled jobs
  - Auto-escalation chains (configurable per priority)
- CSAT survey delivery via M6 templates (`support.csat_request`); CSAT response capture; per-agent CSAT analytics
- Telephony provider integration:
  - `TelephonyProvider` interface (replaces M1.3 stub)
  - One real adapter (Twilio Voice recommended for breadth)
  - Click-to-call from admin interface; auto-call-logging into Activities
  - Recording capture; transcription via Whisper or cloud STT (optional)
  - WhatsApp + SMS deep-linking from agent interface
- Per §27, integrate real telephony provider into health monitoring + activity timeline integration

**Dependencies**: M6.3 (external support model + UI); M0.4 (health monitoring).

**Decision points**: Whether to deprecate external mode (recommend keeping both available per brand); IMAP polling frequency; telephony provider choice; transcription accuracy threshold for auto-attach.

**Acceptance criteria**: Brand switches to native support mode; agents work tickets in-app; IMAP brings in emails as tickets; SLA tracking + escalation work; click-to-call places real calls via Twilio; recordings attach to activities.

---

### Epic 12.3 — Full runtime health + observability polish

**Purpose**: Full health-monitoring dashboards. Synthetic checks. Full alert tuning. Complete §27 scope.

**Scope**:
- In: Per-brand System Status page (existing in M0.4 — polish with all data sources connected), synthetic checks (registration / deposit / withdrawal / KYC flows continuously executed against staging or with synthetic users in production), full provider health monitoring across all integrations (PSP / KYC / screening / trading platform / email / SMS / WhatsApp / Telegram / support / telephony / IMAP), queue depth monitoring with auto-scale triggers, full NR alert policy library, Sentry release tracking polish with deploy markers per service.
- Out: AI-driven anomaly detection (M14+); custom SLA reports for individual customers (M14+).

**Deliverables**:
- System Status page polish: every data source fills its card with live data (provider health snapshots, queue health, scheduled task health, synthetic check results)
- Synthetic checks framework:
  - Scheduled jobs that run E2E flows against staging (with cleanup); results stored in `synthetic_check_runs`
  - Production-safe synthetic checks (read-only health endpoints on each container, etc.)
  - Per-brand customization of which synthetics run
- Provider health monitoring (extends M0.4 + M7.3 baseline):
  - Per-(brand × provider) health state in `provider_health_snapshots`
  - Recompute job processes provider gateway middleware events
  - Health states: healthy / degraded / unhealthy
  - State transitions trigger NR alerts + notifications to brand admin
- Queue depth monitoring + KEDA autoscaling tuning:
  - Per-queue depth thresholds set
  - Auto-scale-up triggers when depth above threshold for N minutes
  - Auto-scale-down to baseline after low-depth period
- Full NR alert policy library:
  - Per-container-role error rate alerts
  - Per-endpoint slow-request alerts
  - Per-queue depth alerts
  - Per-provider failure-rate alerts
  - Per-approval-queue SLA-at-risk alerts
  - Per-compliance-case SLA-breach alerts
  - Per-brand transaction-volume anomaly alerts
- Sentry: per-service release markers, source-map deploy automation in CI, deploy notifications to ops chat
- On-call runbook polish per §28: every alert has a runbook entry with diagnosis steps + remediation playbook

**Dependencies**: M0.3 + M0.4 (observability foundation); all later milestones (providers to monitor).

**Decision points**: Synthetic check schedule (every 5 min / hourly); KEDA autoscale thresholds per queue; alert severity thresholds; on-call rotation.

**Acceptance criteria**: System Status page shows live data for all brand integrations; synthetic checks run + report; provider failure simulation triggers alerts within 2 minutes; auto-scaling responds to queue depth changes; runbook accessible per alert.

## Gate criteria — end of M12

- [ ] Feature flags operational; production change requires step-up
- [ ] Canary + blue-green deployments tested with intentional rollback scenarios
- [ ] Native support mode fully usable; SLA + CSAT + macros + IMAP all working
- [ ] Real telephony provider integrated; click-to-call + recording attachment work
- [ ] System Status page comprehensive; synthetics running; alerts firing correctly
- [ ] On-call runbook complete for all known alert scenarios
- [ ] No regressions in earlier milestones
- [ ] All M12 API endpoints documented
- [ ] Operations team trained on new tools

## Risks & considerations

- **Feature flag explosion**: easy to accumulate; document a quarterly review process to retire flags that have permanent on/off state
- **Native support migration**: brands already on external (Zendesk/Freshdesk) shouldn't be forced to migrate. Both modes coexist.
- **IMAP reliability**: email-to-ticket pipelines are fragile; bounces / DKIM failures / mailbox quirks all happen. Pessimistic error handling + admin alerting on pipeline failures.
- **Synthetic check costs**: full flows against real providers (KYC / PSP) have costs. Use sandbox modes; tag synthetic users for analytics exclusion.
- **Telephony recording compliance**: recording requires legal disclosure in many jurisdictions ("This call may be recorded..."). Brand-configurable; verify per legal requirement.
- **Alert fatigue**: too many alerts get ignored. Tune severity carefully; pages only for actionable urgent issues.
