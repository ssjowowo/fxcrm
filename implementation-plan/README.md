# Forex CRM — Implementation Plan

This directory breaks the canonical specification (`forex-crm-kickoff.md`) into milestone-sized work units optimized for Claude Code execution.

## Source of truth

- **The spec** (`forex-crm-kickoff.md`, ~8000 lines) is the **canonical design**. Every architectural decision, table schema, provider interface, Rule Engine attribute, sensitive operation, and out-of-scope item is defined there.
- **These milestone files** are **execution-oriented breakdowns** of the spec. They organize the work into deliverable chunks, document dependencies, list decision points, and define gates.
- When implementation reveals a refinement to the design, **update the spec in the same PR as the code change**. The milestone files stay relatively stable; the spec is the living document.

## File structure

```
implementation-plan/
├── README.md                              ← this file
├── milestone-0-foundation.md              ← MVP starts here
├── milestone-1-client-capture-core.md
├── milestone-2-onboarding-kyc.md
├── milestone-3-money-trading.md
├── milestone-4-partner-program.md
├── milestone-5-auth-compliance-floor.md
├── milestone-6-notifications-support.md
├── milestone-7-analytics-mvp-launch.md    ← MVP gate / production launch
├── milestone-8-engagement-engines.md      ← Post-MVP
├── milestone-9-branding-multi-psp.md
├── milestone-10-advanced-compliance.md
├── milestone-11-workflow-engine.md
├── milestone-12-operational-maturity.md
├── milestone-13-analytics-marketing-api.md
└── milestone-14-plus-specialization.md
```

## Glossary

| Term | Meaning |
|---|---|
| **Milestone** | A meaningful slice of value (e.g., "MVP can onboard clients", "Partner program live"). Composed of multiple epics. Ends with a gate. |
| **Epic** | A coherent implementation unit. Fits 1–3 focused Claude Code sessions. Produces a reviewable diff with tests, docs, OpenAPI updates. |
| **Gate** | The end-of-milestone verification step. Smoke tests pass; deployed to staging; observable health checks green; manual QA on critical paths complete. |
| **Decision point** | A moment where human input is required before proceeding (provider choice, design call, business priority). Document the decision in `decision-log.md` (template below). |
| **Spec reference** | A section of `forex-crm-kickoff.md` that this epic implements. Always cited as `§N` (e.g., `§13` for Transactions). |
| **Provider abstraction** | The repeated pattern across PSPs, KYC, screening, telephony, support, etc. — an interface + per-brand configurations + one reference implementation + room for more adapters. |

## How to use with Claude Code

### Per epic — the standard workflow

1. **Read context**: Claude Code reads the relevant milestone file + the cited spec sections (`§N`) before starting work.
2. **Branch**: Create a feature branch named after the epic (`feat/epic-X.Y-short-name`).
3. **Implement**: Follow the epic's deliverables list. Migrations + models + Filament resources + API endpoints + jobs + tests + OpenAPI updates.
4. **Test**: Pest unit tests + feature tests + at least one happy-path integration test. The migration linter from §28 must pass.
5. **Update spec** if implementation revealed any refinements.
6. **PR review**: human reviews the diff. Discuss any decision points that emerged.
7. **Merge to main**: CI runs, deploys to staging, smoke tests pass.

### Per milestone — the gate

When all epics in a milestone are merged:
1. Run the milestone's **gate criteria** as a checklist.
2. Manual QA on the critical paths added by this milestone.
3. Update the decision log with anything decided during the milestone.
4. Optionally tag the commit (`v0.X-milestone-N-complete`).
5. Move to next milestone.

### Critical conventions

- **One epic = one PR.** Don't bundle epics; review quality drops, rollback gets harder.
- **Tests are non-negotiable.** Every PR includes tests. "We'll add tests later" is the standard path to a broken codebase.
- **The migration linter is the schema-safety floor.** Don't `--no-verify` past it; if a migration is dangerous, structure it as expand-contract per §28.
- **Decision points pause epics.** Claude Code asks; human decides; document in decision log; resume.
- **Update OpenAPI per epic** that touches API surface. By Milestone 7, the API doc is publication-ready.
- **One brand at a time** in Milestones 0–7. Multi-brand bugs hide during single-brand development.

## Cross-cutting conventions

These conventions apply to every epic. Milestone files reference them rather than restating.

### Panels and authenticatable models

The CRM has three Filament panels, each with its own authenticatable model:

| Panel | Path | Authenticatable | Created in |
|---|---|---|---|
| Admin | `/admin` | `User` (CRM staff) | M0.1 |
| Portal | `/portal/{brand}` | `Client` | M1.2 (when Client model exists) |
| Partner | `/partner/{brand}` | `Client` (partner panel additionally requires an associated `Partner` record — middleware check) | M4.3 (when Partner model exists) |

Portal and partner panels share `Client` as the authenticatable. The partner panel adds a middleware (`EnsureClientIsPartner` or equivalent) that 403s any authenticated `Client` who doesn't have an associated `Partner` row. This avoids dual identities and keeps the auth surface minimal. A Client logs in once and the partner panel becomes accessible only if their Partner relationship exists and is active.

### Permissions: Filament Shield

The CRM uses **`bezhansalleh/filament-shield`** for permission management on the admin panel. Shield generates policies following its conventions (`viewAny`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete`, `deleteAny`, `forceDeleteAny`, `restoreAny`, `replicate`, `reorder`), provides an in-app UI for managing roles + permissions, and integrates with `spatie/laravel-permission` underneath.

**Discipline rules:**

- Every time a new model is created in an epic, the corresponding **policy** is created at the same time using `php artisan shield:generate --resource={ResourceClass}`. No model ships without a policy.
- Every time new permissions are added (custom permissions beyond the standard verbs), the **role seeder** is updated in the same PR. The seeder assigns appropriate permissions to seeded roles (super_admin, brand_admin, team_manager, member, plus role-specific seeds added in later milestones — compliance_officer, mlro, support_agent, etc.).
- Custom permissions follow Shield naming: lowercase `{resource}.{action}` or `{resource}_{action}` per Shield's discover-pattern. Example: `commission_record.approve_high_value`.
- Shield's frontend admin UI is the source of truth for role/permission management — no hand-built Filament resources for roles or permissions.
- Shield install command: `php artisan shield:install --fresh --tenant=brand` (Shield supports per-tenant roles which we use).

### UI/UX baseline

Every epic specifies its UI/UX in a dedicated section. The default style relies on stock Filament v5 components — don't custom-build forms, tables, infolists, actions, or pages when stock primitives compose to the same outcome. Custom components only when the spec demands behavior Filament doesn't provide out of the box.

**Per-epic UI/UX subsections describe:**

- **Tables** — resource list columns (with their format and source), filters available (with defaults), search columns, sortable columns, default sort, per-row actions, bulk actions, pagination size, empty-state copy, loading skeleton placement
- **Forms** — section grouping, layout (1-column vs 2-column vs custom grid), reactive field behavior (`->live()` triggers, `->afterStateUpdated` logic), validation timing (live for fast-feedback fields, on-submit for the rest), conditional field visibility, special widgets (file upload via `SpatieMediaLibraryFileUpload`, rich text via `RichEditor`, repeaters, etc.)
- **Infolists** — for read-only detail/view pages, section grouping, key/value displays, embedded child relations (relation managers), copy-to-clipboard fields where useful
- **Actions** — page-header (top-right actions on list/detail), per-row (within table rows), bulk (multi-select), action types (Modal-based / wizard / redirect-to-page); confirmations on destructive actions; step-up requirements per §22; success/error notifications

**Standards across all panels:**

- **Full-width panels**: every panel is configured with `->maxContentWidth(MaxWidth::Full)`. Denser data display, especially for tables.
- **Empty states matter**: every table has explicit empty-state copy + a primary action where appropriate ("No clients yet — capture your first lead"). No "No records found." defaults.
- **Loading states**: skeleton loaders on slow widgets; optimistic UI on simple state changes; spinners on destructive actions in flight.
- **Error states**: structured error messages with what-happened + what-to-do; no raw stack traces in production.
- **Accessibility**: WCAG 2.1 AA target; ARIA labels on icon-only buttons; keyboard navigation for tables/modals/wizards; sufficient color contrast in light + dark mode.
- **Mobile responsiveness**: tables collapse to card view at <768px; forms reflow single-column; modals become full-screen on small viewports. Filament v5 handles most of this; verify per-epic.
- **Help cues**: `->helperText()` on non-obvious form fields; tooltip on table-column headers when meaning is non-obvious; section descriptions for grouped fields.
- **Consistency**: Filament's `->icon()` and `->color()` choices follow conventions — `success` for positive states, `warning` for caution, `danger` for destructive, `info` for neutral metadata, `gray` for inactive. Same icon for same concept across resources (e.g., always `heroicon-o-trash` for delete, `heroicon-o-pencil-square` for edit).

### Models, policies, seeders — discipline rules

- **One model = one migration + one model class + one policy + one factory + tests** in the same PR
- **Soft-delete by default** unless the model is intentionally append-only (e.g., audit logs, screening matches, commission records — these are listed explicitly per epic)
- **Policies via Shield** (`php artisan shield:generate --resource={ResourceClass}`); update role seeder in the same PR
- **Tenancy traits** (`BelongsToBrand`, `BelongsToTeams` where applicable) applied at model creation
- **Factory** with realistic data via Faker; used by all tests touching the model

## MVP vs Post-MVP

### MVP (Milestones 0–7)
Single brand, partner program included, jurisdiction-agnostic compliance floor, one trading platform (chosen by M7), one PSP, one KYC provider, one support provider, email + SMS notifications, basic analytics.

**MVP Goal**: a regulated forex broker can onboard real clients, accept deposits, route trades through a real platform, pay partners, satisfy GDPR + AML floor, withdraw funds. Production-ready single-brand deployment.

### Post-MVP (Milestones 8+)
Growth and maturity features: bonuses, marketing automation, more channels, duplicates, branding polish, advanced compliance, workflow engine, operational maturity, advanced analytics, full API completion, multi-brand polish, regulatory reporting.

## Milestone summary

| # | Name | Phase | Epics | Primary Gate |
|---|---|---|---|---|
| 0 | Foundation | MVP | 6 | All three panels load; health endpoints green; API foundation accepts auth |
| 1 | Client Capture Core | MVP | 5 | Lead → Client conversion works; Rule Engine in use |
| 2 | Onboarding + Documents + KYC | MVP | 3 | Client completes onboarding via portal; KYC provider returns verdict |
| 3 | Money + Trading Foundation | MVP | 5 | Deposit/withdraw via portal; trading account opened; MockTradingPlatform serves trades |
| 4 | Partner Program | MVP | 3 | Partner applies, gets approved, refers client, commission accrues to IB wallet, withdraws |
| 5 | Auth + Compliance Floor | MVP | 3 | 2FA enforced; jurisdiction-agnostic AML floor operational; STR draftable |
| 6 | Notifications + Support | MVP | 3 | Email + SMS sent on every meaningful event; support tickets sync with external provider |
| 7 | Analytics + MVP Launch | MVP | 3 | Real trading platform integrated; pre-prod polish done; **production launch** |
| 8 | Engagement Engines | Post-MVP | 4 | Bonuses + Marketing + Duplicates + WhatsApp/Telegram live |
| 9 | Branding + Multi-PSP + Verification | Post-MVP | 3 | Brand themes operational; additional PSPs reduce deposit failures |
| 10 | Advanced Compliance | Post-MVP | 3 | Transaction monitoring + risk scoring + STR with jurisdiction templates |
| 11 | Workflow Engine | Post-MVP | 3 | Admin can design + activate cross-domain workflows |
| 12 | Operational Maturity | Post-MVP | 3 | Feature flags + native support + real telephony |
| 13 | Analytics + Marketing + API Completion | Post-MVP | 3 | Funnels + segments + advanced campaigns + public SDK + API docs site |
| 14+ | Specialization & Scale | Post-MVP | varies | Designed-for-later items pulled in as needed |

**Total MVP**: 7 milestones, 28 epics. Each epic ≈ 1–3 focused Claude Code sessions plus review.

## Dependency graph (MVP)

```
M0 Foundation
  ↓
M1 Client Capture Core
  ↓
M2 Onboarding + KYC
  ↓
M3 Money + Trading (incl. Internal Wallet platform + MockTradingPlatform)
  ↓
M4 Partner Program (consumes Internal Wallet platform from M3)
  ↓
M5 Auth + Compliance Floor (touches all prior; sensitive ops applied retroactively)
  ↓
M6 Notifications + Support
  ↓
M7 Analytics + MVP Launch (incl. real trading platform integration)
  ↓
[PRODUCTION LAUNCH]
```

Within a milestone, epic dependencies are listed per epic. Some epics within the same milestone can be parallelized if you have multiple Claude Code sessions in flight, but **review bandwidth caps throughput** — one epic at a time is usually the right pace.

## Decision log

Create `decision-log.md` (template below) and update it as decisions are made. Every decision point in a milestone file ends up captured here.

### Decision log template

```markdown
# Decision Log

## Format

Each decision recorded as:

### YYYY-MM-DD — Decision title

**Milestone**: M.N
**Epic**: X.Y
**Context**: Why this decision was needed
**Options considered**:
- Option A: ...
- Option B: ...
**Decision**: chose Option X
**Rationale**: ...
**Reversibility**: easy / medium / hard
**Owner**: who made the call
```

### Foundational decisions to capture early

These will land in M0 or M1. Recommend recording them in the decision log upfront so the implementation Claude Code can refer back:

1. Cloud provider (AWS / GCP / Azure / self-hosted)
2. Object storage backend
3. MySQL hosting (Aurora MySQL / RDS MySQL / Cloud SQL / self-hosted Percona)
4. Address validation provider (Google Maps / Loqate / Smartystreets / None at start)
5. KYC provider for v1 (Sumsub vs Onfido)
6. PSP for v1 (Stripe / regional / multi)
7. Email provider (SendGrid / SES / Mailgun / Postmark)
8. SMS provider (Twilio / Vonage / MessageBird)
9. Support provider for v1 (Zendesk vs Freshdesk)
10. Trading platform for production (deferred until M7.3)
11. Initial commission plan template for partners (M4)

## Spec-section to milestone mapping

For quick lookup — which spec sections does each milestone touch?

| Spec section | MVP milestone(s) | Notes |
|---|---|---|
| §1 Tech Stack | M0 | Foundation |
| §2 Required Packages | M0 | Installed during M0; specific packages added as features land |
| §3 Architecture | M0 | Container topology + observability scaffolded |
| §4 Multi-Tenancy + Jurisdictions + Branding | M0 (basics), M9 (theming polish) | Full theming defers |
| §5 RBAC + Teams | M0 | |
| §6 Leads + Attribution + Addresses | M1 | |
| §7 Activities | M1 | |
| §8 Custom Fields | M1 | |
| §9 Onboarding | M2 | |
| §10 Forms | M2 | |
| §11 Rule Engine | M1 | Consumed by ~all later milestones |
| §12 Documents + KYC | M2 | |
| §13 Transactions + PSP + auto-approval | M3 | |
| §14 Currencies | M3 | |
| §15 Trading Platforms (incl. Internal Wallet) | M3 (abstraction + mock), M7 (real provider) | |
| §16 REST APIs | M0 (foundation), per-epic API work, M13 (completion) | |
| §17 Analytics | M7 (capture + basic dashboards), M13 (funnels + segments + destinations) | |
| §18 Notifications | M6 (email + SMS), M8 (WhatsApp + Telegram) | |
| §19 Partners | **M4 (MVP scope per your direction)** | |
| §20 Bonuses | M8 | |
| §21 Closure / Dormancy / GDPR | M5 | |
| §22 Auth + 2FA | M5 | |
| §23 Duplicate Detection | M8 | |
| §24 Compliance + Risk Monitoring | M5 (floor), M10 (advanced) | |
| §25 Marketing Campaigns | M8 | |
| §26 Customer Support | M6 (external), M12 (native) | |
| §27 Runtime Health | M0 (scaffold), M12 (full) | |
| §28 Release Engineering | M0 (basics), M12 (full) | |
| §29 Workflow Engine | M11 | |
| §30 Cross-Cutting | continuous | Applied throughout |

## Operating notes

### When the spec and a milestone file conflict
The **spec wins**. The milestone files are work organization, not design. If an epic looks like it should do X but the spec says Y, do Y. If you genuinely think the spec is wrong, raise the question; update the spec; then implement.

### When implementation reveals a spec gap
Update the spec in the same PR. The spec is the canonical reference; outdated specs accumulate technical debt.

### When a milestone's scope is too big for one cycle
Split an epic into 2 epics with sequential IDs (e.g., `4.2a` and `4.2b`). Don't compress scope at the cost of correctness.

### When you want to reorder milestones
Possible but think carefully — the dependency graph is real. M4 (Partner Program) depending on M3's Internal Wallet platform isn't optional. M7 needs the trading platform integrated. Reordering inside MVP is risky; reordering Post-MVP is fine.
