# Development history: From the old school project to the current state (Rev. 15)

> **Two days of AI-supported transformation (December 11–12, 2026)** — this doc
> makes it traceable **what was implemented in which period** by whom or by which
> AI-supported session: from the old school project "Filmpalast
> KinoX" (2017) to the current CINEHAUS state.
> Source of the time attribution: file timestamps, rev markers in the code and
> `docs/04_status_and_history/current_state.md`.

## 0. Prehistory (until December 2026, not part of the two-day session)

| Period | Milestone |
|---|---|
| 2017 | Origin: school project "Filmpalast KinoX" (PHP 7 / MySQL 5.7) |
| later | Refactoring P1…P8: data storage (`sql/cinehausdb.sql`), frontend refactor Luxor style, admin area, test data seeds, doc consolidation |
| P9–P12 (Rev. 9/10) | AI integration (`includes/ai.php`), knowledge base/RAG, AI admin page, frontend chat "Kinobot" |
| P13/P14 (Rev. 9/10) | REST API v1 (`api/index.php`), signed webhooks, CSV exports |

## 1. Day 1 — Wednesday, December 11, 2026 (takeover + Rev. 11 to 11.3)

AI agent (Cline in VS Code) + local Apache 2.4/PHP 8.5/MariaDB as
test environment. Timestamps of the created files: evening of Dec 11.

| Rev. | Content | Artifacts |
|---|---|---|
| 11 | Embedding error "HTTP 400" diagnosed & hardened (runtime error details, index switch only after successful embeddings); `ki_aktiv` switch on by default | `includes/ai.php`, `admin_ai.php` |
| 11.1 | A1 owner Max Mustermann; A7 archive/delete films; knowledge sync CLI; consent banner; **hall rebuild**: 9 color-name halls incl. IMAX + 2 lounge | `cli/knowledge_pages_sync.php`, `admin_films.php`, `assets/js/consent.js`, hall seed |
| 11.2 | A2 combo extension (`Kombifaehig`+discount); A3 lounge booking lock, IMAX/lounge badges, hall color coding; **A4 poster/trailer code** (TMDB CLI, click-to-load DE/EN) | `includes/snacks.php`, `tools/fetch_posters.php` (first version), `film.php` |
| 11.3 | Full audit pass; security headers, compose healthchecks, `cli/backup.php`, `cli/config_check.php`, `cli/gdpr_delete.php`, `api/openapi.yaml` (v1.1.0); **corporate design refresh** (tokens.css, account chip, nav cluster); takeover docs created | `docs/` (flat), Docker stack |

## 2. Day 2 — Thursday, December 12, 2026 (client orders + Rev. 12 to 15)

Timestamps: Dec 12, 00:36–14:30. Three consecutive client orders:

### 2.1 Rev. 12–13 (morning): "Still placeholders — real posters!"
- **Cause found:** `Film.PosterUrl` empty in all 10 films + the SVG placeholder
  ranked **before** the real image formats in the priority list.
- `includes/poster.php` (Rev. 12): real formats before placeholder.
- `tools/fetch_posters.php` (Rev. 13.1): keyless sources — TMDB optional,
  otherwise **Wikipedia DE/EN via `og:image`** (pageimages API delivers no
  posters + 429 rate limits — rejected after live test) + **YouTube search**
  for trailers DE/EN with channel priorities; quality gate (≥150×200 px).
- Result live: **9/10 films with real original posters** (stored
  locally), all with DE/EN trailers; "Life" correctly a placeholder.

### 2.2 Rev. 14 (midday): "Naming convention, archive, offering extension, PDO"
- Poster naming convention `<film-slug>_original.<ext>` / `<film-slug>_placeholder.svg`
  (`film_slug()`, `--rename` migration of 18 old files).
- Archive behavior: archive → `archiveposter/`, reactivate → back,
  delete → remove files (`admin_films.php`).
- Generic placeholders: `coming_soon_placeholder.svg`, `special_placeholder.svg`
  (wired into the specials page).
- **Film offering +8 films** (`cli/seed_films.php`): 3 premieres (Dune: Part
  Three, Avengers: Doomsday, Star Wars: Starfighter) + 5 international OV films;
  screenings, preview premieres (Special 1), Wednesday surprises
  (Special 4); 7/8 with real original posters + trailers.
- **PDO migration** (`db.php`): PDO connection + compatibility shim
  (`DbConn`/`DbStmt`/`DbResult`), `backup.php` native PDO, all
  `mysqli_sql_exception` catches → `PDOException`; smoke test 46/49 (3
  pre-existing data deviations).

### 2.3 Rev. 15 (afternoon): "Extend API + doc structure + history/estimate"
- **API +4 endpoints** (all live tested): `film?id=`, `saele`, `specials`,
  `gutscheine` (GDPR-safe without codes); `openapi.yaml` → v1.2.0;
  endpoint table added in `admin_api`; test harness `tests/api_smoke.php`.
- **docs folder reorganized thematically** (01_project_requirements …
  06_effort_and_business + archive), new index `docs/README.md`.
- These two docs (history + effort estimate) + `02_architecture_and_design/05_api_documentation.md`.

### 2.4 Continuation the same evening: Rev. 16–19
- **Rev. 16:** admin statistics dashboard (`admin_statistiken`: counters +
  inline SVG diagrams), 150 demo records (`seed_demo_data.php`),
  separate admin/customer lists (admins with usernames only), login via
  username **or** email, uniform test password (accounts only in
  `test_credentials.md`), E2E test `tests/e2e_rev16.sh`.
- **Rev. 17:** language switch **DE/EN** (`includes/i18n.php`, German =
  default), public **news section** + mini CMS (`admin_news`:
  active toggle + expiry date), demo news seed (6 + 1 expired),
  GitHub/GitLab readiness (MIT license, README EN, requirements docs with
  research).
- **Rev. 18:** README fully in English; **all credentials
  removed from docs/tests** (single source of truth: `test_credentials.md`);
  test scripts use `KINO_DB_PASS` from the env.
- **Rev. 19:** **secrets via `.env`** (`.env.example` template + loader in
  `config.php`, no hardcoded fallback anymore), `.gitignore` fully
  extended, `smoke.sh` loads the `.env`; all docs brought up to date for
  Rev. 19 + `AGENT.md` created for AI coding agents.

## 3. Results scorecard (Rev. 11–19)

| Metric | Value |
|---|---|
| Revisions completed | 11 → **19** (incl. sub-steps) |
| Films in the offering | 10 → **18** (16 of them with real original posters) |
| DB access | 100 % PDO (48 files, 135 prepared statements) |
| REST API endpoints | 7 → **11** |
| Languages | DE (default) + **EN switch** (shell + news) |
| News CMS | public + administration (active/expiry), demo seed 6+1 |
| Demo data | 150 records (statistics dashboard) |
| Secrets | only in `test_credentials.md` + `.env` (both gitignored) |
| New CLIs/tools | `seed_films.php`, `seed_demo_data.php`, `seed_news.php`, `api_smoke.php`, `e2e_rev16.sh`, `fetch_posters.php` (rewrite) |
| Docs | thematic folders (01–06), ~20 docs, README EN, `AGENT.md` |
| Test status | smoke **47/49** (2 legacy data deviations in seat layout), all pages HTTP 200 |

## 4. How to continue? (Handover)

1. Start: `docs/README.md` → reading order.
2. Operations: `docs/03_guides/GUIDE_Test_Environment.md`.
3. Open points: `docs/04_status_and_history/current_state.md` chapter 4
   (residual risks) + 3 pre-existing smoke deviations (seat layout hall 1:

## 5. Day 4 evening — Rev. 42 forensic audit & blueprint (Dec 14, 2026)

AI agent conducted end-to-end audit (model mix at the time — superseded by Rev. 52):
- Forensic findings: 25 issues across infrastructure (7), code (7), design (6), docs (5)
- Created 10 execution blueprints (`docs/00_future_project/00–09`)
- AI development pipeline revised — **since Rev. 52 (18.12.2026) the workflow runs exclusively
  via OpenRouter in two-tier Plan/Act mode: Plan Mode `qwen/qwen3.6-plus` (escalation
  `qwen/qwen4-max`, used very rarely, < 5 % of planning tokens) and Act Mode with
  `deepseek/deepseek-v4.1-flash-1214`** (supporting: `deepseek/deepseek-v4.1-flash`,
  `qwen/qwen3.6-flash`, `qwen/qwen4-35b-a3b`). Pricing and cost recalculation:
  `effort_estimate_ai_vs_developers.md` ch. 14.

   80 instead of 60 seats, couple seats missing, test reservations).
4. Effort comparison AI vs. team: `docs/04_status_and_history/effort_estimate_ai_vs_developers.md`.

## 6. Rev. 72 — Slices 1–7 wave (Dec 22, 2026)

Seven vertical slices executed in ACT MODE (handoff: `PLAN.md` · `TASKS.md` ·
`HANDOFF_CHECKLIST.md`; self-healing log: `BUG_FIX_LOG.md`). All prior entries
above are preserved unchanged.

### Slice 1 — POS (Kassensystem) fixes
- **CINEHAUS-Bot removed from the POS**: `assets/js/chat.js` aborts at module start when
  `[data-pos-root]` exists or `body.ch-pos-body` is present (defense in depth — `footer.php`
  already skips the widget for the standalone POS shell).
- **Cash + card checkout fixed**: `includes/seats_lock.php` → `sitz_sperren()` treats an active
  hold owned by the SAME cashier as locked (timestamp refreshed) instead of `already_locked`;
  own holds (no-JS cart, retry, double click) previously blocked **both** Barzahlung and
  EC/Karte. `assets/js/pos_workspace.js` `submitPayment()` got null-safe field access and
  comma→dot normalization of the tendered amount.

### Slice 2 — Admin ↔ Management restructure
- **"Externe Portale"** (was "Nextcloud-Portal (Rev. 33 – ohne Medienbruch)"): new
  Management route `admin_portale` (enum + title + `$adminShellRoutes` +
  `seiten_recht_map → links.use` + shell titelMap), extensible registry
  `includes/externe_portale.php` (`externe_portale_katalog()`), **LDAP-only visibility**
  (`ist_ldap_benutzer()` reads `Benutzer.AuthQuelle='ldap'`; nav group hidden for local
  accounts + server-side 403 in the controller).
- **Admin "Nextcloud" → "Externe Services"**: nav label, heading, LDAP · Mail · Nextcloud
  overview table (former portal-links block removed from the admin view).
- **Bezahlung – Zahlungsanbieter**: company bank account (`bank_kontoinhaber`, `bank_name`,
  `bank_iban`, `bank_bic`) + live provider ENV names (`paypal_client_id_env`,
  `paypal_client_secret_env`, `stripe_publishable_key_env`, `stripe_secret_key_env`,
  `kreditkarte_api_key_env`) — secrets stay env-only.

### Slice 3 — LDAP SSO, Docker stack, Control GUI
- `includes/sso_bridge.php` (HMAC-SHA256 handoff tokens, TTL 30–600 s, timing-safe verify,
  `sso_weiter_url()`, `sso_logout_url()`, `sso_status()`), route `sso`
  (`pages/sso.php` + `controllers/sso.php`: status/token/weiter/einloesen/logout), enum,
  title and pre-layout dispatch in `index.php`; LDAP login hands over to Nextcloud
  (`login.php`), coordinated logout (`logout.php`).
- Dev stack: `CINEHAUS_SSO_SECRET/TTL/HANDOFF_URL` passthrough in
  `dev_and_test/docker_dev/docker-compose.yml`, `sso` flag in `integrations.json` +
  `integrations.example.json`, `.env.example` block.
- Control GUI: SSO helpers (`sso_flag_read/write`, `sso_env_secret_present`,
  `sso_verify_text`) + sidebar panel "SSO & Externe Services" (Identity & Groupware)
  with ON/OFF toggle and "SSO prüfen" probe of `?seite=sso&aktion=status`.

### Slice 4 — Luxury UI/UX & iconography
- `tokens.css`: `--ch-lux-*` tokens (champagne gold, hairline, elevation, gold gradient) for
  dark and light theme — measured base palette untouched.
- New `assets/css/luxury.css` layer (token-only): couture headline rule, gold-hairline
  cards, gilded primary buttons, KPI spec strip, `.ch-badge--lux`, uppercase table heads,
  gold focus ring, `.ch-grid--kpi`, chart hover emphasis; imported last in `cinehaus.css`
  (cache-bust v66 → v72).
- `tools/icon_generator.php`: stroke 1.8 → 1.6, new icons `crown`, `sparkle`, `gem`;
  `sprite.svg`, per-icon SVGs and `icons.json` regenerated (35 icons).

### Slice 5 — Modern interactive statistics
- `admin_statistics` rebuilt: 17 `.ch-kpi` tiles (incl. tickets, Ø tickets/booking, storno
  rate, POS bar/karte, card share, snack revenue, active members), period selector
  (7/14/30/90 days via `?zeitraum=`), two new charts (payment methods POS, revenue split),
  filtered-bookings CSV export (`?csv=1`), cached `stats:erweitert` KPI block.

### Slice 6 — Buchungen / Rechnungswesen
- Multi-criteria booking filter (`q`, `quelle`, `zahlart`, `von`, `bis`, `betrag_min`,
  `betrag_max`), filtered summary KPIs, filtered CSV export (`?export=buchungen`),
  invoice panel `views/_accounting_invoices.php` with status filter + payment-status
  workflow (`rechnung_status` POST, CSRF + audit).

### Slice 7 — Documentation sync
- This entry + `README.md` revision line + `EXECUTION_PLAN.md` addendum +
  `dev_and_test/README.md` SSO note. All prior records preserved.

### Verification (Rev. 72)
- `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` → **257 tests OK**
- `python3 dev_and_test/tools_dev/code_audit.py` → clean – baseline-tolerated
- `python3 -m py_compile dev_and_test/tools_dev/cinehaus_control_gui.py` → OK
- PHP/Node/Docker CLI unavailable in the agent shell → PHP/JS syntax verified by
  re-read + structural checks (no runtime gate; `UNVERIFIED` where noted in `BUG_FIX_LOG.md`).

## 7. Rev. 73 — Time tracking, accounting export, external accounting config, collapsible UI (Dec 22, 2026)

**Slices (executed in ACT mode after PLAN handoff):**

1. **Schema + permissions** — `app/sql/cinehausdb.sql`: new tables `MitarbeiterZeiterfassung`
   (clock-in/out sessions, `Quelle` lokal|ldap) and `ZeiterfassungPause` (breaks); config keys
   `accounting_external_enabled` (default `0`), `accounting_external_api_url`,
   `accounting_external_api_key`, `accounting_invoice_api_endpoint`, `accounting_export_csv`,
   `accounting_export_json`, `accounting_export_datev_xml`, `accounting_datev_mapping`;
   `RolleRecht` seeds `timetracking.view` (all 8 roles), `timetracking.manage` (1+8),
   `accounting.export` (8). `app/includes/auth.php` `seiten_recht_map()`:
   `admin_time_tracking → timetracking.view`, `admin_accounting_config → accounting.manage`.
2. **Time tracking backend** — new `app/includes/time_tracking.php` (open_entry, open_break,
   clock_in, clock_out, break_start, break_end, net_hours, entries, all_open, all_entries,
   staff; all safe/no-throw); new `app/controllers/admin_time_tracking.php` + page delegator.
3. **Time tracking UI** — new `app/views/admin_time_tracking.php` (self-service clock + manage
   view with KPIs, filters, open-session actions, entries table), new
   `app/views/_timetracking_profile.php`; `admin_employees` controller/view load per-employee
   time data and render a collapsible profile section.
4. **Accounting extension** — `app/controllers/admin_accounting.php` loads time logs and dispatches
   `?export=timelogs_csv|timelogs_json|timelogs_datev_xml` (DATEV-compatible columns/XML,
   manual import); exporter module `app/includes/accounting_timelog_export.php` (keeps the
   controller under the 350-line guardrail); new `app/views/_accounting_timelogs.php` included
   from `admin_accounting`.
5. **Admin external accounting config** — new `app/controllers/admin_accounting_config.php`,
   page + view: feature toggle (default OFF), API URL + invoice endpoint, encrypted API key
   (`includes/secrets.php`, masked), export format toggles, DATEV mapping JSON.
6. **Collapsible navigation** — `includes/admin_panel_shell.php`: nav groups default COLLAPSED
   (`open` removed; `is-active` + localStorage persist unchanged); standalone
   `views/admin_panel.php` nav groups → `<details>` and content sections → `<details>`;
   `views/management.php` content sections → `<details>`; `views/admin_employees.php`
   directory default collapsed; new route titles in `titel_für_panel()`.
7. **Routing + docs** — `app/index.php`: enum cases `AdminTimeTracking` /
   `AdminAccountingConfig`, titles, `$adminShellRoutes`; `e2e_admin_shell.sh` route list
   extended; `current_state.md` Rev. 73 section; this entry; `BUG_FIX_LOG.md` micro-fixes.

**Verification:** `python3 dev_and_test/tools_dev/code_audit.py` → clean – baseline-tolerated
(exit 0); new files: 0 long lines, 0 tabs; modified views stay at baseline counts.
**UNVERIFIED:** `php -l` and DB smoke (no PHP/Docker CLI in the agent shell — run in
`cinehaus-web` container / CI).

---

## Rev. 80 — Admin/Management/Membership/Time Tracking/POS Refactor (22.12.2026)

1. **Admin — Externe Services consolidation** — `admin_nav.php`: `admin_accounting_config` nav
   entry removed (route kept for compatibility). `controllers/admin_nextcloud.php`: new actions
   `externe_buchhaltung_speichern` (accounting toggle, API URL, encrypted key via
   `secrets.php`, invoice endpoint, export toggles, DATEV mapping) and `buchhaltung_sync_trigger`
   (+ `accounting_sync_letzte` timestamp); loads last-20 integration audit logs (`serviceLogs`).
   `views/admin_nextcloud.php` rewritten: 6 collapsible `<details>` sections (overview, LDAP,
   mail, Nextcloud settings + IAM sync, Externe Buchhaltung, service logs) — all collapsed by
   default.
2. **POS configuration bug fix (Simulator-Modus)** — `controllers/admin_pos_config.php` +
   `views/admin_pos_config.php`: `simulator_mode` normalized to `deaktiviert | dev | aktiviert`
   (legacy values `disabled/dev_simulator/manual_offline` migrated on load/save), explicit
   write-error handling (no silent `@`), visible error alert on failed persistence.
3. **Mitarbeiter role grid** — `views/admin_employees.php`: inline checkbox list replaced with
   `.ch-grid.ch-grid--roles` responsive grid + `.ch-role-item`; CSS added in `components.css`.
4. **Buchungen/Rechnungswesen** — `controllers/admin_accounting.php`: `sort`/`dir` (datum,
   betrag, status, zahlungsart, quelle), `gruppe` (periode|zahlart), `export=buchungen_json` and
   `export=buchungen_datev` (DATEV-compatible CSV, UTF-8 BOM). `_accounting_bookings.php`
   rewritten: `<details>` wrapper, sort bar, grouping accordion, CSV/JSON/DATEV export links.
   `_accounting_members.php`, `_accounting_invoices.php`, `admin_accounting.php` sections →
   collapsible `<details>`. `management_nav.php`: Zeitersassung group removed (route stays).
5. **Mein Konto tabbed interface** — `controllers/account.php`: tab routing (`profil`,
   `buchungen`, `mitgliedschaft` (kunde only), `rabatte` + `zeiterfassung` (staff only)); payment
   method handlers (`zahlungsmethode_hinzufuegen|loeschen`, JSON in `Benutzer.Zahlungsinfo`,
   token/last-4 only) + time tracking handlers (`zeit_einstempeln|ausstempeln`, `pause_start|ende`,
   Tag/Woche/Monat/Jahr window) delegated to new `app/includes/account_actions.php`
   (`account_zeiterfassung_aktion`, `account_zahlungsmethode_hinzufuegen|loeschen` — keeps the
   controller < 350 lines); view split into shell `views/account.php` + tab partials
   `views/account/{profil,buchungen,mitgliedschaft,rabatte,zeiterfassung}.php` (member-center
   pattern) with collapsible bookings, membership status/history details (Mitglied seit /
   Intervall / Verlängerung), staff discounts tab, time tracking tab. `views/member/profile.php`:
   Sitzpräferenz sections removed. `app/sql/cinehausdb.sql`: guarded ALTER `Benutzer.Zahlungsinfo`
   (text NULL) + config seeds `mitarbeiter_rabatt_prozent` / `mitarbeiter_rabatt_bedingungen`.
6. **Mein CineClub strict access** — `includes/auth.php`: `hat_aktive_mitgliedschaft()` and
   `requireCineClub()` (403 for non-members, login redirect for guests). `controllers/member.php`:
   `requireCineClub()` replaces `requireMitgliederbereich()`; `group` tab + gruppe_* handlers
   removed. `includes/header.php`: CineClub nav link only with active membership. `views/member.php`:
   Gruppenkino tab label removed.
7. **Gruppenkino public route** — `app/index.php`: enum `Gruppenkino = 'gruppenkino'` + title.
   New `app/pages/gruppenkino.php`, `app/controllers/gruppenkino.php` (create/join/reserve/pay;
   guest session code), `app/views/gruppenkino.php`; public main-nav entry (`header.php`).
8. **POS film-select collapsible** — `views/admin_pos.php`: film column wrapped in
   `<details id="pos-filmselect-toggle" open>`; `assets/css/pos.css` + `assets/js/pos_workspace.js`
   (sessionStorage persistence).
9. **Docs** — `PLAN.md`, `TASKS.md`, `EXECUTION_PLAN.md` addenda; this entry;
   `current_state.md` Rev. 80 pointer; `ARCHITECTURE.md` Rev. 80 note; `README.md` revision line.

**Verification:** `bash dev_and_test/tests/quality_gate.sh` → GRÜN (php -l ok, 331 files; bash -n ok;
py_compile ok; code_audit clean – baseline-tolerated; PHPStan WARN – phpstan.phar missing, skipped).
Migration `app/sql/cinehausdb.sql` imported idempotently into the dev stack → `cinehausdb.sql OK
(Rev. 80)`; `Benutzer.Zahlungsinfo` column + `mitarbeiter_rabatt_prozent` /
`mitarbeiter_rabatt_bedingungen` seeds present. `smoke.sh http://localhost:8081` (dev-stack DB creds)
→ 59 OK, 0 errors. `e2e_rbac.sh` → PASS=32 FAIL=0. `e2e_admin_shell.sh` → 23 passed, 0 failed.
Route probes: `?seite=gruppenkino` 200, `?seite=member` anonymous 302 (login), `?seite=account`
anonymous 403 (unchanged).

---

## Rev. 81 — Navigation cleanup + POS configuration persistence fix (22.12.2026)

1. **Gruppenkino removed from the public main navigation** — `includes/header.php`: the
   `gruppenkino` entry is gone from `$nav` (feature on hold, returns later). The route itself
   stays untouched (`app/index.php` enum `Gruppenkino`, title map, `pages/gruppenkino.php`,
   `controllers/gruppenkino.php`, `views/gruppenkino.php`) and is still reachable via
   `?seite=gruppenkino`.
2. **POS configuration save fixed** — root cause: `app/cache/` did not exist in the repo, and
   the web user (`nfsnobody` on the host LAMP / `www-data` in Docker) has no write permission
   on the checkout-owned `app/` → `mkdir()` + `file_put_contents()` failed and the form showed
   `Fehler: POS-Konfiguration konnte nicht gespeichert werden`.
   - `app/cache/.gitkeep` ships the directory; `.gitignore` ignores `app/cache/*` (runtime
     JSON only: `pos_config.json`, `beleg_layout.json`, `rss_news.json`, `query/`).
   - `Dockerfile`: `/var/www/html/app/cache` added to the `mkdir -p` block (chowned to www-data).
   - Local working copy: `chmod 0777 app/cache` (same mode as `app/receipts/`, which the web
     user already writes to).
   - `controllers/admin_pos_config.php`: explicit `is_writable($dir)` check, `LOCK_EX` on
     write, `error_log('[admin_pos_config] POS configuration not writable: …')` and a message
     naming the folder (`app/cache`).
3. **Design fix — stale CSS cache (unstyled "Mein Konto" tabs)** — root cause: the `@import`
   chain in `assets/css/cinehaus.css` was pinned at `?v=72`, while `app/.htaccess` serves CSS
   with `max-age=604800` (7 days); the Rev. 80 `.ch-tabs` / `.ch-tab` rules in
   `components.css` therefore never reached the browser (tabs rendered as cramped red text).
   New `includes/assets.php` (`css_kette()`, `css_links()`) emits one `<link>` per stylesheet
   with its own `?v=filemtime`; `header.php` uses it in both document shells (POS + public);
   `cinehaus.css` now holds only its own rules (same cascade order: fonts → tokens → base →
   layout → components → chat → utilities → seating_chart → luxury → cinehaus.css).
   `assets/css/tokens.css`: `color-scheme: dark` / `light` so native controls (date-picker
   icon, selects, scrollbars) match the active theme.
4. **Gruppenkino in „Mein Konto" (erweitert)** — new account tab `gruppenkino`
   (`controllers/account.php`: tab list + POST delegation + data loader; `views/account.php`:
   tab link; new `views/account/gruppenkino.php`): one `<details>` card per group with
   screening, share/open/total amounts, participants (own row marked), reserved seats and
   the join code, plus collapsible „Gruppe erstellen" / „Gruppe beitreten". Extended actions
   in new `includes/account_gruppenkino.php`: `gruppe_verlassen` (participant frees their
   slot — not once paid) and `gruppe_stornieren` (creator cancels → status `storniert`,
   `GruppenSitz` rows deleted so the seat block is released). `account_gruppenkino_daten()`
   loads own groups (creator or participant) + participants + seat block in batched queries.
   Public route `?seite=gruppenkino` now redirects logged-in visitors to
   `?seite=account&tab=gruppenkino` (guest flow stays on the public page).
5. **Buchungen & Reservierungen — everything collapsible** — `views/account/buchungen.php`:
   every block is a `<details>` section and every booking its own `<details>` card; new
   „Gruppenbuchungen (Gruppenkino)" block (paid counter, „Gruppe verwalten" link).
6. **LDAP – automatisch (Container/Env) ODER manuell konfigurierbar** — new
   `includes/ldap_config.php`: `ldap_env_standard()` (LDAP_HOST/PORT/BASE_DN/BIND_DN/BIND_PASS/
   MAIL_DOMAIN — unchanged dev-container defaults), `ldap_manuell_werte()` +
   `ldap_konfig()` (manual `Konfiguration` values win when `ldap_manuell_aktiv` = 1, empty
   fields fall back to env), `ldap_ist_aktiv()` tri-state (`ldap_aktiv`: '' auto = integration
   flag, '1' on, '0' off) + `ldap_aktiv_quelle()`, `ldap_dn_gueltig()`. `LdapClient` now reads
   `ldap_konfig()` (constructor + mail domain) and gates on `ldap_ist_aktiv()`; the same
   resolver replaces the raw flag in `includes/auth_ldap.php`, `controllers/login.php`,
   `controllers/admin_nextcloud.php` (IAM sync), `cli/iam_sync.php`, `cli/ldap_probe.php`.
   Admin-Interface → Externe Services → LDAP: new partial `views/_admin_nextcloud_ldap.php`
   (effective-value table with source, "LDAP-Verbindung testen", manual form with status
   select, override checkbox, host/port/base-DN/bind-DN/bind-password/mail-domain; password
   encrypted via `secrets.php`, masked display) + actions `ldap_konfiguration_speichern`
   and `ldap_test` in `controllers/admin_nextcloud.php`. Service logs extracted to
   `views/_admin_nextcloud_logs.php` (view back at 350 lines).
7. **Kinoplan sort control + Externe Systeme links** — `includes/schedule_helpers.php`
   (new): `schedule_sortierung()` (GET `sort`/`dir`, whitelist datum/uhrzeit/saal/film/special,
   stable secondary order, never raw SQL input) and `schedule_mehrsaal_badges()` (multi-hall
   badges alphabetical). `controllers/admin_schedule.php`: order by from the helper, sort state
   part of the `schedule` cache key, controller back at 331 lines. `views/admin_schedule.php`:
   „Sortieren nach" + „Reihenfolge" selects in the **top filter bar**, sort state kept in
   week/edit links. `includes/external_links.php`: `externer_link_url()` now falls back to the
   `Konfiguration` table when an env variable is missing (`${NEXTCLOUD_URL}` → `nextcloud_url`),
   so the seeded Nextcloud link resolves from Admin → Externe Services; new
   `externer_link_variablen()` names the missing variable. `controllers/admin_saas_links.php`
   + `views/admin_saas_links.php`: cross-links „Externe Services konfigurieren" (mgmt) and
   „Externe Portale öffnen" (LDAP accounts) plus a precise missing-variable hint.
8. **Docs** — `docs/setup/troubleshooting.md` §2b (new); `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`
   writable-paths row; this entry; `current_state.md` Rev. 81 pointer.

**Verification:** `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev81_static.py' -v`
→ 26 tests OK; `python3 dev_and_test/tools_dev/code_audit.py` → clean (baseline-tolerated);
`python3 -m py_compile dev_and_test/tests/test_rev81_static.py` → OK. `app/cache` exists with mode
`0777`; `git check-ignore` confirms `app/cache/pos_config.json` ignored, `app/cache/.gitkeep`
tracked; all ten stylesheets of the chain exist. `php -l` / `quality_gate.sh` could not run in
this agent session (no PHP CLI in the sandbox) — run `bash dev_and_test/tests/quality_gate.sh`
on the host before commit.

## Rev. 84 — CineHouse Enterprise Expansion (2026-12-24)

- PLAN (qwen3.6-plus): analysis, D1–D8 decision gates — approved option A by the owner.
- ACT (deepseek-v4.1-flash): S0 plan persistence; S1 brand/tokens; S2 gastronomy
  (schema+halls+lib+public MVC+admin_restaurant+API `gastronomie`); S3 bar (`BarDrink`/
  `BarPreorder`, occupancy, pre-order, VIP bridge, admin_bar, API `bar`); S4 payroll
  (`Holiday`/`TipPool`, CostCenter/Zone, mandatory break, payroll_rules, exports); S5 modes
  (`AccountMode`/`RecordMode`, OpsZone, banner, sim guard, admin_floors, seed CLI); S6 Talk +
  RBAC management AI (`talk_client`, `admin_talk`, `WikiArtikel.Visibility`, `mgmt_ai`,
  `admin_ai_chat`, `chat_mgmt_*`); S7 docs/ADR/PROJECT_KNOWLEDGE sync + wave close.
- Gates: `unittest test_rev84_*.py` 87 OK · `test_rev83_*.py` 56 OK · `code_audit.py` clean ·
  `php_lint_fallback.py app` 413 files OK. Operator steps open: schema import, seed_mode_accounts,
  smoke/e2e_core_only/e2e_rbac on the Dev host (no PHP CLI/stack in the agent shell).
