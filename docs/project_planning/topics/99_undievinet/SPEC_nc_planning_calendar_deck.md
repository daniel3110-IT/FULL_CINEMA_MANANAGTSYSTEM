# SPEC_nc_planning_calendar_deck.md — Nextcloud Planning Integration (CalDAV, Deck/Tasks, File Sync)

> **Parent:** [SPEC_nextcloud_and_erp_integration.md](SPEC_nextcloud_and_erp_integration.md) (§2.2)
> **Wave:** Rev. 72 · **Language:** English · **Tier:** T3
> **Status:** PLAN — specification only (no code implementation).
> **Anchors:** `dev_and_test/tes_seed/nc_calendar_sync.php`, `dev_and_test/tes_seed/nc_deck_sync.php`,
> `app/includes/nextcloud_client.php`, `integrations.json`.

## 1. Goal

Enable **bi-directional operational & event planning inside Nextcloud** alongside the
SaaS platform: shared calendars (CalDAV) for shifts/timelines/availability, Deck/Tasks
boards per event workspace, and synced planning files in `01_Planning` and
`05_Staff_Assignments`. Every Nextcloud entity maps deterministically to a SaaS entity so
edits on either side reconcile cleanly.

| Nextcloud feature | Entity per | SaaS source of truth |
|---|---|---|
| Calendar (CalDAV) | workspace key / event | `Auffuehrung`, event, staff availability |
| Deck board | event workspace | event phases & milestones |
| Tasks (Nextcloud Tasks) | event workspace | checklist items |
| Planning files | `01_Planning`, `05_Staff_Assignments` | templates + shift roster |

## 2. CalDAV calendar sync architecture

### 2.1 Calendar provisioning

- One **shared group calendar** per workspace key (e.g. `evt-000123`) created via the
  Nextcloud Calendar app (CalDAV `MKCOL` on the calendar collection, e.g.
  `/remote.php/dav/calendars/<user>/<calendar-id>/`).
- Two global calendars stay from Rev. 71: `CINEHAUS Showtimes` and `CINEHAUS Events`.
- Calendar id is deterministic (`cal-<workspace-key>`) so re-provisioning finds it.
- Sharing: the calendar is shared with the workspace group (`<key>`) read/write and with
  `cinehaus-mgmt` admin — mirroring §5 of [SPEC_nc_group_folder_provisioning.md](SPEC_nc_group_folder_provisioning.md).

### 2.2 Event mapping (iCalendar / VEVENT)

| iCal field | Maps to |
|---|---|
| `UID` | `<source>-<entity-id>@cinehaus` (stable, idempotent) |
| `SUMMARY` | event/showtime title |
| `DTSTART` / `DTEND` | event start / end (UTC, ISO 8601) |
| `LOCATION` | hall / venue |
| `CATEGORIES` | event phase (`ANNOUNCED`/`ACTIVE`/`COMPLETED`) |
| `DESCRIPTION` | short metadata incl. workspace key |
| `SEQUENCE` | incremented on each update (last-writer detection) |

- Push = full VEVENT upsert keyed by `UID`; a re-run replaces the same `UID` (no dupes).
- Pull = read changed VEVENTs since a sync token / `getctag`, map back by `UID`.

### 2.3 Cadence & guards

- Sync runs are one-shot CLIs, gated by `integration_enabled('nc_calendar_sync')`;
  never throw; return `['ok','data','error']`; log via `error_log`.
- Incremental sync uses a stored sync-token per calendar to avoid full re-pulls.

## 3. Shift schedules, setup/teardown timelines, availability

- **Shift schedule** — generated from the SaaS shift roster for a workspace and emitted
  as VEVENTs in the workspace calendar (one VEVENT per shift: `SUMMARY` = role, `LOCATION`
  = hall, `DESCRIPTION` = staff list).
- **Setup/teardown timelines** — derived from event phases; created as all-day or timed
  VEVENTs labelled `Setup` / `Teardown` so staff see the full operational window.
- **Staff availability / bookings** — staff can add `Free/Busy` or availability VEVENTs;
  on pull these reconcile into the SaaS availability view (read-only in SaaS; the SaaS
  remains authoritative for booking conflicts).
- Conflict check: a shift VEVENT that overlaps a staff `OutOfOffice` block is flagged in
  the sync report (warning, not a hard failure).

## 4. Deck boards & Tasks (provisioning per event workspace)

### 4.1 Deck board provisioning

- One **Deck board** per event workspace, id `deck-<workspace-key>`, created via the Deck
  app API (boards → stacks → cards).
- Default stacks mirror the lifecycle phases: `Backlog`, `Planning`, `In Progress`,
  `Review`, `Done` — plus an `Archive` stack populated on `COMPLETED` (sub-spec 2.3).
- Board is shared with the workspace group (`<key>`) and `cinehaus-mgmt`.

### 4.2 Cards as milestones / checklists

| Deck element | Maps to |
|---|---|
| Stack | event phase / milestone group |
| Card | checklist item / milestone |
| Card label | category (technical, catering, staffing, billing) |
| Assignee | staff user from LDAP sync |
| Due date | event-phase deadline |

- Cards are created if missing (keyed by card title + external id stored in card
  description) → idempotent re-provision.
- Due dates align with event phases: `ANNOUNCED` → inquiry deadlines, `ACTIVE` →
  setup/milestone deadlines, `COMPLETED` → settlement deadlines.
- Tasks app is used for lightweight personal to-dos (Nextcloud Tasks `VTODO`); Deck is
  the primary event workspace board.

## 5. Planning file & shift roster sync

- Standardized planning templates (shift plan, resource allocation sheet, checklist)
  live in `01_Planning`; staff rosters and role assignments live in `05_Staff_Assignments`.
- **Template-seeded files** (fictional content, no secrets): a `.xlsx`/`.csv` shift plan
  and a `.md` checklist per workspace, created if missing from a template repository.
- **Shift roster sync**:
  - SaaS → Nextcloud: shifts link staff to roles; the roster file (`05_Staff_Assignments`)
    and the workspace calendar VEVENTs are both generated from the same roster snapshot.
  - Nextcloud → SaaS: edits to the roster file are detected by file mtime/etag and
    imported back into the SaaS roster **only when the file is the declared owner of the
    change** (see §6).
- **Round-trip marker**: every generated file carries a meta line/`custom property` with
  the SaaS revision (`rev=<n>`); on pull, an unchanged revision means "no SaaS edit" and
  the Nextcloud content wins; a changed revision means the SaaS edit wins.

## 6. Conflict resolution (Nextcloud vs. SaaS edits)

Both sides can edit. Every synced artefact has an **authoritative owner + last-writer
rule** so conflicts are deterministic, never silent:

| Artefact | Authoritative owner | Rule |
|---|---|---|
| Shift calendar VEVENT | SaaS roster | SaaS edit wins; Nextcloud edits to generated VEVENTs are advisory and overwritten on next push unless promoted into the roster |
| Staff availability VEVENT | Nextcloud | Nextcloud edit wins; reconciled read-only into SaaS |
| Deck cards | Shared | Last-writer by `modified` timestamp; field-level merge for assignee vs. due date |
| Planning template files | SaaS template | SaaS regeneration wins unless the file is marked `owner=nextcloud` |

Rules:
- Every synced object stores `erp_id`/`nc_id`/`saas_id` plus `last_modified` and a
  `revision`; conflicts are resolved by the owner table + timestamp.
- A conflict never deletes data: the losing version is retained as a `*.conflict` copy
  (files) or a report entry (calendar/cards).
- Sync reports list `updated / skipped / conflicted` counts; conflicts are surfaced to an
  operator rather than auto-merged blindly.

## 7. Data flow & triggers

- **Creation trigger** — when a workspace is provisioned (sub-spec 2.1), the calendar and
  Deck board are created in the same lifecycle phase (sub-spec 2.3).
- **Phase trigger** — `ANNOUNCED → ACTIVE → COMPLETED` moves cards between stacks, updates
  VEVENT `CATEGORIES`/`SEQUENCE`, and adds/removes due dates (see sub-spec 2.3 §4).
- **Scheduled sync** — a one-shot CLI (`nc_calendar_sync.php`, `nc_deck_sync.php`) runs on
  a cron cadence (e.g. every 5 min, matching the webhook cron pattern); guarded, no-throw.
- **Idempotency** — all upserts are keyed by stable `UID` / deck card external id so a
  re-run changes nothing.
- **Scale** — the same batching/rate-limit/pagination rules as sub-spec 2.1 §7 apply
  (bounded concurrency, `429`/`503` backoff, resume checkpoint).

## 8. Acceptance criteria

- AC1: Each provisioned workspace gets one shared calendar (`cal-<key>`) and one Deck
  board (`deck-<key>`) shared with the workspace group; re-run is idempotent.
- AC2: `CINEHAUS Showtimes` / `CINEHAUS Events` calendars still sync seeded `Auffuehrung`
  events (Rev. 71 behaviour preserved).
- AC3: Shift VEVENTs, setup/teardown VEVENTs and availability VEVENTs appear in the
  workspace calendar as specified in §2–§3.
- AC4: Deck cards are provisioned per event phase with due dates; cards move stacks on
  lifecycle transition (sub-spec 2.3).
- AC5: Edits on either side reconcile per the §6 owner table; conflicts are reported and
  never cause data loss.
- AC6: With `nc_calendar_sync` / `nc_deck_sync` OFF the CLIs are no-ops and never throw.

## 9. References

- Parent spec: [SPEC_nextcloud_and_erp_integration.md](SPEC_nextcloud_and_erp_integration.md)
- Provisioning: [SPEC_nc_group_folder_provisioning.md](SPEC_nc_group_folder_provisioning.md)
- State machine: [SPEC_event_lifecycle_state_machine.md](SPEC_event_lifecycle_state_machine.md)
- Test data: [SPEC_test_data_blueprint_2000.md](SPEC_test_data_blueprint_2000.md)
