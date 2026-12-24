# PLAN — POS, Booking, PDF & Accounting Overhaul (Rev. 69)

> **Status:** ACTIVE · **Mode:** ACT (after approval) · **Tier:** T3
> **Routing:** `roles/_routing_matrix.md` §1 — feature coding → `engineering/senior-software-engineer.md`;
> UI/UX → `design-ux/senior-ui-ux-designer.md`; verification → `quality-docs/qa-automation-engineer.md`.
> **Slice protocol:** `workflows/05-vertical-slice-protocol.md` — one slice at a time, all 8 gates green.
> **Constraints:** server-side pricing truth; guarded SQL only (`app/sql/cinehausdb.sql`); no new
> dependencies; files ≤ ~350 lines; no secrets; Dev/Test only.

## 1. Baseline findings (root causes)

| # | Symptom | Root cause (code) | Fix direction |
|---|---|---|---|
| 1 | POS cannot sell snacks | `views/admin_pos.php` renders the snack tab read-only; `pos_buchung_abschliessen()` (`includes/pos_booking.php`) writes seats only — no `Res_position`; cart state is seat-only | Snack cart in POS (JS state + POST `snacks[id]=menge`), server validation via `snack_bestellung_pruefen()` (`includes/snacks.php`), `Res_position` inserts, `Typ='combo'` (seats+snacks) / `Typ='snack'` (standalone, `Reservierung` with NULL `ID_Auffuehrung` — LEFT JOIN-safe in `admin_reservations`) |
| 2 | `Barzahlung` appears broken | JS `submitPayment('bar')` reads `#pos-gegeben` (inline cart field). Empty → `gegeben=0` → server (`pos_zahlung_bar`) rejects "reicht nicht aus" with no visible cash flow | Proper cash-payment modal: total due, tendered input, quick-cash buttons, live change preview (display only), validation hint; server stays source of truth (`pos_zahlung_bar`) |
| 3 | `Belege & Transaktionen` incomplete | Modal lists transactions without line items; query lacks `t.ID_Reservierung`; no snack lines | Enrich query + batch-load seats / snacks (`Res_position` JOIN `Snack`) / film info; render expandable line items per transaction |
| 4 | POS not light theme / low contrast | POS shell (`includes/header.php`) renders `<html lang>` without `data-theme`; `--ch-pos-*` tokens alias the dark `--ch-color-*`; light tokens exist at `:root[data-theme="light"]` (`tokens.css`) | Set `data-theme="light"` on POS shell; extend light block with `--ch-pos-*` aliases; review `pos.css` / `pos_workspace.css` |
| 5 | `Kassensystem_ Bon – CINEHAUS.pdf` missing/broken | POS receipt is HTML-only (`views/admin_pos_bon.php`, `window.print()`); `beleg_nach_buchung()` (`includes/receipt.php`) never runs for POS; no PDF file for POS transactions | New `pdf_kassenbon()` (branded Light theme, items, VAT, payment incl. tendered/change, Tx-ID + QR/barcode) stored under `app/receipts/`; link from bon view, Belege modal, accounting |
| 6 | Web booking parity gaps | `controllers/seats.php` requires `hat_rolle('kunde')` (no guest checkout); snacks only in `modus=combo`; no ticket categories on web | Enable guest checkout (no account, name+mail); snack add-ons in regular mode; ticket category/tariff selection server-validated; member discount stays server-side |
| 7 | Accounting sees POS sessions only | `controllers/admin_accounting.php` aggregates `KassenSession` only; web bookings live in `Rechnung` (`admin_receipts`) — no unified view; no membership revenue analytics | Unified "Alle Buchungen" section (web guest / web member / POS) + CINEHAUS-Mitgliederprogramm analytics (monatlich/jährlich recurring revenue, active members, member-attributed ticket/snack revenue) from `MitgliedAbo` + `Reservierung.ID_Benutzer` |


## 2. Key data model facts (verified in `app/sql/cinehausdb.sql`)

- `KassenTransaktion.Typ` enum already supports `'ticket','snack','combo','storno'` (line 2147).
- `KassenTransaktion.ID_Reservierung` is NULLable (line 2145).
- `KassenZahlung`: `Zahlungsart` enum('bar','karte'), `Gegeben`, `Rueckgeld`, `TerminalRef`, `Status`, `Zeit`.
- `Res_position`: `ID_Reservierung`, `ID_Snack`, `Anzahl`, `Einzelpreis`, `UNIQUE(ID_Reservierung, ID_Snack)`.
- `Reservierung.ID_Auffuehrung` NULLable; `admin_reservations` uses LEFT JOINs (NULL-safe).
- `Snack`: `ID, Kategorie, Name, Groesse, VolumenMl, GewichtG, Preis, Aktiv, Kombifaehig`.
- `MitgliedAbo`: `ID_Benutzer, Typ('monat','jahr'), Status, StartDatum, GueltigBis, Preis, TransaktionId`.
- `Rechnung`: `RechnungsNummer, ID_Reservierung, KundenNummer, Typ, BetragNetto/Ust/Brutto, Datum, Status, PdfPfad`.
- `umsatzsteuer_aufteilen()` (`includes/numbers.php:99`) — single configured VAT rate (`ust_satz_prozent`, default 19 %).
- Schema changes: only guarded/idempotent additions inside `app/sql/cinehausdb.sql`.

## 3. Vertical slices (execution order)

### Slice 1 — POS: snacks, cash payment simulation, Belege line items
- **New** `app/includes/pos_snacks.php`: `pos_snacks_bereinigen()`, `pos_snacks_positionen()`.
- **Edit** `app/includes/pos_booking.php`: `$snacks` param on `pos_buchung_abschliessen()`; new
  `pos_snack_verkauf_abschliessen()`; `Res_position` inserts; `Typ` combo/snack.
- **Edit** `app/controllers/admin_pos.php`: `bezahlen` handles snacks + snack-only; Belege query +
  line-item batch data.
- **Edit** `app/controllers/admin_pos_api.php`: `preis` endpoint accepts `snacks[id]=menge`
  (snack-only allowed); returns `snackSumme`, `snackLines`.
- **Edit** `app/views/admin_pos.php` (+ `_pos_bar_modal.php`, `_pos_receipts_modal.php` partials):
  snack add buttons, cart snack lines, cash modal, Belege details.
- **Edit** `app/assets/js/pos_workspace.js`: snack state, snack cart rendering, bar modal flow
  (quick cash, change preview), payform snack inputs.
- **Edit** `app/assets/css/pos_workspace.css`: snack/bar-modal/belege styles.
- **AC:** add snack to cart → cart total updates (server `api=preis`); Barzahlung opens modal →
  tendered ≥ total → change displayed → POST completes → receipt page; snack-only sale creates
  `KassenTransaktion(Typ='snack')` + `Res_position`; Belege modal shows tickets+snacks+payment+time.

### Slice 2 — POS light theme & legibility
- `includes/header.php`: `data-theme="light"` on POS shell `<html>`; tokens.css adds light
  `--ch-pos-*` aliases; review `pos.css`/`pos_workspace.css` contrast (AA), POS tables, Z-Report
  modal, Belege modal typography/spacing.
- **AC:** POS renders light; all figures/buttons legible; no dark-on-dark elements.

### Slice 3 — PDF receipt & booking PDF architecture
- `includes/receipt.php`: `pdf_kassenbon()` (CINEHAUS branding, cinema lines, items, VAT,
  payment incl. tendered/change, Tx-ID, QR/barcode matrix); POS checkout calls it; `Rechnung.PdfPfad`
  style linkage for POS (store path; view link).
- `views/admin_pos_bon.php` + controller: PDF preview/download.
- `admin_receipts` extended: POS receipts list + PDF link.
- Member portal + booking lookup: view/download own booking PDFs (auth-scoped).
- **AC:** POS transaction → PDF file in `app/receipts/` → downloadable from bon view & Belege modal;
  web guest/member bookings → PDF viewable in member portal/admin.

### Slice 4 — Website booking parity (guest vs member)
- `controllers/seats.php`: allow guest checkout (name+mail, no account); keep member flow;
  snack add-ons in regular mode (not only combo); ticket categories server-validated.
- `views/seats.php`: snack add-on section + category select; guest notice.
- **AC:** guest booking E2E (movie→time→seats→category→snacks→PDF→accounting entry);
  member booking shows discount + points; both persist `Reservierung`+`Res_position`.

### Slice 5 — Management: unified accounting + membership revenue
- `controllers/admin_accounting.php` + view: unified bookings table (web guest / web member / POS
  via `Rechnung`+`Reservierung`+`KassenTransaktion`), payment status, PDF links; new section
  "CINEHAUS-Mitgliederprogramm": active members, monthly (monatlich) and yearly (jährlich)
  recurring revenue, member-attributed ticket/snack revenue.
- **AC:** admin sees all three booking sources; membership metrics render with correct sums.

## 4. Verification protocol
- Lint: `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` (fallback) + `php -l` (docker).
- Tests: new static test `dev_and_test/tests/test_rev69_pos_snacks_static.py` + full
  `python3 -m unittest discover -s dev_and_test/tests`.
- Live stack (credentials: `dev_and_test/credentials/` + `test_credentials.md`):
  admin `admin@cinehaus.local` / `Admin#2026!` · member `mitglied@example.org` / `Kunde#2026x` ·
  cashier `kasse` / `Personal#26` (app at `http://localhost:8081`).
- E2E: POS ticket+snack Barzahlung → Belege → Tagesabschluss → PDF download; guest booking →
  PDF → accounting entry; member booking → perks → PDF → membership revenue metrics.
- Security: no secrets in source; server-side price recalculation enforced.
- Docs: this file + `OPEN_TOPICS_STATUS.md` updated per slice.

## 5. Risks / assumptions
- Snack-only POS sale uses `Reservierung` with NULL `ID_Auffuehrung` (LEFT JOIN-safe verified).
- VAT split uses the single configured rate (existing `umsatzsteuer_aufteilen`); no per-category
  tax engine introduced.
- `pos_sim` integration flag governs the simulator container; local fallbacks remain active.

