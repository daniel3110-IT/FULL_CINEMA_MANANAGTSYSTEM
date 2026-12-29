# Analysis & Implementation Plan — Gastronomie & Shop Unification (Rev. 98)

> Requirement: infrastructure fix (8092/8093), scoped Corporate Design unification for
> Gastronomy / Bar / Snacks / Shop, navigation + SVG icon updates, shared beverage
> catalog, new Shop page + POS integration, Dolibarr ERP/CRM audit + 30-product seeder.

## 1. Scope

| Area | Target routes / files |
|---|---|
| Infrastructure | `dev_and_test/docker_containers/docker-compose.yml` (Dolibarr :8092, Invoice Ninja :8093) |
| Module UI | `app/assets/css/gastro-shop-layout.css` (new, token-only) + `app/includes/header.php` (conditional load) |
| Routes | `app/index.php` (`Shop = 'shop'`), `app/includes/app_mode.php` (public allowlist) |
| Navigation | `app/includes/header.php` ("Gastronomie & Shop" + Shop), `app/includes/management_nav.php` (remove standalone "Kassensystem") |
| Icons | `app/tools/icon_generator.php` (`shop`, `shirt`, `chip`) → regenerated sprite |
| Catalog | `app/includes/gastro_catalog.php` + `app/includes/gastro_shop_catalog.php` (new split) |
| Shop | `app/pages/shop.php`, `app/controllers/shop.php`, `app/views/shop.php`, `app/assets/js/shop_cart.js` |
| POS | `app/includes/pos_shop.php` (new service), `app/views/_pos_shop.php`, `app/controllers/admin_pos.php` |
| Seeder | `app/cli/seed_shop_products.php` + `seed_shop_products_data.php` + `seed_shop_products_dolibarr.php` |

## 2. Decisions

1. **Token reuse only** — `gastro-shop-layout.css` consumes `--ch-*` / `--ch-lux-*` variables
   from `tokens.css`; no new palette, no edits to `tokens.css` / `components.css`.
   Scoping via `body.ch-body-gastro-shop` (set in `header.php` only for `gastronomie`,
   `bar`, `snacks`, `shop`) — unrelated pages stay untouched.
2. **Single source of truth for beverages** — `gastro_catalog_load('bar')` is the only
   beverage source. The restaurant controller merges the bar beverage groups via
   `gastro_catalog_merge_beverages()`; the bar page keeps loading scope `bar` only
   (no restaurant food controls there).
3. **Shop on the existing Rev. 85 schema** — `fanshop_items` (`item_id`, `sku`, `category`
   enum, bilingual names/descriptions, `price`, `stock`, `dietary_json`, `dolibarr_product_id`)
   + `fanshop_orders` / `fanshop_order_items`. No schema change needed (SKU band 7801–7830).
4. **Category bucket mapping** — the enum maps to the 5 shop buckets:
   `drinkware` → bucket 1; `apparel`+`accessories` → bucket 2; `toys` → bucket 3;
   `posters`+`collectibles` → bucket 4; `giftcards` → bucket 5.
5. **POS shop sales reuse a shared service** — `includes/pos_shop.php`
   (`pos_shop_bereinigen`, `pos_shop_positionen`, `pos_shop_verkauf_abschliessen`,
   `pos_shop_bestellung_anlegen`): server-side prices, 19 % VAT breakdown (gross → net),
   atomic stock deduction (`UPDATE … WHERE stock >= ?`), `fanshop_orders` receipt log,
   `audit()` entries.

## 3. File-size budget (≤ ~350 lines)

| File | Budget |
|---|---|
| `app/includes/gastro_catalog.php` | split: shop parts moved to `gastro_shop_catalog.php` (was 348, now ≤ 350) |
| `app/includes/gastro_shop_catalog.php` | ~185 lines |
| `app/includes/pos_shop.php` | ~210 lines |
| `app/assets/css/gastro-shop-layout.css` | ≤ 350 lines |
| `app/views/gastronomie.php` | accordions add ~120 lines; stays a view file (no hard cap for templates but kept lean) |
| `app/cli/seed_shop_products*.php` | data ~175, seeder ~70, dolibarr sync ~145 |

## 4. Edge cases

- Dolibarr unreachable → catalog falls back to `fanshop_items` (DB), shop still renders.
- `fanshop_items` empty → shop page shows the existing empty-state text.
- Stock = 0 → "Ausverkauft" badge, add-to-cart button omitted, POS rejects with message.
- Bar page: no restaurant-food action rendered (scope `bar` only, `combi` links only).
- `bar_lounge_slots()` empty → unchanged empty-state message; two-step JS no-ops gracefully.
- Without JS: accordions stay expanded (catalog) or toggles act natively (solo accordions
  are expanded by default because `hidden` is set by JS only), date panels all visible.
- Management Center: `admin_pos` route unaffected — only the sidebar entry is removed;
  launcher entry "POS Kiosk (Kassensystem)" remains.

## 5. Execution sequence (ACT)

1. Fix compose (erp networks + healthcheck) → bring stack up → verify 8081/8092/8093.
2. Router (`shop` route + app-mode), navigation, management nav cleanup, icons + regenerate.
3. Catalog layer (shop scope/pills/fallback/icons + beverage merge).
4. Shop page (page/controller/view/JS), catalog partial enhancements (icon/specs/stock/add).
5. Bar two-step lounge selector + JS; gastronomie in-seat accordion + shared drinks.
6. POS shop station + service + controller action.
7. Seeder (local 30 products + Dolibarr sync) and run it.
8. Docs + verification (HTTP, HTML markup, DB count, PHP lint).
