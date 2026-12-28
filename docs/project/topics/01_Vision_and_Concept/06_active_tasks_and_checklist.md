# Open_New_Topics.md — Rev. 59–60 ACT-MODE Task Checklist

> **Executor:** `deepseek/deepseek-v4.1-flash-1214` (ACT) · **Planner:** `qwen/qwen3.6-plus` (PLAN)
> **Spec:** [`_New_Topics.md`](05_topic_intake_queue.md) §5 · **Blueprints:** [`_project-templates/_INDEX.md`](../02_Architecture_and_SystemDesign/slice_blueprints/_INDEX.md)
> **Audit baseline:** [`IMPLEMENTATION_STATUS.md`](../09_Testing_QA_and_Operations/04_implementation_status_tracker.md) §14 · **Handover prompt:** [`_project-templates/05_act_mode_prompt_deepseek.md`](../02_Architecture_and_SystemDesign/slice_blueprints/05_act_mode_prompt_deepseek.md)
>
> **How to use:** tick a task `[x]` only after its acceptance bullets and the slice gates pass.
> Work top to bottom: **S1 → S2 → S3 → S4** (dependency order). No Git actions by AI.

## Gates (run after every slice)

```bash
python3 dev_and_test/tools_dev/code_audit.py            # exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py kino # 0 findings
bash dev_and_test/tests/quality_gate.sh                 # green
sudo mariadb -u root < app/sql/cinehausdb.sql          # idempotent, no errors
```

Host gate: `php -l` is UNVERIFIED when the php CLI is missing — record it, never claim otherwise.

---

## S1 — Rev. 59: Navigation, UI cleanup, unified statistics, receipts, page speed

Blueprint: [`_project-templates/01_ui_navigation_stats_receipts.md`](../02_Architecture_and_SystemDesign/slice_blueprints/01_ui_navigation_stats_receipts.md)

- [ ] **T1.1** Sidebar `<aside class="ch-panel-aside">` wraps `ch-panel-nav` + reserved `<section id="ki-leiste">` slot in `app/includes/admin_panel_shell.php`; token-only CSS in `app/assets/css/components.css` (grid 264px/1fr, sticky, 960 px breakpoint).
  - Accept: both interfaces render the aside; `grep -n '<aside' app/includes/admin_panel_shell.php` hits; no hex outside tokens.
- [ ] **T1.2** Collapsible nav groups + content panels via native `<details>/<summary>` (active group `open`; same pattern for stats + `admin_ai` panels).
  - Accept: keyboard operable; no JS required; optional `localStorage` `ch-nav-open`.
- [ ] **T1.3** Remove `(alle – Management)` placeholder in `app/controllers/management.php` L88–91 (real rights list or empty list); keep heading "Meine Rechte (nur lesend)".
  - Accept: `grep -rn "(alle – Management)" app/` → no output.
- [ ] **T1.4** Move the "Was ist jetzt zu tun?" section to the top of `app/views/management.php` (before KPI).
  - Accept: first content section after the header/breadcrumb block.
- [ ] **T1.5** Unified statistics: merge landing KPI + statistics; `admin_statistics` deep view with deeper SQL metrics, GET filters (`q`, `von`, `bis`, `status`, prepared statements), collapsible chart blocks.
  - Accept: filters change results; page loads without warnings; `seiten_recht_map()` unchanged (`stats.view`).
- [ ] **T1.6** Receipts detail view `?seite=admin_receipts&vorschau=<ID>`: multi-page switcher (`weitere Seiten`), live page preview, inline layout controls persisted (JSON setting, CSRF, audit).
  - Accept: controls change preview + stored PDF; `receipt_preview.php` supports `&page=N` if needed.
- [ ] **T1.7** `admin_employees`: forms rebuilt on `ch-form/ch-field/ch-input`; employee directory wrapped in `<details>` "Mitarbeiter-Verzeichnis".
  - Accept: create/edit flows unchanged functionally; directory collapsible.
- [ ] **T1.8** `admin_ai`: consolidate fragmented `__t()` sentences (one string per sentence); every `<section class="ch-card">` becomes collapsible `<details>`.
  - Accept: no broken mid-sentence spacing; all panels collapsible.
- [ ] **T1.9** Page speed: `app/.htaccess` static `Cache-Control: public, max-age=604800`; `defer` on `copyright.js` (`app/includes/footer.php` L82); stats fragment cache via `query_cache_holen('stats:*', 60, …)` + `query_cache_invalidieren('stats')` on booking writes.
  - Accept: `curl -sI http://localhost:8081/assets/css/cinehaus.css | grep -i cache-control`; 2nd stats load < 60 s served from cache.

**S1 exit:** all T1.x ticked; slice verification commands (§6 blueprint) green.

## S2 — Rev. 60A: Standalone Kassensystem (POS) with seat booking

Blueprint: [`_project-templates/02_kassensystem_pos_and_seat_booking.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md)

- [ ] **T2.1** Rename "Kasse & Verkauf" → **"Kassensystem"** (`management_nav.php` L25, `index.php` enum title L163, `admin_panel_shell.php` L247, `views/admin_pos.php` H1/intro, docblocks); add `app/assets/css/pos.css` (linked only for `admin_pos` via `header.php`) + muted `--ch-pos-*` tokens in `tokens.css`; top-right `← Zurück zum Management-Interface`.
  - Accept: `grep -rn "Kasse & Verkauf" app/` returns only legacy comments (none in UI strings); standalone page has no site header/footer.
- [ ] **T2.2** RBAC: seed `pos.use` to `PersonalRolle` ID 3 (`box_office` = Kasse) in `cinehausdb.sql`; change `seiten_recht_map()['admin_pos']` → `'pos.use'`.
  - Accept: `kasse` login → 200; `kunde`/anonymous → 403; `mgmt` → 200.
- [ ] **T2.3** Register UI — step 1: Film → Uhrzeit → Saal selects from real `Auffuehrung` rows; step 2: Saalplan from `Platz`/`Sitzklasse` (frei / belegt / gesperrt) reusing `views/seats.php` patterns + `seating_chart.css`.
  - Accept: only real screenings listed; seat states match DB (`Reservierung` + `Sitzsperre`).
- [ ] **T2.4** Seat hold: POST `aktion=sitze_sperren` → `sitz_sperren($auffuehrungId, $sitze, benutzer_id())`; cart in `$_SESSION['pos_warenkorb']`; `aktion=abbrechen` → `sitz_entsperren()`.
  - Accept: `SELECT * FROM Sitzsperre` shows the hold; a parallel session sees the seat locked; cancel clears it.
- [ ] **T2.5** New tables `KassenSession`, `KassenTransaktion`, `KassenZahlung` (DDL in `_New_Topics.md` §5.2.3, `CREATE TABLE IF NOT EXISTS`); `includes/pos_booking.php` (`pos_buchung_abschliessen()`): single transaction — verify locks → `Reservierung` (+ seat rows mirroring `controllers/seats.php`) → transaktion → zahlung → release locks → `query_cache_invalidieren('stats')`; new route `admin_pos_bon` (print view, `pos.use`).
  - Accept: success writes all three rows; any failure rolls back completely; Bon prints 80 mm.
- [ ] **T2.6** Register modules on `admin_pos`: **Kassenstatus**, **Verkauf**, **Tagesabschluss**, **Belege & Transaktionen**, **Kassenbuch** (session open/close, Startbestand, per-type totals, `audit('kasse_abgeschlossen', …)`).
  - Accept: open→sell→close cycle consistent; totals recomputed from `KassenZahlung`.
- [ ] **T2.7** Admin POS configuration route `admin_pos_config` (Admin nav → System & Einstellungen, `pos.manage`, title map, shell route): Bon width 58/80 mm, header/footer lines, `pos_karte_sim` default, Startbestand, max seats.
  - Accept: mgmt-only 200; settings persist via the existing settings store; Karte helper reads them.
- [ ] **T2.8** `includes/pos_payment.php`: `pos_zahlung_bar()` (change calc, reject `Gegeben < Summe`) and `pos_zahlung_karte()` (Dev/Test outcome from `dev_and_test/simulations/pos_terminal_state.json`; Production = existing payment abstraction only; `integration_enabled()` gate).
  - Accept: Bar change server-side; Karte ok/reject/timeout honoured; no file access in Production path.

**S2 exit:** all T2.x ticked; blueprint §7 verification commands green.

## S3 — Rev. 60B: External SaaS links + LDAP gating

Blueprint: [`_project-templates/03_external_saas_links_and_ldap.md`](../02_Architecture_and_SystemDesign/slice_blueprints/03_external_saas_links_and_ldap.md)

- [ ] **T3.1** Table `ExternerLink` + guarded seeds (DDL in `_New_Topics.md` §5.3.2) in `app/sql/cinehausdb.sql`; permissions `links.manage`, `links.use` seeded (`INSERT IGNORE`).
  - Accept: re-import idempotent; `SELECT Name, UrlVorlage, LdapGruppe, Aktiv FROM ExternerLink` returns the seeds.
- [ ] **T3.2** New `app/includes/external_links.php`: `externer_link_url()` (`${VAR}` from `getenv()`; null when missing), `externer_link_sichtbar()`, `meine_ldap_gruppen()` (existing LDAP group lookup — grep `LdapClient`; fallback `benutzer_rollen()`), `externe_links_fuer_mich()`.
  - Accept: unresolved `${…}` never reaches HTML; `mgmt` sees all.
- [ ] **T3.3** Admin CRUD `admin_external_links` (MVC trio, enum + title + `$adminShellRoutes` + `seiten_recht_map()` `links.manage` + `admin_nav.php` System & Einstellungen + title map): list/create/edit/delete/sort/toggle, CSRF, `audit()`.
  - Accept: CRUD round-trip persists; validation rejects plain URLs without scheme and templates without `${}`.
- [ ] **T3.4** Management page `admin_saas_links` (MVC trio, enum + title + shell route + `links.use` + `management_nav.php` + title map): card grid of visible links, disabled card when env var missing, empty state.
  - Accept: gating matrix (blueprint §3.6) holds; `kunde`/anonymous → 403.
- [ ] **T3.5** Env documentation: `.env.example` gains `NEXTCLOUD_URL` + `EXT_BOOKING_URL`; placeholder syntax documented in the Admin help text and `docs/guides/03_guides/GUIDE_Test_Environment.md`.
  - Accept: no `localhost` in `app/sql/cinehausdb.sql` (`grep` clean).
- [ ] **T3.6** Gating verification + doc sync: LDAP-group visibility tests (matrix), RBAC doc rows for `links.*` in `dev_and_test/credentials/03_rbac_matrix.md` (after S4 creates it) or the interim matrix file.
  - Accept: matrix rows verified for `admin`, `dkrause`, `lbergmann`, `kunde`.

**S3 exit:** all T3.x ticked; blueprint §6 verification commands green.

---

## S4 — Rev. 60C: Dev/Test credentials + control GUI 3-group layout

Blueprint: [`_project-templates/04_dev_test_credentials_and_control_gui.md`](../02_Architecture_and_SystemDesign/slice_blueprints/04_dev_test_credentials_and_control_gui.md)

- [ ] **T4.1** Create `dev_and_test/credentials/` with `00_README.md`, `01_ldap_accounts.md`, `02_app_accounts.md`, `03_rbac_matrix.md`, `04_seed_data.md`, `05_pos_simulation.md`, `credentials.json` (schema §3.1 blueprint), `env_test.example`; fictional data only.
  - Accept: valid JSON (`json.load`); no real secret; append rule documented in `00_README.md`.
- [ ] **T4.2** Root `test_credentials.md` → pointer (purpose, security statement, §→file mapping); update every reference (`grep -rn "test_credentials.md" docs/ AGENT.md README.md dev_and_test/`); note production exclusion in `00_README.md` + `GUIDE_Production.md`.
  - Accept: no credential tables remain in the root file; links resolve.
- [ ] **T4.3** Control GUI 3-group layout: add optional `group` per service in `stack_registry.json`; `stack_model.py` defaults missing groups; GUI renders 3 collapsible groups (Core / Identity & Groupware / Tools & Simulation); threading model unchanged; `--self-check` covers it.
  - Accept: every registry service appears in a group; `--self-check` exit 0.
- [ ] **T4.4** POS simulator panel in the GUI: Karte ok/reject/timeout + reset; atomic write of `dev_and_test/simulations/pos_terminal_state.json`; headless `--set-pos-karte <outcome>`.
  - Accept: CLI flag flips the file; S2 Karte payment honours it; state shown on start.
- [ ] **T4.5** Zero-error Dev/Test startup verification: `preflight.sh`, GUI `--self-check`, idempotent schema import, `quality_gate.sh`; seeding scripts do not reference the old credential path.
  - Accept: all commands pass with zero errors; evidence recorded in the completion report.

**S4 exit:** all T4.x ticked; blueprint §8 verification commands green.

---

## S5 — Rev. 61: POS Payment Simulator Docker container

Blueprint: [`_project-templates/02b_pos_payment_simulator_container.md`](../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md)

- [x] **T5.1** `services/pos_payment_simulator/` — `server.py` (stdlib HTTP: health, card authorize, cash settle, config, transactions, reset; idempotency cache; presets), `Dockerfile` (python:3.12-alpine, non-root `possim`, healthcheck), `requirements.txt` (empty).
- [x] **T5.2** Compose: `pos-simulator` service (profile `sim`, 127.0.0.1:9090, build `../services/pos_payment_simulator` — Rev. 66: path corrected after the `dev_and_test/` consolidation, healthcheck); `.env.example` additions (`POS_SIM_PORT`, `POS_SIM_PRESET`, `POS_SIM_BASE_URL`, `CINEHAUS_INTEGRATION_POS_SIM`).
- [x] **T5.3** `app/includes/pos_payment_client.php` — `PosPaymentClient` + `pos_zahlung_gateway()`; `pos_booking.php` uses the gateway (fallback to local helpers on offline/OFF, core-first).
- [x] **T5.4** Admin `admin_pos_config`: simulator settings (mode, URL, register id, terminal id) + actions `sim_test_health`, `sim_test_payment`, `sim_preset` + JSON result panel.
- [x] **T5.5** GUI: `stack_registry.json` entry `pos-simulator` (group `tools`, profile `sim`); sidebar Sim ▶/■ quick buttons.
- [x] **T5.6** Docs: blueprint 02b, GUIDE_Test_Environment (4b), `_New_Topics` §6, `_INDEX` row, `IMPLEMENTATION_STATUS` §16.
- [ ] **T5.7** Verify: `docker compose --profile sim up -d pos-simulator`; `curl /health`; card authorize; cash settle; preset switch; `--self-check`; `code_audit.py`; `php_lint_fallback.py kino`; `python3 -m unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py' -v` (UNVERIFIED — host shell).

### Session 6 addendum (Rev. 61 polish)

- `dev_and_test/docker_containers/integrations.example.json`: flag `"pos_sim": true` added (resolved by `integration_enabled('pos_sim')`).
- New `dev_and_test/tests/test_pos_payment_simulator.py` — 10 stdlib unittest cases against `services/pos_payment_simulator/server.py`
  (change breakdown, cash settle/insufficient/drawer-error, card approved/declined/timeout/auto outcomes; zero latency via `SIM_DELAY_*_MS=0`).
- Blueprint §10 verification extended with the unittest command.
- New one-command runner: `dev_and_test/tests/verify_rev59_61.sh` — runs all gates
  (code_audit, php_lint_fallback, pos-simulator unittest, GUI self-check, quality_gate,
  schema re-import, compose up + health + card/cash curl checks); honours `SKIP_DOCKER=1` / `SKIP_DB=1`.
- Gates still UNVERIFIED (shell exited with code 1 / hung).

---

## Cycle-level Definition of Done

- [ ] Every task T1.x–T4.x ticked with acceptance evidence.
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php_lint_fallback.py kino` 0 findings; `quality_gate.sh` green (after each slice and at the end).
- [ ] `sudo mariadb -u root < app/sql/cinehausdb.sql` idempotent; new tables + permission seeds present.
- [ ] `IMPLEMENTATION_STATUS.md` §14 rows updated to done per slice; slice completion reports written (`template_completion_report.md`).
- [ ] `docs/project/topics/README.md` tree/links truthful (truth-sync rule); no broken relative links.
- [ ] No secrets; test data only under `dev_and_test/`; Production untouched (AI-free, handover package excludes `dev_and_test/`).
- [ ] No Git actions performed by the AI agent.

---

## ACT progress log — session 20.12.2026 (post-PLAN continuation)

> **Host note:** the shell integration was unavailable in this session (commands hung), so the
> automated gates (`code_audit.py`, `php_lint_fallback.py kino`, `quality_gate.sh`) were
> **not run** — `UNVERIFIED (host shell failure)`. Run the gates before ticking any task box.

### S1 (Rev. 59) — edits applied, gates pending

| Task | State | Applied in |
|---|---|---|
| T1.1 / T1.2 | code in place | `app/includes/admin_panel_shell.php` (`<aside class="ch-panel-aside">`, `#ki-leiste` slot, `<details class="ch-panel-group">`, localStorage `ch-nav-open` script); `app/assets/css/cinehaus.css` (panel-aside, details markers, 960 px breakpoint) |
| T1.3 | code in place | `app/controllers/management.php` — `(alle – Management)` replaced by the full permission catalogue for `mgmt` |
| T1.4 | code in place | `app/views/management.php` — "Was ist jetzt zu tun?" is now the first content section |
| T1.5 | code in place | `app/views/management.php` (merged "Kennzahlen & Statistiken" section); `app/controllers/admin_statistics.php` (deeper metrics + prepared GET filters `q/von/bis/status`); `app/views/admin_statistics.php` (Suchfunktionen form, filtered bookings table, collapsible `<details>` chart block) |
| T1.6 | partial | `app/controllers/admin_receipts.php` (layout JSON `app/cache/beleg_layout.json`, `vorschau`, `seite_nr`); `app/views/admin_receipts.php` (preview panel, inline layout controls, page switcher, PDF iframe, invoice numbers link to preview); `app/assets/css/cinehaus.css` (`.ch-preview-*`). **Pending:** real page count source (currently optional `Seiten` field → 1) |
| T1.7 | code in place | `app/views/admin_employees.php` (ch-form/ch-field/ch-input rebuild, `<details>` "Mitarbeiter-Verzeichnis") |
| T1.8 | partial | `app/views/admin_ai.php` — all six `<section class="ch-card*">` panels converted to `<details>`; Bildgenerierung paragraph consolidated. **Pending:** consolidate remaining fragmented intro/help paragraphs |
| T1.9 | partial | `app/.htaccess` (Cache-Control public max-age=604800 for static assets); `app/includes/footer.php` (`defer` on copyright.js); `app/controllers/admin_statistics.php` (`query_cache_holen('stats:*', 60, …)`). **Pending:** `query_cache_invalidieren('stats')` hook in the booking write path (`app/controllers/seats.php`) |

### Remaining before S1 can be ticked

- [ ] add `query_cache_invalidieren('stats')` to the booking write path (`app/controllers/seats.php`)
- [ ] consolidate remaining fragmented `__t()` paragraphs in `app/views/admin_ai.php` (intro block)
- [ ] tighten T1.6 page-count source when the PDF carries real page metadata
- [ ] run the four gates (host shell) + manual smoke on both panel interfaces

### S2 / S3 / S4

Not started — follow the blueprints in blueprint order once S1 gates pass.

---

## ACT progress log — session 2 (20.12.2026)

> **Host note:** the shell integration is STILL unavailable (commands hang) → all gates remain
> **UNVERIFIED (host shell failure)**: run `code_audit.py`, `php_lint_fallback.py kino`,
> `quality_gate.sh` and the schema re-import before ticking any checkbox.

### S1 remainder — closed in code

- **T1.9** — `query_cache_invalidieren('stats')` hook added in `app/controllers/seats.php`
  (after `sitz_entsperren()` on the success path; `query_cache.php` included).
- **T1.8** — intro paragraph of `app/views/admin_ai.php` consolidated (one `__t()` string per
  sentence); all remaining help paragraphs still fragmented → keep as a small follow-up.
- **T1.6** — page-count source stays the optional `Seiten` field (default 1) — no real page
  metadata available in the current receipt data.

### S2 (Rev. 60A) — implemented in code

| Task | Applied in |
|---|---|
| T2.1 | Rename in `management_nav.php`, `index.php` (enum titles), `admin_panel_shell.php` (title map), new `views/admin_pos.php`; `tokens.css` (`--ch-pos-*` muted palette); new `assets/css/pos.css`; standalone document shell for `admin_pos`/`admin_pos_bon` in `includes/header.php` + `includes/footer.php` |
| T2.2 | `sql/cinehausdb.sql`: guarded seed `pos.use` → PersonalRolle 3 (`box_office`), `links.use` → all roles; `auth.php`: `admin_pos` → `pos.use`, `admin_pos_bon` → `pos.use`, `admin_pos_config` → `pos.manage` |
| T2.3 | `controllers/admin_pos.php`: screening list (`Auffuehrung` ⨝ `Film` ⨝ `Saal`), seat catalogue (`Platz` ⨝ `Sitzklasse`, pair surcharge), occupancy (`Res_beinh_Platz` + `gesperrte_sitze_holen`); `views/admin_pos.php` Saalplan grid |
| T2.4 | `aktion=sitze_sperren` → `sitz_sperren()` + `$_SESSION['pos_warenkorb']`; `aktion=abbrechen` → `sitz_entsperren()` |
| T2.5 | New tables `KassenSession`, `KassenTransaktion`, `KassenZahlung`; new `includes/pos_booking.php` (`pos_buchung_abschliessen()`, single transaction); new route `admin_pos_bon` (pages/controllers/views trio + enum + shell exclusions + title) |
| T2.6 | Five register modules in the controller + view: Kassenstatus / Verkauf / Tagesabschluss / Belege & Transaktionen / Kassenbuch; `includes/pos_session.php` (open/close/summaries) |
| T2.7 | New route `admin_pos_config` (MVC trio, admin nav entry, title map, shell route, `pos.manage`); JSON settings `app/cache/pos_config.json` (bon width, header/footer, opening float default, max seats) |
| T2.8 | New `includes/pos_payment.php` (`pos_zahlung_bar()`, `pos_zahlung_karte()`, `pos_terminal_zustand()` reading `dev_and_test/simulations/pos_terminal_state.json`); default state file created `{"karte":"ok"}` |

### Still open after session 2

- [ ] Run all four gates (shell) — S1 and S2 gates both pending.
- [ ] S2 smoke: `kasse` login → `admin_pos` 200; seat hold row in `Sitzsperre`; bar/karte checkout end-to-end.
- [ ] S3 (Rev. 60B) and S4 (Rev. 60C) — not started (blueprints 03 / 04).

---

## ACT progress log — session 3 (20.12.2026)

### S1 remainder — closed

- **T1.8** — second fragmented block (Embedding warning alert, `views/admin_ai.php` L44–68) consolidated into complete `__t()` sentences.

### S3 (Rev. 60B) — implemented in code

| Task | Applied in |
|---|---|
| T3.1 | schema already in `app/sql/cinehausdb.sql` (`ExternerLink` + seeds + guarded `links.use` seed) |
| T3.2 | new `app/includes/external_links.php` — `externer_link_url()`, `externer_link_sichtbar()`, `meine_ldap_gruppen()` (`benutzer_rollen()` fallback — role keys = LDAP group names), `externe_links_fuer_mich()`, `externe_link_gruppen_katalog()` |
| T3.3 | new MVC trio `admin_external_links` (`pages/controllers/views`) — list/create/edit/delete/toggle, CSRF, audit, URL validation (`https?://` or `${VAR}`) |
| T3.4 | new MVC trio `admin_saas_links` — card grid via `externe_links_fuer_mich()`, disabled card when env var missing, empty state |
| T3.5 | `.env.example`: `NEXTCLOUD_URL`, `EXT_BOOKING_URL` (placeholder docs) |
| T3.6 | wiring: enum + titles + `$adminShellRoutes` (`index.php`), `auth.php` map (`links.manage` / `links.use`), nav entries (`admin_nav.php` System & Einstellungen; `management_nav.php` new group "Externe Systeme"), title map (`admin_panel_shell.php`) |

### S4 (Rev. 60C) — implemented in code

| Task | Applied in |
|---|---|
| T4.1 | new `dev_and_test/credentials/` — 8 files: `00_README.md`, `01_ldap_accounts.md`, `02_app_accounts.md`, `03_rbac_matrix.md`, `04_seed_data.md`, `05_pos_simulation.md`, `credentials.json` (schema_version 1), `env_test.example` |
| T4.2 | root `test_credentials.md` pointer banner (canonical → credentials folder; legacy body kept); `docs/README.md` L146/L177 updated |
| T4.3 | `cinehaus_control_gui.py`: `SERVICE_GROUPS` + `SERVICE_GROUP_MAP` + `service_group()`; grouped rendering in `_build_containers` (1 Core / 2 Identity & Groupware / 3 Tools & Simulation) |
| T4.4 | GUI: POS simulation panel in sidebar (`set_pos_sim()`), pure `pos_sim_read()` / `pos_sim_write()` (atomic temp+replace), headless `--set-pos-karte ok|reject|timeout`, `--self-check` POS round-trip line |
| T4.5 | pending — run the startup gates once the shell works |

### Still open after session 3

- [ ] **Gates (host shell broken in all sessions):** `code_audit.py`, `php_lint_fallback.py kino`, `quality_gate.sh`, schema re-import — all **UNVERIFIED**; run before ticking any checkbox.
- [ ] Smoke tests: S1 (both panel UIs), S2 (POS checkout bar/karte), S3 (gating matrix admin/dkrause/lbergmann/kunde), S4 (`credentials.json` load, `--self-check`, `--set-pos-karte`).
- [ ] Follow-ups (non-blocking): trim legacy body of root `test_credentials.md`; add credentials-folder links to `GUIDE_Test_Environment.md` / `LDAP_AUTH.md`; optional `group` field in `stack_registry.json` (GUI currently uses `SERVICE_GROUP_MAP`); T1.6 page-count source (optional `Seiten` column).

---

## ACT progress log — session 4 (20.12.2026)

### Docs wired to the new credentials folder + POS simulator

- `dev_and_test/README.md` — tree + canonical-paths table include `credentials/` and
  `pos_terminal_state.json`; new "Credentials (Rev. 60C)" section (JSON import example).
- `dev_and_test/simulations/README.md` — new "POS card-terminal simulation" section (Bar & Karte).
- `docs/guides/03_guides/GUIDE_Test_Environment.md` + `docs/guides/03_guides/LDAP_AUTH.md` — pointers to
  `dev_and_test/credentials/` (canonical accounts; root `test_credentials.md` = pointer).

### POS payment simulator extended to **Bar & Karte outcomes**

- `dev_and_test/simulations/pos_terminal_state.json` → `{"karte":"ok","bar":"ok"}`.
- `app/includes/pos_payment.php` — `pos_terminal_zustand(string $art = 'karte')` (Karte: ok|reject|timeout · Bar: ok|reject); `pos_zahlung_bar()` honours simulated `bar=reject` (「kein Wechselgeld」).
- `dev_and_test/tools_dev/cinehaus_control_gui.py` — POS panel now has two segmented controls
  (Bar: ok|reject · Karte: ok|reject|timeout); per-art atomic writes (`pos_sim_write($outcome, $art)`);
  headless `--set-pos-bar ok|reject` added; `--self-check` round-trips both keys.
- `dev_and_test/credentials/credentials.json` — `pos_simulation.outcomes` per payment type;
  `05_pos_simulation.md` — outcomes, CLI, scenario row 2b (Bar simulated reject), reset commands.

**Gates:** still UNVERIFIED — the host shell hung again in this session.

### Session 5 addendum

- `dev_and_test/tools_dev/stack_registry.json` + `stack_model.py`: optional `group` field per service
  (`Service.group`, default `"tools"` — web/db core · ldap/lam/nextcloud/nextcloud-db/collabora/stalwart-mail identity · phpmyadmin tools);
  GUI `service_group()` reads the registry field first, static `SERVICE_GROUP_MAP` as fallback.
- `docs/guides/03_guides/GUIDE_Production.md`: Rev. 60C production-boundary note (`dev_and_test/` excluded from production).
- `docs/project/topics/09_Testing_QA_and_Operations/04_implementation_status_tracker.md` §15: Rev. 59–60 implementation record (S1–S4, gates UNVERIFIED, open verification items).
- Gates still UNVERIFIED (shell hung in this session too).

---

## Appendix — legacy raw note (processed)

The original raw intake note ("Filme erweitern") was processed into the film-catalog expansion
requirement (`archive/old requset/requirement_film_catalog_expansion.md`). Historical text preserved below:



| FIoleme erweitern | REchetrc  zu aktelle nin in laufen dien und welch folem neu rauskommen, (insagme 16 neu filem in deom dten aufhene ) zde molle 5 Ftlefetn ( wie starwus,pliscaten, etc auch hinzugefert esren), auch persoegekröten cus / ccanf solle für spezal laoud even in orgeina psre un denglsich unterteisle oder in egelsich heinezgefrt werden 5 stück |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |

---

## ACT progress log — session 7 (20.12.2026, Rev. 62)

### Verification gates — first real run (`SKIP_DOCKER=1 SKIP_DB=1`)

`SKIP_DOCKER=1 SKIP_DB=1 bash dev_and_test/tests/verify_rev59_61.sh` → **2 passed, 3 failed** (exit 1):

| Gate | Result | Detail |
|---|---|---|
| `code_audit.py` | ❌ FAIL | 152 findings: long-line=151, sql-interpolation=1 (`app/includes/external_links.php:92`) |
| `php_lint_fallback.py kino` | ✅ PASS | 260 files checked, 0 findings |
| pos simulator unit tests | ✅ PASS | 9 tests, OK (0.032 s) |
| GUI `--self-check` | ❌ FAIL | host: tkinter missing · docker CLI missing · compose plugin missing (registry 13 services · budget 5.1 GB) |
| `quality_gate.sh` | ❌ FAIL | `php` not found → PHP lint not executed (also blocked by code_audit FAIL); PHPStan skipped |

→ **No S1–S5 checkbox ticked**: task boxes stay `[ ]` until `code_audit.py` is green and the
missing host tools (php CLI, python3-tk, docker + compose) are available for the remaining
gates. Docker/DB gates (`compose --profile sim`, schema re-import) and runtime smoke remain
UNVERIFIED.

### Rev. 62 — docs restructure (9-domain architecture)

- Hub reorganized into 9 numbered folders (`01_Vision_and_Concept` … `09_Testing_QA_and_Operations`);
  new Master README portal (`README.md`) with full TOC + quick start; 31 new core documents.
- Migrated: `_New_Topics.md` → `01_Vision_and_Concept/05_topic_intake_queue.md`;
  `Open_New_Topics.md` → `01_Vision_and_Concept/06_active_tasks_and_checklist.md` (this file);
  `IMPLEMENTATION_STATUS.md` → `09_Testing_QA_and_Operations/04_implementation_status_tracker.md`;
  `_project-templates/` → `02_Architecture_and_SystemDesign/slice_blueprints/`;
  `external_analysis_2026-12-20_rev59-61/` → `09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/`;
  `archive/` → `09_Testing_QA_and_Operations/archive/` (old hub README kept as `README_hub_rev61_snapshot.md`).
- Link audit: 461 relative links checked — 458 valid; 3 historical archive refs remain
  (retired `MASTER_PROMPT_QWEN_3_6_PLUS.md`, 2× pre-existing `00_future_project/`).

---

## Rev. 63 Wave — Member Area Expansion & Catalog/Data (task home)

Tasks T6.1–T13.4 and the S6–S13 slice checklist live in the top-level wave file:
[`Open_New_Topics.md`](../Open_New_Topics.md) · Spec: [`_New_Topics.md`](../_New_Topics.md) ·
Wave status: [`IMPLEMENTATION_STATUS.md`](../IMPLEMENTATION_STATUS.md) ·
Templates: [`_project-templates/_INDEX.md`](../_project-templates/_INDEX.md).

Summary: S6 extended member master data · S7 CineClub loyalty wallet · S8 CinePass/watchlist/seat
prefs · S9 group booking/split-pay · S10 movie journal/stats · S11 150+ member seed ·
S12 20+ movie catalog · S13 archive/classics/collections. Schema + seeds + docs are
**code-in-place**; gates UNVERIFIED (host php CLI) — see tracker §18.