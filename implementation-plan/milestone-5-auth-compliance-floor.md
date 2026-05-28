# Milestone 5 — Auth + Compliance Floor

Security hardening + jurisdiction-agnostic AML floor. 2FA enforced. Step-up wrapping the sensitive operations registered by prior milestones. GDPR + dormancy + closure. The 5 universal transaction monitoring rules. Tipping-off infrastructure.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: M4 complete (sensitive ops from §22 wrap actions across §13/§15/§19/§20/§21/§30 — all of which exist by end of M4)
- **Enables**: M6 (notifications consume `security` notification category seeded here; support consumes tipping-off restriction enforcement); M7 (analytics events from auth + compliance events)
- **Epics**: 3

## Spec references

- §21 Account Closure, Dormancy & GDPR Compliance
- §22 Authentication & Two-Factor Authentication (2FA)
- §24 Compliance & Risk Monitoring (jurisdiction-agnostic floor — full advanced compliance in M10)
- §30 Cross-Cutting Concerns (EraseClientAction integration)

## Epics

### Epic 5.1 — Auth + 2FA + step-up

**Purpose**: Production-grade authentication. TOTP factors. Recovery codes. OTP-by-channel fallbacks. Sensitive operations registry. Step-up tokens wrapping sensitive admin and portal actions across the system.

**Scope**:
- In: TOTP authentication factors, recovery codes, OTP delivery (email/SMS), step-up tokens, sensitive operations registry, step-up middleware, factor reset workflow, two_factor_policies per brand, rate limits.
- Out: WebAuthn factor (schema present but feature-flag-gated); biometric auth (out of scope); SSO (out of scope).

**Deliverables**:
- Migrations:
  - `authentication_factors` polymorphic to subject (User / Client / Partner): type enum (totp / webauthn — schema only / sms_otp / email_otp), is_active, factor_secret_encrypted (TOTP secret), display_name, last_used_at, last_used_ip, created_at
  - `authentication_recovery_codes` per (subject × batch): batch_id, code_hash (argon2id), used_at (nullable), used_ip
  - `authentication_otp_challenges` per subject × channel: challenge_id (UUID), code_hash, channel enum (email / sms / whatsapp / telegram), expires_at, attempts_count, max_attempts, succeeded_at, related_action_context_json
  - `step_up_tokens` per subject: token_hash (argon2id), operation_code (FK to `sensitive_operations.code`), target_record_polymorphic (target_type, target_id), expires_at, used_at, used_for_action_id (nullable for audit linkage)
  - `two_factor_policies` per brand: applies_to enum (admin / client / partner / all), role_code_filter_json (nullable — specific roles), enforcement_level enum (optional / strongly_encouraged / mandatory / mandatory_at_login_grace_period), grace_period_days, configured_at, configured_by_user_id
  - `sensitive_operations` registry (seeded per §22):
    - `code` (PK)
    - `display_name` (translatable)
    - `description` (admin-facing)
    - `is_step_up_required` (bool, default true)
    - `allowed_factors_json` (which factors satisfy — strong ops can restrict to `["totp", "webauthn"]` only)
    - `step_up_token_ttl_seconds` (default 300)
    - `step_up_remember_minutes` (default 0; capped at 15)
  - `authentication_factor_reset_requests` per subject: requested_by_user_id, reason, status, approval_required (`factor_reset_approval` is itself step-up-required)
- Seeded `sensitive_operations` rows (the 33 from §22 — the full list):
  - `withdrawal_approval`, `partner_payout_approval`, `client_closure_admin`, `gdpr_erasure`, `force_delete`, `bonus_revocation`, `manual_bonus_grant_above_threshold`, `role_assignment_change`, `permission_change`, `brand_settings_change`, `psp_credentials_change`, `kyc_provider_credentials_change`, `partner_application_approval`, `commission_plan_change`, `client_processing_restriction_remove`, `client_merge`, `client_merge_reverse`, `marketing_campaign_activate`, `marketing_campaign_edit_while_running`, `str_submission`, `compliance_case_close_with_str`, `compliance_risk_manual_adjustment`, `tipping_off_restriction_lift`, `manual_screening_attestation`, `screening_match_clear_high_confidence`, `feature_flag_change_in_production`, `data_correction_job_execute`, `workflow_activate`, `workflow_edit_while_running`, `workflow_version_strategy_change`, `workflow_execution_manual_intervention`, `workflow_allowed_internal_actions_change`, `brand_theme_publish_custom_css`, `brand_theme_revert_to_prior_version`
- Note: some ops reference features that don't fully exist yet (marketing, workflow, compliance advanced, branding). The op is **seeded now** (so the registry is complete) but the corresponding feature step-ups engage only when those features land in later milestones. The step-up middleware mechanism is generic.
- TOTP enrollment flow:
  - Admin / portal / partner panels: Security section with "Enroll TOTP" action
  - Generate secret (32-byte base32) → show QR code → user scans into authenticator app → confirm with 6-digit code → save factor; issue 10 recovery codes (single-use, argon2id-hashed)
- Login flow updates:
  - After successful password verification, check `two_factor_policies` for subject:
    - If 2FA active factor exists, prompt for code; verify → session marked 2FA-validated
    - If policy requires 2FA but subject hasn't enrolled, force enrollment before proceeding (after grace period if configured)
- Step-up middleware:
  - `RequireStepUp(operation_code)` middleware on Filament actions / API routes
  - Behavior: check for valid `step_up_tokens` row matching (subject, operation_code, target); if none, prompt for fresh factor input → on success, issue step_up_token → continue action; consume the token via `used_at` (one-time use); `step_up_remember_minutes` allows reuse for batch ops if > 0
- Wire `RequireStepUp` middleware to the action targets across the codebase:
  - §13 `WithdrawalApprovalAction` → requires `withdrawal_approval`
  - §13 `transactions.force_delete` → requires `force_delete`
  - §19 `PartnerApplicationApprovalAction` → requires `partner_application_approval`
  - §19 `PartnerPayoutApprovalAction` → requires `partner_payout_approval`
  - §19 `CommissionPlanEditAction` (when partners assigned) → requires `commission_plan_change`
  - §13 `PspCredentialsEditAction` → requires `psp_credentials_change`
  - §12 `KycConfigurationEditAction` → requires `kyc_provider_credentials_change`
  - §4 `BrandSettingsEditAction` → requires `brand_settings_change`
  - §30 `EraseClientAction` → requires `gdpr_erasure`
  - Other ops wire as their owning milestones land (M8 marketing, M10 advanced compliance, M11 workflow, etc.)
- Rate limits (layered):
  - Password attempts: 5 per 15 min per (subject_id + IP)
  - 2FA attempts: 5 per 15 min per subject
  - OTP generation: 3 per hour per subject_id (prevents OTP-spam)
  - Step-up generation: 10 per hour per subject_id
  - Recovery code attempts: 5 per hour per subject (after which account locks)
  - On breach: temporary session lock (15 min) → escalating to account lock (admin unlock required)
- Security notifications seeded under `security` notification category (always-on, non-unsubscribable):
  - `security.new_device_login`
  - `security.password_changed`
  - `security.2fa_enrolled`
  - `security.2fa_removed`
  - `security.recovery_code_used`
  - `security.factor_reset_requested`
  - `security.suspicious_login_attempt`
  - `security.account_locked`
  - (Templates themselves seeded in M6; here just the trigger registration)
- Filament:
  - Security section per brand: 2FA Policies CRUD, Sensitive Operations registry view + per-op toggle, Active Sessions per user, Factor Reset Queue
  - Per-user actions: "Force Logout All Sessions", "Reset Factors (with approval flow)"
- Portal + Partner Security sections:
  - Factor Enrollment wizard
  - Recovery Codes management
  - Active Sessions list with terminate buttons
  - Security Activity Log
  - "Lost my phone" recovery flow
- Rule Engine attributes:
  - `subject.has_2fa_enrolled` (bool)
  - `subject.days_since_2fa_verified`
  - `subject.has_active_session_with_step_up_for(operation_code)` (bool)
- Analytics events (consumed by M7): `auth.login_succeeded`, `auth.login_failed`, `auth.2fa_enrolled`, `auth.2fa_verification_succeeded`, `auth.2fa_verification_failed`, `auth.step_up_issued`, `auth.step_up_consumed`, `auth.account_locked`, `auth.factor_reset_requested`, `security.suspicious_login_attempt`
- API:
  - `GET /api/admin/v1/two-factor-policies`
  - `PUT /api/admin/v1/two-factor-policies/{id}`
  - `GET /api/admin/v1/sensitive-operations`
  - `POST /api/portal/v1/me/auth/factors/enroll-totp`
  - `POST /api/portal/v1/me/auth/factors/verify-totp`
  - `POST /api/portal/v1/me/auth/factors/{id}/disable` (requires step-up)
  - `GET /api/portal/v1/me/auth/recovery-codes`
  - `POST /api/portal/v1/me/auth/recovery-codes/regenerate` (requires step-up)
  - `POST /api/portal/v1/me/auth/sessions/{id}/revoke`
  - `POST /api/admin/v1/users/{id}/factors/reset-request`
- **Policies (Shield-generated)**: `TwoFactorPolicyResource`, `SensitiveOperationResource`, `AuthenticationFactorResetRequestResource`. Custom permissions: `two_factor_policy.edit`, `sensitive_operation.toggle` (per-op enable/disable globally), `factor_reset_request.approve`, `factor_reset_request.deny`, `auth.force_logout_user`, `auth.view_other_users_sessions`. Update role seeder.

**UI/UX**:
- **2FA Policies resource (admin, full-width)**:
  - **Table**: columns `applies_to` (badge: admin/client/partner/all), `enforcement_level` (colored badge: optional/strongly_encouraged/mandatory/mandatory_at_login_grace_period), `grace_period_days`, role_code_filter summary, configured_at, configured_by (avatar). Filter: applies_to, enforcement_level. Default sort: applies_to.
  - **Form** (full-width): `applies_to` (radio), `role_code_filter_json` (multi-select roles — empty means all), `enforcement_level` (radio with descriptions), `grace_period_days` (number, only if mandatory_at_login_grace_period). Confirmation modal on save explaining who'll be affected and when.
- **Sensitive Operations registry page** (admin, full-width, read-mostly):
  - **Table**: columns `code` (badge), `display_name`, `description`, `is_step_up_required` (toggle inline — `sensitive_operation.toggle` permission), `allowed_factors` (badge list: TOTP/WebAuthn/SMS-OTP/Email-OTP), `step_up_token_ttl_seconds`, `step_up_remember_minutes`. Filter: required/not-required, by-allowed-factor. Search: code, display_name. Default sort: `code` asc.
  - Per-row: edit (modal for ttl + remember + allowed factors).
  - Page-header info: "33 sensitive operations registered. Toggles take effect immediately for new step-up requests."
- **Factor Reset Queue page** (admin, full-width):
  - **Table**: subject (linked), requested_by (avatar), reason (truncated), status (badge: pending/approved/denied), requested_at, sla_remaining. Filter: status, requested-recently. Default sort: requested_at desc.
  - Per-row: review (opens detail with full reason + audit; approve / deny with reason; both step-up-required).
- **Per-user "Active Sessions" action** (on Users resource detail): modal showing each session with device/IP/last-active; "Terminate" per-row; "Force logout all" button.
- **Portal & Partner Security pages** (full-width, both panels — same component):
  - Section "Two-factor authentication":
    - Status card showing current 2FA state (enrolled icon + checkmark, or "Not enrolled" with prominent "Enable 2FA" CTA)
    - "Enroll TOTP" wizard: step 1 = QR code + manual code with copy button + "I've scanned it" CTA; step 2 = verify 6-digit code; step 3 = success + recovery codes display (one-time view; copy/download buttons; "I've saved these" toggle to dismiss)
    - "Disable 2FA" action: opens confirmation + requires current TOTP code + warns about security implications
  - Section "Recovery codes":
    - Remaining count (badge); "Generate new set" button (with confirmation: "This invalidates all current codes")
    - Codes displayed in a copyable list with download-as-text button
  - Section "Active sessions":
    - Cards per session: device name, IP (with rough geolocation: "Berlin, DE"), last-active, current-session badge. "Terminate" button per session; "Terminate all other sessions" page-action.
  - Section "Security activity":
    - Timeline of recent security events: logins, 2FA enrollments, password changes, factor resets, suspicious-login alerts
    - "Show more" button (loads next 20)
  - "Lost my phone" link → factor-reset-request flow with description field
- **Step-up modal** (reusable component, all panels):
  - Appears when admin clicks a sensitive operation
  - Shows operation name + description ("You're about to {action}. This requires verification.")
  - 6-digit TOTP input with auto-focus; "Verify" button; "Use recovery code" link as fallback
  - On success: action proceeds + success notification
  - On failure: counter shows attempts remaining before lockout

**Dependencies**: M4 complete (so sensitive ops have targets to wrap); §18 channel abstraction (M6 — but OTP delivery in M5 uses a simplified path: directly call Symfony mailer / a basic Twilio adapter — full notification system replaces in M6).

**Provides**: Step-up infrastructure used by every sensitive action; auth events consumed by M7 analytics; sensitive ops registry complete (later milestones just wire the middleware).

**Decision points**:
- **2FA mandatory for admins?** — strongly recommended yes; mandatory_at_login_grace_period with 7-day grace
- **2FA mandatory for clients?** — usually optional with strong-encouragement nudges; depends on compliance posture
- **Step-up remember window** — 0 (re-prompt every time, safest) vs 15 (better UX for batch ops). Per-op tunable.
- **OTP delivery in M5** — simplified direct-call vs full M6 notification system; recommend simplified now, replace in M6
- **Recovery code count** — 10 default; tunable
- **Lockout escalation thresholds** — defaults adequate for v1

**Acceptance criteria**:
- Admin enrolls TOTP via Filament → QR code scannable → 6-digit code verifies
- Recovery codes generated; one consumed marks it used
- Login flow requires 2FA when policy enforces it
- Withdrawal approval action prompts for step-up; valid TOTP issues step_up_token; action proceeds; token marked used
- Rate limits trigger lockout on repeated failures
- Factor reset request flow: client requests → admin approves (step-up required) → factor disabled → client re-enrolls
- Security notifications fire on all relevant events (templates stubbed; full templates in M6)
- Pest tests: enrollment, verification, step-up issuance, rate limiting, lockout, reset workflow

---

### Epic 5.2 — Closure + Dormancy + Active client criteria + GDPR

**Purpose**: Client lifecycle management. Configurable active-client definition + dormancy detection. GDPR rights (DSAR, erasure, rectification, consent, retention). Closure flows (admin + client + partner-aware). Breach incidents.

**Scope**:
- In: Status state machine, configurable active-client criteria, dormancy detection + warnings + fees, closure flow (admin + portal), partner-aware closure (downline reassignment + IB wallet finalization), DSAR archive generation, erasure (regulatory-hold-aware), rectification requests, consent management with versioning, retention categories with jurisdiction overrides, breach incident workflow.
- Out: client-merge-via-duplicate-detection (M8); processing-restriction-via-duplicate-suspicion (M8); processing-restriction-via-compliance-review (uses the same column but compliance scoring is M10).

**Deliverables**:
- Migrations:
  - Update `clients`: add `status` enum (active / dormant / suspended / closed) via state machine, `processing_restricted` bool, `processing_restriction_reason_code` enum (manual / duplicate_suspicion / compliance_review / gdpr_article_18), `merged_into_client_id` (nullable FK; set by M8 duplicate merge), `dormancy_warnings_json`, all the per-signal `last_*_at` columns from M1.2 stay
  - `client_closure_requests`: client_id, initiated_by enum (client / admin / system), initiated_by_user_id (nullable), reason_code enum, reason_text, status enum, blockers_json (open trades / open withdrawals / partner downline / IB wallet balance), balance_return_method, balance_return_details_encrypted_json, cool_down_until_at (nullable), closure_receipt_document_id (nullable, generated PDF), decided_at, decided_by_user_id, partner_closure_details_json (when subject is a partner)
  - `dormancy_settings` per brand: `active_client_criteria_json` (per §21 — open_trades_keep_active, max_days_since_last_login, max_days_since_last_trade_closed, max_days_since_last_deposit_completed, etc., min_account_age_days_before_dormancy_evaluation), warning_days (default 270), final_warning_days (default 335), dormancy_threshold_days (default 365), escheatment_threshold_days (default null), dormancy_fee_in_base, dormancy_fee_currency
  - `consent_purposes` per brand: code, name (translatable), description (translatable), is_required, version (increments on text change)
  - `consent_records` append-only: subject (polymorphic), consent_purpose_id, consent_purpose_version_at_record, granted (bool), source enum (registration / portal / admin / system_migration), ip, user_agent, raw_context_json, recorded_at, withdrew_at (nullable)
  - `data_subject_access_requests` (DSAR): subject, requested_at, status enum (pending / processing / ready / delivered / expired), archive_signed_url, archive_expires_at, generated_archive_size_bytes
  - `rectification_requests`: subject, field_path, current_value_redacted, requested_new_value, supporting_document_id, status, reviewed_by_user_id, reviewed_at, decision
  - `erasure_requests`: subject, requested_at, status enum (pending / partial_complete_holding_for_retention / scheduled_for_complete / completed), partial_completed_at, scheduled_complete_at, completed_at, retention_holds_json (which retention categories hold the data)
  - `retention_categories` system-seeded with per-jurisdiction overrides: code (kyc_records / transaction_records / trading_records / communications / consent_records / compliance_records / partner_records / etc.), retention_days_default, applies_to_models_json
  - `data_breach_incidents` append-only: incident_id, severity, discovered_at, contained_at, regulator_notified_at, regulator_notification_reference, affected_subject_count, affected_data_categories_json, narrative, remediation_actions_json
- Configurable active-client criteria (the §21 design):
  - `active_client_criteria_json` defines what counts as active
  - `client.is_active` Rule Engine attribute evaluates this (OR-of-criteria)
  - DormancyDetectionJob nightly: per brand, evaluates each client → updates `consecutive_inactive_days` (reset to 0 if active, increment if not) → fires warnings at thresholds → transitions to dormant at threshold
  - Reactivation automatic: any activity signal updates the per-signal `last_*_at` → next job tick sees `is_active = true` → if status was dormant, transitions back to active
- DormancyDetectionJob, DormancyFeeJob (where allowed by jurisdiction metadata)
- ClosureFlow:
  - Validation: blockers_json populated by `ClosureBlockersChecker` (open trades / withdrawals / partner downline / nonzero IB wallet balance)
  - Cool-down: optional per brand setting; if active, closure scheduled; client can cancel during cool-down
  - Balance return: PSP withdraw of remaining balance to client (cascades through M3.2 withdrawal flow)
  - Partner-specific branch: downline reassignment per `partner_downline_reassignment_policy` (promote_to_grandparent / reassign_to_admin_selected / orphan_to_top_level); IB wallet finalization (force-promote credits then withdraw)
  - Closure receipt: PDF generated via laravel-html-to-pdf; attached as `closure_receipt_document_id`
  - Routes through AutoApprovalEngine as `client_closure` operation type (register handler here)
- Register `client_closure` operation type with AutoApprovalEngine (extension point from 3.3)
- GDPR rights flows:
  - DSAR: generate ZIP archive with subject's data per category (profile, kyc, transactions, trades, notifications, analytics, consents, partner-specific data); signed URL with configurable expiry (default 7 days)
  - Rectification: workflow for sensitive-field correction with supporting document; admin reviews
  - Erasure: regulatory-hold-aware — immediate partial PII anonymization (PII fields nulled / hashed) + scheduled `CompleteErasureJob` for final removal after retention windows lapse
  - Reuses `EraseClientAction` / `EraseLeadAction` from §30 (which exist as cross-cutting actions; this epic wires them into the orchestration)
- `RetentionPolicyEnforcementJob` nightly: deletes records past retention per category (respecting per-jurisdiction overrides)
- Consent versioning: when admin edits a `consent_purposes` row text → increments version → re-consent prompt issued to all affected subjects on next portal/partner login
- Tipping-off restriction infrastructure (used by M10 advanced compliance):
  - `processing_restricted` flag respected — when true with `restriction_reason_code = compliance_review` (M10 sets this), suppress marketing campaigns (M8 will respect this), suppress agent-contact warnings, suppress generic closure notifications
  - In M5 we ship the flag + the suppression logic; M10 wires it to actual compliance cases
- Filament:
  - Compliance & Lifecycle cluster:
    - Closure Queue
    - Dormancy Dashboard (counts per status, warnings due, fees collected)
    - Active Client Criteria editor in brand settings with "test against current clients" preview showing active vs not breakdown per criterion
    - DSAR Queue
    - Rectification Queue
    - Erasure Queue
    - Consent Overview
    - Breach Incidents
    - Retention Policy Editor per brand (with jurisdiction-override visibility)
- Portal Privacy & Account section:
  - "Download my data" (initiate DSAR)
  - "Request erasure"
  - "Request correction"
  - Consent toggles per consent_purpose
  - "Restrict processing" toggle (GDPR Article 18)
  - "Close my account" flow
- Rule Engine attributes:
  - `client.status` (active / dormant / suspended / closed)
  - `client.is_active` (canonical activity check)
  - `client.is_dormant`
  - `client.consecutive_inactive_days`
  - `client.matched_active_criteria_codes_json` (debug)
  - `client.has_open_trades`
  - `client.days_since_last_activity`
  - Per-signal: `client.days_since_last_login`, `client.days_since_last_trade_closed`, `client.days_since_last_deposit_completed`, `client.days_since_last_withdrawal_completed`
  - `client.has_consent(purpose_code)`
  - `client.processing_restricted`
  - `client.days_until_dormant`
- Analytics events: `lifecycle.client_went_dormant`, `lifecycle.client_reactivated`, `lifecycle.closure_requested`, `lifecycle.closure_completed`, `lifecycle.dormancy_fee_charged`, `privacy.dsar_requested`, `privacy.dsar_delivered`, `privacy.erasure_requested`, `privacy.erasure_partial_completed`, `privacy.erasure_completed`, `privacy.rectification_requested`, `privacy.consent_granted`, `privacy.consent_withdrawn`, `compliance.processing_restriction_applied`, `compliance.processing_restriction_lifted`, `compliance.breach_incident_logged`, `compliance.regulator_notified`
- API:
  - `GET/POST /api/admin/v1/client-closure-requests`
  - `POST /api/admin/v1/client-closure-requests/{id}/approve`
  - `GET/PUT /api/admin/v1/dormancy-settings`
  - `GET/POST /api/admin/v1/consent-purposes`
  - `GET /api/admin/v1/dsars`
  - `GET /api/admin/v1/erasure-requests`
  - `GET /api/admin/v1/rectification-requests`
  - `GET /api/admin/v1/breach-incidents`
  - `POST /api/portal/v1/me/privacy/dsar`
  - `POST /api/portal/v1/me/privacy/erasure-request`
  - `POST /api/portal/v1/me/privacy/rectification`
  - `PUT /api/portal/v1/me/privacy/consents/{purpose_code}`
  - `PUT /api/portal/v1/me/privacy/processing-restriction`
  - `POST /api/portal/v1/me/close-account`
- **Policies (Shield-generated)**: `ClientClosureRequestResource`, `DormancySettingResource` (per-brand singleton page), `ConsentPurposeResource`, `ConsentRecordResource` (read-only audit), `DataSubjectAccessRequestResource`, `RectificationRequestResource`, `ErasureRequestResource`, `RetentionCategoryResource`, `DataBreachIncidentResource`. Custom permissions: `closure.approve`, `closure.cancel_cool_down`, `dsar.generate`, `erasure.approve`, `erasure.force_complete` (skip retention holds — `gdpr_erasure` step-up), `rectification.approve`, `consent_purpose.bump_version`, `processing_restriction.apply`, `processing_restriction.lift` (tipping-off-aware), `breach.notify_regulator`. Update role seeder including new role: `data_protection_officer` (DPO) — full access to GDPR resources.

**UI/UX**:
- **Closure Queue page** (admin, full-width):
  - Tabs: Pending Review / In Cool-Down / Completed (last 30 days) / Cancelled
  - **Table** (per tab): subject (linked), `initiated_by` (badge: client/admin/system), `reason_code` (badge), blockers count (icon if any), `requested_at`, sla_due_at (with overdue indicator). Filter: reason, has-blockers, is-partner. Default sort: requested_at desc.
  - Per-row: review (opens closure detail).
  - **Closure detail page** (full-width): left two-thirds = closure request details + blockers checklist (each with resolution status + action) + balance return preview (currency-aware); right one-third = subject summary + recent activity + approval action buttons (Approve / Reject with reason — both step-up).
  - **Empty state**: "No closure requests pending — clients can initiate closure from their portal."
- **Dormancy Dashboard page** (admin, full-width):
  - Top row stat cards: total active / total dormant / dormancy warnings sent this week / fees collected this period
  - Chart: stacked bar of status transitions over time
  - **Table**: clients approaching dormancy (within 30 days of threshold) — name, last_activity_at, days_until_dormant. Default sort: days_until_dormant asc. Per-row: "Send reactivation outreach" (uses M6 notifications).
- **Active Client Criteria editor** (within Dormancy Settings, full-width):
  - Per-criterion toggles + value inputs (`open_trades_keep_active` toggle, `max_days_since_last_login` number, etc.)
  - Live preview side panel: "Test against current clients" button → executes evaluation → shows breakdown ("12,453 clients active under current criteria vs 11,890 under proposed criteria")
- **Consent Purposes resource (admin, full-width)**:
  - **Table**: `code` (badge), `name` (translated), `is_required`, `version`, opt-in rate (% of subjects with `granted = true`). Per-row: edit (bumps version on text change — confirmation modal with "X subjects will receive re-consent prompt").
- **DSAR Queue page** (admin, full-width):
  - **Table**: subject (linked), `status` (badge), `requested_at`, archive_size, `archive_expires_at` (with overdue indicator). Filter: status. Default sort: requested_at desc.
  - Per-row: "Generate now" (action; runs `GenerateDsarArchiveJob`), "Send link" (re-emails the signed URL).
  - **Empty state**: "No data access requests pending."
- **Rectification Queue page** (admin, full-width):
  - **Table**: subject, `field_path`, `current_value_redacted` (masked), `requested_new_value` (truncated), supporting_document (linked), `status`, requested_at. Default sort: requested_at desc.
  - Per-row: review (full-page detail with document preview + accept/reject actions).
- **Erasure Queue page** (admin, full-width):
  - **Table**: subject, status, requested_at, partial_completed_at, scheduled_complete_at (with overdue indicator), retention_holds count. Per-row: review (shows which retention categories are holding data + their expiry dates).
  - "Force complete" action: super-step-up; skips retention holds (rare, only for legal compulsion).
- **Consent Overview page** (admin, read-mostly, full-width): per-purpose summary table with opt-in counts + recent withdrawals + version history.
- **Breach Incidents resource (admin, full-width)**: append-only — list + create form (severity, discovered_at, affected_categories, narrative, remediation_actions). "Notify regulator" action records timestamp + reference (manual outside-system process at MVP; M10 adds automation).
- **Retention Policy editor** (admin, per-brand): table per retention_category with default + per-jurisdiction override fields (inline-editable).
- **Portal Privacy & Account section** (full-width, in portal panel):
  - Section "Your data" (consent grid):
    - Table per consent_purpose: name, description (translated), required indicator, toggle for opt-in/out (disabled if required), version timestamp
    - On change: confirmation modal explaining impact
  - Section "Data rights":
    - "Download my data" button → modal explaining process + initiate; shows pending DSARs with status
    - "Request correction" → wizard: field selector + new value + supporting document upload
    - "Request erasure" → warning explanation of partial vs complete + retention holds + initiate
    - "Restrict processing" toggle (GDPR Article 18) with confirmation
  - Section "Close my account":
    - Explainer copy about cool-down + balance return + partner downline
    - "Start closure" button → wizard: reason selector + reason text + balance return method (PSP) + confirmation
    - In-progress display: "Closure in cool-down period until X" with "Cancel closure" button (during cool-down)
- **Empty/Error states**: every queue has clear empty-state copy ("No pending requests"); rectification denial includes user-friendly reason; closure blockers list shows actionable resolution steps.

**Dependencies**: M4 (closure handles partner downline reassignment + IB wallet); 3.3 (auto-approval engine registers client_closure op).

**Provides**: Lifecycle management + GDPR rights infrastructure consumed by every later milestone. Tipping-off-restriction infrastructure consumed by M10 advanced compliance and M8 marketing.

**Decision points**:
- **Active client criteria defaults** — open_trades_keep_active=true; max_days_since_last_login=90; max_days_since_last_trade_closed=30. Per §21 review.
- **Dormancy thresholds** — defaults from §21 (270/335/365/null escheatment) for jurisdiction-agnostic posture
- **Cool-down period** — default null (no cool-down); brands enable per their policy
- **DSAR signed URL TTL** — 7 days default
- **Erasure scheduled-complete delay** — driven by retention categories per jurisdiction
- **Breach severity matrix** — 4-level (low / medium / high / critical) with regulator-notify-required threshold

**Acceptance criteria**:
- Client logs in after 100 days inactive → `last_login_at` updates → next DormancyDetectionJob tick → `consecutive_inactive_days` reset
- Client inactive 271 days → first dormancy warning notification fires
- Client inactive 365 days → status transitions to `dormant`; ClientWentDormant event fires
- Client can initiate closure from portal; blockers correctly identified (open trades / nonzero balance)
- Admin closure with partner subject → downline reassigned per policy; IB wallet finalized
- DSAR: client initiates → ZIP generated → signed URL delivered (via email — M6 templates, stubbed for M5)
- Erasure: client initiates → immediate partial anonymization → scheduled complete after retention window
- Consent change: client toggles marketing consent off → `privacy.consent_withdrawn` event → M8 marketing campaigns will respect on landing
- Pest tests cover state transitions, dormancy detection edge cases, closure with blockers, GDPR flows

---

### Epic 5.3 — Compliance floor (jurisdiction-agnostic)

**Purpose**: The minimum compliance posture for production launch. KYC-bundled screening normalization. Sanctions match review queue. 5 universal transaction monitoring rules. Compliance roles. Tipping-off enforcement.

**Scope**:
- In: Screening match review queue + workflow, 5 universal transaction monitoring rules (large single tx / rapid deposit-withdrawal cycle / beneficiary mismatch / just-below-threshold / first-withdrawal-exceeds-deposits), compliance_alerts table + workflow, compliance_cases (multi-alert containers), compliance roles seeded, basic risk scoring stub, STR drafting (generic format), tipping-off enforcement wired to processing_restricted flag from 5.2.
- Out: full transaction monitoring rule editor (M10); trading abuse rules (M10); standalone screening provider integration (M10); CRM-internal sanctions screening (M14+); STR with jurisdiction-specific templates (M10); EDD workflows (M10); risk-scoring algorithm beyond stub (M10).

**Deliverables**:
- Migrations:
  - `client_risk_assessments`: client_id, risk_score (0-100), risk_band enum (low/medium/high), factors_json (breakdown), manual_adjustment_delta, computed_at — **stub in M5; real recompute logic in M10**
  - `transaction_monitoring_rules` per brand: code, name, condition (Rule Engine), severity enum, action enum (alert_only / restrict_processing / block_transaction), is_active, cooldown_hours_between_alerts
  - `compliance_alerts`: rule_id, subject (polymorphic), severity, status enum (open / under_review / closed_false_positive / closed_resolved / escalated_to_case), raised_at, related_event_id_polymorphic, evidence_snapshot_json, assigned_to_user_id, sla_due_at, alert_cooldown_until
  - `compliance_cases`: subject, status enum, severity, opened_at, closed_at, closed_by_user_id, outcome enum (false_positive / no_action / restriction_applied / closure_initiated / str_filed / regulator_referred), investigation_log_json, evidence_document_ids_json, tipping_off_restricted bool
  - `compliance_case_alerts`: case_id, alert_id (many-to-many)
  - `regulatory_reports`: case_id, report_type enum (str / sar / ctr), jurisdiction_code, draft_data_json, generated_document_id, submission_status enum, submitted_at, submitted_by_user_id, submission_reference, regulator_response_json
- Models with state machines
- Sanctions Match Review queue (consumed from M2.3's `screening_matches` table):
  - Filament: queue view + per-match drilldown (subject info + matched listed entity details + match confidence)
  - Actions: clear as false positive (low-confidence requires no step-up; high-confidence >= 85 requires `screening_match_clear_high_confidence` step-up)
  - Confirm as true match → creates `compliance_alert` (severity=high) → opens or attaches to `compliance_case`
  - Inconclusive → moves to manual review with admin notes
- 5 universal transaction monitoring rules (seeded `transaction_monitoring_rules`):
  1. **Large single transaction**: condition `transaction.base_amount >= 10000` (configurable threshold; default $10k USD-equivalent)
  2. **Rapid deposit-withdrawal cycle**: condition checks for a withdrawal within 48h of deposit where the withdrawal amount >= 80% of recent deposit (configurable)
  3. **Beneficiary mismatch**: condition checks for a withdrawal where the recipient details (bank account / crypto wallet) differ from the deposit source — flag for review
  4. **Just-below-threshold pattern**: condition for multiple transactions in 24h each between $9k-$9.999k (or configurable lower threshold per jurisdiction)
  5. **First-withdrawal-exceeds-deposits**: condition where client's first withdrawal request exceeds (sum of completed deposits + recent realized PnL) — typical money-laundering signal
- `EvaluateTransactionMonitoringRulesAction(Transaction)` runs after every transaction state change to `completed` / `awaiting_approval`:
  - For each active rule, evaluate condition; if matches and outside cooldown, create `compliance_alert`
  - Optional auto-action: if rule's action is `restrict_processing`, set `clients.processing_restricted = true` with `restriction_reason_code = compliance_review` and the alert id linked
  - Optional auto-action: if `block_transaction`, change transaction status to `awaiting_approval` (intercepts the existing flow)
- Compliance Cases workflow:
  - Open from alert → assign investigator → investigation log (free-text + structured) → evidence collection → outcome
  - When outcome is `str_filed`, the linked `regulatory_reports` row is generated via STR drafting wizard
  - STR drafting wizard (generic format): admin fills jurisdiction-agnostic fields (subject info, suspicious activity narrative, transaction list, amounts, dates, supporting docs); generates a PDF; submission tracking is manual in M5 (admin marks "submitted" with reference); jurisdiction-specific templates in M10
- Tipping-off enforcement:
  - `compliance_case.tipping_off_restricted = true` flag triggers `clients.processing_restricted = true` cascade
  - `client.tipping_off_restricted` Rule Engine attribute evaluated as `compliance_case.tipping_off_restricted` for any open case on the client
  - M5 effect: when this flag is true, suppress marketing campaign enrollment (M8 honors), suppress agent-contact warnings (M6/M7), suppress generic closure notifications, but portal access unchanged so client doesn't notice
- Sensitive operations wired here:
  - `str_submission` step-up on submitting an STR
  - `compliance_case_close_with_str` step-up on closing case with outcome=str_filed
  - `compliance_risk_manual_adjustment` step-up on `client_risk_assessments.manual_adjustment_delta` change
  - `tipping_off_restriction_lift` step-up on lifting case's tipping-off flag (compliance_manager+ role required)
  - `manual_screening_attestation` step-up when officer attests to external screening (for brands without provider)
  - `screening_match_clear_high_confidence` step-up on high-confidence match clear
- Compliance roles seeded:
  - `compliance_officer` — review alerts, work cases, propose STR drafts
  - `compliance_manager` — approve case outcomes, lift tipping-off, escalate
  - `mlro` — MLRO (Money Laundering Reporting Officer); final sign-off on STR submissions
  - `compliance_auditor` — read-only across all compliance surfaces
- Risk scoring stub:
  - `client_risk_assessments` table populated by `RecomputeClientRiskScoreJob` (stub in M5 — returns a placeholder score of 50 + manual adjustment; real algorithm in M10)
  - Real algorithm M10 will weight: country risk, PEP status, transaction volume, transaction patterns, document quality, etc.
- Filament Compliance cluster:
  - Alerts Queue (filterable by severity / status / SLA / assigned-to)
  - Cases List + Detail (with timeline + investigation log + evidence + outcome action)
  - Client Risk View (current assessment + factor breakdown — basic version)
  - Screening Dashboard (from M2.3 — per-data-source health + sanctions list refresh status placeholder for M10)
  - Rule CRUD with "test against history" preview (basic)
  - STR Drafting Wizard
  - Tipping-off Restriction View
  - MLRO Dashboard (high-priority items)
  - Reports (basic — alert counts by month, case outcomes)
- Rule Engine attributes:
  - `client.compliance_risk_score`
  - `client.has_open_compliance_case`
  - `client.has_pending_compliance_alert`
  - `client.has_sanctions_match_open`
  - `client.tipping_off_restricted`
- §13 AutoApprovalEngine extended with these compliance attributes for withdrawal rules ("require review if `client.has_open_compliance_case`")
- §21 `processing_restricted` flag enforcement: when true with reason `compliance_review`, suppresses transactions of certain types (configurable); on M3.2/M3.3 paths, blocked transactions return structured error
- Analytics events: `compliance.alert_raised`, `compliance.alert_closed`, `compliance.case_opened`, `compliance.case_closed`, `compliance.str_drafted`, `compliance.str_submitted`, `compliance.risk_score_recomputed`, `compliance.screening_match_reviewed`
- Compliance events tagged as **never-exported** to third-party analytics destinations (data leakage prevention)
- Notification templates seeded (always-on `compliance` category — full templates wire in M6 alongside the category's other notification work):
  - `compliance.alert_high_severity_to_compliance_team`
  - `compliance.case_assigned_to_investigator`
  - `compliance.case_sla_at_risk`
  - `compliance.str_ready_for_mlro_sign_off`
- API:
  - `GET /api/admin/v1/compliance/alerts`
  - `POST /api/admin/v1/compliance/alerts/{id}/review`
  - `GET/POST /api/admin/v1/compliance/cases`
  - `POST /api/admin/v1/compliance/cases/{id}/close`
  - `POST /api/admin/v1/compliance/cases/{id}/draft-str`
  - `GET /api/admin/v1/compliance/transaction-monitoring-rules`
  - `GET /api/admin/v1/compliance/client-risk-assessments/{client_id}`
- **Policies (Shield-generated)**: `ClientRiskAssessmentResource`, `TransactionMonitoringRuleResource`, `ComplianceAlertResource`, `ComplianceCaseResource`, `RegulatoryReportResource`. Custom permissions: `compliance_alert.assign`, `compliance_alert.close`, `compliance_case.open`, `compliance_case.close`, `compliance_case.close_with_str` (step-up `compliance_case_close_with_str`), `compliance_case.escalate_to_mlro`, `compliance_risk.manual_adjust` (step-up `compliance_risk_manual_adjustment`), `transaction_monitoring_rule.edit`, `str.draft`, `str.submit` (step-up `str_submission`), `tipping_off.restrict`, `tipping_off.lift` (step-up `tipping_off_restriction_lift`). Update role seeder with the four compliance roles.

**UI/UX**:
- **Compliance Alerts Queue** (admin, full-width):
  - Tabs: All Open / High Severity / Mine (assigned to me) / Unassigned / SLA At-Risk
  - **Table**: `severity` (colored badge: low/medium/high/critical), subject (linked + brief client snapshot tooltip), `rule` (badge), raised_at, sla_due_at (with overdue indicator), `assigned_to` (avatar), `status` (badge). Filter: severity, rule, status (default open), assigned_to. Default sort: severity desc + sla_due_at asc.
  - Per-row inline-quick actions: Assign to me, Reassign, Mark false positive (with reason), Escalate to case.
  - **Empty state per tab**: appropriate copy ("All alerts triaged — great work").
- **Compliance Cases resource (admin, full-width)**:
  - **Table**: subject (linked), `status` (badge), `severity`, alerts count (badge), opened_at, sla_due_at (with overdue), `assigned_to` (avatar), `tipping_off_restricted` (icon). Filter: status, severity, assigned_to, tipping-off, outcome. Default sort: severity desc + opened_at asc.
  - **Detail page** (full-width): left two-thirds = investigation timeline (chronological log of events: alerts attached, evidence uploaded, notes, transitions) + evidence panel (linked documents + transactions) + activity log; right one-third sidebar = subject summary + risk score + recent transactions + actions panel (assign, change severity, attach alert, upload evidence, close with outcome).
  - **Close case modal**: outcome (Select: false_positive / no_action / restriction_applied / closure_initiated / str_filed / regulator_referred — each with descriptive helper). For `str_filed`: step-up + automatically opens STR Drafting Wizard.
- **Client Risk View** (custom page reachable from Client detail, full-width):
  - Stat card: current risk score (0-100) + band (low/medium/high) + last_computed timestamp
  - Factor breakdown bar chart: each factor's contribution to the total score
  - History timeline: risk score changes over time
  - Manual adjustment form (gated, audit-logged, step-up): `manual_adjustment_delta` slider + reason field
- **Transaction Monitoring Rules resource (admin, full-width)**:
  - **Table**: `code` (badge), `name`, `severity` (badge), `action` (badge: alert_only/restrict_processing/block_transaction), `is_active`, last-30d alerts raised. Filter: severity, action, active. Default sort: severity desc.
  - **Form**: 3-section. Section "Definition": `code`, `name`, `description` (admin-facing). Section "Logic": embedded **RuleBuilder** for `condition` against transaction subject. Section "Behavior": `severity` (Select), `action` (Select), `cooldown_hours_between_alerts`.
  - Page-header action: "Test against history" — pastes a sample transaction or selects past 30 days → simulates rule firing without writing alerts.
  - Pre-seeded with the 5 universal rules; admin can disable/tune but not delete the seeded ones.
- **STR Drafting Wizard** (custom page from Case detail when outcome = str_filed):
  - Multi-step form: Subject info → Transaction list (auto-populated from case evidence) → Narrative (rich text) → Amounts + Currencies → Supporting Documents → Preview PDF → Submit (step-up: `str_submission`)
  - "Save draft" available at any step
  - Output: PDF in the brand's STR format (generic at MVP; jurisdiction-specific in M10)
- **Tipping-off Restriction page** (admin, full-width, gated to compliance_manager+):
  - List of currently-restricted clients with `restriction_reason_code = compliance_review`
  - Per-row: view linked case, "Lift restriction" action (step-up `tipping_off_restriction_lift`)
  - Banner explaining tipping-off implications
- **MLRO Dashboard** (admin, full-width, gated to mlro role):
  - Top: stat cards — STRs awaiting sign-off, cases awaiting MLRO review, SLA breaches
  - Tables for each category with quick-action buttons
- **Compliance Reports page** (admin read-only, full-width): basic charts — alerts by rule over time, case outcomes pie chart, time-to-close histogram. CSV export action.
- **Empty states**: "Compliance alerts queue is empty — system is monitoring." for the alerts queue; "No cases opened in this brand yet." for cases.

**Dependencies**: M4 (commission_records are not directly monitored in M5 but the AutoApprovalEngine extension is shared); 5.1 (step-up infra); 5.2 (processing_restricted flag + tipping-off infrastructure); M2.3 (screening_records from KYC).

**Provides**: Production-grade compliance floor consumed by approval engine; tipping-off enforcement consumed by M8 marketing.

**Decision points**:
- **Default thresholds for the 5 rules** — $10k for large-tx, 48h for rapid-cycle, $9k just-below — work for most jurisdictions; admin tunes when license known
- **STR generic format** — sufficient for v1; jurisdiction-specific templates in M10
- **Risk scoring stub return value** — return 50 ("medium") for everyone, no auto-computation until M10? Acceptable; M10 backfills.
- **Auto-action on rule match** — default alert_only; brands tune per their risk appetite

**Acceptance criteria**:
- Test client deposits $15k → "Large single transaction" rule fires → compliance_alert created
- Test client deposits $9.5k three times in 12h → "Just-below-threshold" rule fires
- Test client deposit + withdraw within 12h with amount-match → "Rapid cycle" rule fires
- Admin opens case from alert, assigns, investigates, closes with outcome
- Drafting STR generates a PDF; outcome="str_filed" sets the case as restricted-tipping-off
- Tipping-off case → marketing enrollment for that client blocks (M8 verification, but the flag is honored at suppression points in M5)
- Step-up engages on str_submission, compliance_case_close_with_str, compliance_risk_manual_adjustment, tipping_off_restriction_lift, screening_match_clear_high_confidence
- Cross-brand isolation; data-leakage flag prevents compliance event export
- Pest tests cover each of the 5 rules + cooldown + case workflow + tipping-off flag suppression

---

## Cross-milestone decision points

- **2FA mandatory for clients** (5.1) — affects portal UX
- **Active client criteria defaults** (5.2) — brands tune later
- **Cool-down on closure** (5.2)
- **Default thresholds for 5 monitoring rules** (5.3) — jurisdiction-tunable

## Gate criteria — end of M5

- [ ] Admin and portal users can enroll TOTP; recovery codes work
- [ ] Withdrawal approval action requires step-up; flow completes
- [ ] All sensitive ops registered; step-up middleware engages where wired
- [ ] Client closure flow works (admin and portal initiated); partner-aware closure handles downline + IB wallet
- [ ] Dormancy detection runs; warnings fire at thresholds; transition to dormant works; reactivation works
- [ ] DSAR archive generated successfully; signed URL delivered (notification stubbed if M6 not yet complete)
- [ ] Erasure request: partial PII anonymization immediate; scheduled complete works
- [ ] Active client criteria editor lets admin test "active" preview against existing clients
- [ ] 5 transaction monitoring rules fire correctly; alerts created; cases workable
- [ ] STR drafting wizard generates PDF
- [ ] Tipping-off restriction blocks marketing enrollment (verified via M8 when it lands)
- [ ] All M5 API endpoints documented in OpenAPI
- [ ] Pest suite green; coverage on state transitions and compliance rules
- [ ] Manual QA: complete a full client lifecycle (registration → onboarding → KYC → deposit → trade → withdrawal → closure) in staging

## Risks & considerations

- **TOTP secret storage**: encrypt at rest (Laravel's `encrypted` cast). Recovery codes argon2id-hashed. Never store factor-secrets or recovery-codes in plaintext anywhere.
- **OTP delivery timing**: SMS/email OTPs have delivery latency. The challenge `expires_at` (default 5 min) must account for the worst case. Set 10 min if SMS provider is slow.
- **Step-up token reuse window**: 0 by default is safest. The `step_up_remember_minutes` config exists for batch ops but should be capped at 15 min in code — don't let admins set it to 24h.
- **Dormancy false positives**: the active_client_criteria_json defaults must work for real-world client behavior. Test against synthetic clients with varied patterns before going live.
- **GDPR erasure complexity**: regulatory holds vary by jurisdiction. KYC records: 5-7 years in EU/UK, indefinitely in some others. Transaction records: 5+ years universally. Document this clearly in the `retention_categories` seed and per-jurisdiction overrides via §4 metadata.
- **Tipping-off restriction must be invisible to the client**. Marketing suppression, agent-contact warnings, suppressed notifications — but the portal UX must look identical. A client who notices "I'm under investigation" is tipped off, defeating the purpose.
- **Compliance event leakage**: easy bug — analytics events from compliance flow get exported to Mixpanel/Segment. The "never-export" tag must be honored at the export layer (M13). Even before then, log the tag and audit periodically.
- **STR submission isn't automated in M5**: admin generates PDF and submits manually (email / regulator portal upload / etc.). Automation per-regulator is M10+. Document the manual workflow.
- **Risk scoring stub means risk-based withdrawal approval rules don't work yet**. Admins can write rules like "require review if `client.compliance_risk_score > 70`" but in M5 the score is always 50. Document this clearly; M10 fixes.
