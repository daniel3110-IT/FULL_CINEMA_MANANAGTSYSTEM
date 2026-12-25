# SPEC_nc_group_folder_provisioning.md — Nextcloud Group & Folder Provisioning at 1,000+ Scale

> **Parent:** [SPEC_nextcloud_and_erp_integration.md](./SPEC_nextcloud_and_erp_integration.md) (§2.1)
> **Wave:** Rev. 72 · **Language:** English · **Tier:** T3
> **Status:** PLAN — specification only (no code implementation).
> **Anchors:** `dev_and_test/docker_containers/bin/nc-provision.sh`,
> `dev_and_test/docker_containers/bin/nc-provision-extended.sh`, `app/includes/nextcloud_client.php`,
> `integrations.json`.

## 1. Goal & scale target

Provide an **automated, idempotent provisioning pipeline** for at least **1,000+ isolated
Nextcloud groups and group folders** — one workspace per cinema location, department,
project and event. Every workspace receives the same mandatory subfolder template and a
deterministic RBAC mapping so a bulk run can create/repair/remove workspaces safely.

| Dimension | Target |
|---|---|
| Isolated group folders | ≥ 1,000 (event/project scoped) + 5 global department folders |
| Nextcloud groups | 1 per workspace + 6 staff roles (`cinehaus-*`) |
| Mandatory subfolders per workspace | 5 (`01_Planning` … `05_Staff_Assignments`) |
| Provisioning run mode | idempotent, resumable, rate-limited |
| Tooling | OCS Provisioning API + Group Folders (workflow) API |

## 2. Workspace naming convention

Every workspace is identified by a **deterministic, collision-free key** so re-runs find
and update the same entity (no duplicates). The key drives both the Nextcloud group name
and the group-folder path.

```
<cinehaus>-<scope>-<scope_id>-<slug>

Examples:
  cinehaus-loc-01                (location workspace, id 01)
  cinehaus-dept-projection       (department workspace)
  cinehaus-proj-2026-summer      (project workspace)
  cinehaus-evt-000123           (event workspace, 6-digit event id)
```

Rules:
- All lowercase, `[a-z0-9-]` only; no spaces, umlauts or underscores.
- `<scope>` ∈ `loc | dept | proj | evt`; `<scope_id>` is zero-padded to fixed width so
  lexicographic sort = numeric sort (e.g. `evt-000123`).
- ID width: events `6` digits (supports 999,999 events), locations/departments `2`,
  projects `4`. The key is stored in the SaaS `NextcloudGroupMap` table (implementation
  later) and is the single source of truth for idempotency.
- Slug suffix is optional (human-readable only); the numeric key remains authoritative.
- Maximum combined length ≤ 60 chars (Nextcloud group-name friendly).

## 3. Global layer vs. event-scoped layer

The Rev. 71 **global** department tree (`/CINEHAUS/Management|Admin|Staff|Accounting|Technical`)
and the six staff groups stay unchanged. Event-scoped workspaces live under a separate
tenant root so the two never collide:

```
/CINEHAUS/                       (global layer, Rev. 71 — 6 staff groups)
  Management/ Admin/ Staff/ Accounting/ Technical/

/Workspaces/                     (event-scoped layer, this spec)
  evt-000123/                    (one group folder per workspace key)
    01_Planning/
    02_Documents_Excel/
    03_Invoices_Confirmations/
    04_Email_Correspondence/
    05_Staff_Assignments/
  evt-000124/
    ...
```

- The group folder is created with the **Group Folders** app so it is share- and
  permission-scoped per workspace group, not a plain user folder.
- The global layer keeps its `cinehaus-*` role groups; each workspace adds one dedicated
  group `<workspace-key>` and, optionally, role sub-groups (`<key>-lead`, `<key>-staff`)
  for finer grading.

## 4. Mandatory subfolder template (per workspace)

Every workspace MUST contain exactly these five subfolders, with the defined purpose.
Provisioning creates them in creation order; validation asserts all five exist.

| Folder | Purpose |
|---|---|
| `01_Planning` | schedules, shift plans, checklists, technical riders |
| `02_Documents_Excel` | spreadsheets, budgets, calculations, exports |
| `03_Invoices_Confirmations` | supplier invoices, booking confirmations, receipts, approvals |
| `04_Email_Correspondence` | archived `.eml`/`.msg` threads, client & vendor communications |
| `05_Staff_Assignments` | staff rosters, role assignments, briefings |

- Folder names are **fixed, English, numbered** — never localised or renamed; the numbered
  prefix guarantees a stable visual ordering and makes the template self-documenting.
- A template descriptor (JSON) lists the five folders plus per-folder default permissions
  and is the only place the template is defined; provisioning reads it rather than
  hard-coding names in multiple places.
- Seed/mock documents (fictional, no secrets) may be placed in `01_Planning` and
  `05_Staff_Assignments` (see sub-spec 2.5 for the 2,000-record blueprint).

## 5. RBAC & group-to-folder permission mapping

Nextcloud permission bits: `read` (view), `write` (edit), `share` (re-share), `delete`,
`manage` (group-folder admin). Workspace defaults:

| Workspace group | 01_Planning | 02_Documents_Excel | 03_Invoices_Confirmations | 04_Email_Correspondence | 05_Staff_Assignments |
|---|---|---|---|---|---|
| `<key>` (members) | read/write | read/write | read | read/write | read |
| `<key>-lead` (lead) | read/write | read/write | read/write | read/write | read/write |
| `cinehaus-mgmt` (mgmt) | read/write/share | read/write/share | read/write/share | read/write/share | read/write/share |
| `cinehaus-auditor` | — | — | read | — | — |
| `cinehaus-technical` | read (technical workspaces) | — | — | — | — |

Rules:
- `<key>` gets the baseline access above; `<key>-lead` is the only workspace group with
  write on `03_Invoices_Confirmations`.
- The global `cinehaus-mgmt` group always has `manage` (group-folder admin) so an admin
  can repair permissions without a full reprovision.
- `cinehaus-auditor` (external audit) is **read-only on `03_Invoices_Confirmations`** only.
- Permission bits are computed as a single integer mask per (folder, group) from the
  template descriptor; the provisioning job sets them via the Group Folders API, never
  via ad-hoc share commands.
- When a workspace moves to `COMPLETED` (state machine, sub-spec 2.3), all write bits are
  stripped except for `cinehaus-mgmt` — effectively a read-only archive.

## 6. Nextcloud API mechanics

### 6.1 OCS Provisioning API (groups & members)

| Operation | Endpoint (OCS v2) | Notes |
|---|---|---|
| Create group | `POST /ocs/v2.php/cloud/groups` | idempotent: existing group → no-op / `102` |
| Delete group | `DELETE /ocs/v2.php/cloud/groups/{groupid}` | only on deprovision |
| Add member | `POST /ocs/v2.php/cloud/groups/{groupid}/users` | user from LDAP sync |
| List groups | `GET /ocs/v2.php/cloud/groups` | pagination via `limit`/`offset` |
| List group users | `GET /ocs/v2.php/cloud/groups/{groupid}` | verification |

- Auth: admin user + app password from `.env` only (never in code/docs).
- Requests carry `OCS-APIRequest: true` and `Accept: application/json`.
- Group names equal the workspace key (§2) so creation is naturally idempotent.

### 6.2 Group Folders API (folder + permissions)

| Operation | Endpoint | Notes |
|---|---|---|
| List folders | `GET /ocs/v2.php/apps/groupfolders/folders` | map name → numeric folder id |
| Create folder | `POST /ocs/v2.php/apps/groupfolders/folders` | returns numeric id; skip if name exists |
| Set group permission | `POST /ocs/v2.php/apps/groupfolders/folders/{id}/groups` | body: group id + permission mask |
| Create subfolder | WebDAV `MKCOL` under the group-folder mount | five mandatory subfolders |
| Delete folder | `DELETE /ocs/v2.php/apps/groupfolders/folders/{id}` | deprovision only |

- The Group Folders API is **not** fully OCS-shaped; the numeric folder id is the stable
  handle. Provisioning builds a name→id map once per run and reuses it.
- Subfolders are created over WebDAV (`MKCOL`) because Group Folders has no OCS
  subfolder endpoint; an existing collection returns `405` which is treated as
  "already exists" (idempotent).

## 7. Bulk provisioning mechanics (1,000+ entities)

- **Two-phase run** — Phase A: ensure groups; Phase B: ensure folders + permissions +
  subfolders. Each phase is independently resumable.
- **Batching** — process in chunks of 50 workspaces; checkpoint progress to a local run
  file (`workspace_key → done/ok`) so an interrupted run resumes without redoing work.
- **Idempotency** — every operation is create-if-missing / set-if-different; a second
  full run must produce zero new entities (verified by a count diff).
- **Rate limiting** — serialised client with a bounded concurrency (default 4 workers);
  on HTTP `429`/`503` back off with exponential delay (cap 30 s) and retry ≤ 5 times;
  after 5 failures the workspace is marked `failed` and the run continues (no repetitive
  blind retry loop — `AGENTS.md` §2d).
- **Pagination** — all list calls page through with `limit`/`offset`; never assume a
  single response contains every group/folder.
- **Failure isolation** — one failed workspace never aborts the batch; a final summary
  lists `created / updated / unchanged / failed` counts plus a negative-test target for
  error recovery (see sub-spec 2.5 §8).
- **Dry-run mode** — `--dry-run` prints the planned create/update set without mutating;
  required before the first scale run against the Dev/Test stack.
- **Guard** — the whole job is gated by `integration_enabled('nc_bulk_provision')` and
  is a no-op when the flag is OFF (never throws).

## 8. Deprovisioning & cleanup

- A workspace is only removed on explicit deprovision (never on a state transition —
  `COMPLETED` archives, it does not delete).
- Order: remove group members → delete group folder → delete workspace group → clear the
  `NextcloudGroupMap` row. Deletion is confirmed by a listing assertion.
- Orphan detection: a periodic check compares `NextcloudGroupMap` against the live group
  and folder listings and reports (does not auto-delete) mismatches for an operator.
- Archived (`COMPLETED`) workspaces are excluded from deprovision by default; a dedicated
  retention window keeps them read-only until an operator releases them.

## 9. Acceptance criteria

- AC1: A 1,000+ workspace run creates every `<key>` group with one group folder and the
  five mandatory subfolders; a second run creates zero new entities (idempotency).
- AC2: Permission masks match the §5 matrix for every (folder, group) pair.
- AC3: Group/Folder listings page through all 1,000+ entries (no truncation at default
  page size).
- AC4: On injected `429`/`503` responses the run backs off, retries and still completes;
  a permanently failing workspace is logged and isolated without aborting the batch.
- AC5: With `nc_bulk_provision` OFF the job is a no-op and never throws.
- AC6: Key lengths ≤ 60 chars; names match `[a-z0-9-]+`.

## 10. References

- Parent spec: [SPEC_nextcloud_and_erp_integration.md](./SPEC_nextcloud_and_erp_integration.md)
- State machine: [SPEC_event_lifecycle_state_machine.md](./SPEC_event_lifecycle_state_machine.md)
- Test data: [SPEC_test_data_blueprint_2000.md](./SPEC_test_data_blueprint_2000.md)
- LDAP group sync: `SPEC_rbac_roles_and_ldap.md` §6
