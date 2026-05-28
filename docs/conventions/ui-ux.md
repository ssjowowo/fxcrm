# UI/UX conventions

Standards every Filament panel, resource, page, and widget in this CRM
must follow. Source of truth: `implementation-plan/README.md` cross-cutting
conventions; this doc summarises the contract for implementers.

## Layout

- **Full-width**: every panel calls `->maxContentWidth(Width::Full)`. Resources
  do not override per-page.
- **Section/Grid layout**: forms default to 2 columns; nest with
  `Filament\Schemas\Components\Section` and `Grid` for spacing. See Filament v5
  layout docs at https://filamentphp.com/docs/5.x/schemas/layouts.
- **Mobile**: tables collapse to cards below 768px; forms use single column;
  modals go full-screen.

## States

- **Empty state**: every table sets
  `->emptyStateHeading()` + `->emptyStateDescription()` + optional
  `->emptyStateActions()`. No "No records found" defaults.
- **Loading state**: slow widgets use Filament's skeleton loaders; simple
  changes use optimistic UI.
- **Error state**: structured messages — *what happened* and *what to do*.
  Never expose stack traces in production.

## Colours & icons

| Intent  | Colour    | Heroicon prefix          |
| ------- | --------- | ------------------------ |
| success | `success` | `CheckCircle`, `Check`   |
| warning | `warning` | `ExclamationTriangle`    |
| danger  | `danger`  | `XCircle`, `Trash`       |
| info    | `info`    | `InformationCircle`      |
| inactive| `gray`    | `MinusCircle`            |

Use `Filament\Support\Icons\Heroicon` enum cases — never raw strings.

## Forms

- Validation: `live` on uniqueness/format checks; on-submit for the rest.
- Helper text: add `->helperText()` on non-obvious fields.
- Conditional fields: use `Get`/`Set` from
  `Filament\Schemas\Components\Utilities\*` with `->live()`.

## Tables

- Always: `searchable()` on text columns that benefit from it, `sortable()` on
  ordered columns, `defaultSort()` at the table level.
- Filters: provide sensible defaults (e.g., active-only).
- Actions: row edit/view/delete by default; bulk actions on multi-select;
  destructive actions require `->requiresConfirmation()`.

## Accessibility

- WCAG 2.1 AA target.
- Every interactive element has a label (form fields, action buttons, icons).
- Colour is never the only signal — pair with an icon or text.

## Step-up authentication

- Sensitive admin actions (force-delete brand, impersonate, withdraw approval)
  require step-up token. Wired in M5; M0 only documents the convention.
