# Milestone 11 — Workflow Engine

The form-based workflow engine per §29 Option B. Admin-designed multi-step processes that operate on subjects with state transitions, conditional branching, parallel branches, and broad step-type coverage. Coexists with prior milestones' specialized engines (commission cascade, bonus wagering, marketing sequences, dormancy detection); does not replace them.

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7 launched. M10 ideally complete (workflows often involve compliance steps). Operations team has identified repeatable manual flows worth automating.
- **Enables**: M12 (workflow-driven feature flag changes, release management); cross-domain automation that wasn't possible with single-purpose engines
- **Epics**: 3

## Spec references

- §29 Workflow Engine (Option B — form-based, multi-step with state, native build, coexists)
- §22 Sensitive Operations (`workflow_activate`, `workflow_edit_while_running`, `workflow_version_strategy_change`, `workflow_execution_manual_intervention`, `workflow_allowed_internal_actions_change`)

## Epics

### Epic 11.1 — Workflow engine core

**Purpose**: The runtime — workflow definitions, executions, state machine, step execution, branching, parallelism, error handling with retry/backoff.

**Scope**:
- In: workflow definitions table with versioning, executions table with state, step types core set, branching logic via Rule Engine conditions, parallel branches, sync vs async step execution, retry with backoff, dead-letter handling, manual intervention slots, audit logging, concurrent-instance-per-(workflow, subject) prevention.
- Out: visual designer (11.2); specific integration steps beyond the core set (11.3); cross-workflow orchestration (M14+).

**Deliverables**:
- Migrations:
  - `workflows`: brand_id, code, name, description, version, status enum (draft/active/archived), definition_json (full step tree + transitions + conditions), entry_trigger_type enum (event_subscription / manual / scheduled / api), entry_trigger_config_json, subject_type, version_strategy enum (in_flight_continue_on_prior_version / migrate_to_new_version), is_active, activated_at, activated_by_user_id
  - `workflow_executions`: workflow_id, workflow_version_at_start, subject (polymorphic), status enum (pending/in_progress/waiting_for_input/completed/failed/cancelled), started_at, completed_at, started_by_trigger_type, execution_context_json (variables across steps), error_summary_text
  - `workflow_step_executions`: execution_id, step_code (from definition), step_type, status enum (queued/in_progress/completed/failed/skipped/awaiting_input), started_at, completed_at, attempt_count, error_log_json, output_json
  - `workflow_manual_interventions`: step_execution_id, intervention_type, assigned_to_user_id, assigned_at, completed_at, completion_data_json, completed_by_user_id
- `WorkflowEngine` core service:
  - `startExecution(Workflow, Subject, $triggerContext): WorkflowExecution`
  - Concurrent-instance check: rejects if active execution exists for (workflow_id, subject_type, subject_id) per §29
  - Step orchestrator: walks the definition tree, evaluates conditions, queues step executions
  - Branching: per-step `transitions_json` (next_step → condition); first matching condition wins; supports parallel `transitions_json` style for fan-out
  - Parallel branches: fan-out tracked; join step waits for all branches to complete
  - Retry with backoff per step-type-configurable policy (default: 3 retries with exponential backoff)
  - Dead-letter queue: after max retries, step marked failed; execution marked failed unless retry-policy says continue
- Step types — core set (more in 11.3):
  - `evaluate_condition` (Rule Engine; routes via transitions)
  - `update_subject_field` (with allowlist of editable fields)
  - `dispatch_event` (emit a domain event for other subscribers)
  - `wait_for_event` (pause until specific event fires; with timeout transition)
  - `wait_for_duration` (sleep N seconds/minutes/hours/days)
  - `manual_intervention` (create approval/decision request; assign to user/role; pause until completed)
  - `set_execution_variable` (read/write workflow-execution-scoped variables)
- Audit logging via `spatie/laravel-activitylog` per execution + per step
- Filament: Workflows list + draft editor (JSON-based in 11.1; visual in 11.2); Executions list + drilldown with step-by-step timeline + step output; Active interventions queue
- Manual intervention UI in Filament: per intervention type (approval / data input / decision), forms surface for the assignee
- API:
  - `GET/POST/PUT /api/admin/v1/workflows`
  - `POST /api/admin/v1/workflows/{id}/activate` (step-up: `workflow_activate`)
  - `GET /api/admin/v1/workflow-executions`
  - `POST /api/admin/v1/workflow-executions/{id}/cancel` (step-up: `workflow_execution_manual_intervention`)
  - `POST /api/admin/v1/workflow-step-executions/{id}/complete-intervention`

**Dependencies**: M1 (Rule Engine for branching conditions); M5 (sensitive ops for activate/edit/cancel).

**Decision points**: Default retry policy; max execution duration (failsafe); default version strategy.

**Acceptance criteria**: Simple linear workflow runs to completion; conditional branch routes correctly; parallel branch with join works; manual intervention pauses then resumes; retry on transient failure succeeds; cancellation works.

---

### Epic 11.2 — Visual designer + version management

**Purpose**: Admin-facing visual workflow designer. Version management with draft → publish → migrate flows. Per-execution debugger.

**Scope**:
- In: Visual designer (drag-and-drop nodes with connectors); per-step configuration panels; version draft/publish/archive; in-flight execution migration strategies; per-execution debugger view; rollback to prior version with step-up.
- Out: Workflow templates marketplace (M14+); cross-brand workflow sharing (out of scope).

**Deliverables**:
- Vue or React-based visual designer mounted in Filament (could use `vue-flow` or similar)
- Designer features:
  - Drag step types from palette; drop on canvas; connect transitions
  - Per-step config panel (right sidebar) with type-specific fields
  - Validation: orphan steps, unreachable steps, infinite loops detected
  - Save as draft (incremental); publish action gated by step-up (`workflow_activate`)
  - Visual diff between versions
- Version management:
  - Draft + published versions per workflow
  - `version_strategy` options:
    - `in_flight_continue_on_prior_version` — running executions stay on old version (recommended for most cases)
    - `migrate_to_new_version` — running executions attempt migration; admin reviews mismatches per step (`workflow_version_strategy_change` step-up)
  - Archive prior version after grace period (no in-flight executions); audit log preserved
- Per-execution debugger view:
  - Timeline with each step's status, duration, attempt count, error log
  - Step output inspection (with PII scrubbing for sensitive fields)
  - Manual re-run step (with step-up if appropriate)
- Compatibility check between workflow versions for migration safety

**Dependencies**: 11.1.

**Decision points**: Designer library choice (vue-flow / reactflow / custom); step palette extensibility approach; debugger PII scrubbing rules.

**Acceptance criteria**: Designer renders existing workflow definitions; admin can edit + save draft + publish; in-flight migration handles compatible and incompatible cases; debugger shows accurate timeline + step outputs.

---

### Epic 11.3 — Extended step types + integrations

**Purpose**: Broaden workflow capability with the integration step types — sending notifications, calling APIs, executing internal actions across domains.

**Scope**:
- In: `send_notification` step type (uses M6 dispatch), `call_internal_action` step type (whitelisted internal actions per `workflow_allowed_internal_actions_change` step-up), `call_external_api` step type (HTTP request to external endpoint with response capture), `create_activity` step type (writes an Activity per M1.3), `send_event_to_analytics` step type, `request_approval_from_role` step type (extension of manual intervention), `wait_for_form_submission` step type (uses M2.1 forms).
- Out: `execute_arbitrary_php` (intentionally never — security risk); `send_database_query` (intentionally never — risk).

**Deliverables**:
- Step type implementations:
  - `send_notification(template_code, subject_resolution, override_locale)` — calls M6 `DispatchNotificationAction`
  - `call_internal_action(action_class, parameters_json)` — whitelisted via `workflow_allowed_internal_actions` setting per brand; `workflow_allowed_internal_actions_change` step-up to modify list; each whitelisted action declares its signature for parameter validation
  - `call_external_api(url, method, headers, body, response_capture_paths)` — outbound HTTP via `BrandAwareHttpClient` (rate-limited, signed if applicable, monitored)
  - `create_activity(type, body, due_at)` — uses M1.3 `LogActivityAction`
  - `send_event_to_analytics(event_code, properties)` — uses M7.1 `RecordAnalyticsEvent`
  - `request_approval_from_role(role_code, expiry_hours)` — creates manual_intervention assigned to any user with the role; expiry transitions to timeout branch
  - `wait_for_form_submission(form_code, expiry_days)` — pauses until subject submits the form via portal; expiry transitions
- Brand-level setting: `workflow_allowed_internal_actions_json` (whitelist of actions invokable by workflows) — managed through Filament with step-up
- Security: every step that touches external systems is rate-limited, logged, monitored
- Filament: extended step palette in 11.2 designer with these step types
- Initial seeded workflow templates per brand (admin uses as starting points):
  - "New high-deposit client" — send notification to compliance + create review activity + wait for KYC verification confirmation
  - "Withdrawal pending review > 24h" — escalate notification to manager
  - "Partner application standard review" — auto-check criteria + manual review if needed + send outcome notification
  - "Inactive client reactivation outreach" — wait for inactivity threshold + send re-engagement email sequence + flag if no response
- These seeded workflows are themselves real workflows runnable on each brand; admin can clone and customize

**Dependencies**: 11.1, 11.2; M2.1 (forms); M6 (notifications); M7.1 (analytics).

**Decision points**: Initial whitelisted internal actions; external API rate-limit defaults; seeded workflow template selection.

**Acceptance criteria**: Workflow with mixed step types runs end-to-end; whitelisted internal action invokes correctly; external API call captures response into execution variables; seeded templates clonable and operate.

## Gate criteria — end of M11

- [ ] Workflows designable, publishable, executable
- [ ] All core step types operational
- [ ] All extended step types operational
- [ ] Concurrent-instance prevention enforces correctly
- [ ] Version strategy handles in-flight executions per chosen approach
- [ ] Step-ups engage on all 5 workflow sensitive ops
- [ ] No regressions in specialized engines (commission cascade, bonus wagering, marketing sequences)
- [ ] All M11 API endpoints documented
- [ ] Operations team has automated at least 3 previously-manual flows using workflows

## Risks & considerations

- **Workflow engine becomes too tempting**: admins might try to automate everything via workflow, including things that belong in code. Document clear guidance: workflows are for repeatable cross-domain processes, not core business logic.
- **Manual intervention assignment**: who's responsible if assignee is on vacation? Add fallback assignment rules (e.g., reassign after 24h to anyone in the role).
- **Cross-version data shape**: if a workflow version 1 stored variable `client_status` and v2 renamed it to `status`, migration must handle. Compatibility checks per 11.2 cover this.
- **Long-running executions hit edge cases**: an execution waiting 30 days for a form submission might encounter workflow definition changes, subject state changes, brand setting changes. Version pinning + immutable snapshot of definition at execution start mitigates.
- **External API step type is a liability vector**: rate-limit + circuit-break aggressively. Don't let a workflow accidentally DDoS an upstream.
- **Performance at scale**: a brand with 10k clients triggering daily workflows = 10k executions/day. Step queue depth matters. Worker pool sizing must scale.
