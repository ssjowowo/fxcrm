# Milestone 6 — Notifications + Support

Communication infrastructure. Email + SMS at MVP scope. Notification triggers wired to every event from prior milestones. Customer support via external provider (Zendesk or Freshdesk). The "M5 stubbed notification templates" actually fire now.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: M5 complete (security templates seeded; compliance templates seeded; auth events emitting)
- **Enables**: M7 (analytics consumes notification engagement events)
- **Epics**: 3

## Spec references

- §18 Notifications & Messaging — email + SMS scope (WhatsApp + Telegram in M8)
- §26 Customer Support — Tickets — external mode scope (native mode in M12)

## Epics

### Epic 6.1 — Notifications: channel abstraction + email + SMS

**Purpose**: Multi-channel notification system with per-brand provider configuration, templates, delivery log, preferences. Email + SMS at MVP.

**Scope**:
- In: Channel abstraction, email reference (SendGrid recommended), SMS reference (Twilio recommended), MJML email templates per locale, SMS templates, delivery log, provider webhooks for opens/clicks/bounces, client preferences, suppression list, quiet hours, rate limits.
- Out: WhatsApp + Telegram (M8); template designer in-app (basic editor in M6 — full visual MJML designer in M8); marketing-segment-based send (M8).

**Deliverables**:
- Migrations:
  - `notification_channel_configurations` per (brand × channel): channel enum (email / sms / whatsapp / telegram — placeholders), provider_code, display_name, is_active, priority, mode (sandbox / live), credentials_encrypted_json, settings_json (from_address / from_name / sender_id / etc.), fallback_chain_json (which provider takes over on failure)
  - `notification_templates` per (brand × code × channel × locale): code (e.g. `lifecycle.client_registered`), channel, locale, version, name, subject (email/sms), body_source (MJML for email, raw for SMS), body_compiled_cache (rendered MJML → HTML cached), variable_schema_json (declared placeholders), is_active, supersedes_version (audit)
  - `notification_triggers` per brand: event_code (e.g. `lifecycle.client_registered`), eligibility_condition (Rule Engine), template_code, channels_json (which channels send), delay_seconds, dedupe_window_minutes, is_active
  - `client_notification_preferences` per (subject × category × channel): subject_type, subject_id, category enum (transactional / security / compliance / lifecycle / marketing / partner / support / workflow), channel, subscribed (bool); marketing default false (opt-in); security non-unsubscribable; transactional non-unsubscribable
  - `notifications` delivery log: trigger_id, template_id_at_send (snapshot), subject, channel, provider_code, recipient_address, status enum (queued / sent / delivered / opened / clicked / bounced / complaint / suppressed / failed), provider_message_id (for webhook correlation), sent_at, delivered_at, opened_at, clicked_at, bounced_at, error_message, retry_count
  - `notification_suppressions` per (brand × channel × recipient_address): reason enum (bounce / complaint / manual / unsubscribed), suppressed_at, source_notification_id, expires_at (nullable)
- `NotificationChannel` interface in `App\Domain\Notifications\Channels\`:
  - `send(NotificationDispatch $dispatch): SendResult`
  - `parseProviderWebhook(Request $request): array<WebhookEvent>` (returns delivered/opened/clicked/bounced/complaint events)
  - `capabilities(): array`
- Email reference: `SendGridChannel` (or chosen provider) — full implementation with SMTP fallback
- Email stubs: `SesChannel`, `MailgunChannel`, `PostmarkChannel` (skeletons for M9 if needed)
- SMS reference: `TwilioSmsChannel`
- SMS stubs: `VonageChannel`, `MessageBirdChannel`, `SnsChannel`
- MJML email templates: use the `spipu/html2pdf` ... actually use `tijsverkoyen/css-to-inline-styles` for the inlining step; pre-compile MJML to HTML via the `mjml` CLI (Node.js sidecar) or `qferr/mjml-php`; cache compiled HTML
- `RenderNotificationAction(Template, Subject, Variables): RenderedNotification` — sandboxed templating using `twig/twig` with strict variable schemas (template declares which variables it uses; renderer rejects undeclared)
- `DispatchNotificationAction(Trigger, Subject, EventContext): void`:
  - Check eligibility (Rule Engine condition + subject preferences + tipping-off restriction from M5 + dedupe window + suppression list + quiet hours)
  - Pick channels per trigger config
  - For each channel: resolve template per (code, channel, subject_locale) with fallback chain; render; queue send
- `NotificationDispatchJob` per-channel queued (uses the notification queue group from M0)
- Provider webhook receivers at `/webhooks/notifications/{channel}/{provider}/{brand_slug}` with signature verification
- Webhook processing updates `notifications` delivery log + creates analytics events
- Suppression list:
  - Hard bounces / complaints → auto-add to suppression
  - Pre-send check: skip sends to suppressed addresses
  - Admin can manually suppress / unsuppress
- Quiet hours per brand setting (no sends 22:00-08:00 in subject's timezone unless category is `security` or `compliance`)
- Per-brand and per-client rate limits (per §18 — e.g., max 5 marketing emails per 7 days per client; configurable)
- Filament:
  - Channel Configurations resource per brand
  - Templates resource — list + create + edit (Monaco editor for MJML / plain text); variable picker from schema; live preview per channel; test-send action; version diff
  - Triggers resource — code + eligibility + template + channels
  - Suppression list view
  - Delivery log view (filters: subject / channel / status / date range)
  - Deliverability dashboard widget (sent / delivered / opened / clicked / bounced rates per period)
- Portal: Notification preferences page (category × channel grid)
- Partner panel: same preferences page
- API:
  - `GET/POST/PUT /api/admin/v1/notification-channel-configurations`
  - `GET/POST/PUT /api/admin/v1/notification-templates`
  - `GET/POST/PUT /api/admin/v1/notification-triggers`
  - `POST /api/admin/v1/notification-templates/{id}/test-send`
  - `GET /api/admin/v1/notifications` (delivery log query)
  - `GET/PUT /api/portal/v1/me/notification-preferences`
- **Policies (Shield-generated)**: `NotificationChannelConfigurationResource`, `NotificationTemplateResource`, `NotificationTriggerResource`, `NotificationResource`, `NotificationSuppressionResource`, `ClientNotificationPreferenceResource`. Custom permissions: `notification_channel.edit_credentials` (step-up), `notification_template.publish`, `notification_template.test_send`, `notification_trigger.activate`, `notification_suppression.create_manual`, `notification_suppression.remove`. Update role seeder.

**UI/UX**:
- **Notification Channel Configurations resource (admin, full-width)**:
  - **Table**: `channel` (badge: email/sms/whatsapp/telegram), provider (badge with logo), display_name, mode (sandbox/live colored badge), `is_active`, `priority`. Filter: channel, mode. Default sort: channel, priority. Per-row: edit (step-up on credentials), test connection (sends a sample message to admin's address).
  - **Form** (full-width, 3-section): Section "Channel": `channel`, `provider_code` (Select filtered by channel), `display_name`, `mode`. Section "Credentials" (masked): provider-specific fields. Section "Behavior": `settings_json` (from_address / from_name / sender_id per channel), `fallback_chain_json` (drag-to-order list of channel_configurations for failover), `priority`, `is_active`.
- **Notification Templates resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `name`, channels (badge list per (channel, locale)), `version`, `is_active`, last-updated. Filter: code prefix (security/lifecycle/payments/etc.), channel, locale, active. Search: `code`, `name`. Default sort: `code` asc. Per-row: edit (creates draft version on first save), preview (modal renders per locale + channel), test send (modal: pick recipient + variables → sends), publish (with confirmation; bumps version + retires prior), duplicate, view version diff.
  - **Editor page** (full-width, takes whole viewport): left half = Monaco editor (MJML for email, plain text for SMS, JSON for WhatsApp template); right half = live preview (rendered as iframe for email; phone mockup for SMS). Variable picker dropdown above editor lists declared variables from `variable_schema_json`. "Test send" + "Publish" actions in the right sidebar.
  - **Empty state**: "Templates seeded with defaults — edit or create per brand."
- **Notification Triggers resource (admin, full-width)**:
  - **Table**: `event_code` (badge), `template_code` (linked), channels, `is_active`, `dedupe_window_minutes`, last-30d sent count. Filter: event_code prefix, channel, active. Default sort: event_code. Per-row: edit, activate/deactivate, test-fire (simulates the event → shows what would dispatch).
  - **Form**: `event_code` (Select from registered events), `eligibility_condition` (embedded **RuleBuilder** against event subject), `template_code` (Select from published templates), `channels_json` (multi-select), `delay_seconds`, `dedupe_window_minutes`, `is_active`.
- **Delivery Log page** (admin, full-width, read-mostly):
  - **Table**: subject (linked), `channel` (badge), template (linked), `status` (colored badge: queued/sent/delivered/opened/clicked/bounced/complaint/suppressed/failed), recipient (PII-masked), `sent_at` (since), opened_at, retry_count. Filters: subject, channel, template, status, date range. Search: by recipient (full address — gated by permission). Default sort: `sent_at` desc. Per-row: view raw event details (provider response).
- **Suppression List resource (admin, full-width)**: list filterable by channel + reason; manual entries via "Suppress recipient" page-header action; per-row "Remove suppression" (audit-logged + permission-gated).
- **Deliverability Dashboard widget** (on Notification cluster home): line charts of sent/delivered/opened/clicked rates per period.
- **Portal "Notification Preferences" page** (full-width, in portal panel + partner panel):
  - Section per category (lifecycle / payments / trading / security / privacy / partner / support / marketing)
  - Per section: per-channel toggle (email / SMS / WhatsApp / Telegram)
  - Security + Compliance categories have channels locked-on with help-text explaining why
  - "Save preferences" button with success notification

**Dependencies**: M5 (security templates already seeded; compliance category exists; templates render now); M0 (PII scrubbing on notification logs).

**Provides**: The notification dispatch infrastructure consumed by every event source.

**Decision points**:
- **Email provider** — SendGrid (developer-friendly, good free tier) / SES (cheapest at scale) / Mailgun / Postmark (best transactional). Recommend SendGrid for v1; SES for high-volume migration later.
- **SMS provider** — Twilio (global) / Vonage / MessageBird (better EU). Recommend Twilio for breadth.
- **MJML preprocessing** — Node.js sidecar (most accurate) vs PHP lib (simpler deploy). Recommend Node.js sidecar in a small `app-mjml` container or via SaaS API.
- **Quiet hours default** — 22:00-08:00 client local? Or admin defaults off and brand enables? Default off; brands enable per their policy.

**Acceptance criteria**:
- Send a test email through SendGrid sandbox; webhook reports delivered + opened
- Send a test SMS through Twilio sandbox
- Template with variable `{{ client.first_name }}` renders correctly; rejects undeclared variable
- Suppression list correctly blocks subsequent sends
- Quiet hours respect subject timezone
- Client preference toggle stops the matching category sends
- Tipping-off restriction (from M5) suppresses marketing channel sends
- Pest tests: render, dispatch eligibility, suppression, quiet hours, preferences, rate limits

---

### Epic 6.2 — Notification triggers + seeded templates

**Purpose**: Wire all the event-driven notifications from prior milestones. Seed templates for common events. The system actually communicates now.

**Scope**:
- In: NotificationDispatchSubscriber listening to domain + analytics events, seeded triggers + templates per category for all common events identified in prior milestones, M6 templates that replace the M5-stubbed dispatches.
- Out: marketing-campaign-driven sends (M8); workflow-step sends (M11); per-locale full coverage (English seed in M6; additional locales added per brand needs).

**Deliverables**:
- `NotificationDispatchSubscriber` — Laravel event subscriber wired to:
  - Domain events from M1-M5 (`Client::registered`, `Lead::captured`, `Transaction::completed`, etc.)
  - Analytics event stream from M5-M7 (per the analytics events emitted by each milestone)
  - For each event, query `notification_triggers` matching `event_code`; for each matching trigger, dispatch via `DispatchNotificationAction`
- Seeded triggers + templates (per-brand seeded on brand creation; admin customizes):
  - **lifecycle** category:
    - `lifecycle.client_registered` (email)
    - `lifecycle.client_email_verified` (email)
    - `lifecycle.onboarding_completed` (email)
    - `lifecycle.kyc_submitted` (email)
    - `lifecycle.kyc_approved` (email + sms)
    - `lifecycle.kyc_rejected` (email — reason redacted to client-friendly text)
    - `lifecycle.account_opened` (email — with trading account details)
    - `lifecycle.dormancy_warning_first` (email — 270-day mark)
    - `lifecycle.dormancy_warning_final` (email + sms — 335-day mark)
    - `lifecycle.dormancy_transition` (email — became dormant)
    - `lifecycle.reactivation` (email)
    - `lifecycle.address_updated_from_id_document` (email — when auto-overwrite KYC policy fires per M2.3)
    - `lifecycle.closure_initiated` (email)
    - `lifecycle.closure_completed` (email — with PDF receipt attached)
    - `lifecycle.dormancy_fee_charged` (email)
  - **payments** category (= transactional):
    - `payments.deposit_pending` (email + sms)
    - `payments.deposit_completed` (email + sms)
    - `payments.deposit_failed` (email)
    - `payments.withdrawal_initiated` (email)
    - `payments.withdrawal_awaiting_approval` (email)
    - `payments.withdrawal_approved` (email)
    - `payments.withdrawal_rejected` (email — sanitized reason)
    - `payments.withdrawal_completed` (email + sms)
    - `payments.internal_transfer_completed` (email)
  - **trading** category:
    - `trading.margin_call` (email + sms)
    - `trading.stop_out` (email + sms)
    - `trading.account_credentials` (email — when new account opened with platform credentials)
  - **security** category (always-on, non-unsubscribable, seeded in M5 — templates wire in M6):
    - `security.new_device_login` (email + optionally sms)
    - `security.password_changed` (email + sms)
    - `security.2fa_enrolled` (email)
    - `security.2fa_removed` (email + sms)
    - `security.recovery_code_used` (email)
    - `security.factor_reset_requested` (email)
    - `security.suspicious_login_attempt` (email + sms)
    - `security.account_locked` (email)
  - **privacy** category:
    - `privacy.dsar_ready` (email — with signed URL)
    - `privacy.erasure_partial_completed` (email)
    - `privacy.erasure_completed` (email)
    - `privacy.rectification_decision` (email)
    - `privacy.consent_re_confirmation` (email — when consent version increments)
    - `privacy.breach_notification_to_subject` (email — bulk-send capable per §21)
  - **compliance** category (always-on for admin recipients; never to clients):
    - `compliance.alert_high_severity_to_compliance_team` (email — to compliance-officer-role recipients)
    - `compliance.case_assigned_to_investigator` (email)
    - `compliance.case_sla_at_risk` (email)
    - `compliance.case_sla_breached` (email + sms)
    - `compliance.str_ready_for_mlro_sign_off` (email)
  - **partner** category:
    - `partner.application_received` (email — to applicant)
    - `partner.application_approved` (email — to applicant)
    - `partner.application_rejected` (email — to applicant; sanitized reason)
    - `partner.commission_accrued` (email — periodic digest, daily / weekly per partner preference)
    - `partner.commission_promoted_to_balance` (email)
    - `partner.commission_clawed_back` (email)
    - `partner.payout_initiated` (email)
    - `partner.payout_completed` (email)
    - `partner.ib_wallet_negative_balance_alert` (email — to brand admin per `ib_wallet_negative_balance_policy`)
  - **support** category (M6.3 seeds these):
    - `support.ticket_received` (email)
    - `support.ticket_agent_replied` (email + optionally sms)
    - `support.ticket_resolved` (email)
    - `support.csat_request` (email — delayed per CSAT-survey config)
- Per-locale templates for English seed in M6; templates use translatable text via spec'd MJML/twig
- Eligibility examples:
  - `lifecycle.dormancy_warning_first` trigger has condition `client.consecutive_inactive_days >= 270 AND client.dormancy_warnings_json no first-warning record`
  - `payments.withdrawal_awaiting_approval` trigger has condition `transaction.type == 'withdrawal' AND transaction.status == 'awaiting_approval'`
- Dedupe windows: e.g., `lifecycle.dormancy_warning_first` has dedupe of 30 days (never send twice in a month)
- Filament: Triggers list per-category with seeded-vs-customized indicator
- Analytics events emitted on every send: `engagement.notification_sent`, `engagement.notification_delivered`, `engagement.notification_opened`, `engagement.notification_clicked`, `engagement.notification_bounced`, `engagement.notification_complaint`

**Dependencies**: 6.1 (channels + templates infra); M1-M5 events to subscribe to.

**Provides**: Working communication for every event. Subscribed-to by M7 analytics + M8 marketing campaigns + M11 workflow `send_notification` step.

**Decision points**:
- **Initial locale set** — English seeded by M6; brands add per their target markets (typical: EN + the brand's primary jurisdiction language)
- **Commission digest cadence default** — daily vs weekly. Recommend weekly (less noise).
- **Quiet hours opt-in** — recommend default off in M6; brands enable per policy.

**Acceptance criteria**:
- New client registration triggers `lifecycle.client_registered` email; arrives in Mailpit in dev
- KYC approval triggers email + SMS
- Deposit completion triggers payments emails
- Withdrawal flow triggers appropriate emails at each state transition
- Security events trigger non-unsubscribable security emails
- Compliance alerts notify compliance officer role recipients
- Partner commission accrual schedules weekly digest correctly
- Client opts out of marketing category → no marketing-category sends (verified pre-M8 with placeholder marketing trigger)
- Tipping-off restriction blocks `payments.withdrawal_awaiting_approval` etc.? — No, security and compliance and transactional categories always fire; only marketing-style content is blocked
- Pest tests cover trigger matching, eligibility, dedupe, locale fallback, suppression

---

### Epic 6.3 — Customer support — external integration

**Purpose**: Support ticket integration with an external provider (Zendesk or Freshdesk). Bidirectional sync. SSO deep-links. Agent mapping. Per-client ticket history in admin.

**Scope**:
- In: SupportProvider interface, one external reference adapter (Zendesk OR Freshdesk per decision), support_configurations per brand, support_tickets snapshot, support_ticket_messages, webhook ingestion, nightly reconciliation, SSO deep-links, agent mapping with sync, per-client ticket history in admin, escalate-to-compliance-case action, GDPR integration.
- Out: native support mode (M12); CSAT survey delivery (M12); macros / auto-assignment / SLA in native mode (M12); IMAP email-to-ticket (M12).

**Deliverables**:
- Migrations:
  - `support_configurations` per brand: mode enum (`external_zendesk` / `external_freshdesk` / `native` — only external_X in M6; native is M12), credentials_encrypted_json, settings_json (portal_display_mode enum: `crm_native` / `provider_redirect` / `provider_embed`; mirror_message_bodies bool; custom_field_mappings)
  - `support_tickets` per (brand × subject): external_ticket_id, subject (polymorphic client/lead), title, description_first_message, status enum, priority enum, category, assigned_agent_id (CRM user), assigned_external_agent_id, sla_due_at (snapshot from provider in external mode), created_at, last_message_at, resolved_at, csat_score (nullable), tipping_off_restricted (denormalized from compliance), tags_json, last_synced_at
  - `support_ticket_messages` append-only: ticket_id, sender_type enum (client / agent), sender_id (polymorphic), body_text, body_html, is_internal_note (bool), attachments_json (media library UUIDs)
  - `support_agent_mappings` per (brand × user): user_id (CRM), external_agent_id (provider's user ID), external_email, last_synced_at
- `SupportProvider` interface:
  - `createTicket(SubjectContext, $title, $description): ProviderTicketResult`
  - `addMessage(ProviderTicket, $body, $isInternal): MessageResult`
  - `getTicket(ProviderTicketRef): ProviderTicket`
  - `listTicketsForSubject(SubjectContext): array<ProviderTicket>`
  - `handleWebhook(Request): array<WebhookEvent>`
  - `getDeepLinkUrl(ProviderTicketRef): string` (returns SSO-aware URL to "open in {provider}" button)
  - `syncAgents(): array<AgentMapping>`
  - `capabilities()`
- Reference: **`ZendeskSupportProvider`** OR **`FreshdeskSupportProvider`** (one only at MVP — decision below)
- Webhook receivers at `/webhooks/support/{provider}/{brand_slug}` with signature verification; processed by `worker-webhooks` per §3
- Nightly `SupportReconciliationJob` per brand × support_configuration: pulls latest ticket statuses from the provider, syncs any state changes; safety net for missed webhooks
- "Open in {Provider}" SSO deep-link button on every ticket in admin
- Filament:
  - Support Configurations resource per brand
  - Tickets resource (admin): list with filters (status / priority / category / assignee / SLA / subject); detail view with conversation thread + sidebar showing client snapshot (verification level, recent transactions, recent activity); reply composer (in external mode, posts message via provider API + mirrors locally); internal notes; "Open in {Provider}" deep-link; escalate-to-compliance-case action (creates linked compliance_case via M5)
  - Per-client ticket history embedded on Client detail page
  - Per-lead ticket history embedded on Lead detail page
  - Agent Mappings page (read-only sync status; manual refresh action)
- Portal:
  - Support section per brand-configurable `portal_display_mode`:
    - `crm_native` — render tickets in portal UI (CRM-side rendering of synced data)
    - `provider_redirect` — redirect to provider's customer portal
    - `provider_embed` — iframe provider's widget
  - Submit Ticket form: title + description + category + optional attachments + on submit, creates ticket via provider API
  - My Tickets list (in `crm_native` mode)
  - Ticket detail with conversation (in `crm_native` mode)
- Compliance integration (per M5):
  - Tipping-off restriction: when client's `processing_restricted` with reason `compliance_review`, support reply composer requires step-up to send (so agents don't accidentally tip off); auto-replies suppressed; new tickets still accepted (client mustn't notice) but flagged for compliance review
  - Escalate-to-compliance-case action: creates a compliance_case with the ticket as evidence; case opened in M5's case workflow
- GDPR integration (per M5):
  - Tickets included in DSAR archive
  - On erasure: PII scrubbed via M5's PiiAttributeScrubber; ticket messages anonymized in place; retention category `client_communications` honors deletion windows
- §27 Runtime Health integration:
  - External provider registered as health-checked dependency
  - Webhook delivery failure rate tracked
- Activity timeline integration: ticket events (created / agent replied / resolved) surface in §7 activities timeline on client/lead detail
- Per §22, no new sensitive ops introduced specifically for M6 support (tipping-off + compliance escalation reuse existing); support agent / lead / manager roles seeded
- Roles seeded:
  - `support_agent` — assigned tickets only, can reply
  - `support_lead` — agent permissions + reassign within team, bulk actions, edit macros (M12), view all tickets in their team's scope
  - `support_manager` — full ticket management across brand
- Analytics events: `support.ticket_created`, `support.first_response_sent` (with response_time), `support.status_changed`, `support.message_sent_by_agent`, `support.message_sent_by_client`, `support.resolved` (with resolution_time), `support.csat_received` (with score), `support.sla_at_risk`, `support.sla_breached`, `support.external_sync_failed`
- Rule Engine attributes:
  - `client.open_ticket_count`
  - `client.has_open_high_priority_ticket`
  - `client.average_csat_score(window)` (post-CSAT delivery; M6 only if external provider sends CSAT data via webhook)
  - `client.had_ticket_in(category, window)`
  - `client.unresolved_ticket_aging_days`
- API:
  - `GET/POST/PUT /api/admin/v1/support-configurations`
  - `GET /api/admin/v1/support/tickets`
  - `POST /api/admin/v1/support/tickets/{id}/reply`
  - `POST /api/admin/v1/support/tickets/{id}/escalate-to-compliance`
  - `GET /api/portal/v1/me/support/tickets`
  - `POST /api/portal/v1/me/support/tickets` (create new)
  - `GET /api/portal/v1/me/support/tickets/{id}`
  - `POST /api/portal/v1/me/support/tickets/{id}/reply`
- **Policies (Shield-generated)**: `SupportConfigurationResource`, `SupportTicketResource`, `SupportTicketMessageResource`, `SupportAgentMappingResource`. Custom permissions: `support_config.edit_credentials` (step-up), `support_ticket.assign`, `support_ticket.reassign`, `support_ticket.close`, `support_ticket.add_internal_note`, `support_ticket.reply_under_tipping_off` (gated to compliance_manager+ via step-up), `support_ticket.escalate_to_compliance`, `support_agent_mapping.refresh`. Update role seeder; seed `support_agent`, `support_lead`, `support_manager` roles.

**UI/UX**:
- **Support Configurations resource (admin, full-width)**:
  - **Table**: provider (badge with logo), mode (badge), `portal_display_mode` (badge), `is_active`. Single row per brand typically.
  - **Form** (full-width, 3-section): Section "Provider": `mode` (Select: external_zendesk/external_freshdesk/native — only external_X at M6), `provider_subdomain` (per Zendesk). Section "Credentials" (masked): API token, signing secret. Section "Behavior": `portal_display_mode` (radio with previews), `mirror_message_bodies` (toggle with disclosure), `custom_field_mappings` (KeyValue).
- **Tickets resource (admin, full-width)**:
  - **Table**: columns `external_ticket_id` (badge with copy), subject (linked + brief snapshot tooltip), `title` (truncated), `status` (colored badge), `priority` (badge: low/normal/high/urgent), `category` (badge), `assigned_agent` (avatar), sla_due_at (with overdue indicator), `last_message_at` (since), tipping_off_restricted (icon if true). Filters: status (default open), priority, category, assigned_to me / unassigned / by-agent, sla-breached, has-internal-notes, tipping-off. Search: title, ticket_id, subject name/email. Default sort: priority desc + last_message_at desc. Per-row inline-quick: assign to me, change priority, change status.
  - **Detail page** (full-width): left two-thirds = conversation thread with rich-text rendering (client messages distinct color from agent messages; internal notes visually separated with "Internal" badge), reply composer at bottom (Tiptap or similar; attachment upload via SpatieMediaLibraryFileUpload; "Internal note" toggle), "Send" + "Send & close" + "Save draft" buttons; right one-third sidebar = subject snapshot (avatar + key fields), recent activity timeline, recent transactions, verification level, "Open in Zendesk" SSO button, "Escalate to compliance" button (creates case via M5).
  - **Tipping-off enforcement**: when subject's tipping_off_restricted = true, reply composer shows "Compliance review required — see compliance team" banner; submit button gated by `support_ticket.reply_under_tipping_off` permission + step-up.
  - **Empty state**: "Inbox clear — no open tickets."
- **Tickets embedded on Client/Lead detail** (admin): tab "Support" showing ticket history with quick-create-ticket action.
- **Agent Mappings page** (admin, read-mostly, full-width): table of CRM user → external agent mapping; "Refresh from provider" page-action; "Manual link" for unmapped users.
- **Portal Support section** (full-width, in portal panel):
  - Behavior varies by `portal_display_mode`:
    - **crm_native**: Tickets list page + ticket-detail page rendered in portal UI from synced data
    - **provider_redirect**: section link redirects to provider's portal with SSO
    - **provider_embed**: provider's widget embedded in an iframe
  - For **crm_native** mode:
    - List page: columns `title`, `status` (friendly badges), `last_message_at`, "View" button. Filter: status. Search: by title. Default sort: last_message_at desc.
    - "Create ticket" form: `title`, `category` (Select from brand-configured), `description` (rich text), optional attachment upload
    - Detail page: conversation thread + reply composer (no internal-notes affordance; client-side only)
- **Empty state**: portal Support empty: "No support tickets yet — contact us if you need help."

**Dependencies**: 6.1 + 6.2 (notifications for ticket events); M5 (compliance escalation + tipping-off + GDPR integration); M1.3 (activity timeline integration).

**Provides**: Customer support infrastructure; consumed by M7 analytics + M12 native support extension.

**Decision points**:
- **Provider** — Zendesk (more featureful, global) vs Freshdesk (better pricing, similar features, slightly less integration ecosystem). Recommend Zendesk for v1 unless cost is a deciding factor.
- **Portal display mode default** — `crm_native` (best CRM UX, most engineering work to sync correctly) / `provider_embed` (easy, but provider's branding shows) / `provider_redirect` (lowest engineering effort, breaks portal flow). Recommend `crm_native`.
- **Mirror message bodies on or off** — `mirror_message_bodies = true` means full message bodies stored in CRM (better admin UX, more data, more privacy/retention concerns). Recommend true with retention category `client_communications` honored.

**Acceptance criteria**:
- Admin configures Zendesk credentials; agent mapping syncs
- Portal client submits a ticket; appears in Zendesk and in CRM admin
- Zendesk webhook on agent reply → ticket message synced to CRM
- "Open in Zendesk" button SSO-deep-links to the ticket
- Client's ticket history visible on Client detail page in admin
- Tipping-off-restricted client → reply composer requires step-up; auto-replies suppressed
- Escalate-to-compliance creates a linked case in M5's case workflow
- DSAR includes ticket data; erasure scrubs PII
- Pest tests cover happy path + webhook handling + reconciliation + cross-brand isolation

---

## Cross-milestone decision points

- **Email provider** — locks SendGrid for v1 by default
- **SMS provider** — locks Twilio for v1 by default
- **Support provider** — locks Zendesk or Freshdesk
- **Portal display mode for support** — UX vs effort trade-off

## Gate criteria — end of M6

- [ ] Email + SMS reach test inboxes via real provider sandboxes
- [ ] All M1-M5 events trigger appropriate notifications (verified by triggering test events and observing delivery log)
- [ ] Provider webhooks update notifications log correctly (open / click / bounce)
- [ ] Client preferences honored across all categories
- [ ] Suppression list works
- [ ] Quiet hours respected when configured
- [ ] Support ticket created from portal → appears in external provider + admin → agent replies → notification fires + portal sees reply
- [ ] Tipping-off restriction enforces reply step-up
- [ ] Compliance escalation creates linked case
- [ ] DSAR includes tickets; erasure scrubs PII
- [ ] All M6 API endpoints documented
- [ ] Pest suite green; coverage on dispatch / suppression / preferences / external sync

## Risks & considerations

- **MJML rendering performance**: pre-compiling MJML at template-save-time (not at every send) is essential. Cache the compiled HTML on `notification_templates.body_compiled_cache`. Don't render MJML on the hot path.
- **Twig sandboxing strictness**: `twig/twig`'s sandbox extension is the right tool. Allowed-tags/filters list must be minimal. A leak here is a template-injection vulnerability.
- **Webhook deduplication**: providers retry webhooks. Idempotency on `provider_message_id` is critical.
- **External support provider rate limits**: Zendesk has API rate limits (~700/min for enterprise). The reconciliation job should respect; backoff + circuit breaker per §27.
- **Tipping-off enforcement on the reply composer**: visible only to compliance-officer+ roles to avoid raising suspicion among regular support agents. The agent sees "compose disabled — contact compliance" without the reason. Test this UX carefully.
- **Compliance escalation creates case**: the case workflow from M5 must accept ticket-as-evidence. Verify the case-investigation-log includes a link to the source ticket.
- **Cross-brand support credentials**: each brand has its own Zendesk subdomain typically. Don't mix; the `support_configurations` table per-brand handles this but verify in production.
- **Marketing-channel-style sends from compliance team**: when compliance ops want to send a bulk message to clients (e.g., "policy update notification"), this isn't marketing per the consent grid. Use a `compliance.notice_to_clients` template under a non-marketing category. Document this distinction so admins don't confuse it with the marketing campaigns engine.
