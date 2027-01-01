# SUMMARY — `refactor_media_data_separation` wave (condensed 2027-01-01)

> **Status:** active wave — S1–S10 DONE · P1–P4, P6 PENDING · P5 DONE (Rev. 113).
> Created 2026-12-29 · **Condensed from 8 files (814 lines) on 2027-01-01** —
> originals removed; this summary is the single source for the wave.
> **Back to:** [`../../README.md`](../../README.md) (project hub).

## 1. Goal — client order, 5 parts

| Part | Topic | Outcome |
|---|---|---|
| **A** | Global baseline rules (350-line cap, docs modularity, zero hardcoded paths, template integration) | rules codified |
| **B** | Media & directory reorganization (`app/media/{images,videos,audio}`) | skeleton DONE · move pending (P1) |
| **C** | Dev/Test data isolation (`dev_and_test/demo_data/`) + auto-sync | DONE |
| **D** | Clean DB schema (`database/master_db.sql`) + CLI seed loader | DONE |
| **E** | Production setup wizard + pluggable module architecture + runtime toggle | template+registry DONE · wizard UI pending (P4) |

## 2. Slice registry

| # | Slice | Artifact | State |
|---|---|---|---|
| S1 | Planning docs | 8 `.md` (now this SUMMARY) | DONE |
| S2 | Clean schema split + orchestrator | `database/schema/*.sql`, `database/master_db.sql` | DONE |
| S3 | Demo-data encapsulation | `dev_and_test/demo_data/**` | DONE |
| S4 | CLI seed loader | `dev_and_test/seed_cli.py` | DONE |
| S5 | Dev media auto-sync | `dev_and_test/sync_demo_media.py` | DONE |
| S6 | Media skeleton (additive) | `app/media/{images,videos,audio}/**` | DONE |
| S7 | Module template + registry | `app/modules/_module_template/`, `app/modules/module_registry.php` | DONE |
| S8 | Hardcoded path cleanup (docs) | `docs/toolbox/pipelines/*.md` | DONE |
| S9 | Env contract update | `.env.example` (`CINEMA_DEMO_DATA_ROOT`) | DONE |
| S10 | Template baseline update | `../00_AI_PROJECT_TEMPLATES` | DONE |
| P1 | Destructive media move (legacy → new tree) | code + tests + Dockerfile | PENDING |
| P2 | `app/index.php` split into `app/routes/*` | front controller (654 lines) | PENDING |
| P3 | >350-line file splits | `auth.php` 842 · `admin_system.php` 853 · compose 1041 · `02_seed_bulk.sql` 1384 | PENDING |
| P4 | Setup wizard UI wiring | `admin_setup_wizard` route | PENDING |
| P5 | Module toggle UI wiring | `admin_module_config` route | DONE (Rev. 113 follow-up) |
| P6 | Schema cutover | compose initdb mounts + `install_clean.php --from-master` | PENDING |

## 3. Pending follow-ups — exact targets

- **P1 media move:** `app/includes/media_paths.php`, `app/includes/poster.php`,
  `app/includes/header.php`, `app/views/**` (grep `assets/img/` + `media/movies/`),
  `Dockerfile`, `.dockerignore`, `dev_and_test/tools_dev/seed_media_assets.py`,
  `dev_and_test/tests/test_phase4_media_static.py`,
  [`../../../guides/setup/media_assets.md`](../../../guides/setup/media_assets.md).
  Gate: G1–G7 + media static tests green.
- **P2 index split:** `app/routes/SeiteEnum.php` (enum + `titel()`),
  `app/routes/aliases.php` (`$altRouten`), `app/routes/shell_config.php`
  (`$adminShellRoutes`), slim `app/index.php`. Gate: `php -l` + smoke.
- **P3 splits (one slice per file, biggest first):** `auth.php` → `app/includes/auth/{guard,rights,union}.php`;
  `admin_system.php` → partials; compose → override fragments; bulk seed → banded parts.
- **P4 setup wizard UI:** see production setup wizard notes (configurations keys `wizard_*`).
- **P6 cutover:** `app/sql/cinehausdb.sql` (4053 lines) → `database/master_db.sql` via compose initdb.

## 4. Key measured facts (wave start, 2026-12-29)

- `app/sql/cinehausdb.sql` 4053 lines → **735 statements** (680 clean / 55 demo);
  split → **12 schema parts** (max 338 lines) + 2 demo seed parts + `91_modules_seed.sql`.
- `dev_and_test/demo_data/` tree: 8 subfolders + 3 profiles + manifest + READMEs.
- `app/media/{images,videos,audio}` skeleton: 29 folders with `.gitkeep` + `app/media/README.md`.
- Demo media still in `dev_and_test/assets/dev_test_media/` + `dev_and_test/test_assets_media/` (P1 moves it).
- Over-cap files at wave start: index 654 · auth 842 · admin_system 853 · compose 1041 · bulk seed 1384 · ~35 further.

## 5. Gates (ACT session 1, 2026-12-29)

| Gate | Result |
|---|---|
| G1 wave files ≤ 350 lines | PASS |
| G2 zero hardcoded `/home/` paths | PASS |
| G3 `php -l` on wave-touched PHP | DEFERRED (no php on host shell — container session) |
| G4 `py_compile` seed_cli/sync_demo_media | PASS |
| G5 schema DDL-only (no demo rows) | PASS |
| G6 `master_db.sql` orchestrator (12 SOURCE lines) | PASS |
| G7 runtime suite (`quality_gate.sh`, `smoke.sh`, `e2e_core_only.sh`) | DEFERRED (container session) |
| Dry-runs (`seed_cli.py schema --dry-run`, `seed --profile=standard_cinema --dry-run`, `sync_demo_media.py --status`) | PASS |

**Next session entry point:** run G3/G7 in a container session
(`bash dev_and_test/tests/quality_gate.sh` · `smoke.sh` · `e2e_core_only.sh`);
if green → start P1 (media move); otherwise fix in ACT (stay-in-ACT).

## 6. Deviations recorded (AGENTS.md §2d)

| # | Deviation | Reason |
|---|---|---|
| D1 | Legacy media dirs not moved in session 1 | static tests assert literal prefixes; needs live suite |
| D2 | `app/sql/cinehausdb.sql` left at 4053 lines | dev stack initdb mounts it; cutover = P6 |
| D3 | Wizard + toggle UI not wired into `app/index.php` | route registration = P4/P5 |
| D4 | LDAP `homeDirectory: /home/<uid>` kept | POSIX attribute inside LDAP tree, not a host path |

## 7. Non-negotiables (every slice)

1. Every created/modified file < 350 lines (`AGENTS.md` §2d). 2. English only.
3. No secrets outside `.env`. 4. No repo-mutating Git commands (`AGENT.md` §11c).
5. Production stays AI-free (`AGENTS.md` §2e). 6. Paths resolve from project root — no `/home/...` literals.
7. Additive-first: existing behaviour untouched until its slice runs.
