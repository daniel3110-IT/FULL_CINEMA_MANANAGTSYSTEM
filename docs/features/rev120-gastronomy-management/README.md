# Rev. 120 (F-035) — Gastronomie Management Control Center

> **Status:** implemented · **Module:** `restaurant` (integrated sub-application inside `app/modules/restaurant/`,
> NOT a separate `gastronomy_management` module) · **Date:** 2026-12-31
> **Roadmap:** umbrella feature F-035 bundling F-001, F-007, F-013, F-018, F-019, F-020, F-021, F-022, F-023

## 1. Scope

The Gastronomie Management Control Center extends the existing `restaurant` extension module
(`app/modules/restaurant/`) with:

1. **Table & space management** — interactive floor overview with live states
   `free | reserved | occupied | billing` on top of the existing `table_reservations` /
   `dining_tables` tables (F-021).
2. **KDS-lite queue** — kitchen/bar display queue with the server-side state machine
   `new -> preparing -> ready -> bumped (recall: ready|bumped -> recalled)` (F-019).
3. **Bar preorder pickup** — `bar_preorders` state transitions + deterministic pickup code
   `B-0001` (F-020); only available while the `bar` module is active.
4. **Inventory & costing** — recipe/portion costing with margin % per menu item and
   low-stock threshold alerts (F-023, F-018, F-013).
5. **Fast-service POS handover** — one-click transfer of an occupied/billing table into a
   POS quick-basket (split/merge flag); payment, tip presets (F-022) and TSE receipt
   (F-007) stay strictly inside the POS checkout (`:8099`).
6. **POS snack ingestion** — counter/3-click checkout snack orders feed the KDS queue
   automatically (F-001) when the `restaurant` module is active.

## 2. Routes (module `restaurant`, 3 → 7)

| Route (`?seite=`) | Type | Permission | Dispatch |
|---|---|---|---|
| `admin_gastro_control` | HTML page (admin shell) | `gastro.manage` (`requireRolle('mgmt')` + `route_guard`) | `app/pages/admin_gastro_control.php` |
| `gastro_kds_api` | JSON API (GET/POST) | `gastro.manage` (`requireRecht`) | dispatched before layout |
| `gastro_inventory_api` | JSON API (GET/POST) | `gastro.admin` (`requireRecht`) | dispatched before layout |
| `gastro_pos_handoff_api` | JSON API (POST only) | `pos.use` (`requireRecht`) | dispatched before layout |

Registered in: `app/modules/restaurant/module.json` (`routes`, `permissions`, version `1.1.0`),
`app/modules/route_map.php` (`restaurant` → 7 routes; the Modul-Konfiguration count flips 3 → 7),
`app/core/router/seite_enum.php` (136 → 140 cases), `app/core/router/route_metadata.php`,
`app/core/router/dispatch.php` (`$adminShellRoutes` + pure-JSON dispatch block),
`app/core/auth/rbac_map.php` (`seiten_recht_map()`).

## 3. RBAC

| Permission | Seeded to roles | Grants |
|---|---|---|
| `gastro.manage` | 1, 4, 9, 11, 12, 16 (mirrors `restaurant.manage`) | control center page, KDS API |
| `gastro.admin` | 1, 4 | inventory/costing master data API, recipe/stock forms |
| `pos.use` | existing POS roles | table → POS quick-basket handover |

`mgmt` keeps the global short-circuit (`hat_recht()` R-1). Seeds are idempotent
(`INSERT IGNORE` in `app/sql/cinehausdb.sql` and `database/migrations/rev120_gastro_control.sql`).

## 4. Schema (Root DDL only)

| Object | Type | Purpose |
|---|---|---|
| `gastro_orders` | table | KDS-lite queue: `order_type`, `status`, `priority`, `items_json`, `total_netto`, `bumped_at`, FKs → `dining_tables`, `table_reservations` |
| `gastro_recipes` | table | recipe lines per menu item: `ingredient_name`, `quantity`, `unit`, `cost_per_unit`, `portion_yield`, FK → `menu_items` |
| `gastro_stock` | table | stock per ingredient: `current_qty`, `unit`, `threshold_low`, `threshold_critical`, unique `ingredient_name` |
| `menu_items.cost_price`, `menu_items.margin_pct` | guarded ALTER | costing columns |
| `table_reservations.table_state` | guarded ALTER | live table state enum |
| `bar_preorders.pickup_code` | guarded ALTER | optional stored pickup code |

Runtime PHP uses DML only via `pdo()->prepare()` (the `cinehaus_app` user has no DDL rights).
All helpers degrade to empty results when the Rev. 120 schema is not imported yet.

## 5. JSON API contracts

### `gastro_kds_api`
- `GET &aktion=list` → `{ok, orders:[{order_id, status, status_label, badge_class, table_label, guest_name, total_netto, created_at, items:[{name,qty,note}], actions:[{next,label}]}], error}`
- `POST aktion=kds_list` → same payload
- `POST aktion=kds_transition` (`order_id`, `new_status`) → 200 `{ok:true,data:{order_id,new_status}}`;
  400 `missing_order_id`, 404 `order_not_found`, 409 `invalid_transition`, 503 `orders_unavailable`
- `POST aktion=kds_bump` (`order_id`) → alias for `new_status=bumped`
- `POST aktion=kds_create` (`table_id`, `order_type`, `items` JSON `[{item_id,qty,note}]`) →
  201 `{ok:true,data:{order_id,total_netto}}`; prices are always re-read from `menu_items`

### `gastro_inventory_api`
- `GET &aktion=list` / `POST aktion=inventory_list` → `{ok, items:[{id,category,name,price,cost,margin}], alerts:[...], stock:[...], error}`
- `POST aktion=recipe_save` (`menu_item_id`, `ingredient_name`, `quantity`, `unit`, `cost_per_unit`) → 201
- `POST aktion=stock_save` (`ingredient_name`, `current_qty`, `unit`, `threshold_low`, `threshold_critical`) → 200 upsert

### `gastro_pos_handoff_api`
- `POST aktion=handoff_to_pos` (`source=table|counter`, `source_id`, `split_bill=0|1`) →
  200 `{ok:true,data:{basket_token,pos_url,redirect_target,item_count,total_netto,split_bill,bar_module_active,basket}}`
- 405 `method_not_allowed`, 400 `invalid_source`, 404 `no_open_order_items`, 503 `orders_unavailable`

## 6. POS handoff flow (F-021 / F-022 / F-007)

1. Floor card for an `occupied`/`billing` table renders the "Zur Kasse (POS)" button
   (billing tables send `split_bill=1`, occupied tables `split_bill=0`).
2. `gastro_pos_handoff_api` gathers all open `gastro_orders` of the reservation, recomputes
   the total from the stored server-side unit prices, and signs a basket token (HMAC-SHA256
   via `secret_schluessel()` when `KINO_SECRET_KEY` is configured).
3. Response `redirect_target` = `index.php?seite=admin_pos&gastro_basket=<token>&gastro_split=<0|1>`.
4. POS checkout owns payment, tip presets and TSE receipt — Gastro never calls payment APIs.
5. Every handover writes an `audit('gastro_pos_handoff', ...)` row.

## 7. Module / integration guard

- Front controller: routes of a deactivated `restaurant` module answer 404
  (`module_route_allowed()` in `dispatch.php`).
- Bar integration: `gastro_control_bar_active()` wraps `module_enabled('bar')`; when the bar
  module is off the pickup section renders a notice and no `bar_preorders` query runs.
- POS ingestion hook (`app/controllers/admin_pos.php`): only runs when
  `module_enabled('restaurant')` is true and `gastro_orders` exists — POS runs unaffected
  otherwise.
- Entry point: Management Center mega-nav "Gastronomie & Shop → Gastronomie Steuerung"
  (`management_nav.php` / `mgmt_nav_categories.php`, `requires: gastro.manage`) and the direct
  route `?seite=admin_gastro_control`. The "Gastronomie Management" launcher tile inside
  Services & Launcher → Interne Dienste & Apps was removed per client order (2026-12-31).

## 8. Files

| Path | Purpose |
|---|---|
| `app/modules/restaurant/includes/gastro_control.php` | shared read helpers (floor, inventory, stock, preorders, labels) |
| `app/modules/restaurant/includes/gastro_kds.php` | KDS state machine, queue list, actions, POS snack ingestion |
| `app/modules/restaurant/controllers/gastro_control.php` | control center controller (POST table state / preorder status) |
| `app/modules/restaurant/controllers/gastro_kds_api.php` | KDS JSON API |
| `app/modules/restaurant/controllers/gastro_inventory_api.php` | inventory JSON API |
| `app/modules/restaurant/controllers/gastro_pos_handoff_api.php` | POS handoff JSON API |
| `app/modules/restaurant/views/gastro_control.php` + `_gastro_*.php` | tabs: floor, KDS, inventory, preorders, vanilla JS |
| `app/pages/admin_gastro_control.php`, `gastro_kds_api.php`, `gastro_inventory_api.php`, `gastro_pos_handoff_api.php` | page delegators |
| `database/migrations/rev120_gastro_control.sql` + `app/sql/cinehausdb.sql` | root DDL + RBAC seeds |

## 9. Verification checklist

- `php -l` on all touched/created PHP files (run inside the dev container when the host has no PHP CLI).
- Import `database/migrations/rev120_gastro_control.sql` as root, then open
  `?seite=admin_gastro_control` as mgmt; Modul-Konfiguration shows 7 routes for `restaurant`.
- Smoke: `bash dev_and_test/tests/smoke.sh` — no new failures.

