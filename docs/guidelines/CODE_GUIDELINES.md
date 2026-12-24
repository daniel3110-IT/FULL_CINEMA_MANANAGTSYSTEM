# CODE_GUIDELINES.md – Structure, standards, patterns & workflow

> **Status:** code analysis Rev. 39 (December 2026). The binding basis remains
> `docs/02_architecture_and_design/07_code_style_guide.md` (single source of truth for style);
> the compact agent summary is [`CODING_GUIDELINES.md`](CODING_GUIDELINES.md);
> behaviour rules live in [`../../AGENT.md`](../../AGENT.md) §6/§8. This document (long form)
> summarises the **actually lived** state, explains *where* new code belongs,
> and explicitly marks deviations as well as **recommendations**.
> **Translation:** English version completed Rev. 65 (21.12.2026).

---

## 1. Project & folder structure

### 1.1 Directory tree (cleaned, without binary assets)

```text
FULL_CINEMA_MANANAGTSYSTEM/
├── AGENT.md                    operating cheat sheet for AI agents (commands, DoD)
├── README.md                   entry point, feature history Rev. 11–39
├── LICENSE                     MIT
├── .editorconfig               UTF-8, LF, 4 spaces (2 for yml/json/md)
├── phpcs.xml.dist              PSR-12, 120 characters
├── ruff.toml                   Python lint (tools/, dev_and_test/tests/)
├── .env.example                root secrets template (committed)
├── Dockerfile                  prod image (php:8.5-apache)
├── docker-compose.yml          prod stack (web :8090 + db)
├── test_credentials.md         fictional demo/simulator data ONLY (committed)
│
├── app/                       ★ DocumentRoot of the web app
│   ├── index.php               front controller (enum Seite, alias map, layout)
│   ├── db.php                  PDO singleton, mysqli shim, e(), csrf_*, seite(), konfiguration(), icon()
│   ├── config.php              .env loader + config array (secret-free)
│   ├── receipt_preview.php     PDF viewer (mgmt, whitelist)
│   ├── api/                    index.php (REST v1), ai.php (concierge), openapi.yaml, docs/
│   ├── includes/               domain and infrastructure modules (see 1.2)
│   ├── pages/                  one file per route (public + admin_*)
│   ├── cli/                    seeds, cron jobs, ops (PHP_SAPI=cli only)
│   ├── tools/                  generators & fetchers (posters, halls, icons, images)
│   ├── sql/                    cinehausdb.sql (THE schema file) + SQL seeds + grants
│   ├── knowledge/              Markdown knowledge base for RAG
│   ├── assets/                 css/, js/, fonts/, img/ (icons, halls, poster, content …)
│   └── backups/                runtime dumps (should be ignored, see finding S-3)
│
├── docker/
│   ├── apache-vhost.conf       prod vhost
│   ├── local-apache/           host LAMP vhost template (SetEnv per developer)
│   └── dev/                    dev stack: docker-compose.yml, apache/, initdb/, ldap/, bin/ (Rev. 49: mailcow/ removed)
│
├── dev_and_test/simulations/                ephemeral mock containers (paypal, stripe, credit_card, mail, _common)
├── tools/                      host tooling Python: control GUI, docker_proxy, stack_model/executor, code_audit
├── dev_and_test/tests/                      smoke.sh, e2e_*.sh, api_smoke.php, test_stack_model.py, seeds/probes
└── docs/                       00_future_project … 05_openapi, flach/, legacy/, blueprint/
```

### 1.2 Responsibilities of the `app/` layers

```mermaid
flowchart TB
    R["pages/*.php<br/>controller + view per route"] --> I["includes/*.php<br/>domain logic & clients"]
    API["api/*.php<br/>JSON router"] --> I
    C["cli/*.php<br/>batch/seeds"] --> I
    I --> D["db.php<br/>pdo() / db() / helpers"]
    D --> CFG["config.php (.env)"]
    I -.->|"guard only"| X["external services"]
```

| Folder | Content | Rule |
|---|---|---|
| `app/pages/` | **one** file per route, filename = enum value (`admin_films.php` ↔ `'admin_films'`) | reads input, calls includes, renders HTML with `ch-*`; admin pages start with `requireRolle('mgmt')`; partials with `_` prefix (`_snack_form_fields.php`) |
| `app/includes/` | reusable functions/classes (auth, i18n, security, integrations, secrets, payments, mail, receipt, pdf, numbers, voucher, snacks, members, poster, rss, webhooks, ai, rag, bridges, clients, header/footer) | no output except `header.php`/`footer.php`; external calls only with `integration_guard()` |
| `app/api/` | stateless JSON endpoints | no layout, uniform error format, token from env |
| `app/cli/` | seeds, cron, ops | header: `if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }` |
| `app/tools/` | generators (idempotent) | generated files are committed |
| `app/sql/` | `cinehausdb.sql` + SQL seeds | **no** new migration files |
| `tools/` (root) | Python host tools | stdlib + `customtkinter`, no Docker SDK |

### 1.3 Where does new code go? (decision table)

| I want to … | File(s) | Also adjust |
|---|---|---|
| add a **new public page** | `app/pages/<route>.php` | `enum Seite` + `titel()` in `index.php`; nav in `header.php`/`footer.php`; `dev_and_test/tests/smoke.sh` |
| add a **new admin page** | `app/pages/admin_<topic>.php` with `requireRolle('mgmt')` | enum, admin group in `header.php`, possibly `seiten_recht_map()` + `RolleRecht`, `admin_panel.php` |
| add **domain logic** (price, discount, number …) | `app/includes/<domain>.php` | `require_once` from the page |
| add a **client for an external service** | `app/includes/<service>_client.php` (`final class`) | flag in `integrations.php` docs, `integrations.example.json`, `dev_and_test/tools_dev/stack_registry.json` |
| add a **REST endpoint** | new `case` in `app/api/index.php` | `app/api/openapi.yaml`, `05_api_documentation.md`, `api/docs/` |
| add a **table/column** | `app/sql/cinehausdb.sql` (`CREATE TABLE IF NOT EXISTS` or guarded ALTER) | `02_data_model.md`, seeder |
| add **test data** | `app/cli/seed_<topic>.php` with a fixed ID band | entry in `seed_all.php` |
| add a **cron job** | `app/cli/<job>.php` | cron example in the file header, `AGENT.md` |
| add a **UI component** | `app/assets/css/components.css` (tokens only) | `DESIGN_SYSTEM.md` |
| add **JS behaviour** | `app/assets/js/<module>.js` as ES module `export function xInit(root = document)` | import in `cinehaus.js` |
| add an **icon** | definition in `app/tools/icon_generator.php`, then run it | commit `icons.json`/`sprite.svg` |
| add a **new requirement** | `docs/00_future_project/requirement_<topic>.md` | after implementation → `01_project_requirements/requirement_revN_<topic>.md` + `docs/README.md` |

---

## 2. Coding standards & naming conventions

### 2.1 Shared rules (all languages, enforced via `.editorconfig`)

| Rule | Value |
|---|---|
| Encoding / line ending | UTF-8, LF, final newline, no trailing whitespace |
| Indentation | 4 spaces (PHP, Python, shell, conf, ini); 2 spaces for YAML/JSON/Markdown; tabs only in the `Makefile` |
| Line length | ≤ 120 characters (`phpcs.xml.dist`, `ruff.toml`) |
| Dependencies | only PHP stdlib/extensions, Python stdlib + `customtkinter`, **no CDNs** |
| Secrets | via env only (`.env`, `dev_and_test/docker_dev/.env`); never in code, SQL, LDIF, docs (exception: fictional values in `test_credentials.md`) |

### 2.2 Language of identifiers (historically grown)

| Element | Convention | Examples from the code |
|---|---|---|
| DB tables/columns | **German, PascalCase, frozen** | `Auffuehrung`, `Res_beinh_Platz`, `GesamtPreis`, `ID_Benutzer` |
| Files & routes | **English, snake_case** (since Rev. 30.1/30.2) | `seating_chart.php`, `admin_employees.php`; old DE URLs via alias map |
| Enum cases (`Seite`) | German, PascalCase | `Kinoprogramm = 'program'`, `AdminMitarbeiter = 'admin_employees'` |
| PHP functions | snake_case, mostly **German**, module prefix | `zahlung_offline_modus()`, `rag_artikel_indexieren()`, `i18n_sprache()`, `sec_heads_anwenden()` |
| Guard functions | camelCase with `require` prefix | `requireRolle()`, `requireRecht()` |
| PHP classes | `final class`, PascalCase, **English** | `LlmBridge`, `ImageBridge`, `LdapClient`, `NextcloudClient`, `DockerProxyClient`, `PdfWriter` |
| Class constants | UPPER_SNAKE | `PROVIDER_LMSTUDIO`, `HEALTH_TTL_SECONDS` |
| Variables | camelCase, mixed DE/EN | `$auffuehrungId`, `$gueltigeSitze`, `$tokenEnv` |
| Config keys | snake_case, German, per-area prefix | `ki_endpoint`, `mitglied_rabatt_prozent`, `security_csp_aktiv` |
| Env variables | UPPER_SNAKE, prefix `KINO_` / `CINEHAUS_` | `KINO_DB_PASS`, `CINEHAUS_INTEGRATION_LDAP` |
| Permissions (RBAC) | English, `area.action` | `films.manage`, `bookings.view`, `receipts.preview` |
| CSS | `ch-` + BEM, state `is-*` | `ch-nav__link is-active`, `ch-btn--primary` |
| JS modules | `xxxInit(root = document)`, `data-*` hooks | `menuInit`, `[data-modal-open]` |
| Python | PEP 8 / ruff, type hints, `from __future__ import annotations` | `StackModel`, `test_stack_model.py` |
| New UI texts | English as 2nd argument: `__t('Deutsch', 'English')`; admin UI stays German | `__t('Programm', 'Program')` |

> **Rule for new code:** new classes/files/routes/permissions **English**; new functions may
> follow the German neighbour code (style guide §1). Never rename DB identifiers.

### 2.3 Typing

**PHP** – every new file starts with:

```php
<?php
declare(strict_types=1);
```

- Scalar parameter/return types everywhere (`function seite(string $name, array $params = []): string`).
- Nullable explicit (`?array`, `?string`), `never` for terminating functions (`api_out(): never`).
- PHP 8 features actively used: backed `enum` (`Seite`), `match`, `readonly` promotion
  (`public readonly PDO $pdo`), first-class closures, `str_contains/str_starts_with`, named args sparingly.
- **Array shapes** in docblocks instead of DTO classes:

```php
/** @return array{ok:bool,reply:string,provider:string,model:string,error:string} */
public function chat(array $messages, string $model = ''): array
```

**Python** – type hints on all public functions, `from __future__ import annotations`,
target `py311` (ruff). **JavaScript** – no TypeScript; JSDoc header comment per module.

### 2.4 SQL style

- Keywords UPPER CASE, one clause per line, identifiers in backticks for special characters/umlauts
  (`` `Schlüssel` ``).
- **Prepared statements only** with `?` placeholders; never interpolate values into SQL.
  Whitelist-like exception: table/column names in `numbers.php` come only from code constants.
- Seeds: `INSERT IGNORE` with explicit IDs in documented bands (e.g. users 100–105,
  bookings 9001–9099, news 6001–6007).
- Schema change = guarded ALTER in `cinehausdb.sql`:

```sql
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND COLUMN_NAME = 'GesamtPreis') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `GesamtPreis` decimal(8,2) NULL AFTER `Status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
```

### 2.5 Shell & YAML

- Shebang `#!/usr/bin/env bash` + `set -euo pipefail`, quote every variable.
- `docker compose`: global options **before** the subcommand (`docker compose --profile tools up -d`).
- Compose: pinned tags (no `:latest`), ports on `127.0.0.1`, anchors for repeated blocks.

### 2.6 Comments & revision markers

Every change carries a **revision marker** in the comment (`// Rev. 39 (F-02): …`), matching
README highlights and `current_state.md`. File docblocks explain purpose, rules and usage.
**Recommendation:** do not let revision history in comments grow further — Git history +
CHANGELOG take over; comments should explain the *why*.

---

## 3. Architecture patterns & best practices

### 3.1 Request pattern of a page (controller + view in one file)

```php
<?php
declare(strict_types=1);
requireRolle('mgmt');                                // 1. access (admin)

$fehler = [];                                        // 2. state
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);       // 3. CSRF
    $titel = trim((string)($_POST['titel'] ?? ''));  // 4. validation
    if ($titel === '' || mb_strlen($titel) > 110) {
        $fehler[] = 'Bitte einen Titel (max. 110 Zeichen) angeben.';
    }
    if ($fehler === []) {
        pdo()->prepare('UPDATE Film SET Titel = ? WHERE ID_Film = ?')
             ->execute([$titel, $id]);              // 5. persistence (new code: pdo())
        audit('film_geaendert', 'Film#' . $id, $titel); // 6. audit
        umleitung(seite('admin_films', ['ok' => 1])); // 7. PRG
    }
}
?>
<h1 class="ch-title"><?= e($titelSeite) ?></h1>        <!-- 8. output only with e() -->
```

This pattern is derived from `login.php`, `seats.php` and the `admin_*` pages; step 5 shows the
**target variant** (`pdo()`), which the style guide prescribes for new code.

### 3.2 Dependency management instead of dependency injection

There is no DI container. Dependencies are resolved via:

| Mechanism | Example | Purpose |
|---|---|---|
| `require_once` at the file top | `require_once __DIR__ . '/../includes/voucher.php';` | load module |
| request singletons via `static` | `db_verbindung_herstellen()`, `konfiguration()`, `benutzer()` | exactly one connection/query per request |
| constructor reads env | `new LlmBridge()` → `KINO_LLM_*`; `new DockerProxyClient()` → `DOCKER_PROXY_*` | configuration without parameter chains |
| DB-first, env fallback | `ki_config('ki_endpoint')` before `KINO_LLM_BASE_URL` | admin panel beats env |
| `function_exists()` switches | `LlmBridge` uses `ki_config()` only when loaded | loose coupling between modules |

**Recommendation:** clients should accept their configuration optionally as a constructor argument
(`new LlmBridge(?array $chain = null)`) so they are testable without env.

### 3.3 State management

| State | Location | Access |
|---|---|---|
| Login, role, activity | `$_SESSION['benutzer_id']`, `['rolle']`, `['letzter_aktivitaet']` | only via `benutzer()`, `benutzer_eingeloggt()`, `hat_rolle()` |
| CSRF | `$_SESSION['csrf_token']` | `csrf_token()` / `csrf_verify()` |
| Language | `$_SESSION['sprache']` + cookie `cinehaus_sprache` | `i18n_sprache()`, `i18n_sprache_setzen()` |
| Redirect after login | `$_SESSION['redirect_nach_login']` | `redirect_nach_login_merken()` / `redirect_nach_login()` |
| System settings | table `Konfiguration` | `konfiguration($key, $default)` (cached per request) |
| Integrations | `integrations.json` → env → default OFF | `integration_enabled()`, `integration_guard()`, `integration_source()` |
| Current route (for RBAC) | `$GLOBALS['CINEHAUS_SEITE']` | `seiten_recht_aktuell()` |
| Client UI | DOM classes/attributes, `localStorage` (consent only) | ES modules |

**Rule:** no new superglobals or `$GLOBALS` entries; new settings belong as keys in
`Konfiguration` (with an `INSERT IGNORE` default in `cinehausdb.sql`).

### 3.4 External API calls – the "client contract" pattern

All clients for external systems follow the same contract since Rev. 39
(style guide §2: "clients … never throw"):

```php
// return shape of every client
/** @return array{ok:bool,data:mixed,error:string} */
public function gruppen(): array
{
    if ($off = integration_guard('ldap')) {   // 1. flag OFF → immediately, without network
        return $off;
    }
    // 2. short connect timeout, 3. errors only to error_log, 4. structured response
}
```

| Rule | Implementation in code |
|---|---|
| No network when integration is off | `integration_guard('name')` at the method start |
| Short timeouts | LLM connect 3 s, health 2–3 s, payment 6 s, webhook 15 s |
| Never throw | `LlmBridge::fail()`, `DockerProxyClient` → `['ok'=>false,…]` |
| Fallback chain | LLM: admin → env → LM Studio → Ollama → cloud; image: A1111 → ComfyUI → Pollinations → SVG |
| Degradation in the UI | chat widget disappears; payment → `offline`; mail → `MailOutbox`; RSS → regex parser |
| Secrets | from env or `secret_entschluesseln()`; never log |

### 3.5 Error handling

| Level | Pattern | Example |
|---|---|---|
| DB | `PDO::ERRMODE_EXCEPTION`; connection failure → `error_log` + generic 500 message | `db_verbindung_herstellen()` |
| Business errors | collect in `$fehler[]`, display as `.ch-alert--error` | `seats.php`, `login.php` |
| Transactions | `begin_transaction()` → `commit()`; `RuntimeException`/`PDOException` → `rollback()`; code 1062 → user message | `seats.php` |
| Post-commit side effects | must never break the main action | `beleg_nach_buchung()` returns `['fehler' => …]`, `audit()` catches `PDOException` |
| Optional tables | `try { … } catch (PDOException) { default }` or `catch (Throwable)` | `konfiguration()`, `rechte_laden()`, API rate limit |
| HTTP status | 400 invalid input, 401 token, 403 role, 404 route, 405 method, 422 validation, 429 limit, 503 service off | `api/index.php`, `chat_endpoint.php` |
| JSON error format | REST: `{fehler, code}`; AI API: `{error:{message, code}}`; chat: `{fehler}` | – |

> **Finding:** three different JSON error formats. **Recommendation:** unify to one format
> for v2 (RFC 9457 `application/problem+json`).

### 3.6 Logging & audit

| Channel | Content | Destination |
|---|---|---|
| `error_log()` | technical details (DB, LLM, webhook, secrets emergency mode) with prefix `[LlmBridge]`, `[secrets]`, `CINEHAUS …` | dev: `/proc/self/fd/2` → `docker compose logs web`; LAMP: Apache error log |
| `audit()` → `AenderungsLog` | business changes (login, settings, CRUD) | DB, visible in admin |
| `KiLog` | AI calls (purpose `chat`/`embed`/`playground`) | DB |
| `ApiZugriff`, `WebhookLog`, `MailOutbox` | integration logs | DB |

Rule: **never** log passwords, tokens, API keys or complete personal payloads.

### 3.7 Security checklist per change (from AGENT.md §6 + CODING_GUIDELINES.md §6)

- [ ] Output of dynamic values only with `e()`
- [ ] POST forms with `csrf_token` hidden field + `csrf_verify()`
- [ ] Protected pages start with `requireRolle()` or `requireRecht()`
- [ ] Data changes logged via `audit()`
- [ ] SQL only with prepared statements, new code with `pdo()`
- [ ] Prices/discounts computed server-side, never taken from the request
- [ ] External calls behind `integration_guard()` with timeout
- [ ] No secrets in code/docs/tests, env names only
- [ ] Redirect targets validated against `Seite::tryFrom()`

---

## 4. Git & testing workflow

### 4.1 Branching (as-is)

- There is **one** branch `master` plus remote `origin/master`; integration via
  merge commits (`Merge remote-tracking branch 'origin/master'`).
- No feature branches, no tags per revision, no branch protection visible.
- **Recommendation (target):** trunk-based with short-lived branches

```mermaid
gitGraph
    commit id: "rev39 baseline"
    branch feat/rev40-chat-suggestions
    checkout feat/rev40-chat-suggestions
    commit id: "rev40(T-01): route chat_vorschlaege"
    commit id: "rev40(T-02): smoke test"
    checkout main
    merge feat/rev40-chat-suggestions tag: "rev40"
    branch fix/gitignore-inline-comments
    commit id: "rev40(S-02): fix .gitignore"
    checkout main
    merge fix/gitignore-inline-comments
```

| Branch prefix | Purpose |
|---|---|
| `feat/revNN-<topic>` | new requirement from `docs/00_future_project/` |
| `fix/<id>-<topic>` | bug fix (e.g. finding ID `S-2`, `F-02`) |
| `chore/…`, `docs/…` | tooling, docs |

### 4.2 Commit conventions

- **Prescribed** (style guide §7): `rev39(<TASK-ID>): <imperative title>` – one commit per task.
- **As-is:** the history does not follow it (`fixes`, `changes`, `redisinge docke systsm`).
- **Recommendation:** Conventional Commits with the revision as scope, enforced via a `commit-msg` hook:

```text
feat(rev40): add chat_vorschlaege route to Seite enum
fix(rev40/S-2): move inline comments out of .gitignore patterns
docs(rev40): add SYSTEM_INFRASTRUCTURE.md
```

### 4.3 Linting & formatting (gates)

| Language | Command | Configuration | Mandatory |
|---|---|---|---|
| PHP syntax | `find kino -name '*.php' -exec php -l {} \; \| grep -v 'No syntax errors'` | – | **yes** (AGENT.md DoD) |
| PHP style | `phpcs --standard=phpcs.xml.dist app/` | PSR-12, 120 characters, without `PSR1.Files.SideEffects`; exclude `backups/`, `receipts/`, `assets/` | recommended |
| Python | `ruff check tools tests` · `ruff format --check tools tests` · `python3 -m py_compile` | `ruff.toml` (E, F, W, I, B, UP, SIM; `py311`) | yes |
| Shell | `bash -n <script>` (shellcheck recommended) | – | yes |
| Compose | `docker compose config --quiet` | – | yes |
| Project rules | `python3 dev_and_test/tools_dev/code_audit.py [--strict]` | `strict_types`, tabs, > 120, `mysql_*`, `eval`, interpolated `query()`, `@` suppression, TODO/FIXME, secret patterns, `:latest`, forbidden Docker access | **yes** (exit 0) |
| Editor | `.editorconfig` | – | automatic |

### 4.4 Test strategy

```mermaid
flowchart LR
    U["Unit<br/>dev_and_test/tests/test_stack_model.py<br/>(python -m unittest)"] --> I["Integration / probes<br/>api_smoke.php, db_probe.py,<br/>db_diag.py, ldap_probe.php"]
    I --> S["Smoke (HTTP)<br/>dev_and_test/tests/smoke.sh – routes, 403/404,<br/>assets, seed verification"]
    S --> E["E2E gates<br/>e2e_core_only.sh (S0), e2e_rbac.sh,<br/>e2e_rev16.sh, e2e_rev23.sh, e2e_rev32.sh"]
```

| Test | Checks | Invocation | Baseline |
|---|---|---|---|
| `dev_and_test/tests/smoke.sh [BASE]` | status + marker of all routes, 403 for admin without login, 404, chat JSON, API without token 401/503, static assets, seed count (if `mariadb` client) | `bash dev_and_test/tests/smoke.sh http://localhost:8081` | **47/49** (2 known data deviations, do not "fix away") |
| `dev_and_test/tests/e2e_core_only.sh` | web+db only: no 5xx, no PHP error markers in HTML, **no** chat widget | `bash dev_and_test/tests/e2e_core_only.sh` | green |
| `dev_and_test/tests/e2e_rbac.sh` + `rbac_matrix.csv` | role × page matrix | `bash dev_and_test/tests/e2e_rbac.sh` | green |
| `dev_and_test/tests/e2e_rev16.sh`, `e2e_rev23.sh`, `e2e_rev32.sh` | login + admin pages, System→General (AI toggle, RSS CRUD), Rev. 32 features | `bash dev_and_test/tests/e2e_rev23.sh` | green |
| `dev_and_test/tests/api_smoke.php` | single REST endpoint with token | `php dev_and_test/tests/api_smoke.php "film&id=11"` | – |
| `dev_and_test/tests/test_stack_model.py` | Control Center logic (defaults, locked core services, dependency chains, presets, budget) | `python3 -m unittest tests.test_stack_model -v` | green |
| Seed helpers | `seed_testaccounts.py`, `seed_simulatedata.py` | – | – |

**Gaps (finding):** no PHP unit tests (no PHPUnit, since "no Composer"), no coverage
measurement, no CI, no JS tests, no browser automation; tests check HTML via `grep` for markers.
**Recommendation:** PHPUnit as PHAR (without Composer project dependency) for
`includes/` (prices, discounts, number ranges, `integrations.php`, `secrets.php`) and a
CI pipeline that runs the gates from 4.3 + `e2e_core_only.sh` against the dev stack.

### 4.5 Definition of Done (binding, from AGENT.md §8 + style guide §7)

1. `php -l` clean on all changed files (`bash -n` / `py_compile` for shell/Python).
2. Relevant test green (smoke baseline 47/49, E2E gates green).
3. Live check: `curl` of the affected route returns the expected status/marker.
4. `python3 dev_and_test/tools_dev/code_audit.py` exit 0.
5. Docs updated: README highlight, `docs/04_status_and_history/current_state.md`,
   `docs/README.md` index for new files, OpenAPI for API changes.
6. No real secrets outside `.env`; `test_credentials.md` stays strictly fictional.
7. `git diff --stat` stays within the task scope.

### 4.6 Known pitfalls (from AGENT.md §9/§10, verified)

| Pitfall | Note |
|---|---|
| Webroot is a copy | host LAMP serves `/var/www/html/RecodeKI_WebsieteKino`; after changes run `cp -a app/. <webroot>/app/` – the project folder is the source of truth |
| `simplexml` missing | `includes/rss.php` has a regex fallback |
| `seed_all.php` | jeder Seeder in eigenem Prozess (sonst „Cannot redeclare“) |
| News-Tabelle | Teil von `cinehausdb.sql`; Seite degradiert ohne Schema |
| `integrations.json` fehlt | Docker legt ein **Verzeichnis** an → immer `preflight.sh` zuerst |
| Demo-Passwörter | Policy Rev. 30.3 (11 Zeichen, gemischt) – Werte ausschließlich in `test_credentials.md` |



