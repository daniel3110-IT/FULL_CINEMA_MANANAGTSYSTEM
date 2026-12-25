# Shop (seite=shop), POS (Kassensystem) & Dolibarr Seeder (Rev. 98)

## 1. Customer Shop (`seite=shop`)

| File | Purpose |
|---|---|
| `app/index.php` | `Seite::Shop = 'shop'` + title `'Shop – CINEHAUS'` |
| `app/pages/shop.php` | thin delegator → controller + view |
| `app/controllers/shop.php` | loads catalog scope `shop`; handles POST `shop_bestellung` |
| `app/views/shop.php` | hero + unified catalog partial + cart panel + scripts |
| `app/assets/js/shop_cart.js` | localStorage cart (`ch_shop_cart_v1`), mirrors `shop_items[<id>]` hidden inputs |

Catalog: `gastro_catalog_load('shop')` — Dolibarr (`CineHouse_Shop` tree) first,
`fanshop_items` DB fallback (`gastro_catalog_fallback_shop()` in `gastro_shop_catalog.php`).
Rendered via the shared `views/gastro_catalog.php` partial: pills (Alle/Bestseller/
Limitiert/Neu/Geschenk), search, sort, collapsible accordions with icon + count badge,
card grid with specs list, stock indicator ("Auf Lager: N" / "Ausverkauft") and the
"In den Korb" button (hidden when stock = 0).

Order request: POST `shop_bestellung` → `pos_shop_bestellung_anlegen()` →
`fanshop_orders` (status `open`, member_id when logged in) + `fanshop_order_items`.
Prices/stock are recomputed server-side; no stock deduction for online requests.

## 2. POS / Cash Register integration (`admin_pos`)

| File | Change |
|---|---|
| `app/includes/pos_shop.php` (new) | shared shop-sale service |
| `app/views/_pos_shop.php` | station "Shop & Event-Kasse" now DB-driven: `pos_shop_items()` cards, live search (name/SKU/barcode), qty inputs, submit form |
| `app/controllers/admin_pos.php` | new POST action `shop_verkauf` → `pos_shop_verkauf_abschliessen()` + `audit('shop_verkauf', …)` |

Service functions:

- `pos_shop_bereinigen($roh)` — clamp cart map item_id → qty (1..10)
- `pos_shop_items()` — active `fanshop_items` for the station
- `pos_shop_positionen($mengen)` — DB prices, stock check, gross/net/VAT (19 % incl.)
- `pos_shop_order_anlegen($positionen, $status, $memberId)` — transaction:
  `fanshop_orders` insert (order number `SHOP-Ymd-His-XXX`, status `paid`/`open`),
  `fanshop_order_items` insert, atomic stock deduction for `paid`
  (`UPDATE fanshop_items SET stock = stock - ? WHERE item_id = ? AND stock >= ?`)
- `pos_shop_verkauf_abschliessen()` — POS counter sale (status `paid`, stock deducted)
- `pos_shop_bestellung_anlegen()` — shop order request (status `open`)

POS access path unchanged: Management Center → **Services & Launcher** → launcher
entry `pos_kiosk` ("POS Kiosk (Kassensystem)", `CINEHAUS_URL_POS_KIOSK` :8099).
The redundant standalone sidebar entry was removed (see navigation doc).

## 3. Database schema (existing Rev. 85 tables, no schema change)

```
fanshop_items(item_id PK, sku UNIQUE, category ENUM('apparel','collectibles','posters',
  'drinkware','toys','giftcards','accessories'), name_de, name_en, description_de,
  description_en, price DECIMAL(8,2), stock INT, image_url, dietary_json JSON,
  is_active TINYINT, dolibarr_product_id VARCHAR(40))
fanshop_orders(order_id PK, order_number UNIQUE, member_id FK→members NULL, status
  ENUM('open','paid','cancelled','fulfilled'), total DECIMAL(10,2), record_mode, created_at)
fanshop_order_items(id PK, order_id FK CASCADE, item_id FK RESTRICT, qty, unit_price)
```

`dietary_json` stores `{"tags":[…],"specs":{…}}` — tags power the filter pills
(`bestseller`, `limitiert`, `neu`, `geschenk`), specs render as the technical
product-data chips (Material, Maße, Gewicht, Volumen, Auflage, …).

### Category bucket mapping (enum → 5 shop categories)

| Shop category (catalog bucket) | fanshop_items.category |
|---|---|
| Drinkware & Popcorn Buckets | `drinkware` |
| Apparel & Accessories | `apparel`, `accessories` |
| Home Cinema & Tech Gadgets | `toys` |
| Posters, Prints & Collectibles | `posters`, `collectibles` |
| Gift Cards & Fan Bundles | `giftcards` |

## 4. Dolibarr ERP/CRM mapping & audit

- Client: `app/includes/dolibarr_gastro.php` (`DOLIBARR_URL` + `DOLIBARR_API_KEY` env,
  integration flag `erp_dolibarr` in `dev_and_test/docker_containers/integrations.json`,
  5-min JSON cache under `app/cache/dolibarr/`).
- Catalog read: `gastro_catalog_fetch()` reads `/categories?type=0` label→id map and
  `/products?category=<id>&limit=500&page=N` (products `type=0`), normalizing to the
  view item shape (price_ttc preferred; `Tags:`/`Allergene:` description convention
  parsed by `dolibarr_parse_product_text()`).
- Product schema mapping used by the seeder:

| local (fanshop_items) | Dolibarr (llx_product) |
|---|---|
| `sku` | `ref` |
| `name_de` | `label` |
| `description_de` + `\nTags: <tags>` | `description` |
| `price` (gross 19 %) | `price` = gross / 1.19 (net) + `tva_tx` = 19 |
| — | `type` = 0 (product), `status` = 1 (on sale) |
| `stock` | local POS stock (Dolibarr stock not modified by the seeder) |
| category bucket | `llx_categorie` tree `CineHouse_Shop` + 5 labels + link table |

Dev Dolibarr preparation (once, dev instance only):

```sql
-- API module + key (admin user rowid 1)
--   MAIN_MODULE_API=1 in llx_const; UPDATE llx_user SET api_key='…' WHERE login='admin';
-- Product/category modules + rights (fresh auto-install enables only user+api):
--   MAIN_MODULE_PRODUIT=1, MAIN_MODULE_CATEGORIE=1 in llx_const
--   llx_rights_def rows 601–604 (produit lire/creer/modifier/supprimer) and
--   611–614 (categorie …) + llx_user_rights grants for fk_user=1
```
Env (root `.env` + `dev_and_test/docker_containers/.env`):
`DOLIBARR_URL=http://localhost:8092`, `DOLIBARR_API_KEY=cinehausdevshopkey2026`.

## 5. The 30-product seeder

| File | Content |
|---|---|
| `app/cli/seed_shop_products_data.php` | 30 rows, fixed ID band 7801–7830, 6 per category |
| `app/cli/seed_shop_products.php` | CLI entry: upsert into `fanshop_items` (one transaction) + triggers Dolibarr sync when configured |
| `app/cli/seed_shop_products_dolibarr.php` | category tree + product upsert (`/products`, `/products/{id}`) + link `POST /categories/{id}/objects/product/{pid}` |

Products: 6× Drinkware & Popcorn Buckets (`SHOP-DR-00x`), 6× Apparel & Accessories
(`SHOP-AP-00x` / `SHOP-AC-00x`), 6× Home Cinema & Tech Gadgets (`SHOP-TC-00x`),
6× Posters, Prints & Collectibles (`SHOP-PR-00x` / `SHOP-CO-00x`), 6× Gift Cards &
Fan Bundles (`SHOP-GC-00x`).

Run (idempotent, re-runnable):

```bash
docker exec cinemagsys-public-web php /var/www/html/cli/seed_shop_products.php
# or host:  php app/cli/seed_shop_products.php
```

Verify:

```sql
SELECT COUNT(*) FROM fanshop_items;                      -- 30 (band 7801–7830)
SELECT category, COUNT(*) FROM fanshop_items GROUP BY category;
```
