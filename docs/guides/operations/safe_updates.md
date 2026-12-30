# Safe Production Updates — Data-Preserving Releases & Rollback

> **Audience:** human DevOps engineer / administrator.
> **Rule (AGENTS.md §2e):** AI-free. A human operator executes every step.
> **Goal:** deploy a new application version and schema changes to a live
> cinema without losing bookings, customer accounts, financial/POS
> transactions, or configured movies/snacks.
> **Related:** [`production_runbook.md`](production_runbook.md) ·
> [`backup_recovery.md`](backup_recovery.md) ·
> migration rules template: `00_AI_PROJECT_TEMPLATES/blueprints/architecture/database-migrations.md`.

---

## 1. Why updates are safe

- `app/sql/cinehausdb.sql` is **idempotent and additive**:
  `CREATE TABLE IF NOT EXISTS`, guarded `ALTER` via `information_schema`,
  `INSERT IGNORE` with fixed ID bands. Re-importing on a live database adds
  the new schema without dropping existing rows.
- The schema never uses `DROP`/`TRUNCATE`/`DELETE FROM` on live data in
  migration blocks (verified by static SQL-guard tests).
- Application user `cinehaus_app` is DML-only → schema changes require root.

---

## 2. Pre-deployment checklist (mandatory)

| # | Step | Command / evidence |
|---|---|---|
| 1 | **Backup** with SHA-256 checksums (off-host copy) | `bash dev_and_test/tools_dev/backup_cinehaus.sh` → `SHA256SUMS` verified |
| 2 | Record current app version/tag | release notes + `git rev-parse` on the operator host |
| 3 | Read the release notes / migration summary | confirm new guarded ALTERs are additive |
| 4 | Announce a maintenance window | cinema staff informed |
| 5 | Verify disk space for dump + backups | `df -h` |
| 6 | Rollback reference ready | previous version dir + backup path recorded |

**Never** deploy without a fresh verified backup. A missing checksum file
fails closed.

---

## 3. Forward migration workflow

```bash
# 1) verify handover package (fail-closed)
sha256sum -c checksums.sha256 || { echo "STOP"; exit 1; }

# 2) put the app into maintenance (block writes at the reverse proxy if possible)

# 3) apply the idempotent schema (root, additive only)
sudo mariadb -u root < app/sql/cinehausdb.sql

# 4) deploy the new application files (rsync --delete into a NEW release dir,
#    then switch the symlink — keep the previous release dir for rollback)
rsync -a --delete release-new/app/ /srv/cinehaus/app/
#    (operator-specific deployment path)

# 5) clear caches if any (none built-in: PHP opcache is fine; static assets
#    use ?v=filemtime cache busting)

# 6) post-deploy smoke (see §4)
```

- Do **not** run `php dev_and_test/tes_seed/seed_all.php` in production.
- Do **not** edit `test_credentials.md` or import dev seeds.
- Optional maintenance CLI: `php dev_and_test/tes_seed/webhook_cron.php` stays on cron
  (every 5 min), unchanged by releases.

---

## 4. Post-deploy smoke verification (operator)

- [ ] `https://<domain>/index.php?seite=home` → HTTP 200
- [ ] admin login works; `?seite=admin_panel` opens
- [ ] existing bookings/accounts visible (`admin_reservations`, `admin_users`)
- [ ] POS opens; existing showtimes + snacks present (`?seite=admin_pos`)
- [ ] new schema objects present (`SHOW TABLES` / `SHOW COLUMNS` spot check)
- [ ] a test sale + receipt PDF preview works (`admin_receipts`)
- [ ] security headers still active (`curl -I`)
- [ ] error log shows no new fatals

Tick the release checklist and archive the signed copy with the backup path.

---

## 5. Data-preservation rules

| Rule | Why |
|---|---|
| Never drop tables/columns in a migration block | live bookings/accounts live there |
| New columns are additive + guarded (`IF NOT EXISTS` / information_schema) | idempotent re-import |
| Backfill updates are scoped (`WHERE … IS NULL`) | never overwrite operator data |
| Fixed ID bands for `INSERT IGNORE` | re-import cannot duplicate rows |
| Keep `Konfiguration` keys stable | operator-configured values must survive |
| Backups before, evidence after | audit trail |

---

## 6. Rollback plan

**Scenario A — application-only regression (schema compatible):**
1. switch the release symlink back to the previous release directory;
2. re-run the §4 smoke checklist;
3. confirm the previous backup is intact.

**Scenario B — schema/data problem:**
1. stop application writes (maintenance mode);
2. restore from the pre-deployment backup:
   `bash dev_and_test/tools_dev/restore_cinehaus.sh <backup-dir>` —
   checksum fail-closed, dry-run by default, `--yes` mandatory;
3. compare restored row counts against `backup_metadata.json`;
4. switch the symlink to the previous release;
5. re-run the §4 smoke checklist and document the incident.

> `restore_cinehaus.sh` verifies `SHA256SUMS`, imports `db_full.sql`, and
> compares restored row counts with the metadata. Without `--yes` it is a dry run.

---

## 7. Change-management record

For every production release keep one file:

```
release-<date>.md  →  commit/tag · checksum verification result ·
backup path + SHA · checklist signed by · smoke result · rollback decision
```

---

*Rev. 65 (2026-12-21) — new production update runbook.*
