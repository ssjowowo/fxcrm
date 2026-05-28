# Forex Broker CRM

Laravel 13 + Filament v5 monolith powering three panels: admin CRM,
client portal, and partner panel. Multi-tenant on brands, with full RBAC,
i18n, and observability wired in from day one.

See [implementation-plan/](implementation-plan/) for the full milestone
roadmap and [docs/conventions/](docs/conventions/) for coding standards.

## Getting started

Requires Docker + Docker Compose (we use Laravel Sail).

```bash
git clone <repo> && cd crm
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate:fresh --seed
```

Seeded super-admin credentials are printed by the seeder. Defaults:

- Email: `admin@example.test` (override via `SUPER_ADMIN_EMAIL`)
- Password: `ChangeMe!ChangeMe1` (override via `SUPER_ADMIN_PASSWORD`)

Then visit:

- http://localhost/admin — admin panel
- http://localhost/horizon — queue dashboard (dev)
- http://localhost/telescope — request inspector (dev only)
- http://localhost:8101 — mock-mt4 stub
- http://localhost:8102 — mock-psp stub
- http://localhost:8103 — mock-kyc stub

## Daily development

```bash
./vendor/bin/sail artisan test --compact         # run PHPUnit
./vendor/bin/sail bin pint --dirty --format agent # format changed files
./vendor/bin/sail npm run dev                     # vite dev server
```

## AI-assisted development

This repo integrates **Laravel Boost** + **Filament Blueprint** for
AI-assisted scaffolding. Conventions live in [AGENTS.md](AGENTS.md) and
[CLAUDE.md](CLAUDE.md).

When planning a Filament feature, the planner agent must follow the format in
[vendor/filament/blueprint/resources/markdown/planning/overview.md](vendor/filament/blueprint/resources/markdown/planning/overview.md) —
all field/column/action specs need full namespaces, docs URLs, and explicit
validation.

To regenerate Boost / Blueprint context after a major upgrade:

```bash
./vendor/bin/sail artisan boost:install
```

## Architecture

- **Multi-tenant**: `Brand` is the Filament tenant. Routes are nested under
  `/admin/{brand-slug}/...`. Resource queries auto-scoped by
  `tenantOwnershipRelationshipName`.
- **RBAC**: `spatie/laravel-permission` with `team_foreign_key = brand_id`,
  managed via Filament Shield. Four roles per brand: `super_admin`,
  `brand_admin`, `team_manager`, `member`.
- **i18n**: `spatie/laravel-translatable` for DB JSON columns; `Format`
  helper for locale-aware money/date/number; `DetectLocale` middleware
  resolves locale per request (query → user → cookie → header → tenant default).
- **Observability**: Sentry + New Relic from day one; PII scrubber shared
  between sinks. Telescope is dev-only.
- **Health**: `spatie/laravel-health` exposes `/health/live`, `/health/ready`,
  `/health/deep`. Filament System Status page reads from monitoring tables.
- **API**: Three versioned route groups (`/api/{admin,portal,partner}/v1`) +
  `/webhooks/*`, with standard error envelope, rate limiting, idempotency-key
  support, and OpenAPI spec auto-generated via `scramble`.

## License

Proprietary. See `LICENSE` for terms.
