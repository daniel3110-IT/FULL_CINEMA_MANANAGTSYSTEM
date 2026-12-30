# SYSTEM_INFRASTRUCTURE.md – Architecture, data, APIs, DevOps & security

> **Status:** code analysis Rev. 39 (December 2026). Every statement is backed by the source
> code (file paths given). **Recommendations** and **assumptions** are explicitly marked.
> **No real secrets** are reproduced — only variable names and placeholders from the committed
> `*.env.example` templates.
> **Translation:** English version completed Rev. 65 (21.12.2026).

---

## 1. System architecture

### 1.1 Guiding principle: "Core + optional integrations"

Since Rev. 39 the system strictly separates a **Core** that must always run
(Apache + PHP + MariaDB) from **integrations** that can be enabled individually and, when
absent, return a structured error response **without a network call**
(`app/includes/integrations.php`).

```php
// app/includes/integrations.php
function integration_guard(string $name): ?array
{
    if (integration_enabled($name)) {
        return null;
    }
    return [
        'ok'    => false,
        'data'  => null,
        'error' => "Integration '" . strtolower($name) . "' is switched off.",
    ];
}
```

Flag resolution order: `dev_and_test/docker_containers/integrations.json` (written by the Control Center,
mounted read-only) → env `CINEHAUS_INTEGRATION_<NAME>` → default **OFF**.
Flag names: `ldap`, `nextcloud`, `payment_sim`, `mail_sim`, `llm`, `office`, `talk` (Rev. 49: `mailcow` removed).

### 1.2 High-level architecture

Browser -> Apache/PHP 8.5 front controller (`app/index.php`, 96 routes) -> MVC trios
(`pages/` -> `controllers/` -> `views/`) -> `includes/` helpers -> MariaDB `cinemagsys` (89 tables).
Cross-cutting: RBAC (`auth.php`, permission union since Rev. 85), i18n (`__t`), switchable
integrations (LDAP, Nextcloud, ERP, SSO, mail, AI - `integrations.json` -> env -> OFF).
Container topology/ports/sim fleet: `DOCKER_AND_INFRASTRUCTURE.md` (repo root);
full system map: `SYSTEM_OVERVIEW_AND_SITEMAP.md`.
### 1.3 Request lifecycle (web)

```mermaid
sequenceDiagram
    participant B as Browser
    participant I as index.php
    participant S as security.php / auth.php / i18n.php
    participant P as pages/ROUTE.php
    participant D as db.php (PDO singleton)

    B->>I: GET index.php?seite=program
    I->>D: require db.php (+ config.php loads .env)
    I->>S: sec_heads_anwenden() → X-Frame-Options, nosniff, Referrer, Permissions-Policy
    I->>S: session_start_secure() (httponly, SameSite=Lax, 30 min timeout)
    I->>I: alias map (old DE routes) → Seite::tryFrom() (whitelist, else 404)
    I->>I: ob_start() (allows later redirects)
    I->>P: include header.php → pages/program.php → footer.php
    P->>D: db()->prepare(...) / pdo()->prepare(...)
    P-->>B: HTML (status 200/403/404)
```

Special cases before the layout: `logout` (real redirect) and `chat_status`, `chat_send` and
`chat_kontakt` (pure JSON via `pages/chat_endpoint.php`).

> **Finding (bug):** `pages/chat_endpoint.php` additionally implements `chat_vorschlaege`, and
> `assets/js/chat.js` calls `index.php?seite=chat_vorschlaege`. However, the value is missing
> from the `enum Seite` **and** from the special-case condition in `index.php` →
> `Seite::tryFrom()` returns `null` → HTTP 404 (HTML). The widget silently falls back to its
> built-in chips; the admin-configured quick questions (`Konfiguration.ki_chat_vorschlaege`)
> are never shown.
> **Fix recommendation:** add `case ChatVorschlaege = 'chat_vorschlaege';` and include it in
> the `in` condition of the JSON endpoints.

### 1.4 Background and batch processes ("workers")

There is **no** queue worker daemon. Asynchronous work runs via CLI scripts started by cron
or from the Control Center. All of them abort outside the CLI with 403
(`if (PHP_SAPI !== 'cli')`).

| Process | File | Trigger | Task |
|---|---|---|---|
| Mail outbox | `dev_and_test/tes_seed/mail_queue.php [--batch=25] [--status]` | cron (example in the header: every 5 min) | deliver `MailOutbox`, max. `mail_outbox_max_versuche` (5) |
| Webhooks | `dev_and_test/tes_seed/webhook_cron.php` | cron (every 5 min) | send changed reservations since `webhook_last_run` signed to targets |
| IAM sync | `dev_and_test/tes_seed/iam_sync.php` | GUI button / manual | DB roles ↔ LDAP groups |
| Backup | `dev_and_test/tes_seed/backup.php` | manual/cron | SQL dump to `app/backups/` |
| GDPR deletion | `dev_and_test/tes_seed/gdpr_delete.php` | manual | delete/anonymise personal data |
| Config check | `dev_and_test/tes_seed/config_check.php` | manual | environment check |
| Seeds | `dev_and_test/tes_seed/seed_all.php [--ohne=…] [--mit-synthetic]` | manual | all seeders, each in its own PHP process (`passthru`) |
| Knowledge base | `dev_and_test/tes_seed/import_knowledge.php`, `knowledge_pages_sync.php` | seed/manual | `app/knowledge/*.md` → `WikiArtikel` |
| Assets | `app/tools/fetch_posters.php`, `generate_halls.php`, `icon_generator.php`, `generate_content_images.php`, `generate_ai_images.php` | manual | posters, hall SVGs, icon sprite, illustrations |

---

## 2. Tech stack matrix

| Layer | Technology | Version (evidenced) | Purpose | Location |
|---|---|---|---|---|
| Backend language | PHP | 8.5 (`php:8.5-apache`); AGENT.md: ≥ 8.1 | whole web app, API, CLI | `Dockerfile`, `dev_and_test/docker_containers/apache/Dockerfile` |
| Web server | Apache 2.4 + mod_php | from image | front controller, vhost, headers, deflate, caching | `docker/apache-vhost.conf`, `dev_and_test/docker_containers/apache/cinehaus-dev.conf` |
| PHP extensions | `pdo_mysql`, `mysqli`, `ldap`, `intl` (prod) + `gd`, `zip`, `imagick` (dev); `curl`, `mbstring`, `xml`, `opcache` built in | – | DB, IAM, images, HTTP | Dockerfiles |
| Database | MariaDB | 11.4 (dev) / 11 (prod) | relational data, 32 tables, InnoDB, utf8mb4 | `dev_and_test/docker_containers/docker-compose.yml`, `app/sql/cinehausdb.sql` |
| DB access | PDO + own mysqli compatibility shim | – | `pdo()` for new code, `db()` legacy | `app/db.php` |
| Frontend | HTML (SSR), CSS custom properties, vanilla ES modules | – | UI without framework/bundler/CDN | `app/assets/` |
| Font/icons | Open Sans (OFL, local), SVG sprite (32 icons) | – | typography, icons | `assets/fonts`, `assets/img/icons` |
| PDF | own `PdfWriter` (pure PHP) | – | invoices §14 UStG, booking confirmations | `app/includes/pdf.php`, `receipt.php` |
| E-mail | own SMTP client (`fsockopen`, AUTH LOGIN, STARTTLS) / `mail()` / simulator | – | receipts, confirmations | `app/includes/mail.php` |
| Payments | PayPal Orders v2, Stripe PaymentIntents (live, best effort), simulators, offline | – | checkout | `app/includes/payments.php` |
| LLM | OpenAI-compatible API (`/v1/chat/completions`, `/v1/embeddings`) | – | chat, RAG embeddings, concierge | `includes/ai.php`, `llm_bridge.php` |
| LLM providers | LM Studio :1234, Ollama :11434, llama.cpp, vLLM, OpenAI cloud | – | selectable per admin panel/env | `ki_provider_voreinstellungen()` |
| RAG | brute-force cosine in PHP, float32 BLOB | – | knowledge base for the Kinobot | `includes/rag.php` |
| Image AI | A1111 :7860, ComfyUI :8188, Pollinations.ai, SVG fallback | – | decorative images, poster placeholders | `includes/image_bridge.php` |
| IAM | OpenLDAP (`osixia/openldap:1.5.0`) + phpLDAPadmin `0.9.0` | – | central identity, groups = roles | `dev_and_test/docker_containers/docker-compose.yml`, `ldap_client.php`, `auth_ldap.php` |
| Groupware | Nextcloud `29-apache`, Collabora `24.04.13.2.1`, coturn `4.6.2` | – | files, calendar, office, talk | dev compose, `nextcloud_client.php` |
| Mail server | – (Rev. 49: Mailcow completely removed) | – | `MailOutbox`/SMTP | `includes/mail.php` |
| DB admin | phpMyAdmin `5` | – | dev tool (profile `tools`) | dev compose |
| Simulators | Python stdlib HTTP servers in Docker | – | PayPal/Stripe/card/mail mocks | `dev_and_test/simulations/` |
| Host tooling | Python 3.11+ (ruff `py311`), `customtkinter`, stdlib | – | Control Center GUI, Docker proxy, stack model, code audit | `tools/` |
| Containers | Docker Compose (profiles, healthchecks, limits, networks) | – | dev + prod | `docker-compose.yml`, `dev_and_test/docker_containers/` |
| Linting | `php -l`, PHP_CodeSniffer (PSR-12), ruff, `bash -n`, `dev_and_test/tools_dev/code_audit.py` | – | quality gates | `phpcs.xml.dist`, `ruff.toml` |
| Tests | Bash+curl smoke/E2E, Python `unittest`, PHP CLI probes | – | regression | `dev_and_test/tests/` |
| External data | TMDB API, Wikipedia (`og:image`), RSS (7 feeds) | – | posters, news | `app/tools/fetch_posters.php`, `includes/rss.php` |

**Deliberately NOT in the stack:** Composer/vendor packages, Node/npm, bundler, CSS framework
(Bootstrap was removed in phase U5), ORM, template engine, message broker, Redis, AI containers, n8n.

---

## 3. Data model & API interfaces

### 3.1 Database principles

- **One** idempotent file: `app/sql/cinehausdb.sql` (1,606 lines, 32 `CREATE TABLE IF NOT EXISTS`,
  48 `INSERT` blocks with static test data). Upgrades of old DBs via **guarded ALTERs**
  (`information_schema` check + `PREPARE/EXECUTE`).
- DB name `cinemagsys`, engine InnoDB, `utf8mb4_unicode_ci`.
- App user `cinehaus_app` has **DML only** (`app/sql/grants_cinehaus_app.sql`:
  `GRANT SELECT, INSERT, UPDATE, DELETE`). Schema changes run as root.
- Identifiers (tables/columns) are **German and frozen** (code style guide §1).
- Supplementary SQL seeds without PHP: `00_setup_db_and_users.sql` (DB +
  `cinehaus_app` for `localhost` **and** `127.0.0.1` + grants),
  `01_seed_accounts.sql`, `02_seed_bulk.sql`.

### 3.2 ER diagram & table overview

Current schema: **89 tables** in `app/sql/cinehausdb.sql` (single idempotent file, root import,
guarded blocks). Domain groups, relationships and per-table notes: `03_Database_and_DataModels/`
(01_er_diagram_and_overview.md, 02_core_schemas.md). Complete table list by domain:
`SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` section 2.1. (The former "32 tables" count is
obsolete: Rev. 53 -> 41, Rev. 83 -> 77, Rev. 84/85 -> 89.)
### 3.4 Internal interfaces (browser ↔ server)

| Endpoint | Method | Auth | Response | Limits |
|---|---|---|---|---|
| `index.php?seite=<route>` | GET/POST | session + CSRF on POST; `requireRolle`/`requireRecht` | HTML | login: 5 failed attempts/email/15 min |
| `index.php?seite=chat_status` | GET | session | `{aktiv, csrf}` | – |
| `index.php?seite=chat_send` | POST JSON `{frage, csrf}` | session CSRF | `{antwort, quellen}` or `{fehler}` | 20 messages/session/10 min, question ≤ 500 chars, history 10 |
| `index.php?seite=chat_kontakt` | POST JSON `{name, email, nachricht, csrf}` | session CSRF | `{hinweis}` | 5/session/10 min (runs even with `ki_aktiv=0`) |
| `index.php?seite=chat_vorschlaege` | GET | – | `{vorschlaege: []}` | **not routable (bug, see 1.3)** |
| `receipt_preview.php` | GET | `mgmt`, path whitelist check | PDF inline | – |
| `api/docs/` | GET | – | interactive "swagger-like" API docs (dependency-free) | – |

### 3.5 REST API v1 (`app/api/index.php`)

Auth `X-API-Token` (`KINO_API_TOKEN`), rate limit 300 req/min/IP, brute-force lockout, error
envelope `{error:{code,message}}` + legacy `{fehler,code}`. **29 route case labels** (measured
2026-12-24): `health`, `filme`, `film`, `archiv`/`archive`, `bar`, `gastronomie`, `saele`,
`specials`, `vouchers`, `vorstellungen`, `reservierungen`, `reservierung`, `ki_status`, `umsatz`,
`lager`, `zahlungen`, `rechnungen`, `mitglieder`, `security`, `icons`, `benutzer`, `ldap_gruppen`,
`ldap_benutzer`, `nc_dateien`, `nc_kalender`, `film_ratings`, `persoenlichkeiten` (+ `ki/status`).
Spec `app/api/openapi.yaml`; complete interface map incl. v2/internal/webhooks:
`INTERFACES_AND_DEPRECATED_AUDIT.md` (sections 1.2-1.5).
### 3.6 AI integrations

Bridge: `includes/ai.php`, `llm_bridge.php`, `image_bridge.php`, `rag.php`; runtime = LM Studio
(`http://localhost:1234/v1`) or any configured endpoint; contract fragment
`app/contracts/ai_endpoint.json`; config keys in `admin_ai`; RAG knowledge in `app/knowledge/`
+ `WikiArtikel`/`KiChunk`. Details: `06_AI_and_Automation/` + `docs/processes/API_ROUTING_MATRIX.md`.
### 3.7 Further external interfaces

| Direction | Interface | Client | Security |
|---|---|---|---|
| outgoing | webhooks `reservierung_geaendert` | `includes/webhooks.php` + `dev_and_test/tes_seed/webhook_cron.php` | header `X-Cinehaus-Signatur` = HMAC-SHA256(body, env `KINO_WEBHOOK_SECRET`) |
| outgoing | payment simulators `POST /api/zahlung` | `payments.php` (`file_get_contents`, 6 s timeout) | local, flag `payment_sim` |
| outgoing | PayPal Orders v2 / Stripe PaymentIntents | `zahlung_live_paypal()` / Stripe path | env `PAYPAL_CLIENT_ID/_SECRET`, `STRIPE_SECRET_KEY` |
| outgoing | SMTP / mail simulator `POST /api/send` | `mail.php` | password only as env NAME (`mail_smtp_pass_env`) |
| outgoing | LDAP bind/search | `LdapClient`, `auth_ldap.php` | service account `cn=svc_webapp,ou=services,…`; `LDAP_TLS=false` dev only |
| outgoing | Nextcloud WebDAV/CalDAV/OCS | `NextcloudClient` | secrets as env names |
| outgoing | Docker proxy `:9736` | `DockerProxyClient` | `X-Proxy-Token`, whitelist of services/profiles/actions |
| outgoing | RSS (7 feeds) | `includes/rss.php` | 60-min file cache `app/cache/rss_news.json`, regex fallback without `simplexml` |
| outgoing (CLI) | TMDB / Wikipedia | `app/tools/fetch_posters.php` | env `TMDB_API_KEY`; quality gate ≥ 150×200 px |

---

## 4. Deployment & DevOps

### 4.1 Three operating variants

| Variant | Entry | Web | DB | Secrets |
|---|---|---|---|---|
| **A – host LAMP** | `tools/install_lamp_ubuntu.sh`, `docker/local-apache/cinehaus.local.conf` | host Apache, DocumentRoot `app/` (webroot is a **copy** under `/var/www/html/RecodeKI_WebsieteKino`) | local MariaDB, import as root | project `.env` or `SetEnv` per vhost |
| **B – Docker dev** | `dev_and_test/docker_containers/docker-compose.yml` (project `cinehaus-dev`) | `cinehaus-web` :8081, bind mount `../../kino` | `cinehaus-db` MariaDB 11.4, auto-import on first start | `dev_and_test/docker_containers/.env` via `env_file` |
| **C – production (compose)** | `docker-compose.yml` in root (project `cinehaus-prod`) + `Dockerfile` | image `php:8.5-apache` with baked-in `app/`, :8090 loopback only | MariaDB 11, no host port | root `.env` (required values via `${VAR:?}`) |

### 4.2-4.3 Dev stack topology & local setup

Full container inventory (63 targets), ports and profiles: `DOCKER_AND_INFRASTRUCTURE.md`.
Step-by-step: `SYSTEM_OPERATIONS_DEV_TEST_PROD_AND_DATA_GUIDE.md` section 1. Quick start:

    bash dev_and_test/docker_containers/bin/preflight.sh && (cd dev_and_test/docker_containers && docker compose up -d --build)
    docker exec cinehaus-web php cli/seed_all.php      # or: bash dev_and_test/bin/demo.sh seed
### 4.4 Build process

There is **no** asset build (no npm, no bundler, no transpilation). "Build" means:

| Step | Command | Result |
|---|---|---|
| Prod image | `docker compose up -d --build` (root) | `php:8.5-apache` + `mysqli pdo_mysql ldap intl`, upload limits 8M/10M, vhost, `COPY app/` |
| Dev image | `docker compose up -d --build` (in `dev_and_test/docker_containers`) | additionally `gd zip imagick`, `a2enmod rewrite headers deflate`, `php-dev.ini` |
| Generated assets | `php app/tools/icon_generator.php`, `generate_halls.php`, `generate_content_images.php` | sprite/icons, hall SVGs, illustrations (idempotent, committed) |
| Image optimisation | `php dev_and_test/tes_seed/optimize_images.php [--apply]` | size report, WebP sidecars via `cwebp` |

**CI/CD:** there is **no** pipeline in the repository (`.github/` and `.gitlab-ci.yml` are missing).
All gates run manually (see `CODE_GUIDELINES.md`). Deployment = build the image + compose on the
target host; no registry push, no rollout script.

### 4.5 Environment variables (names only, no values)

Source: `.env.example` (root) and `dev_and_test/docker_containers/.env.example`. `app/config.php` loads
the root `.env` itself (own parser, no Composer package); **real environment variables always win**.

| Group | Variables | Required | Used in |
|---|---|---|---|
| Database (app) | `KINO_DB_HOST`, `KINO_DB_USER`, `KINO_DB_PASS`, `KINO_DB_NAME` | **yes** (`KINO_DB_PASS`) | `config.php`, compose |
| Database (root/dev) | `KINO_DB_ROOT_PASS` (prod), `MARIADB_ROOT_PASS`, `DB_PUBLISH` (dev) | yes (compose) | compose |
| Operations | `KINO_DEBUG` (0/1), `CINEHAUS_ENV` (vhost `SetEnv`) | no | `config.php` |
| REST/webhooks | `KINO_API_TOKEN` (empty → API 503), `KINO_WEBHOOK_SECRET` (empty → unsigned), `KINO_API_TOKEN_ENV` | no | `api/index.php`, `api/ai.php`, `webhooks.php` |
| Secret encryption | `KINO_SECRET_KEY` (generate: `openssl rand -hex 32`) | **strongly recommended** | `includes/secrets.php` |
| LLM fallback | `KINO_LLM_PROVIDER` (auto/lmstudio/ollama/openai/none), `KINO_LLM_BASE_URL`, `KINO_LLM_MODEL`, `KINO_LLM_TIMEOUT`, `OPENAI_API_KEY`, `OPENAI_BASE_URL` | no | `llm_bridge.php` |
| Image fallback | `KINO_IMG_PROVIDER`, `KINO_IMG_BASE_URL`, `KINO_IMG_API_KEY`, `KINO_IMG_WIDTH`, `KINO_IMG_HEIGHT`, `KINO_IMG_TIMEOUT` | no | `image_bridge.php` |
| Integration flags | `CINEHAUS_INTEGRATIONS_FILE`, `CINEHAUS_INTEGRATION_LDAP/_NEXTCLOUD/_PAYMENT_SIM/_MAIL_SIM/_LLM` | no (default OFF) | `integrations.php` |
| Docker proxy | `DOCKER_PROXY_URL`, `DOCKER_PROXY_TOKEN`, `DOCKER_PROXY_BIND`, `DOCKER_PROXY_PORT`, `DOCKER_PROXY_TIMEOUT` | only for the read-only status page (`admin_containers`) | `docker_client.php`, `dev_and_test/tools_dev/docker_proxy.py` |
| LDAP | `LDAP_HOST`, `LDAP_PORT`, `LDAP_BASE_DN`, `LDAP_ADMIN_PASS`, `LDAP_BIND_PASS`, `LDAP_NC_BIND_PASS`, `LDAP_ADMIN_USER_PASS`, `LDAP_TEST_USER_PASS` | profile `identity` | compose, `ldap-render.sh`, `ldap_client.php` |
| Nextcloud/Office/Talk | `NEXTCLOUD_ADMIN_USER/_PASS`, `NEXTCLOUD_DB_NAME/_USER/_PASS`, `COLLABORA_ADMIN_PASS`, `TURN_SECRET` | profiles | compose, `nc-provision.sh` |
| phpMyAdmin | `PMA_USER`, `PMA_PASS` | profile `tools` | compose |
| Live payment | `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `STRIPE_SECRET_KEY` | live only | `payments.php` |
| Mail | `KINO_SMTP_PASS` (name stored in `mail_smtp_pass_env`) | SMTP only | `mail.php` |
| Posters | `TMDB_API_KEY` | no | `fetch_posters.php` |

**Pattern "env name instead of value in the DB":** for webhook secret, SMTP password, AI key
(fallback), POS terminal and Nextcloud, the `Konfiguration` table stores only the **name** of the
env variable (`*_env` keys). Since Rev. 35 AI/image keys may additionally be stored AES-encrypted
in the DB.

---

## 5. Security & performance (condensed - bindings in `SECURITY_AUDIT.md` + report 04)

- **Auth:** roles `kunde` < `mitarbeiter` < `mgmt` + RBAC (`hat_recht()`/`requireRecht()`/
  `seiten_recht_map()`); Rev. 85 permission union (roles + department rights); argon2id hashes;
  login lockout + `LoginVersuch`; session login-domains per app-mode.
- **Transport/headers:** security-header toggles via `Konfiguration` (`security_*`); CSRF
  (`csrf_token`/`csrf_verify`) on forms + API v2 incl. DELETE; HMAC-signed webhooks;
  secrets only in `.env` (live `config.php` and `test_credentials.md` gitignored).
- **Rate limits:** API v1 300 req/min/IP; brute-force lockout; internal API requires
  `X-Service-Token` (>=16 chars).
- **Caching:** `includes/query_cache.php` (file-based json under `app/cache/query/`) + OPcache;
  asset pipeline `optimize_images.php`.
- **Known bottlenecks & risks:** 24 over-length source files (>350 lines), dual container
  registries (55 vs 63), S16 data-gateway transitional (`CINEHAUS_DATA_MODE=direct`), dev-default
  secrets in ERP/IN compose, unpinned prod images - full register + fixes:
  `docs/reference/deepdrift_reports/04_Bugs_Errors_and_Performance_Optimization.md`.
- **Repo hygiene:** secrets never in docs/commits; `dev_and_test/` is non-production; prod stays
  AI-free (AGENTS.md section 2e).

