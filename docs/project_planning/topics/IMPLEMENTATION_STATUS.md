# IMPLEMENTATION_STATUS.md — Rev. 63 Wave Status (Member Area & Catalog/Data)

> **Baseline:** 2026-12-20 · **Wave:** Rev. 63 (S6–S13) · **Language:** English.
> **Canonical tracker (Rev. 62 restructure):**
> [`09_Testing_QA_and_Operations/04_implementation_status_tracker.md`](09_Testing_QA_and_Operations/04_implementation_status_tracker.md) §18
> (this file mirrors the wave rows and is the top-level deliverable named by the master prompt).
> **Spec:** [`_New_Topics.md`](_New_Topics.md) · **Tasks:** [`Open_New_Topics.md`](Open_New_Topics.md) ·
> **Gates:** [`_project-templates/02_vertical_slice_checklist.md`](_project-templates/02_vertical_slice_checklist.md).
> Legend: ✅ done (code + docs) · 🟡 code in place, verification open · ⬜ open.

## 1. Wave baseline (start of session, 2026-12-20)

| Fact | Value |
|---|---|
| Schema | `app/sql/cinehausdb.sql` (single idempotent file), status line Rev. 60 → now **Rev. 63** |
| Seeder chain | `php dev_and_test/tes_seed/seed_all.php` — 7 seeders before wave → **added 3 (movies, archive/collections, members)** |
| Member IDs before wave | 100–199 (seed_personal/bulk), 201–220 (demo), 501–506 (archive users), 2001+ free |
| Film IDs before wave | 1–10, 100–108, 113–134, 43, 61, 109 (archive mesh) — 401–422 and 501–530 chosen collision-free |
| Existing member features | Membership opt-in (Rev. 27), `TreuePunkte` earn/redeem (Rev. 53/55), `MitgliedAbo`, profile fields (Rev. 25) |
| Gates | last real run: `php_lint_fallback` PASS (260 files) · `code_audit` FAIL 152 (pre-existing) · docker/DB UNVERIFIED |

## 2. Slice tracking (S6–S13)

| Slice | Pillar | Scope | Code | Docs | Gates | Blockers |
|---|---|---|---|---|---|---|
| **S6** | A1 | Benutzer 10 columns + MitgliedPraeferenz + profile tab/API | ✅ | ✅ | ✅ lint · ⚠ audit | php/DB UNVERIFIED |
| **S7** | A2 | TreueStufe · TreuePraemie · MitgliedPraemie + redeem API + club tab | ✅ | ✅ | ✅ lint · ⚠ audit | php/DB UNVERIFIED |
| **S8** | A3 | Merkliste · Sitzpraeferenz · CinePass + API + tabs | ✅ | ✅ | ✅ lint · ⚠ audit | php/DB UNVERIFIED |
| **S9** | A4 | GruppenBuchung · Teilnehmer · Sitz + service + API + gruppe tab | ✅ | ✅ | ✅ lint · ⚠ audit | php/DB UNVERIFIED |
| **S10** | A5 | FilmJournal + journal/stats/reco APIs + journal tab | ✅ | ✅ | ✅ lint · ⚠ audit | php/DB UNVERIFIED |
| **S11** | B | 150 members (2001–2150) + credentials | ✅ | ✅ | ⬜ seed run | php CLI missing |
| **S12** | C | 22 films (401–422) 12 Now Showing + 10 Upcoming + showtimes | ✅ | ✅ | ⬜ seed run | php CLI missing |
| **S13** | D | 30 archive/classics (501–530) + 8 collections + collections UI | ✅ | ✅ | ✅ lint · ⚠ audit | seed run (php CLI) |

## 3. Deliverables (this session)

| Deliverable | Path | State |
|---|---|---|
| Schema block Rev. 63 | `app/sql/cinehausdb.sql` (append-only, before status SELECT) | ✅ |
| Helper library | `app/includes/member_center.php` | ✅ |
| Member seed (150) | `dev_and_test/tes_seed/seed_members_expanded.php` | ✅ |
| Movie catalog seed (22) | `dev_and_test/tes_seed/seed_movies_2026.php` | ✅ |
| Archive/collections seed | `dev_and_test/tes_seed/seed_archive_collections.php` | ✅ |
| Seeder chain | `dev_and_test/tes_seed/seed_all.php` (+3 seeders) | ✅ |
| Wave templates (7 files) | `docs/project/topics/_project-templates/` | ✅ |
| Wave spec / tasks / status | `_New_Topics.md` · `Open_New_Topics.md` · `IMPLEMENTATION_STATUS.md` | ✅ |
| Project docs | `PROJEKT_ROADMAP.md` · `README.md` · `test_credentials.md` · `dev_and_test/credentials/04_seed_data.md` | ✅ |
| Canonical 9-domain sync | tracker §18 · intake queue row 7 · checklist note | ✅ |

## 4. Verification posture (honest)

- **UNVERIFIED (this session):** `code_audit.py`, `php_lint_fallback.py kino`,
  `quality_gate.sh`, `mariadb` schema import, and the three new seeders — the host
  shell integration was unreliable/the `php` CLI is not installed.
- **Do not tick** T11.4 / T12.3 / T13.4 in `Open_New_Topics.md` until the queries in
  `_project-templates/06_rev63_schema_and_seeds.md` §6 return the expected counts.
- Known pre-existing debt: `code_audit.py` 152 findings (Rev. 62 baseline) — not
  introduced by this wave; new files keep lines ≤ ~120 chars where practical.

## 5. Remaining steps (after session 9)

1. **Host with php CLI + MariaDB:** `sudo mariadb -u root < app/sql/cinehausdb.sql`,
   `php dev_and_test/tes_seed/seed_all.php`, verification SQL (`06_rev63_schema_and_seeds.md` §6),
   smoke `?seite=member` / `?seite=kollektionen` / API v2 curl examples.
2. **Optional follow-ups:** admin CRUD for tiers/rewards/collections; SVG stats charts;
   real split-pay gateway binding; permanent group-seat occupancy in the booking flow;
   `TreueStufe.RabattProzent` wired into the checkout (open question 1).
3. **Gate runner pass** — slice reports per checklist format.

## 6. Verification evidence (executed this session, 20.12.2026)

| Gate | Result | Detail |
|---|---|---|
| `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | ✅ **PASS** (exit 0) | **264 files checked, 0 findings** — includes the 4 new PHP files (`member_center.php`, 3 seeders) |
| `python3 dev_and_test/tools_dev/code_audit.py` | ⚠️ exit 1 — **baseline-equal** | **152 findings** (long-line=151, sql-interpolation=1) = identical to the Rev. 62 baseline; **0 findings in new files** (14 initial long-line findings in the new seeders were fixed) |
| `php -l` (host) | ⚠️ UNVERIFIED | host has no `php` CLI (`NO_PHP_CLI`) |
| `sudo mariadb -u root < app/sql/cinehausdb.sql` | ⚠️ UNVERIFIED | not executed in this session (no DB access surfaced) |
| Seed runs (`seed_movies_2026`, `seed_archive_collections`, `seed_members_expanded`) | ⚠️ UNVERIFIED | require `php` CLI + migrated schema; run before ticking T11.4 / T12.3 / T13.4 |

**No regressions introduced:** audit finding count unchanged (152 → 152); lint fallback 0 findings.
Remaining 152 findings are pre-existing Rev. 59–62 debt (see tracker §17.1).

## 7. API v2 + UI delivery (session 9, 20.12.2026)

| Area | Files | State |
|---|---|---|
| Service layer | `app/includes/member_actions.php` · `app/includes/group_booking.php` | ✅ code in place |
| REST API v2 | `app/api/v2.php` (session auth, CSRF `X-CSRF-Token`, ownership check, 21 routes + health) | ✅ code in place |
| Member center UI | route `member` (`?seite=member`): `pages/member.php`, `controllers/member.php`, `views/member.php` + 7 partials (`club`, `pass`, `merkliste`, `sitz`, `journal`, `gruppe`, `profil`) | ✅ code in place |
| Collections UI | routes `kollektionen` + `kollektion` (`&id=N`): pages/controllers/views trios + `poster_pfad()` | ✅ code in place |
| Routing | `app/index.php`: 3 enum cases + titles + 4 aliases (`mitgliederbereich`, `cineclub`, `filmkollektionen`, `film_kollektion`) | ✅ wired |

**Gates (session 9, real runs):** `php_lint_fallback.py kino` → **283 files, 0 findings (exit 0)**;
`code_audit.py` → **152 findings = Rev. 62 baseline, 0 new** (2 initial long-lines fixed).
`php -l`, schema import, seed runs: **UNVERIFIED** (no host php CLI).

**Known limits (documented, not regressions):** split-pay gateway binding stays simulation
(`Zahlung` ledger rows with Anbieter `offline`); live provider integration = future task.

**Session 10 follow-ups (same day):** permanent group-seat blocks (`gruppen_blockierte_sitze()`
merged into `seats.php` POST+grid and `admin_pos.php`), journal inline-SVG charts
(`member_journal_diagramme()` + `stat_svg_balken()`), one-command runner
`dev_and_test/tests/verify_rev63.sh` — real run: **2 passed / 0 failed / 5 skipped**
(lint 283 files 0 findings; audit 152 = baseline, 0 new).

**Session 11 (same day, open questions resolved):** tier discount checkout helper
`treue_rabatt_betrag()` behind the admin toggle `loyalty_tier_rabatt_aktiv` (default OFF,
no pricing change until enabled); split-pay `Zahlung` ledger rows; admin CRUD
`admin_loyalty_tiers` (`loyalty.manage`) + `admin_collections` (`films.manage`) with
nav/title/permission/shell wiring; public header links (`Kollektionen`, account chip
`Mein CineClub`). Gates: lint **289 files 0 findings**; audit **152 = baseline, 0 new**;
runner **2 passed / 0 failed / 5 skipped**.

**Session 12 (same day, static tests + OpenAPI v2):** `test_rev63_member_expansion_static.py`
(13 tests, runnable without PHP/DB — route/permission/nav/title/API/SQL/seed/tab wiring
consistency), `app/api/v2_openapi.yaml` (OpenAPI 3.0.3, 20 paths, YAML-validated), runner
extended → **3 passed / 0 failed / 5 skipped** (static tests `Ran 13 tests … OK`; lint 289
files 0 findings; audit 152 = baseline, 0 new).

**Session 13 (same day, deepened static checks):** suite extended to **19 tests**
(OpenAPI↔v2 route consistency, ownership/CSRF hardening, POST-form csrf_token parity,
SQL additivity/guard checks); runner gained an `OpenAPI v2 yaml` gate → **4 passed /
0 failed / 5 skipped**. Host probe: no php/docker/mariadb here — the 5 host checks stay
skipped (run `bash dev_and_test/tests/verify_rev63.sh` on a php host).

**Session 14 (same day, DELETE-CSRF hardening + seed acceptance tests):** CSRF check in
`api/v2.php` extended to DELETE (OpenAPI spec + RBAC matrix updated); `Rev63SeedContentTest`
maps acceptance (150 members / 22 films / 30 archive / 8 collections); `credentials.json`
gained a `rev63` block + validation gate; `03_rbac_matrix.md` documents the Rev. 63 routes.
Runner: **5 passed / 0 failed / 5 skipped** (`Ran 22 tests … OK`).

**Session 15 (same day, cleanup pass):** `member_actions.php` split 446 → 186 lines +
new `member_profile_lib.php` (274 lines, linked via `require_once`, callers unchanged);
workspace `cline_tmp/` + project `__pycache__` + `/tmp` scratch removed; runner
**5 passed / 0 failed / 5 skipped** (lint 290 files 0 findings; 22 tests OK; audit baseline).

---

## 8. Rev. 64 Wave — Safety, Asset Pipeline & Classics Browse (S14–S19)

> **Scope note (2026-12-20):** a cinema *shows* films — there is **no film rental /
> Ausleihe** (no `BenutzerAusleihe`, no `FilmAusleiheKonfig`; plan corrected).
> **No schema changes** — `app/sql/cinehausdb.sql` stays at Rev. 63.
> **Spec/reference:** [`_project-templates/07_rev64_plan_and_assets.md`](_project-templates/07_rev64_plan_and_assets.md).

| Slice | Pillar | Scope | Code | Docs | Gates | Blockers |
|---|---|---|---|---|---|---|
| **S14** | Safety | Open backup & rollback gate (`backup_cinehaus.sh`, `restore_cinehaus.sh`, `backup_helper.py`) | ✅ | ✅ | ⬜ host run | MariaDB/root on host |
| **S15** | Assets | Tier-1 generators: 52 posters + 52 backdrops + 19 badges + manifest; `poster_pfad()` step 2b | ✅ | ✅ | 🟡 run | — |
| **S16** | Catalog | Upcoming-2027 metadata (10 films 413–422) + „Coming 2027" badge (home premieres) | ✅ | ✅ | ✅ static | — |
| **S17** | Browse | `?seite=klassiker` (alias `classics`): MVC trio + `classics_filters.php` + header nav | ✅ | ✅ | ✅ lint · ⚠ audit | php/DB UNVERIFIED |
| **S18** | Docs | Wave docs, roadmap, README, template `07_rev64_plan_and_assets.md` | ✅ | ✅ | — | — |
| **S19** | QA | `test_rev64_static.py` + `verify_rev64.sh` (lint, tests, bash -n, audit baseline, asset manifest, backup helper smoke) | ✅ | ✅ | ✅ static | host-bound checks SKIP |

**Deliverables (this wave):** `dev_and_test/tools_dev/{backup_cinehaus.sh,restore_cinehaus.sh,backup_helper.py}` ·
`app/tools/{asset_catalog.py,generate_movie_posters.py,generate_movie_backdrops.py,generate_ui_icons.py}` ·
`app/includes/classics_filters.php` · `app/{pages,controllers,views}/klassiker.php` ·
`app/index.php` (enum `klassiker`, title, alias `classics`) · `app/includes/header.php` (nav) ·
`app/includes/poster.php` (fallback step 2b) · `app/views/home.php` (Coming-2027 badge) ·
generated assets under `app/assets/img/{posters,backdrops,badges}/` + `asset_manifest.json` ·
`dev_and_test/tests/{test_rev64_static.py,verify_rev64.sh}` ·
audit chat export [`09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev64/CHAT_EXPORT_REV64.md`](09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev64/CHAT_EXPORT_REV64.md).

**Verification posture (honest):** static gates run on this host (php_lint_fallback,
unittest, bash -n, code_audit baseline ≤ 152, backup-helper smoke, asset generators);
`php -l`, real DB backup/restore and HTTP smoke stay **UNVERIFIED** until run via
`bash dev_and_test/tests/verify_rev64.sh` on a host with php CLI + MariaDB + running app.

### 8.1 Verification evidence (executed 20.12.2026)

| Gate | Result | Detail |
|---|---|---|
| `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | ✅ PASS (exit 0) | **294 files checked, 0 findings** (incl. `classics_filters.php`, `controllers/klassiker.php`, `views/klassiker.php`) |
| `python3 dev_and_test/tools_dev/code_audit.py` | ✅ baseline-equal | **152 findings** (long-line=151, sql-interpolation=1) = Rev. 62 baseline, **0 new** (1 initial long-line in `views/klassiker.php` fixed) |
| `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev64_static.py'` | ✅ **Ran 21 tests — OK** | route wiring, poster fallback order, Coming-2027 badge, generator compile/catalog/determinism, backup contract + helper + backup-dir gitignored, docs sync, no-rental guard (audit-inclusive pre-analysis pass: 7/10 `.md` incl. external-audit chat exports, see template `07` §0) |
| `… -p 'test_rev63_member_expansion_static.py'` (regression) | ✅ **Ran 22 tests — OK** | no Rev. 63 regression |
| `bash dev_and_test/tests/verify_rev64.sh` (assets on, `SKIP_HTTP=1`) | ✅ **9 passed / 0 failed / 2 skipped** (exit 0) | lint · 20 tests · bash -n · audit ≤ 152 · generators (badges/posters/backdrops) · manifest counters `{backdrops:104, badges:19, posters:104}` · backup-helper smoke; SKIP: php -l (no php CLI), HTTP (SKIP_HTTP=1); re-run byte-identical (deterministic) |
| `SKIP_DB=1 SKIP_SEED=1 SKIP_HTTP=1 bash dev_and_test/tests/verify_rev63.sh` | ✅ **5 passed / 0 failed / 5 skipped** (exit 0) | OpenAPI v2 yaml + credentials.json gates still green |
| Asset generators (real runs) | ✅ exit 0 | **52 posters** (SVG+PNG) · **52 backdrops** (SVG+PNG) · **19 badges**; manifest sections posters=104, backdrops=104, badges=19 |
| Asset validation | ✅ | 123 SVGs XML well-formed (0 broken); 104 PNGs valid magic; determinism proven by test (byte-identical re-run for poster SVG+PNG) |
| `php -l` (host) · real DB backup/restore drill · HTTP smoke `?seite=klassiker` | ⚠️ **UNVERIFIED** | no `php` CLI / MariaDB / running app on this host — run `bash dev_and_test/tests/verify_rev64.sh` on a PHP host; T14.4 stays open |

**No regressions introduced:** audit findings unchanged (152 → 152 after the fix); lint 0 findings;
Rev. 63 static suite + runner green. Host-bound checks remain honestly `UNVERIFIED`.

---

## 9. Rev. 65 Wave — Documentation Overhaul (S20–S22)

> **Scope:** documentation-only (no code changes). Tasks:
> [`Open_New_Topics.md`](Open_New_Topics.md) §Rev. 65.
> **Deliverables:** `docs/README.md` (English hub) · `docs/archive/README.md` ·
> `docs/guides/setup/{quick_start,seed_dev_test,troubleshooting}.md` ·
> `docs/guides/operations/{production_runbook,initial_configuration,safe_updates,backup_recovery}.md` ·
> `docs/reference/finops/ledger.md` period 3 (measured) ·
> `docs/reference/status_history/effort_estimate_ai_vs_developers.md` ch. 15.

| Slice | Scope | State |
|---|---|---|
| **S20** | Docs index, English normalisation, archive pointer | ✅ hub rewritten · archive index live |
| **S21** | Dev/Test setup (3 guides) + Production operations (4 runbooks) | ✅ all files created |
| **S22** | FinOps ledger + effort report (measured OpenRouter actuals) | ✅ ch. 15 + period 3 added |

**Measured OpenRouter actuals (2026-12-15 → 2026-12-21):** 7-day spend
**$102.51** · 9,210 requests · **2.61 B tokens** · cache hit **95.9 %** ·
blended **$0.04 / 1 M** · all-time visible ≈ **$143**.
Top models: Qwen 3.6 Plus $51.40 · DeepSeek V4.1 Flash 1214 $17.15 ·
Qwen4 Max $16.30.

**Open follow-ups (documented, not yet executed):**
- Clean-baseline vs. dev_test seed separation in code (currently
  `app/sql/cinehausdb.sql` still bundles the static catalogue seed).
- Physical archive move (folders documented as archived via
  `docs/archive/README.md`; relocation pending).

**Completed follow-up:** the three long-form German guideline docs
(`guidelines/DESIGN_SYSTEM.md`, `guidelines/SYSTEM_INFRASTRUCTURE.md`,
`guidelines/CODE_GUIDELINES.md`) were fully translated to English on 2026-12-21.

Rev. 63 static suite + runner green. Host-bound checks remain honestly `UNVERIFIED`.

## 10. Later waves & Deepdrift audit (status pointer, 2026-12-24)

Later waves live in their wave folders: Rev. 83 (00_OPEN_TOPICS/Rev83_Unified_Luxury/),
Rev. 84 (09_COMPLETION_REPORT), Rev. 85 IAM + ContainerControl (code landed; docs synced
2026-12-24), Deepdrift audit (docs/reference/deepdrift_reports/01..06; P0-P5 roadmap in report 06).
Measured 2026-12-24: 96 routes, 89 tables, 38 sim services, 63 container targets; 530 unittest green.
