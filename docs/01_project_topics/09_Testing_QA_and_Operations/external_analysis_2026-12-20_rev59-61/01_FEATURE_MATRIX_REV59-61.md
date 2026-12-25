# Feature Matrix — Rev. 59–61 (external analysis)

> Status legend: ✅ code in place (read-back verified) · ⬜ open · 🧪 runtime verification pending (shell)

## S1 — Rev. 59: UI, statistics, receipts, speed

| Feature | Status | Evidence (files) |
|---|---|---|
| Sidebar as `<aside>` + KI-Leiste placeholder (`#ki-leiste`) | ✅ | `app/includes/admin_panel_shell.php`; `app/assets/css/cinehaus.css` |
| Collapsible nav groups + panels (`<details>`, localStorage `ch-nav-open`) | ✅ | `admin_panel_shell.php`; `views/admin_ai.php` |
| `(alle – Management)` label removed (full permission list for mgmt) | ✅ | `app/controllers/management.php` |
| "Was ist jetzt zu tun?" first content section | ✅ | `app/views/management.php` |
| Unified statistics (merged KPI + statistics, filters `q/von/bis/status`, deeper metrics, collapsible charts) | ✅ | `controllers/admin_statistics.php`; `views/admin_statistics.php`; `views/management.php` |
| Receipts preview (`?vorschau=`), inline layout controls, page switcher, PDF iframe | ✅ | `controllers/admin_receipts.php`; `views/admin_receipts.php`; `app/cache/beleg_layout.json` |
| Employees: ch-form rebuild + collapsible directory | ✅ | `views/admin_employees.php` |
| AI page: collapsible panels + consolidated copy | ✅ | `views/admin_ai.php` |
| Speed: `.htaccess` Cache-Control, `defer`, stats `query_cache` tag `stats` + invalidation | ✅ | `app/.htaccess`; `includes/footer.php`; `controllers/seats.php`; `includes/pos_booking.php` |
| Receipt real page-count source | ⬜ optional | optional `Seiten` column (default 1) |

## S2 — Rev. 60A: standalone Kassensystem

| Feature | Status | Evidence |
|---|---|---|
| Rename "Kasse & Verkauf" → "Kassensystem" + standalone shell (no site header/footer) | ✅ | `index.php`; `management_nav.php`; `header.php`/`footer.php` (early return); `pos.css`; `--ch-pos-*` tokens |
| Muted POS palette | ✅ | `assets/css/tokens.css`; `assets/css/pos.css` |
| RBAC `pos.use` on Kasse role (PersonalRolle 3 = `box_office`); `pos.manage` | ✅ | `sql/cinehausdb.sql`; `includes/auth.php` |
| Film → Uhrzeit → Saal → Saalplan (real-time states frei/belegt/gesperrt) | ✅ | `controllers/admin_pos.php`; `views/admin_pos.php` |
| Seat locking via existing `Sitzsperre` (5-min TTL) | ✅ | `includes/seats_lock.php` reused; controller actions `sitze_sperren`/`abbrechen` |
| Atomic checkout: `Reservierung` + `Res_beinh_Platz` + `KassenTransaktion` + `KassenZahlung` | ✅ | `includes/pos_booking.php`; tables in `cinehausdb.sql` |
| Five register modules (Kassenstatus, Verkauf, Tagesabschluss, Belege & Transaktionen, Kassenbuch) | ✅ | `controllers/admin_pos.php`; `views/admin_pos.php`; `includes/pos_session.php` |
| Receipt print view `admin_pos_bon` | ✅ | `pages|controllers|views/admin_pos_bon.php` |
| Admin POS configuration `admin_pos_config` | ✅ | MVC trio; `app/cache/pos_config.json` |
| Bar change calculation + Karte simulation (file state) | ✅ | `includes/pos_payment.php`; `dev_and_test/simulations/pos_terminal_state.json` |

## S3 — Rev. 60B: external SaaS links + gating

| Feature | Status | Evidence |
|---|---|---|
| `ExternerLink` table + seeds + guarded permission seeds (`links.use` all roles) | ✅ | `app/sql/cinehausdb.sql` |
| Helpers: `${VAR}` resolution, group visibility, catalog | ✅ | `app/includes/external_links.php` |
| Admin CRUD `admin_external_links` (list/create/edit/delete/toggle, CSRF, audit, validation) | ✅ | MVC trio `admin_external_links` |
| Management page `admin_saas_links` (card grid, disabled card on missing env var) | ✅ | MVC trio `admin_saas_links` |
| Env docs (`NEXTCLOUD_URL`, `EXT_BOOKING_URL`) | ✅ | `.env.example` |
| Nav/title/route wiring | ✅ | `index.php`; `auth.php`; `admin_nav.php`; `management_nav.php` (group "Externe Systeme"); `admin_panel_shell.php` |

## S4 — Rev. 60C: credentials + control GUI

| Feature | Status | Evidence |
|---|---|---|
| `dev_and_test/credentials/` (8 files incl. `credentials.json`, `env_test.example`) | ✅ | folder |
| Root `test_credentials.md` pointer banner (canonical → folder) | ✅ | `test_credentials.md` |
| Control GUI 3-group layout (Core / Identity & Groupware / Tools & Simulation) | ✅ | `cinehaus_control_gui.py`; `stack_registry.json` (`group` fields); `stack_model.py` (`Service.group`) |
| POS simulation panel (Bar ok/reject · Karte ok/reject/timeout), atomic writes, CLI flags | ✅ | `cinehaus_control_gui.py` (`--set-pos-bar`, `--set-pos-karte`, self-check round-trip) |
| Docs sync (`dev_and_test/README.md`, `simulations/README.md`, `GUIDE_Test_Environment.md`, `LDAP_AUTH.md`, `GUIDE_Production.md`) | ✅ | see files |

## S5 — Rev. 61: POS payment simulator Docker container

| Feature | Status | Evidence |
|---|---|---|
| `services/pos_payment_simulator/` (`server.py`, `Dockerfile`, `requirements.txt`) | ✅ | stdlib Python 3.12, non-root `possim`, HEALTHCHECK |
| Compose service `pos-simulator` (profile `sim`, 127.0.0.1:9090, healthcheck) | ✅ | `dev_and_test/docker_containers/docker-compose.yml` |
| Env contract (`POS_SIM_*`, `CINEHAUS_INTEGRATION_POS_SIM`, flag `pos_sim`) | ✅ | `.env.example` (root + docker_containers); `integrations.example.json` |
| PHP gateway `PosPaymentClient` + `pos_zahlung_gateway()` (fallback local, core-first) | ✅ | `app/includes/pos_payment_client.php`; `pos_booking.php` |
| Admin test panel (health, 1-cent card test, preset switch, JSON result) | ✅ | `controllers/admin_pos_config.php`; `views/admin_pos_config.php` |
| GUI: registry entry `pos-simulator` (group `tools`), sidebar Sim ▶/■ | ✅ | `stack_registry.json`; `cinehaus_control_gui.py` |
| Unit tests (10 cases, stdlib) + one-command gate runner | ✅ | `dev_and_test/tests/test_pos_payment_simulator.py`; `verify_rev59_61.sh` |

## Runtime verification (all slices)

| Gate | Status |
|---|---|
| `code_audit.py` / `php_lint_fallback.py kino` / `quality_gate.sh` / schema re-import / GUI `--self-check` / container curl tests | 🧪 UNVERIFIED — shell outage (see `04_VERIFICATION_EVIDENCE_REV59-61.md`) |
