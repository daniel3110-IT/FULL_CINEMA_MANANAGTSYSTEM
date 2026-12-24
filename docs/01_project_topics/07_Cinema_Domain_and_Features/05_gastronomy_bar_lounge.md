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
