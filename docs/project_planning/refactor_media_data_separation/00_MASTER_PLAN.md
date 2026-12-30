# Master Plan — Architectural Refactoring, Media/Data Separation & Production Readiness

> Wave: `refactor_media_data_separation` · Created: 2026-12-29 · Status: ACT MODE executing
> Contract: `AGENTS.md` + `AGENT.md` · Slice protocol: `workflows/05-vertical-slice-protocol.md`
> Roles (template library): senior-principal-software-architect,
> senior-devops-engineer, senior-system-engineer, database-migration-specialist,
> senior-documentation-specialist, senior-coordinator.

## 1. Goal

One coordinated wave across two repositories:

| Repo | Path (relative to workspace root) | Role |
|---|---|---|
| Template baseline | `../00_AI_PROJECT_TEMPLATES` | codify rules (350-line cap, demo_data encapsulation, module template) |
| Target project | `.` (FULL_CINEMA_MANANAGTSYSTEM) | execute the refactoring |

Parts of the client order:

- **A** — Global baseline rules (350-line cap, docs modularity, zero hardcoded paths, template integration)
- **B** — Media & directory reorganization (`app/media/{images,videos,audio}`)
- **C** — Dev/Test data isolation (`dev_and_test/demo_data/`) + auto-sync
- **D** — Clean DB schema (`database/master_db.sql`) + CLI seed loader
- **E** — Production setup wizard + pluggable module architecture + runtime toggle

## 2. Findings at wave start (measured 2026-12-29)

| Finding | Evidence |
|---|---|
| `app/sql/cinehausdb.sql` = 4053 lines (DDL + static demo seeds mixed) | `wc -l` |
| `app/index.php` = 654 lines (enum + aliases + shell lists) | `wc -l` |
| `app/includes/auth.php` = 842 lines · `app/views/admin_system.php` = 853 lines | `wc -l` |
| `dev_and_test/docker_containers/docker-compose.yml` = 1041 lines | `wc -l` |
| `database/seeds/dev_test/sql/02_seed_bulk.sql` = 1384 lines | `wc -l` |
| ~35 further code files > 350 lines (see `01_BASELINE_RULES_AND_FILE_CAP.md`) | `wc -l` sweep |
| Demo media lives in `dev_and_test/assets/dev_test_media/` + `dev_and_test/test_assets_media/` | dir tree |
| Media under `app/assets/img/` (cinema_assets, photocraft, vector, icons) + `app/assets/images/` (floorplan) | dir tree |
| `/home/...` remains only in `docs/toolbox/pipelines/*.md` (4 docs, 7 hits) + LDAP `homeDirectory` attributes (data, not paths) | grep sweep |
| `database/schema/` + `database/master_db.sql` do not exist | dir tree |
| No `dev_and_test/demo_data/` structure yet | dir tree |
| No `app/modules/` directory, no module registry | dir tree |

## 3. Slice registry (this wave)

| # | Slice | Artifact | State |
|---|---|---|---|
| S1 | Planning docs (this folder) | 8 `.md` files | DONE in this session |
| S2 | Clean schema split + orchestrator | `database/schema/*.sql`, `database/master_db.sql` | DONE in this session |
| S3 | Demo-data encapsulation | `dev_and_test/demo_data/**` + extracted demo SQL | DONE in this session |
| S4 | CLI seed loader | `dev_and_test/seed_cli.py` | DONE in this session |
| S5 | Dev media auto-sync | `dev_and_test/sync_demo_media.py` | DONE in this session |
| S6 | Media skeleton (additive) | `app/media/{images,videos,audio}/**` | DONE in this session |
| S7 | Module template + registry | `app/modules/_module_template/`, `app/modules/module_registry.php` | DONE in this session |
| S8 | Hardcoded path cleanup (docs) | `docs/toolbox/pipelines/*.md` | DONE in this session |
| S9 | Env contract update | `.env.example` (new `CINEMA_DEMO_DATA_ROOT`) | DONE in this session |
| S10 | Template baseline update | `../00_AI_PROJECT_TEMPLATES` | DONE in this session |
| P1 | Destructive media move (legacy → new tree) | code + tests + Dockerfile | PENDING — coordinated follow-up |
| P2 | `app/index.php` split into `app/routes/*` | front controller | PENDING — needs runtime test suite |
| P3 | `auth.php` / `admin_system.php` / compose split | >350-line files | PENDING — one slice per file |
| P4 | Setup wizard UI wiring | `admin_setup_wizard` route | PENDING — route-level work |
| P5 | Module toggle UI wiring | `admin_module_config` route | DONE (Rev. 113 follow-up) — page/controller/view + RBAC + nav + route gate wired |

**Deviation note (recorded per AGENTS.md §2d stay-in-ACT):** P1–P5 are destructive or
route-wiring slices that require a live container test run (`smoke.sh`, `php -l` sweep,
media static tests asserting the literal prefixes `media/movies/poster/`). This session's
terminal cannot reliably report command exit codes, so those slices stay registered here
with exact target lists (see `07_VERIFICATION_AND_SLICE_LOG.md` §4) and must run as the
next ACT sessions — no PLAN re-entry needed.

## 4. Non-negotiables carried through every slice

1. Every created/modified file < 350 lines (`AGENTS.md` §2d).
2. English only in code/identifiers/docs (`AGENT.md` §9).
3. No secrets outside `.env`; docs stay secret-free.
4. No repository-mutating Git commands (`AGENT.md` §11c).
5. Production stays AI-free (`AGENTS.md` §2e).
6. All new paths resolve from the project root; no `/home/...` literals.
7. Additive-first: existing behaviour untouched until its slice explicitly runs.

## 5. Reading order for the next session

1. This file.
2. `07_VERIFICATION_AND_SLICE_LOG.md` (what ran, what remains).
3. The part doc of the next pending slice (P1 → `02_MEDIA_REORGANIZATION.md`, P2 → `01_...`).
4. `workflows/00-handoff-snapshot.md` rules from the template library.
