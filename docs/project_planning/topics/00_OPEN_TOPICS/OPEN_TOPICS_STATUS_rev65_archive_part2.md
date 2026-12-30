# OPEN_TOPICS_STATUS — Rev. 65 detail archive, part 2 (Rev. 84 split)

  `pos_snacks_positionen()` (wraps `snack_bestellung_pruefen()`, DB prices only).
- `app/includes/pos_booking.php` — `pos_buchung_abschliessen(..., array $snacks = [])` validates
  snacks server-side, writes `Res_position` rows, `KassenTransaktion.Typ = 'combo'` (seats+snacks);
  new `pos_snack_verkauf_abschliessen()` → standalone `Typ = 'snack'` sale with `Reservierung`
  (NULL `ID_Auffuehrung`, `Anzahl = 0`) + `Res_position` + `KassenZahlung`.
- `app/controllers/admin_pos.php` — `bezahlen` accepts `snacks[id]=menge` (POST or session cart);
  snack-only branch → `pos_snack_verkauf_abschliessen()`; Belege query gains `t.ID_Reservierung`,
  `z.Gegeben`, `z.Rueckgeld` + batch `$belegDetails` (film, seats, snacks).
- `app/controllers/admin_pos_api.php` — `?api=preis` accepts `snacks[id]=menge`; snack-only carts
  allowed (screening optional); returns `snackLines`, `ticketSumme`, `snackSumme`.
- `app/views/admin_pos.php` — snack add buttons (`data-snack-add`), `#pos-cart-snacks`,
  `#pos-payform-snacks`, `snacksMeta` in the initial state; new partials
  `app/views/_pos_bar_modal.php` (cash modal) and `app/views/_pos_belege_modal.php` (line items).
- `app/assets/js/pos_workspace.js` — snack cart state + add/inc/dec, `preis` POST includes snacks,
  bar modal (total due, tendered input, quick-cash buttons, live change preview, validation hint),
  payform snack hidden inputs, clear-cart also clears snacks.
- `app/assets/css/pos_workspace.css` — snack add button, cart qty controls, bar modal, Belege
  detail-row styles (token-only).
- **New test** `dev_and_test/tests/test_rev69_static.py` (15 tests).

**Verification log:**
- ✅ `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` → **295 files, 0 findings**.
- ✅ `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev69_static.py'` → **Ran 15 — OK**.
- ✅ Full suite: `Ran 234 tests` — 3 failures are **pre-existing** (rev63/rev65 wiring tests targeting
  Rev 68 refactored code: `gruppen_blockierte_sitze` moved from `controllers/admin_pos.php` to
  `includes/pos_showtimes.php`; `admin_loyalty_tiers`/`admin_collections` wiring; archive filter
  panel marker in `views/admin_films.php` — all outside Slice 1, present before these edits). 0 new.
- ⚠ `UNVERIFIED:` live HTTP E2E (POS snack sale + Barzahlung + Belege) — no php/mariadb/docker CLI
  on this workstation; run on the Dev host after approval.

### 10.2 Rev. 69 Slice 2 — POS light theme & legibility (`DONE`)

**Goal:** POS renders in the clean light theme (matches the cinema website), high-contrast
figures in cart, Belege & Transaktionen, and the Z-Report.

**Files touched:**
- `app/includes/header.php` — POS shell `<html data-theme="light">` (activates the existing
  `:root[data-theme="light"]` token block from `tokens.css` — `--ch-pos-*` aliases follow automatically).
- `app/assets/css/tokens.css` — light block gains AA-contrast tokens: `--ch-pos-pay-ink: #08130d`,
  `--ch-pos-pay-bar-bg: #34d399`, `--ch-pos-pay-karte-bg: #93c5fd`, darkened semantic text
  `--ch-color-success: #0b7a45`, `--ch-color-error: #b3261e`, `--ch-color-info: #1d4ed8`,
  `--ch-color-accent-gold: #7a5c00`; dark block gains the pay surface aliases.
- `app/assets/css/pos_workspace.css` — pay buttons use the dedicated surface/ink tokens;
  Z-Report + Belege modal tables get larger cell padding/font for legibility.

**Verification log:**
- ✅ `php_lint_fallback.py kino` → 295 files, 0 findings.
- ✅ `test_rev69_static.py` → **Ran 19 — OK** (4 new light-theme tests).
- ⚠ `UNVERIFIED:` visual contrast check in browser (Dev host).

### 10.3 Rev. 69 Slice 3 — PDF receipt & booking PDF architecture (`DONE`)

**Goal:** `Kassensystem_ Bon – CINEHAUS.pdf` as a clean, branded, print-ready light-theme PDF;
every booking/order (guest, member, POS) has viewable/downloadable PDFs in the UI.

**Files touched:**
- **New** `app/includes/pos_receipt_pdf.php` — `pos_bon_daten()` (film, seats, snacks, payment),
  `pos_bon_qr_matrix()` (deterministic 21×21 QR-style code + payload), `pos_bon_pdf_bauen()`
  (light header band, CINEHAUS brand line, cinema details, itemized tickets + snacks, VAT
  breakdown via `umsatzsteuer_aufteilen()`, payment incl. tendered/change, QR + footer),
  `pos_bon_pdf_datei()` → `app/receipts/Kassensystem_Bon-CINEHAUS_<id>.pdf`.
- `app/includes/pos_booking.php` — both checkout paths persist the PDF after commit (best-effort).
- **New** `app/pos_bon_pdf.php` — gated endpoint (`pos.use`), whitelisted `receipts/*.pdf` path,
  inline preview or `?dl=1` download.
- `app/controllers/admin_pos_bon.php` + `app/views/admin_pos_bon.php` — line items (film/seats/
  snacks), View-PDF + Download-PDF buttons.
- `app/views/_pos_belege_modal.php` — per-transaction PDF link.
- `app/controllers/admin_receipts.php` + `app/views/admin_receipts.php` — "Kassensystem-Belege"
  section with PDF open/download.
- `app/receipt_preview.php` — members may view/download their OWN invoice PDFs (auth-scoped);
  `?dl=1` download; staff preview permission unchanged.
- `app/controllers/member.php` + `app/views/member.php` + **new** `app/views/member/belege.php` —
  new member tab "Belege" listing own invoices with PDF view/download.
- `dev_and_test/tests/test_rev69_static.py` — +8 tests (total 27).

**Verification log:**
- ✅ `php_lint_fallback.py kino` → 298 files, 0 findings.
- ✅ `test_rev69_static.py` → **Ran 27 — OK**.
- ⚠ `UNVERIFIED:` actual PDF render/print check + E2E download (Dev host, needs PHP/DB).

### 10.4 Rev. 69 Slice 4 — Website booking parity: guest vs member (`DONE`)

**Goal:** guest checkout (ohne Anmeldung) and member checkout share the same full feature set:
seat map, per-seat ticket conditions (Konditionen), snacks add-ons, unified persistence + PDFs.

**Files touched:**
- `app/controllers/seats.php` — guest POST allowed (login redirect removed; members keep
  discount/points via `benutzer_id()`); new `$webTarife` whitelist (`pos_tarife()` minus the free
  `gutschein` tariff), POST `tarife[R-S]` sanitised + applied via `pos_tarif_preis($basisPreis,
  $tarifKey)`; snacks validated in **every** mode (`snack_bestellung_pruefen($mengen, $modusKombi)`);
  snack catalogue always loaded.
- `app/views/seats.php` — guest notice ("buchen als Gast – Name und E-Mail genügen"), new
  Konditionen section (`#sitze-konditionen`, `data-tarife`), snacks section unconditional,
  gutschein/loyalty remain combo-only, combo.js loaded always.
- `app/assets/js/seats.js` — renders per-seat tariff selects `tarife[R-S]` with `data-faktor`,
  sums `basis × faktor`.
- `app/assets/js/combo.js` — tariff-aware seat sum (and German decimal comma fix).
- `dev_and_test/tests/test_rev69_static.py` — +5 tests (total 32).

**Verification log:**
- ✅ `php_lint_fallback.py kino` → 298 files, 0 findings.
- ✅ `test_rev69_static.py` → **Ran 32 — OK**.
- ⚠ `UNVERIFIED:` browser E2E guest/member booking (Dev host).

### 10.5 Rev. 69 Slice 5 — Management: unified accounting + membership revenue (`DONE`)

**Goal:** `Management-Interface -> Buchungen / Rechnungswesen` shows ALL bookings (website guest,
website member, POS) with payment status + PDF links, and a CINEHAUS-Mitgliederprogramm revenue
section (monthly + annual recurring, active members, member-attributed ticket/snack revenue).

**Files touched:**
- **New** `app/includes/accounting_overview.php` — `accounting_alle_buchungen()` (web guest via
  `Reservierung.ID_Benutzer IS NULL`, web member, POS via `KassenTransaktion`; sorted; PDF links)
  and `accounting_mitglied_umsatz()` (active `MitgliedAbo` rows `aktiv`/`gekuendigt` with
  `GueltigBis >= CURDATE()`; `monat_summe`, `jahr_summe`, MRR, ARR, member ticket/snack revenue).
- `app/controllers/admin_accounting.php` — wires both aggregates into the view data.
- **New** `app/views/_accounting_mitglieder.php` — CINEHAUS-Mitgliederprogramm KPI cards
  (aktive Mitglieder · MRR · ARR · Monats-Abos monatlich · Jahres-Abos jährlich) + member revenue rows.
- **New** `app/views/_accounting_buchungen.php` — "Alle Buchungen (Web + Kasse)" table with
  Quelle badge (Web Gast / Web Mitglied / Kassensystem), booking, customer, type, payment, amount,
  status, PDF link.
- `app/views/admin_accounting.php` — includes both partials after the KPI summary.
- `dev_and_test/tests/test_rev63_member_expansion_static.py` — tab expectation extended to the
  Rev. 69 `belege` member tab (comment notes the Rev 69 addition).
- `dev_and_test/tests/test_rev69_static.py` — +4 tests (total 36).

**Verification log (Rev. 69 session, 2026-12-21):**
- ✅ `php_lint_fallback.py kino` → **301 files, 0 findings**.
- ✅ `test_rev69_static.py` → **Ran 36 — OK**.
- ✅ Full suite `unittest discover -s dev_and_test/tests` → **Ran 255 — 3 pre-existing failures
  only** (`test_group_seat_blocks_wired_into_seat_maps` — call moved to `includes/pos_showtimes.php`
  in Rev 68; `test_admin_routes_fully_wired` — rev63 route wiring; `test_archive_view_has_filter_panel`
  — marker lives in `admin_films_archive` since Rev 66). **0 new failures.**
- ✅ `code_audit.py` → 235 findings (long-line=233, sql-interpolation=2) — new-file long lines fixed;
  remaining findings are the pre-existing working-tree baseline.
- ⚠ `UNVERIFIED:` live Dev-stack E2E (POS snack+Barzahlung → Belege → Tagesabschluss → PDF;
  guest/member booking → PDF → accounting entry + membership metrics) — no php/mariadb/docker CLI
  on this workstation; run on the Dev host.

### 10.6 Rev. 69 hand-off snapshot

- 5 slices complete: POS snacks/cash/Belege (10.1) · POS light theme (10.2) · PDF receipts &
  booking PDFs (10.3) · web booking parity guest/member (10.4) · unified accounting + membership
  revenue (10.5).
- New files: `includes/{pos_snacks,pos_receipt_pdf,accounting_overview}.php`, `pos_bon_pdf.php`,
  `views/{_pos_bar_modal,_pos_belege_modal,_accounting_mitglieder,_accounting_buchungen}.php`,
  `views/member/belege.php`, `dev_and_test/tests/test_rev69_static.py`.
- Dev-host E2E checklist: `admin@cinehaus.local` / `Admin#2026!` or `kasse` / `Personal#26` for POS;
  member `mitglied@example.org` / `Kunde#2026x`; app `http://localhost:8081`.

### 10.7 Rev. 69 — Live Dev-stack E2E verification (2026-12-21, `PASSED`)

**Runner:** `dev_and_test/tests/e2e_rev69_live.py` (stdlib only, no php/docker CLI needed;
`python3 dev_and_test/tests/e2e_rev69_live.py [base_url]`, default `http://localhost:8081/`).
Not collected by unittest discovery (no `test_*` prefix).

**Result: 31 checks, 0 failed (exit 0).** Evidence highlights:
- Security: `pos_bon_pdf.php` anonymous → 403; `admin_pos` anonymous → 403;
  `receipt_preview.php?id=<own invoice>` anonymous → 403.
- POS: admin login → workspace → showtimes/seatmap → `api=preis` with snacks
  (`summe=24.60 · ticket=19.50 · snack=5.10`) → **Barzahlung** (tendered 34.60) →
  redirect `admin_pos_bon&zahlung=5` → receipt shows tendered/change → **PDF inline**
  (`application/pdf`, 17 262 bytes, `%PDF-`) + **download** (`attachment;
  filename="Kassensystem_Bon-CINEHAUS_5.pdf"`) → Belege modal shows tx + PDF link + snack
  line items ("Popcorn") → **Tagesabschluss** saved / register closed.
- Guest booking (no login): seat page shows guest notice → booking with tariff `kind` +
  snack completes (`?ok=1`, "Reservierung gespeichert").
- Member booking (`mitglied@example.org`): booking completes → member tab **Belege** renders →
  invoice PDF served to the member (2 088 bytes `%PDF-`) → anonymous gets 403.
- Accounting: "CINEHAUS-Mitgliederprogramm" section + **MRR/ARR** render; unified
  "Alle Buchungen" shows **Web (Gast)** with the guest e-mail and **Web (Mitglied)**.
- Receipts: "Kassensystem-Belege" section renders with the POS PDF link (`zahlung=5`).
- PDF content checks (`app/receipts/Kassensystem_Bon-CINEHAUS_5.pdf`): CINEHAUS brand,
  "Kassensystem - Kassenbon", Popcorn/Cola lines, "Zahlungsart: Barzahlung", Gegeben,
  Rueckgeld, Netto/USt./Brutto, Beleg-Code — all present.

**Environment fix found by the live run:** `app/receipts/` was owned by `nfsnobody` mode 755
and **not writable** by the container's www-data → `file_put_contents` warnings broke both PDF
pipelines (POS receipt + web invoice PDFs). Fixed by recreating the empty directory
`drwxrwxrwx daniel daniel` (bind mount `../../kino:/var/www/html`); old empty dir moved to
`/tmp/cinehaus_receipts_orig_backup`. Additionally hardened `pos_bon_pdf_datei()` (writability
check + `@file_put_contents` + `error_log`) so a non-writable `receipts/` degrades cleanly to a
404 instead of emitting PHP warning HTML.

**Generated artefacts (host):** `Kassensystem_Bon-CINEHAUS_5.pdf` (17 262 B),
`Rechnung_RE-2026-30242.pdf` / `-30243.pdf` (guest/member), `Bestaetigung_B-2026-30277.pdf` /
`-30278.pdf` — all in `app/receipts/`.

**Re-run gates after hardening:** lint 301 files 0 findings · `test_rev69_static.py` 36 OK.

---

## Rev. 70 wave — repository cleanup, POS receipts modal, clean-install split (21.12.2026)

| Task ID | Title | Status |
|---|---|---|
| **OT-006** | English standardization: rename German files (route `admin_films_archive`, `reset_password.php`, `_pos_receipts_modal.php`, `_accounting_bookings/_members.php`, `member/receipts.php`, `00_setup_db_and_users.sql`, `01_seed_accounts.sql`), rename 33 `Seite` enum cases, member tab `belege` → `receipts` (+ legacy aliases), update all references/tests | `DONE` (code + static reference sweep) |
| **OT-007** | POS receipts modal fix (Slice 1): 6-column table within a 620 px dialog wrapped date/amount/payment cells into vertical stacks — dialog widened to `min(960px, 100%)`, nowrap cells (`ch-pos-belege__zeit/__betrag/__zahlung/__change`), header nowrap, table `min-width: 760px` in the scroll wrapper | `DONE` (CSS + markup; UNVERIFIED live render — no browser/php in sandbox) |
| **OT-008** | Two-mode initialisation: new `dev_and_test/tes_seed/install_clean.php` (schema minus demo seeds + initial website admin from `KINO_ADMIN_LOGIN`/`KINO_ADMIN_PASSWORD`), `.env.example` admin/root-DB keys, Dev/Test seed bundle documented as Mode B (`docs/guides/setup/quick_start.md`, `seed_dev_test.md`, `operations/production_runbook.md`) | `DONE` (script + docs; runtime DB smoke UNVERIFIED — no php/mariadb in sandbox) |
| **OT-009** | Language/identity map: `docs/architecture/guidelines/LANGUAGE_IDENTITY_MAP.md` records renaming wave + deferred German identifiers (DB schema retained per AGENT.md §9 rule 1) | `DONE` |
| **OT-010** | Member tab completion: tab keys + partials `merkliste`→`watchlist`, `gruppe`→`group`, `profil`→`profile`; actions `merkliste_add/remove`→`watchlist_add/remove`, `profil_speichern`→`profile_save`; `$tabAliases` map keeps legacy deep links (incl. `sitz`, `belege`); rev63 test updated | `DONE` |
| **OT-011** | Dead-code removal (verified zero callers): `Films` (0-byte root file), `docker-compose.yml.bak` (root + docker_containers), `stack_registry.json.bak`; docs link/reference fixes (`docs/README.md` template link, `SYSTEM_INFRASTRUCTURE.md` SQL names, POS plan docs) | `DONE` |

**Files changed (Rev. 70):** see `docs/architecture/guidelines/LANGUAGE_IDENTITY_MAP.md` §1; POS CSS
`app/assets/css/pos_workspace.css`; new `dev_and_test/tes_seed/install_clean.php`;
`.env.example`; setup/operations docs; tests updated in place
(`test_rev65_static.py`, `test_rev69_static.py`, `test_sql_seeds.py`, `smoke.sh`,
`e2e_admin_shell.sh`, `e2e_rev69_live.py`).

**Verification results (Rev. 70):**

- `python3 -m unittest test_rev65_static test_rev69_static test_sql_seeds` → **54 tests OK**.
- Full `test_*_static.py` discover (183 tests) → 2 **pre-existing** failures remain:
  `test_rev63...test_group_seat_blocks_wired_into_seat_maps` and
  `test_rev63...test_admin_routes_fully_wired` — stale assertions (seat-map helper
  moved to `includes/pos_showtimes.php` in Rev. 68; `admin_collections` nav entry
  removed earlier). Baseline drift, not caused by the renames; left untouched.
- `python3 dev_and_test/tools_dev/code_audit.py` → 238 pre-existing findings
  (236 long-line, 2 sql-interpolation); none in Rev. 70-touched files.
- CSS brace balance `pos_workspace.css` 97/97; `py_compile` on edited Python files OK.
- **UNVERIFIED (sandbox limits):** `php -l` (no `php` binary), MariaDB clean-install
  smoke, POS modal browser render. 3-failure circuit breaker not triggered.

---

## Rev. 82 — Authentik SSO integration (2026-12-22)

> Plan: [`00_OPEN_TOPICS/SSO_AUTHENTIK_INTEGRATION_PLAN.md`](00_OPEN_TOPICS/SSO_AUTHENTIK_INTEGRATION_PLAN.md).

| Task ID | Title | Status |
|---|---|---|
| **OT-012** | Authentik SSO IdP integration: dev-stack containers + blueprints + CINEHAUS OIDC login/logout + admin panel controls (`admin_sso`, `sso.manage`) | `DONE` (code + static tests; live Docker E2E UNVERIFIED) |

**Slices (static gates green):**
- S1 Infrastructure: `docker-compose.yml` (+authentik-server/worker/db/redis, profile `sso`,
  volumes, `/blueprints:ro`), `.env.example` (AUTHENTIK_*/CINEHAUS_SSO_*/NEXTCLOUD_OIDC_*),
  blueprints `00_ldap_source.yaml` / `01_oidc_cinehaus.yaml` / `02_oidc_nextcloud.yaml`,
  `bin/authentik-provision.sh`, `bin/preflight.sh` port 9000, `integrations*.json`
  (`authentik:false` default), `stack_registry.json` (+4 services).
- S2 SSO client: `includes/sso_config.php` (tri-state `authentik_aktiv`, env + DB override),
  `includes/sso_client.php` (`AuthentikSsoClient`: discovery, PKCE, token exchange,
  userinfo, id_token sanity, role map, health probe; stdlib curl only).
- S3 Login/logout: `controllers/sso_callback.php` (+`pages/sso_callback.php`),
  `controllers/login.php` (auto-redirect + `?sso=1`), `controllers/logout.php` (global SLO),
  `views/login.php` SSO button, routes `SsoCallback` + `AdminSso`.
- S4 Admin panel: `controllers/admin_sso.php`, `views/admin_sso.php`, `pages/admin_sso.php`,
  `seiten_recht_map()['admin_sso']='sso.manage'` (mgmt-only), `admin_nav.php` entry,
  SQL Rev. 82 (`authentik_aktiv`/`sso_manuell_aktiv`/`sso_auto_redirect` config seeds).
- S5 Nextcloud: `bin/nc-provision.sh` user_oidc block.

**Verification:**
- ✅ `unittest … -p 'test_rev82_sso_static.py'` → **Ran 17 — OK**.
- ✅ `test_phase2_foundation_static.py` → **Ran 10 — OK** (stack_registry synced).
- ✅ `php_lint_fallback.py app` → **348 files, 0 findings**.
- ✅ `code_audit.py` → **clean (exit 0)**.
- ✅ `bash -n` clean on `authentik-provision.sh`, `nc-provision.sh`, `preflight.sh`.
- ⚠ Full suite 303 tests — remaining failures pre-existing baseline (poster webp/PIL,
  POS simulator env, Rev 63/65 drift); **0 new**.
- ⚠ `UNVERIFIED:` live Docker (`--profile sso up`), blueprint apply, real OIDC round-trip,
  browser-vs-container OIDC hostnames — no php/docker/DB CLI on this workstation.

---

## Rev. 71 — Cinema Control · Simulator mesh · Massive seed engine (2026-12-24)

> Plan/spec index: [`00_OPEN_TOPICS/00_EXECUTION_PLAN.md`](00_OPEN_TOPICS/00_EXECUTION_PLAN.md).

| Task ID | Title | Status |
|---|---|---|
| **OT-013** | Rev. 71 Waves 2–6: S3 compose (mqtt/dozzle/Dolibarr/Invoice Ninja — no Inkvoice), S4/S11 GUI tabs, S5/S6 Cinema Control Live Ops + Sim Deck, S7 seed_massive engine, S8/S9 simulator fleet (33 sims, simctl fleet groups), S10 Nextcloud/ERP provisioning — static gates green | `DONE` (code + 31 static tests; live DB/Docker gates UNVERIFIED) |

**Slices (static gates green):**
- S3: `docker-compose.sim.yml` (33 simulators 9000–9032) · `services/sim_base` (Dockerfile +
  `server.py` `/health` `/state` `/event` `/reset`) · main compose + mqtt/dozzle/dolibarr/
  invoice-ninja · `stack_registry.json` +37 services · 12 new `integrations.json` flags.
- S4/S11: `tools_dev/gui_tabs/{scenarios,seeds,logs,quicklaunch}.py` · GUI 11 group categories +
  4 sidebar window entries (`open_scenarios|seeds|logs_tab|quicklaunch`).
- S5/S6: `includes/cinema_control_lib.php` + `cinema_hw_bridge.php` ·
  `controllers/cinema_control_api.php` (JSON state/simmatrix + hw/emergency/chaos/load/
  override/handover POSTs, CSRF + audit) · `_tab_operations.php` + `_tab_simdeck.php` ·
  `cinema_control.js` (5 s polling) · CSS additions · SQL `KDM`, `SaalSensor`, `BetriebsUebergabe`.
- S7: `dev_and_test/tes_seed/seed_massive.php` (+ `seed_massive/{customers,staff,catalog,concessions_erp}.php`)
  — flags `--target` `--dry-run` `--reset` `--only`; bands 50000+/80000+/90000+; `mt_srand(71)`.
- S9: `simctl.sh fleet <up|down|status> <group|all>` (7 groups).
- S10: `nc-provision-extended.sh`, `nc-provision-bulk.sh`, `erp-provision.sh`,
  `nc_calendar_sync.php`, `nc_deck_sync.php`, `includes/erp_client.php`, `erp_sync.php`.

**Verification (2026-12-24):**
- ✅ `php_lint_fallback.py app` → 352 files, 0 findings.
- ✅ `code_audit.py` → 0 new findings (only pre-existing long-lines in `admin_pos.php`).
- ✅ unittest: `test_rev71_seed_static.py` 9 OK · `test_rev71_gui_static.py` 10 OK ·
  `test_rev71_rbac_static.py` 12 OK.
- ✅ `bash -n` on all new/changed shell scripts · `py_compile` on all new/changed Python.
- ✅ `yaml.safe_load` on both compose files (main + sim fleet).
- ⚠ `UNVERIFIED:` live Dev-host gates (no php/mariadb/docker CLI here) — schema re-import,
  `seed_massive.php --target=5000`, `docker compose --profile sim up -d`,
  `?seite=cinema_control` (mgmt 200 / staff 403), `?seite=cinema_control&api=state` JSON.
- Conflict note: interrupted `git revert e9d087d` markers resolved by keeping HEAD
  content (5 files — sql, member/profile, admin_pos, account, THIS doc).
