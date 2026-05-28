# Milestone 10 — Advanced Compliance

The full compliance posture. Real risk-scoring algorithm replacing the M5 stub. Configurable transaction monitoring + trading abuse rules. Standalone screening providers. Jurisdiction-specific STR templates. EDD workflows. Source-of-funds documentation flows.

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7 launched; M8 ideally running (duplicate detection events feed risk scoring); compliance team is operating cases against the M5 floor
- **Enables**: Operating under stricter regulatory regimes; passing regulator audits with proper documentation
- **Epics**: 3

## Spec references

- §24 Compliance & Risk Monitoring — full scope (M5 covered the floor)

## Epics

### Epic 10.1 — Risk scoring + transaction monitoring expansion

**Purpose**: Replace the M5 risk-score stub with the real algorithm. Full transaction monitoring rule editor. Trading abuse rules. Configurable per-brand rule library.

**Scope**:
- In: Real risk-scoring algorithm (factor weights + adjustments), per-rule cooldowns + windowed evaluation, full Filament rule editor with rule simulator, trading abuse rules (martingale / suspicious pattern detection / etc.), risk-band → automatic action mapping, periodic rescreening + risk reassessment scheduling, behavior-pattern alerts.
- Out: ML-based anomaly detection (M14+); cross-broker information sharing (industry-level, separate effort).

**Deliverables**:
- Real `RecomputeClientRiskScoreJob` algorithm:
  - Country-risk weighting (per jurisdiction risk band — populate via §4 jurisdiction metadata)
  - PEP status (from M2.3 screening + 10.2 standalone screening) → significant uplift
  - Transaction volume + pattern (large round numbers / round-amount frequency / etc.)
  - Document quality signals (KYC provider's confidence + manual review flags)
  - Duplicate-suspicion flag (from M8.3) → uplift
  - Recent alert history → uplift
  - Account age + activity consistency → downlift
  - Manual adjustment (admin override; audit-logged; `compliance_risk_manual_adjustment` step-up)
- Rule editor improvements:
  - Per-rule "test against client history" preview showing which past events would have triggered
  - Per-rule cooldown configuration UI
  - Per-rule severity + action mapping (alert_only / restrict_processing / block_transaction)
- Trading abuse rules (new ruleset evaluated on trade-close events):
  - Latency arbitrage detection (trade-close vs price tick anomaly)
  - Hedging across accounts (same client / linked clients via duplicate detection)
  - Bonus abuse patterns (low-risk trades while bonus active to satisfy wagering)
  - Stop-hunting / scalping at platform tolerance
- Periodic rescreening jobs:
  - Sanctions list updates → all clients re-screened (driven by 10.2)
  - PEP status changes → re-screen
  - Configurable risk-band-based rescreening frequency (high-risk every 30 days; medium every 90; low every 365)
- Filament: enhanced rule editor; risk dashboard per brand (band distribution + recent trends); per-client risk drilldown (factors + history)
- Rule Engine: `client.risk_score_band`, `client.risk_score_factors_json`, `client.requires_periodic_rescreening`

**Dependencies**: M5 (floor); M8.3 (duplicate flag).

**Decision points**: Initial factor weights (review with compliance officer); trading-abuse rule sensitivity defaults; rescreening frequencies per band.

**Acceptance criteria**: Real risk score computed correctly with factor breakdown; rule simulator finds historical hits; trading abuse rules flag synthetic abuse patterns; rescreening schedule runs.

---

### Epic 10.2 — Standalone screening providers

**Purpose**: Adapt the M2.3 screening infrastructure to support standalone screening providers (ComplyAdvantage / Refinitiv / Dow Jones / LexisNexis) for brands needing screening independent of KYC.

**Scope**:
- In: Generic `StandaloneScreeningProvider` interface; one reference adapter (ComplyAdvantage recommended for breadth + API quality); per-(brand × screening-type) data_source configurability (kyc_bundled OR standalone_provider OR crm_internal); ongoing screening with daily delta-list checks; manual screening of specific subjects.
- Out: CRM-internal sanctions list management (M14+); ML-based screening false-positive reduction (separate effort).

**Deliverables**:
- `StandaloneScreeningProvider` interface:
  - `screenSubject(SubjectContext, ScreeningType): ScreeningResult`
  - `subscribeOngoingScreening(SubjectContext): SubscriptionRef`
  - `handleWebhook(Request): array<WebhookEvent>` (for ongoing-screening match notifications)
  - `capabilities()`: supported screening types, supported data sources, list freshness, etc.
- Reference: `ComplyAdvantageStandaloneAdapter` (full implementation)
- Adapter stubs: `RefinitivStandaloneAdapter`, `DowJonesStandaloneAdapter`, `LexisNexisStandaloneAdapter`
- `screening_configurations` (from M2.3) extended:
  - data_source enum gains `standalone_provider` value
  - provider_code references the standalone provider when data_source=standalone_provider
- Switching data sources for a screening type: re-screens affected clients (background job); cost concerns noted in admin UI
- Ongoing screening: subscribe each client to provider's ongoing list; webhooks notify of new matches
- Filament: standalone provider configuration; ongoing-screening subscription view; cost-tracking widget per provider (calls + matches per period)
- Per §24: `manual_screening_attestation` flow for brands operating without provider (admin attests in admin UI; logged with step-up)

**Dependencies**: M2.3 (screening infrastructure), M5 (sensitive ops).

**Decision points**: Primary standalone provider; budget + cost tracking; ongoing-screening subscription policy (all clients vs verified-only).

**Acceptance criteria**: ComplyAdvantage adapter performs lookup; matches arrive in `screening_records`/`screening_matches`; ongoing webhook updates work; switching data source re-screens.

---

### Epic 10.3 — STR with jurisdiction templates + EDD + SoF

**Purpose**: Jurisdiction-specific STR templates (UK SARS, EU goAML, US FinCEN, MAS in SG, etc.). Enhanced Due Diligence workflows for high-risk clients. Source-of-Funds documentation.

**Scope**:
- In: STR template registry per jurisdiction with field mappings + validation; EDD workflow (additional document requirements + form completion + senior approval); SoF documentation flow (request → upload → admin review → outcome); per-jurisdiction regulatory-report submission tracking (mostly manual at MVP+1; deeper integrations later); compliance audit log review interface.
- Out: automated regulator API submissions (M14+ per-jurisdiction); cross-broker STR information sharing (out of scope).

**Deliverables**:
- `str_templates` per jurisdiction: code, name, version, field_definitions_json, validation_rules_json, output_format (PDF / XML / JSON per regulator's requirement)
- STR drafting wizard enhanced: jurisdiction picker → template fields surface → validation → preview → submit
- `enhanced_due_diligence_requirements` table per (brand × trigger): trigger_rule (Rule Engine), required_documents_json, required_form_codes_json, required_senior_approver_role
- EDD workflow:
  - When triggered (rule match + manual flag), client placed in EDD state (extends verification level model from M9.3)
  - Required documents + forms surfaced to client via portal
  - Compliance senior approver reviews completed package
  - Approval → resume normal operations; rejection → close client account
- `source_of_funds_requests` per client: requested_at, required_documents_json, submitted_at, status, decision, decided_by_user_id, evidence_summary_text
- SoF triggered by: large transaction rules, periodic checks (per risk band), manual compliance officer initiation
- Filament: enhanced Compliance cluster with STR template management; EDD queue; SoF queue
- Notification templates (M6 categories): `compliance.edd_required` (to client), `compliance.sof_documents_requested`, `compliance.edd_approved`, etc.
- Per-jurisdiction STR seeded templates for major regimes (UK / EU / US / SG / AU at minimum)

**Dependencies**: M5 (STR drafting + tipping-off); M2.3 (document infrastructure); M9.3 (verification levels extended).

**Decision points**: Which jurisdiction templates to seed at this milestone; senior-approver role conventions; default EDD document requirements per risk band.

**Acceptance criteria**: STR draft per chosen jurisdiction generates correctly formatted output; EDD workflow places client in correct state and gates transactions appropriately; SoF request → submission → review → outcome flow works end-to-end.

## Gate criteria — end of M10

- [ ] Real risk scores computing correctly; admin can drill into factor breakdown
- [ ] Trading abuse rules detecting synthetic abuse cases
- [ ] Standalone screening provider operational; ongoing screening live
- [ ] Jurisdiction-specific STR template generating correctly
- [ ] EDD workflow operational end-to-end
- [ ] SoF flow operational end-to-end
- [ ] No regressions in M5 compliance floor
- [ ] All M10 API endpoints documented
- [ ] Compliance officer reviews + signs off on workflows in staging

## Risks & considerations

- **Risk-scoring algorithm validation**: the algorithm choices affect operations significantly. Validate against historical data; adjust weights with compliance team input; document rationale for each factor weight.
- **Standalone screening cost**: per-screening API calls have costs (especially Refinitiv). Subscription strategy matters financially.
- **STR template field correctness**: regulator-specific templates require careful field mapping. Errors get the broker into trouble. Validate templates with compliance consultant for each jurisdiction.
- **EDD workflow UX**: clients in EDD state experience friction. Clear communication + reasonable timelines + responsive review prevent escalations.
- **Trading abuse false positives**: aggressive rules annoy legitimate scalpers / professional traders. Tune carefully; offer admin override per case.
