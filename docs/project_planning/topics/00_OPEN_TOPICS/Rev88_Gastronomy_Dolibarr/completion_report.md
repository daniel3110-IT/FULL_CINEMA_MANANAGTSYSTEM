# Rev. 88 — Completion Report (Gastronomy Management & Dolibarr Catalog)

Date: 2026-12-24 · Tier: T3 · Slice protocol: `workflows/05-vertical-slice-protocol.md`

## SLICE

```
SLICE: unified gastronomy catalog + Dolibarr ERP source + accordion UI   TIER: T3
GATES: 1✅ 2✅ 3✅ 4✅ 5✅(static) 6✅(fallback path) 7✅(structural) 8✅(lint)
```

## 1. Files changed / created

| File | Change |
|---|---|
| `app/includes/dolibarr_gastro.php` | NEW — REST client (curl, DOLAPIKEY), env config, JSON file cache (TTL 300 s, clear), description tag parser |
| `app/includes/gastro_catalog.php` | NEW — scope + pill definitions, Dolibarr fetch w/ cache, stale-cache + legacy DB fallback builders |
| `app/views/gastro_catalog.php` | NEW — shared accordion catalog partial (toolbar, pills, sort, search, 2-col item grid) |
| `app/views/gastronomie.php` | REWRITE hero → split 2-col; old tab/card menu replaced by catalog partial |
| `app/views/bar.php` | REWRITE hero → split 2-col; old drink sections replaced by catalog partial; shared JS added |
| `app/views/snacks.php` | REWRITE — unified hero + catalog partial; "current week" empty-state blocker removed |
| `app/controllers/gastronomie.php` | + `$gastroKatalog` / `$gastroPills` via gastro_catalog_load('restaurant') |
| `app/controllers/bar.php` | + `$gastroKatalog` / `$gastroPills` via gastro_catalog_load('bar') |
| `app/controllers/snacks.php` | REWRITE — gastro_catalog_load('snacks'), counter status `gastro_snacks_counter_open` |
| `app/assets/js/gastronomie.js` | REWRITE — accordion (closed by default), pills, live search, sort, badge update, auto-expand/hide |
| `app/assets/css/cinehouse.css` | + Rev. 88 block — split hero, breadcrumb, toolbar, accordion, item grid, footer active state |
| `app/includes/header.php` | NEW top-level **Gastronomie** dropdown; gastro items removed from "Angebote" |
| `app/includes/footer.php` | aria-current + is-active on gastronomy footer links |
| `scripts/seed_dolibarr_gastro.php` | NEW — idempotent 500-product seeder (CLI + web token mode, --dry-run, --clear-cache) |
| `scripts/seed_dolibarr_gastro_data.php` | NEW — deterministic data pools (3 trees, 15 subcats, 500 items) |
| `dev_and_test/tes_seed/seed_gastro_demo.php` | NEW — idempotent DB demo seeder, 174 records in band 7601–7666 (CLI guard, one transaction, merges both data parts) |
| `dev_and_test/tes_seed/seed_gastro_demo_data.php` | NEW — demo pools (base 94): menu 30 · bar 24 · snack 36 (popcorn/grill/eat…) · plans 4 |
| `dev_and_test/tes_seed/seed_gastro_demo_data2.php` | NEW — demo pools (extras +80): menu +25 · bar +20 · snack +30 · plans +5 |
| `dev_and_test/tes_seed/seed_all.php` | + `seed_gastro_demo.php` in the seeder chain |
| `app/includes/snacks.php` | + `DietaryJson` in the snacks SELECT (badges for the DB fallback) |
| `app/includes/gastro_catalog.php` | snacks fallback maps `DietaryJson` via `gastro_catalog_db_tags()` |
| `.env.example` | + DOLIBARR_URL / DOLIBARR_CACHE_TTL / CINEHAUS_INTEGRATION_DOLIBARR docs |
| `docs/.../06_dolibarr_gastro_integration.md` | NEW — setup, schema, seeder, cache, UI/UX, troubleshooting |
| `docs/.../05_gastronomy_bar_lounge.md` | + Rev. 88 section |
| `docs/.../Rev88_Gastronomy_Dolibarr/*` | wave register + this report |
| `docs/README.md` | + Rev. 88 additions block |

## 2. Verification evidence (host: 2026-12-24, php/node binaries absent)

- `python3 dev_and_test/tools_dev/php_lint_fallback.py` — **13 file(s) checked,
  0 finding(s) — OK** (covers all created/modified PHP files; the host shell
  has no `php` binary, so `php -l` itself must run in the Docker web container).
- `python3 dev_and_test/tools_dev/code_audit.py` — **clean, exit 0** (after
  fixing the 5 first-pass findings: secret-regex header line, PHP 8.5
  deprecated `curl_close()`, 3 long lines).
- **Unit tests:** NEW `dev_and_test/tests/test_rev88_gastro_dolibarr.py` —
  25 tests, **OK** (client/cache contract, scope tree, seeder 500-count, POS
  fields, accordion markup, smart-filter JS, nav dropdown, docs/env gates).
  Affected Rev. 84 suites re-run green: gastronomy 20 OK · bar 19 OK ·
  ai_rbac 17 OK. Two intentional-test updates: nav label Restaurant
  (test_rev84_gastronomy.py), snack EN wiring moved to gastro_catalog
  fallback (test_rev84_ai_rbac.py).
- **Demo catalog (DB fallback):** `GastroDemoSeederTest` in the same test
  file — merged row counts menu 55 · bar 44 · snack 66 · plans 9 = **174**
  (base 94 + extras 80, both data parts merged via `array_merge`); band
  7601–7666 idempotency, CLI guard, transaction, `seed_all` wiring and
  `DietaryJson` mapping asserted — **all green**.
- **Regression-check:** `python3 -m unittest discover -s dev_and_test/tests`
  — 521 tests, 10 failures, **all pre-existing and unrelated** (archive
  current_state.md refs, compose-registry sync, LAMP vhost, Rev82/86 login
  SSO — files untouched by Rev. 88). **Zero new failures.**
- Data sanity (python): **15 subcategories, 500 planned products**; JS and CSS
  brace/paren balance verified (`gastronomie.js` 135 lines, `cinehouse.css`
  317 lines).
- Line counts (wc): all touched files ≤ 350 lines — dolibarr_gastro 208,
  gastro_catalog 348, gastro_catalog view 119, gastronomie view 208, bar view
  189, snacks view 67, gastronomie.js 135, cinehouse.css 317, header 293,
  footer 119, seeder 215, seeder data 197, demo seeder 114, demo data 223,
  demo data2 189, Rev88 test 281.
- Fallback path proven statically: with no `DOLIBARR_URL`/`DOLIBARR_API_KEY`,
  `dolibarr_gastro_available() === false` → `gastro_catalog_load()` returns the
  `source=db` catalog built by the legacy builders (unchanged data sources).

## 3. UNVERIFIED (host-bound, needs live Dolibarr / web stack)

- `php -l` on all touched files inside the web container (`docker exec
  cinehaus-web php -l …`) — php binary not installed on the host shell.
- `node --check app/assets/js/gastronomie.js` — node not installed on host.
- Live Dolibarr REST round-trip (categories/products create + category link)
  and `seed_dolibarr_gastro.php` execution against a real Dolibarr instance.
- Rendered HTML/UX check over HTTP on `?seite=gastronomie|bar|snacks`.
- Note: seeder link call sends `{id}` first and falls back to `{object_id}`
  for Dolibarr API version drift — confirm in the first live run.
- Residual risk: `GET /products?category=` filter depends on the Dolibarr
  version; if empty, the page falls back to DB catalog (documented).

## 4. Follow-ups (open)

- Wire an optional admin panel widget for cache clear (currently mgmt
  `?cache_clear=1` + CLI `--clear-cache`).
- Add `dolibarr` flag to the Control Center integrations template if the
  stack wizard should manage it (flag is optional — URL+key enable suffices).

## 5. Live-instance repair (quickdev stack :8081, 2026-12-24)

**Symptom:** all three gastronomy pages rendered "0 Artikel — Derzeit sind
keine Artikel verfügbar."
**Root cause:** the `quickdev-db-data` volume was initialised from an older
schema snapshot — `MenuItem`/`BarDrink` tables missing, `Snack.NameEn` /
`Snack.DietaryJson` columns missing → every DB fallback query hit its silent
catch (Throwable → []).

**Fix (idempotent, no data loss):**
1. Schema sync via `app/sql/cinehausdb.sql` — 676 statements processed, no
   errors (CREATE TABLE IF NOT EXISTS, guarded ALTERs via information_schema,
   INSERT IGNORE + guarded UPDATEs incl. the new opening-hours defaults).
   Executed through the app DB user, which holds `ALL PRIVILEGES ON
   cinemagsys` on this quickdev stack (root is localhost-only in the
   mariadb:11.4 container, so a remote-root import is not possible).
2. Demo seed applied (mirrors `dev_and_test/tes_seed/seed_gastro_demo.php`):
   MenuItem 55 · BarDrink 44 · Snack 66 · MenuPlan 9 = **174 records**
   (band 7601–7666).

**Verified live (curl, HTTP 200):** gastronomie **70 Artikel** · bar **56** ·
snacks **151** (SQL seeds + demo band); footer shows the new opening hours
incl. the Special-Events note (guarded config UPDATE applied).

**Canonical commands for the future:**
- Quickdev stack:
  `docker compose -f docker-compose.dev.yml exec -T db sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" cinemagsys' < app/sql/cinehausdb.sql`
- Full dev stack: `bash dev_and_test/docker_containers/bin/db-ensure-schema.sh`
- Demo data: `docker exec cinehaus-quick-web php cli/seed_gastro_demo.php`
