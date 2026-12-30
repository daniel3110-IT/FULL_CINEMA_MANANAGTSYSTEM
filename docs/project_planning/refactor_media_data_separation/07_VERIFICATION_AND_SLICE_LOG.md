# Verification, Gates & Slice Log

> Wave: `refactor_media_data_separation` · Updated: 2026-12-29 (ACT session 1)

## 1. Gate command set (run from repo root)

```bash
# G1 — 350-line cap on wave-touched + top offenders (excl. .venv/archive)
find app database dev_and_test scripts docs/project_planning/refactor_media_data_separation \
  -type f \( -name '*.php' -o -name '*.py' -o -name '*.sh' -o -name '*.md' -o -name '*.sql' \) \
  -not -path '*/.venv/*' -not -path '*/__pycache__/*' -not -path '*/archive/*' \
  -print0 | xargs -0 wc -l | sort -rn | awk '$1 > 350 && $2 != "total"'

# G2 — zero hardcoded /home/ paths (code/config gateway)
grep -rn "/home/" app/ dev_and_test/ database/ docker/ scripts/ \
  --include='*.php' --include='*.py' --include='*.sh' --include='*.yml' --include='*.json' \
  | grep -v "homeDirectory"

# G3 — PHP syntax on wave-touched PHP files
php -l app/modules/module_registry.php
php -l app/modules/route_map.php
php -l app/config.php

# G4 — Python syntax on wave-touched scripts
python3 -m py_compile dev_and_test/seed_cli.py dev_and_test/sync_demo_media.py

# G5 — schema parts valid SQL header/footer sanity (no demo rows)
grep -lE "INSERT (IGNORE )?INTO \`(films|halls|seats|screenings|snacks|specials)\`" \
  database/schema/*.sql && echo "FAIL: demo rows in schema" || echo "OK: schema DDL-only"

# G6 — master_db.sql has no absolute paths + SOURCE list resolves
grep -n "^SOURCE " database/master_db.sql
ls database/schema/*.sql | wc -l

# G7 — full existing suite (next container session)
bash dev_and_test/tests/quality_gate.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh
```

## 2. Slice log (ACT session 1)

| Slice | Status | Files |
|---|---|---|
| S1 planning docs | done | `docs/project_planning/refactor_media_data_separation/00..07` (8 files) |
| S2 schema split | done | `database/schema/*.sql` parts + `manifest.json`, `database/master_db.sql` |
| S3 demo_data tree | done | `dev_and_test/demo_data/**` (8 subfolders, READMEs, profiles, extracted seeds) |
| S4 seed CLI | done | `dev_and_test/seed_cli.py` |
| S5 media sync | done | `dev_and_test/sync_demo_media.py` |
| S6 media skeleton | done | `app/media/images/**`, `app/media/videos/**`, `app/media/audio/**`, `app/media/README.md` |
| S7 module template | done | `app/modules/module_registry.php`, `app/modules/route_map.php`, `app/modules/_module_template/**` |
| S8 docs path cleanup | done | `docs/toolbox/pipelines/{comfyui-pipeline,fallback-routes,comfyui-asset-spec,comfyui-recovery}.md` |
| S9 env contract | done | `.env.example` (`CINEMA_DEMO_DATA_ROOT`), `app/config.php` read-through |
| S10 template baseline | done | `../00_AI_PROJECT_TEMPLATES` (module blueprint + AGENTS §2j + index row) |

## 3. Gate results (ACT session 1)

See `## 6` below — filled after execution.

## 4. Registered follow-up slices (do NOT re-plan — execute directly)

### P1 — media move (destructive, coordinated)
Files: `app/includes/media_paths.php`, `app/includes/poster.php`, `app/includes/header.php`,
`app/views/**` (grep `assets/img/` + `media/movies/`), `Dockerfile`, `.dockerignore`,
`dev_and_test/tools_dev/seed_media_assets.py`, `dev_and_test/tests/test_phase4_media_static.py`,
`docs/guides/setup/media_assets.md` + physical `mv` per `02_MEDIA_REORGANIZATION.md` §3.
Gate: G1..G7 + media static tests green.

### P2 — `app/index.php` split (654 → ≤350)
Target: `app/routes/SeiteEnum.php` (enum + `titel()`), `app/routes/aliases.php`
(`$altRouten`), `app/routes/shell_config.php` (`$adminShellRoutes`), slim `app/index.php`.
Gate: `php -l` on all + smoke (route table unchanged).

### P3 — remaining >350 splits (one slice per file, biggest first)
`app/includes/auth.php` (842) → `app/includes/auth/{guard,rights,union}.php`;
`app/views/admin_system.php` (853) → partials;
`dev_and_test/docker_containers/docker-compose.yml` (1041) → override fragments;
`database/seeds/dev_test/sql/02_seed_bulk.sql` (1384) → banded parts;
then the MEDIUM list in `01_BASELINE_RULES_AND_FILE_CAP.md` §2.3.

### P4 — setup wizard UI (see `06_PROD_SETUP_WIZARD.md` §2)
### P5 — module toggle UI + route gate (see `05_PLUGGABLE_MODULES.md` §3/§4)
### P6 — schema cutover: compose initdb mounts + `install_clean.php --from-master`

## 5. Deviations recorded (AGENTS.md §2d stay-in-ACT)

| # | Deviation | Reason | Recorded here |
|---|---|---|---|
| D1 | Legacy media dirs NOT moved this session | static tests assert literal prefixes; needs live suite | yes |
| D2 | `app/sql/cinehausdb.sql` left at 4053 lines | dev stack initdb mounts it; cutover = P6 | yes |
| D3 | Wizard + toggle UI files not wired into `app/index.php` | route-level registration = P4/P5 (4-file pattern each) | yes |
| D4 | LDAP `homeDirectory: /home/<uid>` kept | POSIX attribute inside LDAP tree, not a host path | yes |

## 6. Gate results — ACT session 1 (2026-12-29)

| Gate | Result | Evidence |
|---|---|---|
| G1 wave files ≤ 350 lines | PASS | `wc -l` sweep: zero wave-created/edited files > 349 lines (largest: seed_cli.py 249, sync_demo_media.py 186, module_registry.php 169, schema parts ≤ 338) |
| G2 `/home/` gateway | PASS | 0 hits in `app/ dev_and_test/ database/ docker/ scripts/` (excluding LDAP `homeDirectory` attributes); 7 doc hits cleaned in `docs/toolbox/pipelines/` |
| G3 `php -l` | DEFERRED | no `php` binary on this host shell — run `php -l` in the next container session for: `app/config.php`, `app/includes/media_paths.php`, `app/modules/module_registry.php`, `app/modules/route_map.php`, `app/modules/_module_template/routes.php` (structural brace/paren sanity: balanced, 0 diffs) |
| G4 `py_compile` | PASS | `dev_and_test/seed_cli.py` + `dev_and_test/sync_demo_media.py` compile clean |
| G5 schema demo-row gate | PASS | `grep` finds zero demo inserts in `database/schema/*.sql` |
| G6 orchestrator | PASS | `database/master_db.sql` = 12 `SOURCE` lines (11 generated parts + `99_modules_table.sql`) |
| G7 runtime suite | DEFERRED | no docker daemon on this host shell — next session: `quality_gate.sh` · `smoke.sh` · `e2e_core_only.sh` |
| Dry-runs | PASS | `seed_cli.py schema --dry-run` → 12 parts / 682 statements; `seed_cli.py seed --profile=standard_cinema --dry-run` → 90_ part001 (32 stmt), part002 (24 stmt), 91_modules (1 stmt), modules toggle `cinema_club,bar,interactive_map`; `sync_demo_media.py --status` → counters per folder (movies src=318, marketing src=59, gallery src=3 …) |
| Template baseline | PASS | `00_AI_PROJECT_TEMPLATES`: AGENTS.md 261 lines (§2j added), TEMPLATE_INDEX.md 220 (2 route rows + 1 tier row), new blueprint 83 lines |

### 6.1 Generated data (measured)

- `app/sql/cinehausdb.sql` 4053 lines → **735 statements** (680 clean / 55 demo)
- schema parts: **12** (11 generated + modules table), max **338** lines
- demo seed parts: **2** (`90_..._part001` 338 lines, `part002` 269 lines) + `91_modules_seed.sql`
- `dev_and_test/demo_data/` tree: 8 subfolders + 3 profiles + manifest + READMEs
- `app/media/{images,videos,audio}` skeleton: 29 folders with `.gitkeep` + `app/media/README.md`

### 6.2 Files changed/created (wave total)

**FULL_CINEMA_MANANAGTSYSTEM** — created: `docs/project_planning/refactor_media_data_separation/00..07_*.md` (8),
`database/master_db.sql`, `database/schema/01_master_schema_part001..011.sql` + `99_modules_table.sql` + `manifest.json`,
`dev_and_test/demo_data/**` (skeleton, READMEs, manifest.json, 3 profiles, `90_*` ×2 + `91_modules_seed.sql` + `config/integrations.demo.json`),
`dev_and_test/seed_cli.py`, `dev_and_test/sync_demo_media.py`,
`app/media/README.md` + `app/media/{images,videos,audio}/**` skeletons,
`app/modules/module_registry.php`, `app/modules/route_map.php`, `app/modules/_module_template/**`.
Modified: `.env.example` (+`CINEMA_DEMO_DATA_ROOT`), `app/config.php` (+`demo_data_root`),
`app/includes/media_paths.php` (+`demo_data_root()`), `docs/toolbox/pipelines/{comfyui-pipeline,fallback-routes,comfyui-asset-spec,comfyui-recovery}.md` (`/home/daniel` → `$HOME`), `docs/project_planning/README.md` (wave links).

**00_AI_PROJECT_TEMPLATES** — created: `blueprints/architecture/pluggable-module-architecture.md`;
modified: `AGENTS.md` (§2j), `TEMPLATE_INDEX.md` (2 routing rows + tier row).

### 6.3 Next session entry point

1. Run G3/G7 (container session): see §1.
2. If green → start P1 (media move). Otherwise fix in ACT (stay-in-ACT, §2d).
