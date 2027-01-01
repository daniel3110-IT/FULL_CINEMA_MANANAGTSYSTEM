# Wave 2 — Database Standardization & Migration Governance

> Features: F-147 (L, P1), F-146 (M, P2), F-161 (M, P2, perm `system.manage`)
> Depends on: Wave 1 (F-137 structure) · Blocks: F-161, later data features

## Slice order

```
S2-A  F-147  English schema conversion (app/sql/cinehausdb.sql -> 100% English)
S2-B  F-146  guarded migration runner with checksums + rollback notes
S2-C  F-161  GDPR export/deletion toolkit (perm: system.manage)
```

---

## F-147 — Legacy German schema decommission (complete English schema)

**Goal:** `app/sql/cinehausdb.sql` is fully English — table and column names —
with zero German schema drift left in queries/repositories.

### Phase 1 — Inventory (read-only analysis, first ACT step)

1. Extract every ``CREATE TABLE `name` `` and every backticked column from
   `app/sql/cinehausdb.sql` (`grep -n` patterns; count them).
2. Build a German→English rename map (one row per identifier) and persist it
   in `docs/project/features/phase_ii_master_plan/F-147_rename_map.md`.
   Legacy candidates to verify: identifiers containing German morphemes
   (`benutzer`, `reservierung`, `vorstellung`, `sitz`, `saal`, `zahlung`,
   `rechnung`, `gutschein`, `bewertung`, `nachricht`, `rolle`, `recht`,
   `schicht`, `artikel`, `bestellung`, ...).
3. `grep -rn` every mapped identifier across `app/**/*.php` (controllers,
   views, api, includes, pages, core) + `dev_and_test/tes_seed/*.php` and
   record the referencing file list per identifier in the rename map.

### Phase 2 — Schema rewrite (atomic per table group)

4. Rewrite `app/sql/cinehausdb.sql` table by table (smallest diff per table):
   - rename table/column identifiers to English snake_case,
   - keep every guarded `information_schema` ALTER pattern and `INSERT IGNORE`
     seed rows (update identifiers inside them),
   - keep `IF NOT EXISTS` idempotency and `SET NAMES utf8mb4`.
5. Idempotent upgrade path for existing DBs: append guarded rename blocks
   (`information_schema.COLUMNS`/`TABLES` checks → `ALTER TABLE ... RENAME
   COLUMN` / `RENAME TABLE`) so legacy DBs converge without data loss.
6. Keep table creation order and FK dependencies intact; re-check FK names.

### Phase 3 — Query/repository update

7. Replace every reference in PHP per the rename map (`pdo()->prepare(...)`
   SQL strings, `SELECT/INSERT/UPDATE/DELETE`, `JOIN ... ON` clauses,
   `ORDER BY`, index hints, seeders in `dev_and_test/tes_seed/`).
8. Re-grep: zero remaining German identifiers in `app/` SQL contexts.

### Verification
```bash
grep -nE "CREATE TABLE" app/sql/cinehausdb.sql | head           # review names
sudo mariadb -u root < app/sql/cinehausdb.sql                    # fresh import OK
bash dev_and_test/tests/quality_gate.sh                          # green
bash dev_and_test/tests/smoke.sh http://localhost:8081           # baseline
```

### Acceptance
- 0 German table/column identifiers remain in `app/sql/cinehausdb.sql`.
- Fresh root import succeeds; smoke baseline unchanged (47/49 pre-existing).

---

## F-146 — Migration runner (single guarded schema source)

**Goal:** checksummed migration execution, mandatory rollback notes.

### Atomic steps

1. Create `database/migrations/README.md` — protocol: every migration file
   carries a header block `-- migration: <id> | author | date | rollback:
   <exact inverse SQL or "restore from backup <id>">`.
2. Create `database/migrations/registry.json` — applied-migration ledger
   (`id`, `file`, `sha256`, `applied_at`, `rollback_note`).
3. Create `dev_and_test/tools_dev/migrate.php` (CLI, stdlib PDO):
   - `--status` (default): list applied / pending migrations.
   - `--apply <file>`: verify sha256 for applied ids, require
     `--rollback-notes="..."` non-empty, insert ledger row.
   - `--verify`: recompute checksums of applied files; exit 1 on drift.
   - Root-import-only policy: the app user is DML-only; the runner prints the
     exact root command instead of executing DDL itself.
4. Baseline entry: `database/migrations/20270101000000_base_schema.md` →
   points to `app/sql/cinehausdb.sql` + records its sha256.
5. Create `dev_and_test/tools_dev/migrate_checksum_check.py` (recomputes
   sha256 of `app/sql/cinehausdb.sql` vs baseline entry) → wire into
   `quality_gate.sh`.
6. Acceptance: `php dev_and_test/tools_dev/migrate.php --status` runs;
   `--verify` exits 0; one changed byte makes it exit 1.

---

## F-161 — GDPR toolkit (export + deletion, perm `system.manage`)

### Atomic steps

1. Create `app/modules/members/controllers/gdpr_export.php`:
   - `gdpr_export_member(int $memberId): array` — collects profile,
     reservations, payment references, loyalty points, preferences into one
     structured array.
   - Never throws; returns `['ok'=>bool,'data'=>mixed,'error'=>string]`
     (AGENT.md §6 rule 4).
2. Create `app/modules/members/controllers/gdpr_delete.php`:
   - `gdpr_anonymize_member(int $memberId): array` — pseudonymises PII
     (name/email/address → `deleted-<uuid>`), keeps financial records;
     writes `audit('gdpr.delete', ...)`.
3. Create `app/pages/admin_gdpr.php` + `app/views/admin_gdpr.php`:
   - Guard: `requireRecht('system.manage')`.
   - Search member → preview scope → confirm modal → JSON export or
     anonymise action; CSRF `csrf_token()` + `csrf_verify()`.
4. Router wiring: `Seite::AdminGdpr = 'admin_gdpr'` in `seite_enum.php`,
   title in `route_metadata.php`, `'admin_gdpr' => 'system.manage'` in
   `rbac_map.php`, add to `adminShellRoutes` in `dispatch.php`.
5. Audit trail: every export/delete writes `audit_log` via `audit(...)`.

### Acceptance
- Export returns complete JSON data set; deletion pseudonymises PII;
  `audit_log` rows exist for both; page unreachable without `system.manage`.
