# Dolibarr Gastronomy Integration (Rev. 88)

> Central ERP/CRM catalog source for the three public gastronomy pages:
> `?seite=gastronomie` (Restaurant), `?seite=bar` (Bar & Lounge), `?seite=snacks`
> (Snacks & Getränke). POS/TakePOS compatible — all products are sale-ready.

## 1. Architecture

```
Page request → controller (gastronomie/bar/snacks.php)
  → gastro_catalog_load(scope)            app/includes/gastro_catalog.php
      → gastro_catalog_from_dolibarr()    cache check (300 s TTL)
          → gastro_catalog_fetch()        app/includes/dolibarr_gastro.php
              → GET /categories (type=0)  label → id map
              → GET /products?category=ID paged 500, type=0 only
      → cache write app/cache/dolibarr/catalog_<scope>.json
      → fallback: stale cache → legacy DB catalog (MenuItem / BarDrink / Snack)
```

- **Latency target < 10 ms:** every page load is answered from the JSON file
  cache for up to 5 minutes (TTL `DOLIBARR_CACHE_TTL`, default 300 s, min 30).
- **Never throws:** all client calls return `['ok','status','data','error']`
  (AGENT.md §6.4); short timeouts (2 s connect / 5 s total) keep pages fast
  when the ERP is down.
- **DB fallback:** with no Dolibarr configured, the pages render the legacy
  catalog built from `MenuItem` / `BarDrink` / `Snack` in the same shape.
- **Cache files:** `app/cache/dolibarr/catalog_restaurant.json|bar|snacks`
  (gitignored via `app/cache/*`).

## 2. Configuration (.env)

```dotenv
DOLIBARR_URL=http://localhost:8080     # instance root, no /api suffix
DOLIBARR_API_KEY=<api key>             # Home > Setup > API/Web services
DOLIBARR_CACHE_TTL=300                 # optional, seconds (default 300)
# CINEHAUS_INTEGRATION_DOLIBARR=0      # optional explicit off/on switch
```

The catalog source is **ON when URL + API key are both set**. An explicit
integration flag wins: `integrations.json` key `dolibarr` or `erp_dolibarr`
(same flag the Rev. 83 ERP sync uses), or env `CINEHAUS_INTEGRATION_DOLIBARR` /
`CINEHAUS_INTEGRATION_ERP_DOLIBARR` (`=0|1`; resolution via `integration_flags()`).

## 3. Category trees (3 parents, 15 subcategories)

| Parent | Subcategories (Dolibarr labels) |
|---|---|
| `CineHouse_Restaurant` | Vorspeisen · Hauptgänge · Desserts · Vegan / Plant-Based · Kids |
| `CineHouse_Bar` | Signature Cocktails · Klassische Cocktails · Weine & Champagner · Alkoholfreie Drinks · Bar-Snacks |
| `CineHouse_Snacks` | Popcorn & Nachos · Süßwaren & Eis · Softdrinks & Wasser · Bier & Cider · Kino-Sparmenüs |

Mapping lives in `gastro_catalog_scopes()` (`app/includes/gastro_catalog.php`);
filter pills in `gastro_scope_pills()` (tokens: `vegetarisch`, `vegan`,
`glutenfrei`, `alkoholfrei`, `signature`, `suess`, `salzig`).

## 4. POS / TakePOS product schema (seeder output)

| Field | Value | Why |
|---|---|---|
| `type` | `0` | physical product (not service) |
| `status` | `1` | on sale — visible in TakePOS |
| `status_buy` | `1` | purchasable |
| `price` + `price_base_type` | gross price + `TTC` | TTC pricing per client order |
| `tva_tx` | `19` (drinks/bar) · `7` (food/snacks) | German VAT rates |
| `ref` | `CH-<SUB>-###` (e.g. `CH-RES-VOR-001`) | unique, idempotency key |
| `description` | text + `Tags: …` + `Allergene: …` lines | dietary badges + allergen notes |

Description convention parsed by `dolibarr_parse_product_text()`:
- `Tags: vegetarisch, glutenfrei` → dietary tokens (`vegan` implies `vegetarisch`)
- `Allergene: Gluten, Milch` → allergen note shown on the card

## 5. REST endpoints used

| Call | Endpoint | Purpose |
|---|---|---|
| GET | `/categories?type=0&limit=1000` | resolve subcategory ids by label |
| GET | `/products?category={id}&limit=500&page={n}` | products per subcategory |
| POST | `/categories` `{label, type:0, parent_id}` | create category (seeder) |
| POST | `/products` `{ref, label, description, type:0, status:1, status_buy:1, price, price_base_type:'TTC', tva_tx}` | create POS product (seeder) |
| POST | `/categories/{id}/objects/product` `{id: productId}` | link product to category (seeder; falls back to `object_id` on API version drift) |

Auth: HTTP header `DOLAPIKEY`; base URL `{DOLIBARR_URL}/api/index.php`.

## 6. Seeder — 500 POS-ready test products

```bash
php scripts/seed_dolibarr_gastro.php --dry-run      # plan only, touches nothing
php scripts/seed_dolibarr_gastro.php                # idempotent run (creates missing)
php scripts/seed_dolibarr_gastro.php --clear-cache  # reset frontend catalog cache
# web mode (token = KINO_API_TOKEN):
curl "http://localhost:8081/scripts/seed_dolibarr_gastro.php?run=1&token=<token>&dry_run=1"
```

Data pools: `scripts/seed_dolibarr_gastro_data.php` (deterministic — same
run → same refs/prices). Counts: restaurant 5×33 + bar 5×33 + snacks 5×34 =
**500 products**; prices in 0.50 steps inside per-subcategory bands.
Idempotency: categories matched by label; existing product refs scanned via
paged `GET /products` and skipped — re-runs create nothing twice.

**Offline demo catalog (no Dolibarr needed):** `php dev_and_test/tes_seed/seed_gastro_demo.php`
seeds 174 realistic DB demo records in band 7601–7666 — MenuItem 55 · BarDrink 44 ·
Snack 66 (popcorn/nachos, grill & eat, sweets, ice, menus) · MenuPlan 9.
Data pools: `seed_gastro_demo_data.php` (94) + `seed_gastro_demo_data2.php` (+80).
Idempotent, one transaction, chained by `seed_all.php`. The snacks fallback
reads `Snack.DietaryJson`, so demo items carry dietary badges and the filter
pills work without the ERP.

## 7. Frontend UI/UX (Rev. 88, all three pages)

- **Hero header:** two-column split (breadcrumb · title · description · action
  buttons | live status badge: *Küche geöffnet*, *Live-Auslastung*, *Kino-Theke geöffnet*).
- **Toolbar:** horizontal pill filter bar + sort dropdown (*Empfehlung*,
  *Preis aufsteigend*, *Preis absteigend*, *Name A–Z*) + live search input.
- **Accordion catalog:** every subcategory is a collapsible panel, **closed by
  default**; header shows title + item count (`34 Artikel`) + chevron; body is
  a responsive 2-column grid (1 column ≤ 720 px) with product cards (title,
  description, dietary badges, allergen note, gold right-aligned TTC price,
  `+ Kombi` link).
- **Smart filtering (app/assets/js/gastronomie.js):** pills/search filter
  items live, update count badges, auto-expand matching categories, hide empty
  ones; reset collapses all panels. No JS → all categories render expanded.
- **Shared partial:** `app/views/gastro_catalog.php` (included by the three views).
- **Navigation:** top-level header item **Gastronomie** with dropdown
  (Restaurant · Bar & Lounge · Snacks & Getränke); active state highlighted in
  header dropdown + footer links.
- The former "current week" empty-state blocker on Snacks is removed — the
  full catalog always renders when data exists.

## 8. Cache management

- TTL expiry: next request re-fetches from Dolibarr and rewrites the cache.
- Manual clear (mgmt role): any gastronomy page + `?cache_clear=1`.
- CLI: `php scripts/seed_dolibarr_gastro.php --clear-cache`.
- Stale-cache fallback: if Dolibarr fails but a cache file exists, the stale
  catalog is served (page stays up); only without any cache falls back to DB.

## 9. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| Pages show legacy DB catalog | `DOLIBARR_URL`/`DOLIBARR_API_KEY` missing or flag off — check `.env` |
| `403` from seeder web mode | `?run=1` or token mismatch with `KINO_API_TOKEN` |
| Products created but not shown | category link failed — check seeder log; verify `/categories/{id}/objects/product` payload field |
| New products not visible within 5 min | TTL cache — clear via `--clear-cache` or `?cache_clear=1` |
| Empty category hidden | by design — categories without items are skipped |
