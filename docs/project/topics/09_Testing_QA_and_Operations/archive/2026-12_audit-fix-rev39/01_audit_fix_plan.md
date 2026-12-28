# AUDIT_FIX_PLAN — CINEHAUS (Enterprise Audit, December 2026)

> **Status:** **IMPLEMENTED as Rev. 39** (December 2026). Execution record in §10.
> **Workflow:** per `docs/00_future_project/README.md`, move to
> `docs/project/requirements/requirement_revN_audit_fix.md` once implemented.
> **As-built architecture:** `docs/archive/architecture_v2/06_integration_decoupling_rev39.md`.
> **Companion files:** `PROJECT_MANAGEMENT_PLAN.md` (execution/WBS) ·
> `COST_CALCULATION.md` (Phase 2 token budget).

## 0. Scope, method & limitations

| Item | Value |
|---|---|
| Repository | `KI_CINEHAUS` (project root) |
| Audited revision | Rev. 35 (README) / Rev. 37–38 (compose & GUI comments) |
| Method | Static review of source, compose files, Dockerfiles, LDIF, seeders, docs |
| Key evidence | `docker-compose.yml`, `Dockerfile`, `docker/dev/docker-compose.yml`, `docker/dev/apache/Dockerfile`, `docker/dev/.env.example`, `docker/dev/initdb/*.sh`, `docker/dev/ldap/bootstrap/*.ldif`, `docker/dev/bin/nc-provision.sh`, `docker/dev/mailcow/*.md`, `tools/cinehaus_control_gui.py`, `tools/docker_proxy.py`, `tools/seed_infra.sh`, `kino/{config,db}.php`, `kino/includes/{auth,ldap_client,nextcloud_client,mail}.php`, `kino/pages/login.php`, `kino/cli/seed_*.php`, `kino/sql/cinehausdb.sql`, `docs/**` |
| **Limitation** | No containers were started during this audit (static analysis only). Findings tagged **[VERIFY]** must be confirmed with the given command before fixing. |

---

## 1. Executive Summary

### 1.1 Technical health score (expert panel, 1 = critical · 10 = exemplary)

| # | Expert role | Score | Key rationale |
|---|---|:-:|---|
| 1 | Security Architect | 6.0 | Strong basics (argon2id, CSRF, session hardening, `.env` policy, proxy token). Weak: LDAP **admin** bind reused by Nextcloud/Mailcow, plaintext LDAP `userPassword`, coturn published on all interfaces. |
| 2 | UI/UX & Interaction Designer | 6.5 | Control Center is clear (status colours, gauges, per-row actions). Gaps: toggles are **per profile, not per container**, default **OFF**, mixed DE/EN labels, no RAM-budget feedback. |
| 3 | System Architect | 6.0 | Good intent (core vs. profiles, Mailcow separate). Implicit network model (`*_default`), no integration registry, IAM split between DB and LDAP without a sync contract. |
| 4 | Senior Software Engineer | 6.5 | Consistent degradation pattern (`ok/data/error`). Mixed DE/EN identifiers, mysqli shim, no unit tests. |
| 5 | Frontend Engineer | 7.0 | Dependency-free design system, i18n `__t()`, no CDNs. |
| 6 | Backend Engineer | 6.5 | PDO + prepared statements + audit log. No LDAP login path. Role model is a 3-level enum. |
| 7 | Fullstack Engineer | 6.5 | Admin pages exist for LDAP/NC/Docker. Feature flags scattered across `Konfiguration` keys. |
| 8 | DevOps Architect | **5.0** | Prod compose mounts a **non-existent SQL file**. Port collisions. No dev log rotation, no explicit networks. Proxy `/up` bug. |
| 9 | Project Manager | 6.0 | Excellent revision discipline. Docs index lags (Rev. 33 vs. 38). |
| 10 | Documentation Specialist | 5.5 | Rich content but drifting (versions, paths, DB names). Bilingual despite the "English only" rule. **No style guide.** |
| 11 | QA & Test Automation | **4.5** | Shell smoke/e2e only (baseline 47/49), no PHPUnit, no CI, no stress data. |
| | **Overall (mean)** | **6.0 / 10** | **"Functional prototype — not yet reproducible-by-default."** |

### 1.2 Top findings (priority order)

| ID | Sev. | Finding | Evidence |
|---|---|---|---|
| F-01 | **Critical** | Root/prod compose mounts `./kino/sql/gesamt.sql`, which no longer exists (now `cinehausdb.sql`). Docker creates an **empty directory** at that path, so the first boot imports nothing. | `docker-compose.yml` L55 |
| F-02 | **Critical [VERIFY]** | `db.php` uses **PDO** (`mysql:` DSN), but both Dockerfiles install only `mysqli`. Official `php:*-apache` images don't ship `pdo_mysql`. Check: `docker exec cinehaus-web php -m \| grep -i pdo_mysql` | `Dockerfile` L7 · `docker/dev/apache/Dockerfile` L16 · `kino/db.php` L239 |
| F-03 | **High** | Host-port collisions: simulations paypal **8081** / stripe **8082** / credit_card **8083** vs. dev web **8081** / phpMyAdmin **8082** / Mailcow **8083**. Prod web **8080** collides with Nextcloud **8080**. | `simulations/README.md`, compose files |
| F-04 | **High** | `docker_proxy.py` `/up` builds `up -d --profile x`. `--profile` is a global flag, so Compose V2 fails with "unknown flag". The GUI already fixed this; the proxy did not. | `tools/docker_proxy.py` L223–226 |
| F-05 | **High** | Proxy binds to `127.0.0.1`, but containers call `host.docker.internal` (= bridge gateway IP, not loopback). So `admin_docker` in the Docker stack cannot reach the proxy. | `docker_proxy.py` L238 · `.env.example` `DOCKER_PROXY_URL` |
| F-06 | **High** | GUI has no per-container ON/OFF. `web`/`db` have no toggle, `ldap`+`lam` share one checkbox, every checkbox defaults to **False**, and Mailcow / simulations / LM Studio are absent. Proxy whitelist (6 services, no `office`) ≠ GUI (8 services). | `cinehaus_control_gui.py` L64–74, L365–369 · `docker_proxy.py` L38–39 |
| F-07 | **High** | Webapp login is local only. There is no LDAP auth path, and roles are `kunde < mitarbeiter < mgmt` only. The required **global admin + 8 roles (1..n per employee)** do not exist. | `kino/pages/login.php` · `kino/includes/auth.php` L103 |
| F-08 | **High** | LDAP bind password mismatch: LDIF hardcodes `uid=webapp` → `Webapp#2026x`, but `.env.example` ships `LDAP_BIND_PASS=changeme-ldap-bind`. So `LdapClient` cannot bind by default. | `00_structure.ldif` L74 · `docker/dev/.env.example` L19 |
| F-09 | Medium | `LdapClient::kontoAnlegen()` writes `userPassword` **in plaintext** and runs `ldap_escape(..., LDAP_ESCAPE_DN)` on attribute **values**, which corrupts values containing `,+"\<>;=`. The webapp account has no write ACL **[VERIFY]**. | `ldap_client.php` L159–172 |
| F-10 | Medium | Mailcow LDAP doc uses unofficial `mailcow.conf` keys and container names that don't exist (`mailcow-ui-mysql`, `mailcow-data`). Current mailcow configures LDAP as an **Identity Provider in the admin UI** **[VERIFY against installed version]**. | `docker/dev/mailcow/LDAP.md` |
| F-11 | Medium | Dev compose has no log rotation. `collabora/code:latest` violates the `code_audit.py` rule. Fallback secrets (`COLLABORA_ADMIN_PASS`, `TURN_SECRET`) are missing from `.env.example`. | `docker/dev/docker-compose.yml` |
| F-12 | Medium | Budget conflict: Default-ON for **all** containers + Mailcow exceeds 6 GB (dev worst case 4.75 GB; Mailcow alone needs ~6 GiB RAM per upstream sizing). | README hardware table |
| F-13 | Medium | `NEXTCLOUD_TRUSTED_DOMAINS` lacks `host.docker.internal`, so deep links from `web` → NC over that host return "untrusted domain". | dev compose L205 |
| F-14 | Low | `restart: "no"` everywhere is intentional for dev, but the prod compose needs `unless-stopped` (it has it). Document the split. | both compose files |

---

## 2. Documentation & Code-Structure Audit (`docs/`)

### 2.1 Structure assessment

| Criterion | Rating | Observation |
|---|---|---|
| Completeness | 7/10 | Every revision has requirements + research. Architecture, data model, API, guides and security all exist. |
| Logical structure | 5/10 | Two competing hierarchies: numbered folders (`01_…04_`) **and** `flach/` (12 Rev.-32 docs). `docs/README.md` lists `05_openapi/` and `legacy/`, while `AGENT.md` / README say `docs/archive/` and `docs/openapi/`. The 00→01 workflow is documented and consistent. |
| Reproducibility | 5/10 | A fresh clone can **not** reproduce the dev stack without tribal knowledge (F-01, F-02, F-08, ports F-03). Guides disagree with each other. |
| Language policy | 4/10 | README/AGENT claim "all English". `docs/README.md`, compose comments, LDIF, `mailcow/*.md` and the GUI labels are German. |
| Currency | 5/10 | `docs/README.md` says "Rev. 33". `AGENT.md` says "Rev. 29". Code is at Rev. 38. |

### 2.2 Documentation drift register (fix = edit docs only)

| ID | Doc location | Claim | Reality | Fix |
|---|---|---|---|---|
| D-01 | `INSTALLATION_DOCKER_CONTAINERS.md` §0/§2 | PHP 8.3, `initdb/20_nextcloud_db.sql` | PHP 8.5; `20_nextcloud_db.sh` | update text |
| D-02 | `INSTALLATION_DOCKER_CONTAINERS.md` §6 | `mariadb -u root -p cinehausdb` | DB is `cinemagsys` | update command |
| D-03 | `TESTING_AND_QA.md` §4 | `php ../../../kino/cli/seed_all.php` | path wrong (3× `..` from `docker/dev`) | `docker exec cinehaus-web php cli/seed_all.php` |
| D-04 | `REQUIREMENTS_AND_ARCHITECTURE.md` §2 | web = PHP 8.3; coturn "commented" | PHP 8.5; coturn is a real service (profile `talk`) | update |
| D-05 | `README.md` / `AGENT.md` | `docs/archive/`, `docs/openapi/` | `docs/archive/legacy/`, `docs/reference/openapi/` | unify names |
| D-06 | `AGENT.md` §3 | test URL `/RecodeKI_WebsieteKino/kino` | dev stack: `http://localhost:8081/` | add both variants |
| D-07 | `cinehausdb.sql` header | "PHP >= 8.6, MariaDB 12.x" | compose: MariaDB 11.4, PHP 8.5 | fix header |
| D-08 | `seed_all.php` docblock | mentions `00_setup_db_und_benutzer.sql`, `01_seed_konten.sql` | deprecated/deleted (Rev. 30) | remove reference |
| D-09 | `docs/archive/flach/` | "flat" Rev.-32 suite | duplicates topics in `02_`/`03_` | merge plan in PM plan WP-DOC |
| D-10 | `INSTALLATION_DOCKER_CONTAINERS.md` §1 | `docker compose up -d --build` → "web + db only" | correct, but misses `cp .env.example .env` validation and `seed_all` | add preflight checklist |

### 2.3 Code style guides — **ABSENCE REPORT (not created, by instruction)**

| Artefact searched | Found? | Notes |
|---|---|---|
| `docs/STYLE_GUIDE.md` / `CONTRIBUTING.md` | **No** | — |
| `.editorconfig` | **No** | Tabs/spaces/EOL are enforced only heuristically by `tools/code_audit.py` |
| `phpcs.xml(.dist)` / PHP-CS-Fixer config | **No** | PSR-12 is *named* in `CHANGELOG_AND_MIGRATION.md` §1.2 but not enforced |
| `pyproject.toml` / ruff / flake8 config | **No** | Python tools follow PEP 8 informally |
| CI pipeline (`.github/workflows`, `.gitlab-ci.yml`) | **No** | Quality gates are manual (`AGENT.md` §6) |
| Partial substitutes | Yes | `AGENT.md` §4 (8 conventions), `CHANGELOG_AND_MIGRATION.md` §1.2 (naming standard), `tools/code_audit.py` (9 files only) |

**Gap impact:**

1. **No single source of truth for code style.** Rules are spread across three documents and partly contradict each other (e.g. "new code English" vs. new Rev. 33 code `kontoAnlegen()`, `verbindung()`).
2. **No language rule for identifiers in mixed code** (German DB columns × English PHP). Low-cost models in Phase 2 will drift without it.
3. **No rules for:** PHP docblock format, return-shape conventions (`['ok','data','error']` is de facto standard but undocumented), SQL formatting, Bash `set -euo pipefail` (used inconsistently: `set -uo` in `nc-provision.sh` and `seed_infra.sh`), Python typing, CSS BEM vs. legacy `ch-*`, commit-message format.
4. **`code_audit.py` covers 9 PHP files** out of the entire `kino/` tree. Rev. 33+ files (`ldap_client.php`, `nextcloud_client.php`) are not scanned.

> **Recommendation (for a later revision, NOT part of this delivery):** create
> `docs/archive/architecture_v2/06_code_style_guide.md` + `.editorconfig` +
> `phpcs.xml.dist` (PSR-12) + `ruff.toml`, and widen `code_audit.py` globs to
> `kino/**/*.php`. Listed as WP-QA-06 in `PROJECT_MANAGEMENT_PLAN.md`.

---

## 3. Docker & Networking Fixes

### 3.1 Target topology (explicit networks, least exposure)

```
                         HOST (Ubuntu) ─ 127.0.0.1 only for every published port
 ┌──────────────────────────────────────────────────────────────────────────────┐
 │ Control Center GUI ──docker CLI──┐        docker_proxy.py :9736 (bind 172.17.0.1│
 │ (tools/cinehaus_control_gui.py)  │        + 127.0.0.1, token, whitelist)        │
 └──────────────────────────────────┼────────────────────────────────────────────┘
                                    ▼
 compose project "cinehaus-dev"
 ┌─────────────────────── net: ch_core (internal bridge) ───────────────────────┐
 │  web (Apache+PHP) ──── db (MariaDB) ──── phpmyadmin[tools]                     │
 └──────┬───────────────────────┬────────────────────────────────────────────────┘
        │ (web attached)        │ (db attached: nextcloud DB)
 ┌──────▼──── net: ch_integration (bridge, name: cinehaus_integration) ────────────┐
 │ ldap[identity] ─ lam[identity] ─ nextcloud[nextcloud] ─ collabora[office]      │
 │ coturn[talk]   ─ sim-*[sim] ─ (external) mailcow: dovecot/postfix/nginx        │
 └────────────────────────────────────────────────────────────────────────────────┘
```

**Rules**

1. `ch_core` is `internal: true`. `db` is **never** published (dev may opt in via `DB_PUBLISH=127.0.0.1:3307`).
2. Integration services join **only** `ch_integration`. `web` joins both, so the core stays reachable with integrations OFF.
3. Network `cinehaus_integration` has a **fixed name** (`name:`), so the external Mailcow stack attaches declaratively (no `docker network connect` by hand).
4. Every published port is bound to `127.0.0.1:` (dev laptop, no LAN exposure).

### 3.2 Unified port plan (resolves F-03)

| Service | Container port | Host port (dev) | Host port (prod compose) | Profile / stack |
|---|---|---|---|---|
| web | 80 | **127.0.0.1:8081** | 8080 → **8090** (avoid NC clash) | core |
| db | 3306 | — (opt. 127.0.0.1:3307) | — | core |
| phpmyadmin | 80 | 127.0.0.1:8082 | — | tools |
| nextcloud | 80 | 127.0.0.1:8080 | — | nextcloud |
| lam (phpLDAPadmin) | 80 | 127.0.0.1:8085 | — | identity |
| ldap | 389 | — (internal) | — | identity |
| collabora | 9980 | — (internal) | — | office |
| coturn | 3478/udp, 5349/tcp | 127.0.0.1:3478/udp · 127.0.0.1:5349 | — | talk |
| mailcow nginx | 80/443 | 127.0.0.1:8083 / 127.0.0.1:8443 | — | external |
| sim-paypal | 8081 → | **127.0.0.1:8181** | — | sim |
| sim-stripe | 8082 → | **127.0.0.1:8182** | — | sim |
| sim-credit_card | 8083 → | **127.0.0.1:8183** | — | sim |
| sim-mail | 8084 / 2525 | 127.0.0.1:8184 / 127.0.0.1:2525 | — | sim |
| docker_proxy | 9736 | host process | — | host |
| LM Studio / Ollama | 1234 / 11434 | host process | — | host |

> Simulators keep their **internal** ports, so `server.py` stays unchanged. Only `simctl.sh` `PORTS` (host side) and the `Konfiguration` defaults (`sim_*_url`, `mail_sim_url`) move to 818x. Inside the Docker stack, `web` uses `http://sim-stripe:8082` over `ch_integration`.

### 3.3 Exact resolution steps

| Step | Fix | File | Change |
|---|---|---|---|
| N-01 | F-01 | `docker-compose.yml` | `./kino/sql/gesamt.sql` → `./kino/sql/cinehausdb.sql:/docker-entrypoint-initdb.d/10-cinehausdb.sql:ro` (or re-use the `docker/dev/initdb` pattern) |
| N-02 | F-02 | both Dockerfiles | `docker-php-ext-install mysqli pdo_mysql` (+ `ldap`, `intl` in prod if IAM is used) |
| N-03 | F-03 | `simulations/simctl.sh`, `cinehausdb.sql` config seeds | host ports 818x per §3.2 |
| N-04 | F-04 | `tools/docker_proxy.py` `/up` | put `--profile` **before** `up`; add `office` to `ALLOWED_PROFILES`; add `collabora`, `coturn` to `ALLOWED_SERVICES` |
| N-05 | F-05 | `tools/docker_proxy.py` `main()` | bind address from env `DOCKER_PROXY_BIND` (default `127.0.0.1`; Docker mode `172.17.0.1`). Document a UFW rule that allows only the docker bridge |
| N-06 | F-11 | `docker/dev/docker-compose.yml` | YAML anchor `x-logging` on all services; pin `collabora/code:24.04.x` **[VERIFY tag]** |
| N-07 | F-11 | `docker/dev/.env.example` | add `COLLABORA_ADMIN_PASS=`, `TURN_SECRET=`, `MAILCOW_API_KEY=`, `DB_PUBLISH=` |
| N-08 | F-13 | dev compose `nextcloud` | `NEXTCLOUD_TRUSTED_DOMAINS: "localhost 127.0.0.1 cinehaus-nextcloud nextcloud host.docker.internal"` |
| N-09 | — | dev compose | explicit `networks:` per §3.1 |
| N-10 | F-12 | GUI + compose | RAM budget guard (see §4.6) |

### 3.4 Compose template (dev — delta against current file)

> Note: a service on an `internal: true` network alone **cannot publish ports**
> or reach `host.docker.internal`. Every service with a published port therefore
> also joins `ch_edge` (plain bridge).

```yaml
name: cinehaus-dev

x-logging: &dev-logging          # N-06: rotation for ALL dev services
  driver: json-file
  options: { max-size: "10m", max-file: "3", tag: "{{.Name}}" }

networks:
  ch_core:        { internal: true }                 # web <-> db only
  ch_edge:        {}                                 # published UIs + host egress
  ch_integration: { name: cinehaus_integration }     # optional stack + mailcow

services:
  web:
    build: ./apache
    ports: ["127.0.0.1:8081:80"]
    networks: [ch_core, ch_edge, ch_integration]
    logging: *dev-logging
    volumes:
      - ../../kino:/var/www/html
      - ./integrations.json:/etc/cinehaus/integrations.json:ro       # written by GUI, §4/§5.2
    environment:
      CINEHAUS_INTEGRATIONS_FILE: /etc/cinehaus/integrations.json
  db:
    image: mariadb:11.4
    networks: [ch_core, ch_integration]              # nextcloud needs its DB
    logging: *dev-logging
  phpmyadmin:
    profiles: ["tools"]
    ports: ["127.0.0.1:8082:80"]
    networks: [ch_core, ch_edge]
    logging: *dev-logging
  ldap:
    profiles: ["identity"]
    networks: [ch_integration]
    logging: *dev-logging
  lam:
    profiles: ["identity"]
    ports: ["127.0.0.1:8085:80"]
    networks: [ch_integration, ch_edge]
    logging: *dev-logging
  nextcloud:
    profiles: ["nextcloud"]
    ports: ["127.0.0.1:8080:80"]
    networks: [ch_integration, ch_edge]
    environment:
      NEXTCLOUD_TRUSTED_DOMAINS: "localhost 127.0.0.1 nextcloud cinehaus-nextcloud host.docker.internal"
    logging: *dev-logging
  collabora:
    image: collabora/code:24.04.13.2.1               # [VERIFY] pin, never :latest
    profiles: ["office"]
    networks: [ch_integration]
    logging: *dev-logging
  coturn:
    profiles: ["talk"]
    ports: ["127.0.0.1:3478:3478/udp", "127.0.0.1:5349:5349/tcp"]
    networks: [ch_integration, ch_edge]
    logging: *dev-logging
```

**Mailcow attachment** (external stack, `docker-compose.override.yml` inside the Mailcow directory — upstream-update-safe):

```yaml
# <mailcow-dir>/docker-compose.override.yml
networks:
  cinehaus_integration:
    external: true
services:
  dovecot-mailcow:  { networks: [mailcowdockerized_mailcow-network, cinehaus_integration] }
  postfix-mailcow:  { networks: [mailcowdockerized_mailcow-network, cinehaus_integration] }
  nginx-mailcow:    { networks: [mailcowdockerized_mailcow-network, cinehaus_integration] }
# [VERIFY] network/service names: `docker compose config --services` in <mailcow-dir>
```

### 3.5 Docker proxy patch (pseudo-diff, resolves F-04/F-05)

```python
ALLOWED_SERVICES = {"web", "db", "phpmyadmin", "nextcloud", "ldap", "lam",
                    "collabora", "coturn"}
ALLOWED_PROFILES = {"tools", "nextcloud", "identity", "office", "talk"}
BIND_ADDR = os.environ.get("DOCKER_PROXY_BIND", "127.0.0.1")  # docker mode: 172.17.0.1

# /up  — global flags BEFORE the subcommand (Compose V2)
args: list[str] = []
for profile in profiles:
    args += ["--profile", profile]
services = [s for s in body.get("services", []) if s in ALLOWED_SERVICES]
args += ["up", "-d", *services]          # explicit list = per-container switch
code, out = compose(*args, timeout=300)

# main()
server = ThreadingHTTPServer((BIND_ADDR, DEFAULT_PORT), ProxyHandler)
```

### 3.6 Dev logging standard

| Layer | Target | Mechanism |
|---|---|---|
| Container stdout/stderr | `json-file`, 10 MB × 3 | `x-logging` anchor |
| Apache access/error | stdout/stderr | **Finding F-15:** `cinehaus-dev.conf` writes to `cinehaus-dev_error.log` / `cinehaus-dev_access.log`. The official image symlinks only `error.log`, `access.log` and `other_vhosts_access.log` to stdout/stderr, so vhost logs are **invisible** to `docker logs` and to the GUI. Fix: `ErrorLog /proc/self/fd/2` + `CustomLog /proc/self/fd/1 combined` |
| PHP | `log_errors=On`, `error_log=/proc/self/fd/2` | add to `php-dev.ini` |
| App audit | `AenderungsLog` table | unchanged |
| Integration calls | new `IntegrationLog` lines via `error_log('[integration] …')` | §5.3 |
| GUI | `docker compose logs --no-color -f --tail 50 <svc>` | existing; add a "Save to file" button → `logs/<svc>_<ts>.log` (gitignored via `*.log`) |

---

## 4. Python GUI Spec — Unified Container Switcher (Default ON)

### 4.1 Layer audit ("no improper hardware abstraction underneath")

| Layer | Current | Verdict |
|---|---|---|
| UI | `customtkinter` (`ControlCenter`) | OK |
| Orchestration | `threading` + `after()` | OK, never blocks the UI |
| Docker access | `subprocess` → `docker compose` CLI in `docker/dev` | **OK, the only allowed path** |
| Metrics | `/proc/stat`, `/proc/meminfo`, `shutil.disk_usage` | Read-only host metrics, **not** a hardware abstraction. Acceptable |
| Forbidden | docker SDK/socket libs, psutil, GPU/NVML, udev, `--privileged`, device mounts | **None present. Keep it that way.** Add a `code_audit.py` rule that rejects `import docker`, `pynvml`, `/var/run/docker.sock`, `devices:`, `privileged:` |

**Invariant:** the GUI calls the Docker **CLI** only. The PHP webapp calls the **proxy** only. Nothing mounts `/var/run/docker.sock`.

### 4.2 Data model: service registry (single source of truth)

New file `tools/stack_registry.json` (committed) + `docker/dev/integrations.json` (generated, gitignored):

```json
{
  "version": 1,
  "budget_mb": 5200,
  "services": [
    {"id":"web",        "label":"CINEHAUS Web (Apache+PHP)", "stack":"dev", "profile":null,        "tier":"core",        "default_on":true,  "locked":true,  "ram_mb":512,  "depends_on":["db"]},
    {"id":"db",         "label":"MariaDB 11.4",               "stack":"dev", "profile":null,        "tier":"core",        "default_on":true,  "locked":true,  "ram_mb":1024, "depends_on":[]},
    {"id":"phpmyadmin", "label":"phpMyAdmin",                 "stack":"dev", "profile":"tools",     "tier":"tool",        "default_on":true,  "locked":false, "ram_mb":256,  "depends_on":["db"]},
    {"id":"ldap",       "label":"OpenLDAP (IAM)",             "stack":"dev", "profile":"identity",  "tier":"integration", "default_on":true,  "locked":false, "ram_mb":256,  "depends_on":[]},
    {"id":"lam",        "label":"phpLDAPadmin",               "stack":"dev", "profile":"identity",  "tier":"tool",        "default_on":true,  "locked":false, "ram_mb":128,  "depends_on":["ldap"]},
    {"id":"nextcloud",  "label":"Nextcloud",                  "stack":"dev", "profile":"nextcloud", "tier":"integration", "default_on":true,  "locked":false, "ram_mb":1024, "depends_on":["db"]},
    {"id":"collabora",  "label":"Collabora (NC Office)",      "stack":"dev", "profile":"office",    "tier":"integration", "default_on":true,  "locked":false, "ram_mb":1536, "depends_on":["nextcloud"]},
    {"id":"coturn",     "label":"coturn (Talk)",              "stack":"dev", "profile":"talk",      "tier":"integration", "default_on":true,  "locked":false, "ram_mb":128,  "depends_on":["nextcloud"]},
    {"id":"mailcow",    "label":"Mailcow (external stack)",   "stack":"mailcow", "compose_dir_env":"MAILCOW_DIR", "tier":"integration", "default_on":true, "locked":false, "ram_mb":6144, "depends_on":[]},
    {"id":"sim-payment","label":"Payment simulators",         "stack":"sim", "tier":"integration", "default_on":true, "locked":false, "ram_mb":192, "depends_on":[]},
    {"id":"sim-mail",   "label":"Mail simulator",             "stack":"sim", "tier":"integration", "default_on":true, "locked":false, "ram_mb":64,  "depends_on":[]},
    {"id":"lmstudio",   "label":"LM Studio (host probe)",     "stack":"host","probe":"http://127.0.0.1:1234/v1/models", "tier":"integration", "default_on":true, "locked":false, "ram_mb":0, "depends_on":[]}
  ]
}
```

| Field | Semantics |
|---|---|
| `default_on` | **true for every entry** (requirement). Applied when no persisted user state exists |
| `locked` | core services (`web`, `db`) are shown with a switch that is **ON and disabled**. The core must always start. Tooltip: "Core stack — always on" |
| `ram_mb` | equals `deploy.resources.limits.memory`. Drives the budget guard (§4.6) |
| `depends_on` | turning OFF a parent auto-greys dependants (e.g. `nextcloud` OFF → `collabora`, `coturn` OFF + disabled) |
| `stack` | `dev` = `docker/dev` compose · `mailcow` = external compose dir · `sim` = `simctl.sh` · `host` = probe-only (no start/stop) |

Persisted user choice: `~/.config/cinehaus/control_center.json` → `{"switches": {"nextcloud": false, …}}`. Never in the repo.

### 4.3 UI mockup — CONTAINER LIST REPRESENTATION (abstract)

```
┌─ CINEHAUS Control Center ─────────────────────────────────────────────────────────────────┐
│ [▶ Start selected stack]  [■ Stop all]  [⟳]        Preset: (●) Full  ( ) Core only  ( ) Custom│
│ RAM budget  ███████████████░░░░░░░  3.9 / 5.2 GB planned    ⚠ Mailcow exceeds budget       │
├──────┬────┬──────────────────────────────┬────────────┬──────────┬───────────────────┬──────┤
│ ON   │Tier│ Service                      │ Status     │ RAM cap  │ Endpoint          │ Act. │
├──────┼────┼──────────────────────────────┼────────────┼──────────┼───────────────────┼──────┤
│ [■]🔒│CORE│ 🌐 CINEHAUS Web (Apache+PHP) │ ● running  │  512 MB  │ localhost:8081    │▶■⟳📜⚙│
│ [■]🔒│CORE│ 🗄 MariaDB 11.4              │ ● healthy  │ 1024 MB  │ intern :3306      │▶■⟳📜⚙│
│ [■]  │TOOL│ 🧰 phpMyAdmin                │ ● running  │  256 MB  │ localhost:8082    │▶■⟳📜⚙│
│ [■]  │INT │ 🔑 OpenLDAP (IAM)            │ ● healthy  │  256 MB  │ intern :389       │▶■⟳📜 │
│ [■]  │TOOL│  └ 🗝 phpLDAPadmin           │ ◐ starting │  128 MB  │ localhost:8085    │▶■⟳📜⚙│
│ [□]  │INT │ ☁ Nextcloud                  │ ○ off      │ 1024 MB  │ localhost:8080    │▶■⟳📜⚙│
│ [□]░ │INT │  └ 📝 Collabora (disabled)   │ ○ off      │ 1536 MB  │ intern :9980      │ ░░░░ │
│ [□]░ │INT │  └ 📞 coturn (disabled)      │ ○ off      │  128 MB  │ :3478/udp         │ ░░░░ │
│ [□]  │EXT │ ✉ Mailcow (external stack)   │ ○ off      │ 6144 MB  │ localhost:8083    │▶■⟳📜⚙│
│ [■]  │SIM │ 💳 Payment simulators (3)    │ ● running  │  192 MB  │ :8181-8183        │▶■ 📜 │
│ [■]  │SIM │ 📨 Mail simulator            │ ● running  │   64 MB  │ :8184 / smtp 2525 │▶■ 📜 │
│ [■]  │HOST│ 🤖 LM Studio (probe only)    │ ✖ unreach. │    —     │ 127.0.0.1:1234    │   🔍 │
├──────┴────┴──────────────────────────────┴────────────┴──────────┴───────────────────┴──────┤
│ Legend: [■]=ON [□]=OFF 🔒=locked core ░=disabled by dependency · ●green ◐yellow ○grey ✖red │
│ Webapp sees: ldap=ON nextcloud=OFF mailcow=OFF sim=ON llm=OFF  → integrations.json written │
└────────────────────────────────────────────────────────────────────────────────────────────┘
```

> Mockup shows a **sample user state** (Nextcloud + Mailcow switched OFF).
> On first launch (no persisted state), every switch is **ON**.

**Interaction rules**

| # | Rule |
|---|---|
| UI-1 | The switch column is the **first** column. Click toggles. `Space` toggles the focused row (keyboard accessible) |
| UI-2 | Switch state = "start during global stack execution". It does **not** stop a running container immediately. The per-row ■ does that |
| UI-3 | Locked rows (`web`, `db`) render an ON switch, disabled, with a 🔒 tooltip |
| UI-4 | Parent OFF → children shown disabled (░) and excluded. Parent ON → children restore their previous state |
| UI-5 | Presets: **Full** (all ON = default), **Core only** (only locked rows), **Custom** (auto-selected after any manual change) |
| UI-6 | Budget bar = Σ `ram_mb` of ON rows. Yellow > 85 %, red > 100 %. Red requires a confirm dialog ("Start anyway?") |
| UI-7 | Footer shows the effective `integrations.json` the webapp will read |
| UI-8 | All labels English (fixes the DE/EN mix); status words: running / healthy / starting / off / exited / unreachable |

### 4.4 Structural logic (pseudo-code, stdlib + customtkinter only)

```python
# tools/stack_model.py  (NEW — pure logic, no tkinter import → unit-testable)
from dataclasses import dataclass, field
import json, os
from pathlib import Path

REGISTRY = Path(__file__).with_name("stack_registry.json")
STATE    = Path.home() / ".config" / "cinehaus" / "control_center.json"

@dataclass
class Service:
    id: str; label: str; stack: str; tier: str
    default_on: bool = True; locked: bool = False
    profile: str | None = None; ram_mb: int = 0
    depends_on: list[str] = field(default_factory=list)
    probe: str | None = None; compose_dir_env: str | None = None

class StackModel:
    def __init__(self) -> None:
        raw = json.loads(REGISTRY.read_text())
        self.budget_mb: int = raw["budget_mb"]
        self.services: dict[str, Service] = {s["id"]: Service(**s) for s in raw["services"]}
        saved = json.loads(STATE.read_text()).get("switches", {}) if STATE.is_file() else {}
        # Default ON unless the user explicitly saved OFF; locked = always ON
        self.switch: dict[str, bool] = {
            sid: True if svc.locked else bool(saved.get(sid, svc.default_on))
            for sid, svc in self.services.items()}

    def effective(self, sid: str) -> bool:
        """ON only if own switch is ON and ALL parents are effective."""
        svc = self.services[sid]
        return self.switch[sid] and all(self.effective(p) for p in svc.depends_on)

    def toggle(self, sid: str) -> None:
        if not self.services[sid].locked:
            self.switch[sid] = not self.switch[sid]
            self.save()

    def preset(self, name: str) -> None:          # "full" | "core"
        for sid, svc in self.services.items():
            self.switch[sid] = True if (name == "full" or svc.locked) else False
        self.save()

    def planned_ram_mb(self) -> int:
        return sum(s.ram_mb for sid, s in self.services.items() if self.effective(sid))

    def plan(self) -> dict[str, list[str]]:
        """Group effective services by stack → executor input."""
        out: dict[str, list[str]] = {"dev": [], "mailcow": [], "sim": [], "host": []}
        for sid, svc in self.services.items():
            if self.effective(sid):
                out[svc.stack].append(sid)
        return out

    def integrations_flags(self) -> dict[str, bool]:
        """Written to docker/dev/integrations.json for the PHP webapp (§5.2)."""
        e = self.effective
        return {"ldap": e("ldap"), "nextcloud": e("nextcloud"), "mailcow": e("mailcow"),
                "payment_sim": e("sim-payment"), "mail_sim": e("sim-mail"),
                "llm": e("lmstudio"), "office": e("collabora"), "talk": e("coturn")}

    def save(self) -> None:
        STATE.parent.mkdir(parents=True, exist_ok=True)
        STATE.write_text(json.dumps({"switches": self.switch}, indent=2))
```

```python
# tools/stack_executor.py  (NEW — only subprocess → docker CLI / simctl.sh)
def start_stack(model: StackModel, log) -> int:
    plan = model.plan()
    write_integrations_json(model.integrations_flags())          # BEFORE web starts
    dev = plan["dev"]
    profiles = sorted({model.services[s].profile for s in dev if model.services[s].profile})
    args = [a for p in profiles for a in ("--profile", p)] + ["up", "-d", "--build", *dev]
    rc, out = run_compose(args, timeout=600); log(out)            # explicit list → OFF = not started
    if "mailcow" in plan["mailcow"]:
        d = os.environ.get("MAILCOW_DIR", "")
        rc_m, out_m = run(["docker", "compose", "up", "-d"], cwd=d) if d else (1, "MAILCOW_DIR unset")
        log(out_m)
    for sim in plan["sim"]:
        targets = ["paypal", "stripe", "credit_card"] if sim == "sim-payment" else ["mail"]
        for t in targets:
            log(run(["bash", "simulations/simctl.sh", "start", t])[1])
    for host in plan["host"]:
        log(f"{host}: probe {'OK' if http_probe(model.services[host].probe) else 'unreachable'}")
    return rc

def write_integrations_json(flags: dict[str, bool]) -> None:
    target = COMPOSE_DIR / "integrations.json"                    # gitignored
    tmp = target.with_suffix(".tmp")
    tmp.write_text(json.dumps({"version": 1, "flags": flags}, indent=2))
    tmp.replace(target)                                           # atomic
```

> **Key point:** `docker compose up -d web db phpmyadmin …` with an **explicit
> service list** is the mechanism behind "OFF = not started". Profiles are
> passed only so profiled services become *eligible*. The list decides.
> Starting a service with `depends_on` also starts its dependencies, so the
> model forbids enabling a child whose parent is OFF (UI-4).

### 4.5 GUI wiring (changes to `tools/cinehaus_control_gui.py`)

| Area | Current | Target |
|---|---|---|
| `SERVICES` constant | hardcoded 8-tuple list | `StackModel()` loaded from registry |
| `chk_*` BooleanVars (default `False`) | 5 profile checkboxes | **removed**; one `CTkSwitch` per row bound to `model.switch[sid]` |
| `start_all()` | `compose_up(profiles)` | `stack_executor.start_stack(model, log)` |
| `stop_all()` | `docker compose down` (dev only) | dev `down` + `simctl.sh stop --all` + optional Mailcow `down` (confirm dialog) |
| `run_tests()` | Ollama/NC/Mailcow probes | iterate effective services; skip OFF ones (no FAIL noise) |
| Row widgets | Start/Stop/Restart/Logs/Admin | + leading `CTkSwitch`, tier badge, RAM column |
| Header | — | budget bar (`CTkProgressBar`) + preset segmented button |

### 4.6 Budget guard (F-12)

```python
planned = model.planned_ram_mb()
if planned > model.budget_mb:
    if not messagebox.askyesno("RAM budget",
        f"Planned {planned} MB > budget {model.budget_mb} MB.\n"
        "Mailcow alone needs ~6 GB. Start anyway?"):
        return
```

---

## 5. Core vs. External Integrations (Decoupling)

### 5.1 Contract

**CORE = Apache + PHP + MariaDB.** With every switch OFF ("Core only" preset), these must work with HTTP 200 and no PHP warnings: `home`, program, film detail, seating chart, booking, login (local), account, admin panel, news, deals, API v1 core endpoints.

| Integration | Current fallback (code evidence) | Gap | Target fallback |
|---|---|---|---|
| OpenLDAP | `LdapClient` returns `ok:false` (no ext / no bind) | not consulted for login at all | `auth_provider()` → `local` when flag OFF / unreachable (§6) |
| Nextcloud | `NextcloudClient::isConfigured()` checks `nextcloud_aktiv` | DB flag ≠ container state | flag = DB flag **AND** `integrations.json` |
| Mailcow / mail | `mail_versenden()` never throws; default mode `simulation` | if sim is OFF, every booking logs a failed mail | mode `queue`: write to `MailOutbox` table + admin view; booking never blocks |
| Payment (PayPal/Stripe/card) | simulator via HTTP | sim OFF → checkout error **[VERIFY]** | provider `offline` = "pay at box office" (`Zahlung.Status='offen'`) |
| Invoices/PDF | pure-PHP writer, local | none (core-capable) | stays core. Only *mailing* the PDF is external |
| LLM (LM Studio/Ollama/cloud) | `LlmBridge` structured error, 30 s health cache | chat icon still visible | hide chat widget when health = down. The `llm` flag gates **host-local** providers (`lokal`) only. Cloud/external endpoints from Verwaltung → KI stay governed by the existing AI kill switch |
| Image generation | SVG placeholder | none | unchanged |
| Docker proxy | `DockerProxyClient` | admin page errors | show "Control proxy offline" card |

### 5.2 Feature-flag resolution (single helper, NEW `kino/includes/integrations.php`)

```php
<?php
declare(strict_types=1);

/**
 * Integration switch resolution (CORE never depends on this returning true).
 * Precedence: 1) integrations.json written by the Control Center GUI
 *             2) env CINEHAUS_INTEGRATION_<NAME>=0|1 (prod/LAMP without GUI)
 *             3) default false (safe = core only)
 * AND-combined with the admin DB switch (e.g. nextcloud_aktiv).
 */
function integration_enabled(string $name): bool
{
    static $flags = null;
    if ($flags === null) {
        $flags = [];
        $file = (string)(getenv('CINEHAUS_INTEGRATIONS_FILE') ?: '');
        if ($file !== '' && is_file($file) && is_readable($file)) {
            $json = json_decode((string)file_get_contents($file), true);
            if (is_array($json) && is_array($json['flags'] ?? null)) {
                $flags = array_map('boolval', $json['flags']);
            }
        }
    }
    if (array_key_exists($name, $flags)) {
        return $flags[$name];
    }
    $env = getenv('CINEHAUS_INTEGRATION_' . strtoupper($name));
    return $env !== false && filter_var($env, FILTER_VALIDATE_BOOL);
}

/** Uniform guard for clients: returns the standard error shape when OFF. */
function integration_guard(string $name): ?array
{
    return integration_enabled($name) ? null
        : ['ok' => false, 'data' => null, 'error' => "Integration '{$name}' is switched off."];
}
```

Usage pattern, one line at the top of every external client method:

```php
if ($off = integration_guard('ldap')) { return $off; }
```

> Mount note: if `docker/dev/integrations.json` is missing when compose starts,
> Docker creates a **directory** at that path. Prevention: (a) the GUI writes it
> before `up` (§4.4), (b) commit `docker/dev/integrations.example.json`, and
> (c) a preflight in `docker/dev/bin/preflight.sh` copies the example if missing.

### 5.3 Decoupling test matrix (QA gate)

| Scenario | Switch set | Must pass |
|---|---|---|
| S0 Core only | web, db | `tests/smoke.sh` (47/49 baseline) + new `tests/e2e_core_only.sh` |
| S1 Core + IAM | + ldap, lam | LDAP login for `lena.bergmann`; local login still works |
| S2 Core + Groupware | + ldap, nextcloud | NC LDAP users visible; `admin_nextcloud` deep links OK |
| S3 Full | all | `tests/e2e_rev32.sh` + IAM e2e |
| S4 Chaos | Full, then `docker stop cinehaus-ldap` at runtime | login falls back to local within ≤ 3 s timeout; no 500 |
| S5 Chaos | Full, then stop sim-mail | booking succeeds; mail lands in `MailOutbox` |

---

## 6. IAM Integration Strategy — OpenLDAP + Nextcloud + Mailcow RBAC

### 6.1 Additional IAM findings

| ID | Sev. | Finding |
|---|---|---|
| F-16 | High **[VERIFY]** | `nc-provision.sh` never sets `ldapConfigurationActive 1`, so the LDAP config stays **inactive**. `occ ldap:create-empty-config s01` passes an argument the command does not accept (the error is hidden by `\|\| true`). The script also uses the non-existent keys `ldapManager`, `ldapManagerPasswd` and `ldapDisplayNameAttribute`; the real keys are `ldapAgentName`, `ldapAgentPassword` and `ldapUserDisplayName`. Check: `docker compose exec nextcloud php occ ldap:show-config` |
| F-17 | Medium | Identity mismatch across systems: LDAP `uid=admin` has `mail: eva.testadmin@cinehaus.local`; webapp admin is `admin@cinehaus.local`; `LDAP.md` seeds the mailbox `admin@cinehaus.local`. Webapp staff (`kasse`, `einlass` …, IDs 120–123) do not exist in LDAP; LDAP staff (`lena.bergmann` …) do not exist in the DB |
| F-18 | Medium | Mailcow API sample uses `/api/add/mailbox` with form fields. The official API is `POST /api/v1/add/mailbox` with a JSON body |
| F-19 | High | Empty-password LDAP bind = *unauthenticated bind*, which succeeds on OpenLDAP by default. Any future LDAP login must reject empty passwords **before** `ldap_bind` |
| F-20 | Medium | Nextcloud and Mailcow bind as `cn=admin` (full write). They need read-only service accounts |
| F-21 | Info | `osixia/openldap:1.5.0` has had no upstream release since 2021 **[VERIFY]**. Acceptable for dev; re-evaluate before prod |

### 6.2 Role model — global Admin + 8 roles (1..n per employee)

| # | Role key (DB + LDAP `cn`) | Typical staff | Permission keys (webapp) | Nextcloud group | Mailcow alias |
|:-:|---|---|---|---|---|
| ★ | `admins` (**global admin**) | owner, IT | `*` (all, incl. system/security/AI/docker/ldap/db) | `admins` (+ NC local `admin`) | `admin@` |
| 1 | `theater_management` | operations lead | `dashboard.view`, `stats.view`, `employees.view`, `screenings.view`, `management.view` | `theater_management` | `leitung@` |
| 2 | `program_planning` | programmer | `films.manage`, `screenings.manage`, `halls.view`, `planner.gantt` | `program_planning` | `programm@` |
| 3 | `box_office` | cashier | `pos.use`, `bookings.create`, `bookings.cancel`, `vouchers.redeem` | `box_office` | `kasse@` |
| 4 | `admission` | ticket check | `bookings.view`, `bookings.checkin` | `admission` | `einlass@` |
| 5 | `concessions_bar` | bar/snacks | `snacks.manage`, `bar.manage`, `lounge.packages` | `concessions_bar` | `bar@` |
| 6 | `projectionists` | technician | `screenings.view`, `halls.status`, `sops.view` | `projectionists` | `technik@` |
| 7 | `marketing_events` | marketing | `news.manage`, `specials.manage`, `events.manage`, `rss.manage` | `marketing_events` | `marketing@` |
| 8 | `accounting` | bookkeeping | `payments.view`, `invoices.view`, `receipts.preview`, `exports.csv`, `members.view` | `accounting` | `buchhaltung@` |

Rules: **R-1** global admin ⇒ every permission (short-circuit). **R-2** an employee holds 1..n of roles 1–8, and effective permissions are the **union**. **R-3** customers (`kunde`) never get roles and never authenticate via LDAP. **R-4** the existing `Benutzer.Rolle` enum stays for compatibility: `mgmt` ⇔ global admin, `mitarbeiter` ⇔ ≥ 1 role. The LDAP group `service_staff` is split into roles 3/4/5 (legacy alias kept for one revision).

### 6.3 Schema additions (append to `kino/sql/cinehausdb.sql`, idempotent)

```sql
CREATE TABLE IF NOT EXISTS `PersonalRolle` (
  `ID_Rolle`     tinyint UNSIGNED NOT NULL,
  `Schluessel`   varchar(40) NOT NULL,          -- role key = LDAP cn = NC group
  `Bezeichnung`  varchar(80) NOT NULL,
  `Sortierung`   tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Rolle`), UNIQUE KEY `uk_schluessel` (`Schluessel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `RolleRecht` (
  `ID_Rolle`  tinyint UNSIGNED NOT NULL,
  `Recht`     varchar(60) NOT NULL,             -- e.g. 'bookings.checkin'
  PRIMARY KEY (`ID_Rolle`, `Recht`),
  CONSTRAINT `fk_rr_rolle` FOREIGN KEY (`ID_Rolle`) REFERENCES `PersonalRolle`(`ID_Rolle`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `MitarbeiterRolle` (
  `ID_Benutzer` bigint(20) UNSIGNED NOT NULL,
  `ID_Rolle`    tinyint UNSIGNED NOT NULL,
  `Quelle`      enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  `SeitAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Benutzer`, `ID_Rolle`),
  CONSTRAINT `fk_mr_ben`   FOREIGN KEY (`ID_Benutzer`) REFERENCES `Benutzer`(`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `fk_mr_rolle` FOREIGN KEY (`ID_Rolle`)    REFERENCES `PersonalRolle`(`ID_Rolle`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs (same information_schema pattern as the existing file):
--   Benutzer.LdapUid         varchar(64) NULL UNIQUE   -- link DB user ⇔ LDAP uid
--   Benutzer.AuthQuelle      enum('lokal','ldap') NOT NULL DEFAULT 'lokal'
--   Benutzer.LdapSyncOffen   tinyint(1) NOT NULL DEFAULT 0  -- pending push when LDAP was OFF
INSERT IGNORE INTO `PersonalRolle` VALUES
 (1,'theater_management','Theaterleitung',1),(2,'program_planning','Programmplanung',2),
 (3,'box_office','Kasse',3),(4,'admission','Einlass',4),(5,'concessions_bar','Bar & Snacks',5),
 (6,'projectionists','Vorführung/Technik',6),(7,'marketing_events','Marketing & Events',7),
 (8,'accounting','Buchhaltung',8);
-- + INSERT IGNORE INTO RolleRecht … (one row per permission key from §6.2)
```

> Naming decision: new tables follow the **frozen German DB identifier
> convention** (`CHANGELOG_AND_MIGRATION.md` §1.2). Permission keys and role
> keys are English (they are shared with LDAP/Nextcloud/Mailcow).

### 6.4 Authentication flow (webapp)

```
POST login (identifier, password)
 ├─ empty password? → reject (F-19)
 ├─ login_gesperrt(identifier)? → generic error
 ├─ integration_enabled('ldap') AND LdapClient reachable (timeout 3 s)?
 │    ├─ YES → search  (&(objectClass=inetOrgPerson)(|(uid={id})(mail={id})))  as svc_webapp
 │    │        found?  → ldap_bind(userDN, password)
 │    │                   ok   → JIT-provision/update Benutzer (LdapUid, Name, Email,
 │    │                          AuthQuelle='ldap', PassHash = unusable marker '!ldap')
 │    │                          sync MitarbeiterRolle(Quelle='ldap') from memberOf groups
 │    │                          Rolle := 'mgmt' if in admins else 'mitarbeiter'
 │    │                          → benutzer_eingeloggt()
 │    │                   fail → generic error (NO local fallback for AuthQuelle='ldap' users)
 │    │        not found → continue with LOCAL (customers, local-only staff)
 │    └─ NO (OFF/unreachable) → LOCAL; LDAP-sourced staff use a local
 │                              break-glass hash ONLY if Benutzer.PassHash ≠ '!ldap'
 └─ LOCAL: existing password_verify() path (unchanged)
```

```php
// kino/includes/auth_ldap.php (NEW) — key function, pseudo-code
function ldap_authentifizieren(string $kennung, string $passwort): ?array
{
    if ($passwort === '' || ($off = integration_guard('ldap')) !== null) {
        return null;                                   // F-19 + switch OFF → caller uses local path
    }
    $ldap = new LdapClient();                          // svc bind (read-only)
    $treffer = $ldap->findePerson($kennung);           // uses LDAP_ESCAPE_FILTER on $kennung
    if (!$treffer['ok'] || $treffer['data'] === null) {
        return null;
    }
    if (!$ldap->pruefeBenutzerBind($treffer['data']['dn'], $passwort)) {
        return ['ok' => false];                        // definitive reject, no fallback
    }
    $gruppen = $ldap->gruppenVon($treffer['data']['dn']);   // memberOf or uniqueMember search
    return ['ok' => true, 'profil' => $treffer['data'], 'gruppen' => $gruppen];
}

// Authorization (replaces/extends hat_rolle for staff pages)
function hat_recht(string $recht): bool
{
    $b = benutzer();
    if ($b === null) { return false; }
    if ($b['Rolle'] === 'mgmt') { return true; }       // R-1 global admin
    static $rechte = null;
    $rechte ??= rechte_laden((int)$b['ID_Benutzer']);  // JOIN MitarbeiterRolle→RolleRecht
    return isset($rechte[$recht]);
}
function requireRecht(string $recht): void { /* same 403 UX as requireRolle() */ }
```

**Fix-ups in `LdapClient`** (F-09): use `LDAP_ESCAPE_FILTER` for filters and **no escaping** for attribute values; hash `userPassword` as `{SSHA}` (or `{ARGON2}` if `slapd` has the module **[VERIFY]**); set `LDAP_OPT_NETWORK_TIMEOUT = 3`; add `findePerson()`, `pruefeBenutzerBind()` (fresh connection, never reuse the svc connection), `gruppenVon()`, `kontoAktualisieren()`, `passwortSetzen()`.

### 6.5 Directory (DIT) target

```
dc=cinehaus,dc=local
├── ou=people          inetOrgPerson (+ mailcow attrs not needed)   ← employees + admins
├── ou=groups          groupOfUniqueNames: admins + 8 roles (§6.2) [+ legacy service_staff]
└── ou=services        simpleSecurityObject/organizationalRole (NEW)
    ├── cn=svc_webapp     read people/groups; write people/groups (provisioning)
    ├── cn=svc_nextcloud  read-only
    └── cn=svc_mailcow    read-only
```

| Step | Action |
|---|---|
| L-1 | Enable the `memberof` overlay (osixia: `LDAP_EXTRA_SCHEMAS` / bootstrap `ldif` with `olcOverlay=memberof`) **[VERIFY with image docs]**. Fallback: search groups by `uniqueMember` |
| L-2 | Move `uid=webapp` → `cn=svc_webapp,ou=services`; password **only** from `.env` (`LDAP_BIND_PASS`), injected through an LDIF template processed at bootstrap (osixia supports env substitution in `{{ LDAP_* }}` placeholders **[VERIFY]**). Fixes F-08 |
| L-3 | ACL LDIF: `svc_nextcloud`, `svc_mailcow` = `read`; `svc_webapp` = `write` on `ou=people`,`ou=groups`; users = `auth` on `userPassword`; everyone else `none` |
| L-4 | Bootstrap groups: replace the 5 current groups with `admins` + 8 roles; keep `service_staff` as an alias group (members = union of roles 3–5) for one revision |
| L-5 | Align identities (F-17): `uid=admin` mail → `admin@cinehaus.local`; add LDAP entries for `kasse`, `einlass`, `service`, `buchhaltung` (or map them to existing persons) |

### 6.6 Nextcloud mapping (`docker/dev/bin/nc-provision.sh` target)

```bash
set -euo pipefail                                      # was: set -uo
# no jq dependency on the host: grep the first config id (s01, s02 …)
CFG=$(occ ldap:show-config --output=json 2>/dev/null | grep -oE '"s[0-9]+"' | head -1 | tr -d '"' || true)
[ -z "$CFG" ] && CFG=$(occ ldap:create-empty-config | grep -oE 's[0-9]+' | head -1)
occ ldap:set-config "$CFG" ldapHost              ldap
occ ldap:set-config "$CFG" ldapPort              389
occ ldap:set-config "$CFG" ldapAgentName         "cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local"
occ ldap:set-config "$CFG" ldapAgentPassword     "${LDAP_NC_BIND_PASS:?}"
occ ldap:set-config "$CFG" ldapBase              "dc=cinehaus,dc=local"
occ ldap:set-config "$CFG" ldapBaseUsers         "ou=people,dc=cinehaus,dc=local"
occ ldap:set-config "$CFG" ldapBaseGroups        "ou=groups,dc=cinehaus,dc=local"
# Service accounts live in ou=services (§6.5), so base ou=people already excludes them.
# NOTE: OpenLDAP has no substring matching on DN attributes → never "memberOf=cn=*,…".
occ ldap:set-config "$CFG" ldapUserFilter        "(objectClass=inetOrgPerson)"
occ ldap:set-config "$CFG" ldapLoginFilter       "(&(objectClass=inetOrgPerson)(|(uid=%uid)(mail=%uid)))"
occ ldap:set-config "$CFG" ldapGroupFilter       "(objectClass=groupOfUniqueNames)"
occ ldap:set-config "$CFG" ldapGroupMemberAssocAttr uniqueMember
occ ldap:set-config "$CFG" ldapExpertUsernameAttr uid           # stable NC user id = LDAP uid
occ ldap:set-config "$CFG" ldapEmailAttribute    mail
occ ldap:set-config "$CFG" ldapUserDisplayName   cn
occ ldap:set-config "$CFG" ldapConfigurationActive 1             # F-16
occ ldap:test-config "$CFG"
# Admin mapping: LDAP group "admins" → NC local group "admin" (NC has no native
# LDAP-group→admin switch; members are mirrored by occ, idempotently).
occ user:list --output=json >/dev/null                          # triggers LDAP user mapping
for uid in $(ldap_members admins); do                           # helper: ldapsearch uniqueMember → uid
    occ group:adduser admin "$uid" 2>/dev/null || true          # already member → harmless
done
```

| LDAP group | NC group (from LDAP) | NC permissions (Group folders / Deck / Calendar) |
|---|---|---|
| `admins` | `admins` → **added to local `admin`** by a post-sync hook (`occ group:adduser admin <uid>` for every member) | full |
| `theater_management` | same name | Group folder `Cinehaus/Leitung` RW, all others R |
| `program_planning` | same | `Cinehaus/Programm` RW, calendar "Programm" RW |
| `box_office`, `admission`, `concessions_bar` | same | `Cinehaus/SOPs` R, `Cinehaus/Schichtplaene` R, Deck "Service" RW |
| `projectionists` | same | `Cinehaus/Technik` RW, `Cinehaus/SOPs` R |
| `marketing_events` | same | `Cinehaus/Marketing` RW, calendar "Events" RW |
| `accounting` | same | `Cinehaus/Buchhaltung` RW |

Group folders: app `groupfolders` + `occ groupfolders:create <name>` + `occ groupfolders:group <id> <group> read|write` (idempotent wrapper: look up the existing id first). Add `groupfolders` to the `APPS` array.

### 6.7 Mailcow mapping (local dev domain `cinehaus.local`)

| Step | Action |
|---|---|
| M-1 | Mailcow `mailcow.conf`: `MAILCOW_HOSTNAME=mail.cinehaus.local`, `HTTP_PORT=8083`, `HTTP_BIND=127.0.0.1`, `HTTPS_PORT=8443`, `HTTPS_BIND=127.0.0.1`, `SKIP_LETS_ENCRYPT=y`, `SKIP_CLAMD=y`, `SKIP_SOLR=y` (RAM ↓ ≈ 1.5 GB) **[VERIFY keys for installed version]** |
| M-2 | Add domain `cinehaus.local` via API: `POST /api/v1/add/domain` `{"domain":"cinehaus.local","active":"1",...}` |
| M-3 | Configure the **Identity Provider = LDAP** in the Mailcow admin UI (System → Configuration → Access → Identity Provider): host `cinehaus-ldap` (reachable over `cinehaus_integration`), port 389, base `ou=people,dc=cinehaus,dc=local`, bind `cn=svc_mailcow,ou=services,…`, username attribute `mail`, filter `(objectClass=inetOrgPerson)` (service accounts are outside `ou=people`), "Import users" ON, periodic sync ON **[VERIFY UI field names]**. Replaces the invalid `mailcow.conf` LDAP block in `LDAP.md` (F-10) |
| M-4 | Mailbox address = LDAP `mail` (single source). Convention: `<uid>@cinehaus.local` |
| M-5 | Role aliases (§6.2 column "Mailcow alias") via `POST /api/v1/add/alias` → goto = all current members of the LDAP group. Rebuilt by `kino/cli/iam_sync.php --mailcow` (idempotent: delete+recreate aliases owned by the tag `cinehaus-role`) |
| M-6 | Nextcloud Mail app accounts: IMAP `dovecot-mailcow:143` STARTTLS, SMTP `postfix-mailcow:587`, same LDAP credentials (Mailcow authenticates against LDAP). This removes the separate mailbox password from `seed_infra.sh` |
| M-7 | Webapp `mail_modus=smtp` → `postfix-mailcow:587` with a dedicated `noreply@cinehaus.local` mailbox (password via env-var NAME pattern, as today) |

### 6.8 Synchronisation contract (`kino/cli/iam_sync.php`, NEW CLI)

| Direction | Trigger | Rule |
|---|---|---|
| Webapp → LDAP | admin creates/edits an employee in `admin_employees` | if LDAP ON: write immediately (svc_webapp). If OFF: `Benutzer.LdapSyncOffen=1`, pushed on the next `php kino/cli/iam_sync.php --push` |
| LDAP → Webapp | login (JIT) + `php kino/cli/iam_sync.php --pull` (cron/GUI button) | LDAP groups overwrite `MitarbeiterRolle` rows with `Quelle='ldap'`. Rows with `Quelle='lokal'` stay untouched |
| LDAP → Nextcloud | native `user_ldap` + post-sync admin mirror (§6.6) | — |
| LDAP → Mailcow | native IdP sync + `php kino/cli/iam_sync.php --mailcow` (aliases) | — |
| Deactivation | `Benutzer.Aktiv=0` | LDAP: `pwdAccountLockedTime` (ppolicy overlay **[VERIFY]**) or move to `ou=disabled`; NC disables automatically; Mailcow mailbox `active=0` via API |
| Conflict | same uid exists locally with a different email | abort that row, write `AenderungsLog` entry `iam_conflict`, show it in `admin_ldap` |

### 6.9 Step-by-step implementation order (IAM)

| # | Step | Depends on | Acceptance |
|---|---|---|---|
| I-01 | Schema §6.3 + seed 8 roles + permissions | — | `SELECT COUNT(*) FROM PersonalRolle` = 8 |
| I-02 | `hat_recht()` / `requireRecht()`; replace `requireRolle('mgmt')` on staff pages by the mapped permission (keep mgmt-only for system/security/docker/ldap/db) | I-01 | matrix test §7.5 T-05 green |
| I-03 | `admin_employees`: multi-select roles 1..8 + "Global admin" checkbox | I-02 | employee with roles 3+5 sees POS + bar admin, not news CMS |
| I-04 | LDIF rewrite (§6.5 L-1…L-5) + `.env` service passwords | — | `ldapwhoami -D cn=svc_nextcloud,…` OK; anonymous search denied |
| I-05 | `LdapClient` fixes + `auth_ldap.php` + login integration (§6.4) | I-01, I-04, §5.2 | S1/S4 of §5.3 |
| I-06 | `nc-provision.sh` rewrite (§6.6) + groupfolders | I-04 | `occ ldap:test-config` = valid; LDAP admins are NC admins |
| I-07 | Mailcow override network + IdP config doc + `php kino/cli/iam_sync.php --mailcow` | I-04, §3.4 | IMAP login `lena.bergmann@cinehaus.local` with LDAP password |
| I-08 | `php kino/cli/iam_sync.php --pull/--push/--mailcow` + GUI button "IAM sync" | I-05…I-07 | idempotent: 2nd run = 0 changes |
| I-09 | Docs: replace `docker/dev/mailcow/LDAP.md`, update `REQUIREMENTS_AND_ARCHITECTURE.md` §3 role mapping, `test_credentials.md` §7 | all | doc review checklist |

---

## 7. Test Data Strategy — Audit & +40 Synthetic Expansion

### 7.1 Inventory of existing seed data

| Source | Scope | ID ranges | Idempotent | Notes |
|---|---|---|---|---|
| `kino/sql/cinehausdb.sql` | films, 9 halls, seats, snacks/bar, specials, config, news, guest book | fixed IDs (`INSERT IGNORE`) | ✅ | static master data |
| `seed_test_data.php` | 6 users, bookings, vouchers, guest book, login/audit | users 100–105, res 9001–9099, vouchers 8001–8099, gb 7001–7099 | ✅ | |
| `seed_personal.php` | 8 customers, 4 staff, admin, 2 members | 110–117, 120–123, 130, 140–141 | ✅ | admin pw not reset if present |
| `seed_bulk.php` | admin "Haupt", 6 staff, 20 members, 300 bookings, 50 vouchers, 20+20 payments/invoices, 50 gb | 160, 170–175, 180–199, res 9500–9799, vouchers 8500–8549, gb 7500–7549 | ✅ | `mt_srand(20261213)` |
| `seed_demo_data.php` | 20 customers, 80 bookings, 15 vouchers, 15 gb | 201–220, 9100–9179, 8100–8114, 7100–7114 | ✅ | stats dashboard |
| `seed_news.php`, `seed_films.php`, `import_knowledge.php` | news 6001–6007, catalog, KB | fixed | ✅ | |
| `seed_sim_test_data.php` | 30 payment + 30 receipt runs, `--benutzer=N` | **AUTO_INCREMENT** | ❌ **F-22** | each run *adds* rows; it is also **not** part of `seed_all.php` |
| `ldap/bootstrap/*.ldif` | 9 people, 5 groups, 1 service account | — | first boot only | identity mismatch F-17 |
| `tools/seed_infra.sh` | NC wiki/calendar/tasks, Mailcow mailboxes | — | ✅ (MKCOL/PUT) | |

**Gaps:** ≈ 70 accounts total vs. the 8-role model (no role coverage) · no LDAP-only staff that match DB staff · no edge cases (sold-out shows, max-length strings, UTF-8 names with umlauts/emoji/RTL, overlapping screenings, expired members, refunds) · no stress volume (largest table ≈ 400 bookings).

### 7.2 Generator design — `kino/cli/seed_synthetic.php` (NEW)

| Property | Specification |
|---|---|
| Invocation | `php kino/cli/seed_synthetic.php [--faktor=1] [--nur=modul,…] [--ohne=…] [--seed=20261214] [--dry-run] [--ldif=docker/dev/ldap/generated/30_synthetic.ldif]` |
| Volume | `--faktor=1` → **+40 rows per module and per user type** (requirement minimum). `--faktor=25` → stress (+1 000 per module) |
| Determinism | `mt_srand($seed)` for every choice; **no** `random_int` in data paths (reproducible diffs). Hash passwords once per type (argon2id dominates runtime) |
| Idempotency | dedicated ID band **50 000–79 999** per table (outside every range in §7.1); cleanup `DELETE … BETWEEN 50000 AND 79999` in FK-safe order inside one transaction. `Benutzer` is split into **11 slots × 2 500 IDs** (50000–77499) (customers 50000, members 52500, admins 55000, role *r* = 57500 + (r−1)·2500), so `--faktor` ≤ 62 |
| Data source | embedded fictional name pools (DE/EN/TR/PL/AR/VI first names + DE surnames), fictional Frankfurt/Taunus addresses, `example.org` / `cinehaus.local` domains only |
| Privacy | 100 % fictional; card numbers only from the Luhn test ranges in `simulations/_common/fake_data.py` |
| Output | summary table per module + timing; `--dry-run` prints counts only |
| Integration | runs from `seed_all.php` **only** with `--mit-synthetic` (default chain stays fast) |
| DB access | native `pdo()` prepared statements, batched multi-row `INSERT` (500 rows/statement) |

### 7.3 Module matrix (+40 rows each at `--faktor=1`)

| # | Module / user type | Table(s) | ID start | +40 rows contain | Edge cases (≥ 15 % of rows) |
|:-:|---|---|---|---|---|
| 1 | Customers (`kunde`) | `Benutzer` | 50000 | name, email, phone, birth date, address, K-number | umlauts/ß, max-length name, emoji, RTL, `+` in email, no phone |
| 2 | Members (monthly/yearly) | `Benutzer`, `MitgliedAbo` | 52500 | 20 monthly + 20 yearly + history rows | expired, cancelled today, renews tomorrow, 29 Feb start |
| 3 | Global admins | `Benutzer`, `Mitarbeiter` | 55000 | `mgmt`, P-numbers `P-05xxxx` | username-only (no email) |
| 4–11 | Employees **per role 1…8** | `Benutzer`, `Mitarbeiter`, `MitarbeiterRolle` | 57500 + (r−1)·2500 | 40 per role; 25 % hold 2–3 roles (1..n) | inactive, `AuthQuelle='ldap'`, duplicate display names |
| 12 | Films | `Film` | 50000 | DE/EN titles + descriptions, FSK mix, 2D/3D, DE/OV, premiere ±90 d | 110-char title, no poster, archived |
| 13 | Screenings | `Auffuehrung` | 50000 (40 × 9 halls = 360) | 14-day window, all 9 halls, specials linked | back-to-back, midnight, 3D in a 2D hall (**must be rejected**, negative test) |
| 14 | Bookings | `Reservierung`, `Res_beinh_Platz`, `Res_position` | 50000 | seats, couple seats, lounge, snacks | sold-out show, cancelled, voucher applied, guest (no account) |
| 15 | Vouchers | `Gutschein` | 50000 | amount / percent | expired, blocked, 100 % |
| 16 | Payments | `Zahlung` | 50000 | paypal / stripe / kreditkarte / box office | failed, refunded, `offen` (offline fallback §5.1) |
| 17 | Invoices | `Rechnung` | 50000 | `RE-YYYY-#####`, §14 UStG fields | 0 € invoice (100 % voucher), credit note |
| 18 | Snacks / bar / lounge | `Snack` | 50000 | cocktails, non-alcoholic, finger food, allergens | max-length allergen list |
| 19 | Specials / events | `Special` | 50000 | seasonal, member-only, one-off events | expired, future, inactive |
| 20 | News | `News` | 50000 | DE + optional EN, active/expiry | EN missing (fallback), expired |
| 21 | Guest book | `gaestebuch` | 50000 | ratings 1–5 | HTML/script payloads (**XSS regression**: must render escaped) |
| 22 | Audit / login attempts | `AenderungsLog`, `LoginVersuch` | auto, tagged `Detail='synthetic'` | — | > 5 failures **older** than 15 min (no lockout) |
| 23 | Knowledge base | `WikiArtikel` | 50000 | FAQ entries | very long article (chunking) |
| 24 | LDAP people | LDIF `ou=people` | uid `syn.<first>.<last>.<n>` | mirrors modules 3–11 (same names, `mail=<uid>@cinehaus.local`) | `ou=disabled` entries |
| 25 | NC / Mailcow | `tools/seed_infra.sh --synthetic` | — | 40 events, 40 VTODOs, 40 `.md` SOPs/shift plans; mailboxes come from LDAP (§6.7) | — |

> Table names are taken from `docs/archive/architecture_v2/02_data_model.md`
> and `cinehausdb.sql`. **[VERIFY]** the exact names `News`, `gaestebuch`,
> `Snack` and `WikiArtikel` against the schema first (Phase 2 task TD-01).

### 7.4 Generator skeleton (pseudo-code)

```php
<?php
declare(strict_types=1);
// kino/cli/seed_synthetic.php — conventions identical to seed_bulk.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }
require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/auth.php';

const BAND_START = 50000; const BAND_END = 79999; const SLOT = 2500;
$opt = getopt('', ['faktor::', 'nur::', 'ohne::', 'seed::', 'dry-run', 'ldif::']);
$n   = 40 * max(1, min(62, (int)($opt['faktor'] ?? 1)));
mt_srand((int)($opt['seed'] ?? 20261214));

/** order = FK-safe insert order */
$module = [
    'kunden'      => fn(PDO $p, int $n) => gen_benutzer($p, $n, BAND_START, 'kunde'),
    'mitglieder'  => fn(PDO $p, int $n) => gen_mitglieder($p, $n, BAND_START + SLOT),
    'admins'      => fn(PDO $p, int $n) => gen_personal($p, $n, BAND_START + 2 * SLOT, admin: true),
    'rollen'      => fn(PDO $p, int $n) => gen_rollen_personal($p, $n, BAND_START + 3 * SLOT, SLOT),
    'filme'       => fn(PDO $p, int $n) => gen_filme($p, $n),
    'vorstellung' => fn(PDO $p, int $n) => gen_auffuehrungen($p, $n),      // n × 9 halls
    'buchungen'   => fn(PDO $p, int $n) => gen_buchungen($p, $n),          // free-seat aware
    'gutscheine'  => fn(PDO $p, int $n) => gen_gutscheine($p, $n),
    'zahlungen'   => fn(PDO $p, int $n) => gen_zahlungen_rechnungen($p, $n), // no HTTP calls
    'katalog'     => fn(PDO $p, int $n) => gen_snacks_specials_news($p, $n),
    'gaestebuch'  => fn(PDO $p, int $n) => gen_gaestebuch($p, $n),
    'wissen'      => fn(PDO $p, int $n) => gen_wiki($p, $n),
    'audit'       => fn(PDO $p, int $n) => gen_audit_login($p, $n),
];
$auswahl = filter_modules($module, $opt);           // --nur / --ohne
if (isset($opt['dry-run'])) { print_plan($auswahl, $n); exit(0); }

$pdo = pdo();
$pdo->beginTransaction();
try {
    cleanup_band($pdo, BAND_START, BAND_END);       // reverse FK order, incl. MitarbeiterRolle
    foreach ($auswahl as $name => $gen) {
        $t = microtime(true);
        $rows = $gen($pdo, $n);
        printf("%-12s %6d rows  %5.2fs\n", $name, $rows, microtime(true) - $t);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_synthetic failed: ' . $e->getMessage() . "\n");
    exit(1);
}
if (isset($opt['ldif'])) { write_ldif((string)$opt['ldif'], $pdo); }   // module 24
```

Hard rules: **(a)** payments/invoices are written **directly** (status distribution) and never call simulators, so the generator is core-only. **(b)** No PDF rendering (`--mit-pdf` opt-in only). **(c)** bookings use the same free-seat query as `seed_test_data.php` (no double-booked seats). **(d)** all text is fictional. **(e)** the 8 roles are emitted in role order with `n` holders each, plus a 25 % multi-role overlay.

### 7.5 Stress & acceptance criteria

| ID | Test | Data | Target |
|---|---|---|---|
| T-01 | idempotency | run twice | identical `COUNT(*)` per table; exit 0 |
| T-02 | volume | `--faktor=1` | ≥ 40 rows in every module of §7.3; roles 1–8 each ≥ 40 holders |
| T-03 | stress | `--faktor=25` on 2 vCPU / 6 GB | generator < 10 min; MariaDB stays under its 1 GB cap |
| T-04 | page latency | after T-03 | p95 < 800 ms for `home`, program, seating chart, `admin_statistiken` (`ab -n 200 -c 10`) |
| T-05 | permission matrix | modules 3–11 | every role × protected page returns the expected 200/403 (data-driven `tests/e2e_rbac.sh`) |
| T-06 | XSS regression | module 21 payloads | escaped output, no `<script>` in DOM |
| T-07 | LDAP parity | module 24 LDIF | `ldapsearch` count == DB employees with `AuthQuelle='ldap'` |
| T-08 | core-only | switches OFF | T-01…T-06 also pass with only web + db running |

---

## 8. Consolidated fix backlog (input for `PROJECT_MANAGEMENT_PLAN.md`)

| Priority | IDs |
|---|---|
| P0 — reproducibility blockers | F-01, F-02, F-03, F-08, F-15 |
| P1 — control & decoupling | F-04, F-05, F-06, F-12, F-13, §5 (integrations.php, MailOutbox, offline payment) |
| P2 — IAM | F-07, F-09, F-10, F-16…F-20, §6.9 I-01…I-09 |
| P3 — QA & data | F-22, §7 (seed_synthetic, e2e_core_only, e2e_rbac) |
| P4 — docs & hygiene | D-01…D-10, F-11, F-14, F-21, style-guide gap §2.3 |

---

## 10. Execution record — Rev. 39 (implemented December 2026)

### 10.1 Findings — status

| ID | Sev. | Status | Evidence in repo |
|---|---|---|---|
| F-01 | Critical | ✅ fixed | `docker-compose.yml` mounts `./kino/sql/cinehausdb.sql` |
| F-02 | Critical | ✅ fixed | `pdo_mysql` in `Dockerfile` + `docker/dev/apache/Dockerfile` |
| F-03 | High | ✅ fixed | simulators 8181–8184 (`simulations/simctl.sh`), prod web 8090 |
| F-04 | High | ✅ fixed | `tools/docker_proxy.py` `--profile` before `up`, office/talk whitelisted |
| F-05 | High | ✅ fixed | `DOCKER_PROXY_BIND` env (default 127.0.0.1) |
| F-06 | High | ✅ fixed | `tools/stack_registry.json` + `stack_model.py` + GUI per-container switches |
| F-07 | High | ✅ fixed | RBAC schema + `hat_recht()`/`requireRecht()` + LDAP login (`auth_ldap.php`) |
| F-08 | High | ✅ fixed | LDIF templates + `docker/dev/bin/ldap-render.sh` (password only from `.env`) |
| F-09 | Medium | ✅ fixed | `LdapClient`: filter/DN escaping split, `{SSHA}`, 3 s timeout |
| F-10 | Medium | ✅ fixed | rewritten `docker/dev/mailcow/LDAP.md` (IdP UI) + override template |
| F-11 | Medium | ✅ fixed | `x-logging`, pinned collabora, new `.env` secrets, LDAP render |
| F-12 | Medium | ✅ fixed | RAM budget bar + confirm dialog; Mailcow default documented as OFF on 6 GB |
| F-13 | Medium | ✅ fixed | `NEXTCLOUD_TRUSTED_DOMAINS` incl. `host.docker.internal` |
| F-14 | Low | ✅ fixed | prod compose keeps `unless-stopped`, dev `restart: "no"` documented |
| F-15 | High | ✅ fixed | vhost logs → `/proc/self/fd/1|2`, PHP `error_log` → stderr |
| F-16 | High | ✅ fixed | `nc-provision.sh` (real occ keys, active config, admin mirror, groupfolders) |
| F-17 | Medium | ✅ fixed | LDAP `admin` mail = `admin@cinehaus.local`; role groups aligned with DB seeds |
| F-18 | Medium | ✅ fixed | Mailcow doc + `seed_infra.sh` use `/api/v1/…` JSON |
| F-19 | High | ✅ fixed | empty password rejected before bind (both auth_ldap + LdapClient) |
| F-20 | Medium | ✅ fixed | `svc_webapp` (write) / `svc_nextcloud` / `svc_mailcow` (read-only) |
| F-21 | Info | 📝 documented | osixia image noted as dev-only (`REQUIREMENTS_AND_ARCHITECTURE.md`) |
| F-22 | Medium | ✅ fixed | `seed_sim_test_data.php` cleans its own rows (band/idempotent) |

### 10.2 Documentation drift — status

| ID | Status | Fix |
|---|---|---|
| D-01 | ✅ | `INSTALLATION_DOCKER_CONTAINERS.md` §0/§2 → PHP 8.5, `20_nextcloud_db.sh` |
| D-02 | ✅ | §6 → `docker exec -it cinehaus-db mariadb -u root -p cinemagsys` |
| D-03 | ✅ | `TESTING_AND_QA.md` §4 → `docker exec cinehaus-web php cli/seed_all.php` |
| D-04 | ✅ | `REQUIREMENTS_AND_ARCHITECTURE.md` §2 → PHP 8.5, coturn/collabora services, `ou=services` |
| D-05 | ✅ | `AGENT.md` → `docs/archive/legacy/`; `docs/README.md` index updated (Rev. 39) |
| D-06 | ✅ | `AGENT.md` lists both smoke URLs (`:8081` and classic LAMP path) |
| D-07 | ✅ | `cinehausdb.sql` header → PHP 8.5 / MariaDB 11.4 |
| D-08 | ✅ | `seed_all.php` docblock: deprecated SQL references removed |
| D-09 | 📝 planned | `flach/` remains the Rev. 32 reference; merge scheduled (WP-DOC) |
| D-10 | ✅ | `INSTALLATION_DOCKER_CONTAINERS.md` §1 preflight + seed checklist |

### 10.3 What could not be verified here (manual gates)

No Docker daemon/LDAP/Nextcloud/Mailcow was available in the build
environment. These acceptance steps remain **manual** on the host:

```bash
docker exec cinehaus-web php -m | grep -E 'pdo_mysql|ldap|intl'    # F-02
bash docker/dev/bin/preflight.sh && (cd docker/dev && docker compose up -d --build)
bash tests/smoke.sh http://localhost:8081                          # ≥ 47/49
bash tests/e2e_core_only.sh                                        # S0
bash tests/e2e_rbac.sh                                             # T-05 matrix
docker exec cinehaus-web php cli/ldap_probe.php                    # F-08/F-09
docker compose exec -T nextcloud php occ ldap:test-config s01      # F-16
# Mailcow: IdP UI test + IMAP login (docker/dev/mailcow/LDAP.md §6)
```

Verified in the build environment: PHP 8.5.8 `php -l` on every changed file,
`bash -n` on all new/changed scripts, `python3 -m py_compile`,
`unittest` stack model **7/7**, `python3 tools/code_audit.py` **exit 0**,
`php kino/cli/seed_synthetic.php --dry-run` (13 modules), YAML parse of both
compose files.


