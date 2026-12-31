# Completion Report — Rev. F069: Dynamic Hall & Venue Management

> **Roadmap entry:** F-069 | Area: Mgmt schedule | Perm: `halls.manage` | Prio: P1 | Effort: M
> **Dependency role:** prerequisite for F-039 (schedule drag&drop grid lanes),
> F-041 (conflict detector inputs), F-036 (live KPI capacity denominator).
> **Status:** implemented (Act slice, 2026-12-31) · Dev/Test only — production handover by human operator.

## 1. What was built

| Deliverable | Path / Evidence |
|---|---|
| Dynamic halls schema (11 new columns, guarded legacy ALTERs) | `app/sql/cinehausdb.sql` (halls section) |
| Zero hardcoded halls in production schema | `app/sql/cinehausdb.sql` — hall/seats/screenings demo seeds removed |
| Dev/Test seed bundle (9 demo halls + seats + screenings) | `database/seeds/dev_test/sql/30_seed_halls.sql` |
| Seed manifest registration | `database/seeds/dev_test/seed_manifest.json` |
| Hall data-access layer (queries, create/update, conflict checks) | `app/includes/hall_manager.php` |
| Hall CRUD console (create/edit/status/archive/reorder/clone) | `app/controllers/admin_halls.php` · `app/views/admin_halls.php` · `app/pages/admin_halls.php` |
| Permission `halls.manage` + route guard | `app/core/auth/rbac_map.php` (`'admin_halls' => 'halls.manage'`) |
| Route enum + HTML title + admin shell + nav entry | `app/core/router/seite_enum.php` · `route_metadata.php` · `dispatch.php` · `management_nav.php` |
| F-039 dynamic lanes (active + maintenance, by sort_order) | `app/controllers/admin_schedule.php` (hall query) |
| Cleaning buffer in overlap checks (was exact-time only) | `app/controllers/admin_schedule.php` (create action) |
| Cleaning buffer in timeline Gantt (was hardcoded 15 min) | `app/includes/admin_schedule_sections.php` |
| 1-year generator: active halls only + dynamic buffer | `app/includes/schedule_generator.php` |
| Empty state (0 halls) on schedule page → Hall Management | `app/views/admin_schedule.php` |
| Live KPI denominator (F-036) | `app/includes/hall_manager.php` → `hall_total_active_capacity()` |

## 2. Hall & venue data model (F-069)

| Field | Type | Rule |
|---|---|---|
| `hall_id` | bigint PK | auto |
| `name` | varchar(64) | required, 2–64 chars |
| `code` | varchar(32) UNIQUE | slug, `[a-z0-9-]+`, auto-generated when empty |
| `sort_order` | int | exact lane order in F-039 schedule grid |
| `venue_type` | enum | `auditorium` \| `lounge` \| `open_air` \| `studio` \| `custom` |
| `seating_mode` | enum | `assigned_seats` \| `general_admission` |
| `total_capacity` | int > 0 | KPI denominator + conflict context |
| `capabilities` | JSON | `2D`, `3D`, `IMAX`, `Dolby Atmos`, `35mm`, `OV`, `Wheelchair Accessible` |
| `default_cleaning_buffer_minutes` | int >= 0 | default 15; appended after runtime |
| `status` | enum | `active` \| `maintenance` \| `archived` |
| `notes` | text | optional operator notes |
| `created_at` / `updated_at` | datetime | timestamps |

Lifecycle semantics:
- `active` — visible and schedulable in F-039 and public booking channels.
- `maintenance` — visible in admin (warning badge); blocks new screenings; keeps warnings on existing ones.
- `archived` — soft-deleted from active grids; referential integrity preserved for tickets/shifts/invoices/KPIs.

Legacy columns `type`/`formats` are kept in sync on every write (backward compatibility with
seat-map and public pages) and remain readable by the older schedule format validation.

## 3. Two-mode initialization (zero hardcoded halls)

- **Mode A (production clean install):** `app/sql/cinehausdb.sql` creates the `halls` table with
  **zero rows**; the demo hall/seats/screenings seeds were moved out. Legacy databases are upgraded
  in place via guarded `information_schema` ALTERs with an idempotent backfill (only zero/default rows).
- **Mode B (Dev/Test seed bundle):** `database/seeds/dev_test/sql/30_seed_halls.sql` restores the
  Rev. 20 demo dataset (9 colour halls, deterministic seat maps, demo screenings) and is listed in
  `database/seeds/dev_test/seed_manifest.json` (sql order + id band `halls hall_id 1-9`). It is never
  shipped to production (`blueprints/initialization/two-mode-init.md`).
- **Empty states:** with 0 halls configured, the schedule page (`admin_schedule`) renders an
  actionable empty-state banner that links authorized admins (`halls.manage`) to Hall Management.
  The Hall Management page itself renders its own "Create first hall" empty state.

## 4. F-039 / F-041 / F-036 wiring

- F-039 lanes = `SELECT ... FROM halls WHERE status IN ('active','maintenance') ORDER BY sort_order, hall_id`
  (zero fixed lane counts; archived halls never enter the grid).
- Draft screening creation now performs a **buffer-aware overlap check**:
  `[start, start + runtime + hall.default_cleaning_buffer_minutes]` vs. every existing screening of
  that hall/day (exact-time-only conflict detection replaced).
- `hall_check_conflicts()` returns structured conflict entries (`hall_not_found`, `hall_archived`,
  `hall_maintenance`, `format_mismatch`, `time_overlap`) with `severity` — ready for the F-041
  Conflict Detector UI.
- Maintenance halls are blocked for new screenings in the create action.
- F-036 denominator: `hall_total_active_capacity()` = live `SUM(total_capacity) WHERE status='active'`
  (zero hardcoded numbers; returns 0 for a fresh production install).

## 5. Governance, security, audit

- Server-side RBAC on every endpoint: `route_guard()` via `seiten_recht_map()` (`admin_halls` →
  `halls.manage`) **plus** controller `requireRolle('mgmt')` short-circuit; nav visibility is
  permission-gated (`requires: halls.manage` in `management_nav.php`).
- CSRF: every POST verifies `csrf_token()` via `csrf_verify()`.
- Audit trail (append-only `audit_log`, existing `audit()` helper): `create`, `update`,
  `status_change`, `archive`, `reorder`, `clone` — before/after JSON payloads for updates,
  `from → to` for status transitions.
- Admin shell contract: router owns `$panelAktiv`, single `<h1>` (page header suppressed when
  `$inAdminShell` is set), nav group "Programm & Filme" (≤7 groups unchanged).
- UI kit alignment: `--ch-*` tokens only, standard table (sticky header pattern, empty state, row
  actions), inline validation, flash-style feedback via `ch_page_feedback()`.

## 6. Verification

Syntax and structure were verified statically in the sandbox (no PHP binary on the host —
the runtime gate below must run in the Docker stack):

```bash
# Syntax gate (Docker web container)
php -l app/includes/hall_manager.php
php -l app/controllers/admin_halls.php
php -l app/views/admin_halls.php
php -l app/pages/admin_halls.php
php -l app/controllers/admin_schedule.php
php -l app/includes/admin_schedule_sections.php
php -l app/includes/schedule_generator.php

# Full quality gate
bash dev_and_test/tests/quality_gate.sh
python3 dev_and_test/tools_dev/code_audit.py

# Regression
bash dev_and_test/tests/e2e_admin_shell.sh
bash dev_and_test/tests/e2e_rbac.sh
bash dev_and_test/tests/smoke.sh http://localhost:8081
```

Brace-balance and 350-line-cap checks passed for all touched files (largest: 348 lines).

## 7. Rollback

- Re-importing the previous `app/sql/cinehausdb.sql` leaves the new columns in place but harmless
  (nullable/defaulted). To fully revert: drop the F-069 columns (`code`, `venue_type`, `seating_mode`,
  `total_capacity`, `capabilities`, `default_cleaning_buffer_minutes`, `status`, `sort_order`,
  `created_at`, `updated_at`, `notes`, `uq_halls_code`) after restoring the previous schema file;
  move the demo seed block back into the schema file.
- No destructive change was applied: all ALTERs are additive and guarded.

## 8. Open follow-ups (separate roadmap items)

- F-041 Conflict Detector UI consumes `hall_check_conflicts()` (P2).
- F-040 Bulk scheduling templates use `sort_order` lanes (P2).
- F-080 Seat-map builder per venue (new, P1) — `seating_mode = assigned_seats` precondition.
- F-082 Maintenance window scheduler (new, P2) — maintenance status automation by datetime range.
- F-083 Utilization heatmap (new, P2) — live SQL on halls × reservation seats.
- F-084 Hall import/export JSON (new, P2).
- Roadmap updated: `docs/project_planning/future_roadmap/02_MANAGEMENT_ADMIN_AND_ANALYTICS_ROADMAP.md`
  (restored from git + F-069 row: Area: Mgmt schedule | Perm: halls.manage | Prio: P1 | Effort: M,
  plus the "F-069 dependency role (binding)" section for F-039 / F-041 / F-036).

