# Rev. 121 (F-036) — Gastronomie Management Refinements & Dev/Test Simulation

> **Status:** implemented · **Module:** `restaurant` (`app/modules/restaurant/`, additive on top of Rev. 120 / F-035) · **Date:** 2026-12-31
> **Scope:** non-destructive refinement — all existing routes, views, KDS transitions, table states,
> preorders, inventory and POS handoff flows stay 100% backward-compatible.

## 1. Operational workflow refinements

| Area | Addition |
|---|---|
| Floor filters | GET quick-filters `?area=restaurant\|bar\|lounge\|all` + `?state=free\|reserved\|occupied\|billing\|all` (controller sanitises, view renders pill navs) |
| Table telemetry | every table card now shows `party_size` badge, elapsed time (`⏱ 1 h 05 min` when occupied/billing, amber > 90 min), `open_order_count` and `split_count` |
| Table notes | new POST `aktion=table_note` → `UPDATE table_reservations SET note = ?` (existing `note` column) |
| Split/merge preparation | new POST `aktion=table_split` (1–9) → `table_reservations.split_count` (Rev. 121 guarded ALTER); `split_count > 1` sets the POS handoff `gastro_split=1` flag |
| KDS elapsed/aging | `gastro_control_kds_orders()` adds `elapsed_minutes`, `is_aging` (new ≥ 8 min, preparing ≥ 15 min), `is_rush` (priority ≥ 50) |
| KDS rush | new POST `aktion=kds_rush` (`gastro_kds_api`) → `priority = 99`, audit `gastro_kds_rush`; UI: ⚡ button + red left border |
| Bar preorder aging | `gastro_control_preorders()` adds `elapsed_minutes`, `is_aging` (pending ≥ 15 min) |
| Telemetry strip | `gastro_control_telemetry()` (new `includes/gastro_telemetry.php`): free/reserved/occupied/billing tables, KDS open/ready, pending bar preorders (bar module active only), low-stock count |

## 2. Master data, inventory & POS enhancements

| Area | Addition |
|---|---|
| Recipe costing | `gastro_control_inventory()` adds `ingredient_count` (recipe lines per item) and `margin_warning` (margin < 30 %) plus top-level `low_margin_count` |
| Margin badges | ≥ 60 % ok, 30–59 % warn, < 30 % error-coloured badge + "Low-Margin" badge; inventory header shows the low-margin count |
| Stock severity | `gastro_control_stock_alerts()` adds `severity` = `critical` (qty ≤ `threshold_critical`) or `low`; UI renders a severity column |
| POS handover warnings | `gastro_pos_handoff_api` response adds `stock_warnings[]` (`item_id`, `item_name`, `ingredient_name`, `current_qty`, `threshold_low`, `severity`) built via recipe → stock lookup; basket rows now also carry `item_id` |

## 3. New / changed JSON API contracts

### `gastro_kds_api` (unchanged guard: `requireRecht('gastro.manage')`)
- `POST aktion=kds_rush` `{order_id}` → `200 {ok:true,data:{order_id,priority:99}}`
  · `400 missing_order_id` · `404 order_not_found` · `409 order_closed` (bumped/recalled) · `503 orders_unavailable`
- `GET &aktion=list` / `POST kds_list` — each order additionally carries
  `elapsed_minutes:int`, `is_aging:bool`, `is_rush:bool` (existing fields unchanged)

### `gastro_inventory_api` (unchanged guard: `requireRecht('gastro.admin')`)
- `GET &aktion=list` / `POST inventory_list` additionally returns `low_margin_count:int`
  and item fields `ingredient_count:int`, `margin_warning:bool`

### `gastro_pos_handoff_api` (unchanged guard: `requireRecht('pos.use')`)
- `handoff_to_pos` response additionally carries `stock_warnings:list<...>`;
  `basket[]` rows gained `item_id:int` (additive)

## 4. Schema (root DDL only — `database/migrations/rev121_gastro_refinements.sql`)

| Object | Type | Purpose |
|---|---|---|
| `table_reservations.split_count` | guarded ALTER, `tinyint(3) UNSIGNED NOT NULL DEFAULT 1` | split/merge bill preparation |
| `idx_gastro_orders_status_priority` | guarded ADD INDEX (`status`,`priority`) | KDS queue ordering |
| `idx_table_res_slot_status` | guarded ADD INDEX (`slot_start`,`status`) | floor overview query |

Same block appended to `app/sql/cinehausdb.sql`. No new tables; runtime PHP stays DML-only via `pdo()->prepare()`.

## 5. Dev/Test simulation (existing framework, no new container)

| File | Purpose |
|---|---|
| `dev_and_test/simulations/gastro_sim_runner.php` | CLI entry: CLI-only + **strict Dev/Test env guard** (`APP_ENV` in dev/test/local/…; prod/staging abort exit 2), option parsing, dispatch |
| `dev_and_test/simulations/gastro_sim_scenarios.php` | scenarios 1 (table life cycle) + 2 (KDS/bar orders) |
| `dev_and_test/simulations/gastro_sim_lib.php` | defensive DML helpers + scenario 3 (inventory depletion) |
| `dev_and_test/simulations/gastro_sim_scenarios.json` | scenario config (counts, states, ingredients, thresholds, marker email `sim-gastro@cinehaus.local`) |

Scenarios:
1. **table_lifecycle** — inserts `table_reservations` (walk-in/pre/post, marker email, `record_mode='sim'`),
   cycles `table_state` reserved → occupied → billing, attaches KDS orders (bill-ready = `ready` order).
2. **kds_orders** — `gastro_orders` across new/preparing/ready/bumped with random rush priority (99),
   plus `bar_preorders` in requested/prepared/delivered when bar tables exist.
3. **inventory_depletion** — ensures `gastro_recipes` lines + `gastro_stock` baselines, then decrements
   stock randomly to trigger low/critical thresholds and reports the alert counters.

Usage:
```bash
php dev_and_test/simulations/gastro_sim_runner.php --scenario=table_lifecycle --count=6
php dev_and_test/simulations/gastro_sim_runner.php --scenario=kds_orders --count=8
php dev_and_test/simulations/gastro_sim_runner.php --scenario=inventory_depletion --count=6
php dev_and_test/simulations/gastro_sim_runner.php --all
```

## 6. Security & guards

- Unchanged server-side guards: page `requireRolle('mgmt')` (+ route_guard `gastro.manage`),
  KDS API `requireRecht('gastro.manage')`, inventory API `requireRecht('gastro.admin')`,
  handoff `requireRecht('pos.use')`, all POSTs `csrf_verify()` + `audit()`.
- Bar integration stays optional (`gastro_control_bar_active()` → `module_enabled('bar')`);
  module gate `module_route_allowed()` unchanged.
- Simulation runner: inert in production — exits before `require db.php` when env is not Dev/Test.

## 7. Files

| File | Change |
|---|---|
| `app/modules/restaurant/includes/gastro_floor.php` | NEW — floor helpers + area labels + `gastro_format_elapsed()` (moved from gastro_control.php, extended: elapsed, open_order_count, note, split_count) |
| `app/modules/restaurant/includes/gastro_telemetry.php` | NEW — telemetry counters |
| `app/modules/restaurant/includes/gastro_control.php` | stock severity, recipe counts, margin warnings, preorder aging, requires gastro_floor.php |
| `app/modules/restaurant/includes/gastro_kds.php` | elapsed/aging/rush fields in order list |
| `app/modules/restaurant/controllers/gastro_control.php` | table_note + table_split actions, area/state filters, telemetry |
| `app/modules/restaurant/controllers/gastro_kds_api.php` | `kds_rush` action |
| `app/modules/restaurant/controllers/gastro_inventory_api.php` | `low_margin_count` in list payloads |
| `app/modules/restaurant/controllers/gastro_pos_handoff_api.php` | `stock_warnings`, `item_id` in basket rows |
| `app/modules/restaurant/views/_gastro_floor.php`, `_gastro_kds.php`, `_gastro_inventory.php`, `_gastro_preorders.php`, `_gastro_script.php` | UI additions (telemetry strip, filters, badges, rush button, margin warnings) |
| `database/migrations/rev121_gastro_refinements.sql` + `app/sql/cinehausdb.sql` | root DDL (split_count + indexes) |
| `dev_and_test/simulations/gastro_sim_runner.php`, `gastro_sim_scenarios.php`, `gastro_sim_lib.php`, `gastro_sim_scenarios.json` | Dev/Test simulation |

## 8. Verification

- Structural gate (brace/paren balance, JSON validity, ≤350-line cap) green for all 18 touched files.
- `php -l` + live smoke remain host-gated (no PHP CLI on this workstation); run inside the dev container.

