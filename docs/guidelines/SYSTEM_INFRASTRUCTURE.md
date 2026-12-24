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

Flag resolution order: `dev_and_test/docker_dev/integrations.json` (written by the Control Center,
mounted read-only) → env `CINEHAUS_INTEGRATION_<NAME>` → default **OFF**.
Flag names: `ldap`, `nextcloud`, `payment_sim`, `mail_sim`, `llm`, `office`, `talk` (Rev. 49: `mailcow` removed).

### 1.2 High-level architecture diagram

```mermaid
flowchart LR
    subgraph Client["Browser"]
        UI["HTML (SSR) + ch-* CSS<br/>ES modules: menu, validate, modal, chat"]
    end

    subgraph Core["CORE – always active"]
        direction TB
        AP["Apache 2.4 + mod_php (PHP 8.5)<br/>DocumentRoot = app/"]
        FC["index.php<br/>Front controller (enum Seite)"]
        API["api/index.php<br/>REST v1 (GET, token)"]
        AIAPI["api/ai.php<br/>AI concierge (POST, token)"]
        CLI["cli/*.php<br/>seeds, cron, backup, IAM sync"]
        INC["includes/*<br/>auth, i18n, security, payments,<br/>mail, receipt, pdf, rag, bridges"]
        DB[("MariaDB 11.4<br/>cinodamenDB<br/>32 tables")]
        AP --> FC & API & AIAPI
        FC --> INC
        API --> INC
        CLI --> INC
        INC -->|"PDO (utf8mb4)"| DB
    end

    subgraph Integr["INTEGRATIONS – per flag, default OFF"]
        LDAP["OpenLDAP 1.5<br/>+ phpLDAPadmin"]
        NC["Nextcloud 29<br/>(+ Collabora, coturn)"]
        SIMP["Payment simulators<br/>paypal / stripe / credit_card"]
        SIMM["Mail simulator<br/>HTTP + SMTP :2525"]
    end

    subgraph AI["AI providers (no container in the stack)"]
        LMS["LM Studio :1234"]
        OLL["Ollama :11434"]
        CLOUD["OpenAI-compatible cloud"]
        IMG["A1111 / ComfyUI / Pollinations"]
    end

    subgraph Host["Host tooling (Python)"]
        GUI["cinehaus_control_gui.py<br/>(customtkinter)"]
        PROXY["docker_proxy.py :9736<br/>read-only + token"]
    end

    EXT["External systems<br/>ERP / CRM / POS"]
    TMDB["TMDB / Wikipedia<br/>(poster fetcher)"]
    RSS["RSS feeds (DE/EN)"]

    UI <-->|"HTTP :8081 dev / :8090 prod"| AP
    INC -->|"ldap_client.php"| LDAP
    INC -->|"nextcloud_client.php (WebDAV/CalDAV)"| NC
    INC -->|"mail.php (SMTP)"| MC
    INC -->|"payments.php (HTTP JSON)"| SIMP
    INC -->|"mail.php (HTTP / SMTP)"| SIMM
    INC -->|"llm_bridge.php / ai.php"| LMS & OLL & CLOUD
    INC -->|"image_bridge.php"| IMG
    INC -->|"docker_client.php (X-Proxy-Token)"| PROXY
    GUI --> PROXY
    GUI -->|"writes integrations.json"| Core
    EXT -->|"X-API-Token"| API
    INC -->|"webhooks HMAC-SHA256 (cli/webhook_cron.php)"| EXT
    CLI --> TMDB
    INC -->|"rss.php (60 min cache)"| RSS
```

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
| Mail outbox | `app/cli/mail_queue.php [--batch=25] [--status]` | cron (example in the header: every 5 min) | deliver `MailOutbox`, max. `mail_outbox_max_versuche` (5) |
| Webhooks | `app/cli/webhook_cron.php` | cron (every 5 min) | send changed reservations since `webhook_last_run` signed to targets |
| IAM sync | `app/cli/iam_sync.php` | GUI button / manual | DB roles ↔ LDAP groups |
| Backup | `app/cli/backup.php` | manual/cron | SQL dump to `app/backups/` |
| GDPR deletion | `app/cli/gdpr_delete.php` | manual | delete/anonymise personal data |
| Config check | `app/cli/config_check.php` | manual | environment check |
| Seeds | `app/cli/seed_all.php [--ohne=…] [--mit-synthetic]` | manual | all seeders, each in its own PHP process (`passthru`) |
| Knowledge base | `app/cli/import_knowledge.php`, `knowledge_pages_sync.php` | seed/manual | `app/knowledge/*.md` → `WikiArtikel` |
| Assets | `app/tools/fetch_posters.php`, `generate_halls.php`, `icon_generator.php`, `generate_content_images.php`, `generate_ai_images.php` | manual | posters, hall SVGs, icon sprite, illustrations |

---

## 2. Tech stack matrix

| Layer | Technology | Version (evidenced) | Purpose | Location |
|---|---|---|---|---|
| Backend language | PHP | 8.5 (`php:8.5-apache`); AGENT.md: ≥ 8.1 | whole web app, API, CLI | `Dockerfile`, `dev_and_test/docker_dev/apache/Dockerfile` |
| Web server | Apache 2.4 + mod_php | from image | front controller, vhost, headers, deflate, caching | `docker/apache-vhost.conf`, `dev_and_test/docker_dev/apache/cinehaus-dev.conf` |
| PHP extensions | `pdo_mysql`, `mysqli`, `ldap`, `intl` (prod) + `gd`, `zip`, `imagick` (dev); `curl`, `mbstring`, `xml`, `opcache` built in | – | DB, IAM, images, HTTP | Dockerfiles |
| Database | MariaDB | 11.4 (dev) / 11 (prod) | relational data, 32 tables, InnoDB, utf8mb4 | `dev_and_test/docker_dev/docker-compose.yml`, `app/sql/cinehausdb.sql` |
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
| IAM | OpenLDAP (`osixia/openldap:1.5.0`) + phpLDAPadmin `0.9.0` | – | central identity, groups = roles | `dev_and_test/docker_dev/docker-compose.yml`, `ldap_client.php`, `auth_ldap.php` |
| Groupware | Nextcloud `29-apache`, Collabora `24.04.13.2.1`, coturn `4.6.2` | – | files, calendar, office, talk | dev compose, `nextcloud_client.php` |
| Mail server | – (Rev. 49: Mailcow completely removed) | – | `MailOutbox`/SMTP | `includes/mail.php` |
| DB admin | phpMyAdmin `5` | – | dev tool (profile `tools`) | dev compose |
| Simulators | Python stdlib HTTP servers in Docker | – | PayPal/Stripe/card/mail mocks | `dev_and_test/simulations/` |
| Host tooling | Python 3.11+ (ruff `py311`), `customtkinter`, stdlib | – | Control Center GUI, Docker proxy, stack model, code audit | `tools/` |
| Containers | Docker Compose (profiles, healthchecks, limits, networks) | – | dev + prod | `docker-compose.yml`, `dev_and_test/docker_dev/` |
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
- DB name `cinodamenDB`, engine InnoDB, `utf8mb4_unicode_ci`.
- App user `cinehaus_app` has **DML only** (`app/sql/grants_cinehaus_app.sql`:
  `GRANT SELECT, INSERT, UPDATE, DELETE`). Schema changes run as root.
- Identifiers (tables/columns) are **German and frozen** (code style guide §1).
- Supplementary SQL seeds without PHP: `00_setup_db_and_users.sql` (DB +
  `cinehaus_app` for `localhost` **and** `127.0.0.1` + grants),
  `01_seed_accounts.sql`, `02_seed_bulk.sql`.

### 3.2 ER diagram (core domain)

```mermaid
erDiagram
    Film ||--o{ Auffuehrung : "shown in"
    Saal ||--o{ Auffuehrung : "takes place in"
    Special |o--o{ Auffuehrung : "optional (event/lounge)"
    Saal ||--o{ Platz : "has"
    Sitzklasse ||--o{ Platz : "categorises"
    Auffuehrung ||--o{ Reservierung : "is booked"
    Benutzer |o--o{ Reservierung : "books (nullable)"
    Reservierung ||--o{ Res_beinh_Platz : "occupies (UNIQUE per screening)"
    Auffuehrung ||--o{ Res_beinh_Platz : ""
    Reservierung ||--o{ Res_position : "snack positions"
    Snack ||--o{ Res_position : ""
    Gutschein |o--o| Reservierung : "redeemed in (circular FK)"
    Benutzer |o--o{ Gutschein : "owns"
    Reservierung |o--o{ Zahlung : ""
    Reservierung |o--o{ Rechnung : ""
    Benutzer ||--o{ MitgliedAbo : "opt-in membership"
    Benutzer ||--o| Mitarbeiter : "employee record"
    Benutzer ||--o{ MitarbeiterRolle : "1..n roles"
    PersonalRolle ||--o{ MitarbeiterRolle : ""
    PersonalRolle ||--o{ RolleRecht : "permissions"
    WikiArtikel ||--o{ KiChunk : "RAG chunks + embedding"
    Benutzer |o--o{ AenderungsLog : "audit"

    Film {
        bigint ID_Film PK
        varchar Titel
        varchar TitelEn
        int FSK
        double Preis
        double LogenPreis
        enum Format "2D|3D"
        enum Sprache "DE|OV"
        date Premiere
        tinyint Aktiv "soft delete/archive"
    }
    Reservierung {
        bigint ID_Reservierung PK
        bigint ID_Auffuehrung FK
        bigint ID_Benutzer FK
        enum Status "reserviert|abgeholt|storniert"
        decimal GesamtPreis
        bigint ID_Gutschein FK
    }
    Res_beinh_Platz {
        bigint ID_Reservierung PK
        int Reihe PK
        int Spalte PK
        bigint ID_Auffuehrung "UQ_Sitz_belegt"
    }
    Benutzer {
        bigint ID_Benutzer PK
        varchar Email "nullable, UNIQUE"
        varchar PassHash "argon2id"
        enum Rolle "kunde|mitarbeiter|mgmt"
        tinyint Aktiv
    }
```

### 3.3 Table overview (all 32)

| Domain | Tables | Notes |
|---|---|---|
| Program | `Film`, `Saal`, `Sitzklasse`, `Platz`, `Auffuehrung`, `Special` | 9 halls (incl. IMAX + 2 lounges); `Platz` PK (Reihe, Spalte, ID_Saal), `Sitztyp` normal/paar |
| Booking | `Reservierung`, `Res_beinh_Platz`, `Res_position`, `Gutschein`, `Snack` | `UQ_Sitz_belegt(ID_Auffuehrung, Reihe, Spalte)` prevents double-booking at DB level |
| Payment/receipts | `Zahlung`, `Rechnung`, `MailOutbox` | `Zahlung.Anbieter` incl. `offline`, `Status` incl. `offen`; `UQ_Rechnung_Nummer` |
| Accounts & IAM | `Benutzer`, `Mitarbeiter`, `PersonalRolle`, `RolleRecht`, `MitarbeiterRolle`, `MitgliedAbo`, `LoginVersuch` | RBAC: global admin (`mgmt`) + 8 roles; `MitarbeiterRolle.Quelle` local/ldap |
| AI & knowledge | `WikiArtikel`, `KiChunk`, `KiLog`, `ChatNachricht`, `KontaktAnfrage` | embeddings as float32 LE BLOB |
| Content | `News`, `gaestebuch` | news bilingual (EN optional, DE fallback) |
| Integration/ops | `Konfiguration`, `ApiZugriff`, `Webhook`, `WebhookLog`, `AenderungsLog` | `Konfiguration` = key/value (`Wert` TEXT), admin-editable |

**Number ranges** (`app/includes/numbers.php`): customer `K-######`, booking `B-YYYY-#####`,
invoice `RE-YYYY-#####` — assigned via `MAX(...) + 1`, secured by a UNIQUE index.

**Central configuration:** `konfiguration('schluessel', 'default')` reads the `Konfiguration`
table **once per request** into a static cache. Important key groups:
`ki_*`, `comfyui_*`, `mail_*`, `sim_*_url`, `security_*`, `mitglied_*`, `kasse_*`, `rss_quellen`,
`paar_zuschlag`, `api_token_env`, `webhook_secret_env`, `verwaltung_bereiche`.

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

Own router without session and without layout. Flow: verify token → normalise endpoint
(`?endpunkt=` or `PATH_INFO`, prefix `v1/` is stripped) → rate limit → `GET` only.

```php
// app/api/index.php – token from env (name configurable), timing-safe comparison
$tokenEnv   = trim(konfiguration('api_token_env', 'KINO_API_TOKEN'));
$erwartet   = $tokenEnv !== '' ? (string)getenv($tokenEnv) : '';
if ($erwartet === '') {
    api_fehler(503, 'The REST API is not configured (env variable ' . $tokenEnv . ' missing).');
}
$token = (string)($_SERVER['HTTP_X_API_TOKEN'] ?? $_GET['token'] ?? '');
if ($token === '' || !hash_equals($erwartet, $token)) {
    api_fehler(401, 'Invalid API token.');
}
```

| Endpoint | Parameter | Content | Note |
|---|---|---|---|
| `health` (or empty) | – | `{status, version, Zeit}` | – |
| `filme` | – | active films | – |
| `film` | `id` (int > 0) | detail incl. `PosterAufgeloest` | 400/404 |
| `vorstellungen` | `von`, `bis` (Y-m-d, default today + 14 days) | screenings with hall/film | – |
| `reservierungen` | `von`, `bis` (default −30 days) | max. 1000 | – |
| `umsatz` | `von`, `bis` | daily aggregates bookings/revenue/cancellations | – |
| `lager` | – | snack catalogue | – |
| `saele` | – | halls with seats + couple seats | – |
| `specials` | – | active specials + number of upcoming screenings | – |
| `vouchers` | – | type/value/status (without codes) | 404 text wrongly says `gutscheine` |
| `zahlungen`, `rechnungen` | `von`, `bis` | payment/receipt data, max. 1000 | – |
| `mitglieder` | `status` = aktiv/gekuendigt/abgelaufen/alle | subscriptions | – |
| `benutzer` | – | customer export (personal data) | GDPR note in code |
| `security`, `icons` | – | hardening status, icon names | – |
| `ldap_gruppen`, `ldap_benutzer` | – | via `LdapClient` | 503 when integration off |
| `nc_dateien`, `nc_kalender` | `pfad` | via `NextcloudClient` (WebDAV/CalDAV) | 503 when integration off |

Error format: `{"fehler": "...", "code": <http>}`. Specifications: `app/api/openapi.yaml` (v1)
and `docs/05_openapi/cinehaus-api-v2.yaml` (OpenAPI 3.1, target v2).

### 3.6 AI integrations

```mermaid
flowchart TB
    subgraph Callers["Callers"]
        W["chat_endpoint.php (website widget)"]
        C["api/ai.php (AI concierge, token)"]
        R["rag.php (indexing + search)"]
        G["tools/generate_ai_images.php"]
    end
    subgraph Layer["Abstraction (DB-first, env fallback)"]
        AI["includes/ai.php: ki_post(), ki_embedding(), ki_chat()"]
        LB["includes/llm_bridge.php: LlmBridge::chat()/health(), 30 s health cache"]
        IB["includes/image_bridge.php: ImageBridge"]
        SEC["includes/secrets.php: AES-256-CBC (KINO_SECRET_KEY)"]
    end
    W --> AI
    W --> R
    R --> AI
    C --> LB
    G --> IB
    AI --> SEC
    LB --> SEC
    IB --> SEC
    LB -->|"1"| P0["admin panel: Konfiguration.ki_endpoint"]
    LB -->|"2"| P1["KINO_LLM_BASE_URL"]
    LB -->|"3"| P2["LM Studio :1234/v1 (host.docker.internal, 127.0.0.1, 172.17.0.1)"]
    LB -->|"4"| P3["Ollama :11434/v1"]
    LB -->|"5 only with OPENAI_API_KEY"| P4["OPENAI_BASE_URL or api.openai.com/v1"]
    IB --> I1["A1111 :7860 → ComfyUI :8188 → Pollinations → SVG"]
```

| Aspect | Implementation |
|---|---|
| Protocol | OpenAI-compatible: `POST /chat/completions`, `POST /embeddings`, `GET /models` (health) |
| Configuration | admin panel `admin_ai`: provider type local/external/cloud, endpoint (`ki_endpoint`), model (`ki_modell`), temperature 0.7, `ki_max_tokens` 1024, `ki_rag_topk` 4, embedding model (`ki_embedding_modell`, RAG only); **no presets (Rev. 48)** — the operator enters endpoint/model themselves |
| API keys | `Konfiguration.ki_api_key` as `enc:` + base64(IV + ciphertext); fallback: name of an env variable in `ki_api_key_env`; display masked (`••••` + last 4) |
| Kill switch | chat appears only when `ki_aktiv` = 1 **and** flag `llm` on **and** `LlmBridge::health()` ok (`footer.php`) |
| RAG | `rag_chunken()` (≤ 2,400 chars), embedding per chunk (`ki_embedding_modell` mandatory — Rev. 48, no fallback to the chat model), cosine over **all** chunks in PHP, threshold 0.25, top-K ≤ 20 |
| Prompt context | last 10 messages + today's screenings + RAG excerpts (source chips) |
| Error policy | details only in `error_log`/`KiLog`; visitors see generic texts; bridges never throw |
| Image originality | prompt prefix "no real movie poster imitation", mandatory `.license.txt` per image |

> **Finding (static, not executed — no PHP was installed in the analysis environment):**
> `rag_artikel_indexieren()` calls `$stmt->send_long_data(3, $blob)`. The shim class
> `DbStmt` in `app/db.php` does **not** implement this method → when (re-)indexing,
> `Error: Call to undefined method DbStmt::send_long_data()` is to be expected.
> **Fix recommendation:** use `pdo()->prepare(...)` with `bindValue(4, $blob, PDO::PARAM_LOB)`.

> **Finding (inconsistency):** `api/ai.php` reads the token variable name from env
> `KINO_API_TOKEN_ENV`, whereas `api/index.php` reads `Konfiguration.api_token_env`.

### 3.7 Further external interfaces

| Direction | Interface | Client | Security |
|---|---|---|---|
| outgoing | webhooks `reservierung_geaendert` | `includes/webhooks.php` + `cli/webhook_cron.php` | header `X-Cinehaus-Signatur` = HMAC-SHA256(body, env `KINO_WEBHOOK_SECRET`) |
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
| **B – Docker dev** | `dev_and_test/docker_dev/docker-compose.yml` (project `cinehaus-dev`) | `cinehaus-web` :8081, bind mount `../../kino` | `cinehaus-db` MariaDB 11.4, auto-import on first start | `dev_and_test/docker_dev/.env` via `env_file` |
| **C – production (compose)** | `docker-compose.yml` in root (project `cinehaus-prod`) + `Dockerfile` | image `php:8.5-apache` with baked-in `app/`, :8090 loopback only | MariaDB 11, no host port | root `.env` (required values via `${VAR:?}`) |

### 4.2 Dev stack (variant B) – topology

```mermaid
flowchart LR
    subgraph ch_edge["Network ch_edge (host ports 127.0.0.1 only)"]
        WEB["web :8081"]
        PMA["phpmyadmin :8082 (profile tools)"]
        LAM["lam :8085 (profile identity)"]
        NC["nextcloud :8080 (profile nextcloud)"]
        TURN["coturn 3478/udp, 5349/tcp (profile talk)"]
    end
    subgraph ch_core["Network ch_core (internal: no egress)"]
        DB[("db MariaDB 11.4")]
    end
    subgraph ch_integration["Network cinehaus_integration (named)"]
        LDAP["ldap :389 (profile identity)"]
        COL["collabora :9980 (profile office)"]
    end
    WEB --- DB
    PMA --- DB
    NC --- DB
    WEB --- LDAP
    LAM --- LDAP
    NC --- COL
    WEB -.->|"host.docker.internal"| HOST["Host: LM Studio / Ollama / docker_proxy :9736 / simulators 8181–8184"]
```

| Service | Image | Profile | Host port | CPU / RAM limit | Healthcheck |
|---|---|---|---|---|---|
| `web` | build `dev_and_test/docker_dev/apache` (PHP 8.5 + ext.) | – (core) | 127.0.0.1:8081 | – (Rev. 47) | `curl -fsS http://localhost/` |
| `db` | `mariadb:11.4` | – (core) | none | – (Rev. 47) | `healthcheck.sh --connect --innodb_initialized` (start 60 s, 30 retries) |
| `phpmyadmin` | `phpmyadmin:5` | `tools` | 127.0.0.1:8082 | – (Rev. 47) | curl |
| `ldap` | `osixia/openldap:1.5.0` | `identity` | none | – (Rev. 47) | `ldapsearch … -s base` |
| `lam` | `osixia/phpldapadmin:0.9.0` | `identity` | 127.0.0.1:8085 | – (Rev. 47) | waits for `ldap: service_healthy` |
| `nextcloud` | `nextcloud:29-apache` | `nextcloud` | 127.0.0.1:8080 | – (Rev. 47) | `status.php` (start 120 s) |
| `collabora` | `collabora/code:24.04.13.2.1` | `office` | none | – (Rev. 47) | – |
| `coturn` | `coturn/coturn:4.6.2` | `talk` | 127.0.0.1:3478/udp, 5349/tcp | – (Rev. 47) | – |

Shared rules in the compose: `restart: "no"` (never autostart), log rotation via the anchor
`x-logging` (10 MB × 3), pinned image tags, `extra_hosts: host.docker.internal:host-gateway`.
**Hardware:** since Rev. 47 **no CPU/RAM limits** in the compose files (the earlier Rev. 35 budget
of 2 vCPU / 6 GB was lifted). The RAM plan values in the Control Center budget guard
(`stack_registry.json`) are estimates, not compose caps. Rev. 49: Mailcow completely removed.

### 4.3 Local setup – step by step (Docker dev)

```bash
# 1) Preflight: creates dev_and_test/docker_dev/.env + integrations.json, renders LDIF, checks ports
bash dev_and_test/docker_dev/bin/preflight.sh

# 2) Start core (web + db); DB imports app/sql/cinehausdb.sql on first start
cd dev_and_test/docker_dev && docker compose up -d --build

# 3) Optional profiles
docker compose --profile tools up -d        # phpMyAdmin
docker compose --profile identity up -d     # OpenLDAP + phpLDAPadmin
docker compose --profile nextcloud up -d    # Nextcloud (then bin/nc-provision.sh)

# 4) Test data (all seeders, each in its own PHP process)
docker exec cinehaus-web php cli/seed_all.php

# 5) Gates
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh

# 6) Optional: Control Center (per-container switches, RAM budget, presets, IAM sync)
python3 dev_and_test/tools_dev/cinehaus_control_gui.py
```

DB initialisation flow: `app/sql` is mounted read-only to `/opt/cinehaus/sql`,
`dev_and_test/docker_dev/initdb/05_cinehausdb.sh` imports the file as root, `20_nextcloud_db.sh`
creates the Nextcloud DB with values from `.env`. Reason (Rev. 36): a single-file bind mount into
the read-only initdb directory failed with "read-only file system".

### 4.4 Build process

There is **no** asset build (no npm, no bundler, no transpilation). "Build" means:

| Step | Command | Result |
|---|---|---|
| Prod image | `docker compose up -d --build` (root) | `php:8.5-apache` + `mysqli pdo_mysql ldap intl`, upload limits 8M/10M, vhost, `COPY app/` |
| Dev image | `docker compose up -d --build` (in `dev_and_test/docker_dev`) | additionally `gd zip imagick`, `a2enmod rewrite headers deflate`, `php-dev.ini` |
| Generated assets | `php app/tools/icon_generator.php`, `generate_halls.php`, `generate_content_images.php` | sprite/icons, hall SVGs, illustrations (idempotent, committed) |
| Image optimisation | `php app/cli/optimize_images.php [--apply]` | size report, WebP sidecars via `cwebp` |

**CI/CD:** there is **no** pipeline in the repository (`.github/` and `.gitlab-ci.yml` are missing).
All gates run manually (see `CODE_GUIDELINES.md`). Deployment = build the image + compose on the
target host; no registry push, no rollout script.

### 4.5 Environment variables (names only, no values)

Source: `.env.example` (root) and `dev_and_test/docker_dev/.env.example`. `app/config.php` loads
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

## 5. Security & performance

### 5.1 Authentication & authorisation

```mermaid
flowchart TD
    L["POST login (csrf_verify)"] --> G{"login_gesperrt()?<br/>≥ 5 failed attempts / 15 min"}
    G -->|yes| F["generic error message"]
    G -->|no| LD{"flag ldap on?"}
    LD -->|yes| LA["ldap_anmeldung()"]
    LA -->|"null = not responsible"| LOC
    LA -->|"ok"| OK["benutzer_eingeloggt(): session_regenerate_id(true)"]
    LA -->|"rejected"| F
    LD -->|no| LOC["local: email OR name, password_verify (argon2id)"]
    LOC -->|ok| OK
    LOC -->|fail| F
    OK --> A["audit('login') → AenderungsLog"]
```

| Mechanism | Implementation | File |
|---|---|---|
| Password hash | `password_hash()` with `PASSWORD_ARGON2ID` (fallback default) | `auth.php` |
| Session | name `CINEHAUSSESS`, `httponly`, `SameSite=Lax`, `secure` on HTTPS, 30 min inactivity timeout, regeneration after login | `auth.php` |
| CSRF | 32-byte token in the session, `hash_equals` | `db.php` |
| Brute force | table `LoginVersuch`, 5 failed attempts per identifier in 15 min | `auth.php` |
| LDAP login | LDAP first; definitive LDAP rejection → **no** local fallback | `login.php`, `auth_ldap.php` |
| Roles | `kunde` < `mitarbeiter` < `mgmt` (`hat_rolle()`) | `auth.php` |
| RBAC | global admin + 8 roles, permission union from `MitarbeiterRolle ⋈ RolleRecht`, page mapping `seiten_recht_map()` | `auth.php` |
| Enforcement | `requireRolle('mgmt')` at page top (24 pages), mapped pages fall back to `hat_recht()` | `pages/admin_*.php` |
| Open-redirect protection | `?redirect=` only for valid `Seite` enum values | `login.php` |
| Audit | `audit(aktion, objekt, detail)` → `AenderungsLog`, never breaks the main function | `auth.php` |
| API | `X-API-Token` from env, `hash_equals`, 300 requests/IP/min (`ApiZugriff`) | `api/index.php` |

### 5.2 Transport, header and infrastructure hardening

| Level | Measure | Source |
|---|---|---|
| App headers | `X-Frame-Options: SAMEORIGIN`, `nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (geo/cam/mic/payment off) – switchable | `includes/security.php` |
| App headers optional | HSTS and CSP (`'unsafe-inline'` due to inline JS/CSS), default **OFF** | `includes/security.php` |
| Prod vhost | own CSP (`style-src 'self'`, `script-src 'self' 'unsafe-inline'`, `frame-ancestors 'none'`), `X-Frame-Options: DENY`, `config.php` blocked via `<Files>` | `docker/apache-vhost.conf` |
| Dev vhost | `Options -Indexes`, `receipts/` and `_data_store/` blocked, logs to stdout/stderr | `dev_and_test/docker_dev/apache/cinehaus-dev.conf` |
| Network | `ch_core` is `internal: true` (DB without egress), DB never published, host ports on `127.0.0.1` only | both compose files |
| DB grants | app user DML only | `grants_cinehaus_app.sql` |
| Docker control | web app **never** touches the Docker socket; proxy with token, strictly read-only (`/status`, `/logs`, `/containers`, `/connections`, POST → 405); container actions only via CLI/Control Center; `code_audit.py` forbids `import docker`, `/var/run/docker.sock`, `privileged:`, `devices:` | `dev_and_test/tools_dev/docker_proxy.py`, `dev_and_test/tools_dev/code_audit.py` |
| Error output | DB error details only in `error_log`, visitors see generic messages | `app/db.php` |

> **Note on duplicate headers:** in the prod image both the vhost (`DENY`) and `security.php`
> (`SAMEORIGIN`) set `X-Frame-Options`. `security.php` checks only PHP's `headers_list()`, not the
> values set by Apache via `Header always set` → the browser may receive two conflicting headers
> (and two CSPs when the app CSP is enabled). **Recommendation:** set headers in exactly one place.

### 5.3 Rate limiting (overview)

| Area | Limit | Storage |
|---|---|---|
| Login | 5 failed attempts per e-mail/name in 15 min | `LoginVersuch` |
| REST API | 300 requests per IP in 1 min | `ApiZugriff` |
| Chat messages | 20 per session in 10 min | `ChatNachricht` |
| Chat handover | 5 per session in 10 min | `KontaktAnfrage` |
| AI concierge `api/ai.php` | **no** dedicated limit (token only) | – |

### 5.4 Caching

| Cache | Level | TTL | File |
|---|---|---|---|
| `Konfiguration` | static per request | request | `db.php::konfiguration()` |
| User / permissions | static per request | request | `auth.php::benutzer()`, `rechte_laden()` |
| Integration flags | static per request | request | `integrations.php` |
| LLM health | static class property | 30 s (effective only within one request) | `LlmBridge::HEALTH_TTL_SECONDS` |
| RSS aggregate | file `app/cache/rss_news.json` | 60 min | `includes/rss.php` |
| Static assets | `mod_expires` / `Cache-Control` | images 30 days, CSS/JS 7 days (prod) / 30 days (dev) | vhosts |
| OPcache | PHP | dev: `revalidate_freq=0` | `php-dev.ini` |
| Compression | `mod_deflate` | – | vhosts |

### 5.5 Known bottlenecks & risks

| # | Topic | Cause in code | Effect | Recommendation |
|---|---|---|---|---|
| P-1 | Footer health probe | with the LLM flag active, `footer.php` calls `LlmBridge::health()` on **every** page; the cache is a static property and does not survive the request; up to 6 candidates × 2–3 s timeout | several seconds TTFB per page view when the provider is unreachable | cache the result across processes (file/DB/APCu) or decide the widget asynchronously via `chat_status` |
| P-2 | RAG search | loads **all** chunks incl. BLOB, cosine in PHP | O(n) per question, memory grows linearly | vector index (e.g. MariaDB `VECTOR` type from 11.7 or external vector DB) |
| P-3 | Log/limit tables | `ApiZugriff`, `LoginVersuch`, `ChatNachricht`, `AenderungsLog` grow without bound | `COUNT(*)` for limits gets slower | cron prune + indexes on (IP, time) |
| P-4 | Number ranges | `MAX(...) + 1` | race under concurrency (UNIQUE protects, but then throws) | sequence table with `SELECT … FOR UPDATE` |
| P-5 | Legacy shim | `db()` emulates mysqli over PDO (265 `db()->` vs. 100 `pdo()->` calls) | double abstraction, missing methods (`send_long_data`) | migrate step by step to `pdo()` |
| P-6 | Web font | variable TTF ~520 KB | first paint on mobile | WOFF2 subset |
| P-7 | Synchronous HTTP | payment via `file_get_contents` (6 s timeout) in the request | checkout latency | decouple like `MailOutbox` |
| P-8 | AI concierge | `api/ai.php` without its own rate limit | cost risk with cloud providers | limit like `ApiZugriff` |

### 5.6 Security findings of this analysis (repository hygiene)

> `.env` file contents were **not** read or reproduced — only the Git index and ignore rules
> were inspected.

| # | Finding | Evidence | Risk | Recommendation |
|---|---|---|---|---|
| S-1 | `.env` and `dev_and_test/docker_dev/.env` **were** tracked in the Git index | `git ls-files`; commits `9cea090`, `011e9d1`, `94c0886` | local secrets in history | **Rev. 41:** `git rm --cached` + ignore fix; rotate contained secrets, clean history (`git filter-repo`) |
| S-2 | `.gitignore` did not work: comments were **on the same line** as the pattern; Git only treats `#` at line start as a comment | `git check-ignore --no-index` → `.env`, `dev_and_test/docker_dev/.env`, `app/config.php`, `dev_and_test/tools_dev/.docker_proxy_token` **not ignored** | every new secret file would be committed | **Rev. 41 fixed:** comments on their own lines (see `.gitignore`) |
| S-3 | SQL dump `app/backups/cinehaus_20261212_133640.sql` tracked, contains password hashes | `git ls-files` | offline cracking (demo accounts) | remove; fix ignore rule (S-2) |
| S-4 | `app/config.php` tracked although listed in `.gitignore` | `git ls-files` | low (file is secret-free) | document intent or remove the pattern |
| S-5 | `LDAP_TLS=false`, Nextcloud/Collabora without TLS | dev compose | dev only; plaintext in prod | TLS/StartTLS for prod |
| S-6 | Fallback secrets in dev compose (`COLLABORA_ADMIN_PASS:-…`, `TURN_SECRET:-…`) | dev compose | weak defaults without `.env` | `:?` mandatory syntax as in the prod compose |
| S-7 | Emergency mode in `secrets.php`: without `KINO_SECRET_KEY` only base64 (`plain:`); AES-CBC without MAC | `includes/secrets.php` | equivalent to plaintext, not tamper-proof | refuse to store without a key; `aes-256-gcm` |
| S-8 | `?token=` allowed as query parameter (API, AI API) | `api/index.php`, `api/ai.php` | token in access logs/proxies | allow headers only |

