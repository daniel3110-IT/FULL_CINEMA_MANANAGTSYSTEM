# 01 — GAP ANALYSIS: Requested vs. Implemented + Code-vs-Docs Drift Register

> **Roles:** *Product & Delivery Lead* + *Documentation Lead* + *Structure Analyst*
> **Date:** 2026-12-19 · **HEAD:** `65809c2` · **Method:** every claim in `README.md`, `AGENT.md`, `DOCUMENTATION.md`, `PLAN.md`, `MASTER_PROJECT_PLAN.md`, `PROJEKT_ROADMAP.md`, `docs/README.md` and the prior Deepdrift cycle was cross-checked against the tree (file inventory, `git ls-files`, greps) this session.
> **Legend:** ✅ present · ◐ partial · ⛔ missing/blocked · 🔴 doc-drift (docs wrong AND work still needed)

---

## 1. Directive compliance matrix (prior directives)

| ID | Directive (source) | Actual state 2026-12-19 | Evidence |
|---|---|---|---|
| G-1 | Rev-46 wave "DONE (host gate open)" | **⛔ BLOCKED** — ~15 runtime gates never executed; host re-verified: no `php`, no `docker`, no `mariadb` | prior `IMPLEMENTATION_STATUS.md`; this session: `which php docker mariadb composer node` → only `/usr/bin/python3` |
| G-2 | WP-3.0 LDAP identity live audit | **⛔ BLOCKED** (needs Docker `identity` profile) | unchanged |
| G-3 | WP-5.0/5.1 Stalwart mail + webmail flag contract | **◐** — Stalwart v1.3.1 is in dev compose (`profiles: [mail]`, `:375-391`) and prod compose (`:96-113`), but the `integration_enabled('mail')` contract is still undecided and prod persistence is broken (B-19) | `docker-compose.yml:107` (`/opt/stalwart` is wrong for v1.3.1) |
| G-4 | WP-6.0 English rename (H-10) + GitHub scaffolding (CONTRIBUTING/SECURITY) | **⛔ PENDING** — needs owner `git mv`; no `CONTRIBUTING.md`/`SECURITY.md` in root | root listing |
| G-5 | Rev-45 MVC split | ✅ **COMPLETE** — 51 `pages/`, 50 `controllers/`, 49 `views/` (48 route views + `views/_snack_form_fields.php` partial) | verified counts |
| G-6 | Rev-48 UI/UX wave (M1 gallery, admin shell, tokens) | ✅ **COMMITTED** (was 53 uncommitted files in the prior cycle) | commits `6befe6d`, `8e0aa66`, `4de1116`, `62e7bce`, `65809c2` |
| G-7 | `MASTER_PROJECT_PLAN.md` phases 3–8 (gates G2–G7) | **⛔ OPEN** since Rev 45; phase table still all `[ ] Todo` except 0–2 | `MASTER_PROJECT_PLAN.md:36-46` |
| G-8 | Topic intake `Open_New_Topics.md` processed | **⛔ OPEN** — 5-line file, one garbled table row, no `[PROCESSED]`; content was implemented via WP-4.1 (catalog 11–93) | `docs/01_project_topics/01_Vision_and_Concept/06_active_tasks_and_checklist.md` (5 lines) |

---

## 2. Documentation drift register (verified 2026-12-19)

| # | Doc claim (exact reference) | Reality | Fix |
|---|---|---|---|
| D-01 | Table count stated five ways: `AGENT.md:41` "33 tables"; `MASTER_PROJECT_PLAN.md:61` "33"; `PROJEKT_ROADMAP.md:6` "34 Tabellen"; `current_state.md:12` "36 CREATE TABLE"; `docs/README.md:24` "38 Tabellen" | **35** `CREATE TABLE` in `kino/sql/cinehausdb.sql` + 4 only in migrations (`FilmReihe` in 03; `CastCrew`/`FilmCastCrew`/`SpecialCastCrew` in 09) = **39** after full import | choose one canonical statement (see B-02 decision), propagate to all five files |
| D-02 | `AGENT.md:35` "`db()` mysqli-compat shim (legacy only)" | shim removed Rev 45 (`kino/db.php:7-10`); zero `db()` callers | delete the shim mention |
| D-03 | `README.md` Rev 30/30.1 "ALL SQL consolidated … former migrations deleted … the ONLY SQL command" | `kino/sql/` holds **15 files**; `03_archive_migration.sql`, `09_castcrew_migration.sql`, seeds 04–07/10 are **required**; `kino/cli/seed_all.php:33-34` even lists `01_seed_konten.sql` + `02_seed_bulk.sql` as prerequisites | after B-02: single-file reality OR formal migration policy ADR |
| D-04 | `README.md:466-468`, `AGENT.md:57`, `AGENT.md:122`, `docs/README.md:142` "`test_credentials.md` is committed" | gitignored since Rev 45 (`.gitignore:13`), **untracked** | update the policy text (# Rev. 45) or commit a fictional-only file again (owner decision) |
| D-05 | `docs/README.md:7,35-37,44-45,72-85`, `AGENT.md:162-182`, `PROJEKT_ROADMAP.md:3,12-16`: paths `docs/00_future_project/`, `docs/01_project_requirements/`, `docs/_project-templates/`, `../KI_PROJECT_TEMPLATES/` | **none exist** — real dirs: `docs/01_project_topics/`, `docs/00_PROJECT_TEMPLATES/_project-templates/` | rewrite the docs index + AGENT §11 lifecycle paths |
| D-06 | `AGENT.md:207-210`: `docs/SYSTEM_INVENTORY.md` (symlink), `00_PROJECT_TEMPLATES/rules/3TIER_PIPELINE.md`, `scripts/asset_generator/` | none of the three exist | remove or restore the referenced artefacts |
| D-07 | `docs/README.md:44`: archive template copy "reduced to `roles/` (Pointer-README)" | full divergent tree; `diff -rq` shows ≥10 differing files, missing `api/backend/frontend` dirs and missing finops reports | either truly reduce it or correct the statement |
| D-08 | `docs/finops/ledger.md:20,100-103`: `docs/_project-templates/finops/…` | real path `docs/00_PROJECT_TEMPLATES/_project-templates/finops/…` | fix 3 references |
| D-09 | `docs/02_architecture_and_design/design_analysis.md:44,69-88`: D5 open (correct), D7 "admin nav wraps as a row" (stale: Rev-48 sidebar shell), D8 light theme "open" (exists, `tokens.css:99-119`), D9 seat map described as SVG (actual: HTML `<button>` grid, `views/seats.php:103-112`) | partially stale | truth-sync chapter 3 |
| D-10 | `kino/assets/css/tokens.css:89-96` breakpoint contract: comment `sm 640 / md 768 / lg 960 / xl 1200`, vars `--ch-bp-sm: 600px; --ch-bp-md: 1024px`, real `@media` thresholds: 600, 860×3, 720×3, 1024, 960, 640, 576, 40rem, 30rem | triple contradiction (UI-2) | single-source table in `04` §3 |
| D-11 | `DOCUMENTATION.md:108` catalog (Wicked II, Gladiator II, Moana 2, Beetlejuice, Zootopia 2) vs `PLAN.md:75` (Avatar: Fire and Ash, Wicked II, Gladiator III, Sonic 4, Dune 3); transaction split `DOCUMENTATION.md:70-78` (120/120/25/10) vs `PLAN.md:105` (120/100/30/25) | the two root docs contradict each other; neither verified against the seed SQL (no DB here) | re-derive from `04_archive_seed_films.sql` / `07_archive_seed_transactions.sql` on a host and keep one doc |

| D-12 | OpenAPI version fragmented: live spec `kino/api/openapi.yaml:4` = `1.8.0`; `docs/05_openapi/cinehaus-api-v2.yaml:4` = `2.0.0-dev`; `docs/README.md:42` says "v1.6.0 implemented"; README Rev 29 says 1.5.0 | three versions quoted | state "v1 = `kino/api/openapi.yaml` (1.8.0)" everywhere; mark v2 as target-only |
| D-13 | `docs/flach/SECURITY_AUDIT.md`: `:3` "PHP 8.3" (real 8.5 pin, `Dockerfile:4`), `:45` "nextcloud:29-apache" (real `nextcloud:35-apache`, dev compose `:268`), `:22` A01 "OK" (contradicted by S-02), `:25` A04 "receipts + _data_store denied by vhost" (only the dev vhost `:19-21`; prod denies nothing, S-01), `:37` S1 "v2 delivered" while v1 still accepts `?token=` (`api/index.php:143`) | audit file is stale | superseded by `07`; mark `flach/SECURITY_AUDIT.md` as Rev-32 historical |
| D-14 | `LDAP_AUTH_FIX.md:8,42-46`, `PLAN.md:143-150`: `docker/dev/…` paths and numbered SQL import chains | `docker/dev/` removed in Rev 46 → `dev_and_test/docker_containers/` | mechanical path rewrite |
| D-15 | `docs/04_status_and_history/current_state.md:9-13`: "841 files total — 222 PHP, 371 Markdown", "46 `views/`", "36 `CREATE TABLE`" | today: **980 files** (excl. `.git`/`__pycache__`), 51 pages / 50 controllers / 49 views / 38 includes / 24 CLI / 15 SQL / 10 `test_*.py` / 35 tables | re-measure on host, update the header |
| D-16 | `PROJEKT_ROADMAP.md:31,38,67` "🔴 KRITISCH: 0 — keine offenen Blocker/Sicherheitslücken" | B-01/B-02/B-03/S-01/S-02 are critical (this report, `02`, `07`) | add the audit criticals to the roadmap or mark the roadmap superseded |
| D-17 | `docs/01_project_topics/01_Vision_and_Concept/06_active_tasks_and_checklist.md` | 5 lines, one garbled table row, never `[PROCESSED]` | mark `[PROCESSED]` with link to the implemented catalog work (owner-approved wording) |
| D-18 | `MASTER_PROJECT_PLAN.md:59-68`: 21 API endpoints; 23 CLI scripts; 15 test suites; 8 Docker dev services; `docker/dev/docker-compose.yml`; ~40 doc files | 25 distinct API endpoints (`api/index.php` switch); 24 CLI files; 10 static `test_*.py` + shell/PHP suites; **10** dev services (web, db, phpmyadmin, ldap, lam, nextcloud-db, nextcloud, redis, collabora, stalwart-mail); real compose path `dev_and_test/docker_containers/docker-compose.yml`; ~300 `.md` files | regenerate the "System-Fakten" table |
| D-19 | README/Rev-51 removed coturn, but `dev_and_test/tools_dev/docker_proxy.py:49,64` still lists `coturn` and the `admin_containers` UI shows a "Coturn" row | dead UI row that can never be green | remove from `ALLOWED_SERVICES`, `CONTAINER_TARGETS`, `stack_registry.json` |
| D-20 | Prior Deepdrift cycle 2026-12-18 plan F1–F7 | never executed (see `00` §3); prior bugs still open | superseded by `05` (P1–P3) |

---

## 3. Hygiene gaps (code/tree vs. canon)

| # | Rule | Violation | Path (verified `git ls-files`) |
|---|---|---|---|
| H-1 | Rev-46: all dev tooling under `dev_and_test/` | Stalwart control panel + service at repo root, and its filename collides with `dev_and_test/tools_dev/cinehaus_control_gui.py` (different program) | `cinehaus_control_gui.py`, `stalwart_service.py` (tracked) |
| H-2 | No stray files in root | 0-byte file `Films` | `Films` (tracked) |
| H-3 | No `.bak` in tree | 3 tracked backups + 1 local | `docker-compose.yml.bak`, `dev_and_test/docker_containers/docker-compose.yml.bak`, `dev_and_test/tools_dev/stack_registry.json.bak` (tracked); `dev_and_test/docker_containers/.env.bak` (local, untracked ✔) |
| H-4 | Secrets never tracked | LDAP ACL backup tracked; `data/` (prod Stalwart bind-mount), `config/*.json` (Stalwart SMTP password written by `stalwart_service.py:53,75`), `kino/cache/` (RSS cache) are **not gitignored** | `dev_and_test/docker_containers/ldap/acl/olcAccess-backup-20261217-230049.ldif` (tracked); `.gitignore` gaps |
| H-5 | Ignore rules consistent with tracked files | `.gitignore:15` ignores `kino/config.php`, but the file **is tracked and required** at runtime | contradiction — keep the file tracked and delete the ignore line (or move the ignore to an explicit comment) |
| H-6 | Commit conventions (`blueprints/cicd/commit-conventions.md`) | last 5 commits: `UI changes`, `change UI`, `fix`, `fix`, `fix` | owner action |
| H-7 | English-only commits | same list | owner action |
| H-8 | Single SQL policy | 15 SQL files with mixed German/English names (`00_setup_db_und_benutzer.sql`, `01_seed_konten.sql`, …) | resolve together with B-02 |
| H-9 | No orphan assets | `kino/assets/img/poster/Avengers_Doomsday_original.png` duplicates `kino/media/poster/Avengers_Doomsday_original.png`; `kino/assets/img/hall/` vs `halls/` near-identical names | consolidate per `02` §3 |
| H-10 | Docs taxonomy single canonical copy | 3 divergent template trees under `docs/` | pointer-READMEs for the 2 non-canonical copies |

---

## 4. Action checklist (traceability → `05`)

- [ ] **B-02/D-01/D-03/D-14/D-18** — schema policy decision **[OWNER]** → then fix doc claims (P1 task 1.2, P2 task 2.5) — blocked by design until the decision
- [ ] **D-02, D-04, D-05, D-06, D-07, D-08, D-09, D-10, D-11, D-12, D-13, D-15, D-16, D-17, D-19, D-20** — doc truth-sync (P2 task 2.5); each is a text-only edit with a listed target file
- [ ] **H-1, H-2, H-3, H-4, H-5, H-9** — agent-side edits (`.gitignore`, move tools, delete junk, asset consolidation) + **[OWNER]** `git rm --cached` + history purge if the repo is public (P1 task 1.9)
- [ ] **H-6, H-7, G-4, G-8** — **[OWNER]** commits / scaffolding / intake file status
- [ ] **G-1, G-2, G-3, G-7** — host-gated or owner-decided (see `05` Phase 2–3)

