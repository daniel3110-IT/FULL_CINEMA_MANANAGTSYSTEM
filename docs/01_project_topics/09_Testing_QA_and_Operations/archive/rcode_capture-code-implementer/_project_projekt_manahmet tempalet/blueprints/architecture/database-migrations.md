<!-- tier: opt,T2,T3,T4 | deps: security/secrets-and-crypto.md | load-when: any schema change | acceptance: forward+revert applied on clean DB; schema_migrations updated -->

# Blueprint — Database Migrations

> **Problem it solves:** a single giant schema file with guarded `ALTER`s becomes
> unreadable and drift-prone. **Rule:** numbered, forward-only migrations recorded in
> a `schema_migrations` table, each reversible.

## 1. Structure

```
database/migrations/
  0001_init.sql
  0002_add_orders.sql
  0003_add_orders_index.sql
```
- Numbered, zero-padded, one concern per file.
- English snake_case identifiers (one language from line one).
- App DB user is **DML only**; schema changes run as a privileged migration user.

## 2. The `schema_migrations` table

```sql
CREATE TABLE schema_migrations (
  version   VARCHAR(64) PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```
A migration runs only if its `version` is absent; on success it is recorded. Re-running
the migrator applies **zero** new migrations.

## 3. Migration rules

| Rule | Why |
|---|---|
| Forward-only numbering, never edit an applied file | history is immutable |
| Each migration is **idempotent-guarded** where the engine allows | safe re-run on fresh DB |
| Each migration has a documented **down/rollback** | reversibility |
| Destructive changes are separate, last, and flagged | prevent accidental data loss |
| Expand → migrate → contract for renames | zero-downtime compatibility |

## 4. Expand → migrate → contract (safe renames)

1. **Expand:** add the new column/table (non-breaking).
2. **Migrate:** dual-write / backfill data.
3. **Contract:** switch reads to new, stop writes to old, then drop old in a later migration.

## 5. Migrator skeleton

```text
for each file in sorted(migrations):
    if version in applied: continue
    BEGIN
      run(file)
      insert schema_migrations(version)
    COMMIT      // or ROLLBACK on error
```

## 6. Seeds vs migrations
- **Migrations** change structure (schema).
- **Seeds** insert demo/test data with **documented ID bands** and are idempotent
  (`INSERT … ON DUPLICATE KEY UPDATE` / `INSERT IGNORE`). Never mix them.

## 7. Acceptance
- [ ] Migrator on a clean DB applies all migrations; `schema_migrations` records them.
- [ ] Re-running applies zero new migrations (idempotent).
- [ ] Every migration has a documented rollback.
- [ ] App user is DML-only; privileged user runs migrations.
- [ ] Seeds are separate, idempotent, ID-banded.
