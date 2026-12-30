# Part D — Clean Database Schema & CLI Seeding

> Wave: `refactor_media_data_separation` · Slices S2 (schema split), S4 (seed CLI)

## 1. Problem at wave start

`app/sql/cinehausdb.sql` (4053 lines) mixes:

1. DDL (`CREATE TABLE IF NOT EXISTS`, guarded `ALTER`s via information_schema)
2. System lookup seeds (`configurations`, `roles`, `role_permissions`,
   `seat_classes`, `loyalty_tiers`, `loyalty_rewards`)
3. Demo/static test seeds (films, halls, seats, screenings, snacks, specials,
   wiki_articles, news, ...)

`dev_and_test/tes_seed/install_clean.php` already filters category 3 at runtime
(`KEEP_SEED_TABLES` keep-list). The clean split materialises that filter as
real files, so a fresh production import never even contains demo rows.

## 2. Delivered layout (Slice S2)

```
database/
├── master_db.sql              orchestrator: SOURCEs the schema parts in order
├── schema/
│   ├── 01_master_schema_part001.sql   … partNNN.sql   (DDL-only, ordered)
│   └── manifest.json          part list + statement counts + sha256
└── seeds/dev_test/            (existing Mode B bundle — unchanged)
```

Generation method (deterministic, reproducible):

1. Statement-split `app/sql/cinehausdb.sql` with the same quote/comment-aware
   algorithm as `install_clean.php::sql_split_statements()` (Python port).
2. Drop every demo seed statement (`INSERT|REPLACE` into tables outside
   `KEEP_SEED_TABLES`).
3. Write the remaining statements in original order into parts of ≤ 350 lines,
   cutting only at statement boundaries (FK ordering preserved).
4. The dropped statements are written to
   `dev_and_test/demo_data/sql/90_schema_demo_seeds_partNNN.sql` (same splitter).
5. `database/master_db.sql` executes:

   ```sql
   SOURCE database/schema/01_master_schema_part001.sql;
   ...
   ```

   (`SOURCE` = MariaDB client command; run as privileged user, e.g.
   `mariadb -u root < database/master_db.sql` — the CLI resolves the relative
   paths from the invocation directory; absolute paths are never baked in.)

KEEP_SEED_TABLES (system-level only):
`configurations`, `roles`, `role_permissions`, `seat_classes`, `loyalty_tiers`,
`loyalty_rewards` — identical to `install_clean.php`.

## 3. Invariants

- Part files contain zero demo rows; a fresh prod DB starts empty except system lookups.
- Statement order equals the original file order → foreign keys stay valid.
- `app/sql/cinehausdb.sql` is NOT modified in this wave (dev stack initdb still mounts
  it); `database/master_db.sql` is the canonical clean path. P1-follow-up (schema
  cutover: compose mounts + install_clean `--from-master`) is registered in
  `07_VERIFICATION_AND_SLICE_LOG.md` §4.
- Idempotence unchanged: every DDL statement is `IF NOT EXISTS` / guarded.

## 4. Slice S4 — `dev_and_test/seed_cli.py`

Stdlib-only Python CLI (no deps), resolves from project root.

| Command | Effect |
|---|---|
| `python3 dev_and_test/seed_cli.py schema --db-name=cinemagsys` | apply `database/master_db.sql` parts via `docker exec` (fallback: local `mariadb` client) |
| `python3 dev_and_test/seed_cli.py seed --module=static` | load `demo_data/sql/90_*` (extracted static demo seeds) |
| `python3 dev_and_test/seed_cli.py seed --profile=minimal_cinema` | profile-driven selection (see `profiles/*.env`) |
| `python3 dev_and_test/seed_cli.py seed --module=<name>` | single module (`accounts`, `films`, `gastro`, ...) — delegates to the PHP seeders in `dev_and_test/tes_seed/` when a PHP seeder exists |
| `python3 dev_and_test/seed_cli.py status` | DB reachable? schema present? demo rows? module rows? |
| flags | `--dry-run`, `--container=<name>` (default `cinemagsys-db` / `cinemagsys-quick-db`), `--no-docker` |

Safety: refuses to run `seed` when `KINO_ENV=prod` in the environment unless
`--force` is passed; every SQL statement is logged to stdout in `--dry-run`.

## 5. Modules table (for Part E)

`database/schema` gains the `modules` table DDL (module toggle registry):

```sql
CREATE TABLE IF NOT EXISTS `modules` (
  `module_key`   varchar(64) NOT NULL PRIMARY KEY,
  `display_name` varchar(120) NOT NULL,
  `description`  text NULL,
  `is_active`    tinyint(1) NOT NULL DEFAULT 1,
  `version`      varchar(20) NOT NULL DEFAULT '1.0.0',
  `requires`     json NULL,
  `installed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Plus a demo seed `dev_and_test/demo_data/sql/91_modules_seed.sql` (7 module rows:
`cinema_club`, `restaurant`, `bar`, `kiosk_display`, `shop`, `interactive_map`,
`marketing`).

## 6. Acceptance

- [x] `database/schema/` parts exist, each < 350 lines, DDL-only.
- [x] `database/master_db.sql` orchestrator exists (SOURCE list, no absolute paths).
- [x] Extracted demo seeds live under `dev_and_test/demo_data/sql/` (parts < 350 lines).
- [x] `seed_cli.py` compiles (`python3 -m py_compile`) and `status`/`--dry-run` are safe.
- [ ] Cutover of compose initdb mounts to `master_db.sql` — registered follow-up.
