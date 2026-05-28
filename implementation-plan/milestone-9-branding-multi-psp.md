# Milestone 9 — Branding + Multi-PSP + Verification Levels

Polish features that multiplier value once the engine is running. Multi-brand visual identity (full theming + custom CSS). Additional PSPs to reduce deposit failures and serve more regions. Refined verification level configurations.

## Position in plan

- **Phase**: Post-MVP
- **Prerequisites**: M7 launched; M8 ideally running so engagement metrics inform branding ROI
- **Enables**: Operating multiple brands in parallel; opening additional jurisdictions; reducing deposit-failure abandonment
- **Epics**: 3

## Spec references

- §4 Multi-Tenancy + Brands + Theming
- §13 PSP — additional adapters
- §12 Verification Levels — refinement

## Epics

### Epic 9.1 — Brand themes + logos + custom CSS

**Purpose**: Full per-brand visual identity. Theme tokens, logo variants, custom CSS with safe parsing + scoping. Theme publishing workflow.

**Scope**:
- In: `brand_themes` table with versioning, theme tokens (colors, typography, spacing, radius, etc.), `brand_logos` with variants (primary / dark-mode / favicon / email-header / pdf-header), per-channel logo selection, custom CSS via `sabberworm/php-css-parser` (whitelist + scope-rewrite + size cap), theme preview, theme publishing with step-up.
- Out: per-tenant component overrides beyond CSS (not needed); white-labeled customer mobile apps (separate effort).

**Deliverables**:
- Migrations: `brand_themes` (version, tokens_json, custom_css_raw, custom_css_compiled, published_at, published_by), `brand_logos` (variant, media_library_uuid, dimensions, format)
- Filament: Theme editor with token-level controls + live preview iframe; Logo manager with per-variant upload + preview; Custom CSS editor with Monaco + lint on save (sabberworm parser); diff view across versions; publish action (step-up: `brand_theme_publish_custom_css`); revert to prior version action (step-up: `brand_theme_revert_to_prior_version`)
- CSS safety pipeline: parse → strip dangerous selectors (`*`, `body`, `html` overrides) → strip URL() outside whitelisted media-library domains → strip `@import` → strip JS-execution properties → scope all selectors under `.brand-{slug}` wrapper → size cap (50KB compiled)
- Frontend integration: portal + partner panel layouts read brand theme tokens via CSS variables; brand stylesheet served as separate file with cache headers
- Email templates honor brand colors via MJML token substitution (M6 templates updated)
- PDFs (closure receipts, STR drafts, etc.) honor brand logo via PDF generation pipeline
- Theme versioning: every save creates a draft; publish promotes to active; rollback restores prior

**Dependencies**: M5 (step-up); M6 (templates honor branding); M2 (PDF docs honor branding).

**Decision points**: Default theme token palette; logo variant requirements; custom CSS size cap; preview iframe sandbox approach.

**Acceptance criteria**: Admin edits theme; preview reflects; publishes; portal + emails render new theme; malicious CSS rejected; rollback works.

---

### Epic 9.2 — Additional PSPs + bank methods

**Purpose**: Reduce deposit failures. Add 3-5 additional PSPs covering different regions and methods (cards, ACH, SEPA, regional wallets, crypto).

**Scope**:
- In: 3-5 PSP adapters per chosen providers (suggested: Adyen for global cards/ACH/SEPA breadth; one regional wallet PSP per major region; one crypto on/off-ramp); per-PSP capability declaration; PSP router refinement; routing simulator in admin.
- Out: in-house card processing (out of scope); crypto custody (use external providers).

**Deliverables**:
- Implementations of chosen PSP adapters (each: API integration, webhook handling, capability declaration, sandbox + production credentials)
- PSP router enhancements: cost-aware routing (per-PSP fee schedule consideration), success-rate-aware (recent success-rate per PSP per region weighs choice), fallback chain (primary fails → try secondary)
- Filament: PSP Routing Simulator — admin inputs (country, amount, currency) → shows routing decision tree + reasoning
- Per-PSP health metrics (extends M0.4 + M7 monitoring): success rate, average completion time, chargeback rate
- Crypto-specific concerns: address derivation per client, transaction monitoring integration (compliance flag for high-risk addresses), confirmation thresholds
- Bank-method specifics: SEPA reference fields, ACH return codes, wire-transfer instructions (manual reconciliation flow for some)

**Dependencies**: M3.2 (PSP abstraction); M5 (compliance integration for crypto).

**Decision points**: Specific PSP choices per region; cost-vs-success-rate routing weights; manual-reconciliation flow for wire transfers (if needed).

**Acceptance criteria**: Each PSP handles a real sandbox transaction; routing chooses correctly across (country, amount, currency) combos; fallback works; crypto address derived correctly.

---

### Epic 9.3 — Verification levels refinement

**Purpose**: Refine the M2.3 verification level model based on real usage. Add intermediate levels, conditional requirements, expiry handling, re-verification triggers.

**Scope**:
- In: Multi-level verification (unverified / basic / standard / full / enhanced), per-level document + form requirements, per-level transaction limits, document expiry → automatic verification-level downgrade, re-verification triggers (significant address change / dormancy reactivation / large transaction patterns), per-jurisdiction level configurations.
- Out: behavioral-based re-verification (M10 compliance scoring covers); biometric re-verification (out of scope).

**Deliverables**:
- Extended `verification_levels` model with per-level limits (max_deposit_amount, max_withdrawal_amount, max_open_trade_volume) + per-jurisdiction override
- Document expiry watcher: on document expiry → if expired doc was required for current level → auto-downgrade with notification to client (M6 templates) + 30-day grace period
- Re-verification triggers (Rule Engine + scheduled job):
  - Address change → require POA re-upload (configurable per brand)
  - Long dormancy → require KYC re-validation on reactivation (configurable)
  - Transaction pattern shifts (M10 advanced compliance triggers this)
- Filament: per-jurisdiction verification level matrix editor; client verification history viewer
- Portal: clearer level-status display; "what you need to do to upgrade to X" guidance
- Analytics: `lifecycle.verification_level_changed` (already in M2.3); add `lifecycle.verification_level_downgraded` event
- Rule Engine: `client.verification_level_expires_at`, `client.requires_reverification(reason)`

**Dependencies**: M2.3 (verification levels), M5 (Rule Engine + processing_restricted), M6 (notifications).

**Decision points**: Per-jurisdiction level requirements; re-verification trigger thresholds; downgrade grace period defaults.

**Acceptance criteria**: Expired document downgrades level; client notified; transaction limits enforce per current level; re-verification triggers fire correctly.

## Gate criteria — end of M9

- [ ] Multiple brands with distinct visual identities operating
- [ ] Theme publish/rollback works; custom CSS sanitization verified
- [ ] Additional PSPs in production; routing decisions improve deposit success rate
- [ ] Verification level expiry + re-verification working
- [ ] No regressions in MVP feature operation
- [ ] All M9 API endpoints documented

## Risks & considerations

- **Custom CSS is the biggest single security risk in M9**. The sabberworm parser whitelist must be exhaustive. Pen-test before allowing in production.
- **PSP integration drift**: each PSP adapter is a maintenance burden. Wrap aggressively in capabilities + tests so regressions surface fast.
- **Verification downgrade UX**: client annoyance vs compliance correctness. The grace period and clear communication matter.
- **Brand asset storage**: per-brand object storage prefix to avoid cross-brand leakage; sign URLs with brand-scoped policies.
