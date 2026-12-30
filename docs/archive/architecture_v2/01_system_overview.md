# 01 — System overview (CINEHAUS)

> Rev. 11.3 · State December 2026 · Part of the architecture docs (`docs/01`–`04`).
> Project context: AI refactoring of a school project — since **Rev. 52 (18.12.2026)** the AI
> development workflow is routed exclusively via **OpenRouter**: Plan Mode
> `qwen/qwen3.6-plus` (rare escalation `qwen/qwen4-max`), Act Mode
> `deepseek/deepseek-v4.1-flash-1214`.
> Rev. 9/10: AI integration (P9/P10), knowledge base/RAG (P11), frontend chat "Kinobot"
> (P12), REST API v1 (P13) and ERP/CRM sync via webhooks (P14) implemented.
> **Rev. 11.1–11.3 (takeover):** embedding error fixed + `ki_aktiv` default on,
> 9-hall new-build (color names/IMAX/lounge), combo discount/flag, TMDB posters + trailers
> click-to-load, consent banner, corporate design refresh (account chip, nav clusters,
> grouped admin nav), operational CLIs (backup/config_check/dsgvo_loeschen/
> wissen_seiten_sync/fetch_posters), security headers + compose healthchecks.
> Details/status: `current_state.md` chapters 3a/3b + `improvement_architecture_security.md` chapter 11.

## 1. Architecture

CINEHAUS is a server-side rendered PHP application **without framework**:
a front controller (`index.php`) routes via a fail-safe **enum whitelist**
(`Seite`), loads a layer `includes/` (DB singleton, auth/CSRF/rate limiting,
helpers) and page-specific pages from `pages/`. Assets (CSS/JS/SVG/fonts/posters)
are static under `assets/`; tool scripts (generators, seeds) live under
`tools/` or `cli/` and are **not** reachable via the web.

```mermaid
flowchart TB
    Browser["Browser (HTML, ch-* design system, ES modules without bundler)"]

    subgraph Apache["Apache 2.4 + mod_php (PHP ≥ 8.1, target 8.6)"]
        Index["index.php — front controller\n(Routing: enum Seite::tryFrom, 404 on unknown)"]
        Header["includes/header.php (layout, navigation)"]
        Footer["includes/footer.php (layout, safety-net navigation)"]
        Auth["includes/auth.php\n(session hardening, roles, rate limit, audit, redirects)"]
        Helpers["db.php (mysqli singleton, e(), csrf, seite(), konfiguration(), icon())\n+ includes/voucher.php · snacks.php · specials.php\n+ includes/ai.php · rag.php · webhooks.php (Rev. 9)"]
        Pages["pages/*.php\n(home, kinoprogramm, film, sitze, kombi,\nspecials, deals, gutscheine, snacks,\nreserv_ticket, admin_*, admin_ki, admin_wissen,\nadmin_api, chat_endpunkt, …)"]
        Api["api/index.php — REST API v1\nown router, token via env, rate limit"]
    end

    MariaDB[("MariaDB (database `cinemagsys`, utf8mb4)\nSchema: sql/cinehausdb.sql (idempotent)")]
    Assets["assets/\ncss (fonts→tokens→…→chat→sitzplan) · js (incl. chat.js) ·\nimg (icons sprite, saele SVG, poster SVG) · fonts (Open Sans, OFL)"]
    Tools["tools/ + cli/ (CLI only)\nicon_generator.php · generate_halls.php · generate_poster.php\nseed_mgmt.php · seed_test_data.php · seed_knowledge.php\nwebhook_cron.php · csv_export.php"]
    KI["Local/cloud AI runtime\n(Ollama/LM Studio/llama.cpp/vLLM, OpenAI-compatible)\nEndpoint per configuration ki_endpoint"]
    Extern["External systems (ERP/CRM/POS)\nread REST API · receive signed webhooks"]

    Browser -->|"index.php?seite=…"| Index
    Index --> Auth
    Index --> Header
    Index --> Pages
    Index --> Footer
    Pages --> Helpers
    Helpers -->|"prepared statements"| MariaDB
    Helpers -->|"/v1/chat/completions · /v1/embeddings"| KI
    Browser -->|"chat_status/chat_send (widget)"| Index
    Api --> MariaDB
    Browser -->|"X-API-Token"| Api
    Extern -->|"REST v1 / Webhooks (HMAC)"| Api
    Tools -.->|"DDL/Seeds (root or app access)"| MariaDB
```

## 2. Building blocks & responsibilities

| Building block | File(s) | Responsibility |
|---|---|---|
| Routing | `index.php` | Enum `Seite` (31 routes incl. `admin_ki`, `admin_wissen`, `admin_api`, `chat_status`, `chat_send`, `chat_kontakt`), HTTP title, 404, output buffering, layout integration |
| DB access | `config.php`, `db.php` | single place with DB credentials (or env vars); mysqli strict mode, singleton, `e()`, `csrf_*()`, `seite()`, `konfiguration()`, `icon()` |
| Auth | `includes/auth.php` | session hardening (httponly/SameSite/timeout), argon2id, `requireRolle()`, rate limiting, `audit()` |
| Domain helpers | `includes/voucher.php`, `snacks.php`, `specials.php` | voucher logic (safe codes, redemption), snack catalog/order check, specials/counters |
| Layout | `includes/header.php`, `footer.php` | navigation (with info dropdown), admin nav, **login status bar** (Rev. 10: shows on every page whether/who is logged in — or guest mode), footer safety net |
| Public pages | `pages/…` | program, film details, seat plan, combo builder, specials/deals, vouchers, menu, static legal pages |
| Administration | `pages/admin_*.php` | films, cinema program, reservations, snacks, specials/deals, vouchers, users, guest book, **AI**, **knowledge**, **API & sync** — all behind `requireRolle('mgmt')` |
| AI (Rev. 9) | `includes/ai.php`, `includes/rag.php` | OpenAI-compatible client (chat + embeddings, `KiLog`), RAG knowledge search (WikiArtikel/KiChunk, cosine similarity); keys only as env reference; **Rev. 48:** endpoint/model entered by the operator (no presets), embeddings require a dedicated embedding model (no chat-model fallback) |
| Chat widget (Rev. 9/10) | `assets/js/chat.js` + `assets/css/chat.css`, `pages/chat_endpoint.php` | Floating dock icon (💬+"KI") on **all pages** (bottom right); slide-over panel with prompt chips, working status, stop/regenerate, source chips (`quellen` from RAG) and handover button; endpoints `chat_status`/`chat_send` (JSON, CSRF, rate limit 20/10 min); visible only when `ki_aktiv=1` |
| REST API + sync (Rev. 9) | `api/index.php`, `includes/webhooks.php` | token auth (env `KINO_API_TOKEN`), rate limit + `ApiZugriff` log; outgoing HMAC-signed webhooks (`Webhook`/`WebhookLog`, dispatch via `dev_and_test/tes_seed/webhook_cron.php`) |
| Tools | `tools/`, `cli/` | code-generated assets, seeds (`seed_mgmt`, `seed_testdaten`, `seed_wissen`) and sync runs (`webhook_laeuft`, `csv_export`) — deliberately no web routes |

## 3. Data flow principles

1. **Never trust the client:** prices, availability and discounts are
   calculated server-side from the DB (seat selection, combo checkout, vouchers).
2. **Prepared statements everywhere;** all output through `e()` (XSS protection).
3. **Transactions** for the booking flow (reservation + seats + snacks +
   voucher redemption in ONE transaction; UNIQUE constraint as last
   defense against double bookings).
4. **Audit trail:** security/content-relevant admin actions write to
   `AenderungsLog` (`audit()`).
5. **Idempotent setups:** `sql/cinehausdb.sql`, `cli/seed_mgmt.php`,
   `cli/seed_test_data.php`, `cli/seed_knowledge.php` and the asset generators
   are runnable multiple times.
6. **AI keys never in the DB:** API keys/webhook secrets/API tokens live
   exclusively in env variables; the `Konfiguration` table only references
   the variable names (`ki_api_key_env`, `webhook_secret_env`, `api_token_env`).
7. **AI outage is harmless:** if the runtime is unreachable, the
   Kinobot answers with a friendly error bubble; RAG and webhooks never
   abort running processes (`rag_kontext()` then simply delivers no context).

## 4. AI, chat widget & external interfaces (Rev. 9/10)

```mermaid
flowchart LR
    Visitor["Visitor (all pages)"] -->|"💬 AI icon bottom right"| Widget["chat.js (ES module, footer.php)"]
    Widget -->|"GET chat_status"| Endpoint["pages/chat_endpoint.php"]
    Widget -->|"POST chat_send (JSON + CSRF)"| Endpoint
    Endpoint -->|"CSRF → rate limit → history → day program"| RAG["includes/rag.php\nWikiArtikel/KiChunk (embeddings)"]
    RAG -->|"top-K facts"| Endpoint
    Endpoint -->|"ki_chat()"| AI["includes/ai.php\nki_endpoint (Ollama/LM Studio/…/cloud)"]
    Endpoint -->|"ChatNachricht (session + account)"| DB[(MariaDB)]
    Admin["Administration → AI / Knowledge / API & Sync"] -.->|"configuration, indexing,\nwebhook targets"| Endpoint
    Cron["Cron: dev_and_test/tes_seed/webhook_cron.php"] -->|"HMAC-POST reservierung_geaendert"| Extern["ERP / CRM / POS"]
```

- **Switch:** `ki_aktiv` (Administration → AI) controls chat + all AI calls (emergency off).
- **Knowledge base:** maintain articles in `WikiArtikel` (Administration → Knowledge),
  "Index now" creates chunks + embeddings (`KiChunk`); the chat uses
  hits with score ≥ 0.25 as fact context (no freestyle invention).
  Rev. 48: indexing requires a dedicated embedding model (`ki_embedding_modell`);
  chat and the connection test work without it (no fallback to the chat model).
- **Account binding:** logged-in conversations are additionally rediscovered via
  `ChatNachricht.ID_Benutzer` (history + rate limit per account).
- **Transparency:** the widget carries the notice "AI-supported · without warranty"
  (EU AI Act, Art. 50 disclosure).
- **Handover to humans (Rev. 10):** "Talk to a human" opens an
  inline form (name/email/message) → endpoint `chat_kontakt` → table
  `KontaktAnfrage` (spam limit 5/10 min per session); moderation under
  "Administration → Guest book". Runs independently of `ki_aktiv`.
- **Own AI icon:** `assets/img/cinema_assets/chat/ai-chat.svg` (speech bubble + AI sparkles,
  code-generated style like icons/halls/posters) instead of emoji.

## 5. State Rev. 14–19 (supplementary chapter)

| Area | State |
|---|---|
| **Data access** | **PDO** since Rev. 14 (`db.php`): `pdo()` native + mysqli-compatible shim (`DbConn`/`DbStmt`/`DbResult`) for the 135 legacy statements; `cli/backup.php` native PDO. |
| **Secrets** | Rev. 19: exclusively `.env` (gitignored, template `.env.example`) or env variables; `config.php` loads the `.env` via its own loader, **no** hardcoded fallback. Values documented only in `test_credentials.md`. |
| **i18n** | Rev. 17: `includes/i18n.php` — German default, DE/EN switch (session+cookie), `__t('DE','EN')` inline pattern, `i18n_relativ()`; shell + news section translated, page roadmap open. |
| **News** | Rev. 17: public list/detail (`?seite=news`) + mini CMS (`admin_news`: active toggle, expiry date) — schema in `02_data_model.md` chapter 4. |
| **REST API** | Rev. 15: 11 endpoints (`film`, `saele`, `specials`, `gutscheine` new), OpenAPI v1.2.0 (`app/api/openapi.yaml`), docs `docs/archive/architecture_v2/`. |
| **Posters/trailers** | Rev. 12–14: local storage `<film-slug>_original.<ext>` / `<film-slug>_placeholder.svg`, archive folder `archiveposter/`, fetcher with TMDB optional + keyless Wikipedia/YouTube sources. |
| **Admin dashboard** | Rev. 16: `admin_statistiken` (counters + inline SVG diagrams, no external libraries); user management separated (admins with usernames only). |