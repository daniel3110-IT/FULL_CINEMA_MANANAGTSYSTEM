# POS Kiosk — Premium UI Redesign & Context-Scoped Station Views (Rev. 94)

> System 3 of the split stack: **POS Kiosk (Kassensystem)**, container
> `cinemagsys-pos-kiosk`, `CINEHAUS_APP_MODE=pos`, port **:8099**.
> Routes: `?seite=admin_pos`, `admin_pos_bon`, `admin_scan`.
> Standalone dark shell (`ch-pos-*`) — **no public website header/navigation/footer**.

## 1. Industry benchmark findings (web research)

Sources: Vista Cinema POS, Veezi POS, Lightspeed Restaurant POS, Toast POS, Square Kiosk.

| Pattern | Benchmark observation | Adopted here |
|---|---|---|
| Dark-mode touch UI | High-contrast dark surfaces, large touch targets (≥ 44px) | `#13161f` / `#191d28` surfaces, 44px min buttons |
| Station-scoped views | Selecting a station hides unrelated panels | Strict tab-context rendering (see §2) |
| Mixed basket | Cart persists across stations; per-line VAT | Unified right cart with dine-in vs. takeaway VAT |
| Visual seat map | Seat states by colour + legend | Frei / Ausgewählt / Reserviert / Verkauft |
| Floor/table plan | Interactive table tiles with status | Foyer Lounge · Terrasse · Cinema Dine-In |
| Course firing | Vorspeise / Hauptgang / Dessert buttons per ticket | Restaurant tab only |
| Split bill | By item · per seat/guest · equal split | Restaurant + cart panel |
| Kiosk lock mode | Customer-only flow, staff exit gated | PIN-protected staff exit |
| Visual restraint | No clashing button colors | CineHouse pink-orange gradient only |

## 2. Strict context-scoped tab rendering

Top station switcher (`data-pos-station`): **one active station at a time**. When a tab is
selected, ONLY the matching panel is rendered/visible; all unrelated widgets are removed
via `hidden` (server renders all partials; JS toggles `hidden` + `aria-current`).

| # | Station | Visible ONLY here | Hidden here |
|---|---|---|---|
| 1 | **Ticketschalter** | Movie + showtime selector (Heute, Morgen, date picker), interactive seat map, price tiers (Adult, Child, Student, Senior, VIP, 3D/Atmos), reservation check-in/pickup | Restaurant tables, bar pre-orders, kitchen courses, merch scanner, snack grid |
| 2 | **Snacks & Getränke** | Visual product tiles + category tabs (Popcorn, Nachos, Softdrinks, Combos, Süßwaren), touch size/flavor modifier popups | Movie list, seat map, floor plan, table controls |
| 3 | **Restaurant** | Floor/table plan (Foyer Lounge, Terrasse, Cinema Dine-In) with status (Frei, Belegt, Rechnung angefordert), menu categories, course firing (Vorspeise, Hauptgang, Dessert), dish modifiers/allergens, kitchen/bar routing, table transfer/merge, Split-Bill (item / per seat / equal) | Cinema seat map, movie schedule, kiosk mode controls |
| 4 | **Bar** | Fast drink/cocktail tiles, open bar tabs, Bar-Vorbestellungen (Abholung) queue | Seat map, movie list, full restaurant course controls |
| 5 | **Shop & Event-Kasse** | Barcode/SKU scanner input, merch product cards (size/edition variants), festival/event pass tiles | Seat map, restaurant tables, snack combos |
| 6 | **Self-Service Kiosk** | Simplified customer flow (Buy Tickets, Pick Up Reservation, Order Snacks/Food), zero staff buttons, zero drawer/register controls, PIN-protected staff exit | All staff panels |

## 3. Persistent unified cart & payment engine (right panel)

The right cart is **always visible** across station switches and holds mixed items from
any station. It shows:

- Line items with per-line VAT (dine-in 7 % vs. takeaway 19 % as configured, via existing
  pricing helpers — never recomputed client-side; server remains truth).
- Summe block: Netto · USt. · Gesamt (`.ch-pos-cart__summen`).
- Voucher redemption (Gutscheine) + loyalty points (Treuepunkte) sections.
- Payment methods: Bar (cash with change calculator), EC/Karte (NFC), Gutschein,
  Split Payment.
- Instant thermal receipt / QR ticket preview & print (`admin_pos_bon`).

## 4. Visual overhaul (Premium CineHouse POS)

- Replace clashing yellow/green/blue buttons with CineHouse tokens:
  `.ch-btn-primary` gradient, `.ch-btn-ghost` secondary, `.ch-badge-*` states.
- Surfaces `#13161f` and `#191d28`, crisp icons, clear typography.
- Signature gradient `linear-gradient(90deg, #e11d48, #f97316)` on primary pay buttons.
- `management link` in the POS header/actions routes to the Management Center
  Services & Launcher (`service_url('management_center') . '/?seite=admin_launcher'`),
  not to :8089.

## 5. Files

| File | Role |
|---|---|
| `app/views/admin_pos.php` | Shell, station switcher, cart, payment form |
| `app/views/_pos_filmselect.php` | Ticketschalter panel |
| `app/views/_pos_snacks.php` | Snacks & Getränke panel |
| `app/views/_pos_restaurant.php` *(new)* | Restaurant floor/table + course panel |
| `app/views/_pos_bar.php` *(new)* | Bar tiles + tabs panel |
| `app/views/_pos_shop.php` *(new)* | Shop & Event-Kasse panel |
| `app/views/_pos_kiosk_lock.php` *(new)* | Self-service lock mode |
| `app/assets/css/pos_workspace.css` | Unified dark-mode tokens |
| `app/assets/js/pos_workspace.js` | Station context scoping (`hidden` toggle) |

Markdown files stay under 350 lines; new panels are extracted into partials when they gain their own responsibility. Code files have no line limit (`docs/project/roadmap/01-conventions.md`).
