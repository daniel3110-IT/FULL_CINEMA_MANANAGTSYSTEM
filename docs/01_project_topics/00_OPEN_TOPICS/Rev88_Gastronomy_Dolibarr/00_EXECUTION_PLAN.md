# Rev. 88 — Gastronomy Management & Dolibarr Catalog (Execution Plan)

Status: **implemented (Dev/Test)** · Date: 2026-12-24 · Scope: Dev/Test only (AGENTS.md §2e)

Wave goal: unified Gastronomy Management & Frontend Display for CineHouse —
central Dolibarr ERP/CRM catalog (POS/TakePOS compatible, 500 seeded test
products), one shared accordion catalog UI on Restaurant / Bar & Lounge /
Snacks & Getränke, header navigation restructure and full documentation.

## 1. Topic index

| # | Topic | Reference |
|---|---|---|
| 01 | Navigation restructure — top-level "Gastronomie" dropdown + active states | `app/includes/header.php`, `app/includes/footer.php` |
| 02 | Dolibarr REST client + JSON file cache (5-min TTL, manual clear) | `app/includes/dolibarr_gastro.php` |
| 03 | Category mapping (3 parents, 15 subcategories) + DB fallback | `app/includes/gastro_catalog.php` |
| 04 | 500-product POS/TakePOS seeder (idempotent, CLI + web) | `scripts/seed_dolibarr_gastro.php`, `seed_dolibarr_gastro_data.php` |
| 05 | Unified UI/UX — split hero, filter/sort toolbar, accordion catalog | `app/views/gastro_catalog.php`, `gastronomie.php`, `bar.php`, `snacks.php` |
| 06 | Accordion/filter/search/sort behaviour | `app/assets/js/gastronomie.js`, `cinehouse.css` Rev. 88 block |
| 07 | Snacks empty-state blocker removal | `app/controllers/snacks.php` |
| 08 | Documentation | `07_Cinema_Domain_and_Features/06_dolibarr_gastro_integration.md`, `05_gastronomy_bar_lounge.md` |

## 2. Resolved items

| Item | Resolution | File(s) |
|---|---|---|
| Flat gastro nav items in "Angebote" dropdown | New top-level **Gastronomie** dropdown (Restaurant, Bar & Lounge, Snacks & Getränke); active/open state in header, footer aria-current | header.php, footer.php |
| No central catalog source | Dolibarr REST client with JSON cache (300 s TTL) + stale-cache + DB fallback | includes/dolibarr_gastro.php, includes/gastro_catalog.php |
| No POS test data | 500 deterministic POS-ready products (type 0, status 1, status_buy 1, TTC, VAT 19/7, dietary tags) across 15 subcats | scripts/seed_dolibarr_gastro*.php |
| Oversized filter bars, no accordion | Pill toolbar + sort + live search; subcategory accordions closed by default, 2-col grid, smart filter (auto-expand + hide empty) | views/gastro_catalog.php, assets/js/gastronomie.js, assets/css/cinehouse.css |
| "Current week only" empty-state on Snacks | Removed; unified catalog renders all available items | controllers/snacks.php, views/snacks.php |
| No Dolibarr docs | Setup, schema, seeder, cache and UI/UX status documented | 06_dolibarr_gastro_integration.md |

## 3. Acceptance commands

```bash
php -l app/includes/dolibarr_gastro.php && php -l app/includes/gastro_catalog.php
php -l app/controllers/gastronomie.php && php -l app/controllers/bar.php && php -l app/controllers/snacks.php
php -l app/views/gastro_catalog.php && php -l app/views/gastronomie.php && php -l app/views/bar.php && php -l app/views/snacks.php
php -l app/includes/header.php && php -l app/includes/footer.php
php -l scripts/seed_dolibarr_gastro.php && php -l scripts/seed_dolibarr_gastro_data.php
node --check app/assets/js/gastronomie.js
php scripts/seed_dolibarr_gastro.php --dry-run    # needs DOLIBARR_URL + DOLIBARR_API_KEY (live ERP, UNVERIFIED locally)
```

## 4. Boundaries

- Dev/Test only; no production credentials; secrets in `.env` only (`DOLIBARR_API_KEY`).
- No new dependencies (PHP stdlib + curl, JSON file cache, vanilla JS).
- Every file kept under the 350-line guardrail (AGENTS.md §2d).
- Dolibarr OFF/unreachable ⇒ pages keep working via legacy DB fallback.
