# Milestone 0 — Foundation

Pre-feature infrastructure. Nothing user-facing yet. Required by everything else.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: None (this is the starting point)
- **Enables**: All subsequent milestones
- **Epics**: 6
- **MVP launch gate?**: Implicit — gates everything

## Spec references

- §1 Tech Stack
- §2 Required Packages
- §3 High-Level Architecture (deployment topology, container roles, observability)
- §4 Multi-Tenancy (Brands + Jurisdictions — basics only; branding/theming defers to M9)
- §5 RBAC + Teams
- §16 REST APIs (foundation only; per-feature API work happens in each subsequent epic)
- §27 Runtime Health (scaffold; full health-page polish in M12)
- §28 Release Engineering (basics: CI pipeline + migration linter)

## Epics

### Epic 0.1 — Project skeleton

**Purpose**: Stand up a working Laravel 11 + Filament v5 application with the admin panel, dev environment, i18n foundation, design system baseline, and AI-development tooling (Laravel Boost + Filament Blueprint). Portal and partner panels are deferred to the milestones where their authenticatable models exist (M1.2 / M4.3).

**Scope**:
- In: Laravel 11 install, Filament v5 with **admin panel only** + full-width layout, Sanctum, Horizon, i18n foundation with `spatie/laravel-translatable`, locale-detection middleware, RTL layout support, `Format` helper for locale-aware money/date/number, `languages` table seeded, `lang/en/*` skeletons, Laravel Boost + Filament Blueprint installed, Filament Shield installed (but no resources to scope yet), Tailwind config + baseline design tokens.
- Out: Portal panel (M1.2 — depends on Client model); partner panel (M4.3 — depends on Partner relationship); any feature resources; brand-aware behavior (M0.5); resource-specific policies (each per its owning epic).

**Deliverables**:
- Laravel 11 install with `composer.json` listing all packages from §2 (including `bezhansalleh/filament-shield`, `spatie/laravel-permission`, `league/iso3166`)
- **Admin panel only** at `/admin` — configured with `->maxContentWidth(MaxWidth::Full)`, dark-mode toggle enabled, login page customizable per brand later
- `docker-compose.yml` for Sail with: `app`, MySQL 8.0+, Redis (separate instances for cache + queue), MinIO, Mailpit, Reverb services
- `dev/mocks/` directory scaffolded with stub services for `mock-mt4`, `mock-psp`, `mock-kyc`
- i18n foundation: `languages` table + seed + `spatie/laravel-translatable` configured + Filament translatable plugin + locale-detection middleware
- Translation files: `lang/en/*.php` + `lang/en.json` skeletons
- **Laravel Boost installed**: `composer require laravel/boost --dev`; run `php artisan boost:install`; select Filament when prompted; verify `AGENTS.md` / `CLAUDE.md` files have a Filament section
- **Filament Blueprint installed** (requires purchased license credentials): per `https://filamentphp.com/docs/5.x/introduction/ai`; re-run `php artisan boost:install` and select Filament Blueprint; verify `AGENTS.md` / `CLAUDE.md` has a Filament Blueprint section
- **Filament Shield installed**: `composer require bezhansalleh/filament-shield`; `php artisan shield:install --fresh --tenant=brand` (configures Shield with per-tenant permissions to align with brand-as-tenant setup in M0.5)
- **Design system baseline**:
  - Tailwind config in place; Filament v5's Tailwind preset used
  - Base CSS variables for color tokens (defaults; per-brand override comes in M9.1)
  - Heroicons available throughout (Filament's default icon set)
  - Custom CSS file scaffolded (`resources/css/app.css`) for any cross-panel overrides
  - Documentation: `docs/conventions/ui-ux.md` describing the standards from the README cross-cutting conventions (full-width, empty states, loading states, error states, accessibility target, mobile breakpoints, color/icon conventions)
- README with developer-onboarding instructions including: how to use Laravel Boost + Filament Blueprint for AI-assisted development workflows

**UI/UX**:
- **Admin panel chrome**: full-width layout (`MaxWidth::Full`), dark-mode toggle, language switcher in top bar (using `languages` table + user locale), tenant switcher placeholder (wired fully in M0.5)
- **Login page**: standard Filament login; brand-aware customization deferred to M9.1
- **404/403/500 pages**: branded skeletons with helpful copy ("This page doesn't exist" + back-link)
- **No resources yet**: dashboard is intentionally empty in M0.1 — just the chrome
- **Dark-mode**: toggle visible; default to system preference

**Dependencies**: None.

**Provides**: The shell for every later epic.

**Decision points**:
- **Filament Shield license / config approach** — Shield itself is free + open-source (MIT); only Filament Blueprint requires a license
- **Tailwind theme baseline** — accept Filament defaults vs customize early. Recommend: accept defaults; M9.1 introduces per-brand theming

**Acceptance criteria**:
- `sail up` brings up the full stack locally
- Admin panel loads at `/admin` (empty layout, full-width)
- Default `/admin` login works with seeded admin user
- Locale switching demonstrates RTL layout works
- Boost + Blueprint installation verified via the AGENTS.md sections
- Shield install verified — `php artisan shield:install` completed without error
- Pest unit + feature test suites run green (only stub tests at this point)

---

### Epic 0.2 — Containerization & deployment scaffold

**Purpose**: Produce the production-ready Docker image + Helm chart + CI/CD pipeline that all subsequent work deploys through.

**Scope**:
- In: Multi-stage Dockerfile, `CONTAINER_ROLE` entrypoint script, queue topology declaration, Helm chart skeleton, basic CI/CD pipeline.
- Out: production deployment (that's a separate human ops task); KEDA autoscaling tuning (lands in M12); blue-green deployment infrastructure (M12).

**Deliverables**:
- Multi-stage `Dockerfile` per §3 — single image used across all PHP container roles
- Entrypoint script branching on `CONTAINER_ROLE` env var (web / webhooks / scheduler / worker-default / worker-notifications / worker-analytics / worker-trading / worker-commissions / worker-marketing / worker-heavy / worker-webhooks)
- Helm chart skeleton in a `deploy/` directory with per-role values
- Queue topology declared in code — every job class declares its target queue via `viaQueue()`
- Horizon configured with per-queue tuning (worker counts, memory limits)
- GitHub Actions / GitLab CI pipeline per §28: lint + Larastan + Pest + security scan (composer audit, npm audit, Trivy) + image build + push to registry + auto-deploy to staging on main merge
- **Migration linter** (custom Pest test per §28) walking `database/migrations/*` rejecting ALTER TABLE operations that would force MySQL's `ALGORITHM=COPY` (full-table-rebuild blocking writes) without explicit `@migration-safety: gh-ost` or `@migration-safety: confirmed-during-maintenance-window` annotation, and rejecting ALTER TABLE statements that omit explicit `ALGORITHM=INPLACE, LOCK=NONE` clauses
- `@migration-safety` annotation convention documented; `gh-ost` deployment pipeline integration stubbed (real wiring whenever first COPY-forcing operation is needed)

**Dependencies**: 0.1 (skeleton must exist to containerize).

**Provides**: Deployment path that all subsequent epics rely on; PR-merge → staging-deploy automation.

**Decision points**:
- **Cloud target** (AWS / GCP / Azure / self-hosted) — affects Helm values, secret management, image registry choice
- **Image registry** (ECR / GCR / Docker Hub / GHCR / self-hosted)
- **CI/CD platform** (GitHub Actions / GitLab CI / CircleCI)
- **Staging environment hostname + DNS**

**Acceptance criteria**:
- `docker build` produces a single image
- Image runs against all `CONTAINER_ROLE` values
- CI pipeline runs end-to-end on push to a feature branch
- Migration linter catches at least one intentionally-bad test migration in CI
- Staging deploy works on merge to main

---

### Epic 0.3 — Observability stack

**Purpose**: Wire Sentry and New Relic from day one so all subsequent code is instrumented automatically.

**Scope**:
- In: Sentry SDK, NR PHP agent, PII scrubbing, Monolog JSON formatter, frontend Sentry, Telescope (dev-only). All per §3.
- Out: alert tuning (that's an ops task); synthetic-check creation (M0.4).

**Deliverables**:
- `sentry/sentry-laravel` installed with `before_send` PII scrubbing hook
- `BrandContext`/subject/queue/container-role scope tagging on Sentry events
- NR PHP agent baked into the production Dockerfile with per-`CONTAINER_ROLE` `NEW_RELIC_APP_NAME` env (`Forex CRM / web`, `Forex CRM / worker-notifications`, etc.)
- `intouch/newrelic` bridge for transaction naming + custom attributes (`brand_id`, `subject_type`, `subject_id`, queue, container_role)
- Shared `PiiAttributeScrubber` class used by both Sentry hook + NR custom attribute filter + log formatter
- Monolog JSON formatter in prod for log parsing
- `@sentry/browser` in `resources/js/app.js` with Vite source-map upload step in CI
- Telescope installed gated to dev/staging only via `register()` env check
- NR Terraform module scaffolded for alert policies (in the deployment repo; alerts themselves wired in M12)

**Dependencies**: 0.1, 0.2.

**Provides**: Observability for every later epic; baseline for incident response.

**Decision points**:
- **Sentry instance** (sentry.io managed / self-hosted)
- **NR account** (existing? create new?)
- **PII fields list** for `PiiAttributeScrubber` — start with the conservative defaults from §3 and expand as needed

**Acceptance criteria**:
- A deliberately-thrown exception in dev shows up in Sentry with correct `brand_id` + container_role tags
- NR APM shows separate apps per container role
- A test with a fake PII field confirms scrubbing happens before send

---

### Epic 0.4 — In-app runtime health

**Purpose**: Wire `spatie/laravel-health` and the in-app monitoring tables so the System Status page works from day one (even if checks are sparse).

**Scope**:
- In: `spatie/laravel-health` installed with role-aware check registration, health endpoints, `container_heartbeats` + `scheduled_task_runs` + `provider_health_snapshots` + `queue_health_snapshots` tables, basic recompute jobs, Filament System Status page scaffolded.
- Out: per-provider health checks (added incrementally as each provider integration lands); synthetic-check creation (M7); full dashboard polish (M12).

**Deliverables**:
- `spatie/laravel-health` installed with role-aware check registration
- `/health/live` + `/health/ready` + `/health/deep` endpoints
- Migrations: `container_heartbeats`, `scheduled_task_runs`, `provider_health_snapshots`, `queue_health_snapshots`
- `RegisterHeartbeatJob` middleware wired (every web request from a container updates its heartbeat)
- `ScheduledTaskWrapper` listening to Laravel's scheduled-task events to write `scheduled_task_runs`
- Provider gateway middleware populating provider snapshots on every external call (used by later epics)
- Background jobs scheduled: `DetectOverdueScheduledTasksJob`, `RecomputeProviderHealthStatesJob`, `RecomputeQueueHealthJob`
- Filament `System Status` admin page scaffolded with empty cards (cards fill in as data sources come online in later milestones)
- **Policy**: `SystemStatusPagePolicy` — `view` permission limited to ops-related roles (super_admin + ops_engineer when seeded later; brand_admin gets view-only); Shield-discovered

**UI/UX**:
- **System Status page** (custom Filament Page, full-width, admin panel only): grid of stat cards organized into sections
  - Section "Containers" — one card per container role with: status indicator (heartbeat-fresh / stale / offline), last-seen timestamp (relative), count of active instances. Empty/loading states for first-load.
  - Section "Scheduled tasks" — list of upcoming + recent runs with status indicators (success / failed / overdue); overdue rows highlighted red
  - Section "Providers" — empty in M0.4 (filled by M2.3 KYC, M3.2 PSP, M3.5 trading sync, M6.1 notifications); placeholder card "No external providers configured yet"
  - Section "Queues" — bar chart per queue showing current depth; threshold lines for warning/critical
  - Page-header action: "Refresh now" (forces immediate recompute) with success notification
  - Auto-refresh: page polls every 30 seconds via Filament's `->poll('30s')`
- **Tables on this page** are inline within the cards; no separate resource pages
- **Color conventions**: green for healthy, amber for warning (degraded / stale), red for critical (failed / offline); icons per Heroicons (`check-circle` / `exclamation-triangle` / `x-circle`)
- **Empty state copy**: each empty section explains what fills the section and which milestone delivers it (helpful during incremental build-up)

**Dependencies**: 0.1, 0.2, 0.3.

**Provides**: Runtime visibility for every later epic; baseline for ops.

**Decision points**: None.

**Acceptance criteria**:
- `/health/live` returns 200 within 100ms
- `/health/deep` runs the registered checks and reports detailed status
- Container heartbeats appear in the table when containers run
- A deliberately-failing check shows up red in the System Status page

---

### Epic 0.5 — Brands + Users + Teams + RBAC (admin panel)

**Purpose**: Establish the multi-tenancy and access-control foundation that every later record belongs to. Wires tenancy on the admin panel only; portal and partner panels gain tenancy when they're created in M1.2 / M4.3.

**Scope**:
- In: Brands as Filament tenants on the admin panel, Users with locale, Teams, Jurisdictions with country mappings, `BelongsToBrand` + `BelongsToTeams` traits, brand-aware job base class, Shield-installed roles + permissions, policies per model, role seeders.
- Out: portal panel tenancy (M1.2); partner panel tenancy (M4.3); branding/theming (M9); brand assets (M9); jurisdictional metadata overrides beyond `is_blocked_for_registration` (filled in incrementally as features land); API middleware (M0.6); Rule Engine attribute providers (registered when Rule Engine lands in M1.5 — stubs only here).

**Deliverables**:
- Migrations:
  - `brands` with `slug` (unique), `name`, `default_locale`, `enabled_locales_json`, `settings_json`, `is_active`, softDeletes
  - `users` with `name`, `email` (unique), `password`, `locale` (default 'en'), `two_factor_enabled` (stub, default false), softDeletes; implements Filament `HasTenants`
  - `brand_user` pivot
  - `teams` with `brand_id`, `name` (unique per brand), `description`, `is_active`, softDeletes
  - `team_user` pivot
  - `jurisdictions` with `brand_id`, `code` (unique per brand), `display_name`, `description`, `metadata_json`, softDeletes
  - `country_jurisdictions` with `brand_id`, `country_code` (2 chars), `jurisdiction_id`, `is_blocked_for_registration`, `notes`; unique on (`brand_id`, `country_code`)
- Models with appropriate traits: `Brand`, `User`, `Team`, `Jurisdiction`, `CountryJurisdiction`
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=BrandResource`; same for User, Team, Jurisdiction; custom permissions added per model:
  - `Brand`: standard verbs + `brand.switch` (tenant switcher access)
  - `User`: standard verbs + `user.impersonate` (admin support tool — disabled by default; toggled per role)
  - `Team`: standard verbs + `team.manage_members`
  - `Jurisdiction`: standard verbs
  - `CountryJurisdiction`: managed via Country Mapping page (no resource policy; permission `country_mapping.manage` on the page itself)
- **Eloquent traits**:
  - `BelongsToBrand` trait + observer (auto-fills `brand_id` on create from the current tenant context, applies a global scope filtering by current tenant)
  - `BelongsToTeams` trait + observer (similar for team-scoped models — used by future epics; included here for shared infrastructure)
  - `TeamAccessScope` global scope hides records owned by Teams the current User isn't in, except for super_admin and brand_admin roles (which bypass)
- `BrandAwareJob` base class (restores brand + locale when running)
- **Filament admin resources** (with Shield-generated policies registered):
  - **Brands**: tenant management
  - **Users**: with relation managers for Brand membership + Team membership
  - **Teams**: tenant-scoped to current Brand
  - **Jurisdictions**: tenant-scoped to current Brand
- **Filament admin page** (custom Page, not a Resource): **Country Mapping** — paginated table of all ~250 ISO 3166-1 alpha-2 countries with inline-editable Jurisdiction + blocked flag + notes
- **Filament admin widget**: Unmapped Countries widget on Brand dashboard (lists countries with no jurisdiction assignment + "go to mapping" action)
- **Role seeder** (`RolesAndPermissionsSeeder`) updated to seed per-brand:
  - `super_admin` (global, cross-brand; gets `*` permission via Shield's super-admin pattern)
  - `brand_admin` (full access within a Brand; assigned all standard resource verbs)
  - `team_manager` (manages Teams + Users within their team scope)
  - `member` (read-only within their team scope)
  - First user created on a freshly-installed app is auto-granted `super_admin`
- Global ISO 3166-1 `countries` seed (use `league/iso3166`)
- `JurisdictionResolver` service with per-request cache
- Stubs registered for Rule Engine attribute providers (`client.jurisdiction.*` and `lead.jurisdiction.*`) — the Rule Engine itself isn't built until M1.5; stub structure only
- Seed: one default brand + one super-admin user; per-brand roles seeded on brand creation via observer

**UI/UX**:
- **Brands resource (admin)**:
  - **Table**: columns `slug`, `name`, `default_locale` (badge), `is_active` (toggle inline), `created_at` (since). Filter: active/all/inactive (default active). Search: `slug`, `name`. Default sort: `name` asc. Per-row actions: edit, soft-delete (with confirmation), force-delete (super_admin only, double-confirmation). Bulk: deactivate/activate. Empty state: "No brands yet — create your first brand to start onboarding clients."
  - **Form**: 2-section layout. Section "Identity": `slug` (live-validated for uniqueness + URL-safety), `name`. Section "Localization": `default_locale` (Select from active languages), `enabled_locales_json` (multi-Select). Section "Settings": `settings_json` (KeyValue widget for flat keys; expanded into per-feature sections in later milestones). Validation: live on slug; on-submit for the rest.
  - **Infolist** (view page): three sections matching form; show created/updated timestamps; show count of associated users / teams / jurisdictions (clickable to filtered lists)
- **Users resource (admin)**:
  - **Table**: columns `name`, `email` (with copy-to-clipboard icon), `locale`, `2FA` (icon: enabled/disabled), associated brands count (badge), associated teams count (badge), `created_at`. Filter: by brand (multi-select), by 2FA state, by role. Search: `name`, `email`. Default sort: `name` asc. Per-row: edit, force-logout-all (with confirmation), soft-delete. Bulk: assign to brand, assign to team.
  - **Form**: Section "Identity": `name`, `email`, `password` (create-only; reset link in edit mode). Section "Preferences": `locale` (Select). Section "Access": Relation managers shown inline as tabs ("Brands", "Teams", "Roles"). Validation: live on email uniqueness; on-submit otherwise.
  - **Infolist**: identity / preferences / access sections; recent activity timeline (deferred until M1.3 activities exist)
- **Teams resource (admin, tenant-scoped)**:
  - **Table**: columns `name`, `description` (truncated), `is_active`, member count (badge), `created_at`. Filter: active/inactive. Search: `name`, `description`. Default sort: `name` asc. Per-row: edit, manage members (opens member-management modal/page), soft-delete.
  - **Form**: 1-section layout (`name`, `description` as textarea, `is_active` toggle).
- **Jurisdictions resource (admin, tenant-scoped)**:
  - **Table**: columns `code` (badge), `display_name`, mapped country count (badge linking to filtered Country Mapping view). Filter: none initially. Search: `code`, `display_name`. Default sort: `code` asc. Per-row: edit, soft-delete.
  - **Form**: 1-section layout (`code` upper-case-forced via `->extraAttributes(['style' => 'text-transform: uppercase'])` + `->dehydrateStateUsing(strtoupper(...))`, `display_name`, `description` as textarea, `metadata_json` as KeyValue widget).
- **Country Mapping page** (custom Filament Page, tenant-scoped):
  - Renders a single full-width table of all ~250 ISO countries from `league/iso3166`
  - Columns: `country_code` (with flag emoji), `country_name`, `jurisdiction` (Select per row — inline-editable via SelectColumn), `is_blocked_for_registration` (ToggleColumn), `notes` (TextInputColumn).
  - Filters: by jurisdiction (multi-select including "Unmapped"), by blocked status.
  - Search: by country name + code.
  - Bulk action: assign to jurisdiction.
  - Default sort: `country_name` asc.
  - Distinct empty state per filter ("All countries are mapped to a jurisdiction" when no Unmapped filter matches).
- **Unmapped Countries widget** (on admin dashboard):
  - Stat card showing count of unmapped countries
  - When count > 0: red/warning border; "Map countries →" link to the page with Unmapped filter pre-applied
  - When count = 0: success state, "All countries mapped"
- **Shield UI**: `/admin/shield/roles` and `/admin/shield/resources` — these are Shield's built-in pages, no custom UI work needed; verify Shield resources display the four seeded roles correctly
- **Tenant switcher**: configured in the admin panel via Filament's native picker; populates Brand options where the current User has `brand_user` membership
- **Empty/Loading/Error states**: every table has explicit empty-state copy; relation managers show "No X attached" with primary action; password-reset action shows clear success message

**Dependencies**: 0.1, 0.2, 0.3, 0.4.

**Provides**: Multi-tenancy + RBAC for every record; jurisdiction resolution for every country-touching attribute. Portal and partner panel tenancy will reuse this infrastructure when they're created in M1.2 / M4.3.

**Decision points**:
- **Initial brand slug + display name + default_locale** for the seeded first brand
- **Seeded jurisdictions** for the first brand (default to "EU", "UK", "RESTRICTED", "APPROVED" as broad categories; fine-tune when actual license is known)
- **Default super-admin email + password reset flow**
- **Whether to enable user-impersonation feature in M0.5** (deferred by default — admin support tool; turn on later if needed)

**Acceptance criteria**:
- A second brand can be created via Filament; tenant switcher works on admin panel
- A user assigned to brand A cannot see brand B's data in the admin panel
- A team scope blocks access to records owned by a team the user isn't on (with super_admin / brand_admin bypass verified)
- Jurisdiction-blocked country (per §4) is rejected at registration endpoint (which doesn't exist yet, but the resolver returns the right answer)
- Shield's role + permission UI loads at `/admin/shield/roles`; the four seeded roles appear; their permission grids are correctly populated
- Country Mapping page renders all 250 countries; inline edits persist; unmapped widget reflects the count

---

### Epic 0.6 — REST API foundation

**Purpose**: Establish the API conventions every subsequent feature epic builds on. After this epic, every feature delivers its endpoints alongside its UI work.

**Scope**:
- In: Three route groups (admin/portal/partner) with auth guards, brand-context middleware, error response standard, rate limiting, OpenAPI generator, versioning headers, request-ID correlation, PII-aware logging, idempotency-key support, webhook receiver group.
- Out: any feature-specific endpoints (they land per feature); SDK packages (M13); public docs site (M13).

**Deliverables**:
- Three route groups scaffolded with appropriate auth guards:
  - `/api/admin/v1/*` — Sanctum personal-access-token
  - `/api/portal/v1/*` — OAuth bearer + 2FA-aware middleware (the 2FA part wires fully in M5)
  - `/api/partner/v1/*` — OAuth bearer + step-up-token middleware (step-up wires in M5)
- `ResolveBrandContext` API middleware (slug-in-path or `X-Brand` header → brand binding)
- Standard error response envelope: `{error: {code, message, details, request_id}}` with stable `code` values registered in a single enum
- Rate-limiting per (subject_kind, endpoint_class) with Redis-backed counters and `X-RateLimit-*` response headers
- OpenAPI generator wired (e.g., `scramble` or similar) — admins run `php artisan openapi:generate` at any time
- CI step publishes current OpenAPI spec as a build artifact on every release
- Versioning headers (`API-Version`, `Deprecation`, `Sunset`) populated automatically when a deprecated route is hit per §28
- Request-ID correlation flowing through Sentry/NR observability per §3 (every request generates or accepts an `X-Request-ID`; logs + Sentry events + NR transactions carry it)
- Request/response logging with PII scrubbing via the `PiiAttributeScrubber` from 0.3
- Idempotency-key support: middleware that reads `Idempotency-Key` header on POST/PUT/PATCH and dedupes via Redis (default 24h window); concurrent duplicate returns the prior response
- Webhook receivers route group at `/webhooks/*` separately mounted; per-provider signature-verification middleware skeletons (specific webhook handlers wire per feature)

**Dependencies**: 0.1, 0.5.

**Provides**: The API surface every subsequent epic plugs endpoints into. **From this epic onward, every feature epic delivers `/api/{admin,portal,partner}/v1/{feature}/*` endpoints documented in OpenAPI.**

**Decision points**:
- **Initial OpenAPI tooling** (`dedoc/scramble`, `vyuldashev/laravel-openapi`, or hand-written specs)
- **Rate-limit defaults** per endpoint class (login/register/api-read/api-write/webhook)
- **Idempotency-key window** (24h default; some flows want longer)

**Acceptance criteria**:
- A request to `/api/admin/v1/health` (built as a tiny test endpoint) succeeds with the right brand context resolved from header
- A request without auth returns the structured 401 error
- A request beyond rate limit returns 429 with correct headers
- Re-sending the same `Idempotency-Key` returns the cached prior response
- `php artisan openapi:generate` produces a valid OpenAPI 3.x JSON file

---

## Cross-milestone decision points

Decisions that should be made/recorded during M0 (most landing in the decision log even if they take effect later):

| Decision | Required by | Default if unspecified |
|---|---|---|
| Cloud provider | 0.2 | AWS |
| Image registry | 0.2 | ECR or GHCR |
| MySQL hosting | 0.2 (config), all later | Aurora MySQL on AWS / Cloud SQL MySQL on GCP |
| Redis hosting | 0.2 (config), all later | ElastiCache |
| Object storage | 0.2 (config) | S3 |
| CI platform | 0.2 | GitHub Actions |
| Initial brand slug | 0.5 | "default" |
| Sentry instance | 0.3 | sentry.io managed |
| Default seeded jurisdictions | 0.5 | EU / UK / Restricted / Approved |
| OpenAPI tooling | 0.6 | Scramble |

## Gate criteria — end of M0

Before starting M1:

- [ ] `sail up` brings up the full local stack (admin panel, MySQL 8.0+, Redis cache, Redis queue, MinIO, Mailpit, Reverb)
- [ ] Admin panel loads at `/admin` with full-width layout (`MaxWidth::Full`)
- [ ] Portal + partner panels are NOT yet present (correctly deferred to M1.2 / M4.3)
- [ ] Production Dockerfile builds without errors; runs against every `CONTAINER_ROLE`
- [ ] CI pipeline runs end-to-end on a feature branch push: lint + static + tests + image build
- [ ] Migration linter catches a deliberately-bad test migration in CI
- [ ] Staging environment deployed via Helm; all containers report healthy
- [ ] `/health/live`, `/health/ready`, `/health/deep` endpoints respond correctly per container role
- [ ] Sentry receives a test exception with full context (brand_id, container_role, request_id)
- [ ] New Relic shows separate APM apps per container role
- [ ] Laravel Boost + Filament Blueprint installed; AGENTS.md / CLAUDE.md sections verified
- [ ] Filament Shield installed; `/admin/shield/roles` + `/admin/shield/resources` pages load
- [ ] Two brands can be created in Filament; tenant switcher works in the admin panel
- [ ] User assigned to brand A cannot see brand B records
- [ ] All 4 seeded roles (super_admin, brand_admin, team_manager, member) appear in Shield UI with correct permission grids
- [ ] Country mapping page renders all 250 ISO countries; can map / mark blocked / save inline
- [ ] Unmapped Countries widget reflects accurate count
- [ ] `/api/admin/v1/health` test endpoint resolves brand context from `X-Brand` header
- [ ] Rate-limit + idempotency-key + error-envelope behaviors work as designed
- [ ] OpenAPI spec generation produces a valid file
- [ ] Every M0 model has a Shield-generated policy; role seeder grants appropriate permissions
- [ ] Decision log populated with M0 decisions

## Risks & considerations

- **Don't over-build M0**: it's tempting to polish observability and add health checks for not-yet-existent providers. Resist — those land per feature. Foundation should be minimal-but-correct, not feature-rich.
- **Migration linter mistakes are silent if not tested**: include a deliberately-bad test migration that the linter must catch, so the linter itself is verified.
- **i18n is hard to retrofit**: getting RTL right + locale-aware Format helpers in M0 prevents painful later refactoring. Don't skip the i18n setup.
- **PII scrubbing has to be in the path of every log/event**: if `PiiAttributeScrubber` runs only sometimes, a single forgotten code path leaks data to Sentry / NR. Add a Pest test that asserts known-PII-fields never appear in the test Sentry/NR transport output.
- **Brand tenancy + team scoping interact subtly**: a record belongs to a brand; access scoping is per-team within a brand. Make sure the global scopes compose correctly. A Pest test fixture with brand-A-team-X-vs-team-Y is worth writing in M0 even though full team-scoped resources don't exist yet.
- **Shield + Filament tenancy interaction**: Shield's per-tenant permissions must be configured correctly. Verify that roles created in Brand A don't leak permissions in Brand B. A Pest test with two brands + duplicated role names is worth writing.
