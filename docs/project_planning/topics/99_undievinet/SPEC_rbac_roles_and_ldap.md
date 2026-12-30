# SPEC_rbac_roles_and_ldap.md — Extended RBAC Roles & LDAP Sync (Rev. 71)

> **Baseline:** 2026-12-22 · **Wave:** Rev. 71 · **Language:** English · **Tier:** T3
> **Anchors:** `app/includes/auth.php` (`hat_recht`, `seiten_recht_map`, `rechte_laden`),
> `PersonalRolle` / `RolleRecht` / `MitarbeiterRolle` tables.
> **Status:** PLAN — specification approved in Plan Mode, implementation in Act Mode.

## 1. Goal

Expand the existing 3-role hierarchy (`kunde` ⊂ `mitarbeiter` ⊂ `mgmt` + RBAC
permissions) into a complete cinema-staff role set, enforced server-side across all
UI routes, POS, Gate Scanner, admin panels, APIs and external integrations — plus
LDAP group → role synchronisation.

The role hierarchy and `mgmt` short-circuit stay unchanged (R-1..R-4 in `auth.php`).
All new roles are additive: they grant permissions to `mitarbeiter` accounts and never
alter the existing fallback paths.

## 2. Role catalogue — RECONCILED with the real schema (Rev. 71)

The schema already seeds 8 employee roles (`PersonalRolle` IDs 1–8, `cinehausdb.sql`
Rev. 39/45). The target personas map onto those existing roles — **no duplicate
roles are created**; the wave only adds permission bindings:

| Target persona | Existing role (`ID_Rolle` · `Schluessel`) |
|---|---|
| Theater Technical Director | 6 · `projectionists` (Vorführung/Technik) |
| Shift Lead | 1 · `theater_management` + 3 · `box_office` |
| Cashier/POS | 3 · `box_office` (Kasse) — already holds `pos.use` |
| Usher/Gate Scanner | 4 · `admission` (Einlass) |
| Concession Staff | 5 · `concessions_bar` (Bar & Snacks) |
| B2B/Event Manager | 7 · `marketing_events` |
| External Auditor | 8 · `accounting` (Buchhaltung) — read-only via `auditor.readonly` |
| Admin/Management | `Benutzer.Rolle = 'mgmt'` (global-admin short-circuit, no role row) |

`cinema_control` stays **mgmt-only by design**: it is deliberately NOT bound to
any `RolleRecht` row (same pattern as `system.manage` / `api.manage`).

## 3. Permission catalogue — implemented bindings (Rev. 71 SQL block)

Seeded with `INSERT IGNORE INTO RolleRecht` in the single guarded `cinehausdb.sql`:

| Permission key | Bound role IDs (implemented) | Guards |
|---|---|---|
| `cinema_control` | none — mgmt-only (short-circuit) | `?seite=cinema_control`, control API |
| `hardware.manage` | 1 theater_management, 6 projectionists | hardware bridge actions |
| `chaos.inject` | 6 projectionists | Sim Deck chaos/load/override |
| `emergency.trigger` | 1, 6 | evacuation, compensation |
| `shift.handover` | 1 theatre_management, 3 box_office | handover logbook write |
| `concessions.use` | 3 box_office, 5 concessions_bar | POS snack-only subset |
| `b2b.manage` | 7 marketing_events | group bookings, external links |
| `auditor.readonly` | 8 accounting | read-only mode via `darf_schreiben()` |
| `tickets.scan` (exists) | 4 admission (newly bound) | `admin_scan` gate queue |
| `pos.use` (exists) | 3 box_office | POS |
| `pos.manage` (exists) | (unchanged) | POS config, Z-report, register close |

All new keys are added to `seiten_recht_map()`; unmapped `admin_*` routes stay
fail-closed via `route_guard()`. `darf_schreiben()` (`auth.php`, Rev. 71) returns
false for `auditor.readonly` holders so write handlers can veto POSTs with 403.

## 4. `seiten_recht_map()` additions

| Route | Permission |
|---|---|
| `cinema_control` | `cinema_control` |
| `admin_scan` (exists) | `tickets.scan` (unchanged; now also usher_scanner) |
| `admin_pos` (exists) | `pos.use` (unchanged; concession subset check `concessions.use`) |
| `admin_accounting` (exists) | `accounting.view` |
| `admin_external_links` (exists) | `links.manage` / `b2b.manage` alias |

Read-only auditor: routes are the existing read pages; the controller checks
`hat_recht('auditor.readonly')` → render-only mode (POST forms hidden + server rejects
writes with 403). No new routes required.

## 5. Enforcement points (audit of existing gates)

| Area | Gate | Change |
|---|---|---|
| Front controller | `route_guard()` | picks up new `seiten_recht_map()` entries automatically |
| POS | `requireRecht('pos.use')` + controller | concession subset checks `concessions.use` for snack-only mode |
| Gate Scanner | `requireRecht('tickets.scan')` | add usher_scanner role grant |
| Admin panels | `requireRecht(...)` per route | unchanged; auditor read-only guard in write handlers |
| REST API v1/v2 | `requireRecht(...)` per endpoint | auditor → read endpoints allowed, write → 403 |
| Cinema Control | `requireRecht('cinema_control')` | see `SPEC_cinema_control_center.md` §2 |
| External integrations | `integration_guard()` + permission | B2B/ERP write actions require `b2b.manage` |
| Management nav | `hat_recht()` filter | new entries hidden unless permitted |

## 6. LDAP group → role sync

- LDAP DN base: `ou=groups,dc=cinehaus,dc=local`; group `cn=<role>` maps to
  `PersonalRolle.Schluessel`.
- New CLI: `dev_and_test/tes_seed/ldap_sync_roles.php` — reads LDAP groups via existing
  `app/includes/ldap_client.php` (returns `['ok','data','error']`, never throws),
  resolves members, and writes `MitarbeiterRolle` idempotently
  (`INSERT … ON DUPLICATE KEY UPDATE`, delete removed).
- Runs only when `integration_enabled('ldap')`; otherwise no-op with log line.
- Never creates `Benutzer` rows from LDAP in this slice (existing accounts are matched
  by email/uid); unmatched DNs are logged for review.
- LDIF template additions in `dev_and_test/docker_containers/ldap/templates/` for the eight
  groups above (rendered by `bin/ldap-render.sh`).

## 7. Files

| Path | Purpose |
|---|---|
| `app/sql/cinehausdb.sql` | guarded role/permission seed block |
| `app/includes/auth.php` | `seiten_recht_map()` entries; helper `darf_schreiben()` for auditor |
| `dev_and_test/tes_seed/ldap_sync_roles.php` | LDAP → `MitarbeiterRolle` sync (new) |
| `dev_and_test/docker_containers/ldap/templates/` | group LDIF template(s) |
| `app/includes/admin_nav.php` | nav filtering by new permissions |
| `dev_and_test/tests/rbac_matrix.csv` | role → route expectation rows |
| `dev_and_test/tests/test_rev71_rbac_static.py` | static wiring tests (new) |

## 8. Acceptance criteria

- AC1: New roles + permissions seeded idempotently (re-run = no change).
- AC2: `mgmt` still short-circuits all permissions (`hat_recht()` unchanged).
- AC3: Each role can reach exactly its mapped routes; forbidden routes → 403
  (verified in `rbac_matrix.csv` + `test_rev71_rbac_static.py`).
- AC4: Auditor write POSTs → 403; read pages → 200.
- AC5: LDAP sync is a no-op when `integration_enabled('ldap')` is false; idempotent
  when true (mocked in unit test).
- AC6: `php -l` clean; `code_audit.py` exits 0.

## 9. Risks

- LDAP group membership changes are not live-pushed — sync is CLI/cron driven
  (documented operator step); no new daemon dependency.
- Auditor read-only relies on controller-level write guards, not route removal;
  each write handler must call `darf_schreiben()` (audited in the wiring test).
