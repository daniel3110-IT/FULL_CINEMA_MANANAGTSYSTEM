# Part C — Dev/Test Data Isolation (`dev_and_test/demo_data/`) & Auto-Sync

> Wave: `refactor_media_data_separation` · Slices S3 (structure), S5 (sync watcher)

## 1. Target structure (client order)

```
dev_and_test/demo_data/
├── README.md                  what this tree is, ownership, safety rules
├── manifest.json              per-folder registry + source mapping
├── sql/                       modular demo SQL seeds (extracted from cinehausdb.sql)
├── openldap/                  demo employee accounts, groups, mail configs
├── nextcloud/                 demo files and Nextcloud test data
├── dolibarr/                  ERP/inventory test data
├── config/                    demo config.json and test configs
├── assets/                    demo assets & app/assets/interactive-map test data
├── media/                     mirror of app/media/ (images, videos, audio)
└── profiles/                  test presets: minimal_cinema.env, standard_cinema.env,
                               full_enterprise.env
```

## 2. What exists already (measured 2026-12-29)

| Location | Content | Relation to demo_data |
|---|---|---|
| `dev_and_test/assets/dev_test_media/` | media seed store (posters, backdrops, badges, halls, gallery) | becomes `demo_data/media/` content source (P1 follow-up) |
| `dev_and_test/test_assets_media/` | newer media store (cinema_assets + media mirror) | mirrored in `demo_data/manifest.json` |
| `dev_and_test/docker_containers/ldap/` | LDIF templates + generated bootstrap | referenced by `demo_data/openldap/README.md` |
| `dev_and_test/tes_seed/` | orchestrator + `seed_ldap_users.py`, `seed_dolibarr_records.py`, `seed_invoiceninja.py`, `seed_email_traffic.py` | orchestrators stay; demo inputs referenced from `demo_data/` |
| `dev_and_test/docker_containers/integrations.json` + `.example` | integration flags | copied as `demo_data/config/integrations.demo.json` |
| `database/seeds/dev_test/` | Mode B seed bundle (sql + manifest + runner) | kept in place (canonical runner); `demo_data/sql/` indexes it |
| `dev_and_test/demo_data/` | **did not exist** | created in this wave |

## 3. Slice S3 — delivered artifacts

1. Full directory skeleton with `.gitkeep` markers in every folder.
2. `dev_and_test/demo_data/README.md` + `manifest.json` (folder → source mapping).
3. `dev_and_test/demo_data/sql/` — demo seed statements extracted mechanically from
   `app/sql/cinehausdb.sql` (the statements `install_clean.php` skips), split into
   ≤ 350-line parts: `90_schema_demo_seeds_partNNN.sql` + `sql/manifest.json`.
4. `dev_and_test/demo_data/config/integrations.demo.json` (copy of the dev example).
5. Three environment profiles in `profiles/`:
   - `minimal_cinema.env` — 1 hall set, extension modules OFF, LDAP OFF
   - `standard_cinema.env` — default dev set (integrates `integrations.json` demo)
   - `full_enterprise.env` — all modules ON incl. ldap/nextcloud/erp/sso presets
6. `openldap/README.md`, `nextcloud/README.md`, `dolibarr/README.md`, `assets/README.md`,
   `media/README.md` — each pointing at the canonical store (no duplication).

## 4. Default dev/test behaviour (S9 + S3)

- `APP_ENV=dev` is the default for a fresh checkout: `docker-compose.dev.yml` already
  defaults `KINO_DEBUG=1`; the new contract adds `CINEMA_DEMO_DATA_ROOT` resolution
  (`app/config.php` reads it, fallback `dev_and_test/demo_data`).
- `scripts/test_setup.sh --with-demo` remains the one-command demo loader; the new
  `dev_and_test/seed_cli.py` (S4) is the module-selective alternative.
- `dev_and_test/cinema_containercontrol_py/` + `dev_and_test/tes_seed/orchestrator.py`
  keep their roles; `demo_data/manifest.json` is the single index they can consult.

## 5. Slice S5 — `dev_and_test/sync_demo_media.py`

One-way watcher: `app/media/` → `dev_and_test/demo_data/media/`.

| Flag | Behaviour |
|---|---|
| `--once` | single sync pass (default) |
| `--watch` | daemon loop (2 s polling, stdlib only, no watchdog dependency) |
| `--status` | per-folder counters (source/mirror/missing/changed) |
| `--dry-run` | report only, never write |
| `--clean` | remove mirror files that no longer exist in source |

Safety rules:
- Never deletes operator originals (`*_original.*`) from the mirror source side.
- Mirror-only writes; the production tree (`app/media/`) is read-only to the tool.
- `.gitkeep` files are skipped; `__pycache__`/dotfiles skipped.
- Mirror layout follows the `app/media/` tree 1:1 (images/ videos/ audio/ + legacy
  dirs until P1 completes).
- Every run appends a one-line summary to `dev_and_test/demo_data/sync_log.txt`
  (gitignored via existing `*.log`? — no; plain txt, allowed, see `.gitignore` check
  in `07_VERIFICATION_AND_SLICE_LOG.md` §2).

## 6. Acceptance

- [x] `dev_and_test/demo_data/` skeleton with all 8 subfolders exists.
- [x] `sql/` holds the extracted demo statements (idempotent, `INSERT IGNORE`/guarded).
- [x] `profiles/` holds the 3 presets.
- [x] `sync_demo_media.py --status` runs stdlib-only (`python3 -m py_compile` clean).
- [ ] P1 follow-up: media mirrors populated from the seed stores (blocked on P1).
