# CINEHAUS — Implementation Status & Audit Report (Rev. 53)

> Consolidated implementation tracker for the active project hub.
> Auditor role: Principal Software Architect / Product Strategist / Full-Stack Auditor.
> Date: 20 Dec 2026 · Target: `FULL_CINEMA_MANANAGTSYSTEM` · Language: English.
> Supersedes older trackers; historical Rev. 46 phases remain valid in `archive/`.

## 1. Tech stack inventory

PHP 8.5 (Apache mod_php) · MariaDB 11.4 (`cinemagsys`) · vanilla JS + `ch-*` CSS · no
framework/Composer/bundler/CDN. Current measured stack facts (96 routes, 89 tables, 3 API
surfaces, 63 container targets, 38 sim services): `SYSTEM_OVERVIEW_AND_SITEMAP.md` (repo root).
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
| F-27 | Webhook pipeline | Working | `webhook_zustellen()`/`webhook_queue_abarbeiten()` + CLI `dev_and_test/tes_seed/webhook_cron.php`; **admin queue UI added in Rev. 53 (P2-1)** |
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
| Documentation | 8 → **9** | This consolidated status report closes the `project/topics/` gap |

## 4. Critical findings closed in Rev. 53

| Finding | Severity | Resolution | Files |
|---|---|---|---|
| Seat-locking race on concurrent booking | HIGH | Pessimistic 5-minute hold: table `Sitzsperre` + `includes/seats_lock.php`; controller merges holds into occupied seats, releases on commit; view renders `sitz-gesperrt` | `app/sql/cinehausdb.sql`, `app/includes/seats_lock.php`, `app/controllers/seats.php`, `app/views/seats.php`, `app/assets/css/seating_chart.css` |
| `double` money columns (Film) | HIGH | `Film.LogenPreis` / `Film.Preis` → `DECIMAL(10,2)` (guarded ALTERs; all other money columns were already decimal) | `app/sql/cinehausdb.sql` |
| API query token fell through to generic 401 | MEDIUM | Immediate 401 `query_token_deprecated`, lockout counter untouched | `app/api/index.php` |
| Missing hot-path indexes | MEDIUM | Guarded leading-column index adds for `Auffuehrung.Datum` (+ `Res_beinh_Platz`/`Auffuehrung.ID_Saal` only if uncovered) | `app/sql/cinehausdb.sql` |
| Webhook queue had no admin UI | MEDIUM | New page `admin_webhooks` (MVC trio) with retry/run-now/clear | `app/pages/admin_webhooks.php`, `app/controllers/admin_webhooks.php`, `app/views/admin_webhooks.php` |
| `docs/project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` missing | MEDIUM | This document | `docs/project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` |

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
| 2.2 | Webhook worker | **ALREADY EXISTED** (`dev_and_test/tes_seed/webhook_cron.php`) | `php dev_and_test/tes_seed/webhook_cron.php` |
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
    W[dev_and_test/tes_seed/webhook_cron.php] --> Q[(WebhookQueue)] --> A[admin_webhooks UI]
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


## 9-13. Rev. 54-58 (condensed record, 20.12.2026)

- **Rev. 54:** hardening + guideline sync (SECURITY_AUDIT / TESTING_AND_QA / LANGUAGE_AND_RBAC docs).
- **Rev. 55:** loyalty redemption at checkout (`loyalty_redeem`); analytics + AI forecast added.
- **Rev. 56:** multi-tenant foundation + staff shifts added.
- **Rev. 57:** single-tenant cleanup - `Mandant`, `tenant.php`, `admin_tenant`, shifts, analytics
  and forecasting removed (`Schicht` re-added guarded in Rev. 83).
- **Rev. 58:** admin/management re-separation + UI/UX enhancements; `admin_containers` de-linked
  (deprecated, read-only).
- Detail: `09_Testing_QA_and_Operations/archive/` + `docs/reference/status_history/change_system.md`.
## 14. Rev. 59–60 — Planning audit: navigation, POS, SaaS links, test credentials (20.12.2026, PLAN MODE)

> **Cycle status:** PLAN artefacts complete — **no code changed in this session** (PLAN MODE boundary).
> Roles: Discovery & Domain Analyst · System Architect · Database Architect · UI/UX Designer ·
> Security Auditor · QA · FinOps Controller.
> Legend: ✅ Done · 🟡 Partial (foundation exists, requirement not met) · ⬜ Open.
> Evidence = verified file paths and line anchors from the codebase audit.
> Spec: [`_New_Topics.md`](../01_Vision_and_Concept/05_topic_intake_queue.md) §5 · Tasks: [`Open_New_Topics.md`](../01_Vision_and_Concept/06_active_tasks_and_checklist.md) ·
> Blueprints: [`_project-templates/_INDEX.md`](../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md).

### 14.1 Requirement audit (condensed)

The master-prompt audit defined workstreams W1-W4 (navigation/UI, standalone Kassensystem,
external SaaS links + LDAP gating, credentials + Control GUI). Full requirement-audit matrix is
archived under `09_Testing_QA_and_Operations/archive/` (rev39/42/P2 sets); outcomes: section 15.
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
| 9-folder layout | `01_Vision_and_Concept` … `09_Testing_QA_and_Operations` under `docs/project/topics/` | ✅ done |
| Root files migrated | `_New_Topics.md` → `01_Vision_and_Concept/05_topic_intake_queue.md` · `Open_New_Topics.md` → `01_Vision_and_Concept/06_active_tasks_and_checklist.md` · `IMPLEMENTATION_STATUS.md` → `09_Testing_QA_and_Operations/04_implementation_status_tracker.md` | ✅ moved |
| Blueprints migrated | `_project-templates/` → `02_Architecture_and_SystemDesign/slice_blueprints/` (11 files) | ✅ moved |
| Analysis migrated | `external_analysis_2026-12-20_rev59-61/` → `09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/` (10 files) | ✅ moved |
| Archive migrated | `archive/` → `09_Testing_QA_and_Operations/archive/`; old hub README kept as `archive/README_hub_rev61_snapshot.md` | ✅ moved |
| New core documents | 31 generated documents across the 9 folders (Document Header, Executive Summary, spec, Mermaid diagrams, cross-references) | ✅ created |
| Master portal | `docs/project/topics/README.md` rewritten (full TOC + quick start + hard rules) | ✅ written |
| Link audit | 461 relative links checked: 458 valid; 3 historical archive refs remain (retired `MASTER_PROMPT_QWEN_3_6_PLUS.md`, 2× pre-existing `00_future_project/`) | ✅ audited (0 broken outside history) |

### 17.1 Verification run — first real gate execution (2026-12-20)

Lint PASS (264 files), code_audit 152 findings = baseline; php -l / DB / seeds UNVERIFIED on the
host then. Current posture: 530 unittest green (2026-12-24); host-bound gates = operator steps.
## 18. Rev. 63 — Member Area Expansion & Catalog/Data Wave (20.12.2026)

> **Spec:** [`_New_Topics.md`](../_New_Topics.md) · **Tasks:** [`Open_New_Topics.md`](../Open_New_Topics.md) ·
> **Wave status:** [`IMPLEMENTATION_STATUS.md`](../IMPLEMENTATION_STATUS.md) ·
> **Templates:** [`_project-templates/_INDEX.md`](../_project-templates/_INDEX.md).
> Models: PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214` (85/12/3, **0 frontier**).

| Item | Target state | Status |
|---|---|---|
| Schema block Rev. 63 | 12 new tables (`MitgliedPraeferenz`, `TreueStufe`, `TreuePraemie`, `MitgliedPraemie`, `Merkliste`, `Sitzpraeferenz`, `FilmJournal`, `GruppenBuchung`, `GruppenTeilnehmer`, `GruppenSitz`, `FilmKollektion`, `KollektionFilm`) + 10 guarded `Benutzer` columns + tier/reward/config seeds | ✅ code in place (`app/sql/cinehausdb.sql`, status SELECT now Rev. 63) |
| Helper library | `app/includes/member_center.php` (tiers, member ID/QR, watchlist, journal stats — graceful degradation) | ✅ code in place |
| Member seed 150+ | `dev_and_test/tes_seed/seed_members_expanded.php` — IDs 2001–2150 (6 edge cases + 144 generic; watchlist/journal/seat prefs/loyalty/groups) | ✅ code in place |
| Movie catalog 20+ | `dev_and_test/tes_seed/seed_movies_2026.php` — 22 fictional films (IDs 401–422; 12 Now Showing + 10 Upcoming; 3 showtimes each for Now Showing) | ✅ code in place |
| Archive/classics/collections | `dev_and_test/tes_seed/seed_archive_collections.php` — 20 classics + 10 archive (IDs 501–530) + 8 collections | ✅ code in place |
| Seeder chain | `dev_and_test/tes_seed/seed_all.php` — +3 seeders (movies → archive → members) | ✅ wired |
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
php dev_and_test/tes_seed/seed_movies_2026.php && php dev_and_test/tes_seed/seed_archive_collections.php \
  && php dev_and_test/tes_seed/seed_members_expanded.php
# then the verification SQL from _project-templates/06_rev63_schema_and_seeds.md §6
```

**Follow-ups (pending slices):** API v2 member routes, member-area UI (CineClub wallet,
CinePass, Merkliste, Gruppenkino, Journal), archive/collections UI, admin CRUD for
tiers/rewards/collections. Gate honesty: tick task boxes only after real runs.



## Rev. 84/85 + Deepdrift (2026-12-24)

Rev. 84 (CineHouse expansion) and Rev. 85 (IAM/i18n/multi-instance hub + ContainerControl) are
implemented; measured: **96 routes, 89 tables, 38 sim services, 63 container targets**. Wave
folders: `00_OPEN_TOPICS/Rev83_Unified_Luxury/`, `Rev84_CineHouse_Expansion/`, `Rev85_*`.
Deepdrift audit: `docs/reference/deepdrift_reports/01…06` (bug register, consolidation blueprint 38->6
`fcms-sim-*`, UI/UX spec, P0-P5 timeline).
