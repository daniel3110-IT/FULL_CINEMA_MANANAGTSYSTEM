# SPEC_event_lifecycle_state_machine.md — Event Lifecycle State Machine & Nextcloud/ERP Sync

> **Parent:** [SPEC_nextcloud_and_erp_integration.md](SPEC_nextcloud_and_erp_integration.md) (§2.3)
> **Wave:** Rev. 72 · **Language:** English · **Tier:** T3
> **Status:** PLAN — specification only (no code implementation).
> **Anchors:** event model (SaaS), `dev_and_test/tes_seed/nc_deck_sync.php`, `dev_and_test/tes_seed/nc_calendar_sync.php`,
> `dev_and_test/tes_seed/erp_sync.php`, `dev_and_test/docker_containers/bin/nc-provision-bulk.sh`.

## 1. Event states

Every event carries a single deterministic state. Transitions are the only place side
effects (folder/group/calendar/Deck/ERP) are applied.

| State | DE label | Meaning |
|---|---|---|
| `ANNOUNCED` | Angekündigt | Draft & initial inquiry; planning may start, no committed resources |
| `ACTIVE` | Aktuell | In preparation & live execution; full planning, staffing and time tracking active |
| `COMPLETED` | Abgeschlossen | Post-event settlement & archiving; workspace becomes read-only |

Invariants:
- A new event starts in `ANNOUNCED`.
- Valid forward path: `ANNOUNCED → ACTIVE → COMPLETED`.
- `ANNOUNCED → COMPLETED` (cancel/short-circuit) is allowed only with a cancellation
  reason and skips the `ACTIVE`-only provisioning triggers.
- `COMPLETED` is terminal; no transition back to `ACTIVE` without an explicit reopen
  action (operator-only, audited).
- Each transition writes an audit entry (`audit('event_state', ...)`) and is idempotent
  (re-applying the same transition is a no-op).

```
 ANNOUNCED ──activate──▶ ACTIVE ──complete──▶ COMPLETED
     │                                                ▲
     └──────────── cancel/complete (reason) ─────────┘
```

## 2. Transition triggers — overview

| Transition | Nextcloud actions | ERP actions |
|---|---|---|
| (create) → `ANNOUNCED` | create workspace group + group folder + 5 subfolders | register cost center (planned) |
| `ANNOUNCED → ACTIVE` | grant write perms, create calendar + Deck board, seed planning templates, sync shift VEVENTs | sync event/date/location + planned budget, enable time tracking |
| `ACTIVE → COMPLETED` | strip write bits (read-only), archive Deck cards, finalize/settle calendar markers, lock workspace | push actual time tracking, push costs, finalize cost center allocation |
| any → `COMPLETED` (cancel) | archive workspace, mark cancel metadata | close cost center (no further costs) |

## 3. Per-transition detail

### 3.1 Create → ANNOUNCED

- Provision the workspace via sub-spec 2.1 (group `<key>`, group folder, five mandatory
  subfolders). Idempotent: if the workspace exists, reuse it.
- Register a cost center / planned-budget shell in the ERP (link via key mapping, §5).
- No calendar or Deck board yet — the event is only a draft inquiry.

### 3.2 ANNOUNCED → ACTIVE

- Upgrade workspace permissions (write bits per sub-spec 2.1 §5 for `<key>` / `<key>-lead`).
- Create the shared group calendar `cal-<key>` and the Deck board `deck-<key>` with the
  default stacks (sub-spec 2.2 §4).
- Seed planning templates into `01_Planning` and staff roster skeleton into
  `05_Staff_Assignments`.
- Emit shift VEVENTs + setup/teardown timeline into the workspace calendar from the
  current roster.
- Sync event dates, location and assigned staff to Nextcloud (calendar) and ERP.

### 3.3 ACTIVE → COMPLETED

- **Read-only lock**: strip all write/delete bits on the workspace folders except
  `cinehaus-mgmt` (archive semantics, sub-spec 2.1 §5).
- Move open Deck cards to the `Archive` stack and close due dates; freeze the board.
- Emit a final `COMPLETED` marker VEVENT (increment `SEQUENCE`, set `CATEGORIES`).
- ERP: push actual time-tracking hours and derived personnel + vendor costs; finalize the
  cost center (budget vs. actual), see sub-spec 2.4.
- Mark workspace in the `NextcloudGroupMap` as `archived` (retention window; not deleted).

## 4. Synchronization of event facts

Event status, dates, location and assigned staff are mirrored across three systems with
one authoritative source per field:

| Field | Authoritative source | Mirror target(s) |
|---|---|---|
| Event status (state) | SaaS | Nextcloud (calendar `CATEGORIES`, card stacks), ERP (event status) |
| Event dates / start-end | SaaS | Nextcloud VEVENT `DTSTART`/`DTEND`, ERP event record |
| Location / hall | SaaS | Nextcloud VEVENT `LOCATION`, ERP |
| Assigned staff | SaaS roster | Nextcloud Deck assignees + calendar VEVENT `DESCRIPTION`, ERP employee link |
| Cost center / budget | ERP | SaaS (read-only display) |

- Sync is keyed by stable `saas_id` ↔ `nc_id` ↔ `erp_id` mappings stored per entity.
- All mirrors are idempotent upserts keyed by the stable ids; a re-run changes nothing.
- External edits (e.g. a Deck card reassignment) are reconciled per the owner table in
  sub-spec 2.2 §6.

## 5. Error handling & rollback on failed transitions

- A transition is applied as an ordered list of **idempotent steps**. Each step either
  succeeds or is retried (bounded: ≤ 5 attempts with backoff, same rule as sub-spec 2.1 §7).
- **Partial failure**: the state change in SaaS is written first (authoritative), then the
  mirror steps run. If a mirror step fails, the event keeps the new SaaS state but the
  failed mirror is queued for retry and recorded in a sync report (`pending` marker).
- **Compensation**: a failed step never rolls back the SaaS state (no data loss); instead
  a reconciliation pass re-applies the missing mirror on the next run.
- **Circuit breaker**: after 3 consecutive failures of the same step the run stops and
  reports the failing step + cause (≤ 2 lines) instead of looping (`AGENTS.md` §2d).
- **Audit**: every transition + retry outcome is written via `audit(...)` for traceability.

## 6. Acceptance criteria

- AC1: Creating an event provisions the `ANNOUNCED` workspace idempotently.
- AC2: `ANNOUNCED → ACTIVE` creates calendar + Deck board, upgrades permissions, seeds
  templates and emits shift VEVENTs; re-running is a no-op.
- AC3: `ACTIVE → COMPLETED` strips write bits (read-only archive), archives Deck cards,
  freezes the calendar and finalizes ERP costs/cost center.
- AC4: Status/date/location/staff changes stay consistent across SaaS, Nextcloud and ERP
  per the §4 authoritative-source table.
- AC5: A mirror-step failure leaves the SaaS state intact, is queued for retry and
  reported; no silent data loss, no infinite loop (circuit breaker).
- AC6: All transition actions are guarded by their integration flags and are no-ops when
  a flag is OFF (never throw).

## 7. References

- Parent spec: [SPEC_nextcloud_and_erp_integration.md](SPEC_nextcloud_and_erp_integration.md)
- Provisioning: [SPEC_nc_group_folder_provisioning.md](SPEC_nc_group_folder_provisioning.md)
- Planning: [SPEC_nc_planning_calendar_deck.md](SPEC_nc_planning_calendar_deck.md)
- ERP sync: [SPEC_erp_bidirectional_integration.md](SPEC_erp_bidirectional_integration.md)
