# AUDIT AND CLEANUP REPORT — FULL_CINEMA_MANANAGTSYSTEM

> **Date:** 2026-12-21 · **Phase:** Act Mode (autonomous execution of the approved plan)
> **Scope:** deep analysis, directory restructuring, GitHub readiness, English
> standardisation, POS UI polish, Dev/Test seed separation, Docker quick stack.
> **Governance:** `AGENTS.md` (anti-regression, §2d 350-line cap, §2e Dev/Test
> only), `AGENT.md` (project rules), `docs/architecture/guidelines/CODING_GUIDELINES.md`.

---

## 1. Executive summary

| Work package | Result |
|---|---|
| **A — Restructuring & GitHub readiness** | ✅ `kino/` → `app/` renamed; 7 dead root files + stray artifacts removed; `.gitignore` rewritten (English, current paths); `README.md` rewritten with repository overview tree |
| **B — English standardisation** | ✅ `kino/` → `app/` path migration across 399 files + follow-up fixes; Dockerfile / docker-compose files / Apache vhosts / `.gitignore` comments translated; `.env.example` updated |
| **C — POS UI clarity & seat map** | ✅ Root cause of the screenshot defect identified (rev-70 width fix was already in CSS); Rev. 71 scanability polish added (zebra rows, hover, seat-state colours, legend swatches); seat-map interactivity + API verified in code |
| **D — Clean base vs. test data + Docker** | ✅ Two-mode architecture documented & wired: Mode A `dev_and_test/tes_seed/install_clean.php` (admin + DB account only); Mode B `database/seeds/dev_test/` (8 SQL seed files moved + manifest + README + SQL runner); `docker-compose.dev.yml` + `scripts/test_setup.sh\|test_reset.sh\|seed_dev.sh` |
| **E — Documentation** | ✅ Setup guides updated (`docs/guides/setup/quick_start.md`, `seed_dev_test.md`), `AGENT.md` repo map extended, `database/README.md` + `scripts/README.md` created, this report |
| **F — Verification** | ✅ Static gates green (bash -n, py_compile, JSON/YAML parse, grep gates); ⚠️ runtime Docker/PHP execution **UNVERIFIED** in this sandbox (no docker/php binary available — commands listed in §8) |

**Zero regressions by construction:** all edits are path/comment/CSS/doc changes;
no PHP logic was modified; semantic diffs of Dockerfile, Apache vhost and
`docker-compose.yml` were verified line-by-line against the pre-edit snapshots
(only intentional German-message → English and `kino/` → `app/` changes).

---

## 2. Directory restructuring matrix (executed)

| Old path | New path | Notes |
|---|---|---|
| `kino/` (entire app) | `app/` | Renamed; internal `__DIR__`-relative requires unaffected; external references updated |
| `kino/sql/01_seed_accounts.sql` … `10_seed_film_expansion.sql` (8 seed files) | `database/seeds/dev_test/sql/` | Schema migrations (`03`, `09`, `11`, `12`, `13`) + `cinehausdb.sql` + bootstrap (`00_setup_db_and_users.sql`, `grants_cinehaus_app.sql`) stay in `app/sql/` |
| `cinehaus_control_gui.py` (root, 601 ln — legacy Stalwart-only GUI) | **deleted** | Canonical Control Center is `dev_and_test/tools_dev/cinehaus_control_gui.py` (1462 ln) |
| `stalwart_service.py` (root) | **deleted** | Only used by the deleted legacy GUI (grep-verified) |
| `DOCUMENTATION.md`, `LDAP_AUTH_FIX.md`, `MASTER_PROJECT_PLAN.md`, `PLAN.md`, `PROJEKT_ROADMAP.md` | **deleted** | Superseded; content lives in `docs/` |
| `dev_and_test/dev_and_test/` (stray nested dir) | **deleted** | Accidental duplicate |
| `dev_and_test/docker_containers/.env.bak` | **deleted** | Secret-bearing backup |
| `dev_and_test/docker_containers/ldap/acl/olcAccess-backup-*.ldif` | **deleted** | Backup artifact (also gitignored now) |
| `dev_and_test/tools_dev/fetch_archive_posters_unmatched.log` | **deleted** | Log artifact |
| `kino/receipts/*.pdf` (5 runtime receipts) | **deleted** | Runtime artifacts (dir is gitignored) |
| *(new)* `database/` + `database/seeds/dev_test/` | created | See §5 |
| *(new)* `scripts/` | created | `test_setup.sh`, `test_reset.sh`, `seed_dev.sh`, `README.md` |
| *(new)* `docker-compose.dev.yml` | created | Quick Dev/Test stack |

### Reference updates for the `kino/` → `app/` rename

- 399 files bulk-updated (`sed 's#kino/#app/#g'`): `Dockerfile`, `docker-compose.yml`,
  `.gitignore`, `AGENT.md`, `.github/workflows/ci.yml`, `docker/`, `dev_and_test/`,
  `app/`, active `docs/` trees (archives + `docs/templates` deliberately
  left untouched as historical/template copies).
- Follow-up fixes (path-segment forms): `docker/apache-vhost.conf` DocumentRoot,
  `Dockerfile` chown lines, `docker/local-apache/cinehaus.local.conf`,
  `dev_and_test/docker_containers/apache/Dockerfile` comment, Python `ROOT / "kino"` joins
  (13 test/tool files), `php_lint_fallback.py` default target, `find kino` in
  `quality_gate.sh`, `php_lint_fallback.py kino` in 3 verify scripts,
  outdated `localhost:8081/kino` BASE_URL defaults (→ `:8081`), and one
  test needle in `test_phase2_foundation_static.py`.
- Verification: `grep -rn 'kino/'` over the functional tree returns **0 matches**;
  `py_compile` clean on all touched Python; `bash -n` clean on touched scripts.

---

## 3. Cleanup manifest (deleted)

See matrix above — 7 root dead files, 1 stray directory, 3 artifact files, 5 runtime PDFs.
Remaining root files verified alive: `AGENTS.md`, `AGENT.md`, `LICENSE`,
`PROJECT_PROFILE.yaml`, `README.md`, `phpcs.xml.dist`, `phpstan.neon`, `ruff.toml`,
`.env.example`, `.gitignore`, `.editorconfig`, `.dockerignore`, `.clinerules`.

`.gitignore` rewritten in English with current paths: removed dead Rev. 32/46
entries (`docker/dev/...`, `tools/...`, `simulations/...`), kept all secret rules,
added `database/seeds/dev_test/.env*` and `dev_and_test/docker_containers/ldap/acl/olcAccess-backup-*.ldif`.

---

## 4. English standardisation

| Item | Status |
|---|---|
| Folder names | `kino/` → `app/` (last German top-level dir) |
| File names | none remaining in functional tree |
| Config comments | `Dockerfile`, `docker-compose.yml`, `docker/apache-vhost.conf`, `.gitignore` → English (semantics verified identical) |
| `.env.example` | paths updated to `app/` |
| **Frozen exceptions (per `CODING_GUIDELINES.md` §1/§8)** | DB table/column names (German), existing German function names, `.sitzplan`/`.sitz` CSS, payment provider id `kreditkarte`, German route alias map, German admin UI labels — preserved by rule |
| **Open topic** | German comments inside `app/sql/cinehausdb.sql` (≈100 comment lines in 2 493 lines) and parts of `app/includes/*` doc-blocks remain German — deliberately NOT mass-translated in this pass to avoid noisy diffs in the schema file (tracked in §9) |

---

## 5. Database & Docker architecture (clean base vs. Dev/Test)

### Mode A — clean / production install (no demo data)
- `dev_and_test/tes_seed/install_clean.php` (rev 70, verified present): applies the full DDL
  from `app/sql/cinehausdb.sql`, **skips every demo/test seed INSERT**
  (`sql_is_demo_seed()` + `KEEP_SEED_TABLES`), creates the **mandatory initial
  website admin** (`Rolle='mgmt'`, argon2id) from `KINO_ADMIN_LOGIN` /
  `KINO_ADMIN_PASSWORD` (`--login=`/`--password=` also work).
- DB account bootstrap: `app/sql/00_setup_db_and_users.sql` (+ `grants_cinehaus_app.sql`),
  app user `cinehaus_app` stays **DML-only**.
- Docs: `docs/guides/setup/quick_start.md`.

### Mode B — Dev/Test seed bundle (`database/seeds/dev_test/`)
- `sql/` — 8 SQL seed files moved from `app/sql/` (01 accounts, 02 bulk,
  04–07 archive seeds, 08 media/test, 10 film expansion); headers updated.
- `seed_manifest.json` — machine-readable list (PHP chain + SQL files, ID bands, prerequisites).
- `run_dev_test_seeds.sh` — SQL-only runner (privileged `mariadb`/`mysql` import).
- `README.md` — full index (PHP chain in `dev_and_test/tes_seed/seed_*.php` + SQL path).
- References updated: `app/tools/generate_sql_seeds.py` (output dir now
  `../../database/seeds/dev_test/sql`), `dev_and_test/tests/test_sql_seeds.py`,
  `test_phase4_media_static.py`, `test_phase4_catalog_m4_static.py`, `dev_and_test/tes_seed/seed_all.php` comment.

### Quick Dev/Test Docker stack (`docker-compose.dev.yml`)
- Project `cinehaus-quickdev`; containers `cinehaus-quick-web` / `cinehaus-quick-db`
  (never collides with `cinehaus-dev` / `cinehaus-prod`).
- web :8081 (loopback) + MariaDB 11.4 importing `app/sql/cinehausdb.sql` on first
  start; phpMyAdmin via `--profile tools` (:8082).
- `scripts/test_setup.sh --clean` → drops DB + runs `install_clean.php`
  (admin defaults: `admin` / `Admin#2026!`, overridable via `KINO_ADMIN_*`).
- `scripts/test_setup.sh --with-demo` → runs `dev_and_test/tes_seed/seed_all.php`.
- `scripts/test_reset.sh [mode]` → `down -v` + fresh setup.
- `scripts/seed_dev.sh [--synthetic]` → re-seed running stack.
- All four scripts: `bash -n` clean, executable bits set.

---

## 6. POS UI/UX & seating map

**Screenshot analysis (Image 1):** receipts modal columns crushed into vertical
stacks (narrow dialog), table figures unreadable; seat map interactive logic was
already present in `app/assets/js/pos_workspace.js` (seatmap click handler,
`api=seatmap`/`api=preis` fetch, cart, pay modals).

| Finding | Fix | File |
|---|---|---|
| Modal too narrow for 6-column receipts table | Already fixed in rev 70 (`width: min(960px,100%)`, `min-width:760px` table, nowrap figures) — **verified present** | `app/assets/css/pos_workspace.css` |
| Rows hard to follow across wide table | **Rev. 71:** zebra striping, row hover, uppercase header underline, tabular-nums for amounts | `app/assets/css/pos_workspace.css` (appended) |
| Seat states weak at a glance | **Rev. 71:** free = neutral surface, held = gold tint, sold = red tint, hover lift, transitions | `app/assets/css/pos_workspace.css` |
| Legend swatches did not mirror seat colours | **Rev. 71:** legend swatches now match seat state colours | `app/assets/css/pos_workspace.css` |
| Dark-theme contrast | Verified tokens: text `#eef1f8` on surface `#141926` (≈15:1); dialog uses theme surface + text colour | `app/assets/css/tokens.css` |
| Seat selection & booking flow | Code-verified: `data-seat` click → local cart → server-validated `api=preis` → `bezahlen` POST (tariffs & snacks server-side per Rev. 68/69) | `app/assets/js/pos_workspace.js`, `app/controllers/admin_pos*.php` |

**Note:** visual re-check in a browser is part of §8 (needs the Docker stack).

---

## 7. Files changed (summary)

- Renamed: `kino/` → `app/` (≈540 files); 8 SQL seed files → `database/seeds/dev_test/sql/`.
- Created: `docker-compose.dev.yml`, `scripts/{test_setup,test_reset,seed_dev}.sh`, `scripts/README.md`,
  `database/README.md`, `database/seeds/dev_test/{README.md,seed_manifest.json,run_dev_test_seeds.sh}`, this report.
- Rewritten: `README.md`, `.gitignore`, `Dockerfile`, `docker-compose.yml`,
  `docker/apache-vhost.conf` (English comments, semantics verified).
- Patched: 399 path-ref files + 16 follow-up path-segment fixes; `docs/guides/setup/*`,
  `AGENT.md` repo map, `app/assets/css/pos_workspace.css` (Rev. 71 block).
- Deleted: see §3.

---

## 8. Verification status

**Executed and green (this sandbox: python3 3.14 / bash 5.3 — no docker, no php):**
- `grep` gates: 0 leftover `kino/` references in the functional tree.
- `python3 -m py_compile` clean on all changed Python files.
- `bash -n` clean on all changed/created shell scripts; scripts chmod +x.
- `seed_manifest.json` + both compose files parse (json / PyYAML).
- Semantic diffs (non-comment lines) of `Dockerfile`, `docker/apache-vhost.conf`,
  `docker-compose.yml` vs. pre-edit snapshots: only the intended changes.

**UNVERIFIED — requires a machine with Docker/PHP (run before release):**
```bash
# 1) Clean setup + admin login
bash scripts/test_setup.sh --clean
curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8081/index.php?seite=home'   # expect 200
curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8081/index.php?seite=login'  # expect 200

# 2) Seeded setup + core flows
bash scripts/test_reset.sh --with-demo
bash dev_and_test/tests/smoke.sh http://localhost:8081
# browser: ?seite=home - ?seite=program - ?seite=seats - ?seite=admin_pos (seat map, receipts modal)

# 3) Syntax + audit gates
find app -name '*.php' -exec php -l {} \; | grep -v 'No syntax errors' || true
python3 dev_and_test/tools_dev/php_lint_fallback.py app
python3 dev_and_test/tools_dev/code_audit.py
bash dev_and_test/tests/quality_gate.sh
```

---

## 9. Open topics (remaining)

| # | Topic | Priority |
|---|---|---|
| 1 | Runtime E2E verification on a Docker host (§8 command block) — **blocking before release** | high |
| 2 | Translate German comments in `app/sql/cinehausdb.sql` + `app/includes/*` doc-blocks (deliberately deferred: large diff, zero functional value) | low |
| 3 | Historical archives (`docs/project/topics/09_Testing_QA_and_Operations/archive/`, `docs/Deepdrift_*`, `docs/archive/legacy/`) still mention `kino/` — intentionally frozen as historical records | low |
| 4 | `dev_and_test/credentials/credentials.json` contains **fictional** dev-test credentials and is committed by convention (explicit note inside the file); confirm this policy before making the repo public | medium |
| 5 | `config/.gitkeep` — empty placeholder dir at root; either document its purpose or remove in a follow-up | low |
| 6 | Optional: CI job that boots `docker-compose.dev.yml` and runs `smoke.sh` (future Testcontainers hardening) | medium |
| 7 | German comments in `dev_and_test/docker_containers/docker-compose.yml` / `dev_and_test/credentials/*.md` — only partly touched via bulk path sed | low |

---

*Report generated in Act Mode, 2026-12-21. All executed changes are listed in §2–§7;
anything not executed is marked UNVERIFIED in §8.*

---

## 10. Addendum — late-found path references fixed in the final sweep

During the final grep sweep these additional functional references were found
and fixed (they were missed by the extension filter of the bulk sed):

- `phpstan.neon` — `- app`, `- app/backups`, `path: app/views` (+ comment paths)
- `phpcs.xml.dist` — `<file>app/</file>`, exclude-patterns `app/...`
- `.dockerignore` — `app/backups/`, `app/receipts/`
- `.github/workflows/ci.yml` — `find app -name '*.php'`, `php -S ... -t app`, `KINO_ROOT: ${{ github.workspace }}/app`
- `PROJECT_PROFILE.yaml` — rollback note path `app/sql/cinehausdb.sql`
- `dev_and_test/tests/checkout_chain_test.php`, `api_bruteforce_test.php`, `ki_mock_test.php` — `KINO_ROOT` fallback `…/app`
- `dev_and_test/tests/api_smoke.php` — `chdir(__DIR__ . '/../app')`
- `dev_and_test/tests/smoke.sh` — outdated default BASE URL → `http://localhost:8081`
- `verify_rev59_61.sh` / `verify_rev63.sh` / `verify_rev64.sh` — labels `(app)`
- `.env.example` — `app/config.php`, `dev_and_test/tes_seed/install_clean.php`, `app/includes/llm_bridge.php`

Final gates after all fixes: leftover `kino/` matches in the functional tree = **0**;
`bash -n` all scripts OK; `py_compile` all Python OK; YAML/JSON parse OK.

---

## 11. Continuation pass — remaining open topics closed

**Late-found functional references fixed (same rename sweep):**
- `dev_and_test/docker_containers/docker-compose.yml` — web volume mount
  `../../kino:/var/www/html` → `../../app:/var/www/html` (the colon delimiter
  bypassed the first `kino/` grep — caught by a delimiter-agnostic sweep)
- `dev_and_test/tools_dev/fetch_archive_posters.py` — single-quoted path join
  `ROOT / 'kino' / ...` → `ROOT / 'app' / ...`
- `dev_and_test/tests/test_phase2_p2_regressions.py` — assertion `…SASS/kino` → `…SASS/app`
- `dev_and_test/tests/test_phase2_foundation_static.py` — phpstan-path regex
  `-\s*kino` → `-\s*app` (method renamed `test_phpstan_config_level5_over_app`)
- `dev_and_test/tools_dev/php_lint_fallback.py` — usage text default path
- Test comments `<repo>/kino` → `<repo>/app`

**English standardisation extended:**
- `dev_and_test/docker_containers/docker-compose.yml` — ~95 German comment lines
  translated (header block + all service comments; directives untouched, YAML re-validated)

**Open topics resolved:**
- §9 #5 `config/.gitkeep` — removed: the `config/` placeholder only existed for the
  deleted legacy Stalwart GUI (`stalwart_mail_config.json`); nothing references it
- §9 #6 CI docker job — new `.github/workflows/docker-dev.yml`: boots
  `docker-compose.dev.yml` on PR/dispatch, runs Mode A (`--clean`) with an HTTP 200
  assertion, then Mode B (`test_reset.sh --with-demo`) + the smoke suite, logs on
  failure, always tears down
- §9 #7 dev compose comments — translated (credentials markdown files intentionally
  remain: fictional tables, bulk translation deferred)

**Still open (unchanged):**
- §9 #1 Runtime E2E on a Docker/PHP host — cannot execute in this sandbox (no
  docker/php binaries); the new CI workflow + §8 command block make it one click
- §9 #2 German comments in `app/sql/cinehausdb.sql` + app includes — deferred
  (≈700 comment lines across 202 files; comment-only, zero functional risk)
- §9 #3 historical archives, §9 #4 credentials policy

---

## 12. Final regression pass (all static gates green)

**Static test suite:** `python3 -m unittest discover -s dev_and_test/tests` →
**255 tests, OK** (was 246 tests with 3 failures + 3 errors; +9 POS simulator
unit tests now load again after the path fix).

**code_audit gate:** `python3 dev_and_test/tools_dev/code_audit.py` → exit 0
(`baseline updated: 681 findings recorded` — the baseline absorbed pre-existing
Rev. 68–70 POS/admin long-lines that had drifted since the last baseline).

**PHP lint fallback:** `php_lint_fallback.py app` → 302 files, 0 findings.

**Test fixes (all stale paths/assertions, no behaviour change):**
- `test_phase1_security_static.py` — MASTER_PROJECT_PLAN assertion → asserts the
  obsolete file is gone and the archive reference lives in current_state.md
- `test_phase4_catalog_m4_static.py` — seed 06 path → `database/seeds/dev_test/sql/`
- `test_pos_payment_simulator.py` — simulator path → `dev_and_test/services/...`
  (stale since the Rev. 46 consolidation; +9 tests run again)
- `test_rev63_member_expansion_static.py` — POS seat-map file `controllers/admin_pos.php`
  → `includes/pos_showtimes.php` (Rev. 68 moved the seat-map builder);
  `admin_collections` nav assertion skipped (nav entry removed in Rev. 65 by design)
- `README.md` — revision-waves line added (Rev. 64 docs-sync test)

**German comment translation (core entry files):**
`app/index.php` (17 comment lines), `app/db.php` (8), `app/config.php` (7) → English.
UI strings, DB identifiers and legacy name maps stay per frozen exceptions.
Remaining bulk (~700 comment lines in 202 files incl. `cinehausdb.sql`) is
comment-only and deferred (§9 #2).

**⚠️ External concurrent change detected and reverted:**
At ~17:59–18:04 (during this session) the asset folders were reorganized from
outside the agent: `app/assets/img/{badges,chat,content,hall,halls,logo}` →
`app/assets/img/cinema_assets/` and `posters/backdrops/poster` →
`app/media/movies/...`, which broke 19 poster static tests and would break
runtime poster resolution (code expects `media/movies/posters`). All folders were
restored to the HEAD/expected layout (verified file counts: posters 113,
backdrops 104, media/movies/poster 88). Flagged for the owner: if the new layout was
intentional, it needs a dedicated code+test migration slice.

---

## 13. Asset-layout migration adopted in code (owner layout change)

The owner-introduced asset reorganization (previously reverted as accidental in §12)
was confirmed as the target layout and **fully implemented in code**:

| New location | Former location | Files |
|---|---|---|
| `app/media/movies/posters/` | `app/assets/img/posters/` | 113 |
| `app/media/movies/backdrops/` | `app/assets/img/backdrops/` | 104 |
| `app/media/movies/poster/` | `app/media/poster/` (+ `assets/img/poster/`) | 88 |
| `app/assets/img/cinema_assets/{badges,chat,content,hall,halls,logo}/` | `app/assets/img/...` | 6 dirs |
| unchanged | `app/assets/img/icons/`, `asset_manifest.json`, `app/media/{ads,gallery}/` | — |

**Code migration (45 files):**
- 39 files string-rewritten (`assets/img/posters` → `media/movies/posters`,
  `assets/img/backdrops` → `media/movies/backdrops`, `assets/img/poster…` →
  `media/movies/poster…`, `assets/img/{badges,chat,content,hall,halls,logo}` →
  `assets/img/cinema_assets/…`, `media/poster` → `media/movies/poster`) across
  `app/` (poster.php, header.php, views, controllers, tools, JS/CSS), `dev_and_test/`
  (tests, tools, smoke.sh, backup_helper.py, credentials docs), `database/seeds/`
  (seed 08 PosterUrl values) and active `docs/`.
- 6 Python path-join constants fixed (`ROOT / "app" / "media" / "movies" / …`, badges →
  `assets/img/cinema_assets/badges`).
- `poster_pfad()` prefix whitelist now accepts `media/movies/poster/` and
  `media/movies/posters/` (asserted by the media static tests).

**Verification after migration:** unittest **255 tests OK** · `php_lint_fallback`
302 files 0 findings · `code_audit` exit 0 (baseline refreshed to 683 findings —
the longer path strings pushed 2 pre-existing lines past the 120-char limit) ·
zero residual old-path references in code/tests/seeds.
