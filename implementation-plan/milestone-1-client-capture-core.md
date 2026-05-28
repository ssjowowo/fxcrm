# Milestone 1 — Client Capture Core

The Lead → Client spine + foundational engines (Custom Fields, Rule Engine) that everything else builds on.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: M0 complete
- **Enables**: M2 (Onboarding + KYC), M3 (Money + Trading) — both consume Custom Fields and Rule Engine; M4 (Partner Program) consumes lead attribution
- **Epics**: 5

## Spec references

- §6 Leads + Attribution Tracking (incl. Address subsection — inline columns)
- §7 Activities Module
- §8 Custom Fields + Layout Management
- §11 Rule Engine

## Epics

### Epic 1.1 — Leads + Attribution + Address

**Purpose**: First user-touchable feature. Public lead-capture endpoint, attribution tracking, address inline on the lead/client/partner model.

**Scope**:
- In: `leads` table, `lead_attributions` table, inline address columns on leads + clients + partners, public capture endpoint, JS tracker, `AddressValidationProvider` interface with one reference implementation, country format service.
- Out: lead-to-client conversion (M1.2); CRM-internal lead deduplication (M8); address mismatch policy enforcement (M2's KYC epic handles that — the policy column is added here, the enforcement wires in M2).

**Deliverables**:
- Migrations:
  - `leads` with subject fields (first_name, last_name, email, phone) + inline address columns (`address_line_1`, `address_line_2`, `city`, `state_or_region`, `state_or_region_code`, `postal_code`, `country_code`, `subdivision_code`) + `address_verification_status` enum + verification meta columns + `address_normalized_json` + `address_geolocation_lat`/`lng` + `tax_residence_country_codes_json` + `is_us_tax_resident`
  - `lead_attributions` polymorphic to lead (and later client, partner) with UTM fields, IP, user-agent, referrer, landing page, partner_click_id (FK; filled in M4)
- Models: `Lead`, `LeadAttribution` with `BelongsToBrand` + `BelongsToTeams` + `LogsActivity` (for address history per §6)
- `AddressValidationProvider` interface in `App\Domain\Addresses\`
- Reference implementation: `GoogleMapsAddressValidationProvider` (or whichever provider is chosen — see decision points)
- `NoneAddressValidationProvider` (always succeeds, useful when no real provider configured)
- `address_validation_configurations` table per brand
- `CountryAddressFormatService` keyed off country_code with formats for top ~50 countries
- Public lead capture endpoint: `POST /api/portal/v1/leads/capture` (no auth; rate-limited; honors brand binding from header or path)
- JS tracker scaffolded: minimal capture + page view + attribution-cookie management; published as a static asset
- Filament resources: Leads (admin), Address Validation Configurations
- Rule Engine attribute providers stubbed: `lead.country_code`, `lead.postal_code`, `lead.has_complete_address`, `client.country_code`, etc. (registration via the mechanism wired in M0.5; actual Rule Engine evaluation engine lands in M1.5)
- Eloquent observer on address fields: `address_verification_status` resets to `unverified` on any address change; activity log captures the change
- API endpoints:
  - `POST /api/portal/v1/leads/capture` (public)
  - `GET /api/admin/v1/leads` (list with filters)
  - `GET /api/admin/v1/leads/{id}` (detail)
  - `PUT /api/admin/v1/leads/{id}` (update)
  - `DELETE /api/admin/v1/leads/{id}` (soft delete)
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=LeadResource`; `LeadPolicy` following Shield convention. Custom permission `lead.convert` (move to client). Update role seeder: super_admin / brand_admin = all; team_manager = all except force_delete; member = view + create.

**UI/UX**:
- **Leads resource (admin, full-width)**:
  - **Table**: columns `name` (computed first + last), `email` (with copy icon), `phone`, `country_code` (flag), `utm_source` (badge), `created_at` (since). Filters: by country, by UTM source / medium / campaign (cascading selects), by has-no-phone, by date range, by assigned user (placeholder until M1.2). Search: `email`, `phone`, `name`. Default sort: `created_at` desc. Per-row actions: edit, "Convert to client" (gated by `lead.convert` permission; success → redirects to new Client edit page), soft-delete. Bulk: assign owner, soft-delete, export CSV.
  - **Form**: 3-section. Section "Identity": `first_name`, `last_name`, `email`, `phone`. Section "Address": inline fields with `CountryAddressFormatService`-driven layout (reactive on country change). Section "Attribution" (read-only on edit): `utm_*` fields + `referrer` + `landing_page` + `ip` (hashed) + cookie-id (hashed).
  - **Infolist** (view page): identity + address + attribution sidebar + recent activities (M1.3 timeline embedded).
  - **Address autocomplete**: `address_line_1` field uses `->live(debounce: 500)` triggering `AddressValidationProvider` lookup with suggestion dropdown
  - **Empty state**: "No leads yet — install the JS tracker on your landing pages or add one manually."
- **Jurisdiction-blocked rejection UX**: capture endpoint returns structured error; portal-side JS tracker shows a brand-configurable message ("Service unavailable in your region")

**Dependencies**: M0 complete.

**Provides**: The first revenue-funnel touchpoint; address infrastructure consumed by every subject-having feature.

**Decision points**:
- **Address validation provider for v1** — Google Maps (broad coverage, paid per query, requires GCP account) / Loqate (strong international postal data) / Smartystreets (US-focused) / None at start (just validate format, geocode later)
- **JS tracker hosting** — static asset on CDN / inline `<script>` snippet / npm package / all of the above
- **Capture endpoint rate limits** — default 60/hour per IP for unauthenticated capture (bot protection)
- **Initial countries with format rules** — start with the top 20 by expected volume; fill in others as needed

**Acceptance criteria**:
- A browser-side JS tracker call produces a `lead` row + `lead_attribution` row
- Admin Filament resource lists leads with attribution sidebar
- An address with autocomplete suggests valid completions
- Country-format service renders a US address differently from a Japanese address
- A blocked country (per §4 jurisdictions) returns the structured-error response and emits `lifecycle.registration_blocked`
- Pest tests: lead capture endpoint (happy + bot-blocked + jurisdiction-blocked), address normalization, country format rendering

---

### Epic 1.2 — Clients

**Purpose**: The Client entity. Lead-to-Client conversion. Locale handling that propagates from lead through to client and into portal.

**Scope**:
- In: `clients` table, lead-to-client conversion flow, `locale` field validated against brand `enabled_locales_json`, locale propagation, language switcher in portal, per-signal `last_*_at` columns (used later by M5 dormancy).
- Out: client status state machine (M5 handles `status` enum); processing restrictions (M5); merge-via-duplicate-detection (M8).

**Deliverables**:
- Migrations:
  - `clients` with subject fields, `locale`, `lead_id` (FK to source lead), `assigned_user_id`, per-signal `last_*_at` columns (`last_login_at`, `last_trade_closed_at`, `last_deposit_completed_at`, `last_withdrawal_completed_at`, `last_internal_transfer_at`, `last_admin_activity_at`, `last_support_interaction_at`), `has_open_trades_cached` (default false), `consecutive_inactive_days` (default 0, used by M5 dormancy), inline address columns (same shape as `leads`)
- Models: `Client` with full traits
- `ConvertLeadToClientAction`: takes a Lead, produces a Client with locale + address propagated, marks source lead as converted, returns Client
- Eloquent observer: client's `last_login_at` updates on every successful portal login (login flow itself is a default Filament/Laravel auth — full 2FA in M5)
- Portal: language switcher in top bar persists choice to `client.locale`
- Portal: basic My Profile page showing client name, email, locale, address
- Filament resources: Clients (admin) — with sidebar showing attribution, address, locale
- API endpoints:
  - `GET /api/admin/v1/clients` (list with filters)
  - `GET /api/admin/v1/clients/{id}`
  - `PUT /api/admin/v1/clients/{id}`
  - `POST /api/admin/v1/leads/{id}/convert` (lead → client)
  - `GET /api/portal/v1/me` (current authenticated client)
  - `PUT /api/portal/v1/me` (update self)
- `client.country_code`, `client.postal_code`, `client.is_us_tax_resident`, `client.has_complete_residential_address` Rule Engine attributes registered (engine itself in M1.5; registration mechanism from M0.5)

**Dependencies**: 1.1 (leads must exist).

**Provides**: The Client record every later milestone operates on. Portal Filament panel now lives at `/portal/{brand-slug}` with Client as the authenticatable model.

**Portal panel setup (in this epic)**:
- Create the **portal Filament panel** at `/portal/{brand-slug}` with `Client` as the authenticatable model (`->authGuard('portal')` with a `portal` auth guard configured around `Client`)
- Configure tenancy on the portal panel against `Brand` (same tenant model as admin)
- Apply `->maxContentWidth(MaxWidth::Full)` on the portal panel
- Portal-specific theme: lighter chrome than admin; client-facing typography + spacing
- Portal Shield-installation step: portal-side permissions are minimal (Client manages own data); Shield is admin-only for now — portal authorization handled via Filament policies on the Client model's own actions (`updateSelf`, `viewSelf`)
- Portal language switcher in top bar; persists to `client.locale`

**Filament admin resources** (with Shield-generated policies):
- `php artisan shield:generate --resource=ClientResource` — creates `ClientPolicy` following Shield conventions
- Update role seeder: `super_admin` and `brand_admin` get all Client verbs; `team_manager` gets `viewAny`/`view`/`update` (no delete); `member` gets `viewAny`/`view` only

**UI/UX**:
- **Clients resource (admin)**:
  - **Table**: columns `name`, `email` (with copy-to-clipboard), `country_code` (flag emoji), `verification_level` (badge — populated by M2.3; placeholder in M1.2), `assigned_user_id` (avatar + name), `lead_source` (badge from converted lead's UTM source), `last_login_at` (since), `created_at` (since). Filters: by country, by assigned user, by source (UTM), by has-no-trades (placeholder for M3.5). Search: `name`, `email`, `phone`. Default sort: `created_at` desc. Per-row actions: edit, "Open in portal as client" (admin impersonation — gated by `user.impersonate` permission from M0.5, disabled by default), soft-delete. Bulk: reassign owner, bulk-tag.
  - **Form** (admin edit): 3-section layout. Section "Identity": `name`, `email`, `phone`, `locale` (Select). Section "Address": inline address fields (`address_line_1`, `address_line_2`, `city`, `state_or_region`, `postal_code`, `country_code` Select with flags, `tax_residence_country_codes_json` multi-Select, `is_us_tax_resident` toggle). Section "Assignment": `assigned_user_id` (Select), team association (Select). Reactive: changing `country_code` reformats the address fields per `CountryAddressFormatService`. Validation: live on email; on-submit elsewhere.
  - **Infolist** (admin view page, full-width): sections matching form + sidebar showing `lead_attribution` summary, recent activity placeholder (filled by M1.3 timeline), custom field values placeholder (filled by M1.4).
  - **Page-header actions**: "Convert lead to client" (only on Lead detail), "Reset password" (with confirmation), "Send portal invitation email"
- **Portal "My Profile" page** (Filament Page in portal panel, full-width):
  - Two-column layout: left = identity + locale form; right = read-only address with "Update address" action opening modal
  - Live save on locale change (`->live()` Select with `->afterStateUpdated`)
  - Address-update modal validates via `AddressValidationProvider` from M1.1 with autocomplete; on-save sets `address_verification_status = unverified` until KYC validates
  - Section "Sessions": list of active sessions with terminate action (wires fully in M5)
  - Section "Notification preferences": placeholder (filled in M6)
- **Portal language switcher**: dropdown in top bar; flag icon + locale code; immediate save on selection
- **Empty states**: admin Clients table empty state — "No clients yet — convert leads from the Leads page to create clients."

**Decision points**:
- **Default `locale` for converted clients** — inherit from lead's `Accept-Language` at capture? Inherit from brand `default_locale`? Ask the client at conversion?
- **Lead-to-client conversion trigger** — automatic on certain events (e.g., document upload) vs. manual admin action vs. portal self-service? Default to manual admin action in M1; add automatic triggers in M2.
- **Portal authentication flow** — for now a basic email+password Filament default. Full registration flow (portal-initiated) wires in M2 onboarding.

**Acceptance criteria**:
- An admin can convert a lead to a client; the client's locale matches the lead's
- Portal user can change their language; persists to `clients.locale`
- API endpoint `/api/portal/v1/me` returns the authenticated client's data with locale and address
- `client.country_code` is queryable via the (not-yet-existent) Rule Engine attribute provider
- Pest tests: conversion happy path; locale fallback; address propagation; cannot access another brand's client via API

---

### Epic 1.3 — Activities baseline (per-type tables)

**Purpose**: Notes, reminders, tasks, calls, and system-events attached to leads + clients. The first relationship-management feature admins use daily. Each activity type lives in its own table for cleaner schema and per-type indexing.

**Scope**:
- In: Five per-type tables (`notes`, `reminders`, `tasks`, `calls`, `system_events`), each with its own model, policy, resource, and tests; unified Timeline view on Lead/Client/Partner detail pages pulling from all five; Tasks Kanban view; manual call logging with recording upload via Media Library.
- Out: telephony provider integration (M12 — stubs only in this epic); workflow-engine-created activities (M11); auto-generated activities from compliance/closure flows (those wire in later milestones consuming the appropriate table per event).

**Deliverables**:
- Migrations (one table per activity type, each polymorphic to subject = lead / client / partner):
  - **`notes`**: `subject_type`, `subject_id`, `brand_id`, `created_by_user_id`, `body` (rich text), `pinned_at` (nullable), timestamps, softDeletes
  - **`reminders`**: `subject_type`, `subject_id`, `brand_id`, `created_by_user_id`, `assigned_to_user_id` (nullable; default = creator), `body`, `due_at`, `completed_at` (nullable), `completed_by_user_id` (nullable), timestamps, softDeletes
  - **`tasks`**: `subject_type`, `subject_id`, `brand_id`, `created_by_user_id`, `assigned_to_user_id`, `title`, `body` (rich text, nullable), `due_at` (nullable), `priority` enum (`low`/`normal`/`high`/`urgent` — default `normal`), `status` enum (`todo`/`in_progress`/`done`/`cancelled` — default `todo`) via `spatie/laravel-model-states`, `completed_at` (nullable), `completed_by_user_id` (nullable), timestamps, softDeletes
  - **`calls`**: `subject_type`, `subject_id`, `brand_id`, `agent_user_id` (the staff member who took the call), `direction` enum (`inbound`/`outbound`), `started_at`, `ended_at` (nullable), `duration_seconds` (computed via generated column from started/ended), `outcome` enum (`connected`/`voicemail`/`no_answer`/`wrong_number`/`do_not_call_request`/`other`), `summary` (rich text), `recording_media_uuid` (Media Library FK, nullable), timestamps, softDeletes
  - **`system_events`** (append-only audit log): `subject_type`, `subject_id`, `brand_id`, `event_code` (e.g. `lead.captured`, `client.verified`, `transaction.completed`), `actor_user_id` (nullable — null for system-generated), `context_json`, `occurred_at`, created_at (no updated_at, no softDeletes — append-only)
  - Telephony stubs: `telephony_configurations` per brand (provider_code + credentials placeholders), `user_telephony_settings` per user
- Models, one per table: `Note`, `Reminder`, `Task`, `Call`, `SystemEvent` — each with `BelongsToBrand` + polymorphic subject + appropriate traits
- **Policies (Shield-generated)**:
  - `php artisan shield:generate --resource=NoteResource` (+ TaskResource, ReminderResource, CallResource — SystemEvent is read-only, gets a minimal policy)
  - Each policy uses Shield's standard verbs; custom permission `note.pin` for pinning notes
  - Update role seeder: super_admin / brand_admin = all verbs; team_manager = full on team-scoped subjects; member = read + create on team-scoped subjects, no delete
- `LogNoteAction`, `CreateReminderAction`, `CreateTaskAction`, `LogCallAction`, `RecordSystemEventAction` — single canonical entry points each
- **`Timeline` Filament component** — Livewire/Volt component embedded in Lead/Client/Partner detail pages; queries all 5 tables for a subject, merges results, sorts by descending date (created_at for notes / due_at or completed_at for reminders+tasks / started_at for calls / occurred_at for system_events). Type-aware rendering per row (icon + color per type).
- **Filament admin resources** (one per non-system-event table):
  - **Notes** (resource): primarily accessed via Timeline component; standalone list useful for admin "all notes" search
  - **Reminders** (resource): list view + own-reminders dashboard
  - **Tasks** (resource): list + Kanban view + per-user my-tasks dashboard
  - **Calls** (resource): list + per-agent call log
  - **SystemEvents** (resource, read-only): admin audit log; filterable by event_code + actor + date range
- Spatie Media Library configured for call recordings (signed URL playback)
- API endpoints (admin):
  - `GET/POST /api/admin/v1/{client,lead,partner}/{id}/notes`
  - `GET/POST /api/admin/v1/{client,lead,partner}/{id}/reminders`
  - `GET/POST /api/admin/v1/{client,lead,partner}/{id}/tasks`
  - `GET/POST /api/admin/v1/{client,lead,partner}/{id}/calls`
  - `GET /api/admin/v1/{client,lead,partner}/{id}/timeline` (aggregated)
  - `GET /api/admin/v1/{client,lead,partner}/{id}/system-events` (read-only)
  - `GET /api/admin/v1/my-tasks`, `GET /api/admin/v1/my-reminders` (per-user dashboards)
  - `POST /api/admin/v1/tasks/{id}/complete`
  - `POST /api/admin/v1/reminders/{id}/complete`

**UI/UX**:
- **Timeline component** (on Client / Lead / Partner detail page, full-width tab):
  - Vertical timeline with per-event row: type icon + colored left-border + timestamp + actor avatar + body preview (expandable on click)
  - Type colors: note = neutral gray, reminder = blue, task = amber, call = green, system_event = subtle gray with smaller text
  - Filters above the timeline: type (multi-select), date range (preset chips: today / this week / this month / all + custom)
  - "+ Add" dropdown button: Note / Reminder / Task / Call (each opens type-specific modal)
  - Empty state: "No activity yet — add a note, schedule a reminder, or log your first call."
  - Pagination: 25 rows initial; "Load more" button (no infinite scroll — easier to test and audit)
- **Notes**:
  - Modal form: rich text editor (`RichEditor`), optional pin toggle
  - Pinned notes surface at top of timeline regardless of date
  - Per-row action in timeline: edit (own notes), delete (own or with `note.delete` permission)
- **Reminders**:
  - Modal form: body (textarea), due_at (DatePicker with time), assigned_to_user_id (Select, default self)
  - In timeline: shows status (overdue red / due-today amber / future neutral / completed strikethrough)
  - Per-row action: "Complete" (one-click)
  - "My Reminders" dashboard widget in admin: list of self-assigned, sorted by due_at, with quick-complete
- **Tasks** (Kanban resource):
  - **Table view** (default): columns `title`, `subject` (linked), `assigned_to`, `due_at` (with overdue indicator), `priority` (badge), `status` (badge), `created_at`. Filters: priority, status, assigned_to, overdue. Default sort: `priority` desc, `due_at` asc.
  - **Kanban view** (toggle button on list page): columns `To Do` / `In Progress` / `Done` / `Cancelled`; drag between columns transitions status (Filament v5 has a Kanban widget / can use `humweb/laravel-kanban` if needed)
  - **Form**: 2-section. Section "Task": `title`, `body` (RichEditor), `priority` (Select), `status` (hidden — managed by state machine). Section "Assignment": `assigned_to_user_id` (Select), `due_at` (DateTimePicker).
- **Calls**:
  - **Manual log form** (called from page-header action on Lead/Client/Partner detail OR from the Timeline "+ Add → Call" button): 2-section. Section "Call": `direction` (radio), `started_at` (DateTimePicker, default now), `ended_at` (DateTimePicker, optional), `outcome` (Select). Section "Notes": `summary` (RichEditor), `recording` (SpatieMediaLibraryFileUpload, optional, accept audio mime types only).
  - In timeline: duration displayed, recording playback inline with signed URL
- **SystemEvents** (admin resource, read-only):
  - **Table**: columns `event_code` (badge), `subject` (linked), `actor` (avatar + name, or "System"), `occurred_at` (since + tooltip absolute). Filters: by event_code, by actor, by subject_type. Search: by event_code. Default sort: `occurred_at` desc. Per-row: view-only modal with full `context_json` pretty-printed.
  - Empty state: "No system events recorded yet."
- **"My Tasks" dashboard widget** (admin, per-user): list of own assigned tasks, sortable by priority/due date; click-through to task detail
- **Accessibility**: timeline rows keyboard-navigable; "Complete" actions reachable via keyboard

**Dependencies**: 1.1, 1.2.

**Provides**: Activity tables that later milestones write into (KYC events → system_events; transactions → system_events; closures → system_events; admin-initiated outreach → notes/reminders/tasks/calls).

**Decision points**:
- **Activity retention** — different per type. Default: notes/reminders/tasks/calls = forever; system_events = 7 years (compliance audit); tunable per §21 retention category later.
- **Task priorities** — `low / normal / high / urgent` default
- **Telephony stub** — leave empty stubs vs build a recording-upload-only flow without provider integration? Build recording-upload (works without provider; M12 adds real telephony)
- **Note pinning** — limit per subject? Recommend max 3 pinned notes per subject (UX hygiene)

**Acceptance criteria**:
- Admin creates a note, reminder, task, and call on a client; all five (including auto-created system_event) appear in Timeline
- Kanban view shows tasks; drag-to-column updates status
- Admin uploads a call recording; recording plays via signed URL
- "Complete" action on a reminder records `completed_at` and `completed_by_user_id`
- SystemEvent fired by an action (e.g., lead-to-client conversion) appears in Timeline with `actor` = the user who triggered it
- API returns activities filterable by type (per-table) and via aggregated timeline endpoint
- Pest tests: per-type CRUD; Kanban transitions; recording upload + signed URL; aggregated timeline ordering; Shield policy enforcement (member can't delete others' notes)
- All 5 models have Shield-generated policies; role seeder updated

---

### Epic 1.4 — Custom Fields + Layout Management

**Purpose**: Per-brand custom field definitions for leads, clients, and other entities. The extensibility layer admins use without engineering involvement.

**Scope**:
- In: Custom field definitions per (brand × model), values per record, layout management for Filament resources, custom fields exposed in Rule Engine, API.
- Out: cross-brand-shared field definitions (out of scope per §8); per-locale field labels (translatable strings work but per-locale validation rules defer).

**Deliverables**:
- Migrations:
  - `custom_fields` per brand × model (e.g., `custom_fields` table with `brand_id`, `model_type`, `code`, `label_translatable_json`, `type` enum (text/textarea/number/select/multiselect/date/datetime/boolean/email/phone/url/file), `validation_rules_json`, `default_value`, `is_required`, `position`, `is_active`)
  - `custom_field_values` polymorphic per (record, custom_field, value) — single table with `value_text` / `value_number` / `value_date` / `value_json` columns (pick the right one based on field type)
  - `model_layouts` per (brand × model × user_role): sections + field ordering for Filament resources
- Models: `CustomField`, `CustomFieldValue`, `ModelLayout`
- `HasCustomFields` Eloquent trait that adds `getCustomField(code)` + `setCustomField(code, value)` methods
- Filament: Custom Fields admin resource (CRUD with field-type-specific config form)
- Filament: Layout management page (per-model: drag fields into sections, sections into order)
- Custom field values auto-rendered on Lead/Client/Partner detail pages per the configured layout
- Rule Engine attribute provider registered: `lead.custom.{field_code}`, `client.custom.{field_code}` — engine itself in 1.5
- API:
  - `GET /api/admin/v1/custom-fields?model_type=Client`
  - `POST /api/admin/v1/custom-fields`
  - `PUT /api/admin/v1/custom-fields/{id}`
  - Custom field values are included in `GET /api/admin/v1/clients/{id}` response
  - Custom field values writable via `PUT /api/admin/v1/clients/{id}` with `custom_fields: {code: value, ...}` shape
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=CustomFieldResource`; `ModelLayoutResource` same. Custom permissions: `custom_field.manage` (gated to brand_admin+ only — schema changes are high-impact); `model_layout.publish` (saves layout for entire role). Update role seeder: brand_admin only by default.

**UI/UX**:
- **Custom Fields resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `label` (translated), `model_type` (badge), `type` (badge), `is_required` (icon), `position` (sortable), `is_active` (toggle). Filter: by `model_type`. Search: `code`, `label`. Default sort: `model_type` asc, `position` asc. Per-row: edit, soft-delete (with confirmation about data preservation).
  - **Form** (2-section): Section "Definition": `code` (snake_case-forced, live-validated for uniqueness within model_type), `label_translatable_json` (per-locale text inputs), `description_translatable_json`, `model_type` (Select: Client / Lead / Partner / per type), `type` (Select with reactive form below). Section "Configuration" (reactive on type — different fields per type):
    - For text/textarea: `validation_rules_json` (KeyValue), `default_value`
    - For number: `min`, `max`, `step`, `default_value`
    - For select/multiselect: `options_json` (Repeater with key+label per locale)
    - For date/datetime: `min`, `max`, `default_value`
    - For file: `allowed_mime_types_json` (multi-select), `max_size_bytes`
  - Section "Display": `position`, `is_required`, `is_active`
  - **Empty state**: "No custom fields defined yet — add fields to capture brand-specific data about clients, leads, and partners."
- **Layout Management page** (custom Filament Page, full-width):
  - Tab per model_type (Client / Lead / Partner)
  - Within each tab: per-role sub-tabs (admin sees super_admin / brand_admin / team_manager / member; their own role is current)
  - Drag-and-drop builder using Filament v5's grid + sortable plugin: left panel lists all custom fields for that model_type; right panel shows sections (re-orderable) each containing draggable field placeholders
  - "Add section" button creates a new collapsible section with name + columns count (1/2/3)
  - "Preview" button opens a modal showing how the layout will appear in the resource form
  - "Publish" button (gated by `model_layout.publish`) saves layout for the role; with confirmation modal
- **Custom field values rendering** in Client/Lead/Partner edit forms: dynamic section "Custom fields" appended below standard sections; field components chosen per `type`; respects the published layout for the current user's role
- **Help cues**: `->helperText()` on the `code` field explaining naming conventions; tooltip on `type` field showing what each type stores

**Dependencies**: 1.1, 1.2, 1.3 (custom fields apply to Leads, Clients, Notes/Tasks/etc.).

**Provides**: Brand-specific extensibility consumed by every later admin resource.

**Decision points**:
- **Initial custom field seed** — typically none; brand admins add what they need
- **File-type custom fields** — store via Media Library? Yes.
- **Custom field max count per model** — soft limit (warn at 50, hard at 100)?

**Acceptance criteria**:
- Admin creates a custom field on Clients (e.g., "Trading Experience" with select options); field appears on client detail page
- Validation rules enforced at save
- Custom field value queryable via API and via Rule Engine attribute (when 1.5 lands)
- Layout management lets admin drag fields into sections; layout persists per role
- Pest tests: field-type validation; cross-brand isolation; layout persistence

---

### Epic 1.5 — Rule Engine + RuleBuilder

**Purpose**: The Rule Engine that everything later in the system consumes. Conditions evaluated against subject attributes.

**Scope**:
- In: Rule Engine core, attribute registry, condition evaluation, RuleBuilder Filament component, Pest test infrastructure for rules.
- Out: full RuleBuilder UI polish (incremental as features add operators); rule explanation/debugging UI (M12).

**Deliverables**:
- `App\Domain\RuleEngine\` namespace with:
  - `RuleAttribute` value object (code + value type + provider)
  - `RuleAttributeRegistry` (singleton holding all registered attributes from across the codebase)
  - `RuleEvaluator` service (takes a rule expression + subject context → boolean)
  - `RuleExpression` types: leaf comparison (`{attribute, operator, value}`), `AndExpression`, `OrExpression`, `NotExpression`
  - Operators: `equals`, `not_equals`, `in`, `not_in`, `contains`, `starts_with`, `ends_with`, `regex_match`, `greater_than`, `greater_than_or_equal`, `less_than`, `less_than_or_equal`, `between`, `is_null`, `is_not_null`, `is_true`, `is_false`, `within_last_days`, `within_last_hours`, `older_than_days`
  - Per-type operator validation (numeric operators on numeric attributes, etc.)
- Filament `RuleBuilder` form component:
  - Tree-style nested AND/OR groups
  - Per-leaf attribute picker (autocomplete from registered attributes filtered by relevant subject type)
  - Operator picker filtered by attribute type
  - Value picker (literal / from another attribute / from custom field)
  - Live preview: "this rule evaluates to TRUE/FALSE for this sample subject"
- `RuleEngineTestHelper` Pest helper: `assertRuleEvaluatesTrue($rule, $subject)`, `assertRuleEvaluatesFalse($rule, $subject)`
- Wire previously-registered attributes from 1.1–1.4 (jurisdiction, country, address, custom fields, etc.) — they were declared earlier; this epic makes them queryable through the engine
- Documentation: developer-facing doc on how to register a new attribute (5–10 lines of code per attribute)

**UI/UX**:
- **RuleBuilder Filament form component** (reusable across all later epics that need a rule field — KYC eligibility, marketing audience, bonus eligibility, etc.):
  - Tree-style nested groups: top-level group is AND or OR; each group contains conditions (leaf rows) or nested sub-groups; "Add condition" + "Add group" buttons per group; remove buttons per row/group
  - Per leaf row: 3 fields side-by-side — `attribute` (Searchable Select with category grouping: Client / Lead / Custom Fields / Jurisdiction / etc.), `operator` (Select filtered by attribute's type), `value` (renders dynamically per operator + attribute type — literal text input / number input / multi-select / date picker / "compare to another attribute" picker)
  - Visual cues: AND groups have a vertical blue accent line; OR groups have a yellow accent line; nesting indented
  - **Live preview panel** (right side): "Sample subject" picker (select an existing record) → shows TRUE / FALSE evaluation of the current rule against that subject, plus the resolved value of each leaf condition (helpful for debugging)
  - Validation: invalid operator-for-attribute combos (e.g. `regex_match` on a number) flagged inline; rule with empty groups flagged
- **Standalone Rules admin page**: not strictly needed at M1.5 (the RuleBuilder is embedded in other resources' forms). But add a simple **"Rule Tester" page** in admin: textarea for JSON rule + sample subject picker + Test button → renders evaluation result with per-leaf breakdown. Useful for debugging rules pasted from logs.
- **Documentation** for developers: `docs/conventions/rule-engine.md` showing how to register an attribute, how to use the RuleBuilder in a Filament form, and how to test rules in Pest

**Dependencies**: 1.1, 1.2, 1.3, 1.4 (consumes attributes registered by all of them).

**Provides**: The Rule Engine is consumed by virtually every later milestone — KYC eligibility, transaction approval, marketing eligibility, bonus eligibility, workflow triggers, compliance rules, notification triggers, etc. **Worth investing in correctness now.**

**Decision points**:
- **Rule storage format** — JSON tree (recommended), DSL string, or visual representation? JSON tree.
- **Attribute resolution caching** — cache resolved attributes per-request? Yes, for performance.
- **Rule-engine error handling** — strict (any missing attribute throws) vs. lenient (missing attribute returns false). Default strict in dev (catches bugs); configurable to lenient in prod for graceful degradation.

**Acceptance criteria**:
- A rule like "`client.country_code in ['US', 'CA'] AND client.is_us_tax_resident == true`" evaluates correctly against test subjects
- RuleBuilder UI builds the rule visually + the JSON output matches the expected structure
- Adding a new attribute via the registration mechanism makes it available in the picker without code changes elsewhere
- Pest test infrastructure makes rule-correctness tests one-liner-easy
- Performance: a single rule evaluation is sub-millisecond for typical complexity

---

## Cross-milestone decision points

- **Address validation provider** (1.1) — locks how M2 KYC interacts with addresses
- **Initial JS tracker hosting** (1.1) — needs CDN setup if used
- **Lead-to-client conversion trigger pattern** (1.2) — manual vs auto

## Gate criteria — end of M1

- [ ] Public capture endpoint accepts leads from a browser-side tracker
- [ ] Admin converts a lead to a client; locale and address propagate
- [ ] Activities timeline shows notes, reminders, tasks on a client; Kanban view works
- [ ] Custom fields configurable per brand; values render on the client detail page
- [ ] Rule Engine evaluates expressions correctly using attributes from leads + clients + custom fields + jurisdictions
- [ ] All API endpoints documented in OpenAPI
- [ ] Pest test suite green; coverage on lead/client/activity flows
- [ ] No cross-brand data leakage in any of the M1 features

## Risks & considerations

- **Rule Engine performance**: every later feature evaluates rules. Caching of attribute values per-request is essential; without it, a single page load can hit the DB 50+ times.
- **Custom field migration safety**: when admins delete a custom field, what happens to existing values? Default to soft-delete the field; preserve values for audit; hide from active forms. The §28 migration linter doesn't catch admin-driven data destruction — this is a separate concern.
- **Address validation cost**: paid providers (Google Maps, Loqate) charge per query. Cache validations aggressively per the §6 privacy-respecting cache note. Don't validate on every keystroke; debounce + cache.
- **Polymorphic activities + soft-deletes**: when a Lead is soft-deleted, what about activities on it? Default: activities stay; admin can review the soft-deleted lead's activities for context. Hard-delete cascades activities to soft-delete.
- **JS tracker bot traffic**: bot capture pollutes the leads table. The capture endpoint should have CAPTCHA-or-similar protection in production; v1 ships with rate-limit + heuristic bot detection (UA / no JS / no mouse-move).
