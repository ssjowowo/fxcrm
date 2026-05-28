# Milestone 2 — Onboarding + Documents + KYC

The verification path. Required before money moves in M3.

## Position in plan

- **Phase**: MVP
- **Prerequisites**: M1 complete (Rule Engine consumed by Onboarding; Custom Fields consumed by Forms)
- **Enables**: M3 (deposit/withdraw requires verification level gating); M5 (compliance floor consumes KYC-bundled screening output)
- **Epics**: 3

## Spec references

- §9 Client Onboarding (configurable)
- §10 Forms & Submissions
- §11 Rule Engine (consumed)
- §12 Documents, KYC & Client Verification
- §24 Compliance & Risk Monitoring — only the screening-extraction contract on KYC adapters (`BundlesScreeningResults`); full compliance floor lands in M5

## Epics

### Epic 2.1 — Forms + Submissions + approval workflow

**Purpose**: Admin-defined questionnaires that gate access to subsequent flows. Used by onboarding, KYC information collection, compliance attestations, post-deposit surveys.

**Scope**:
- In: Form definitions per brand, field types covering basic data capture, submission state machine, approval workflow, portal rendering, gating consumers.
- Out: visual form designer (text-based config in this epic; visual designer is a future enhancement); conditional logic between fields (deferred); branching forms (deferred — handled by Onboarding flows in 2.2).

**Deliverables**:
- Migrations:
  - `forms` per brand with `code`, `name` (translatable), `description`, `version`, `status` (draft/published/archived), `field_definitions_json`, `submission_workflow_json` (states + transitions)
  - `form_submissions` polymorphic to subject (lead/client/partner), `form_id`, `version_at_submission` (snapshot), `status` enum, `data_json`, `submitted_at`, `reviewed_by_user_id`, `reviewed_at`, `review_notes`, `decision` enum (approved/rejected/needs_revision)
- Field types: text, textarea, number, email, phone, date, datetime, select, multiselect, boolean, file (via Media Library), **address** (using the field type from M1.1)
- Per-field validation rules (required, regex, min/max, custom expression evaluated via Rule Engine)
- Submission state machine via `spatie/laravel-model-states`
- Filament: Forms admin resource — list/create/edit; field-by-field configuration
- Filament: Submissions queue with filters (pending review, by form, by submitter)
- Portal: form rendering page with field-type-appropriate inputs; multi-step support (per `submission_workflow_json`); save-draft + resume
- Portal: My Forms page listing submitted + in-progress forms
- `client.submitted_form(code)` and `client.form_status(code)` Rule Engine attributes
- API endpoints:
  - `GET /api/admin/v1/forms`
  - `POST /api/admin/v1/forms` (create)
  - `PUT /api/admin/v1/forms/{id}`
  - `GET /api/admin/v1/forms/{id}/submissions`
  - `POST /api/admin/v1/submissions/{id}/review` (approve/reject/needs-revision)
  - `GET /api/portal/v1/forms/{code}` (fetch form for portal rendering)
  - `POST /api/portal/v1/forms/{code}/submit`
  - `GET /api/portal/v1/me/submissions`
- Seeded forms: one default "Client Information" form per brand (basic personal details collection)
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=FormResource` + `FormSubmissionResource`. Custom permissions: `form.publish` (gated to brand_admin+), `form_submission.review` (review approve/reject/request-revision actions), `form_submission.review_high_stakes` (for compliance-tagged forms — KYC info, attestations). Update role seeder.

**UI/UX**:
- **Forms resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `name` (translated), `version`, `status` (badge: draft/published/archived), submission count (badge linked to filtered submissions), `created_at`, last_updated. Filter: status, has-recent-submissions. Search: `code`, `name`. Default sort: `name` asc. Per-row actions: edit (creates new version if currently published), preview (modal renders the form as portal would see it), publish (with confirmation; bumps version; emails admin), archive (with confirmation), duplicate (creates draft copy).
  - **Form** (full-width, 2-section + Repeater): Section "Definition": `code`, `name` (translatable per locale), `description` (translatable). Section "Fields": Repeater of `field_definitions_json` — each field row has: `field_code` (snake_case, live-uniq-validated within form), `type` (Select with 12+ types), `label` (translatable), `helper_text` (translatable), `is_required` toggle, `validation_rules_json` (type-aware reactive editor: regex/min/max/etc.), `position`. Section "Workflow": `submission_workflow_json` (state machine config — simple at MVP: just `draft → submitted → under_review → approved | rejected | needs_revision`).
  - **Empty state**: "No forms yet — create your first form to collect structured data from clients."
- **Form Submissions resource (admin, full-width)**:
  - **Table**: columns `form` (linked + version), submitter (avatar + name, linked to Client/Lead), `status` (colored badge), `submitted_at`, `reviewed_by` (avatar). Filters: form, status (default pending review), submitter type, date range, has-attachments. Search: by submitter name/email. Default sort: `submitted_at` desc. Per-row: review (opens detail page with form data + actions).
  - **Detail/Review page** (full-width): left two-thirds shows the submission's filled form (read-only render with the user's answers); right one-third sidebar shows submission metadata + review actions (Approve / Reject / Request Revision buttons each opening a confirmation modal with reason). Reviewer notes field. Show submission version + diff if revision request was prior.
  - **Empty state**: "No submissions to review."
- **Portal "My Forms" page** (in portal panel, full-width):
  - List of forms the Client has submitted or has in-progress, with status badges + last-update timestamps
  - "Continue" button on drafts → resumes form-rendering page
  - "View" on submitted → shows submitted data + review status
- **Portal form-rendering page** (per form code, full-width):
  - Multi-step support (if `submission_workflow_json` defines steps): progress bar + step navigation
  - Field types render via type-appropriate Filament form components (TextInput, Select, FileUpload via SpatieMediaLibraryFileUpload, DatePicker, etc.)
  - Save Draft button + Submit button; clear states for both
  - Validation on submit shows inline errors + summary at top
  - Success state: "Submission received — we'll review and notify you" with linked timeline placeholder

**Dependencies**: M1 (Custom Fields infra reused; Rule Engine consumed for validation; Address field type from 1.1).

**Provides**: Form rendering + approval consumed by 2.2 Onboarding and used elsewhere (compliance attestation forms, post-deposit surveys, etc.).

**Decision points**:
- **Initial seeded form set** — just "Client Information" or also a Risk Disclosure questionnaire? Recommend: ship "Client Information" + a placeholder "Risk Disclosure" form; brand admins customize
- **Approval workflow steps** — single-step (admin reviews; approves/rejects) for v1, multi-step in later iterations
- **File attachment storage** — Media Library (same as KYC docs)? Yes.

**Acceptance criteria**:
- Admin creates a form with 5 mixed-type fields (text, select, date, file, address); publishes it
- Portal client renders the form, fills it out (saving draft midway), submits
- Admin reviews the submission, can approve / reject / request revisions
- Rejected submission notifies the client (via M6 notifications, mocked email logs for now)
- `client.form_status('client_information') == 'approved'` Rule Engine attribute works
- API tests for happy path + validation rejection + cross-brand isolation

---

### Epic 2.2 — Onboarding flows

**Purpose**: Brand-configurable onboarding wizard that routes new portal users through forms + document uploads + verification. The first-login UX.

**Scope**:
- In: Onboarding flow definitions, multi-step routing with conditional logic, portal first-login routing, progress tracking, Rule Engine triggers for step eligibility.
- Out: visual flow designer (text/JSON config); cross-flow integration with workflows (M11 — workflow engine can trigger onboarding adjustments).

**Deliverables**:
- Migrations:
  - `onboarding_flows` per brand with `code`, `name`, `description`, `version`, `steps_json` (ordered list of step definitions referencing forms + document requirements), `entry_rules_json` (Rule Engine condition determining which flow a new client enters; if multiple match, priority decides), `priority`, `is_active`
  - `client_onboarding_progress` per client: `flow_id`, `flow_version_at_entry`, `current_step_index`, `completed_steps_json`, `status` enum (in_progress / completed / abandoned), `entered_at`, `completed_at`
- Step types: `form_submission` (references a form from 2.1), `document_upload` (placeholder for 2.3 — wires fully after 2.3 lands), `kyc_verification` (placeholder for 2.3), `consent_acceptance` (references a consent purpose from M5 — placeholder until M5)
- Portal: first-login routing — if `clients.has_completed_onboarding == false`, redirect to onboarding flow before any other portal page
- Portal: onboarding wizard with progress bar, step navigation, save-and-continue
- Admin: Filament resource for Onboarding Flows (CRUD with step list editor)
- Admin: Filament page showing onboarding progress dashboard (clients-in-progress, abandoned, completion rate)
- `OnboardingFlowResolver` service: given a client, returns the eligible flow per `entry_rules_json` priority
- `OnboardingProgressEvaluator`: given a client + flow, determines current step + whether the step is complete (consumes form submissions, document uploads, etc.)
- `client.has_completed_onboarding`, `client.in_onboarding_flow(code)`, `client.onboarding_step(code)` Rule Engine attributes
- API:
  - `GET /api/admin/v1/onboarding-flows`
  - `POST /api/admin/v1/onboarding-flows`
  - `GET /api/portal/v1/me/onboarding` (current onboarding state for portal-side rendering)
  - `POST /api/portal/v1/me/onboarding/advance` (mark current step complete + advance)
- **Policies (Shield-generated)**: `php artisan shield:generate --resource=OnboardingFlowResource` + `ClientOnboardingProgressResource`. Custom permissions: `onboarding_flow.publish`, `onboarding_progress.override` (admin can skip a step for a client; audit-logged). Update role seeder.

**UI/UX**:
- **Onboarding Flows resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `name`, `version`, `priority`, `is_active`, entry-rule summary (truncated), clients-in-flow count (badge). Filter: active/inactive, priority range. Search: `code`, `name`. Default sort: `priority` desc. Per-row: edit, duplicate, archive.
  - **Form** (full-width, 3-section): Section "Definition": `code`, `name`, `description`, `priority` (number with helper text "Higher priority flows evaluated first when multiple match"), `is_active`. Section "Entry rules": embedded **RuleBuilder** (M1.5) with Client context — defines which clients enter this flow. Section "Steps": ordered Repeater — each step row has `step_code`, `step_type` (Select: form_submission / document_upload / kyc_verification / consent_acceptance), `step_config_json` (reactive on step_type — `form_id` Select for form_submission, `required_document_purposes_json` for document_upload, etc.), `is_required` toggle, `entry_condition` (optional RuleBuilder — skip step if condition fails).
  - **Infolist** (view page): flow diagram visualization + entry-rule readout + step list with per-step expected duration + summary stats (count of clients who entered, completed, abandoned).
- **Onboarding Progress dashboard** (admin custom Filament Page, full-width):
  - Top row: 4 stat cards — clients in progress / completed today / abandoned this week / avg completion time
  - Table: columns Client (linked), flow (badge), current step, started_at (since), last_activity_at, days-in-flow. Filters: flow, status (in_progress / completed / abandoned), days-stuck-on-step (gt N). Default sort: started_at desc. Per-row: view detail, "Send reminder" (uses M6 notifications), "Override step" (admin can manually mark a step complete for a stuck client — audit-logged, `onboarding_progress.override`).
  - Empty state: "No active onboarding flows yet — define one in Onboarding Flows."
- **Portal onboarding wizard page** (custom Filament Page, portal panel, full-width):
  - Step progress bar at top showing all steps with current highlighted
  - Center column renders the current step's component (form / document upload prompt / KYC iframe / consent toggle)
  - "Save & continue" and "Back" buttons; "Save for later" exits to a "Onboarding in progress" landing
  - Skipped steps (via entry condition) show as grayed-out with "Not required for you" tooltip
  - Final step: confirmation screen with summary of what's been completed + "Continue to dashboard" CTA
  - Mobile: single-column; step indicator collapses to "Step X of Y" pill

**Dependencies**: 2.1 (forms are step types).

**Provides**: First-login UX gating; consumed by 2.3 to require document upload as a step type.

**Decision points**:
- **Default onboarding flow design** — what steps does a new client see? Recommend: Step 1 = Client Information form (from 2.1), Step 2 = Document upload (placeholder until 2.3), Step 3 = KYC verification trigger (placeholder until 2.3). Brands customize as needed.
- **Abandoned flow handling** — admin alert after X days? Auto-archive? Recommend: 30-day auto-abandon with alert.
- **Backwards navigation** — can a client edit an already-completed step? Recommend: yes, until the flow as a whole is completed.

**Acceptance criteria**:
- New client logs into portal; redirected to onboarding flow
- Client completes Step 1 (form), advances to Step 2 (document placeholder)
- Admin sees onboarding-in-progress dashboard
- A rule like "client.in_onboarding_flow('default') == true" evaluates correctly
- API tests cover happy path + cross-brand isolation + abandoned flow detection

---

### Epic 2.3 — Documents + KYC

**Purpose**: Document upload, document type management, KYC provider integration with bundled screening, verification levels, gating. The biggest epic in M2.

**Scope**:
- In: Documents tables, document types, document requirements (rules-driven), upload (client + admin), review workflow with rejection reasons, expiry handling, version history, KYC provider abstraction, one reference KYC adapter with `BundlesScreeningResults`, webhooks, nightly reconciliation, verification levels with auto-promotion, gating attributes for Rule Engine, KYC address mismatch policy enforcement.
- Out: full Compliance & Risk Monitoring (M5 floor / M10 advanced); standalone screening providers (M10); CRM-internal sanctions screening (M14+); proof-of-address as separate document purpose flows fully (used in M5 advanced compliance).

**Deliverables**:
- Migrations:
  - `document_types` per brand: code, name (translatable), description (translatable), allowed_mime_types, max_size_bytes, requires_expiry, expiry_warning_days
  - `document_requirements` per brand: which document types are required for which subjects per which rules (Rule Engine condition + document_type_id + purpose)
  - `documents` polymorphic to subject (client/lead/partner): document_type_id, purpose enum (`identity_proof` / `proof_of_address` / `source_of_funds` / `bank_statement` / `corporate_doc` / `other`), media_library_uuid, status enum (uploaded/under_review/approved/rejected/expired/superseded), uploaded_at, reviewed_at, reviewed_by_user_id, rejection_reason, expiry_date, parent_document_id (for versioning — when re-uploaded, the prior becomes superseded)
  - `kyc_configurations` per brand (from §12): provider_code, credentials_encrypted_json, settings_json, eligibility_rules_json, auto_pull_documents, auto_apply_verdicts, **`kyc_address_mismatch_policy` enum** (flag_for_admin_review / auto_overwrite_with_kyc_address / prompt_client_to_confirm — default flag_for_admin_review)
  - `kyc_submissions` per client × kyc_configuration: external_request_id, status enum, raw_result_encrypted_json, finalized_at
  - `verification_levels` per brand: code, name, priority, required_documents_json, required_form_codes_json
  - `client_verification_levels` per client: current level (FK), levels_history_json
  - `screening_records` (created by KYC adapter via `BundlesScreeningResults` — see below): id, brand_id, subject_type, subject_id, screening_type (sanctions / pep / adverse_media), data_source (`kyc_bundled` for this epic; standalone/internal land in M10), provider_code, source_reference, status, result_summary_json, raw_result_encrypted_json, match_count, highest_match_confidence, screened_at, next_screening_due_at, triggered_by enum
  - `screening_matches` polymorphic to `screening_records`: match_type, listed_entity_name, listed_entity_aliases_json, listed_entity_source, match_confidence, match_details_json, status, reviewed_by_user_id, reviewed_at, review_notes, action_taken_code
  - `screening_configurations` per (brand × screening_type) — data_source enum (in this epic only `kyc_bundled` valid; PEP/sanctions/adverse_media all data_source = kyc_bundled), kyc_provider_code FK
- Models with appropriate traits + state machines via `spatie/laravel-model-states`
- `KycProvider` interface in `App\Domain\Kyc\`:
  - `getHostedFlowUrl(Client $client, array $context = []): string`
  - `handleWebhook(Request $request): WebhookResult`
  - `runAmlScreening(Client $client): AmlResult` (when `SupportsAmlScreening`)
  - `capabilities(): array`
- Optional `BundlesScreeningResults` interface:
  - `getSupportedBundledScreeningTypes(): array`
  - `extractSanctionsResults(KycSubmissionResult $r): ?ScreeningExtractionPayload`
  - `extractPepResults(KycSubmissionResult $r): ?ScreeningExtractionPayload`
  - `extractAdverseMediaResults(KycSubmissionResult $r): ?ScreeningExtractionPayload`
- Reference adapter: **either** `SumsubKycAdapter` **or** `OnfidoKycAdapter` (pick one per the decision point) implementing `KycProvider` + `BundlesScreeningResults`
- `HandleKycEvent` action: persists kyc_submissions + documents + invokes screening extraction → writes `screening_records` + `screening_matches` if the adapter bundles screening
- Webhook receiver at `/webhooks/kyc/{provider}` (under the route group from M0.6) with signature verification
- Nightly reconciliation job: pulls latest applicant statuses from the KYC provider to catch missed webhooks
- **Address mismatch policy enforcement**: when KYC returns an address, compare to client's stated; behavior per `kyc_address_mismatch_policy`:
  - `flag_for_admin_review` — keep stated, log `client.residential_address_kyc_mismatch` event, surface mismatch banner on client detail page
  - `auto_overwrite_with_kyc_address` — overwrite, set `verification_status = verified_by_kyc_provider`, send `lifecycle.address_updated_from_id_document` notification (template seeded in M6 — stub it here)
  - `prompt_client_to_confirm` — show both addresses on next portal login; client picks
- `VerificationLevelEvaluator`: given client + documents + form submissions, evaluates current verification level + auto-promotes
- Filament: Document Types, Document Requirements, Documents (admin review queue with side-by-side compare prev/new), KYC Configurations, Verification Levels
- Filament: Sanctions Match Review queue (one entry per pending `screening_matches` row)
- Portal: Documents page (upload + view status + re-upload on rejection)
- Portal: KYC Verification page (embed KYC provider's hosted SDK / iframe)
- Rule Engine attributes registered: `client.verification_level`, `client.has_document(type_code, status)`, `client.has_verified_proof_of_address`, `client.address_is_verified`, `client.address_verification_source`, `client.has_pending_screening_review`
- API endpoints (admin):
  - `GET/POST/PUT /api/admin/v1/document-types`
  - `GET/POST/PUT /api/admin/v1/document-requirements`
  - `GET /api/admin/v1/clients/{id}/documents`
  - `POST /api/admin/v1/documents/{id}/review` (approve/reject)
  - `GET/POST/PUT /api/admin/v1/kyc-configurations`
  - `GET /api/admin/v1/screening-matches?status=open` (compliance review queue)
  - `POST /api/admin/v1/screening-matches/{id}/review` (clear / confirm / inconclusive)
  - `GET/POST/PUT /api/admin/v1/verification-levels`
- API endpoints (portal):
  - `GET /api/portal/v1/me/documents`
  - `POST /api/portal/v1/me/documents` (upload)
  - `GET /api/portal/v1/me/kyc-flow-url` (returns hosted flow URL from provider)
  - `GET /api/portal/v1/me/verification-status`
- **Policies (Shield-generated)**: per resource — `DocumentTypeResource`, `DocumentRequirementResource`, `DocumentResource`, `KycConfigurationResource`, `KycSubmissionResource`, `VerificationLevelResource`, `ScreeningRecordResource`, `ScreeningMatchResource`, `ScreeningConfigurationResource`. Custom permissions: `document.review`, `document.force_delete` (deletes file from object storage; super-step-up), `kyc_config.edit_credentials` (`kyc_provider_credentials_change` step-up in M5), `verification_level.override` (admin manually sets level; audit), `screening_match.clear_high_confidence` (`screening_match_clear_high_confidence` step-up in M5), `screening_match.review`. Update role seeder — `compliance_officer` role added if not seeded earlier in this epic.

**UI/UX**:
- **Document Types resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `name` (translated), allowed_mime_types (badge list), `max_size_bytes` (human-readable), `requires_expiry`, `expiry_warning_days`. Search: `code`, `name`. Default sort: `name` asc. Per-row: edit, soft-delete (warns about documents using this type).
  - **Form**: standard CRUD + multi-select for MIME types + size in MB (auto-converted to bytes on save).
- **Document Requirements resource (admin, full-width)**: per (brand, subject_type, document_type, purpose) with embedded **RuleBuilder** for conditional requirements.
- **Documents resource (admin, full-width)**:
  - **Table**: columns subject (linked), `document_type` (badge), `purpose` (badge), `status` (colored badge: uploaded / under_review / approved / rejected / expired / superseded), uploaded_at (since), expiry_date (with overdue indicator), `reviewed_by` (avatar). Filters: status (default under_review), document_type, purpose, has-expiry-soon. Search: subject name/email. Default sort: `uploaded_at` desc. Per-row: review (opens review page).
  - **Review page** (full-width): left two-thirds shows document preview (PDF viewer / image viewer with zoom), right one-third sidebar with: subject info, document metadata, side-by-side compare with prior version if superseded, OCR-extracted fields if KYC provider extracted them, review actions (Approve / Reject with reason dropdown — predefined rejection reasons + custom). On reject: optional "Request re-upload" toggle that notifies client. Keyboard shortcuts: A = approve, R = reject, N = next document.
  - **Empty state**: "No documents pending review — clients upload via the portal."
- **KYC Configurations resource (admin, full-width)**:
  - **Table**: columns provider (badge), mode (sandbox/live badge), `is_active`, auto_pull_documents (icon), auto_apply_verdicts (icon), `kyc_address_mismatch_policy` (badge), `created_at`. Filter: provider, active. Per-row: edit (high step-up), test connection (calls provider's status endpoint).
  - **Form** (full-width, 3-section): Section "Provider": `provider_code` (Select), `mode` (radio), `display_name`. Section "Credentials" (encrypted at rest, masked on display): provider-specific fields per provider's `capabilities()`. Section "Behavior": `auto_pull_documents` toggle, `auto_apply_verdicts` toggle (with explainer banner about risk), `kyc_address_mismatch_policy` (Select: flag_for_admin_review / auto_overwrite_with_kyc_address / prompt_client_to_confirm; each option has a description block), `eligibility_rules_json` (RuleBuilder — which clients are routed to this KYC config).
- **KYC Submissions resource (admin, read-mostly, full-width)**: list view of submissions with status timeline; drilldown shows raw provider response (PII-scrubbed for non-compliance roles).
- **Verification Levels resource (admin, full-width)**:
  - **Table**: columns `code` (badge), `name`, `priority` (sort key), required_documents count, required_form_codes count. Default sort: `priority` asc. Per-row: edit.
  - **Form**: `code`, `name`, `priority`, `required_documents_json` (Repeater: document_type + purpose), `required_form_codes_json` (multi-select of published forms).
  - Page-header action: "Visualize verification matrix" — modal showing levels vertically, requirements horizontally.
- **Sanctions Match Review queue** (custom Filament Page, full-width):
  - Tabs: All Open / High-Confidence (>=85) / PEP / Adverse Media
  - **Table**: columns subject (linked), screening_type (badge), match_confidence (colored bar), listed_entity_name, data_source (badge: kyc_bundled / standalone / crm_internal — only kyc_bundled at M2.3), raised_at, sla_remaining. Filter: screening_type, confidence range. Default sort: confidence desc.
  - **Per-row**: opens match detail page (full-width) with subject info on left, matched entity details on right (aliases / DOB / nationality / source list / etc.); action buttons: Clear as false positive (low-confidence: one-click; high-confidence ≥85: requires `screening_match.clear_high_confidence` permission + step-up in M5), Confirm as true match (opens "Open compliance case" flow), Inconclusive (with notes — moves to long-term queue).
- **Portal Documents page** (full-width, in portal panel):
  - Section per document type required for current verification level
  - Per section: status badge (Not uploaded / Under review / Approved / Rejected — with reason), Upload button (or Re-upload if rejected/expired), file thumbnail if uploaded
  - "What you need" guidance copy at top: "To upgrade to {next level}, upload these documents"
  - Empty state: "All required documents uploaded — your verification is in review."
- **Portal KYC Verification page** (full-width):
  - Embedded KYC provider hosted flow (iframe) — Sumsub / Onfido SDK
  - Full-screen on mobile
  - Status banner above iframe: "In progress" / "Awaiting review" / "Verified" / "Action required"
  - On completion: redirect to portal dashboard with success notification

**Dependencies**: 2.1 (forms reused for KYC info collection); 2.2 (onboarding step types `document_upload` and `kyc_verification` wire to this epic).

**Provides**: Verification gating consumed by M3 (deposit/withdraw); screening output consumed by M5 (compliance floor) for sanctions match review workflow.

**Decision points**:
- **KYC provider for v1** — Sumsub vs Onfido. Both bundle sanctions+PEP screening. Sumsub: stronger global coverage, more configurable, common in EMEA forex. Onfido: cleaner API, common in fintech, slightly less forex-specific. **Recommend Sumsub for forex-broker context**.
- **`kyc_address_mismatch_policy` default** — `flag_for_admin_review` recommended for v1 (safest)
- **Initial document types seed** — `passport`, `national_id`, `drivers_license`, `proof_of_address_utility`, `proof_of_address_bank`, `selfie` (for liveness)
- **Initial verification levels seed** — `unverified` / `basic` (ID only) / `full` (ID + address). Brands customize the gating per their compliance posture.
- **Auto-apply provider verdicts** — `auto_apply_verdicts = true` by default? Recommend `false` initially (human review of every KYC) — admins flip to true once they trust the provider.

**Acceptance criteria**:
- Portal client uploads a passport scan + proof of address
- KYC provider's hosted SDK loads in portal iframe
- Webhook from KYC provider creates `kyc_submission` row + `documents` + `screening_records` (with embedded sanctions/PEP results)
- Sanctions match (if any) appears in admin Sanctions Match Review queue
- Admin reviews documents; on approval, `client.verification_level` auto-promotes to `basic` or `full`
- Address mismatch handled per the configured policy (test all three values)
- Rule Engine attribute `client.verification_level == 'full'` evaluates correctly
- Document expiry: re-upload triggers `superseded` status on the previous version
- API tests cover all flows; cross-brand isolation verified
- Performance: nightly reconciliation completes within 1 minute for 10k clients

---

## Cross-milestone decision points

- **KYC provider** (2.3) — defines `BundlesScreeningResults` adapter we build now; standalone screening providers added in M10
- **Address mismatch policy default** (2.3) — brand-tunable but the default is set here
- **Initial document types and verification levels** (2.3) — drives M3 gating and M5 compliance evaluation

## Gate criteria — end of M2

- [ ] Admin creates a custom form; portal client fills it out; admin reviews + approves
- [ ] New portal user is routed through onboarding; can't access main portal until completing it
- [ ] Client uploads documents through KYC provider's hosted flow
- [ ] KYC provider webhook updates `client.verification_level`
- [ ] Sanctions/PEP findings flow into `screening_records` + `screening_matches`
- [ ] Admin Sanctions Match Review queue functional
- [ ] Address mismatch handled per the configured policy
- [ ] All M2 API endpoints documented in OpenAPI
- [ ] Pest test suite green; coverage on forms, onboarding, documents, KYC flows
- [ ] Manual QA: complete a happy-path onboarding flow end-to-end in staging

## Risks & considerations

- **KYC provider integration complexity is real.** Sumsub and Onfido APIs are full-featured with many quirks (signed URLs, applicant state machines, webhook signature verification, applicant levels). Budget more time than first estimate. Expect 2–3 Claude Code sessions just for the KYC adapter alone, then 1–2 more for the screening extraction.
- **`BundlesScreeningResults` contract requires careful mapping.** Sumsub's PEP/sanctions results are deeply nested; Onfido's are flatter. Both must normalize into the same `ScreeningExtractionPayload` shape. Take time to get this right or M5's compliance floor breaks.
- **Document version history is subtly important.** Don't delete the old version when a new one's uploaded — supersede it. Compliance audits often ask "what did the client provide originally?"
- **KYC provider sandbox is your friend.** Don't test against live KYC providers in dev; both Sumsub and Onfido have sandbox modes with synthetic applicants.
- **Address-mismatch behavior should be tested for all three policies.** Each policy has subtle UX implications; bugs here can lead to compliance violations or user friction.
- **Onboarding flow versioning matters.** A client who started onboarding under flow v1 should complete on v1 even if the brand admin updates the flow to v2 mid-stream. `flow_version_at_entry` captures this.
- **Document expiry alerting** is not in M2 scope — landing in M6 notifications as part of `lifecycle.*` template seeding. But the `expiry_date` field is captured here so M6 has data to alert against.
