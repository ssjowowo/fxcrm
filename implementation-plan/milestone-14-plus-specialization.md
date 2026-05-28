# Milestone 14+ — Specialization & Scale

The "designed-for-later" features called out across the spec. Pulled in as business priorities surface — not all at once. Sequencing varies by brand needs.

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7+ launched; M8-M13 operational as needed
- **Approach**: Cherry-pick the relevant items as priorities arise. Each item below is a candidate epic; treat each as its own milestone-numbered work unit when scheduled.

## Candidate items

These are items intentionally deferred during MVP and post-MVP planning. They become epics on their own as priorities surface.

### Compliance & screening

- **CRM-internal sanctions screening** — implementation of CRM-side sanctions screening against OFAC / EU / UN / UK HMT / regional public sanctions lists per §24. Useful for brands operating without standalone screening providers, or as an additional layer alongside.
- **Per-regulator STR automated submission** — replace manual STR submission with API-driven submission per regulator (UK SARS via NCA portal, EU goAML, US FinCEN, MAS Singapore, AUSTRAC Australia, etc.). Each regulator integration is its own sub-epic.
- **ML-based anomaly detection** — replace rule-based transaction monitoring augmentation with anomaly detection over historical data.
- **Cross-broker information sharing** — industry-level sanctions screening info-sharing where permitted (e.g., shared blacklists across affiliated brokers).
- **FATCA/CRS reporting** — automated regulatory tax reporting per FATCA (US) and CRS (international) for applicable jurisdictions.

### Trading platforms

- **Additional trading platform adapters** — beyond the M7.3-chosen platform: MT4 if MT5 chosen first, dxTrade, cTrader, MatchTrader, etc. Brands operating multiple platforms benefit.
- **Cross-platform position aggregation** — single client view of positions across platforms.
- **Symbol/group cross-platform standardization** — admin-defined symbol families that map across platforms.

### Marketing & analytics

- **Multi-armed bandit optimization** — replace A/B testing with multi-armed bandit for marketing campaigns.
- **Send-time optimization ML** — per-client best-time-to-send for marketing notifications.
- **ML-driven predictive analytics** — churn prediction, LTV prediction, propensity scoring.
- **AI agent for customer support** — auto-respond to common ticket categories with retrieval-augmented model; agent fallback for complex.
- **Cross-brand analytics views** — for operators running multiple brands, aggregated views (with privacy + tenancy controls).

### Bonuses & engagement

- **VIP tier program** — automated client tiering with progressive benefits (commission discounts, dedicated support, priority withdrawal, etc.).
- **Loyalty / points program** — points-earning + redemption.
- **Gamification** — badges, levels, leaderboards for engagement.

### Operations & scale

- **Read replica routing** — MySQL read replicas (Aurora read replicas or RDS read replicas) with smart routing for read-heavy queries.
- **Horizontal sharding by brand** — when one MySQL instance can't hold all brands' data.
- **Event sourcing for compliance audit** — append-only event log for compliance evidence (beyond `spatie/laravel-activitylog`).
- **Cross-region deployment** — multi-region active-active for latency + DR.
- **Disaster recovery automation** — RPO/RTO targets with automated drills.

### API & integration

- **GraphQL surface** — alongside REST for clients wanting more flexibility.
- **WebSocket / SSE real-time API** — push notifications, real-time price feeds, real-time trade updates to partner integrations.
- **gRPC API** — for high-throughput partner integrations.
- **Webhook subscription management for consumers** — let API consumers subscribe to specific events.

### Mobile

- **Native mobile apps (iOS + Android)** — separate effort consuming the portal API; not part of the CRM monolith.
- **White-labeled mobile apps per brand** — each brand has its own app on the app stores.

### Audit & access

- **SCIM provisioning** — automated user provisioning from SSO IdP.
- **SSO (SAML / OIDC)** — for admin access via corporate IdPs.
- **WebAuthn factor for portal/partner** — schema present from M5; activation requires UI work + sec review.
- **Privileged access management** — JIT admin elevation, session recording for super-admin sessions, break-glass procedures.

### UX

- **Visual MJML email designer** — drag-and-drop email template designer (replaces the M6 Monaco-based MJML editor).
- **Visual form designer** — drag-and-drop form designer (replaces the M2.1 JSON config).
- **Embedded analytics in portal/partner** — clients/partners see their own KPIs in their respective panels.

### Communication channels

- **Voice IVR** — automated voice menu integrated with telephony.
- **Video support** — face-to-face support sessions for VIP clients.
- **In-app chat with agent** — live chat replacing email-style ticket flow when desired.

### Compliance: regulatory expansion

- **Per-jurisdiction packs** — bundled jurisdiction configurations (compliance rules, document requirements, STR templates, withdrawal limits, leverage caps) per regulator (FCA / ASIC / CySEC / FINMA / MAS / etc.).
- **Automated regulatory reporting** — beyond STR: positions reporting, trade reporting (MiFID II), client classification (retail vs professional), best execution reports.

---

## Approach to scheduling M14+ items

- **Don't pull everything at once**. Each item is a 1-3 epic effort. Schedule based on:
  - Business value (which item unlocks revenue / closes a deal / reduces risk most?)
  - Operational pain (which item, if solved, would most reduce ongoing operations burden?)
  - Regulatory pressure (which item is required to enter a new market?)
- **Re-evaluate quarterly**. The right items for Q1 may not be right for Q4 as the business evolves.
- **Document each as a new milestone file when scheduled**. e.g., the day "CRM-internal sanctions screening" is prioritized, create `milestone-14-internal-sanctions.md` with the full epic breakdown following the template established in M0-M13.

## Risks & considerations

- **Avoid premature optimization**. Many M14+ items look attractive but solve problems the system doesn't have yet. Wait for the pain.
- **The spec is the canonical reference**. When pulling an M14+ item into a milestone, re-read the relevant spec section first; the spec is the source of design truth.
- **Don't accumulate undone M14+ work as "tech debt"**. These are intentional deferrals, not unfinished business. Track them in a backlog separate from defects.
- **Some items have hidden dependencies**. E.g., per-regulator STR automation requires the jurisdiction packs to be in place. Sequence carefully when pulling.
