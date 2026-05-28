# Migration conventions

The CRM runs against MySQL 8+ in production. MySQL's online-DDL behaviour
depends on the operation; some ALTER TABLEs force `ALGORITHM=COPY`, locking
writes for the duration of the rebuild. We treat those as production-risky.

## `@migration-safety` annotation

Every migration that uses `dropColumn`, `renameColumn`, or `Schema::table()`
column type changes must declare its safety profile in a docblock at the top of
the file:

```php
/**
 * @migration-safety: gh-ost
 *   Reason: drops `legacy_status` from `clients` (200M rows). Runs through
 *   gh-ost online schema migration tool.
 */
```

Allowed values:

- `gh-ost` — large/risky ALTER TABLE; deploy pipeline routes through `gh-ost`.
- `confirmed-during-maintenance-window` — small/medium operation, scheduled
  during off-peak; PR description must reference the maintenance window.

Annotation is **only required** for risky operations. Pure column-add (which is
INSTANT in MySQL 8) and new-table migrations do not need the annotation.

## Migration linter

Enforced by [tests/Feature/Schema/MigrationSafetyTest.php](../../tests/Feature/Schema/MigrationSafetyTest.php).
The test scans every file under `database/migrations/` and fails when a risky
operation appears without an `@migration-safety` annotation.

A fixture migration at
[tests/Fixtures/migrations/2099_bad_drop_column.php](../../tests/Fixtures/migrations/2099_bad_drop_column.php)
intentionally lacks the annotation; the linter asserts it catches the fixture
so we know the rule is active.

## Best practices

- Always specify `ALGORITHM=INPLACE, LOCK=NONE` explicitly when raw SQL is
  needed for an ALTER.
- Prefer **add-new-column → backfill → switch → drop-old-column** pattern for
  any non-trivial schema change; ship across multiple deploys.
- Run new migrations against a production-sized dataset in staging before
  shipping. The `@migration-safety: confirmed-during-maintenance-window`
  annotation implies you have done this.
- Treat foreign-key changes as risky; they often force COPY.
