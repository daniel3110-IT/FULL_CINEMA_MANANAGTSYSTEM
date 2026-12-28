# TASKS.md — Atomic Execution Steps (ACT MODE)

Legend: `[ ]` open · `[x]` done · each task has exact file target + acceptance.

## Slice 1 — POS Fixes
- [x] 1.1 Kill CINEHAUS-Bot in POS: in `app/assets/js/chat.js` abort init when `[data-pos-root]` exists; verify no chat DOM on `?seite=admin_pos`, still on public pages. (BUG-S1-01)
- [x] 1.2 Cash flow: trace `data-pos-pay="bar"` → `_pos_bar_modal.php` → `pos-bar-submit` → `submitPayment('bar')` → `pos-payform` → controller `bezahlen` → `pos_zahlung_gateway('bar',…)`. Fix broken links. Acceptance: full sale w/ change + KassenZahlung row `Zahlungsart='bar'`. (BUG-S1-02/03)
- [x] 1.3 Card flow: trace `data-pos-pay="karte"` → `submitPayment('karte')` → gateway → `pos_zahlung_karte`/`PosPaymentClient.authorizeCard`. Acceptance: KassenZahlung `Zahlungsart='karte'` + TerminalRef + Status `simuliert`. (BUG-S1-02/03)

## Slice 2 — Admin ↔ Mgmt Restructure
- [x] 2.1 "Externe Portale" — new route `admin_portale` (pages/controllers/views), registry `includes/externe_portale.php` (`externe_portale_katalog()` extensible), `management_nav.php` LDAP-gated group; old Nextcloud portal block removed from admin view.
- [x] 2.2 Admin "Nextcloud" → "Externe Services": `admin_nav.php` label + `admin_nextcloud` page retitled + LDAP/Mail/Nextcloud overview table added; shell titelMap updated.
- [x] 2.3 Bank account (`bank_kontoinhaber`, `bank_name`, `bank_iban`, `bank_bic`) + live provider ENV names (`paypal_*_env`, `stripe_*_env`, `kreditkarte_api_key_env`) saved in `zahlung_speichern` + rendered in the "Bezahlung – Zahlungsanbieter" section.
- [x] 2.4 `ist_ldap_benutzer()` helper (Benutzer.AuthQuelle='ldap') wired into `management_nav.php` + 403 gate in `controllers/admin_portale.php`; route map `admin_portale => links.use` in `seiten_recht_map()`.

## Slice 3 — SSO + Docker + Control GUI
- [x] 3.1 `app/includes/sso_bridge.php` (HMAC-SHA256 handoff tokens, TTL, timing-safe verify, handoff/logout URLs, status) + route `sso` (`app/pages/sso.php`, `app/controllers/sso.php`: status/token/weiter/einloesen/logout) + enum/title/dispatch in `app/index.php` + login.php hook (LDAP login → Nextcloud handoff) + logout.php coordinated logout.
- [x] 3.2 Dev stack: `CINEHAUS_SSO_SECRET` / `CINEHAUS_SSO_TTL` / `CINEHAUS_SSO_HANDOFF_URL` env passthrough in `dev_and_test/docker_containers/docker-compose.yml`; `sso` flag in `integrations.json` + `integrations.example.json`; `.env.example` SSO block.
- [x] 3.3 `cinehaus_control_gui.py`: SSO helpers (`sso_flag_read/write`, `sso_env_secret_present`, `sso_verify_text`), sidebar panel "SSO & Externe Services" (Identity & Groupware context) with ON/OFF toggle + "SSO prüfen" (probes `?seite=sso&aktion=status`).

## Slice 4 — Luxury UI/UX
- [x] 4.1 `tokens.css`: `--ch-lux-*` luxury tokens (champagne gold, hairline, elevation, gold gradient) for dark + light theme; new `app/assets/css/luxury.css` layer (couture headlines, gold hairlines, gilded primary buttons, KPI spec strip, luxury badge, table headers); imported last in `cinehaus.css` (@import chain bumped v66 → v72).
- [x] 4.2 `app/tools/icon_generator.php`: stroke refined 1.8 → 1.6, three luxury accents added (`crown`, `sparkle`, `gem`); sprite/individual SVGs/icons.json regenerated (35 icons) via Python generator mirror.
- [x] 4.3 POS + public surfaces inherit the luxury layer automatically (cinehaus.css chain is loaded by both shells); no layout changes required (pure token consumers).

## Slice 5 — Statistiken
- [x] 5.1 `app/views/admin_statistics.php` rewritten: luxury `.ch-kpi` dashboard grid (17 tiles), period selector chips (7/14/30/90 Tage via `?zeitraum=`), charts in `ch-stat-chart` cards (hover emphasis), filter form + CSV link. `.ch-grid--kpi` + chart hover CSS added to `luxury.css`.
- [x] 5.2 `app/controllers/admin_statistics.php`: `$zeitraum` selector, cached `stats:erweitert` KPI set (tickets, stornos, POS bar/karte, POS transactions, snack revenue, active members) + derived metrics (storno quote, tickets/booking, card share), new charts (Zahlungsarten POS, Umsatzverteilung), CSV export of filtered bookings (+ pre-layout dispatch in `app/index.php`).

## Slice 6 — Buchungen/Rechnungswesen
- [x] 6.1 Multi-criteria booking filter (`q`, `quelle`, `zahlart`, `von`, `bis`, `betrag_min`, `betrag_max`) in `controllers/admin_accounting.php` + filter form in `_accounting_bookings.php`.
- [x] 6.2 Invoice management: new `views/_accounting_invoices.php` (Rechnung list + `rechnung_status` filter + PDF link + per-row status workflow `offen|bezahlt|storniert` via POST `aktion=rechnung_status` with CSRF + audit); controller loads `$rechnungen`.
- [x] 6.3 Filtered summary KPIs (`$buchungenSummen`: count/sum/avg + per source) + filtered bookings CSV export (`?export=buchungen`, pre-layout dispatch extended in `app/index.php`); existing session CSV (`?csv=1`) retained.

## Slice 7 — Docs
- [x] 7.1 Appended `docs/reference/status_history/development_history.md` §6 (Rev. 72, all 7 slices + verification) + `current_state.md` Rev. 72 pointer — prior entries preserved verbatim; `BUG_FIX_LOG.md` carries the full change log.
- [x] 7.2 `README.md` revision line (Rev. 72), `EXECUTION_PLAN.md` §6 addendum, `dev_and_test/README.md` SSO section, `.env.example` SSO block.

## Rev. 80 — Admin / Management / Mein Konto / CineClub / Gruppenkino / POS
- [x] A1 Externe Buchhaltung merged into Externe Services (accordion `<details>`, sync trigger, export mappings, service logs); `admin_accounting_config` nav entry removed.
- [x] A2 POS simulator_mode bug fix — normalized values `deaktiviert|dev|aktiviert`, legacy migration, explicit file-write error handling.
- [x] A3 Mitarbeiter rollen grid — `.ch-grid--roles` full-width responsive checkbox grid.
- [x] B1 Buchungen/Rechnungswesen — sort bar, grouping accordion (periode|zahlart), CSV/JSON/DATEV exports, collapsible sections.
- [x] B2 Zeiterfassung removed from Management nav (route stays for accounting).
- [x] C1 Mein Konto tabs: Profil (+ Zahlungsmethoden), Buchungen & Reservierungen, Mitgliederprogramm (kunde only), Mitarbeiterrabatte + Zeiterfassung (staff only); Sitzpräferenz removed from profile.
- [x] D1 CineClub strict active-membership gate (`requireCineClub`, nav hidden for non-members).
- [x] D2 Gruppenkino tab removed from CineClub.
- [x] E1 Public route `?seite=gruppenkino` — guest session flow + logged-in join/pay + public nav link.
- [x] F1 POS film-select bar collapsible (`<details>` + sessionStorage).
- [x] G1 Docs synced (`PLAN.md`, `TASKS.md`, `EXECUTION_PLAN.md`, `README.md`, `development_history.md`, `current_state.md`, `ARCHITECTURE.md`).


---

## Rev. 84 — CineHouse Enterprise Expansion (ACT MODE · plan approved 2026-12-24, D1–D8 = A)

> Binding order; no next sub-slice while a gate is red. All new files <=350 lines, English
> identifiers (AGENT §9.1), bilingual `__t()` UI, CSRF + `audit()` on every state change.
> Decisions D1–D8: see PLAN.md Rev. 84 addendum (all approved option A).

### S0 — Persist plan (first ACT action)
- [x] 0.1 Append `/tmp/rev84_PLAN_addendum.md` → `PLAN.md`; `/tmp/rev84_TASKS_addendum.md` → `TASKS.md`; `/tmp/rev84_HANDOFF_addendum.md` → `HANDOFF_CHECKLIST.md` (preserve prior entries; if /tmp cleared, regenerate from wave register).
- [x] 0.2 Create `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md` from `/tmp/rev84_WAVE_EXECUTION_PLAN.md`; add FinOps ledger note (`docs/reference/finops/ledger.md`). Acceptance: files exist, <=350 ln each.

### S1 — Brand & tokens (Module 1)
- [x] 1.1 `tokens.css`: base `#090A0F`/`#12141D`; new `--ch-brand-crimson:#FF2A5F`, `--ch-brand-amber:#FF8C00`, `--ch-gradient-brand` (cinema CTAs/active tabs); gastro/bar keep `--ch-lux-*` champagne/amber/burgundy; glass token blur(16px)+1px gold border. Acceptance: `test_rev84_brand.py` token assertions.
- [x] 1.2 CineHouse SVG mark (roof + film perforations + play) via `app/tools/icon_generator.php` (Tier 1, no AI assets); header/footer brand copy `__t()`. Acceptance: sprite regenerates; lint clean.
- [x] 1.3 N `app/assets/css/cinehouse.css` (shimmer hover, reveal states, serif headings) + N `app/assets/js/reveal.js` (IntersectionObserver, no CDN); import-chain bump in `cinehaus.css`. Acceptance: layout check home/program/POS; brand tests green.

### S2 — Gastronomy & restaurant (Module 2)
- [x] 2.1 Guarded schema: `MenuItem` (category enum starters/mains/desserts/vegan/kids, dietary JSON, allergens, price, DE/EN), `MenuPlan` (premiere/seasonal, nullable film FK, validity), `DiningTable`, `TableReservation` (area restaurant/bar/lounge, party size, slot, nullable screening FK, status, RecordMode). Acceptance: idempotent re-import (operator); static SQL test.
- [x] 2.2 Halls D2: INSERT IGNORE Saal 10–15 (11–14 lounge, 15 `club` via guarded enum MODIFY); seats via `generate_halls.php` class 4; halls 1–9 unchanged. Acceptance: hall/seat static test.
- [x] 2.3 N `includes/gastronomy.php`: menu queries, server-side combo pricing (ticket+courses+hall upgrade), in-seat eligibility by hall type, pre/post-show slot calc from `Auffuehrung`. Acceptance: pricing/slot/hall unit tests.
- [x] 2.4 Public MVC `gastronomie` + alias `restaurant` (enum/titel/allowlist/nav): hero+kitchen status, tabs+filter pills, combos→existing checkout flow, premiere menus, in-seat menu, reservation POST (CSRF+audit+MailOutbox). Acceptance: route static test; page 200 (operator).
- [x] 2.5 N `admin_restaurant` MVC + `restaurant.manage` in `seiten_recht_map()` + Management nav + `rbac_matrix.csv` rows. Acceptance: RBAC static test; staff denied.
- [x] 2.6 API v2 `/gastronomy/menu`, `/gastronomy/reservations` (POST) in `app/api/index.php` + `openapi.yaml` + `docs/reference/openapi/cinehaus-api-v2.yaml`. Acceptance: contract static test.

### S3 — Bar & lounge (Module 3)
- [x] 3.1 Guarded schema: `BarDrink` (signature/champagne/wine/spirit/mocktail/snack, tasting notes, glass icon, film pairing, ABV, DE/EN), `BarPreorder` (reservation FK, slot pre-show/intermission, status, RecordMode); occupancy config keys. Acceptance: static SQL test.
- [x] 3.2 N `includes/bar.php`: pre-order validation (own reservation + time window), Quiet/Lively/Peak derivation, lounge slots via `TableReservation`. Acceptance: unit tests.
- [x] 3.3 Public MVC `bar` + alias `lounge-bar`: walk-in hero, occupancy meter, drinks/cellar, lounge booking, pre-order; VIP bridge hidden for staff, members benefits w/o CTA (§9.4). Acceptance: visibility static test.
- [x] 3.4 N `admin_bar` MVC + `bar.manage` (mgmt) + `bar.preorders` (role 5) + nav + matrix; POS read-only pickup queue. Acceptance: RBAC test.
- [x] 3.5 API v2 `/bar/drinks`, `/bar/occupancy`, `/bar/preorders` (POST) + contracts. Acceptance: contract test.

### S4 — Workforce & accounting (Module 4)
- [x] 4.1 Guarded schema: `Holiday`, `TipPool`; ALTER `MitarbeiterZeiterfassung`+`CostCenter` enum kino/gastronomie/bar, `Schicht`+`Zone`; config `payroll_surcharge_night/weekend/holiday`. Acceptance: idempotent import; static test.
- [x] 4.2 N `includes/payroll_rules.php` pure functions: net hours, night 23–06/weekend/holiday surcharges, tip split by net hours, cost-center allocation. Acceptance: unit tests incl. overnight/DST edges.
- [x] 4.3 UI: `admin_time_tracking` terminal/mobile clock + mandatory break (>6h ⇒ >=30min) in `time_tracking.php`; `admin_shifts` zone planning + coverage grid. Acceptance: break-rule unit tests; UI static test.
- [x] 4.4 Exports: `accounting_timelog_export.php` + `cli/payroll_export.php` CSV+DATEV (surcharges/tips/cost centers; RecordMode='prod' filter). Acceptance: export snapshot test; sim rows excluded.

### S5 — Floors & dev/sim isolation (Module 5)
- [x] 5.1 Guarded schema: `Benutzer.AccountMode` enum prod/dev/sim default prod; `RecordMode` on 8 ledger tables (D6); N `OpsZone` + seeds. Acceptance: static SQL test.
- [x] 5.2 Login stamps `$_SESSION['account_mode']`; write paths stamp `RecordMode`; env banner partial in `header.php` + `admin_panel_shell.php` + POS/control shells (dev blue/sim amber/prod none). Acceptance: mode static test.
- [x] 5.3 Sim guardrails: sim ⇒ payment simulator only (`pos_payment.php`), MailOutbox flagged, exports/statistics prod-only. Acceptance: isolation unit test (sim write not in prod export).
- [x] 5.4 N `admin_floors` zone board + `floors.view`/`floors.manage` + nav + matrix. Acceptance: RBAC test.
- [x] 5.5 N `cli/seed_mode_accounts.php` (verify free ID bands vs `database/seeds/dev_test/seed_manifest.json` first; 50000–79999 taken) + fictional `test_credentials.md` entries. Acceptance: seeder dry-run + unit test.

### S6 — Talk & management AI (Module 6)
- [x] 6.1 Flag `talk` (integrations.json/example + `CINEHAUS_INTEGRATION_TALK` dev-compose passthrough, default OFF); N `includes/talk_client.php` {ok,data,error}, <=5s, rooms via `NextcloudClient::ocs('apps/spreed/api/v4/room')`. Acceptance: OFF ⇒ guard error, never throws (unit).
- [x] 6.2 N `admin_talk` MVC (`talk.use`: mgmt + roles 1/3/5/6): room cards, embed/link, handover deep-links, OFF/unreachable fallback; `externe_portale.php` entry. Acceptance: core-only gate green.
- [x] 6.3 Guarded `WikiArtikel.Visibility` enum public/staff/mgmt/accounting default public; `rag_suche()` filters by `hat_recht()`. Acceptance: retrieval-filter unit test.
- [x] 6.4 N `admin_ai_chat` + `chat_mgmt_endpoint.php` (send/status, CSRF, session-bound); permission-gated context builders (org/roles, shift coverage, cost centers); `llm_bridge` LM Studio first (D5); KiLog + audit. Acceptance: leakage tests (staff↛payroll, kunde↛mgmt, sim↛prod).
- [x] 6.5 N `mgmt_chat.js` (mgmt shell only; hidden when llm OFF/health down; no core-page probe). Acceptance: decoupling static test + `e2e_core_only.sh` extension.

### S7 — Docs & truth-sync (Module 0 close-out)
- [x] 7.1 Split `OPEN_TOPICS_STATUS.md` (607 ln > 350 cap) then register Rev84; update `Rev83_Unified_Luxury/08_COMPLETION_STATUS.md` §5 (S20 payroll export done).
- [x] 7.2 Topic docs: `02_Architecture…/04_integration_architecture.md`, `03_Database…/01_er_diagram…`+`02_core_schemas.md`, `04_Backend…/02_auth_and_rbac.md`+`03_endpoints_specification.md`, `05_Frontend…/03_design_system_and_theming.md`, `06_AI…/03_ai_assistant_and_prompts.md`, N `07_Cinema_Domain…/05_gastronomy_bar_lounge.md`, `08_DevOps…` modes/flags, `09_Testing…` tracker.
- [x] 7.3 API contracts synced (v2 + internal if gateway paths added); `docs/guides/03_guides/GUIDE.md` (guest booking, clock-in, sim training, Talk/AI); `docs/README.md` index.
- [x] 7.4 N `docs/architecture/adr/` (index + ADR-Rev84-01…08 for D1–D8) + N `docs/architecture/knowledge/` (README + 4 modules per template structure, project facts); link from wave folder.
- [x] 7.5 `README.md` + `AGENT.md` fast facts (measured counts), `current_state.md` + `development_history.md` append Rev. 84 (preserve prior), `EXECUTION_PLAN.md` pointer, finops ledger.
- [x] 7.6 Final sweep: full unittest discover + verify_rev83.sh + code_audit + secret_scanner + wc -l cap + (operator) smoke/e2e_core_only/e2e_rbac; completion report in wave folder.
