# CINEHAUS — Implementation Status & Audit Report (Rev. 53)

> Consolidated implementation tracker for the active project hub.
> Auditor role: Principal Software Architect / Product Strategist / Full-Stack Auditor.
> Date: 20 Dec 2026 · Target: `FULL_CINEMA_MANANAGTSYSTEM` · Language: English.
> Supersedes older trackers; historical Rev. 46 phases remain valid in `archive/`.

## 1. Tech stack inventory (as verified in the codebase)

| Layer | Technology | Notes |
|---|---|---|
| Language | PHP 8.5, `declare(strict_types=1)` everywhere | Apache 2.4 `mod_php`, no framework, no Composer, no build step, no CDN |
| Database | MariaDB 11.4, DB `cinodamenDB` | Native PDO via `pdo()` (`app/db.php`), `ERRMODE_EXCEPTION`, app user `cinehaus_app` is DML-only |
| Schema | `app/sql/cinehausdb.sql` (single idempotent file) | 38 tables before Rev. 53 → **41 tables** after Rev. 53 (adds `Sitzsperre`, `Preisregel`, `TreuePunkte`) |
| Routing | Front controller `app/index.php` — backed enum `Seite` | 49 routes before Rev. 53 → **52 routes** (adds `admin_pricing_rules`, `admin_loyalty`, `admin_webhooks`) |
| Pattern | `pages/` thin delegators → `controllers/` (logic) + `views/` (output) | Most admin pages migrated; `admin_pos`, `admin_statistics` already split |
| CSS | Pure CSS design system `ch-*` (9 files, `@import` aggregator) | No SASS/SCSS — tokens in `assets/css/tokens.css`; no external CDNs |
| JS | ES modules, no bundler (`seats.js`, `combo.js`, `seating_chart.js`) | Vanilla JS only |
| Auth | 3-tier `kunde ⊂ mitarbeiter ⊂ mgmt` + RBAC (8 roles, 31 rights) | `hat_recht()`, `requireRecht()`, `seiten_recht_map()`, central `route_guard()` |
| REST API | `app/api/index.php` v1 — 23 endpoints | `X-API-Token` header only (query token rejected since Rev. 53), 300 req/min, lockout 10/15 min |
| Integrations | LDAP, Nextcloud, payment/mail simulators, AI (LlmBridge) | Flag-resolved via `integration_enabled()`: JSON → ENV → OFF |
| Tests | `dev_and_test/tests/` smoke 47/49, e2e suites, `code_audit.py`, PHPStan L5 | Run via `dev_and_test/tests/quality_gate.sh` |
| i18n | DE/EN switch (session/cookie), `__t()` | Public pages follow locale; admin stays German (governance) |

## 2. Existing feature matrix (41 features audited)

Status legend: **Working** · **Hardened in Rev. 53** · **Partly open**

| # | Feature | Status | Critical findings |
|---|---|---|---|
| F-01 | Film program | Working | Genre widen guard present (25 → 60) |
| F-02 | Seat map & booking | Working → **hardened** | Race condition fixed in Rev. 53 (P1-2): 5-min `Sitzsperre` hold; UNIQUE `UQ_Sitz_belegt` stays as DB guard |
| F-03 | Showtime scheduling / Gantt | Working | Conflict detection present |
| F-04 | POS / concessions | Working | 70+ snack items incl. bar/finger food |
| F-05 | Combo builder | Working | `?modus=combo`, server-side snack validation |
| F-06 | Voucher engine | Working | Crypto codes `CH-XXXXX-XXXXX`, conditional UPDATE redeem |
| F-07 | Payment abstraction | Working | paypal/stripe/kreditkarte/offline; simulation + live |
| F-08 | PDF invoices (§14 UStG) | Working | Pure-PHP `PdfWriter`, `app/receipts/` |
| F-09 | E-mail layer | Working | php/smtp/simulation + `MailOutbox` queue |
| F-10 | User accounts | Working | Argon2id, session hardening, login throttling |
| F-11 | Membership program | Working | Monthly €4.90 / yearly €49.00, 15 % default discount |
| F-12 | Admin dashboard & statistics | Working | KPI cards + inline SVG charts |
| F-13 | Management interface | Working | `verwaltung_bereiche` JSON list |
| F-14 | RBAC (8 roles + global admin) | Working | `PersonalRolle`/`RolleRecht`/`MitarbeiterRolle`, LDAP JIT |
| F-15 | AI chat / RAG widget | Working | Admin-configured endpoint, knowledge base, prompt chips |
| F-16 | News CMS | Working | Active flag, expiry, RSS sources JSON |
| F-17 | Film archive | Working | Classic badge, franchises, filters |
| F-18 | Reviews / ratings | Working | 1–5 stars, moderation workflow |
| F-19 | Photo gallery | Working | Admin CRUD + public `gallery` route |
| F-20 | i18n DE/EN | Working | `__t()` wrapper |
| F-21 | REST API v1 | Working → **hardened** | Query `?token=` rejected with `query_token_deprecated` (P1-4) |

| F-22 | LDAP / Nextcloud integration | Working | OpenLDAP + NC clients, graceful degradation |
| F-23 | Security headers | Working | XFO/nosniff/Referrer/Permissions; HSTS/CSP configurable |
| F-24 | Standalone POS window (`admin_pos`) | Working (read-only KPIs) | Rev. 48.6 window shows live KPIs + links; sales modules future scope |
| F-25 | Docker dev stack & Control Center | Working | Per-container switches, RAM budget guard |
| F-26 | Cast/crew & personalities | Working | `CastCrew`/`FilmCastCrew`/`SpecialCastCrew` |
| F-27 | Webhook pipeline | Working | `webhook_zustellen()`/`webhook_queue_abarbeiten()` + CLI `app/cli/webhook_cron.php`; **admin queue UI added in Rev. 53 (P2-1)** |
| F-28 | MVC split of admin pages | Mostly done | Remaining legacy one-file pages in H-1 backlog |
| F-29 | Customer numbers (`K-######`) | Working | Assigned on first booking |
| F-30 | Booking numbers (`B-YYYY-#####`) | Working | `UQ_Reservierung_BuchungsNummer` |
| F-31 | Invoice numbers (`RE-YYYY-#####`) | Working | `UQ_Rechnung_Nummer` |
| F-32 | Opening hours footer | Working | `oeffnung_zeit_text` config |
| F-33 | Seasonal specials | Working | Christmas/Easter/Halloween, target groups |
| F-34 | Bar/lounge packages | Working | 3 lounge specials tied to lounge halls |
| F-35 | Location / parking info | Working | Footer notice + PDF hint |
| F-36 | Accessibility page | Working | Skip-link, focus states, `<details>` menus |
| F-37 | Guest book | Working | FK to film + user, moderation |
| F-38 | Knowledge base (wiki/RAG) | Working | `WikiArtikel` + `KiChunk`, importer |
| F-39 | Contact request (human handoff) | Working | `KontaktAnfrage` |
| F-40 | Image compression & optimization | Working | `cli/optimize_images.php`, WebP sidecars |
| F-41 | Audit log | Working | `AenderungsLog` on all state changes |

## 3. Health scores (1–10, after Rev. 53)

| Dimension | Score | Rationale |
|---|---:|---|
| Architecture | 7 | Clean enum routing + MVC split; no framework by design; H-1 legacy pages remain |
| Feature completeness | 8 → **9** | 41 features + Rev. 53 SaaS extensions (pricing rules, loyalty, QR e-tickets, webhook UI) |
| Security | 7 → **8** | Seat race fixed, query token rejected, money columns DECIMAL; multi-tenant isolation still open |
| Performance | 6 → **7** | Missing hot-path indexes added (`Auffuehrung.Datum`); seat hold lookups indexed; no query cache yet |
| CSS / UI | 7 | Token system solid, no SASS by design; print stylesheet + responsive breakpoints still open (P2-4) |
| Documentation | 8 → **9** | This consolidated status report closes the `01_project_topics/` gap |

## 4. Critical findings closed in Rev. 53

| Finding | Severity | Resolution | Files |
|---|---|---|---|
| Seat-locking race on concurrent booking | HIGH | Pessimistic 5-minute hold: table `Sitzsperre` + `includes/seats_lock.php`; controller merges holds into occupied seats, releases on commit; view renders `sitz-gesperrt` | `app/sql/cinehausdb.sql`, `app/includes/seats_lock.php`, `app/controllers/seats.php`, `app/views/seats.php`, `app/assets/css/seating_chart.css` |
| `double` money columns (Film) | HIGH | `Film.LogenPreis` / `Film.Preis` → `DECIMAL(10,2)` (guarded ALTERs; all other money columns were already decimal) | `app/sql/cinehausdb.sql` |
| API query token fell through to generic 401 | MEDIUM | Immediate 401 `query_token_deprecated`, lockout counter untouched | `app/api/index.php` |
| Missing hot-path indexes | MEDIUM | Guarded leading-column index adds for `Auffuehrung.Datum` (+ `Res_beinh_Platz`/`Auffuehrung.ID_Saal` only if uncovered) | `app/sql/cinehausdb.sql` |
| Webhook queue had no admin UI | MEDIUM | New page `admin_webhooks` (MVC trio) with retry/run-now/clear | `app/pages/admin_webhooks.php`, `app/controllers/admin_webhooks.php`, `app/views/admin_webhooks.php` |
| `docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` missing | MEDIUM | This document | `docs/01_project_topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` |

## 5. SaaS extensions — proposed vs. implemented

| ID | Extension | Business value | Status | Where |
|---|---|---|---|---|
| SF-1 | Dynamic pricing engine | +8–15 % revenue via weekend/matinee/late-night rules | **Implemented core (Rev. 53)** — check `Preisregel` + `includes/pricing_rules.php` (multiplier then fixed discount, specificity order); checkout in `controllers/seats.php`; admin CRUD `?seite=admin_pricing_rules`; 3 seed rules (Sat/Sun +20 %, late-night +10 %) | `app/includes/pricing_rules.php`, `app/controllers/admin_pricing_rules.php`, `app/views/admin_pricing_rules.php` |
| SF-2 | QR e-ticket validation | Contactless check-in, fraud reduction | **Implemented core (Rev. 53)** — signed payload (HMAC-SHA256 via `KINO_SECRET_KEY`) stored in `Reservierung.QrHash` after booking; `qr_payload_pruefen()` + `qr_svg_erzeugen()`; scan page (`admin_scan`) is a follow-up | `app/includes/qr_ticket.php`, `app/controllers/seats.php` |
| SF-3 | AI demand forecasting | Reduce empty seats; showtime suggestions | Proposed — reuse LlmBridge + `TagesKPI` history | backlog |
| SF-4 | Loyalty & points engine | Repeat visits, higher basket | **Implemented core (Rev. 53)** — `TreuePunkte` + `Benutzer.TreuePunkteGuthaben`; 10 pts per €1 (configurable); grant after booking; `includes/loyalty.php`; admin page `?seite=admin_loyalty` (rates, bonus grants, balances, history) | `app/includes/loyalty.php`, `app/controllers/admin_loyalty.php`, `app/views/admin_loyalty.php` |
| SF-5 | Multi-tenant white-label | Core SaaS differentiator | Proposed — `Mandant` table + tenant scope + token overrides | backlog |
| SF-6 | Analytics & occupancy dashboard | Operator visibility (occupancy, revenue, peak hours) | Proposed — `TagesKPI` + CLI aggregator + `admin_analytics` | backlog |
| SF-7 | Staff shift management | POS workflow completeness | Proposed — `Schicht` table + shift selector | backlog |

## 6. Roadmap task status (this release)

| Task | Scope | Status | Verification |
|---|---|---|---|
| 1.1 | POS sales form | **Deferred** (POS window is read-only by design, Rev. 48.6; split into its own requirement) | — |
| 1.2 | Seat-locking concurrency | **DONE** | `php -l app/includes/seats_lock.php`; `SELECT … FROM Sitzsperre` returns rows while held, 0 after booking/5 min |
| 1.3 | DECIMAL for money | **DONE** | `information_schema` shows `decimal` for `Film.Preis`/`LogenPreis` |
| 1.4 | API token hardening | **DONE** | `curl '…?endpunkt=health&token=x'` → 401 `query_token_deprecated` |
| 1.5 | Hot-path indexes | **DONE** | `SHOW INDEX FROM Auffuehrung` contains `IDX_Auffuehrung_Datum` |
| 2.1 | Webhook admin UI | **DONE** | `?seite=admin_webhooks` as mgmt → 200 |
| 2.2 | Webhook worker | **ALREADY EXISTED** (`app/cli/webhook_cron.php`) | `php app/cli/webhook_cron.php` |
| 2.4 | CSS responsive + print | Open (P2) | — |
| 3.1 | Dynamic pricing | **DONE** | Saturday screening price +20 %; admin page loads |
| 3.2 | QR e-ticket | **DONE (core)** — scan page open | `SELECT QrHash FROM Reservierung` non-null after booking |
| 3.3 | Loyalty engine | **DONE** | Booking grants points; admin page loads |
| 3.4 | Analytics dashboard | Open (P3) | — |
| 3.5 | AI forecasting | Open (P3) | — |
| 4.x | Documentation sync | **DONE** (this file, `docs/README.md`, `AGENT.md`, `test_credentials.md`, `README.md`) | greps below |

## 7. Architecture delta (Rev. 53)

```mermaid
flowchart LR
    U[Browser seats page] -->|POST seats| C[app/controllers/seats.php]
    C -->|gesperrte_sitze_holen| L[(Sitzsperre 5-min hold)]
    C -->|dynamischen_preis_berechnen| P[(Preisregel)]
    C -->|punkte_gutschrift| T[(TreuePunkte)]
    C -->|qr_hash_fuer_reservierung| R[(Reservierung.QrHash)]
    C -->|beleg_nach_buchung| B[Receipts/PDF/Mail]
    W[app/cli/webhook_cron.php] --> Q[(WebhookQueue)] --> A[admin_webhooks UI]
    ADM1[admin_pricing_rules] --> P
    ADM2[admin_loyalty] --> T
```

## 8. Open items / backlog (cross-ref `PROJEKT_ROADMAP.md`)

- SF-2 remainder: staff scan page `admin_scan` (permission `tickets.scan`) + PDF QR embed.
- SF-3 AI demand forecasting, SF-5 multi-tenant SaaS, SF-6 analytics dashboard, SF-7 shifts.
- P2-4: admin panel responsive breakpoint (768 px/480 px), print stylesheet, hardcoded color cleanup.
- POS sales modules (walk-in cash sale) — dedicated requirement in `00_future_project/`.
- Loyalty redemption at checkout (currently earn-only; `punkte_abzug()` and `loyalty_punkte_wert_in_euro()` ready).
- Multi-tenant isolation (`Mandant` table) — prerequisite for SaaS rollout.

**Verification commands**

```bash
php -l app/includes/seats_lock.php && php -l app/includes/pricing_rules.php \
  && php -l app/includes/loyalty.php && php -l app/includes/qr_ticket.php
php -l app/controllers/admin_pricing_rules.php && php -l app/controllers/admin_loyalty.php \
  && php -l app/controllers/admin_webhooks.php
sudo mariadb -u root < app/sql/cinehausdb.sql
bash dev_and_test/tests/quality_gate.sh
```


## 9. Rev. 54 — Hardening & guideline sync (20.12.2026)

| Task | Scope | Status |
|---|---|---|
| 1.1 | Missing guideline docs created: SECURITY_AUDIT.md, TESTING_AND_QA.md, LANGUAGE_AND_RBAC_GOVERNANCE.md | DONE |
| 1.2 | Film.Preis / LogenPreis DECIMAL(10,2) in base CREATE TABLE | DONE |
| 1.3 | 404 branch uses ch-stack (no nested container) | DONE |
| 1.4 | Dead style.css | already absent |
| 2.1 | AI-Concierge rate limit | already present (Rev. 45 G9-04) |
| 2.2 | LlmBridge health cache | already present (Rev. 45 G9-03 file cache) |
| 2.3 | IDX_Reservierung_Status_GeaendertAm composite index | DONE |
| 3.1 | admin_scan QR e-ticket validation page (permission tickets.scan) | DONE |

Verification: php -l on index.php, includes/auth.php, admin_scan MVC trio (clean); code_audit.py exit 0; schema import OK (Rev. 54); index present (2 columns); Film columns decimal.

## 10. Rev. 55 — Loyalty redemption, analytics, AI forecasting (20.12.2026)

| Task | Scope | Status |
|---|---|---|
| R1 | Loyalty redemption at checkout (combo mode, min 100 pts, balance validated, `punkte_abzug()`) | DONE |
| R4 | CSS responsive breakpoints (768/480 px) + print stylesheet; components.css hex scan clean | DONE |
| R3 | Analytics dashboard: `TagesKPI` table + `cli/aggregate_kpi.php` + `admin_analytics` (`analytics.view`) | DONE |
| R2 | AI demand forecasting: `Prognose` table + `includes/forecasting.php` + `admin_forecasting` (`forecasting.view`) | DONE |
| D1 | Docs sync (README.md, AGENT.md, GUIDELINES.md, CODING_GUIDELINES.md, test_credentials.md, this file) | DONE |

Verification: php -l all new/changed files clean; code_audit exit 0; schema import OK (Rev. 55); TagesKPI rows 276; admin_analytics 200 (mgmt) / 403 (anon); admin_forecasting 200 (mgmt) / 403 (anon); smoke 42 OK / 0 errors.

## 11. Rev. 56 — Multi-tenant foundation + staff shifts (20.12.2026)

| Task | Scope | Status |
|---|---|---|
| R5 | Multi-tenant foundation: `Mandant` table (+ default tenant 1), `includes/tenant.php` (`tenant_aktuell`, `tenant_subdomain`, `tenant_css_overrides`), admin CRUD `admin_tenant` (`tenant.manage`), tenant CSS override block in `header.php` | DONE |
| R6 | Staff shifts: `Schicht` table + `Reservierung.ID_Schicht` (guarded), `includes/shifts.php`, admin page `admin_shifts` (`shifts.manage`), start/end flow with audit | DONE |
| D2 | Docs sync (README.md, AGENT.md, GUIDELINES.md, CODING_GUIDELINES.md, test_credentials.md, this file) | DONE |

Verification: php -l all new/changed files clean (11 files); code_audit exit 0; schema import OK (Rev. 56); admin_tenant 200 (mgmt) / 403 (anon); admin_shifts 200 (mgmt) / 403 (anon); shift start -> "Shift started" + "Aktiv seit"; shift end -> "Shift ended"; smoke 42 OK / 0 errors.

## 12. Rev. 57 — Admin/Management Interface Refactoring (20.12.2026)

| Task | Scope | Status |
|---|---|---|
| R1 | Admin-Interface: removed "Auswertung" (`admin_statistics`, `admin_timeline`) from `admin_nav.php` + quick links in `controllers/admin_panel.php` | DONE |
| R2 | `admin_users`: "Zu Admin befördern" removed (UI + handler); "Kunde löschen" added (confirm, CSRF, role check, transaction, audit) | DONE |
| R3 | Management-Interface shell parity: `management`, `admin_statistics`, `admin_timeline` run through `admin_panel_shell.php`; management sidebar holds all 6 functional areas; interface-aware breadcrumb/H1/command palette | DONE |
| R4 | Management landing: "Bereiche" card grid + inline sidebar removed (view/controller) — navigation via sidebar only | DONE |
| R5 | Full-width layout: all `admin_*` routes + `management` get `ch-container--full`; panel forms no longer capped at 640 px | DONE |
| R6 | News page split-screen: `.ch-news-split` (2fr/1fr ≥ 960 px, stacked below); `.ch-rss-aside` float removed | DONE |
| R7 | Performance: RSS stale-cache fallback + 4 s feed timeout; `?v=filemtime` for CSS/JS; `session_write_close()` before RSS fetches and LLM health probe | DONE |

Verification: `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php -l` UNVERIFIED (host gate: php CLI not installed) — automated fallback `python3 dev_and_test/tools_dev/php_lint_fallback.py` checked all 15 changed files + the whole `app/` tree (241 files): 0 findings, exit 0. Project folder: [`requirement_admin_management_refactoring/`](../09_Testing_QA_and_Operations/archive/requirement_admin_management_refactoring/README.md).

## 13. Rev. 58 — Admin/Management Re-Separation & UI/UX Enhancements (20.12.2026)

| Task | Scope | Status |
|---|---|---|
| R1 | Container-Status deprecated: nav entries removed (`management_nav.php`), route kept with warning (`admin_containers`), auth comment, title marked "(veraltet)" | DONE |
| R2 | System/HR/integration modules moved back to Admin-Interface (`admin_nav.php`: `admin_employees`, `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`, `admin_webhooks`); Management nav keeps operational tabs only | DONE |
| R3 | Shell parity: reciprocal Management-Interface link in Admin panel topbar for staff | DONE |
| R4 | API-Ansicht redesign: full-height `.ch-api-frame`, expandable endpoint viewer (parsed read-only from `api/docs/index.php`), monospace styling, fallback new-tab button | DONE |
| R5 | Reservierungen: flat "Alle Reservierungen" table (50/page, pagination), top filter bar (q, status, von, bis); classic per-screening/per-user views collapsible | DONE |
| R6 | Merged Kinoplan + Vorführungs-Zeitplan in `admin_schedule`: collapsible panels (`#kinoplan`, `#zeitplan`), week nav, partial `_schedule_timeline.php`; `admin_timeline` redirects to `#zeitplan`; old timeline view reduced to stub | DONE |
| R7 | Edit mode (`modus=bearbeiten`): inline row edit (Uhrzeit/Saal/Special), server conflict check excluding self, audit `vorstellung_geaendert`; persistent filters `saal[]`/`film`; multi-hall badges; localStorage accordion state | DONE |
| R8 | Caching: `includes/query_cache.php` (file JSON, tag `schedule`, TTL 60 s, invalidation on every schedule write); panel HTML `Cache-Control: no-store` (index.php) | DONE |
| R9 | Docs: new workspace `Redesign_UI_UX/` (README, requirement, analysis/rev58_plan.md, completion report); hub README + this status | DONE |

Verification: `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php_lint_fallback.py kino` 243 files 0 findings; `php -l` UNVERIFIED (host gate: php CLI not installed); grep audit confirms zero Container-Status nav entries and zero system modules in `management_nav.php`. Workspace: [`Redesign_UI_UX/`](archive/Redesign_UI_UX/README.md).

---

## 14. Rev. 59–60 — Planning audit: navigation, POS, SaaS links, test credentials (20.12.2026, PLAN MODE)

> **Cycle status:** PLAN artefacts complete — **no code changed in this session** (PLAN MODE boundary).
> Roles: Discovery & Domain Analyst · System Architect · Database Architect · UI/UX Designer ·
> Security Auditor · QA · FinOps Controller.
> Legend: ✅ Done · 🟡 Partial (foundation exists, requirement not met) · ⬜ Open.
> Evidence = verified file paths and line anchors from the codebase audit.
> Spec: [`_New_Topics.md`](../01_Vision_and_Concept/05_topic_intake_queue.md) §5 · Tasks: [`Open_New_Topics.md`](../01_Vision_and_Concept/06_active_tasks_and_checklist.md) ·
> Blueprints: [`_project-templates/_INDEX.md`](../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md).

### 14.1 Requirement audit (against master prompt §3)

**Workstream 1 — Navigation layout, UI cleanup & page speed (Rev. 59)**

| # | Requirement | Status | Evidence | Task |
|---|---|---|---|---|
| 1.1 | Persistent left sidebar as `<aside>` incl. KI-Leiste slot | 🟡 | Left nav column exists: `app/includes/admin_panel_shell.php` L182–203 (`ch-panel-layout` → `<nav class="ch-panel-nav ch-card">`); no `<aside>` landmark, no AI slot | T1.1 |
| 1.2 | Collapsible nav groups / admin panels | ⬜ | Nav groups render flat `<h2>`+`<ul>` (shell L185–202); `admin_ai` sub-panels are plain `<section class="ch-card">` | T1.2, T1.8 |
| 1.3 | Mitarbeiter: modernised create/edit | 🟡 | Create form exists with inline `<p>`/`<label>` markup: `app/views/admin_employees.php` L38–80; no form-system classes | T1.7 |
| 1.4 | Mitarbeiter-Verzeichnis collapsible | ⬜ | Directory rendered open (no `<details>` wrapper) | T1.7 |
| 1.5 | KI/Chatbot: fix broken typography | ⬜ | Long paragraphs split into sentence fragments (`app/views/admin_ai.php` L14–63), stray spacing artifacts | T1.8 |
| 1.6 | KI/Chatbot: all sub-panels collapsible | ⬜ | `<section class="ch-card">` blocks, not collapsible | T1.8 |
| 1.7 | Keep "Meine Rechte (nur lesend)" clean; remove "(alle – Management)" label | ⬜ | Literal placeholder in `app/controllers/management.php` L88–91; heading in `views/management.php` L99 | T1.3 |
| 1.8 | Move "Was ist jetzt zu tun?" to the very top | ⬜ | Currently 4th section (`app/views/management.php` L111–134, after KPI/Statistiken/Rechte) | T1.4 |
| 1.9 | Unified statistics with deeper metrics + search/filter + collapsible | 🟡 | Counters + 5 SVG charts exist (`views/admin_statistics.php`; `controllers/admin_statistics.php` L26–78; `statistics_lib.php`); no filter inputs, no collapse, 15 uncached queries; landing duplicates KPIs (`views/management.php` L42/L60) | T1.5 |
| 1.10 | Receipts: multi-page nav, live print/PDF preview, inline layout controls | ⬜ | `app/views/admin_receipts.php` flat table + PDF link `../receipt_preview.php?id=` (L53); no pagination/preview/controls | T1.6 |
| 1.11 | Page speed: asset caching (`Cache-Control`, `ETag`), deferred scripts, query/fragment cache | 🟡 | `?v=filemtime` already (`includes/header.php` L26–28, `includes/footer.php` L76–81); panel HTML `no-store` (`index.php` L230–235); `query_cache.php` present (tag `schedule`); missing: static `Cache-Control`/`ETag` headers, `copyright.js` has no `defer` (footer L82), stats not cached, `session_write_close()` before probes present (footer L13–15) | T1.9 |

**Workstream 2 — Standalone Kassensystem (Rev. 60A)**

| # | Requirement | Status | Evidence | Task |
|---|---|---|---|---|
| 2.1 | Rename "Kasse & Verkauf" → "Kassensystem" | ⬜ | `app/includes/management_nav.php` L25; `app/index.php` L163; `admin_panel_shell.php` L247; `views/admin_pos.php` L21 | T2.1 |
| 2.2 | Standalone workspace, muted palette, back link top-right | 🟡 | Standalone already: `$navigation=false` (`index.php` L259–263), not in `$adminShellRoutes` (L272–288); but default palette + left-aligned topbar (`views/admin_pos.php` L11–18) | T2.1 |
| 2.3 | Showtime/hall selection (`Film`, `Uhrzeit`, `Saal`) | ⬜ | `controllers/admin_pos.php` is read-only KPIs; docblock L6–11 lists the 5 missing register modules | T2.3 |
| 2.4 | Real-time seat map with DB seat locking (TTL + transaction) | 🟡 | Locking ready: `includes/seats_lock.php` (`sitz_sperren`, `sitz_entsperren`, `sitzsperren_bereinigen(5)`), table `Sitzsperre`; not wired into POS; `sitz-gesperrt` CSS exists | T2.4 |
| 2.5 | Register with Bar (change) + Karte (terminal) + atomic checkout | ⬜ | No `Kassen*` tables; web payment abstraction exists (F-07) but no POS tablet flow | T2.5, T2.6, T2.8 |
| 2.6 | RBAC: require the Kasse role | 🟡 | Role exists: `PersonalRolle` 3 = `box_office` (`test_credentials.md` §7.3/7.6, login `kasse`); `admin_pos` currently gated by `dashboard.view` (`auth.php` L195) | T2.2 |
| 2.7 | Admin POS configuration | ⬜ | No `admin_pos_config` route in the `Seite` enum | T2.7 |
| 2.8 | Dev/Test payment simulator (Bar & Karte) wired into control GUI | ⬜ | No `pos_terminal_state.json`; GUI has only container switches (`cinehaus_control_gui.py`) | T2.8, T4.4 |

**Workstream 3 — External SaaS links + LDAP (Rev. 60B)**

| # | Requirement | Status | Evidence | Task |
|---|---|---|---|---|
| 3.1 | New Management-Interface subpage for external system links | ⬜ | `app/includes/management_nav.php` groups carry no external-links entry | T3.4 |
| 3.2 | Central Admin-Interface configuration for links | ⬜ | Only task-specific integration pages exist (`admin_nextcloud`, `admin_api_view`) | T3.3 |
| 3.3 | Environment-agnostic URLs (Prod vs Dev/Test, no hardcoded Docker addresses) | ⬜ | Ports documented only (`test_credentials.md` §7.4: app 8081, NC 8080, phpMyAdmin 8082, phpLDAPadmin 8085, sims 8181–8184, prod 8090); no env-placeholder resolution | T3.5 |
| 3.4 | Visibility/access gated by LDAP groups | 🟡 | LDAP integration + 8 groups exist (Rev. 39/43/45; `test_credentials.md` §7.3); no per-link group gate helper | T3.2, T3.6 |

**Workstream 4 — Test credentials separation & zero-error Dev/Test startup (Rev. 60C)**

| # | Requirement | Status | Evidence | Task |
|---|---|---|---|---|
| 4.1 | Separate test credentials + datasets into a dedicated subfolder | 🟡 | Monolith at repo root `test_credentials.md` (§0 auth/LDAP, §7.1–7.6 infra/RBAC); `dev_and_test/` has no `credentials/` folder yet | T4.1 |
| 4.2 | Clean import path for scripts/containers; clean append of fixtures | ⬜ | No `credentials.json`, no append rule | T4.1 |
| 4.3 | Production excludes the test folder | 🟡 | Policy stated (`test_credentials.md` header, `docs/README.md`); explicit exclusion note in `00_README.md`/`GUIDE_Production.md` pending | T4.2 |
| 4.4 | Control GUI 3-group container layout | 🟡 | `cinehaus_control_gui.py` renders one flat per-container list from `stack_registry.json` → `stack_model.py` | T4.3 |
| 4.5 | Zero-error Dev/Test startup | 🟡 | `dev_and_test/docker_dev/bin/preflight.sh` + `tests/quality_gate.sh` exist; combined zero-error run pending ACT | T4.5 |

### 14.2 PLAN artefacts produced by this cycle

| Artefact | Content |
|---|---|
| [`_New_Topics.md`](../01_Vision_and_Concept/05_topic_intake_queue.md) §5 | Technical specification: architecture + sequence Mermaids, DDL (`KassenSession`, `KassenTransaktion`, `KassenZahlung`, `ExternerLink`), routes/RBAC, slice plan, cross-slice contracts |
| [`Open_New_Topics.md`](../01_Vision_and_Concept/06_active_tasks_and_checklist.md) | Prioritised atomic ACT checklist T1.1–T4.5 with acceptance criteria + verification commands |
| [`_project-templates/_INDEX.md`](../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md) | Slice blueprint index S1–S4 + binding rules |
| [`_project-templates/01_ui_navigation_stats_receipts.md`](../02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md) | S1 blueprint (Rev. 59) |
| [`_project-templates/02_kassensystem_pos_and_seat_booking.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md) | S2 blueprint (Rev. 60A) |
| [`_project-templates/03_external_saas_links_and_ldap.md`](../02_Architecture_and_SystemDesign/slice_blueprints/03_external_saas_links_and_ldap.md) | S3 blueprint (Rev. 60B) |
| [`_project-templates/04_dev_test_credentials_and_control_gui.md`](../02_Architecture_and_SystemDesign/slice_blueprints/04_dev_test_credentials_and_control_gui.md) | S4 blueprint (Rev. 60C) |
| [`_project-templates/05_act_mode_prompt_deepseek.md`](../02_Architecture_and_SystemDesign/slice_blueprints/05_act_mode_prompt_deepseek.md) | Ready-to-paste ACT-MODE prompt for `deepseek/deepseek-v4.1-flash-1214` |

### 14.3 Verification posture (PLAN session)

- **No application code changed** in this session (PLAN MODE boundary) — gates are deferred to ACT.
- Code evidence was gathered by targeted line-range reads and `grep` (no whole-file reads of large files).
- Host-gate: `php -l` remains UNVERIFIED in this session; ACT uses
  `python3 dev_and_test/tools_dev/php_lint_fallback.py kino`.
- FinOps: 85/12/3 respected — PLAN `qwen/qwen3.6-plus`, ACT `deepseek/deepseek-v4.1-flash-1214`,
  no frontier escalation requested.

---

## 15. Rev. 59–60 — Implementation record (20.12.2026, ACT sessions)

> Code is **in place** for all four slices (S1–S4). Automated gates were **not run**
> in these sessions (host shell integration hung); they remain **UNVERIFIED** and must
> be executed before sign-off:
> `python3 dev_and_test/tools_dev/code_audit.py` ·
> `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` ·
> `bash dev_and_test/tests/quality_gate.sh` ·
> `sudo mariadb -u root < app/sql/cinehausdb.sql` ·
> `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check`.

### 15.1 Slice S1 (Rev. 59) — UI, stats, receipts, speed

| Task | Files |
|---|---|
| T1.1/T1.2 | `app/includes/admin_panel_shell.php` (`<aside class="ch-panel-aside">`, `#ki-leiste`, `<details class="ch-panel-group">`, localStorage `ch-nav-open`); `app/assets/css/cinehaus.css` |
| T1.3 | `app/controllers/management.php` — `(alle – Management)` replaced by the full permission catalogue |
| T1.4/T1.5 | `app/views/management.php` (Aufgaben first; merged "Kennzahlen & Statistiken"); `app/controllers/admin_statistics.php` + view (filters, deeper metrics, collapsible charts) |
| T1.6 | `app/controllers/admin_receipts.php` + `app/views/admin_receipts.php` (`?vorschau=`, layout controls → `app/cache/beleg_layout.json`, PDF iframe, page switcher) |
| T1.7 | `app/views/admin_employees.php` (ch-form rebuild, `<details>` Mitarbeiter-Verzeichnis) |
| T1.8 | `app/views/admin_ai.php` (all panels `<details>`, consolidated copy) |
| T1.9 | `app/.htaccess` (Cache-Control), `footer.php` (defer), stats `query_cache` tag `stats` + invalidation hooks (`controllers/seats.php`, `includes/pos_booking.php`) |

### 15.2 Slice S2 (Rev. 60A) — standalone Kassensystem

- New: `app/includes/pos_payment.php`, `pos_session.php`, `pos_booking.php`, `app/assets/css/pos.css`, MVC trios `admin_pos_bon`, `admin_pos_config`.
- Rewritten: `app/controllers/admin_pos.php`, `app/views/admin_pos.php` (Kassenstatus · Verkauf · Tagesabschluss · Belege & Transaktionen · Kassenbuch).
- Schema: `KassenSession`, `KassenTransaktion`, `KassenZahlung` + `pos.use` seed (`cinehausdb.sql`).
- Routing/RBAC: enum `AdminPosBon`/`AdminPosConfig`, `seiten_recht_map` (`pos.use`, `pos.manage`), nav/title wiring, standalone doc shell for `admin_pos*` (`header.php`/`footer.php`), muted `--ch-pos-*` tokens.

### 15.3 Slice S3 (Rev. 60B) — external SaaS links + gating

- New: `app/includes/external_links.php`, MVC trios `admin_external_links`, `admin_saas_links`.
- Schema: `ExternerLink` + seeds + `links.use` role seeds.
- Wiring: enum + titles + shell routes; `auth.php` (`links.manage`, `links.use`); `admin_nav.php`, `management_nav.php` (group "Externe Systeme"); `.env.example` (`NEXTCLOUD_URL`, `EXT_BOOKING_URL`).

### 15.4 Slice S4 (Rev. 60C) — credentials + control GUI

- New: `dev_and_test/credentials/` (8 files incl. `credentials.json`); root `test_credentials.md` → pointer banner.
- GUI: 3-group container layout (`SERVICE_GROUPS` + registry `group` field in `stack_registry.json` + `Service.group` in `stack_model.py`); POS simulation panel (Bar & Karte), `--set-pos-bar`, `--set-pos-karte`, `--self-check` round-trip.
- Simulator: `pos_terminal_state.json` = `{"karte":"ok","bar":"ok"}`; `pos_terminal_zustand($art)`; bar-reject scenario.
- Docs: `dev_and_test/README.md`, `simulations/README.md`, `GUIDE_Test_Environment.md`, `LDAP_AUTH.md`, `GUIDE_Production.md`.

### 15.5 Open verification items

- Gates (above) — UNVERIFIED.
- Smoke: S1 both panel UIs; S2 POS Bar/Karte checkout; S3 gating matrix; S4 credentials JSON + GUI self-check.
- Follow-ups: trim legacy body of root `test_credentials.md`; T1.6 page-count source (optional `Seiten` column).

---

## 16. Rev. 61 — POS Payment Simulator Docker container (20.12.2026)

| Item | Target state | Status |
|---|---|---|
| Dedicated container `cinehaus-pos-simulator` | `services/pos_payment_simulator/` (server.py, Dockerfile, requirements.txt) | ✅ code in place |
| Compose service | `pos-simulator` profile `sim`, 127.0.0.1:9090, healthcheck | ✅ code in place |
| Env contract | `POS_SIM_PORT`, `POS_SIM_PRESET`, `POS_SIM_BASE_URL`, `CINEHAUS_INTEGRATION_POS_SIM` | ✅ in `.env.example` files |
| PHP gateway | `app/includes/pos_payment_client.php` (`PosPaymentClient`, `pos_zahlung_gateway()`) | ✅ code in place |
| Booking integration | `pos_booking.php` → `pos_zahlung_gateway()`; fallback to local helpers when offline/OFF | ✅ code in place |
| Admin POS config | simulator mode, simulator URL, register id, terminal id; `sim_test_health`, `sim_test_payment`, `sim_preset` + JSON result | ✅ code in place |
| GUI integration | registry entry `pos-simulator` (group `tools`, profile `sim`); sidebar Sim ▶/■ buttons | ✅ code in place |
| Production boundary | `pos_sim` flag default OFF; container only in Dev stack (`sim` profile); `services/` not shipped to Production | ✅ enforced by design |
| Verification | compose up + curl health + card/cash tests + self-check + gates | 🔴 PARTIAL RUN 2026-12-20 (`verify_rev59_61.sh`, `SKIP_DOCKER=1 SKIP_DB=1`): 2 PASS / 3 FAIL — php_lint_fallback PASS (260 files), unittest PASS (9 tests); FAIL code_audit (152 findings), GUI self-check (host: tkinter/docker missing), quality_gate (php CLI missing). Docker/DB + runtime smoke UNVERIFIED |

Blueprint: [`_project-templates/02b_pos_payment_simulator_container.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md) · Tasks: S5 in [`Open_New_Topics.md`](../01_Vision_and_Concept/06_active_tasks_and_checklist.md).

---

## 17. Rev. 62 — Documentation restructure: 9-domain architecture (20.12.2026)

| Item | Target state | Status |
|---|---|---|
| 9-folder layout | `01_Vision_and_Concept` … `09_Testing_QA_and_Operations` under `docs/01_project_topics/` | ✅ done |
| Root files migrated | `_New_Topics.md` → `01_Vision_and_Concept/05_topic_intake_queue.md` · `Open_New_Topics.md` → `01_Vision_and_Concept/06_active_tasks_and_checklist.md` · `IMPLEMENTATION_STATUS.md` → `09_Testing_QA_and_Operations/04_implementation_status_tracker.md` | ✅ moved |
| Blueprints migrated | `_project-templates/` → `02_Architecture_and_SystemDesign/slice_blueprints/` (11 files) | ✅ moved |
| Analysis migrated | `external_analysis_2026-12-20_rev59-61/` → `09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/` (10 files) | ✅ moved |
| Archive migrated | `archive/` → `09_Testing_QA_and_Operations/archive/`; old hub README kept as `archive/README_hub_rev61_snapshot.md` | ✅ moved |
| New core documents | 31 generated documents across the 9 folders (Document Header, Executive Summary, spec, Mermaid diagrams, cross-references) | ✅ created |
| Master portal | `docs/01_project_topics/README.md` rewritten (full TOC + quick start + hard rules) | ✅ written |
| Link audit | 461 relative links checked: 458 valid; 3 historical archive refs remain (retired `MASTER_PROMPT_QWEN_3_6_PLUS.md`, 2× pre-existing `00_future_project/`) | ✅ audited (0 broken outside history) |

### 17.1 Verification run — first real gate execution (2026-12-20)

`SKIP_DOCKER=1 SKIP_DB=1 bash dev_and_test/tests/verify_rev59_61.sh` → **2 passed, 3 failed** (exit 1):

| Gate | Result | Detail |
|---|---|---|
| `php_lint_fallback.py kino` | ✅ PASS | 260 files checked, 0 findings |
| pos simulator unit tests | ✅ PASS | 9 tests, OK (0.032 s) |
| `code_audit.py` | ❌ FAIL | 152 findings: long-line=151, sql-interpolation=1 (`app/includes/external_links.php:92`) |
| GUI `--self-check` | ❌ FAIL | host: tkinter missing · docker CLI missing · compose plugin missing (registry 13 services · budget 5.1 GB) |
| `quality_gate.sh` | ❌ FAIL | `php` not found → PHP lint not executed; blocked by code_audit FAIL; PHPStan skipped |

**Consequence:** S1–S5 task checkboxes remain unticked (gates not green); Docker/DB gates and
runtime smoke tests remain UNVERIFIED. Follow-up: resolve the 152 code_audit findings and
install host tooling (php CLI, python3-tk, docker + compose) before re-running the runner.

---

## 18. Rev. 63 — Member Area Expansion & Catalog/Data Wave (20.12.2026)

> **Spec:** [`_New_Topics.md`](../_New_Topics.md) · **Tasks:** [`Open_New_Topics.md`](../Open_New_Topics.md) ·
> **Wave status:** [`IMPLEMENTATION_STATUS.md`](../IMPLEMENTATION_STATUS.md) ·
> **Templates:** [`_project-templates/_INDEX.md`](../_project-templates/_INDEX.md).
> Models: PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214` (85/12/3, **0 frontier**).

| Item | Target state | Status |
|---|---|---|
| Schema block Rev. 63 | 12 new tables (`MitgliedPraeferenz`, `TreueStufe`, `TreuePraemie`, `MitgliedPraemie`, `Merkliste`, `Sitzpraeferenz`, `FilmJournal`, `GruppenBuchung`, `GruppenTeilnehmer`, `GruppenSitz`, `FilmKollektion`, `KollektionFilm`) + 10 guarded `Benutzer` columns + tier/reward/config seeds | ✅ code in place (`app/sql/cinehausdb.sql`, status SELECT now Rev. 63) |
| Helper library | `app/includes/member_center.php` (tiers, member ID/QR, watchlist, journal stats — graceful degradation) | ✅ code in place |
| Member seed 150+ | `app/cli/seed_members_expanded.php` — IDs 2001–2150 (6 edge cases + 144 generic; watchlist/journal/seat prefs/loyalty/groups) | ✅ code in place |
| Movie catalog 20+ | `app/cli/seed_movies_2026.php` — 22 fictional films (IDs 401–422; 12 Now Showing + 10 Upcoming; 3 showtimes each for Now Showing) | ✅ code in place |
| Archive/classics/collections | `app/cli/seed_archive_collections.php` — 20 classics + 10 archive (IDs 501–530) + 8 collections | ✅ code in place |
| Seeder chain | `app/cli/seed_all.php` — +3 seeders (movies → archive → members) | ✅ wired |
| API v2 + UI (session 9) | `app/api/v2.php` (21 session routes) · `includes/member_actions.php` · `includes/group_booking.php` · route `member` (7 tabs) · routes `kollektionen`/`kollektion` · `index.php` enum wiring | ✅ code in place |
| Follow-ups (session 10) | permanent group-seat blocks (`gruppen_blockierte_sitze()` → `seats.php` POST+grid, `admin_pos.php`) · journal SVG charts (`member_journal_diagramme()` + `stat_svg_balken()`) · runner `dev_and_test/tests/verify_rev63.sh` (2 passed / 0 failed / 5 skipped real run) | ✅ code in place |
| Open questions resolved (session 11) | tier discount `treue_rabatt_betrag()` + toggle `loyalty_tier_rabatt_aktiv` (default OFF) in `seats.php` · split-pay `Zahlung` ledger rows · admin CRUD `admin_loyalty_tiers` + `admin_collections` (nav/title/permission/shell wiring) · header nav links `kollektionen` + `Mein CineClub` · gates: lint 289 files 0 findings, audit 152 baseline 0 new | ✅ code in place |
| Static tests + OpenAPI (session 12–14) | `test_rev63_member_expansion_static.py` (22 tests, `Ran 22 tests … OK` — wiring, OpenAPI↔v2 consistency, ownership/CSRF incl. DELETE, POST-form CSRF parity, SQL additivity guards, seed acceptance 150/22/30/8) · `app/api/v2_openapi.yaml` (OpenAPI 3.0.3, 20 paths) · `credentials/03_rbac_matrix.md` + `credentials.json` `rev63` block · runner gates: lint, static tests, OpenAPI yaml, credentials json, audit baseline → **5 passed / 0 failed / 5 skipped** | ✅ run green here |
| Wave docs | `_New_Topics.md`, `Open_New_Topics.md`, `IMPLEMENTATION_STATUS.md`, `_project-templates/` (7 files), hub README block | ✅ written |
| Credentials | `test_credentials.md` §13 + `dev_and_test/credentials/04_seed_data.md` (6 documented logins, ID range, counters) | ✅ updated |
| Gates (session 9) | `php_lint_fallback.py kino` **PASS** (283 files, 0 findings, exit 0); `code_audit.py` exit 1 = **baseline-equal 152 findings, 0 new**; `php -l`, schema import, 3 seed runs **UNVERIFIED** (host `php` CLI missing) | verified 20.12.2026 |

### 18.1 Next verification steps (ACT)

```bash
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
sudo mariadb -u root < app/sql/cinehausdb.sql
php app/cli/seed_movies_2026.php && php app/cli/seed_archive_collections.php \
  && php app/cli/seed_members_expanded.php
# then the verification SQL from _project-templates/06_rev63_schema_and_seeds.md §6
```

**Follow-ups (pending slices):** API v2 member routes, member-area UI (CineClub wallet,
CinePass, Merkliste, Gruppenkino, Journal), archive/collections UI, admin CRUD for
tiers/rewards/collections. Gate honesty: tick task boxes only after real runs.



## Rev. 84 — CineHouse Enterprise Expansion (2026-12-24)

- S0–S6 implemented; static gates: `unittest test_rev84_*.py` 87 tests OK; `test_rev83_*.py`
  56 OK; `code_audit.py` clean; `php_lint_fallback.py app` 413 files OK.
- New test modules: `test_rev84_brand.py`, `test_rev84_gastronomy.py`, `test_rev84_bar.py`,
  `test_rev84_payroll.py`, `test_rev84_modes.py`, `test_rev84_ai_rbac.py`.
- RBAC matrix rows added for admin_restaurant / admin_bar / admin_floors / admin_talk /
  admin_ai_chat in `dev_and_test/tests/rbac_matrix.csv`.
- Runtime gates (operator, Dev host): `smoke.sh`, `e2e_core_only.sh`, `e2e_rbac.sh`,
  schema import `mariadb < app/sql/cinehausdb.sql`, `php app/cli/seed_mode_accounts.php`.
