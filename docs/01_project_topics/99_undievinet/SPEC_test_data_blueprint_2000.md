# SPEC_test_data_blueprint_2000.md — Deterministic 2,000-Record Test-Data Blueprint (Spec Only)

> **Parent:** [SPEC_nextcloud_and_erp_integration.md](./SPEC_nextcloud_and_erp_integration.md) (§2.5)
> **Wave:** Rev. 72 · **Language:** English · **Tier:** T3
> **Status:** PLAN — specification only (no seed script, **no code** in this wave).
> **Anchors:** `dev_and_test/docker_containers/bin/nc-provision-bulk.sh`,
> `app/cli/erp_sync.php`, `integrations.json`.

## 1. Goal & determinism

Describe how a **reproducible 2,000-record test dataset** is structured across all
integrated entities so later implementation can validate bulk-sync performance, pagination,
API throttling and error recovery. The blueprint is deterministic: the same seed always
produces the same records and IDs.

- **Fixed seed** — a single integer seed (`SEED=20261222`) drives every pseudo-random
  choice (names, dates, amounts); no `random()` without seeding.
- **Fixed ID bands** — each entity type gets a non-overlapping numeric band so generated
  rows never collide with real/seed data (see §3).
- **Counts are exact** — the allocation in §2 sums to exactly **2,000 primary records**;
  derived artefacts (subfolders, cards) are a fixed multiplier, not extra records.
- **Fictional content only** — no real persons, no secrets, no production PII
  (`AGENTS.md` §2e).

## 2. Entity allocation (sums to 2,000)

| # | Entity | Count | State linkage |
|---|---|---|---|
| 2.1 | Nextcloud workspaces (group + group folder + 5 subfolders) | 1,000 | 300 event (1:1 with events) + 400 project + 300 location/department |
| 2.2 | Events | 300 | `ANNOUNCED` 100 · `ACTIVE` 120 · `COMPLETED` 80 |
| 2.3 | Nextcloud calendars (1 per `ACTIVE`/`COMPLETED` event) | 200 | = 120 + 80 |
| 2.4 | Deck boards (1 per `ACTIVE`/`COMPLETED` event) | 200 | = 120 + 80 |
| 2.5 | Calendar/Deck planning items (sampled VEVENT/card rows) | 120 | subset of 2.3/2.4 |
| 2.6 | Employee profiles (active) | 40 | linked to time tracking |
| 2.7 | Time-tracking entries | 80 | on `ACTIVE`/`COMPLETED` events |
| 2.8 | Cost items (personnel + vendor) | 40 | derived from 2.7 + vendor invoices |
| 2.9 | Mock documents (templates/invoices/emails) | 20 | in `01_Planning`/`03_…`/`04_…` |
| | **Total** | **2,000** | |

Checked: 1000 + 300 + 200 + 200 + 120 + 40 + 80 + 40 + 20 = **2,000**.

Derived (not counted): 1,000 × 5 = **5,000 mandatory subfolders**; Deck default stacks
(5 per board) = 1,000 stacks.

## 3. ID bands & determinism rules

| Entity | ID band (example) | Format |
|---|---|---|
| Event | `900000–900299` | 6-digit `evt-900123` |
| Workspace key | derived | `cinehaus-evt-900123` / `cinehaus-proj-9xxx` |
| Employee | `910000–910039` | 6-digit, `emp_erp_id` mirrored |
| Cost center | `evt-900123` | reuses event key |
| Time-tracking entry | `920000+` | 6-digit |
| Cost item | `930000+` | 6-digit |
| Mock document | `940000+` | filename suffix |
| Calendar / Deck board | deterministic id | `cal-<key>` / `deck-<key>` |

Rules:
- Bands sit **above** the existing seed/synthetic bands so they never overlap (coordinate
  with the fixed ID bands of `seed_all.php` when implementing; this spec only reserves a
  dedicated high band for tests).
- Every generated entity derives from the seed + its index → same index = same values.
- All foreign keys resolve inside the dataset (links 2.2→2.1, 2.6→2.7→2.8).

## 4. Nextcloud workspaces (1,000)

| Scope | Count | Key pattern | Purpose |
|---|---|---|---|
| `evt` (event workspace) | 300 | `cinehaus-evt-900xxx` | 1:1 with the 300 events |
| `proj` (project workspace) | 400 | `cinehaus-proj-90xx` | scale stress, no event link |
| `loc` / `dept` | 300 | `cinehaus-loc-01…` / `cinehaus-dept-…` | global-layer coverage |

- Each workspace = 1 group + 1 group folder + the 5 mandatory subfolders
  (`01_Planning` … `05_Staff_Assignments`) → 1,000 groups, 1,000 folders, 5,000 subfolders.
- Permission masks follow [SPEC_nc_group_folder_provisioning.md](./SPEC_nc_group_folder_provisioning.md) §5.
- Bulk validation: a single provisioning run must handle all 1,000 with batching (50/chunk),
  checkpoint/resume and `429`/`503` backoff.

## 5. Events (300)

| State | Count | Nextcloud side-effects expected |
|---|---|---|
| `ANNOUNCED` | 100 | workspace only (no calendar/Deck) |
| `ACTIVE` | 120 | + calendar `cal-<key>` + Deck `deck-<key>` + shift VEVENTs |
| `COMPLETED` | 80 | + read-only lock + Archived cards + settlement markers |

- Events carry deterministic title/date/location/staff lists; a subset of `ACTIVE`
  events is driven through a `COMPLETED` transition during the test to exercise the state
  machine (see [SPEC_event_lifecycle_state_machine.md](./SPEC_event_lifecycle_state_machine.md)).
- State ratio validates that per-phase triggers fire for the right subset only.

## 6. Calendar / Deck planning items (200 calendars + 200 boards, 120 sampled items)

- **Calendars**: 200 = 120 `ACTIVE` + 80 `COMPLETED`; each has the shared group calendar
  `cal-<key>` plus shift/setup/teardown/availability VEVENTs per §2–§3 of
  [SPEC_nc_planning_calendar_deck.md](./SPEC_nc_planning_calendar_deck.md).
- **Deck boards**: 200 boards `deck-<key>`; each seeded with default stacks
  (`Backlog`, `Planning`, `In Progress`, `Review`, `Done`) and `Archive` on `COMPLETED`.
- **Planning items (120 sampled)**: deterministic sample of VEVENTs and Deck cards with
  due dates aligned to event phases; used to test page-through, update and conflict
  reconciliation.
- Idempotency target: re-running calendar/Deck provisioning changes 0 items.

## 7. Employees, time tracking, costs (40 + 80 + 40)

- **Employee profiles (40)**: deterministic names/emails/roles mapped to `emp_erp_id`
  (`910000+`), each linked to a cost center / event workspace.
- **Time-tracking entries (80)**: distributed over `ACTIVE`/`COMPLETED` events; payloads
  follow [SPEC_erp_bidirectional_integration.md](./SPEC_erp_bidirectional_integration.md)
  §3.2 (planned vs. actual, breaks, overtime, `approval_status` mix: pending/approved/
  rejected). Deterministic mix so approval sync is exercised.
- **Cost items (40)**: ~25 personnel-cost lines (derived from approved entries) + ~15
  vendor-invoice items; exercise budget-vs-actual and reconciliation deltas.

## 8. Mock document structures (20)

| Folder | Sample documents (fictional) |
|---|---|
| `01_Planning` | `shift_plan_<evt>.csv`, `checklist_<evt>.md`, `technical_rider.md` |
| `02_Documents_Excel` | `budget_<evt>.csv`, `resource_allocation.csv` |
| `03_Invoices_Confirmations` | `invoice_<n>.pdf` (placeholder), `confirmation_<n>.txt` |
| `04_Email_Correspondence` | `thread_<n>.eml` (mock header only) |
| `05_Staff_Assignments` | `roster_<evt>.csv`, `briefing_<evt>.md` |

- All documents are clearly marked `TEST`/`FICTIONAL`, contain no secrets and no real PII.
- Files are deterministic (fixed names, fixed minimal content) to make diff/idempotency
  checks reproducible.
- A handful of documents deliberately carry a `rev=<n>` marker and an editable field to
  exercise the conflict-resolution path (sub-spec 2.2 §6).

## 9. Validation targets

| Target | How the 2,000 dataset proves it |
|---|---|
| Bulk-sync performance | full provisioning of 1,000 workspaces + 5,000 subfolders completes within the run budget (measure wall-clock; record in the sync report) |
| Pagination | group/folder/calendar/card listings page through all entries (`limit`/`offset`) with no truncation |
| API throttling | injected `429`/`503` responses trigger bounded backoff/retry; run still completes |
| Error recovery | a fixed subset of workspaces is forced to fail → isolated, reported, resumable from checkpoint |
| Idempotency | a second full run creates 0 new entities and 0 new documents |
| Event state machine | right subset of events gets calendar/Deck/lock/settlement per state |
| ERP bi-directional sync | 80 time entries + 40 cost items push/pull, approvals reconcile, conflicts logged |

## 10. Acceptance criteria

- AC1: The dataset is reproducible from one seed and yields exactly 2,000 primary records
  in the §2 allocation.
- AC2: All ID bands are non-overlapping with existing seed data and all foreign keys
  resolve.
- AC3: The §9 validation targets are observable and recorded in a sync report.
- AC4: No secrets, no real PII; every document/entity is fictional/test-marked.
- AC5: This blueprint contains **no code**; implementation is a later Act-Mode wave.

## 11. References

- Parent spec: [SPEC_nextcloud_and_erp_integration.md](./SPEC_nextcloud_and_erp_integration.md)
- Provisioning: [SPEC_nc_group_folder_provisioning.md](./SPEC_nc_group_folder_provisioning.md)
- Planning: [SPEC_nc_planning_calendar_deck.md](./SPEC_nc_planning_calendar_deck.md)
- State machine: [SPEC_event_lifecycle_state_machine.md](./SPEC_event_lifecycle_state_machine.md)
- ERP sync: [SPEC_erp_bidirectional_integration.md](./SPEC_erp_bidirectional_integration.md)
