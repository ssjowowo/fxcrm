# Laravel + Filament Forex Broker CRM & Client Portal — Project Kickoff Prompt

## Role & Mission

You are a senior Laravel architect. Bootstrap a production-grade **Forex Broker CRM + Client Portal + Partners Portal** as a Laravel 11 monolith using Filament v5, structured as three independent panels sharing a domain core, with full REST API coverage for all three audiences. Build it modular, extensible, and multi-tenant from day one — every feature below must respect brand scoping, role/permission gates, and team-based record access.

Treat this brief as a contract: do not omit modules, do not collapse abstractions, and do not hardcode integrations that are specified as pluggable.

---

## 1. Tech Stack (fixed)

- **Laravel** 11.x (latest stable)
- **PHP** 8.3+
- **Filament** v5.x — three panels: `admin` (CRM/back-office), `portal` (clients), `partner` (IB/affiliates — see §19)
- **MySQL 8.0+** — use JSON columns for custom fields & config blobs; generated columns + secondary indexes on hot JSON paths as needed
- **Redis** — cache, queues, locks
- **Laravel Horizon** for queues
- **Laravel Sanctum** for API auth (separate token abilities per audience)
- **Pest** for tests, **Larastan** level 8, **Pint** for formatting
- **Vite** + Tailwind (Filament defaults)

## 2. Required Packages

> **Filament v5 compatibility:** Verify each Filament plugin below has a v5-compatible release before installing. If a plugin is still on v3/v4 only, either (a) pick an equivalent that supports v5, (b) fork and upgrade it, or (c) build the feature natively. Document the choice in `docs/decisions/`.

- `spatie/laravel-permission` — roles & permissions (backing store for Shield)
- `bezhansalleh/filament-shield` — Filament UI for permissions (confirm v5 support)
- `spatie/laravel-activitylog` — audit log on all models
- `spatie/laravel-medialibrary` — file uploads (KYC docs, attachments)
- `spatie/laravel-model-states` — state machines (lead status, submission approval, transaction states)
- `spatie/laravel-query-builder` — REST API filtering/sorting
- `spatie/laravel-translatable` — JSON-backed translatable model attributes (paired with Filament's locale-tab plugin)
- `filament/spatie-laravel-media-library-plugin`, `filament/spatie-laravel-tags-plugin`, `filament/spatie-laravel-translatable-plugin` (v5 variants)
- A Kanban plugin for Filament v5 (e.g. `relaticle/flowforge` or equivalent) — wire into the Tasks resource
- `laravel/scout` + Meilisearch (optional but recommended for lead/client search)
- `league/iso3166`, `league/iso4217` for country/currency reference data
- `sentry/sentry-laravel` — error tracking, performance monitoring, release tracking (see §3 Observability)
- `spatie/laravel-health` — health check framework with pluggable checks (DB, Redis, queue, scheduled tasks, used disk space, S3, custom); HTTP endpoint built in (see §27 Runtime Health)
- `sabberworm/php-css-parser` — robust CSS parser used to validate admin-uploaded custom CSS in §4 Branding (security scrubbing, parse-error detection)
- `intouch/newrelic` (or current maintained successor) — New Relic PHP agent bridge for Laravel transaction naming and custom attributes; the actual NR PHP agent is installed into the base Docker image rather than via composer (see §3 Observability)
- `@sentry/browser`, `@sentry/cli` (npm) — frontend error tracking + source-map upload step in CI

If a listed plugin is unsuitable or unavailable for v5, choose an equivalent and document why in `docs/decisions/`.

---

## 3. High-Level Architecture

### Three Filament panels

1. **Admin Panel** (`/admin`) — CRM/back-office users. Full multi-brand visibility (filtered by user's allowed brands). Uses Shield for permissions.
2. **Client Portal** (`/portal`) — End clients. Sees only their own data, scoped to the brand they registered under.
3. **Partners Panel** (`/partner`) — Clients who've been approved as partners (IB / affiliate). Same authentication as the Client Portal (one login), but access is gated on `Partner::status === 'approved'`. See §19 for the partners program.

All three panels share the same `App\Models\*` core but use **separate Filament resources, pages, and configuration**. Admin users live in `users` table; clients live in `clients` table (do not merge). Partners are a 1:1 extension of clients via a `partners` table.

### Three API surfaces

- `routes/api/admin.php` — Sanctum + admin abilities, mirrors CRM permissions
- `routes/api/portal.php` — Sanctum + portal abilities, scoped to authenticated client
- `routes/api/partner.php` — Sanctum + partner abilities, scoped to clients with an approved partner record

API controllers should be thin; reuse domain Actions/Services. Use API Resources for serialization. Document with OpenAPI (generate via `scramble` or `l5-swagger`).

### Domain layer

Organize by bounded context, not by Laravel folder type:

```
app/
  Domain/
    Leads/
    Clients/
    Activities/
    Telephony/         # call providers + click-to-call (§7)
    Documents/         # documents, requirements, expiry (§12)
    Kyc/               # KYC provider abstraction + verification engine (§12)
    Forms/
    Onboarding/
    Transactions/
    Payments/          # PSP abstraction (§13)
    Trading/           # Trading platform abstraction + symbols + groups + trades (§15)
    Wallets/           # Internal wallet platform — cashback + IB wallets (§15, §19, §20)
    Partners/          # IB/affiliate program (§19)
    Bonuses/           # Bonus campaigns + grants + wagering + cashback (§20)
    Notifications/     # Channel abstraction + templates + triggers (§18)
    Analytics/         # Events + segments + funnels + identity resolution (§17)
    Marketing/         # Campaigns + sequences + A/B + conversion attribution (§25)
    Currency/
    CustomFields/
    Brands/
    Teams/
    Jurisdictions/     # Per-brand jurisdiction tagging + country mapping (§4)
    Access/            # Rule Engine (§11)
    Auth/              # Authentication factors + 2FA + step-up (§22)
    Lifecycle/         # Closure + dormancy + escheatment (§21)
    Privacy/           # GDPR DSAR + erasure + consent + retention + breach (§21)
    DuplicateDetection/  # Rules + scoring + candidates + merges (§23)
    Compliance/        # Risk scoring + screening + monitoring + cases + STR/SAR (§24)
    Workflows/         # General-purpose workflow engine + step handlers + designer (§29)
    Support/           # Customer support tickets (external Zendesk/Freshdesk or native) (§26)
  Filament/
    Admin/Resources/...
    Portal/Resources/...
    Partner/Resources/...
  Http/
    Api/Admin/...
    Api/Portal/...
    Api/Partner/...
  Support/
```

Each domain owns its models, Actions (single-purpose invokable classes), Events, Policies, and Filament resources. No cross-domain reaching into Eloquent relationships from controllers — go through Actions.

### Deployment topology — containers

The system is containerized. The container roster is designed around two principles:

1. **Stateless application containers** separate from stateful infrastructure (DB, cache, object storage)
2. **Isolation by workload profile** — heavy or bursty job classes get dedicated worker fleets so a notification storm or a slow MT4 server can't degrade interactive UX

All PHP/Laravel containers build from the **same multi-stage Dockerfile**; behavior varies via the entrypoint command + `CONTAINER_ROLE` env var. One image, many roles — keeps deployment simple and prevents configuration drift between web servers and workers.

#### Application tier (HTTP-facing)

1. **`app-web`** — Public HTTP traffic. Nginx + PHP-FPM serving Filament admin panel, client portal, partner panel, and the three API surfaces (`/api/admin/*`, `/api/portal/*`, `/api/partner/*`). Stateless, horizontally scalable. Replica baseline 2 for redundancy.

2. **`app-webhooks`** — Isolated webhook receiver for inbound provider callbacks: PSP transaction events, KYC verification results, telephony events (call recordings, DTMF), notification delivery receipts (opens, clicks, bounces). Same image as `app-web`, different nginx routing rules + ingress allowlist. Isolation matters because webhook traffic spikes (PSP outages causing mass retry storms, marketing campaign launches causing open-tracking pixel hits in the thousands) shouldn't degrade interactive UX. Replica baseline 2.

3. **`app-scheduler`** — Singleton container running `php artisan schedule:work`. Dispatches scheduled jobs to queues; does no work itself (so the worker fleets handle the actual load). Must be single-instance — running multiple would dispatch duplicates. Deployment strategy: `replicas: 1` with `Recreate` rollout (not `RollingUpdate`).

#### Worker tier (queue consumers, isolated by workload profile)

4. **`worker-default`** — General-purpose Laravel queue worker for ordinary jobs (form submissions, profile updates, mid-volume notifications, audit log writes, custom field reindexes). Queues: `default`, `high`. Replica baseline 3.

5. **`worker-notifications`** — Outbound notification dispatch via §18 channel providers (email/SMS/WhatsApp/Telegram/push/in-app). IO-bound (waiting on external provider APIs) so higher concurrency per worker (`--processes=20` per replica vs the default 8 elsewhere). Queues: `notifications-email`, `notifications-sms`, `notifications-whatsapp`, `notifications-telegram`, `notifications-push`, `notifications-inapp`. Replica baseline 3; auto-scales aggressively on queue depth.

6. **`worker-analytics`** — Analytics event ingestion (§17): writes to partitioned `analytics_events`, runs identity resolution against the alias table, batches segment-membership recomputation. Write-heavy on DB; batched inserts keep DB pressure manageable. Queues: `analytics-ingest`, `analytics-segment-refresh`. Replica baseline 2; scales with event volume.

7. **`worker-trading`** — Trading platform sync (§15): MT4/MT5/dxTrade/cTrader trade sync, group/symbol catalog refresh, balance reconciliation. Network-heavy; can block for seconds waiting on platform APIs. Isolated because a slow MT4 dealer server shouldn't back up commission calculation or notification dispatch. Queues: `trading-sync-mt4`, `trading-sync-mt5`, `trading-sync-dxtrade`, `trading-sync-ctrader`, `trading-balance-recon`. Replica baseline: per-platform workers tuned to each connector's throughput characteristics.

8. **`worker-commissions`** — Partner commission cascades (§19): full cascade computation on trade-close/transaction-complete events, state transitions (pending → approved → paid), IB wallet credit/conversion operations, clawback processing. CPU + DB heavy (complex cascade logic + many writes per source event). Isolated because a commission backlog after a busy trading day shouldn't slow login flows. Queues: `commissions-calculate`, `commissions-approve`, `commissions-clawback`. Replica baseline 2.

9. **`worker-marketing`** — Marketing campaign engine (§25): the every-tick `MarketingCampaignEngineJob` pickup-and-process loop, plus enrollment processing and step dispatch (which itself queues work to `worker-notifications`). Bursty by nature — a campaign launch enrolls tens of thousands of subjects within one tick. Isolated because campaign launches shouldn't starve transactional notification work. Queues: `marketing-engine`, `marketing-enroll`, `marketing-dispatch`. Replica baseline 2; scales aggressively.

10. **`worker-heavy`** — Long-running / memory-intensive jobs. Higher memory ceiling, longer job timeouts (15 min default vs 60s elsewhere). Queues:
    - `heavy-dsar` — DSAR archive generation per §21 (compiling profile + KYC docs + transactions + trades + analytics into ZIP; can be hundreds of MB for active long-tenured clients)
    - `heavy-erasure` — GDPR erasure jobs per §21 (multi-table PII scrub + document force-delete + analytics PII nulling)
    - `heavy-retention` — `RetentionPolicyEnforcementJob` per §21 (nightly scan of all categories)
    - `heavy-dedup-rebuild` — `RebuildClientDuplicateIndexJob` bulk rebuilds when rules change per §23
    - `heavy-reports` — large admin reports, partner commission summaries across long periods
    - `heavy-dormancy` — `DormancyDetectionJob` per §21 (nightly per-client activity-signal evaluation)
    
    Replica baseline 1; scale up only during scheduled maintenance windows or when queue depth spikes.

11. **`worker-webhooks`** — Heavy processing of received webhooks after `app-webhooks` ACKs the HTTP request. Transaction settlement, KYC verification result processing, telephony recording downloads + S3 uploads. Isolated because webhook bursts during provider incidents shouldn't compete with regular work. Queues: `webhooks-psp`, `webhooks-kyc`, `webhooks-telephony`, `webhooks-notification-receipt`. Replica baseline 2.

12. **`worker-workflows`** — Workflow engine processing per §29. `WorkflowEngineJob` ticks every 1 minute, step handler dispatching, human-task SLA monitoring, approval-event listening for resume. Isolated because workflows are multi-tenant + bursty (campaign-launched workflows can enqueue hundreds of executions at once) and slow internal-action handlers shouldn't degrade other operational queues. Queues: `workflow-engine-tick`, `workflow-step-dispatch`, `workflow-human-task-monitor`, `workflow-approval-resume`. Replica baseline 2; scales on queue depth.

#### Real-time tier

13. **`reverb`** — Laravel Reverb (WebSocket server) for Filament real-time features (live dashboard updates, notification toasts, transaction-queue real-time refresh). Persistent connections; stateful (connection-bound). Use sticky sessions at the load balancer. Replica baseline 2.

#### Stateful infrastructure (upstream images, persistent storage)

These are not "our" containers — they're managed services in production, local containers in dev:

13. **MySQL 8.0+** — Primary database. Managed service in prod (RDS MySQL / Aurora MySQL / Cloud SQL for MySQL). Read replicas optional for heavy reporting. Aurora MySQL recommended on AWS for performance + failover; Percona Server recommended for self-hosted operators.
14. **Redis (cache)** — Application cache + sessions. Managed in prod (ElastiCache / MemoryStore) or self-hosted with persistence + sentinel.
15. **Redis (queue)** — Queue backend, **separate Redis instance from cache** so cache eviction never drops queued jobs.
16. **S3-compatible object storage** — Documents, DSAR archives, KYC files, exports, marketing assets. Managed cloud storage (S3 / GCS / R2) in prod; MinIO in dev.
17. **Search index (optional)** — Meilisearch or Typesense if full-text search across clients/transactions is needed at scale. Skip in v1 unless data volume justifies; MySQL's `FULLTEXT` indexes and well-indexed `LIKE` queries handle small-to-mid scale.
18. **Reverse proxy / TLS termination** — Traefik or nginx ingress for TLS termination, request routing to `app-web` vs `app-webhooks` based on path/host, and cert provisioning (cert-manager + Let's Encrypt).

#### Why these isolation boundaries

The pattern is: **identify queues whose backlog hurts UX vs queues whose backlog is operationally tolerable, and put them in different worker pools so the operationally-tolerable queues can't starve the UX-critical ones.**

- A 30-second commission calculation backlog is fine (commissions are eventually-consistent by design)
- A 30-second notification dispatch backlog during a critical-alert send is **not** fine
- A 5-minute DSAR archive generation is fine (GDPR allows 1-month response window)
- A 5-minute trade sync stall affecting MT4 group lookups during account opening **blocks** real-money operations
- A bursty marketing campaign launch (50k sends queued in 30 seconds) doing FIFO with regular notifications would push 30k transactional emails behind 20k marketing emails — by isolating the queues, the marketing burst stays in its own pool

Each fleet has its own scaling policy so the cluster can flex per workload independently.

#### Scaling per fleet (production)

| Fleet | Scaling trigger | Baseline | Burst ceiling |
|---|---|---|---|
| `app-web` | HPA on CPU + request rate | 2 | 10+ |
| `app-webhooks` | HPA on request rate | 2 | 6+ |
| `app-scheduler` | none (singleton) | 1 | 1 |
| `worker-default` | KEDA on queue depth | 3 | 10 |
| `worker-notifications` | KEDA on queue depth (per channel queue) | 3 | 20+ |
| `worker-analytics` | KEDA on `analytics-ingest` depth | 2 | 10 |
| `worker-trading` | KEDA on per-platform queue depth | 2 | 6 per platform |
| `worker-commissions` | KEDA on queue depth | 2 | 6 |
| `worker-marketing` | KEDA on queue depth (aggressive) | 2 | 10+ |
| `worker-heavy` | manual / scheduled scale-up | 1 | 3 |
| `worker-webhooks` | KEDA on queue depth | 2 | 6 |
| `worker-workflows` | KEDA on queue depth | 2 | 8 |
| `reverb` | HPA on connection count | 2 | 4+ |

KEDA (or equivalent queue-aware autoscaler) reads Redis list lengths to drive worker replica counts. CPU-based autoscaling doesn't work well for queue workers since they're mostly waiting; queue depth is the right signal.

### Image build strategy

Multi-stage Dockerfile producing one image used across all PHP containers:

1. **Stage 1 — composer**: `composer install --no-dev --optimize-autoloader` for prod; `composer install` in dev includes dev dependencies (Telescope, Pest, faker, etc.)
2. **Stage 2 — node**: `npm ci && npm run build` for Vite asset compilation
3. **Stage 3 — runtime**: PHP-FPM base image (Alpine for size, or Debian-slim for broader compatibility), copy artifacts from stages 1 and 2, install only the PHP extensions needed (`pdo_pgsql`, `redis`, `bcmath`, `intl`, `zip`, `gd` for QR codes, `sodium`), set OPcache settings appropriate for prod (preload enabled, validate_timestamps=0)

The entrypoint script (`docker-entrypoint.sh`) reads `CONTAINER_ROLE`:
```
case "$CONTAINER_ROLE" in
  web)              exec /usr/sbin/php-fpm + start nginx ;;
  webhooks)         exec /usr/sbin/php-fpm + start nginx with webhook routes ;;
  scheduler)        exec php artisan schedule:work ;;
  worker-default)   exec php artisan queue:work --queue=high,default ;;
  worker-notif)     exec php artisan queue:work --queue=notifications-email,notifications-sms,... ;;
  ... (one case per role)
esac
```

Image registry: ECR / GCR / Harbor / GitLab Container Registry. CI builds on every merge to main, tags by commit SHA + semver, pushes; CD deploys via ArgoCD / Flux / Helm chart.

### Resource sizing guidance (per-replica baseline)

Production sizing per replica, Kubernetes-style requests/limits:

| Container | CPU req / limit | Mem req / limit |
|---|---|---|
| `app-web` | 200m / 1000m | 256Mi / 1Gi |
| `app-webhooks` | 200m / 1000m | 256Mi / 1Gi |
| `app-scheduler` | 100m / 500m | 256Mi / 512Mi |
| `worker-default` | 200m / 1000m | 256Mi / 1Gi |
| `worker-notifications` | 300m / 2000m | 384Mi / 1Gi |
| `worker-analytics` | 500m / 2000m | 512Mi / 2Gi |
| `worker-trading` | 300m / 1500m | 384Mi / 1Gi |
| `worker-commissions` | 500m / 2000m | 512Mi / 2Gi |
| `worker-marketing` | 400m / 2000m | 512Mi / 2Gi |
| `worker-heavy` | 1000m / 4000m | 1Gi / 4Gi |
| `worker-webhooks` | 200m / 1000m | 256Mi / 1Gi |
| `worker-workflows` | 300m / 2000m | 384Mi / 2Gi |
| `reverb` | 200m / 1000m | 256Mi / 1Gi |

These are starting points; real sizing comes from load-testing per brand's workload. Heavy fleets (`worker-heavy`, `worker-commissions`, `worker-marketing`) get higher ceilings because their jobs are spike-prone.

### Local development (Sail) vs production

Dev collapses the container roster aggressively. When you're the only "user" hitting the system and traffic is from your browser, separation-of-concerns matters less than fast iteration and visibility into all moving parts from one terminal.

#### Sail composition

The dev `docker-compose.yml` (extending Laravel Sail) runs:

- **`app`** — Single container running HTTP + queue workers (via supervisord) + the scheduler. One supervisord process group per queue type, scaled to 1 each so you can see all logs in one place. Hot-reload via Vite HMR mounted from host.
- **`mysql`** — Same MySQL 8.0+ image as prod, smaller resources, volume-mounted for persistence across restarts
- **`redis`** — Single Redis instance for both cache and queues (prod separates; dev shares since contention isn't a real-dev concern)
- **`minio`** — S3-compatible local storage with pre-created buckets matching prod bucket names; Console UI at `:9001`
- **`mailpit`** — Catches all outbound email (no actual sending); UI at `:8025` for inspecting what the system tried to send
- **`reverb`** — Separate from `app` because hot-reload feedback during real-time feature dev is useful
- **`meilisearch`** (optional) — Only included when working on search features

Optional dev-only services (toggled via Sail profiles):

- **`mock-mt4`** — A stub MT4 server for local testing of trading flows without a real MetaTrader manager. Documented setup per `dev/mocks/mt4/`. Same pattern for `mock-dxtrade`, `mock-ctrader`.
- **`mock-psp`** — Stub PSP HTTP server that auto-completes deposits / withdrawals on demand; used for end-to-end testing without touching real PSP sandboxes.
- **`mock-kyc`** — Stub Sumsub/Onfido server that returns pre-configured verification outcomes.
- **`mailpit-ui` / `phpmyadmin`** — Browser-based admin uis; some teams prefer host-based tools (DBeaver, TablePlus, MySQL Workbench) via port-forward.

#### What's different in each environment

| Concern | Dev (Sail) | Production |
|---|---|---|
| Container count | 4–7 services (1 app + MySQL + Redis + MinIO + Mailpit + Reverb + optional mocks) | ~15+ services |
| Queue workers | One supervisord process per queue type inside `app` | Dedicated container fleet, 11 isolated pools |
| Scheduler | Inside `app` container (`schedule:work` via supervisord) | Dedicated `app-scheduler` singleton |
| Reverse proxy | None (direct port mapping) or Sail's Caddy with `*.test` domains | Traefik / nginx with TLS via cert-manager + Let's Encrypt |
| TLS | None (HTTP localhost) | Required end-to-end; certs auto-rotated |
| Database | Sail's MySQL container, volume-persistent | Managed MySQL (Aurora MySQL / RDS MySQL / Cloud SQL); PITR via binlog + automated backups; optional read replicas |
| Object storage | MinIO local container | S3 / GCS / R2 with versioning + lifecycle policies (DSAR archives auto-expire per §21 retention) |
| Email | Mailpit captures everything | SendGrid / Mailgun / Postmark per brand via §18 channel config |
| SMS / WhatsApp / Telegram | Twilio/provider test creds or stub | Live provider credentials per brand |
| Trading platforms | Mock servers (`mock-mt4` etc.) or sandbox endpoints | Real platform manager endpoints |
| KYC providers | Sandbox credentials or stub responses | Live Sumsub/Onfido per brand |
| 2FA TOTP | Real TOTP works in dev (any authenticator app) | Same |
| 2FA OTP delivery | OTPs caught in Mailpit / printed to logs (no real SMS/WhatsApp delivery) | Real channel delivery |
| Caching | `array` driver for tests; `redis` for normal dev | `redis` with separate instance from queue |
| OPcache | Disabled (file changes take effect immediately) | Enabled with preload; `opcache.validate_timestamps=0` for max throughput |
| Logging | stdout, tailed in terminal (`sail logs -f`) | Stdout from each container shipped to New Relic Logs via `newrelic-logging` DaemonSet; Monolog JSON formatter; auto-decorated with `trace.id` for log↔APM linking; retention per Loki/NR plan |
| Metrics | Telescope panel for in-browser introspection | New Relic APM (per-container-role app names) + infrastructure agent DaemonSet for k8s/node metrics; Prometheus + Grafana as backup for k8s-native metrics; alerts via Terraform-managed policies into PagerDuty + Slack |
| Error tracking | Telescope exceptions tab; Sentry SDK no-ops with empty DSN | Sentry with brand-tagged events, scrubbed-PII user context, source maps uploaded by CI per release; alerts to PagerDuty (critical) + Slack (high-volume / regressions) |
| Tracing | None required; Telescope shows request lifecycle | Distributed tracing via New Relic (default) — flows across `app-web` → queue dispatch → `worker-*`; OpenTelemetry SDK in code as a vendor-neutral fallback if NR is ever swapped |
| Secrets | `.env` file committed-as-example, real values in untracked `.env.local` | Vault / AWS Secrets Manager / k8s sealed-secrets; never in env files at rest |
| Database migrations | `sail artisan migrate` ad-hoc | Init container in pod spec; deployment gates on migration success (fail-fast) |
| Seeders | Factory data, fake clients/transactions for testing | No seeders run on prod deploys; reference data via dedicated `php artisan db:seed --class=ReferenceDataSeeder` run once per environment by ops |
| Filesystem permissions | Permissive (Sail uses SAIL_UID matching host user) | Non-root container user; read-only root filesystem where possible |
| Live reload | Vite HMR via host-mounted source | No file watching; assets pre-built into image |
| Telescope | Enabled | Disabled (or gated behind feature flag for super-admin debug only) |
| Debugging | Xdebug-enabled image variant available | Disabled (security + perf) |
| Resource limits | None (or generous) | Strict per-container CPU/memory requests + limits |
| Health checks | Simple route check | Liveness + readiness probes with proper warmup tolerance |
| Rate limiting | Permissive (developer sanity) | Strict per §22 specifications |
| External webhooks (inbound) | Tunnel via `ngrok` or `localtunnel` to local `app-webhooks` route (Sail supports this via configurable share command) | Direct from provider to public load balancer |

#### Deployment topology recommendation

- **Single Kubernetes cluster per environment** (dev / staging / prod). All workloads in one cluster per env; brands are row-scoped per §4, not namespace-isolated.
- **Namespaces by concern**: `app` (our containers), `monitoring` (Prometheus, Grafana, Loki), `cert-manager`, `ingress`. Per-brand namespaces only if a regulator requires hard tenant isolation (designed-for-later).
- **CI/CD**: GitHub Actions / GitLab CI build → push to registry → ArgoCD / Flux watches → applies to cluster. Migrations run as init container; deploy fails if migration fails.
- **Helm chart or Kustomize** for declarative deployment manifests; one repo per environment overlay.
- **Cluster sizing baseline**: 3-node cluster minimum for prod (HA + headroom); node sizes depend on workload, typically 4 vCPU / 16Gi instances for general workloads with dedicated nodes for `worker-heavy` if its memory needs justify.

### Observability — Sentry + New Relic

Two observability tools, complementary roles. **Sentry handles errors and exception context** (deep grouping, breadcrumbs, source maps, release tracking). **New Relic handles performance and infrastructure** (APM transaction traces, slow queries, container/host metrics, browser RUM, synthetics). They overlap on performance but each is best-in-class for its primary purpose; running both is the pragmatic choice rather than picking one and accepting a worse experience in the other dimension.

Both tools are GDPR data processors per §21 — DPAs must be in place before sending production data, and PII scrubbing is configured aggressively on both sides.

#### Sentry — error tracking + release-aware exception context

**Package:** `sentry/sentry-laravel` (auto-discovered by Laravel).

**Configuration via env (per container):**
- `SENTRY_LARAVEL_DSN` — project DSN (one shared Sentry project; multi-brand visibility via tags rather than per-brand projects to keep ops manageable)
- `SENTRY_RELEASE` — Git commit SHA, set by the CI build (Sentry auto-links errors to the release)
- `SENTRY_ENVIRONMENT` — `production` / `staging` / `dev` (Sentry partitions issues by environment)
- `SENTRY_TRACES_SAMPLE_RATE` — `1.0` for errors (capture all), `0.1` for transactions (10% sampling for cost control; tune per workload)
- `SENTRY_PROFILES_SAMPLE_RATE` — `0.05` (5% of transactions get CPU profiles)
- `SENTRY_SEND_DEFAULT_PII` — **must be `false`** — we explicitly attach scrubbed user context, never raw PII

**Bootstrap integration** — `App\Providers\SentryServiceProvider` (or in `AppServiceProvider::boot`):

```php
Sentry::configureScope(function (Scope $scope) {
    // brand context — every event tagged with current brand for filtering
    if ($brand = app(BrandContext::class)->current()) {
        $scope->setTag('brand_id', (string) $brand->id);
        $scope->setTag('brand_slug', $brand->slug);
    }

    // subject context — admin user OR client, polymorphic
    if ($user = auth('admin')->user()) {
        $scope->setUser([
            'id' => "user:{$user->id}",
            'role' => $user->primary_role,
            // intentionally NOT: email, name, ip — PII scrubbed
        ]);
    } elseif ($client = auth('portal')->user()) {
        $scope->setUser([
            'id' => "client:{$client->id}",
            'verification_level' => $client->verification_level_code,
        ]);
    }

    // operation context — populated by job middleware and request middleware
    $scope->setTag('container_role', config('app.container_role'));
});
```

**PII scrubbing** — Sentry's `before_send` hook strips PII from event payloads as a defense in depth on top of `SEND_DEFAULT_PII=false`:

```php
'before_send' => function (Event $event) {
    return app(SentryPiiScrubber::class)->scrub($event);
},
```

The scrubber removes/masks: email addresses (replace with `<email>`), phone numbers (`<phone>`), IBANs / card-like patterns (`<financial>`), document IDs, IPs (only the /24 retained), names in attached form data, request body fields matching the `PiiFieldRegistry` from §21 (the same registry used for analytics PII handling). The scrubber is unit-tested against fixtures of every PII-bearing form in the system; it fails closed (strip more than necessary if uncertain).

**Job + queue integration** — Sentry auto-wraps queue jobs by Laravel default; we extend by tagging each job with its target queue + container role so error rates per worker fleet are filterable in Sentry's UI:

```php
class SentryJobMiddleware {
    public function handle($job, Closure $next) {
        Sentry::configureScope(function (Scope $scope) use ($job) {
            $scope->setTag('queue', $job->queue ?? 'default');
            $scope->setTag('job_class', get_class($job));
        });
        return $next($job);
    }
}
```

Registered globally via `Queue::beforeProcess()` in `AppServiceProvider`.

**Frontend (Filament + Vite) integration** — `@sentry/browser` installed via npm, initialized in `resources/js/app.js`:

```javascript
Sentry.init({
    dsn: import.meta.env.VITE_SENTRY_DSN,
    release: import.meta.env.VITE_RELEASE,
    environment: import.meta.env.VITE_ENVIRONMENT,
    tracesSampleRate: 0.1,
    integrations: [Sentry.browserTracingIntegration()],
    beforeSend: (event) => piiScrub(event),
});
```

**Source maps** uploaded to Sentry by CI on every release using `@sentry/cli sourcemaps upload`; this lets stack traces from minified Vite bundles map back to original source in the Sentry UI.

**Alert routing** — Sentry alerts go to:
- **Critical errors** (5xx in `app-web` / `app-webhooks`, fatal worker exceptions) → PagerDuty / Opsgenie on-call rotation
- **High-volume errors** (rate spike vs baseline) → dedicated Slack channel `#crm-errors`
- **Release regressions** (new errors in a release that didn't exist in the previous) → Slack `#crm-deploys`

**Cost control** — error events are unlimited (we want everything), but transaction events are sampled at 10% by default; specific high-volume routes (`/api/portal/leads` for unauthenticated lead capture, analytics endpoints) get aggressive per-route sample-rate overrides via the `traces_sampler` callback to keep monthly event volume under quota.

#### New Relic — APM, infrastructure, logs-in-context

**PHP agent** baked into the base image. The production Dockerfile installs the agent:

```dockerfile
RUN curl -L https://download.newrelic.com/php_agent/release/newrelic-php5-X.X.X.X-linux.tar.gz | tar -xz \
    && cd newrelic-php5-X.X.X.X-linux \
    && NR_INSTALL_USE_CP_NOT_LN=1 NR_INSTALL_SILENT=1 ./newrelic-install install
```

The agent is enabled per container via env (so dev images can be the same image with NR disabled):
- `NEW_RELIC_ENABLED` — `true` in prod, `false` in dev
- `NEW_RELIC_LICENSE_KEY` — license key from Vault
- `NEW_RELIC_APP_NAME` — **per container role**, so each fleet appears as its own app in NR's UI: `Forex CRM / web`, `Forex CRM / webhooks`, `Forex CRM / worker-notifications`, etc. (See full list below.) This is critical — without per-role app names, all metrics blend into one indistinct line.
- `NEW_RELIC_DISTRIBUTED_TRACING_ENABLED` — `true` (so traces flow across `app-web` → queue dispatch → `worker-*`)
- `NEW_RELIC_LOG_LEVEL` — `warning` (the agent's own log; not application logs)

**App name per role** — listed for clarity (matches `CONTAINER_ROLE` values from §3 Deployment Topology):

| `CONTAINER_ROLE` | `NEW_RELIC_APP_NAME` |
|---|---|
| `web` | `Forex CRM / web` |
| `webhooks` | `Forex CRM / webhooks` |
| `scheduler` | `Forex CRM / scheduler` |
| `worker-default` | `Forex CRM / worker-default` |
| `worker-notifications` | `Forex CRM / worker-notifications` |
| `worker-analytics` | `Forex CRM / worker-analytics` |
| `worker-trading` | `Forex CRM / worker-trading` |
| `worker-commissions` | `Forex CRM / worker-commissions` |
| `worker-marketing` | `Forex CRM / worker-marketing` |
| `worker-heavy` | `Forex CRM / worker-heavy` |
| `worker-webhooks` | `Forex CRM / worker-webhooks` |
| `worker-workflows` | `Forex CRM / worker-workflows` |
| `reverb` | `Forex CRM / reverb` |

**Laravel integration via `intouch/newrelic` (or successor) bridge package** — gives PHP-side helpers to set custom transaction names, attributes, and span context:

- Route transaction names: `App\Http\Middleware\NewRelicNameTransaction` middleware sets human-readable transaction names for each route (`portal.dashboard`, `admin.client.show`) instead of the URI-based default which loses parameter context
- Queue job transaction names: a `Queue::beforeProcess` hook names the transaction `Job: ${JobClass}` so worker apps in NR show clean per-job metrics
- Filament resource pages: a Filament panel hook sets transaction names for resource page renders (`admin.Client.list`, `partner.Commission.show`)

**Custom attributes attached to every transaction** (parallels the Sentry tags):
- `brand_id`, `brand_slug` (multi-tenant filtering)
- `subject_kind` (`user` / `client`), `subject_id` (hashed — not raw)
- `container_role`, `queue` (for worker transactions)
- `operation_code` (when a sensitive operation is in progress per §22)

**Infrastructure agent** runs as a separate DaemonSet in the Kubernetes cluster (NR's official Helm chart). Collects per-pod CPU/memory/network/disk metrics, node-level metrics, k8s events. Connects to the APM data via the cluster name attribute for unified dashboards.

**Logs in context** — application logs are shipped to New Relic Logs via:
- Stdout from each container picked up by NR's k8s integration (`newrelic-logging` DaemonSet) — no log file writing required
- Each log line is auto-decorated with `entity.guid` and `trace.id` by the agent so logs link bidirectionally to the originating APM transaction; clicking a slow transaction in NR shows the relevant log lines inline
- Application uses Monolog's JSON formatter in prod so NR parses fields automatically (level, message, context, exception)

**Browser monitoring (RUM)** — auto-instrument the Filament panels by injecting NR's browser script via a small Blade `@push('scripts')` snippet on the panel layout. Captures page load times, AJAX timings, JS errors. Browser RUM data correlates with backend APM via NR's distributed tracing.

**Synthetic monitoring** — scripted browser checks against critical paths every 5 minutes from multiple geographic locations:
- Login flow on each panel (admin / portal / partner) — completes auth + checks dashboard renders
- Public lead-capture API (`POST /api/portal/leads` with test payload) — verifies the endpoint accepts + responds
- Webhook receiver health (`/health/webhooks`) — verifies the receiver pod is up
- Payment provider connectivity probes (one per integrated PSP)

Failures page the on-call.

**Alert policies** (defined as code via the NR Terraform provider so they live in the deployment repo, not in some console only one person remembers the password to):

- **Error rate > 1% on `app-web`** for 5 minutes — page
- **Apdex < 0.7 on `app-web`** for 10 minutes — page
- **Worker queue depth growing** (per fleet) — Slack alert when queue depth > 1000 for 5 minutes, page when > 10000
- **DB connection pool saturation** — page when active connections > 80% of pool size
- **Disk usage > 80%** on stateful infra — Slack alert
- **Synthetic check fails 2x in a row** — page
- **Memory usage > 90%** on any pod for 10 minutes — page

Alert routing same as Sentry: PagerDuty for page-worthy, Slack for awareness-level.

**PII scrubbing in New Relic** — like Sentry, defense-in-depth approach:
- Agent-level: `NEW_RELIC_ATTRIBUTES_EXCLUDE` env var lists fields to drop (`request.parameters.password`, `request.parameters.email`, `request.headers.cookie`, etc.)
- Application-level: any custom attribute set via the bridge package is run through the same `SentryPiiScrubber` (renamed `PiiAttributeScrubber` and shared) — so `setCustomParameter('email', $client->email)` would write the masked form, not the raw value
- Log scrubbing: Monolog's contextual processor scrubs PII from log entries before they reach the agent's log shipper

#### Cost control across both

**Sentry events** are billable; the strategy:
- Errors: 100% sampling (we want all of them)
- Transactions: 10% baseline, lower (1%) for very high-volume routes (analytics ingest endpoint, lead capture endpoint)
- Profiles: 5% of transactions
- Drop noise via `ignore_errors` config for known-benign exceptions (e.g., `ValidationException` from public APIs — we don't want those filling the queue, they're not errors)

**New Relic data ingest** is billable by GB:
- Custom attribute count kept low (≤30 per transaction); excess attributes silently dropped by agent but waste tokens
- High-cardinality attributes (like raw URLs with IDs) routed through transaction-name middleware to collapse cardinality
- Log volume controlled via Monolog filtering — `info` and above in prod, `debug` only when temporarily flipped on for incident investigation
- Logs sampled per container role; chatty workers like `worker-analytics` and `worker-marketing` log only above `notice` by default

#### Local dev (Sail) behavior

Dev environment runs both **disabled by default**:
- Sentry: `SENTRY_LARAVEL_DSN` empty in `.env` → SDK no-ops gracefully
- New Relic: `NEW_RELIC_ENABLED=false` → agent collects nothing

Developers wanting to test instrumentation locally can enable them with a personal DSN / license key in their untracked `.env.local`. Dev events flow to a separate Sentry environment (`dev-{developer-name}`) so they don't pollute prod issue tracking.

For local error visibility without external services, **Laravel Telescope** (dev-only per §3 dev/prod table) provides the same exception/request introspection that Sentry provides in prod — same investigation pattern, different backing store.

#### Phase 1 wiring

Observability setup lives in **Phase 1 step 1** (project skeleton) alongside the container topology. The two agents come with the base image; the per-role env vars come with the deployment manifests; PII scrubbing comes with the application bootstrap. Adding observability later requires touching every container — doing it from day one is much cheaper than retrofitting.

### What's out of scope for v1 deployment

- **Multi-region active-active** — single-region in v1; multi-region failover is designed-for-later. EU adequacy regulations (§21 data residency) may eventually require regional separation; the container architecture supports it (stateless apps + regional managed services) but the orchestration is not in v1.
- **Per-brand container isolation** — brands share the container fleet with row-level scoping per §4. Hard isolation per brand (separate namespaces, dedicated workers per brand) is designed-for-later for regulators that require it.
- **Database sharding by brand** — single DB with `brand_id` scoping; horizontal sharding by brand is designed-for-later for scale beyond ~10M clients per brand.
- **Service mesh** (Istio / Linkerd) — not in v1; ingress + direct service-to-service over k8s networking is enough at this scale.
- **Sidecar pattern for cross-cutting concerns** (tracing, logging) — v1 uses application-level instrumentation via Monolog channels + OpenTelemetry SDK directly; sidecar injection patterns are deployment refinement, not architecture.

---

## 4. Multi-Tenancy (Brands)

**Build on Filament's native multi-tenancy** — do not roll a custom tenant-scoping mechanism inside Filament. Brands are Filament tenants. Filament handles the tenant switcher, tenant-scoped routes, tenant registration/profile, and automatic query scoping on resources. We extend it where Filament's tenancy doesn't reach (API, jobs, console).

### The Brand model = the Tenant

- `brands` table: id, name, slug, domain (optional), logo, theme_color, default_currency, default_locale, `enabled_locales_json` (subset of system-supported locales this brand exposes — e.g. `["en","de","es"]`), default_leverage, kyc_settings_json, email_from, settings_json, is_active, timestamps
- `Brand` model implements no special interface for being a tenant — Filament uses it directly. Slug becomes the tenant URL segment.

### Admin panel configuration

In the admin panel provider:
```php
->tenant(Brand::class, slugAttribute: 'slug')
->tenantRegistration(RegisterBrand::class)   // optional, super-admin only
->tenantProfile(EditBrandProfile::class)     // brand settings page
->tenantMenuItems([...])                     // brand switcher menu
```

Resulting URL shape: `/admin/{brand-slug}/leads`, `/admin/{brand-slug}/clients`, etc. Filament injects the current tenant into every resource query automatically.

### User ↔ Brand relationship

- The admin `User` model implements `Filament\Models\Contracts\HasTenants`:
  ```php
  public function getTenants(Panel $panel): Collection
  public function canAccessTenant(Model $tenant): bool
  ```
- Backed by a `brand_user` pivot (many-to-many) listing every brand a user may access, with an optional `is_default` flag.
- `Super Admin` role bypasses the pivot via `canAccessTenant()` returning true for all active brands.
- The brand switcher in the topbar comes from Filament natively — no custom widget needed.

### Resource-level tenancy wiring

For every brand-scoped Filament resource:
- Either implement `getTenantOwnershipRelationshipName(): string` returning `'brand'` (preferred — Filament auto-scopes queries and stamps `brand_id` on create), or
- Override `Resource::getEloquentQuery()` if a model needs more than a simple `belongsTo` relationship to the tenant.

Every business model has a `brand_id` FK and a `brand()` `belongsTo` relationship. A `BelongsToBrand` trait centralizes the relationship + a `creating` observer that backfills `brand_id` from `Filament::getTenant()` when in a Filament context (defensive — Filament's tenancy already does this, but the trait covers manual creates).

### Client portal panel

The client portal is also tenant-aware, but each client belongs to exactly **one** brand, so the tenant context is implicit:
- `Client` model implements `HasTenants`, but `getTenants()` returns a single-item collection (their brand) — Filament will auto-select it and the switcher won't render.
- URL shape: `/portal/{brand-slug}/...` — useful because clients of different brands hit different themed portals via the same Laravel app, and the brand-slug in the URL lets you serve brand-specific styling/middleware.
- Brand is set at client registration based on the registration domain/subdomain or an explicit selector.

### Beyond Filament: the rest of the app

Filament's tenancy only scopes Filament. The rest of the stack needs equivalent protection:

- **API requests** — middleware `ResolveBrandContext` runs on `/api/admin/*`, `/api/portal/*`, and `/api/partner/*`:
  - Admin API: resolves brand from `X-Brand` header (slug or id), validates against the authenticated user's `brand_user` pivot, then binds the brand to the container as `Filament\Facades\Filament::setTenant($brand)` for the request lifecycle. Reject if missing/unauthorized.
  - Portal API: brand is derived from the authenticated client's `brand_id`. No header needed.
  - Partner API: brand is derived from the authenticated client's `brand_id` (partners are clients with an approved partner record). Endpoints additionally require `Partner::status === 'approved'`; reject otherwise.
- **Eloquent global scope** — `BelongsToBrandScope` applied via the `BelongsToBrand` trait reads `Filament::getTenant()` and filters queries when a tenant context exists. This means queries from API controllers, jobs, console commands, and Filament all get the same scoping for free, as long as the tenant has been set on the container.
- **Queued jobs** — every job that touches brand-scoped data must persist the `brand_id` in its constructor and call `Filament::setTenant($this->brand)` in `handle()` before running. Provide a `BrandAwareJob` base class to enforce this.
- **Console commands** — commands that loop brands should `foreach ($brands as $brand) { Filament::setTenant($brand); /* work */ }`.

### Brand-scoped config

PSPs, trading platforms, currencies enabled per brand, onboarding flows, forms, account types, exchange-rate providers, email templates, feature flags — all carry `brand_id` and are managed in the admin panel under the current tenant context. A "global" record (nullable `brand_id`) is permitted for shared defaults (e.g. master currency list); resources should display both global and brand-specific records with clear UI labeling.

### Jurisdictions

A **jurisdiction** is an admin-defined category that groups countries together for regulatory and operational purposes. Brands serve multiple jurisdictions; each country falls under exactly one jurisdiction per brand. Common examples: `eu_retail`, `eu_professional`, `uk_retail`, `tier_1_non_eu` (Australia, Canada, etc.), `offshore`, `restricted`, `banned`.

The deliberate design choice: **jurisdictions are not an enforcement engine**. They're a tagging/categorization layer surfaced as a Rule Engine (§11) attribute. All the actual enforcement — leverage caps, allowed account types, bonus eligibility, marketing restrictions, KYC stringency, default verification level, required documents — happens through the existing rule mechanisms (§10 form visibility, §12 document requirements, §13 PSP eligibility + approval rules, §15 account type visibility, §18 notification triggers, §19 commission plan eligibility, §20 bonus campaign eligibility). Admins configure those rules to reference the jurisdiction; no jurisdiction-specific code paths exist.

This keeps the system simple and gives admins one unified way to express "EU retail clients can't have bonuses" without hardcoding it: a rule on the bonus campaign's eligibility that says `client.jurisdiction.code != 'eu_retail'`.

#### `jurisdictions` table

- `id`, `brand_id`, `code` (machine identifier, unique per brand — e.g. `eu_retail`)
- `name` (translatable), `description` (translatable)
- `is_active`
- `notes_for_admins` (free text — regulatory references, internal context)
- `metadata_json` — free-form bag for documentation purposes (typical contents: `{leverage_cap_major: 30, nbp_required: true, allowed_bonuses: false, default_verification_level: 'tier_2', kyc_documents_required: ['proof_of_residence', 'risk_disclosure']}`). This metadata is **for admin reference only** — the actual enforcement lives in the rule configurations that reference these values. Storing it here gives admins a single place to document what each jurisdiction means without needing to chase the rule that implements it.
- `is_default_for_unmapped_countries` (bool — at most one row per brand can be true; used as fallback when a client's country has no explicit mapping)
- timestamps, soft deletes

#### `country_jurisdictions` table — per-brand country → jurisdiction mapping

- `id`, `brand_id`, `country_code` (ISO 3166-1 alpha-2)
- `jurisdiction_id`
- `is_blocked_for_registration` (bool — when true, clients from this country can't register at all; useful for sanctioned/embargoed countries even if technically you map them to a `banned` jurisdiction)
- timestamps
- unique key on (`brand_id`, `country_code`)

Countries themselves are seeded from a global `countries` reference table (ISO 3166-1: code, name, default phone prefix, region) — this is system-global, not brand-scoped. Brands just decide which jurisdiction each country falls into for their own operation.

#### Resolution

A client's effective jurisdiction is `country_jurisdictions WHERE brand_id = client.brand_id AND country_code = client.country`. If no row exists, fall back to the brand's `is_default_for_unmapped_countries = true` jurisdiction (if configured); otherwise the client has a `null` jurisdiction and rules referencing `client.jurisdiction.*` need to handle the null case explicitly.

A `JurisdictionResolver` service caches resolutions per request and exposes the jurisdiction as a model attribute (`$client->jurisdiction` returns the `Jurisdiction` model or null). The same resolver works for leads (`$lead->jurisdiction`) using their captured country.

#### Rule Engine attributes (registered)

- `client.jurisdiction_id`, `client.jurisdiction_code`, `client.jurisdiction_name`
- `client.jurisdiction.metadata.{key}` — admins can reference arbitrary keys in `metadata_json` (e.g. `client.jurisdiction.metadata.leverage_cap_major <= 30` in a rule that gates high-leverage account types)
- `lead.jurisdiction_id`, `lead.jurisdiction_code` (pre-conversion eligibility checks)

These are the only code-level integration points jurisdictions need. All downstream features just use them in existing rules.

#### Registration & jurisdiction interaction

When a lead or client registers:
1. Their `country` is captured (from the registration form, IP geolocation hint, or both — IP can pre-fill but the form value wins).
2. The resolver looks up the jurisdiction for `(brand_id, country)`.
3. If the country has `is_blocked_for_registration = true`, registration fails with a clear "we do not currently serve clients from {country}" message and a `lifecycle.registration_blocked` analytics event with reason `jurisdiction_blocked`.
4. Otherwise registration proceeds; downstream rules (form visibility, KYC requirements, default verification level, account-type visibility) see the resolved jurisdiction via the Rule Engine attribute and apply their configured behavior.

#### Admin panel

A `Jurisdictions` cluster in the admin panel:
- **Jurisdictions** resource — CRUD with metadata editor (free-form key-value pairs with type hints), description (translatable per §30), notes, audit log
- **Country Mapping** page — tabular view of all countries (from the ISO list) with the assigned jurisdiction shown as a select/inline-edit; filterable by region, jurisdiction, mapped/unmapped status; bulk-assign action for selecting many countries at once (e.g. "assign all EU member states to `eu_retail`")
- **Unmapped countries** widget on the brand dashboard — shows count of countries with no explicit mapping; surfaces ones where registrations have actually been attempted so admins know which ones matter
- **Jurisdiction usage report** — for each jurisdiction, count of clients, transactions, active bonuses, partner referrals; useful for understanding exposure

#### What this does NOT change

The user-stated principle: most existing eligibility, visibility, and approval rules already accept the Rule Engine — adding jurisdiction as a rule attribute makes them jurisdiction-aware **without touching their schemas or logic**. Specifically:
- §10 form visibility / mandatory rules can use `client.jurisdiction_code in [...]`
- §12 document requirements can fire based on jurisdiction
- §13 PSP eligibility and approval rules can gate on jurisdiction
- §15 account-type visibility rules can hide leverage-cap-violating types per jurisdiction
- §18 notification trigger eligibility can suppress marketing in jurisdictions that ban it
- §19 commission plan eligibility can exclude jurisdictions where IB referrals are restricted
- §20 bonus campaign eligibility can exclude jurisdictions where incentive bonuses are banned (ESMA, ASIC, etc.)

All these existing rule configurations are admin-editable. Jurisdictional compliance becomes a configuration exercise, not a code change.

### Branding & Theming

Each brand has a configurable visual identity — color palette, typography, logos, custom CSS — applied across the client portal, partner panel, outbound emails, and generated PDFs. The admin panel stays minimally themed (admins work across brands; deep theming would be jarring), but every brand-facing surface fully reflects the brand's chosen styling.

The design uses **design tokens** as the primary mechanism (abstract names like `color.primary.500` that compile to CSS custom properties), with **custom CSS** as a controlled escape hatch for brands that need styling beyond the token system. Token edits compose into Tailwind/Filament's existing styling without forking the CSS pipeline; custom CSS is scoped, validated, size-capped, and versioned.

#### Where theming applies

| Surface | Theme scope | Custom CSS allowed | Notes |
|---|---|---|---|
| Client portal (`/portal/{brand-slug}/*`) | Full theme + assets | Yes (default scope) | Primary brand-facing surface |
| Partner panel (`/partner/{brand-slug}/*`) | Full theme + assets | Yes (default scope) | Secondary brand-facing surface; minor visual differentiation (e.g., PARTNER badge in header) |
| Admin panel (`/admin`) | Minimal — logo + brand-color accent on the brand switcher | No by default; super-admin can opt-in | Admins serve multiple brands; deep theming hurts usability |
| Outbound emails (§18) | Separate `email_theme_json` (logo, header/footer images, color tokens, MJML overrides) | Email-safe CSS subset only | Email clients render CSS differently; separate config |
| Generated PDFs (closure receipts §21, DSAR archives §21, partner statements §19) | Separate `pdf_theme_json` (header/footer images, color tokens, font selection from web-safe + uploaded) | PDF-renderer-compatible CSS only | Spatie laravel-html-to-pdf or similar wraps content with branded headers/footers |
| SMS/WhatsApp/Telegram (§18) | Text-only; brand name + sender ID configured separately | N/A | No visual styling possible |
| Telephony caller-ID display (§7) | Brand display name on outbound calls | N/A | Configured at telephony provider level |

#### Tables

`brand_themes` — one-to-one with `Brand`:
- `id`, `brand_id`
- `color_palette_json` — structured: `{primary: {50: '#hex', 100: '#hex', ..., 900: '#hex'}, secondary: {...}, accent: {...}, semantic: {success: ..., warning: ..., danger: ..., info: ...}, surface: {background: ..., foreground: ..., border: ..., muted: ...}}`. Admin picks anchor colors; engine generates the 50–900 ramp (see Color palette generation below).
- `dark_mode_palette_json` — separate palette for dark mode (nullable; null = auto-derived from light palette via lightness inversion + saturation adjustment)
- `enable_dark_mode` (bool — let users toggle, or force one mode)
- `default_color_mode` enum: `light` / `dark` / `system_preference`
- `typography_json` — `{font_family_sans: 'Inter', font_family_serif: 'Source Serif', font_family_mono: 'JetBrains Mono', font_size_base_px: 14, font_weight_normal: 400, font_weight_medium: 500, font_weight_semibold: 600, font_weight_bold: 700, font_family_per_locale_json: {ar: 'Cairo', he: 'Heebo', zh: 'Noto Sans SC', ja: 'Noto Sans JP'}}`
- `layout_preferences_json` — `{density: 'comfortable' | 'compact' | 'spacious', sidebar_position: 'left' | 'right' | 'topbar_only', primary_navigation: 'sidebar' | 'topbar', show_breadcrumbs: bool, border_radius: 'sharp' | 'rounded' | 'pill', shadow_depth: 'flat' | 'subtle' | 'pronounced'}`
- `custom_css_text` — admin-uploaded additional CSS (text storage; size-capped; validated; scoped to `[data-brand-id]` wrapper at injection time)
- `custom_css_scope` enum: `portal_only` (default) / `partner_only` / `portal_and_partner` / `all_panels_including_admin`
- `custom_css_last_validated_at`, `custom_css_validation_errors_json` (when validation fails; admin sees per-line errors)
- `email_theme_json` — separate config for emails: `{header_color, body_background, button_color, button_text_color, link_color, font_family_email_safe, header_logo_asset_id, footer_logo_asset_id, footer_text}`. Email clients render different subsets of CSS, so this is a curated config rather than a token export.
- `pdf_theme_json` — `{header_color, accent_color, font_family_pdf, header_logo_asset_id, footer_image_asset_id, watermark_text, page_size: 'A4' | 'Letter', margin_mm}`
- `version` (int — bumped on every save; for CSS cache busting in URL)
- `is_active` (bool — when false, falls back to system defaults; useful for emergency reset)
- timestamps, soft deletes

`brand_assets` — uploaded files via Spatie Media Library (already in §2):
- `id`, `brand_id`
- `asset_kind` enum: `logo_light_horizontal` / `logo_light_square` / `logo_dark_horizontal` / `logo_dark_square` / `favicon` / `og_image` / `login_background` / `email_header_image` / `email_footer_image` / `pdf_header_image` / `pdf_footer_image` / `partner_panel_header_image` / `app_icon_ios` / `app_icon_android` / `custom_font_woff2` / `custom_font_woff` / `loading_animation_svg`
- `media_library_uuid` (FK to Spatie media library UUID)
- `variant_metadata_json` — asset-kind-specific: for logos `{usage_context: 'header' | 'login' | 'email' | 'pdf', recommended_dimensions, min_dimensions}`; for fonts `{font_family_name, font_weight, font_style}`; etc.
- `is_active`
- timestamps, soft deletes

`brand_theme_versions` — append-only version history:
- `id`, `brand_theme_id`, `version_number`
- `snapshot_json` — full `brand_themes` row state at this version
- `created_by_user_id`, `created_at`
- `change_summary` (admin-entered)
- `is_published_version` (bool — only one row true per brand_theme; the currently-served version)
- timestamps; no soft delete

#### Logos & brand imagery

Every brand uploads a set of logos and other visual assets that appear across surfaces. Logos are first-class concerns — they're the most visible expression of brand identity and the asset admins ask about most. The system supports multiple logo variants because no single logo file works well in every context: a horizontal wordmark looks right in headers but bad in a square favicon; a light-mode logo is invisible on dark backgrounds.

##### Logo variants

The `brand_assets.asset_kind` enum captures the variants needed across surfaces:

| Asset kind | Purpose | Recommended format | Recommended dimensions |
|---|---|---|---|
| `logo_light_horizontal` | Header on light-background pages, login page, partner panel header | SVG (preferred) or PNG with transparency | 240×60 px reference; renders at multiple sizes |
| `logo_light_square` | Avatar slots, mobile-narrow contexts, app icon source, OG-image source | SVG or PNG with transparency | 512×512 px |
| `logo_dark_horizontal` | Header when dark mode is active, dark-themed PDFs, dark email backgrounds | SVG or PNG with transparency | 240×60 px |
| `logo_dark_square` | Same as light_square but for dark backgrounds | SVG or PNG with transparency | 512×512 px |
| `email_header_image` | Top banner of outbound emails (some brands prefer a richer banner than just a logo) | PNG only (no SVG support in email) | 600×120 px @1x; @2x optional |
| `email_footer_image` | Bottom of outbound emails (sometimes a smaller logo or a regulatory mark) | PNG only | 200×40 px @1x |
| `pdf_header_image` | Top of generated PDFs (closure receipts, DSAR archives, partner statements) | PNG or vector compatible with PDF renderer | 600×80 px |
| `pdf_footer_image` | Bottom of generated PDFs | PNG | 600×40 px |
| `favicon` | Browser tab icon | SVG preferred; PNG fallbacks auto-generated | 512×512 px source; auto-resized to 16, 32, 48, 192, 512 |
| `og_image` | Open Graph / Twitter Card preview image when brand URLs are shared | PNG or JPG | 1200×630 px |
| `login_background` | Background of the login page (portal + partner) | JPG or PNG | 1920×1080 px minimum; recommend muted/abstract |
| `partner_panel_header_image` | Optional banner above partner-panel navigation | PNG with transparency | 1200×120 px |
| `app_icon_ios` | iOS web-app icon (Apple touch icon) | PNG | 180×180 px |
| `app_icon_android` | Android web-app icon | PNG | 192×192 px + 512×512 px |
| `loading_animation_svg` | Optional animated loader during long operations (e.g., DSAR archive generation) | SVG with embedded SMIL or CSS animation | square viewBox |

Admin uploads what they have; missing variants fall through to sensible defaults (see Fallback behavior below).

##### Where each logo appears

The mapping of logo variants to surfaces:

- **Portal header** (`/portal/{brand-slug}/*`): `logo_light_horizontal` in light mode, `logo_dark_horizontal` in dark mode; clickable, navigates to portal home
- **Partner panel header**: same as portal but with optional `partner_panel_header_image` banner above and a "PARTNER" badge alongside the logo for clarity
- **Admin panel**: uses `logo_light_square` (small, in the brand-switcher dropdown) — admin panel is minimally themed, just enough to disambiguate which brand the admin is operating on
- **Login page**: `logo_light_horizontal` centered above the login form, with `login_background` filling the page behind
- **Browser tab**: `favicon` (auto-sized into the four standard sizes)
- **OG share previews** (LinkedIn, Twitter, Slack, Facebook, etc.): `og_image` from the brand's `<meta property="og:image">` tag, rendered dynamically per-brand for any sharable URL
- **iOS / Android home-screen add-to-home**: `app_icon_ios` / `app_icon_android` referenced from the brand's web app manifest
- **Email header**: `email_header_image` if uploaded, else falls through to `logo_light_horizontal` rendered to PNG at email-safe dimensions
- **Email footer**: `email_footer_image` if uploaded
- **PDF header**: `pdf_header_image` if uploaded, else falls through to `logo_light_horizontal` rendered to PDF-compatible format
- **PDF footer**: `pdf_footer_image` if uploaded

##### Automatic processing on upload

When admin uploads a logo (via Spatie Media Library), the system runs automatic processing:

- **Favicon**: source PNG/SVG auto-resized to four standard sizes (16×16, 32×32, 192×192, 512×512) plus Apple touch icon (180×180). The browser receives whichever size matches the `<link rel="icon" sizes="...">` declaration.
- **Retina variants**: PNG logos get a `@2x` variant if the source resolution supports it (≥2× the recommended dimensions); served via `srcset` so high-DPI displays get the sharper version
- **SVG sanitization**: uploaded SVGs run through a sanitizer (strip `<script>`, `<foreignObject>`, external references, `onclick`/`onload` attributes) to prevent XSS via uploaded vector files
- **Dimension validation**: warns admin if uploaded dimensions are significantly smaller than recommended (e.g., a 100×25 logo uploaded as `logo_light_horizontal`); doesn't block since aspect-ratio flexibility may be legitimate
- **Transparency check**: PNG logos checked for transparent backgrounds; admin warned if logo has an opaque white background that would clash with non-white surface colors
- **Image optimization**: served-version assets run through compression (pngquant / svgo equivalent) at upload time; original retained in `brand_assets` for re-processing if needed

##### Fallback behavior when missing

Admins don't have to upload all 14+ variants. Falls through deterministically:

| Missing variant | Falls back to |
|---|---|
| `logo_dark_horizontal` | `logo_light_horizontal` (rendered as-is; admin warned about contrast if dark mode is enabled) |
| `logo_dark_square` | `logo_light_square` |
| `logo_light_square` | A CSS-rendered placeholder showing the brand's name initials on the brand's primary color background |
| `logo_light_horizontal` | A CSS-rendered placeholder showing the brand's full name in the brand's primary font + primary color |
| `email_header_image` | `logo_light_horizontal` auto-rendered to PNG at email dimensions |
| `email_footer_image` | omitted (no fallback rendered) |
| `pdf_header_image` | `logo_light_horizontal` auto-rendered |
| `pdf_footer_image` | omitted |
| `favicon` | A generated favicon with the brand's name initial in the brand's primary color (square, generated via Imagick or similar at admin-save time) |
| `og_image` | A generated OG image with the brand name + tagline on the brand's primary-color background (auto-generated at theme save) |
| `login_background` | Solid background using the brand's `surface.background` color |
| `app_icon_ios` / `app_icon_android` | `logo_light_square` resized; if absent, the auto-generated favicon |
| `loading_animation_svg` | A neutral system-provided spinner |

This means a brand can go live having uploaded only a single horizontal logo — the system generates everything else reasonably. Brands invest more in custom assets over time without ever being blocked from launching.

##### Logo selection logic at render time

Pseudo-code for resolving the right logo variant for a given context:

```
fn resolveLogo(context: ['portal_header' | 'email_header' | 'pdf_header' | 'favicon' | ...],
               color_mode: 'light' | 'dark') -> AssetReference:
    candidates = LOGO_FALLBACK_CHAIN[context][color_mode]
    for asset_kind in candidates:
        if brand.has_asset(asset_kind):
            return brand.get_asset(asset_kind).url
    return generated_placeholder(brand, context, color_mode)
```

`LOGO_FALLBACK_CHAIN` is the table above expressed as code. Per-request resolution; cached per (brand, context, color_mode) with cache invalidation on theme version increment.

##### Admin upload UX

In the Branding section's Assets tab:
- Each asset_kind appears as a labeled drop zone with recommended dimensions + format displayed
- Preview thumbnail rendered immediately on upload
- "Use as fallback for: [list]" indicator showing which other variants this asset will fall through to if those slots remain empty
- "Test in context" actions per asset: "Show in portal header preview", "Render in sample email", "Render in sample PDF" — opens the preview iframe focused on the relevant surface so admin verifies it looks right before publishing
- Drag-and-drop upload + paste-from-clipboard support (for screenshots / quick mockups)
- Replace action preserves prior version (asset versioning via Media Library); revert to prior version available
- Bulk upload action: admin uploads a single SVG/PNG, the system asks "generate variants from this?" and auto-creates horizontal/square/light/dark variants where derivation makes sense (square from horizontal via cropping or padding; dark from light via color inversion — admin reviews before save)

##### Multi-brand logo guidelines (admin documentation)

The admin Assets tab includes an inline help panel explaining best practices:
- "Use SVG for logos where possible — they scale to any size without quality loss and are small"
- "Horizontal logos should fit ~4:1 aspect ratio; square logos should be 1:1"
- "Test your dark-mode logo against a near-black background ($surface-background-dark)"
- "Email clients don't render SVG — upload PNG variants for email_header_image"
- "Favicons render at 16×16 in browser tabs — ensure your logo is recognizable at very small sizes (consider a simpler square mark for favicons rather than the full wordmark)"

##### Asset versioning + theme version coupling

Logo assets are versioned independently from the theme:
- Each `brand_assets` row has its own Media Library versioning (replace creates a new version, prior versions retained)
- The brand's `brand_themes.version` does **not** auto-increment on asset replacement (avoiding cache-bust storms when admin replaces 10 logos in a row)
- Admin explicitly clicks "Publish asset changes" which bumps the theme version and triggers CDN cache-bust
- Until publish: new asset uploads visible only in admin preview, not in production portal/partner panels

This separates "uploading new assets" from "going live with new assets" — admins iterate without affecting production users.

#### Color palette generation

Admin picks two **anchor colors** (primary + secondary) via a color picker. The system generates the full 50–900 ramp for each anchor automatically using HSL lightness curves calibrated for WCAG AA contrast against likely backgrounds. Implementation via `chroma.js` equivalent in PHP (or via a Node helper invoked at save time; the generated palette is persisted into `color_palette_json` so runtime doesn't depend on the generator).

Admin can override any individual stop after generation (e.g., "primary 500 should be slightly more saturated"). Overrides are remembered separately so regenerating from a new anchor doesn't lose tweaks.

**Contrast validation at save**: every text-on-background pair derived from the palette is checked against WCAG AA contrast (4.5:1 for normal text, 3:1 for large text). Failures surface as warnings, not blockers — admins might intentionally choose low-contrast brand colors and accept the consequence. Warnings persist as `brand_themes.contrast_warnings_json` for re-display.

`semantic` colors (success/warning/danger/info) and `surface` colors (background/foreground/border/muted) have sensible defaults derived from the primary anchor + standard semantic conventions (red-ish for danger, green-ish for success, etc.). Admin can override but typically doesn't need to.

#### Design token rendering

At runtime, the brand's `color_palette_json` + `typography_json` + `layout_preferences_json` compiles into CSS custom properties injected into the HTML `<head>` per request:

```css
:root[data-brand-id="123"] {
  --color-primary-50: #f0f5ff;
  --color-primary-500: #3366cc;
  --color-primary-900: #1a3366;
  --color-secondary-500: #...;
  --color-success: #...;
  --color-danger: #...;
  --font-family-sans: 'Inter', system-ui, sans-serif;
  --font-size-base: 14px;
  --spacing-density: 1.0;
  --border-radius-default: 0.375rem;
  --shadow-default: 0 1px 3px rgba(0,0,0,0.1);
  /* ... */
}
```

Filament v5's customization API consumes these tokens via Tailwind config. Application CSS uses semantic class names (`bg-primary-500`, `text-secondary-700`) that resolve to the brand's actual colors at runtime.

For high-performance rendering, the compiled CSS for each brand is generated once per `brand_themes.version` change and cached:
- Generated CSS file: `/storage/brand-themes/brand-{id}-v{version}.css`
- Cached at the CDN/object-storage layer for 1 year (immutable due to version in URL)
- Cache-busted automatically by version increment on every save
- The CSS link tag in HTML is built as `<link rel="stylesheet" href="/brand-themes/brand-{id}-v{version}.css">`

#### Typography

- **Font selection**: brand admin picks from Google Fonts (free, served via Google CDN with `font-display: swap`), system fonts (`system-ui`, `-apple-system`, etc.), or uploads custom WOFF2/WOFF fonts via `brand_assets`
- **Per-locale font override**: certain locales (Arabic, Hebrew, CJK) benefit from specific font choices; `font_family_per_locale_json` maps locale → font family that overrides the default for that locale
- **Font subsetting**: when admin uploads a custom font, the system offers automatic subsetting to Latin-extended + brand-essential characters to reduce file size (designed-for-later; v1 ships the full uploaded font)
- **Font variable handling**: variable fonts supported but admin must specify the axes (weight range, slant range) at upload time

#### Custom CSS — the controlled escape hatch

When the design-token system doesn't cover a brand's requirements (specific component restyling, unique micro-interactions, brand-specific layout tweaks), admins can inject custom CSS. This is **the most powerful and the most dangerous** part of the theming system, so it's heavily guarded.

**Storage & scope**:
- Stored as plain text in `brand_themes.custom_css_text` (max 50KB; lengths beyond suggest the design-token system isn't being used appropriately and the admin should reconsider — UI shows guidance + offers help)
- Scope chosen by admin: `portal_only` (default), `partner_only`, `portal_and_partner`, `all_panels_including_admin`
- At injection: wrapped with `[data-brand-id="123"]` selector prefix so two brands' custom CSS can coexist in the same browser session (admin viewing multiple brands) without bleeding into each other

**Validation** (server-side, on every save):
- Parse CSS via a robust parser (e.g., `sabberworm/php-css-parser`)
- Reject on parse errors with line + column numbers shown in admin UI
- Strip dangerous constructs:
  - `@import` of external URLs (allow only relative-path imports referencing brand_assets)
  - `@font-face` of external URLs (fonts must come from `brand_assets`)
  - `behavior:`, `expression()` (IE legacy, XSS surface)
  - `javascript:` URLs (XSS)
  - `-moz-binding` (Firefox legacy XSS)
  - `position: fixed` with `z-index` > some threshold (prevents admin-overlay shadowing)
  - `pointer-events: none` on body-level selectors (admin lock-out prevention)
- Lint warnings for accessibility (very small font-size, missing focus-visible styles, etc.) — warnings displayed but not blocking
- Validation results stored in `custom_css_validation_errors_json` for admin re-display

**Versioning**:
- Every save creates a new `brand_theme_versions` row
- Admin can revert to any prior version with a single action
- Diff view between any two versions shows what changed (using a CSS-aware diff)
- A "Working draft" buffer separate from `is_published_version` — admin can experiment without affecting live styling, publish when ready

**Live preview**:
- A "Preview" mode opens a portal-page render in an iframe with the draft CSS applied
- The preview is session-isolated; doesn't affect actual portal users
- Admin can switch between portal / partner / sample-email-render previews

**Live edit safeguards**:
- Publishing draft custom CSS is step-up-required (`brand_theme_publish_custom_css` added to §22 sensitive operations registry — mass visual change to client-facing pages warrants the friction)
- Auto-rollback on CSS-related synthetic-check failure: §27's synthetic checks include a check that the portal renders without console errors; a CSS-induced error within 5 min of publish triggers automatic revert to prior version + admin alert

#### Email styling

Emails are styled independently because:
- Email clients render varying CSS subsets (Outlook strips many properties; Gmail caches images; iOS Mail handles things differently again)
- The MJML template engine from §18 has its own conventions
- Custom CSS doesn't apply to emails

`email_theme_json` exposes the controls that work reliably across email clients:
- `header_color`, `body_background`, `button_color`, `button_text_color`, `link_color`
- `font_family_email_safe` — restricted to email-safe fallback stacks (e.g., `'Helvetica Neue', Arial, sans-serif`)
- `header_logo_asset_id`, `footer_logo_asset_id` — brand_assets references
- `footer_text` (translatable per the i18n system)
- `dark_mode_email_handling` — `auto_invert` (relies on email client dark mode handling) / `force_light` / `explicit_dark_variant` (separate config for dark mode)

The §18 MJML templates consume these values at render time. Test-send action from the admin Branding page sends a sample of each notification template to the admin's email so they can verify rendering across their own email clients before publishing.

#### PDF styling

`pdf_theme_json` exposes controls compatible with the PDF renderer (Spatie laravel-html-to-pdf, weasyprint, or similar):
- `header_color`, `accent_color`, `border_color`
- `font_family_pdf` — restricted to fonts the PDF renderer supports (system fonts + uploaded `custom_font_woff` brand_assets)
- `header_logo_asset_id`, `footer_image_asset_id`
- `watermark_text` (optional — appears on every page, useful for "DRAFT" / "CONFIDENTIAL" / brand legal text)
- `page_size`: `A4` / `Letter` / `Legal`
- `margin_mm` per edge
- `header_template_html`, `footer_template_html` — admin can override the rendered page header/footer with HTML (templated with `{page_number}` / `{total_pages}` / `{generated_at}` / `{brand_name}` placeholders)

Same test-render action from admin generates sample PDFs (closure receipt, DSAR archive) so admin can verify branding.

#### Admin panel — Branding section

Per-brand Branding settings page in the admin Brand resource:

- **Colors** tab — color picker for anchor colors with auto-generated palette preview (visual gradient swatches for each color stop); manual override per stop; contrast-pair check matrix showing WCAG AA pass/fail per text-on-background combination
- **Typography** tab — font family selectors (Google Fonts integration with live preview; system font dropdown; custom font upload area); font sizing scale; weight selection; per-locale overrides
- **Layout** tab — density radio; sidebar position; navigation style; border-radius variant; shadow depth; dark mode toggle + default mode
- **Assets** tab — uploader for all asset_kinds (logo light/dark/email/PDF, favicon, OG, backgrounds, header/footer images, custom fonts); dimensions checker on upload; preview thumbnails
- **Custom CSS** tab — Monaco-based code editor with CSS syntax highlighting; live preview button; validation errors inline; version history sidebar with diff/revert; publish button (step-up required)
- **Email styling** tab — separate config UI for `email_theme_json`; test-send-to-me action
- **PDF styling** tab — separate config UI for `pdf_theme_json`; test-render action generating sample receipts
- **Preview** action (top-right) — opens a session-isolated preview tab showing portal + partner + sample email + sample PDF side by side, all using the draft theme
- **Versions** tab — full chronological history with revert action (step-up required for revert)

#### Theme rollout & versioning

When admin publishes a theme change:
1. `brand_themes.version` increments
2. `brand_theme_versions` records the snapshot
3. The compiled CSS file for the new version is generated immediately (async via `worker-default` queue) and uploaded to CDN/object storage
4. Existing users on the brand continue serving the old version for the rest of their session (their HTML was rendered with the old version URL); next page navigation picks up the new version
5. A `branding.theme_published` analytics event fires
6. Synthetic checks run against the new version's portal renderer; failure within 5 minutes triggers auto-revert + admin alert

This means theme changes propagate within seconds for new page loads, with no service interruption.

#### Accessibility & internationalization

- Auto-generated palettes are checked for WCAG AA contrast pairs; warnings shown to admin (not blocking)
- Custom CSS lint flags accessibility concerns (font-size < 12px, missing focus-visible, color-only-indication) but doesn't enforce
- RTL/LTR handled by existing i18n; theme settings are RTL-aware (sidebar_position auto-flips for RTL locales when set to `left` or `right`)
- Per-locale font override ensures non-Latin scripts render correctly even when the brand chose a Latin-only primary font

#### Rule Engine attributes (registered)

- `brand.has_published_theme` (boolean — useful for triggers that should wait until brand finishes setup)
- `brand.theme_version` (integer)
- `brand.has_custom_css` (boolean)

Used by, for example, an admin onboarding workflow (§29) that nudges new brand admins to complete their theming.

#### Out of scope (for v1, designed-for-later)

- **Per-user theme overrides** — clients can't pick their own colors within a brand; the brand's theme is the brand's theme
- **A/B testing different themes** — running theme A for 50% and theme B for 50% to measure conversion impact; designed-for-later via §28 feature flags + theme variants
- **Real-time collaborative theme editing** — multiple admins editing the same theme draft simultaneously; v1 supports single-editor draft, locked while in use
- **Template-level layout customization** — brand can't restructure where elements appear on the deposit page (just style them); page structure is platform-fixed
- **CSS-in-JS or runtime style generation** — theme is static CSS files; per-request style generation isn't supported
- **White-label OEM branding** — the underlying "Forex CRM" product name doesn't get rebranded by clients via the theme system; the brand IS the brokerage, no further OEM layer
- **AI-generated theme suggestions** — "describe your brand and get a theme draft" via LLM is out of scope; admin manually picks colors
- **Theme marketplaces / templates** — pre-built theme packages brands can install from a library; designed-for-later
- **Component-level theme overrides** — restyling only specific components (e.g., "buttons but not links"); v1's design-token approach gives global control; component-specific overrides via custom CSS

### What we do NOT do

- No database-per-tenant. Single DB, row-level scoping.
- No subdomain-per-tenant routing requirement (optional later; Filament tenant slugs in the path are enough for v1).
- No reliance on session-only brand switching — the tenant is in the URL, which makes deep links and back/forward navigation work correctly.

---

## 5. RBAC + Teams

### Roles & Permissions

- Use `spatie/laravel-permission` with **team mode enabled**, using the **brand** as Spatie's "team" context. This lets a user hold different roles per brand (e.g. `manager` on Brand A, `sales_agent` on Brand B).
- Wire Spatie's team context to Filament's current tenant: in a service provider, on `Filament::serving()`, call `setPermissionsTeamId(Filament::getTenant()?->id)`. Mirror the same wiring in the API middleware after `ResolveBrandContext` has set the tenant. This ensures every permission check naturally scopes to the active brand.
- Use Filament Shield (v5-compatible build) to auto-generate permissions per resource (`view`, `view_any`, `create`, `update`, `delete`, `force_delete`, `restore`, plus custom abilities).
- Seed default roles: `super_admin`, `admin`, `manager`, `sales_agent`, `retention_agent`, `compliance`, `finance`, `support`, `read_only`. `super_admin` is brand-context-independent (granted globally and short-circuits all checks).

### Teams (record-level access)

This is a **separate concept from Spatie's "team mode"** (which we're using for brands). Build an explicit `teams` table for record-level access:

- `teams`: `id`, `brand_id`, `name`, `description`
- `team_user`: pivot for admin users in a team (with optional `role_in_team` like lead/member)
- `teamables`: polymorphic pivot — `team_id`, `teamable_type`, `teamable_id` — assigns any record to one or more teams

Teams themselves are brand-scoped (each team belongs to one brand), so the brand tenancy and the team layer compose cleanly: you can only be in a team that belongs to a brand you can access.

**Cascading team assignment rule (critical):**
Lead and Client are the **top-of-hierarchy** records. When a record (Activity, Task, Form Submission, Transaction, TradingAccount, etc.) is created with a relation to a Lead or Client, it **inherits the teams** of its parent automatically. When a Lead converts to a Client, teams propagate. When teams change on a Lead or Client, the change cascades to all related records via a sync job. Implement this with:
- A `BelongsToTeams` trait
- A `SyncTeamsToRelated` job dispatched on Lead/Client team change (extends `BrandAwareJob` from §4)
- Model events: when child created, copy parent's teams

**Access enforcement:** A user can access a record if **all** of:
1. The record's `brand_id` is in the user's accessible brands (enforced by Filament tenancy + `BelongsToBrandScope`), AND
2. They have the relevant Spatie permission for that resource in the current brand context, AND
3. Either (a) they belong to at least one team the record is assigned to, OR (b) they hold an "all-teams" override permission (e.g. `access.all_teams`), OR (c) they are `super_admin`.

Encode the team check in a single `TeamAccessScope` global scope + each model's Policy. Apply uniformly to Filament queries (composes with Filament's tenant scope), API queries, and any background job lookups.

---

## 6. Leads + Attribution Tracking

### Leads model

Fields: brand_id, owner_id (assigned agent), team(s) via polymorphic pivot, status (state machine: new → contacted → qualified → converted/disqualified), first_name, last_name, email, phone (E.164), country, language, source, currency_preference, custom fields, timestamps, plus full attribution payload.

### Attribution capture

Capture from registration forms, landing pages, and tracking pixels. Store in a dedicated `lead_attribution` table (1:1 with lead) with columns for every well-known attribution vector:

- **UTM**: utm_source, utm_medium, utm_campaign, utm_term, utm_content, utm_id
- **Google Ads**: gclid, gbraid, wbraid, gad_source, gad_campaignid
- **Microsoft Ads**: msclkid
- **Meta/Facebook**: fbclid, fbp (browser cookie), fbc (click cookie)
- **TikTok**: ttclid, ttp
- **LinkedIn**: li_fat_id
- **Twitter/X**: twclid
- **Snapchat**: scclid, sccid
- **Pinterest**: epik
- **Reddit**: rdt_cid
- **External affiliate networks**: affiliate_id, sub_id (sub1–sub10 generic slots), click_id, offer_id, transaction_id (from affiliate) — for arbitrary network integrations like Cellxpert, MyAffiliates, Income Access. Distinct from internal partner attribution below.
- **Internal partner program** (§19): `partner_id` (nullable FK to `partners`) and `partner_click_id` (nullable FK to `partner_clicks`) — added when partners ship. Populated from the first-party cookie set by the `/r/{partner_code}/...` route. These represent the brand's own IB/affiliate program; the external-affiliate fields above remain for third-party networks.
- **Session/context**: landing_page_url, referrer_url, user_agent, ip, country_from_ip, device_type, browser, os, screen_resolution, language_header
- **First-touch vs last-touch**: store both (`first_attribution_json`, `last_attribution_json` blobs in addition to columns)
- **Server-side timestamps** for each
- Free-form `extra` JSON blob for future vectors

Provide:
- A public, rate-limited `POST /api/portal/leads` endpoint that accepts attribution payload
- A JS snippet (in `resources/js/lead-tracker.js`) clients can embed on landing pages to auto-collect UTMs and click IDs from URL + cookies and forward them on form submission
- Server-side capture of IP, UA, geolocation via a configurable provider (MaxMind, ipinfo — abstracted behind an interface)
- Conversion API forwarding hooks (events fired on lead-create and conversion that can be subscribed to by Meta CAPI / Google Enhanced Conversions modules later)
- **Jurisdiction resolution at lead-creation time** — the captured `country` resolves to a jurisdiction via the §4 `JurisdictionResolver`. If the country is mapped with `is_blocked_for_registration = true`, the endpoint rejects with a structured error and emits a `lifecycle.registration_blocked` analytics event; otherwise the lead is created with the jurisdiction implicitly attached via the country mapping (no separate FK needed — the jurisdiction is always derivable from country + brand).

### Address (single, inline on lead / client / partner)

One residential address per subject, stored directly on the parent model (no polymorphic table). Multi-address use cases (separate mailing/billing/work addresses) are out of scope for v1 — admins can capture additional location info via §8 Custom Fields if a specific brand needs it. Address history is captured automatically by `spatie/laravel-activitylog` (already in §2 packages); every field change to address columns lands in the `activity_log` for compliance audit.

#### Inline columns on `leads`, `clients`, `partners`

Same set of columns on each (addresses on partners matter for KYB and AML in the same way they do for clients):

- `address_line_1` (typically house/unit + street name)
- `address_line_2` (apartment, suite, building; nullable)
- `city` (locality)
- `state_or_region` (admin-area; name varies by country — admin UI labels per country)
- `state_or_region_code` (standardized code where countries have them — `CA` for California, `ON` for Ontario, etc.; nullable for countries without standardized subdivisions)
- `postal_code` (formatted per country convention; validated per `country_code` at save)
- `country_code` (ISO 3166-1 alpha-2; FK to global countries seed; the only field typically populated for fresh leads)
- `subdivision_code` (ISO 3166-2 — e.g., `US-CA`, `GB-LND`; populated when available, redundant with country+state_code but the formal standard)
- `address_verification_status` enum: `unverified` (default) / `pending_verification` / `verified_by_kyc_provider` (KYC adapter returned a matching address from a verified ID document) / `verified_by_proof_of_address_document` (client uploaded utility bill / bank statement that confirms this address) / `verified_by_address_lookup_api` (autocomplete API confirmed the address exists) / `disputed`
- `address_verified_at`, `address_verified_via_document_id` (FK to §12 documents when a proof-of-address document ties to verification), `address_verified_by_user_id`
- `address_normalized_json` (output from address validation provider — geocoded coordinates, validation status, suggested corrections; populated when an `AddressValidationProvider` was used)
- `address_geolocation_lat`, `address_geolocation_lng` (decimal columns for the geocoded location; nullable)
- `tax_residence_country_codes_json` (array; nullable — null means tax_residence equals `country_code`; populated only when client is tax-resident somewhere other than their residential country, e.g., US citizens living abroad under FATCA)
- `is_us_tax_resident` (denormalized boolean computed at save from `country_code = 'US' OR 'US' in tax_residence_country_codes_json`; useful as a Rule Engine attribute without JSON traversal)

For leads, all address fields except `country_code` are optional. Most leads at capture have only `country_code` populated (often via IP geolocation when not asked). For clients, the full address is **required before KYC submission** per §12 — the `client.has_complete_residential_address` Rule Engine attribute gates KYC eligibility.

#### Address history

When any address field changes on a client/lead/partner, `spatie/laravel-activitylog` records the change automatically (the model has the standard `LogsActivity` trait already discussed in §29 Cross-Cutting). The `activity_log` entries capture old → new values per field with the user attribution + timestamp. Admin UI shows an "Address history" panel on the client/lead detail page that filters `activity_log` for address-field changes and renders them as a timeline.

No separate `previous_addresses` table is needed — Spatie's audit infrastructure already retains the data we need at the granularity we need it. Compliance reviewers can answer "what was this client's address on 2024-03-15?" by querying activity_log.

#### Address change as material event

When `country_code` or any structural address field changes on a client:
1. `address_verification_status` resets to `unverified` (the new address is unverified regardless of the prior state)
2. **§24 Compliance** treats it as a material event triggering immediate re-screening (new address might be sanctioned jurisdiction; the change pattern itself might suggest fraud — sudden move before large withdrawal)
3. **§12 KYC** flags that proof-of-address documentation needs refresh; verification level may degrade to "address requires re-confirmation" until a new proof-of-address document is uploaded
4. **§23 Duplicate Detection** re-runs the duplicate check (the new address may now match another subject)
5. **§17 Analytics** event `client.residential_address_changed` fired with old + new country codes (PII-redacted by §3 Observability scrubbing for events forwarded to third-party analytics)
6. Brand can configure (via §11 Rule Engine) whether processing restrictions apply automatically pending re-verification

The previous address values live in `activity_log` for the regulatory retention window (5–7 years post-relationship-end per §21).

#### Address validation provider (`AddressValidationProvider` interface)

Same provider-abstraction pattern as PSP / KYC / notifications:

```
interface AddressValidationProvider {
    public function validate(AddressInput $input): AddressValidationResult;
    public function suggest(string $partialQuery, string $countryCode, ?GeoLocation $bias = null): array;  // autocomplete-style suggestions
    public function reverseGeocode(GeoLocation $location): ?AddressInput;
    public function capabilities(): array;
}
```

Implementations: `GoogleMapsAddressValidationProvider`, `LobAddressValidationProvider` (US-focused, integrates with mail-sending if used), `SmartystreetsAddressValidationProvider`, `PostcoderAddressValidationProvider` (UK-focused), `LoqateAddressValidationProvider` (global with strong international postal data), `NoneAddressValidationProvider` (no validation — admin-configurable when brand operates in regions without good validation coverage).

`address_validation_configurations` per brand (one active provider):
- `id`, `brand_id`, `provider_code`, `credentials_encrypted_json`, `settings_json` (e.g., `default_country_bias`, `autocomplete_enabled`), `is_active`, timestamps, soft deletes

Provider invoked on real-time autocomplete in admin + portal address forms, final validation on submit (returns suggested corrections; admin/client can accept or override), and reverse geocoding for analytics enrichment.

#### Country-format-aware display

Display formatting is done per country-specific rules. Brand admin UI shows addresses in the country-appropriate layout:

- US: `123 Main St\nApt 4\nSpringfield, IL 62704\nUnited States`
- UK: `Flat 5\n123 High Street\nLondon\nSW1A 1AA\nUnited Kingdom`
- Japan: `〒100-0001\n東京都千代田区千代田1-1\n日本`
- Brazil: `Rua Augusta, 1500\nApto 302\nConsolação\nSão Paulo - SP\n01310-100\nBrasil`

Encoded in a `CountryAddressFormatService` keyed off `country_code`. Standard formats covered for the top ~50 countries by client volume at install; adding a new country = adding a format rule (~20 lines per country). Country name renders in the requested locale via the existing translatable `countries` reference data from §4.

#### Forms integration (§10)

A new `address` form field type:
- Renders as a structured group of inputs (line1 / line2 / city / state / postal / country)
- Layout adapts to the selected country (US shows state dropdown; UK shows county text input; Japan asks postal first then auto-fills prefecture/city)
- Autocomplete via the configured `AddressValidationProvider`
- Postal format validation per country
- Mobile-optimized: collapses to fewer visible fields; expand on tap
- On submit, writes directly to the inline address columns on the parent model

Available for both portal-side onboarding forms (§9) and admin-side data-entry forms. The field type knows it's writing to inline columns on the parent; no special handling needed for the storage layer.

#### Tax residence — minimal FATCA/CRS support

For brokers under FATCA (US) and CRS (OECD) regimes, **tax residence** can differ from residential address — US citizens are always tax-resident in the US regardless of where they live. Captured via the `tax_residence_country_codes_json` array column:
- `null` (the default) → tax residence equals `country_code` (covers the vast majority of clients)
- `['US']` → client is tax-resident in the US even if `country_code != 'US'`
- `['US', 'GB']` → multiple tax residences (rare)

`is_us_tax_resident` denormalized boolean computed at save for ergonomic Rule Engine usage.

The reporting machinery itself (FATCA 8938 forms, CRS XML reports to local tax authority) is **out of scope for v1** — designed-for-later. Data capture is in place so the reporting layer adds without schema changes.

#### KYC interaction (§12)

- KYC adapters (Sumsub, Onfido, etc.) may extract address data from verified ID documents. When the adapter returns an address from a passport/license, the system writes it to the client's address columns with `address_verification_status = 'verified_by_kyc_provider'` and `address_verified_via_document_id` set
- Mismatch between extracted address and client-provided address is handled per a brand-level `kyc_address_mismatch_policy` setting on the brand's KYC configuration (§12). Three policies supported:
  - `flag_for_admin_review` (default) — both addresses retained on record; `client.residential_address_kyc_mismatch` event fires; admin reviews on the client detail page and resolves manually (overwrite to KYC version, ask client to upload fresh proof, or accept the stated address with notes)
  - `auto_overwrite_with_kyc_address` — the KYC-extracted address replaces the client-stated address automatically; `address_verification_status` set to `verified_by_kyc_provider`; `client.residential_address_auto_overwritten_from_kyc` event fires; client is sent the `lifecycle.address_updated_from_id_document` notification informing them of the change with a link to dispute via portal (the prior stated address remains in `activity_log` for audit + reversal)
  - `prompt_client_to_confirm` — both addresses presented to the client on next portal login; client picks which is correct or marks both as incorrect (escalating to admin review); admin notified after 7 days if client hasn't responded
- Proof-of-address documents (utility bill, bank statement, government letter from past 3 months) carry `document_type_purpose = 'proof_of_address'`; on document acceptance, `address_verification_status` updates to `verified_by_proof_of_address_document` and `address_verified_via_document_id` is set

#### Compliance interaction (§24)

- Sanctions/PEP/adverse-media screening (§24) consumes `country_code` + `city` for matching context — name+DOB matches are higher-confidence when combined with location agreement
- Address change is a material event triggering re-screening
- `country_code` participates in `jurisdiction_risk` factor in `client_risk_assessments`

#### Duplicate detection (§23)

§23's `address_normalized` matching strategy reads from the inline address columns. The matching key is normalized `address_line_1` + `postal_code` + `country_code`.

#### Rule Engine attributes (registered with §11)

Simpler than the polymorphic-table version since there's just one address:

- `client.country_code`
- `client.postal_code`
- `client.state_or_region_code`
- `client.subdivision_code`
- `client.has_complete_residential_address` (boolean — all required address fields populated)
- `client.address_is_verified` (boolean — `address_verification_status IN ('verified_by_kyc_provider', 'verified_by_proof_of_address_document', 'verified_by_address_lookup_api')`)
- `client.address_verification_source` (`kyc_provider` / `proof_document` / `address_lookup_api` / `disputed` / null)
- `client.address_matches_kyc_document` (whether the address-on-record matches the address extracted from the verified ID)
- `client.has_changed_residential_address_in_window(window_days)` — queries `activity_log`; useful for fraud-pattern rules (sudden address change before large withdrawal)
- `client.days_since_address_last_changed`
- `client.tax_residence_country_codes_json` (array)
- `client.is_us_tax_resident` (boolean, denormalized)
- `lead.country_code` (same column on lead model)

Used by approvals, marketing eligibility, KYC verification, compliance risk scoring, duplicate detection, jurisdictional restrictions.

#### GDPR interaction (§21)

- Address fields are PII; included in DSAR archives
- Erasure scrubs address columns to null (with the row's structural data — created_at, country_code — retained for regulatory audit per §21 retention rules)
- `activity_log` address-change entries also scrubbed/redacted on erasure per the same rules
- Public address validation provider calls routed through a privacy-respecting cache so the same address isn't re-validated on every form keystroke (reduces PII outflow to third-party providers)

#### Admin UX

On the client (and lead, partner) detail page, an Address subsection:
- Current residential prominently displayed in country-formatted layout
- Verification badge with status + verified-via source + verified-at timestamp
- Edit action opens the `address` field type with autocomplete (when provider configured)
- "Address history" collapsible panel querying `activity_log` for address-field changes — shows old/new diff with user attribution + timestamp
- Map preview (when geocoded coordinates exist) showing the location
- "Re-verify" action for compliance admins (creates a §12 document requirement for `document_type_purpose = 'proof_of_address'` so the client is prompted to upload fresh proof through the standard KYC machinery)

#### Out of scope (for v1, designed-for-later)

- **Multiple addresses per subject** (separate mailing / billing / work / tax_residence) — single residential in v1; brands needing more use §8 Custom Fields
- **FATCA / CRS regulatory reporting forms** — data capture (`tax_residence_country_codes_json`) in place; report generation/submission designed-for-later
- **Address-based fraud-pattern ML** — heuristic rules in v1
- **Real-time address validation during typing** beyond autocomplete suggestions — deeper validation on submit, not keystroke
- **Door-to-door visit logging / agent-physical-visit tracking**
- **Forwarding rules / address-mail-forwarding integrations** (Lob NCOA, USPS NCOA)
- **Address-aware shipping / fulfillment** — the broker isn't shipping physical goods so this isn't needed

---

## 7. Activities Module

Polymorphic `activities` table morphed to Lead **and** Client (and any other future "subject"). Types:

- **Call** — see Calls subsection below for full spec
- **Note** — rich text body, pinned flag
- **Reminder** — remind_at, channel (email/in-app), acknowledged_at
- **Task** — title, description, due_at, priority (low/med/high/urgent), status (todo/in_progress/review/done/cancelled), assignee_id, checklist (JSON)

Implement:
- A unified Activities timeline on Lead and Client pages (Filament infolist + custom widget)
- Filters by type, assignee, date range
- Reminders dispatch notifications (DB + email) via scheduled job
- Activity log integration so edits are tracked

### Calls (detailed)

Calls are richer than other activity types — they connect to telephony providers, store recordings, and have their own lifecycle.

#### Calls table

Single-table inheritance via a `calls` table (FK to the parent `activities` row, or fields on activities scoped by type — either works; pick whichever your team prefers and document it):

- `id`, `activity_id`, `brand_id`
- `subject_type`, `subject_id` (Lead or Client, mirrored from parent activity)
- `direction` (`inbound` / `outbound`)
- `from_number`, `to_number` (E.164)
- `user_id` (the agent — assigned or who made/answered)
- `provider_code` (nullable — null for manually-logged calls; set when the call was placed through a telephony provider)
- `provider_call_id` (external identifier from the provider)
- `provider_payload_json` (full raw provider data for debugging)
- `status` — state machine: `queued` → `ringing` → `in_progress` → `completed` / `failed` / `no_answer` / `busy` / `cancelled` / `voicemail`
- `started_at`, `answered_at`, `ended_at`
- `duration_seconds` (computed or provider-supplied)
- `outcome` (admin-configurable enum per brand: e.g. `interested`, `not_interested`, `callback`, `wrong_number`, `do_not_call`, etc.)
- `disposition_notes` (free text)
- `is_recorded` (bool)
- `recording_source` (`upload` / `url` / `provider`)
- `recording_url` (nullable — used when recording is a remote URL)
- `recording_media_id` (nullable — FK into Media Library when recording is an uploaded file)
- `transcription` (nullable text — future-ready field; provider may populate)
- `cost`, `cost_currency` (nullable — provider-supplied call cost)
- timestamps, soft deletes

#### Recordings — file upload OR URL

Both modes must be supported, swappable per call:

1. **File upload** — uses `spatie/laravel-medialibrary` on a `recordings` collection. Accepted formats: `mp3`, `wav`, `m4a`, `ogg`, `webm` (configurable). Size limit configurable per brand (default 100 MB). Stored on the configured disk (S3 recommended). Playback in admin via a Filament infolist component that renders an `<audio>` element with a **signed temporary URL** (never expose the raw storage URL).
2. **External URL** — for providers that host their own recordings (e.g. 3CX, Voiso). Stored in `recording_url`. The infolist component detects this and streams via the same `<audio>` element, but proxied through a signed Laravel route (`/recordings/{call}/stream`) so the external URL/credentials never leak to the browser. The proxy fetches the recording server-side, optionally caches it to S3 for later, and streams it with appropriate auth headers.

Recording access is permission-gated: only roles with `calls.listen_recordings` can play. Every playback emits a `RecordingAccessed` event written to the audit log (who, when, which call). Compliance teams need this.

A `CallRecordingFetcher` action handles "pull and store" — given a call with a provider-hosted URL, downloads it (queued job), attaches to Media Library, flips `recording_source` to `upload`. Useful when the provider URL is short-lived.

#### Manual call logging

Agents can log calls that happened outside the system (e.g. on a personal phone): create a Call activity manually, fill duration/outcome/notes, optionally upload a recording file. No provider involvement.

---

### Telephony abstraction (click-to-call + call-center integration)

Mirror the PSP and Trading platform abstractions. Telephony providers are pluggable, configured per brand, and surface a uniform interface to the rest of the app.

#### Structure

```
app/Domain/Telephony/
  Contracts/
    TelephonyProvider.php             # core interface
    SupportsClickToCall.php           # capability interfaces
    SupportsInboundRouting.php
    SupportsRecording.php
    SupportsLiveStatus.php            # real-time presence/in-call status
    SupportsTransfer.php
    SupportsTranscription.php
    SupportsSms.php                   # SMS through same provider, optional
  Providers/
    ThreeCx/ThreeCxProvider.php
    Voiso/VoisoProvider.php
    Intercom/IntercomProvider.php
    Twilio/TwilioProvider.php         # add easily later
    Aircall/AircallProvider.php
    RingCentral/RingCentralProvider.php
  ProviderRegistry.php
  ProviderManager.php
  Events/
    CallInitiated.php
    CallStatusChanged.php
    CallCompleted.php
    RecordingReady.php
```

#### Interface contract

`TelephonyProvider`:
- `initiateCall(User $agent, string $destination, array $context = []): CallInitiationResult`
  Click-to-call: provider bridges the agent's device/extension to the destination number. Returns the provider-side call id and any client-side payload (e.g. a WebRTC token, or a SIP URI, or just an acknowledgement that the desk phone is ringing).
- `hangup(Call $call): void`
- `transfer(Call $call, string $destination): void` (capability-gated)
- `queryStatus(Call $call): CallStatus`
- `fetchRecording(Call $call): ?RecordingReference` (returns URL or downloads to disk depending on provider)
- `handleWebhook(Request $request): WebhookResult` (signature-verified; returns a normalized `TelephonyEvent`)
- `sendSms(User $agent, string $destination, string $body): SmsResult` (if `SupportsSms`)
- `capabilities(): array`

The provider does NOT touch the database directly. It returns normalized DTOs/events; the domain layer (`HandleTelephonyEvent` action) writes them to the `calls` table and dispatches application-level events.

#### Per-brand provider configuration

`telephony_configurations` table:
- `id`, `brand_id`, `provider_code`, `display_name`, `is_active`, `priority`
- `credentials_encrypted_json` (API keys, tenant URLs, etc.)
- `mode` (`sandbox` / `live`)
- `settings_json` (provider-specific: default outbound caller ID, recording-by-default flag, webhook secret, etc.)
- `eligibility_rules_json` — uses the Rule Engine (§11) to determine which **users** can use this provider (e.g. only sales team uses Voiso, support uses Intercom)

#### Per-user telephony settings

Each admin user has a `user_telephony_settings` row per telephony configuration they're enabled for:
- `user_id`, `telephony_configuration_id`
- `extension` / `sip_username` / `agent_id_in_provider`
- `credentials_encrypted_json` (per-user tokens if the provider issues them)
- `device_preference` (`webrtc` / `desk_phone` / `mobile_app` / `softphone`)
- `is_default` (the default provider for click-to-call when multiple are eligible)

Admin can manage these; users can also self-configure from their profile page.

#### Click-to-call UX

- Every phone number rendered in Filament (Lead, Client, Activity, anywhere) is wrapped in a `<x-call-button>` Blade component that, on click, dispatches a Livewire action.
- The action calls `TelephonyManager::for(user)->provider()->initiateCall(...)`, which:
  1. Creates a Call activity row in `queued` state, linked to the subject record, tagged with the agent and provider
  2. Calls the provider's `initiateCall()`
  3. Returns the provider response to the browser
- The browser handles the response based on `device_preference`:
  - `desk_phone` / `mobile_app` — the provider rings the agent's hardware; show a "Calling..." toast
  - `webrtc` — open a small floating call window (Livewire component) with mute/hangup/transfer controls, hooked to the provider's JS SDK if it ships one
- Webhooks from the provider update the Call status in real time. A Livewire/Echo broadcast pushes status updates to any open browser tabs viewing the call or the contact.
- On call completion, a modal prompts the agent to fill `outcome` and `disposition_notes` before the activity is considered closed. If the provider returns a recording URL/file, it's attached automatically.

#### Inbound calls

When an inbound call hits the provider, the webhook handler:
1. Looks up the caller's E.164 number against Lead and Client tables (matching across `phone`, `mobile`, and any additional phone fields including custom fields tagged as phone-type)
2. Creates a Call activity in `ringing` state, attached to the matched record (or unattached + flagged for manual association if no match)
3. Pops a notification to the routed agent (Filament real-time notification + optional browser desktop notification)
4. Streams subsequent status updates onto the same Call row

#### Webhooks

Routes: `/webhooks/telephony/{provider}` — signature-verified per provider, idempotent (uses provider event id), queue-backed processing via `ProcessTelephonyWebhook` job. Failed webhooks go to a dead-letter table for retry/inspection from a Filament admin page.

#### Reference implementation

Implement **one provider fully** as the reference. Recommend Twilio (most documented, sandbox-friendly) OR a Voiso stub if a Voiso sandbox is available — the brief explicitly names 3CX, Voiso, and Intercom, so add at minimum skeleton classes with clear `TODO: integrate with {Provider} API` markers and complete the contract interfaces for each. Webhook endpoint stubs and signature-verification stubs must exist for all named providers.

#### Out of scope (for v1, but design with these in mind)

- Predictive/power dialer
- IVR / call flow builder
- Call queues and ACD logic (delegate to the provider)
- Voicemail transcription (field exists, no implementation)
- Live call coaching / whisper / barge

### Tasks Kanban view

In the admin panel, the Tasks resource needs both:
- A standard table view (default Filament resource)
- A **Kanban view** (custom Filament Page) with columns = task status, cards draggable across columns, filters for assignee/team/priority/due date. Drag = status update via Action. Use a Filament v5 Kanban plugin or build with Livewire + AlpineJS Sortable.

---

## 8. Custom Fields + Layout Management

### Custom fields

Admins must be able to define custom fields on any first-class model (Lead, Client, Activity types, TradingAccount, Transaction, etc.). Build a `custom_fields` table:

- `id`, `brand_id` (nullable for global), `model_type`, `name` (machine), `label`, `type`, `config` (JSON), `validation_rules` (JSON), `default_value`, `is_required`, `is_visible_in_table`, `sort`, `section`, `column_span`

**Supported types must mirror every Filament field component**:
TextInput, Textarea, Select, MultiSelect, Checkbox, CheckboxList, Toggle, Radio, DatePicker, DateTimePicker, TimePicker, FileUpload, RichEditor, MarkdownEditor, ColorPicker, KeyValue, Repeater, Builder, TagsInput, Hidden, ToggleButtons, Slider, plus relation-based (BelongsTo select, MorphTo select).

Values stored in a `custom_field_values` table (polymorphic: `customizable_type`, `customizable_id`, `custom_field_id`, `value_json`). Build:
- A `HasCustomFields` trait that exposes `customField('name')` accessor
- A Filament form component that injects all relevant custom fields into create/edit forms based on model type and brand
- A Filament table column generator for custom fields flagged visible
- API serialization includes a `custom_fields` object
- Validation merges custom field rules into the standard request validation

### Layout management

Admins can manage **form layouts and table columns** per model per brand:
- `model_layouts` table: `id`, `brand_id` (nullable), `model_type`, `context` (form/table/infolist), `schema_json`, `is_default`
- Filament UI to drag-arrange sections, tabs, columns, set widths, hide/show fields (both core and custom), group into Sections/Tabs/Wizards
- Resources read the active layout and render dynamically — do not hardcode `form()->schema([...])` for the customizable models; build it from the layout

---

## 9. Client Onboarding (configurable)

Admins design onboarding experiences per brand. Onboarding is either:

- **Standalone forms** — one-page submission, or
- **Wizards** — multi-step Filament Wizard with progress, conditional branching, save-and-resume

Build:
- An `onboarding_flows` table: `id`, `brand_id`, `name`, `type` (form/wizard), `is_active`, `eligibility_rules_json` (uses the Rule Engine — §11), `schema_json` (the field definitions, sourced from the same custom-field type catalog as §8)
- A `client_onboarding_progress` table: tracks per-client step completion and last-saved state
- On the client portal, on first login (or whenever a new mandatory flow is published), the client is routed into the active onboarding flow before being allowed to use other portal features
- Admin UI: a flow builder (Repeater of steps, each with a Repeater of fields with type selector matching §8)
- Conditional logic: each field/step can have `visible_when` rules referencing prior answers
- Submitted onboarding data writes back to the Client model (mapped fields) + custom field values
- KYC document uploads handled via Media Library, with status workflow (pending → approved/rejected) by compliance role

---

## 10. Forms & Submissions (admin-defined questionnaires)

This is **distinct from onboarding** — generic forms admins create that clients fill in over the life of the relationship (e.g. appropriateness test, risk profile renewal, suitability questionnaire).

### Forms

- `forms` table: `id`, `brand_id`, `name`, `description`, `schema_json` (same field type catalog as §8), `is_active`, `visibility_rules_json`, `mandatory_rules_json`, `requires_approval` (bool), `approval_workflow_json`, `version`
- Versioning: editing a published form creates a new version; submissions reference the version they were filled against

### Visibility & mandatory rules (Rule Engine — see §11)

- **Visibility rules** decide which clients see a form in their portal
- **Mandatory rules** decide which clients are **blocked from using the portal** until the form is submitted (gate middleware on the portal)
- Both reuse the same Rule Engine

### Submissions

- `form_submissions` table: `id`, `form_id`, `form_version`, `client_id`, `brand_id`, `data_json`, `status` (draft → submitted → pending_approval → approved/rejected), `submitted_at`, `reviewed_by`, `reviewed_at`, `review_notes`
- Clients cannot submit a partially completed form — server-side validation enforces full completion against the form schema
- Submitted forms appear on the Client record in the admin panel under a "Forms" tab
- Approval workflow: configurable per form — single approver, multi-step (e.g. compliance → manager), auto-approve, etc. Use `spatie/laravel-model-states` for the state machine.
- Notifications to assigned reviewers on submission; notifications to client on approval/rejection

---

## 11. Rule Engine (shared by Forms, PSPs, and elsewhere)

A reusable, declarative rule evaluator that takes a JSON rule definition and a subject (Client, User, Partner, Transaction, InternalTransfer, PartnerPayout, or any registered subject type — see Subject types below) and returns a boolean.

Operators: `equals`, `not_equals`, `in`, `not_in`, `gt`, `gte`, `lt`, `lte`, `between`, `contains`, `starts_with`, `is_null`, `is_not_null`, `matches_regex`, `has_role`, `in_team`, `in_brand`, `custom_field_equals`, etc.

Group with `AND` / `OR` / `NOT` nesting.

Subject types are pluggable. Each consumer chooses a subject (e.g. the auto-approval engine uses a `TransactionRuleSubject` for deposit/withdrawal rules, a `PartnerRuleSubject` for partner-application/partner-payout rules; the form-visibility engine uses a `ClientRuleSubject`; the commission calculator uses a `TradeRuleSubject` or `TransactionRuleSubject` depending on the event). Each subject exposes its own attribute namespace.

Subject attributes available across the system (non-exhaustive): any core field on Client/User/Partner, any custom field, age (derived from DOB), country, **jurisdiction** (`client.jurisdiction_code`, `client.jurisdiction.metadata.{key}` — see §4), KYC status, verification level, trading volume, account balance, role(s), team(s), brand, days_since_registration, has_submitted_form(form_id), submission_status(form_id), client.has_event(name, window_days) from §17, partner.tier_level / partner.downline_size from §19, plus transaction-context, internal-transfer-context, partner-application-context, partner-payout-context, and trade-context attributes documented in the consuming sections. Register these via a `RuleAttribute` provider so new ones can be added without touching the engine.

Provide:
- A `RuleEvaluator` service: `evaluate(array $rule, Subject $subject): bool`
- A Filament form component (`RuleBuilder`) — drag-and-drop UI to construct rules visually (like a query builder), outputs the JSON; the editor filters available attributes based on the subject type configured for the consuming rule (so an admin editing a withdrawal-approval rule sees transaction attributes, while one editing a form-visibility rule sees client attributes only)
- Used by: form visibility, form mandatory gating, PSP eligibility, onboarding flow eligibility, telephony provider eligibility, document requirements, verification levels, account-type eligibility, account-type visibility rules, account-type permission overrides, account-type group-assignment rules, internal-transfer eligibility, **deposit/withdrawal/internal-transfer/partner-application/partner-payout auto-approval rules**, analytics segments, notification trigger eligibility, commission-plan eligibility and qualifying rules, commission-plan-rule conditions, and anywhere else "should this user see/do X" applies.

---

## 12. Documents, KYC & Client Verification

Documents are first-class records attached to **Clients** (not Leads — KYC happens after conversion). They drive client verification, which in turn gates trading, deposits, withdrawals, and other regulated actions.

### Document types (admin-configurable)

`document_types` table:
- `id`, `brand_id` (nullable for global types), `code` (machine, e.g. `passport`), `name`, `description`
- `category` enum: `identity` / `proof_of_address` / `financial` / `tax` / `corporate` / `other`
- `accepted_mime_types_json` (e.g. `['image/jpeg','image/png','application/pdf']`)
- `max_file_size_mb`
- `sides_required_json` — sides the client must upload (e.g. `['front','back']` for ID cards, `['front']` for passport, `['selfie']` as a separate type)
- `metadata_schema_json` — admin defines what metadata to capture per upload (issuing country, document number, issue date, expiry date) using the same field-type catalog as Custom Fields (§8)
- `expiry_handling` enum: `none` / `warn_before` / `auto_expire` (with `warn_days_before`)
- `auto_request_replacement_on_expiry` (bool)
- `version_strategy` enum: `keep_history` / `replace` — when a client re-uploads, do we keep old versions or overwrite?
- `is_active`

Seed common types per brand: Passport, National ID (front/back), Driver's License (front/back), Utility Bill, Bank Statement, Selfie, Source of Funds Declaration, W-8BEN, etc.

### Document requirements (rules-driven)

Which clients need which documents — and when — is rules-driven, not hardcoded.

`document_requirements` table:
- `id`, `brand_id`, `document_type_id`
- `eligibility_rules_json` — Rule Engine (§11). Which clients does this requirement apply to? (e.g. `country in [US, CA]` requires SSN/SIN doc; corporate clients require certificate of incorporation; high-tier clients require source-of-funds)
- `trigger` enum (extensible): `onboarding` / `pre_first_deposit` / `pre_first_withdrawal` / `pre_verification_level_X` / `periodic` / `on_demand` / `partner_application` (added in §19)
- `periodicity_days` (nullable — for `periodic`, e.g. proof of address every 180 days)
- `is_mandatory` (blocks the trigger action if missing/not approved)
- `sort_order` (display order in the portal)
- `instructions_html` (shown to client when prompted)

The onboarding flow (§9) reads applicable document requirements with `trigger=onboarding` for the current client and injects upload steps automatically. Other triggers gate other actions (see Verification below).

### Documents

`documents` table:
- `id`, `brand_id`, `client_id`, `document_type_id`
- `side` (e.g. `front` / `back` / `selfie` — nullable for single-side types)
- `source` enum: `client_upload` / `admin_upload` / `sumsub` / `onfido` / `veriff` / `manual_url`
- `media_id` (nullable — Spatie Media Library row when stored locally)
- `external_url` (nullable — for provider-hosted documents not yet pulled local)
- `external_provider`, `external_reference`, `external_payload_json` (raw provider data)
- `status` — state machine: `pending` → `under_review` → `approved` / `rejected` / `expired` / `replaced`
- `metadata_json` (issuing country, doc number, issue/expiry dates per the type's metadata schema)
- `issued_at`, `expires_at`
- `uploaded_at`, `reviewed_at`, `reviewed_by` (user_id), `review_notes`
- `rejection_reason_code`, `rejection_reason_text`
- `replaces_document_id` (nullable — points to the previous version when re-uploaded)
- `current_version` (bool — only one current version per `(client, type, side)`)
- timestamps, soft deletes

State transitions emit events: `DocumentUploaded`, `DocumentApproved`, `DocumentRejected`, `DocumentExpired`. Subscribers include the verification re-evaluator (below) and notification senders.

### Storage & access

- Locally stored documents use Media Library on a `documents` collection with a private S3 disk
- Playback/preview via signed temporary URLs through a `DocumentPreviewController`
- Provider-hosted documents are previewed via a proxy route that uses the provider's API to fetch a fresh temporary URL each time
- A `PullDocumentToStorage` queued job can promote an external document to local storage (used when retention requires local copies for compliance)
- Strict permissions: `documents.view`, `documents.download`, `documents.review`, `documents.delete` — separate from generic resource permissions because document access is more sensitive than the parent record
- Every preview/download is audit-logged via `spatie/laravel-activitylog` (who, when, which doc, IP)

### Review workflow

- Compliance role has a Filament dashboard widget "Pending Document Reviews" with bulk-approve/reject actions
- A document review page shows: the file/preview, the client's other docs side-by-side, the captured metadata, the client's profile, prior rejections, and any KYC provider verdicts (see below)
- Rejection requires a reason code (admin-configurable list of rejection reasons per type) and free-text notes
- Approval requires (configurable per type) confirming the captured metadata
- When the configured KYC provider has already verified a document, admins can one-click accept the provider's verdict

---

### KYC Provider abstraction

Mirror the pattern used for PSP, Trading, and Telephony. KYC providers are pluggable, configured per brand, accessed through a uniform interface.

```
app/Domain/Kyc/
  Contracts/
    KycProvider.php                 # core interface
    SupportsApplicantSync.php       # capability interfaces
    SupportsDocumentSync.php
    SupportsLivenessCheck.php
    SupportsAddressVerification.php
    SupportsAmlScreening.php        # PEP / sanctions screening
    SupportsWebhooks.php
    SupportsHostedFlow.php          # provider-hosted SDK/widget URL
  Providers/
    Sumsub/SumsubProvider.php
    Onfido/OnfidoProvider.php
    Veriff/VeriffProvider.php       # add easily later
    Jumio/JumioProvider.php
    ShuftiPro/ShuftiProProvider.php
  ProviderRegistry.php
  ProviderManager.php
  Mappers/
    DocumentTypeMapper.php          # maps our type codes ↔ provider's type codes
    StatusMapper.php                # maps provider statuses ↔ our document/applicant statuses
  Events/
    ApplicantCreated.php
    ApplicantStatusChanged.php
    DocumentSynced.php
    DocumentVerdictReceived.php
```

#### Interface contract

`KycProvider`:
- `createOrSyncApplicant(Client $client): ApplicantResult` (creates the applicant in the provider, or syncs an existing one if our `external_reference` is already set on the client)
- `getApplicantStatus(Client $client): ApplicantStatus` (returns normalized status: `init` / `pending` / `approved` / `rejected` / `on_hold` / `expired`)
- `listDocuments(Client $client): array` (provider's view of documents — list with type, status, urls)
- `syncDocuments(Client $client): SyncResult` (pull all provider documents into our `documents` table — creates/updates rows, maps types via `DocumentTypeMapper`, statuses via `StatusMapper`, sets `source` to the provider code, populates `external_*` fields)
- `uploadDocument(Client $client, Document $document): UploadResult` (optional — push a locally-uploaded doc into the provider)
- `requestVerification(Client $client, array $documentTypeCodes = []): VerificationRequest` (kick off verification for specific docs or the full applicant)
- `getHostedFlowUrl(Client $client, array $context = []): string` (returns a signed URL or token for embedding the provider's SDK/widget — for clients to complete KYC inside the portal)
- `handleWebhook(Request $request): WebhookResult` (signature-verified, returns a normalized `KycEvent`)
- `runAmlScreening(Client $client): AmlResult` (if `SupportsAmlScreening` — returns PEP/sanctions/adverse-media hits)
- `capabilities(): array`

##### Optional screening-bundling contract — `BundlesScreeningResults`

KYC providers that include sanctions/PEP/adverse-media screening as part of their KYC offering (Sumsub, Onfido by default; others configurable) implement an additional interface so their results feed directly into §24 Compliance & Risk Monitoring without separate provider calls:

```
interface BundlesScreeningResults {
    public function getSupportedBundledScreeningTypes(): array;  // any of: sanctions, pep, adverse_media
    public function extractSanctionsResults(KycSubmissionResult $r): ?ScreeningExtractionPayload;
    public function extractPepResults(KycSubmissionResult $r): ?ScreeningExtractionPayload;
    public function extractAdverseMediaResults(KycSubmissionResult $r): ?ScreeningExtractionPayload;
}
```

When the brand's compliance config (§24 `screening_configurations`) declares `data_source = kyc_bundled` for any screening_type, the `HandleKycEvent` action invokes the matching `extract*Results()` method on the KYC adapter after persisting the KYC event itself. The returned `ScreeningExtractionPayload` (findings_summary, matches[], raw payload for audit) lands in §24's `screening_records` + `screening_matches` tables in normalized form. This is the **default path** for most brands — screening is a by-product of KYC, not a separate operation.

KYC providers that don't bundle screening (manual document review, or KYC providers that focus only on identity verification) simply don't implement `BundlesScreeningResults`. The brand then configures standalone screening providers or CRM-internal sanctions screening per §24.

The provider does NOT directly mutate database state. It returns DTOs. A `HandleKycEvent` action persists them.

#### Per-brand provider configuration

`kyc_configurations` table:
- `id`, `brand_id`, `provider_code`, `display_name`, `is_active`, `priority`
- `mode` enum: `sandbox` / `live`
- `credentials_encrypted_json` (API keys, app tokens, webhook secrets)
- `settings_json` — provider-specific config (level/flow name in the provider, default required documents, fixed redirect URLs, etc.)
- `eligibility_rules_json` — Rule Engine (§11) — which clients are routed to which provider (e.g. EU clients → Sumsub, US clients → Onfido). When multiple are eligible, `priority` decides.
- `auto_pull_documents` (bool) — pull synced docs into local storage automatically
- `auto_apply_verdicts` (bool) — when the provider approves a doc, automatically mark our `documents.status = approved` instead of leaving for human review
- `kyc_address_mismatch_policy` enum: `flag_for_admin_review` (default) / `auto_overwrite_with_kyc_address` / `prompt_client_to_confirm` — controls how the system reconciles a client-stated residential address with the address extracted from a verified ID document per §6 Address. `auto_overwrite_with_kyc_address` is the most aggressive (replaces stated address silently with audit trail in `activity_log`); brands that trust their KYC provider's extracted addresses use this to minimize friction; brands operating in regions where ID-document address fields are unreliable should stay on `flag_for_admin_review`.
- `webhook_endpoint_path` (computed, not stored — `/webhooks/kyc/{provider}`)

#### Sync flows

Two modes, mix-and-match per brand:

**Mode A — Client uses provider's hosted SDK/widget:**
1. Portal "Verify Your Identity" page calls `KycManager::for(brand)->provider()->getHostedFlowUrl(client)` and embeds the provider's iframe/SDK
2. Client uploads documents directly to the provider
3. Provider webhooks fire; `HandleKycEvent` syncs documents and applicant status to our DB
4. Verification re-evaluator runs (see below)

**Mode B — Client uploads via our portal, we push to provider:**
1. Client uploads document via our portal (stored locally via Media Library)
2. `PushDocumentToKyc` job calls `provider->uploadDocument(client, document)`
3. Provider processes asynchronously; webhook returns verdict; our document status updates

A scheduled `SyncKycProvider` job (per brand, per active provider) runs nightly as a safety net to reconcile state in case webhooks were missed — calls `syncDocuments()` and `getApplicantStatus()` for all clients with provider applicants.

#### Webhooks

Routes: `/webhooks/kyc/{provider}` — signature-verified, idempotent (uses provider event id), queue-backed via `ProcessKycWebhook`. Failed webhooks land in a dead-letter table inspectable from a Filament admin page.

#### Reference implementation

Implement **Sumsub fully** as the reference (broker-industry standard; rich sandbox). Implement **Onfido** to the same depth if scope allows; otherwise ship Onfido as a working skeleton with the interface complete and clear `TODO` markers around the actual API calls. Webhook signature verification must be real, not stubbed, for both — that's the security boundary.

---

### Client verification

Verification is a derived status on the Client, computed from approved documents plus optional rules.

#### Verification levels (admin-configurable)

`verification_levels` table:
- `id`, `brand_id`, `code` (e.g. `tier_1`, `tier_2`, `full_kyc`, `enhanced_dd`), `name`, `description`
- `sort_order` (lower = lower tier; clients progress upward)
- `requirements_json` — list of clauses, each:
  ```json
  {
    "document_type_code": "passport",
    "side": "front",
    "must_not_be_expired": true,
    "expires_within_days_acceptable": null,
    "additional_rules": { /* Rule Engine subtree, e.g. require metadata.issuing_country = client.country */ }
  }
  ```
- `eligibility_rules_json` — Rule Engine — which clients can reach / are required to reach this level
- `aml_screening_required` (bool — if true, client must have a clean or reviewed AML screening result)
- `auto_promote` (bool) — when requirements are met, automatically set client to this level
- `post_promotion_actions_json` — declarative actions on promotion: enable trading, raise deposit cap, send notification, fire webhook, etc.
- `is_active`

#### Client verification fields

On the `clients` table:
- `verification_level_id` (nullable — current level achieved)
- `verification_status` enum: `unverified` / `in_progress` / `pending_review` / `verified` / `rejected` / `expired`
- `verified_at`, `verified_by` (user_id or null if auto)
- `next_review_due_at` (for periodic re-verification)

#### Verification engine

A `VerificationEvaluator` service:
- Input: a Client
- For each `verification_level` ordered by `sort_order` desc (highest first):
  - Check `eligibility_rules` — does this client even qualify for this level?
  - For each requirement clause, verify a matching `document` exists with `status=approved`, `current_version=true`, expiry rules satisfied, and additional rule subtree passing
  - If all clauses pass AND `aml_screening_required` is satisfied — the client qualifies for this level
- Set the client to the highest level for which they qualify
- If level changed and `auto_promote=true`, dispatch `ClientVerificationLevelChanged` event and execute `post_promotion_actions`
- If level dropped (e.g. document expired), trigger appropriate downstream effects (block trading, request re-upload)

The evaluator runs:
- On every document state change (subscriber to `DocumentApproved`, `DocumentRejected`, `DocumentExpired`, etc.)
- On every AML screening verdict
- On a daily scheduled job (catches `expires_at` rollovers)
- On-demand via an admin action

#### Gating actions on verification

Other modules consume verification level:
- **Transactions** — minimum verification level configurable per PSP and per amount threshold
- **Trading** — account opening and leverage changes can require a level
- **Withdrawals** — almost always require full KYC; configurable per brand
- **Forms** — verification level can appear as a Rule Engine attribute for form visibility/mandatory gates

Expose `verification_level` and `verification_status` as Rule Engine attributes so any rule anywhere in the system can reference them.

---

## 13. Transactions + PSP Abstraction

### Transactions

- `transactions` table: `id`, `brand_id`, `client_id`, `trading_account_id` (nullable), `type` (`deposit` / `withdrawal` / `internal_transfer` / `bonus` / `bonus_revoked` / `correction`), `affects_bucket` (enum: `balance` / `credit` — defaults from type; admins can override for `correction`), `psp_id` (nullable for non-PSP entries), `internal_transfer_id` (nullable FK — set on the two legs of an internal transfer, see subsection below), `amount`, `currency`, `amount_in_base`, `base_currency`, `fx_rate`, `fee`, `status` (state machine: pending → processing → completed / failed / cancelled / refunded), `external_reference`, `payload_in_json`, `payload_out_json`, `requested_at`, `completed_at`, `idempotency_key`, audit fields

The `affects_bucket` column makes the platform-side operation explicit: `balance` triggers `balanceIn`/`balanceOut` on the trading platform, `credit` triggers `creditIn`/`creditOut`. See the type→operation mapping table in §15.

State machine via `spatie/laravel-model-states`. All state transitions emit events for downstream (notifications, balance updates, accounting export).

### PSP abstraction

A pluggable Payment Service Provider system. Build:

```
app/Domain/Payments/
  Contracts/
    PaymentGateway.php           # interface: deposit, withdraw, refund, status, webhookHandle
    SupportsHostedCheckout.php   # capability interfaces
    SupportsRefunds.php
    SupportsRecurring.php
  Gateways/
    Stripe/StripeGateway.php
    Payabl/PayablGateway.php
    Zotapay/ZotapayGateway.php
    Neteller/NetellerGateway.php
    Skrill/SkrillGateway.php     # add easily later
  GatewayRegistry.php            # resolves gateway by code
  GatewayManager.php             # factory using config + DB-stored credentials
```

The `PaymentGateway` interface contract:
- `initiateDeposit(Transaction): GatewayResponse` (redirect URL / iframe / token)
- `initiateWithdrawal(Transaction): GatewayResponse`
- `queryStatus(Transaction): GatewayStatus`
- `handleWebhook(Request): WebhookResult` (verifies signature, returns normalized event)
- `supportedCurrencies(): array`
- `supportedCountries(): array`
- `capabilities(): array`

Implement Stripe end-to-end as the reference; stub the others with the same interface and clearly TODO'd integration points. Webhook routes per gateway under `/webhooks/payments/{gateway}`, signature-verified.

### PSP configuration (admin)

`psp_configurations` table: `id`, `brand_id`, `gateway_code`, `display_name`, `credentials_encrypted_json`, `mode` (sandbox/live), `is_active`, `priority`, `eligibility_rules_json`, `min_deposit`, `max_deposit`, `min_withdrawal`, `max_withdrawal`, `allowed_currencies_json`, `fee_config_json`, `display_logo_path`

Admin panel:
- CRUD for PSP configurations per brand
- Rule Engine used for eligibility (which clients can use this PSP)
- Limit configuration (min/max per type)
- Encrypted credential storage (Laravel encrypter)
- Test connection action

Client portal:
- "Deposit" / "Withdraw" pages list only PSPs the client is eligible for (rules + currency match + limits)
- Selecting a PSP and amount initiates a transaction and either redirects or renders the gateway's UI

### Internal transfers (between a client's own accounts)

A client can move funds between their own trading accounts. This is **strictly same-client only** — there is no concept of transferring to another client's account from the portal.

#### Why it deserves its own model

An internal transfer is not "two transactions that happen to share a client." It's a single business operation with atomic semantics — if the credit leg fails after the debit leg succeeded, the system must compensate. Making the transfer a first-class entity (with two child transactions linked back to it) gives us one place to anchor the state machine, the FX context, the eligibility check, the audit trail, and the rollback logic.

#### `internal_transfers` table

- `id`, `brand_id`, `client_id`
- `source_account_id`, `destination_account_id` (both FK to `trading_accounts`, must belong to the same `client_id`, must not be equal)
- `source_amount`, `source_currency`
- `destination_amount`, `destination_currency`
- `fx_rate` (nullable — populated when source_currency ≠ destination_currency), `fx_rate_source` (which provider was used — see §14), `fx_quoted_at`
- `source_bucket` enum (`balance` / `credit`)
- `destination_bucket` enum (`balance` / `credit`)
- `fee_amount`, `fee_currency`, `fee_charged_to` enum (`source` / `destination` / `none`)
- `status` — state machine: `requested` → `validated` → `source_debited` → `destination_credited` → `completed`, with `failed` and `reversed` terminal states
- `source_transaction_id`, `destination_transaction_id` (FK to `transactions`, populated as legs execute), `reversal_transaction_id` (nullable — the compensation transaction if rollback occurred)
- `initiated_by_type` enum (`client` / `admin`), `initiated_by_id` (polymorphic to clients or users), `notes`
- `idempotency_key`, `requested_at`, `completed_at`, `failed_at`, `failure_reason`
- timestamps, soft deletes

#### State machine semantics

A queued `ExecuteInternalTransferJob` walks the state machine:

1. **requested → validated** — synchronous pre-flight: source and destination belong to same client, both active, amount > 0, source has sufficient funds in `source_bucket`, eligibility rules pass, daily/transfer limits not exceeded, currency conversion (if any) succeeded and is within stale-rate tolerance. On failure → `failed`, nothing is touched on the platform side.
2. **validated → source_debited** — call `balanceOut` (or `creditOut`) on the source platform with the transfer's idempotency key. Create the `source_transaction_id` row. On failure → `failed`, nothing further.
3. **source_debited → destination_credited** — call `balanceIn` (or `creditIn`) on the destination platform with a derived idempotency key. Create the `destination_transaction_id` row. **On failure here**, automatically dispatch a `ReverseInternalTransferJob` that calls `balanceIn` on the source for the original amount with a clearly-marked reversal comment, creates `reversal_transaction_id`, transitions to `reversed`. This is the only path that touches the platform twice in compensation.
4. **destination_credited → completed** — finalize, emit `InternalTransferCompleted` event.

Every platform call uses an idempotency key derived deterministically from `internal_transfers.id` plus the leg name, so retries from job failure don't double-apply.

#### Cross-currency transfers

Allowed when the brand permits it. When `source_currency ≠ destination_currency`:
- The `CurrencyConverter` (§14) provides the rate at the moment of validation
- The rate is locked at `fx_quoted_at` for the duration of the transfer (the validation → completion window is short — seconds, not minutes — so a held quote is fine)
- The rate, source, and quote timestamp are stored on the transfer for audit
- Optional configurable markup per brand (a spread % added to the quoted rate; defaults to 0)

#### Cross-platform transfers

When source and destination are on different platforms (e.g. MT5 → cTrader), the same flow applies — the platform abstraction makes this transparent. Both platforms must implement `SupportsBalanceOps` (or `SupportsCreditOps` for credit-bucket transfers). The state machine handles the latency of two separate platform round trips.

#### Bucket rules (balance vs credit)

Defaults, all overridable per brand:
- `balance → balance` — allowed by default
- `credit → credit` — **disallowed by default** (bonus credit usually carries terms tied to the account it was granted on; moving it would break those). Brands can enable per-account-type if their bonus terms permit.
- `balance → credit` and `credit → balance` — disallowed (would either create or destroy bonus value, which should go through proper bonus grant/revoke flows)

#### `internal_transfer_settings` (per-brand config)

- `is_enabled` (bool)
- `eligibility_rules_json` — Rule Engine (§11) — which clients can initiate transfers (e.g. require verification level ≥ Tier 1)
- `allow_cross_currency` (bool)
- `allow_cross_platform` (bool)
- `allowed_bucket_combinations_json` (defaults above; overridable)
- `min_amount_in_base`, `max_amount_in_base` (in the brand's base currency, converted at quote time for the check)
- `daily_count_limit`, `daily_amount_limit_in_base` (per client)
- `fee_config_json` (flat / percentage / tiered / none, plus `charged_to` default)
- `fx_markup_percent` (default 0)

#### Admin panel

- Filament resource for `InternalTransfer` — list with filters by client, accounts, status, date; detail view with the state machine timeline and both linked transactions
- Admin-initiated transfer action — admin can move funds between any two accounts of the same client (subject to the same state machine; bypassing eligibility/limit rules requires an `internal_transfers.override` permission and writes an explicit audit reason)
- Manual reverse action on completed transfers (creates a new transfer in the opposite direction tagged as reversal — does not retroactively edit the original)
- Brand settings page for `internal_transfer_settings` with the Rule Engine builder

#### Client portal

- "Transfer Funds" page lists the client's active accounts as source/destination dropdowns (the same account can't be both)
- Live conversion preview when currencies differ (shows rate, fee, destination amount)
- Confirmation step before dispatch
- Transfer history with status and timestamps
- Real-time status updates via Echo when the state machine progresses

#### Transactions table linkage

The two legs are normal `transactions` rows with `type = internal_transfer` and `affects_bucket` set per leg. They additionally carry `internal_transfer_id` (FK) so reports and reconciliation can recognize them as paired and avoid double-counting in volume calculations. Add this column to the `transactions` table schema in addition to the fields listed earlier in §13.

### Auto-approval engine (deposits, withdrawals, internal transfers)

Three money-moving operations need the same decision: should this go through automatically, get held for human review, or be auto-rejected? Building one engine that all three use keeps the logic auditable, lets compliance teams reason about one set of rules, and avoids three slightly-different ad-hoc gates.

#### Where it sits in the state machines

Each operation hits the engine at the same conceptual point: after pre-flight validation passed but before any irreversible action.

- **Deposit** — PSP webhook arrives → transaction `processing` → engine runs → `auto_approve` continues to `balanceIn` and `completed`; `manual_review` parks at `pending_approval` (platform not credited yet); `auto_reject` triggers PSP refund flow and ends at `refunded`. The money has physically arrived, but crediting the trading account is held.
- **Withdrawal** — client requests → transaction `pending` → engine runs → `auto_approve` continues to `balanceOut` + PSP payout; `manual_review` parks at `pending_approval`; `auto_reject` ends at `failed` with reason.
- **Internal transfer** — `requested → validated` succeeds → engine runs → `auto_approve` continues to `source_debited`; `manual_review` parks the transfer at `pending_approval`; `auto_reject` ends at `failed`.

The engine never directly mutates platform state — it only decides which way the state machine continues.

#### `approval_rules` table

A single table covers every approvable operation type:

- `id`, `brand_id`
- `operation_type` enum — **extensible**; v1 ships with `deposit` / `withdrawal` / `internal_transfer`, and §19 adds `partner_application` / `partner_payout`. New operation types register their subject attributes via the same `RuleAttribute` provider mechanism (§11) so the rule editor immediately works for them.
- `name`, `description`
- `priority` integer (lower = evaluated first)
- `conditions_json` — Rule Engine subtree (§11)
- `decision` enum: `auto_approve` / `auto_reject` / `manual_review`
- `reviewer_role` (nullable — e.g. `compliance`, `finance`, `manager`; used when `decision = manual_review`)
- `review_priority` enum: `low` / `normal` / `high` / `urgent` (drives queue ordering)
- `sla_hours` (nullable — when set, breach raises an alert)
- `reason_code`, `reason_message` (shown in the audit trail and to the client when applicable)
- `requires_multi_approval` (bool, see Multi-step approval below)
- `multi_approval_chain_json` (ordered list of `{role, sla_hours}` steps)
- `is_active`
- timestamps

Per-brand, per-operation, the rules are walked in priority order and **first match wins**. If no rule matches, the per-brand `default_decision` for that operation type applies (configurable per brand under settings; recommended defaults: deposits → `auto_approve`, withdrawals → `manual_review`, internal transfers → `auto_approve`, partner applications → `manual_review`, partner payouts → `manual_review`).

A typical configuration for withdrawals might look like:

| Priority | Conditions                                                          | Decision      | Reviewer    | Notes                                  |
| -------- | ------------------------------------------------------------------- | ------------- | ----------- | -------------------------------------- |
| 10       | `client.aml_flag = true`                                            | manual_review | compliance  | Always hand-review AML-flagged         |
| 20       | `amount_in_base > 10000`                                            | manual_review | finance     | High-value reviews                     |
| 30       | `client.verification_level < tier_2`                                | auto_reject   | —           | Insufficient KYC                       |
| 40       | `client.unmet_bonus_turnover_amount > 0`                            | auto_reject   | —           | Bonus terms not met                    |
| 50       | `hours_since_last_deposit < 72 AND withdrawal_method != deposit_method` | manual_review | compliance | Chargeback-risk window                 |
| 60       | `amount_in_base <= 500 AND client.days_since_registration >= 30`    | auto_approve  | —           | Trusted small withdrawals              |
| 100      | (fallback — no conditions)                                          | manual_review | finance     | Catch-all: review when nothing matches |

Rule maintenance happens through a Filament page per operation type — drag-to-reorder priority, RuleBuilder component (§11) for conditions, immediate "test against client" preview.

#### Subject attributes exposed to the Rule Engine

The engine needs richer context than the existing client attributes. Register these via the `RuleAttribute` provider mechanism from §11 so they're available to any rule (not just approval rules):

**Common to all operations:**
- `amount`, `currency`, `amount_in_base`, `operation_type`
- `client.*` — all existing client attributes (verification_level, country, KYC status, registration date, custom fields, etc.)
- `client.aml_flag`, `client.aml_last_screened_at`
- `client.days_since_registration`
- `client.deposits_total_lifetime_in_base`, `client.deposits_count_lifetime`
- `client.withdrawals_total_lifetime_in_base`, `client.withdrawals_count_lifetime`
- `client.deposits_today_count`, `client.deposits_today_total_in_base`
- `client.withdrawals_today_count`, `client.withdrawals_today_total_in_base`
- `client.withdrawals_pending_count`
- `client.last_deposit_at`, `client.last_withdrawal_at`
- `client.hours_since_last_deposit`, `client.hours_since_last_withdrawal`
- `client.has_recent_chargeback` (boolean, configurable window)
- `account.balance`, `account.credit`, `account.equity`, `account.open_positions_count`, `account.open_positions_value_in_base`

**Deposit-specific:**
- `psp_code`, `psp_country`, `psp_returned_cardholder_name`, `psp_country_matches_profile` (boolean)
- `is_first_deposit` (boolean)
- `deposit_method_was_used_before` (boolean)

**Withdrawal-specific:**
- `withdrawal_method`, `matches_deposit_method` (boolean — anti-money-laundering check)
- `amount_within_deposit_history` (boolean — true when withdrawal amount ≤ sum of completed deposits via same method)
- `client.unmet_bonus_turnover_amount` (sum of credit-bucket amounts whose turnover terms aren't satisfied)
- `client.unmet_bonus_turnover_count`

**Internal-transfer-specific:**
- `source_account.*`, `destination_account.*` (currency, balance, credit, age in days, account type)
- `is_cross_currency` (boolean), `is_cross_platform` (boolean)
- `fx_rate_age_seconds`

**Partner-application-specific** (registered when partners ship in §19):
- `applicant_client.*` — full client attributes of the applying client
- `applicant.expected_referral_volume`, `applicant.target_markets`, `applicant.business_type` (from the partner application form)
- `referring_partner_id` (if the applicant was referred by an existing partner — important for sub-IB chains)
- `applicant_kyc_complete` (boolean)

**Partner-payout-specific** (registered when partners ship in §19):
- `payout.amount_in_base`, `payout.period_days`, `payout.includes_clawback`
- `partner.*` — all partner attributes (tier_level, downline_size, lifetime totals, last_payout_at, days_since_first_commission)
- `partner.has_unresolved_clawback` (boolean)
- `partner.payout_method`, `partner.payout_destination_country`

Computing these on every approval check can be expensive — implement them as lazy resolvers on a `TransactionRuleSubject` value object (or `PartnerRuleSubject` for partner ops; same lazy-resolver pattern) that caches each attribute the first time it's accessed during a single evaluation. For aggregate metrics, use Redis-cached counters with appropriate TTLs (1 minute for "today" aggregates, longer for lifetime).

#### Manual review queue

A Filament page `Approvals` in the admin panel, scoped to the current brand tenant:

- Tabs per operation type registered with the engine: Deposits / Withdrawals / Internal Transfers / Partner Applications / Partner Payouts (and future types automatically add their own tab), each with separate counts in the navigation badge
- Filters: reviewer role (default to roles the current user holds), priority, SLA-breached, client search, date range, amount range
- Columns: client (with link), amount + currency, applied rule (name), priority, queued duration, SLA status (green/amber/red)
- Row actions: Approve (with optional notes), Reject (reason required), Reassign (to another reviewer/role)
- Bulk actions: bulk-approve (with confirmation showing aggregate amounts), bulk-reject (single reason applied to all)
- Detail drawer showing: full transaction context, client snapshot, the rule that fired (and all rules that were evaluated for transparency), aggregate stats from the rule subject, previous reviews of similar transactions by the same client
- Real-time updates via Echo so reviewers don't act on stale rows

#### Multi-step approval

When a rule's `requires_multi_approval = true`, the operation must pass an ordered chain of reviewer roles. Persist progress in an `approval_review_steps` table:

- `id`, `approvable_type`, `approvable_id` (polymorphic to transaction or internal_transfer), `step_index`, `role_required`, `decision` (`approved` / `rejected` / `pending`), `decided_by_user_id`, `decided_at`, `notes`, `sla_hours`

Walking the chain: when step N is `approved`, step N+1 becomes active and visible to that role. If any step rejects, the whole operation is rejected. Each step has its own SLA. Use case: a $50k withdrawal that needs compliance → finance director → CEO sign-off.

#### Per-brand configuration

`approval_settings` (one row per brand per operation type):
- `default_decision` (fallback when no rule matches)
- `notify_client_on_decision` (bool, with per-decision templates editable)
- `notify_reviewers_channels_json` (which channels — DB, email, Slack — to fire when an item arrives in queue)
- `sla_default_hours`
- `reviewer_role_pool_json` (which roles can be assigned as `reviewer_role` — guards the rule editor against typos)

#### Approval audit

Every decision (auto or manual) writes to `approval_decisions`:
- `approvable_type`, `approvable_id`
- `decision` (auto_approve / auto_reject / manual_review / approved / rejected)
- `decided_at`, `decided_by_user_id` (null for auto), `decision_source` (`auto_rule` / `manual` / `multi_step`)
- `applied_rule_id` (nullable — the rule that fired, when auto)
- `evaluated_rules_json` (snapshot of all rules considered with pass/fail per condition — invaluable for debugging "why didn't this auto-approve")
- `subject_snapshot_json` (the attribute values at decision time — so historical decisions stay reproducible even if client state changes later)
- `reason_code`, `notes`

Activity log via `spatie/laravel-activitylog` cross-references this for the audit history tab on each transaction.

#### Events

- `OperationAutoApproved`, `OperationAutoRejected`, `OperationQueuedForReview`
- `OperationManuallyApproved`, `OperationManuallyRejected`
- `OperationSlaBreached` (scheduled monitor)

Notification senders, client-facing status updates, and downstream integrations subscribe to these.

#### Why not fold this into PSP/transfer state machines directly

Tempting, but a mistake: the decision logic lives across operations, and brand admins want to manage rules once per concept ("how do we approve withdrawals") rather than learn a different config screen for every operation type. Keeping the engine separate also means a future operation type (bonus grants, account closures with balance return, etc.) plugs in by registering its operation_type and subject attributes without changes to the engine itself.

---

## 14. Currencies & Conversion

- `currencies` table: code (ISO 4217), name, symbol, decimals, is_active, is_crypto (bool — design with crypto in mind but optional)
- `exchange_rates` table: from_currency, to_currency, rate, source, fetched_at, is_active
- Sources are pluggable behind an `ExchangeRateProvider` interface:
  - `DatabaseProvider` (admin-entered manual rates)
  - `ECBProvider`, `OpenExchangeRatesProvider`, `FixerProvider`, `CoinGeckoProvider` (crypto) — implement at least two, stub others
- A scheduled job pulls rates per active provider per brand setting
- A `CurrencyConverter` service: `convert(amount, from, to, at_time = now): Money` chooses the configured source per brand
- All Transactions store both the original amount/currency AND the converted amount in the brand's base currency at time of completion, with the rate used

---

## 15. Trading Accounts + Platform Abstraction

### Trading account types (configurable)

Account types are the central concept clients see when opening a new trading account — they bundle together a platform server, a set of platform-defined groups, leverage options, currency options, account-opening behavior, visibility, eligibility, and per-action permissions. One account type maps to one platform server but **many platform groups**, and a rules engine decides which specific group a newly-opened account is assigned to.

#### `account_types` table

- `id`, `brand_id`
- `platform_configuration_id` (FK — the specific platform server this account type runs on, e.g. "MT4 Real 5")
- `name` (e.g. `Standard+`, `ECN`, `Pro`)
- `code` (machine identifier, unique per brand)
- `description`
- `kind` enum: `live` / `demo`
- `subtype` integer (the "/1", "/2" suffix used for categorization — purpose admin-defined)
- `priority` integer (used for tie-breaking and sort)
- `display_order` integer (portal ordering)
- `default_leverage` integer, `allowed_leverages_json` (e.g. `[1, 2, 5, 10, 20, 30, 50, 100, 200, 400, 500, 1000]`)
- `allowed_currencies_json` (subset of brand currencies)
- `min_deposit`, `max_deposit` (nullable, in base currency)
- `opening_strategy` enum: `auto` / `auto_until_limit_then_approval` / `manual_approval` / `closed`
- `auto_open_limit` (nullable integer — when strategy is `auto_until_limit_then_approval`, how many can be opened automatically per client before falling back to approval)
- `show_credentials_after_creation` (bool — whether to display platform login/password to the client immediately after account creation)
- `login_range_start`, `login_range_end` (nullable — for platforms where logins are pre-allocated rather than assigned by the platform itself)
- `is_excluded_from_reports` (bool)
- `lots_stats_divider` (decimal, default 1.0 — for normalizing volume reporting when an account type uses non-standard lot sizes)
- `financial_stats_divider` (decimal, default 1.0 — for normalizing money reporting when an account type uses cents/micro-units)
- `is_active` (bool)
- `eligibility_rules_json` — Rule Engine subtree gating who can have this account type at all (rougher gate than visibility rules below; controls whether the type even appears as a candidate in the portal)
- timestamps

#### Visibility rules (decision-table, per account type)

"Who sees this account type when opening a new account." Modeled the same way as the auto-approval engine (§13) — priority-ordered, first-match-wins decision table:

`account_type_visibility_rules` table:
- `id`, `account_type_id`
- `priority` integer
- `name` (admin-readable label, e.g. "Show to referral campaign 4")
- `conditions_json` — Rule Engine subtree
- `outcome` enum: `visible` / `invisible`
- `is_active`

Evaluation per client (when listing account types in the portal new-account flow): walk in priority order, first matching rule's outcome decides. Fallback when no rule matches: invisible. UX in the screenshot uses labels `Extra High` / `High` / `Low` for priority bands — replicate this via a `priority_band` view-helper without changing the underlying integer priority.

This composes with `eligibility_rules_json`: a client must pass eligibility *and* resolve to `visible` to see the account type. Eligibility is the floor; visibility is the targeting overlay (campaigns, A/B, special offers).

#### Permissions (per account type)

The screenshot shows a Verified / Unverified grid of actions. Model as:

`account_type_permissions` table:
- `id`, `account_type_id`
- `action` enum: `open` / `deposit` / `withdraw` / `transfer_in` / `transfer_out` / `view_trading_history` / `request_swap_free` / `request_leverage_change` / `change_trading_password` / `change_investor_password`
- `unverified_value` enum: `allowed` / `denied` / `disabled` (`disabled` = hidden from UI; `denied` = visible but blocked with a message)
- `verified_value` enum: `allowed` / `denied` / `disabled`
- `rules_json` — optional Rule Engine override (when present, takes precedence over the simple verified/unverified flags — used for cases like "only allowed if country in EU" or "only if verification_level ≥ tier_2")

The simple verified/unverified split covers ~90% of configurations; the rules override handles the rest without forcing every admin to learn the rules UI for the common cases. The Filament form uses a grid for the simple flags and a collapsible "Advanced: rule-based override" section for the rules.

These permissions compose with brand-level operation rules (PSP eligibility from §13, withdrawal approval rules from the auto-approval engine) — both must allow the action. The account-type permission is the **per-product gate**; the brand-level rules are the **per-operation gate**. An action passes only when both agree.

#### Platform groups & group-assignment rules

Each trading platform exposes "groups" — server-side configurations that define trading conditions (spreads, swaps, commissions, leverage cap, symbol access, margin model, etc.). An account type associates with **many platform groups**, and a rules engine decides which specific group a new account lands in based on client attributes and chosen currency.

##### Fetching groups from the platform

Groups, like symbols (§15), are platform-side data. Add to the `TradingPlatform` interface:

- `fetchGroups(PlatformConfiguration $config): iterable<GroupDTO>`
  Returns the full list of groups configured on the platform/server. Every platform exposes this — MT4/MT5 Manager APIs, dxTrade, cTrader Open API. **Never called automatically** — only invoked when an admin clicks "Fetch Groups" on a platform configuration page, mirroring the symbols-fetch UX.

`platform_groups` table (same pattern as `platform_symbols`):
- `id`, `brand_id`, `platform_configuration_id`, `platform_code`
- `name` (vendor group code, e.g. `Uf-STR-10-0-B`, `UfAPXSTR10B`) — unique with `platform_configuration_id`
- `description`
- `currency` (the account currency this group uses — groups are usually currency-specific in MT4/MT5)
- `leverage_cap` (nullable — platform-enforced ceiling)
- `is_demo` (bool)
- `is_active` (true if present in latest fetch)
- `first_fetched_at`, `last_fetched_at`
- `raw_platform_data` (JSON — full vendor payload: margin rules, swap config, symbol permissions, etc.)
- timestamps

`GroupDTO` mirrors the persisted shape; implementations populate what their platform exposes.

##### `account_type_groups` pivot

Many-to-many between account types and the platform groups they're allowed to use:

- `account_type_id`, `platform_group_id`
- timestamps

The Filament form shows the list of allowed groups as a multi-select sourced from `platform_groups` filtered to the account type's `platform_configuration_id`.

##### `account_type_group_rules` table

Priority-ordered decision table that picks the specific group for a new account. Same first-match-wins pattern as visibility rules and approval rules:

- `id`, `account_type_id`
- `priority` integer
- `name`
- `conditions_json` — Rule Engine subtree (e.g. `client.country = "DE" AND chosen_currency = "EUR"`)
- `currency` (the chosen account currency this rule applies to — narrows matching alongside conditions)
- `platform_group_id` (the group the account will be created in when this rule matches; must be in `account_type_groups` for this type)
- `autocreate` (bool — when true, the system creates the account on the platform side immediately via `createAccount()`; when false, the account is registered locally with `platform_login = null` and stays in a `pending_platform_creation` state for manual creation by an operator)
- `is_active`

Evaluation: at account-open time, with the client's profile and chosen currency in hand, walk rules in priority order. First match decides the group + autocreate behavior. Fallback when no rule matches: refuse to open (with a clear error in the portal and a flag in admin so the rules can be tightened).

##### Trading account record extensions

`trading_accounts` table picks up:
- `platform_group_id` (FK — the specific group the account was created in)
- `platform_creation_status` enum: `pending` / `created` / `failed` / `not_required` (for demo accounts where the platform doesn't require a separate creation step)
- `platform_creation_attempts` integer, `platform_creation_last_error`
- `opened_via_rule_id` (FK to the `account_type_group_rules` row that decided the group — useful audit trail)

#### Client self-service actions (per account type)

The "Client Actions" column from the screenshot (view trading history, request swap-free, request leverage change, change trading/investor passwords) is covered by the permissions table above — each action is an entry. The portal renders only the actions where the client's current verification state resolves to `allowed`.

#### Custom notifications (per account type)

Account types can opt into custom notification templates from §18 — e.g. a tailored "your Standard+ account is ready" email rather than the brand default. Modeled as nullable FKs from `account_types` to `notification_templates` (resolved per channel × locale at send time), scoped to the account-type events triggered by §18's `notification_triggers` such as `accounts.opened`, `accounts.credentials_shown`, `accounts.disabled`. When the FK is null, the brand-default template for that trigger fires. (This corresponds to the "+ Custom Notification" button in the screenshot.)

### Trading accounts

- `trading_accounts` table: id, brand_id, client_id, account_type_id, platform_configuration_id (FK), platform_group_id (FK), platform_code, platform_login (the broker-side ID, nullable while `platform_creation_status = pending`), currency, leverage, balance, credit, equity, margin, status (active/disabled/closed/archived), `platform_creation_status`, `platform_creation_attempts`, `platform_creation_last_error`, `opened_via_rule_id`, credentials_encrypted_json, opened_at, closed_at, timestamps, soft deletes

#### Account-opening wizard (client portal)

The portal presents account opening as a strict five-step wizard. The order is mandatory — each step narrows the candidate pool for the next, and a back-button revisit clears all subsequent choices to prevent stale combinations.

**Step 1 — Demo or Real.** Filter the candidate pool by `account_types.kind`. Show only the kinds present in the pool.

**Step 2 — Platform.** Show the distinct `platform_code` values (e.g. `MT4`, `MT5`, `dxTrade`, `cTrader`) present in the post-step-1 pool. The client picks a platform, not a server — the specific `platform_configuration_id` is implicit in the account type chosen at step 3.

**Step 3 — Account Type.** Show account types in the post-step-2 pool, each rendered with name, description, headline trading conditions (spread/commission summary if configured), allowed currencies, and leverage range. Visibility, eligibility, and `open` permission have already been applied during pool construction (below).

**Step 4 — Currency.** Show the entries from the chosen account type's `allowed_currencies_json`. Brand-active currencies only — intersect with `currencies.is_active`.

**Step 5 — Leverage.** Show the entries from the chosen account type's `allowed_leverages_json`, with `default_leverage` preselected.

Auto-skip behavior: when a step has exactly one valid option, the wizard auto-selects and advances without rendering the step UI. This is common in brands with only Real accounts, or only one platform, or account types with a single allowed currency.

Submission performs the full server-side resolution (next subsection).

#### Server-side resolution (idempotent, runs at submission)

Never trust the wizard's filter choices — they're UX only. On submit, `OpenTradingAccountAction` re-runs every gate from scratch with the final `(kind, platform_code, account_type_id, currency, leverage)` tuple:

1. **Build the candidate pool for this client** (cacheable per client for the wizard session):
   - Account types where `is_active = true` and `eligibility_rules_json` passes
   - Filter by visibility rules resolving to `visible` (decision-table walk, first match wins, fallback `invisible`)
   - Filter by `open` permission `allowed` for the client's current verification state
2. **Validate the submitted tuple**: chosen `account_type_id` is in the pool, `kind` and `platform_code` match the account type, currency is in `allowed_currencies_json`, leverage is in `allowed_leverages_json`. Any mismatch → reject with a structured error indicating the violating field.
3. **Group resolution**: run `account_type_group_rules` in priority order with the client's profile + chosen currency. First match yields `(platform_group_id, autocreate)`. No match → refuse with a clear admin-facing flag in logs so the rules can be tightened.
4. **Create the `trading_account` row** with `platform_creation_status = pending` (or `not_required` for kinds the platform doesn't require creation for), `opened_via_rule_id` capturing which group rule decided placement.
5. **Platform creation**: if `autocreate = true`, dispatch `CreateAccountOnPlatformJob` which calls `platform->createAccount()`, captures the platform-issued login, persists encrypted credentials, transitions to `created`. If `autocreate = false`, the account sits at `pending` for operator review in the admin panel.
6. **Credentials display**: if `show_credentials_after_creation = true` on the account type AND `platform_creation_status = created`, render credentials once in the portal with an explicit "save these now" warning (write-once display, never re-shown).

The wizard polls (or subscribes via Echo) for `platform_creation_status` transitions when `autocreate = true`, so the client sees the credentials as soon as the platform call completes — usually within seconds.

#### API endpoints for the wizard

Two pragmatic options; pick one based on expected option-set size:

- **Single-fetch (recommended for the typical broker — handful of account types per brand):** `GET /api/portal/account-opening/options` returns the complete option tree filtered for the current client (kinds present → platforms per kind → account types per (kind, platform) with their currency and leverage lists). The wizard navigates locally; the submit endpoint re-validates everything.
- **Step-by-step (for very large option spaces):** `GET /api/portal/account-opening/options?step=<step>&selections[...]` returns valid options for the next step given prior selections. Server-side validation on each call ensures the client can't probe types they shouldn't see.

Submission: `POST /api/portal/trading-accounts` with `{kind, platform_code, account_type_id, currency, leverage}`. Response is the created `trading_account` resource plus an optional `credentials` field when applicable.

### Platform abstraction

Build a pluggable trading platform layer mirroring the PSP design:

```
app/Domain/Trading/
  Contracts/
    TradingPlatform.php       # interface
    SupportsBalanceOps.php    # balanceIn / balanceOut (withdrawable funds)
    SupportsCreditOps.php     # creditIn / creditOut (non-withdrawable bonus credit)
    SupportsTradeSync.php     # getOpenPositions / getClosedPositions (polling)
    SupportsTradeStreaming.php # optional: real-time push instead of polling
    SupportsLeverageChange.php
    SupportsPasswordReset.php
  Platforms/
    MT4/MT4Platform.php
    MT5/MT5Platform.php
    DxTrade/DxTradePlatform.php
    CTrader/CTraderPlatform.php
    InternalWallet/InternalWalletPlatform.php   # money-only "platform", see Wallet platform below
  PlatformRegistry.php
  PlatformManager.php
  Symbols/                    # platform-fetched instrument catalog (manual trigger)
    Models/PlatformSymbol.php
    DTOs/SymbolDTO.php
    Actions/FetchPlatformSymbolsAction.php
    Jobs/FetchPlatformSymbolsJob.php
    Events/PlatformSymbolsRefreshed.php
    Events/UnknownPlatformSymbolEncountered.php
  Groups/                     # platform-fetched server groups (manual trigger)
    Models/PlatformGroup.php
    DTOs/GroupDTO.php
    Actions/FetchPlatformGroupsAction.php
    Jobs/FetchPlatformGroupsJob.php
    Events/PlatformGroupsRefreshed.php
  AccountTypes/
    Models/AccountType.php
    Models/AccountTypeVisibilityRule.php
    Models/AccountTypePermission.php
    Models/AccountTypeGroupRule.php
    Actions/ResolveAccountTypesForClientAction.php   # eligibility + visibility resolution
    Actions/ResolveGroupForNewAccountAction.php      # group-rule evaluation
    Actions/OpenTradingAccountAction.php
    Jobs/CreateAccountOnPlatformJob.php
  Trades/                     # the normalized internal trades store
    Models/Trade.php
    Models/TradeSyncState.php
    DTOs/PositionDTO.php
    Actions/SyncAccountTradesAction.php
    Jobs/SyncTradesForBrandJob.php
    Jobs/SyncTradesForAccountJob.php
    Events/TradeOpened.php
    Events/TradeModified.php
    Events/TradeClosed.php
```

#### Balance vs Credit — terminology

Trading platforms (notably MT4/MT5, and by convention most others) keep two distinct money buckets on an account:

- **Balance** — the actual deposited funds. Withdrawable. Increased by deposits, decreased by withdrawals and realized losses.
- **Credit** — non-withdrawable funds (bonuses, promotional credit, rebates). Contributes to **equity** and therefore to margin/free-margin calculations, but cannot be withdrawn. Cleared on bonus expiry or admin clawback.

Equity ≈ Balance + Credit + Floating P/L. Treating these as separate operations on the platform is mandatory — collapsing them loses the bonus/clawback semantics that the brokerage business runs on.

#### `TradingPlatform` interface contract

- `createAccount(TradingAccount): PlatformAccountResult`
- `updateAccount(TradingAccount, array $changes): PlatformResult`
- `closeAccount(TradingAccount): PlatformResult`
- `balanceIn(TradingAccount, Money, string $comment, ?string $idempotencyKey = null): PlatformResult`
  Increases withdrawable balance. Called on deposit completion (PSP webhook → transaction completed → `balanceIn`). Also used for manual deposits and corrections that add real money.
- `balanceOut(TradingAccount, Money, string $comment, ?string $idempotencyKey = null): PlatformResult`
  Decreases withdrawable balance. Called on withdrawal approval/completion. Also used for refunds and corrective debits.
- `creditIn(TradingAccount, Money, string $comment, array $meta = [], ?string $idempotencyKey = null): PlatformResult`
  Adds **non-withdrawable bonus credit** to the account. Used for: deposit-match bonuses, welcome bonuses, contest prizes, rebates. `$meta` can carry an `expires_at` and `campaign_id` so a separate `ExpireCreditJob` can call `creditOut` later. Reflected in equity but not in withdrawable balance.
- `creditOut(TradingAccount, Money, string $comment, array $meta = [], ?string $idempotencyKey = null): PlatformResult`
  Removes bonus credit. Used for: bonus expiry, bonus clawback when terms are breached (e.g. withdrawal before turnover requirement), manual admin adjustment, or full revocation when a campaign is reversed. Cannot make credit go negative.
- `changeLeverage(TradingAccount, int $newLeverage): PlatformResult`
- `resetPassword(TradingAccount, string $newPassword): PlatformResult`
- `getBalance(TradingAccount): AccountFinancials`
  Returns a DTO with `balance`, `credit`, `equity`, `margin`, `free_margin`, `margin_level` — not just a single `Money` — so the caller can read both buckets in one round trip.
- `getOpenPositions(TradingAccount): iterable<PositionDTO>`
  Returns currently-open positions as **normalized** `PositionDTO` instances (fields below). Platform implementations are responsible for mapping their native shape into this DTO — never leak vendor-specific shapes upstream. Should stream/generate when possible for large accounts.
- `getClosedPositions(TradingAccount, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null, ?string $cursor = null): ClosedPositionsPage`
  Returns closed positions for the given window, paginated. `cursor` enables continuation when the page is full (vendor-specific cursor opaquely passed through). For incremental syncing, callers pass `from = lastSyncedClosedAt`. Implementations should default `from` to a sensible recent window when null (e.g. last 24h) to avoid accidentally fetching years of history.
- `getOpenPositionsBulk(array $accounts): iterable<TradingAccount, iterable<PositionDTO>>` (optional, capability-gated)
  When a platform supports fetching open trades across many accounts in one call (e.g. MT5 Manager API can iterate a group), use this to massively reduce round trips during scheduled sync.
- `fetchSymbols(PlatformConfiguration $config): iterable<SymbolDTO>`
  Returns the full list of tradable instruments configured on the platform/server, as normalized `SymbolDTO` instances (fields below). Every platform exposes this — MT4/MT5 Manager APIs, dxTrade, cTrader Open API all support it. **Never called automatically** — only invoked when an admin clicks "Fetch Symbols" on a platform configuration. See the Symbols section below.
- `fetchGroups(PlatformConfiguration $config): iterable<GroupDTO>`
  Returns the full list of groups (server-side trading-condition profiles) configured on the platform. Same trigger model as `fetchSymbols` — manual only, invoked from "Fetch Groups" in the admin panel. See Trading Account Types above for how groups attach to account types and how group-assignment rules pick a specific group per new account.

All money-moving operations (`balanceIn`, `balanceOut`, `creditIn`, `creditOut`) **must be idempotent** at the platform level. Pass an idempotency key derived from the transaction id (or a stable bonus operation id) so retries from queued jobs don't double-apply. Platforms that don't natively support idempotency keys must enforce it on our side via a `platform_operations` ledger table that records every successful call with `(platform, account, operation, idempotency_key)` unique constraint and short-circuits duplicates.

#### `PositionDTO` — the normalized trade shape

A single shape used for both open and closed positions, populated by each platform's mapper:

- `platform_code` (`mt4` / `mt5` / `dxtrade` / `ctrader`)
- `platform_ticket` (the vendor-side position/deal/order id — string for safety, since some platforms use 64-bit ids)
- `platform_login` (the account login on the platform side)
- `platform_symbol_name` (the raw vendor symbol string as it came from the platform, e.g. `XAUUSD.r`, `EURUSD`, `BTCUSD#`)
- `platform_symbol_id` (FK resolved at persistence time against the `platform_symbols` table — null if no matching symbol has been fetched yet; see Symbols section)
- `side` enum: `buy` / `sell`
- `volume` (lots, decimal — keep platform's lot convention, document it per platform)
- `volume_units` (computed in base units, e.g. 100,000 EUR for 1 standard lot of EURUSD — populated from the resolved `platform_symbol` contract size when available; null otherwise)
- `open_price`, `open_at` (UTC), `close_price` (nullable while open), `close_at` (nullable while open)
- `stop_loss`, `take_profit` (nullable)
- `commission`, `swap`, `profit`, `net_pnl` (computed `profit + swap + commission` — or as the platform reports it)
- `currency` (account currency at the time — needed because account currency can change historically on some platforms)
- `comment`, `magic_number` (nullable; used by EAs)
- `expert_advisor` (nullable, parsed when available)
- `status` enum: `open` / `closed` / `pending` (limit/stop orders that haven't filled)
- `raw_platform_data` (full vendor payload as JSON — catches everything not normalized, important for forensic debugging)

#### Symbols — fetched from the platform

Symbols (instruments) are **never authored locally**. Every platform exposes a symbol catalog (MT4/MT5 Manager API symbol list, dxTrade instruments endpoint, cTrader symbol list, etc.), and that catalog is the source of truth. We mirror it into `platform_symbols` via the `fetchSymbols()` interface method.

##### Trigger model

Symbol fetching is **manual only** — no schedule, no auto-trigger. Admins click "Fetch Symbols" on a platform configuration page in the admin panel. The button dispatches `FetchPlatformSymbolsJob` which:

1. Calls `platform->fetchSymbols(config)` and streams in `SymbolDTO` instances
2. Upserts into `platform_symbols` keyed on `(platform_configuration_id, name)`
3. Marks any pre-existing symbols not in the new fetch as `is_active = false` (do not delete — historic trades may reference them)
4. Fires `PlatformSymbolsRefreshed` event with counts (added / updated / deactivated)
5. Surfaces a Filament notification when complete

Manual rationale: platform symbol lists change rarely (operations action, not routine), each fetch can be large (thousands of instruments), and the timing matters — the admin is usually responding to a specific change on the platform side and wants to see the diff immediately.

##### `platform_symbols` table

- `id`, `brand_id`, `platform_configuration_id` (FK), `platform_code`
- `name` (vendor symbol string, e.g. `XAUUSD.r`) — unique with `platform_configuration_id`
- `description` (human-readable)
- `category` / `path` (FX / Metals / Indices / Crypto / Stocks / CFDs — or the platform's native grouping path)
- `base_currency`, `quote_currency` (nullable for non-FX)
- `digits` (price precision)
- `contract_size`, `tick_size`, `tick_value`
- `min_volume`, `max_volume`, `volume_step`
- `margin_currency`, `margin_calculation_mode`, `initial_margin_rate`
- `swap_long`, `swap_short`, `swap_type`, `triple_swap_day`
- `trading_sessions_json` (when tradable)
- `is_active` (true if present in the most recent fetch)
- `first_fetched_at`, `last_fetched_at`
- `raw_platform_data` (JSON — full vendor payload)
- timestamps

##### `SymbolDTO`

Mirrors the persisted shape: `name`, `description`, `category`, `base_currency`, `quote_currency`, `digits`, `contract_size`, `tick_size`, `tick_value`, `min_volume`, `max_volume`, `volume_step`, `margin_currency`, `margin_calculation_mode`, `swap_long`, `swap_short`, `swap_type`, `triple_swap_day`, `trading_sessions`, `raw_platform_data`. Implementations populate what their platform exposes and leave the rest null.

##### Trade ↔ symbol resolution

During `SyncAccountTradesAction`, when persisting a `PositionDTO` to `trades`:

1. Look up `platform_symbols` by `(platform_configuration_id, name)` to resolve `platform_symbol_id` and populate `volume_units` from `contract_size`
2. If not found, persist the trade anyway with `platform_symbol_id = null` and emit a `UnknownPlatformSymbolEncountered` event. A Filament admin widget surfaces accounts with unknown symbols so the admin knows to run "Fetch Symbols"
3. Never block trade sync because of a missing symbol — trades are the higher-priority data

##### Cross-platform reporting (optional, later)

For multi-platform brokerages that want unified reporting across `XAUUSD.r` on MT5 and `GOLD` on dxTrade, a future `instruments` table can group `platform_symbols` under a brand-defined instrument concept. Admin-managed, optional, built on top of platform symbols rather than replacing them. Out of scope for v1; the column structure above leaves room for an `instrument_id` FK on `platform_symbols` to be added later without migration churn.

#### Mapping transactions → platform operations

The orchestration sits in domain Actions, vendor-agnostic:

| Transaction type           | Platform operation | Notes                                                          |
| -------------------------- | ------------------ | -------------------------------------------------------------- |
| `deposit` completed        | `balanceIn`        | Triggered by PSP webhook → transaction state machine           |
| `withdrawal` approved      | `balanceOut`       | Compliance/finance approval → transaction state machine        |
| `internal_transfer` (out)  | `balanceOut`       | Other leg of a transfer between same client's accounts         |
| `internal_transfer` (in)   | `balanceIn`        |                                                                |
| `bonus` granted            | `creditIn`         | Optionally carries `expires_at`                                |
| `bonus_revoked` / expired  | `creditOut`        | Triggered by `ExpireCreditJob` or manual admin action          |
| `correction` (+)           | `balanceIn` *or* `creditIn` | Admin chooses the bucket when creating the correction |
| `correction` (-)           | `balanceOut` *or* `creditOut` |                                                       |

Add `bonus` and `bonus_revoked` to the transaction `type` enum from §13 (they were implied under `bonus`/`correction` previously — making them explicit removes ambiguity about which bucket gets touched).

Implement skeleton classes for MT4/MT5/dxTrade/cTrader with clear `TODO: integrate with {Manager API}` comments. The orchestration logic must be vendor-agnostic — sitting in domain Actions that operate on the interface, never on a concrete platform class.

Per-brand platform configuration: connection credentials, server addresses, default groups — stored encrypted in `platform_configurations` table.

---

### Trades — normalized internal store + sync engine

Polling the platform every time the CRM wants to know "what trades does this client have" doesn't scale. We mirror open and closed trades into a local normalized store, updated on a short interval. This store is the foundation for every downstream feature that touches trading data — reports, IB commissions, turnover/volume tracking for bonus eligibility, risk monitoring, analytics, trade-based notifications, compliance exports.

#### `trades` table

One row per platform position. Persisted shape mirrors `PositionDTO`:

- `id` (internal PK), `brand_id`, `client_id`, `trading_account_id`
- `platform_code`, `platform_ticket` (composite unique with `platform_code` + `trading_account_id`)
- `platform_symbol_name` (raw vendor string), `platform_symbol_id` (FK to `platform_symbols`, nullable until the catalog is fetched), `side`, `volume`, `volume_units`
- `open_price`, `open_at`, `close_price` (nullable), `close_at` (nullable)
- `stop_loss`, `take_profit`, `commission`, `swap`, `profit`, `net_pnl`, `currency`
- `comment`, `magic_number`, `expert_advisor`
- `status` enum: `open` / `closed` / `pending` / `cancelled`
- `opened_via` (nullable: `web` / `mobile` / `mt_terminal` / `ea` / `api` — when the platform exposes it)
- `first_seen_at` (when our sync first observed this trade), `last_synced_at`, `closed_synced_at`
- `raw_platform_data` (JSON)
- `version` (integer, incremented on each meaningful change — useful for downstream consumers)
- timestamps, soft deletes

Indexes that matter: `(trading_account_id, status)`, `(client_id, close_at)`, `(platform_symbol_id, close_at)`, `(brand_id, close_at)`, `(platform_code, platform_ticket)`. Closed-trade range queries (reports, IB calcs) will dominate, so `close_at` indexes are critical.

Use **upsert** keyed on `(platform_code, trading_account_id, platform_ticket)`. On each sync:
- If the row doesn't exist → insert, fire `TradeOpened` event
- If the row exists and material fields changed → update, fire `TradeModified` event
- If a previously open trade now appears in the closed list → update with close data, set `status=closed`, fire `TradeClosed` event
- If an open trade vanishes between syncs without showing up as closed (partial close, platform glitch) → fall back to querying it by ticket directly; if the platform reports it as closed, treat normally; if it's truly gone (rare), mark `status=cancelled` and fire `TradeModified`

Material fields for the "did this change" check are platform-dependent — at minimum SL, TP, profit, swap, commission, close_price, close_at. Don't bump `version` on no-op updates.

#### `trade_sync_states` table — per-account sync watermark

- `trading_account_id` (PK)
- `last_open_sync_at`, `last_closed_sync_at`, `last_closed_synced_until` (the upper bound of the last successful closed-trades window)
- `open_sync_failures_count`, `closed_sync_failures_count`, `last_error`, `last_error_at`
- `priority` (admin-overridable — lets active/large accounts sync more frequently)
- `is_paused` (admin can pause an account's sync)
- `next_run_after` (computed; lets us back off on failure)

The sync scheduler reads this table to decide what to sync next.

#### Sync mechanism

Two layers:

1. **Default polling** — a scheduler runs every minute (`schedule:work`). On each tick it dispatches `SyncTradesForBrandJob` for each active brand whose trading platforms are configured. That job in turn enqueues `SyncTradesForAccountJob` for the accounts due for sync.
2. **Streaming** (optional, capability-gated) — platforms implementing `SupportsTradeStreaming` open a persistent connection (websocket, MT5 push API) via a long-running supervisor process. Push events go through the same `SyncAccountTradesAction` → events → upsert pipeline. Polling continues at a slower interval (every 5–10 minutes) as a backstop.

##### Sync cadence

Configurable per brand and per account, sensible defaults:

- Open positions: every **2 minutes** for accounts active in the last 24h, every **15 minutes** for accounts active in the last 30d, every **6 hours** for older accounts. "Active" = had a trade open or closed in the window.
- Closed positions: every **5 minutes** for active accounts, every **1 hour** for cold accounts. Uses the watermark to fetch only new closures since `last_closed_synced_until`.

Tunable via `config/trading.php` and overridable per brand via the admin panel.

##### Bulk fetching

When a platform implements `getOpenPositionsBulk`, the per-brand job groups accounts into batches (e.g. 200 per call for MT5 Manager API) and dispatches one job per batch instead of one per account. Massively reduces API pressure.

##### Backoff & rate limiting

- Per-platform-config token bucket rate limiter (Redis-backed) prevents overloading the platform's API
- On failure, exponential backoff with jitter; after N consecutive failures an alert fires to a configurable channel (Slack/email)
- Circuit breaker per platform connection — if the platform is fully down, pause syncs for a cooldown period rather than thrashing

##### Initial backfill

When an account is first connected, dispatch a `BackfillAccountTradesJob` that pages through all historical closed trades from a configurable cutoff (default: 2 years back). Runs at low priority on a dedicated queue so it doesn't starve the live-sync queue.

#### Events emitted

- `TradeOpened` — new open trade observed
- `TradeModified` — material change to an open or closed trade (SL/TP edit, profit update on closed trade if platform retroactively adjusts, etc.)
- `TradeClosed` — trade transitioned to closed; carries the open and close snapshots so subscribers don't have to re-query

Every downstream feature subscribes to these — no module reaches into the trades table to react to changes; they subscribe to events. Examples of future modules built on top: turnover-based bonus release, IB rebate calculation per trade, risk-tagged trade notifications, regulatory reporting exports, agent commission tracking.

#### Admin & client visibility

- Filament resource `TradeResource` (admin) — full table view with filters by client, account, symbol, side, status, date range; views for individual trade with raw payload; bulk export to CSV
- Trades tab on Client and TradingAccount detail pages with the same table scoped
- Client portal has a read-only Trades view (open + closed history, paginated, filterable by symbol/date) — sourced from the same internal store, never hits the platform directly from the portal request path
- Filament dashboard widget for compliance/risk: "Largest open trades", "Largest closes today", "Most-traded symbols"

### Internal Wallet platform (money-only accounts)

A `wallet` is an account-like construct that holds money for a client but has no trading capability — used in v1 for **cashback wallets** (client-facing, see §20) and **IB wallets** (partner-facing, see §19, holding partner commission earnings), and available for future "money holder" use cases (savings sidecars, etc.) without exposing them to trade execution. Wallets reuse all the money primitives in this section (balanceIn/balanceOut, creditIn/creditOut, internal_transfer, transactions, currency, KYC/verification gating) without forking schemas.

The two-bucket pattern from trading accounts maps onto wallets cleanly with use-case-specific meaning:
- **Cashback wallet** — balance bucket holds earned cashback (immediately withdrawable, no hold period for cashback itself). Credit bucket holds partner-to-client rebates (§19) during their hold period, converting to balance after the commission plan's `commission_hold_days`. Both kinds of earnings end up withdrawable from the same wallet, giving the client one consolidated "earnings" view.
- **IB wallet** — Credit bucket = pending commissions during the hold period (non-withdrawable; absorbs clawback risk-free). Balance bucket = approved commissions, withdrawable. See §19 for the commission → wallet flow.

**Implementation approach — a real platform in the abstraction.** Rather than introducing a parallel "wallet" entity that lives outside the platform model, the wallet is a **first-class `TradingPlatform` implementation** named `InternalWalletPlatform`. The "platform" is the CRM itself; its "platform-side" storage is a small set of internal tables (`internal_wallet_balances`, one row per wallet account holding the authoritative balance/credit). The platform sits in `PlatformRegistry` alongside MT4/MT5/dxTrade/cTrader so the wizard, internal transfers, transactions, balance ops, and admin tooling all work without special-casing.

#### Capability profile

`InternalWalletPlatform` implements only the money-side capabilities of the contract:

- ✅ `SupportsBalanceOps` — `balanceIn` / `balanceOut`
- ✅ `SupportsCreditOps` — `creditIn` / `creditOut` (used by IB wallet for pending commissions and by the cashback wallet when receiving partner-to-client rebates during their hold window; for cashback itself, the credit bucket is unused because cashback has no hold period)
- ✅ `createAccount`, `updateAccount`, `closeAccount`, `getAccountBalance`
- ❌ `SupportsTradeSync`, `SupportsTradeStreaming` — wallets don't trade
- ❌ `SupportsLeverageChange`, `SupportsPasswordReset` — irrelevant
- ❌ `fetchSymbols`, `fetchGroups` — irrelevant

Calls to unsupported capabilities should return a clear `UnsupportedOperation` error rather than no-op silently — the platform contract is honest about what it can do, and consumers respect capability interfaces (which they already do for trade streaming in §15).

#### Account-type `kind` discriminator

Add a `kind` enum to `account_types`: `trading` (default) / `wallet`. Account types of `kind = wallet` are bound to the `internal_wallet` platform code; their visibility rules and group concept simplify (wallets don't need platform groups — leave the pivot empty or skip group-assignment for wallet types).

#### Wallet account opening — simplified wizard path

The same wizard from earlier in §15 handles wallets, but the steps collapse:

1. **Step 1 (kind)** — when `kind = wallet`, the wizard jumps past steps 2–5 (platform / type / currency / leverage all preset or simplified). Wallets typically have one or two configured types per brand (e.g., "Cashback Wallet USD"), so the wizard either auto-creates on first need (system-initiated, e.g., the cashback engine creates the wallet on first cashback) or shows a single "Open wallet" confirmation.
2. **System-initiated wallet creation** — the cashback engine in §20 calls `OpenTradingAccountAction` with `account_type_id = {cashback wallet type}` when a client first earns cashback and doesn't have a wallet yet. From the underlying machinery's perspective, this is identical to opening any other account; the platform implementation just happens to be `InternalWalletPlatform`.

#### Money flow & internal transfers

All standard money operations apply to wallets without modification:

- **Cashback credit** — a `creditIn`-or-`balanceIn` operation against the wallet (default: `balance` for cashback, since cashback is earned not promotional). Recorded as a normal `transaction` row.
- **Wallet → trading account transfer** — uses the existing `internal_transfers` mechanism in §13 (cross-platform support already handles MT5↔cTrader, so wallet↔MT5 is the same code path).
- **Wallet withdrawal to bank/PSP** — uses the existing withdrawal flow; same approval rules, same PSP routing, same compliance gating.

#### Wallet portal & admin UX

- Portal: wallets appear in the same "My Accounts" list as trading accounts, with a distinct visual treatment (no leverage, no equity, no margin call display — just balance, recent transactions, transfer-to-account action, withdraw action).
- Admin: same `TradingAccountResource` handles wallets via a `kind = wallet` filter and a slimmer detail page.

#### Out of scope (for v1, designed-for-later)

- Multi-currency single wallet (each wallet is one currency; client can have multiple wallets in different currencies)
- Wallet-to-wallet transfers across different clients (same-client wallet-to-wallet uses normal internal_transfers)
- Interest accrual on wallet balances

### Out of scope (for v1) — trading platform layer

- Real-time tick data / price feeds
- Trade copying / mirror trading
- Strategy/EA performance attribution beyond storing `magic_number` and `expert_advisor`
- PnL reconciliation against deposits/withdrawals into a full accounting view (foundations are here; reporting builds on them in a later phase)



---

## 16. REST APIs

Three route groups, all Sanctum-protected:

### `/api/admin/*`

Mirrors CRM functionality. Uses the same Policies as Filament resources — a permission gate that passes in Filament also passes via API. Coverage:
- Auth (login, logout, refresh)
- Leads (CRUD, convert-to-client, attribution capture)
- Clients (CRUD, custom fields)
- Activities (calls/notes/reminders/tasks CRUD, kanban move)
- Calls — initiate (click-to-call), hangup, list, get, fetch recording (signed URL); telephony configs (CRUD), per-user telephony settings (CRUD)
- Document types & requirements (CRUD), Documents (list, get, approve, reject, request re-upload, signed preview URL, force-sync from KYC provider), Verification levels (CRUD), Client verification (re-evaluate, manual override, history)
- KYC provider configs (CRUD), trigger applicant sync, fetch hosted flow URL for a client
- Forms (CRUD, publish, archive), Submissions (list, approve, reject)
- Onboarding flows (CRUD, publish)
- Transactions (list, manual create, status query, refund)
- Internal transfers (list, get, admin-initiated create with optional rule override, manual reverse, brand settings CRUD)
- Approvals — list pending (per operation type, filtered by reviewer role / priority / SLA), get detail (transaction + evaluated rules + subject snapshot), approve, reject, reassign, bulk-approve, bulk-reject; multi-step chain status; approval rules CRUD per operation type; approval settings per operation type; approval decisions history per operation
- PSP configs, Currencies, Exchange rates, Account types
- Trading accounts (CRUD, balance-in/balance-out, credit-in/credit-out, leverage change). Account types (CRUD with nested visibility rules, permissions, allowed groups, group-assignment rules); manual `platform_creation_status` re-run; preview "which account types are visible to this client" for a given client id (admin debugging tool). Platform groups (list per platform configuration, manual fetch trigger, view fetch history/diff)
- Trades — list (filterable by client/account/platform_symbol/side/status/date range), get by id, force-refresh from platform; Platform symbols (list per platform configuration, manual fetch trigger, view fetch history/diff); sync state per account (read, pause/resume, trigger manual sync, view error log)
- Users, Teams, Roles, Permissions, Brands, Languages (system catalog read; brand enabled-locales toggle), translation coverage report
- Partners — applications queue with approval-engine actions, Partners CRUD (status changes, plan reassignment, manual notes, manual commission/clawback adjustments), Commission Plans CRUD (with RuleBuilder), Banners CRUD, Commission records (list with filters, manual adjust/clawback), Partner payouts CRUD with approval-engine actions, Partner reports (accruals per partner/period, top earners, clawback rates)
- Analytics — event registry CRUD, raw events explorer (filterable), funnel CRUD + compute, retention compute, segments CRUD + compute (returns client list), trends compute, KPI dashboard data, destinations CRUD + test, manual aggregates refresh
- Notifications — templates CRUD (with version history, preview-with-sample-client, test-send action), triggers CRUD with Rule Engine eligibility, channel configurations CRUD (per-brand provider setup with test-connection), sent log (filter/search), suppression list management, deliverability health snapshots
- Reports endpoints (basic aggregates — deposits per brand/agent/day, conversion funnel, call volume per agent, KYC pipeline status)

### `/api/portal/*`

Scoped to authenticated client.
- Auth (register with attribution payload, login, password reset, MFA)
- Profile (read/update including `locale`, `quiet_hours_*`)
- Languages — list available (intersection of system-active and brand-enabled), update client locale
- Onboarding (current flow, save step, submit)
- Documents — list required (resolved from rules), list uploaded, upload new (with side & metadata), replace, get status, fetch signed preview URL, fetch KYC hosted-flow URL
- Verification — current level + status, required next steps to advance
- Forms (list available, get schema, save draft, submit)
- Submissions history
- Transactions (list, initiate deposit, initiate withdrawal, status)
- Internal transfers (list own, quote — preview destination amount + fee + FX rate, initiate, status)
- Trading accounts (list, open new via 5-step wizard: `GET /account-opening/options` returns the filtered kind→platform→account-type→currency→leverage tree, `POST /trading-accounts` submits the chosen `{kind, platform_code, account_type_id, currency, leverage}` tuple and server re-validates every gate; change leverage; request password reset; trigger client self-service actions per account-type permissions: view trading history, request swap-free, etc.)
- Account types (list those visible+eligible+`open`-permitted for the client, with allowed leverages and currencies — typically consumed via the account-opening/options endpoint above)
- Trades — list open and closed (paginated, filterable by account/symbol/date range) — served from the local trades store, never hits the platform directly from the portal request path
- Events — `POST /events/batch` accepts batched analytics events from the JS SDK (schema-validated against the event registry, rate-limited per client/IP, no-op on consent withdrawn)
- Notifications — list received (in-app + history), mark read, fetch notification preferences, update preferences (per category × channel toggles), unsubscribe via tokenized link (no auth required for one-click email unsubscribe), Telegram link (generate signed bot-deep-link token, view current link status, manually unlink)
- PSPs (list eligible)
- Partner application — submit (creates a `partners` row in `applied`, attaches form submission and KYC docs), get application status

### `/api/partner/*`

Scoped to clients with `Partner::status === 'approved'`. Same login as portal; resulting Sanctum token carries `partner` abilities.
- Auth (login — same credentials as portal)
- Dashboard (KPIs + trend data)
- Tracking links (CRUD)
- Banners (list, generate embed snippet pre-wired to a chosen tracking link)
- Downline (read; tree structure; PII-masked per brand policy)
- Conversions (referred clients, PII-masked per policy)
- Commissions (list with filters, drilldown to source event)
- Payouts (request, list history, view current accrued balance)
- Profile (read/update payout method, tax info, communication preferences, locale)

### API standards

- JSON:API-ish but pragmatic: API Resources, consistent envelope
- Pagination: cursor for large lists, page-based otherwise
- Filtering/sorting via `spatie/laravel-query-builder`
- Versioning: prefix `/v1`
- Rate limiting per route group
- Idempotency keys on all state-changing endpoints (especially transactions)
- OpenAPI spec auto-generated and published at `/api/docs`

---

## 17. Product Analytics & Event Tracking

Capture everything clients (and the system on their behalf) do — across portal, mobile, and server-side state transitions — into a unified event stream. Use the stream to power in-product analytics (funnels, retention, segmentation, trends), expose behavioral attributes to the Rule Engine, and optionally forward to external analytics destinations.

### Scope & boundaries

Distinct from but complementary to other event-like surfaces in the system:
- **Lead attribution (§6)** captures the origin/acquisition vector of a lead at registration. One-time, identity-binding. Analytics events reference it via `context_json.attribution` rather than duplicating it.
- **Activity log** (`spatie/laravel-activitylog`) is a record-level audit ledger — "who edited what when". Analytics events are about behavior and business outcomes, not row changes.
- **Domain events** (TradeOpened, DocumentApproved, etc.) are in-process Laravel events used for module integration. The analytics subscriber translates relevant ones into analytics events; business logic stays decoupled from analytics.
- **Inbound webhooks** (PSP, KYC, telephony) are integration surfaces. They may trigger analytics events as a side-effect via the domain events they emit, but they are not themselves analytics events.

### Event model

Every event has the same shape:

- `id` UUID (idempotency key — duplicate submits are no-ops)
- `brand_id`
- `event_name` (snake_case `category.verb_object`, e.g. `accounts.opened`, `payments.deposit_initiated`, `kyc.document_uploaded`)
- `event_category` enum: `lifecycle` / `kyc` / `onboarding` / `forms` / `trading` / `payments` / `engagement` / `system`
- `source` enum: `client_web` / `client_mobile` / `server` / `system` / `external_webhook`
- `subject_type` enum: `client` / `lead` / `anonymous`
- `subject_id` (nullable for anonymous events; resolved later via `anonymous_id`)
- `client_id` (nullable denormalized FK for query speed when subject is a client)
- `anonymous_id` (UUID issued by the JS SDK before login; used to stitch pre-login events to the client record at registration/login time)
- `session_id`
- `user_id` (nullable — set when an admin action on behalf of a client emitted the event)
- `occurred_at` (UTC, supplied by emitter; ingestion clamps to a reasonable skew window)
- `received_at` (UTC, server-side)
- `properties_json` (event-specific payload, schema-validated against the registry)
- `context_json` — request context: `url`, `referrer`, `user_agent`, `ip`, `country_from_ip`, `device_type`, `os`, `browser`, `locale`, `viewport`, plus current attribution snapshot (utm, gclid, fbclid…) so post-hoc attribution analysis doesn't need a join to `lead_attribution`
- `version` (event schema version from the registry)
- `dedup_hash` (computed: `sha256(event_name | subject_id | properties_canonical | occurred_at_minute)` — defensive dedup beyond UUID for retrying clients that mint new ids)
- timestamps

Indexes: `(brand_id, event_name, occurred_at)` is the workhorse; add `(brand_id, client_id, occurred_at)` for per-client timelines and `(brand_id, anonymous_id, occurred_at)` for pre-login reconciliation.

Partition the events table by `occurred_at` month (MySQL `PARTITION BY RANGE COLUMNS(occurred_at)` with explicit monthly partitions). A `RotateAnalyticsPartitionsJob` runs nightly: creates the next month's partition ahead of need and drops partitions beyond the brand's analytics retention. Old partitions can be detached to cheap storage via `ALTER TABLE ... EXCHANGE PARTITION` before drop. Note: MySQL does not allow foreign keys on partitioned tables — `analytics_events` references `clients` only via polymorphic `subject_type` + `subject_id` columns with no FK constraint, which is intentional given subject can be lead/client/partner.

### Event registry (admin-managed taxonomy)

`event_definitions` table provides a typed contract per known event:

- `id`, `brand_id` (nullable for global), `name`, `category`, `description`
- `properties_schema_json` (JSON Schema for `properties_json` validation)
- `pii_properties_json` (list of property keys treated as PII — see Privacy)
- `is_active`, `version` (bumps when schema changes; older events keep validating against their original version)

Two tiers:
- **Core events** — shipped pre-seeded by the framework. Documented in `docs/analytics/event-taxonomy.md`.
- **Custom events** — admins register additional events via a Filament resource for brand-specific funnels, A/B tests, promo flows.

Server emitters use a typed `EventName` enum to avoid stringly-typed names. The JS SDK accepts arbitrary names but the ingestion endpoint rejects names not in the registry unless `accept_unknown_events` is enabled per brand for development.

#### Seeded core events (non-exhaustive)

- **Lifecycle**: `lifecycle.registration_started`, `lifecycle.registration_completed`, `lifecycle.login`, `lifecycle.logout`, `lifecycle.identify`, `lifecycle.password_reset_requested`
- **KYC**: `kyc.flow_started`, `kyc.document_uploaded`, `kyc.document_approved`, `kyc.document_rejected`, `kyc.applicant_status_changed`, `kyc.verification_level_promoted`
- **Onboarding**: `onboarding.started`, `onboarding.step_completed`, `onboarding.completed`, `onboarding.abandoned`
- **Forms**: `forms.viewed`, `forms.started`, `forms.submitted`
- **Accounts**: `accounts.wizard_started`, `accounts.wizard_step_completed` (carries `step` property: `kind`/`platform`/`type`/`currency`/`leverage`), `accounts.opened`, `accounts.platform_creation_failed`
- **Payments**: `payments.deposit_initiated`, `payments.deposit_completed`, `payments.deposit_failed`, `payments.withdrawal_requested`, `payments.withdrawal_approved`, `payments.withdrawal_rejected`, `payments.withdrawal_completed`, `payments.transfer_initiated`, `payments.transfer_completed`, `payments.approval_queued`
- **Trading**: `trading.trade_opened`, `trading.trade_closed` (sourced from the TradeOpened/TradeClosed domain events from §15)
- **Engagement**: `engagement.page_viewed`, `engagement.feature_used`, `engagement.support_contacted`, `engagement.notification_opened`

Activation events (first-time variants like `payments.first_deposit_completed`, `trading.first_trade_opened`) are materialized at the analytics layer when a non-first event arrives without a prior matching one for the subject — emitters stay dumb and stateless.

### Collection

Three ingest paths feed one pipeline.

#### Server-side

A `RecordAnalyticsEvent` action (queued for high-volume call sites) accepts an `EventDTO` and persists. Domain events fan into it via a single subscriber:

```
app/Domain/Analytics/
  Models/AnalyticsEvent.php
  Models/EventDefinition.php
  Models/IdentityAlias.php
  Actions/RecordAnalyticsEvent.php
  Subscribers/DomainEventToAnalyticsSubscriber.php   # maps TradeOpened -> trading.trade_opened, etc.
  Destinations/                                      # external forwarders
    Contracts/AnalyticsDestination.php
    Mixpanel/MixpanelDestination.php
    Amplitude/AmplitudeDestination.php
    Segment/SegmentDestination.php
    Ga4/Ga4Destination.php
    InternalWarehouse/InternalWarehouseDestination.php
  Forwarding/ForwardEventJob.php
  Identity/IdentityResolver.php                      # anonymous_id <-> client_id stitching
  Query/                                             # used by the admin UI
    FunnelQuery.php
    RetentionQuery.php
    SegmentQuery.php
    TrendQuery.php
  Aggregates/                                        # materialized rollups for fast UI
    Models/DailyEventAggregate.php
    Jobs/RefreshDailyAggregatesJob.php
```

The `DomainEventToAnalyticsSubscriber` is the seam — business modules emit their natural domain events (already defined elsewhere in this brief) without knowing about analytics; the subscriber maps them. Adding a new tracked event later doesn't touch the emitter.

#### Client-side (portal JS SDK)

Ship `resources/js/analytics-sdk.js` exposing:
- `init({brandSlug, debug})` — issues an `anonymous_id` (persisted in localStorage), opens a session, starts auto-tracking page views
- `identify(clientId)` — called post-login; emits `lifecycle.identify` carrying both `anonymous_id` and `client_id` so the resolver can stitch histories
- `track(eventName, properties)` — queues an event with batching (default 2s window, flush on page unload via `navigator.sendBeacon`)
- `page(properties)` — convenience for `engagement.page_viewed`
- `reset()` — called on logout; issues a fresh `anonymous_id`

Batches POST to `POST /api/portal/events/batch` with `{events: [...]}`. The endpoint validates schemas, rate-limits per client/IP, and dispatches `RecordAnalyticsEvent` per event. Failures don't surface in the SDK — analytics must never break the portal.

#### External webhooks

PSP/KYC/telephony webhook handlers already exist (§§12, 13). Their normal processing emits domain events; the analytics subscriber translates relevant ones. No new direct webhook path needed for analytics ingestion.

### Identity resolution

When a pre-registration visitor browses landing pages and eventually registers:
1. JS SDK has been emitting events with `anonymous_id = A1`, `subject_type = anonymous`, `subject_id = null`
2. Registration completes; portal calls `identify(client_id = C1)`
3. `IdentityResolver` writes a row to `identity_aliases` (`anonymous_id A1 → client_id C1`) and emits `lifecycle.identify`
4. A background `BackfillIdentityJob` updates `subject_id`/`client_id`/`subject_type` on prior events with `anonymous_id = A1` (capped to the alias's session window to avoid stitching strangers' devices)
5. From this point, the SDK emits with both fields populated

Cross-device merging follows the same flow: when the same client logs in on a new device, the new `anonymous_id` aliases to their `client_id` and backfill runs over the new device's session events.

### Forwarding to external destinations (optional)

Pluggable `AnalyticsDestination` interface — `forward(EventDTO): void`. Stub implementations for Mixpanel, Amplitude, Segment, GA4, plus a generic internal-warehouse forwarder (S3/Parquet drop suitable for Snowflake/BigQuery ingestion). Per-brand `analytics_destinations` table configures which forwarders are active, credentials (encrypted), and an event-name allowlist/denylist.

`ForwardEventJob` fans out after the local write; failures don't block local writes. Retries with exponential backoff, dead-letter table. Most brokerages will start with the internal UI and add destinations later.

### Admin analytics interface (Filament)

A dedicated `Analytics` navigation cluster in the admin panel, scoped to the current brand tenant.

#### Pages

- **Overview** — KPI tiles (DAU/WAU/MAU, new clients today/this week/month, deposit volume today, conversion to first deposit, median time-to-KYC-approval) plus a brand-wide trend chart with three configurable event series.
- **Funnels** — admin-buildable definitions. Each is an ordered list of event-name steps with optional property filters and a max time-between-steps window. Output: per-step conversion rate, drop-off counts, median time-to-next-step, segment splits (by country, source, account type, etc.). Saved in `analytics_funnels` table.
- **Retention** — cohort grid. X-axis = cohort definition (registration week/month, or any "first event"); Y-axis = days/weeks since cohort entry. Cells show % of cohort that triggered a return event (configurable; defaults to `lifecycle.login`). Color heatmap, drill-down to the underlying client list.
- **Segments** — saved client groups defined by event-history + profile predicates. Reuses the existing `RuleBuilder` Filament component (§11) with analytics-event attributes registered (see Rule Engine integration below). Segments are first-class: viewable as a list of clients, exportable to CSV, usable as audience for any future campaign feature.
- **Trends** — time-series chart builder. Pick event, optional property filters, optional grouping dimension, granularity (hour/day/week/month). Save to a personal or shared library.
- **Event Explorer** — raw event stream with filters by name, client, date, properties. For debugging instrumentation and investigating support tickets ("did the client actually see X?").
- **Client Timeline** — on each Client detail page, a "Behavior" tab showing the per-client event timeline, filterable by category. Distinct from the Activities tab (CRM-internal actions) and the History tab (audit log of record edits).

#### Dashboard widgets

KPIs as Filament widgets for the main admin dashboard, brand-scoped: signups today, deposits today, withdrawals pending, KYC pipeline depth, top funnels' conversion rates. Drill-through to the Analytics pages.

#### Query performance

Analytics pages query through the `Query/` layer, which:
- Hits materialized aggregates (`daily_event_aggregates` per `(brand_id, event_name, day, group_by_dim)`) for common grain — refreshed by `RefreshDailyAggregatesJob` every 5 minutes (configurable, with manual refresh action)
- Falls back to direct partition-pruned queries for ad-hoc grain
- Caps result sizes; large pulls dispatch an async CSV export delivered via Media Library

### Rule Engine integration

Register analytics attributes via the existing `RuleAttribute` provider (§11). New attributes available everywhere rules are evaluated:

- `client.has_event(name, window_days)` → boolean
- `client.event_count(name, window_days)` → integer
- `client.last_event_at(name)` → datetime
- `client.events_in_funnel(funnel_id)` → integer (how many funnel steps completed)
- `client.in_segment(segment_id)` → boolean

This lets every existing rule consumer — visibility, approval, eligibility, account-type permissions, form gating — reference behavioral data without bespoke joins. Examples: "withdrawal auto-approve if `client.has_event('payments.withdrawal_completed', 365) AND amount_in_base < 500`", "show this account type only if `client.event_count('engagement.feature_used', 30) > 5`", "require this form if `client.in_segment(high_volume_traders)`".

Implement via Redis-cached counters that update incrementally as events arrive — these checks run hot and can't tolerate full-scan queries.

### Privacy & retention

- **PII handling** — each `event_definition` lists `pii_properties_json`. Ingestion stores raw values; the export/forwarding path applies the configured strategy per property (hash, mask, drop) before sending to external destinations or CSV. Internal admin views see raw values gated by an `analytics.view_pii` permission.
- **Per-brand retention window** (default 24 months). A scheduled job detaches/drops partitions past the window. Materialized aggregates persist longer (cheap, PII-free).
- **Consent gating** — a `client.analytics_consent` flag mirrors the brand's cookie/privacy banner choice. When false, the JS SDK no-ops (no events leave the browser) and the server-side subscriber drops engagement-category events for that client. Lifecycle/payments/KYC events tied to legitimate-interest processing still fire; document this per brand's privacy stance.
- **Right-to-erasure** — deleting a client triggers an `EraseClientAnalyticsJob` that nullifies `client_id`/`subject_id`/PII property values on their events (preserving aggregate integrity) and removes them from segments.

### Scale path

- **v1**: MySQL with monthly partitioning, materialized daily aggregates, Redis counters for rule-engine checks. Comfortable up to roughly 50M events/year per brand.
- **Later**: when scale demands, introduce ClickHouse (or similar columnar store) as the events store; the `Query/` layer abstracts the backend so the UI doesn't change. Forwarding-to-warehouse already exists as a sibling path if a brand wants their own data warehouse to be the primary query target.
- All ingest paths go through queues to absorb spikes; the ingestion endpoint never blocks on persistence.

---

## 18. Notifications & Messaging (clients)

Send transactional and lifecycle messages to clients over email, SMS, WhatsApp, Telegram, and in-app (with push designed-for-later), driven by domain events from across the system, with admin-editable templates per brand and per locale, client preferences, delivery tracking, and provider abstraction.

This section is about **client-facing** notifications. Admin-side notifications (approval queue arrivals, KYC review pending, telephony status, etc.) ride on Filament's built-in notifications + Laravel notifications and are mentioned in the relevant module sections.

### Channels

- **Email** — primary channel for everything substantive (welcome, KYC verdicts, transaction confirmations, statements). Uses Laravel Mail under the hood with a provider abstraction.
- **SMS** — short, time-sensitive (login OTP, transaction OTP, urgent withdrawal updates, suspicious-activity alerts).
- **WhatsApp** — rich messaging (text + media + buttons) via the WhatsApp Business API. Useful for transaction confirmations, document-upload prompts, and chase messages where higher engagement than email matters. Subject to Meta's template-approval and 24-hour-window rules (see WhatsApp constraints below).
- **Telegram** — rich messaging via the Telegram Bot API. No template approval, supports inline keyboards. Popular with retail traders in some regions; cheap to operate. Requires client opt-in via bot interaction (see linking flow below).
- **In-app** — banner/toast inside the portal. Reuses the same template engine; rendered as compact HTML.
- **Push** (web push + mobile push) — designed-for-later; channel interface defined, no v1 implementation.
- **Webhook** (per-brand outbound) — already covered in cross-cutting concerns; mentioned here for completeness because the notification trigger system fires webhooks too when configured.

Every channel implements a shared `NotificationChannel` interface so adding new ones doesn't ripple through the trigger or template layers.

### Provider abstraction

```
app/Domain/Notifications/
  Contracts/
    NotificationChannel.php           # send(NotifiableRecipient, RenderedMessage): DeliveryReceipt
    EmailProvider.php                 # subset for email
    SmsProvider.php                   # subset for SMS
    WhatsAppProvider.php              # subset for WhatsApp Business
    TelegramProvider.php              # subset for Telegram Bot API
    SupportsDeliveryTracking.php      # capability: provider reports delivered/opened/clicked/bounced via webhook
    SupportsTemplatedSend.php         # provider supports its own template ids (e.g. SendGrid templates, WhatsApp approved templates)
    SupportsRichMedia.php             # supports images, documents, buttons (WhatsApp, Telegram)
    SupportsInteractiveButtons.php    # quick-reply buttons / inline keyboards
  Providers/
    Email/
      Smtp/SmtpProvider.php
      SendGrid/SendGridProvider.php
      Mailgun/MailgunProvider.php
      Ses/SesProvider.php
      Postmark/PostmarkProvider.php
    Sms/
      Twilio/TwilioSmsProvider.php
      Vonage/VonageSmsProvider.php
      MessageBird/MessageBirdSmsProvider.php
      Sns/SnsSmsProvider.php
    WhatsApp/
      Twilio/TwilioWhatsAppProvider.php       # reference (lowest setup friction; same Twilio creds as SMS)
      MetaCloud/MetaCloudProvider.php         # direct Meta Cloud API
      ThreeSixtyDialog/ThreeSixtyDialogProvider.php
      MessageBird/MessageBirdWhatsAppProvider.php
    Telegram/
      BotApi/TelegramBotApiProvider.php       # direct Bot API; per-brand bot token
  ProviderRegistry.php
  ProviderManager.php                 # resolves provider per-brand per-channel with fallback chain
  Telegram/                           # bot lifecycle + linking flow
    BotWebhookHandler.php             # receives /start and other bot updates
    LinkTelegramAccountAction.php
    Models/TelegramLink.php           # client_id <-> chat_id binding
```

`notification_channel_configurations` table (per brand, per channel):
- `id`, `brand_id`, `channel` (`email` / `sms` / `whatsapp` / `telegram` / `in_app` / `push`), `provider_code`, `display_name`
- `is_active`, `priority` (for fallback chain — try priority 1, on failure try 2)
- `credentials_encrypted_json`
- `default_from_address` / `default_from_phone` / `default_from_name` (channel-appropriate; for Telegram a bot username/handle, for WhatsApp a business display name and verified phone number)
- `settings_json` (provider-specific, e.g. SendGrid `ip_pool_name`, Twilio `messaging_service_sid`, WhatsApp `business_account_id` and `phone_number_id`, Telegram `bot_token` and `bot_username`)
- `dkim_domain`, `spf_status`, `dmarc_status` (cached health flags for email, refreshed by a scheduled check job)
- For WhatsApp: `business_verification_status`, `phone_number_quality_rating` (cached; surfaced as health indicators in the admin)

Brands can run multiple providers per channel — e.g. SendGrid as primary, SES as failover. The manager picks priority 1; if delivery fails before reaching the provider's edge (auth error, rate-limit hit), it falls through to priority 2. Once a provider accepts the message for delivery, no further failover — handing it to two providers would cause duplicate delivery.

### WhatsApp-specific constraints

WhatsApp Business has two rules that differ from every other channel and the implementation must respect both:

1. **Template approval**. Outside the customer-service window (below), only Meta-pre-approved message templates can be sent. Our `notification_templates` row for a WhatsApp template must carry the `provider_template_id` (the Meta-approved template name) and the `template_variables_json` (positional or named parameters Meta expects). When the admin saves a WhatsApp template, the editor enforces this and surfaces the provider's current approval status (`pending` / `approved` / `rejected` with reason).
2. **24-hour customer-service window**. Within 24 hours of an inbound message from the client, free-form WhatsApp messages are allowed. Outside that window, only approved templates may be sent. Our `whatsapp_conversations` table tracks the last inbound message per `(brand, client)`; the sender consults it before each send. If the window is closed and the template isn't pre-approved, the send fails with a `whatsapp_window_closed` reason rather than silently dropping.

A `whatsapp_template_sync` admin action pulls the brand's currently-approved template catalog from the provider so the local registry stays in sync.

### Telegram-specific concerns

Telegram delivery requires a bot **and** an authenticated link between that bot and the client — Telegram doesn't expose users by phone number to bots, only by chat ID after the user initiates contact.

#### Linking flow

The portal "Communication Preferences" page (and selected onboarding steps where Telegram opt-in helps) renders a "Connect Telegram" button. The flow:

1. Server generates a short-lived signed link token bound to the client + brand
2. Button opens `https://t.me/{brand_bot_username}?start={token}` in the Telegram app
3. The client taps "Start" in Telegram; the bot receives a `/start` update with the token in the payload
4. `BotWebhookHandler` verifies the token, captures the `chat_id` and Telegram `username` (when visible), writes a row to `telegram_links` (`client_id`, `brand_id`, `chat_id`, `telegram_username`, `linked_at`)
5. The bot sends a confirmation back into the chat ("You're connected, you'll receive notifications here. Type /stop to unsubscribe.")
6. Portal UI reflects the linked state and the client can now receive Telegram notifications

`/stop` and `/unsubscribe` bot commands flip the preference automatically and acknowledge in-chat.

#### Bot configuration

Each brand configures its own bot (created via Telegram's `@BotFather`):
- Bot token stored encrypted in `notification_channel_configurations.credentials_encrypted_json`
- Bot username displayed as the "from" identity
- Webhook endpoint: `/webhooks/notifications/telegram/{brand_slug}` — Telegram pushes updates here for `/start`, `/stop`, replies, and delivery callbacks
- Optional bot commands list configured per brand (e.g. `/balance`, `/status` — out of scope for v1 but the routing exists)

### Templates

`notification_templates` table:
- `id`, `brand_id`, `code` (machine identifier, unique per `(brand_id, channel, locale)`, e.g. `kyc.document_approved`)
- `channel` enum: `email` / `sms` / `whatsapp` / `telegram` / `in_app` / `push`
- `locale` (e.g. `en`, `de`, `es`; brand default locale used as fallback when client's locale has no template)
- `name` (admin-readable label), `description`, `category` (mirrors event categories from §17 for organization)
- `subject` (email subject line; supports placeholders; null for non-email channels)
- `body_source_format` enum: `mjml` / `html` / `markdown` / `plain` (email); `plain` (SMS); `whatsapp_template` / `whatsapp_freeform` (WhatsApp); `telegram_markdown_v2` / `telegram_html` / `telegram_plain` (Telegram); `html` (in-app)
- `body_source` (the source content — raw MJML/HTML/Markdown/plain text with placeholders)
- `body_compiled_html` (rendered HTML cached after MJML/Markdown compilation; recompiled on save)
- `body_compiled_text` (plain-text fallback for email clients; auto-generated from HTML, admin-overridable)
- `from_address`, `from_name`, `reply_to` (overrides per template; null falls back to channel config defaults)
- `provider_template_id` (optional — when set, the message is sent using the provider's own template engine with our variables passed as data; **required** for WhatsApp templates intended for use outside the 24-hour window)
- `template_variables_json` (positional/named parameter declarations — important for WhatsApp Meta-approved templates where parameter order matters)
- `media_json` (rich-media attachments for WhatsApp/Telegram — header image, document, video; URLs resolved at send time)
- `interactive_json` (quick-reply or call-to-action buttons for WhatsApp/Telegram inline keyboards — declared as `[{text, payload_or_url}, …]`)
- `attachments_json` (list of media references for email — e.g. attach a generated PDF statement; resolved at send time)
- `version`, `is_active`, `created_by`, `updated_by`
- timestamps

#### Placeholder language

Templates use `{{ variable }}` syntax rendered via a sandboxed Twig-style engine (recommend `twigbridge` or a hand-rolled subset of Blade — explicitly **not** raw Blade, to keep arbitrary PHP out of admin-edited content).

Available variables per render context: `client.*` (first name, full name, locale, country, verification level, custom fields), `brand.*` (name, logo URL, support email, website), event-specific data passed by the trigger (e.g. `transaction.amount`, `transaction.currency`, `document.type_name`, `account.platform_login`). Each notification template declares its expected variable schema (`expected_variables_json`) so the admin editor can show available placeholders and the renderer can warn on missing data instead of leaving `{{ amount }}` literal in a sent email.

Helpers: `{{ amount | money(currency) }}`, `{{ date | datetime(format) }}`, `{{ url | brand_url }}`, `{{ value | t('translation.key') }}`. Whitelisted; no user-defined helpers.

#### Designer (Filament)

A `NotificationTemplateResource` in the admin panel with:

- **Editor**: split-pane with source on the left (MJML/HTML/Markdown/plain depending on channel), live preview on the right (renders against a chosen sample client — picked from a dropdown — and event payload). MJML preferred for emails (industry standard for transactional, handles client-quirk HTML for you); recommended package `spatie/laravel-mjml` or equivalent. For brands that want full visual drag-drop, an optional plugin slot accepts a v5-compatible block editor (e.g. GrapesJS or EmailBuilder), outputting MJML or HTML — but the canonical store is the source string, not editor-internal JSON.
- **Variable inserter**: dropdown of the declared `expected_variables` for the template's event, click to insert at cursor.
- **Test send**: send a one-off to a specified email/phone with sample data; logged to a separate `notification_test_sends` table so it never lands on the real `notifications` audit.
- **Versioning**: every save creates a new version row; the active version is the one used for sends. Admins can revert to a prior version or diff against it.
- **Per-brand inheritance**: a "global" template (nullable `brand_id`) seeds new brands; per-brand templates override the global; per-locale templates further specialize. Resolution at send-time: `(brand, locale)` → `(brand, default_locale)` → `(global, locale)` → `(global, default_locale)`.

Seed templates ship for every event in the trigger registry (see below) so a fresh brand isn't a blank slate — admins customize from a working starting point rather than authoring from zero.

### Trigger registry (event → notification mapping)

`notification_triggers` table:
- `id`, `brand_id` (nullable for global defaults), `event_name` (matches the analytics event taxonomy from §17 OR an internal domain event name — see Subscriber below), `name`, `description`
- `template_code` (which template to render — resolved through the locale fallback chain at send time)
- `channels_json` (which channels to send on: `["email"]`, `["email", "sms"]`, etc. — multiple channels for the same event each render their own template variant)
- `eligibility_rules_json` — Rule Engine (§11) — when does this trigger fire? (e.g. "only if amount > $500", "only if client.country in [US, CA]"). Lets brands suppress otherwise-noisy notifications.
- `delay_seconds` (nullable — wait N seconds before sending; useful for batching or letting downstream state settle)
- `dedupe_window_seconds` (nullable — suppress repeat sends within window for the same `(client, trigger)`)
- `is_active`
- `priority` (ordering when multiple triggers match the same event)

A single domain event can match zero, one, or many triggers — admins might want both an SMS and an email for a high-value withdrawal, while a low-value one gets only email.

#### Subscriber

A `NotificationDispatchSubscriber` listens to:
- The analytics event stream (§17) — every analytics event is a candidate trigger source
- Direct domain events that don't always become analytics events (e.g. `LoginFromNewDevice`, `SuspiciousActivityDetected`)

On match: build the render context from the event payload + client + brand, run eligibility rules, apply dedupe, schedule the send via `SendNotificationJob`. Failures don't block the publisher — notifications are best-effort with retry.

### Common triggers (seeded defaults)

A starter set of triggers + templates ships pre-configured, covering the events the user explicitly called out plus the obvious siblings. Brands can deactivate, override, or extend.

**Lifecycle**
- `lifecycle.registration_completed` → welcome email (always), SMS welcome (optional, off by default)
- `lifecycle.login` (from new device only — gated by Rule Engine on context.device_fingerprint) → security email
- `lifecycle.password_reset_requested` → email with reset link
- `lifecycle.password_changed` → confirmation email
- Internal `EmailVerificationRequested` → email with verification link

**KYC**
- `kyc.flow_started` → "we've started reviewing your documents" email
- `kyc.document_uploaded` → "we received your X" email
- `kyc.document_approved` → email
- `kyc.document_rejected` → email with rejection reason and re-upload link
- `kyc.verification_level_promoted` → "your account is now verified" email + SMS
- Internal `DocumentExpiringSoon` (scheduled job, configurable window) → renewal reminder email

**Account**
- `accounts.opened` → "your trading account is ready" email; conditionally includes credentials when `show_credentials_after_creation = true` on the account type
- `accounts.platform_creation_failed` → support-contact email (and an admin alert separately)

**Payments**
- `payments.deposit_completed` → confirmation email + SMS (configurable thresholds)
- `payments.deposit_failed` → email with retry guidance
- `payments.withdrawal_requested` → "we received your withdrawal request" email
- `payments.withdrawal_approved` / `payments.withdrawal_completed` → email + SMS
- `payments.withdrawal_rejected` → email with reason
- `payments.transfer_completed` → email
- `payments.approval_queued` (the operation went into manual review) → optional "we're reviewing" email — off by default to avoid noise

**Trading & balance**
- Internal `MarginCallTriggered` / `StopOutTriggered` (sourced from periodic balance checks against trade sync data) → urgent email + SMS
- Internal `BonusGranted` → "bonus credited" email
- Internal `BonusExpiringSoon` → reminder email
- Internal `BonusRevoked` → email with reason

**Forms & verification chase**
- `forms.mandatory_required` (when a new mandatory form becomes blocking) → email
- `forms.submission_approved` / `forms.submission_rejected` → email

**Security**
- `LoginFromNewIp`, `MultipleFailedLogins` → email
- `TwoFactorEnabled` / `TwoFactorDisabled` → confirmation email

All seeded triggers have eligibility rules editable per brand to silence categories the brand doesn't want.

### Client preferences

`client_notification_preferences` table:
- `client_id`, `category` (mirrors notification template categories: `account`, `payments`, `security`, `marketing`, etc.), `channel` (`email`/`sms`/`whatsapp`/`telegram`/`in_app`/`push`)
- `subscribed` (bool)
- `updated_at`

Granularity: per (category, channel). Defaults to subscribed for all transactional categories at registration; **marketing is opt-in only**, never defaulted on. Security category cannot be unsubscribed from (gated in UI and enforced server-side).

Portal UI: "Communication Preferences" page with a category × channel grid of toggles.

Each email includes a one-click unsubscribe link for non-security categories. SMS includes "STOP to unsubscribe" handling via the provider's STOP webhook → flips the preference automatically.

#### Quiet hours

Optional per-client quiet hours (`quiet_hours_start`, `quiet_hours_end`, `quiet_hours_timezone`) on the client record. Non-urgent notifications respect quiet hours: SMS is delayed until end of quiet period; email goes out (most clients don't care about email arrival times). Notifications tagged `urgency=high` (security, margin call, stop out) bypass quiet hours.

### Delivery tracking

`notifications` table (one row per send attempt, per channel — *not* the existing Laravel `notifications` DB table; named explicitly):
- `id` UUID, `brand_id`, `client_id`
- `trigger_id` (FK to `notification_triggers`, nullable for ad-hoc sends)
- `template_id` (FK to `notification_templates`, snapshot of version used)
- `channel`, `provider_code`
- `recipient_address` (email / phone / Telegram chat_id, encrypted — addressing format determined by channel)
- `subject`, `body_html`, `body_text` (rendered final content for audit; size-capped, large bodies stored as Media Library references)
- `event_id` (the analytics event that triggered this, when applicable)
- `status` — state machine: `queued` → `sending` → `sent` → `delivered` / `opened` / `clicked` / `bounced` / `complained` / `failed`
- `provider_message_id`, `provider_response_payload_json`
- `attempts`, `last_error`, `last_attempt_at`
- `scheduled_for`, `sent_at`, `delivered_at`, `opened_at`, `clicked_at`, `bounced_at`
- timestamps, soft deletes

Provider webhooks (SendGrid event webhook, Twilio status callbacks, etc.) hit `/webhooks/notifications/{provider}`, signature-verified, queue-backed, and update the `notifications` row's status + timestamp fields. Each meaningful update also emits an analytics event (`engagement.notification_opened`, `engagement.notification_clicked`) so the analytics layer (§17) can chart engagement.

Bounce/complaint handling: hard bounces flip the client's address to `suppressed`; future sends to that address skip. Complaints (spam reports) auto-unsubscribe the category and notify support to investigate.

### Admin UI

- **Templates** — the `NotificationTemplateResource` described above
- **Triggers** — Filament resource for the registry, with the same RuleBuilder used elsewhere for eligibility
- **Channel configurations** — per-brand provider setup with credential storage, test-send action, deliverability health (DKIM/SPF/DMARC status indicators)
- **Sent log** — searchable `notifications` table with filters by client, channel, template, status, date; per-row detail showing the rendered HTML and provider response payload
- **Suppression list** — emails and phones flagged as bounced/complained/manually suppressed; admin can manually add or remove
- **Failure dashboard widget** — bounce rate, delivery rate, opens, clicks per template over time; alerts when a template's bounce rate exceeds a threshold

### Rate limiting & throttling

- Per-brand provider rate limits enforced via Redis token bucket (so we don't outpace what we've paid the provider for)
- Per-client cap (e.g. max 20 emails / hour, max 5 SMS / hour) to prevent runaway loops if a trigger misfires
- Per-trigger cap with dedupe window (covered above) for the same `(client, trigger)` pair

### Compliance & legal

- Unsubscribe links and headers (`List-Unsubscribe`, `List-Unsubscribe-Post`) on every email; CAN-SPAM and EU compliance footers per brand
- SMS STOP/HELP handling per country (regulatory requirement in many jurisdictions)
- Consent timestamps stored on subscribe/unsubscribe so we can prove when consent was given
- Marketing-specific consent flag separate from transactional — required for any non-transactional send

### Out of scope (for v1)

- Drip campaigns / sequences (one-to-many automation beyond single-event triggers)
- A/B testing of templates
- Personalization beyond simple variable substitution (e.g. ML-driven send-time optimization)
- Mobile push (interface defined, no client-side push receiver)
- Web push (same — interface defined, no v1 implementation)
- WhatsApp interactive flows beyond simple quick-reply buttons (Flows API)
- Telegram MiniApps / payments inside Telegram

---

## 19. Partners (IB & Affiliates)

A unified Partners program. Existing **Clients** can apply to become Partners, who refer new leads/clients via tracking links and banners and earn commissions based on configurable commission plans. The system covers IB (Introducing Broker — ongoing rev-share / volume rebates), Affiliate (CPA / CPL), and hybrid models under one umbrella entity called "Partner." A dedicated **Partners panel** — the third Filament panel alongside Admin and Client Portal — gives partners self-service access to their links, stats, downline, and payouts.

### Concept & terminology

IB and Affiliate are different commission models, not different entities. The term **Partner** refers to anyone with a referral arrangement with the brand; the **commission plan** assigned to them determines whether they behave as a pure affiliate (CPA flat-fee on conversion), an IB (volume/spread-based ongoing rev-share), or a hybrid.

A Client can become a Partner without losing their Client identity — the same person can simultaneously trade their own account and earn from referred clients. The Partner record is a 1:1 extension of the Client record, brand-scoped (a person who partners under multiple brands has multiple Partner records, mirroring how Client records work).

**Multi-tier** (also called sub-IB / master IB) is supported: a Partner can recruit other Partners; the recruiting partner ("upline") earns an override on the recruited partner's commissions. Tree depth is bounded by a brand-configurable `max_partner_tier` (default 3, hard cap 5) to prevent unbounded MLM growth.

### Entity model

`partners` table — 1:1 with `clients`:
- `id`, `brand_id`, `client_id` (unique per brand — one Partner per Client per brand)
- `code` (the partner's tracking identifier, used in URLs; alphanumeric, auto-generated, immutable; unique per brand)
- `parent_partner_id` (nullable — for sub-IB; null = top-level partner)
- `commission_plan_id` (FK)
- `tier_level` (computed depth from a top-level partner)
- `status` — state machine: `applied` → `under_review` → `approved` / `rejected` / `suspended` / `terminated`
- `applied_at`, `approved_at`, `approved_by`, `rejection_reason_code`, `rejection_reason_text`
- `application_data_json` (snapshot of the application form submission at decision time, so the displayed application stays stable even if the form definition changes later)
- `tax_info_json` (encrypted — tax ID, country of tax residence, W-8/W-9 status)
- `payout_method`, `payout_details_encrypted_json`, `payout_minimum_in_base`
- `attribution_window_days` (per-partner override; defaults to brand-level setting, default 90)
- `notes` (internal, not visible to partner)
- timestamps, soft deletes

Partner identity reuses the Client login — no separate auth flow. A Client whose Partner record is `approved` can access the Partners panel; one whose record is `applied` / `under_review` sees a status page; `rejected` / `suspended` / `terminated` see appropriate messages.

#### Multi-tier mechanics

Partners form a tree rooted at top-level partners (`parent_partner_id IS NULL`). When Partner B is recruited by Partner A, B's row has `parent_partner_id = A.id`. Conversions and commissions of B propagate to A as override commissions, subject to A's plan and brand-level multi-tier settings.

Setting `parent_partner_id` happens at partner-application time based on the *current* referring partner for that client (whichever partner's cookie attributed their original lead). A client referred by Partner A who later applies to become a partner themselves has their Partner record placed under Partner A in the tree. A client with no referring partner becomes a top-level partner.

### Partners panel (third Filament panel)

Mounted at `/partner/{brand-slug}/...`, paralleling the Client portal's URL shape. Brand is the Filament tenant. Uses the same Client authentication but gates panel access on `Partner::status === 'approved'`:

```
app/Filament/Partner/
  Pages/
    Dashboard.php
    TrackingLinks.php
    Banners.php
    Downline.php
    Conversions.php
    Commissions.php
    Payouts.php
    Profile.php
  Resources/
    PartnerClientResource.php   # PII-masked view of referred clients
    PayoutRequestResource.php
```

**PII masking** — a sub-partner viewing the clients in their downline never sees raw email, full name, or contact details — only first name + last initial, country, registration date, status badge, and aggregate stats (deposits, volume, commissions generated). The brand-level `partner_pii_disclosure_policy` setting can relax this for direct referrals (top-level relationship) while keeping masking for indirect downline. Compliance teams typically prefer aggressive masking; configurable so brands choose the line.

### Application & approval

A Client initiates partner signup from a "Become a Partner" call-to-action in the Client portal:

1. Renders a brand-configured `partner_application_form` (built with the same form engine as §10) — captures business name, country, tax residence, anticipated channels, marketing plan, expected referral volume, etc.
2. Submission creates a `partners` row with `status = applied` and attaches the form submission. Required documents (KYC for partners — often stricter than client-side KYC; e.g. utility bill + company registration for corporate partners) are requested via the document requirements mechanism (§12) with `trigger = partner_application`.
3. Admin reviews in a `Partner Applications` Filament page. Approve/reject actions go through the existing **auto-approval engine** (§13) configured for a new `partner_application` operation type — same queue UI, same rule format, same audit trail. Most applications go to manual review by default; brands can configure auto-approval rules (e.g. auto-approve if `client.verification_level >= tier_2 AND client.country in [list]`).
4. On `approved`: partner code is generated, default commission plan is assigned (per brand setting; admins can override before approval), welcome notification fires (template `partners.application_approved` from §18), and a `partners.approved` analytics event is emitted.
5. On `rejected`: notification fires with reason; the Client remains a Client.

The application form, required documents, and default commission plan are all per-brand configurable.

### Commission plans

`commission_plans` table:
- `id`, `brand_id`, `name`, `code`, `description`
### Commission plans

A **commission plan** is the contract between the brand and a partner: it defines how the partner earns when their referred clients are active, what bounds apply to overrides on their downline, and which client behaviors qualify. Plans are admin-defined, brand-scoped, and assigned per partner (with an `is_default` plan kicking in on approval unless an admin overrides).

#### How plans work — the calculation model in one paragraph

When a triggering event fires (a closed trade, a qualifying deposit, a verification promotion), the calculator looks up the referred client's direct partner, walks up the partner tree, and for each partner in the chain evaluates the relevant plan rules against the event. Each evaluation may produce a `commission_record`. Multi-tier overrides flow through partner-edge configurations (see Tree splits below). The brand cap on each partner-edge prevents partners from negotiating combined payouts that exceed the broker's pool. The hold window, clawback semantics, and approval flow then govern when those records become payable.

#### `commission_plans` table

- `id`, `brand_id`, `name`, `code`, `description`
- `kind` enum: `cpa` / `cpl` / `revshare` / `volume_rebate` / `hybrid`
- `is_active`, `is_default`
- `eligibility_rules_json` — Rule Engine (§11) — which referred clients generate commissions (e.g. exclude high-risk countries, require client verification level ≥ tier 2 before any commission accrues)
- `qualifying_rules_json` — Rule Engine — when a referral "qualifies" for the conversion event (e.g. `client.deposits_total_lifetime_in_base >= 500` for CPA; `client.first_trade_completed = true` for some hybrid models)
- `commission_hold_days` (default 14; how long new records stay `pending` before promotion to `approved`)
- `max_tier_override_rate` (decimal — brand-enforced ceiling on what any partner on this plan can take as an override from their downline; defaults to whatever the brand allows globally)
- `min_partner_keep_rate` (decimal — brand-enforced floor on what a downline partner keeps after upline overrides; protects the bottom of the tree from being squeezed to zero)
- `allow_client_rebates` (bool — whether partners on this plan are allowed to grant client rebates; see Client rebates below)
- `max_client_rebate_rate` (decimal — ceiling on per-client rebate percentage)
- timestamps, soft deletes

#### Plan kinds — what each one means in practice

Each kind is just a default shape; rules in `commission_plan_rules` (below) do the real work. The kind is a labeling/UX hint for admins and a constraint on which event triggers are typically expected.

- **`cpa`** (Cost Per Acquisition) — flat one-time payout when a referred client meets a qualification threshold (e.g. $200 when client makes a first deposit of $500+). Typical rule: `event_trigger = client_qualified`, `formula = flat_amount`, with the qualification gate in the plan's `qualifying_rules_json`.
- **`cpl`** (Cost Per Lead) — flat one-time payout on a qualifying lead (registration + minimal validation). Abuse-prone; usually small amount. Same shape as CPA with a lighter qualifying rule.
- **`revshare`** — ongoing percentage of broker revenue per trade. Typical rule: `event_trigger = trade_closed`, `formula = percent_of_spread` or `percent_of_commission_charged`. Continues for the client's lifetime (or until the plan dictates otherwise).
- **`volume_rebate`** — flat per-lot rebate on closed trades. Typical rule: `event_trigger = trade_closed`, `formula = per_lot`, with `amount_or_rate` set to a $/lot value. Often tiered by symbol category (FX major vs metals vs indices).
- **`hybrid`** — combination, expressed by having multiple rules in the same plan (e.g. a CPA-style `client_qualified` rule plus a `trade_closed` rev-share rule). The `kind` field is informational; the plan rules do the work.

#### `commission_plan_rules` table — the actual computation units

- `id`, `commission_plan_id`, `name`, `description`
- `event_trigger` enum: `client_qualified` (one-time, for CPA/CPL) / `trade_closed` (rev-share, volume rebates) / `transaction_completed` (deposit-based one-time rebates) / `monthly_volume_threshold` (period-aggregated tier-ups)
- `conditions_json` — Rule Engine subtree evaluated against the triggering entity (e.g. trade.symbol_category, trade.volume_lots ≥ 0.01, transaction.amount_in_base ≥ 100, client.account_type.code = 'ecn')
- `formula` enum: `flat_amount` / `percent_of_volume` / `per_lot` / `percent_of_spread` / `percent_of_commission_charged` / `percent_of_swap` / `percent_of_pnl_loss` (the last is for brokers who pay IBs from client losses; controversial but used in some jurisdictions)
- `amount_or_rate` (decimal — the flat amount or rate; interpretation depends on `formula`)
- `currency` (for flat amounts; conversion via §14 when source differs from base)
- `cap_per_referral_per_period_json` (caps: `{per_client: {amount: 100, period: month}}`, `{per_partner: {amount: 5000, period: month}}`)
- `priority` (when multiple rules match the same event, ordering)
- `multi_match_mode` enum: `first_match` (only the highest-priority matching rule fires) / `additive` (all matching rules sum into one or multiple records — `merge_into_single_record` flag controls)
- `is_active`

#### Worked examples

**Example 1 — Volume rebate plan with symbol tiers** (kind=`volume_rebate`):

| priority | conditions | formula | rate | notes |
|----------|-----------|---------|------|-------|
| 10 | `trade.symbol_category = 'fx_major'` | per_lot | $5 | EURUSD, GBPUSD etc. |
| 20 | `trade.symbol_category = 'metals'` | per_lot | $8 | gold, silver |
| 30 | `trade.symbol_category = 'crypto'` | per_lot | $15 | BTC/ETH |
| 99 | (catch-all) | per_lot | $3 | everything else |

`multi_match_mode = first_match`. A closed 0.5-lot BTC trade triggers rule priority 30, producing a $7.50 commission record (0.5 × $15).

**Example 2 — Hybrid CPA + rev-share plan**:

| priority | trigger | conditions | formula | rate |
|----------|--------|-----------|---------|------|
| 10 | client_qualified | (plan-level `qualifying_rules` already gates: deposits_total ≥ $500) | flat_amount | $150 |
| 20 | trade_closed | `trade.symbol_category = 'fx_major'` | percent_of_spread | 30% |
| 30 | trade_closed | `trade.symbol_category = 'metals'` | percent_of_spread | 25% |

`multi_match_mode = first_match` for `trade_closed` rules; the `client_qualified` rule fires independently on its own trigger. Same client generates one $150 CPA when they first qualify, plus ongoing 30% / 25% revshare on every closed trade thereafter.

**Example 3 — Volume tier with monthly threshold** (more nuanced):

A partner earns a base $5/lot, but when their monthly volume exceeds 1000 lots they get $7/lot retroactively for the month. Modeled as two rules — one at trade_closed for the base, plus a `monthly_volume_threshold` rule that fires the retroactive uplift via a delta commission record at month-end. The threshold rule's `conditions_json` includes `partner.this_month_lots >= 1000`.

#### Rule evaluation order

When a triggering event arrives:
1. Calculator finds the referred client's direct partner P0
2. For each partner P in the chain [P0, P0.parent, P0.parent.parent, …] up to `max_partner_tier`:
   - Check plan `eligibility_rules` — does this client qualify for this partner's plan at all?
   - Find all rules in the partner's plan matching the event trigger
   - Evaluate `conditions_json` for each
   - Resolve `multi_match_mode` (first_match returns the top-priority match; additive returns all matches; in either case, evaluate `cap_per_referral_per_period_json`)
   - Compute amounts
3. For each computed amount, determine the **edge override** between this partner and the level below (see Tree splits) to figure out how much actually accrues to P vs flows further up. This is the step that makes the model partner-controlled rather than brand-rigid.
4. Persist `commission_records` for each non-zero amount.

#### Partner tree splits (partner-controlled multi-tier overrides)

Brand-defined tier rates aren't flexible enough — different partners negotiate different splits with their downline. Each **edge** in the partner tree (parent → child) carries its own override rate, set by the upline within brand-defined bounds.

`partner_tree_splits` table — one row per parent → child edge:
- `id`, `brand_id`, `parent_partner_id`, `child_partner_id` (unique pair; one split per edge)
- `kind` enum: `percentage` / `fixed_per_lot` / `fixed_per_qualified_conversion` / `mixed`
- `percentage` (decimal — when `kind = percentage` or `mixed`; what fraction of the child's accrued commission flows to the parent as override)
- `fixed_per_lot` (decimal — when `kind = fixed_per_lot` or `mixed`; a flat $/lot the parent earns from the child's trade-closed events; combines additively with percentage when `mixed`)
- `fixed_per_qualified_conversion` (decimal — when `kind = fixed_per_qualified_conversion` or `mixed`; a flat amount per CPA event downline)
- `currency` (for fixed amounts)
- `set_by_user_id` (the partner-user who set this — for audit)
- `set_at`
- `is_active`
- timestamps, soft deletes

**Who sets the rate.** The **upline** (parent) sets the rate on each edge to their direct downline, subject to:
- The plan-level `max_tier_override_rate` (ceiling — upline can't take more than X%)
- The plan-level `min_partner_keep_rate` (floor — downline must keep at least Y%; mathematically constrains what the upline can take when combined with all upstream overrides)
- A brand-level admin override that can pin a specific edge if a partner is gaming the system

If no `partner_tree_splits` row exists for an edge, a brand-level default rate applies (configured per brand in a `partner_tree_split_defaults` table). New partner recruitments start with this default; the upline can adjust it before or after.

**Composition — how overrides cascade through tiers.** When a trade closes for a client referred by direct partner D0:
1. D0 earns whatever their plan dictates from the trade — call it $X
2. The edge D0 → D1 (D0's upline) carries an override rate (e.g. 20%) — D1 accrues $X × 20% = $X1
3. The edge D1 → D2 carries an override rate (e.g. 15%) — D2 accrues $X1 × 15% = $X2
4. And so on, up to the brand's `max_partner_tier`

Each level takes its cut **from the previous level's commission**, not from the original event amount. This means upstream overrides are diluted by intermediate splits — exactly how forex IB hierarchies work in practice. If the cascade exceeds `max_partner_tier`, it stops.

**Combined cap enforcement.** When the calculator computes the cascade, it sums the total of all override commissions plus the direct partner's commission and checks against the brand's `total_partner_pool_cap` (optional). If the sum exceeds the cap, override amounts are scaled down proportionally — never reduces the direct partner's commission, only the upline overrides. This protects the broker from over-payout when partners negotiate generously among themselves.

**Worked tree example** — assume a client referred by D0 trades 1 lot of EURUSD; D0's plan pays $5/lot; the chain is D0 → D1 → D2.

| Level | Source commission | Edge override rate | Override earned |
|-------|-------------------|---------------------|-----------------|
| D0 (direct) | n/a — direct earner | n/a | $5.00 |
| D1 (D0's parent) | $5.00 (D0's earning) | 20% | $1.00 |
| D2 (D1's parent) | $1.00 (D1's override) | 15% | $0.15 |

Total broker payout: $6.15. D0 set their D0→D1 edge rate at 20%; D1 set their D1→D2 edge rate at 15%. Both within plan bounds.

**UI for setting edges.** In the Partner panel, each partner has a "My Downline" page listing their direct recruits. For each recruit, the partner sees the current edge split and an "Adjust" action that opens a form bounded by plan limits. Changes audit-log with the partner user who made them, and notify the affected downline partner ("Your upline has updated your split — your effective payout on Y is now Z").

#### Partner-to-client rebates

Partners can grant a percentage of their commissions back to specific referred clients — a common forex retention tactic ("trade with me, I'll give you 30% of what I earn from your trades as cashback").

`partner_client_rebates` table — partner-decided rebate per client:
- `id`, `brand_id`, `partner_id`, `client_id` (must be a client referred by this partner)
- `rate` (decimal — percentage of partner's direct commission that flows back to the client as rebate)
- `applies_to_event_triggers_json` (subset of `[trade_closed, transaction_completed, client_qualified]` the rebate applies to — partner can rebate trade revshare but not the one-time CPA, for example)
- `currency_for_credit` (the client's account currency the rebate is credited into; converted via §14)
- `min_payout_threshold_in_base` (optional — accumulate small rebates until they hit a threshold)
- `set_by_user_id`, `set_at`, `is_active`
- timestamps, soft deletes

**Enforcement.** The rate is bounded by the plan's `max_client_rebate_rate` (set per plan; default 50%, hard ceiling 90% so partners can't give it all back as a tax-dodging arrangement). Only partners on plans with `allow_client_rebates = true` see the rebate-setup UI.

**How it composes with the cascade.** Rebates are computed *after* the direct partner's commission is determined and *before* upline overrides cascade. The rebate reduces the partner's net keep but is **modeled as a separate commission_record** for audit purposes:
- Original commission_record: full amount to partner, with `client_rebate_amount` populated showing how much will flow to the client
- A child commission_record (kind `client_rebate`) for the client (technically the client isn't a partner, but the record uses the same table with a `recipient_type` polymorphic field; see schema note below) representing the rebate
- The cascade override for upline partners is computed against the partner's **gross** commission (before rebate) so partners can't game upline by rebating everything to clients

**Crediting the client.** When the rebate's commission record reaches `approved` status, an internal-transfer-style operation credits the rebate to the client's trading account (their preferred account; configurable per client with a sensible default). Uses the existing `internal_transfer` mechanism from §13, with `affects_bucket = balance` (rebates are typically withdrawable). Records the transfer as part of the client's normal transaction history with a clear "Rebate from {partner_name}" comment.

If the client doesn't have a suitable trading account at the moment of rebate maturity, the rebate accrues in a `client_rebate_balance` (per client per currency) and credits when the client opens an eligible account or on a configurable forced-payout schedule.

#### Schema note — extending `commission_records` for the new payout targets

The `commission_records` table now needs to carry rebate destinations and edge-override context. Updated columns:

- `recipient_type` enum: `partner` (the common case) / `client_rebate` (the destination is the client of the source partner)
- `recipient_partner_id`, `recipient_client_id` (mutually exclusive — populated based on `recipient_type`)
- `source_partner_id` (the partner whose activity produced this commission — the direct earner; same as `recipient_partner_id` for tier-0 records, the downline partner for tier-N records, the source partner whose rebate this is for `client_rebate` records)
- `tier` (0 = direct earner; 1+ = upline override; -1 = client rebate, sitting "below" the direct earner in the flow)
- `cascade_chain_json` (audit snapshot — the full chain of partners and edges that contributed to this record's existence; supports the audit and dispute flows)
- `partner_tree_split_id` (nullable FK — for tier ≥ 1 records, the edge that produced this override)
- `partner_client_rebate_id` (nullable FK — for tier = -1 records, the rebate rule that produced this)
- All other fields from the previous table definition remain.

The old single-purpose `partner_id` field becomes `recipient_partner_id`, with the polymorphic recipient model handling both partners and clients cleanly.

### Tracking links & banners

#### Tracking links

`partner_tracking_links` table:
- `id`, `partner_id`, `brand_id`
- `slug` (short, unique per partner — appears in the URL; auto-generated, partner-customizable)
- `name` (partner's label, e.g. "Newsletter Q1")
- `destination_path` (where to land on the brand site — e.g. `/`, `/promos/welcome`, a campaign page)
- `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term` (admin- or partner-set; passed through to lead attribution)
- `custom_params_json` (additional `sub1`…`sub10` slots for partner's own sub-affiliate breakdowns)
- `total_clicks`, `total_registrations`, `total_qualified_conversions` (denormalized counters for partner-panel speed; recomputed by the aggregator job)
- `is_active`, timestamps

**URL shape:** `https://{brand-domain}/r/{partner_code}/{link_slug}?{params}`. The `/r/` route resolves the link, records a `partner_click` row, sets a first-party cookie (`partner_code`, `partner_click_id`) with the brand's configurable attribution window (default 90 days), and redirects to `destination_path` with UTM params appended.

Partners create and manage links from the Partner panel. Admins can also pre-build campaign links and assign them to partners.

`partner_clicks` table — high-volume, partitioned by `clicked_at` month (same pattern as analytics events from §17):
- `id` UUID, `brand_id`, `partner_id`, `tracking_link_id` (nullable — for bare `/r/{partner_code}` links without a link slug), `clicked_at`
- `ip`, `country_from_ip`, `user_agent`, `device_type`, `browser`, `os`, `referrer_url`
- `landing_url` (resolved destination)
- `utm_*`, `custom_params_json`
- `cookie_id` (the first-party cookie value the visitor was issued — used to stitch click → registration)
- `converted_to_lead_id`, `converted_to_client_id` (nullable — populated when attribution resolves the click to a downstream conversion)

The existing `lead_attribution` table (§6) gets two new fields: `partner_id` (FK, nullable) and `partner_click_id` (FK to `partner_clicks`, nullable). These populate from the cookie at registration time, locking attribution to the partner per the brand's window.

#### Banners

`partner_banners` table — admin-uploaded creative assets partners can use:
- `id`, `brand_id`, `name`, `description`
- `media_id` (Spatie Media Library — the image / HTML asset)
- `dimensions` (e.g. `728x90`, `300x250`), `format` enum (`image_static` / `image_animated` / `html5`), `language` (locale for localized creative)
- `categories_json` (tags: `general`, `welcome_bonus`, `crypto_landing`, etc.)
- `default_destination_path`
- `is_active`, timestamps

Partner panel: partners browse the banner library filtered by dimensions / language / category. For each banner, the panel produces ready-to-paste HTML embed code that combines the banner image/HTML with one of the partner's tracking links (or freshly generates one). Click tracking flows through the same `/r/` route as plain tracking links.

### Commission calculation engine

A dedicated engine — separate from the auto-approval engine in §13 — turns triggering events into commission rows.

`commission_records` table — see also the schema-extension note at the end of the Commission Plans section:
- `id`, `brand_id`
- `recipient_type` enum: `partner` / `client_rebate`
- `recipient_partner_id`, `recipient_client_id` (mutually exclusive — the entity earning this commission)
- `source_partner_id` (the partner whose activity produced this commission — equal to recipient_partner_id for tier-0 records, the downline partner for tier ≥ 1 override records, the partner whose rebate this is for `client_rebate` records)
- `commission_plan_id`, `commission_plan_rule_id` (which rule produced this; null for pure tree-override or client-rebate records that derive from a source record)
- `parent_commission_record_id` (nullable — for override and rebate records, the source record they derive from; lets us walk the full payout tree for audit)
- `referred_client_id` (the client whose underlying activity drove the original event)
- `triggering_event_type` enum: `client_qualified` / `trade_closed` / `transaction_completed` / `monthly_volume_threshold`
- `triggering_event_id` (polymorphic — references trade, transaction, or a one-time qualification record)
- `tier` (0 = direct earner; 1+ = upline override; -1 = client rebate)
- `partner_tree_split_id` (nullable FK — for tier ≥ 1 records, the edge config that produced this override)
- `partner_client_rebate_id` (nullable FK — for tier = -1 records, the rebate rule that produced this)
- `amount`, `currency`, `amount_in_base`, `base_currency`, `fx_rate`
- `formula_snapshot_json` (the rule + formula + edge-config snapshot that produced this amount; for audit and dispute resolution)
- `cascade_chain_json` (audit snapshot — the full chain of partners/edges that contributed to this record's existence)
- `status` — state machine: `pending` → `approved` → `paid` / `clawback_pending` / `clawed_back` / `rejected`
- `accrued_at`, `approved_at`, `paid_at`, `wallet_credit_transaction_id` (FK to the wallet transaction holding the funds — IB wallet for partner records, cashback wallet for client_rebate records), `paid_via_payout_id` (legacy/optional FK to `partner_payouts` when the commission was settled through an admin batch payout instead of normal wallet flow)
- `idempotency_key` (so a re-fired domain event doesn't double-credit)
- `notes`, timestamps, soft deletes

#### Calculation triggers and the full flow

A `CommissionCalculator` subscribes to:
- `TradeClosed` (§15) → for each closed trade, find the referred client's partner chain, evaluate each plan's `trade_closed` rules and apply tree-split cascading + client rebate, produce records
- `TransactionCompleted` for deposits → for CPA-type plans where deposit thresholds trigger qualification, evaluate qualifying rules, produce records once per client (idempotent via `idempotency_key`)
- `ClientVerificationLevelChanged` (§12) → some plans require a verification threshold before qualification
- Scheduled monthly job → tier-and-volume rebates that depend on monthly totals (the `monthly_volume_threshold` event), plus client-rebate-balance forced payouts when configured

For each triggering event, the calculator performs these steps in order:

1. **Resolve the direct partner P0** from the client's `lead_attribution.partner_id`. If null (client wasn't referred), exit early — no commissions.
2. **Check P0's plan eligibility** — does this client pass `eligibility_rules_json`? If not, no commission for the entire chain (the eligibility floor blocks tree distribution too).
3. **Evaluate P0's matching rules** on the event, compute P0's gross commission amount.
4. **Apply P0's client rebate**, if any — creates a tier=-1 `commission_record` with `recipient_type = client_rebate` and reduces P0's net keep accordingly. P0's commission_record stores both gross and rebate.
5. **Cascade up the tree** — for each upline partner Pn (n = 1, 2, …) up to `max_partner_tier`:
   a. Look up the edge split between Pn-1 and Pn from `partner_tree_splits` (fall back to brand default)
   b. Compute Pn's override commission from Pn-1's gross commission per the edge rate/formula
   c. Apply the `min_partner_keep_rate` check globally and scale overrides down if it would violate the floor
   d. Create a tier=n `commission_record` for Pn linked back to Pn-1's record via `parent_commission_record_id`
6. **Total-pool cap check** — if a brand-level `total_partner_pool_cap` is configured, the calculator sums all records produced for this event and scales overrides down proportionally if the cap is exceeded. The direct partner's commission and any client rebate are never reduced; only upline overrides.
7. **Persist all records** in a single transaction with the same `idempotency_key` so the calculator is safe to re-run.

Calculation is **always retrospective for closed events** — we never accrue commissions on open trades. This avoids reversing commissions when trades flip back from a different close state.

### IB wallet — where partner earnings live

Every approved partner has an **IB wallet** — a per-currency wallet account (§15 Internal Wallet platform) that holds their accrued commissions. The wallet is auto-created on first commission accrual if it doesn't exist (calling `OpenTradingAccountAction` with the brand's configured "IB Wallet" account type, same pattern as the cashback wallet from §20).

The dual-bucket pattern from §15 maps cleanly onto the commission lifecycle:

- **Credit bucket** = pending commissions during the hold window. Non-withdrawable. Acts as a clawback buffer — if a trade reverses during hold, we debit the credit bucket and it's clean.
- **Balance bucket** = approved commissions, withdrawable. After `commission_hold_days` elapses without reversal, the commission moves from credit → balance via an internal credit-to-balance operation on the wallet (uses the platform's existing `creditOut` + `balanceIn` capability).

Partners see real-time wallet state in the Partner panel:
- "Pending earnings: $432 (becoming available over the next 8 days)"
- "Available balance: $1,847"
- Withdraw button → standard portal/partner withdrawal flow → same PSP abstraction (§13) and same withdrawal approval engine as any other client withdrawal

This replaces the previous "wait for monthly payout cycle" model with continuous credit + on-demand withdrawal — partners see and access their earnings as they accrue.

**One IB wallet per (partner, currency).** If a partner's commission plan accrues in multiple currencies (e.g., USD and EUR clients), multiple IB wallets exist (one per currency). The §14 currency converter handles cross-currency commissions per the existing partner spec; the post-conversion amount lands in the matching-currency wallet.

#### Commission flow with the IB wallet

```
commission_record created (status: pending)
  → CreditCommissionToIbWalletAction
     → resolve / create the partner's IB wallet for the commission's currency
     → creditIn(amount) to wallet's credit bucket
     → record the wallet transaction id on the commission_record
  → wait for commission_hold_days

[hold expires, scheduled PromoteApprovedCommissionsJob runs]
  → for each pending record past hold and not clawback_pending:
     → transition to approved
     → creditOut(amount) + balanceIn(amount) on the same wallet (credit → balance move)
     → emit CommissionApproved + IbWalletCreditConverted

[partner initiates withdrawal from wallet via portal/partner panel]
  → standard withdrawal flow (§13) — PSP routing, approval engine, etc.
  → on completion, commission_record stays at status = approved; the wallet's transaction history shows the outbound transfer
  → status = paid is now optional/legacy (see below)
```

#### Clawback against the wallet

When a source event reverses (trade modification, deposit chargeback, etc.), every commission record in the cascade transitions to `clawback_pending` and the engine debits the appropriate wallet bucket:

- If the record is still in `pending` (money in credit bucket): `creditOut(amount)` debits the credit bucket. Clean.
- If the record has transitioned to `approved` (money in balance bucket): `balanceOut(amount)` debits the balance bucket. If the partner has already withdrawn, the wallet balance goes negative — this is **allowed** (with an alert to admin) and recoverable from future commission accruals. A configurable brand setting `ib_wallet_negative_balance_policy` (`allow_with_alert` default / `block_withdrawal` once negative / `escalate_to_admin`) governs how aggressive the recovery posture is.

The negative-balance possibility is the trade-off for immediate credit: partners get faster access to their earnings, but the broker absorbs some risk of unrecoverable clawback if a partner withdraws everything and a trade reverses afterward. The configurable `commission_hold_days` is the primary control here — brokers wary of clawback risk extend the hold.

#### State machine alignment

The `commission_records.status` state machine remains: `pending → approved → paid / clawback_pending / clawed_back / rejected`. With the IB wallet model:

- `pending` — money is in the wallet's credit bucket
- `approved` — money is in the wallet's balance bucket (withdrawable)
- `paid` — historical / optional; in the wallet model the equivalent is "the partner has withdrawn the funds via the standard withdrawal flow," which is tracked at the wallet transaction level rather than as a state on the commission_record. Brands that prefer to flag commission_records explicitly as `paid` after withdrawal can do so via a scheduled reconciliation job that matches wallet outflows back to the contributing records (LIFO/FIFO selectable).
- `clawback_pending` / `clawed_back` — as above

The `paid_via_payout_id` FK on `commission_records` becomes the `wallet_credit_transaction_id` FK pointing to the wallet transaction that holds the money. For client-rebate records, the same field points to the client's cashback wallet's credit transaction.

### Client rebates — also wallet-routed

For consistency with the IB wallet pattern, **partner-to-client rebates** (records with `recipient_type = client_rebate`) are credited to the **client's cashback wallet** rather than directly to the client's trading account. The cashback wallet from §20 is the natural home — both cashback and partner-rebates are "earned, withdrawable money for the client," and consolidating them in one wallet gives clients a clear "this is money I've earned" view distinct from their deposited capital.

The same immediate-credit pattern applies: rebate amount lands in the cashback wallet's credit bucket on accrual, converts to balance after the commission plan's hold window, and the client can withdraw from the wallet via the standard portal withdrawal flow. Cashback already does this; partner-to-client rebates now share the path.

Clawback debits the cashback wallet the same way: credit-bucket debit if still in hold, balance-bucket debit (allowing negative balance with alert) if already approved.

### Optional batch payouts (legacy / admin-initiated)

The `partner_payouts` table is retained for **admin-initiated batch payouts** — useful when brands want to manually disburse large amounts via bank wire outside the standard withdrawal flow (e.g., a single $50,000 monthly payment to a top IB rather than letting them initiate multiple smaller withdrawals). This is now a secondary, admin-only mechanism rather than the primary commission delivery path.

`partner_payouts` table (unchanged from prior design except in purpose):
- `id`, `brand_id`, `partner_id`
- `requested_at`, `requested_by_type` enum (`partner` / `system` / `admin_batch`), `requested_by_id`
- `period_start`, `period_end`
- `gross_amount_in_base`, `clawback_amount_in_base`, `net_amount_in_base`, `base_currency`
- `payout_method`, `payout_destination_snapshot_json`
- `status` — state machine: `requested` → `approved` / `rejected` → `processing` → `paid` / `failed`
- `payment_reference`
- `notes`, audit fields, timestamps, soft deletes

When an admin initiates a batch payout, the engine debits the appropriate amount from the partner's IB wallet(s) and creates the payout record. This routes through the same `partner_payout` auto-approval operation type from §13 for audit and SLA discipline. The wallet acts as the source of funds; the payout record is the audit envelope for the batch disbursement.

A minimum withdrawal threshold (`payout_minimum_in_base` on the partner record) can still apply — used by both the partner's own withdrawals from the wallet and admin batch payouts.

#### Lifecycle events

All transitions emit events (`CommissionAccrued`, `CommissionApproved`, `CommissionClawedBack`, `IbWalletCreditConverted`, `IbWalletBalanceWithdrawn`, `ClientRebateCredited`, `ClientRebateClawedBack`) so notifications and downstream reporting hook in cleanly.

### Admin panel features

A `Partners` cluster in the admin panel:

- **Applications queue** — pending applications with details, required documents, decision actions (using the auto-approval engine)
- **Partners resource** — full CRUD with status, plan, commission/wallet history, downline tree visualization, internal notes, action to manually generate commissions or one-off bonuses, IB wallet inspector (current credit + balance, recent transactions, manual adjustment with reason)
- **Commission Plans resource** — full CRUD with the RuleBuilder for eligibility and qualifying rules, plus a rule editor for plan components
- **Banners resource** — upload, categorize, retire
- **IB Wallets resource** — read-only listing of all partner IB wallets per brand with balances, recent activity, negative-balance alerts
- **Batch payouts** — schedule, run, manually adjust, mark paid (legacy admin-driven disbursement; most partners self-serve via the wallet withdrawal flow)
- **Reports** — commission accruals per partner / period, top earners, source revenue feeding the partner pool, clawback rates, attribution-window utilization, IB wallet liability (total credit + balance across all partner wallets — important for accounting)
- **Audit** — every commission record links back to its triggering event AND to the wallet transaction that holds the money; clicking through shows the trade or transaction that produced it

### Partner panel features (detail)

- **Dashboard** — KPIs (clicks today / this month, registrations, qualified conversions, commissions earned this period, pending payout balance, rebates paid out to clients this period), trend charts with configurable date range
- **Tracking links** — create, edit, archive; copyable URLs; per-link click / conversion stats
- **Banners** — browse library, generate embed snippets pre-wired to a chosen tracking link
- **Downline** (when multi-tier enabled) — tree visualization showing recruited partners + their performance summary; per-recruit **edge-split editor** to set the partner-controlled override rate within plan bounds (shows the cap, the floor for the recruit, audit history of past changes, and a live "your earnings vs theirs at this rate" preview); click through to PII-masked details on indirect downline, fuller detail on direct recruits per the brand's disclosure policy
- **Conversions** — list of referred clients with status, masked identifiers per policy, performance metrics; **per-client rebate editor** when the partner's plan allows it (rate slider bounded by `max_client_rebate_rate`, preview of how much they're giving up, what events apply)
- **Commissions** — filterable list of commission records with status (pending / approved / paid), drilldown to the source event, separate tabs for direct earnings vs upline overrides vs rebates-paid-to-clients
- **IB Wallet** — current credit (pending earnings) and balance (withdrawable) per currency, transaction history, withdraw action launching the standard withdrawal flow (§13 PSPs + approval engine), negative-balance notice if applicable; replaces the old "Payouts" page for most partners
- **Batch payouts** (visible only if the brand uses admin-initiated bulk disbursement) — history of admin-driven batch payouts to this partner; read-only
- **Profile** — partner-editable details (preferred withdrawal method, tax info, communication preferences); same locale + quiet hours + notification preferences mechanism as the client portal

### API surface

A new `/api/partner/*` route group (Sanctum, scoped to authenticated partners — clients whose Partner record is `approved`):
- Auth (login — same credentials as portal; resulting token carries `partner` abilities when applicable)
- Dashboard summary, trend data
- Tracking links CRUD, banners list + embed-code generation
- Downline read (tree with stats), edge splits CRUD (with bound validation)
- Conversions read (PII-masked), client rebates CRUD (with bound validation)
- Commissions read (with tier and recipient_type filters)
- IB wallet read (per currency, balance + credit + transactions), withdraw initiate (routes through standard withdrawal endpoints)
- Batch payouts read (history only; admins initiate)
- Profile read/update

Admin API picks up partner endpoints under `/api/admin/*`: Partners CRUD with applications queue, commission plans CRUD (including the new rate bounds and rebate caps), banners CRUD, partner_tree_splits override (admin can pin or unlock edges), partner_client_rebates override (admin can pin or block), commission records (list with filters by tier/recipient_type, manual adjustment, manual clawback), IB wallets read + manual adjustment with reason, batch payouts admin CRUD with the same approval-engine actions, partner reports including rebate analytics and IB wallet liability totals.

### Analytics & notifications integration

**Analytics events** emitted (added to the §17 taxonomy):
- `partners.application_submitted`, `partners.approved`, `partners.rejected`
- `partners.click` (high-volume; consider sampling or per-link aggregates at intake — same partition strategy as other high-volume events in §17)
- `partners.referred_registration`, `partners.referred_qualified_conversion`
- `partners.commission_accrued`, `partners.commission_approved`, `partners.commission_clawed_back`
- `partners.ib_wallet_credited`, `partners.ib_wallet_converted_to_balance`, `partners.ib_wallet_withdrawn`, `partners.ib_wallet_negative_balance`
- `partners.batch_payout_requested`, `partners.batch_payout_paid` (admin-initiated)

**Notification templates** seeded for the partner lifecycle: application received / approved / rejected, weekly + monthly performance digest, commission accrued (when funds hit the IB wallet credit bucket), commission approved (when funds move to balance and become withdrawable), wallet withdrawal initiated / completed, batch payout paid (when used), downline-recruit registered, downline first deposit, IB wallet went negative (admin notification). New notification categories `partner_performance`, `partner_wallet`, `partner_recruits` join the client preferences grid (the partner is a client, so the existing `client_notification_preferences` mechanism handles this without a parallel table).

### Rule Engine integration

New attributes registered with the Rule Engine for use anywhere rules are evaluated:
- `client.referred_by_partner_id` (nullable)
- `client.referred_by_partner_code`
- `partner.tier_level`, `partner.downline_size`, `partner.lifetime_referrals_count`, `partner.lifetime_commissions_paid_in_base`
- `partner.has_event(name, window_days)` — partner-scoped analytics queries (mirrors the client.* analytics attributes)

### Out of scope (for v1, designed-for-later)

- External affiliate-network integrations (Cellxpert, MyAffiliates, Income Access) — the attribution fields from §6 already pass through arbitrary affiliate parameters; a future "external networks" abstraction would forward conversions and pull commissions in both directions
- Public partner directory / leaderboards
- Click-fraud detection beyond manual review (e.g. ML-based fingerprinting, motherhood-account detection)
- Dynamic per-instrument or per-account-type commission negotiation beyond what plan rules express
- Recurring promo codes (discount codes that aren't tracking-link-based)
- PSP-backed direct payouts (interface fits the §13 PSP abstraction; no v1 implementation)

---

## 20. Bonuses & Promotions

A unified bonus engine covering every common forex promotion (welcome / no-deposit, first / redeposit / every / tiered / cumulative deposit bonuses, per-trade cashback, volume milestones, birthday, inactive wake-up, client-to-client referral, compensation/apology, promo-code, tournament prize, VIP/loyalty-tier). Built on the existing primitives — Rule Engine for eligibility, the §13 credit bucket for non-withdrawable bonus principal, §14 currency conversion for cross-currency grants, §15 wallets for cashback delivery, §15 platform abstraction for balance/credit operations, §17 analytics for behavioral attributes, §18 notifications for lifecycle communications, §19 partners for partner-attributable bonus interactions, and §13's auto-approval engine for manual-grant and withdrawal-forfeit review where configured.

### Concept

A **campaign** is the admin-defined recipe (kind, eligibility rules, formula, wagering requirement, expiry, stacking behavior, T&Cs). A **grant** is what a specific client receives from a specific campaign — its own lifecycle, its own wagering progress, its own snapshot of the campaign config at grant time. The two-level model mirrors §19's `commission_plans` → `commission_records`: campaigns are template + policy; grants are instances with their own state. Most decisions are configurable per campaign so brands can tune behavior without code changes.

**Two delivery surfaces:**
- **Credit-bucket bonuses** — bonus principal lives in the `credit` bucket of a trading account (non-withdrawable, contributes to equity per platform behavior); converts to `balance` when wagering completes. Used for welcome, first-deposit, redeposit, every-deposit, tiered, cumulative, compensation, promo-code, tournament, VIP/loyalty, birthday, inactive-wake-up, referral bonuses.
- **Wallet-credit bonuses** — bonus earnings (specifically **cashback**) credit to the client's cashback wallet (§15 Internal Wallet platform) as withdrawable balance, per-trade, on trade close. The cashback flow is mechanically closer to §19 partner commissions than to standard bonus accounting.

The two flows share the campaign model and most of the lifecycle; they branch at the "grant the earned amount" step depending on the campaign's `delivery_target` field.

### Campaigns

`bonus_campaigns` table:
- `id`, `brand_id`, `code` (machine identifier, unique per brand), `name`, `description`
- `kind` enum: `welcome` / `no_deposit` / `first_deposit` / `redeposit` / `every_deposit` / `tiered_deposit` / `cumulative_deposit` / `cashback` / `volume_milestone` / `birthday` / `anniversary` / `inactive_wakeup` / `referral_client` / `compensation` / `promo_code` / `tournament_prize` / `vip_tier` — informational + UX hint; the rules and formula below do the real work
- `is_active`, `is_default`
- `starts_at`, `ends_at` (campaign window; null `ends_at` = open-ended)
- `delivery_target` enum: `credit_bucket` (bonus lands in the trading account's credit bucket) / `wallet` (bonus lands in a client wallet via internal transfer — used for cashback)
- `target_wallet_account_type_id` (nullable FK to `account_types` — required when `delivery_target = wallet`; identifies which wallet type to credit, e.g. the brand's "Cashback Wallet USD" account type)
- `eligibility_rules_json` — Rule Engine subtree (§11). Full attribute access — supports country, account_type, platform, currency, KYC verification level, partner-referral check (`client.referred_by_partner_id = X`), `client.has_active_bonus_from(campaign_id)`, `client.lifetime_deposits_in_base >= X`, time-bounded windows, total budget caps, and anything else available to the Rule Engine.
- `budget_cap_total_in_base`, `budget_consumed_total_in_base` (when set, the campaign closes when consumed reaches cap; consumption is computed atomically at grant time to avoid race conditions)
- `max_grants_per_client` (nullable integer; null = unlimited; 1 = lifetime-once)
- `max_grants_per_client_per_period` (optional; e.g., one per month for cashback-style campaigns)
- `stacks_with_campaign_codes_json` (array of campaign codes this campaign can coexist with; empty = doesn't stack with anything; admin can also explicitly list `exclusive_with`)
- `exclusive_with_campaign_codes_json` (array of campaign codes that block this campaign when client has an active grant from any listed)
- `wagering_attribution_mode` enum: `independent` (wagering trades count toward this grant separately; default) / `fifo` (older active grants accrue first) / `pro_rata` (each lot contributes proportionally to all active grants)
- `triggers_json` — which events trigger granting (see Triggers below)
- `formula_json` — how the bonus amount is computed (see Calculation below)
- `wagering_json` — wagering requirement spec (see Wagering below)
- `lifecycle_json` — expiry anchor, expiry days, on-expiry behavior (see Lifecycle below)
- `withdrawal_policy_json` — what happens to active grants when client withdraws during wagering (see Withdrawal below)
- `requires_optin` (bool; configurable per campaign — when true, client must accept T&Cs before grant activates)
- `terms_document_id` (nullable FK to a Document; versioned T&Cs)
- `terms_document_version` (snapshot recorded on grant)
- `min_holding_period_days` (nullable; configurable per campaign — minimum days after grant before any withdrawal is allowed)
- `withdrawal_review_threshold_in_base` (nullable; when a withdrawal triggers forfeit above this amount, auto-flag for §13 approval review)
- `notification_template_codes_json` (overrides for `bonus.*` template codes when this campaign needs custom wording; falls back to brand defaults)
- `marketing_json` — banner_media_id, marketing description (translatable), landing_path, partner_trackable (bool — can §19 partners share campaign tracking links)
- `created_by`, `updated_by`
- timestamps, soft deletes

#### Triggers

Each campaign declares one or more granting triggers in `triggers_json`. Supported types:

- `client_registered` — fires on `lifecycle.client_registered` event (used for welcome/no-deposit; usually gated by `eligibility_rules_json` checking KYC level or country)
- `verification_level_reached` (`{level: 'tier_2'}`) — fires when a client's verification level crosses a threshold (welcome/no-deposit variants that require KYC first)
- `qualifying_deposit_completed` (`{nth: 1}` for first-deposit only, `{nth: 'any'}` for every-deposit, `{nth: 'after_first'}` for redeposit) — fires on `payments.deposit_completed`
- `cumulative_deposits_threshold` (`{threshold_in_base: 10000}`) — fires when lifetime deposits cross a threshold
- `volume_milestone` (`{lots_total: 100, since: 'campaign_start' or 'grant_of: campaign_code_X'}`) — fires on `trading.trade_closed` aggregation
- `scheduled` (`{kind: 'birthday' or 'anniversary' or 'monthly_cashback_period_close', day_of_period: int}`) — fires on a scheduled job
- `promo_code_redeemed` — fires on `bonuses.promo_code_redeemed` event
- `manual_admin_grant` — only ever fires by explicit admin action (no event subscription)
- `contest_ended` — fires when an admin marks a tournament as complete with winner list
- `trade_closed_for_cashback` — fires per-trade on `trading.trade_closed` for cashback campaigns (special — calculates and credits per closing trade rather than aggregating)

Multiple triggers in one campaign are allowed (e.g., a manual_admin_grant trigger on a campaign that normally fires on deposit, so admins can also force-grant when needed).

The trigger list intentionally allows the welcome bonus (kind = `welcome` / `no_deposit`) to fire on either `client_registered` (instant welcome) or `verification_level_reached` (KYC-gated welcome) — the user-facing distinction is which trigger is selected.

#### Calculation formulas

`formula_json` declares how the bonus amount is computed when the trigger fires. Supported shapes:

- `{type: 'flat', amount: 50, currency: 'USD'}` — fixed bonus amount
- `{type: 'percent_of_deposit', rate: 1.0, cap_in_base: 500}` — % match with optional cap
- `{type: 'tiered_percent_of_deposit', tiers: [{min: 100, max: 499, rate: 0.20}, {min: 500, max: 999, rate: 0.50}, {min: 1000, rate: 1.0}], cap_in_base: 1000}` — different match rates per deposit-size band
- `{type: 'per_lot', rate: 0.50, currency: 'USD', symbol_category_multipliers: {...}}` — per-lot rebate; used for cashback's per-trade calc and volume-milestone-on-progress patterns
- `{type: 'percent_of_spread', rate: 0.30}` / `{type: 'percent_of_commission_charged', rate: 0.40}` / `{type: 'percent_of_swap', rate: 0.10}` — cashback variants priced off broker revenue per trade
- `{type: 'rule_expression', expression: '{deposit_amount_in_base} * 0.5 * if(client.country == "DE", 1.2, 1.0)'}` — escape hatch via Rule Engine expression; admin-edited carefully

The currency of the resulting amount is always the client's account currency (per your §3.2 decision). When the formula declares a different source currency, the §14 `CurrencyConverter` converts at grant time and the FX rate snapshot is stored on the grant (per §12.1 audit requirement).

For deposit-based bonuses, whether the deposit's currency must match the bonus's declared currency is configurable per campaign (`formula_json.deposit_currency_policy`: `exact_match` / `any_with_conversion`).

#### Wagering specification

`wagering_json` declares the requirement that must be met before the bonus converts from credit → balance (or, for some configurations, simply before the bonus is considered "earned"). For cashback campaigns, wagering is `null` — cashback is per-trade and lands withdrawable from day one.

- `multiplier`: numeric value (configurable per campaign — `null` for cashback; `5.0` typical for deposit bonuses)
- `multiplier_basis` enum: `bonus_only` / `deposit_only` / `bonus_plus_deposit` — what gets multiplied to determine required volume
- `unit` enum: `lots` (default per §4.1) — extensible if other measures are added later
- `symbol_category_multipliers_json`: `{fx_major: 1.0, fx_minor: 0.8, metals: 0.5, indices: 0.6, crypto: 2.0, exotics: 0.3}` — per-category weighting applied to each trade's lots before summing
- `min_trade_duration_seconds` (anti-scalping; e.g. 60)
- `min_lot_size`, `max_lot_size` (anti-blast-through)
- `exclude_hedging_trades` (bool — when true, simultaneous opposing positions on the same instrument are detected and excluded; uses platform position metadata)
- `round_turn_only` (bool — count only completed open+close cycles as one wagering event, not open and close separately)
- `excluded_symbol_codes_json` (e.g. `["BTCUSD", "ETHUSD"]`)
- `window` enum + value: `unbounded` / `from_grant_days(30)` / `from_qualifying_deposit_days(30)` / `from_first_trade_days(30)` / `rolling_last_trade_days(N)` — configurable per campaign
- `pause_on_inactivity_days` (nullable; when set, the wagering window clock pauses if no qualifying trade for that many days)
- `pause_on_partial_withdrawal` (bool)

The wagering engine consumes `TradeClosed` events and runs each closed trade through every active grant's `wagering_json` to determine whether and how much it contributes. Each contribution writes a row to `bonus_wagering_progress`:

`bonus_wagering_progress` table:
- `id`, `brand_id`, `bonus_grant_id`, `trade_id`
- `contributed_lots` (after symbol-category multiplier; 0.0 if excluded)
- `excluded_reason_code` (nullable; populated when the trade was processed but excluded — `too_short_duration` / `lot_too_small` / `lot_too_large` / `hedging_position` / `excluded_symbol` / etc.; null when contribution > 0)
- `cumulative_lots_after` (running total for fast progress queries)
- `processed_at`
- timestamps

Excluded contributions are stored explicitly so the portal can show per-trade attribution including "this trade was excluded because of hedging" — addressing your §4.6 visibility requirement.

#### Lifecycle

`lifecycle_json`:
- `expiry_anchor` enum: `campaign_end` / `grant_date` / `qualifying_deposit` / `first_trade` / `rolling_last_trade`
- `expiry_days` (integer; relative to the anchor)
- `on_expiry` enum: `forfeit` / `pro_rata_convert` / `extend_n_days` — configurable per campaign

The state machine for a grant (per §7.1):

```
granted → wagering_in_progress → wagering_completed → converted_to_balance
                              ↓
                         expired / forfeited / revoked
```

No `pending` state — grants are active immediately on creation (per §7.2). The `declined` terminal isn't used in v1 since clients can't decline (per §2.4). T&C opt-in requirements are handled by gating the trigger: if `requires_optin = true`, the grant is created in `wagering_in_progress` only after the client accepts in the portal; otherwise the trigger materializes the grant directly.

State transitions emit events: `BonusGranted`, `BonusWageringProgressed`, `BonusWageringCompleted`, `BonusConvertedToBalance`, `BonusExpired`, `BonusForfeited`, `BonusRevoked`. These feed §17 analytics and §18 notifications.

### Grants

`bonus_grants` table:
- `id`, `brand_id`, `client_id`, `trading_account_id` (for credit-bucket grants — which account holds the credit; nullable for wallet-delivery campaigns where money lands in a wallet account separately tracked)
- `bonus_campaign_id`
- `state` (Spatie state-machine — values per the state machine above)
- `granted_at`, `expires_at`, `wagering_completed_at`, `converted_at`, `terminated_at` (the latter for forfeit/expired/revoked)
- `granted_amount`, `granted_amount_currency`, `granted_amount_in_base`, `base_currency`, `fx_rate` (snapshot per §12.1)
- `source_event_type`, `source_event_id` (polymorphic — the deposit / trade-close / scheduled run / admin action that triggered it; nullable for manual grants which are linked via `granted_by_user_id`)
- `campaign_snapshot_json` — full snapshot of the campaign's `formula_json` + `wagering_json` + `lifecycle_json` + `withdrawal_policy_json` + `eligibility_rules_json` at grant time, so later campaign edits don't retroactively change behavior (per §12.1; same pattern as §19's `commission_records.formula_snapshot_json`)
- `terms_document_version` (snapshot)
- `terms_accepted_at` (nullable; required when campaign required opt-in)
- `wagering_required_lots` (computed once at grant time from `multiplier` × basis × symbol-category-baseline; reduces query cost)
- `wagering_completed_lots` (running counter; denormalized from `bonus_wagering_progress` for fast UI queries)
- `granted_by_user_id` (nullable — set for manual admin grants)
- `manual_grant_reason` (required when `granted_by_user_id` is set, per §12.1)
- `revocation_reason_code`, `revocation_reason_text`, `revoked_by_user_id` (set on revocation, per §8.2)
- `idempotency_key` (so a re-fired trigger doesn't double-grant)
- timestamps, soft deletes

### Cashback — the per-trade flow

Cashback campaigns differ from other bonus types mechanically:

1. **Per-trade granularity** — on every `TradeClosed` event for a client referred under an active cashback campaign, a fresh `bonus_grant` row is created (or contributed to, see below) representing that trade's cashback amount.
2. **Wallet delivery** — the resulting amount credits to the client's cashback wallet via an `internal_transfer` from a brand "house" account into the client's wallet account, `affects_bucket = balance` (cashback is withdrawable). The wallet is auto-created on first cashback if it doesn't exist (the cashback engine calls `OpenTradingAccountAction` with the campaign's `target_wallet_account_type_id`).
3. **No wagering** — `wagering_json` is null; cashback lands `wagering_completed` immediately and converts to balance immediately (well, on the standard `commission_hold_days`-style settlement window if configured; otherwise instant).
4. **Aggregation option** — campaigns can configure `cashback_aggregation` as `per_trade` (one grant per trade; high record volume but precise) or `per_period` (e.g. roll up daily; one grant per day per client with all that day's trades summed into a single transfer; cheaper and matches how some brokers prefer to display "Daily Cashback: $X"). When `per_period`, the running total accrues to a single grant in `wagering_in_progress` state until period close, then transitions to `converted_to_balance` and triggers the wallet credit.

The cashback engine subscribes to `TradeClosed` and runs the same eligibility + formula pipeline as deposit-based bonuses, just with a different post-calculation flow:

```
TradeClosed event
  → for each active cashback campaign matching this client:
      → check eligibility rules against (client, trade, campaign)
      → compute amount via formula_json (per_lot / percent_of_spread / etc.)
      → if aggregation = per_trade: create bonus_grant in `converted_to_balance`, dispatch wallet-credit internal_transfer
      → if aggregation = per_period: contribute to the open period-grant; on period close, transition + dispatch transfer
  → emit `bonuses.cashback_accrued` analytics event
```

Note on partner-commission interaction: cashback-funded trades **are** the trade that generated the cashback. Whether the partner attached to this client also earns commission on the same trade is governed by §19 commission plan rules and the campaign-level partner-interaction toggles below (§14.1 — default: cashback does not affect partner commission accrual; the partner gets their full %, the client gets their cashback, both costs come out of broker margin).

### Balance / credit / wallet mechanics

For credit-bucket bonuses, the bonus amount lives in the trading account's `credit` bucket per §15. The default behaviors are:

- **Where the bonus lives initially** — `credit` bucket of the chosen trading account by default; configurable per campaign via `delivery_json.initial_bucket` (`credit` / `balance`). For cashback (`delivery_target = wallet`), this question doesn't apply — it goes straight to the wallet's balance.
- **What happens at wagering completion** — configurable per campaign via `delivery_json.on_completion` (`transfer_credit_to_balance` = full transfer when wagering hits 100% / `progressive_conversion` = each unit of wagering progress moves proportional credit to balance throughout).
- **Loss order during trading** — **platform-controlled** (per §5.3). The CRM doesn't dictate whether balance or credit decreases first when the client loses; it just records what the platform reports. The §15 `TradingPlatform` contract exposes the bucket-priority toggle so brokers can pick MT4/MT5's available modes per platform configuration.
- **Negative balance protection** — bonus does not contribute to NBP per §5.4. When the account hits zero balance, the bonus is **forfeit** (the grant transitions to `forfeited` with reason `account_zeroed`), independent of whatever NBP rules apply at the trading platform level. Standard NBP continues to operate as it does without bonuses.
- **Margin / equity / free margin** — **platform-controlled** per §5.5. The CRM doesn't enforce; the platform contract exposes the bonus-in-margin toggle.

The platform-controlled fields are configured per `account_type` (in the existing §15 account-type config) so different products at the same brand can have different bonus behavior on the same platform.

### Withdrawal interactions

When a client requests a withdrawal and one or more grants are in `wagering_in_progress`, the campaign's `withdrawal_policy_json` per the matching campaign drives the outcome. The supported policies (per §6.1, all configurable per campaign):

- `full_forfeit` — all unwagered bonus removed; bonus principal goes to zero
- `proportional_forfeit` — proportional removal based on % withdrawn (e.g. withdraw 40% of balance → forfeit 40% of unwagered bonus)
- `block_withdrawal` — withdrawal disabled with explanatory message; client must complete wagering or wait for expiry
- `deposit_only_withdrawal` — allow withdrawal up to deposit amount; bonus principal forfeit; bonus-attributable profits **stay** with the client per §6.2
- `pro_rata_by_wagering` — if 50% wagered, 50% of bonus converts to balance and is included in the withdrawal

**Profits made during active wagering are not forfeit** per §6.2 — only the bonus principal is touched. We don't track bonus-attributable profit per §6.3; the flat policy ("profits stay with client, principal is forfeit per policy") avoids the complex per-trade attribution machinery.

**Minimum holding period** — per §6.5, configurable per campaign via `min_holding_period_days`. Withdrawal attempts before this period elapses are blocked with a clear "wait until {date}" message.

**Zero-trade withdrawal** (client deposits, gets bonus, immediately withdraws without trading) — default policy: refund the deposit, void the bonus (no penalty beyond losing the bonus they did nothing with). Per-campaign override allows configuring a cool-down period or a chargeback-recovery fee.

**Withdrawal-forfeit review** — per §6.6, when the forfeit amount would exceed the campaign's `withdrawal_review_threshold_in_base`, the withdrawal request is auto-flagged for §13 approval-queue review even if it would otherwise auto-approve. The reviewer sees the forfeit calculation alongside the withdrawal in the queue UI. Below threshold, the policy applies automatically.

### Revocation & clawback

**Manual-only** per §8.1. Auto-clawback on chargebacks, KYC failure, multi-account abuse, etc. is intentionally **not** in scope. Instead:

- A `BonusRevocationCandidate` watcher subscribes to events that *would* warrant revocation (`payments.deposit_reversed`, `kyc.verification_failed`, `compliance.multi_account_link_confirmed` — the last two are forward-references to features designed-for-later) and creates an admin alert: "Client X had bonus Y granted from deposit Z, which has now been reversed; consider revoking." The admin reviews and acts.
- Admins with the `bonuses.revoke` permission can revoke any active grant with a required reason. Revocation routes through the §13 auto-approval engine when the brand has configured `bonus_revocation` as an operation type (per §8.3 — configurable per brand).

**On revocation** (per §8.2):
- Bonus principal in credit bucket: removed immediately via `creditOut` on the trading platform; reflected in `transactions` as a `bonus_revoked` row.
- Bonus-attributable profits in balance: **kept** with the client (flat "no clawback on profits" policy per §8.2).
- Already-completed and converted bonuses (already in balance, possibly already withdrawn): **not revocable** per §8.2 — once a grant transitions to `converted_to_balance`, it's settled and immutable except through manual transaction adjustment with full audit.
- Audit trail: full reason + state snapshot required per §12.1; `revocation_reason_code` + `revocation_reason_text` + `campaign_snapshot_json` + the grant's state-at-revocation are written together.

### Stacking & exclusivity

Per §9, configurable per campaign:
- `stacks_with_campaign_codes_json` — explicit allow list of campaigns this campaign coexists with
- `exclusive_with_campaign_codes_json` — explicit block list of campaigns whose active grants prevent this campaign from being granted

At grant time, the engine checks the candidate campaign's exclusion list against the client's active grants. If any conflict exists, the grant fails with `reason_code = stacking_conflict` and an analytics event `bonuses.grant_blocked` is emitted (for ops visibility).

Wagering attribution across stacked grants is per the campaign's `wagering_attribution_mode` field — `independent` (each grant wagers from its own trades; trades count for all eligible grants; default) / `fifo` (older active grants accrue first) / `pro_rata` (each lot contributes proportionally). Different campaigns can have different modes; when multiple grants from different campaigns are stacked, each is attributed per its own mode.

The same campaign can grant multiple times to the same client over time per §9.3 — configurable via `max_grants_per_client` (lifetime cap) and `max_grants_per_client_per_period` (e.g., one cashback grant per month). Every-deposit and monthly-cashback campaigns fit this naturally.

### Promo codes

`promo_codes` table:
- `id`, `brand_id`, `code` (string; uppercase by convention), `bonus_campaign_id` (FK — one code, one campaign per §10.3)
- `style` enum: `shared_human_readable` (single code, many users — e.g. `SUMMER2026`) / `unique_single_use` (auto-generated unique per recipient)
- `recipient_client_id` (nullable; populated for `unique_single_use` codes)
- `total_redemptions_cap` (nullable; null = unlimited)
- `per_client_redemption_cap` (nullable; default 1 — one redemption per client per code per §10.3)
- `expires_at` (nullable)
- `eligibility_rules_json` — Rule Engine subtree, additional filters layered on top of the campaign's own eligibility (country / account type / new-client-only / etc.)
- `redemptions_count` (counter)
- `is_active`
- `created_by`, timestamps, soft deletes

Partners **cannot** create promo codes per §10.5 — admin-only management.

Code entry happens on a dedicated "Redeem Promo" page in the portal per §10.4. Submission validates: code exists, active, not expired, redemption caps not exceeded, this client hasn't already redeemed beyond per-client cap, campaign eligibility passes for this client. On success, fires `bonuses.promo_code_redeemed` which the campaign's trigger picks up.

`promo_code_redemptions` table records who redeemed what when, for audit and per-client-cap enforcement:
- `id`, `brand_id`, `promo_code_id`, `client_id`, `redeemed_at`, `resulting_grant_id` (nullable FK — set if the redemption actually produced a grant; null if eligibility failed downstream)
- timestamps

When KYC ultimately fails after a code redemption (per §15.11 edge case), the redemption is recorded but `resulting_grant_id` stays null — these don't count against `total_redemptions_cap`. The cap counts successful grants, not attempted redemptions.

### Lifecycle states & event taxonomy

State machine (per §7.1):

```
                                  ┌─→ wagering_completed → converted_to_balance
granted → wagering_in_progress ───┤
                                  └─→ expired / forfeited / revoked
```

For cashback campaigns with `per_trade` aggregation, the grant is created directly in `converted_to_balance` (skip the wagering states entirely). For `per_period` cashback, the grant lives in `wagering_in_progress` during the period and transitions to `converted_to_balance` at period close.

Events emitted (analytics names per §17 taxonomy `bonuses.*`):
- `bonuses.granted` — grant created (any kind)
- `bonuses.wagering_progressed` — wagering progress changed (carries `percent_complete`)
- `bonuses.wagering_completed` — wagering hit 100%
- `bonuses.converted_to_balance` — credit → balance transfer completed
- `bonuses.expired` — grant expired without completing wagering
- `bonuses.forfeited` — grant forfeit (withdrawal-during-wagering or account-zeroed)
- `bonuses.revoked` — admin revoked
- `bonuses.grant_blocked` — eligibility / stacking conflict prevented grant
- `bonuses.cashback_accrued` — cashback amount calculated per trade
- `bonuses.promo_code_redeemed` — code entered in portal

Notifications seeded (per §11.1, only the events you confirmed):
- `bonuses.granted` → "You've received a $X bonus!"
- `bonuses.wagering_progressed` at 25% / 50% / 75% milestones → "You're 50% of the way to unlocking your bonus"
- `bonuses.wagering_completed` → "Your bonus is now fully withdrawable!"
- `bonuses.cashback_period_closed` → "$X cashback credited to your Cashback Wallet"
- New campaign available (template `bonuses.campaign_available`) — opt-in marketing only, sent to clients whose preferences allow marketing and who match campaign eligibility

Per §11.1, forfeit / revoked / expired notifications are deliberately **not** seeded. (Easy to enable later by adding template + trigger rows — the trigger registry from §18 doesn't need code changes.)

### Manual grants

Per §13.1–13.3:
- Any admin user with the `bonuses.grant` permission can manually grant a bonus (Filament action on the Client resource).
- The action requires selecting an existing campaign (must allow `manual_admin_grant` trigger) and entering a reason — captured in `manual_grant_reason`.
- Per §13.2, whether the manual grant routes through the auto-approval engine is **configurable per brand** via `brand_settings.manual_bonus_grant_requires_approval` (`always` / `above_threshold($X)` / `never`).
- **Admins cannot modify active grants** per §13.3 — no wagering reduction, no expiry extension, no force-complete, no mid-grant adjustment, no inter-account moves. Once a grant is created, the only admin actions are revoke (per §8) and view audit. This keeps the audit trail clean and prevents the "I'll just bump this client's wagering down" temptation that erodes campaign integrity.

### Admin panel features

A `Bonuses` cluster in the admin panel (Filament):

- **Campaigns** resource — full CRUD with embedded Rule Engine editors for eligibility, formula spec UI (form variants per `formula_json.type`), wagering spec UI, lifecycle spec UI, withdrawal-policy spec UI, T&C document picker, marketing content, budget cap with live consumed counter. Preview-against-sample-client action that shows whether a hypothetical client would qualify and what amount they'd receive.
- **Grants** resource — list with filters (client, campaign, state, granted_at, expires_at, wagering %), drilldown to the source event, action: revoke (with required reason). Bulk export.
- **Promo Codes** resource — CRUD (with code generator for unique single-use), redemption log per code, total/per-client counters.
- **Promo Code Redemptions** resource — read-only audit list.
- **Cashback periods** (when any campaign uses `per_period` aggregation) — list of current and historical periods per campaign with totals and per-client breakdowns.
- **Revocation alerts** queue — entries created by the `BonusRevocationCandidate` watcher (chargebacks, KYC failures, suspected abuse touching a client with active grants); admin reviews and decides whether to revoke.
- **Reports** — bonus liability per brand (outstanding credit-bucket and unsettled-cashback exposure), conversion rate (granted → completed → converted), ROI / cost-of-acquisition per campaign, wagering completion distribution histogram, per-campaign performance dashboard, cohort analysis (bonus recipients vs non-recipients over time). Per §12.3, forfeit/revoke-rate reports and per-jurisdiction breakdowns are not seeded but the data is queryable.

### Portal panel features

Per §11.2:
- **Active Bonuses widget** on the portal dashboard — every active grant with name, amount, current wagering progress, expiry countdown, per-symbol-category progress breakdown
- **Bonus history page** — granted / completed / forfeited list with reason and snapshots
- **T&C document viewer** — versioned, showing exactly the version the client accepted at grant time
- **Promo-code entry form** — the dedicated "Redeem Promo" page

The "available campaigns" list and the decline-bonus button are explicitly excluded per §11.2 — clients see bonuses only after they're granted.

### REST API surface

A new `/api/admin/bonuses/*` namespace for admin operations and `/api/portal/bonuses/*` for client-facing:

**Admin** (`/api/admin/bonuses/*`):
- Campaigns CRUD (with embedded rules / formula / wagering / lifecycle / withdrawal specs)
- Grants list with filters; grant detail with cascade chain; manual grant; revoke with reason
- Promo codes CRUD; promo code redemptions read-only list
- Revocation alerts (list, acknowledge, link to revocation action)
- Reports endpoints

**Portal** (`/api/portal/bonuses/*`):
- List active grants with wagering progress
- Grant detail (read-only)
- Bonus history
- Promo-code redemption (POST with code)
- T&C acceptance (POST per grant when `requires_optin = true`)

### Rule Engine integration

Per §14.6, new attributes registered with the Rule Engine so any rule (form visibility, account-type permission, withdrawal approval, partner commission eligibility, etc.) can reference bonus state:

- `client.has_active_bonus` (boolean)
- `client.has_active_bonus_from(campaign_code)` (boolean)
- `client.has_active_bonus_of_kind(kind)` (boolean)
- `client.active_bonus_count`
- `client.lifetime_bonuses_granted_count`
- `client.lifetime_bonuses_granted_amount_in_base`
- `client.lifetime_bonuses_forfeited_count`
- `client.lifetime_cashback_in_base`
- `client.total_pending_wagering_lots`
- `client.has_received_campaign(campaign_code)` (boolean — useful for "first-time-only" eligibility)

These resolve via the lazy attribute provider mechanism from §11; aggregate values cache in Redis with 1-minute TTLs.

### Integrations recap

- **Partners (§19)** — by default, bonus-triggered deposits pay normal CPA/revshare commissions and bonus-funded trades count for revshare/volume-rebate calculations. Each commission plan can opt out via a `excludes_bonus_funded_trades` flag at the plan-rule level. Cashback grants do not affect partner commission accrual (the trade pays the partner per the commission plan AND pays the client cashback per the bonus campaign — both costs come from broker margin).
- **Auto-approval engine (§13)** — manual grants (per §13.2 configurable) and withdrawal-forfeit-above-threshold (per §6.6) route through. Auto-triggered grants do not.
- **Trading platforms (§15)** — credit bucket operations via the existing `creditIn` / `creditOut` capability interface. NBP and margin-inclusion are platform-controlled per the §5.4 / §5.5 decision. Bonus arrivals and forfeits emit `platform_operations` ledger entries via the existing §15 pattern.
- **Internal transfers (§13)** — when a client initiates an internal transfer, the bonus stays on the source account per §14.4 (balance-only transfer; credit bucket doesn't move).
- **Currencies (§14)** — cross-currency grants converted at grant time; FX rate snapshot stored on the grant per §12.1 audit. Subsequent rate moves don't adjust the granted bonus amount.
- **Analytics (§17)** — all `bonuses.*` events emitted to the stream; new Rule Engine attributes registered.
- **Notifications (§18)** — templates seeded for the events listed above; clients receive bonus communications via their existing notification preferences (new category `bonuses`).
- **Wallets (§15 Internal Wallet platform)** — cashback delivery target; auto-creates the wallet on first cashback for the client.

### Edge case decisions

Defaults applied; admins can revisit any per-campaign field where the option exists.

- **15.1** Client deposits $500, gets $500 bonus, loses $200 trading → loss order is platform-controlled (§5.3). If platform deducts balance first: balance = $300, credit = $500, equity = $800. If platform deducts credit first: balance = $500, credit = $300, equity = $800. The CRM reports whatever the platform reports.
- **15.2** Client transfers all balance from Account A (with active bonus) to Account B → bonus stays on Account A in credit bucket per §14.4. Account A's credit is unaffected by the balance transfer.
- **15.3** Campaign ends 23:59:59, deposit arrives 23:59:55, calc runs 00:00:03 → grant is determined by the source event's `completed_at`, not the calc-job timestamp. Deposit at 23:59:55 + active campaign at that moment = grant.
- **15.4** Wagering 90% complete, withdrawal of half balance → per campaign's `withdrawal_policy_json`. Default `proportional_forfeit` would forfeit 50% of the unwagered 10%, i.e. 5% of bonus principal. Profits stay with client per §6.2.
- **15.5** Two stacked active bonuses, withdrawal → each grant's `withdrawal_policy_json` applies independently in `granted_at` order; reviewer sees the combined forfeit calculation in the queue when above threshold.
- **15.6** KYC level drops mid-wagering → wagering pauses (state stays `wagering_in_progress`); new trades don't contribute until KYC is restored. Existing in-credit bonus is not forfeit. Configurable per campaign via a `pause_on_kyc_loss` flag (default true).
- **15.7** Client closes account mid-wagering with positive balance → close request initiates a withdrawal; the campaign's `withdrawal_policy_json` applies as for any other withdrawal. After settlement, the account closes per §21 (Account Closure, Dormancy & GDPR Compliance).
- **15.8** Partner-attributed client gets bonus; partner is later terminated → existing grant continues unaffected (the bonus is the client's). Partner commissions on bonus-funded trades stop accruing at partner termination per §19's existing partner-status gate.
- **15.9** Cashback included a trade later modified by platform → recalculate the cashback for that trade (per-trade granularity makes this straightforward). The recalc emits a `bonuses.cashback_adjusted` event and an `internal_transfer` correction (credit or debit) against the wallet, with audit trail referencing the modified trade.
- **15.10** Bonus on MT5 account but trades on a non-bonus cTrader account → wagering is per-account by default (the trades on cTrader don't count toward MT5 grant). Configurable per campaign via `wagering_scope` (`per_account` default / `per_client` — cross-account aggregation when admins want it).
- **15.11** Promo code at registration, KYC fails, registration rejected → redemption is logged but `resulting_grant_id` stays null; does not count toward `total_redemptions_cap`.
- **15.12** Tiered deposit bonus: $200 → 20% tier, then later $800 (cumulative $1000) → no retroactive top-up. The first grant stays at the tier it earned; the second deposit triggers a fresh grant per its applicable tier (the `cumulative_deposit` kind is a separate campaign for the lifetime-threshold case). Brands wanting retroactive top-up configure that explicitly via a `cumulative_deposit` campaign.
- **15.13** Cashback monthly period — trade closes 31st but settles 1st of next month → assignment is by trade `closed_at`, not settled_at. 31st-close → previous period.
- **15.14** Crypto deposit "delayed-confirmed" → bonus grant fires on `payments.deposit_completed` per the PSP's webhook, not on `deposit_initiated`. Delayed confirmation = delayed grant; this is correct behavior.
- **15.15** Bonus + loss → negative balance: bonus consumes first if platform configured that way, then balance, then NBP kicks in if applicable. Per §5.4, bonus does not implicitly extend NBP — bonus is forfeit at zero balance, then NBP rules apply.
- **15.16** Budget cap hit mid-deposit-processing → grant check is atomic: at the moment of grant attempt, if `budget_consumed_total_in_base + this_grant_amount > budget_cap_total_in_base`, the grant fails with `reason_code = budget_cap_exceeded`. The deposit completes normally (deposits are independent of bonuses); the client just doesn't get the bonus they expected. Notification copy explains.
- **15.17** Cashback period ends with open positions → calculate on closed trades only per the per-trade event-driven model. Unrealized P/L isn't part of cashback math.

### Out of scope (for v1, designed-for-later)

- **Tournaments / contests with leaderboards** — the `tournament_prize` campaign kind is in scope (admin-driven, manual grant of winners), but a full tournament UI with live leaderboards, contestant tracking, prize-pool distribution rules, etc. is deferred per §16.
- **Loyalty point system** — separate accumulating point currency redeemable across various rewards. Distinct from cashback. Deferred per §16.
- **Bonus "swap"** (client converts unused bonus into a different benefit) — deferred.
- **Auto-suggesting bonuses to clients via ML / behavioral analytics** — deferred.
- **AI-driven bonus optimization** — deferred.
- **Bonus-on-bonus** (recurring bonus that itself grants milestone bonuses) — deferred.
- **Group / team bonuses** — deferred.
- **Bonus tax reporting** — per §12.2, not in v1.
- **Auto-clawback on chargeback / KYC failure / abuse** — explicitly out per §8.1; revocation is manual-only. Watcher creates alerts so admins can act quickly.
- **Bonus decline by client** — per §2.4, not supported in v1.
- **Mid-grant admin adjustments** — per §13.3, not supported in v1 (admin can only grant new or revoke).

---

## 21. Account Closure, Dormancy & GDPR Compliance

Clients have a lifecycle beyond "registered and active." They go dormant, request closure, get suspended, or invoke their GDPR rights. The CRM models all of this explicitly rather than overloading soft-delete, with retention windows that satisfy financial regulators (5–7 year hold on KYC + transactions) while honoring data-subject rights (access, portability, erasure, restriction, objection, rectification).

### Concept

Three orthogonal axes that must not be conflated:

1. **Operational lifecycle state** — `active` → `dormant` → `closed` (with `suspended` as an admin-pause). A status enum on the client record.
2. **Soft-delete / force-delete** — the existing record-management mechanism (§30). Soft-delete is "undo my mistake"; force-delete is the admin escape hatch. These are about the database row.
3. **GDPR erasure** — the regulatory obligation to remove personal data on valid request, *while preserving* required regulatory data (KYC docs and transaction records get 5–7 year holds per AML directives regardless of erasure requests).

A `closed` client is **not** an erased client. A closed client's PII still sits on the row (because the broker has a 5–7 year regulatory hold on KYC and transaction history). Only after the retention period elapses, or upon explicit GDPR erasure request acknowledging the regulatory hold limits, does the PII get scrubbed via the `EraseClientAction` (which lives in §30 Cross-Cutting Concerns alongside the soft-delete/force-delete machinery).

This section adds the operational lifecycle, the consent management layer, the retention-policy engine that enforces "keep this for N years, drop this when consent withdrawn, anonymize this on closure + M days," and the data-subject-rights endpoints.

### Client lifecycle state machine

Add a `status` field to `clients`: enum `active` / `dormant` / `suspended` / `closed`. Driven by `spatie/laravel-model-states` (already in the package list from §2).

```
                           ┌──────── reactivate (auto on login/activity) ────────┐
                           ↓                                                       │
active ─── dormancy job ──► dormant ─── close request ──► closed (terminal)
   │                          │
   │                          └─── escheatment job (jurisdiction-driven) ──► closed
   │
   └─── suspend (admin) ──► suspended ─── unsuspend / close ──► active / closed
   │
   └─── close request ──► closed (terminal)
```

Transitions emit events: `ClientWentDormant`, `ClientReactivated`, `ClientSuspended`, `ClientUnsuspended`, `ClientClosed`, plus the GDPR-specific `ClientErased` (separate from closure, see below). These feed §17 analytics, §18 notifications, and downstream audit.

The `clients.status` enum lives alongside the existing verification level (§12). They're independent — a `dormant` client still has whatever verification level they had at last activity; reactivation may require KYC refresh per the brand's policy.

### Closure flow (client-initiated)

Client initiates closure from the portal Account → Close Account page. The flow walks them through the regulatory and financial implications:

#### Step 1 — Reason capture

The client picks a reason from a brand-configurable list (e.g., `not_using` / `dissatisfied_with_service` / `found_better_broker` / `regulatory_concerns` / `personal_financial_reasons` / `other`) and optionally adds a free-text comment. Reason is **required** — partly for client retention insight (the brand can see why people leave), partly because some jurisdictions require it on file.

The reason set is admin-editable per brand. Closure reasons emit a `lifecycle.client_closure_requested` analytics event for retention/churn analysis.

#### Step 2 — Pre-closure validation

Before accepting the closure request, the system surfaces blockers and requirements:

- **Open trading positions** — must be closed first. Portal shows the list with a "Close all open positions" action that submits a platform-side close-all command. If positions can't be closed atomically (illiquid instrument, weekend, etc.), closure is pending until they close naturally or admin force-closes.
- **Active bonuses with wagering in progress** — per §20 closure mid-wagering treatment: forfeit per the campaign's `withdrawal_policy_json`. Client is shown what they'll lose ("Closing now will forfeit $X in unwagered bonus").
- **Active partner status (for IB clients)** — if the client is a Partner with downline, closure routes through a separate workflow (see "Partner closure" below).
- **Negative balance on any account** — admin must waive or reconcile before closure can complete. Surfaces as a blocker.
- **Pending KYC review** — admin must complete or close out the review.
- **Active disputes / open compliance investigations** — admin attestation required before closure proceeds.

The portal renders each blocker with the action the client (or admin) needs to take.

#### Step 3 — Balance return method

Where does the remaining money go? Options surfaced to the client:

- **Withdraw to original deposit method** (preferred — AML rules typically require returning funds via the source PSP/method)
- **Bank wire to verified bank account on file**
- **Crypto withdrawal to a verified wallet address**
- **Donate to charity** (rare, but offered in some jurisdictions for tiny residual balances)
- **Forfeit** (for residuals below the withdrawal minimum that can't reasonably be sent back)

The client's IB wallet (§19) and cashback wallet (§20) balances are settled the same way — the system aggregates all account balances and walks the client through one consolidated withdrawal flow rather than forcing them to withdraw from each account separately.

#### Step 4 — Cool-down period (optional)

Per brand configuration (per-jurisdiction override possible via the §4 jurisdiction layer), a cool-down period may apply before closure finalizes — e.g., 7 days during which the client can cancel the closure request. Default 0 days (no cool-down) for most brands; jurisdictions that require it set the value on their `metadata_json.closure_cooldown_days`.

During cool-down: trading is suspended, deposits are blocked, withdrawals are allowed only as part of the closure settlement. Client can `cancel_closure_request` from the portal to revert to active.

#### Step 5 — Final closure

Once all settlements complete and any cool-down expires:
1. All trading accounts are closed at the platform (calling `closeAccount` on the §15 trading platform abstraction; wallets close the same way via the InternalWalletPlatform)
2. Final balances are zero (or sub-minimum residuals forfeited per the client's chosen method)
3. `clients.status` transitions to `closed`
4. `ClientClosed` event fires
5. Closure confirmation sent via §18 notifications (email + portal in-app)
6. Closure receipt PDF generated and stored on the client record (per regulatory audit requirement)
7. The client is logged out and login is blocked; the portal shows a "your account has been closed" page on attempted login with a contact-support link

A `client_closure_requests` table tracks the request and its lifecycle:

- `id`, `brand_id`, `client_id`
- `initiated_by_type` enum (`client` / `admin`), `initiated_by_id`
- `reason_code`, `reason_text` (free-text optional)
- `status` enum: state machine `requested` → `validating` → `awaiting_settlement` → `cooling_down` → `settled` → `completed` / `cancelled` / `failed`
- `blockers_snapshot_json` (what was blocking at submission time — for audit)
- `balance_return_method`, `balance_return_destination_json` (snapshot of destination details at request time)
- `total_returned_in_base`, `total_forfeited_in_base`, `base_currency`
- `cool_down_ends_at` (nullable)
- `requested_at`, `completed_at`, `cancelled_at`
- `closure_receipt_document_id` (FK to documents — the generated PDF receipt)
- `notes` (admin-visible)
- timestamps, soft deletes

### Closure flow (admin-initiated)

Admins can close client accounts with the `clients.close` permission. Reasons differ from client-initiated: compliance failure, sanctions hit, abuse, dormancy escheatment, court order, account holder death (with documentation), regulatory enforcement, etc. The admin reason set is separate from the client one.

Admin-initiated closure follows the same pipeline (validation → settlement → final closure) but with different gates:
- Balance return method may be admin-overridden (e.g., funds held pending court order)
- Cool-down may be bypassed for compliance-driven closures (admin checkbox with required justification)
- Notifications to the client may be customized per closure reason
- Routes through the §13 auto-approval engine when the brand has configured `client_closure` as an operation type (new extensible operation_type per §13 — same pattern as `partner_application` and `partner_payout`); when not configured, single-step admin action with `clients.close.unilateral` permission

### Partner closure

When a Partner (§19) requests closure, additional steps apply:
- **Downline reassignment** — partner's direct downline partners need a new upline (the closing partner's upline, or admin-selected, or unassigned to top-level). Configurable per brand via `partner_downline_reassignment_policy` (`promote_to_grandparent` / `reassign_to_admin_selected` / `orphan_to_top_level`).
- **Pending commissions** — credit-bucket commissions in the IB wallet are either:
  - Forfeit (default — closure waives them)
  - Paid out (admin discretion, requires admin approval action)
  Closure flow surfaces the choice and documents it on the closure record.
- **Tracking links** — deactivated at closure (no further attribution); existing referred clients keep their attribution history for audit but the partner_id becomes a tombstone.

The partner-specific closure adds these to `client_closure_requests` as JSON in a `partner_closure_details_json` column rather than separate tables — keeps the schema cohesive.

### Dormancy

Clients become dormant after a configurable period of inactivity. The "active client" definition is itself configurable per brand — different brokerages weight different signals (a high-frequency-trading-focused brand cares most about trade activity; a long-term-investment brand cares more about login + deposit cadence). Detection runs as a scheduled job that consumes the criteria.

#### Active client criteria — the canonical definition

What it means for a client to be "active" is set by `dormancy_settings.active_client_criteria_json` per brand. **A client is active if ANY of the configured criteria are satisfied** (logical OR). Disabled criteria are simply omitted from the JSON. The criteria:

| Criterion | Type | Default | Notes |
|---|---|---|---|
| `open_trades_keep_active` | bool | `true` | If true, a client with any open trading position is always active regardless of timestamp thresholds (open positions are an ongoing relationship signal) |
| `max_days_since_last_login` | int / null | `90` | Active if `last_login_at >= now() - N days` |
| `max_days_since_last_trade_closed` | int / null | `30` | Active if `last_trade_closed_at >= now() - N days` |
| `max_days_since_last_deposit_completed` | int / null | `null` (disabled) | Active if `last_deposit_completed_at >= now() - N days` |
| `max_days_since_last_withdrawal_completed` | int / null | `null` (disabled) | Active if `last_withdrawal_completed_at >= now() - N days` |
| `max_days_since_last_internal_transfer` | int / null | `null` (disabled) | Active if `last_internal_transfer_at >= now() - N days` |
| `max_days_since_last_admin_activity` | int / null | `null` (disabled) | Admin-flagged activity (e.g., agent logs "spoke with client" or admin made a meaningful edit) — for brands with strong retention-agent processes |
| `max_days_since_last_support_interaction` | int / null | `null` (disabled) | Last interaction with a §26 support ticket (forward reference; available once §26 is in place) |
| `min_account_age_days_before_dormancy_evaluation` | int | `30` | Newly-onboarded clients are exempt from dormancy evaluation for this many days regardless of activity (avoids flagging brand-new accounts that haven't had time to trade) |

To support these criteria efficiently, the `clients` table carries denormalized per-signal timestamp columns updated by Eloquent observers on the respective domain events:
- `last_login_at` (updated on `lifecycle.client_login_succeeded`)
- `last_trade_closed_at` (updated on `trading.trade_closed`)
- `last_deposit_completed_at` (updated on `payments.deposit_completed`)
- `last_withdrawal_completed_at` (updated on `payments.withdrawal_completed`)
- `last_internal_transfer_at` (updated on `payments.internal_transfer_completed`)
- `last_admin_activity_at` (updated by admin "log activity" action or on certain admin field edits)
- `last_support_interaction_at` (updated when client or assigned agent acts on a §26 support ticket)
- `has_open_trades_cached` (bool; updated by trading platform sync — true if any account holds an open position; computed real-time when stale)

The denormalized `clients.last_activity_at` is maintained as the max of these timestamps (whichever signal fired most recently) — useful as a fast index for dormancy queries and admin sort/filter.

#### `client.is_active` — canonical Rule Engine attribute

A new Rule Engine attribute `client.is_active` evaluates the criteria against the client's denormalized timestamps + open-trades flag:

```
is_active = (has_open_trades_cached && criteria.open_trades_keep_active)
         || (criteria.max_days_since_last_login != null
             && last_login_at >= now() - criteria.max_days_since_last_login days)
         || (criteria.max_days_since_last_trade_closed != null
             && last_trade_closed_at >= now() - criteria.max_days_since_last_trade_closed days)
         || (... same pattern for each enabled criterion)
```

This is the **canonical** "is the client active" check used across the system:
- §25 Marketing eligibility ("only target active clients")
- §20 Bonus eligibility ("active client retention bonus")
- §17 Analytics segmentation
- Admin dashboards (active/total counts)
- §29 Workflow eligibility filters

`client.is_active` is distinct from `client.status` (which is the formal lifecycle state machine: `active`/`dormant`/`suspended`/`closed`). The relationship:
- `status = 'closed'` or `'suspended'`: `is_active` is forced false regardless of criteria
- `status = 'active'` or `'dormant'`: `is_active` evaluates per criteria above
- When `status = 'active'` but `is_active = false`: client is in the gap between activity-loss and dormancy-threshold; warnings are firing
- When `status = 'dormant'` but `is_active = true`: client has reactivated; the next `DormancyDetectionJob` tick promotes them back to `active`

Related attributes:
- `client.consecutive_inactive_days` — denormalized counter (incremented by DormancyDetectionJob on each evaluation where is_active is false; reset to 0 when is_active is true)
- `client.days_since_last_activity` (computed: `now() - last_activity_at`)
- `client.has_open_trades` (bool, shorthand for `has_open_trades_cached`)
- `client.matched_active_criteria_codes_json` (which specific criteria matched on last evaluation; useful for debugging why a client is/isn't active)

#### Thresholds (warnings + dormancy transition)

`dormancy_settings` per brand (with per-jurisdiction overrides via `jurisdictions.metadata_json.dormancy_*`):
- `active_client_criteria_json` (as above)
- `warning_days` (default 270 — about 9 months; first warning notification fires after this many consecutive inactive days)
- `final_warning_days` (default 335 — about 11 months; final warning)
- `dormancy_threshold_days` (default 365 — 12 months; transition `status` to `dormant` after this many consecutive inactive days)
- `escheatment_threshold_days` (default 2555 — about 7 years; jurisdictional disposition; default off — opt-in per brand+jurisdiction since requirements vary widely)
- `dormancy_fee_in_base` (monthly debit while dormant — see below; default 0 = no fee)
- `dormancy_fee_currency`

The thresholds operate on `consecutive_inactive_days`, not absolute `last_activity_at`. This means a client who logged in 100 days ago but logs in tonight resets to 0 — the count starts fresh from the next inactive day, not from today's age.

#### State transitions

A scheduled `DormancyDetectionJob` runs nightly per brand:
1. For each non-closed, non-suspended client past `min_account_age_days_before_dormancy_evaluation`, evaluate `client.is_active` against the configured criteria
2. If `is_active = true`: reset `consecutive_inactive_days` to 0; if `status = 'dormant'`, transition to `active` and emit `ClientReactivated`; clear any prior `dormancy_warnings_json` entries
3. If `is_active = false`: increment `consecutive_inactive_days` by 1; check thresholds:
   - At `warning_days`: send the first warning notification (template `lifecycle.dormancy_warning`), append to `dormancy_warnings_json` log
   - At `final_warning_days`: send the final warning
   - At `dormancy_threshold_days`: transition `status` from `active` to `dormant`, emit `ClientWentDormant`, send dormancy notification
4. The matched-criteria codes captured into `client.matched_active_criteria_codes_json` for debuggability

Reactivation is automatic. Any activity signal (login, trade close, deposit completion, etc.) updates the corresponding denormalized timestamp via Eloquent observer in real time; the next `DormancyDetectionJob` tick observes `is_active = true` and transitions the client back to `active`. The dormancy clock fully resets.

#### Dormancy fees

Where the jurisdiction allows (a brand-configured boolean on the `country_jurisdictions` mapping or `jurisdictions.metadata_json.allows_dormancy_fees`), dormant accounts accrue a monthly fee until balance is exhausted. A `DormancyFeeJob` runs monthly:
- For each dormant client with balance > 0, debit the configured fee (per account, prorated across accounts based on balance share)
- Fee transactions land as `transaction_type = dormancy_fee` (extend the §13 transaction `type` enum)
- Never debit below zero — last partial fee is the remaining balance
- Notification sent on each fee
- Fees emit `payments.dormancy_fee_charged` analytics events

When balance hits zero from fees, the client is auto-closed (admin-initiated closure with `reason_code = dormancy_balance_exhausted`).

Jurisdictions that ban dormancy fees: just set `allows_dormancy_fees = false` in their metadata; the fee job skips clients in those jurisdictions.

#### Escheatment

A handful of jurisdictions require unclaimed dormant funds be transferred to the state/regulator after a long period (US state escheatment laws, UK Dormant Bank and Building Society Accounts Act). v1 design: a manual admin workflow ("Escheatment cycle" page) flags candidates and admin executes the transfer + closure as a single audited action. Full automation is out of scope for v1 since the destinations and procedures vary too widely to generalize.

The `clients.status` transitions to `closed` with `reason_code = escheatment`; the closure record's `total_returned_in_base` reflects the escheatment payout amount with a separate `escheatment_authority` field on the closure record. Full audit trail per jurisdiction's record-keeping requirements.

### GDPR data-subject rights

Six rights under GDPR Articles 15–22 plus consent management under Article 7. The CRM provides explicit mechanisms for each.

#### Right to access (Article 15)

Client requests a copy of all their personal data held. Implemented as a portal action "Download my data" that submits a `data_subject_access_request` and emails the client a download link to a generated archive within the legally required window (1 month, extendable to 3 months for complex requests).

The archive is a ZIP containing:
- `profile.json` — all client record fields (PII), custom field values, locale/preferences
- `kyc.json` + `kyc_documents/*` — KYC submissions, documents (the actual files), verification level history
- `transactions.json` — all transactions, internal transfers, fees, bonuses, commissions, rebates
- `trading_accounts.json` + `trades.json` — accounts, trades (open + closed), platform credentials (passwords excluded — they're encrypted and never exported), platform groups assigned
- `activities.json` — calls, notes, reminders, tasks attached to the client (admin-internal notes excluded per brand policy)
- `notifications.json` — sent notifications + status (delivered, opened, etc.)
- `analytics_events.json` — all analytics events with the client as subject (paginated for high-volume clients; can also include `anonymous_id` events stitched via `identity_aliases`)
- `consents.json` — all consent records (purposes, versions, granted/withdrawn timestamps)
- `partner_data.json` — if the client is a Partner: commission records, downline, tracking links, IB wallet history
- `forms.json` + `submissions/*` — form submissions
- `closure.json` — if closure was requested, the request record
- `index.md` — human-readable summary explaining what each file contains

Admin can also generate this via a `Generate DSAR Archive` action on the client resource. All DSAR generations are audit-logged.

`data_subject_access_requests` table:
- `id`, `brand_id`, `client_id`
- `requested_at`, `requested_by_type` (`client` / `admin_for_client`), `requested_by_id`
- `due_at` (computed: requested_at + jurisdictional response window)
- `status` enum: `requested` → `generating` → `available` → `downloaded` → `expired`
- `archive_document_id` (FK to documents; encrypted at rest; signed-URL access)
- `archive_size_bytes`, `archive_generated_at`, `downloaded_at`, `expired_at` (auto-expire after configurable period — default 14 days post-generation)
- timestamps, soft deletes

#### Right to portability (Article 20)

Same archive as above but emphasizing machine-readable formats (JSON throughout, no embedded HTML). The portal action is presented as "Export my data" and produces the same archive as the DSAR. v1 doesn't differentiate; same endpoint serves both rights.

Future: provide common standard formats (e.g., a "transactions-only" CSV/OFX export for tax purposes, a "trading-history-only" CSV/MetaTrader-compatible export). Out of scope for v1.

#### Right to rectification (Article 16)

Covered by existing CRUD — the client edits their profile in the portal, custom fields, contact details, language preference, etc. Some sensitive fields (legal name, date of birth, country) require admin review with documentary proof — implemented as a "Request profile correction" portal action that creates an admin task with the proposed change and the supporting document (uploaded as part of the request).

`rectification_requests` table:
- `id`, `brand_id`, `client_id`, `field_name`, `current_value` (snapshot), `requested_value`, `reason_text`, `supporting_document_id`
- `status` enum: `requested` → `under_review` → `approved` / `rejected`
- `reviewed_by_user_id`, `reviewed_at`, `decision_reason`
- timestamps, soft deletes

For non-sensitive fields the client just edits directly without going through the request flow.

#### Right to erasure (Article 17 — "right to be forgotten")

The existing `EraseClientAction` (§30) handles this. This section adds the regulatory-hold awareness:

When a client requests erasure (portal action "Erase my data permanently"):
1. The request is recorded in `erasure_requests` with status `requested`
2. The system checks regulatory holds: KYC records and transaction records can't be erased while AML retention applies (5–7 years from last transaction; configurable per jurisdiction via `metadata_json.aml_retention_years`)
3. If the client is `active`, closure must be completed first — the flow chains the erasure request onto closure
4. If holds apply, the erasure is partial: PII columns on the client record (name, email, phone, DOB, address) are anonymized to tombstones (`name = "Erased Client #{client_id}"`, email/phone/DOB nulled); documents are encrypted-at-rest with an erasure marker so they can't be retrieved through normal queries but exist for regulatory inspection; analytics events have PII fields nulled via the existing `EraseClientAnalyticsJob` (§17)
5. Once all regulatory holds have elapsed (a scheduled `CompleteErasureJob` checks pending erasures nightly), the remaining data — including KYC documents — is force-deleted and the erasure request transitions to `completed`
6. Erasure log entry (immutable, by design hard-delete-only after a 10-year admin-audit retention) records what was erased, when, and what was preserved under regulatory hold

`erasure_requests` table:
- `id`, `brand_id`, `client_id`
- `requested_at`, `requested_by_type` (`client` / `admin`), `requested_by_id`
- `reason_text` (optional — client may explain)
- `status` enum: `requested` → `partial_complete` (PII anonymized, regulatory data retained) → `completed` (final erasure after retention) / `rejected` (e.g., active legal dispute)
- `partial_completed_at`, `final_completion_eligible_at` (computed from longest applicable retention), `final_completed_at`
- `retention_holds_snapshot_json` (per-data-category retention end dates at request time)
- `rejection_reason_code`, `rejection_reason_text` (when applicable — e.g., active fraud investigation)
- timestamps, soft deletes

The portal shows the client the status: "Your erasure request has been processed. Personal identifiers have been removed. Regulatory records (KYC, transactions) are retained until [date] as required by financial regulations, after which they will also be erased."

#### Right to object (Article 21)

Object to specific processing purposes. Implemented as the existing `client_notification_preferences` (§18) for marketing + new entries for behavioral analytics and profiling:

Extended consent purposes (covered in §21 Consent Management below):
- `marketing_communications` — opt out blocks all marketing notifications
- `behavioral_analytics` — opt out stops emitting non-essential analytics events for this client (§17 honors this when set)
- `automated_decision_making` — opt out blocks Rule Engine decisions that aren't strictly necessary for the service (e.g., bonus auto-suggestion if such a feature exists later); operational decisions (account opening, withdrawal approval) are out of scope of this opt-out per legitimate-interest legal basis

#### Right to restrict processing (Article 18)

A `processing_restricted` flag on the client (boolean). When true:
- The client's data is preserved but non-essential processing stops (no marketing, no profiling, no analytics ingestion beyond what's required for the operational service)
- The client can still log in, trade, and withdraw — the operational service continues; only auxiliary processing is paused
- Admins see a banner on the client record indicating the restriction
- All restriction changes audit-logged

Restriction is typically a temporary state pending resolution of a dispute over data accuracy or processing legitimacy. Differs from closure (closure ends the relationship; restriction pauses non-essential use).

### Consent management

Article 7 requires affirmative, specific, informed, withdrawable consent for each processing purpose. The CRM tracks this granularly.

`consent_purposes` table — admin-defined catalog of purposes the brand requests consent for:
- `id`, `brand_id`, `code` (machine, unique per brand — e.g. `marketing_communications`)
- `name` (translatable), `description` (translatable — the language shown to the client)
- `current_version` (integer; bumped when the description materially changes)
- `is_required_for_service` (bool — when true, withdrawing consent means the client can't use the service; e.g., processing of financial data is required for the broker to operate)
- `default_state_at_registration` enum (`opt_in_required` / `opt_out_default` / `not_offered_in_registration`)
- `category` (`operational` / `marketing` / `analytics` / `third_party_sharing` / `profiling`)
- `is_active`
- timestamps, soft deletes

Seeded purposes per brand at install: `essential_service_processing` (always required), `marketing_communications`, `behavioral_analytics`, `profiling_for_personalization`, `third_party_data_sharing` (per the brand's external integrations).

`consent_records` table — append-only log of every consent change:
- `id`, `brand_id`, `client_id`, `consent_purpose_id`, `purpose_version` (snapshot of the version they consented to)
- `state` enum: `granted` / `withdrawn`
- `granted_at`, `withdrawn_at` (when applicable)
- `source` enum: `registration_form` / `portal_preferences` / `onboarding_step` / `admin_action` / `email_link` (one-click unsubscribe per CAN-SPAM/GDPR)
- `ip_address`, `user_agent` (audit context — required by some interpretations of Article 7)
- `legal_basis` enum (`consent` / `contract` / `legal_obligation` / `legitimate_interest`) — most purposes are `consent`; some operational ones may rely on `legitimate_interest` or `contract` (broker-client agreement)
- timestamps (no soft deletes — append-only audit log)

Every consent change creates a new row; the current state for a (client, purpose) is the most recent row by `created_at`. Queries against current consent state use a denormalized `client_current_consents` view or materialized table for speed.

When a consent description materially changes (e.g., the brand updates their privacy policy in a way that changes what data they collect), the `current_version` increments and all clients are prompted to re-consent on next login. Until they re-consent, the prior consent state still applies (preserving the user's last actively-recorded choice).

### Retention policies

Retention is per **data category**, with jurisdiction-driven overrides.

`retention_categories` (system-seeded; admins can adjust durations per brand):
- `kyc_data` — KYC documents, verification history. Default 7 years from closure or last activity (whichever later)
- `financial_transactions` — transactions, internal transfers, trades. Default 7 years
- `client_communications` — notifications, support interactions. Default 3 years from closure
- `marketing_events` — analytics events with PII for marketing purpose. Default 24 months (existing §17 default)
- `audit_logs` — activity_log entries. Default 10 years
- `operational_metadata` — login history, session records. Default 12 months
- `consent_records` — append-only consent log. Default 10 years (regulatory)
- `closure_records` — `client_closure_requests` rows. Default 10 years

Each category has a default duration; jurisdictions can override via `jurisdictions.metadata_json.retention_overrides_json = {"kyc_data": "10y", ...}`.

A `RetentionPolicyEnforcementJob` runs nightly:
1. For each retention category, find records past their effective retention window where the parent client is `closed` (active and dormant clients aren't subject to the closure-relative retention rules)
2. Apply the category-specific disposition: hard-delete for non-regulatory data (notifications log, marketing events), anonymize for partially-regulated data (transaction logs with PII references nulled but financial figures kept), preserve until the longest applicable hold expires
3. Audit log every disposition action

The job is idempotent and rate-limited (caps how many records it processes per run to avoid spikes).

### Data breach notification (Article 33–34)

GDPR requires notification of supervisory authorities within 72 hours of breach awareness, and notification of affected data subjects when high-risk. v1 design: a structured workflow rather than full automation.

`data_breach_incidents` table:
- `id`, `brand_id`, `discovered_at`, `incident_summary`, `affected_data_categories_json`, `affected_client_count_estimate`, `severity` enum (`low` / `medium` / `high` / `critical`)
- `status` enum: `triage` → `investigating` → `regulator_notified` / `regulator_notification_not_required` → `subjects_notified` / `subjects_notification_not_required` → `resolved`
- `regulator_notified_at`, `regulator_notification_reference` (case number or similar)
- `subjects_notified_at`, `subjects_notification_template_used`
- `affected_clients_list_document_id` (FK to documents — the formal list, encrypted)
- `incident_response_log` (free text)
- `lessons_learned` (free text — for post-mortem)
- timestamps; **no soft deletes — append-only after creation**

Admin workflow for incident creation, triage, regulator notification, mass-affected-subject notification via the existing §18 notification system, and resolution. Most of this is manual; the system structures the audit trail.

### Tables summary

New tables introduced in this section:
- `client_closure_requests`
- `dormancy_settings` (per brand, with jurisdiction overrides via the §4 metadata)
- `data_subject_access_requests`
- `rectification_requests`
- `erasure_requests`
- `consent_purposes`
- `consent_records` (append-only)
- `data_breach_incidents`
- `retention_categories` (system-seeded, brand-overridable)

`clients` table gets new columns: `status` (enum), `processing_restricted` (bool), `last_activity_at` (denormalized for dormancy queries), `dormancy_warnings_json` (audit of warnings sent).

### Admin panel

A `Compliance & Lifecycle` cluster:
- **Closure requests** — queue with status filter, blockers visibility, actions to approve/cancel/finalize, link to the closure receipt PDF
- **Dormancy dashboard** — list of clients approaching dormancy, dormant clients, recently reactivated; bulk action to send custom outreach
- **Escheatment candidates** — when configured, list of dormant clients past escheatment threshold with required documentation
- **Data subject access requests** — queue, status, archive download for client delivery, deadline tracking
- **Erasure requests** — queue with regulatory-hold visibility, what was partial-erased vs pending, completion eligibility dates
- **Rectification requests** — queue with the proposed change, supporting document viewer, approve/reject actions
- **Consent overview** — per-client view of all consent purposes + current state + history; bulk view of clients who've withdrawn marketing
- **Breach incidents** — incident management workflow
- **Retention policy editor** — per-category retention durations with jurisdiction overrides
- **Reports** — closures by reason, dormancy rates, DSAR volume, consent withdrawal rates, retention enforcement audit

### Portal panel

A `Privacy & Account` section under the client portal settings:
- **Communication preferences** — links to the existing §18 preferences but framed as consent
- **Consent management** — per-purpose toggle with current state, version, and ability to view what each consent covers (the translatable `description` from `consent_purposes`)
- **Download my data** — DSAR initiation with status of any pending request
- **Request profile correction** — for fields requiring documentation
- **Request erasure** — with prominent regulatory-hold disclaimer
- **Close my account** — initiates the closure flow

### API surface

`/api/portal/privacy/*`:
- `POST /dsar` (request data export), `GET /dsar/{id}` (status), `GET /dsar/{id}/download` (signed URL)
- `POST /erasure` (request erasure), `GET /erasure/{id}` (status)
- `POST /rectification` (submit correction request), `GET /rectification/{id}` (status)
- `GET /consents` (current state), `PATCH /consents/{purpose_code}` (grant or withdraw)
- `POST /closure-requests` (initiate closure), `GET /closure-requests/{id}` (status), `DELETE /closure-requests/{id}` (cancel during cool-down)
- `POST /processing-restriction` (set/unset restriction)

`/api/admin/compliance/*`:
- Full CRUD on all the entities above, plus:
- `POST /clients/{id}/generate-dsar` (admin-initiated DSAR), `POST /clients/{id}/erasure` (admin-initiated erasure), `POST /clients/{id}/close` (admin-initiated closure)
- `POST /clients/{id}/suspend`, `POST /clients/{id}/unsuspend`, `POST /clients/{id}/reactivate-from-dormancy`
- `GET /breach-incidents`, full CRUD on incidents
- `POST /retention-policies/run-now` (manual enforcement trigger; usually scheduled)

### Analytics events

Added to the §17 taxonomy:
- `lifecycle.client_login_succeeded` (already implied; explicit here)
- `lifecycle.client_went_dormant`
- `lifecycle.client_reactivated`
- `lifecycle.client_closure_requested`
- `lifecycle.client_closure_cancelled`
- `lifecycle.client_closed`
- `lifecycle.client_suspended`
- `lifecycle.client_unsuspended`
- `lifecycle.client_erased_partial`, `lifecycle.client_erased_complete`
- `privacy.dsar_requested`, `privacy.dsar_delivered`
- `privacy.consent_granted`, `privacy.consent_withdrawn`
- `privacy.processing_restriction_changed`
- `payments.dormancy_fee_charged`
- `compliance.breach_incident_created`, `compliance.breach_subjects_notified`

### Notifications

Templates seeded:
- Dormancy warning (first), dormancy warning (final), dormant status notification
- Reactivation welcome-back (optional, opt-in marketing)
- Closure confirmation (with receipt PDF attached)
- Closure cancellation acknowledgment
- DSAR archive ready
- DSAR archive expiring (configurable, e.g., 2 days before expiry)
- Erasure partial complete (PII anonymized)
- Erasure final complete (regulatory holds elapsed)
- Rectification approved / rejected
- Consent re-confirmation prompt (when purpose version increments)
- Breach notification (templated per incident; bulk-sent via §18)

### Rule Engine attributes

New attributes registered with the §11 Rule Engine:
- `client.status` (`active` / `dormant` / `suspended` / `closed`)
- `client.is_active` (boolean — canonical activity check evaluated against `dormancy_settings.active_client_criteria_json`; the **primary** active-client signal used throughout the system)
- `client.is_dormant` (boolean shortcut for `status = 'dormant'`)
- `client.consecutive_inactive_days` (integer; the DormancyDetectionJob counter)
- `client.matched_active_criteria_codes_json` (array of which specific criteria matched on last evaluation — useful for "active because of open trades" vs "active because of recent login" rule branches)
- `client.has_open_trades` (bool; shorthand)
- `client.days_since_last_activity` (computed: `now() - last_activity_at`)
- `client.days_since_last_login`, `client.days_since_last_trade_closed`, `client.days_since_last_deposit_completed`, `client.days_since_last_withdrawal_completed` (per-signal age attributes, for criteria-aware rules)
- `client.has_consent(purpose_code)` (boolean)
- `client.processing_restricted` (boolean)
- `client.days_until_dormant` (negative when past threshold; computed from `dormancy_threshold_days - consecutive_inactive_days`)

These let admins write rules like "withdrawal approval rule excludes suspended clients", "marketing notification trigger requires `client.has_consent('marketing_communications') AND client.is_active`", or "bonus campaign eligible only when `client.is_active AND client.days_since_last_deposit_completed <= 14`" without bespoke logic.

### Integrations recap

- **§13 transactions** — `dormancy_fee` added to the transaction `type` enum; closure flow drives final withdrawals through the existing PSP path
- **§15 trading accounts** — closure calls `closeAccount` on each account's platform; the InternalWalletPlatform handles wallet closures the same way
- **§17 analytics** — `behavioral_analytics` consent gates non-essential event recording (the `RecordAnalyticsEvent` action checks consent and skips when withdrawn); `EraseClientAnalyticsJob` consumed by erasure flow
- **§18 notifications** — all closure/dormancy/privacy notifications use existing templating, channel preferences honored, transactional notifications (closure confirmation, DSAR ready) bypass marketing-opt-out as legitimate-interest service communications
- **§19 partners** — partner closure handles downline reassignment and IB wallet finalization
- **§20 bonuses** — closure mid-wagering forfeits per campaign withdrawal policy
- **§4 jurisdictions** — retention, dormancy thresholds, dormancy fees, escheatment all admin-configurable per jurisdiction via `metadata_json` overrides
- **§30 cross-cutting** — `EraseClientAction` already exists; this section adds the surrounding regulatory-hold-aware orchestration

### Out of scope (for v1, designed-for-later)

- **Automated escheatment** to multiple state/regulatory destinations — v1 is manual workflow per jurisdiction
- **Differential privacy** in analytics exports — DSAR archive includes raw events
- **Cross-brand identity unification** for data-subject requests — a person who's a client at multiple brands needs separate DSARs at each (regulatory-correct since brands are separate data controllers)
- **Right to data portability common formats** (Open Banking-style, MetaTrader history exports) — JSON archive only in v1
- **Automated subject notification on breach** — v1 surfaces the workflow and the bulk-send templates but the decision to notify is admin-driven per incident
- **Data residency / regional storage policies** — single-region storage in v1; multi-region for EU adequacy is a deployment concern designed-for-later
- **Anonymization for analytics export** beyond simple PII column nulling — pseudonymous k-anonymity / differential privacy are out of scope

---

## 22. Authentication & Two-Factor Authentication (2FA)

Strong authentication for both admins and clients (including partners). TOTP as the primary second factor, WebAuthn / passkeys designed-for-later, OTP delivered via the existing notification channels (§18) as fallback, one-time hashed recovery codes for break-glass, role- and brand-configurable enforcement policies, and **step-up authentication** for sensitive operations that re-prompts 2FA even when the user has an active session.

Applies uniformly to the admin panel (`User`), the client portal, and the partners panel (both backed by `Client`). The mechanism is identity-agnostic — the same factor types, enrollment flows, and step-up patterns work for every subject.

### Concept

Three layers, each independent:

1. **Initial authentication** — username + password (existing). Establishes who you claim to be.
2. **Second factor on login** — proves you're the same person who enrolled (TOTP / WebAuthn / OTP fallback / recovery code). Required per the enforcement policy applicable to the subject's role / status / brand.
3. **Step-up authentication** — for sensitive operations, demands a fresh 2FA verification regardless of session age. Operations declare themselves "step-up-required" in a registry; the requirement is enforced by middleware on routes and by Filament action guards.

The factors are **polymorphic over subject** (User vs Client) so admins and clients use the same enrollment machinery, the same verification endpoints, and the same audit table.

### Factors

#### TOTP (primary 2FA factor)

Standard RFC 6238 TOTP. Enrollment generates a secret, displays a QR code (using `bacon/bacon-qr-code` or equivalent), the user scans it into their authenticator app (Google Authenticator, 1Password, Authy, etc.), enters a code to verify, and the factor is enrolled. Implementation via `pragmarx/google2fa` or equivalent v5-Filament-compatible package.

- Secret encrypted at rest (Laravel encrypted casts; per-row encryption keys via the existing key rotation strategy)
- Default config: SHA-1, 6 digits, 30-second period — universal authenticator-app compatibility
- Time-window tolerance: ±1 period (handles clock skew within ~30 seconds either way; tighter than the typical default of ±2 to reduce replay surface)
- A TOTP secret is never shown again after enrollment — only the recovery codes give a path back if the device is lost

#### WebAuthn / passkeys (designed-for-later)

WebAuthn assertions provide phishing-resistant authentication and a smoother UX than TOTP (touch a YubiKey, use Touch ID, etc.). v1 ships the schema and interface but **not** the enrollment / verification UI — it's wired as a feature flag so brands can opt in once Filament v5 WebAuthn plugin support matures or a custom implementation is built.

Schema is in place from day one to avoid migrations later:
- `webauthn_credential_id` (FK-indexed for lookup on assertion)
- `webauthn_public_key`
- `webauthn_aaguid` (authenticator model identifier)
- `webauthn_sign_count` (replay-protection counter)
- `webauthn_transports_json` (`["usb", "nfc", "ble", "internal"]`)
- `webauthn_uv_capable` (whether the device supports user verification — biometric/PIN)

When implemented, WebAuthn becomes a primary factor option alongside TOTP. For step-up auth, brands can require user-verification-enabled assertions (UV-required) for the strongest operations — biometric-backed assertions on a hardware key.

Implementation note: use `laragear/webauthn` or successor with v5 Filament panel integration. Sub-flag the implementation behind a `feature_flags.webauthn_enabled` toggle so it can be turned on per-brand once the deployment is comfortable.

#### OTP delivered via notification channels (fallback)

When the primary factor is unavailable (lost device, TOTP app failure, WebAuthn key absent), the user picks a fallback channel from those they've previously enrolled / linked. The OTP is generated server-side, sent via the existing §18 notification system, and verified.

Supported channels (each must already be a verified contact for the subject):
- **Email** — sent to the verified email on file
- **SMS** — sent to the verified phone number
- **WhatsApp** — sent via the Twilio WhatsApp / Meta Cloud API path from §18; requires the client to be within the 24-hour WhatsApp customer-service window OR use a pre-approved WhatsApp template (the OTP template is a strong candidate for pre-approval since most clients won't have triggered the 24-hour window)
- **Telegram** — sent via the brand's Telegram bot to the client's linked `telegram_chat_id`

The OTP code itself is a 6–8 digit numeric (configurable per channel — 6 for SMS/WhatsApp/Telegram for ease of entry, 8 for email since it's keyboard-driven), generated cryptographically (`random_int`), expires in 5 minutes (configurable), max 5 verification attempts, then invalidated. Sent OTPs are stored as **hashes only** (bcrypt/argon2) — the plaintext exists only in the outgoing notification.

OTP templates live in `notification_templates` with codes `auth.otp_email`, `auth.otp_sms`, `auth.otp_whatsapp`, `auth.otp_telegram`. They bypass the user's marketing-opt-out (legitimate-interest service comms per §21 consent legal-basis), but respect channel-level outages (if WhatsApp delivery is down, fallback gracefully prompts a different channel).

OTPs are explicitly a **fallback**, not a primary factor. Why: SIM-swap attacks, mailbox compromise, and similar attacks can intercept OTP channels. TOTP / WebAuthn are stronger. The UX prompts in this order: primary factor first, "use a different method" link reveals fallback channels. Admins can disable OTP-by-channel entirely per brand for the highest-security postures.

#### One-time recovery codes

Generated as a batch of 10 codes when the subject first enrolls a 2FA factor (or regenerates them). Each code:
- 12-character alphanumeric (e.g. `K7F4-9TXM-LP2B` with separators for readability)
- Stored as `argon2id` hashes only — plaintext shown to the user once at generation and never again
- Single-use — `used_at` is set the first time a code verifies; further attempts with the same code fail
- Regeneration invalidates all prior unused codes in the batch and generates a fresh batch

When the user generates / regenerates, the system displays the codes once, prompts the user to print or store them safely, and requires an "I have saved these codes" confirmation before dismissing. Notification fires (`auth.recovery_codes_regenerated`) as a security alert through all the user's available channels so an attacker can't silently rotate them.

Recovery codes are the **last line of defense** — when used, they trigger:
- A security-alert notification through every available channel
- A 24-hour heightened-monitoring window on the account (every login during this window goes through extra checks; admin notification on any access from a new IP)
- A required re-enrollment of 2FA after consuming a recovery code (the user must enroll a fresh primary factor before the session can perform sensitive operations)

### Tables

`authentication_factors` — polymorphic over subject:
- `id`, `brand_id` (nullable for super-admin scope), `subject_type` (`user` / `client`), `subject_id`
- `kind` enum: `totp` / `webauthn` (interface only in v1)
- `status` enum: `pending_verification` (just enrolled, awaiting first successful verify) → `active` → `disabled`
- `label` (user-readable, e.g. "Authy on iPhone" for TOTP, "YubiKey 5C" for WebAuthn)
- TOTP fields: `totp_secret_encrypted`, `totp_algorithm`, `totp_digits`, `totp_period`
- WebAuthn fields: `webauthn_credential_id` (indexed), `webauthn_public_key`, `webauthn_aaguid`, `webauthn_sign_count`, `webauthn_transports_json`, `webauthn_uv_capable`
- `enrolled_at`, `last_used_at`, `disabled_at`, `disabled_reason`
- timestamps, soft deletes

`authentication_recovery_codes` — batch concept:
- `id`, `brand_id`, `subject_type`, `subject_id`, `batch_id` (groups a generation's 10 codes)
- `code_hashed` (argon2id)
- `used_at` (nullable; one-time)
- `generated_at`
- timestamps (no soft delete — used codes stay as audit; expired batches deleted by retention)

`authentication_otp_challenges` — transient, short retention:
- `id`, `brand_id`, `subject_type`, `subject_id`
- `channel` enum: `email` / `sms` / `whatsapp` / `telegram`
- `purpose` enum: `login` / `step_up` / `enrollment_verification` / `factor_reset`
- `purpose_target_type`, `purpose_target_id` (polymorphic — for `step_up`, points to the operation being authorized)
- `code_hashed` (argon2id), `delivery_destination_snapshot` (email/phone/chat_id at issuance)
- `sent_at`, `expires_at` (typically +5 minutes)
- `attempts`, `max_attempts` (default 5)
- `status` enum: `pending` → `verified` / `expired` / `exhausted` / `abandoned`
- `notification_id` (FK to the §18 delivery log row)
- timestamps; **no soft delete** — verified or expired challenges drop after retention (default 90 days for audit, then hard-deleted)

`step_up_tokens` — short-lived, operation-scoped:
- `id`, `brand_id`, `subject_type`, `subject_id`
- `token_hashed` (argon2id; plaintext only in the response back to client for the immediate operation)
- `operation_code` (matches the sensitive-operations registry)
- `operation_target_type`, `operation_target_id` (polymorphic — the specific record this token authorizes action on; nullable when the operation is global like "edit role assignments")
- `factor_used` (`totp` / `webauthn` / `otp_email` / `otp_sms` / etc.)
- `issued_at`, `expires_at` (default 5 minutes from issue), `used_at` (one-time consumption)
- `ip_address`, `user_agent` (audit)
- timestamps; **no soft delete** — same retention as OTP challenges

`two_factor_policies` — per brand, per subject classification:
- `id`, `brand_id`
- `subject_kind` enum: `user` / `client` / `partner`
- `subject_filter_json` (selector within the kind — e.g., `{"role": "super_admin"}` for admins; `{"is_approved": true}` for partners; `{"verification_level_min": "tier_2"}` for clients; empty `{}` matches all)
- `requirement` enum: `mandatory` / `optional` / `disabled`
- `grace_period_days` (for mandatory; how many days after subject creation / role grant before enforcement starts)
- `allowed_primary_factors_json` (e.g. `["totp", "webauthn"]`)
- `allowed_fallback_factors_json` (e.g. `["otp_email", "otp_sms"]` — admins might disable WhatsApp/Telegram OTP for compliance roles)
- `enforce_step_up_for_operations_json` (override of the system-default sensitive-operations registry — admins can add or remove operations from this policy's step-up requirement)
- `is_active`, timestamps, soft deletes

`sensitive_operations` — registry of operations requiring step-up; system-seeded defaults, brand-overridable:
- `id`, `brand_id` (nullable for system defaults)
- `operation_code` (e.g. `withdrawal_approval`, `partner_payout_approval`, `force_delete`, `gdpr_erasure`, `bonus_revocation`, `client_closure_admin`, `role_assignment_change`, `brand_settings_change`, `psp_credentials_change`, `kyc_provider_credentials_change`, `partner_application_approval`, `manual_bonus_grant_above_threshold`)
- `description` (admin-facing)
- `is_step_up_required` (bool; brands can toggle off in-brand if their compliance posture allows)
- `step_up_token_ttl_seconds` (default 300)
- `allowed_factors_json` (which factors satisfy step-up for this operation — strong operations may restrict to `["totp", "webauthn"]` only, disallowing OTP)
- `step_up_remember_minutes` (default 0 — re-prompt every time; configurable per operation for batch workflows; capped at 15 minutes for safety)
- timestamps

### Enforcement defaults

Seeded `two_factor_policies` at install:

| Subject | Filter | Requirement | Grace | Allowed primary | Allowed fallback |
|---|---|---|---|---|---|
| user | `{"role": "super_admin"}` | `mandatory` | 0 days | TOTP, WebAuthn | TOTP recovery codes only (no OTP) |
| user | `{"role": ["admin", "compliance", "finance", "manager"]}` | `mandatory` | 7 days | TOTP, WebAuthn | OTP email + recovery codes |
| user | `{"role": ["sales_agent", "retention_agent", "support"]}` | `optional` (brand-configurable to `mandatory`) | 14 days | TOTP, WebAuthn | OTP email + SMS |
| client | `{"is_approved_partner": true}` | `mandatory` | 7 days | TOTP, WebAuthn | OTP email + SMS + WhatsApp + Telegram |
| client | `{}` (all clients) | `optional` | n/a | TOTP, WebAuthn | OTP email + SMS + WhatsApp + Telegram |

Brand admins edit these in the `Two-Factor Policies` Filament page. Mandatory + grace-elapsed without enrollment → next login redirects to an enrollment wizard and blocks further access until completed. Optional → portal/admin shows a "set up 2FA" prompt on dashboard until dismissed (re-prompts every 30 days).

The "Mandatory for partners" rule cascades: when a client's Partner record transitions to `approved` (§19), the policy resolver re-evaluates and a 7-day enrollment grace begins. Notification fires informing the partner.

### Login flow

1. User submits username + password
2. If credentials valid, system resolves the applicable 2FA policy for the subject
3. If policy = `disabled` or factor enrollment is in grace period without enrolled factors: issue session token, log in
4. If policy = `mandatory` and grace expired without enrolled factors: redirect to enrollment wizard (block other access)
5. If factors exist: prompt for 2FA — primary factor by default with "use a different method" link revealing fallback options
6. On successful verification: issue session token marked `2fa_verified_at = now()`, log success event, redirect to intended page
7. On failure: increment attempt counter; after 5 attempts on a single login attempt, lock the session for 15 minutes and notify the subject via all enrolled channels (defense in depth — alerts on attacks even when they don't succeed)

Session table extensions:
- `two_factor_verified_at` (nullable)
- `factor_used_for_2fa` (nullable; mirrors the factor that satisfied the most recent verification)
- `last_step_up_at` (nullable; tracks when step-up was last performed for "remember step-up for N minutes" support)
- `device_label` (user-facing identifier for the active sessions list)
- `ip_address`, `user_agent`, `started_at`, `last_active_at`

### Step-up authentication

When a sensitive operation is invoked (via Filament action or API endpoint), the operation handler consults the `sensitive_operations` registry:

1. If `is_step_up_required = false`: proceed normally
2. If `is_step_up_required = true`:
   a. Check session for an active step-up token matching this `operation_code` + `operation_target` whose `expires_at > now()` and `used_at IS NULL` — if found AND `step_up_remember_minutes > 0` AND `last_step_up_at` is within the remember window: consume the token, proceed
   b. Otherwise: return HTTP 423 Locked (for APIs) or open a Filament step-up modal (for admin UI) with a step-up challenge URL/state
3. The user completes 2FA verification within the step-up flow:
   - Primary factor (TOTP / WebAuthn) presented first
   - "Use a different method" reveals fallback OTP channels (filtered by `sensitive_operations.allowed_factors_json` — strong operations exclude OTP)
4. On successful verification: server issues a step-up token (UUID, hashed in DB, plaintext returned to client), scoped to the operation + target, TTL per registry
5. Client retries the operation including the step-up token (either in `X-Step-Up-Token` header for APIs or transparently carried in the Filament modal continuation)
6. Server consumes the token (sets `used_at`, marks operation complete), records the step-up event

Step-up tokens are **scoped narrowly**. A token for "approve withdrawal #123" cannot authorize "approve withdrawal #124" — even if both operations have the same `operation_code`. The polymorphic `operation_target` lock ensures this. Global operations without a specific target (e.g., "edit role assignment for a user") scope to the actor + operation_code with target null.

#### Sensitive operations registry — system defaults

Seeded `sensitive_operations` rows (all `is_step_up_required = true`):

- `withdrawal_approval` — approving a withdrawal via §13 approval queue; target = the transaction
- `partner_payout_approval` — approving a partner batch payout via §19; target = the partner_payout record
- `client_closure_admin` — admin-initiated client closure (§21); target = the client (or closure_request)
- `gdpr_erasure` — invoking `EraseClientAction` (§30) / `EraseLeadAction`; target = the subject
- `force_delete` — force-deleting any model; target = the record
- `bonus_revocation` — manual bonus revocation (§20); target = the bonus_grant
- `manual_bonus_grant_above_threshold` — manual bonus grant when amount exceeds `bonus_grant_step_up_threshold` brand setting
- `role_assignment_change` — adding/removing roles on a user; target = the user
- `permission_change` — direct permission grants outside role assignment; target = the user
- `brand_settings_change` — editing brand-level config (PSP credentials, notification channel credentials, etc.); target = the brand
- `psp_credentials_change` — modifying PSP API keys / secrets in `psp_configurations`; target = the psp_configuration
- `kyc_provider_credentials_change` — modifying KYC provider credentials; target = the kyc_configuration
- `partner_application_approval` — approving a partner application via §19; target = the partner
- `commission_plan_change` — editing a `commission_plan` after partners are assigned to it; target = the commission_plan
- `client_processing_restriction_remove` — lifting a processing restriction set under §21 GDPR Article 18; target = the client
- `client_merge` — merging two clients flagged as duplicates per §23; target = the duplicate_candidate (or the surviving primary client)
- `client_merge_reverse` — reversing a prior client merge per §23; target = the client_merges record
- `marketing_campaign_activate` — activating a marketing campaign per §25 (mass-send guardrail; also applies to resuming after pause); target = the marketing_campaign
- `marketing_campaign_edit_while_running` — editing a campaign's sequence/audience/conversion goal while it's in `running` status; target = the marketing_campaign
- `str_submission` — submitting a Suspicious Transaction Report per §24; target = the regulatory_report
- `compliance_case_close_with_str` — closing a compliance case with STR-filed outcome per §24; target = the compliance_case
- `compliance_risk_manual_adjustment` — manual risk-score adjustment per §24; target = the client
- `tipping_off_restriction_lift` — lifting a tipping-off restriction per §24 (compliance_manager+ only); target = the compliance_case
- `manual_screening_attestation` — officer attests to having performed sanctions/PEP/adverse-media screening via external tools when CRM has no provider configured; target = the client (creates a manual `screening_records` entry)
- `screening_match_clear_high_confidence` — clearing a screening match as false positive when its confidence is above a high threshold (>= 85); routine low-confidence clears do not require step-up to avoid review-queue friction; target = the screening_match
- `feature_flag_change_in_production` — toggling a feature flag's state in the production environment per §28; kill-switch toggles included; target = the feature_flag
- `data_correction_job_execute` — executing a data-correction job that mutates records to fix incident-caused bad data per §28; target = the data_correction_job (or null for ad-hoc one-off corrections, which must carry a justification text)
- `workflow_activate` — activating or resuming a workflow per §29 (mass-effect guardrail when subjects in audience are many); target = the workflow_definition
- `workflow_edit_while_running` — editing a workflow definition while it has active in-flight executions per §29 (live-versioned executions adopt changes immediately); target = the workflow_definition
- `workflow_version_strategy_change` — flipping a workflow's version_strategy between live and pinned per §29; target = the workflow_definition
- `workflow_execution_manual_intervention` — admin force-skip / force-restart / force-advance an in-flight execution outside the normal step flow per §29; target = the workflow_execution
- `workflow_allowed_internal_actions_change` — modifying per-brand allowlist of internal Action classes invokable by `call_internal_action` steps per §29; target = the brand
- `brand_theme_publish_custom_css` — publishing custom CSS to a brand's theme per §4 (mass visual change affecting all client-facing pages); target = the brand_theme
- `brand_theme_revert_to_prior_version` — reverting a brand's theme to a prior version per §4; target = the brand_theme_version being restored

Brands can add custom operations or disable specific ones (with admin attestation) via the `sensitive_operations` Filament resource.

### Recovery & lost factor

#### Self-service paths

1. **User has factor but locked out of one device** — they switch device and use TOTP from another device (TOTP secrets are shared across the user's authenticators if they synced), or use a recovery code, or use an OTP fallback channel.
2. **User lost primary device** — recovery code consumption gates them through one login + forced 2FA re-enrollment.
3. **User lost everything (primary device + recovery codes)** — they're locked out and need admin-assisted recovery.

#### Admin-assisted reset

`authentication_factor_reset_requests` table (transient workflow):
- `id`, `brand_id`, `subject_type`, `subject_id`
- `requested_at`, `requested_by_type` (`subject_self` via contact-support flow / `admin_unilateral`), `requested_by_id`
- `reason_text` (required)
- `verification_steps_completed_json` (admin records what verification they performed — ID re-check, video call, security questions, etc.)
- `status` enum: `requested` → `pending_verification` → `approved` / `rejected` → `completed`
- `approved_by_user_id`, `approved_at`, `rejected_reason`
- timestamps, soft deletes

The admin approval action is itself a **step-up-required sensitive operation** (`operation_code = factor_reset_approval`). After approval, the system:
1. Disables all the subject's existing factors (status → `disabled`, audit logged)
2. Invalidates all unused recovery codes
3. Sends a security alert via every available channel
4. Allows the subject to log in next time with password only, and immediately walks them through fresh enrollment

This deliberately bottlenecks recovery on admin attestation to mitigate social-engineering attacks. Compliance roles (`compliance`, `super_admin`) have factor-reset approval permission by default; other roles do not.

### Rate limiting & anti-abuse

Layered limits:
- **Password attempts**: 5 per 15 minutes per (username, IP), then lock
- **2FA verification attempts**: 5 per login session, then session locked for 15 min and security alert sent
- **OTP code generation**: 10 per hour per subject (across all channels combined), 3 per minute per channel
- **Step-up token generation**: 5 per minute per subject + operation, 30 per hour per subject overall
- **Recovery code attempts**: 10 per subject per day (then admin-assisted reset required)

On limit breach: temporary account lock for the relevant scope (session, factor type, or whole account), security-alert notification, audit log entry. Persistent breach patterns surface to admins via a `Security Alerts` dashboard widget.

### API surface

`/api/auth/*` (no Sanctum required for unauthenticated portions):
- `POST /login` — username + password; returns either a session token (if 2FA disabled/grace) or a 2FA challenge id
- `POST /2fa/verify` — submits TOTP code or recovery code; consumes the challenge
- `POST /2fa/otp/request` — requests an OTP via a chosen channel; subject must be in an active 2FA challenge
- `POST /2fa/otp/verify` — submits the OTP code
- `POST /2fa/webauthn/options` — generates assertion options (designed-for-later)
- `POST /2fa/webauthn/verify` — verifies assertion (designed-for-later)
- `POST /step-up/request` — initiates step-up for a specific operation; returns a challenge id
- `POST /step-up/verify` — submits factor; returns step-up token
- `POST /logout` — terminates session
- `GET /sessions` — lists active sessions for the authenticated subject
- `DELETE /sessions/{id}` — terminates a specific session (logout from device)

`/api/{admin,portal,partner}/profile/2fa/*` — authenticated subject's own management:
- `GET /factors` — list enrolled factors
- `POST /factors/totp/enroll` — generate secret + QR; returns enrollment id
- `POST /factors/totp/verify-enrollment` — confirm enrollment with first code
- `POST /factors/webauthn/enroll-options` (designed-for-later)
- `POST /factors/webauthn/enroll-verify` (designed-for-later)
- `DELETE /factors/{id}` — remove a factor (requires step-up)
- `POST /recovery-codes/generate` — generate a fresh batch (invalidates prior; requires step-up)
- `GET /recovery-codes` — only returns count and last generation timestamp, never the codes themselves after creation

`/api/admin/auth/*`:
- `GET /policies` — list/CRUD on `two_factor_policies`
- `GET /sensitive-operations` — list/CRUD on `sensitive_operations`
- `POST /factor-reset-requests/{id}/approve` — admin-assisted recovery (step-up-required)
- `GET /audit/2fa-events` — security audit log filtered to auth events

### Admin panel features

A `Security` cluster:
- **Two-Factor Policies** — CRUD for `two_factor_policies` with the matrix visualization (subject kind × filter × requirement)
- **Sensitive Operations** — CRUD for `sensitive_operations` with quick toggles, allowed-factor selection, TTL controls
- **Factor Reset Requests** — queue with verification-step capture, approve/reject (step-up required)
- **Security Alerts dashboard** — failed login spikes, locked accounts, rate-limit breaches, recovery-code consumption events, factor-reset patterns
- **Active Sessions** (per user) — admin can view and force-terminate sessions for any user/client
- **Audit log** filtered to auth events — every 2FA enrollment, verification, step-up, factor removal, recovery code use, reset request

### Portal & partner panel features

Both panels share a `Security` section under profile:
- **Two-Factor Authentication** — enrollment wizard, list of active factors with last-used timestamps and "remove" actions (each removal triggers step-up + security notification), label edit
- **Recovery Codes** — show count of unused codes, regenerate action with prominent "this invalidates your previous codes" warning, one-time display of new codes with copy-to-clipboard + print
- **Fallback Channels** — show which channels are available (verified email, phone, WhatsApp link status, Telegram link status); selecting which channels are allowed as fallback for the subject's own 2FA verifications
- **Active Sessions** — list devices currently logged in with last-active times, IP/location, "log out this device" actions
- **Security Activity Log** — chronological view of the subject's own security events for transparency

### Notifications

New templates seeded under category `security` (always-on; can't be opted out per §21 — legitimate-interest service comms):

- `auth.factor_enrolled` — "A new authenticator was added to your account"
- `auth.factor_removed` — "An authenticator was removed from your account" (alarming wording — this is a hijack signal if not initiated by the user)
- `auth.recovery_codes_regenerated` — "Your recovery codes were regenerated; old codes no longer work"
- `auth.recovery_code_used` — "A recovery code was used to access your account; please verify it was you"
- `auth.otp_email` / `auth.otp_sms` / `auth.otp_whatsapp` / `auth.otp_telegram` — the OTP delivery itself
- `auth.login_from_new_device` — successful login from an unrecognized device
- `auth.login_failed_attempts_threshold` — repeated failed attempts on the account
- `auth.session_locked_2fa_threshold` — 2FA attempts exhausted
- `auth.factor_reset_approved` — admin-assisted reset completed
- `auth.step_up_used_for_sensitive_operation` (optional, opt-in per brand for high-paranoia mode) — informs the subject every time step-up is performed
- `auth.2fa_enrollment_grace_warning` — sent before mandatory enforcement kicks in

### Analytics events

Added to the §17 taxonomy under `auth.*` and `security.*`:

- `auth.login_succeeded`, `auth.login_failed`, `auth.logout`
- `auth.2fa_required`, `auth.2fa_verified`, `auth.2fa_failed`, `auth.2fa_method_changed` (switched to fallback during a challenge)
- `auth.factor_enrolled`, `auth.factor_removed`, `auth.factor_disabled`
- `auth.recovery_code_generated_batch`, `auth.recovery_code_used`
- `auth.step_up_required`, `auth.step_up_completed`, `auth.step_up_failed`
- `security.session_locked`, `security.account_locked`, `security.rate_limit_breach`
- `security.factor_reset_requested`, `security.factor_reset_approved`

### Rule Engine attributes

Registered with §11 so any rule can reference auth state:

- `subject.has_2fa_enrolled` (boolean — true if any factor in `active` state exists for the subject)
- `subject.2fa_factor_kinds` (array — `["totp", "webauthn"]`)
- `subject.last_2fa_verified_at`, `subject.days_since_2fa_verified`
- `subject.has_recovery_codes_remaining`, `subject.recovery_codes_remaining_count`
- `subject.2fa_grace_remaining_days`
- `session.step_up_active_for(operation_code, target_id)` — useful for visibility rules on UI elements that auto-hide step-up-required actions when no step-up is active

### Integrations recap

- **§13 PSP / approval engine** — withdrawal approval, partner-payout approval, internal-transfer-with-override all require step-up; the approval-queue Filament page enforces this via Filament action guards
- **§15 trading accounts** — closing an account on the platform side requires step-up when admin-initiated
- **§18 notifications** — OTP delivery goes through the channel abstraction; security templates are seeded; channel preferences honored except where service legitimate-interest applies
- **§19 partners** — partner application approval is step-up-required; partner batch payouts require step-up; partners get `mandatory` 2FA policy by default
- **§20 bonuses** — manual bonus grants above threshold and bonus revocations are step-up-required
- **§21 closure & GDPR** — closure admin actions, erasure invocations, processing-restriction removal are all step-up-required
- **§30 cross-cutting** — force-delete is step-up-required; the audit log captures every auth event; sessions are extended for 2FA tracking
- **§17 analytics** — auth events emitted; behavioral-analytics consent gates non-essential auth event recording (the operational ones — login_succeeded, 2fa_required — are recorded regardless as security-essential)

### Out of scope (for v1, designed-for-later)

- **WebAuthn / passkeys** — schema in place, feature-flag gated, full enrollment + verification UI deferred until Filament v5 plugin ecosystem matures or custom implementation prioritized
- **Magic links** for passwordless login — out of scope; password remains the first factor
- **Risk-based authentication** (adaptive 2FA that prompts only on suspicious context — new device, unusual location, unusual time) — explicit per-policy enforcement only in v1; risk scoring deferred
- **SSO / SAML / OIDC** for admin users connecting external identity providers — out of scope; future enterprise feature
- **Hardware-key-only enforcement** (FIDO2 attestation-based policies requiring specific authenticator AAGUIDs) — schema supports it but the policy enforcement is deferred
- **Cross-device push approval** ("Approve this login on your phone") — out of scope; could be added later via WebAuthn cross-device flows or a custom mobile app push integration
- **Recovery via custodian** (designate another user who can attest to recover) — out of scope
- **Anonymous brute-force defense** beyond rate limiting — no CAPTCHA in v1 (UX cost); defer to per-route rate limits and IP blocking via existing infrastructure

---

## 23. Duplicate Account Detection

Detect when the same real-world person has registered multiple times as a client — whether deliberately (bonus abuse, sanctions evasion) or accidentally (forgot password, registered again with a different email). The mechanism is **rules-based and scored**: admins configure which field combinations indicate possible duplication, each rule contributes a score on match, aggregated scores produce a suspicion level, and admins review flagged candidates with merge / keep-both / dismiss actions.

**Scope is deliberately limited to clients only.** Not admin users (negligible volume; HR/IT handles user account hygiene out of band). Not cross-brand (brands are separate legal entities; cross-brand duplicate detection raises data-protection concerns and is out of scope per §21 cross-brand identity unification). Detection runs **within a single brand's client population**.

Partners (§19) are detected through their underlying client record — a partner record is 1:1 with a client, so client-level duplicate detection naturally surfaces partner duplicates.

### Concept

Three building blocks:

1. **Detection rules** — admin-defined field combinations with per-field matching strategies (exact / case-insensitive / normalized email / normalized phone / soundex / levenshtein). Each rule has a `score_contribution`.
2. **Scoring engine** — when a client is created or relevant fields change, the engine evaluates all active rules against the existing client population. Matching rules contribute their scores. The aggregate score determines the action.
3. **Candidate queue + merge workflow** — flagged pairs land in an admin review queue with side-by-side comparison, score breakdown, and decision actions. Merges are heavyweight, step-up-authenticated operations that reassign related records to the surviving client.

The system **never auto-merges** in v1. Every merge is a deliberate, audited admin action.

### Detection rules

`duplicate_detection_rules` table (per brand):

- `id`, `brand_id`, `name` (admin-readable, e.g. "Same name + DOB"), `description`
- `field_match_strategy_json` — array of `{field, strategy, strategy_params}` objects. Example:
  ```json
  [
    {"field": "first_name", "strategy": "case_insensitive_trim"},
    {"field": "last_name", "strategy": "case_insensitive_trim"},
    {"field": "date_of_birth", "strategy": "date_exact"}
  ]
  ```
  The rule fires when **all** fields in the array match between two clients per their declared strategies.
- `score_contribution` (integer, typically 10–100; higher = stronger duplicate signal)
- `priority` (integer; ordering when multiple rules match)
- `is_active` (bool)
- `notes_for_admins` (free text)
- timestamps, soft deletes

#### Field matching strategies

System-supported strategies (admins pick from these in the rule editor):

- `exact` — byte-for-byte string equality
- `case_insensitive_trim` — lowercase + strip leading/trailing whitespace before comparison (default for name fields)
- `normalized_email` — lowercase + for gmail/googlemail addresses strip dots in local part and strip everything from `+` to `@` (handles common alias patterns); for other domains just lowercase
- `normalized_phone` — convert to E.164 format using `propaganistas/laravel-phone` or equivalent; compare normalized form
- `soundex` — Soundex phonetic hash equality (matches "Smith" / "Smyth" / "Smithe"); useful for name fields where typos and transliteration variants are common
- `metaphone` — Double Metaphone phonetic hash (better than Soundex for non-English names); same use case
- `levenshtein_max_2` — Levenshtein distance ≤ 2 (typo tolerance); slower so use sparingly
- `date_exact` — date equality (for DOB)
- `date_within_days` — date equality within N days tolerance (rare; for poorly captured DOBs)
- `address_normalized` — strip punctuation, lowercase, expand common abbreviations (St → Street, Rd → Road); for addresses. Reads from the inline address columns on the client model per §6 (`address_line_1` after normalization + `postal_code` + `country_code` form the matching key).

New strategies can be added via a `DuplicateMatchStrategy` provider so brands or future versions can introduce custom strategies (e.g., document-ID-based, payment-instrument-fingerprint) without engine changes.

#### Seeded default rules

At install per brand, seed these rules (admins can disable or modify):

| Name | Fields | Strategies | Score |
|---|---|---|---|
| Same email (normalized) | email | normalized_email | 95 |
| Same phone (normalized) | phone | normalized_phone | 80 |
| Same name + DOB | first_name, last_name, date_of_birth | case_insensitive_trim, case_insensitive_trim, date_exact | 75 |
| Phonetic name + DOB | first_name, last_name, date_of_birth | metaphone, metaphone, date_exact | 50 |
| Same name + address | first_name, last_name, address_line_1, postal_code | case_insensitive_trim, case_insensitive_trim, address_normalized, exact | 55 |
| Same name + country + DOB month | first_name, last_name, country, dob_month_day | case_insensitive_trim, case_insensitive_trim, exact, exact | 35 |

These defaults reflect typical broker fraud-prevention practice. Brands tighten or loosen per their risk appetite and jurisdictional norms.

### Score thresholds

`duplicate_score_thresholds` table (one row per brand):

- `id`, `brand_id`
- `informational_threshold` (default 30; below = no action, but visible to compliance for trend analysis)
- `review_threshold` (default 60; create a `duplicate_candidate` record + admin notification)
- `block_threshold` (default 85; in addition to review, set a `processing_restriction` blocking bonus claims, partner approval, and high-tier verification until cleared)
- timestamps

Aggregate score is the **sum** of all matching rules' contributions, capped at 100. A new client matching two rules (score 80 + 50) would land at the cap of 100, deeply suspicious.

The cap-at-100 design means thresholds remain readable as percentage-like values rather than open-ended numbers. Admins reason in `score >= 60` terms without worrying about score inflation from many low-weight rules firing simultaneously.

### Performance — precomputed match keys

Naive detection (scan every existing client for each new client) is O(n²) and impractical at any scale. Solution: precompute **match keys** per (client, rule) and index them.

`client_duplicate_index` table:

- `id`, `brand_id`, `client_id`, `rule_id`
- `match_key` (string — hash of the normalized field values per the rule's strategy_json; e.g. `sha256("john|smith|1985-03-12")`)
- `built_at` (when this index entry was computed)
- timestamps
- index on (`brand_id`, `rule_id`, `match_key`) for O(log n) lookup
- index on (`client_id`) for cleanup when clients are merged/erased

On client create or relevant field update, a `RebuildClientDuplicateIndexJob` runs for that client: for each active rule, compute the rule's match key from the client's current field values and upsert into the index. The `RuleDefinitionChanged` event invalidates and rebuilds the index for all clients under the changed rule.

Detection then becomes: for the newly indexed client, look up other clients in the same brand with the same `match_key` per the same `rule_id`. Hits are candidate duplicates; aggregate scores across all rules that produced collisions.

This shifts the cost from detection-time scan to indexing-time hash, which is paid once per client per relevant change.

### Detection triggers

The detection engine runs in four contexts:

1. **On client creation** — synchronous in the registration pipeline (after the client row is persisted). If the score meets or exceeds the `block_threshold`, the registration completes but the client is immediately flagged with `processing_restricted = true` (the §21 GDPR Article 18 restriction mechanism, reused here) until admin reviews. Below `block_threshold` but above `review_threshold`, a candidate record is created and admin is notified asynchronously; registration completes normally.
2. **On relevant field update** — an Eloquent observer on `Client` watches mutations to detection-eligible fields (any field referenced in any active rule's `field_match_strategy_json`). Updates trigger `RebuildClientDuplicateIndexJob` followed by `DetectDuplicatesForClientJob`.
3. **Scheduled batch backfill** — a nightly `BackfillDuplicateDetectionJob` re-runs detection for clients indexed in the last 24 hours (catches missed events, handles cases where rules changed and the index was rebuilt but detection didn't auto-fire). Idempotent (uses upsert on candidate records by `(primary_client_id, duplicate_client_id, rule_set_hash)`).
4. **Manual admin trigger** — a "Find duplicates for this client" action on the client resource; useful when investigating reported abuse or running a one-off after rule changes.

### Duplicate candidates

`duplicate_candidates` table — pairs of suspected duplicate clients:

- `id`, `brand_id`
- `primary_client_id` (the older client by `created_at`; arbitrary tie-break by `id` if same timestamp)
- `duplicate_client_id` (the newer / candidate client)
- `aggregate_score` (capped at 100)
- `matched_rules_json` — snapshot of which rules fired and their contributions: `[{"rule_id": 5, "rule_name": "Same email", "score": 95}, ...]`. Snapshot rather than join — rules can change after detection; we want to preserve the score derivation at detection time.
- `matched_fields_snapshot_json` — the actual field values that matched at detection time on both sides, snapshotted (lowercased copies; PII handled per the same encryption-at-rest policy as the source columns). Useful for review even if either client's fields change after detection.
- `status` enum: `detected` → `under_review` → `merged` / `dismissed_not_duplicate` / `dismissed_intentional` (`dismissed_intentional` = admin verified they're actually different people who happen to match, e.g., twins with same DOB and similar names)
- `detected_at`, `reviewed_at`, `reviewed_by_user_id`, `decision_reason_text`
- `decision_metadata_json` (any structured decision context — e.g., for merges, the `client_merge_id`; for dismissals, the reason)
- timestamps, soft deletes
- unique key on (`brand_id`, `primary_client_id`, `duplicate_client_id`) to prevent duplicate candidates for the same pair

Each pair is recorded once. If detection re-runs and produces the same pair, the existing record's `aggregate_score` and `matched_rules_json` are updated (the score can change as rules are added/removed); the `status` is **not** reset — already-dismissed pairs stay dismissed unless an admin explicitly re-opens them via an action.

### Admin review actions

For each `duplicate_candidate`, an admin can take one of these actions:

#### Merge

Resolves the candidate as a true duplicate. The admin chooses which client survives (the "primary"), the other is merged into it. **Step-up authentication required** — `client_merge` is added to the `sensitive_operations` registry from §22.

Merge consequences:
- All related records reassign to the primary: `transactions`, `internal_transfers`, `trades`, `trading_accounts`, `documents`, `activities`, `notifications` log, `bonus_grants`, `commission_records`, `partner_clicks`, `consent_records`, `analytics_events`, the source `leads` row that converted into the merged client (since a converted lead retains its conversion linkage to the client) (the `subject_id`s and `client_id`s rewrite to the primary; analytics PII fields nulled per the §17 retention policy)
- `partner` records: if both clients have Partner records, the merge **blocks** until the admin manually resolves which Partner record survives (the other Partner must be deactivated first via the standard §19 partner closure flow)
- `client_closure_requests`: any in-progress closure on the merged client must be cancelled or completed before merge
- `authentication_factors` and `authentication_recovery_codes`: the merged client's factors are disabled; the primary keeps its own factors. Security notification fires through every available channel on both client identities.
- The merged client's row gets `status = 'closed'`, `merged_into_client_id` set, and is soft-deleted. The row remains for FK integrity and audit; their login is blocked.
- Custom field values from the merged client are not copied automatically (admins reconcile manually if desired — the side-by-side comparison view supports per-field copy actions during the merge wizard)

`client_merges` audit table:
- `id`, `brand_id`
- `primary_client_id`, `merged_client_id`
- `merged_by_user_id`, `merged_at`
- `duplicate_candidate_id` (FK)
- `step_up_token_id` (FK to the consumed step-up token; mandatory)
- `pre_merge_snapshot_json` — full snapshot of both clients' core fields, related-records counts, and balances at merge time (for forensic review if the merge is later disputed)
- `merge_strategy_used_json` — admin's choices during the merge wizard (which side's values won per field, etc.)
- `reversal_eligible_until` (default merge_at + 30 days; after which reversal requires extra admin attestation)
- `is_reversed`, `reversed_at`, `reversed_by_user_id`, `reversal_reason`
- timestamps; **no soft delete** — merges are append-only audit; reversal creates a new merge-reversal record rather than deleting the original

**Merge reversal** is a separate `client_merges.reverse` admin action that:
1. Restores the merged client row (un-soft-deletes, clears `merged_into_client_id`, restores `status` from snapshot)
2. Reassigns the related records back per the pre-merge-snapshot (uses the snapshot's record IDs; if any of those records have been further modified or merged into others post-merge, reversal is **blocked** with an admin-readable explanation)
3. Marks the original merge record as `is_reversed = true`
4. Step-up authenticated; creates an audit-log entry

#### Keep both (dismiss as not duplicate)

The admin verifies that the two clients are actually different real-world people. Sets `status = dismissed_not_duplicate`, requires a reason, no further action on the records themselves.

`dismissed_intentional` is a variant for "yes they match but it's expected" — e.g., a brand operating a family-account model where multiple clients share an address legitimately. This variant prevents re-flagging the same pair on subsequent index rebuilds.

#### Defer

The admin needs more information before deciding. Sets `status = under_review` with `decision_notes` capturing what's pending. No record changes. The pair stays in the queue.

### Interaction with auto-verification (§12)

The duplicate suspicion score affects KYC auto-verification through new Rule Engine attributes:

- `client.duplicate_suspicion_score` (0–100, the aggregate score from the most recent detection for this client; 0 if no candidates exist)
- `client.has_pending_duplicate_review` (boolean — true if any `duplicate_candidate` with this client involved has `status in ('detected', 'under_review')`)
- `client.has_been_in_merged_pair` (boolean — true if this client is the surviving primary of a past merge; useful for "this client was already confirmed unique against a duplicate" routing)

KYC verification rules (§12) can reference these in their auto-promotion conditions. Typical configurations admins might set:

- "Auto-promote to Tier 2 **only if** `client.duplicate_suspicion_score < 30` AND `client.has_pending_duplicate_review = false`" — duplicate suspicion blocks the automated path; the client lands in manual review queue
- "Require enhanced due diligence documents **if** `client.duplicate_suspicion_score >= 60`" — additional KYC documents requested to disambiguate
- "Block bonus eligibility **if** `client.duplicate_suspicion_score >= block_threshold`" — applied as a §20 bonus campaign eligibility rule

None of these are hardcoded — they're admin-configurable rules using the existing §11 Rule Engine. The duplicate detection layer just contributes new attributes for those rules to reference.

The `processing_restricted` flag from §21 (GDPR Article 18) is reused for the high-score blocking case. When duplicate suspicion crosses `block_threshold`, the engine sets `processing_restricted = true` with `restriction_reason_code = duplicate_suspicion`. The existing §21 mechanism then suppresses non-essential processing until admin clears the candidate; the §22 `client_processing_restriction_remove` sensitive operation governs lifting it.

### Admin panel

A `Compliance` cluster expansion (alongside the GDPR/closure entries from §21):

- **Duplicate Detection Rules** — full CRUD with a field-strategy builder (multi-select fields from the client schema + strategy picker per field), priority ordering, score contribution, enable/disable toggle; "Test rule against existing clients" preview action showing how many candidates the rule would generate without committing
- **Suspected Duplicates queue** — filterable list (status / score range / age / matched-rule), each row a candidate; "Review" action opens a side-by-side comparison view
- **Side-by-side comparison view** — two-column layout showing both clients' relevant fields with matching values highlighted, full activity/transaction/document history accessible, score breakdown showing which rules fired and what they contributed, action buttons: **Merge** (opens merge wizard), **Keep Both (Not Duplicate)** (modal with reason capture), **Keep Both (Intentional)** (variant for known-OK pairs), **Defer** (notes capture, status remains under-review)
- **Merge wizard** — step-by-step: (1) confirm which client survives, (2) per-field reconciliation choices for any conflicting custom field values, (3) blockers check (partner records, in-progress closures, etc.) with clear "this must be resolved first" messages, (4) step-up authentication, (5) execute + show audit summary
- **Merge audit log** — historical view of past merges with snapshots, reversal actions available where eligible
- **Score thresholds** — per-brand `duplicate_score_thresholds` editor with side-by-side preview of how many existing candidates fall into each band
- **Reports** — detection rate over time, false-positive rate (dismissals / total), most-triggering rules, merges per period, average time-to-decision; useful for tuning the rules

### API surface

`/api/admin/duplicates/*`:
- `GET /rules`, full CRUD on `duplicate_detection_rules`, `POST /rules/{id}/preview` (run-as-test against current clients without persisting)
- `GET /candidates`, with status/score filters
- `GET /candidates/{id}` (full detail including both clients' field snapshots)
- `POST /candidates/{id}/merge` (step-up required; body includes primary choice + per-field reconciliation)
- `POST /candidates/{id}/dismiss` (body: `reason_code = not_duplicate | intentional`, `notes`)
- `POST /candidates/{id}/defer` (body: `notes`)
- `POST /clients/{id}/detect-now` (manual trigger; returns updated candidate set for the client)
- `GET /merges`, `GET /merges/{id}` (audit history)
- `POST /merges/{id}/reverse` (step-up required; subject to `reversal_eligible_until` window)
- `GET /thresholds`, `PUT /thresholds` (edit `duplicate_score_thresholds`)
- `GET /reports/*` (detection rate, dismissal rate, etc.)

No portal-side API — duplicate detection is internal-only. Clients don't see this layer.

### Notifications

Templates seeded under category `compliance`:

- `duplicates.candidate_detected_high_score` — admin notification when a new candidate exceeds `review_threshold`
- `duplicates.candidate_detected_block_score` — higher-priority admin notification when `block_threshold` exceeded (this is the case where processing restriction was also applied)
- `duplicates.candidate_under_review_aging` — notification when a candidate has been `under_review` past a brand-configurable SLA (default 7 days)
- `duplicates.merge_completed` — admin notification + audit recipient list
- `duplicates.merge_reversed` — notification + audit log
- `duplicates.processing_restriction_applied` — internal notification when block_threshold auto-restricts a client

The client-side notifications around the auto-applied processing restriction reuse the §21 restriction notifications — the client sees "your account is under review; please contact support" without exposing the duplicate-detection mechanism specifically.

### Analytics events

Added to the §17 taxonomy under `compliance.duplicates.*`:

- `compliance.duplicates.candidate_detected` (with score, matched_rules count, trigger context)
- `compliance.duplicates.candidate_reviewed` (with decision and time-to-decision)
- `compliance.duplicates.merge_executed` (with primary_client_id, merged_client_id, score at merge)
- `compliance.duplicates.merge_reversed`
- `compliance.duplicates.rule_changed` (rule definitions changed; useful for tracking when score baselines shift)
- `compliance.duplicates.threshold_changed`
- `compliance.duplicates.processing_restriction_applied` (auto-applied via duplicate detection)

### Rule Engine attributes

Registered with §11:

- `client.duplicate_suspicion_score` — current aggregate score
- `client.has_pending_duplicate_review` — boolean
- `client.has_been_in_merged_pair` — boolean (true if this client is the surviving primary of any past merge)
- `client.duplicate_candidates_count` — count of active (`detected` or `under_review`) candidates involving this client
- `client.was_merged_from` — array of historical merged_client_ids whose data is now consolidated here (useful for "this client has X previous identities" rules — careful, this could be sensitive)

### Integrations recap

- **§11 Rule Engine** — new client attributes registered
- **§12 KYC / Auto-verification** — verification rules can gate on `client.duplicate_suspicion_score` and `client.has_pending_duplicate_review` (admin-configured, not hardcoded)
- **§17 Analytics** — duplicate events flow into the stream; analytics events on merged clients are re-attributed to the primary
- **§18 Notifications** — compliance category templates for detection, aging review, merge actions
- **§19 Partners** — partner application approval rules can reference duplicate score (configured at the brand's discretion); merge blocks when both sides have Partner records
- **§20 Bonuses** — campaign eligibility rules can reference `client.duplicate_suspicion_score >= X` to suppress bonuses for suspect clients
- **§21 GDPR / Processing Restriction** — `processing_restricted` flag reused for the auto-block case; lifting the restriction is the sensitive op `client_processing_restriction_remove`
- **§22 2FA / Sensitive Operations** — `client_merge` added to the seeded `sensitive_operations` registry; merges require step-up auth; merge reversals also require step-up
- **§30 Cross-Cutting** — `client_merges` is append-only audit (added to the audit/event-store exception list)

### Out of scope (for v1, designed-for-later)

- **Cross-brand duplicate detection** — brands are separate legal entities; cross-brand identity stitching raises data-protection concerns. Each brand detects within its own client population only.
- **Device-fingerprint-based detection** — IP, browser fingerprint, canvas fingerprint signals are not part of v1 rules. The strategy provider supports adding them later as a new `DuplicateMatchStrategy`.
- **Payment-instrument-fingerprint detection** — card-hash matching, bank-account matching for duplicate detection would be powerful but require PSP/bank-side data we don't yet capture systematically. Designed-for-later via the same strategy provider.
- **Auto-merge** — every merge is admin-driven in v1 regardless of score. Auto-merge introduces irreversible-state risks that don't outweigh the manual-review cost at typical broker scale.
- **ML-based duplicate scoring** — the rule-based scoring is interpretable (admin can explain to compliance why a given pair was flagged). ML scoring may come later as an additional signal layered on top of the rule engine.
- **Bulk import duplicate detection** — when migrating clients from another system in bulk, the detection runs per client on import which can produce a large candidate queue. v1 design assumes brands handle this by either disabling detection during migration or accepting the post-migration review backlog. Bulk-deduplication-during-import tooling is designed-for-later.
- **Real-time interactive duplicate warnings during registration form fill** — typing "John Smith" + DOB and getting a portal-side warning "this looks like an existing account" is out of scope. v1 detects post-creation; the registration completes and admin reviews. Portal-side hints would also leak PII (confirming an account exists) and would need careful design.

---

## 24. Compliance & Risk Monitoring

Forex brokers operate under intense AML/CFT (Anti-Money Laundering / Counter-Financing of Terrorism) obligations from regulators worldwide — FATF, FinCEN, FCA, CySEC, ASIC, BaFin, MAS, JFSA, plus jurisdiction-specific bodies. This section defines the compliance and risk-monitoring layer: **client risk scoring, sanctions/PEP/adverse-media screening, transaction monitoring, trading-abuse detection, alerts + case management, and Suspicious Transaction/Activity Report (STR/SAR) workflow**.

The design follows the same patterns established elsewhere: rules-based, scored, admin-configurable, with the existing Rule Engine (§11) doing the evaluation work. No bespoke compliance engine — the same primitives that handle KYC verification, withdrawal approval, and bonus eligibility also handle AML alerting.

### Concept

Three layers running continuously:

1. **Screening** — sanctions, PEP (Politically Exposed Persons), and adverse-media checks at registration, at KYC submission, on material changes, and periodically thereafter (cadence driven by risk score)
2. **Monitoring** — continuous evaluation of transactions, trades, and behavioral signals against rule sets; alerts fire when patterns suggest suspicion
3. **Investigation** — alerts feed a compliance-officer queue; outcomes are dismiss / clear / escalate to case / file STR / restrict client / close client

Each client carries a `compliance_risk_score` that grows or shrinks based on screening results, monitoring outcomes, and admin decisions. The score is a Rule Engine attribute consumed throughout the system — KYC auto-verification (§12), withdrawal approval (§13), bonus eligibility (§20), partner approval (§19) all reference it.

### Risk scoring per client

`client_risk_assessments` table (one current row per client + history):
- `id`, `brand_id`, `client_id`
- `risk_score` (0–100; capped)
- `risk_band` enum: `low` (0–30) / `medium` (31–70) / `high` (71–100)
- `factors_json` — array of `{factor_code, contribution, evaluated_at}` showing what built the score. Examples: `jurisdiction_risk` (+5 to +40 based on country category in §4), `pep_match_open` (+30), `pep_match_cleared` (+5 residual), `sanctions_match` (+100 — automatic high), `adverse_media_match` (+15), `velocity_anomaly` (+10), `large_deposit_unsupported_by_sof` (+20), `verification_level_low` (+10), `account_age_under_30_days` (+5)
- `is_current` (bool; only one current row per client; superseded rows kept for audit)
- `superseded_at`, `superseded_reason` (`recompute_scheduled` / `recompute_event_triggered` / `manual_admin_adjustment`)
- `manual_adjustment_delta` (admin can add or subtract; logged and audited per §22 `compliance_risk_manual_adjustment` sensitive operation)
- `manual_adjustment_by_user_id`, `manual_adjustment_reason`
- timestamps, soft deletes

**Score recomputation** — a `RecomputeClientRiskScoreJob` runs:
- On material events: KYC level change, large transaction, new screening result, new compliance alert resolution, jurisdiction change
- Periodically: nightly batch for stale assessments (>30 days)
- Manually: admin-triggered for ad-hoc review

Cadence of re-screening (the deeper external-provider calls) follows the band:
- `low`: every 12 months
- `medium`: every 6 months
- `high`: every 3 months
- Plus immediate re-screening when band crosses upward or material event fires

### Screening — where the data actually comes from

Most of the heavy lifting for sanctions/PEP/adverse-media screening is **outsourced to external KYC providers** like Sumsub and Onfido as part of their KYC offering. The CRM doesn't re-screen what the KYC provider already screened — it **ingests** their results into a normalized format that the compliance UI and the rest of the system consume uniformly.

This produces a three-tier hierarchy for any given screening_type (`sanctions` / `pep` / `adverse_media`):

1. **KYC-bundled (default for most brands)** — when the brand uses Sumsub or Onfido (or any KYC provider that includes screening), screening results arrive **through the KYC adapter** in §12. The adapter parses the provider's `applicant.reviewed` webhook (or equivalent), extracts the sanctions/PEP/adverse-media findings, and writes normalized `screening_records` + `screening_matches`. No separate provider call, no separate credentials, no separate billing.
2. **Standalone screening provider** — when the brand uses a KYC provider that does **not** include screening (rare, but happens), or when the brand wants a different vendor for screening than for KYC (e.g., Onfido for KYC, ComplyAdvantage for ongoing periodic re-screening), a dedicated `ComplianceScreeningProvider` adapter handles it. Providers: ComplyAdvantage, Refinitiv World-Check, Dow Jones Risk & Compliance, LexisNexis. Same abstraction pattern as PSP/KYC/notifications.
3. **CRM-internal sanctions screening (fallback / baseline)** — when **no external screening provider is configured at all** (e.g., the brand operates with manual document-review KYC and hasn't licensed a screening vendor), the CRM falls back to **sanctions screening only** using publicly available sanctions lists (OFAC SDN, EU consolidated list, UN Security Council list, UK HMT). The CRM ingests these public lists and runs its own matching engine. PEP and adverse-media screening are **not available** through this path — those require proprietary commercial data that no public source provides.

Brands configure their preferred source per screening_type. Most production deployments use option 1 for everything; option 2 sees use when brands want a stronger screening provider than their KYC bundle; option 3 is the baseline that ensures even brands without commercial screening have **something** between them and a sanctions violation.

#### Why three tiers (and not just one provider abstraction)

The three sources are architecturally distinct because:
- **KYC-bundled** screenings are **passive ingestion** — the CRM doesn't initiate them, the KYC adapter receives results and forwards them. The trigger model is different (KYC webhook event vs CRM-initiated call).
- **Standalone** screenings are **CRM-initiated** API calls to a dedicated screening vendor. Different auth, different rate limits, different billing.
- **CRM-internal** screenings are **wholly self-contained** — no external call. List data sits in the CRM database; matching happens locally. Different operational profile (refresh job, local matching cost) than the other two.

A unified provider abstraction would obscure these differences and make wrong defaults easy (e.g., accidentally hitting a paid screening API when the brand already gets results from KYC). Three explicit data-source modes prevents that mistake at the configuration boundary.

#### Result normalization — the contract all three meet

Regardless of source, screening results land in the same shape so downstream code (compliance UI, rule engine attributes, audit log) doesn't care where the data came from.

`screening_configurations` (per brand × screening_type):
- `id`, `brand_id`, `screening_type` enum: `sanctions` / `pep` / `adverse_media`
- `data_source` enum: `kyc_bundled` / `standalone_provider` / `crm_internal` (option 3 valid only for `screening_type = sanctions`; PEP and adverse_media with `crm_internal` are rejected at config time)
- `kyc_provider_code` (FK or string ref; populated when `data_source = kyc_bundled` — points to the §12 KYC configuration this screening rides on)
- `standalone_provider_code` (populated when `data_source = standalone_provider`)
- `credentials_encrypted_json` (only when `data_source = standalone_provider`; standalone needs its own creds)
- `match_threshold` (provider-specific confidence threshold below which matches auto-dismiss as noise; for sanctions this is **ignored** — sanctions hits never auto-dismiss; see below)
- `is_active`
- `notes_for_admins` (free text; e.g., "Onfido KYC includes sanctions+PEP per our SOW; AdvMedia handled separately by ComplyAdvantage")
- timestamps, soft deletes

`screening_records` — every screening run regardless of source:
- `id`, `brand_id`, `subject_type` (`client` / `lead`), `subject_id`
- `screening_type`, `data_source` (snapshot at time of run), `source_reference` (KYC provider request id when bundled, standalone provider request id, or "internal" for CRM-internal)
- `status` enum: `pending` → `completed` / `failed` / `manual_review_required`
- `result_summary_json` — curated for admin display
- `raw_result_encrypted_json` — full provider response when applicable (empty for CRM-internal sanctions matches — they're already structured)
- `match_count`, `highest_match_confidence` (0–100, source-normalized)
- `screened_at`, `next_screening_due_at`
- `triggered_by` enum: `initial_registration` / `kyc_submission` / `periodic_scheduled` / `material_event` / `manual_admin` / `re_screen_after_data_change` / `kyc_provider_pushed` (when KYC-bundled, a webhook arrived unprompted with screening update)
- timestamps, soft deletes

`screening_matches` — individual hits within a screening result:
- `id`, `screening_record_id`
- `match_type` enum: `exact_name` / `fuzzy_name` / `dob_match` / `country_match` / `combined`
- `listed_entity_name`, `listed_entity_aliases_json`
- `listed_entity_source` — which list/database the match comes from (`ofac_sdn` / `eu_consolidated` / `un_sc` / `uk_hmt` / `vendor_proprietary_xyz` / etc.)
- `match_confidence`, `match_details_json` (e.g., for PEP: "PEP since 2018, position: minister, country: X")
- `status` enum: `open` → `under_review` → `cleared_false_positive` / `confirmed_true_match` / `inconclusive_escalated`
- `reviewed_by_user_id`, `reviewed_at`, `review_notes`
- `action_taken_code` enum: `none` / `flagged_for_edd` / `restricted_processing` / `account_closure_initiated` / `str_filed`
- timestamps, soft deletes

Matches surface to a compliance review queue. **Sanctions matches never auto-dismiss regardless of confidence** — every sanctions hit requires explicit human review per regulatory obligation. PEP and adverse media may auto-dismiss below the `match_threshold` (with audit log entry).

### KYC-bundled screening — the default path

When the brand's KYC configuration (§12) is set to a provider that bundles screening, the §12 KYC adapter takes responsibility for forwarding screening data to this section. The adapter's contract gains screening-extraction methods:

```
interface BundlesScreeningResults {
    public function extractSanctionsResults(KycSubmissionResult $result): ?ScreeningExtractionPayload;
    public function extractPepResults(KycSubmissionResult $result): ?ScreeningExtractionPayload;
    public function extractAdverseMediaResults(KycSubmissionResult $result): ?ScreeningExtractionPayload;
}
```

KYC adapters that implement this interface (`SumsubKycAdapter`, `OnfidoKycAdapter`, future ones with bundled screening) are responsible for parsing the provider's specific response shape into the normalized `ScreeningExtractionPayload`:
- `findings_summary`
- `matches[]` — name, aliases, confidence, source list, match_details
- `provider_raw_payload` (for the `raw_result_encrypted_json` field)

On every KYC submission completion event, the §12 KYC engine checks: does the configured KYC adapter implement `BundlesScreeningResults`, and does the brand's `screening_configurations` for any screening type use `data_source = kyc_bundled` keyed to this KYC provider? If yes, extract and write `screening_records` + `screening_matches` automatically. No separate trigger needed.

**Periodic re-screening through KYC providers** — Sumsub and Onfido offer ongoing monitoring where they re-check applicants periodically and push updates via webhook. When this is enabled in the KYC configuration, the CRM receives these as `triggered_by = kyc_provider_pushed` screening records without the CRM having to initiate anything. The KYC adapter's webhook handler routes these to the screening normalization same as initial-submission results.

When the KYC provider doesn't offer periodic re-screening (or the brand hasn't enabled it), the periodic re-screening still happens — but via the periodic scheduled job in this section, which triggers a fresh KYC re-submission (using the existing KYC machinery's "request fresh check" capability) rather than calling a separate screening provider.

### Standalone screening — when KYC doesn't bundle, or when admin wants stronger screening

A `ComplianceScreeningProvider` interface for direct screening calls when the brand opts in:

```
interface ComplianceScreeningProvider {
    public function screen(ScreeningSubject $subject, ScreeningType $type): ScreeningResult;
    public function getSupportedScreeningTypes(): array;
    public function isAvailable(): bool;  // for runtime degradation handling
}
```

Adapters: `ComplyAdvantageProvider`, `RefinitivWorldCheckProvider`, `DowJonesRiskComplianceProvider`, `LexisNexisProvider`.

The standalone path is used:
- For ongoing periodic re-screening when the KYC provider doesn't offer it AND the brand prefers not to re-submit full KYC just to re-screen
- For adverse-media screening when the brand's KYC provider doesn't include it (more common than missing sanctions/PEP)
- For brands that want a different / stronger / cheaper screening vendor than their KYC bundle for cost or quality reasons

Triggers: `RunStandaloneScreeningJob` invoked on periodic schedule, material events, or manual admin "screen now" action. Calls the configured provider, normalizes the response, writes `screening_records` + `screening_matches`.

### CRM-internal sanctions screening — baseline for brands without external screening

When no external screening provider is configured for sanctions (`screening_configurations.data_source = crm_internal`), the CRM provides its own sanctions screening capability. **This is sanctions-only — no PEP, no adverse media.** Public sanctions lists are downloadable and standardized; PEP databases and adverse-media corpora are proprietary commercial products with no public equivalent.

#### Public sanctions list sources

The CRM ships with built-in support for these regulatory list sources (each fetched and parsed by a dedicated `SanctionsListSource` adapter):

- **OFAC SDN** (US Office of Foreign Assets Control — Specially Designated Nationals) — XML feed at treasury.gov, refreshed daily
- **OFAC Consolidated** (other OFAC sanctions lists beyond SDN — sectoral, non-SDN PLC, etc.)
- **EU Consolidated** (EU Financial Sanctions List) — XML feed at the European External Action Service, refreshed daily
- **UN Security Council Consolidated** — XML feed at un.org, refreshed daily
- **UK HMT** (UK HM Treasury Consolidated List of Financial Sanctions) — XML feed at gov.uk, refreshed daily
- **OFSI** (UK Office of Financial Sanctions Implementation) — included in UK HMT feed
- **AUSTRAC DFAT** (Australian sanctions list) — refreshed daily
- **OSFI** (Canadian sanctions consolidated list)
- **SECO** (Swiss State Secretariat for Economic Affairs sanctions list)
- **MAS** (Singapore Monetary Authority sanctions list)

Adapters live in `App\Domain\Compliance\SanctionsListSources\*`. Each adapter implements:

```
interface SanctionsListSource {
    public function getCode(): string;  // 'ofac_sdn', 'eu_consolidated', etc.
    public function getJurisdiction(): string;  // 'us', 'eu', 'un', 'uk', ...
    public function getOfficialUrl(): string;
    public function fetch(): RawListPayload;
    public function parse(RawListPayload $raw): array;  // array of SanctionsEntry DTOs
    public function getRefreshFrequency(): RefreshFrequency;  // typically daily
}
```

New list sources can be added without engine changes — same provider-abstraction pattern used throughout the system.

#### `sanctions_list_entries` table

The consolidated, refreshed-from-source sanctions entries:

- `id`, `list_source_code` (`ofac_sdn` / `eu_consolidated` / etc.)
- `list_source_jurisdiction`
- `entity_type` enum: `individual` / `entity` (org/company) / `vessel` / `aircraft`
- `primary_name`
- `name_variants_json` — array of normalized name variations from the source (aliases, AKAs, transliterations)
- `dob` (nullable, for individuals)
- `dob_variants_json` (alternate DOBs the list mentions)
- `country_codes_json` (nationality/citizenship/registration country)
- `identifying_data_json` (passport numbers, tax IDs, addresses where the list provides them — encrypted at rest)
- `listing_program_code` (e.g., `OFAC-SDN-IRAN`, `EU-RUSSIA-SANCTIONS-2022-833`)
- `listing_date`, `delisting_date` (nullable; delisted entries are retained but marked)
- `is_currently_listed` (bool — false when delisted)
- `last_refresh_id` (FK to `sanctions_list_refreshes` — links to the refresh run that last saw this entry; helps detect entries removed in a refresh)
- `source_record_url` (link back to the source for auditability)
- timestamps; **no soft delete** — list data is reference; refreshes overwrite or mark as delisted

Indexes optimized for matching: phonetic-coded names (soundex/metaphone columns computed at refresh time), country codes, DOB month-day.

#### `sanctions_list_refreshes` — refresh run audit

- `id`, `list_source_code`
- `started_at`, `completed_at`, `status` enum: `running` → `completed` / `failed`
- `entries_added`, `entries_updated`, `entries_marked_delisted`
- `error_summary` (when failed)
- `source_payload_checksum` (hash of the raw payload — detect if the source published an empty/corrupt file, e.g.)
- timestamps; no soft delete

The `SanctionsListRefreshJob` runs daily (configurable per source per `RefreshFrequency`) in the `worker-heavy` fleet (§3): fetches the source, parses, computes diffs against current `sanctions_list_entries`, applies updates atomically per source within a transaction. If a refresh fails, the **prior list state is retained** — we never blank out the list because a source is down.

If a refresh hasn't succeeded for the configured staleness threshold (default 48 hours per source), a `compliance.sanctions_list_stale` alert fires to the compliance team. Stale data is still queried (no fallback to "no screening"), but admins know it's stale.

#### Internal matching engine

When a client (or lead) needs sanctions screening and the configured source is `crm_internal`, the `CrmInternalSanctionsScreener` runs:

1. Normalizes the subject's name into: lowercased trimmed canonical, soundex code, double-metaphone code, and a country-code list from nationality + residence + birth country
2. Queries `sanctions_list_entries` matching on phonetic codes + country overlap (broad initial filter using indexed columns)
3. For each candidate hit, runs the more expensive comparisons:
   - Full name comparison via Levenshtein distance (max 3 typical)
   - DOB comparison (exact or month-day match)
   - Country overlap weight
4. Computes a `match_confidence` 0–100 from a weighted sum (name proximity 60%, DOB match 25%, country overlap 15%)
5. Creates `screening_matches` rows for candidates above a configured floor (default 60 — below that, noise)

Reuses the matching-strategy provider from §23 Duplicate Detection — the same soundex / metaphone / levenshtein code paths work here. Don't duplicate matching infrastructure.

**Matching is conservative on the false-positive side rather than the false-negative side.** A bank's first AML obligation is not missing a true sanctions match; false positives are the operational cost of meeting that obligation. The default matching parameters err toward over-flagging; admins tune downward through experience.

#### What CRM-internal screening cannot do

Explicitly **out of scope** for CRM-internal screening — these are commercial products with no public equivalent:

- **PEP screening** — there is no public list of politically exposed persons. Commercial PEP databases (Refinitiv, Dow Jones, ComplyAdvantage) curate from thousands of sources globally. The CRM **rejects** `screening_configurations.data_source = crm_internal` when `screening_type = pep` at configuration time. Brands without external PEP screening cannot perform PEP screening; they accept this gap or upgrade to a vendor.
- **Adverse media screening** — same situation. No public adverse-media corpus. Rejected at config time.
- **Relationship graph (RCA — Relatives and Close Associates)** — no public data.
- **Continuous ongoing monitoring** — the CRM can re-screen periodically against its refreshed sanctions lists, but it can't match the real-time intelligence updates that commercial providers offer.

The admin UI shows a clear status banner on the brand's compliance settings page when `crm_internal` is selected, stating which screening types are unavailable and the compliance implications. Compliance officers / MLRO need to explicitly acknowledge this before saving the config — captured as an attestation in the audit log for regulator-facing documentation.

#### Operational profile of CRM-internal screening

- Storage: ~150k–200k consolidated entries typical (varies as lists grow/shrink); ~50–100 MB DB
- Daily refresh cost: a few minutes of `worker-heavy` time per source, fetching 1–10 MB payloads
- Matching latency: ~50–200ms per screening per client at typical list sizes (indexed phonetic match keys keep it fast)
- Cost: zero external API spend; just DB storage and worker time

This makes CRM-internal sanctions screening genuinely cheap to operate. For brands operating on tight margins or in jurisdictions where commercial KYC isn't readily available, it's a viable baseline — not as good as commercial screening, but materially better than no screening at all.

### Manual KYC fallback — interaction with screening

When a brand uses **manual document-review KYC** (no external KYC provider; compliance officers review uploaded documents directly per the existing §12 manual-review path), there is no KYC provider to bundle screening. Their options for screening:

1. Configure a standalone screening provider (option 2 above) — most common
2. Use CRM-internal sanctions screening only (option 3) — baseline
3. Compliance officers perform manual checks via external tools and record findings — the CRM provides a `manual_screening_entry` action where the officer attests to having checked sanctions/PEP/adverse-media externally and records the outcome as `screening_records` with `data_source = manual_attested_by_officer`. Step-up-required per §22 (added: `manual_screening_attestation` sensitive operation).

The third option is documented but discouraged — it's auditable to the officer's attestation but provides no independent verification.

### Provider degradation handling

When any external screening provider is unreachable (KYC bundled or standalone):
- The `isAvailable()` check fails for the screening attempt
- `screening_records.status` set to `failed` with `error_code = provider_unreachable`
- A `compliance.screening_provider_outage` alert fires
- Admin can configure per-brand fallback behavior:
  - `block_kyc_completion` — pause new KYC submissions until provider recovers (safest, but may stall onboarding)
  - `proceed_with_crm_internal_sanctions` — fall through to internal sanctions screening for this submission (sanctions-only coverage)
  - `proceed_and_flag_for_retry` — let KYC complete without screening but queue a retry; client flagged for re-screening when provider recovers (riskiest, used only by brands with mature compliance review)

This is the same degradation-policy pattern used elsewhere (PSP outages in §13, channel provider outages in §18) — admins choose the trade-off explicitly per brand.

### Transaction monitoring rules

`transaction_monitoring_rules` table (per brand):
- `id`, `brand_id`, `name`, `description`
- `trigger_event_codes_json` — analytics event codes that fire evaluation (e.g., `payments.deposit_completed`, `payments.withdrawal_initiated`, `payments.internal_transfer_completed`, `trading.trade_closed`)
- `evaluation_rules_json` — Rule Engine conditions for the alert to fire
- `severity` enum: `low` / `medium` / `high` / `critical`
- `recommended_action_code` enum: `monitor_only` / `require_edd` / `restrict_processing` / `escalate_to_case` / `auto_file_str_draft`
- `risk_score_contribution` (integer; how much it adds to `compliance_risk_score` if it fires)
- `is_active`, `priority`
- `cooldown_hours` (prevent the same client triggering the same rule repeatedly within a short window; default 24h)
- timestamps, soft deletes

**Seeded default rules at install** (admins tune):

| Rule | Trigger | Logic | Severity |
|---|---|---|---|
| Large single transaction | deposit/withdrawal completed | `amount_in_base > 10000` | medium |
| Rapid deposit-withdrawal cycle | withdrawal_initiated | deposit within prior 24h && combined > 5000 | high |
| Multi-method funding | deposit_completed | distinct payment methods used in 7-day window > 2 | medium |
| Beneficiary mismatch | withdrawal_initiated | withdrawal destination differs from any prior deposit source | high |
| High velocity | any transaction | transaction count in 24h >= 10 | medium |
| Geographic mismatch | any transaction | transaction IP country ≠ client.country | low |
| Just-below-threshold | deposit_completed | amount in $9000–$9999 (USD) range — classic structuring | high |
| First withdrawal exceeds deposits + reasonable PnL | withdrawal_initiated | withdrawn total > deposit total + (account trading PnL × 1.5) | high |
| Withdrawal soon after deposit | withdrawal_initiated | first withdrawal within 72h of first deposit && no trading activity | critical |
| Round-number patterns | deposit_completed | 5+ deposits all exact round numbers (no cents) in 30 days | medium |
| Unusual hour transaction | any | client transacts during their typical sleep hours (per their timezone profile) | low |

Brands tighten/loosen, add jurisdiction-specific ones (e.g., FATF-driven structuring thresholds vary by country).

### Trading-abuse / market-abuse detection

Separate rule type because trading patterns evaluate against trade events from §15, not financial transactions.

`trading_abuse_rules` table (same shape as `transaction_monitoring_rules`; separate table to allow distinct admin permissions for trading-compliance vs AML-compliance roles).

Seeded defaults:

| Rule | Logic | Severity |
|---|---|---|
| Latency arbitrage suspicion | win_rate > 95% across last 50 trades && average trade duration < 60 seconds | high |
| Wash trading | offsetting positions on same instrument within 5-minute window, multiple times | critical |
| Tick scalping at session boundaries | trades concentrated in first/last 5 minutes of session with high win rate | medium |
| Bonus-abuse trading | abnormal lot sizes immediately after bonus grant activates wagering | high |
| Position size anomaly | single position size > 80% of account equity, repeated | medium |
| Pattern day trading violation (US-regulated brands) | day trades >= 4 in 5 business days on margin account < $25k | jurisdictional auto-fire |

The bonus-abuse rule integrates with §20: when a bonus grant is active, trade events carry a `bonus_active = true` context flag the Rule Engine can reference.

### Compliance alerts

`compliance_alerts` — single alert from a single rule firing:
- `id`, `brand_id`, `client_id`
- `source_rule_type` enum: `transaction_monitoring` / `trading_abuse` / `screening_match` / `screening_periodic_due` / `manual_admin`
- `source_rule_id` (FK; nullable for `manual_admin`)
- `triggering_event_type`, `triggering_event_id` (polymorphic — points to the transaction, trade, screening_match, or other source)
- `severity` enum: `low` / `medium` / `high` / `critical`
- `score` (alert score; severity-weighted contribution to client risk)
- `alert_context_json` — snapshot of state at firing (transaction amount, related accounts, recent activity summary)
- `status` enum: `detected` → `triaged` → `under_investigation` → `pending_decision` → `resolved`
- `assigned_to_user_id` (compliance officer)
- `assigned_at`, `due_at` (SLA — typical 24h for high/critical, 72h for medium, 7d for low)
- `resolution` enum: `false_positive` / `cleared_with_notes` / `escalated_to_case` / `consolidated_into_case` (was rolled into a multi-alert case) / `auto_resolved_cooldown` (rule's cooldown_hours window suppressed dupes)
- `resolution_notes` (required when resolving)
- `resolved_at`, `resolved_by_user_id`
- timestamps, soft deletes

### Compliance cases (multi-alert investigations)

When a pattern emerges — multiple alerts on one client, or a single high-severity alert warranting deeper investigation — admins open a `compliance_case`:

- `id`, `brand_id`, `client_id`, `case_number` (human-readable, brand-prefixed: `BRX-CASE-00042`)
- `opened_at`, `opened_by_user_id`, `opening_reason_summary`
- `status` enum: `open` → `under_investigation` → `pending_decision` → `closed` → `reopened` (closure can be reverted by a compliance manager with audit)
- `priority` enum: `low` / `medium` / `high` / `critical`
- `assigned_to_user_id`, `assigned_at`
- `outcome` enum: `cleared` / `restricted_only` / `closed_client_account` / `str_filed_no_close` / `str_filed_and_closed`
- `investigation_log_json` — append-only timeline of investigator actions, notes, evidence attachments, decisions (not a free-text blob; structured entries with timestamps + author for audit)
- `evidence_documents_json` — references to §12 documents collected as evidence
- `linked_alerts_json` — FKs to all alerts consolidated into the case
- `regulator_notification_required` (bool — depends on jurisdiction)
- `tipping_off_restricted` (bool, default true when STR is being prepared — disables certain client-facing notifications to avoid alerting the subject; see Tipping-off below)
- `closed_at`, `closed_by_user_id`, `closure_summary`
- timestamps, soft deletes

A case acts as the **container** for all activity related to a compliance concern about a client. Alerts roll up into cases; STRs are filed from cases; client restrictions/closures are initiated from cases. The case's audit trail becomes the regulatory paper trail.

### STR / SAR workflow

`regulatory_reports` table — Suspicious Transaction Reports (STR) and Suspicious Activity Reports (SAR):

- `id`, `brand_id`, `compliance_case_id` (FK; STRs always live under a case)
- `report_type` enum: `str` (single suspicious transaction) / `sar` (pattern of suspicious activity) / `ctr` (Currency Transaction Report — required for large cash-equivalent volumes in some jurisdictions) / `other`
- `target_regulator_code` enum per jurisdiction: `fincen_us` / `nca_uk` / `fiu_cy` / `austrac_au` / `tracfin_fr` / etc.
- `report_format` (jurisdiction-specific schema identifier — `fincen_sar_xml_v2`, `nca_sar_2023`, etc.)
- `status` enum: `drafted` → `pending_review` → `approved_for_submission` → `submitted` → `acknowledged` / `rejected_by_regulator` / `closed`
- `draft_data_json` (structured report content; jurisdiction-specific shape)
- `generated_document_id` (FK to §12 documents — the rendered submission package, encrypted)
- `submission_reference_code` (regulator-assigned reference once submitted)
- `submitted_at`, `submitted_by_user_id`
- `acknowledged_at`, `acknowledgment_reference`
- `regulator_followup_required` (bool), `followup_notes`
- timestamps, soft deletes

**STR submission is itself a step-up-required sensitive operation** — `str_submission` added to the §22 `sensitive_operations` registry. Also: filing an STR requires a multi-step approval workflow internally (drafter → compliance manager review → MLRO approval) configurable per brand.

#### Tipping-off prevention

Most AML regimes prohibit "tipping off" — informing the subject of a suspicion or that an STR is being filed. The CRM enforces this:

- When a compliance case has `tipping_off_restricted = true` (auto-set when an STR is in `drafted` or later status), the system suppresses:
  - Closure notifications to the client beyond a generic "account under review" message (the actual STR-related closure reason is internal-only)
  - Direct client communication from non-compliance staff (sales / retention agents see a banner: "this client is under compliance review; do not contact directly")
  - Any automated marketing campaign (§25) the client is in is silently exited (their existing portal access continues so they don't notice anything unusual)
- The portal continues to function normally for the client during investigation (no UI changes) — disrupting normal access could itself constitute tipping off
- All admins viewing the client's record see a prominent banner indicating compliance review is active; junior agents see only the banner, not the case details
- The `client.tipping_off_restricted` Rule Engine attribute can be referenced by notification triggers and marketing campaigns to suppress sends

The flag automatically lifts when the STR is `submitted` and the case enters `closed` status OR when a compliance manager explicitly clears it with reason.

### Source-of-Funds (SoF) documentation

For high-risk clients, large deposits, or any client with active compliance alerts, additional Source-of-Funds documentation is required. Reuses the §12 documents system with a new `document_type_purpose` value `source_of_funds`. Required documents typically include:
- Recent bank statements (3–6 months)
- Salary slips or employment confirmation
- Business registration / accounts (for self-employed / business income)
- Inheritance documentation
- Investment account statements
- Property sale documentation

Document requirements (§12) gain new eligibility rules — admin configures e.g. "require `source_of_funds` documents when `client.compliance_risk_score >= 60` OR `transaction.amount_in_base > 50000`". The existing §12 mechanism handles the rest.

### Travel Rule (crypto)

If the brand integrates crypto PSPs, the FATF Travel Rule requires sharing originator/beneficiary information on crypto transfers above thresholds (typically $1000 / €1000 / £1000 depending on jurisdiction).

v1 design: capture the additional fields, defer protocol integration:
- `transactions` table gains nullable `travel_rule_data_encrypted_json` for crypto transactions (encrypted at rest; contains originator name/address/account, beneficiary name/address/account, transaction reference, jurisdiction)
- A `TravelRuleComplianceCheck` runs on crypto withdrawals above threshold; if data is missing, the withdrawal blocks pending capture
- Actual protocol-level integration with Notabene, Sumsub Travel Rule, Veriscope, TRP, etc. is a `TravelRuleMessagingProvider` interface — adapter pattern same as PSPs — with implementations deferred to a future phase

### Integration with auto-approval engine (§13)

The §13 auto-approval engine gains new Rule Engine attributes that approval rules can reference:
- `client.compliance_risk_score` (0–100)
- `client.has_open_compliance_case` (boolean)
- `client.has_pending_compliance_alert` (boolean — alerts in `detected` / `triaged` / `under_investigation` status)
- `client.has_sanctions_match_open` (boolean — open sanctions match requires immediate freeze)
- `client.has_pep_match_open` (boolean)
- `client.days_since_last_screening` (integer)
- `client.tipping_off_restricted` (boolean)
- `transaction.requires_sof_documentation` (boolean — computed from transaction amount + client risk)

Typical configurations admins set:
- "Auto-approve withdrawal **only if** `client.compliance_risk_score < 40 AND !client.has_pending_compliance_alert AND !client.has_open_compliance_case`"
- "Block any withdrawal **if** `client.has_sanctions_match_open` (regulatory freeze obligation)"
- "Escalate withdrawal to compliance officer **if** `transaction.requires_sof_documentation AND !client.has_current_sof_documents`"

None of this is hardcoded — admin-configurable via the existing approval engine + Rule Engine.

### Admin panel

A `Compliance` cluster (sitting alongside the GDPR/closure entries from §21, duplicate detection from §23):

- **Alerts queue** — filterable by severity / age / assignee / rule / status; SLA-aware (overdue items highlighted); bulk-assign action; "consolidate into case" multi-select action
- **Cases list** — open/under-investigation/closed cases with status filters, priority sort, assignee
- **Case detail** — full timeline, evidence collection (document upload + §12 references), linked alerts, action buttons (restrict client, initiate closure, draft STR, escalate to MLRO, close case); investigation log with structured entry types (`note_added`, `evidence_attached`, `decision_made`, `subject_contacted_off_system`, `regulator_consulted`, `restriction_applied`)
- **Client risk view** — for any client, show current `compliance_risk_score` with band, factor breakdown, recent alerts, active cases, screening history (latest results per type), pending SoF requirements, manual adjustment action (step-up required)
- **Screening dashboard** — pending matches needing review, overdue periodic re-screenings, screening provider health (last successful call per provider per brand)
- **Transaction monitoring rules** — CRUD with the RuleBuilder from §11, severity selector, "test rule against history" preview action that runs the rule's evaluation against the past 30 days of transactions and shows how many alerts it would have generated (calibration aid)
- **Trading abuse rules** — same CRUD shape, distinct permission so trading-compliance specialists can manage these without AML rule access
- **STR drafting** — wizard: pick case → select report type + regulator → fill jurisdiction-specific fields (auto-populated from case data where possible) → generate document → review chain → submit (step-up required)
- **Tipping-off restriction view** — read-only list of clients currently with active restriction, banner timestamps, who can lift
- **MLRO dashboard** (Money Laundering Reporting Officer role) — aggregate view of all compliance activity, overdue items, regulator-deadline tracker, monthly reporting metrics
- **Reports** — alert volume per rule, false-positive rate per rule (calibration metric), average time-to-resolution per severity, STR submission timeline, regulator response tracker, risk-score distribution histogram across the client base

### Roles & permissions

New roles seeded for compliance personnel (Spatie permission system, per §5):
- `compliance_officer` — alerts/cases queue, screening review, evidence attachment, document review; no STR submission authority
- `compliance_manager` — all officer permissions + STR drafting + manual risk-score adjustment + case closure
- `mlro` (Money Laundering Reporting Officer) — full compliance access including STR final approval + regulator communication; can override compliance manager decisions; required-of-record for regulatory purposes in most jurisdictions
- `compliance_auditor` — read-only access to all compliance data + audit logs; for internal/external auditors

These slot into the §5 RBAC model alongside existing roles. Brand admins assign per their org structure.

### API surface

`/api/admin/compliance/*`:
- Alerts: `GET /alerts`, `GET /alerts/{id}`, `POST /alerts/{id}/triage`, `POST /alerts/{id}/resolve`, `POST /alerts/{id}/escalate-to-case`, `POST /alerts/bulk-assign`
- Cases: full CRUD; `POST /cases/{id}/restrict-client`, `POST /cases/{id}/initiate-closure`, `POST /cases/{id}/draft-str`, `POST /cases/{id}/close`
- Screening: `GET /screening`, `POST /clients/{id}/screen-now`, `POST /screening/{id}/matches/{matchId}/review`
- Risk: `GET /clients/{id}/risk`, `POST /clients/{id}/risk/recompute`, `POST /clients/{id}/risk/manual-adjust` (step-up required)
- Reports: `GET /str/{id}`, `POST /str/{id}/submit` (step-up required), `GET /str/reports/*`
- Rules: `GET /transaction-monitoring-rules`, full CRUD; `POST /rules/{id}/preview-against-history`
- Tipping-off: `POST /clients/{id}/tipping-off-restriction/lift` (step-up required + compliance_manager+ permission)

No portal-side API — compliance is internal-only. Clients see only the surface-level effects (processing restrictions per §21, account closures per §21) through the existing portal mechanisms; the underlying compliance reasoning is never exposed.

### Notifications (compliance category — always-on)

Templates seeded under category `compliance` (always-on, can't be opted out, same pattern as `security` per §22):

- `compliance.alert_assigned` — internal to the compliance officer when an alert is assigned
- `compliance.alert_sla_warning` — when an alert approaches SLA deadline
- `compliance.alert_overdue` — past SLA
- `compliance.high_severity_detected` — immediate page to on-call compliance via PagerDuty
- `compliance.critical_severity_detected` — immediate page + dedicated escalation channel
- `compliance.sanctions_match_detected` — immediate alert to MLRO regardless of confidence (sanctions never auto-clear)
- `compliance.case_opened`, `compliance.case_assigned`, `compliance.case_pending_decision_aging`
- `compliance.str_drafted_for_review`, `compliance.str_approved_for_submission`, `compliance.str_submitted`, `compliance.str_acknowledged_by_regulator`
- `compliance.tipping_off_restriction_applied`, `compliance.tipping_off_restriction_lifted`
- `compliance.screening_periodic_due` — internal reminder when a client is due for periodic re-screening

**Client-side notifications during compliance restriction:** the existing §21 processing-restriction template ("your account is under review") is used. Critically: the client-facing message never reveals the compliance basis. The text is deliberately generic to avoid tipping-off.

### Analytics events (added to §17 taxonomy)

Under `compliance.*`:
- `compliance.screening_completed` (with type + match_count + provider)
- `compliance.screening_match_reviewed` (with decision)
- `compliance.alert_created` (with rule_id + severity)
- `compliance.alert_resolved` (with resolution + time-to-resolution)
- `compliance.case_opened`, `compliance.case_closed` (with outcome)
- `compliance.risk_score_changed` (with old/new score + reason)
- `compliance.str_submitted` (with regulator + report_type)
- `compliance.tipping_off_restriction_applied`, `compliance.tipping_off_restriction_lifted`
- `compliance.sof_documentation_required` (when a client is flagged needing SoF docs)
- `compliance.sof_documentation_collected`

These flow into the standard §17 analytics pipeline. Compliance event PII handling is stricter than normal — these events are tagged so the §17 retention engine never exports them to third-party analytics destinations (Mixpanel, Amplitude, etc.) — they stay internal to the CRM analytics store for regulatory audit only.

### Rule Engine attributes (registered with §11)

Per the integration list earlier, plus:
- `client.last_screening_result_per_type(screening_type)` — e.g. `client.last_screening_result_per_type('sanctions')` returns `clear` / `match_open` / `match_cleared` / `inconclusive` / `never_screened`
- `client.compliance_band` (`low` / `medium` / `high` — band derived from score)
- `client.open_alert_count_by_severity(severity)` — useful for "block withdrawals if 2+ open high-severity alerts"
- `client.has_active_str` — boolean
- `case.is_tipping_off_restricted` (when evaluating in case context)

### Integrations recap

- **§4 Jurisdictions** — country jurisdictions feed `jurisdiction_risk` factor; STR target regulator follows jurisdiction; transaction monitoring thresholds can be jurisdiction-driven (e.g., FATF $10k threshold vs EU €15k threshold)
- **§11 Rule Engine** — every rule (transaction monitoring, trading abuse, screening eligibility, approval gating) evaluates through the engine
- **§12 KYC / Documents** — initial screening fires at KYC submission; SoF documents reuse the documents system; verification level interacts with risk score
- **§13 Transactions + auto-approval engine** — monitoring rules fire on completion events; approval rules consult compliance state
- **§15 Trading** — trading-abuse rules fire on trade events; position size context
- **§17 Analytics** — compliance events emitted; PII protection tightened for the category
- **§18 Notifications** — compliance category always-on; tipping-off mode suppresses client-facing comms
- **§19 Partners** — partner application approval consults compliance state; partner can themselves be a subject of compliance review
- **§20 Bonuses** — bonus eligibility rules can reference compliance risk; bonus-abuse trading rule integrates with §20 context flags; revocation can be compliance-driven
- **§21 Closure & GDPR / Processing Restriction** — compliance can initiate closure; `processing_restricted` flag reused for compliance-driven restrictions (`restriction_reason_code = compliance_review` joins the existing `duplicate_suspicion` and GDPR reasons); tipping-off interaction with closure (closure-reason hidden from client per tipping-off rules)
- **§22 2FA / Sensitive Operations** — `str_submission`, `compliance_case_close_with_str`, `compliance_risk_manual_adjustment`, `tipping_off_restriction_lift` added to the seeded `sensitive_operations` registry
- **§23 Duplicate Detection** — duplicate score is itself a compliance signal; a confirmed duplicate match increments risk score; the merge action can be an outcome of a compliance case
- **§25 Marketing** — campaigns silently exit clients under tipping-off restriction; enrollment-time eligibility also excludes restricted clients (campaigns can't enroll them while restricted regardless of audience-segment inclusion); restriction lift does not auto-re-enroll — clients re-enter only if a fresh trigger fires
- **§30 Cross-Cutting** — compliance audit log is one of the most-scrutinized audit surfaces; immutable, with admin-action attribution required everywhere

### Out of scope (for v1, designed-for-later)

- **Automated STR/SAR submission via regulator APIs** — v1 generates the report package as a document; submission is manual upload to regulator portals. Programmatic submission (e.g., direct API to FinCEN, GoAML, NCA-SAR-Online) varies wildly per regulator and requires per-regulator implementation; designed-for-later per jurisdiction.
- **Crypto on-chain transaction tracing** — Chainalysis, TRM Labs, Elliptic integration for tracking crypto provenance is out of scope. The `TravelRuleMessagingProvider` interface is in place; chain-tracing analytics are a separate provider abstraction designed-for-later.
- **ML-based anomaly detection** — v1 is rules-based and interpretable. ML scoring (transaction anomaly clustering, account-takeover detection via behavioral biometrics) is designed-for-later as an additional signal feeding the risk score, not replacing the rules.
- **Cross-brand compliance correlation** — same person flagged at multiple brands doesn't auto-share signals across brands (data-protection / separate-controllers constraint per §21). Each brand's compliance team operates within their own brand's data. Industry-wide threat-intelligence sharing (e.g., FINRA CAIS, ITRC-style) is designed-for-later via dedicated opt-in feed mechanisms.
- **Real-time pre-transaction blocking** — v1 fires alerts post-completion (transaction monitoring on `*_completed` events). Synchronous pre-completion blocking (refuse the deposit before it processes) is designed-for-later because of latency + retry-storm risk; the existing §13 approval engine already supports pre-approval gating, which covers the most-needed cases.
- **MLRO autonomous decision automation** — v1 surfaces decisions to humans (MLRO approves STR, manager closes case). Automated decision-making in compliance is largely prohibited under regulatory regimes anyway; designed-for-later as decision-support, never autonomous action.
- **Cross-jurisdiction STR routing** — if a single suspicious activity touches multiple jurisdictions, v1 requires the MLRO to file separately to each regulator. Coordinated multi-regulator filing is designed-for-later.
- **PEP relationship-graph analysis** — flagging a client because they're a relative of a PEP (RCA — Relatives and Close Associates) — v1 captures whatever the provider returns about RCA status as a match field; doesn't independently graph-traverse relationships. Designed-for-later as a deeper integration with providers that expose relationship data.

---

## 25. Marketing Campaigns (Audiences + Sequences)

Coordinated multi-step outreach to defined client audiences over time. A campaign combines an **audience** (an analytics segment from §17), a **schedule** (when active, optionally recurring), a **sequence** of messages with **delays** between them, optional **A/B variants** for testing what messaging works best, and tracks **conversions** by tying delivery back to analytics events from §17.

The whole mechanism reuses existing primitives — segments for audience, notification templates + channel providers for delivery, Rule Engine for conditional sending and exit conditions, consent records for opt-out propagation, analytics events for both audience definition and conversion measurement. No parallel systems.

### Concept

A campaign is the answer to four questions: **who, what, when, and what counts as success.**

- **Who** — an analytics segment defines the audience. Subjects matching the segment get enrolled.
- **What** — an ordered sequence of message steps. Each step has a channel (email/SMS/WhatsApp/Telegram/in-app/push) and a notification template (§18).
- **When** — a delay before each step (relative to enrollment or the previous step), respecting brand send-windows and the subject's quiet hours.
- **Success** — a conversion goal expressed as an analytics event code (e.g., `payments.deposit_completed`) with an attribution window. Conversion within the window exits the subject from the campaign and attributes the win.

A campaign also supports **A/B variants** — at any step, alternative messages can be sent to randomly assigned variant arms with traffic-weighted splits. The arm assignment is sticky for the duration of the subject's enrollment, so per-arm metrics are clean.

### Lifecycle

`marketing_campaigns.status` enum (Spatie state machine):

```
draft ──► scheduled ──► running ──► paused ──► running
                          │            │
                          │            └─► cancelled
                          ▼
                       completed
```

- `draft` — admin is building it; not yet active
- `scheduled` — fully configured, awaiting start time
- `running` — engine actively enrolling subjects and processing steps
- `paused` — admin halt; no new enrollments or sends, existing enrollments freeze
- `completed` — past end date or one-time campaign finished its run; no rollback
- `cancelled` — admin terminated; existing enrollments exit with `exited_by_cancellation`

### Tables

#### `marketing_campaigns`

- `id`, `brand_id`, `name`, `description`
- `status` (enum above)
- `audience_segment_id` (FK to §17 `analytics_segments`)
- `audience_estimate_snapshot` (integer — count at activation, baseline for reporting)
- `schedule_type` enum: `one_time` / `continuous` / `scheduled_recurrence`
  - `one_time` — snapshot the audience at start, enroll everyone, run sequence, done
  - `continuous` — continuously enroll anyone matching the audience (welcome series, drip campaigns)
  - `scheduled_recurrence` — periodically re-enroll the current audience (monthly newsletter)
- `starts_at`, `ends_at` (nullable for `continuous` indefinite)
- `recurrence_config_json` (for `scheduled_recurrence`: cron-style expression or interval-days descriptor)
- `entry_mode` enum: `once_per_subject_lifetime` / `re_enter_on_segment_match` (if subject leaves audience and re-enters, do they go through the sequence again?)
- `exit_condition_rules_json` (Rule Engine — e.g., `client.has_event('payments.deposit_completed', window_days=7)` would exit the subject before the full sequence runs)
- `conversion_goal_event_code` (analytics event code that defines success)
- `conversion_attribution_window_days` (default 14)
- `ab_test_enabled` (bool)
- `ab_arms_json` — array of arms: `[{"code": "control", "weight": 50}, {"code": "variant_a", "weight": 50}]`; weights normalize to 100
- `send_window_json` (optional brand-level override: only send Mon–Fri 09:00–17:00 in subject's local timezone; falls back to brand-default quiet hours from §18 if unset)
- `send_pacing_per_hour` (optional throttle: cap concurrent sends to manage support load + provider rate limits; null = no pacing, dispatched as fast as the queues allow)
- `requires_marketing_consent` (bool, default true — for transactional campaigns disguised as marketing, brands can set false but a `legal_basis_justification` field becomes required to audit the legitimate-interest basis)
- `legal_basis_justification` (free text, required if `requires_marketing_consent = false`)
- `created_by_user_id`, `activated_by_user_id`, `activated_at`
- timestamps, soft deletes

#### `marketing_campaign_steps`

The sequence definition. Each step is a logical send event in the journey.

- `id`, `campaign_id`, `step_number` (ordering, 1-indexed)
- `name` (admin-readable, e.g. "Welcome message", "Day-3 nudge")
- `delay_amount`, `delay_unit` enum: `minutes` / `hours` / `days`
- `delay_anchor` enum: `from_campaign_entry` / `from_previous_step` / `from_fixed_date` (with `fixed_anchor_at` column when `from_fixed_date`)
- `channel` enum: `email` / `sms` / `whatsapp` / `telegram` / `in_app` / `push`
- `conditional_send_rules_json` (Rule Engine — only send if rules pass; e.g., "only send if `client.has_event('payments.deposit_completed') = false`" — useful for the standard pattern "stop nudging if they already converted")
- `exit_on_send` (bool — does this step end the journey for the subject? defaults false; useful for "if they get this far, they're done")
- `is_active` (bool)
- timestamps, soft deletes

#### `marketing_campaign_step_templates`

Per-arm template mapping. For non-A/B campaigns, there's one row per step (arm_code = the single arm). For A/B campaigns, one row per arm per step.

- `id`, `step_id`, `arm_code` (matches one of the campaign's `ab_arms_json` codes; or `default` for non-A/B)
- `notification_template_id` (FK to §18 `notification_templates`)
- timestamps
- unique on (`step_id`, `arm_code`)

When a step runs for a subject, the engine looks up the template by their assigned `arm_code`. If no row matches the arm, falls back to a `default` arm row if present; if neither, the send is skipped with reason `no_template_for_arm`.

This shape supports per-arm template differences cleanly without bloating the schema: a campaign with 3 arms × 5 steps has 15 rows, easy to query and manage.

#### `marketing_campaign_enrollments`

Per-subject record of being in a campaign.

- `id`, `campaign_id`, `client_id`
- `entered_at` (when the engine first enrolled the subject)
- `assigned_arm_code` (sticky for the enrollment)
- `current_step_number` (which step is next or currently processing; 0 if not started)
- `next_step_due_at` (nullable; when the next message should send)
- `status` enum: `active` / `completed` (finished sequence) / `exited_by_conversion` / `exited_by_rule` (exit_condition matched) / `exited_by_consent_withdrawal` / `exited_by_campaign_cancellation` / `exited_by_segment_loss` (only when `entry_mode = re_enter_on_segment_match`; subject left audience) / `paused_with_campaign` / `failed`
- `last_sent_step_id` (FK — the most recent step that delivered to this subject; used for conversion attribution)
- `last_sent_at`
- `conversion_attributed_at`, `conversion_event_id` (FK to §17 `analytics_events`)
- `exit_reason_notes`
- timestamps, soft deletes
- unique on (`campaign_id`, `client_id`) — with a soft-delete-aware compound key so re-enrollment after a prior exit creates a new row when `entry_mode = re_enter_on_segment_match`

#### `marketing_campaign_step_sends`

Append-only log of every send attempt (or skip). One row per (enrollment, step) pair.

- `id`, `enrollment_id`, `step_id`
- `arm_code_used`, `notification_template_id_used` (snapshot — template can be edited later; we want what was sent)
- `channel`
- `scheduled_for`, `sent_at`
- `send_status` enum: `queued` / `sent` / `delivered` / `bounced` / `failed` / `skipped`
- `skip_reason` (when `skipped`: `conditional_rule_failed` / `consent_withdrawn` / `no_template_for_arm` / `outside_send_window` / `subject_quiet_hours` / `channel_unavailable` / `rate_limited`)
- `notification_id` (FK to §18 `notifications` delivery log row, when actually dispatched)
- `opened_at`, `clicked_at` (denormalized from `notifications` for fast per-campaign queries; updated by the §18 open/click webhook handlers)
- `provider_message_id` (carried from §18 for tracing)
- timestamps; **no soft delete** — append-only audit, retention purges via §21 `marketing_events` category

### Audience resolution

The audience for a campaign is whoever currently matches the linked `analytics_segments` record. Segments are materialized in §17 — the campaign engine queries the segment membership efficiently without reconstructing it on every job run.

For `continuous` campaigns: the engine periodically (default every 5 minutes; configurable via `campaign_engine_tick_seconds` brand setting) queries the segment for "subjects in audience without an active enrollment for this campaign" and enrolls them. New segment members get picked up within one tick.

For `scheduled_recurrence` campaigns: the engine fires per recurrence trigger (e.g., monthly cron), snapshots audience membership at that moment, and enrolls each subject.

For `one_time` campaigns: at `starts_at`, the engine snapshots audience membership once, enrolls everyone, then no further enrollments happen (even if new subjects enter the segment later).

### Subject enrollment & step processing

A single `MarketingCampaignEngineJob` runs every tick per brand and does three things in order:

1. **Pick up new enrollments** for each running campaign per its `schedule_type` rules. On enrollment:
   - Check `requires_marketing_consent`: if true, verify the subject has active `marketing_communications` consent (§21). If not, skip enrollment, emit `marketing.subject_skipped_no_consent` analytics event.
   - Evaluate `exit_condition_rules_json` at entry time — if the subject already meets the exit condition (e.g., already deposited), skip enrollment with `marketing.subject_skipped_exit_condition`.
   - Assign `arm_code` via weighted random selection from `ab_arms_json`. Recording uses `random_int` seeded normally — campaigns don't need cryptographic randomness, just uniform distribution.
   - Schedule the first step: compute `next_step_due_at` from step 1's delay + `delay_anchor = from_campaign_entry`.
   - Emit `marketing.campaign_enrolled` analytics event.

2. **Process due steps** for active enrollments where `next_step_due_at <= now()`:
   - Re-check exit conditions (`exit_condition_rules_json` plus the live consent check). If any matches, finalize enrollment with appropriate status, emit corresponding event.
   - Look up the step template for the subject's arm.
   - Evaluate `conditional_send_rules_json` on the step. If rules fail, log a skip in `marketing_campaign_step_sends` with reason and advance to the next step.
   - If rules pass: check send-window + subject quiet hours. If outside window, **delay** by re-scheduling `next_step_due_at` to the next valid send time (don't skip the message just because it's after hours — push it to the next acceptable window).
   - Otherwise dispatch via the §18 notification system using the template + channel. Log the send.
   - Advance `current_step_number`. Compute `next_step_due_at` for the next step based on its `delay_anchor`. If no next step exists, mark enrollment `completed`.

3. **Handle exits driven by external events** — consume the analytics event stream:
   - When `conversion_goal_event_code` fires for a client with an active enrollment, check if it's within `conversion_attribution_window_days` of the enrollment's `last_sent_at`. If yes, mark `exited_by_conversion`, store `conversion_event_id`, emit `marketing.subject_exited_by_conversion`.
   - When `privacy.consent_withdrawn` fires for `marketing_communications` on a client with active enrollments, exit them all with `exited_by_consent_withdrawal`.
   - When a campaign transitions to `cancelled`, exit all its active enrollments with `exited_by_campaign_cancellation`.

The engine is idempotent — re-running a tick after a crash doesn't double-send because each `(enrollment_id, step_id)` has a uniqueness constraint on `marketing_campaign_step_sends`.

### A/B variants — design details

Variant arms are defined campaign-wide via `ab_arms_json` (codes + weights). At enrollment, the subject is assigned to an arm and that assignment is sticky for the life of the enrollment — the same arm code is used for every step.

Per-step variant content lives in `marketing_campaign_step_templates`: for each (step, arm) pair, the admin selects which notification template to send. This gives full freedom to differentiate per arm at every step (different subject line, different body, different CTA, different timing if step delays differ per arm — though v1 keeps delays uniform per step across arms; per-arm timing is a designed-for-later refinement).

Common A/B patterns supported out of the box:
- **Two-arm subject line test** — campaign with 2 arms (`control` 50% / `variant_a` 50%), each step has 2 template variants, the templates differ only in subject line. Per-arm open rate is the comparison.
- **Three-arm CTA test** — 3 arms with templates differing in call-to-action wording or button color. Conversion rate is the comparison.
- **Send-no-send hold-out** — `control` arm with no message (just `skip_reason = conditional_rule_failed` via a rule like `arm = control AND step = 1`) vs `treatment` arm that receives the full sequence. Measures campaign lift vs natural conversion baseline.

For the holdout pattern, the campaign engine logs the skipped send for the control arm so per-arm metrics still compute correctly (control arm has 0 sends, X conversions during attribution window = natural conversion rate baseline).

### Send-window and quiet-hours handling

The §18 notification system already enforces subject quiet hours and brand-level send windows. Campaigns layer one more constraint: an optional per-campaign `send_window_json` (e.g., business hours only for B2B-flavored campaigns).

Precedence (most restrictive wins): subject quiet hours → campaign send_window_json → brand-default send window → time-immediate.

When a send is delayed by these constraints, the engine **shifts** the schedule rather than dropping the message: `next_step_due_at` moves to the next valid time and `marketing_campaign_step_sends.skip_reason` is **not** set (the send hasn't happened yet). On the next tick, the engine reconsiders. This is how the system handles messages scheduled for 3 AM landing during the recipient's morning instead.

### Pacing & throttling

`send_pacing_per_hour` on the campaign caps the number of sends per hour across all enrollments. The engine batches dispatches and uses a token-bucket per (campaign, hour) to enforce. Useful for:
- Managing support spike when a campaign goes out to 50,000 clients at once
- Staying under provider rate limits (e.g., Twilio SMS per-second caps)
- Cost control: spreading sends over a longer window keeps daily provider costs predictable

When throttled, the campaign engine doesn't skip — it queues. Sends that would breach the bucket are deferred to the next hour's bucket. The subject's enrollment status reflects "waiting for send capacity."

### Conversion attribution

On every analytics event ingest (§17), the system checks: is this event's `subject_id` enrolled in any active marketing campaign whose `conversion_goal_event_code` matches? If yes, and if the event falls within `conversion_attribution_window_days` of the enrollment's `last_sent_at`, the campaign engine attributes the conversion:

- Mark enrollment `exited_by_conversion`
- Set `conversion_attributed_at`, `conversion_event_id`, attributing arm = `assigned_arm_code`, attributing step = `last_sent_step_id`
- Emit `marketing.subject_exited_by_conversion` event with arm + step context for downstream analytics

Multi-touch attribution (across multiple campaigns) is **last-touch** in v1: the most recently-sent campaign within the attribution window wins the attribution. Designed-for-later: weighted multi-touch, first-touch, U-shaped, etc.

Conversions outside the attribution window don't credit the campaign but the enrollment still completes naturally through the sequence — the campaign neither claims credit nor exits the subject early.

### Email open and click tracking

For email channel, the §18 notification system supports open and click tracking when the channel provider does (SendGrid, Mailgun, Postmark all do):

- **Open tracking** — a 1×1 transparent tracking pixel embedded in HTML emails; hit triggers a provider webhook → §18 marks `opened_at` on the `notifications` row
- **Click tracking** — links in the email are rewritten by the provider to redirect through their tracker; clicks fire webhooks → §18 marks `clicked_at` and records which URL was clicked
- The campaign step send log denormalizes `opened_at` and `clicked_at` from the linked notification row for fast per-campaign rollup queries

For SMS/WhatsApp/Telegram: delivery tracking only. Clicks can be tracked if the message contains a shortened tracked link routed through a brand redirector (`https://r.{brand}.com/abc` → log click → 302 redirect to destination), which the §18 channel providers can be configured to apply. Designed-for-later for v1: SMS/WhatsApp messages don't auto-wrap links.

Push and in-app: native event tracking from the client SDKs (§17 client-side analytics SDK already in place) — opens are mapped to `marketing.message_opened` events with the notification reference.

### Consent & opt-out propagation

Marketing campaigns honor §21 `marketing_communications` consent strictly:

- Enrollment requires active consent (unless `requires_marketing_consent = false`)
- When a subject withdraws consent mid-campaign, **all** their active enrollments exit immediately with `exited_by_consent_withdrawal` — the engine consumes the `privacy.consent_withdrawn` event from §17
- The one-click unsubscribe link in marketing emails (per §21 consent management `source: email_link`) maps to a portal route that withdraws `marketing_communications` consent → which then propagates exits to all campaigns

This means a single unsubscribe action cleanly removes the subject from every campaign across the brand, with audit trail.

### Admin panel

A `Marketing` cluster:

- **Campaigns** — list with status, audience size, current enrollments, conversion rate, last activity; filter by status / type / segment
- **Campaign Builder wizard** (multi-step Filament form):
  1. Basics — name, description
  2. Audience — segment picker with live count preview from §17
  3. Schedule — schedule_type, start/end dates, send window, pacing, recurrence config if applicable
  4. Sequence — step builder (drag-drop to reorder, per-step: delay + anchor, channel, template picker, conditional send rules using the RuleBuilder from §11, exit-on-send flag)
  5. A/B Configuration — toggle, arm definition with weights, per-step per-arm template assignment in a matrix view
  6. Exit & Conversion — exit_condition_rules_json (RuleBuilder), conversion_goal_event_code (autocomplete from §17 event definitions), attribution window
  7. Consent & Compliance — requires_marketing_consent toggle (with legal_basis_justification required if false)
  8. Review — full summary, send a test message to a test subject, activate (requires step-up per §22 — `marketing_campaign_activate` added to sensitive_operations registry)
- **Campaign Detail** — live dashboard with per-step funnel (sent → opened → clicked → converted), per-arm comparison side-by-side with delta percentages, top exit reasons, recent sends + recent conversions
- **Enrollment Inspector** — for a given client, all campaign enrollments past and present; for a given campaign, all enrollments with filtering by status / arm
- **A/B Performance** — when a campaign has A/B enabled, a dedicated comparison view: open rate, click rate, conversion rate per arm with sample size; surfaces statistical-significance approximation as a coarse indicator (v1 displays raw percentages + sample sizes; statistical significance helpers are designed-for-later)
- **Audit log** filtered to campaign events — every activation, pause, cancel, edit-during-running

### API surface

`/api/admin/marketing/*` (admin only — no portal API for campaigns; clients see only the resulting messages via §18):

- `GET /campaigns`, full CRUD; `POST /campaigns/{id}/activate` (step-up required); `POST /campaigns/{id}/pause`, `POST /campaigns/{id}/resume`, `POST /campaigns/{id}/cancel`
- `GET /campaigns/{id}/steps`, full CRUD; `POST /campaigns/{id}/steps/{stepId}/test-send` (send to a specific admin user as preview)
- `GET /campaigns/{id}/enrollments` with status + arm filters
- `GET /campaigns/{id}/metrics` (sends/opens/clicks/conversions per arm + per step)
- `POST /campaigns/{id}/manual-enroll` (admin override — enroll a specific client even if outside the audience; logged with reason)
- `POST /campaigns/{id}/manual-exit` (admin override — exit a specific subject; logged with reason)

### Analytics events (added to §17 taxonomy)

Under `marketing.*`:
- `marketing.campaign_created`, `marketing.campaign_activated`, `marketing.campaign_paused`, `marketing.campaign_resumed`, `marketing.campaign_cancelled`, `marketing.campaign_completed`
- `marketing.campaign_enrolled` (with `arm_code`)
- `marketing.subject_skipped_no_consent`, `marketing.subject_skipped_exit_condition` (at enrollment time)
- `marketing.message_scheduled`, `marketing.message_sent`, `marketing.message_skipped` (with reason), `marketing.message_failed`
- `marketing.message_opened`, `marketing.message_clicked`
- `marketing.subject_exited_by_conversion` (with `arm_code`, `step_number`, `time_since_last_send_seconds`)
- `marketing.subject_exited_by_rule`, `marketing.subject_exited_by_consent_withdrawal`, `marketing.subject_exited_by_campaign_cancellation`
- `marketing.enrollment_completed` (finished sequence without conversion)
- `marketing.ab_test_significance_reached` (informational, when sample size + delta cross a heuristic threshold; designed-for-later as a real stat test)

These events are themselves consumable by **other** campaigns. A campaign can target "subjects who received campaign X but didn't convert" by building a segment in §17 from `marketing.subject_exited_by_conversion = false AND marketing.message_sent.campaign_id = X` — recursion-by-design.

### Rule Engine attributes (registered with §11)

- `client.in_active_campaign(campaign_id)` (boolean)
- `client.in_active_campaign_count` (integer — useful for "skip if already in 3+ active campaigns" anti-fatigue rules)
- `client.received_campaign_message(template_code, window_days)` (boolean)
- `client.last_marketing_message_at` (timestamp; for fatigue checks across campaigns)
- `client.opened_campaign_message(campaign_id, step_number)` (boolean)
- `client.clicked_campaign_message(campaign_id, step_number)` (boolean)
- `client.converted_campaign(campaign_id)` (boolean)

Notification triggers (§18) outside of marketing campaigns can use these to avoid double-bombarding — e.g., a transactional reminder might skip when the client received another marketing message in the last 24 hours.

### Integrations recap

- **§11 Rule Engine** — exit conditions, conditional sends; new attributes for downstream rules
- **§17 Analytics** — segments define audiences; events define conversion goals; campaign events become first-class analytics events themselves (recursion supported)
- **§18 Notifications** — actual delivery layer; templates, channels, providers, quiet hours, open/click tracking
- **§20 Bonuses** — campaigns can include bonus offers (template body references a promo code from §20); a `bonus_grants.created` event can be a conversion goal; campaigns are a natural promotion channel
- **§21 Consent** — `marketing_communications` consent gates enrollments; withdrawal mid-campaign exits; one-click unsubscribe routes through consent withdrawal
- **§22 2FA** — `marketing_campaign_activate` added to seeded `sensitive_operations` registry (mass-send guardrail); editing a running campaign also requires step-up
- **§23 Duplicate Detection** — campaigns explicitly excluded for merged-duplicate clients (the surviving primary client carries forward the enrollment; the merged client's enrollments are migrated to the primary or marked as `exited_by_merge` per admin choice during the merge wizard)
- **§30 Cross-Cutting** — `marketing_campaign_step_sends` is append-only audit; campaign activation audit-logged; engine job is brand-aware (`BrandAwareJob`)

### Out of scope (for v1, designed-for-later)

- **Push notification campaigns** — push is in §18's channel list but v1 marketing campaigns don't target push; the channel needs more device-token plumbing first
- **Behavioral triggered campaigns at fine event granularity** ("when client views page X for 30+ seconds, send Y within 5 minutes") — beyond rule-based eligibility checking at the segment level, real-time event-stream-driven campaigns need an event-streaming architecture that's out of scope; can be approximated via §17 segments that update on event ingest
- **Cross-channel branching** ("if email opens, send SMS later; if not, send a second email") — v1 sequences are linear with per-step conditional send; branching paths are designed-for-later
- **A/B test statistical significance helpers** — v1 displays raw percentages + sample sizes; proper significance testing (chi-squared, Bayesian methods) with auto-declared winners is designed-for-later
- **Multi-touch attribution beyond last-touch** — weighted MTA, first-touch, U-shaped, etc.
- **Predictive audience generation** — ML-based "subjects likely to convert" segments are out of scope; segments are explicitly rule-defined in §17
- **Per-arm timing** — A/B arms share step delays in v1; testing "same message Day 3 vs Day 5" requires manually building two campaigns
- **Suppression lists separate from consent** — v1 suppresses purely via §21 consent; hard-bounce / complaint suppression is delegated to provider-side handling (SendGrid bounce list, etc.) without a CRM-side mirror table
- **Campaign cost tracking and budgets** — estimating SMS/email costs per send and setting per-campaign budget caps is designed-for-later; for v1, brands manage spend via provider-side dashboards

---

## 26. Customer Support — Tickets

Two supported modes, picked **per brand** at configuration time:

1. **External** — fully outsource ticketing to Zendesk, Freshdesk, or another vendor. The CRM acts as a thin presentation + sync layer; the external system is the source of truth.
2. **Native** — built-in ticketing inside the CRM, with conversation threads, assignment, SLAs, macros, internal notes, and CSAT surveys. The CRM is the source of truth; no external service involved.

Brand A can use Zendesk while Brand B uses native within the same deployment. The admin panel and client portal present a **consistent UX regardless of mode** — agents don't have to learn two systems based on which brand they're working in, clients don't see a different support page depending on the brand.

The mechanism follows the established pattern: a `SupportProvider` interface with multiple implementations (`ZendeskSupportProvider`, `FreshdeskSupportProvider`, `NativeCrmSupportProvider`), brand picks one, credentials per brand. Same shape as PSP (§13), KYC (§12), telephony (§7), notifications (§18), compliance screening (§24).

### Provider abstraction

```
interface SupportProvider {
    public function createTicket(SupportSubject $subject, TicketInput $input): TicketResult;
    public function getTicket(string $externalRef): TicketDetails;
    public function listTicketsForSubject(SupportSubject $subject, ListOptions $opts): array;
    public function addMessage(string $externalRef, MessageInput $input): MessageResult;
    public function updateStatus(string $externalRef, TicketStatus $newStatus, ?string $reason): UpdateResult;
    public function assignAgent(string $externalRef, ?AgentReference $agent): UpdateResult;
    public function getAgents(): array;        // for assignment dropdown
    public function getCategories(): array;    // for category dropdown
    public function getPriorities(): array;    // provider's priority levels normalized
    public function handleWebhook(Request $request): WebhookResult;  // returns normalized SupportEvent
    public function getDeepLinkUrl(string $externalRef, AgentReference $agent): ?string;  // SSO link for "Open in Zendesk"
    public function capabilities(): array;
}
```

The provider returns DTOs; a `HandleSupportEvent` action persists them — same pattern as KYC. The provider never mutates database state directly.

### Local snapshot table (shared between modes)

Regardless of mode, the CRM maintains a `support_tickets` table for fast admin queries, dashboards, activity timeline integration, and analytics. In external mode the table is a **synced snapshot**; in native mode it's the **primary store**.

`support_tickets`:
- `id`, `brand_id`, `subject_type` (`client` / `lead`; usually client), `subject_id`
- `external_provider_code` (`zendesk` / `freshdesk` / `null` for native)
- `external_ticket_id` (the external system's ID; null for native; indexed for webhook lookup)
- `subject` (ticket title, copied from the conversation's first message)
- `status` enum: `new` → `open` → `pending_agent` → `pending_client` → `on_hold` → `resolved` → `closed` → `reopened` (state machine; matches Spatie pattern)
- `priority` enum: `low` / `normal` / `high` / `urgent`
- `category` (string — admin-configurable; sales / billing / technical / kyc / compliance / partner / other; admins can add per brand)
- `assigned_to_user_id` (CRM admin user; null = unassigned)
- `assigned_team_id` (alternative — assigned to a team; auto-routed within team via round-robin)
- `language_code` (detected from subject's locale; agents can filter)
- `created_at`, `first_response_at`, `last_message_at`, `last_activity_at`, `resolved_at`, `closed_at`
- `sla_first_response_due_at`, `sla_resolution_due_at` (computed at creation per `support_sla_configurations`)
- `sla_first_response_breached`, `sla_resolution_breached` (bool, set when breach occurs)
- `csat_score` (1–5 nullable; recorded from post-resolution survey)
- `csat_comment` (nullable text)
- `tags_json` (admin-tagged for reporting)
- `metadata_json` (provider-specific fields; e.g., Zendesk custom field values mirrored here for visibility)
- `last_synced_at` (external mode only)
- timestamps, soft deletes

`support_ticket_messages` — the conversation thread:
- `id`, `ticket_id`
- `author_type` enum: `client` / `user` (CRM admin) / `system` (auto-generated)
- `author_id`
- `body_text`, `body_html` (both, for fidelity; HTML for inline images / formatting)
- `is_internal_note` (bool — only visible to agents, never to client; used by all modes including external when supported)
- `attachment_media_ids_json` (FKs to spatie/laravel-medialibrary uploads)
- `external_message_id` (the external system's message ID, when external mode)
- `delivered_at`, `read_at` (when applicable per channel)
- timestamps; **no soft delete** — message history is immutable audit; retention via §21 `client_communications` category

In **external mode**, the CRM does NOT store full message bodies by default — only summary metadata (count, last_message excerpt for the list view). The external system is the source of truth for message content. A brand-configurable `mirror_message_bodies` flag enables full mirroring when desired (for offline access, unified search, regulatory archival). When enabled, message bodies sync via webhook and store in the same table; the source of truth remains the external system.

### External mode (Zendesk + Freshdesk)

#### Configuration

`support_configurations` table (per brand):
- `id`, `brand_id`
- `mode` enum: `external_zendesk` / `external_freshdesk` / `native`
- `credentials_encrypted_json` (when external — API token, subdomain, OAuth refresh token for SSO)
- `settings_json`:
  - `default_priority`, `default_category`
  - `mirror_message_bodies` (bool, default false)
  - `auto_create_user_on_first_ticket` (bool — create the corresponding Zendesk/Freshdesk user automatically when a CRM client submits their first ticket)
  - `custom_field_mappings_json` — map CRM client attributes (brand, verification_level, kyc_status, balance, country) to the external system's custom fields so agents see them as Zendesk/Freshdesk sidebar values
  - `agent_sync_strategy` — `pull_on_demand` / `nightly_sync` / `webhook_driven`
  - `default_assignment_team_external_id` (where new tickets land in the external system)
- `webhook_endpoint_path` (computed — `/webhooks/support/{provider}/{brand_slug}`)
- timestamps, soft deletes

#### Ticket creation flow (external mode)

1. Client submits ticket via portal (or admin creates on client's behalf) → `CreateSupportTicketAction` invoked
2. Action calls `SupportProvider::createTicket()` → adapter:
   - If client doesn't yet have an external user record (no `external_user_id` in their `client_external_refs` per provider), creates one via the provider's API using client's email + name as identity; stores the returned external user ID
   - Creates the ticket in the external system with the client as requester, subject, body, attachments, brand custom field, etc.
   - Returns `TicketResult` with `external_ticket_id`
3. `support_tickets` row created locally with `external_provider_code` set + `external_ticket_id` returned
4. First message stored in `support_ticket_messages` (body excerpt; full body mirrored only if `mirror_message_bodies = true`)
5. `support.ticket_created` event emitted (§17 analytics) + admin notification per §18

#### Webhook sync (external → CRM)

Each external provider has a webhook receiver at `/webhooks/support/{provider}/{brand_slug}` (per-brand path because different brands may use different provider accounts even on the same provider). The §3 `app-webhooks` container handles intake; `worker-webhooks` processes async.

On webhook receipt:
1. Signature verification per provider (Zendesk: HMAC; Freshdesk: shared secret)
2. Parse payload into normalized `SupportEvent` via `SupportProvider::handleWebhook()`
3. Event types handled: `ticket_created` (rare — usually CRM-initiated), `ticket_updated` (status, assignment, priority, category change), `message_added` (agent reply or client reply), `ticket_resolved`, `ticket_closed`, `ticket_reopened`, `csat_received`
4. `HandleSupportEvent` action updates the local `support_tickets` snapshot + appends to `support_ticket_messages` if mirroring is on
5. Downstream effects fire (client notification if agent replied, agent notification if client replied, activity log entry per §7, analytics event)

Webhooks are the primary sync mechanism. A nightly `SupportReconciliationJob` (per brand × provider) pulls all tickets updated in the last 48 hours as a safety net — webhooks miss occasionally, and reconciliation catches drift.

#### SSO deep-linking (agents)

In the admin panel, every external-mode ticket has an "Open in {Provider}" button that fires `SupportProvider::getDeepLinkUrl()`. The adapter returns a signed-URL or OAuth-bridged URL that logs the agent into the external system pre-positioned on this specific ticket.

For Zendesk: uses Zendesk SSO with JWT-based session token where the agent's CRM email maps to a Zendesk agent identity. For Freshdesk: similar OAuth-bridged flow. The agent works the ticket in the external system; their actions flow back via webhook.

When SSO is configured, CRM admin sessions for agents flow seamlessly into the support tool. Without SSO configured, the deep link falls back to a "you'll need to log into {Provider}" message.

#### Agent identity mapping

`support_agent_mappings` table — maps CRM users to external agent IDs:
- `id`, `brand_id`, `user_id` (CRM admin), `provider_code`, `external_agent_id`, `last_sync_at`
- timestamps

Populated by the agent sync job (runs nightly or webhook-driven depending on settings). Used when assigning tickets in CRM → cascade the assignment to the external system; and when displaying assignee in the CRM (resolve external agent ID back to CRM user).

If a CRM user doesn't have a corresponding external agent, ticket display shows the raw external agent name from the webhook payload and admin can configure the mapping in the support config page.

### Native mode (full ticketing in CRM)

When `support_configurations.mode = native`, the CRM is the source of truth. `NativeCrmSupportProvider` implements the `SupportProvider` interface using local database tables — no external API calls.

Native mode is feature-complete for typical broker support workloads but deliberately doesn't try to replicate every Zendesk feature.

#### What native mode includes

- Ticket creation from portal + admin
- Full conversation thread (client messages + agent responses + internal notes)
- State machine (`new` → `open` → `pending_agent` → `pending_client` → `on_hold` → `resolved` → `closed` → `reopened`)
- Priority + category + tags
- Manual assignment (to agent or team)
- Auto-assignment rules (Rule Engine — by category, language, client's verification level, time of day, agent availability)
- Round-robin within a team
- SLA tracking (first response time + resolution time, configurable per `(priority × category)`)
- Internal notes (visible to agents, never to clients)
- File attachments (via spatie/laravel-medialibrary; reuses §12 storage infrastructure)
- Macros — admin-defined canned responses with template variables (`{client.first_name}`, `{ticket.subject}`, etc.) — agent applies with one click
- Auto-close stale tickets (no activity for N days in `pending_client` → auto-close with notification)
- CSAT survey post-resolution (one-click 1–5 rating + optional comment, delivered via §18 email + portal banner)
- Email-to-ticket (incoming emails to `support@{brand-domain}` create tickets; reply emails append to existing thread via the email's In-Reply-To header — uses a mailbox-watching job in `worker-default`)

#### What native mode deliberately doesn't include

These are designed-for-later or alternative-tool concerns:
- **Knowledge base / self-service articles** — out of scope; brands using native who need this can integrate a separate KB tool (Document360, GitBook, Notion-as-public-docs)
- **Chatbot / AI auto-responses** — designed-for-later; the architecture supports adding an `AiAutoResponderProvider` interface later
- **Multi-channel ingestion beyond email** (Twitter, Facebook DMs, Instagram, WhatsApp Business, web chat) — out of scope for v1 native; brands needing this should use Zendesk/Freshdesk (which handle these natively)
- **Advanced workflow automations** beyond auto-assignment + auto-close (e.g., "if SLA-breached AND priority=high → escalate to manager") — designed-for-later via Rule Engine + new automation triggers
- **Live chat** — separate concern; brands can integrate Intercom/Tawk/LiveChat as a parallel channel that creates tickets in native mode via webhook
- **Detailed workforce-management reports** — basic metrics only (volume, SLA compliance, CSAT, agent throughput); advanced analytics (heat maps, scheduling forecasts, agent quality scores) are designed-for-later

#### Auto-assignment rules

`support_assignment_rules` (per brand):
- `id`, `brand_id`, `name`, `priority`
- `eligibility_rules_json` (Rule Engine — which tickets this rule applies to)
- `assignment_strategy` enum: `round_robin_team` / `direct_agent` / `least_loaded_in_team` / `language_match` / `category_specialist`
- `target_team_id` (when team-based)
- `target_user_id` (when direct)
- `fallback_team_id` (if primary target has no available agents)
- `is_active`
- timestamps, soft deletes

When a ticket is created in native mode, `AssignSupportTicketAction` walks active assignment rules in priority order, picks the first matching rule, applies the strategy, and assigns. Failures fall through to "unassigned" + admin notification.

#### SLA configuration

`support_sla_configurations` (per brand × priority × category):
- `id`, `brand_id`, `priority`, `category_code` (nullable — applies to all categories if null)
- `first_response_target_minutes`
- `resolution_target_minutes`
- `business_hours_only` (bool — clock pauses outside business hours)
- `business_hours_definition_json` (per-brand, per-jurisdiction-optional: day-of-week ranges + holiday calendar reference)
- timestamps

Sample seeded defaults at install:

| Priority | First Response | Resolution |
|---|---|---|
| Urgent | 15 min | 2 hours |
| High | 1 hour | 8 hours |
| Normal | 4 hours | 2 business days |
| Low | 1 business day | 5 business days |

A `MonitorSupportSlaJob` runs every 5 minutes:
- Identifies tickets approaching SLA breach (e.g., 80% of target elapsed) → warning notification to assignee + manager
- Identifies breached tickets → escalation notification to manager, ticket flagged as breached in the snapshot

#### Macros

`support_macros` (per brand):
- `id`, `brand_id`, `name`, `category`, `is_active`
- `subject_template`, `body_template` (with `{variable}` placeholders interpolated against ticket + client context)
- `actions_json` — array of side-effects when applied: set status to X, set priority to Y, add tag Z, assign to agent A, set custom field, internal-note-only flag
- `eligibility_rules_json` (when this macro is available — admins can scope macros by category, agent role, ticket status)
- timestamps, soft deletes

When agent applies a macro: render templates with current context, present in the reply composer pre-filled, agent can edit before sending, side-effects apply on send.

#### CSAT (Customer Satisfaction Score)

When a ticket transitions to `resolved`:
- After `csat_survey_delay_minutes` (default 60 to give client time to verify the resolution worked), send CSAT survey notification (§18) via the channel matching client's preference (typically email)
- Survey contains 1–5 star rating + optional comment + "reopen this ticket if it wasn't fully resolved" link
- Response captured to `support_tickets.csat_score` + `csat_comment`
- Reopen link triggers ticket state `reopened`
- Survey expires after 14 days (configurable); after expiry, no score recorded

CSAT metrics feed admin reporting + analytics events.

#### Email-to-ticket

For brands using native mode, an `EmailIngestionJob` runs per brand in `worker-default`, watching the brand's configured `support_inbox_imap` mailbox:
- For new emails: parse sender → match to client by email, fallback to lead, fallback to "unknown" requester (admin reviews and manually links if legitimate)
- Subject + body become the ticket; attachments uploaded via medialibrary
- Reply emails (matched via `In-Reply-To` header → original message_id) append to the existing thread

The mailbox is configured per brand via `support_configurations.settings_json.imap_host`, `imap_username`, `imap_password_encrypted`. Designed-for-later: replacing IMAP polling with provider-side webhook ingestion (SendGrid Inbound Parse, Postmark Inbound).

### Portal experience (client side, both modes)

A **Support** section in the client portal with consistent UX regardless of which mode the brand uses:

- **My tickets** — list of tickets with status badge, last update timestamp, link to detail
- **Submit new ticket** — form with subject, category dropdown, priority (limited choices for clients — typically "normal" + "urgent"), message body, attachments
- **Ticket detail** — full conversation thread (client messages + agent replies; internal notes never visible); ability to reply, upload attachments, mark as resolved on their end

In **external mode**, the ticket detail page can optionally redirect to the provider's hosted portal (Zendesk Help Center, Freshdesk Customer Portal) with SSO, OR render the conversation natively in the CRM portal using mirrored messages. The brand chooses per `support_configurations.settings_json.portal_display_mode`:

- `crm_native` — render in CRM portal using mirrored data (requires `mirror_message_bodies = true`)
- `provider_redirect` — redirect to provider's hosted portal with SSO token
- `provider_embed` — iframe the provider's customer portal inside the CRM portal layout

In **native mode**, ticket detail renders directly from local data — no redirect, no iframe needed.

The portal UI is identical in shape regardless of mode — clients submitting a ticket don't perceive any architectural difference. The only visible variation is the `portal_display_mode` for external — and even then, only the message-thread sub-section, with the rest of the page (header, navigation, ticket meta) consistent.

### Admin experience (agent side, both modes)

**Tickets resource** in the admin panel:

- List view: filterable by status, priority, category, assignee, SLA state, brand, age, has-unread-messages; saved-filter shortcuts ("My open tickets", "SLA breaching today", "Unassigned high-priority")
- Detail view (consistent across modes):
  - Header: ticket meta (number, status, priority, category, assignee, SLA timers if applicable, CSAT if resolved)
  - Conversation thread: all messages chronologically (mirrored in external mode if `mirror_message_bodies=true`; else only excerpts with a "Open in Provider" prompt)
  - Internal notes section: agents can leave notes invisible to client
  - Reply composer: text + attachments + apply-macro dropdown (native) / agent-types-directly (external)
  - Sidebar: client profile snapshot (verification level, balance, country, recent activity from §7, open compliance alerts from §24, current restrictions from §21)
  - Actions: change status, change priority, change category, reassign, add tag, link to a §24 compliance case
  - External-mode adds: "Open in {Provider}" deep link, "Mirror full thread now" admin action (force-refresh from external)
- Per-client tab: tickets history visible on every client detail page

**Tickets cluster** beyond the resource:
- **Macros** (native only) — admin CRUD for canned responses
- **Assignment rules** (native only) — admin CRUD
- **SLA configurations** (native only)
- **Categories** (both) — admin defines the catalog
- **Mailbox monitor** (native, when email-to-ticket enabled) — IMAP connection health
- **External provider health** (external mode) — last successful sync, webhook recency, reconciliation status
- **CSAT dashboard** (native) — distribution histogram, trend over time, drill-down by category/agent
- **Reports** — ticket volume by category/agent/period, SLA compliance, average time to first response and resolution, reopen rate, CSAT trends

### Activity timeline integration (§7)

Every support ticket event surfaces in the client's activity timeline (§7) as an entry:
- Ticket created
- Status changed
- Agent replied
- Client replied
- SLA breached
- Resolved
- CSAT score received

This makes support activity visible alongside calls, notes, and other client interactions — the agent reviewing a client's profile sees a unified history. Activity entries link to the ticket detail.

### Notifications

Templates seeded under a new `support` notification category:
- `support.ticket_created` (client confirmation; agent notification per assignment)
- `support.agent_replied` (client notification, with reply excerpt and ticket link)
- `support.client_replied` (agent notification, internal)
- `support.ticket_assigned_to_you` (agent notification)
- `support.sla_first_response_at_risk`, `support.sla_first_response_breached` (assignee + manager)
- `support.sla_resolution_at_risk`, `support.sla_resolution_breached`
- `support.ticket_resolved` (client notification with CSAT survey link in native mode; or external system handles it in external mode)
- `support.csat_received` (admin / manager visibility)
- `support.ticket_reopened`
- `support.stale_ticket_auto_closed` (client + agent)
- `support.compliance_restricted_ticket_interaction` (admin alert when an agent tries to respond to a client under tipping-off restriction per §24)

The `support` category is treated as **transactional** (legitimate-interest service comms per §21) — clients can't opt out of receiving notifications about their own tickets. They can opt out of CSAT surveys specifically (CSAT is the only marketing-flavored part of support notifications).

### Analytics events (added to §17 taxonomy)

Under `support.*`:
- `support.ticket_created` (with category, priority, channel)
- `support.ticket_first_response_sent` (with response_time_seconds)
- `support.ticket_status_changed` (old → new)
- `support.ticket_assigned`, `support.ticket_reassigned`
- `support.message_sent_by_agent`, `support.message_sent_by_client`, `support.internal_note_added`
- `support.ticket_resolved` (with resolution_time_seconds)
- `support.ticket_reopened`
- `support.ticket_closed`
- `support.csat_received` (with score)
- `support.sla_first_response_breached`, `support.sla_resolution_breached`
- `support.macro_applied` (native; with macro_id)
- `support.external_sync_failed` (external mode; surface to ops)

These feed admin reporting, the Rule Engine attributes below, and can themselves be referenced as conversion goals for marketing campaigns (§25 — e.g., a campaign targeting clients who recently submitted billing-category tickets to invite them to a satisfaction interview).

### Rule Engine attributes (registered with §11)

- `client.open_ticket_count`, `client.open_ticket_count_by_category(cat)`
- `client.has_open_high_priority_ticket`
- `client.last_ticket_submitted_at`, `client.last_ticket_resolved_at`
- `client.average_csat_score(window_days)` (across recent tickets)
- `client.had_ticket_in(category, window_days)` (boolean)
- `client.unresolved_ticket_aging_days` (oldest open ticket's age)

Used in:
- Marketing campaigns (§25) — skip clients with unresolved high-priority tickets ("don't market to someone who's mad at us")
- Bonus eligibility (§20) — don't reward clients with active billing disputes
- KYC auto-verification (§12) — flag for review if compliance-category ticket is open
- Compliance (§24) — `client.had_ticket_in('compliance', 90)` factors into risk scoring
- Notification triggers — suppress non-essential outreach during active high-priority tickets

### Compliance interaction (§24)

When a client has `tipping_off_restricted = true` (per §24), the support system enforces communication restrictions:
- Agents see a prominent banner on the ticket detail page: "this client is under compliance review — coordinate with compliance before responding"
- The reply composer is disabled until a compliance officer explicitly clears the ticket for response or assigns it to a compliance-cleared agent
- Auto-replies (auto-acknowledgments, status-change notifications, CSAT survey) are suppressed
- `support.compliance_restricted_ticket_interaction` event fires if anyone attempts to bypass

When a support ticket reveals compliance-relevant information (client mentions suspicious activity, regulatory inquiry, etc.), the agent can **escalate to a §24 compliance case** via a dedicated action — creates the case with the ticket linked as evidence, applies tipping-off restriction if appropriate, audit-logged. The case-to-ticket linkage works both ways: a compliance case's evidence section lists any linked tickets.

### GDPR interaction (§21)

Support data participates in the standard §21 flows:
- **DSAR export** — `support_tickets.json` and `support_ticket_messages.json` included in the client's DSAR archive (mirrored thread content when available; for external mode without mirroring, the DSAR references the external provider and notes that full message history should also be requested from the provider per the brand's DPA arrangement)
- **Right to erasure** — on partial erasure: PII fields on ticket bodies (client name, email mentions, payment details) are scrubbed via the same `PiiAttributeScrubber` from §3 Observability; ticket structure (status, timestamps, category, resolution outcome) is retained for regulatory audit per the §21 `client_communications` retention category; on final erasure after retention window: full delete
- **Retention** — `client_communications` category (default 3 years from closure) governs ticket retention; admins can configure per-brand
- **Consent** — CSAT surveys respect `marketing_communications` consent (it's a soft-marketing touch); other support notifications are legitimate-interest service comms and always-on

### API surface

**Portal API** — `/api/portal/support/*`:
- `GET /tickets` (paginated list of own tickets)
- `GET /tickets/{id}` (detail with messages if mode allows)
- `POST /tickets` (create new — adapter handles provider-specific creation)
- `POST /tickets/{id}/messages` (reply)
- `POST /tickets/{id}/resolve` (client marks resolved)
- `POST /tickets/{id}/reopen` (client reopens within reopen window)
- `POST /tickets/{id}/csat` (submit satisfaction score + comment)
- `GET /support/categories` (visible categories for new ticket form)

**Admin API** — `/api/admin/support/*`:
- Full CRUD on tickets, messages, internal notes
- Assignment endpoints
- Status change endpoints
- Macros CRUD (native)
- Assignment rules CRUD (native)
- SLA configurations CRUD (native)
- `GET /external-health` (external mode sync status)
- `POST /tickets/{id}/escalate-to-compliance-case` (links to §24)
- `POST /tickets/{id}/sync-from-external` (admin force-sync, external mode)

### Roles & permissions

New roles seeded for support:
- `support_agent` — view + reply to assigned tickets, view unassigned tickets in their team queues, apply macros, change status within bounds (can't close on behalf of client without explicit resolved-state)
- `support_lead` — agent permissions + reassign within team, bulk actions, edit macros, view all tickets in their team's scope
- `support_manager` — lead permissions + cross-team visibility, edit SLA configs, edit assignment rules, view all reports, edit support_configurations

Existing roles `compliance_officer` and above (§24) have read access to tickets when linked to a compliance case but cannot reply to clients on those tickets directly (must coordinate with support team — enforced by the tipping-off restriction mechanism).

### Phase 1 wiring

Support tickets is a moderate-scope feature that lands relatively late in Phase 1 because it depends on so many other systems being in place (clients, activities, notifications, Rule Engine, analytics, compliance, GDPR). Added as Phase 1 step 24, between Compliance & Risk Monitoring and Marketing Campaigns — but ordering can flex if a brand has tight support-launch requirements; the abstraction is independent enough to build in parallel with Marketing.

### Integrations recap

- **§3 deployment topology** — external-mode webhooks go to `app-webhooks` and process in `worker-webhooks`; native mode email ingestion runs in `worker-default`; CSAT survey delivery and stale-ticket auto-close in `worker-default`
- **§7 Activities** — every ticket event surfaces in the timeline
- **§11 Rule Engine** — auto-assignment rules, SLA monitoring, macro eligibility, downstream rule attributes
- **§12 KYC** — KYC-related tickets can link to current KYC submission; KYC agents can escalate within a single ticket thread
- **§17 Analytics** — support events; tickets feed conversion goals for §25 marketing
- **§18 Notifications** — all support notifications use the existing channel infrastructure; `support` is a new template category
- **§21 GDPR** — tickets participate in DSAR exports, erasure with PII scrubbing, retention enforcement
- **§22 2FA** — no new sensitive operations beyond what's already covered; if a support agent needs to perform a sensitive action on behalf of a client (e.g., approve a withdrawal during a support call), they use the existing step-up flow on that action
- **§24 Compliance** — tipping-off restriction enforced; escalate-to-compliance-case action; risk-scoring factors in support history
- **§25 Marketing** — support events as conversion goals; Rule Engine attributes for suppression
- **§27 Runtime Health** — support providers (Zendesk, Freshdesk) registered as health-checked providers in the System Status dashboard; native mode's IMAP mailbox health is monitored similarly
- **§30 Cross-Cutting** — support audit log captures all message + status + assignment changes; tickets soft-delete with cascade behavior

### Out of scope (for v1, designed-for-later)

- **AI-assisted draft responses / co-pilot for agents** — designed-for-later via an `AgentAssistProvider` interface that wraps LLM calls; no implementation in v1
- **Customer-facing chatbot** — out of scope; alternative tools exist (Intercom Fin, ChatBot.com) for brands that want this
- **Native live chat** — out of scope; native mode focuses on async ticketing; brands wanting live chat use Intercom/LiveChat/Tawk as a parallel channel
- **Multi-channel ingestion** (Twitter, FB Messenger, Instagram, WhatsApp Business, web chat widgets) in native mode — out of scope; brands needing these use external providers
- **Knowledge base / self-service article publishing** — out of scope in v1; external KB tools recommended
- **Voice-call ticketing integration** — beyond linking a §7 call to a ticket manually, deep voice-to-ticket integration is out of scope
- **CSAT alternatives** — only 1-5 star with optional comment in v1; NPS-style surveys, post-resolution interviews, video feedback are designed-for-later
- **Mid-thread provider migration** — switching a brand from Zendesk to native (or vice versa) mid-flight isn't supported in v1; the migration would require manual export-import outside the CRM. Switching at brand-config time only takes effect for new tickets going forward; existing tickets stay with their original provider until closed
- **Provider-agnostic SLA monitoring for external mode** — in external mode, the CRM mirrors the provider's SLA tracking but doesn't compute its own; brands that want unified SLA reporting across multiple support providers (rare) need to handle that externally

---

## 27. Runtime Health, Instance Monitoring & In-App Observability

Two layers of observability, each serving a distinct audience:

1. **External observability** (§3 Sentry + New Relic) — for the engineering on-call. Deep traces, error grouping, infrastructure metrics, alert routing. Used to investigate production incidents.
2. **In-app observability** (this section) — for the **admin / operations team** working in Filament. The question they answer: "Is everything working right now, and where is it broken?" — visible from inside the admin panel without needing access to Sentry or NR.

Both layers feed off the same underlying telemetry but present it for different audiences. An admin who sees a red "Trading Platforms / MT4 (Brand X)" card on the System Status page knows immediately why account opens are failing for that brand — they don't need to log into NR or wait for an engineer.

### Components

1. **Health check endpoints** — Kubernetes liveness/readiness probes + a deep-diagnostic admin-only endpoint
2. **Container heartbeat tracking** — every running container reports itself; admins see the live fleet
3. **Scheduled task tracking** — every Laravel scheduled job logs start/end/result; admins see which schedules ran and when
4. **Provider health snapshots** — per-provider rolling state (last success, error rate, p95 latency) for every PSP, KYC, trading platform, and notification channel
5. **Queue health metrics** — per-queue depth, throughput, failed-job count
6. **System Status dashboard** — Filament-rendered aggregate view + drill-downs

### Health check endpoints

Use `spatie/laravel-health` for the check framework — pluggable, cacheable, with HTTP endpoint baked in. Three endpoints with different audiences and cost profiles:

#### `/health/live` — Kubernetes liveness

Lightweight: returns 200 if the PHP process can respond at all. No DB or downstream checks. Used by k8s liveness probe to decide whether to restart the pod. Must be cheap — runs on every probe interval (default every 10s).

```
GET /health/live
→ 200 OK { "status": "ok" }
```

#### `/health/ready` — Kubernetes readiness

Checks dependencies the container needs to serve traffic. Returns 200 if **all** are healthy, 503 if any fail. Used by k8s readiness probe — failing this removes the pod from the service load balancer until it recovers (without restarting it). Cached for 5 seconds to avoid hammering downstream services with every probe.

Checks (per container role — different containers care about different dependencies):

| `CONTAINER_ROLE` | Checks |
|---|---|
| `web`, `webhooks` | DB, Redis cache, Redis queue |
| `scheduler` | DB, Redis queue (it dispatches jobs) |
| `worker-default`, `worker-notifications`, `worker-marketing` | DB, Redis queue |
| `worker-analytics` | DB, Redis queue (analytics_events table is the hot path) |
| `worker-trading` | DB, Redis queue (does **not** check trading platforms — those failures should not stop the worker; they're logged per-job) |
| `worker-heavy` | DB, Redis queue, object storage (DSAR archives + GDPR exports write to S3) |
| `worker-commissions` | DB, Redis queue |
| `worker-webhooks` | DB, Redis queue |
| `reverb` | Redis (pub/sub backend) |

The readiness check is **role-aware** — it inspects `CONTAINER_ROLE` env and runs only relevant checks. Avoids cascading failures (e.g., a brief S3 hiccup shouldn't take `app-web` out of rotation when it doesn't need S3 to serve a portal page).

```
GET /health/ready
→ 200 OK { "status": "ok", "checks": [...] }
→ 503 Service Unavailable { "status": "failing", "checks": [{ "name": "redis-queue", "status": "failing", "message": "..." }] }
```

#### `/health/deep` — Admin-only deep diagnostics

Authenticated route (admin panel auth or admin API token); runs every registered check, returns full state including timing, last-check-at, and error detail. Same `spatie/laravel-health` framework but exposes everything. Used by the System Status admin page and by admins running ad-hoc diagnostics during incidents.

Checks here go beyond readiness to include all the provider-health snapshots, scheduled task freshness, queue depth thresholds, disk usage, instance counts, etc. — the full picture an admin needs.

```
GET /health/deep
  Authorization: Bearer <admin-token>
→ 200 OK with full check breakdown (always 200 — admins want to see all results, including failures, not a 503)
```

### Container heartbeat tracking

Each running container reports itself to a `container_heartbeats` table. The admin "Running Instances" page lists everything live in the cluster, even if k8s telemetry is unavailable — the app knows what's running because it heard from each container directly.

`container_heartbeats` table:
- `id`
- `container_role` (from `CONTAINER_ROLE` env)
- `hostname` (pod name in k8s, e.g. `app-web-7c8f9d-x2k4l`)
- `image_sha` (the container image digest — distinguishes versions during rolling deploys)
- `app_version` (semver from `config('app.version')`)
- `pid` (PHP process ID inside the container — useful for differentiating supervisord workers)
- `started_at`
- `last_heartbeat_at`
- `metadata_json` — bag for role-specific state: queue worker reports its `queue_list`, scheduler reports its `last_dispatched_job`, web reports its `requests_served_count_since_start`
- timestamps; **no soft delete**; auto-purge after 7 days of no heartbeat (dead instances drop from the table)
- unique on (`hostname`, `pid`) — re-registering after restart updates the existing row

**Reporting cadence:** every 30 seconds via a small `RegisterHeartbeatJob` queued to a dedicated `heartbeat` queue. Web containers register on each request through a once-per-30s middleware. Worker containers register at the top of each `queue:work` poll cycle. Scheduler registers on each tick.

**Liveness threshold:** a heartbeat older than **90 seconds** = potentially dead (3× the cadence). The Running Instances page color-codes anything in the 60–90s window yellow and > 90s red. Status sticks at red until the row is purged or a fresh heartbeat arrives.

### Scheduled task tracking

Every Laravel scheduled job logs to `scheduled_task_runs`. Critical because schedules are silent failures otherwise — if the dormancy detection job stops running, nothing notices until the dormancy backlog becomes visible weeks later.

`scheduled_task_runs` table:
- `id`
- `task_name` (job class or schedule task identifier — e.g. `DormancyDetectionJob`, `RetentionPolicyEnforcementJob`, `MarketingCampaignEngineJob`)
- `started_at`, `ended_at`, `duration_ms` (denormalized for sorting)
- `status` enum: `running` / `succeeded` / `failed` / `timeout`
- `output_summary` (truncated stdout/log from the run — what was processed)
- `error_summary` (when failed)
- `host_container_role`, `host_hostname` (which container actually ran this — for distributed scheduler debugging)
- `expected_next_run_at` (computed from schedule definition; lets the system alert when an overdue task hasn't started)
- timestamps; **no soft delete**; retention 90 days (audit trail of schedule reliability)
- index on (`task_name`, `started_at`)

**Wrapping:** A `ScheduledTaskWrapper` decorator implements `Illuminate\Contracts\Console\Kernel\Event` listeners and writes start/end rows automatically. Laravel's existing `ScheduledTaskStarting`, `ScheduledTaskFinished`, `ScheduledTaskFailed`, `ScheduledTaskSkipped` events drive this — no per-job manual instrumentation needed.

**Overdue detection:** a `DetectOverdueScheduledTasksJob` runs every minute. For every distinct `task_name`, checks the most recent successful run's `expected_next_run_at`. If now > expected_next_run_at + tolerance (default 5 minutes), the task is **overdue**. Overdue tasks emit a `system.scheduled_task_overdue` analytics event and create an entry on the admin System Status page; if overdue > 15 minutes, also push to Sentry as an error and to the NR alerts via custom event.

### Provider health snapshots

External providers (PSPs from §13, KYC from §12, trading platforms from §15, notification channels from §18) are the most common failure points — they're black-box dependencies the app cannot control. Per-provider health snapshots give admins immediate visibility.

`provider_health_snapshots` table — one row per (brand, provider_kind, provider_identifier), continuously updated:
- `id`, `brand_id` (nullable for system-wide checks)
- `provider_kind` enum: `psp` / `kyc` / `trading_platform` / `notification_email` / `notification_sms` / `notification_whatsapp` / `notification_telegram` / `currency_rates` / `analytics_destination` / `telephony`
- `provider_identifier` (e.g. `stripe`, `sumsub`, `mt5-broker-server-1`, `sendgrid-eu`)
- `last_successful_call_at`
- `last_failed_call_at`
- `last_error_message` (truncated)
- `current_state` enum: `healthy` / `degraded` / `failing` / `unknown` (no recent calls)
- `success_count_1h`, `failure_count_1h`, `timeout_count_1h`
- `success_count_24h`, `failure_count_24h`, `timeout_count_24h`
- `p50_latency_ms_1h`, `p95_latency_ms_1h`, `p99_latency_ms_1h`
- `consecutive_failures` (counter that resets on success)
- `last_recompute_at`
- timestamps
- unique on (`brand_id`, `provider_kind`, `provider_identifier`)

**Updating the snapshot:** every external call goes through a thin provider gateway middleware that wraps the HTTP call. On every call (success or failure), it bumps the appropriate counters and recomputes the rolling 1h/24h windows. State is derived:
- `consecutive_failures >= 3` → `failing`
- `failure_rate_1h >= 20%` → `degraded`
- `last_successful_call_at < now() - 1h` AND any calls were attempted → `failing`
- No calls in the last hour → `unknown` (avoids false-positives on unused providers)
- Otherwise → `healthy`

Recomputing on every call would be expensive; instead the snapshot is updated on every call but the **state derivation** runs on a 30-second cadence via a background job. The recent counters are accurate-to-the-call; the derived state is at most 30s stale. Good enough for admin visibility.

**Synthetic probes** for critical providers run independently — a `ProviderHealthProbeJob` that pings each provider's known health endpoint every 60 seconds (Stripe `/health`, Sumsub status endpoint, MT5 manager ping, SendGrid `/status`, etc.). Probes don't perform real operations — they're side-effect-free checks. Probe results feed the same snapshot table with `provider_identifier_probe` rows so admins see probe state separately from real-call-derived state.

### Queue health metrics

Horizon already tracks per-queue metrics (we depend on it in §2). This section adds **a lightweight Filament-side view** that admins use without needing Horizon's separate UI — and adds aggregate per-fleet rollups.

A `queue_health_snapshots` table — denormalized rollup updated every 30 seconds by a background job:
- `id`, `queue_name`, `worker_fleet` (which container fleet handles this queue per §3)
- `pending_count` (Redis `LLEN`)
- `delayed_count`
- `reserved_count` (in-flight)
- `failed_count_1h`, `failed_count_24h`
- `throughput_per_minute_1h` (avg jobs/min over the last hour)
- `avg_wait_time_ms_1h` (avg time between enqueue and dispatch)
- `oldest_pending_job_age_seconds` (the age of the oldest unprocessed job — single best indicator of "is the queue keeping up?")
- `last_recompute_at`
- timestamps

**Thresholds for state derivation:**
- `pending_count > 10000` OR `oldest_pending_job_age_seconds > 600` → `degraded`
- `pending_count > 100000` OR `oldest_pending_job_age_seconds > 3600` → `failing`
- Otherwise → `healthy`

Per-brand thresholds optional via brand settings (high-volume brands tolerate larger queues without alerting).

### System Status dashboard (admin panel)

A dedicated `System Status` page at `/admin/system-status` (top-level navigation, super-admin and ops-role-only by default — permission `system.status.view`). Filament page with auto-refresh every 30 seconds.

**Top of page:** overall traffic-light summary — green/yellow/red badge with summary text ("All systems operational" / "2 systems degraded" / "1 critical issue: MT5 platform unreachable").

**Cards below**, each summarizing one dimension and click-throughable to a detail view:

- **Application Containers** — count of healthy / degraded / unreachable instances per fleet; click-through to Running Instances list
- **Database** — last query latency (sample), connection pool usage, replication lag if read replicas exist
- **Cache & Queue (Redis)** — both Redis instances, memory usage, key count, hit rate (cache) and depth (queue)
- **Queues** — per-queue depth + state with the worst-state queue surfaced; click-through to per-queue detail
- **Scheduled Tasks** — last run + next-due of each scheduled job; overdue tasks surface to the top of the card
- **PSPs** — one row per configured PSP across all brands with state badge; click-through to provider health detail
- **KYC Providers** — one row per provider per brand
- **Trading Platforms** — one row per platform per brand (e.g. "MT5 — Brand X — healthy", "MT4 — Brand Y — degraded")
- **Notification Channels** — one row per channel type per brand (email via SendGrid, SMS via Twilio, WhatsApp, Telegram)
- **Object Storage** — S3 reachability + recent upload latency
- **Disk Space** — pod disk usage where applicable (mostly for `worker-heavy` and `reverb` instances)

**Detail views** (separate Filament pages):

- **Running Instances** — table of all `container_heartbeats` rows, filter by role, age of last heartbeat, image SHA, version; manual "Probe now" action that fires a `RegisterHeartbeatJob` to confirm reachability
- **Scheduled Tasks Log** — table of `scheduled_task_runs` with filters by task / status / time range; click-through to a specific run shows the full output_summary
- **Provider Health Detail** — per-provider history of state transitions, recent error messages, manual "Test now" action that fires a synthetic call against the provider's health endpoint and shows the result inline
- **Queue Detail** — per-queue current state + historical chart (depth over the last 24h, throughput, failure rate); link to Horizon for the full job-level UI
- **Health Check Results** — full output of `/health/deep` in a structured table; manual "Re-run all checks" action

### Integration with external observability (§3)

In-app monitoring complements rather than replaces external observability:

- **Sentry** receives errors and exceptions raised by the health checks themselves (e.g., `DormancyDetectionJob` threw → Sentry; `DetectOverdueScheduledTasksJob` found 3 overdue tasks → emits a single Sentry event tagged `scheduled_task_overdue` with the task list as context)
- **New Relic** receives the derived state as custom metrics: `system.providers.psp.stripe.state` (with values mapped 0=healthy, 1=degraded, 2=failing), `system.queues.notifications-email.depth`, `system.scheduled_tasks.overdue_count`, etc. NR alert policies (Terraform-managed per §3) reference these metrics for the page-worthy alerts
- The same metrics flow inward to populate the System Status dashboard, so admins see what NR alerts on. **One source of truth, two presentations.**

### Notifications when things go wrong

Beyond NR/Sentry, the in-app system can route ops-relevant notifications via the same §18 mechanism used everywhere else. Templates seeded under always-on `security_and_ops` category:

- `ops.scheduled_task_overdue` — a scheduled task hasn't run in the expected window
- `ops.scheduled_task_failed` — a scheduled task ran but errored
- `ops.queue_backlog_threshold` — a queue depth crossed the degraded threshold
- `ops.queue_failed_jobs_spike` — failed jobs count exceeded a recent baseline
- `ops.provider_failing` — a provider transitioned to `failing` state
- `ops.provider_recovered` — a provider transitioned from `failing` back to `healthy`
- `ops.container_fleet_underscaled` — a fleet's healthy-instance count dropped below baseline (e.g., `worker-notifications` had 3 baseline, now has 1)
- `ops.disk_space_threshold` — disk usage > 80% on a pod

Recipients of ops notifications are configured per brand: typically an `ops` team and the super-admin set. Routed to email + Slack (via the existing webhook channel from §18) at minimum, with PagerDuty integration as the on-call escalation path.

### API surface

`/api/admin/system-status/*` (admin authentication, `system.status.view` permission):

- `GET /` — top-level summary (the same data the Filament page renders, structured JSON)
- `GET /instances` — list of `container_heartbeats`
- `GET /scheduled-tasks` — list of recent `scheduled_task_runs` with filtering
- `POST /scheduled-tasks/{taskName}/run-now` — manual trigger of a scheduled task (requires step-up per §22 because it's a privileged operation)
- `GET /providers/health` — list of `provider_health_snapshots`
- `POST /providers/{kind}/{identifier}/probe` — manual synthetic probe of a specific provider; returns result inline
- `GET /queues/health` — list of `queue_health_snapshots`
- `GET /checks/deep` — proxies to `/health/deep` (admin-authenticated; rate-limited)

### Rule Engine attributes (registered with §11)

System health surfaced to the rule engine, useful for gating rules that should pause when infrastructure is degraded:

- `system.is_provider_healthy(kind, identifier)` (boolean)
- `system.queue_depth(queue_name)` (integer)
- `system.scheduled_task_last_run_at(task_name)` (timestamp)

Example use case: a withdrawal approval rule that defers to manual review when the PSP for that brand is in `degraded` state — `system.is_provider_healthy('psp', $brand.default_psp) = false → require manual review`. Lets brands defensively route around known provider issues.

### Phase 1 wiring

Health/monitoring is foundational — must be present from Phase 1 step 1 alongside the container topology. Specifically:

- `spatie/laravel-health` installed and configured with role-aware checks (the `CONTAINER_ROLE`-conditional check registration)
- `/health/live` + `/health/ready` + `/health/deep` endpoints live
- `container_heartbeats`, `scheduled_task_runs`, `provider_health_snapshots`, `queue_health_snapshots` tables migrated from day one
- `RegisterHeartbeatJob` middleware wired
- `ScheduledTaskWrapper` listening to Laravel's scheduled-task events
- Provider gateway middleware (for PSPs, KYC, trading, notifications) populating `provider_health_snapshots` on every external call
- Background jobs (`DetectOverdueScheduledTasksJob`, `RecomputeProviderHealthStatesJob`, `RecomputeQueueHealthJob`) scheduled
- Filament `System Status` page scaffolded (even if cards are added incrementally as their sources come online — at first only "Application Containers" and "Queues" will have data, then PSPs/KYC/trading/notifications appear as those sections land)

### Out of scope (for v1)

- **Public status page** (status.yourbrand.com style) — designed-for-later; v1 keeps system status admin-only
- **End-user-facing service level commitments** — no SLA pages, no per-client uptime guarantees in v1
- **Per-brand custom check definitions** — checks are system-defined in v1; admins can't write custom health checks (designed-for-later via an admin-editable check registry)
- **Predictive failure detection** — ML-based "this provider is about to fail" — out of scope; we react to current state only
- **Cross-cluster federation** — single-cluster monitoring in v1; multi-region/multi-cluster status aggregation is a deployment refinement that ties into the multi-region designed-for-later from §3
- **Capacity planning dashboards** — historical-trend-based "you'll need to scale next month" — out of scope; basic historical metrics live in NR, not in the in-app dashboard
- **Auto-remediation** — system identifies a failing provider but does not automatically take action (e.g., failover to backup PSP). All remediation is admin-driven in v1; auto-failover policies are designed-for-later

---

## 28. Release Engineering & Migration Strategy

How code and schema changes flow from a developer's laptop to production without downtime, without data loss, and with a credible rollback path. This section covers CI/CD pipeline, deployment strategies per fleet, schema migration patterns (expand-contract), long-running data backfills, feature flags as rollout valves, rollback semantics, and the maintenance-window discipline that should almost never fire because the rest of the design avoids needing it.

The guiding principles:

1. **Forward-only schema, instant code rollback.** Database migrations are forward-only; code is rolled back by redeploying a prior image (minutes). Schema rollback by reverse migration is unreliable at scale and not relied upon.
2. **Compatibility windows are explicit.** During a rolling deploy, old and new code both run for ~5 minutes. Every change must be safe across that window. This is what the expand-contract pattern enforces.
3. **Feature flags decouple deploy from release.** Code can ship to production turned off, then enabled per brand / per percentage / per cohort. Risky features are never enabled to everyone at once.
4. **The same image runs in every environment.** Configuration is via env vars and Helm values; behavior differences are configuration, not code.
5. **Migrations are fast and idempotent; data backfills are jobs.** A Laravel migration that takes >30 seconds is a design smell — the work belongs in a job that runs in `worker-heavy` (§3) with progress tracking.

### CI/CD pipeline

Triggered on every push to a branch and on every merge to `main`:

**Pull request pipeline** (every push to a feature branch):
1. **Lint** — PHP-CS-Fixer, Pint, ESLint, Prettier; fail on style violations
2. **Static analysis** — Larastan / PHPStan level 7+; type-checking with no implicit-mixed
3. **Tests** — Pest (unit + feature) against ephemeral MySQL + Redis containers spun up in CI; coverage report
4. **Security scan** — `composer audit`, `npm audit`, Trivy on the built image, secret-scanning (gitleaks)
5. **Image build** — multi-stage Dockerfile (§3) → tagged with `pr-{number}-{commit-sha-7}` → pushed to registry
6. **Preview deployment** — optionally deploy to an isolated `preview-{pr}` namespace for QA / design review (configurable; not on every PR)

The PR cannot merge without all checks green.

**Main pipeline** (every merge to `main`):
1. All of the above repeated against `main`
2. **Image tagging** — `main-{commit-sha-7}` + `latest-staging`
3. **Auto-deploy to staging** — ArgoCD watches the staging Helm values, picks up the new image tag, rolls out
4. **Smoke tests** against staging — synthetic checks pass + critical path probes (login on each panel, lead capture API, PSP connectivity stub)
5. **Promotion to production is manual** — a release manager triggers a tag/PR that updates the prod Helm values to the staging-validated image SHA. No automatic prod deploys; humans approve the cut.

**Release tags**:
- Semver `vMAJOR.MINOR.PATCH` for human-readable releases (informational)
- Commit SHA `main-{7-char-hash}` for image references (immutable, always used by deployment manifests)
- Never use `latest` for production deployment — always pin to a SHA

### Deployment strategies per container fleet

Each of the container roles from §3 has a deployment strategy tuned to its profile:

| Fleet | Strategy | Why |
|---|---|---|
| `app-web` | RollingUpdate, maxSurge=1, maxUnavailable=0 | Stateless, must stay available; new pod up before old goes down |
| `app-webhooks` | RollingUpdate, maxSurge=1, maxUnavailable=0 | Same as web; webhook receivers must stay reachable |
| `app-scheduler` | Recreate | Singleton by design; brief gap during deploy is acceptable (it queues to worker fleets anyway) |
| `worker-default` | RollingUpdate, maxSurge=1, maxUnavailable=1 | Jobs are idempotent and queue-buffered; restart is safe |
| `worker-notifications` | RollingUpdate, maxSurge=2, maxUnavailable=1 | Higher surge to drain in-flight delivery cleanly without stalling |
| `worker-analytics` | RollingUpdate, maxSurge=1, maxUnavailable=1 | Event ingestion buffered; brief gap fine |
| `worker-trading` | RollingUpdate, maxSurge=1, maxUnavailable=0 | Trade-sync stalls hurt onboarding flows; keep capacity full |
| `worker-commissions` | RollingUpdate, maxSurge=1, maxUnavailable=1 | Eventually-consistent by design |
| `worker-marketing` | RollingUpdate, maxSurge=1, maxUnavailable=1 | Engine ticks every 5 min; brief gap fine |
| `worker-heavy` | RollingUpdate, maxSurge=0, maxUnavailable=1 | Long jobs — don't pile up new workers on top of running ones |
| `worker-webhooks` | RollingUpdate, maxSurge=1, maxUnavailable=1 | Provider retries during gap; safe |
| `worker-workflows` | RollingUpdate, maxSurge=1, maxUnavailable=1 | Engine tick + step dispatch; in-flight steps complete via graceful shutdown |
| `reverb` | RollingUpdate with connection drain, maxSurge=1, maxUnavailable=0 | WebSocket clients reconnect to the new pod once load balancer reroutes; existing connections drain gracefully |

**Graceful shutdown** — every worker container runs `php artisan queue:work --max-jobs=...` with a SIGTERM handler that finishes the current job before exiting. Pod terminationGracePeriodSeconds is set to 90s (well above the longest typical job in each fleet) so k8s waits for clean shutdown rather than killing mid-job. For `worker-heavy`, terminationGracePeriodSeconds is 900s (15 min) since jobs can be that long; combined with `maxUnavailable=1, maxSurge=0`, this means deployments to `worker-heavy` take longer but never lose work.

#### Blue-green deployment

For changes that require **schema modifications incompatible with the expand-contract pattern** (rare — see Schema Migration below), or for major releases the brand wants extra confidence on, blue-green is supported:

1. Spin up a parallel **green** environment with the new image + new schema applied
2. Run smoke tests against green via a separate ingress hostname
3. Cut over traffic at the load balancer level (DNS / weighted ingress)
4. Keep **blue** environment running for ~24 hours as instant rollback if green fails
5. Decommission blue after the bake period

Trade-off: blue-green requires ~2× infrastructure cost during the cutover window and is operationally heavier. Used selectively — most releases use rolling updates because expand-contract patterns make them safe.

#### Canary releases via feature flags

Rather than infrastructure-level canary (separate canary pods seeing a fraction of traffic), use **feature-flag-level canary**: the new code is in production for everyone, behind a flag, enabled for an increasing fraction of users.

This avoids the operational cost of true canary infrastructure while delivering the same risk-management benefit. The new code path is dormant in production until the flag flips it on for whichever cohort the admin chooses.

### Schema migration — the expand-contract pattern

The core discipline that makes zero-downtime deploys safe.

**Never** in a single deploy:
- Drop a column that production code reads
- Rename a column that production code references (rename = drop + add at SQL level)
- Change a column's type in a non-backward-compatible way
- Drop a table referenced by foreign keys
- Add a NOT NULL column without a default to a non-empty table

These all break either the old running pods (during the rolling window) or the new pods (if rolled out first). The **expand-contract pattern** breaks every such change into safe multi-deploy sequences.

#### The pattern

For any schema change that would be unsafe in one shot, the change is split across **two or more deployments**:

**Add a column** (the easy case — already safe in one deploy if column is nullable or has a default):
- Single deploy: add column with default; old code ignores it, new code writes it.

**Rename a column** (`old_name` → `new_name`):
- **Deploy 1 (Expand)**: add `new_name` column. Code writes to both `old_name` and `new_name`; reads still come from `old_name`.
- **Deploy 2 (Migrate reads)**: code reads from `new_name` (falling back to `old_name` if `new_name` is null). Still writing both.
- **Backfill job**: copy `old_name` → `new_name` for all rows where `new_name` is null. Run as `worker-heavy` job, throttled, audited.
- **Deploy 3 (Stop writing old)**: code writes only `new_name`.
- **Deploy 4 (Contract)**: drop `old_name` column.

Each deploy is safe on its own; rolling back any deploy doesn't break the system because every prior step is forward-compatible.

**Drop a column**:
- **Deploy 1**: stop reading the column. Code only writes (in case something else reads it) — but does it dormantly.
- **Deploy 2**: stop writing the column.
- **Deploy 3 (Contract)**: drop the column.

**Change a column's type** (e.g., `varchar(255)` → `text`, or `int` → `bigint`):
- Treat as rename: add `column_new`, expand-contract migrate, drop old.
- Exception: widening that MySQL handles online via ALGORITHM=INPLACE (e.g., `VARCHAR(255)` → `VARCHAR(500)` where both fit the same length-byte encoding, INT → BIGINT in some cases) can be one-shot — verify with `ALGORITHM=INPLACE, LOCK=NONE` clause before relying on this.

**Add NOT NULL column**:
- **Deploy 1**: add as nullable with a default.
- **Backfill**: ensure all rows have non-null values.
- **Deploy 2**: change to NOT NULL with the default still in place.

**Drop a table**:
- **Deploy 1**: stop reading the table.
- **Deploy 2**: stop writing the table.
- **Migrate data** (if needed): export/archive.
- **Deploy 3**: drop the table.

**Rename a table**: treat as create + dual-write + migrate + drop, same multi-step pattern.

#### Lock-aware patterns on MySQL 8.0+

MySQL `ALTER TABLE` runs under one of two algorithms (INSTANT / INPLACE / COPY) and three lock modes (NONE / SHARED / EXCLUSIVE). The default is auto-selected; INSTANT or INPLACE+NONE is online (no blocking); COPY is a full table rebuild that blocks writes. Migration code must be explicit and verify the chosen algorithm before deploying.

**Safe operations** (INSTANT or INPLACE+NONE in MySQL 8.0+ — non-blocking):
- `ADD COLUMN` with no default or constant default (INSTANT since 8.0.12; metadata-only)
- `DROP COLUMN` (INSTANT since 8.0.29 in most cases; INPLACE+NONE otherwise)
- `RENAME COLUMN` (INPLACE+NONE since 8.0)
- `ADD INDEX` / `CREATE INDEX` (INPLACE+NONE — always specify the clauses explicitly)
- `DROP INDEX` (INPLACE+NONE)
- `MODIFY COLUMN` length-widening for VARCHAR within same byte-length tier (INPLACE+NONE)
- `ALTER TABLE ... ALTER COLUMN ... SET DEFAULT` / `DROP DEFAULT` (INSTANT)

**Dangerous operations** (force ALGORITHM=COPY — full table rebuild blocking writes):
- `MODIFY COLUMN` type change across families (e.g., INT → VARCHAR)
- `ADD PRIMARY KEY` to a table that lacks one
- `CONVERT TO CHARACTER SET`
- `OPTIMIZE TABLE` on large tables
- Some `ENGINE=` changes
- `ADD COLUMN` in versions older than 8.0.12 (we require 8.0+ to avoid this)

The migration linter — a custom Pest test that walks every migration file in `database/migrations/` and inspects the operations — fails CI if a dangerous operation is detected without an explicit `// @migration-safety: gh-ost` annotation (indicating the operation will be applied via `gh-ost` or `pt-online-schema-change` outside the migration) or `// @migration-safety: confirmed-during-maintenance-window` annotation. This forces developers to either rewrite the migration with safe operations, route through online schema-change tooling, or explicitly schedule a maintenance window.

**Online schema-change tools** — `gh-ost` (GitHub's online schema-change tool) and `pt-online-schema-change` (Percona Toolkit) make any DDL safe by creating a shadow table, applying changes to it while syncing live writes via triggers, then atomically swapping. These are mature MySQL-only tools and the recommended path for any operation that would otherwise force ALGORITHM=COPY. The deployment pipeline supports running gh-ost as a separate step before the deploy that depends on the schema change.

**Explicit ALGORITHM and LOCK clauses** — every `ALTER TABLE` in a migration includes the explicit clauses (`ALTER TABLE foo ADD INDEX idx_bar (bar), ALGORITHM=INPLACE, LOCK=NONE`). If MySQL can't honor the requested algorithm/lock, the migration fails fast rather than silently degrading to a blocking operation. The linter checks for missing clauses on ALTER TABLE statements.

**Long migrations against managed MySQL** — Aurora / RDS / Cloud SQL have statement timeouts (`max_execution_time`, `wait_timeout`); migrations that run too long get killed. Defense: never put a long-running operation in a migration. Schema changes that touch many rows (backfills, large index rebuilds on big tables) go to data-backfill jobs instead.

**Soft-delete unique indexes** — MySQL doesn't support partial indexes (`WHERE deleted_at IS NULL` syntax). The canonical workaround: use a generated column. Example for `clients.email` uniqueness scoped to non-deleted rows:
```sql
ALTER TABLE clients
  ADD COLUMN email_active_uniqueness_key VARCHAR(255) GENERATED ALWAYS AS
    (IF(deleted_at IS NULL, email, NULL)) STORED,
  ADD UNIQUE INDEX uq_clients_email_active (brand_id, email_active_uniqueness_key);
```
MySQL treats `NULL` as distinct in unique indexes, so soft-deleted rows (with `email_active_uniqueness_key = NULL`) don't collide; active rows enforce uniqueness. Document this pattern in `docs/conventions/soft-deletes.md` with a worked example.

### Long-running data backfills

When a schema change requires populating new columns / new tables / restructured data from existing data, **the work happens in a job, not a migration**.

`data_backfill_runs` table tracks each backfill:
- `id`, `name` (e.g., `backfill_client_jurisdiction_v1`), `description`
- `status` enum: `pending` → `running` → `paused` → `completed` / `failed` / `cancelled`
- `progress_total`, `progress_completed`, `progress_failed`
- `started_at`, `completed_at`, `last_progress_at`
- `state_json` (job-specific state for resumability — last processed ID, pagination cursor, etc.)
- `triggered_by_user_id`, `triggered_by_release_tag`
- `error_summary`
- timestamps

Each backfill is implemented as a job class with three properties:
- **Idempotent** — re-running on already-processed rows is a no-op (use `whereNull()` + atomic update patterns, or a `processed_at` flag on the source)
- **Throttled** — processes N rows per second (configurable via env), can be paused without data loss
- **Resumable** — picks up from `state_json.last_processed_id` on restart

Backfills run in `worker-heavy` (§3) so they don't compete with operational queues. Long backfills (millions of rows) run over hours or days with low throughput; the system doesn't depend on them completing fast.

The admin UI has a **Backfill Operations** page (under Compliance & Lifecycle or as a top-level Operations cluster — placement TBD by ops team) where admins can view active backfills, pause/resume, see progress, view logs.

### Feature flags

Use `laravel/pennant` (officially supported by Laravel) for feature flag infrastructure. Already in §2 if not already — let me make sure it's there.

#### Flag types

- **Boolean** — on/off globally
- **Per-brand** — on for some brands, off for others (most common)
- **Percentage rollout** — on for N% of subjects (clients / users / partners)
- **Cohort-based** — on for a Rule Engine-defined cohort (e.g., "EU clients" / "verified Tier 3 clients" / "partners with downline > 50")
- **Kill-switch** — boolean that defaults `on`; flipping `off` disables a code path immediately (used when a release introduces a regression and you don't want to wait for a rollback deploy)

#### Flag storage

`feature_flags` table:
- `id`, `code` (e.g., `marketing_email_open_tracking_v2`), `name`, `description`
- `default_state` (`on` / `off`)
- `targeting_json` — the Pennant scope definition: `{type: 'percentage', value: 25}` / `{type: 'cohort', rule_engine_expr: '...'}` / `{type: 'per_brand', brand_ids: [1,5,7]}`
- `is_kill_switch` (when true, flag's purpose is regression containment; UI styles it as "Disable in incident" prominently)
- `created_by_user_id`, `created_at`
- `expected_removal_at` (every flag has a planned-removal date; flags that linger past this surface in a dashboard for cleanup — feature flags should not become permanent infrastructure)
- timestamps, soft deletes

`feature_flag_changes` (append-only audit):
- `id`, `flag_id`, `old_state_json`, `new_state_json`, `changed_by_user_id`, `change_reason`
- timestamps; no soft delete

#### Admin UI

Filament Feature Flags resource (under Cross-Cutting / Operations cluster):
- Flag list with current state, targeting, last-changed, expected-removal date
- Toggle action (step-up required for kill-switches in production — `feature_flag_change_in_production` added to §22 `sensitive_operations`)
- Audit log per flag
- Cleanup dashboard: flags past their `expected_removal_at` surface as "ready to remove" candidates

#### Code usage

Standard Pennant API:

```php
if (Feature::active('marketing_email_open_tracking_v2')) {
    // new code path
} else {
    // old code path
}
```

For cohort-based flags, the Pennant resolver evaluates the Rule Engine expression against the current subject context. The Rule Engine attributes from §11 are all available within flag targeting — flags can be conditioned on `client.verification_level`, `client.jurisdiction_code`, `partner.tier_level`, etc.

#### Operational discipline

- Every new feature ships behind a flag for the first release
- The PR template enforces: "Behind which feature flag does this ship?"
- Flags are removed in the release **after** the feature reaches 100% rollout for ≥2 weeks with no issues
- Flags older than 6 months past `expected_removal_at` trigger a `releng.stale_feature_flag` alert to the engineering team
- Kill-switches stay around longer (they're regression safety nets) but are reviewed quarterly

### Rollback strategy

Three layers, each with different speed and scope:

#### 1. Feature flag toggle (instant, code-path-level)

Flip a kill-switch off. New code path stops executing; old code path resumes. Effective within seconds (Pennant's cache invalidation). No deployment needed. **First line of defense** when a release misbehaves.

#### 2. Image rollback (minutes, application-level)

Redeploy the previous image SHA via ArgoCD/Helm. Takes the time of a rolling update (typically 2–5 minutes for a fleet). **Schema changes from the rolled-back release stay in place** — this is fine because schema is forward-compatible (expand-contract ensures the prior code can still operate on the newer schema). **Used when the issue spans code paths beyond what flags can isolate.**

#### 3. Data correction jobs (variable, data-level)

When bad data was written (rare but happens — a release misconfigured an outbound webhook, a backfill ran with the wrong scope, etc.), correction is a dedicated job:
- Job idempotent against current state, not against any specific bad state
- Audit-logged with `triggered_by_incident_ticket_id` so the action ties to a record of why it ran
- Reviewed by a release manager + the on-call engineer before execution
- Step-up required (`data_correction_job_execute` added to §22 sensitive operations)

There is **no schema rollback** as a routine operation. If a migration was deeply wrong (e.g., dropped a column that shouldn't have been dropped — though expand-contract should prevent this), recovery is a restore from the most recent MySQL PITR (point-in-time recovery) backup — Aurora MySQL's continuous backup or RDS MySQL's binlog-based PITR — combined with replay of subsequent transactions. This is an extreme event; the architecture is designed so it shouldn't be needed.

### Environment promotion

**Three environments**:

- **Dev** — per-developer Sail environment (§3), local DB, mocked external services
- **Staging** — single shared environment matching prod topology but with smaller scale; real (sandbox) external services; pre-prod validation
- **Production** — the real thing

**The same image runs in every environment.** No environment-specific code. Configuration differences are:
- Env vars (DB connection strings, Redis hosts, provider API keys)
- Helm values (replica counts, resource limits, scaling triggers)
- Feature flag states (production-only flags can be set to enable certain integrations)
- Secret mounts (each env has its own Vault path / k8s secret set)

**Promotion**:
- Dev → Staging — auto, on every `main` merge (CD pipeline auto-deploys to staging)
- Staging → Production — manual, gated by release manager approval. A PR updates the prod Helm values to point at the staging-validated image SHA; merging the PR triggers prod deploy via ArgoCD.

This keeps every prod deploy intentional. **No automatic prod deploys from `main`** — there's always a human "yes, this is going to production" step.

### Hotfix workflow

Production bug needs urgent fix:

1. Branch from current production commit (not `main`, which may have unrelated changes already merged): `git checkout -b hotfix/{description} {production-tag}`
2. Fix + tests on the hotfix branch
3. Expedited CI — same checks, but the release manager can skip the optional preview-deploy step
4. **For non-critical hotfixes**: PR to `main`, merge, normal staging → production promotion
5. **For critical (sev-1) hotfixes**: PR to `main` AND PR to deploy directly to production from the hotfix tag, bypassing staging. Requires release manager + on-call engineer approval (audit-logged). Followed within 24h by a `main`-derived deploy that incorporates whatever else has merged.

The bypass-staging path is intended for: site-down outages, data-leak fixes, security CVE patches with active exploitation, regulatory shutdown threats. Logged with reason; reviewed in the next ops retrospective.

### API versioning

External integrations (brand-side custom code, partner integrations, third-party tools) need stability. Internal API consumption (Filament panels calling `/api/admin/*`) doesn't need versioning because it ships with the same image.

For the API surfaces in §16:

- **Admin API** — versioned via URL path: `/api/admin/v1/*`, `/api/admin/v2/*`. Breaking changes increment the version; the prior version is supported for ≥6 months after a successor releases. Deprecation announcements via release notes + a `Deprecation` HTTP header on responses.
- **Portal API** — same versioning approach: `/api/portal/v1/*`. Clients typically use the Filament-shipped JS, which moves with the platform; external portal clients (mobile apps) follow the deprecation timeline.
- **Partner API** — same: `/api/partner/v1/*`. Partner integrations are the most sensitive to changes (third-party trackers, custom dashboards) so deprecation windows are longer (≥12 months for major changes).
- **Webhook endpoints** — separately versioned: `/webhooks/v1/{provider}` — webhook payload schemas can evolve; subscribers register their preferred version.

Breaking-change definition (any of these triggers a new version):
- Removing a field from a response
- Adding a required field to a request
- Changing a field's type or semantics
- Changing an HTTP status code semantic
- Changing an error code value

Non-breaking changes (compatible with current version):
- Adding optional fields to responses
- Adding optional fields to requests
- Adding new endpoints
- Adding new query parameters
- Adding new HTTP status codes for previously-unrepresented conditions

### Maintenance windows (avoided by design, used when unavoidable)

Some operations cannot be made zero-downtime even with expand-contract — extremely rare in the v1 design but conceivable for:
- MySQL major version upgrades (managed-service operation; typically the cloud provider handles with brief switchover)
- Cluster-wide kubernetes upgrades requiring node-pool replacement (rolling node replacement handles this without app downtime if PodDisruptionBudgets are set)
- Schema changes that genuinely cannot be expand-contracted (we should not have any in v1; if one emerges, it's a design flaw)

When a maintenance window is unavoidable:
1. Brand admins receive ≥7 days notice via §18 notifications under the existing `security` category
2. Client portal displays a maintenance banner starting 24h before the window
3. The window is scheduled during the brand's lowest-traffic hours (per their primary timezone)
4. During the window, public routes return 503 with a maintenance page; admins can still access via VPN / internal endpoint for monitoring
5. Post-window: a status report goes to brand admins summarizing what changed

`maintenance_windows` table tracks scheduled and historical windows for audit and client communication:
- `id`, `brand_id` (nullable for global), `scheduled_at`, `expected_duration_minutes`, `actual_duration_minutes`
- `reason`, `affected_services_json`, `notification_template_used`
- `status` enum: `planned` → `notice_sent` → `in_progress` → `completed` / `cancelled` / `partial`
- `post_mortem_url` (link to ops retrospective doc)
- timestamps, soft deletes

### Release artifacts

**Every production release produces**:
- A Git tag `v{semver}` on the deployed commit
- A GitHub Release with auto-generated changelog (Conventional Commits → release notes via `release-please` or similar)
- A Sentry release marker (linked to the SHA — see §3 Observability) so errors are partitioned by release
- A New Relic deployment marker for APM correlation (see §3 Observability)
- An entry in the in-app **About / Version** info page (`/admin/about`) showing the current production version, commit SHA, deploy time, and the last 5 releases with their changelogs
- A post-deploy synthetic-check run validating critical paths

### Deploy-time observability

Every deploy emits an event into the existing observability stack:
- `release.deploy_started` analytics event
- `release.deploy_succeeded` or `release.deploy_failed`
- `release.synthetic_checks_passed` or `release.synthetic_checks_failed`
- Sentry release marker (automatic via `sentry-cli releases new`)
- New Relic deployment marker
- A Slack notification to `#crm-deploys` with the release notes summary

Post-deploy, the on-call engineer watches for ~30 minutes for error-rate spikes, latency degradation, or queue-depth anomalies. The §27 in-app System Status dashboard is the primary view during this window; Sentry + NR are the deep-dive tools if something looks off.

### Testing gates

Tied to the CI/CD pipeline; documented here for completeness:

- **Unit tests** (Pest) — every PR, fast (<2 min)
- **Feature tests** — every PR, slower (<10 min), use ephemeral DB
- **Integration tests** — every PR, against real services in test mode (MySQL, Redis, MinIO) spun up in CI
- **End-to-end (E2E) tests** — every merge to `main`, against the staging environment after deploy, via Playwright or similar (browser-driving tests of critical user journeys)
- **Smoke tests** post-deploy — synthetic check suite from §27 runs against the new deploy; failures block promotion
- **Load tests** — quarterly, against staging at ~2× production scale; results inform autoscaling tuning

### Roles & permissions

New roles seeded for release engineering:
- `release_manager` — approve production deploys, manage feature flags, trigger hotfix bypass
- `release_engineer` — view all deploys, trigger backfills, manage maintenance windows
- `ops_oncall` — same view as release_engineer + edit kill-switch flags in production (the only people allowed to flip kill-switches without going through change management)

### Integrations recap

- **§3 Architecture** — deployment topology, container roles, CI/CD pipeline structure all live in §3; this section is the operational discipline atop that infrastructure
- **§3 Observability** — Sentry release markers and NR deployment markers are how releases tie to telemetry
- **§22 Sensitive Operations** — `feature_flag_change_in_production` and `data_correction_job_execute` added to the registry; hotfix-bypass-staging is implicitly audit-logged but doesn't require step-up (the release manager + on-call attestation in the deploy PR description is the audit trail)
- **§27 Runtime Health** — synthetic checks and System Status are the post-deploy validation surface
- **§30 Cross-Cutting** — `data_backfill_runs`, `feature_flag_changes`, `maintenance_windows` added to the append-only audit surfaces
- **§17 Analytics** — `release.*` events flow into the analytics stream for retrospective analysis (deploy frequency, MTTR, change failure rate — DORA metrics)
- **§11 Rule Engine** — feature flag cohort targeting reuses the Rule Engine attribute system

### Out of scope (for v1, designed-for-later)

- **Multi-region active-active deploys** — single-region in v1 per §3; geo-routed deployments designed-for-later
- **Customer-driven maintenance scheduling** — admins schedule windows centrally in v1; per-brand "tell us when to deploy to you" is designed-for-later
- **Automated rollback on metric regression** — v1 has manual rollback only; auto-rollback triggered by error-rate / latency spikes is designed-for-later
- **Schema migration testing against a production-data clone** — staging has its own data; testing schema migrations against a sanitized production-data clone is a useful safety net but is designed-for-later (data-handling compliance complications under §21)
- **Database online schema-change tools** (`pt-online-schema-change`, `gh-ost`) — MySQL has mature tooling here. The standard path: expand-contract migrations for the common cases; routing through `gh-ost` (annotated via `@migration-safety: gh-ost`) for operations that would otherwise force ALGORITHM=COPY. The deployment pipeline supports running gh-ost as a separate step before the schema-dependent deploy.
- **Trunk-based development with continuous deployment to production** — v1 uses a release-manager-approved promotion gate; full TBD-to-prod is a maturity step beyond v1
- **DORA metrics dashboards** — release events emit analytics, but the curated dashboard for deployment frequency / MTTR / change failure rate / lead time is designed-for-later in the in-app reporting surface
- **Per-brand release schedules** — all brands deploy on the same release cadence in v1; per-brand release pinning (Brand X stays on v1.4 while everyone else gets v1.5) is operationally complex and out of scope
- **Image promotion via signed attestation** (Sigstore / SLSA-level supply-chain security) — image signatures are configurable for the registry but full attestation-based promotion is designed-for-later

---

## 29. Workflow Engine

A general-purpose **multi-step automation engine** for admin-defined cross-domain workflows that don't fit any single domain engine. The workflow engine **coexists** with the bespoke engines from earlier sections (Marketing §25, Compliance §24, Auto-approval §13, Notification triggers §18, etc.) rather than replacing them — those engines stay specialized for their domains; the workflow engine handles **cross-domain orchestration** and **admin-defined automations**.

### Concept

Think of it as Salesforce Flow / HubSpot Workflows / n8n adapted for the forex CRM:

- A **workflow definition** is a trigger + an ordered graph of steps (with optional branches, parallel splits, waits, human tasks, and external calls)
- When the trigger fires, an **execution** is created (per-subject if subject-bound; singleton if subject-less)
- The engine ticks every minute, processing steps that are due
- Steps execute, advance state, schedule the next step
- Executions complete when reaching an `end` step, when terminated, or when they fail beyond retry limits

The mental model is: workflows are admin-designed automations that compose existing building blocks (notifications, record updates, approval flows, webhook calls, human tasks) into multi-step sequences. The workflow engine is the orchestrator; the building blocks are the existing domain engines.

### Why coexist (not unify)

Each existing engine is tuned for its domain — the marketing engine understands send-windows and audience-segment-as-trigger; the compliance engine understands tipping-off restrictions; the auto-approval engine understands operation-target-bound step-up chains. A generalized workflow engine could express these, but only by becoming so abstract it loses the specialized capabilities, or by reproducing them as workflow templates that duplicate the bespoke implementations.

Coexistence means:
- Existing engines stay specialized and unchanged
- The workflow engine handles **everything else** — admin-designed multi-step automations that span domains, time-based follow-ups, cross-domain hand-offs, custom escalation chains
- The workflow engine **invokes** existing engines as step actions (a step can dispatch a notification via §18, submit to the §13 approval queue, grant a bonus via §20, etc.)
- Over time, common patterns may emerge as reusable workflow templates; the bespoke engines are not the target for absorption

### Tables

#### `workflow_definitions`

Header for each workflow (versioning lives in a separate table):

- `id`, `brand_id`, `code` (admin-readable unique identifier, e.g. `post_first_deposit_nurture`), `name`, `description`
- `subject_kind` enum: `client` / `lead` / `partner` / `transaction` / `none` (subject-less singleton workflows for system-wide tasks like weekly reports)
- `trigger_type` enum: `event` / `scheduled` / `manual` / `webhook_inbound` / `workflow_completed` (chained from another workflow)
- `trigger_config_json` — trigger-type-specific:
  - `event`: `{event_code: 'payments.deposit_completed', filter_rules_json: {...}}`
  - `scheduled`: `{cron_expression: '0 9 * * MON', timezone: 'Europe/London'}`
  - `manual`: `{button_label, button_placement: 'client_resource_actions', visible_to_roles: [...]}`
  - `webhook_inbound`: `{secret_hash, expected_payload_schema_json}`
  - `workflow_completed`: `{parent_workflow_id, only_on_outcome: ['completed', 'completed_with_specific_terminator']}`
- `eligibility_rules_json` — Rule Engine condition the subject must satisfy when the trigger fires (filter beyond the trigger itself)
- `entry_mode` enum: `once_per_subject_lifetime` / `re_enter_on_trigger_after_completion`
- `version_strategy` enum: `live` (default — in-flight executions adopt latest version) / `pinned` (in-flight executions complete on their starting version; new enrollments use latest)
- `current_version_id` (FK to `workflow_versions` — points to the currently-active version definition)
- `status` enum: `draft` / `active` / `paused` / `archived` (Spatie state machine)
- `default_retry_config_json` — retry defaults inherited by all steps unless overridden per step: `{max_attempts: 3, backoff_strategy: 'exponential', initial_delay_seconds: 60, max_delay_seconds: 3600}`
- `execution_timeout_hours` (nullable — kill executions running longer than this; e.g., 720 = 30 days max)
- `human_task_default_sla_minutes` (default SLA for human-task steps; can be overridden per step)
- `concurrency_policy` enum: `single_instance_per_subject` (only allowed value in v1; declared explicitly for forward-compatibility when concurrent-instances might be added)
- `notes_for_admins` (free-text description for ops handoff)
- `created_by_user_id`, `activated_by_user_id`, `activated_at`, `paused_at`, `archived_at`
- timestamps, soft deletes

#### `workflow_versions`

Append-only version history. Every save of a definition creates a new row:

- `id`, `workflow_id`, `version_number` (monotonically increasing per workflow)
- `definition_snapshot_json` — the full step graph at this version (steps + their configs + connections); large but indexed once-per-version, queried as a unit
- `change_summary` (admin-entered changelog for this version)
- `created_by_user_id`, `created_at`
- `is_breaking_change` (bool — admin marks when an edit removes/renames steps so in-flight live-versioned executions may need review)
- timestamps; no soft delete

The version's `definition_snapshot_json` shape:
```json
{
  "steps": [
    {
      "step_id": "send_welcome_email",
      "step_type": "send_notification",
      "config": {
        "template_code": "lifecycle.welcome",
        "recipient": "subject",
        "channels": ["email"]
      },
      "next_step_id": "wait_3_days",
      "retry_config_json": null
    },
    {
      "step_id": "wait_3_days",
      "step_type": "wait_duration",
      "config": {"duration_amount": 3, "duration_unit": "days"},
      "next_step_id": "check_first_deposit"
    },
    {
      "step_id": "check_first_deposit",
      "step_type": "branch",
      "config": {
        "rule_engine_expression": "client.has_event('payments.deposit_completed', window_days=3)",
        "cases": {
          "true": "end_satisfied",
          "false": "assign_retention_agent"
        }
      }
    },
    ...
  ],
  "entry_step_id": "send_welcome_email"
}
```

Steps live in the snapshot JSON (not in separate row-per-step tables) for two reasons: snapshot integrity (the entire graph is one atomic unit per version) and write/edit performance (saving a workflow is one DB write, not N writes). Read-path queries that need step-level data hydrate the snapshot in PHP and operate on the structured form.

#### `workflow_executions`

Per-execution row (per subject, per workflow, per trigger firing):

- `id`, `brand_id`, `workflow_id`, `workflow_version_id` (the version this execution is following — frozen at start for `pinned` strategy, refreshed on every tick for `live` strategy)
- `subject_type` (`client` / `lead` / `partner` / `transaction` / null for subject-less), `subject_id`
- `triggered_by` enum: `event` / `scheduled` / `manual` / `webhook` / `parent_workflow`
- `triggered_by_event_id` (when event-triggered — FK to §17 `analytics_events`)
- `triggered_by_user_id` (when manual-triggered)
- `triggered_by_parent_execution_id` (when chained from another workflow's completion)
- `current_step_id` (the workflow step the execution is currently on)
- `next_step_due_at` (when the engine should process the next step; null when waiting for a human task or external event)
- `state` enum: `active` / `completed` / `failed` / `terminated_by_admin` / `terminated_by_workflow` (an `end` step explicitly marked the execution as terminated rather than completed) / `paused_definition_drift` (the current step no longer exists in the latest version under `live` strategy) / `paused_failed_step_retry_exhausted`
- `entered_at`, `last_progress_at`, `completed_at`
- `execution_context_json` — accumulated state passed between steps (variables set by earlier steps, results from external calls, choices made by human-task steps). Each step can read and write to this context.
- `termination_reason` (when terminated/failed)
- timestamps, soft deletes
- **Concurrency enforcement** — MySQL doesn't support partial indexes (`WHERE state = 'active'` clause), but MySQL does treat `NULL` as distinct in unique indexes. The pattern is therefore generated-column-driven: an `active_concurrency_lock` generated column that is non-NULL only when `state = 'active'`, encoding the (workflow_id, subject_type, subject_id) tuple for subject-bound workflows or the workflow_id alone for subject-less singletons.

  ```sql
  ALTER TABLE workflow_executions
    ADD COLUMN active_concurrency_lock_subject_bound BINARY(20) GENERATED ALWAYS AS
      (IF(state = 'active' AND subject_id IS NOT NULL,
          UNHEX(SHA1(CONCAT(workflow_id, '|', subject_type, '|', subject_id))),
          NULL)) STORED,
    ADD COLUMN active_concurrency_lock_singleton INT GENERATED ALWAYS AS
      (IF(state = 'active' AND subject_id IS NULL, workflow_id, NULL)) STORED,
    ADD UNIQUE INDEX uq_workflow_exec_subject_bound (active_concurrency_lock_subject_bound),
    ADD UNIQUE INDEX uq_workflow_exec_singleton (active_concurrency_lock_singleton);
  ```

  When `state` transitions away from `active`, the generated columns become NULL — and MySQL allows arbitrarily many NULL values in unique indexes — so terminal-state rows don't block new executions. Wrap state transitions in `SELECT ... FOR UPDATE` advisory locks to prevent the brief race between state-check and state-set.

#### `workflow_execution_steps`

Append-only log of every step run. One row per (execution, step) attempt:

- `id`, `execution_id`, `step_id`, `step_index_in_execution` (order — useful for query/display)
- `step_type` (snapshot at execution time for query convenience)
- `attempt_number` (1 for first attempt, 2+ for retries)
- `started_at`, `completed_at`, `duration_ms`
- `status` enum: `pending` / `running` / `completed` / `failed` / `skipped` (when conditional check suppressed it) / `retrying`
- `input_context_snapshot_json` — execution context at step start
- `output_context_changes_json` — what this step modified in execution context
- `result_json` — step-type-specific result data (human-task choice, webhook response, notification delivery id, branch decision, etc.)
- `error_code`, `error_message`, `error_stack_trace` (when failed)
- `retry_at` (when retrying, when the next attempt is scheduled)
- `next_step_id_chosen` (especially for branch steps — which path the execution took)
- timestamps; **no soft delete** — append-only audit, retention purges via §21 `client_communications` category

#### `workflow_human_tasks`

For `human_task` steps that assign work to a human and pause execution:

- `id`, `execution_id`, `execution_step_id` (FK to the `workflow_execution_steps` row that created this task)
- `assignment_strategy` enum: `specific_user` / `specific_team_round_robin` / `specific_team_least_loaded` / `subject_assignee` (assign to whoever is currently assigned to the subject — useful for "ask the retention agent to follow up")
- `assigned_to_user_id` / `assigned_to_team_id` (computed at assignment time)
- `title` (rendered from step config + execution context)
- `description` (rendered)
- `action_choices_json` — possible actions and their corresponding workflow branches: `[{action_code: 'approve', label: 'Approve', leads_to_step_id: '...'}, {action_code: 'reject', label: 'Reject', leads_to_step_id: '...'}, {action_code: 'request_info', label: 'Need More Info', leads_to_step_id: '...'}]`
- `chosen_action_code`, `chosen_at`, `chosen_by_user_id`, `action_notes`
- `due_at` (SLA derived from workflow.human_task_default_sla_minutes or step override)
- `sla_breached_at` (set when due_at passes without action)
- `status` enum: `pending` / `assigned` / `completed` / `expired` (due_at + grace passed; treated as configurable workflow branch — typically `timeout_action`)
- `assigned_at`, `last_reminder_at`
- timestamps, soft deletes

#### `workflow_inbound_webhook_secrets`

For workflows with `trigger_type = webhook_inbound`:

- `id`, `workflow_id`
- `secret_hash` (argon2id — generated once on workflow activation, shown once to admin, never retrievable again)
- `last_used_at`, `usage_count`
- timestamps, soft deletes

### Step type library

Twenty step types organized into four categories:

#### Triggers (formally not "steps" but configured at the workflow definition level)

- **`event_triggered`** — fires on §17 analytics event matching `event_code` with optional Rule Engine filter on the event payload
- **`scheduled_triggered`** — fires on cron expression in the brand's timezone (e.g., `0 9 * * MON` = every Monday 9am)
- **`manual_triggered`** — fires when an admin clicks a button placed at a configured location (client resource actions, lead actions, ticket actions, etc.); admin can also pass a parameter blob that lands in `execution_context_json`
- **`webhook_inbound_triggered`** — fires on POST to `/webhooks/workflows/trigger/{brand_slug}/{workflow_code}` with HMAC signature verification against the workflow's `secret_hash`; request body lands in `execution_context_json.webhook_payload`
- **`workflow_completed_triggered`** — chains from another workflow's completion; configurable to fire only on specific outcomes (completed vs terminated, specific terminator step ID, etc.)

#### Logic steps

- **`branch`** — evaluate a Rule Engine condition; pick the next step from named cases. Supports boolean (`true` / `false`) and named-cases (`{high_value: 'step_a', medium_value: 'step_b', low_value: 'step_c', default: 'step_d'}`).
- **`parallel_split`** — split execution into N parallel branches; each branch runs independently with its own current_step pointer (implemented via spawning child executions linked back to parent via `triggered_by_parent_execution_id`)
- **`parallel_join`** — wait for all sibling parallel branches to reach their join points; configurable `wait_strategy` (`all_complete` / `first_complete` / `n_of_m_complete` / `timeout_after_minutes`)

#### Wait steps

- **`wait_duration`** — pause for X hours/days/weeks; honors brand send-windows + subject quiet hours if `respect_subject_quiet_hours = true`
- **`wait_until_datetime`** — pause until a specific datetime (computed from execution context; e.g., `subject.next_kyc_due_at`)
- **`wait_for_event`** — pause until a specific §17 analytics event fires for the subject; configurable timeout that branches to a fallback step if event doesn't arrive
- **`wait_for_human_task`** — implicit when a `human_task` step runs; the execution pauses until the assignee acts (or until SLA expires and the `timeout_action` branch fires)

#### Action steps

- **`send_notification`** — fire a §18 notification template; configurable recipient (`subject` / `assigned_user` / `specific_user_id` / `specific_team_role` / `template_variable`) and channels (one or more from email/sms/whatsapp/telegram/in_app/push)
- **`update_record`** — set fields on the subject (or another record identified by execution_context). Field values can be templated from context. Subject to subject-type permission checks (workflow can only update fields its `subject_kind` allows).
- **`create_related_record`** — create a new record related to the subject. Picker: record type (Activity / Task / Note / Reminder / Document / custom Eloquent model whitelisted per brand), field values (templated), relationship target. Resulting record's ID stored in `execution_context_json.last_created_record_id` and a named key (configurable) for later steps to reference.
- **`create_activity`** — shorthand for `create_related_record` targeting §7 activities specifically; ergonomic for the common case
- **`create_task`** — create an assigned task for a user/team; standalone task (not tied to ticket) tracked in the system task queue
- **`grant_bonus`** — invoke §20 bonus engine to grant a bonus to the subject (must be a client); bonus campaign code from step config
- **`apply_processing_restriction`** — invoke §21 restriction mechanism on the subject; restriction_reason_code captured from step config
- **`change_status`** — change subject's status (e.g., dormant → active, active → suspended); bounded by what the subject's state machine allows
- **`assign_to_user_or_team`** — set assignment on subject; for clients this updates `assigned_user_id`; for tickets the §26 assignee; for leads the §6 owner
- **`submit_to_approval_queue`** — submit to §13 auto-approval engine; workflow pauses; resumes when approval is decided, branching on outcome (`approved` / `rejected` / `escalated_to_higher_tier` / `timeout`)
- **`call_webhook`** — call an external HTTP endpoint (see "Webhook step" subsection below)
- **`call_internal_action`** — invoke any Action class from any domain by FQN. **Restricted by an allowlist** maintained per brand in `workflow_allowed_internal_actions` table; not every Action class is exposed. Escape hatch for cases the predefined step types don't cover, used sparingly. Each allowlist entry has a description so admins know what's invokable.

#### Terminal steps

- **`end`** — execution completes successfully; state → `completed`
- **`terminate_with_reason`** — execution ends with a captured reason; state → `terminated_by_workflow`; counted distinctly from `completed` in metrics

### Webhook step — outbound calls

The `call_webhook` step config:

- `url_template` — URL with `{variable}` placeholders interpolated from execution context
- `http_method` — GET / POST / PUT / PATCH / DELETE
- `headers_template_json` — headers with templating; secret values referenced via `${secret:brand_webhook_secret_xyz}` syntax resolving against the brand's secret store (never raw secrets in JSON)
- `body_template` (POST/PUT/PATCH only) — request body with templating
- `auth_method` enum: `none` / `bearer_token` / `basic_auth` / `hmac_signature`
- `auth_config_json` (auth-method-specific)
- `timeout_seconds` (default 30)
- `expected_status_codes` (defaults `[200, 201, 202, 204]`)
- `response_handling`:
  - `store_response_in_context` (bool — store the response body in `execution_context_json.last_webhook_response`)
  - `response_json_path_extracts` — array of `{json_path, store_as_context_key}` pulling specific fields out of the response into named context keys
  - `branch_on_status_code_json` — `{200: 'success_step', 4xx: 'client_error_step', 5xx: 'server_error_step', timeout: 'timeout_step'}`
- `retry_config_json` — override the workflow's default retry config for this step
- `tls_verify` (bool, default true — admins can disable for self-signed dev endpoints, audit-logged when disabled)

Logged in `workflow_execution_steps.result_json` with request + response payload (PII-scrubbed per the same registry as Sentry/NR observability), masked authorization headers.

Webhooks dispatched via `worker-webhooks` fleet from §3 (not the regular workflow worker) so slow external services don't block engine tick processing.

### Create-related-record step — compound workflows

The `create_related_record` step config:

- `target_model` — Eloquent model FQN (allowlisted: `Activity`, `Task`, `Note`, `Reminder`, `Document`, `Lead` (when subject is partner/admin creating leads), plus any brand-whitelisted custom models)
- `field_values_template_json` — field values to set on the new record; supports templating from execution context
- `relationship_target_expression` — where to attach the new record:
  - `subject` (default — relate to the workflow execution's subject)
  - `subject.relation_name` (e.g., `subject.partner` for a client's partner record)
  - `context.{key}` (a record ID stored in execution context by an earlier step)
- `output_context_key` — name under which the new record's ID is stored in execution context (default: `last_created_record_id`)
- `created_by_attribution`:
  - `workflow_execution` (default; new record's `created_by` is set to a synthetic "workflow:{workflow_code}" attribution shown in admin UI as "Created by workflow: Post-deposit Nurture")
  - `assigned_user` (if the subject has an assignee, attribute to them)
  - `specific_user_id` (configured user)

Useful for compound workflows like "post-first-deposit nurture":
1. Send welcome notification
2. Create an Activity (`type: note`, `body: "Client made first deposit; nurture workflow started"`)
3. Wait 3 days
4. Create a Task (`assigned_to: subject.assigned_retention_agent_id`, `due: in 24 hours`, `description: "Check in with client about platform experience"`)
5. Wait for task completion (via `wait_for_human_task`)
6. Branch on outcome

### Integration with §13 auto-approval engine

The `submit_to_approval_queue` step:

- Step config specifies `operation_type_code` (must exist in §13's operation registry — `withdrawal` / `partner_payout` / `internal_transfer` / `client_closure` / etc.)
- Step config specifies `operation_target_expression` — what record the approval is on (typically the workflow subject, but can be context-referenced)
- Step config specifies `submission_context_json` — additional metadata passed to the approval engine
- On step execution: submit to §13 approval queue, then **pause** the workflow execution (`next_step_due_at = null`)
- The §13 auto-approval engine handles routing through its configured approval chain
- When the approval is decided, §13 emits an event (`approvals.decided`) that the workflow engine listens for
- Workflow resumes: branch on outcome:
  - `approved` → continue to next step on that branch
  - `rejected` → continue to next step on rejection branch
  - `escalated` → wait further (return to paused state until next decision)
  - `cancelled` → terminate workflow with reason `approval_cancelled`
  - `timeout` (no decision within SLA) → branch to timeout step

This lets workflows orchestrate processes that need human approval as part of their flow without reinventing approval semantics. The approval is handled by §13 with its existing audit, step-up requirements, and notification machinery; the workflow just orchestrates around it.

**Deduplication with naturally-triggered approvals**: §13's normal triggers (e.g., a withdrawal hitting an auto-approval rule) and a workflow's explicit `submit_to_approval_queue` step both create approval submissions. If both fire for the same `(operation_type, operation_target)` within a short window, §13 dedupes — the second submission attaches to the existing in-flight approval rather than creating a duplicate. The workflow execution still receives the approvals.decided event for the underlying approval when it resolves. Operationally: admins designing workflows that include approval steps shouldn't worry about double-submitting; the §13 engine handles it.

### Versioning — live and pinned strategies

User's input: "when workflow is edited, follow the new version. or make it configurable." Both are supported per workflow.

#### `version_strategy = 'live'` (default)

In-flight executions adopt the **latest** version on every engine tick. Specifically:
- On each tick, the engine resolves the execution's `workflow_id → current_version_id` (not the execution's `workflow_version_id`)
- The current step is looked up in the latest version's snapshot
- If the current step still exists with the same `step_id`, execution proceeds normally
- If the current step **no longer exists** in the latest version (admin removed it or renamed), the execution transitions to `state = 'paused_definition_drift'` and a `workflow.definition_drift_detected` notification fires to the admin
- Admin reviews the drifted execution and chooses: `restart_from_entry_step` / `skip_to_specific_step` / `terminate_with_reason`

This handles the common case (admin fixes a bug or adds a step; in-flight executions pick it up next tick) elegantly, with explicit handling for the destructive case (step removal).

#### `version_strategy = 'pinned'`

In-flight executions use the `workflow_version_id` captured at execution start. Edits to the workflow create new versions but **don't affect** existing executions. New executions start on the latest version.

Used when:
- Workflow encodes a regulatory process whose definition integrity per execution matters for audit
- Workflow is mid-flight for thousands of subjects and changes mid-flight could create user-visible inconsistencies
- Admin explicitly prefers conservative versioning

#### Choosing the strategy

The choice is per-workflow (set at definition time, can be changed). Defaults to `live` because that matches admin intuition for most cases. Audit-logged on change.

When admins want a hybrid — "live for new tweaks but pinned during incident-investigation periods" — they can temporarily flip a workflow to pinned, make changes safely, then flip back. The state change is audit-logged + step-up required (`workflow_version_strategy_change` added to §22 sensitive operations).

### Engine job pattern

A `WorkflowEngineJob` per brand ticks every 1 minute (configurable; faster than marketing's 5-minute tick because workflows often have shorter delays). Runs in a dedicated `worker-workflows` Kubernetes fleet (added to §3 container roster) so workflow processing doesn't compete with marketing/notifications/heavy fleets.

Per tick:

1. **Pick up pending step executions**: find `workflow_executions` where `state = 'active' AND next_step_due_at <= now()`
2. For each: resolve the workflow version per the version_strategy, find the current step in the snapshot
3. **Pre-step checks**:
   - If subject was deleted/closed/erased: terminate with reason `subject_unavailable`
   - If workflow was paused/archived since execution started: pause execution with reason `workflow_paused`
   - If execution_timeout_hours elapsed: terminate with reason `execution_timeout`
4. **Execute the step** based on `step_type`:
   - Action steps: dispatch to a step handler (e.g., `SendNotificationStepHandler::execute()`); each handler returns a `StepResult` with status + output context changes + next step ID
   - Wait steps: just compute the next `next_step_due_at` and return without doing work
   - Branch steps: evaluate Rule Engine, pick next step ID, no other action
   - Human task steps: create the `workflow_human_tasks` row and return; next_step_due_at = null until human acts
   - Approval submission: submit to §13 and return; next_step_due_at = null until approval event fires
   - Webhook: dispatch to `worker-webhooks` async; capture result; advance on response
   - Parallel split: spawn child executions, mark parent as waiting
   - Parallel join: check sibling status; if join condition met, advance
   - End / terminate: transition state
5. **Append** to `workflow_execution_steps` with timing + result + error
6. **Update** execution: `current_step_id`, `next_step_due_at`, `execution_context_json`, `last_progress_at`
7. **Emit** analytics events (`workflow.step_completed` etc.)

Idempotent — re-running on a (execution_id, step_id) that already has a `completed` step_execution row is a no-op (the check happens at the start of step handler execution).

Event-triggered + webhook-inbound + workflow-completed triggers don't use the tick — they have their own listeners:
- Event-triggered: `WorkflowEventTriggerListener` consumes the §17 analytics event stream, evaluates trigger filters, creates `workflow_executions`
- Webhook-inbound: HTTP receiver at `/webhooks/workflows/trigger/{brand}/{workflow_code}` verifies signature, creates execution
- Workflow-completed: listener on `workflow.execution_completed` event fires the chained workflow

Scheduled triggers evaluated by a `WorkflowScheduledTriggerEvaluatorJob` running every minute.

### Failure & retry

Per user direction: **retry with backoff**.

When a step fails (handler throws, returns non-OK status, webhook timeout, etc.):

1. The `workflow_execution_steps` row is marked `failed` with error details
2. The engine consults the step's `retry_config` (falling back to workflow default + system default)
3. If `attempt_number < max_attempts`: create a new `workflow_execution_steps` row for the retry, status `retrying`, scheduled per the backoff formula
4. Backoff strategies: `exponential` (default — `initial_delay * 2^(attempt - 1)`), `linear` (`initial_delay * attempt`), `fixed` (`initial_delay`), all capped at `max_delay_seconds`
5. If `max_attempts` exhausted: execution transitions to `state = 'paused_failed_step_retry_exhausted'`; admin alert fires; admin can manually retry, skip the step, or terminate

Step-level retry config overrides workflow defaults; workflow defaults override system defaults. System default: `{max_attempts: 3, backoff_strategy: 'exponential', initial_delay_seconds: 60, max_delay_seconds: 3600}`.

### Concurrency — single instance per subject per workflow

Per user direction: **no concurrent executions of the same workflow on the same subject.**

Enforced via the unique partial index `unique (workflow_id, subject_id) WHERE state = 'active'`.

When a trigger fires for a subject who already has an active execution of the workflow:
- Behavior depends on `entry_mode`:
  - `once_per_subject_lifetime`: silently ignore the trigger (analytics event `workflow.trigger_ignored_already_in_execution`)
  - `re_enter_on_trigger_after_completion`: ignore now; the trigger will be re-evaluated for any future completed-state once-only trigger eligibility

The user explicitly chose this constraint — simpler semantics, avoids double-effect bugs. Different workflows can still run concurrently on the same subject; only multiple instances of the *same* workflow are blocked.

For workflows where admins want re-entry behavior, the workflow definition can include an explicit `terminate_with_reason` step at any point — the next trigger creates a fresh execution.

### Form-based wizard designer

Filament-based step-by-step builder (visual flowchart designer designed-for-later):

**Step 1 — Basics**
- Workflow code (machine identifier), name, description
- Subject kind (radio: Client / Lead / Partner / Transaction / None)

**Step 2 — Trigger**
- Trigger type (radio)
- Trigger-specific config form rendered based on choice
- For event triggers: autocomplete event_code from §17 event registry + optional Rule Engine filter builder
- For scheduled: cron builder helper (with common presets like "every Monday 9am") + timezone selector
- For manual: button label + placement picker (subject's admin resource header / row actions / list bulk actions)
- For webhook: generates secret on save; shown once; admin must copy/paste to external system

**Step 3 — Eligibility filter**
- Rule Engine builder for "the subject must match this when the trigger fires"
- Preview action: "Test against current clients" runs the rule and shows count

**Step 4 — Step graph builder**
- Sequential vertical list of steps; admin adds steps one by one
- For each step: pick type from categorized picker → fill type-specific config → connect to next step
- Branch and parallel steps render as nested sub-lists indented under their parent
- Step types are presented with brief explanations and icons
- For action steps that invoke other engines (notifications, bonuses, approvals), the config form pulls from the relevant catalog (notification templates, bonus campaigns, approval operation types)
- For `call_internal_action`: dropdown of allowlisted actions per brand
- "Preview" button shows the rendered execution flow

**Step 5 — Versioning + entry**
- Version strategy (radio: Live / Pinned with explanation)
- Entry mode (radio: Once per subject / Re-enter after completion)
- Execution timeout (optional; default null = no timeout)

**Step 6 — Defaults**
- Default retry config (max attempts, backoff strategy, initial/max delay)
- Default human-task SLA

**Step 7 — Review & Activate**
- Full step graph preview as a nested list
- Test action: "Dry-run against a specific subject" — simulates execution without side effects (no notifications sent, no records updated; just shows the path that would be taken)
- Activate button (step-up required — `workflow_activate` sensitive op)

**JSON export/import** always available at every step — power users can export the definition, edit in their text editor, import back. Useful for version control of workflows in Git.

### Admin panel

A `Workflows` cluster (alongside the operations clusters):

- **Workflows list** — filterable by status / trigger type / subject kind; columns: code, name, status, active execution count, total executions, completion rate, last activity
- **Workflow Designer** — the multi-step wizard above
- **Versions** — per-workflow version history with diff view (shows what changed between v3 and v4); reverting to a prior version creates a new version that copies the old definition
- **Executions** — list per workflow; filter by state, drill into individual execution showing:
  - Subject + triggered-by info
  - Step-by-step timeline with timing
  - Current state + next step due time
  - Action buttons: terminate, retry-failed-step, skip-to-step (advanced; step-up required as `workflow_execution_manual_intervention`)
- **Human Tasks queue** — for the currently logged-in user; their pending workflow-assigned tasks across all workflows + brands
- **Failed Executions queue** — separate global queue with retry / skip / terminate / fix-and-resume actions
- **Definition Drift queue** — executions paused due to live-versioning definition changes invalidating their current step; admin reviews and routes
- **Workflow allowed internal actions** — admin manages the per-brand allowlist for `call_internal_action`
- **Reports** — executions per workflow, completion vs failed/terminated rate, average duration, step failure rates (which steps fail most often — calibration aid), human-task SLA compliance

### API surface

`/api/admin/workflows/*`:
- Definitions CRUD with version listing
- Activation/pause actions (step-up)
- Executions read with filters; manual intervention actions (step-up for skip/restart-from-step)
- Human tasks read + act (assignee acts on their assigned tasks; manager can act on behalf with step-up)
- Allowed-internal-actions CRUD
- Reports

Inbound webhook receivers: `/webhooks/workflows/trigger/{brand_slug}/{workflow_code}` (per workflow at `/webhooks/workflows/trigger` from the §3 webhook receiver) — HMAC signature verification, body becomes execution context, returns 202 Accepted immediately while the engine picks up the new execution.

### Rule Engine attributes (registered with §11)

Workflow execution state available as attributes for other engines:

- `client.in_active_workflow(workflow_code)` — boolean (default false if no workflow with that code)
- `client.workflow_executions_count(workflow_code, window_days)` — historical count
- `client.last_workflow_completed_at(workflow_code)` — timestamp
- `client.workflow_step_reached(workflow_code, step_id, window_days)` — has this client reached this step
- `client.has_active_human_task_assigned(window_hours)` — useful for "skip notification if they have an open task" patterns
- Similar `partner.*` and `lead.*` variants

These let OTHER engines reference workflow state. Common patterns:
- Marketing campaign (§25) excludes clients in active onboarding workflow ("don't market during onboarding")
- KYC auto-verification (§12) waits for `verify_documentation_workflow` to complete before promoting
- Bonus eligibility (§20) requires `client.workflow_step_reached('first_deposit_path', 'completed_step')`

### Sensitive operations (added to §22 registry)

- **`workflow_activate`** — activating or resuming a workflow (mass-effect guardrail)
- **`workflow_edit_while_running`** — editing a workflow that's `active` with in-flight executions (affects live-versioned executions immediately)
- **`workflow_version_strategy_change`** — flipping a workflow between live and pinned strategies
- **`workflow_execution_manual_intervention`** — admin force-skip / force-restart / force-advance an in-flight execution outside the normal step flow
- **`workflow_allowed_internal_actions_change`** — modifying the per-brand allowlist for `call_internal_action`

### Notifications

Templates seeded under category `workflow` (treated as **service comms** for admin-recipients, transactional; for subject-recipient notifications use existing `lifecycle` / `payments` / etc. categories since those are domain-appropriate):

- `workflow.human_task_assigned_to_you` — sent to assigned user when human-task step creates a task
- `workflow.human_task_sla_at_risk` — sent when due_at approaches (at 80% elapsed)
- `workflow.human_task_sla_breached` — sent on breach to assignee + their manager
- `workflow.execution_failed_admin_alert` — sent to admins when execution enters `paused_failed_step_retry_exhausted`
- `workflow.definition_drift_admin_alert` — sent when live-versioned execution can't find current step in new version
- `workflow.execution_completed_summary` (optional, per-workflow) — admin gets summary of executions completed today

### Analytics events (added to §17 taxonomy)

Under `workflow.*`:
- `workflow.execution_started` (with workflow_code, subject info, triggered_by)
- `workflow.step_started`, `workflow.step_completed`, `workflow.step_failed`, `workflow.step_retrying`
- `workflow.execution_completed`, `workflow.execution_failed`, `workflow.execution_terminated`
- `workflow.execution_paused_definition_drift`, `workflow.execution_paused_retry_exhausted`
- `workflow.human_task_created`, `workflow.human_task_completed`, `workflow.human_task_sla_breached`, `workflow.human_task_expired`
- `workflow.trigger_ignored_already_in_execution` (concurrency safeguard)
- `workflow.webhook_called`, `workflow.webhook_failed`
- `workflow.approval_step_submitted`, `workflow.approval_step_decided` (correlation with §13 approval events)
- `workflow.version_published` (when a new version of a workflow is saved)
- `workflow.activated`, `workflow.paused`, `workflow.archived`

### GDPR interaction (§21)

- **DSAR export** — `workflow_executions.json` + `workflow_execution_steps.json` + `workflow_human_tasks.json` included in the client's DSAR archive, filtered to executions where the subject is this client
- **Erasure (partial)** — workflow executions for the erased client are terminated with reason `subject_erased`; execution step records have PII-bearing fields in `input_context_snapshot_json` and `output_context_changes_json` scrubbed via the `PiiAttributeScrubber` from §3 Observability; structural data (step_id, status, timing) retained for audit
- **Erasure (final, after regulatory retention)** — workflow records for the client hard-deleted per the §21 `client_communications` retention category
- **Retention** — workflow execution data falls under `client_communications` retention category (default 3 years from closure); workflow definitions themselves are retained indefinitely as configuration artifacts unless explicitly archived + deleted by admin

### Compliance interaction (§24)

- Workflows respect `client.tipping_off_restricted` — when a subject is under tipping-off restriction, the workflow engine suppresses notifications, marketing-flavored steps, and any action that would visibly affect the client (continues to log internal state changes)
- Workflow steps that create compliance-relevant actions (account closure, processing restriction, bonus revocation) are subject to the same step-up requirements as the underlying operation, OR the workflow itself is configured to skip those steps for tipping-off-restricted clients

### Integrations recap

- **§7 Activities** — `create_activity` step is a primary action type; workflow events surface in subject timeline
- **§11 Rule Engine** — branch step conditions, eligibility filters, attribute providers for other engines
- **§12 KYC** — workflows can wait for KYC events, branch on verification level
- **§13 Auto-approval** — `submit_to_approval_queue` step; workflow engine listens for approval events to resume
- **§17 Analytics** — workflow events emitted; event-triggered workflows consume the stream
- **§18 Notifications** — `send_notification` step; workflow respects channel preferences + quiet hours
- **§19 Partners** — workflows can operate on partner subjects; partner-related actions
- **§20 Bonuses** — `grant_bonus` step
- **§21 Closure/GDPR** — workflows participate in DSAR + erasure; respect `processing_restricted` flag
- **§22 2FA / Sensitive Operations** — five workflow sensitive ops added to registry
- **§24 Compliance** — tipping-off restriction enforced at workflow execution
- **§25 Marketing Campaigns** — workflows can reference campaign enrollment state; can act as more flexible alternative for non-marketing journeys
- **§26 Support Tickets** — workflows can create tickets, wait for ticket resolution events, escalate based on ticket aging
- **§3 deployment topology** — new `worker-workflows` fleet added to the container roster (added below)
- **§3 observability** — Sentry tagging includes `workflow_code` and `execution_id` for failure tracking; NR transactions named `Workflow: {step_type} - {workflow_code}`
- **§27 Runtime Health** — workflow engine health surfaces in System Status (queue depth on `worker-workflows`, count of `paused_failed_step_retry_exhausted` executions, count of `paused_definition_drift` executions)
- **§28 Release Engineering** — workflow definitions are versioned; live vs pinned strategy maps to deploy-time vs runtime versioning concepts; feature-flag system can gate workflow availability per brand

### Container roster addition (§3 update)

A new worker fleet **`worker-workflows`** joins the §3 deployment topology:

- Handles: `WorkflowEngineJob` ticks, step handler dispatching, human-task SLA monitoring, approval-event listening
- Queues: `workflow-engine-tick`, `workflow-step-dispatch`, `workflow-human-task-monitor`, `workflow-approval-resume`
- Isolated because workflow processing is multi-tenant and bursty (campaign-launched workflows can enqueue hundreds of executions at once), and slow internal-action handlers shouldn't degrade other operational queues
- Replica baseline 2; scales on queue depth via KEDA
- CPU req/limit: 300m/2000m; Memory req/limit: 384Mi/2Gi
- Webhook-step outbound calls dispatch to `worker-webhooks` (already in §3); workflow-inbound webhook receivers go through `app-webhooks`

### Phase 1 wiring

Workflow engine is a substantial late-phase addition (relies on most other domains being in place):

Inserted as Phase 1 step 27 between Customer Support Tickets and Release Engineering. The engine itself is a focused build; ~3 weeks of engineering time for the full v1 scope including form-based designer.

### Out of scope (for v1, designed-for-later)

- **Visual flowchart designer** with drag-and-drop boxes and arrows — form-based wizard for v1; visual designer is a UX upgrade not a capability upgrade
- **BPMN compliance** — no BPMN XML export/import; structured JSON is the only definition format
- **Cross-brand workflows** — workflows are brand-scoped per the multi-tenancy design
- **Workflow A/B testing** — running two versions in parallel for different cohorts to test which performs better; the marketing campaign engine has its A/B mechanism, but generalized workflow A/B is designed-for-later
- **AI-suggested workflow generation** — LLM-assisted "describe what you want, get a draft workflow" is out of scope; designed-for-later as a designer-experience enhancement
- **External orchestration integration** (Temporal, Camunda, n8n federation) — pure native v1
- **Code-defined workflows** — admins define via UI only; no PHP-class-as-workflow pattern. Code-side step handlers are extension points (developers can add new step types to the library), but the workflow definitions themselves are admin-edited data, not code.
- **Compensation steps** — automatic rollback of side effects on workflow failure (e.g., if step 5 fails, run step 5b to undo step 4's bonus grant). Compensation logic would be valuable but adds significant complexity; not in v1 — admins handle failure recovery via the failed-executions queue and data-correction jobs (§28)
- **Workflow simulation against historical data** — "what would this workflow have done last quarter if it had been active?" is a useful product-management feature but is designed-for-later; dry-run against current subjects is supported in v1
- **Multi-region workflow execution** — single-region per §3; multi-region designed-for-later
- **Cron precision sub-minute** — minimum tick is 1 minute; sub-minute scheduling requires shorter ticks which add cost
- **Programmatic workflow definition via API** — definitions managed through the designer UI in v1 (JSON export/import bridges to API workflows for those who want it but full API CRUD is designed-for-later)
- **Step-level performance optimization** — every step runs in the workflow engine job; high-frequency or high-throughput steps (millions per day) may need optimization beyond v1's per-tick processing model

---

## 30. Cross-Cutting Concerns

- **Audit log** — `spatie/laravel-activitylog` enabled on all business models; visible in admin under a record's "History" tab
- **Observers** for the team-cascade rule and brand-stamping
- **Policies** for every model — Filament and API both consult them
- **Feature flags** via `laravel/pennant` (brand-aware)
- **Timezone** — store UTC, render per-user TZ
- **Security** — encrypted credential columns (Laravel cast), 2FA for admin users (filament-google-two-factor or equivalent), rate limiting, CSP headers, signed URLs for sensitive downloads, IP allow-list for admin panel (configurable per brand)
- **Background processing** — every external call (PSP init, platform sync, rate fetch, email send, webhook processing) goes through a queued job with retries + dead-letter handling
- **Webhooks** — both inbound (PSPs) and outbound (configurable per brand: lead created, client KYC approved, deposit completed, etc.) with HMAC signing and retry

### Languages, translation & i18n

All three Filament panels — **admin CRM**, **client portal**, and **partners panel** — are fully translatable, with multiple languages enabled out of the box. The same applies to all client-facing communication (emails, SMS, in-app notifications — already covered in §18) and API error responses.

#### System-supported languages

A `languages` table acts as the system catalog:
- `code` (BCP 47, e.g. `en`, `en-GB`, `de`, `es`, `pt-BR`, `ar`, `zh-CN`)
- `name` (in English — `German`)
- `native_name` (in its own language — `Deutsch`)
- `direction` enum: `ltr` / `rtl`
- `is_active` (system-wide on/off)
- `fallback_code` (when a translation is missing — `de` falls back to `en`)
- `flag_icon` (optional emoji or icon code for UI)
- timestamps

Seed at minimum: `en`, `de`, `es`, `fr`, `it`, `pt`, `pt-BR`, `pl`, `ru`, `tr`, `ar`, `zh-CN`, `ja`, `vi`, `th`, `id`, `hi`. Brands enable a subset via `brands.enabled_locales_json`.

#### Two translation layers

**Layer 1 — Static UI strings** (code-defined). Laravel's standard `lang/` directory, one file per locale. Covers:
- All Filament admin labels (resource names, navigation, action labels, validation messages, etc.) — Filament v5 is i18n-aware out of the box; we publish/override its translation files where we customize labels.
- All portal Blade/Livewire views.
- API error and validation messages.
- Notification template fallback strings.
- Email layout chrome (footer, unsubscribe text, legal boilerplate).

Use both file-based PHP arrays (`lang/{locale}/messages.php`) for namespaced strings and JSON (`lang/{locale}.json`) for free-text translations keyed by the English source. The JSON approach is preferred for portal/email content authored by content teams; the PHP files for keys referenced from code (`__('auth.failed')`).

**Layer 2 — Dynamic content** (admin-authored, DB-backed). Powered by `spatie/laravel-translatable`: any translatable column is stored as JSON keyed by locale, e.g. `name = {"en": "Standard", "de": "Standard", "es": "Estándar"}`. The model's `$translatable` array declares which attributes are translatable. Accessors transparently return the current locale's value with fallback.

Translatable fields across the system include (non-exhaustive):
- **Brand**: `name`, `display_name`, support contact labels, legal/footer text
- **AccountType**: `name`, `description`
- **CustomField**: `label`, `placeholder`, `help_text`
- **Form**: `name`, `description`; each field's `label`, `help_text`, options
- **OnboardingFlow**: `name`, `description`; per-step `title`, `instructions`
- **DocumentType**: `name`, `description`, `instructions_html`
- **VerificationLevel**: `name`, `description`
- **PspConfiguration**: `display_name`, payment-method descriptions
- **NotificationTemplate**: already locale-keyed via separate rows per `(brand, channel, locale)`; this is a different shape from JSON-per-attribute but conceptually the same — and the choice is deliberate because templates need versioning per locale independently
- **Currency**: `name` (display name, not the ISO code)
- **Country reference data** — names already come from `league/iso3166` translations
- **EventDefinition**: `description`
- **ApprovalRule, AccountTypeVisibilityRule, etc.**: `name`, `description` (so admins reading the panel in German see German rule names)

Filament forms render translatable fields via `filament/spatie-laravel-translatable-plugin` — each translatable resource gets a locale-switcher in its create/edit pages that swaps the active editing locale. Tables display the current admin user's locale value with fallback.

#### Locale resolution

Three locale contexts coexist:

1. **Admin user locale** — `users.locale` (nullable, falls back to brand `default_locale`, then to system `app.fallback_locale`). Drives the admin panel's UI and the values shown for translatable DB content there.
2. **Client locale** — `clients.locale` (nullable, falls back to brand `default_locale`). Drives the portal UI, the locale-aware notification template selection from §18, and any communications sent to that client.
3. **Brand default locale** — `brands.default_locale`. Used when neither user nor client has set a preference, and for unauthenticated portal pages (landing, pre-registration).

Resolution at every request:
- Admin panel: middleware sets `App::setLocale(user.locale ?? brand.default_locale ?? app.fallback_locale)`
- Portal: middleware sets `App::setLocale(client.locale ?? brand.default_locale ?? app.fallback_locale)`
- Partner panel: middleware uses the same `client.locale` resolution as the portal (partners are clients with a partner record)
- API: explicit `Accept-Language` header overrides the user/client default for a single request (for embedded portals or partner integrations)
- Job context: `BrandAwareJob` from §4 also restores the relevant locale when running on behalf of a client/user so queued emails/notifications render correctly

Validate any locale write against the brand's `enabled_locales_json` so a client can't pick a locale the brand doesn't support.

#### Capturing client locale

Captured automatically at several points (in order of priority):
1. Explicit selection from the language switcher in the portal
2. Onboarding flow (§9) — locale is a first-class step / field
3. Registration request — derived from the browser's `Accept-Language` header against the brand's enabled locales (best-effort)
4. Geolocation hint — last-resort guess from IP country mapping

The portal exposes a language switcher in the top bar that updates `clients.locale` (persisted, not just session) and reloads. The admin panel exposes the same for `users.locale` in the user profile menu.

#### RTL languages

For RTL locales (Arabic, Hebrew, Farsi, Urdu), the application sets `dir="rtl"` on the root element based on the current language's `direction`. Tailwind classes use logical properties (`ms-*` / `me-*` instead of `ml-*` / `mr-*`) where layout matters. Filament v5 handles its own panel chrome for RTL natively; we mirror this in the portal layout.

#### Date, number, currency formatting

Use PHP's `IntlDateFormatter` and `NumberFormatter` keyed by the current locale rather than hand-rolled formatting. A small `Format` helper in `App\Support\Format` wraps these for use across views and notification templates:
- `Format::money($amount, $currency)` — locale-aware currency formatting
- `Format::date($value, $style)` — locale-aware date
- `Format::number($value, $decimals)` — locale-aware decimal separator

Notification template helpers (`{{ amount | money(currency) }}` from §18) call into this.

#### Translation management workflow

- **Static strings**: developers add keys to `lang/en/*` and `lang/en.json` at code-write time. Translations to other locales handled via:
  - A `lang:scan` artisan command that finds new keys missing in non-English files and writes them with empty values, ready for translator handoff
  - Optional translation export to a TMS (Crowdin, Lokalise, Phrase) via CI step — out of scope for v1 but the export script lands as a stub
- **Dynamic content**: admins author all locales via Filament's locale-switcher in the resource forms. Missing locale values fall back gracefully — clients/users never see English literals if their locale is missing, they see the brand-default-locale value.
- **A `translation_coverage` admin page** lists translatable models with completion percentages per locale ("AccountType: en 100%, de 100%, es 60%") so admins can chase down gaps.

#### Client notification preferences (cross-reference)

The `client_notification_preferences` table from §18 governs category × channel opt-ins. Combined with `clients.locale` and `clients.quiet_hours_*`, this gives clients full control over how, when, and in what language they receive communication. The portal "Communication Preferences" page surfaces all three together: language picker, quiet hours, and the category × channel toggle grid.

#### Out of scope (for v1, designed-for-later)

- Inline translation editor in Filament (clicking a string in the UI to edit its translation)
- Crowdsourced/community translations
- Auto-translation via DeepL/Google as a draft-fill step (interface points exist; no v1 implementation)
- Per-region currency/date overrides distinct from language (e.g. English speakers in different regions wanting different date formats — locale code carries this when the BCP 47 variant is used, but no separate region selector beyond locale)


### Soft deletes (default for every model unless listed otherwise)

Soft deletes are **the default for every model in the system**. Each business model uses Laravel's `SoftDeletes` trait, ships with a `deleted_at` (nullable timestamp) column on its migration, and exposes `restore` and `forceDelete` actions in its Filament resource (gated by permissions — `restore` for most roles with delete rights, `forceDelete` for a small set typically including only super-admins and compliance).

Models that get soft deletes (non-exhaustive, indicative of the universality of the rule): `Brand`, `User`, `Team`, `Client`, `Lead`, `LeadAttribution`, `Activity`, `Call`, `Note`, `Reminder`, `Task`, `CustomField`, `CustomFieldValue`, `ModelLayout`, `OnboardingFlow`, `ClientOnboardingProgress`, `Form`, `FormSubmission`, `Document`, `DocumentType`, `DocumentRequirement`, `KycConfiguration`, `VerificationLevel`, `Transaction`, `InternalTransfer`, `PspConfiguration`, `Currency`, `ExchangeRate`, `AccountType`, `AccountTypeVisibilityRule`, `AccountTypePermission`, `AccountTypeGroupRule`, `TradingAccount`, `Trade`, `PlatformConfiguration`, `PlatformSymbol`, `PlatformGroup`, `TelephonyConfiguration`, `UserTelephonySetting`, `ApprovalRule`, `ApprovalSettings`, `EventDefinition`, `AnalyticsFunnel`, `AnalyticsSegment`, `AnalyticsDestination`, `NotificationChannelConfiguration`, `NotificationTemplate`, `NotificationTrigger`, `Notification` (delivery log), `TelegramLink`, `Language`, `Jurisdiction`, `Partner`, `CommissionPlan`, `CommissionPlanRule`, `PartnerTreeSplit`, `PartnerClientRebate`, `PartnerTrackingLink`, `PartnerBanner`, `CommissionRecord`, `PartnerPayout`, `BonusCampaign`, `BonusGrant`, `PromoCode`, `ClientClosureRequest`, `DataSubjectAccessRequest`, `RectificationRequest`, `ErasureRequest`, `ConsentPurpose`, `DormancySettings`, `RetentionCategory`, `AuthenticationFactor`, `TwoFactorPolicy`, `AuthenticationFactorResetRequest`, `DuplicateDetectionRule`, `DuplicateCandidate`, `MarketingCampaign`, `MarketingCampaignStep`, `MarketingCampaignEnrollment`, `ScreeningConfiguration`, `ScreeningRecord`, `ScreeningMatch`, `ClientRiskAssessment`, `TransactionMonitoringRule`, `TradingAbuseRule`, `ComplianceAlert`, `ComplianceCase`, `RegulatoryReport`, `SupportConfiguration`, `SupportTicket`, `SupportAssignmentRule`, `SupportSlaConfiguration`, `SupportMacro`, `SupportAgentMapping`, `WorkflowDefinition`, `WorkflowExecution`, `WorkflowHumanTask`, `WorkflowInboundWebhookSecret`, `WorkflowAllowedInternalAction`, `BrandTheme`, `BrandAsset`, `AddressValidationConfiguration`.

#### Explicit exceptions (no soft deletes)

A small set of models are append-only or derived and don't use soft deletes — hard-delete or retention-based purge instead:

- **Audit/event stores** — `activity_log` entries (Spatie), `analytics_events`, `partner_clicks`, `approval_decisions`, `platform_operations` ledger, `bonus_wagering_progress` (per-trade contribution log, append-only), `promo_code_redemptions` (audit log), `consent_records` (append-only per §21), `data_breach_incidents` (append-only after creation per §21), `erasure_log` (the immutable receipt of erasure actions), `authentication_otp_challenges` (transient; ~90-day audit retention then hard-deleted), `step_up_tokens` (transient; same retention), `authentication_recovery_codes` (used codes retained for audit; expired batches hard-deleted by retention), `client_merges` (append-only merge audit per §23; reversal creates a new merge-reversal record rather than deleting), `client_duplicate_index` (operational index; rebuilt on demand, not user-deletable), `marketing_campaign_step_sends` (append-only send log per §25; purged via §21 `marketing_events` retention category), `container_heartbeats` (auto-purged after 7 days of no heartbeat per §27; not user-deletable), `scheduled_task_runs` (per-execution log per §27; 90-day retention), `provider_health_snapshots` (live operational state per §27; recomputed continuously, not user-deletable), `queue_health_snapshots` (live queue metrics per §27; recomputed every 30s), `sanctions_list_entries` + `sanctions_list_refreshes` (reference data refreshed from public sources per §24; never user-edited, overwritten by refresh; delisted entries retained but flagged), `support_ticket_messages` (conversation thread per §26; append-only audit, purged via §21 `client_communications` retention category), `feature_flag_changes` (append-only flag-toggle audit per §28), `data_backfill_runs` (append-only after creation per §28; pause/resume updates state_json but not history), `workflow_versions` (append-only definition version history per §29; never user-deleted, supersedes only by adding new versions), `workflow_execution_steps` (append-only per-step audit log per §29; purged via §21 `client_communications` retention category when execution is past retention window), `brand_theme_versions` (append-only theme version history per §4; never user-deleted, supersedes only by adding new versions). These are immutable history; deletion is purge-by-retention-window, not user-driven row deletion.
- **Materialized aggregates** — `daily_event_aggregates` and any other rollup tables. Derived data; truncate-and-rebuild semantics.
- **Sync state mirrors** — `trade_sync_states`, `whatsapp_conversations` (the 24-hour-window timestamps from §18). Derived/state-cache; hard delete when parents are force-deleted.
- **Pivot tables** — `brand_user`, `team_user`, `teamables`, `account_type_groups`. Detach is a hard delete.
- **Preferences with bool toggles** — `client_notification_preferences`. Updates are upserts on the bool, not row deletions.
- **Webhook dead-letter and queue jobs** — operational, not domain. Hard delete on retention.
- **`identity_aliases`** — operational graph used by the analytics resolver. Hard-delete safe.

If you find yourself adding a new model and reaching for "should this have soft deletes," default to **yes**. The above list is the closed set of exceptions; extending it requires an ADR documenting why.

#### Global-scope behavior

The default Eloquent global scope from the trait hides soft-deleted rows from every query. This composes correctly with the existing `BelongsToBrandScope` and `TeamAccessScope` — order of application is: tenant filter → team filter → soft-delete filter, all applied automatically. Filament resources automatically respect this; the standard "Trashed" filter (Filament's `TrashedFilter`) lets users with the right permission view soft-deleted rows.

API endpoints follow the same default — soft-deleted rows are invisible. An optional `?include_trashed=1` query parameter on listing endpoints surfaces them, gated by the same permission used in Filament.

#### Cascade strategy on soft delete

When a parent is soft-deleted, related records do **not** automatically soft-delete. Instead, each business model declares its relationship to deletion explicitly:

- **Pure cascade** (`cascadeSoftDeletes` from a small custom trait) — child rows that have no meaning without the parent. Example: when a `Form` is soft-deleted, its `FormSubmission` rows soft-delete too. When a `Lead` is soft-deleted before conversion, its `LeadAttribution` row soft-deletes. When a `Document` is soft-deleted, its Media Library files are *not* deleted — they're flagged inaccessible until force-delete.
- **Block** — refuse to soft-delete the parent while active children exist. Example: a `Client` with non-closed `TradingAccount` rows cannot be soft-deleted from the UI; admin must close the accounts first. Similarly, a `Brand` cannot be soft-deleted while it has active `Client` records.
- **Detach** — children persist but lose the relationship. Example: when a `Team` is soft-deleted, its `teamables` pivot rows are hard-deleted (since pivots don't soft-delete), but the formerly-associated business records remain in their other teams.
- **No effect** — explicit non-action. Example: soft-deleting a `User` (admin) leaves their authored notes, calls, and reviewed documents intact; `user_id` references stay valid because we don't `cascade` and we don't null them out (audit trail integrity).

These policies are declared on each model via a `softDeleteCascade(): array` method that the deletion observer consults, so the rules are co-located with the model rather than scattered across service code.

#### Restore semantics

Restoring a soft-deleted record restores it alone — cascading restore is opt-in per model, not the default. After restore, the model fires a `Restored` event so subscribers (search indexers, cache invalidators, analytics) can re-include the row. Filament's restore action prompts for confirmation when cascade-restore is available.

#### Force-delete and right-to-erasure

`forceDelete` is reserved for two cases:

1. **Administrative cleanup of mistakes** — gated by a `models.force_delete` permission typically held only by super-admins. Audit-logged.
2. **GDPR / right-to-erasure** — a dedicated `EraseClientAction` (and analogous `EraseLeadAction`) goes beyond force-delete: it purges PII columns on the client record while keeping the row for foreign-key integrity (a tombstone with anonymized identifiers), force-deletes documents and KYC payloads, runs the `EraseClientAnalyticsJob` (§17) to scrub analytics PII, and writes an erasure receipt to a dedicated `erasure_log` table. Soft delete is not enough for GDPR — that's why this dedicated path exists. The broader regulatory-hold-aware orchestration around this action (consent management, retention policies, DSAR fulfillment, the partial → final erasure flow) lives in §21 Account Closure, Dormancy & GDPR Compliance; this section just describes the mechanical action itself.

The distinction matters: soft delete is a UX convenience for "I deleted by mistake, restore please"; force-delete is an admin-mistakes escape hatch; erasure is a regulatory obligation orchestrated by §21. Three different flows, three different permissions, three different audit trails.

#### Uniqueness constraints

Unique indexes on columns that can collide with soft-deleted rows are scoped to non-deleted rows. MySQL doesn't support partial indexes (no `WHERE deleted_at IS NULL` syntax), so the canonical pattern is a generated column that is non-NULL only when the row is active, with a unique index on that generated column. MySQL treats NULL as distinct in unique indexes, so soft-deleted rows (NULL key) don't collide while active rows enforce uniqueness. Document this pattern in `docs/conventions/soft-deletes.md` with a worked example (see §28 lock-aware patterns for the full SQL template) so the next migration doesn't accidentally break the rule.

---

## 31. Data Model Cheat Sheet (top-level FKs)

```
brands (1) ── (n) users (admin)         via brand_user pivot (many-to-many)
brands (1) ── (n) clients
brands (1) ── (n) teams
brands (1) ── (n) leads ── converts to ─ clients
(address fields inline on clients, leads, partners per §6 — `address_line_1`, `address_line_2`, `city`, `state_or_region`, `state_or_region_code`, `postal_code`, `country_code`, `subdivision_code`, `address_verification_status`, `address_verified_at`, `address_verified_via_document_id`, `address_normalized_json`, `address_geolocation_lat`/`lng`, `tax_residence_country_codes_json`, `is_us_tax_resident`; history via `activity_log` from Spatie)
brands (1) ── (n) address_validation_configurations      (per-brand provider config for autocomplete + validation per §6)
brands (1) ── (n) jurisdictions          (admin-defined categories; one row per brand + jurisdiction code)
brands (1) ── (1) brand_themes            (visual identity per brand; color palette + typography + custom CSS + email/PDF theming per §4)
brand_themes (1) ── (n) brand_theme_versions   (append-only version history for revert capability)
brands (1) ── (n) brand_assets            (logos / favicons / OG images / login backgrounds / email/PDF assets / custom fonts via Spatie Media Library)
brands (1) ── (n) country_jurisdictions  (per-brand country→jurisdiction mapping; one row per brand + country)
countries (system catalog) ── referenced by clients.country, country_jurisdictions.country_code
clients ── (1) jurisdiction              (resolved via country_jurisdictions; nullable for unmapped countries with no brand default)
languages (system catalog) ── referenced by brands.enabled_locales_json, clients.locale, users.locale
brands (1) ── (n) document_types
brands (1) ── (n) document_requirements
brands (1) ── (n) verification_levels
brands (1) ── (n) kyc_configurations
brands (1) ── (n) approval_rules           (per operation_type: deposit/withdrawal/internal_transfer/partner_application/partner_payout — extensible)
brands (1) ── (n) approval_settings        (one row per operation_type per brand)
brands (1) ── (n) event_definitions        (analytics event taxonomy)
brands (1) ── (n) notification_channel_configurations  (per-channel provider config with fallback chain)
brands (1) ── (n) notification_templates   (per channel × locale; versioned)
brands (1) ── (n) notification_triggers    (event → template + channels mapping)
clients (1) ── (n) client_notification_preferences  (category × channel subscribed bool)
clients (1) ── (0..n) telegram_links       (bot chat_id binding per brand; nullable until client links)
clients/brands ── (n) whatsapp_conversations  (last-inbound timestamps for 24h-window tracking)
clients (1) ── (n) notifications           (delivery log per send attempt, with status + tracking timestamps)
clients (1) ── (0..1) partners            (partner is a 1:1 extension of client per brand)
partners (1) ── (0..n) partners            (self-ref via parent_partner_id; multi-tier downline)
partners ── (n) partner_tree_splits        (per parent→child edge, partner-controlled override rate)
partners ── (n) partner_client_rebates     (partner-decided rebate % per referred client)
brands (1) ── (n) commission_plans
partners (n) ── (1) commission_plans
partners (1) ── (n) partner_tracking_links
brands (1) ── (n) partner_banners
partners (1) ── (n) partner_clicks         (high-volume, partitioned by clicked_at month)
commission_records (n) ── (1) commission_records   (parent_commission_record_id; chains tier 0 → tier N + client rebate)
partners/clients (n) ── (n) commission_records  (recipient_type polymorphic: partner or client_rebate)
commission_records (n) ── (0..1) trading_accounts  (wallet_credit_transaction_id resolves to the wallet account holding the funds — IB wallet for partner records, cashback wallet for client_rebate records)
partners (1) ── (n) partner_payouts        (legacy / admin-batch path only; primary flow is partner withdrawal from IB wallet)
lead_attribution ── (0..1) partners / (0..1) partner_clicks   (partner_id + partner_click_id FKs locked at registration time)
brands (1) ── (n) analytics_events         (high-volume, partitioned by occurred_at month)
brands (1) ── (n) analytics_funnels        (saved funnel definitions)
brands (1) ── (n) analytics_segments       (saved client segments)
brands (1) ── (n) analytics_destinations   (forwarding config: Mixpanel/Amplitude/Segment/GA4/warehouse)
clients (1) ── (n) analytics_events        (denormalized FK; via subject_id when subject_type=client)
clients (1) ── (n) identity_aliases        (anonymous_id → client_id stitching)
transactions/internal_transfers ── (n) approval_decisions  (audit of every decision, polymorphic)
transactions/internal_transfers ── (n) approval_review_steps  (for multi-step chains, polymorphic)
brands (1) ── (n) platform_configurations ── (n) platform_symbols  (fetched manually from the platform)
brands (1) ── (n) platform_configurations ── (n) platform_groups   (fetched manually from the platform)
brands (1) ── (n) account_types ── (n) account_type_visibility_rules
account_types (1) ── (n) account_type_permissions   (per action, verified/unverified, optional rule override)
account_types (n) ── (n) platform_groups            (via account_type_groups pivot)
account_types (1) ── (n) account_type_group_rules   (priority-ordered group-assignment decision table)
trading_accounts (n) ── (1) account_types
trading_accounts (n) ── (1) platform_groups          (the specific group the account landed in)
trades (n) ── (1) platform_symbols                                 (nullable until catalog is fetched)
clients (1) ── (n) trading_accounts ── (n) transactions
clients (1) ── (n) internal_transfers   (source_account + destination_account, same client)
internal_transfers (1) ── (2) transactions   (the two paired legs, plus optional reversal)
clients (1) ── (n) trading_accounts ── (n) trades       (mirrored from platform)
trading_accounts (1) ── (1) trade_sync_states          (sync watermark + health)
account_types (1) ── (n) trading_accounts              (kind enum: trading | wallet)
trading_accounts ── (0..1) internal_wallet_balances    (authoritative balance for wallet-kind accounts)
brands (1) ── (n) bonus_campaigns                      (admin-defined recipes, with snapshot pattern)
bonus_campaigns (1) ── (n) bonus_grants                (per-client instances with own state)
bonus_grants (1) ── (n) bonus_wagering_progress        (per-trade contribution log)
brands (1) ── (n) promo_codes                          (one code → one campaign)
promo_codes (1) ── (n) promo_code_redemptions          (audit + per-client cap enforcement)
clients (1) ── (n) bonus_grants                        (their bonus history)
clients (1) ── (n) form_submissions
clients (1) ── (0..n) client_closure_requests           (lifecycle closure flow per §21)
clients (1) ── (0..n) data_subject_access_requests      (GDPR DSAR per §21)
clients (1) ── (0..n) rectification_requests            (GDPR Article 16 per §21)
clients (1) ── (0..n) erasure_requests                  (GDPR Article 17 per §21; partial vs final)
clients (1) ── (n) consent_records                      (append-only consent log per (purpose, version))
brands (1) ── (n) consent_purposes                      (admin-defined consent catalog)
brands (1) ── (n) dormancy_settings                     (one row per brand; jurisdiction overrides via §4 metadata)
brands (1) ── (n) retention_categories                  (system-seeded + brand-overridable durations)
brands (1) ── (n) data_breach_incidents                 (append-only after creation)
(global) feature_flags                                   (per-deployment toggles per §28; can target per-brand via targeting_json)
feature_flags (1) ── (n) feature_flag_changes            (append-only audit per §28)
(global) data_backfill_runs                              (long-running data migration jobs per §28; resumable + audit-logged)
brands (1) ── (n) maintenance_windows                    (scheduled and historical windows per §28; for client communication)
brands (1) ── (n) workflow_definitions                  (admin-designed automations per §29)
workflow_definitions (1) ── (n) workflow_versions       (append-only version history with definition_snapshot_json)
workflow_definitions (1) ── (n) workflow_executions     (per-subject per-trigger executions)
workflow_executions (1) ── (n) workflow_execution_steps (append-only per-step audit log per §29)
workflow_executions (1) ── (n) workflow_human_tasks     (human-task step assignments + SLA tracking)
workflow_definitions (1) ── (0..1) workflow_inbound_webhook_secrets  (HMAC secret for webhook-inbound triggers)
brands (1) ── (n) workflow_allowed_internal_actions     (allowlist for call_internal_action step type)
brands (1) ── (n) two_factor_policies                   (per-brand 2FA enforcement matrix per §22)
brands (1) ── (n) sensitive_operations                  (step-up-required operations registry per §22)
brands (1) ── (n) duplicate_detection_rules             (admin-defined per §23)
brands (1) ── (1) duplicate_score_thresholds            (one row per brand: informational/review/block thresholds)
clients (1) ── (n) client_duplicate_index               (precomputed match keys per (client, rule); detection lookup)
clients (n) ── (n) clients via duplicate_candidates     (suspected duplicate pairs; status detected→under_review→merged/dismissed_*)
clients (n) ── (1) clients via client_merges.primary    (merge audit; append-only; reversal-eligible window)
clients (1) ── (0..1) clients via merged_into_client_id (tombstone pointer on the merged client to its surviving primary)
users/clients ── (n) authentication_factors             (TOTP / WebAuthn enrollments, polymorphic over subject)
users/clients ── (n) authentication_recovery_codes      (batch-generated one-time codes, argon2id hashed)
users/clients ── (n) authentication_otp_challenges      (transient OTP delivery records via §18)
users/clients ── (n) step_up_tokens                     (short-lived, operation-scoped, one-time use)
users/clients ── (n) authentication_factor_reset_requests   (admin-assisted recovery workflow)
brands (1) ── (n) marketing_campaigns                   (audiences + sequences per §25)
brands (1) ── (n) screening_configurations              (per (brand × screening_type) with data_source enum kyc_bundled/standalone_provider/crm_internal per §24)
(global) sanctions_list_entries                          (consolidated public sanctions lists; refreshed daily; shared across brands; used only when data_source = crm_internal per §24)
(global) sanctions_list_refreshes                        (per-source refresh audit per §24)
clients (1) ── (1) client_risk_assessments              (current risk score + factor breakdown; history rows superseded per §24)
clients/leads ── (n) screening_records                  (polymorphic; one per screening run)
screening_records (1) ── (n) screening_matches          (individual hits within a run; review status per match)
brands (1) ── (n) transaction_monitoring_rules          (admin-defined per §24)
brands (1) ── (n) trading_abuse_rules                   (admin-defined; separate table for distinct permissions)
clients (1) ── (n) compliance_alerts                    (single rule firings; consolidated into cases)
clients (1) ── (n) compliance_cases                     (investigation containers; alerts roll up)
compliance_cases (1) ── (n) regulatory_reports          (STR/SAR/CTR drafts and submissions per §24)
brands (1) ── (1) support_configurations                (mode external_zendesk/external_freshdesk/native per §26)
brands (1) ── (n) support_assignment_rules              (native mode auto-assignment per §26)
brands (1) ── (n) support_sla_configurations            (native mode SLA per (priority × category) per §26)
brands (1) ── (n) support_macros                        (native mode canned responses per §26)
brands (1) ── (n) support_agent_mappings                (external mode CRM-user ↔ external-agent map per §26)
clients/leads ── (n) support_tickets                    (snapshot in external mode, primary store in native mode per §26)
support_tickets (1) ── (n) support_ticket_messages      (conversation thread; append-only)
marketing_campaigns (1) ── (n) marketing_campaign_steps (ordered sequence)
marketing_campaign_steps (1) ── (n) marketing_campaign_step_templates (per-arm template mapping; 1 row per step×arm)
marketing_campaigns (1) ── (n) marketing_campaign_enrollments (per-subject enrollment with sticky arm assignment)
marketing_campaign_enrollments (1) ── (n) marketing_campaign_step_sends (append-only send log)
analytics_segments (1) ── (n) marketing_campaigns       (segment defines campaign audience)
event_definitions (1) ── (n) marketing_campaigns        (event_code defines campaign conversion goal)
container_heartbeats                                     (per-container liveness records per §27; auto-purged after 7 days of no heartbeat)
scheduled_task_runs                                      (per-execution scheduled-job log per §27; 90-day retention)
brands (0..1) ── (n) provider_health_snapshots           (per (brand, provider_kind, provider_identifier) rolling state; brand_id nullable for system-wide)
queue_health_snapshots                                   (per-queue rolling depth/throughput/state; updated every 30s)
clients (1) ── (n) documents             (each tied to a document_type)
clients (1) ── (1) verification_level    (current level, nullable)
leads/clients (1) ── (n) activities (polymorphic subject)
* (any) ── (n) teamables (polymorphic) ── (n) teams
* (any with HasCustomFields) ── (n) custom_field_values
```

---

## 32. Deliverables — Phase 1 (in this order)

1. Project skeleton + package install + **Filament v5 panels (admin, portal, partner)** + Sanctum + Horizon configured + i18n foundation (`languages` table seeded with the standard list, `spatie/laravel-translatable` configured, Filament translatable plugin, locale-detection middleware for all three panels, RTL support in the layout, `Format` helper for locale-aware money/date/number, `lang/en/*.php` + `lang/en.json` skeletons in place); **Sail-based dev environment** (`docker-compose.yml` with `app` + MySQL 8.0+ + Redis + MinIO + Mailpit + Reverb services; `mock-mt4` / `mock-psp` / `mock-kyc` stubs scaffolded in `dev/mocks/`); **multi-stage production Dockerfile** that produces a single image used across all PHP container roles with `CONTAINER_ROLE`-driven entrypoint script (web / webhooks / scheduler / worker-default / worker-notifications / worker-analytics / worker-trading / worker-commissions / worker-marketing / worker-heavy / worker-webhooks); **queue topology** wired in code per §3 (notification queues, analytics queues, trading queues, commission queues, marketing queues, heavy queues — each job class declares its target queue via `viaQueue()`); Horizon configured with per-queue tuning; **observability stack** wired from day one — `sentry/sentry-laravel` SDK installed with `before_send` PII scrubbing hook + `BrandContext`/subject/queue/container-role scope tagging, New Relic PHP agent baked into the production Dockerfile with per-`CONTAINER_ROLE` `NEW_RELIC_APP_NAME` env, `intouch/newrelic` bridge for transaction naming + custom attributes, `PiiAttributeScrubber` shared between both, Monolog JSON formatter in prod for log parsing, `@sentry/browser` in `resources/js/app.js` with Vite source-map upload step in CI, Telescope as the dev-only local equivalent (gated to dev/staging only via `register()` env check), NR Terraform module scaffolded for alert policies in the deployment repo; **in-app runtime health** per §27 — `spatie/laravel-health` installed with role-aware check registration (different checks per `CONTAINER_ROLE`), `/health/live` + `/health/ready` + `/health/deep` endpoints live, `container_heartbeats` + `scheduled_task_runs` + `provider_health_snapshots` + `queue_health_snapshots` tables migrated, `RegisterHeartbeatJob` middleware wired, `ScheduledTaskWrapper` listening to Laravel's scheduled-task events, provider gateway middleware populating provider snapshots on every external call, background jobs (`DetectOverdueScheduledTasksJob`, `RecomputeProviderHealthStatesJob`, `RecomputeQueueHealthJob`) scheduled, Filament `System Status` page scaffolded with cards filling in as their data sources come online
2. Brands as Filament tenants (`->tenant(Brand::class)`) with `default_locale` and `enabled_locales_json` configured, `User` (with `locale` field) implementing `HasTenants`, `brand_user` pivot, Filament tenant switcher live, `BelongsToBrand` trait + observer, `BrandAwareJob` base (restores locale when running), `ResolveBrandContext` API middleware (honors `Accept-Language`), Spatie permissions wired to Filament's tenant for per-brand roles, **jurisdictions** (`jurisdictions` table per brand, `country_jurisdictions` per-brand mapping table with `is_blocked_for_registration` flag, global ISO 3166-1 `countries` seed, `JurisdictionResolver` with per-request cache, registered as Rule Engine attribute provider `client.jurisdiction.*` and `lead.jurisdiction.*`, Filament Jurisdictions resource + Country Mapping page + unmapped-countries widget), **branding & theming** (`brand_themes` one-to-one with brand + `brand_theme_versions` append-only history + `brand_assets` for media-library-backed logos/favicons/OG/email-PDF assets/custom fonts; design tokens with anchor-color picker + HSL ramp generation (chroma.js equivalent) + WCAG AA contrast validation; CSS custom property compilation injected per-brand into `<head>` with per-version cached CSS file at `/storage/brand-themes/brand-{id}-v{version}.css`; sabberworm/php-css-parser-based validation of admin-uploaded custom CSS with security scrubbing (strip @import/font-face external URLs / expression / javascript URLs / -moz-binding / pointer-events lockouts) + 50KB size cap + `[data-brand-id]` scoping; custom CSS scope enum portal_only/partner_only/portal_and_partner/all_panels_including_admin; separate `email_theme_json` consumed by §18 MJML templates + `pdf_theme_json` consumed by laravel-html-to-pdf; Filament Branding section per brand (Colors/Typography/Layout/Assets/Custom CSS Monaco editor with live preview/Email/PDF/Preview/Versions tabs); step-up required for `brand_theme_publish_custom_css` and `brand_theme_revert_to_prior_version` sensitive ops; theme version increments cache-bust the served CSS; auto-revert on §27 synthetic-check failure within 5min of publish)
3. Teams (record-level) + `BelongsToTeams` trait + `TeamAccessScope` + cascade job
4. **REST API foundation** — establishes the conventions every subsequent feature step builds on. Includes: three route groups scaffolded (`/api/admin/v1/*`, `/api/portal/v1/*`, `/api/partner/v1/*`) with appropriate auth guards (Sanctum personal-access-token for admin, OAuth bearer + 2FA-aware middleware for portal, OAuth bearer + step-up-token middleware for partner), `ResolveBrandContext` API middleware (slug-in-path or `X-Brand` header → brand binding), standard error response envelope (`{error: {code, message, details, request_id}}` with stable `code` values), rate-limiting per (subject_kind, endpoint_class) with Redis-backed counters and `X-RateLimit-*` response headers, OpenAPI generator wired to scaffold + extend with each feature's endpoint registrations (admins generate the spec via `php artisan openapi:generate` at any time; CI publishes the current spec as a build artifact on every release), versioning headers (`API-Version`, `Deprecation`, `Sunset`) populated automatically when a deprecated route is hit per §28, request-id correlation flowing through Sentry/NR observability per §3, request/response logging with PII scrubbing via `PiiAttributeScrubber` shared with §3, idempotency-key support for POST/PUT/PATCH endpoints (Redis-backed dedupe window default 24h), webhook receivers route group at `/webhooks/{provider}/*` separately mounted on `app-webhooks` per §3 with signature-verification middleware. **From this step onward, every feature-building step is responsible for delivering its own API endpoints alongside the Filament UI work** — Phase 1 step descriptions implicitly include "+ corresponding `/api/{admin,portal,partner}/v1/{feature}/*` endpoints documented in OpenAPI". The final REST API step (step 28 below) becomes polish + partner-API completion + OpenAPI publication rather than the bulk of API work.
5. Leads + attribution table + JS tracker + public capture endpoint + **address (single, inline on lead / client / partner)** — `address_line_1`, `address_line_2`, `city`, `state_or_region`, `state_or_region_code`, `postal_code`, `country_code` (required field for jurisdiction routing; typically the only field present on fresh leads), `subdivision_code` (ISO 3166-2), `address_verification_status` enum (unverified / pending_verification / verified_by_kyc_provider / verified_by_proof_of_address_document / verified_by_address_lookup_api / disputed), `address_verified_at` + `address_verified_via_document_id` + `address_verified_by_user_id`, `address_normalized_json` (validation provider output), `address_geolocation_lat`/`lng`, `tax_residence_country_codes_json` (nullable; populated only when tax residence differs from `country_code` — FATCA/CRS support), `is_us_tax_resident` denormalized boolean; address history captured automatically via `spatie/laravel-activitylog` (no separate `previous_addresses` table); `AddressValidationProvider` interface with adapters Google Maps/Lob/Smartystreets/Postcoder/Loqate/None for autocomplete + validation + geocoding; `address_validation_configurations` per brand; `CountryAddressFormatService` for country-format-aware display rendering with ~50 countries at install; new `address` form field type for §10 forms with country-adaptive layout + autocomplete; address-change-as-material-event integration with §12 KYC re-verification + §24 compliance re-screening + §23 duplicate re-check; verification status auto-resets to `unverified` on any address field change; Rule Engine attributes (`client.country_code`, `client.postal_code`, `client.has_complete_residential_address`, `client.address_is_verified`, `client.address_verification_source`, `client.address_matches_kyc_document`, `client.has_changed_residential_address_in_window(window_days)` querying activity_log, `client.days_since_address_last_changed`, `client.tax_residence_country_codes_json`, `client.is_us_tax_resident`); FATCA/CRS report generation designed-for-later; admin client/lead detail Address subsection with address-history panel powered by activity_log + map preview + verification panel + re-verify action
6. Clients (basic CRUD with `locale` field validated against brand `enabled_locales_json`, conversion from Lead carries locale forward, language switcher in portal top bar persists to client record)
7. Activities baseline (notes/reminders/tasks) + Tasks Kanban view + manual call logging with recording upload (Media Library)
8. Telephony abstraction + one provider reference implementation (e.g. Twilio) + stubs for 3CX/Voiso/Intercom + per-brand and per-user config + click-to-call wired into the UI + inbound webhook routing + recording playback (signed URLs + URL proxy)
9. Custom Fields engine + Layout management
10. Rule Engine + RuleBuilder Filament component
11. Forms + Submissions + approval workflow + portal gating
12. Onboarding flows (forms + wizards) + portal first-login routing — Note: lands before Documents but consumes document requirements; ship the onboarding container first with placeholder for document steps, then Documents (step 13) lights up the actual upload UI
13. Documents — document types, requirements (rules-driven), upload (client + admin), review workflow with rejection reasons, expiry handling, version history; KYC provider abstraction with Sumsub reference implementation + Onfido skeleton; webhooks + nightly reconciliation; Verification levels + evaluator + auto-promotion + gating attributes exposed to Rule Engine
14. Currencies + Exchange rate providers + Converter
15. PSP abstraction + Stripe reference implementation + admin config + portal deposit/withdraw (consumes verification level for gating) + Internal transfers (state machine with atomic compensation, cross-currency via CurrencyConverter, cross-platform support, bucket rules, per-brand settings + Rule Engine eligibility, admin + portal UIs, transactions linked via `internal_transfer_id`) + Auto-approval engine (extensible `approval_rules` table — ships covering deposits, withdrawals, internal_transfers; later operations including partner_application and partner_payout register through the same mechanism in step 18; expanded RuleAttribute set with deposit/withdrawal/transfer-specific attributes and aggregate metrics, manual-review queue Filament page with per-operation tabs, multi-step approval chains, `approval_decisions` audit table with evaluated_rules snapshot, SLA tracking and breach alerts, per-brand default decisions and notification config)
16. Trading platform abstraction + stub implementations + portal account opening (consumes verification level for gating). Includes: `fetchSymbols` and `fetchGroups` interface methods + `platform_symbols` and `platform_groups` tables + admin "Fetch Symbols"/"Fetch Groups" actions with diff/notifications, full account-type model (visibility rules decision table, per-action verified/unverified permissions with optional rule override, allowed-groups pivot, group-assignment rules decision table, opening-strategy state, login-range allocation, reporting dividers, custom notification templates), `ResolveAccountTypesForClientAction` and `ResolveGroupForNewAccountAction`, `OpenTradingAccountAction` + `CreateAccountOnPlatformJob` honoring autocreate flag, `trades` + `trade_sync_states` tables, `SyncAccountTradesAction`, scheduled per-account/per-brand sync jobs with cadence tiers, watermark-based incremental closed-trade fetch, bulk-fetch capability path, backoff + circuit breaker, `BackfillAccountTradesJob`, TradeOpened/Modified/Closed events, admin and portal Trades resources/views; **Internal Wallet platform** (`InternalWalletPlatform` registered alongside MT4/MT5/dxTrade/cTrader; `internal_wallet_balances` table; `account_types.kind` enum trading/wallet; simplified wallet opening path through the same wizard; honest capability interfaces — wallets implement money ops only, throw `UnsupportedOperation` on trade methods)
17. Product Analytics — `analytics_events` table with monthly partitioning, `event_definitions` registry (seeded core taxonomy + admin-managed custom), `RecordAnalyticsEvent` action, `DomainEventToAnalyticsSubscriber` mapping existing domain events into the stream, portal JS SDK with anonymous_id + identify + batched track + page-view auto-capture, `POST /api/portal/events/batch` ingestion endpoint, `IdentityResolver` + `BackfillIdentityJob`, `analytics_destinations` with at least one external destination implemented (recommend Segment for breadth) and others stubbed, `daily_event_aggregates` materialized rollups + `RefreshDailyAggregatesJob`, Filament Analytics cluster (Overview, Funnels, Retention, Segments, Trends, Event Explorer, Client Behavior tab), Rule Engine attributes (`client.has_event`, `client.event_count`, `client.last_event_at`, `client.events_in_funnel`, `client.in_segment`) with Redis-cached counters, PII handling + consent gating + retention policy
18. Notifications & Messaging — channel abstraction with email (recommend SendGrid as reference, SMTP/SES/Mailgun/Postmark stubs), SMS (recommend Twilio as reference, Vonage/MessageBird/SNS stubs), WhatsApp (Twilio WhatsApp as reference, Meta Cloud API / 360Dialog / MessageBird stubs; template registry with provider sync for Meta-approved templates; `whatsapp_conversations` 24-hour-window tracking; template-vs-freeform send gating), Telegram (direct Bot API; per-brand bot configuration; bot webhook handler for `/start`/`/stop`; `telegram_links` table; portal Connect-Telegram linking flow with signed deep-link tokens); per-brand `notification_channel_configurations` with priority-based provider fallback; `notification_templates` (MJML for email; per channel × locale; versioned; channel-appropriate source formats; sandboxed Twig-style placeholders with declared variable schemas and helpers; rich-media + interactive-button fields for WhatsApp/Telegram); Filament template designer with live preview per channel, variable inserter, test-send, version diff; `notification_triggers` registry with Rule Engine eligibility, delay, and dedupe windows; `NotificationDispatchSubscriber` listening on analytics events + direct domain events; seeded triggers + templates for all common events (registration, KYC verdicts, account opened/credentials, deposit/withdrawal/transfer status, margin-call/stop-out, bonus granted/expiring/revoked, security alerts, mandatory forms); `client_notification_preferences` (category × channel grid with 5 channels) with marketing opt-in-only and security non-unsubscribable; quiet hours; `notifications` delivery log with provider webhook ingestion for delivered/opened/clicked/bounced/read; emits `engagement.notification_*` analytics events; suppression list + bounce/complaint handling; unsubscribe one-click links, SMS STOP handling, Telegram /stop handling; per-brand and per-client rate limits; admin Filament resources for templates/triggers/channels/sent-log/suppression + deliverability dashboard widget
19. Partners (IB & Affiliates) — `partners` table (1:1 with clients, brand-scoped, with multi-tier `parent_partner_id`), partner-application flow via existing form engine + document requirements + auto-approval engine (`partner_application` operation type); commission plans (CPA / CPL / revshare / volume_rebate / hybrid) with `commission_plan_rules` (event triggers + Rule Engine conditions + formula + first_match/additive modes + caps); brand-bounded `max_tier_override_rate`, `min_partner_keep_rate`, `max_client_rebate_rate`, `total_partner_pool_cap`; **partner-controlled tree splits** (`partner_tree_splits` table per parent→child edge; upline sets the override within plan bounds; cascade composes hop-by-hop; pool-cap proportional scaling); **partner-controlled client rebates** (`partner_client_rebates` per referred client; rebate creates a tier=-1 `commission_record` with `recipient_type = client_rebate`; credits to client's **cashback wallet** credit bucket on accrual, converts to balance after hold; clawback debits the wallet); extended `commission_records` schema (`recipient_type`, `recipient_partner_id`/`recipient_client_id`, `parent_commission_record_id`, `cascade_chain_json`, `partner_tree_split_id`, `partner_client_rebate_id`, `wallet_credit_transaction_id`); **IB wallets** (auto-created on first commission accrual per-partner-per-currency via the §15 Internal Wallet platform; credit bucket holds pending commissions, balance bucket holds approved/withdrawable; `CreditCommissionToIbWalletAction` on accrual; `PromoteApprovedCommissionsJob` moves credit → balance after `commission_hold_days`; clawback debits appropriate bucket with negative-balance allowance + admin alert per `ib_wallet_negative_balance_policy`); **partner withdrawals from IB wallet** via the standard withdrawal flow (PSP routing, approval engine, no separate payout cycle needed for most partners); **legacy `partner_payouts`** retained for admin-initiated batch bulk disbursements (manual bank wire for top IBs) routed through `partner_payout` operation type in the auto-approval engine; tracking links + `partner_clicks` (partitioned) + `/r/{partner_code}/{slug}` resolver with first-party cookie attribution; partner_id + partner_click_id added to `lead_attribution`; partner banners (Media Library); commission calculator subscribing to TradeClosed/TransactionCompleted/ClientVerificationLevelChanged with idempotency, full cascade flow (resolve P0 → eligibility → P0 rule evaluation → client rebate → upline cascade → pool-cap check → persist + immediate IB-wallet/cashback-wallet credit), `commission_records` lifecycle (pending → approved → paid + clawback path) including cascade-wide reversal; Partners panel (`/partner/{brand-slug}`) with Dashboard/Links/Banners/Downline (with edge-split editor)/Conversions (with rebate editor)/Commissions (split by tier and recipient_type)/IB Wallet (balance + credit + transactions + withdraw)/Batch Payouts (read-only)/Profile (PII-masked per brand policy for downline); `/api/partner/*` route group; Admin Partners cluster with applications queue, partners CRUD, commission plans CRUD with rate bounds, tree-split/rebate admin override actions, banners CRUD, IB wallets read + manual adjustment, batch payouts admin, commission reports including rebate analytics and IB wallet liability totals; seeded partner-lifecycle notifications (commission accrued / approved / wallet credited / wallet withdrawn / negative-balance alert) and analytics events; partner-scoped Rule Engine attributes
20. Bonuses & Promotions — `bonus_campaigns` (kinds: welcome / no_deposit / first_deposit / redeposit / every_deposit / tiered_deposit / cumulative_deposit / cashback / volume_milestone / birthday / anniversary / inactive_wakeup / referral_client / compensation / promo_code / tournament_prize / vip_tier; Rule Engine eligibility, formula spec, wagering spec, lifecycle spec, withdrawal policy, T&C document, budget cap, opt-in flag, marketing content, stacking config), `bonus_grants` (per-client instances with full `campaign_snapshot_json`, state machine `granted → wagering_in_progress → wagering_completed → converted_to_balance` + terminals `expired / forfeited / revoked`), `bonus_wagering_progress` (per-trade contribution log with included/excluded reason codes), `promo_codes` (shared + unique single-use) + `promo_code_redemptions` (audit); wagering engine subscribing to TradeClosed (symbol-category multipliers, anti-abuse rules, configurable windows + pause modes); cashback engine (per-trade or per-period aggregation; credits to client cashback wallet via internal_transfer); withdrawal-policy enforcement at withdrawal-request time (full forfeit / proportional / block / deposit-only / pro-rata; auto-flag for review above threshold); manual revocation path (no auto-clawback; `BonusRevocationCandidate` watcher creates alerts on chargeback/KYC-failure events); admin Bonuses cluster (campaigns, grants, codes, redemption log, revocation alerts, reports — liability, conversion rate, ROI, completion histogram, cohort analysis); portal active-bonuses widget, history page, T&C viewer, promo-code entry form; bonus events emitted to §17 analytics stream; Rule Engine bonus attributes (`client.has_active_bonus`, `client.lifetime_bonuses_*`, etc.); seeded `bonuses.*` notification templates (granted / wagering milestones / completion / new campaign / cashback period closed); integration toggles with §19 partner commissions per plan
21. Account Closure, Dormancy & GDPR Compliance — `clients.status` enum (`active` / `dormant` / `suspended` / `closed`) with state machine (spatie/laravel-model-states), `last_activity_at` denormalized as max of per-signal timestamps (`last_login_at`, `last_trade_closed_at`, `last_deposit_completed_at`, `last_withdrawal_completed_at`, `last_internal_transfer_at`, `last_admin_activity_at`, `last_support_interaction_at`) maintained via Eloquent observers on respective domain events, `has_open_trades_cached` bool synced from trading platform, `consecutive_inactive_days` counter, `matched_active_criteria_codes_json` debug field, `processing_restricted` boolean; **configurable active-client criteria** via `dormancy_settings.active_client_criteria_json` per brand (open_trades_keep_active default true, max_days_since_last_login default 90, max_days_since_last_trade_closed default 30, plus optional disabled-by-default thresholds for last_deposit/withdrawal/internal_transfer/admin_activity/support_interaction, plus min_account_age_days_before_dormancy_evaluation default 30); `client.is_active` is the canonical Rule Engine attribute consumed by §25 marketing eligibility, §20 bonus eligibility, §17 analytics segmentation, admin dashboards, §29 workflow eligibility filters; `client_closure_requests` (client- and admin-initiated; reason capture, blockers validation, balance-return flow, optional cool-down, closure receipt PDF generation, partner-specific downline reassignment + IB wallet finalization branch; routes through auto-approval engine as `client_closure` operation type when configured); `dormancy_settings` per brand with jurisdiction overrides + configurable active-client criteria, `DormancyDetectionJob` nightly per brand evaluating `is_active` per criteria with progressive warnings driven by `consecutive_inactive_days`, `dormancy_fee` transaction type + monthly `DormancyFeeJob` (skipped in jurisdictions where banned), manual escheatment workflow; consent management (`consent_purposes` catalog with versioning, append-only `consent_records` with IP+UA audit context, re-consent prompt on version increment); GDPR data-subject rights: DSAR archive generation (`data_subject_access_requests` table with ZIP including profile/kyc/transactions/trades/notifications/analytics/consents — plus separate partner data when applicable, signed-URL delivery with configurable expiry), `rectification_requests` (sensitive-field correction workflow with supporting document), `erasure_requests` (regulatory-hold-aware: partial PII anonymization immediately + scheduled `CompleteErasureJob` for final data removal after AML retention windows lapse), processing restriction flag; `retention_categories` (system-seeded per data category with per-jurisdiction overrides via §4 `metadata_json.retention_overrides_json`), `RetentionPolicyEnforcementJob` nightly; `data_breach_incidents` append-only workflow with regulator + subject notification phases; admin Compliance & Lifecycle cluster (closure queue, dormancy dashboard, DSAR/erasure/rectification queues, consent overview, breach incidents, retention policy editor, Active Client Criteria editor in brand settings with "test against current clients" preview showing active vs not breakdown); portal Privacy & Account section (DSAR initiation + download, erasure request, rectification request, consent toggles, processing-restriction toggle, account closure flow); `/api/portal/privacy/*` and `/api/admin/compliance/*` route groups; seeded notification templates (dormancy warnings, closure confirmation + receipt, DSAR ready, erasure status, rectification decisions, consent re-confirmation, breach notification bulk-send); analytics events `lifecycle.*` and `privacy.*` and `compliance.*`; Rule Engine attributes (`client.status`, `client.is_active`, `client.is_dormant`, `client.consecutive_inactive_days`, `client.matched_active_criteria_codes_json`, `client.has_open_trades`, `client.days_since_last_activity`, per-signal `client.days_since_last_*` attributes, `client.has_consent(purpose_code)`, `client.processing_restricted`, `client.days_until_dormant`); existing §30 `EraseClientAction` + `EraseClientAnalyticsJob` + `erasure_log` extended to participate in the orchestration
22. Authentication & 2FA — polymorphic `authentication_factors` (TOTP active in v1, WebAuthn schema present but feature-flag-gated), `authentication_recovery_codes` (argon2id batches), `authentication_otp_challenges` (transient OTP delivery via §18 email/SMS/WhatsApp/Telegram channels; hashed codes), `step_up_tokens` (operation-scoped, short-lived, one-time-use), `two_factor_policies` (per-brand enforcement matrix per role/partner/client), `sensitive_operations` registry (seeded defaults for withdrawal_approval, partner_payout_approval, force_delete, gdpr_erasure, bonus_revocation, client_closure_admin, role_assignment_change, permission_change, brand_settings_change, psp_credentials_change, kyc_provider_credentials_change, partner_application_approval, commission_plan_change, manual_bonus_grant_above_threshold, client_processing_restriction_remove); enrollment + login flow for both admin panel and client/partner portals; step-up middleware for routes + Filament action guards integrated into the §13 approval queue and the affected actions across §15/§19/§20/§21/§30; `authentication_factor_reset_requests` admin-assisted recovery workflow (factor_reset_approval is itself step-up-required); layered rate limits (password attempts, 2FA attempts, OTP generation, step-up generation, recovery code attempts) with session/account locking on breach; security notification templates seeded under always-on `security` category; analytics events `auth.*` + `security.*`; Rule Engine attributes (`subject.has_2fa_enrolled`, `subject.days_since_2fa_verified`, `session.step_up_active_for(...)`); admin Security cluster (policies, sensitive operations, factor reset queue, security alerts dashboard, active sessions per user, audit log); portal/partner Security section (factor enrollment wizard, recovery codes, fallback channel selection, active sessions, security activity log)
23. Duplicate Account Detection — `duplicate_detection_rules` (per brand, with `field_match_strategy_json` enumerating field + strategy pairs; strategies: exact / case_insensitive_trim / normalized_email / normalized_phone / soundex / metaphone / levenshtein_max_2 / date_exact / address_normalized; `score_contribution`, priority, is_active); seed defaults (same email = 95, same phone = 80, same name+DOB = 75, phonetic name+DOB = 50, name+address = 55, name+country+DOB month = 35); `duplicate_score_thresholds` per brand (informational=30, review=60, block=85; aggregate scores capped at 100); `client_duplicate_index` precomputed match keys per (client, rule) for O(log n) detection lookup; detection triggers — synchronous on client creation, Eloquent observer on relevant field updates, nightly `BackfillDuplicateDetectionJob`, manual admin "detect now"; `duplicate_candidates` (pair records with status detected→under_review→merged/dismissed_not_duplicate/dismissed_intentional, `matched_rules_json` snapshot, `matched_fields_snapshot_json`); admin Compliance cluster expansion (Rules CRUD with strategy builder + "test against existing clients" preview, Suspected Duplicates queue, side-by-side comparison view, merge wizard with primary selection + per-field reconciliation + step-up auth, Score Thresholds editor, Merge audit log with reversal action subject to `reversal_eligible_until` window, Reports); `client_merges` append-only audit table with `pre_merge_snapshot_json` + `step_up_token_id`; merge consequences (reassign transactions/trades/documents/activities/notifications/bonus_grants/commission_records/partner_clicks/consent_records/analytics_events to primary; disable merged client's authentication_factors; block when both have Partner records); `client_merge` + `client_merge_reverse` added to §22 sensitive_operations registry; Rule Engine attributes (`client.duplicate_suspicion_score`, `client.has_pending_duplicate_review`, `client.has_been_in_merged_pair`, `client.duplicate_candidates_count`, `client.was_merged_from`); auto-block at `block_threshold` reuses §21 `processing_restricted` flag with `restriction_reason_code = duplicate_suspicion`; `compliance.duplicates.*` analytics events; seeded notification templates (candidate_detected_high_score / candidate_detected_block_score / candidate_under_review_aging / merge_completed / merge_reversed / processing_restriction_applied)
24. Compliance & Risk Monitoring — `client_risk_assessments` (one current + history; `risk_score` 0–100, `risk_band` low/medium/high, `factors_json` showing contribution breakdown, `manual_adjustment_delta` with audit); `RecomputeClientRiskScoreJob` (on material events, nightly batch, manual trigger); **three-tier screening architecture** — `screening_configurations` with `data_source` enum `kyc_bundled` / `standalone_provider` / `crm_internal`; (1) **KYC-bundled (default)**: §12 KYC adapters implement `BundlesScreeningResults` interface (`extractSanctionsResults` / `extractPepResults` / `extractAdverseMediaResults`); on every KYC submission event, `HandleKycEvent` invokes extraction methods and writes normalized `screening_records` + `screening_matches`; Sumsub and Onfido adapters bundle by default; (2) **Standalone**: `ComplianceScreeningProvider` interface with adapters (ComplyAdvantage, Refinitiv World-Check, Dow Jones, LexisNexis) for brands wanting separate-from-KYC screening or for ongoing periodic re-screening when KYC doesn't push updates; (3) **CRM-internal sanctions screening** for brands without external providers — `SanctionsListSource` adapters for OFAC SDN / OFAC Consolidated / EU Consolidated / UN SC / UK HMT / OFSI / AUSTRAC DFAT / OSFI / SECO / MAS public lists, `sanctions_list_entries` consolidated table with phonetic-coded names + country indexes, `sanctions_list_refreshes` audit, daily `SanctionsListRefreshJob` in `worker-heavy` fleet with prior-state retention on failure, `CrmInternalSanctionsScreener` reusing §23 matching strategy provider for soundex / metaphone / levenshtein; config-time enforcement that `crm_internal` is rejected for PEP and adverse_media (commercial products with no public equivalent); manual-attestation path for officer-recorded external screening when no provider exists (`manual_screening_attestation` sensitive op); periodic re-screening cadence band-driven 3/6/12 months with KYC-provider-pushed updates when available; `screening_records` + `screening_matches` uniform shape regardless of source; sanctions matches never auto-clear regardless of confidence; provider-degradation handling with admin-configurable fallback (`block_kyc_completion` / `proceed_with_crm_internal_sanctions` / `proceed_and_flag_for_retry`); `transaction_monitoring_rules` + `trading_abuse_rules` (separate tables for distinct admin permissions; Rule Engine evaluation; seeded defaults — large single tx, rapid deposit-withdrawal cycle, multi-method funding, beneficiary mismatch, high velocity, just-below-threshold, first-withdrawal-exceeds-deposits, latency arbitrage, wash trading, bonus-abuse trading, etc.); `compliance_alerts` (severity/status/SLA-aware/cooldown); `compliance_cases` (multi-alert investigation containers with structured `investigation_log_json`, evidence references, outcome enum, `tipping_off_restricted` flag); `regulatory_reports` (STR/SAR/CTR with jurisdiction-specific draft_data_json + generated_document_id + submission tracking); **tipping-off restriction enforcement** — when active, `client.tipping_off_restricted` Rule Engine attribute suppresses marketing campaigns, generic-message-only closure notifications, agent-contact warnings, but portal access unchanged so client doesn't notice; `TravelRuleMessagingProvider` interface for crypto Travel Rule (data capture in v1, protocol integration deferred); SoF documents reuse §12 with `purpose = source_of_funds`; new seeded roles `compliance_officer`/`compliance_manager`/`mlro`/`compliance_auditor`; admin Compliance cluster (Alerts queue with SLA, Cases list + detail with timeline, Client risk view with factor breakdown, Screening dashboard showing data source per type + provider health + sanctions list refresh status, Rule CRUD with "test against history" preview, STR drafting wizard, Tipping-off restriction view, MLRO dashboard, Reports); explicit compliance-settings attestation flow when `crm_internal` selected (MLRO must acknowledge PEP/adverse-media gap); `/api/admin/compliance/*` route group; seeded `compliance.*` notification templates (always-on category; new `compliance.sanctions_list_stale` and `compliance.screening_provider_outage`) and analytics events with PII protection tightened (compliance events tagged as never-exported to third-party analytics destinations); §13 auto-approval engine extended with compliance Rule Engine attributes (`client.compliance_risk_score`, `client.has_open_compliance_case`, `client.has_pending_compliance_alert`, `client.has_sanctions_match_open`, `client.tipping_off_restricted`); §21 `processing_restricted` flag reused with `restriction_reason_code = compliance_review`; sensitive operations `str_submission` + `compliance_case_close_with_str` + `compliance_risk_manual_adjustment` + `tipping_off_restriction_lift` + `manual_screening_attestation` + `screening_match_clear_high_confidence` added to §22 registry
25. Marketing Campaigns — `marketing_campaigns` (status state machine draft→scheduled→running→paused→completed/cancelled; `schedule_type` one_time/continuous/scheduled_recurrence with cron-style `recurrence_config_json`; `audience_segment_id` FK to §17 segments; `ab_arms_json` with weighted codes; `conversion_goal_event_code` + attribution window; `exit_condition_rules_json`, `send_window_json`, `send_pacing_per_hour`, `requires_marketing_consent`); `marketing_campaign_steps` (ordered sequence with `delay_amount` + `delay_anchor`, `channel`, `conditional_send_rules_json`, `exit_on_send`); `marketing_campaign_step_templates` (per (step, arm) template mapping; supports holdout patterns with no template for an arm); `marketing_campaign_enrollments` (per-subject; sticky `assigned_arm_code`, `current_step_number`, `next_step_due_at`, status enum with conversion/rule/consent/cancellation/segment-loss exit reasons, `conversion_event_id` FK); `marketing_campaign_step_sends` (append-only per-(enrollment, step) log with arm + template snapshot, send_status, skip_reason enum, denormalized `opened_at`/`clicked_at` from §18 notification log); `MarketingCampaignEngineJob` per-brand tick (default 5min, configurable) doing three things — pick up new enrollments per schedule_type, process due steps (re-check exits, evaluate conditional_send_rules, dispatch via §18 or shift schedule on send-window violation), consume analytics event stream for conversion / consent-withdrawal exits; A/B variants with sticky arm assignment at enrollment + weighted random selection; conversion attribution within `conversion_attribution_window_days` last-touch; email open/click tracking via §18 provider webhooks denormalized to send log; consent-withdrawal cascade exits all active enrollments via `privacy.consent_withdrawn` event consumer; one-click unsubscribe routes through consent withdrawal; admin Marketing cluster (Campaigns list, multi-step Campaign Builder wizard with audience/schedule/sequence/A-B/exit/consent/review, Campaign Detail with per-step funnel + per-arm comparison, Enrollment Inspector, A/B Performance comparison, audit log); `/api/admin/marketing/*` route group with activate / pause / resume / cancel actions plus test-send and manual enroll/exit overrides; `marketing.*` analytics events that are themselves consumable by other campaigns (recursive segment composition); Rule Engine attributes (`client.in_active_campaign`, `client.received_campaign_message`, `client.last_marketing_message_at`, etc.) for anti-fatigue and cross-campaign coordination; `marketing_campaign_activate` + `marketing_campaign_edit_while_running` added to §22 sensitive_operations registry as mass-send guardrails
26. Customer Support Tickets — `SupportProvider` interface with three implementations (`ZendeskSupportProvider`, `FreshdeskSupportProvider`, `NativeCrmSupportProvider`); `support_configurations` per brand (mode external_zendesk / external_freshdesk / native, credentials_encrypted_json when external, settings_json with portal_display_mode + mirror_message_bodies + custom_field_mappings); `support_tickets` (lightweight snapshot in external mode / primary store in native; status state machine new→open→pending_agent/pending_client→on_hold→resolved→closed→reopened; priority + category + assignee + team + SLA timer fields + CSAT); `support_ticket_messages` append-only conversation thread (body_text + body_html, is_internal_note, attachments via medialibrary); **external mode** — webhook receiver per (brand × provider) at `/webhooks/support/{provider}/{brand_slug}` in `app-webhooks` container processed by `worker-webhooks`, nightly `SupportReconciliationJob` safety net, SSO deep-link for "Open in {Provider}" buttons via `getDeepLinkUrl()`, `support_agent_mappings` (CRM user ↔ external agent ID, populated via agent sync); **native mode** — `support_assignment_rules` with Rule Engine + strategy enum (round_robin_team / direct_agent / least_loaded_in_team / language_match / category_specialist), `support_sla_configurations` per (priority × category) with business-hours support, `MonitorSupportSlaJob` every 5min for SLA at-risk + breach detection, `support_macros` with template variables + side-effect actions, auto-close-stale via `AutoCloseStaleTicketsJob`, CSAT survey delay + delivery via §18 + reopen link, `EmailIngestionJob` for `support@{brand}` IMAP-watch ticket creation; consistent portal UX in both modes (Support section with My Tickets / Submit / Detail; brand-configurable `portal_display_mode` for external: `crm_native` / `provider_redirect` / `provider_embed`); admin Tickets resource with list + detail + reply composer + macros + internal notes + sidebar with client snapshot + escalate-to-compliance-case action; Tickets cluster with Macros + Assignment Rules + SLA configs + Categories + CSAT dashboard + External provider health; per-client ticket history on every Client detail page; activity timeline integration (§7) so ticket events surface alongside calls/notes; new roles seeded (`support_agent` / `support_lead` / `support_manager`); `support` notification category (transactional, always-on except CSAT respects marketing consent) with seeded templates including SLA-at-risk + SLA-breached + compliance-restricted interaction alerts; `support.*` analytics events (ticket_created, first_response_sent with response_time, status_changed, message_sent_by_agent/client, resolved with resolution_time, csat_received with score, sla_breached, macro_applied, external_sync_failed); Rule Engine attributes (`client.open_ticket_count`, `client.has_open_high_priority_ticket`, `client.average_csat_score(window)`, `client.had_ticket_in(category, window)`, `client.unresolved_ticket_aging_days`); §24 compliance integration (tipping-off restriction disables reply composer + auto-replies on restricted clients with override-required-with-step-up path; escalate-to-compliance-case creates linked case with ticket as evidence); §21 GDPR integration (tickets in DSAR archive with PII-scrubbed-on-erasure flow honoring `client_communications` retention); §27 Runtime Health integration (external providers registered as health-checked providers; IMAP mailbox health for native mode); `/api/portal/support/*` and `/api/admin/support/*` route groups
27. Release Engineering & Migration Strategy — CI/CD pipeline (lint + static analysis + unit/feature/integration tests + security scan + image build + preview deploy + main-pipeline auto-deploy to staging + manual prod promotion gated by release manager); per-fleet deployment strategy (RollingUpdate for stateless app fleets with maxSurge/maxUnavailable tuned per workload, Recreate for `app-scheduler` singleton, RollingUpdate with connection drain for `reverb`, blue-green available for incompatible schema cutovers, feature-flag-level canary instead of infrastructure canary); graceful shutdown via SIGTERM in workers with terminationGracePeriodSeconds tuned per fleet (worker-heavy gets 900s, others 90s); **expand-contract schema migration pattern** with explicit multi-deploy sequences for rename / drop / type-change / NOT-NULL-add scenarios; **MySQL-aware migration linter** (Pest test walking `database/migrations/` rejecting ALTER TABLE operations that would force ALGORITHM=COPY without explicit `@migration-safety: gh-ost` or `@migration-safety: confirmed-during-maintenance-window` annotation, and rejecting ALTER TABLE statements that omit explicit `ALGORITHM=INPLACE, LOCK=NONE` clauses); explicit `ALGORITHM=INPLACE, LOCK=NONE` clauses on all index migrations (raw `DB::statement()` where Laravel's schema builder doesn't pass them through); **long-running data backfills as jobs not migrations** (`data_backfill_runs` table tracking each with status / progress / state_json for resumability / throttling; runs in `worker-heavy`; admin Backfill Operations page with pause/resume/cancel actions); **feature flags** via `laravel/pennant` with Boolean / per-brand / percentage / cohort-based (Rule Engine targeting) / kill-switch types; `feature_flags` + append-only `feature_flag_changes` tables; admin Feature Flags resource with toggle action (step-up required for `feature_flag_change_in_production` per §22); `expected_removal_at` field enforces flag cleanup discipline with stale-flag alert; **three-tier rollback strategy** — Pennant kill-switch (seconds, code-path-level), image rollback (minutes, app-level), data correction jobs (variable, data-level; `data_correction_job_execute` step-up); three environments (Dev/Sail per-developer → Staging shared → Production) with same image promoted via re-tag; no automatic prod deploys (release manager approval gates every cut); hotfix workflow with optional sev-1 bypass-staging path (release manager + on-call attestation + post-incident retrospective); API versioning via URL path `/api/{admin,portal,partner}/v{N}/*` + `Deprecation` HTTP header on deprecated versions + ≥6mo (admin/portal) / ≥12mo (partner) deprecation windows; webhook payload versioning per subscriber; `maintenance_windows` table for the rare cases unavoidable (≥7 day notice + portal banner 24h before + scheduled at brand-primary-timezone low-traffic hours + post-window status report); per-release artifacts (Git tag / GitHub Release with Conventional Commits → auto-changelog / Sentry release marker / NR deployment marker / in-app `/admin/about` version page); post-deploy synthetic-check run + 30-minute on-call watch on §27 System Status; testing gates (unit/feature in <2min, integration <10min, E2E Playwright against staging post-deploy, smoke tests post-prod-deploy, quarterly load tests against staging at 2× scale); new roles seeded (`release_manager` / `release_engineer` / `ops_oncall`); `release.*` analytics events for DORA-style retrospective analysis
28. Workflow Engine — `workflow_definitions` per brand with `subject_kind` enum (client/lead/partner/transaction/none for subject-less singletons), `trigger_type` enum (event/scheduled/manual/webhook_inbound/workflow_completed), `version_strategy` enum (live default / pinned), `entry_mode` (once_per_subject_lifetime / re_enter_on_trigger_after_completion), `concurrency_policy` (single_instance_per_subject v1), default retry config + execution timeout + human-task SLA defaults; `workflow_versions` append-only history with `definition_snapshot_json` containing full step graph; `workflow_executions` per (workflow × subject × trigger firing) with two generated columns + unique indexes enforcing single-instance concurrency — `active_concurrency_lock_subject_bound BINARY(20) GENERATED ... AS (IF(state='active' AND subject_id IS NOT NULL, SHA1(workflow_id||subject_type||subject_id), NULL))` for subject-bound workflows + `active_concurrency_lock_singleton INT GENERATED ... AS (IF(state='active' AND subject_id IS NULL, workflow_id, NULL))` for subject-less singletons (MySQL treats NULL as distinct in unique indexes, so terminal-state rows don't block new executions); `workflow_execution_steps` append-only per-step log with attempt_number / retry_at / input/output context snapshots / step-specific result_json; `workflow_human_tasks` for human-task steps with assignment strategies (specific_user / team_round_robin / team_least_loaded / subject_assignee) + SLA + action_choices_json branching; `workflow_inbound_webhook_secrets` argon2id-hashed HMAC secrets; `workflow_allowed_internal_actions` per-brand allowlist for the `call_internal_action` escape hatch; **20 step types** across four categories (triggers: event/scheduled/manual/webhook_inbound/workflow_completed; logic: branch with Rule Engine + named cases / parallel_split / parallel_join with wait strategies; wait: wait_duration / wait_until_datetime / wait_for_event / wait_for_human_task; actions: send_notification / update_record / create_related_record / create_activity / create_task / grant_bonus / apply_processing_restriction / change_status / assign_to_user_or_team / submit_to_approval_queue / call_webhook / call_internal_action / human_task; terminal: end / terminate_with_reason); **`worker-workflows` Kubernetes fleet** added to §3 container roster handling `WorkflowEngineJob` per-brand tick every 1 minute (configurable); engine processes pending steps idempotently, evaluates version strategy per execution, handles definition-drift (live-versioned executions paused with admin alert when step removed/renamed), retry with backoff (exponential default + linear + fixed; capped at max_delay_seconds; system default 3 attempts with 60s initial + 1hr max); integration with §13 auto-approval engine via `submit_to_approval_queue` step that pauses execution until approval event; webhook step with templated URL/headers/body + auth methods (bearer/basic/HMAC) + response handling (status branching + JSON path extracts to context) dispatched via §3 `worker-webhooks`; create_related_record step with per-brand allowlist of target models + relationship-target-expression; form-based wizard designer (7 steps: Basics → Trigger → Eligibility → Step graph → Versioning + Entry → Defaults → Review & Activate) with JSON export/import + dry-run-against-subject preview; admin Workflows cluster (Workflows list + Designer + Versions with diff view + Executions per workflow with step-by-step trace + Human Tasks queue + Failed Executions queue + Definition Drift queue + Allowed Internal Actions admin + Reports); `/api/admin/workflows/*` route group + `/webhooks/workflows/trigger/{brand_slug}/{workflow_code}` inbound webhook receiver with HMAC verification; sensitive operations `workflow_activate` + `workflow_edit_while_running` + `workflow_version_strategy_change` + `workflow_execution_manual_intervention` + `workflow_allowed_internal_actions_change` added to §22 registry; Rule Engine attributes (`client.in_active_workflow(code)`, `client.workflow_executions_count(code, window)`, `client.last_workflow_completed_at(code)`, `client.workflow_step_reached(code, step_id, window)`, `client.has_active_human_task_assigned(window_hours)` plus partner.* / lead.* variants); `workflow.*` analytics events (execution_started / step_completed / step_failed / step_retrying / execution_completed/failed/terminated / human_task_created/completed/sla_breached / webhook_called / approval_step_decided / version_published / activated/paused/archived); seeded `workflow` notification category (always-on for admin recipients) with templates (human_task_assigned / human_task_sla_at_risk + breached / execution_failed_admin_alert / definition_drift_admin_alert); tipping-off restriction respected at step execution; GDPR — workflow executions in DSAR; PII scrubbing on erasure via `PiiAttributeScrubber`; retention via `client_communications` category
29. REST APIs and API completion — assumes each prior feature step delivered its own admin + portal + partner endpoints alongside the Filament UI. This step finalizes: comprehensive OpenAPI spec compilation across all surfaces with example payloads + error codes, partner API completion (the partner-side endpoints that lagged feature steps because the partner panel was step 19), webhook signature-verification middleware hardening, API rate-limit production tuning per (subject_kind, endpoint_class) with admin-visible counters, request-correlation ID propagation review, idempotency-key coverage audit, deprecation header automation for any v0 routes still served during transition, SDK starter kits (TypeScript for portal + partner; published as npm packages), public API docs site generated from OpenAPI (Redocly or similar), API consumer onboarding flow (partner/integration developer signs up via admin, receives API keys + sandbox access) (admin + portal + partner) with OpenAPI
30. Audit, feature flags, security & deployment polish

Each phase ships with: migrations, models, factories, seeders, Filament resources, Policies, Actions, API endpoints, Pest tests (feature + unit), and brief docs under `docs/`.

---

## 33. Conventions & Quality Bars

- All new code passes Larastan level 8 and Pint
- All Actions are invokable, dependency-injected, single-responsibility
- No business logic in controllers or Filament resources beyond UI wiring
- Every external integration sits behind an interface with a stub/fake for tests
- Tests for: policies (team-cascade scope), rule engine, currency conversion, transaction state transitions, PSP webhook signature verification, attribution capture, form submission gating
- **Soft-delete coverage check** — a Pest test enumerates all `App\Models\*` Eloquent models, asserts each either uses the `SoftDeletes` trait *or* is listed in the explicit exception set from §30. Adding a new model without doing one or the other fails CI. Each soft-deleting model also has a test for its declared cascade behavior (`pure cascade` / `block` / `detach` / `no effect`).
- Seed a demo brand with sample roles, teams, users, clients, leads, PSP config (Stripe sandbox), one MT5 stub account type, one onboarding wizard, and one mandatory form — so the system is demo-able end-to-end after Phase 1

---

## 34. What to Do Now

1. Confirm the package list and propose any equivalent swaps with justification
2. Generate the migrations and models for §31 (data model) as the first commit
3. Scaffold all three Filament panels (admin, portal, partner) with auth, brand switcher (admin only), and the `BelongsToBrand` + `BelongsToTeams` traits wired in
4. Open a tracking checklist in `docs/roadmap.md` mirroring §30 and update it as you progress

Ask focused questions only when a requirement is genuinely ambiguous; otherwise pick the most defensible default, document it under `docs/decisions/ADR-NNN-*.md`, and proceed.
