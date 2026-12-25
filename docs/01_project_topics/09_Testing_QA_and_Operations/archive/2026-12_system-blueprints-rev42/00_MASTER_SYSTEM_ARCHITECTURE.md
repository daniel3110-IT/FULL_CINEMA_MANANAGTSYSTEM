# 00_MASTER_SYSTEM_ARCHITECTURE.md — CINEHAUS target-state specification (Rev. 42)

> **Status:** planned (blueprint) · **Source of truth for:** end-to-end target architecture + Rev. 42 forensic audit findings · **Date:** 14.12.2026
> **Analysis pipeline:** Claude Opus 5.5 + Qwen 4 Max (`qwen/qwen4-max`).
> **Implementation pipeline (downstream executors):** Qwen4 35B A3B · DeepSeek V4.1 Flash 1017 · Qwen 3.6 Plus.
> Every execution file below is written for atomic, verifiable execution by those models.
> **Verification constraint (honest):** the analysis sandbox had neither `docker` nor `php` in PATH;
> all container/runtime checks are specified as explicit host gates (M-gates) in `08_IMPLEMENTATION_SEQUENCE_AND_VERIFICATION_PROTOCOL.md`.

## 1. Execution document map (order = dependency order)

| File | Scope | Blocking for |
|---|---|---|
| `01_FIX_DOCKER_CONTAINERS_STACK_EXECUTION.md` | **PRIORITY** — dev stack SQL errors, LDAP exit(1), credential/volume drift, executor integration | everything runtime |
| `02_EXECUTION_PLAN_INFRASTRUCTURE_PROD_HOST.md` | prod compose DB identity/grants, `.dockerignore`, NFS/permissions, backups | prod parity |
| `03_EXECUTION_PLAN_BACKEND_CORE_ROUTING.md` | **P0 fatal** `$panelAktiv` TypeError, auth-before-layout, widget dedup, panel contract | all admin UI |
| `04_EXECUTION_PLAN_API_CONTRACTS.md` | OpenAPI v1 sync, contract gates, error envelope | integration tests |
| `05_EXECUTION_PLAN_FRONTEND_ARCHITECTURE.md` | CSS layer consolidation, dead `style.css`, token enforcement | UI restoration |
| `06_EXECUTION_PLAN_UI_UX_LAYOUT_RESTORATION.md` | Rev. 38 acceptance re-verification, contrast/a11y, 404/legacy markup | release |
| `07_EXECUTION_PLAN_INTEGRATION_TESTING.md` | smoke/e2e gates, Control-Center probe bug, CI workflow | release |
| `08_IMPLEMENTATION_SEQUENCE_AND_VERIFICATION_PROTOCOL.md` | Git branching, checkpoints, health gates, rollback | all phases |
| `09_DOCS_AUDIT_REORGANIZATION_ARCHIVING.md` | docs audit, AGENT.md update diffs, requirements archiving (needs user confirmation for moves) | close-out |

## 2. As-is system (measured 14.12.2026)

- **Stack:** PHP 8.5 + Apache mod_php, MariaDB 11.4, no framework/Composer/build step/CDN (hard rule, `AGENT.md` §9).
- **Entry points:** `kino/index.php` (enum `Seite`, 47 routes + legacy alias map), `kino/api/index.php` (REST v1, 20 handlers, `X-API-Token`), `kino/cli/*` (23 CLIs), `tools/cinehaus_control_gui.py` (Control Center) → `tools/stack_executor.py` (only Docker caller) → `docker/dev/docker-compose.yml` (8 services + profiles).
- **Data:** ONE idempotent schema `kino/sql/cinehausdb.sql` (33 tables, 1606 lines, measured). App user `cinehaus_app` = DML-only. Seeds: `01_seed_konten.sql`, `02_seed_bulk.sql`, `cli/seed_all.php`.
- **Layers:** `pages/` = controller+view per route · `includes/` = shared services · `db.php` = PDO + mysqli-compat shim (`db()` legacy, `pdo()` for new code) · `integrations.php` = flag resolver (json → env → OFF).
- **Design:** `assets/css/cinehaus.css` imports fonts→tokens→base→layout→components→chat→utilities→seating_chart; dark theme tokens in `tokens.css` (brand red `#e50914` on ink navy `#0b0e14`).
- **Integrations:** LDAP (IAM/RBAC, 8 roles/31 rights), Nextcloud, Mailcow (external stack), 4 Python simulators (8181–8184), LLM/Image bridges (DB-first config, env fallback). Read-only Docker proxy `tools/docker_proxy.py` (`/containers`, token auth, POST→405 since Rev. 41).

## 3. Forensic findings register (Rev. 42 audit)

Severity: P0 = fatal/broken now · P1 = high · P2 = medium · P3 = hygiene. Every ID is referenced by the execution files.

### 3.1 Infrastructure

| ID | Sev | Finding (evidence) | Fix in |
|---|---|---|---|
| F-INF-01 | **P0** | **Prod DB identity missing:** root `docker-compose.yml` db service sets only `MARIADB_ROOT_PASSWORD` + `MARIADB_DATABASE`; `kino/sql/cinehausdb.sql` contains **no** `CREATE USER`/`GRANT` (grep verified); `kino/sql/grants_cinehaus_app.sql` is never mounted/executed. Web connects as `cinehaus_app` → **SQLSTATE[HY000] 1045 on every prod request**. | 02 |
| F-INF-02 | **P0** | **Dev volume drift:** MariaDB entrypoint runs `initdb/` only on an EMPTY `db_data` volume. Volumes initialized before the Rev. 40 `MYSQL_PWD` fix hold an empty `cinemagsys` (→ `1146 Table 'cinemagsys.Film' doesn't exist`) and/or an old `cinehaus_app` password (→ 1045 after `.env` regeneration on 13.12.). `bin/db-ensure-schema.sh` exists but is **manual**; `stack_executor.py` never calls it; no credential-sync script exists. This is the root cause chain behind `FIx_Docker-dev-setck.md` ("SQL Fehler beim Laden der Webseiten"). | 01 |
| F-INF-03 | P1 | **LDAP exits 1:** `logs/web_20261214_193339.log` line 3847: `dependency failed to start: container cinehaus-ldap exited (1)` → `lam` blocked. Rev. 40/41 fixed image/LDIF/healthcheck, but osixia bootstraps only when BOTH volumes are empty; half-initialized `ldap_data`/`ldap_config` volumes persist. `bin/ldap-reset.sh` exists, is not wired into executor failure handling. | 01 |
| F-INF-04 | P1 | **Control Center probe bug:** log line 3865–3867: `[run] (cd probe && h t t p : / / 1 2 7 . 0 . 0 . 1 : 1 2 3 4 ...)` → `command not found: h` → `rc=127`. A URL string is being iterated character-by-character into a shell command; also a leftover LM-Studio-era probe path (`cd probe`). GUI reports "start stack → rc=127" although web/db started. | 07 |
| F-INF-05 | P2 | **NFS ownership:** repo lives on an NFS mount; `logs/` is owned by `nfsnobody:nfsnobody`; `docker/dev/ldap/generated.nfs-orphan-*` exists. Bind-mounted write paths (`kino/receipts/`, `kino/backups/`, poster dirs) can fail for uid 33 (`www-data`). LDAP chown issue already solved by image-baked LDIFs (Rev. 40). | 02 |
| F-INF-06 | P2 | **Env drift:** `docker/dev/.env` header still claims `NEXTCLOUD_DB_PASS` must stay `changeme-nextcloud` (obsolete since Rev. 38 `20_nextcloud_db.sh` env interpolation). `KINO_SECRET_KEY=` empty → admin-panel AI keys cannot be encrypted. | 01 / 02 |
| F-INF-07 | P3 | No root `.dockerignore` (prod build context transfers `.git`, docs, backups). Prod web healthcheck depends on DB content (`?seite=home`) — acceptable, but must stay green only after F-INF-01. | 02 |

### 3.2 Code / architecture

| ID | Sev | Finding (evidence) | Fix in |
|---|---|---|---|
| F-COD-01 | **P0** | **`$panelAktiv` is never assigned.** `kino/includes/admin_panel_shell.php` lines 41+50 read `$panelAktiv`; repo-wide grep finds NO assignment (only the docblock). `index.php` shell branch (lines 221–225) includes the shell without setting it. With `declare(strict_types=1)` in the shell, `titel_für_panel(null)` → **TypeError → HTTP 500 / truncated page on ALL 17 admin-shell routes** (`admin_films` … `admin_api_view`). This is the primary "broken admin layout". | 03 |
| F-COD-02 | P1 | **Auth after layout:** shell branch runs `include header.php` BEFORE `requireRolle('mgmt')` → 403 emitted inside a half-open `<main>`; pages additionally re-check roles themselves (double gate, inconsistent order). | 03 |
| F-COD-03 | P1 | **Duplicated panel widgets:** topbar + Docker status widget + search JS duplicated nearly verbatim in `pages/admin_panel.php` (179 lines) and `includes/admin_panel_shell.php` (191 lines) → guaranteed drift (already: badge/wording differences). | 03 |
| F-COD-04 | P2 | **Regex H1 stripping:** shell removes the sub-page `<h1 class="ch-title">` via `preg_replace` — breaks on attribute order/extra classes; fragile view contract. | 03 |
| F-COD-05 | P2 | **mysqli shim dominance:** most pages still use `db()->query()/bind_param` (shim over PDO). `AGENT.md` mandates `pdo()` for new code but there is no burn-down plan/metric. | 03 |
| F-COD-06 | P2 | **Legacy 404 markup:** `index.php` 404 branch echoes `<main class="container py-5">` (Bootstrap classes that no longer exist) nested inside the header's `<main>` → invalid double-`<main>`, unstyled 404. | 03 / 06 |
| F-COD-07 | P3 | `konfiguration()` loads the full config table per request (static cache) — acceptable at this scale; document as accepted decision, do not "optimize". | — |


### 3.3 Design / UI / UX

| ID | Sev | Finding (evidence) | Fix in |
|---|---|---|---|
| F-DES-01 | **P1** | **Token violations -> contrast collapse:** `cinehaus.css` Rev. 41 block hardcodes light-theme hexes on the dark theme: `.ch-kpi{background:#f4f7fb}` with inherited text `--ch-color-text:#eef1f8` -> **near-white text on near-white tiles (unreadable KPIs)**; `.ch-panel-nav__link:hover{background:#eef2f7}`, `.is-active{background:#1f6feb}` (off-brand blue vs brand red), group labels `#666` on `#141926` (fails WCAG AA). Violates `tokens.css` header rule "einzige Stelle mit Farbwerten". | 05 / 06 |
| F-DES-02 | P2 | **Duplicate `.ch-container--full`:** defined in BOTH `layout.css` (width/padding) and `cinehaus.css` (flex/min-height) -> split ownership, cascade-order dependency. Panel styles live in the import entry file instead of `components.css`. | 05 |
| F-DES-03 | P2 | **Dead legacy stylesheet:** `assets/css/style.css` (302 lines, "Filmpalast KinoX", Bootstrap-5 theme, `--kp-*` vars) is referenced by NO PHP file (grep verified) -> dead code from the school project. | 05 |
| F-DES-04 | P2 | **Inline styles:** `style=` counts (measured): `admin_system.php` 14, `admin_statistics.php` 11, `admin_panel.php` 6, shell 8, `home.php` 4 -> bypasses tokens, blocks CSP tightening. | 05 / 06 |
| F-DES-05 | P3 | `--ch-header-h` consumed in `cinehaus.css` (`calc(100dvh - var(--ch-header-h,4rem))`) but never defined -> always fallback; header logo is 88px tall, so 4rem understates -> dead space/overlap risk (Rev. 38 FR-3). | 05 / 06 |
| F-DES-06 | P1 | **Rev. 38 acceptance unmet in practice:** FR-1/FR-3 can never pass while F-COD-01 fatals every embedded route; re-run the full section 3 checklist of `requirement_rev38...md` after 03+05+06. | 06 |

### 3.4 Documentation

| ID | Sev | Finding | Fix in |
|---|---|---|---|
| F-DOC-01 | P2 | `requirement_rev25/26/27/28/29` headers still say "In implementation" although delivered (status drift). | 09 |
| F-DOC-02 | P3 | Folder typo `docs/00_future_project/arcive/` (3 historical audit docs). | 09 |
| F-DOC-03 | P2 | Topic duplication: `CODE_GUIDELINES.md` vs `CODING_GUIDELINES.md`; `DESIGN_SYSTEM.md` vs `02_architecture_and_design/04_design_system.md`; `ARCHITECTURE.md` (root) vs `flach/ARCHITECTURE.md` vs `01_system_overview.md`. Precedence exists (`GUIDELINES.md` section 1) but content drifts. | 09 |
| F-DOC-04 | P2 | `AGENT.md` drift: "47 route files" vs 48 files in `pages/` (incl. partial `_snack_form_fields.php`); no panel-shell variable contract; no model-pipeline governance; smoke default URL still legacy path. | 09 |
| F-DOC-05 | P3 | `docs/README.md` counts stale (12 vs 13 requirement files; 00_future folder content changed). `current_state.md` has two chapters numbered "3q". | 09 / status update |

## 4. Target architecture (normative rules)

### 4.1 Layer contract (enforced in review + `tools/code_audit.py` extensions)

| Layer | Allowed to call | Forbidden |
|---|---|---|
| `kino/index.php` (router) | includes, auth, i18n, security, page/shell include | SQL, HTML beyond the 404 fragment |
| `kino/pages/*.php` (controller+view) | `pdo()`, includes-services, `e()/__t()/icon()`, `csrf_*`, `requireRecht/requireRolle` | direct `new PDO`, `curl_*` to integrations (must go through clients), reading `$_ENV` for secrets, defining global layout markup (`<html>/<head>/<main>`) |
| `kino/includes/*` (services) | `pdo()`, other services, `integration_guard()` | emitting HTML (except pure render helpers `icon()`, `saal_farbchip()`, widget partials), `exit`/`header()` (except auth/security), page includes |
| `kino/includes/*_client.php`, bridges | HTTP via stdlib, `integration_guard()` first line | throwing across the boundary -- always `['ok','data','error']` |
| `kino/db.php` | PDO only | business logic; new shim callers |
| `tools/*.py` | docker CLI via `stack_executor` only | docker SDK/socket mount (Rev. 39 invariant, keep) |

**Panel-shell variable contract (new, fixes F-COD-01 class of bugs):** the router owns `$roh`, `$aktiv`, `$inAdminShell`, `$panelAktiv`; the shell owns `$adminGruppen` (from `admin_nav.php`) and `$dockerWidgetData` (from the shared widget partial). Sub-pages receive `$inAdminShell` and MUST render their `<h1>` only when it is empty/false. No include may read a variable it does not declare or receive -- review checklist item.

### 4.2 Data contract

- One schema file `kino/sql/cinehausdb.sql` (idempotent, guarded ALTERs) -- never a second migration file (`AGENT.md` section 9).
- **DB identity is owned by the stack, not the schema:** MariaDB container env (`MARIADB_USER/PASSWORD/DATABASE`) creates the app account on first boot; `bin/db-sync-credentials.sh` (new, file 01) reconciles existing volumes with `.env`. `grants_cinehaus_app.sql` stays the host-LAMP path only.
- DML-only app user; DDL exclusively via root import (`05_cinehausdb.sh`, `db-ensure-schema.sh`, host `sudo mariadb`).

### 4.3 Design contract

- `tokens.css` is the ONLY color/space/radius source. Components (incl. panel/KPI) use `var(--ch-*)` exclusively; lint gate: no `#[0-9a-f]{3,6}` in `components.css`/`cinehaus.css` (exceptions: none; move values into tokens).
- Ownership: `layout.css` = container/grid incl. the single `.ch-container--full`; `components.css` = all `ch-*` components incl. panel/topbar/KPI; `cinehaus.css` = import chain + nothing else.
- Dark theme is canonical; every text/background pair must pass WCAG AA (4.5:1). Active state uses `--ch-color-accent`, not ad-hoc blue.
- `--ch-header-h` defined in `tokens.css` (measured header height incl. 88px logo) and consumed by full-height layouts.

### 4.4 Infrastructure contract (dev/prod parity)

| Aspect | Dev (`docker/dev`) | Prod (root compose) | Rule |
|---|---|---|---|
| DB identity | `MARIADB_USER/PASSWORD` from `.env` | **same mechanism** (F-INF-01 fix) | identical env names |
| Schema import | `initdb/05_cinehausdb.sh` + `db-ensure-schema.sh` | single-file ro-mount `10-cinehausdb.sql` + ensure-script | same SQL artifact |
| Ports | loopback 8081/8082/8080/8085, sims 8181-8184 | loopback 8090 | no LAN exposure dev |
| Networks | `ch_core` internal, `ch_edge`, external `cinehaus_integration` | `ch_core` internal, `ch_edge` | DB never published |
| Secrets | `docker/dev/.env` only | root `.env` only | never global OS env |
| Runtime writes | uid 33 writable (NFS caveat file 02) | image-owned dirs | receipts/backups protected |
| Control | Control Center/CLI only; proxy read-only | no proxy required | Rev. 41 contract |

### 4.5 Quality gates (unchanged + additions)

1. `php -l` / `bash -n` / `python3 -m py_compile` on touched files.
2. `python3 tools/code_audit.py` exit 0 (extend: token-lint rule file 05, panel-contract rule file 03).
3. `bash tests/smoke.sh http://localhost:8081` >= baseline 47/49 (2 known seat-data deviations -- do NOT "fix" without client decision).
4. `bash tests/e2e_core_only.sh` (S0: core with ALL integrations OFF) and `bash tests/e2e_rbac.sh` green.
5. NEW: `bash tests/e2e_admin_shell.sh` (file 07) -- every shell route returns 200 with panel markup, no TypeError.

6. NEW: `bash docker/dev/bin/db-ensure-schema.sh` idempotent + credential sync verified (file 01).

### 3.3 Design / UI / UX

| ID | Sev | Finding (evidence) | Fix in |
|---|---|---|---|
| F-DES-01 | **P1** | **Token violations → contrast collapse:** `cinehaus.css` Rev. 41 block hardcodes light-theme hexes on the dark theme: `.ch-kpi{background:#f4f7fb}` with inherited text `--ch-color-text:#eef1f8` → **near-white text on near-white tiles (unreadable KPIs)**; `.ch-panel-nav__link:hover{background:#eef2f7}`, `.is-active{background:#1f6feb}` (off-brand blue vs brand red), group labels `#666` on `#141926` (fails WCAG AA). Violates `tokens.css` header rule "einzige Stelle mit Farbwerten". | 05 / 06 |
| F-DES-02 | P2 | **Duplicate `.ch-container--full`:** defined in BOTH `layout.css` (width/padding) and `cinehaus.css` (flex/min-height) — split ownership, cascade-order dependency. Panel styles live in the import entry file instead of `components.css`. | 05 |
| F-DES-03 | P2 | **Dead legacy stylesheet:** `assets/css/style.css` (302 lines, "Filmpalast KinoX", Bootstrap-5 theme, `--kp-*` vars) is referenced by NO PHP file (grep verified) — dead code from the school project. | 05 |
| F-DES-04 | P2 | **Inline styles:** `style=` counts (measured): `admin_system.php` 14, `admin_statistics.php` 11, `admin_panel.php` 6, shell 8, `home.php` 4 … → bypasses tokens, blocks CSP tightening. | 05 / 06 |
| F-DES-05 | P3 | `--ch-header-h` consumed in `cinehaus.css` (`calc(100dvh - var(--ch-header-h,4rem))`) but never defined → always fallback; header logo is 88px tall, so 4rem understates → dead space/overlap risk (Rev. 38 FR-3). | 05 / 06 |
| F-DES-06 | P1 | **Rev. 38 acceptance unmet in practice:** FR-1/FR-3 can never pass while F-COD-01 fatals every embedded route; re-run the full §3 checklist of `requirement_rev38…md` after 03+05+06. | 06 |

### 3.4 Documentation

| ID | Sev | Finding | Fix in |
|---|---|---|---|
| F-DOC-01 | P2 | `requirement_rev25/26/27/28/29` headers still say "In implementation" although delivered (status drift). | 09 |

## 4. Target architecture (normative rules)

### 4.1 Layer contract (enforced in review + `tools/code_audit.py` extensions)

| Layer | Allowed to call | Forbidden |
|---|---|---|
| `kino/index.php` (router) | includes, auth, i18n, security, page/shell include | SQL, HTML beyond the 404 fragment |
| `kino/pages/*.php` (controller+view) | `pdo()`, includes-services, `e()/__t()/icon()`, `csrf_*`, `requireRecht/requireRolle` | direct `new PDO`, `curl_*` to integrations (must go through clients), reading `$_ENV` for secrets, defining global layout markup (`<html>/<head>/<main>`) |
| `kino/includes/*` (services) | `pdo()`, other services, `integration_guard()` | emitting HTML (except pure render helpers `icon()`, `saal_farbchip()`, widget partials), `exit`/`header()` (except auth/security), page includes |
| `kino/includes/*_client.php`, bridges | HTTP via stdlib, `integration_guard()` first line | throwing across the boundary — always `['ok','data','error']` |
| `kino/db.php` | PDO only | business logic; new shim callers |
| `tools/*.py` | docker CLI via `stack_executor` only | docker SDK/socket mount (Rev. 39 invariant, keep) |

**Panel-shell variable contract (new, fixes F-COD-01 class of bugs):** the router owns `$roh`, `$aktiv`, `$inAdminShell`, `$panelAktiv`; the shell owns `$adminGruppen` (from `admin_nav.php`) and `$dockerWidgetData` (from the shared widget partial). Sub-pages receive `$inAdminShell` and MUST render their `<h1>` only when it is empty/false. No include may read a variable it does not declare or receive — review checklist item.

| F-DOC-02 | P3 | Folder typo `docs/00_future_project/arcive/` (3 historical audit docs). | 09 |
| F-DOC-03 | P2 | Topic duplication: `CODE_GUIDELINES.md` vs `CODING_GUIDELINES.md`; `DESIGN_SYSTEM.md` vs `02_architecture_and_design/04_design_system.md`; `ARCHITECTURE.md` (root) vs `flach/ARCHITECTURE.md` vs `01_system_overview.md`. Precedence exists (`GUIDELINES.md` §1) but content drifts. | 09 |
| F-DOC-04 | P2 | `AGENT.md` drift: "47 route files" vs 48 files in `pages/` (incl. partial `_snack_form_fields.php`); no panel-shell variable contract; no model-pipeline governance; smoke default URL still legacy path. | 09 |
| F-DOC-05 | P3 | `docs/README.md` counts stale (12 vs 13 requirement files; 00_future folder content changed). `current_state.md` has two chapters numbered "3q". | 09 / status update |


### 4.2 Data contract

- One schema file `kino/sql/cinehausdb.sql` (idempotent, guarded ALTERs) — never a second migration file (`AGENT.md` §9).
- **DB identity is owned by the stack, not the schema:** MariaDB container env (`MARIADB_USER/PASSWORD/DATABASE`) creates the app account on first boot; `bin/db-sync-credentials.sh` (new, file 01) reconciles existing volumes with `.env`. `grants_cinehaus_app.sql` stays the host-LAMP path only.
- DML-only app user; DDL exclusively via root import (`05_cinehausdb.sh`, `db-ensure-schema.sh`, host `sudo mariadb`).

### 4.3 Design contract

- `tokens.css` is the ONLY color/space/radius source. Components (incl. panel/KPI) use `var(--ch-*)` exclusively; lint gate: no `#[0-9a-f]{3,6}` in `components.css`/`cinehaus.css` (exceptions: none; move values into tokens).
- Ownership: `layout.css` = container/grid incl. the single `.ch-container--full`; `components.css` = all `ch-*` components incl. panel/topbar/KPI; `cinehaus.css` = import chain + nothing else.
- Dark theme is canonical; every text/background pair must pass WCAG AA (4.5:1). Active state uses `--ch-color-accent`, not ad-hoc blue.
- `--ch-header-h` defined in `tokens.css` (measured header height incl. 88px logo) and consumed by full-height layouts.

### 4.4 Infrastructure contract (dev/prod parity)

| Aspect | Dev (`docker/dev`) | Prod (root compose) | Rule |
|---|---|---|---|
| DB identity | `MARIADB_USER/PASSWORD` from `.env` | **same mechanism** (F-INF-01 fix) | identical env names |
| Schema import | `initdb/05_cinehausdb.sh` + `db-ensure-schema.sh` | single-file ro-mount `10-cinehausdb.sql` + ensure-script | same SQL artifact |
| Ports | loopback 8081/8082/8080/8085, sims 8181–8184 | loopback 8090 | no LAN exposure dev |
| Networks | `ch_core` internal, `ch_edge`, external `cinehaus_integration` | `ch_core` internal, `ch_edge` | DB never published |
| Secrets | `docker/dev/.env` only | root `.env` only | never global OS env |
| Runtime writes | uid 33 writable (NFS caveat file 02) | image-owned dirs | receipts/backups protected |
| Control | Control Center/CLI only; proxy read-only | no proxy required | Rev. 41 contract |

### 4.5 Quality gates (unchanged + additions)

1. `php -l` / `bash -n` / `python3 -m py_compile` on touched files.
2. `python3 tools/code_audit.py` exit 0 (extend: token-lint rule file 05, panel-contract rule file 03).
3. `bash tests/smoke.sh http://localhost:8081` ≥ baseline 47/49 (2 known seat-data deviations — do NOT "fix" without client decision).
4. `bash tests/e2e_core_only.sh` (S0: core with ALL integrations OFF) and `bash tests/e2e_rbac.sh` green.
5. NEW: `bash tests/e2e_admin_shell.sh` (file 07) — every shell route returns 200 with panel markup, no TypeError.
6. NEW: `bash docker/dev/bin/db-ensure-schema.sh` idempotent + credential sync verified (file 01).

## 5. Explicit non-goals (guardrails for implementation models)

- No framework, Composer, npm, CDN, build step; no new top-level folder; no second SQL file.
- No rewrite of the booking/payment flows; no "fixing" the 2 known smoke seat-data deviations.
- No write endpoints on the Docker proxy (Rev. 41 read-only contract is binding).
- No renaming of routes/files without alias in `index.php` + index update.
- German DB identifiers and German admin UI stay (deliberate convention); public UI strings via `__t('DE','EN')`.
