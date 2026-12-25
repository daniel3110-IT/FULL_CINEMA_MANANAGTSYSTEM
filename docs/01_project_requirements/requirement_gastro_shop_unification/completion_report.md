# Completion Report — Gastronomie & Shop Unification (Rev. 98)

## Summary of changes

### 1. Infrastructure (ports 8092 / 8093)

- Root cause: containers attached **only to the internal network `ch_core`** never
  received port publishings (Docker 28+ skips publishing on internal-only networks);
  Invoice Ninja additionally exited once on an `erp-db` first-boot race.
- Fixes (persisted in `dev_and_test/docker_containers/docker-compose.yml`):
  - `dolibarr` + `invoice-ninja` networks → `[ch_core, ch_edge]`
  - Dolibarr healthcheck → `fsockopen` HTTP probe (image ships `allow_url_fopen=0`,
    `get_headers()` always failed → false "unhealthy")
  - Invoice Ninja image `invoiceninja/invoiceninja:5` (Alpine) is php-fpm-only
    (FastCGI :9000, no HTTP server) → new overlay
    `dev_and_test/docker_containers/invoice-ninja/supervisord.conf` mounts at
    `/etc/supervisord.conf` and adds `php artisan serve --host=0.0.0.0 --port=8080`;
    host mapping changed to `127.0.0.1:8093:8080` + fsockopen healthcheck (:8080).
- Services & Launcher links already resolve to the correct URLs via `service_url()`
  (`CINEHAUS_URL_DOLIBARR` :8092, `CINEHAUS_URL_INVOICE_NINJA` :8093).

### 2. Corporate Design unification (gastronomie · bar · snacks · shop)

- New scoped stylesheet `app/assets/css/gastro-shop-layout.css` — pure token consumer
  (`--ch-*`, `--ch-lux-*`), loaded only on the four routes with `body.ch-body-gastro-shop`.
- Container `min(1200px, …)`, `auto-fill minmax(300px,1fr)` grid (18px gap), 16px/1.5
  typography, 42–44px controls, subtle surfaces + gold hover/active states.
- Accordion heads got icon tiles (`ch-acc__icon`); item cards show specs, stock state
  and add-to-cart (shop); shop cart panel; two-step lounge selector styles.
- Unrelated pages untouched (no CSS link / body class on `home` etc.).

### 3. Navigation, icons & management center

- `header.php`: top dropdown label → "Gastronomie & Shop", new entry **Shop**
  (`seite=shop`, icon `shop`), summary icon `drink` → `shop`.
- `index.php`: `Seite::Shop = 'shop'` (+ title). `app_mode.php`: `shop` in public allowlist.
- `management_nav.php`: standalone "Kassensystem" entry removed from Start group
  (POS reachable via Services & Launcher; route untouched).
- `tools/icon_generator.php`: +3 custom icons (`shop`, `shirt`, `chip`) → sprite
  regenerated (43 icons total).

### 4. Shared beverage catalog & contextual ordering

- `gastro_catalog_merge_beverages()` merges the bar beverage groups (minus bar snacks)
  into the restaurant catalog (marked `shared`, "Bar-Karte" badge, 2 extra pills).
- In-Seat Dining converted to two accordions: "In-Seat Speisen" (in-seat menu items)
  and "In-Seat Getränke (Bar-Karte)" (shared bar beverages).
- Bar page loads scope `bar` only — no food ordering controls (verified in HTML).

### 5. Shop & POS

- New route/page/controller/view/JS: `app/pages/shop.php`, `controllers/shop.php`,
  `views/shop.php`, `assets/js/shop_cart.js` (+ `gastro_catalog.php` partial upgrades:
  icon/specs/stock/add-to-cart).
- `includes/pos_shop.php`: shared shop sale service (server prices, 19 % VAT split,
  atomic stock deduction, `fanshop_orders`/`fanshop_order_items` logging).
- `views/_pos_shop.php`: DB-driven merch station with search + qty inputs + sale form;
  `controllers/admin_pos.php`: `shop_verkauf` action + audit.
- `controllers/gastronomie.php`: beverage merge + in-seat data; `views/bar.php`:
  two-step date-tab → time-chip lounge reservation; `gastronomie.js`: solo accordion +
  slot-tab initializers.

### 6. Dolibarr ERP/CRM & 30-product seeder

- Dev Dolibarr prepared: Api module enabled (`MAIN_MODULE_API=1`), admin API key,
  product/category modules (`MAIN_MODULE_PRODUCT`, `MAIN_MODULE_CATEGORIE`) +
  rights rows (produit 601–604, categorie 611–614) granted to admin.
- Env: `DOLIBARR_URL`/`DOLIBARR_API_KEY` in root `.env` (host: `http://localhost:8092`)
  and `dev_and_test/docker_containers/.env` (container: `http://dolibarr`);
  `integrations.json` `erp_dolibarr: true`.
- Seeder files: `app/cli/seed_shop_products{,_data,_dolibarr}.php` — fixed band
  7801–7830, 30 products / 5 categories (6 each), `dietary_json` = tags + specs.
- Run result: `fanshop_items upserted: 30` · Dolibarr: category tree (parent #1,
  5 buckets), `products created=30`, `links=30`.

### 7. Documentation

All files in `docs/01_project_requirements/requirement_gastro_shop_unification/`:
`analysis_and_plan.md`, `port_8092_8093_troubleshooting.md`,
`gastro_shop_layout_corporate_design.md`, `navigation_and_svg_icons.md`,
`beverage_catalog_ordering_rules.md`, `shop_pos_dolibarr_seeder.md`,
`completion_report.md` (this file).

## Verification evidence

| Check | Result |
|---|---|
| `curl :8081` / `:8092` / `:8093` | **200 / 200 / 200** |
| PHP lint on all touched files (`php -l`) | all clean |
| `fanshop_items` count (app DB) | **30** (drinkware 6 · apparel+accessories 6 · toys 6 · posters+collectibles 6 · giftcards 6) |
| Dolibarr `llx_product` / `llx_categorie` / `llx_categorie_product` | **30 / 6 / 30** |
| `?seite=shop` HTML | layout CSS ×1, body class ×1, **30** add-to-cart buttons, **30** stock indicators, **150** spec chips |
| Shop catalog source | Dolibarr REST cache `app/cache/dolibarr/catalog_shop.json` (enriched with local stock/specs) |
| `?seite=gastronomie` HTML | "Bar-Karte" ×7 (merged beverages), "In-Seat Speisen" ×1, solo accordions ×12 |
| `?seite=bar` HTML | two-step tabs + 15 slot chips, "Bar-Karte" 0, In-Seat 0 (no food ordering) |
| `?seite=snacks` HTML | layout CSS ×1, accordion icons ×10 |
| `?seite=home` HTML | layout CSS 0, body class 0 (untouched) |
| Nav label | "Gastronomie & Shop" visible in header |
| Icon sprite | `icon-shop`, `icon-shirt`, `icon-chip` present (43 icons) |
| Management nav | standalone `admin_pos` ("Kassensystem") entry removed; launcher entry intact |
| Shop order POST (E2E, CSRF flow) | 302 → `?seite=shop&bestellt=1`; `fanshop_orders` `SHOP-20261225-164223-249` status `open` total 29.80; item 7801 qty 2 × 14.90 |
| `admin_pos` route | on POS kiosk :8099 → 302 login (route/RBAC intact); on :8081 → 404 per public app-mode allowlist (expected split-stack) |
| File-size guardrail | `gastro_catalog.php` 350 · `gastro_shop_catalog.php` 221 · `pos_shop.php` 208 · `gastro-shop-layout.css` 341 |

## Known notes

- Dolibarr stock is not modified by the sync (stock lives in `fanshop_items` for the
  POS; POS sales deduct it atomically). Dolibarr product schema fields (ref, label,
  description, price net, tva_tx 19, status) are fully populated.
- Invoice Ninja is started with Laravel's dev HTTP server (`artisan serve` on :8080,
  host 8093) via the supervisord overlay — intended for the Dev/Test loopback only.
- Fresh Dolibarr auto-installs enable only the USER+API modules; the product/category
  modules + rights must be enabled once (SQL documented in shop_pos_dolibarr_seeder.md).
