# Slice 02 — Standalone Kassensystem (POS), Seat Booking & Payment Simulation (Rev. 60A)

> **Workstream W2** · PLAN: `qwen/qwen3.6-plus` → ACT: `deepseek/deepseek-v4.1-flash-1214`
> Spec: [`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5.2 · Tasks: [`../../01_Vision_and_Concept/06_active_tasks_and_checklist.md`](../../01_Vision_and_Concept/06_active_tasks_and_checklist.md) **T2.1–T2.8**
> Active roles: Discovery & Domain Analyst (POS state machine), Database Architect (`Kassen*` tables,
> transaction locking), Backend Developer (server-side truth), Frontend Developer (standalone UI),
> Senior UI/UX Designer (muted palette), Security Auditor (RBAC `Kasse` role).

## 1. Scope & non-goals

**In scope**
- Rename "Kasse & Verkauf" → **"Kassensystem"** everywhere (nav, title, H1, docblocks).
- Standalone workspace at `?seite=admin_pos` — no public marketing header/footer/hero, muted
  palette derived from the main site tokens, `← Zurück zum Management-Interface` in the top-right.
- Register flow: Film → Uhrzeit → Saal → Saalplan (real-time seat map) → cart → payment
  (Bar with change calculation / Karte with terminal simulation) → receipt.
- Database-backed seat locking via the existing `Sitzsperre` (`includes/seats_lock.php`) — zero
  double-bookings.
- Five register modules: **Kassenstatus, Verkauf, Tagesabschluss, Belege & Transaktionen, Kassenbuch**.
- RBAC: the **Kasse** role (`box_office`, `PersonalRolle` ID 3) gets the new `pos.use` permission.
- Admin POS configuration page (receipt width, Karte simulation default, session defaults).
- Dev/Test payment simulator for **Bar** and **Karte** outcomes (ok / reject / timeout), wired into
  `dev_and_test/tools_dev/cinehaus_control_gui.py` (slice 04).

**Out of scope:** web shop booking changes (existing customer flow stays untouched); fiscal
certification (TSE) — explicitly out of scope, noted as a real-world limitation; production card
terminals (only the existing payment abstraction stays reachable).

## 2. Domain model

### 2.1 State machine (new entities)

```mermaid
stateDiagram-v2
    [*] --> Auswahl: Kassensystem öffnen
    Auswahl --> Sitzwahl: Film, Uhrzeit, Saal wählen
    Sitzwahl --> Gesperrt: Sitze auswählen → Sitzsperre (5 min TTL)
    Gesperrt --> Sitzwahl: Sperre abgelaufen / abgebrochen (sitz_entsperren)
    Gesperrt --> Zahlung: Weiter zur Kasse (+ optional Snacks)
    Zahlung --> Bezahlt: Bar (gegeben ≥ Summe) oder Karte (ok)
    Zahlung --> Gesperrt: Karte abgelehnt/Timeout → Retry oder Abbruch
    Zahlung --> Sitzwahl: Abbrechen (sitz_entsperren)
    Bezahlt --> [*]: Bon (admin_pos_bon) + Reservierung + KassenTransaktion/Zahlung
```

`KassenSession`: `offen` → `geschlossen` (Tagesabschluss) — only one `offen` session per cashier.

### 2.2 Invariants

1. A seat can never be booked while a non-expired `Sitzsperre` (any cashier/web user) exists for it.
2. A seat price is computed server-side from DB (`Film.Preis` / `LogenPreis`, seat category) —
   never from the browser.
3. Payment is atomic: `Reservierung` + `KassenTransaktion` + `KassenZahlung` commit or roll back together.
4. `Sitzsperre` rows for the sold seats are deleted **inside** the same flow after successful booking.
5. Bar: `Gegeben >= Summe`; `Rueckgeld = Gegeben - Summe`; all values DECIMAL(10,2) — never floats in SQL.
6. Karte outcomes in Dev/Test come from the terminal state file (slice 04); in Production the
   existing payment abstraction applies.
7. `pos.use` (role `box_office`/Kasse) or `mgmt` is required for the whole route — server-side.

### 2.3 Edge-case matrix

| Case | Rule / expected behavior |
|---|---|
| Seat already booked | Buttons disabled in Saalplan; POST rejects with error |
| Seat held by another cashier | `sitz_sperren` returns `already_locked`; seat shows `sitz-gesperrt`; user must re-select |
| Hold expired mid-checkout | Checkout re-verifies locks (owner + TTL); fails → back to Sitzwahl with message |
| Double checkout race | DB UNIQUE guard on booked seats → transaction rolls back, error shown |
| Cash tendered < sum | Server rejects with message, no state change |
| Card reject / timeout (sim) | No reservation rows; locks kept until TTL or explicit "Abbrechen" |
| Empty screening list | Explicit empty state (no PHP warnings) |
| Not logged in / `kunde` role | 403 via `route_guard()` / `requireRolle` |
| Session expired at payment step | Re-auth; cart is re-validated from DB after login |
| Session totals / Tagesabschluss | Only own/session transactions; totals strictly recomputed from `KassenZahlung` |

## 3. Current-state inventory (verified)

| Area | File | Verified state |
|---|---|---|
| POS route | `app/index.php` | Enum `AdminPos = 'admin_pos'`; title `'Admin-Interface: Kasse & Verkauf – CINEHAUS'` (L163); `$navigation = false` for `admin_pos` (L259–263); **not** in `$adminShellRoutes` (L272–288) → already standalone |
| POS controller | `app/controllers/admin_pos.php` | `requireRolle('mgmt')`; 6 read-only KPI cards; `$renderView = true` |
| POS view | `app/views/admin_pos.php` | Topbar links (L11–18), H1 `Kasse & Verkauf` (L21), KPI section, "Auswertung & Statistiken" block; docblock lists the 5 missing register modules |
| Nav label | `app/includes/management_nav.php` | L25 `'admin_pos' => ['Kasse & Verkauf', 'ticket']`; shell opens it in a new tab (L191–196) |
| Shell title | `app/includes/admin_panel_shell.php` | L247 `'admin_pos' => 'Kasse & Verkauf'` |
| Route guard | `app/includes/auth.php` | `seiten_recht_map()` L195 `'admin_pos' => 'dashboard.view'`; `route_guard()` deny-by-default |
| Seat locking | `app/includes/seats_lock.php` | `sitz_sperren()` (INSERT IGNORE + `sitzsperren_bereinigen(5)`), `sitz_entsperren()`, `gesperrte_sitze_holen()`; table `Sitzsperre` (ID_Auffuehrung, Reihe, Spalte, ID_Benutzer, Erstellt) |
| Web booking reference | `app/controllers/seats.php` | CSRF, seat key `Reihe-Spalte`, max 10 seats, server-side price, transaction, `receipt.php`, `pricing_rules.php`, `loyalty.php`, `qr_ticket.php` |
| Seating CSS | `app/assets/css/seating_chart.css` | `sitz-gesperrt` state exists (Rev. 53) |
| Tokens | `app/assets/css/tokens.css` | brand accent `#e50914`, ink-navy `#0b0e14` / `#141926` / `#1d2434` — source for the muted POS palette |
| Roles | `test_credentials.md` §7.3/7.6 | LDAP group + `PersonalRolle` ID 3 = `box_office` (Kasse); web login `kasse` / `Personal#26`; expectation table row exists |

## 4. Target design

### 4.1 Rename + standalone workspace + muted palette (T2.1)

Rename to **Kassensystem** in: `management_nav.php` L25, `index.php` enum title L163,
`admin_panel_shell.php` title map L247, `views/admin_pos.php` H1 + intro, docblocks in
`controllers/admin_pos.php` / `views/admin_pos.php`.

Standalone styling: keep `$navigation = false`; do **not** add `admin_pos` to `$adminShellRoutes`.
Add a dedicated stylesheet `app/assets/css/pos.css` linked only when `$aktiv === 'admin_pos'`
(extend the conditional in `app/includes/header.php`). Muted palette tokens (add to `tokens.css`):

```css
--ch-pos-bg: #12151b;          /* slightly darker than --ch-color-bg */
--ch-pos-surface: #181c26;
--ch-pos-surface-2: #1f2531;
--ch-pos-line: rgba(148, 163, 204, 0.12);
--ch-pos-text: #cfd6e4;
--ch-pos-muted: #8a93a6;
--ch-pos-accent: #8f2f33;      /* desaturated brand red — eye-friendly */
--ch-pos-accent-soft: #b04a4f;
```

Top-right control: `← Zurück zum Management-Interface` (already in the view topbar — restyle
`.ch-pos-topbar` to align right, keep the Admin-Interface link secondary).

### 4.2 RBAC — the Kasse role (T2.2)

- New permission `pos.use` in `RolleRecht` for role 3 (`box_office`): guarded
  `INSERT IGNORE INTO RolleRecht (ID_Rolle, Recht) VALUES (3, 'pos.use');` in `app/sql/cinehausdb.sql`.
- `seiten_recht_map()`: change `'admin_pos' => 'dashboard.view'` → `'admin_pos' => 'pos.use'`.
  `mgmt` still passes via the R-1 short-circuit (`hat_rolle('mgmt')` in `route_guard`).
- Optional `pos.manage` for the Admin POS configuration (mgmt-only via short-circuit).
- Verification: `kasse` login → `?seite=admin_pos` 200; `kunde` → 403; anonymous → 403.

### 4.3 Register flow (T2.3–T2.6)

Single route `?seite=admin_pos`, POST actions (`aktion=…`) + CSRF; state kept in the PHP session
(`$_SESSION['pos_warenkorb']` = {auffuehrung, sitze[], snacks[], sperre_at}) and re-validated
from the DB on every step:

1. **Auswahl** — selects for Film (`Auffuehrung` joined `Film`, `Datum >= CURDATE()`), Uhrzeit
   (same day), Saal (derived from the chosen `Auffuehrung`); server lists only real screenings.
2. **Saalplan** — seat grid from `Platz`/`Sitzklasse` (reuse the query pattern and markup
   classes from `views/seats.php` + `seating_chart.css`); three states: frei / belegt /
   gesperrt. Booking is blocked by the POS session (cashier is `mitarbeiter`/`mgmt` — no
   customer login needed for a walk-in sale).
3. **Cart** — seat lines + optional snacks (`Snack`), subtotal, dynamic pricing only if the web
   pricing rules are enabled (call `includes/pricing_rules.php` the same way `seats.php` does);
   totals always recomputed server-side.
4. **Zahlung** — Bar: numeric input `Gegeben`, live-but-server-verified `Rueckgeld`;
   Karte: calls `includes/pos_payment.php` → terminal simulation state (slice 04) or the
   existing payment abstraction in Production.
5. **Bon** — new read-only route `?seite=admin_pos_bon&zahlung=<ID_KassenZahlung>` (enum
   `AdminPosBon = 'admin_pos_bon'`, `$navigation = false`, right `pos.use`), 80 mm style
   (`.ch-pos-bon`) with a print button; the same page is used for reprints from "Belege & Transaktionen".

### 4.4 Seat locking — reuse `Sitzsperre` unchanged (T2.4)

- No schema change to `Sitzsperre`; call `sitz_sperren($auffuehrungId, $sitze, benutzer_id())`
  and `sitz_entsperren($auffuehrungId, $sitze)` from `app/includes/seats_lock.php`.
- `sitz_sperren` is `INSERT IGNORE`-idempotent and purges holds older than 5 minutes — a second
  cashier (or the web shop) cannot lock the same seat.
- On checkout: verify the holds belong to the current cashier and are not expired **inside the
  transaction** before inserting, then release them after commit.

### 4.5 Atomic checkout + new tables (T2.5)

Add a helper `app/includes/pos_booking.php` with one entry point:

```php
/** @return array{ok: bool, fehler?: string, reservierung_id?: int, buchungsnummer?: string,
 *               transaktion_id?: int, zahlung_id?: int, summe: float, rueckgeld: float} */
function pos_buchung_abschliessen(int $auffuehrungId, array $sitze, string $zahlungsart, float $gegeben, int $benutzerId): array
```

Inside one `BEGIN … COMMIT` (rollback on any failure):
1. Re-verify seat availability + lock ownership (`Sitzsperre`, owner + age < 5 min).
2. Insert `Reservierung` (+ seat rows) mirroring the insert logic of `controllers/seats.php`
   (ACT: grep the exact insert columns there and reuse them — do not invent column names).
3. Insert `KassenTransaktion` (session = current open `KassenSession`) and `KassenZahlung`
   (`Zahlungsart` = `bar|karte`, `Gegeben`, `Rueckgeld`, `TerminalRef`, `Status`).
4. `sitz_entsperren($auffuehrungId, $sitze)` after success.
5. `query_cache_invalidieren('stats')` (slice 01 cache).

Full DDL for `KassenSession`, `KassenTransaktion`, `KassenZahlung` lives in
[`../../01_Vision_and_Concept/05_topic_intake_queue.md`](../../01_Vision_and_Concept/05_topic_intake_queue.md) §5.2.3 — copy it verbatim into `app/sql/cinehausdb.sql`
(`CREATE TABLE IF NOT EXISTS`, InnoDB, utf8mb4) and register guarded `INSERT IGNORE` seeds
(permission `pos.use` → role 3).

### 4.6 Five register modules (T2.6)

| Module | Content (server-rendered panels on `admin_pos`) |
|---|---|
| **Kassenstatus** | Current open `KassenSession` (cashier, opened at, Startbestand) + buttons `Kasse öffnen` / `Kasse schließen`; totals today by payment type |
| **Verkauf** | The wizard from §4.3 (Film → Uhrzeit → Saal → Saalplan → Cart → Zahlung) |
| **Tagesabschluss** | Close the session → summary per payment type (Bar/Karte counts + sums), expected cash drawer = Startbestand + Bar sums; write `GeschlossenAm`, `Status='geschlossen'`; `audit('kasse_abgeschlossen', …)` |
| **Belege & Transaktionen** | Last 50 `KassenTransaktion` joined `KassenZahlung` + `Reservierung` (number, type, amount, payment type), link to `admin_pos_bon&zahlung=<id>` |
| **Kassenbuch** | Per-session ledger: opening float, list of payments, closing summary (read-only table) |

### 4.7 Admin POS configuration (T2.7)

New MVC route `admin_pos_config` (Admin-Interface → **System & Einstellungen** group, nav entry in
`admin_nav.php`, permission `pos.manage`, route-guard entry, title-map entry). Settings stored via the
existing settings store (`konfiguration()` reader — find the setter by grep):
receipt width (58/80 mm), Bon header line, Bon footer line, `pos_karte_sim` default outcome
(`ok` / `reject` / `timeout`), default Startbestand, max seats per sale (1–10).

### 4.8 Payment simulation — Dev/Test (T2.8)

- `app/includes/pos_payment.php`: `pos_zahlung_bar(float $summe, float $gegeben)` (validation +
  change) and `pos_zahlung_karte(float $summe, string $modus)` — in Dev/Test the outcome comes from
  `dev_and_test/simulations/pos_terminal_state.json` (`{"karte":"ok"}`; accepted values
  `ok|reject|timeout`). Production path uses the existing payment abstraction only — never the file.
  Gate with the existing `integration_enabled()` flag pattern (JSON → ENV → default OFF).
- The control GUI toggles this file (slice 04 blueprint §4.2).

## 5. File change map

| Task | Files |
|---|---|
| T2.1 rename/palette | `management_nav.php`, `admin_panel_shell.php`, `index.php` (title), `views/admin_pos.php`, `controllers/admin_pos.php`, `assets/css/tokens.css`, new `assets/css/pos.css`, `includes/header.php` (conditional link) |
| T2.2 RBAC | `sql/cinehausdb.sql` (seed `pos.use`), `includes/auth.php` (`seiten_recht_map`) |
| T2.3–T2.6 register | `controllers/admin_pos.php`, `views/admin_pos.php`, new `includes/pos_booking.php`, new `includes/pos_payment.php`, new `pages/admin_pos_bon.php` + `controllers/admin_pos_bon.php` + `views/admin_pos_bon.php`, `index.php` (enum + shell exclusions) |
| T2.7 config | new `pages/admin_pos_config.php` / `controllers/admin_pos_config.php` / `views/admin_pos_config.php`, `admin_nav.php`, `auth.php`, `admin_panel_shell.php` (title map) |
| T2.8 simulator | `includes/pos_payment.php`, `dev_and_test/simulations/pos_terminal_state.json` |

## 6. Acceptance criteria (slice exit)

- [ ] `?seite=admin_pos` is titled **Kassensystem**; no public header/footer/hero; muted POS palette active; top-right `← Zurück zum Management-Interface`.
- [ ] `kasse` (`box_office` role 3) → 200; `kunde`/anonymous → 403 (`pos.use` enforced by `route_guard`).
- [ ] Selecting a screening shows Film/Uhrzeit/Saal and a real-time Saalplan (frei / belegt / gesperrt).
- [ ] Holding a seat writes `Sitzsperre`; a second session sees it locked; booking clears the hold.
- [ ] Bar payment computes change server-side (reject when `Gegeben < Summe`); Karte honors the simulator outcome.
- [ ] Success creates `Reservierung` + `KassenTransaktion` + `KassenZahlung` in one transaction; failures roll back completely.
- [ ] `admin_pos_bon` prints the receipt (80 mm) and is re-openable from "Belege & Transaktionen".
- [ ] `admin_pos_config` saves settings (mgmt only) and `pos_zahlung_karte` reads them.
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exit 0; `php_lint_fallback.py kino` 0 findings; `bash dev_and_test/tests/quality_gate.sh` green.

## 7. Verification commands

```bash
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
php -l app/includes/pos_booking.php        # UNVERIFIED if php CLI missing
sudo mariadb -u root < app/sql/cinehausdb.sql
# RBAC smoke (dev stack)
curl -s -o /dev/null -w "%{http_code}\n" "http://localhost:8081/index.php?seite=admin_pos"   # 403 anon
# seat lock smoke (after UI hold):
sudo mariadb -u root cinodamenDB -e "SELECT * FROM Sitzsperre LIMIT 5;"
bash dev_and_test/tests/quality_gate.sh
```

## 8. Risks & notes

- **Money:** DECIMAL(10,2) columns only; PHP `number_format` for display; no float accumulation in SQL.
- **Existing web flow untouched:** POS must not alter `controllers/seats.php` behaviour; only reuse helpers.
- **Fiscal/TSE:** real-world cash-register certification is out of scope — record the limitation in the completion report.
- **Session cart race:** the `Sitzsperre` TTL (5 min) is the single source of truth; the session cart is only a convenience.
