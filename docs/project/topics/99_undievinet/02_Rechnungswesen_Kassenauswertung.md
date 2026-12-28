# 02 – Accounting: register sessions & day-closes (Rev. 68 / Slice 2)

## 1. Goal
Extend the **Management interface → Bookings / Accounting**
(`index.php?seite=admin_accounting`) with complete
**POS session analytics** incl. Z-report drill-down and CSV export.

## 2. New UI building blocks (`app/views/admin_accounting.php`)

### 2.1 KPI cards (`ch-grid--kpi` / `ch-kpi`)
- **Cash takings** total (sum `bar_summe` over the filtered sessions)
- **EC / Card takings** total (`karte_summe`)
- **Tickets sold** (count `KassenTransaktion` with `Typ='ticket'`)
- **Sessions open / closed**
- **Register differences** (sum `Differenz` + number of sessions with a recorded actual)

### 2.2 Filter + export
- Filter form (GET `status=offen|geschlossen|''`) — KPI and table follow
  the filter.
- **Export CSV** (`admin_accounting&csv=1[&status=…]`) — UTF-8 BOM (Excel),
  separator `;`, columns: session, cashier, EroeffnetAm, GeschlossenAm,
  Startbestand, cash, card, cancellations, SollBestand, IstBestand, Differenz, status.

### 2.3 Table "Register sessions & day-closes"
Columns: `#`, cashier, opened, closed, opening float, cash, EC/card,
cancellations (sum + count), expected balance, actual balance, difference, status badge
(*Open* / *Closed*), actions:
- **Receipts** (`<details>` per row): all receipts/transactions of the session
  (time, booking number, type, payment method, amount, receipt link) — usable without JS.
- **Z-report**: link to `admin_accounting&zreport=<sessionId>`.

### 2.4 Z-report print page (`&zreport=<id>`)
Shows a printable single-session evaluation: cashier, times, opening float,
cash/card/cancellations (with counts), expected balance, actual balance, difference, note
as well as the receipt list. Button **Print Z-report** (`window.print()`, uses the
existing `@media print` stylesheet).

## 3. Data sources / helpers (`app/includes/pos_session.php`)
- `pos_sessions_alle(?string $status = null)` — all sessions with cashier name
  (newest first, limit 200).
- `pos_session_stornos(int $sessionId)` — cancellation sum + count (`Typ='storno'`).
- `pos_session_uebersicht(array $session)` — aggregated Z-report values:
  `bar_summe`, `karte_summe`, `bar_anzahl`, `karte_anzahl`, `storno_summe`,
  `storno_anzahl`, `startbestand`, `soll_bestand` (= opening float + cash),
  `ist_bestand`, `differenz` (actual − expected; stored or recomputed).
- `pos_session_belege(int $sessionId)` — individual receipts incl. `BuchungsNummer`.
- `pos_session_schliessen(...)` — extended with `?float $istBestand`, `?string $notiz`;
  persists `IstBestand`, `Differenz`, `Notiz` (defensive fallback for legacy DB
  without the new columns).

## 4. Controller extension (`app/controllers/admin_accounting.php`)
- POST `kasse_schliessen` optionally takes `ist_bestand` and `notiz` from the
  day-close form and passes them through to `pos_session_schliessen()`.
- GET parameters `status` (filter), `csv` (export), `zreport` (single view).
- KPI/table data are built from `pos_sessions_alle()` + `pos_session_uebersicht()`
  per session; ticket counts via `GROUP BY ID_KassenSession`.
- **CSV dispatch before the layout** in `app/index.php`
  (`seite=admin_accounting&csv=1`) — so the response stays pure `text/csv`
  and no HTML shell frame is prepended.

## 5. Day-close form (existing section)
The open sessions still show cash/card/expected balance; the form
was extended with **actual balance counted (€, optional)** and **difference note (optional)**.

## 6. Changed files
- `app/controllers/admin_accounting.php`
- `app/views/admin_accounting.php`
- `app/includes/pos_session.php`
- `app/index.php` (CSV pre-layout dispatch)
- `app/sql/13_pos_zreport_columns.sql` (new) + `app/sql/cinehausdb.sql`

## 7. Verification (smoke test)
- `GET seite=admin_accounting` → 200; markers: `Kassensitzungen` (2×),
  `ch-grid--kpi` (1×), `CSV exportieren`, `Kassendifferenzen`; no PHP errors.
- `GET seite=admin_accounting&csv=1` → `Content-Type: text/csv; charset=utf-8`,
  UTF-8 BOM, header row + session rows (e.g. `2;Admin;"…";;0,00;5,95;…;offen`).
- `GET seite=admin_accounting&zreport=1` → 200, `Z-Report` section visible,
  no PHP errors.
