# SYSTEM_DEPENDENCIES_AND_ENV_MATRIX — AI_CINEHAUS_Cinemasystem

> **Scope:** complete, source-referenced dependency matrix for the CINEHAUS cinema
> application, strictly partitioned into **PROD** (minimal, hardened runtime) and
> **DEV/TEST** (additional tooling, mocks, seeders, dev containers).
> Created: 16.12.2026 (Rev. 45 basis) · Phase 01 of `finel_prozese_plaung/`.
> Sources: `Dockerfile`, `docker-compose.yml`, `docker/apache-vhost.conf`,
> `dev_and_test/docker_containers/docker-compose.yml`, `dev_and_test/docker_containers/apache/Dockerfile`, `.env.example`,
> `app/config.php`, `dev_and_test/simulations/simctl.sh`, `dev_and_test/tests/`, `tools/`, `AGENT.md`,
> `README.md` (Rev. 45). Grep evidence for extension usage: `app/` PHP sources (16.12.2026).

## 1. PROD — minimal, hardened runtime

### 1.1 Web / application runtime

| Component | Requirement | Evidence / source |
|---|---|---|
| Web server | **Apache 2.4 + mod_php** (image `php:8.5-apache`) | `Dockerfile` L4–15 |
| PHP | **≥ 8.5** (`php:8.5-apache`; code targets ≥ 8.1, images pinned 8.5) | `Dockerfile`, `README.md` tech stack |
| Extensions (prod image) | `pdo_mysql`, `mysqli`, `ldap`, `intl` — compiled in the prod image | `Dockerfile` L11–15 |
| of which hard-required | `pdo_mysql` (`app/db.php` PDO), `mysqli` (legacy `db()` shim); `curl` is bundled with the official php image — used by `includes/webhooks.php`, `llm_bridge.php`, `ai.php`, `image_bridge.php`, `nextcloud_client.php`, `docker_client.php`, `iam_sync_lib.php`, `tools/fetch_posters.php` | grep 16.12.2026 |
| of which effectively required | `mbstring` (used in 10 files), `openssl` (`includes/secrets.php` AES-256-CBC; argon2id password hashing), `json`, `session`, `filter`, `pcre` (core) | grep 16.12.2026 |
| of which optional | `simplexml` (RSS feeds in `includes/rss.php`; graceful regex fallback since Rev. 22), `ldap` (only with LDAP integration enabled), `intl` (installed in both images; no direct call found in grep) | `includes/rss.php`, `includes/ldap_client.php` |
| Apache modules | `mod_headers`, `mod_deflate`, `mod_expires` — used by `docker/apache-vhost.conf` inside `<IfModule>` guards (recommended); `mod_rewrite` recommended for the HTTPS-redirect vhost | `docker/apache-vhost.conf` L24–48, `GUIDE_Production.md` §A |
| Upload limits | `upload_max_filesize=8M`, `post_max_size=10M` (poster uploads ≤ 5 MB app-side) | `Dockerfile` L17–19 |
| Writable paths | `app/receipts/`, `app/backups/`, `app/cache/` (runtime JSON settings/caches: `pos_config.json`, `beleg_layout.json`, `rss_news.json`, `query/` — Rev. 81), `app/media/movies/poster/archiveposter/` (created + chowned in image) | `Dockerfile` L28–31, L44 (`app/cache` since Rev. 81) |

### 1.2 Database

| Component | Requirement | Evidence |
|---|---|---|
| RDBMS | **MariaDB 11** (`mariadb:11` prod compose; 11.4 in dev compose) | `docker-compose.yml` L61, `dev_and_test/docker_containers/docker-compose.yml` L102 |
| Schema | `app/sql/cinehausdb.sql` (idempotent; 33 tables + `FilmReihe` via `03_archive_migration.sql` = 34) | `app/sql/`, `docs/README.md` |
| Database / user | `cinemagsys` (utf8mb4) · app user `cinehaus_app` **DML-only** (SELECT/INSERT/UPDATE/DELETE) | `app/sql/grants_cinehaus_app.sql` |
| Port exposure | **internal only** (no `ports:` in prod compose, network `ch_core` internal) | `docker-compose.yml` L9–12, L76 |

### 1.3 Secrets (`.env` / environment, gitignored)

`KINO_DB_HOST`, `KINO_DB_USER`, `KINO_DB_PASS`, `KINO_DB_NAME`, `KINO_DEBUG`,
`KINO_API_TOKEN`, `KINO_WEBHOOK_SECRET`, `KINO_SECRET_KEY` (AES key for DB-stored
AI keys), optional fallbacks `OPENAI_API_KEY`, `TMDB_API_KEY`, `KINO_LLM_*`,
`KINO_IMG_*`, live payment `PAYPAL_CLIENT_ID/SECRET`, `STRIPE_SECRET_KEY`,
`KINO_SMTP_PASS`. Source: `.env.example` (values NEVER committed; `test_credentials.md`
is **gitignored since Rev. 45** — `bin/nc-provision.sh` writes generated credentials into
it; earlier revisions committed a fictional-only version).

### 1.4 Optional external services (flag-gated, default OFF, core runs alone)

| Service | PROD relevance | Evidence |
|---|---|---|
| OpenAI-compatible LLM endpoint (cloud or host runtime) | optional — configured in admin panel (DB-first, env fallback); **no AI containers** in the stack | `includes/llm_bridge.php`, `docs/archive/flach/AI_INTEGRATION_GUIDE.md` |
| Image generation endpoint (A1111/ComfyUI/Pollinations) | optional — SVG placeholder fallback | `includes/image_bridge.php` |
| OpenLDAP | optional (`CINEHAUS_INTEGRATION_LDAP`) | `includes/integrations.php`, `ldap_client.php` |
| SMTP server | optional (`php` / `smtp` / `simulation` mail modes) | `includes/mail.php` |
| Payment provider (PayPal/Stripe live) | optional (offline/simulation default) | `includes/payments.php`, `includes/integrations.php` |
| TMDB API | CLI only (`app/tools/fetch_posters.php`) | `.env.example` |

### 1.5 PROD operational CLIs (PHP only — no Python needed)

`dev_and_test/tes_seed/`: `webhook_cron.php` (cron */5), `backup.php --behalten=14` (cron),
`prune.php` (retention: KiLog 90 d, ApiZugriff/LoginVersuch/ChatNachricht 30 d),
`config_check.php`, `mail_queue.php`, `iam_sync.php`, `ldap_probe.php`,
`optimize_images.php` (WebP via optional `cwebp` binary), `gdpr_delete.php`,
`csv_export.php`, `reset_password.php`.
**Not PROD:** `seed_*.php`, `seed_all.php` (demo/test data only).

### 1.6 PROD compose contract (root `docker-compose.yml`, project `cinehaus-prod`)

Services: `web` + `db` only · published port `127.0.0.1:8090:80` (loopback; put a TLS
reverse proxy in front) · networks `ch_core` (internal) + `ch_edge` · volume
`cinehaus-db` · schema auto-import on first start
(`./app/sql/cinehausdb.sql:/docker-entrypoint-initdb.d/10-cinehausdb.sql:ro`,
idempotent) · healthchecks `web`+`db` · **no CPU/RAM limits since Rev. 47** ·
log rotation 10m×3.
Optional mail server (Rev. 50, December 2026): service `stalwart-mail`
(`stalwartlabs/stalwart:v1.3.1` pinned, network `ch_edge`, bind
`./data/stalwart-mail:/opt/stalwart`, ports 25/465/587/993 + Web Admin host
**8091** → container 8080) — managed via the root compose or the Cinehaus
Control GUI; dev stack: profile `mail` (`127.0.0.1:8091`, named volume
`stalwart_data`). See [`STALWART_MAIL_DOCKER.md`](STALWART_MAIL_DOCKER.md).

## 2. DEV/TEST — additional tooling (not for production)

### 2.1 Dev Docker stack (`dev_and_test/docker_containers/docker-compose.yml`, project `cinehaus-dev`)

| Service | Image / build | Profile | Host port (loopback) | Limits |
|---|---|---|---|---|
| web | `build: ./apache` (php:8.5-apache) | core | `127.0.0.1:8081` | – |
| db | `mariadb:11.4` + `initdb/05_cinehausdb.sh` auto-import | core | – | – |
| phpmyadmin | `phpmyadmin:5` | `tools` | `127.0.0.1:8082` | – |
| ldap | `build: ./ldap` (osixia/openldap) | `identity` | – | – |
| lam (phpLDAPadmin) | `build: ./phpldapadmin` | `identity` | `127.0.0.1:8085` | – |
| nextcloud-db (**Rev. 45 new**) | `postgres:16-alpine` | `nextcloud` | – | – |
| nextcloud | `nextcloud:29-apache` | `nextcloud` | `127.0.0.1:8080` | – |
| collabora | `collabora/code:24.04.13.2.1` | `office` | – (internal) | – |
| coturn | `coturn/coturn:4.6.2` | `talk` | udp 3478 / tcp 5349 | – |
| stalwart-mail (**Rev. 50 new**) | `stalwartlabs/stalwart:v1.3.1` | `mail` | `127.0.0.1:8091` (+ SMTP/IMAP loopback 25/465/587/993) | – |

*Limits column: **–** = none. Rev. 47 removed all `deploy.resources.limits` from both compose
files; the Control Center budget guard uses planning values from `stack_registry.json` only.*
*Rev. 49: Mailcow komplett entfernt (kein externer Mail-Stack mehr).*

Networks: `ch_core` (internal), `ch_edge`, `cinehaus_integration` (external, shared
integration network). Helper scripts: `dev_and_test/docker_containers/bin/preflight.sh`, `ldap-render.sh`,
`ldap-reset.sh`, `nc-provision.sh`, `db-sync-credentials.sh`, `db-ensure-schema.sh`,
`apply-ldap-acl.sh`. Env: `dev_and_test/docker_containers/.env` (gitignored) from `.env.example`.

**Independent group starts:** the 34 registry targets split into **Core (7, `profile: null`
+ `core_preset: true`)** · **Management (17, profile-gated)** · **Simulation (10 bundles,
`profile: sim`, no deps)**. Core starts emit zero `--profile` flags; each Management
profile starts on its own; Simulation bundles run stand-alone (need only the external
`cinemagsys_integration` network). Commands, gating and dependency table:
[`GUIDE_INDEPENDENT_GROUP_STARTS.md`](GUIDE_INDEPENDENT_GROUP_STARTS.md).

### 2.2 Dev web image differences (DEV-only, never in PROD)

`dev_and_test/docker_containers/apache/Dockerfile`: extra PHP extensions **`gd`, `zip`, `imagick`**
(+ `default-mysql-client`, `curl`); `a2enmod rewrite headers deflate`; `php-dev.ini`.
Grep 16.12.2026: **no GD/Imagick/ZipArchive calls in `app/` code** → the dev-image
extras serve tooling/debugging only.

### 2.3 Simulators (`dev_and_test/simulations/`, ephemeral Docker containers)

`python3`-based mock servers (stdlib only) + `simctl.sh`:
paypal **8181**, stripe **8182**, credit_card **8183**, mail HTTP **8184** + SMTP **2525**
(host ports; container ports unchanged — Rev. 39 F-03 moved 808x → 818x).

### 2.4 Host tooling (DEV/TEST only)

| Tool | Version | Used by |
|---|---|---|
| Rust toolchain (`rustc`/`cargo`) + X11/Wayland libs | stable ≥ 1.80 | **Rev. 86 native ContainerControl GUI** — `dev_and_test/cinema_containercontrol/` (eframe/egui + tokio); build/run `cargo run --release` |
| Python 3 (+ Tkinter/`customtkinter` only for the archived legacy GUI) | 3.x | `dev_and_test/tools_dev/docker_proxy.py`, `code_audit.py`, `stack_model/executor.py`, `dev_and_test/tests/test_*.py`, `dev_and_test/tests/db_probe.py`, `dev_and_test/tests/seed_*.py`; legacy Python Control GUI removed in Rev. 87 (shim `tools_dev/cinehaus_control_gui.py`) |
| Docker Engine + Compose v2 | — | dev stack, simulators, `preflight.sh` |
| Git | — | repo workflow |
| `phpcs` (optional, via `phpcs.xml.dist`) / `ruff` (optional, via `ruff.toml`) | — | code gates (`python3 dev_and_test/tools_dev/code_audit.py` mandatory, must exit 0) |
| `cwebp` | — | optional WebP sidecars (`optimize_images.php --apply`) |
| Local LAMP alternative | Apache 2.4 + PHP 8.5 + MariaDB | `docker/local-apache/cinehaus.local.conf`, `tools/install_lamp_ubuntu.sh` (optional path, multi-developer vhost) |

### 2.5 Test suite & fixtures

| Asset | What | Needs |
|---|---|---|
| `dev_and_test/tests/smoke.sh` | baseline route/asset smoke (baseline **47/49**; 2 pre-existing seat-data deviations) | curl + running app + `.env` |
| `dev_and_test/tests/e2e_rev16.sh`, `e2e_rev23.sh`, `e2e_rev32.sh`, `e2e_admin_shell.sh`, `e2e_g802_guards.sh` | E2E route/feature suites | running dev stack |
| `dev_and_test/tests/e2e_core_only.sh` (S0), `dev_and_test/tests/e2e_rbac.sh` + `rbac_matrix.csv` | core-only gate, RBAC matrix | dev stack |
| `dev_and_test/tests/api_smoke.php`, `dev_and_test/tests/ki_mock_test.php`, `dev_and_test/tests/checkout_chain_test.php` | PHP harnesses | php CLI |
| `dev_and_test/tests/test_*.py` (5 files), `db_probe.py`, `db_diag.py`, `seed_testaccounts.py`, `seed_simulatedata.py` | unit/static tests + fixtures | python3 (+ DB access) |
| `dev_and_test/tes_seed/seed_all.php` (+ 12 `seed_*`, `--ohne=…`, `--mit-synthetic`, `--benutzer=N`) | demo data orchestration, fixed ID bands | DEV DB only |
| `.github/workflows/ci.yml` | CI gate (syntax + code_audit) | GitHub Actions |

## 3. Component / environment matrix (single view)

| Component | PROD | DEV/TEST | Source |
|---|:--:|:--:|---|
| Apache 2.4 + mod_php (PHP 8.5) | ✅ | ✅ (`build: ./apache`) | `Dockerfile`, `dev_and_test/docker_containers/apache/` |
| MariaDB 11 | ✅ | ✅ (11.4, auto-import) | compose files |
| phpMyAdmin | – | ✅ `tools` | `dev_and_test/docker_containers/docker-compose.yml` |
| OpenLDAP + phpLDAPadmin | optional flag | ✅ `identity` | compose, `integrations.php` |
| Nextcloud + PostgreSQL 16 + Collabora + coturn | – | ✅ profiles | compose (Rev. 45) |
| Stalwart mail server (Docker, GUI-managed) | ✅ optional service (root compose) | ✅ | `docker-compose.yml`, `stalwart_service.py`, [`STALWART_MAIL_DOCKER.md`](STALWART_MAIL_DOCKER.md) |
| Payment/mail simulators (Python) | – | ✅ | `dev_and_test/simulations/` |
| Control Center GUI (Rev. 86 native Rust) / Docker proxy | – | ✅ | `dev_and_test/cinema_containercontrol/` (eframe/egui + tokio; legacy Python removed in Rev. 87), `dev_and_test/tools_dev/docker_proxy.py` (read-only since Rev. 41) |
| AI containers (Ollama/ComfyUI) | ❌ none | ❌ none (endpoints configured in admin panel) | README, `.env.example` |
| Python runtime | ❌ not needed | ✅ (stdlib; `customtkinter` only for the archived legacy GUI) | `AGENT.md` §6 |
| Rust runtime (build-time dev toolchain) | ❌ not needed | ✅ (eframe/egui + tokio — Rev. 86 ContainerControl GUI) | `dev_and_test/cinema_containercontrol/Cargo.toml`, ADR-Rev86-01 |
| `gd`, `zip`, `imagick` PHP ext. | ❌ | ✅ dev image only | dev Dockerfile |
| Seeders (`seed_*.php`) | ❌ | ✅ | `dev_and_test/tes_seed/` |
| Test suites (`dev_and_test/tests/`) | ❌ | ✅ | `dev_and_test/tests/` |

## 4. Drift notes fixed alongside this matrix (Phase 01)

- `GUIDE_Production.md`: stale claim that `test_credentials.md` is gitignored; gitignore list corrected; Rev. 45 compose facts cross-referenced to this matrix.
- `GUIDE_Test_Environment.md`: simulator ports 8081–8084 → **8181–8184** (Rev. 39 F-03); smoke URL → dev-stack `http://localhost:8081`; stale `.gitignore` statement about `test_credentials.md` corrected.
- `docs/README.md`: planning-folder links updated from `00_future_project/` → `project/requirements/rcode_capture-code-implementer/`.
- Hardware note: Rev. 45 added `nextcloud-db` (PostgreSQL). **Rev. 47:** all CPU/RAM `deploy.resources.limits`
  were removed from both compose files (client order) — the former worst-case limit sum (5,376 MB / 4.85 vCPU,
  ledger §4) no longer applies; README, ledger §4 and guidelines updated accordingly.
- **Rev. 46 (Phase 03):** all dev/test assets are consolidated under `dev_and_test/`
  (`tests/`, `simulations/`, `docker_containers/`, `tools_dev/`, `bin/demo.sh`). The legacy
  root paths (`tests`, `simulations`, `tools`, `docker/dev`) were **removed** in
  Rev. 46 (compat symlinks deleted) — sections 2–3 of this matrix use the canonical
  `dev_and_test/...` paths exclusively. See `dev_and_test/README.md`.

