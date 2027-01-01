# Handoff Archive — Rev. 120/121 (F-035/F-036) Gastronomie Management (superseded)

> Archived 2026-12-31 before the root handoff artifacts (`PLAN.md`, `TASKS.md`,
> `HANDOFF_CHECKLIST.md`) were re-issued for the Marketing Module Consolidation
> milestone (`F-103 … F-114`). Content below is verbatim from the gastronomy
> handoff files; durable feature docs: `docs/completed/milestones/rev120-gastronomy-management/`
> and `docs/completed/milestones/rev121-gastro-refinements/`.

---

# PLAN — Rev. 120 (F-035) Gastronomie Management Control Center

> Master plan · module `restaurant` (integrated) · Status: **implemented** (2026-12-31)

## 1. Activated roles, skills & blueprints

| Kind | Artifact |
|---|---|
| Roles | Domain/Discovery Analyst · Full-Stack Web Engineer · Senior UI/UX Designer · Security/RBAC Auditor |
| Skills | `payment-pos-integration` · `pos-receipt-workflow` · `database-migration-coordination` · `app-mode-isolation` · `spec-writing` |
| Blueprints | `architecture/rbac-auth.md` · `architecture/database-migrations.md` · `architecture/app-mode-isolation.md` · `frontend/frontend-architecture.md` · `frontend/admin-shell-panel.md` · `backend/pos-workflow.md` · `api/api-contract.md` |

Guardrails: AGENTS.md §1–§6 · AGENT.md §1–§11c · `workflows/05-vertical-slice-protocol.md` ·
≤350 lines/file · English only · DML-only via `pdo()->prepare()` · no new dependencies · diff-only.

## 2. File manifest

### Created

| Path | Purpose |
|---|---|
| `app/modules/restaurant/includes/gastro_control.php` | shared read helpers (floor states, inventory, stock alerts, preorders, labels, badge classes) |
| `app/modules/restaurant/includes/gastro_kds.php` | KDS state machine + queue list + action list + POS snack ingestion |
| `app/modules/restaurant/controllers/gastro_control.php` | page controller (table state + bar preorder status POST) |
| `app/modules/restaurant/controllers/gastro_kds_api.php` | KDS JSON API (`gastro.manage`) |
| `app/modules/restaurant/controllers/gastro_inventory_api.php` | inventory/costing JSON API (`gastro.admin`) |
| `app/modules/restaurant/controllers/gastro_pos_handoff_api.php` | POS quick-basket handoff (`pos.use`) |
| `app/modules/restaurant/views/gastro_control.php` | control center main view (4 tabs) |
| `app/modules/restaurant/views/_gastro_floor.php` | floor/table cards with live states + POS button |
| `app/modules/restaurant/views/_gastro_kds.php` | KDS board + quick order form |
| `app/modules/restaurant/views/_gastro_inventory.php` | costing table + low-stock alerts + recipe/stock forms |
| `app/modules/restaurant/views/_gastro_preorders.php` | bar pickup queue with pickup code |
| `app/modules/restaurant/views/_gastro_script.php` | vanilla JS (tabs, fetch, KDS polling — zero business logic) |
| `app/pages/admin_gastro_control.php` | page delegator (HTML route) |
| `app/pages/gastro_kds_api.php` | page delegator (JSON route) |
| `app/pages/gastro_inventory_api.php` | page delegator (JSON route) |
| `app/pages/gastro_pos_handoff_api.php` | page delegator (JSON route) |
| `database/migrations/rev120_gastro_control.sql` | root DDL + guarded ALTERs + RBAC seeds |
| `docs/completed/milestones/rev120-gastronomy-management/README.md` | feature specification |
| `PLAN.md` / `TASKS.md` / `HANDOFF_CHECKLIST.md` | handoff artifacts |

### Modified

| Path | Anchor | Change |
|---|---|---|
| `app/modules/restaurant/module.json` | full file | version `1.1.0`, display name, 7 routes, permissions array |
| `app/modules/route_map.php` | `restaurant` block | +4 routes (Modul-Konfiguration count 3 → 7) |
| `app/core/router/seite_enum.php` | after `AdminFloors` (line 147) + header comment | +4 enum cases (136 → 140), comment updated |
| `app/core/router/route_metadata.php` | after `AdminFloors` title | +4 titles |
| `app/core/router/dispatch.php` | `$adminShellRoutes` + before `$navigation = true` | +1 shell route, pure-JSON dispatch block for the 3 APIs |
| `app/core/auth/rbac_map.php` | after `admin_floors` entry | +4 `seiten_recht_map()` entries |
| `app/core/ui/shell/management_nav.php` | gastro_shop items | +`admin_gastro_control` item (`requires: gastro.manage`) |
| `app/core/ui/shell/mgmt_nav_categories.php` | gastro_shop items | +`admin_gastro_control` |
| `app/includes/service_launcher.php` | — | no change in final state: the "Gastronomie Management" launcher tile (added, then removed per client order 2026-12-31) is NOT part of Services & Launcher → Interne Dienste & Apps |
| `app/controllers/admin_pos.php` | snack sale + ticket+snack sale | guarded KDS ingestion hook (`module_enabled('restaurant')`) |
| `app/sql/cinehausdb.sql` | EOF | Rev. 120 guarded block (3 tables, 4 ALTERs, RBAC seeds) |
| `docs/project_planning/future_roadmap/01_TICKETING_POS_AND_GASTRO_ROADMAP.md` | before `## Delivery guardrails` | umbrella F-035 entry |

## 3. Contracts

- KDS workflow: `new -> preparing -> ready -> bumped`; recall `ready|bumped -> recalled`
  (server-side state machine in `gastro_kds_transitions()`).
- Table states: `free | reserved | occupied | billing` (column `table_reservations.table_state`
  when migrated; derived from reservation status otherwise).
- POS handoff: `POST ?seite=gastro_pos_handoff_api` with `aktion=handoff_to_pos`,
  `source=table|counter`, `source_id`, `split_bill=0|1` → signed `basket_token` +
  `redirect_target` → `admin_pos` (payment/tip/TSE strictly in POS).
- Module gates: `module_route_allowed()` (front controller) · `module_enabled('restaurant')` /
  `module_enabled('bar')` checks inside helpers and the POS hook.

---

# Rev. 121 (F-036) — Gastronomie Management Refinements (additive)

## 4. Activated roles, skills & blueprints (same set as Rev. 120)
- Roles: Domain/Discovery Analyst · Full-Stack Web Engineer · Senior UI/UX Designer · Security/RBAC Auditor
- Skills: payment-pos-integration · pos-receipt-workflow · database-migration-coordination · app-mode-isolation · spec-writing
- Blueprints: architecture/rbac-auth.md · architecture/database-migrations.md · architecture/app-mode-isolation.md · frontend/frontend-architecture.md · frontend/admin-shell-panel.md · backend/pos-workflow.md · api/api-contract.md

## 5. Rev. 121 file manifest

### Created
| Path | Purpose |
|---|---|
| `app/modules/restaurant/includes/gastro_floor.php` | floor helpers + area labels + `gastro_format_elapsed()` (moved + extended from gastro_control.php) |
| `app/modules/restaurant/includes/gastro_telemetry.php` | telemetry counters (tables, KDS, preorders, low stock) |
| `database/migrations/rev121_gastro_refinements.sql` | guarded ALTER `split_count` + 2 indexes |
| `dev_and_test/simulations/gastro_sim_runner.php` | simulation CLI entry + env guard + dispatch |
| `dev_and_test/simulations/gastro_sim_scenarios.php` | scenarios 1 (table life cycle) + 2 (KDS/bar orders) |
| `dev_and_test/simulations/gastro_sim_lib.php` | DML helpers + scenario 3 (inventory depletion) |
| `dev_and_test/simulations/gastro_sim_scenarios.json` | scenario config |
| `docs/completed/milestones/rev121-gastro-refinements/README.md` | feature spec |

### Modified
| Path | Change |
|---|---|
| `includes/gastro_control.php` | requires gastro_floor; stock severity; recipe counts; margin warnings; preorder aging |
| `includes/gastro_kds.php` | elapsed/aging/rush fields in KDS list |
| `controllers/gastro_control.php` | `table_note` + `table_split` actions; area/state filters; telemetry |
| `controllers/gastro_kds_api.php` | `kds_rush` action |
| `controllers/gastro_inventory_api.php` | `low_margin_count` in list payloads |
| `controllers/gastro_pos_handoff_api.php` | `stock_warnings` + basket `item_id` |
| `views/_gastro_floor.php`, `_gastro_kds.php`, `_gastro_inventory.php`, `_gastro_preorders.php`, `_gastro_script.php` | UI refinements |
| `app/sql/cinehausdb.sql` | +Rev. 121 guarded block |
| `docs/project_planning/future_roadmap/01_TICKETING_POS_AND_GASTRO_ROADMAP.md` | +F-036 section |

---

# TASKS — Rev. 120 (F-035) Gastronomie Management Control Center

Status legend: [x] done · [ ] open (see HANDOFF_CHECKLIST.md)

## A. Module & routing

- [x] Extend `app/modules/restaurant/` (module.json v1.1.0, 7 routes, permissions array)
- [x] Add 4 routes to `app/modules/route_map.php` (restaurant → 7; Modul-Konfiguration count 3 → 7)
- [x] Add `Seite` enum cases (`AdminGastroControl`, `GastroKdsApi`, `GastroInventoryApi`, `GastroPosHandoffApi`)
- [x] Add `seite_titel()` entries in `route_metadata.php`
- [x] Add `admin_gastro_control` to `$adminShellRoutes` + pure-JSON dispatch block in `dispatch.php`
- [x] Add `seiten_recht_map()` entries (`gastro.manage`, `gastro.admin`, `pos.use`)
- [x] Management nav entries (`management_nav.php`, `mgmt_nav_categories.php`)

## B. Backend

- [x] `includes/gastro_control.php` — floor table states, inventory margins, stock alerts, preorder queue, labels
- [x] `includes/gastro_kds.php` — transition map, queue list, action list, POS snack ingestion
- [x] `controllers/gastro_control.php` — page controller (CSRF + audit)
- [x] `controllers/gastro_kds_api.php` — list / transition / bump / create (server-side pricing)
- [x] `controllers/gastro_inventory_api.php` — list / recipe_save / stock_save (gastro.admin)
- [x] `controllers/gastro_pos_handoff_api.php` — handoff_to_pos, HMAC basket token, split flag
- [x] `pages/admin_gastro_control.php` + 3 API page delegators
- [x] POS ingestion hook in `app/controllers/admin_pos.php` (guarded by `module_enabled('restaurant')`)

## C. Frontend (hybrid Management Center + CinemaControlSystem)

- [x] `views/gastro_control.php` + 5 partials (floor, KDS, inventory, preorders, script)
- [x] Existing Corporate Design tokens/classes only (`ch-card`, `ch-table`, `ch-badge`, `ch-btn`, `ch-tabs`)
- [x] Vanilla JS: tabs, fetch calls, 5 s KDS polling — presentation only

## D. Database (root DDL) & RBAC seeds

- [x] `database/migrations/rev120_gastro_control.sql` (tables, guarded ALTERs, permission seeds)
- [x] Same block appended to `app/sql/cinehausdb.sql`
- [x] RBAC seeds: `gastro.manage` (roles 1,4,9,11,12,16), `gastro.admin` (roles 1,4)

## E. Entry point (no launcher tile)

- [x] `service_launcher.php`: "Gastronomie Management" tile removed per client order (2026-12-31) — Services & Launcher → Interne Dienste & Apps unchanged
- [x] Entry via Management Center mega-nav (Gastronomie & Shop → Gastronomie Steuerung) + direct route `?seite=admin_gastro_control`

## F. Documentation

- [x] `docs/completed/milestones/rev120-gastronomy-management/README.md`
- [x] `docs/project_planning/future_roadmap/01_TICKETING_POS_AND_GASTRO_ROADMAP.md` umbrella F-035
- [x] `PLAN.md`, `TASKS.md`, `HANDOFF_CHECKLIST.md`

## G. Verification (open — environment has no PHP CLI/Docker on host)

- [ ] `php -l` on all touched PHP files (run inside dev container)
- [ ] Import migration as root + open `?seite=admin_gastro_control` as mgmt
- [ ] Verify Modul-Konfiguration shows 7 routes for `restaurant`
- [ ] `bash dev_and_test/tests/smoke.sh` — zero new failures
- [ ] `python3 dev_and_test/tools_dev/code_audit.py` exits 0

## H. Rev. 121 (F-036) refinements — done

- [x] `gastro_floor.php` (floor helpers moved + elapsed/open_order_count/note/split_count + area labels)
- [x] `gastro_telemetry.php` (telemetry counters)
- [x] table notes + split preparation (POST `table_note`/`table_split`, guarded `split_count`)
- [x] floor area/state quick-filters (GET `area`, `state`)
- [x] KDS elapsed/aging/rush (`kds_rush` API, UI badges + ⚡ button)
- [x] BarPreorder aging badge
- [x] inventory `ingredient_count` + `margin_warning` + `low_margin_count`
- [x] stock severity critical/low + POS `stock_warnings`
- [x] telemetry strip in the floor header
- [x] `rev121_gastro_refinements.sql` + cinehausdb.sql block
- [x] Sim: `gastro_sim_runner.php` (+ lib/scenarios/json) — table life cycle, KDS orders, inventory depletion, env-guarded CLI
- [x] Docs: `docs/completed/milestones/rev121-gastro-refinements/README.md` + roadmap F-036

### Rev. 121 verification (open)
- [ ] `php -l` on all new/changed PHP files (dev container)
- [ ] run `gastro_sim_runner.php` scenarios in dev
- [ ] smoke + code_audit

---

# HANDOFF_CHECKLIST — Rev. 120 (F-035) Gastronomie Management Control Center

> Run top-to-bottom inside the dev container (host shell has no PHP CLI / Docker in the
> 2026-12-31 session). Every command is non-destructive except the root SQL import.

## 1. Syntax gate

```bash
# from the repo root — list the Rev. 120 files
php -l app/modules/restaurant/includes/gastro_control.php
php -l app/modules/restaurant/includes/gastro_kds.php
php -l app/modules/restaurant/controllers/gastro_control.php
php -l app/modules/restaurant/controllers/gastro_kds_api.php
php -l app/modules/restaurant/controllers/gastro_inventory_api.php
php -l app/modules/restaurant/controllers/gastro_pos_handoff_api.php
php -l app/modules/restaurant/views/gastro_control.php
php -l app/modules/restaurant/views/_gastro_floor.php
php -l app/modules/restaurant/views/_gastro_kds.php
php -l app/modules/restaurant/views/_gastro_inventory.php
php -l app/modules/restaurant/views/_gastro_preorders.php
php -l app/modules/restaurant/views/_gastro_script.php
php -l app/pages/admin_gastro_control.php
php -l app/pages/gastro_kds_api.php
php -l app/pages/gastro_inventory_api.php
php -l app/pages/gastro_pos_handoff_api.php
php -l app/core/router/seite_enum.php
php -l app/core/router/route_metadata.php
php -l app/core/router/dispatch.php
php -l app/core/auth/rbac_map.php
php -l app/modules/route_map.php
php -l app/includes/service_launcher.php
php -l app/controllers/admin_pos.php
```

## 2. Database import (root only)

```bash
# quick-dev stack (db container cinemagsys-quick-db)
docker exec -i cinemagsys-quick-db mariadb -uroot -p"$KINO_DB_ROOT_PASS" \
  cinemagsys < database/migrations/rev120_gastro_control.sql

# full dev stack (db container cinemagsys-db)
docker exec -i cinemagsys-db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" cinemagsys' \
  < database/migrations/rev120_gastro_control.sql
```

Expected: `rev120_gastro_control.sql OK` status row; `gastro_orders`, `gastro_recipes`,
`gastro_stock` exist; `table_reservations.table_state`, `bar_preorders.pickup_code`,
`menu_items.cost_price/margin_pct` exist.

## 3. Functional checks (logged in as mgmt)

| # | Check | Expected |
|---|---|---|
| 1 | Open `?seite=admin_gastro_control` | Page renders in Management Center shell, 4 tabs |
| 2 | Management Center → System → Modul-Konfiguration | `restaurant` shows **7** routes, version `1.1.0` |
| 3 | Services & Launcher → Interne Dienste & Apps | NO "Gastronomie Management" tile (removed per client order 2026-12-31) |
| 4 | Deactivate `restaurant` module | `admin_gastro_control` + API routes → 404 (nav entry hidden) |
| 5 | Deactivate `bar` module | Pickup tab shows notice; page/KDS/inventory still work |
| 6 | KDS: create order, transition `new → preparing → ready → bumped`, `ready → recalled` | Each step persists + audit row |
| 7 | Inventory: save recipe line + stock row | Margin % updates, low-stock alert fires when `current_qty <= threshold_low` |
| 8 | Floor: table state select (migrated DB) | `table_state` updates, badge changes |
| 9 | POS handoff button on occupied/billing table | JSON `ok:true` + redirect to `admin_pos` with `gastro_basket` |
| 10 | POS snack sale (standalone + ticket+snack) with restaurant active | New `gastro_orders` row `takeaway/new` appears in KDS |
| 11 | Same POS snack sale with restaurant inactive | No `gastro_orders` insert, no error |
| 12 | `GET ?seite=gastro_kds_api&aktion=list` without `gastro.manage` | 403 |

## 4. Regression

```bash
python3 dev_and_test/tools_dev/code_audit.py     # must exit 0
bash dev_and_test/tests/smoke.sh http://localhost:8081   # zero new failures
```

## 5. Known notes

- Host shell (2026-12-31) had no `php`, no `docker` → syntax gate + functional checks are
  **UNVERIFIED** until run in the dev container.
- `gastro_stock` upsert relies on the unique key `uq_gastro_stock_ingredient`.
- `table_state` stays optional: without the migration the floor falls back to
  `requested → reserved`, `confirmed → occupied` and the state select shows a migration hint.

---

# Rev. 121 (F-036) — Refinements & Dev/Test simulation checklist

## 6. Syntax (new/changed)

```bash
php -l app/modules/restaurant/includes/gastro_floor.php
php -l app/modules/restaurant/includes/gastro_telemetry.php
php -l app/modules/restaurant/includes/gastro_control.php
php -l app/modules/restaurant/includes/gastro_kds.php
php -l app/modules/restaurant/controllers/gastro_control.php
php -l app/modules/restaurant/controllers/gastro_kds_api.php
php -l app/modules/restaurant/controllers/gastro_inventory_api.php
php -l app/modules/restaurant/controllers/gastro_pos_handoff_api.php
php -l app/modules/restaurant/views/_gastro_floor.php
php -l app/modules/restaurant/views/_gastro_kds.php
php -l app/modules/restaurant/views/_gastro_inventory.php
php -l app/modules/restaurant/views/_gastro_preorders.php
php -l app/modules/restaurant/views/_gastro_script.php
php -l dev_and_test/simulations/gastro_sim_runner.php
php -l dev_and_test/simulations/gastro_sim_lib.php
php -l dev_and_test/simulations/gastro_sim_scenarios.php
```

## 7. Migration (root only)

```bash
docker exec -i cinemagsys-quick-db mariadb -uroot -p"$KINO_DB_ROOT_PASS" \
  cinemagsys < database/migrations/rev121_gastro_refinements.sql
```

Expected: `rev121_gastro_refinements.sql OK`; `table_reservations.split_count` exists;
indexes `idx_gastro_orders_status_priority` + `idx_table_res_slot_status` exist.

## 8. Functional checks (mgmt session)

| # | Check | Expected |
|---|---|---|
| 1 | Floor `?area=bar`, `?state=occupied` | filtered cards, filter pills highlighted |
| 2 | Table note + split set | persisted, audit rows `gastro_table_note` / `gastro_table_split` |
| 3 | KDS rush button | order jumps to priority 99, red border, audit `gastro_kds_rush` |
| 4 | KDS elapsed badge / aging | amber badge when `is_aging` |
| 5 | Inventory margin < 30 % | error-coloured margin badge + Low-Margin + header count |
| 6 | Stock alerts | severity column critical/low |
| 7 | POS handoff with low-stock recipe ingredient | response contains `stock_warnings[]` |
| 8 | Telemetry strip | live table/KDS/preorder/low-stock counters |

## 9. Simulation (Dev/Test only, no container)

```bash
php dev_and_test/simulations/gastro_sim_runner.php --help
php dev_and_test/simulations/gastro_sim_runner.php --scenario=table_lifecycle --count=6
php dev_and_test/simulations/gastro_sim_runner.php --scenario=kds_orders --count=8
php dev_and_test/simulations/gastro_sim_runner.php --scenario=inventory_depletion --count=6
APP_ENV=production php dev_and_test/simulations/gastro_sim_runner.php --all   # must exit 2
```