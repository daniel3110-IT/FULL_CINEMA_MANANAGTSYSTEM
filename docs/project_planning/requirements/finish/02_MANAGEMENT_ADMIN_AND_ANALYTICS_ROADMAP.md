# Future Roadmap 02 — Management, Admin & Analytics (F-035 … F-069)

> Part of the Phase I future roadmap (6 files, 200 specs) · 2026-12-30 · English only
> Scope: Management Center :8098 — navigation, KPIs, operations consoles, admin UX framework
> Legend: Prio P1 next wave · P2 near-term · P3 later — Effort S (<1 slice) · M (1–2 slices) · L (epic)

| ID | Feature | Scope (1-line spec) | Area | Perm | Prio | Effort |
|---|---|---|---|---|---|---|
| F-035 | Unified management nav | Max 7 groups, permission-gated, router-owned active state, command palette (Ctrl+K) | Mgmt shell | mgmt | P1 | M |
| F-036 | Live KPI board | Today: revenue, tickets sold, occupancy %, open drawer, webhook failures — live SQL | Mgmt start | mgmt | P1 | M |
| F-037 | KPI drilldown | Click KPI → per-hall / per-film / per-hour breakdown table | Mgmt | mgmt | P2 | M |
| F-038 | Shift & cash-close console | Re-build of Rev. 57 removed shifts: open/close, float, variances, sign-off | Mgmt | shifts.manage | P1 | L |
| F-039 | Schedule drag&drop grid | Week grid with hall lanes; drag screenings, resize, copy week | Mgmt schedule | schedule.manage | P1 | L |
| F-040 | Bulk scheduling templates | Apply weekly time-slot templates to date ranges | Mgmt schedule | schedule.manage | P2 | M |
| F-041 | Conflict detector | Warn on hall overlap, format mismatch, staffing gaps before save | Mgmt schedule | schedule.manage | P2 | S |
| F-042 | Pricing simulator | What-if calculator: base price + rule chain preview for any date/time | Mgmt pricing | pricing.manage | P1 | S |
| F-043 | Pricing rule versioning | Version history + one-click rollback per rule set | Mgmt pricing | pricing.manage | P3 | M |
| F-044 | Reservation timeline | Per-screening timeline of bookings, holds, cancellations | Mgmt reservations | reservations.manage | P2 | M |
| F-045 | Refund/cancel center | Queue with reason codes, state machine, refund trigger to payment layer | Mgmt | reservations.manage | P1 | M |
| F-046 | Shift planner | Roster grid from `employee_availability` + leave requests | Mgmt staff | employees.manage | P2 | L |
| F-047 | Time tracking review | Weekly approval view + payroll export hook | Mgmt staff | employees.manage | P2 | M |
| F-048 | Container & Sim Control Center | Start/stop bundles, group events ≤10 functions, live state from `sim_state.json` | Mgmt infra | sim.manage | P1 | L |
| F-049 | Simulation budget editor | Edit `controller.max_events_per_cycle`, profiles, auto-stop timers | Mgmt infra | sim.manage | P1 | S |
| F-050 | Container health dashboard | Health chips + root-cause hints (e.g. probe path, exit code) | Mgmt infra | sim.manage | P1 | M |
| F-051 | Device ops console | Pair/revoke POS + display devices, token rotation, last-seen map | Mgmt devices | devices.manage | P1 | M |
| F-052 | Audit log explorer | Filter by action/object/user/date; CSV export; retention note | Mgmt system | system.manage | P2 | S |
| F-053 | Toast + error boundary kit | Standard toasts and panel-level error boundaries on all admin pages | Admin UI | mgmt | P1 | S |
| F-054 | Skeleton loader kit | Async panels paint skeletons within 100 ms (tokens only) | Admin UI | mgmt | P1 | S |
| F-055 | Standard table component | Sort/filter/paginate/export, sticky header, empty state, row actions | Admin UI | mgmt | P1 | M |
| F-056 | Standard form component | Inline validation, draft restore, CSRF-protected submits | Admin UI | mgmt | P1 | M |
| F-057 | Dashboard personalization | Per-user widget order + hide/show persisted in preferences | Mgmt start | mgmt | P3 | M |
| F-058 | RBAC matrix editor | LDAP role groups ↔ permission map editor with diff preview | Mgmt IAM | iam.manage | P2 | M |
| F-059 | Staff account lifecycle | Provision/deactivate via LDAP + Authentik hooks, audit trail | Mgmt IAM | employees.manage | P2 | M |
| F-060 | Loyalty tier editor UX | Redesign `admin_loyalty_tiers` with reward catalog side-by-side | Mgmt loyalty | loyalty.manage | P2 | S |
| F-061 | Voucher campaign manager | Bulk generate, expiry windows, redemption stats | Mgmt vouchers | vouchers.manage | P2 | M |
| F-062 | Webhook queue monitor | Retry, dead-letter view, replay single event | Mgmt webhooks | webhooks.manage | P2 | S |
| F-063 | API token manager | Scoped tokens, rate stats, last-used, revoke | Mgmt API | api.manage | P2 | M |
| F-064 | Accounting export hub | DATEV / DSFinV-K / SEPA export buttons with validation report | Mgmt accounting | finance.manage | P2 | M |
| F-065 | Announcement composer | Publish notices to foyer screens + site banner with TTL | Mgmt content | content.manage | P3 | S |
| F-066 | Global admin search | Search films, members, reservations, invoices from topbar | Mgmt | mgmt | P2 | L |
| F-067 | DE/EN coverage dashboard | Missing `__t()` keys + untranslated content pairs | Mgmt i18n | mgmt | P2 | S |
| F-068 | Responsive admin drawer | Sidebar collapses to drawer < 1024px; tables become card rows < 640px | Admin UI | mgmt | P1 | M |
| F-069 | Hall & venue manager | Dynamic CRUD for halls/lounges/venues, capacities, tech capabilities (2D/3D/IMAX/Atmos), cleaning buffers, active/maintenance/archived states; zero hardcoded dev halls | Mgmt schedule | halls.manage | P1 | M |

## Delivery guardrails
- F-038 (shift console) is a Rev. 57 re-build: it ships as a new slice on the current English schema (`shifts` table naming TBD by schema review, F-146/F-147).
- KPI widgets must compute live SQL (proof in `output_test/tefeanalys/REAL_VS_FAKE_DATA_AUDIT.md`); no hardcoded numbers.
- Navigation follows `blueprints/frontend/admin-shell-panel.md`: router owns shell state, single `<h1>`, ≤7 items per group, permission-filtered server-side.
- All admin UI redesigns strictly preserve the existing brand palette (`--ch-*` tokens, see `BLUEPRINT_MANAGEMENT_AND_ADMIN.md` §1).

## F-069 dependency role (binding)
- **F-039 (schedule drag&drop grid)** consumes the DB `halls` lanes: `WHERE status IN ('active','maintenance') ORDER BY sort_order` — zero fixed lane counts; `default_cleaning_buffer_minutes` is appended to every runtime/overlap calculation; maintenance blocks new bookings.
- **F-041 (conflict detector)** consumes `capabilities` (format compatibility), `status` (maintenance/archived warnings) and `default_cleaning_buffer_minutes`; structured conflicts are exposed by `hall_check_conflicts()` (`app/includes/hall_manager.php`).
- **F-036 (live KPI board)** consumes `SUM(total_capacity) WHERE status='active'` as the occupancy denominator via `hall_total_active_capacity()` — live SQL, zero hardcoded numbers.
- **Two-mode init:** production clean install creates the `halls` table with ZERO rows; demo halls live only in `database/seeds/dev_test/sql/30_seed_halls.sql` (never imported in production).

