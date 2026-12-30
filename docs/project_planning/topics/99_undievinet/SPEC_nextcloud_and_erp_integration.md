# SPEC_nextcloud_and_erp_integration.md — Nextcloud & ERP Integration (Rev. 72 · Master Index)

> **Baseline:** 2026-12-22 · **Wave:** Rev. 72 · **Language:** English · **Tier:** T3
> **Anchors:** `app/includes/nextcloud_client.php`, `dev_and_test/docker_containers/bin/nc-provision.sh`,
> `docker-compose.yml` (nextcloud profile, Rev. 51), `integrations.json`.
> **Status:** PLAN — specification approved in Plan Mode, implementation in Act Mode.
> **Scope:** DOCUMENTATION ONLY — no source code, migrations, seed scripts or runtime logic.

This is the **master index**. Detailed behaviour lives in the five sub-specs below; this
file holds the shared goal, the cross-cutting acceptance criteria, the file map and the
risk register only. Keep each file under the 350-line cap (`AGENTS.md` §2d).

## 1. Goal

Provision Nextcloud with role/department folder trees, RBAC permission mappings, seeded
documents (shift plans, distributor reports, Z-Bons, cue sheets, contracts) and shared
calendars synced with CINEHAUS showtimes/events — plus an ERP stack (Dolibarr, Invoice
Ninja, Inkvoice) on MariaDB seeded with customers, snack items and invoices. On top of the
Rev. 71 baseline this wave adds **event-scoped group/folder provisioning at 1,000+ scale**,
**bi-directional Nextcloud planning (CalDAV + Deck/Tasks)**, an **event lifecycle state
machine (ANNOUNCED → ACTIVE → COMPLETED)** and a **bi-directional ERP sync** for master
data, employee time tracking and costs, plus a **2,000-record test-data blueprint**.

## 2. Sub-spec index

| # | Sub-spec | Covers |
|---|---|---|
| 2.1 | [SPEC_nc_group_folder_provisioning.md](SPEC_nc_group_folder_provisioning.md) | 1,000+ groups/group folders, mandatory workspace subfolders, RBAC mapping, naming, OCS/Group-Folders API mechanics, idempotency, rate-limit handling |
| 2.2 | [SPEC_nc_planning_calendar_deck.md](SPEC_nc_planning_calendar_deck.md) | CalDAV shared calendars, Deck/Tasks boards, planning-file & shift-roster sync, conflict resolution |
| 2.3 | [SPEC_event_lifecycle_state_machine.md](SPEC_event_lifecycle_state_machine.md) | ANNOUNCED / ACTIVE / COMPLETED states, transition triggers, archiving locks, SaaS↔NC↔ERP status sync |
| 2.4 | [SPEC_erp_bidirectional_integration.md](SPEC_erp_bidirectional_integration.md) | Master-data sync (`Stammdaten`), employee time tracking (`Mitarbeiterzeiterfassung`), cost & financial sync (`Kosten`) |
| 2.5 | [SPEC_test_data_blueprint_2000.md](SPEC_test_data_blueprint_2000.md) | Deterministic 2,000-record seed blueprint for bulk-sync, pagination, throttling & error-recovery validation |

## 3. Baseline (Rev. 71) retained

- Department folder tree (`/CINEHAUS/Management|Admin|Staff|Accounting|Technical`) and the
  six staff groups remain valid as the **global** layer — see sub-spec 2.1 §3 for the
  coexistence with event-scoped workspaces.
- Group ↔ folder mapping (`mgmt` → `cinehaus-mgmt`, `shift_lead` → `cinehaus-shift-lead`,
  `theater_director` → `cinehaus-technical`, `cashier`/`box_office` → `cinehaus-pos`,
  `b2b_event_mgr` → `cinehaus-b2b`, `external_auditor` → `cinehaus-auditor`) — full matrix in
  sub-spec 2.1 §4.
- Seeded documents (fictional, no secrets): `Staff/shift_plan_<week>.pdf`,
  `Management/distributor_report_<month>.csv`, `Accounting/z_bons_<date>.txt`,
  `Accounting/dsfinvk_export_sample.csv`, `Technical/cue_sheet_<event>.md`,
  `Management/contracts/<partner>_contract.md`.
- Calendars `CINEHAUS Showtimes` (from `Auffuehrung`) and `CINEHAUS Events` (special
  screenings, group bookings, cue-point events) — extended sync in sub-spec 2.2.
- ERP stack: Dolibarr (`:8092`), Invoice Ninja (`:8093`), Inkvoice (`:8094`) — each on its
  own DB on the existing `db` container; first boot via idempotent `erp-provision.sh`.
- Seeded master data (B2B customers, snack items, invoices, payment payouts) — extended
  bi-directional sync in sub-spec 2.4.

## 4. Files (updated map)

| Path | Purpose | Spec |
|---|---|---|
| `dev_and_test/docker_containers/bin/nc-provision-extended.sh` | folder tree, groups, documents | 2.1 |
| `dev_and_test/docker_containers/bin/nc-provision-bulk.sh` | bulk 1,000+ group/folder provisioning (new) | 2.1 |
| `dev_and_test/tes_seed/nc_calendar_sync.php` | showtime/event → .ics / CalDAV sync (new) | 2.2 |
| `dev_and_test/tes_seed/nc_deck_sync.php` | event → Deck board / tasks provisioning (new) | 2.2 |
| `app/includes/erp_client.php` | shared ERP REST client contract (new) | 2.4 |
| `dev_and_test/tes_seed/erp_sync.php` | one-shot CINEHAUS ↔ ERP push/pull (new) | 2.4 |
| `dev_and_test/docker_containers/bin/erp-provision.sh` | ERP first-boot seeding (new) | 2.4 |
| `dev_and_test/docker_containers/docker-compose.yml` | `erp` profile services | 2.4 |
| `integrations.json` | `erp_*`, `nc_calendar_sync`, `nc_deck_sync`, `nc_bulk_provision` flags | 2.1–2.4 |

## 5. Cross-cutting acceptance criteria

- AC1: Provisioning of ≥1,000 event-scoped groups/folders succeeds idempotently; each
  workspace contains the five mandatory subfolders (`01_Planning` … `05_Staff_Assignments`).
- AC2: Lifecycle transitions (`ANNOUNCED → ACTIVE → COMPLETED`) fire all linked Nextcloud
  and ERP actions; `COMPLETED` locks the workspace read-only and archives it.
- AC3: CalDAV calendars and Deck boards are created/updated per event phase; re-run is
  idempotent; edits reconcile per the conflict rules in sub-spec 2.2.
- AC4: Master data, time tracking and costs sync **bi-directionally** with the ERP,
  keyed by stable IDs (`mit Schlüssel`), with a documented conflict-resolution rule.
- AC5: The 2,000-record blueprint in sub-spec 2.5 is reproducible (fixed seeds/ID bands)
  and validates pagination, throttling and error recovery.
- AC6: All new CLIs are no-ops when their integration flag is OFF (never throw).
- AC7: `bash -n` / `php -l` clean; `code_audit.py` exits 0.

## 6. Risks (consolidated)

- Nextcloud `occ`/OCS/CalDAV API access from a shell script requires the admin user in
  `.env` (generated by `nc-provision.sh`); documented operator step. Bulk 1,000+ runs must
  honour server-side rate limits — see sub-spec 2.1 §7.
- Third-party ERP images may drift (`:latest`): pin where possible + document exceptions;
  seeding is idempotent so re-runs are safe.
- Bi-directional sync can conflict; every entity carries an `erp_id`/`nc_id`/`saas_id`
  key mapping and a last-writer/authoritative-source rule (sub-specs 2.3, 2.4).
- No secrets in docs; ERP admin passwords live only in `dev_and_test/docker_containers/.env`.

## 7. Linked specs

- `SPEC_rbac_roles_and_ldap.md` §6 — LDAP group sync driving the Nextcloud groups.
- `docs/architecture/guidelines/ARCHITECTURE.md` — stack & flows (single-tenant, no framework).
- `dev_and_test/docker_containers/integrations.json` — integration flag contract.
