# 01 – POS cash-register redesign (Rev. 68 / Slice 1)

## 1. Goal
Replaces the stacked white-box form view of `index.php?seite=admin_pos`
with a fast, touch-optimised **3-column cinema POS system** in the
dark-mode design of the main interface (`tokens.css`, Rev. 11.3).

## 2. Architecture (3-column split screen)

| Column | Content |
|---|---|
| **Left** (`ch-pos-col--links`) | Date tabs (*Today* · *Tomorrow* · *All* + date picker), film cards with poster, FSK badge, runtime; per film direct screening buttons with start time, hall and colour-coded occupancy indicator (green < 60 %, yellow 60–84 %, red ≥ 85 %) |
| **Centre** (`ch-pos-col--mitte`) | Hall plan (screen bar, rows/columns, categories, status colours Free/Selected/Reserved/Sold) + tab switch **Snacks & Drinks** (concessions from `Snack`) |
| **Right** (`ch-pos-col--rechts`) | Sticky cart: seats (row-column) with tariff dropdown (*Adult*, *Child*, *Reduced*, *Voucher*), net/VAT/gross, large touch buttons **Cash**, **EC / Card**, **Clear cart** |

### Top session & Z-report header (`ch-pos-header`)
- Session ID (`#N`), opening float, **current register balance** (live: cash + card of the
  open session), button **Receipts & Transactions** (modal), button
  **`Save day-close & close register`** (Z-report modal), link back
  to the management interface.
- No open register → inline form to open with opening float.

## 3. Theme integration
- `app/assets/css/pos_workspace.css` (new, loaded only on `admin_pos` / `admin_pos_bon`
  — `includes/header.php` POS branch) uses exclusively existing
  `--ch-pos-*` / `--ch-color-*` tokens (`tokens.css`), no hardcoded values.
- `app/assets/js/pos_workspace.js` (new, `defer`, `admin_pos` only) — pure UI logic.

## 4. Server/client boundary (strict FE/BE)
- **All prices are computed server-side** (`api=preis`, `includes/pricing_rules.php`
  + `includes/pos_tariff.php`). The JS only displays and sends selection/tariffs.
- Tariff factors: Adult 1.00 · Child 0.70 · Reduced 0.79 · Voucher 0.00.
- `pos_buchung_abschliessen()` (`includes/pos_booking.php`) now accepts
  `$tarife` (seat key → tariff) and multiplies the dynamic seat price.

## 5. AJAX API (JSON, dispatched before the layout)
Dispatch in `app/index.php` before `header.php` when `seite=admin_pos&api=…`.
`app/controllers/admin_pos_api.php` (`app/pages/admin_pos_api.php`):

| Endpoint | Method | Response |
|---|---|---|
| `api=showtimes&datum=heute\|morgen\|alle\|YYYY-MM-DD` | GET | Films with screenings + occupancy/utilisation/indicator |
| `api=seatmap&screening=ID` | GET | Screening metadata + seat list (Free/Occupied/Locked) |
| `api=preis` (POST/GET: `screening`, `sitze[]`, `tarife[R-S]`) | POST | Lines, total, net, VAT, VAT rate |

Shared data source: `app/includes/pos_showtimes.php`
(`pos_showtimes_filme`, `pos_saalplan_laden`, `pos_snacks_laden`).

## 6. Interaction
- Click on a screening button → `api=seatmap` via `fetch`, hall plan renders without
  page reload; without JS the server fallback `?screening=ID` applies.
- Seat click toggles selection; tariff change re-fetches `api=preis` server-side.
- **Cash / EC / Card** fills `#pos-payform` (CSRF, `aktion=bezahlen`,
  `screening`, `sitze[]`, `tarife[]`, `zahlungsart`, `gegeben`) and posts
  classically; controller locks seats (`sitz_sperren`) and books atomically
  (`pos_buchung_abschliessen`) → redirect to `admin_pos_bon`.

## 7. Z-report workflow (`Save day-close & close register`)
1. Header button opens modal `#pos-zreport-modal` (opening float, cash takings,
   card takings, expected register balance).
2. Optional: counted **actual balance** + **difference note**.
3. POST `aktion=tagesabschluss` → `pos_session_schliessen(..., $istBestand, $notiz)`:
   status `geschlossen`, `GeschlossenAm = NOW()`, `IstBestand`, `Differenz`
   (actual − expected; expected = opening float + cash), `Notiz`. Audit `kasse_abgeschlossen`.

### Schema extension
- `app/sql/13_pos_zreport_columns.sql`: `KassenSession.IstBestand`, `KassenSession.Differenz`
  (guarded, MariaDB/MySQL-compatible) — `app/sql/cinehausdb.sql` extended accordingly.

## 8. Changed / new files
- `app/controllers/admin_pos.php` (bezahlen + tariffs, tagesabschluss, view data)
- `app/views/admin_pos.php` (complete rebuild 3-column workspace)
- `app/controllers/admin_pos_api.php` + `app/pages/admin_pos_api.php` (new)
- `app/includes/pos_tariff.php`, `app/includes/pos_showtimes.php` (new)
- `app/includes/pos_booking.php` (tariff parameter)
- `app/includes/pos_session.php` (Z-report fields, see doc 02)
- `app/assets/css/pos_workspace.css`, `app/assets/js/pos_workspace.js` (new)
- `app/includes/header.php` (POS asset inclusion)
- `app/index.php` (API dispatch)

## 9. Verification (smoke test)
- `GET /index.php?seite=admin_pos` → HTTP 200, `ch-pos-shell`, `ch-pos-layout`,
  `data-pos-root`, 0 `<select>` showtime dropdowns, no PHP notices.
- `api=showtimes&datum=alle` → JSON ok (films + screenings + indicator).
- `api=seatmap&screening=107` → JSON ok (30 seats, 5 rows × 6 columns).
- `api=preis` (1-1 adult + 1-2 child) → 8.50 + 5.95 = **14.45 €**, net 12.14,
  VAT 2.31 (19 %).
- `POST aktion=bezahlen` (seat 1-1, `tarife[1-1]=kind`, cash, 20 €) → 302 to
  `admin_pos_bon`, cash book Session #2 cash **5.95 €**.
- `POST aktion=tagesabschluss` (actual balance 5.95 €) → Session #2 `geschlossen`,
  message "Tagesabschluss gespeichert", no PHP errors.
- `?screening=107` server fallback renders 30 seat buttons.

### Migration note
`IstBestand`/`Differenz` are only stored after importing
`app/sql/13_pos_zreport_columns.sql` (as DB admin/root). Without the
columns the defensive fallback applies: the session is still closed
(status/GeschlossenAm), only the two Z-report figures stay empty. Import:
`sudo mariadb -u root < app/sql/13_pos_zreport_columns.sql` (or in the container).
