# Gastronomy, Restaurant & Luxury Bar (Rev. 84)

> Public brand **CineHouse** · pages `?seite=gastronomie` (alias `restaurant`), `?seite=bar`
> (alias `lounge-bar`) · domain libs `app/includes/gastronomy.php`, `app/includes/bar.php`.

## Gastronomy & Restaurant
- Interactive menu: categories starters/mains/desserts/vegan/kids; dietary pills
  (vegetarian, vegan, gluten_free); DE/EN fields with fallback; allergen notes.
- Cinema-Dinner combos (`MenuPlan` kind dinner, 2/3 courses) + premiere/seasonal menus.
- Hall upgrade (D2): halls 10–15 added; 11–14 `lounge`, 15 `club` (Member Club); in-seat
  service resolved by hall TYPE (`lounge`/`club` ⇒ 8, 9, 11–15), surcharge
  `gastro_lounge_upgrade_price` (default 15.00 €).
- Showtime-synced table reservation: pre slot (start −90→−30 min) / post slot (end → end
  +90 min) recomputed server-side; CSRF + audit `tischreservierung_angelegt`.
- Management: `admin_restaurant` (`restaurant.manage`) — dishes, menu plans, reservation
  confirm/cancel, kitchen toggle `gastro_kitchen_open`.

## Bar & Lounge
- Standalone walk-in destination; live occupancy meter Quiet/Lively/Peak derived from
  bar/lounge reservations + open pre-orders (thresholds `bar_occupancy_lively/_peak`,
  manual override `bar_occupancy_override`).
- Signature cocktails (tasting notes, glass icon, film pairing, ABV), champagne/wine/spirits/
  zero-proof/bar snacks (`BarDrink`, seeds 1–12).
- Lounge booking: hourly slots 18:00–23:00 (`bar_lounge_slots`, area `lounge`).
- Queue-free pre-order: screening-linked, pickup pre-show/intermission, server-side totals
  (`BarPreorder`, audit `bar_vorbestellung_angelegt`).
- VIP bridge to the Member Club (Hall 15): staff never see membership CTAs (AGENT §9.4);
  active members see benefits without CTA; engine = existing CineClub (`requireCineClub()`).
- Management: `admin_bar` (`bar.manage`; `bar.preorders` role 5) — drinks, override,
  pickup queue. Note: the POS pickup queue lives read-only in `admin_bar` (admin_pos.php
  already exceeds the 350-line cap — flagged for a follow-up split fix).

## Rev. 88 — Unified catalog, Dolibarr source & accordion UI

- **Catalog source:** Dolibarr REST (cached JSON, 5-min TTL) → stale cache →
  legacy DB fallback (`app/includes/gastro_catalog.php` + `dolibarr_gastro.php`).
  3 parent trees (CineHouse_Restaurant / _Bar / _Snacks) with 15 subcategories;
  500 seeded POS-ready products (`scripts/seed_dolibarr_gastro.php`, idempotent).
  Full reference: [`06_dolibarr_gastro_integration.md`](06_dolibarr_gastro_integration.md).
- **Navigation:** new top-level header item "Gastronomie" with dropdown
  Restaurant / Bar & Lounge / Snacks & Getränke; active state in header + footer.
- **UI/UX (all 3 pages):** split hero header with live status badge, compact
  pill filter bar + sort dropdown + live search, collapsible category
  accordions (closed by default, count badge + chevron, 2-col item grid,
  gold right-aligned TTC price, `+ Kombi` link). Shared view partial
  `app/views/gastro_catalog.php`; behaviour in `app/assets/js/gastronomie.js`;
  styles in `app/assets/css/cinehouse.css` (Rev. 88 block).
- **Snacks:** "current week" empty-state blocker removed; the catalog renders
  from the unified Dolibarr/DB pipeline.
- **Demo data (DB fallback, no Dolibarr needed):** `php dev_and_test/tes_seed/seed_gastro_demo.php`
  seeds **174 realistic records** in ID band 7601–7666 — MenuItem 55 (restaurant
  dishes) · BarDrink 44 (drinks) · Snack 66 (popcorn/nachos, grill & eat,
  sweets, ice, menus) · MenuPlan 9 (dinner/premiere/seasonal). Idempotent
  (own band rebuilt per run, one transaction), chained by `seed_all.php`.
  Data pools: `seed_gastro_demo_data.php` (base 94) + `seed_gastro_demo_data2.php`
  (+80 extras). The snacks fallback reads `Snack.DietaryJson`, so demo items
  carry dietary badges and filter pills work without the ERP.
