# SPEC_erp_bidirectional_integration.md — Bi-Directional ERP Integration (Master Data, Time Tracking, Costs)

> **Parent:** [SPEC_nextcloud_and_erp_integration.md](SPEC_nextcloud_and_erp_integration.md) (§2.4)
> **Wave:** Rev. 72 · **Language:** English · **Tier:** T3
> **Status:** PLAN — specification only (no code implementation).
> **Anchors:** `app/includes/erp_client.php`, `dev_and_test/tes_seed/erp_sync.php`,
> `dev_and_test/docker_containers/bin/erp-provision.sh`, `integrations.json`.

## 1. Goal & direction model

Extend the Rev. 71 one-way push (CINEHAUS → ERP) into a **bi-directional** synchronisation
covering three domains: **master data** (`Stammdaten`), **employee time tracking**
(`Mitarbeiterzeiterfassung`) and **costs** (`Kosten`).

| Domain | Direction | Frequency | Authoritative owner |
|---|---|---|---|
| Master data (company, cost centers, customers/vendors, employees) | ERP ↔ SaaS | periodic + on-change | per entity (§2.4) |
| Employee time tracking | SaaS → ERP (push) + ERP → SaaS (status/approval) | after shift close + daily settle | SaaS records hours, ERP approves/posts |
| Costs (personnel, vendor invoices, budget vs. actual) | SaaS → ERP (push) + ERP → SaaS (actuals) | daily settle + month end | ERP is the accounting book of record |

All sync is guarded by `integration_enabled('erp_*')`, returns `['ok','data','error']`
and **never throws** (`AGENT.md` §6 rule 4).

## 2. Master data sync (ERP ↔ SaaS)

### 2.1 Key mapping (`mit Schlüssel`)

Every synced entity has a stable three-way key so updates never duplicate:

```
(entity, saas_id, erp_id, external_key, updated_at)
```

| Entity | Key field | Notes |
|---|---|---|
| Company / own org (`Stammdaten`) | `company_id` / `erp_company_ref` | single-tenant, 1 company |
| Cost center | `cost_center_id` / `erp_cc_code` | e.g. loc-01, dept, event |
| Event | `event_id` / `erp_event_ref` | links to state machine + workspace key |
| Customer (B2B: schools/clubs/companies) | `customer_id` / `erp_socid` | Dolibarr third party id |
| Vendor / supplier | `vendor_id` / `erp_supplier_id` | for invoice sync |
| Employee | `employee_id` / `erp_user_id` | active employee profiles |

- The mapping row is the single source of truth for cross-system identity; the
  `external_key` is the human-readable ERP reference (`mit Schlüssel`).
- A missing mapping triggers a create in the target store and records the new id.

### 2.2 Payload schemas (field groups)

| Entity | Core fields synced |
|---|---|
| Company | name, address, VAT id, default currency, fiscal year |
| Cost center | code, name, parent, active flag, owning location |
| Customer / vendor | name, address, VAT id, payment terms, active flag |
| Employee | first/last name, email, role, employment status, cost-center link |
| Event | id, title, status (`ANNOUNCED/ACTIVE/COMPLETED`), start, end, location, cost center |

- Payloads are JSON, UTF-8, with a `schema_version` field for forward compatibility.
- Only declared fields are synced; unknown ERP fields are ignored, never overwritten.

### 2.3 Intervals & triggers

- **Periodic**: incremental pull every 15 min (changed-since cursor by `updated_at`),
  full reconcile nightly.
- **On-change**: a SaaS-side create/update enqueues a push (same retry-queue pattern as
  the Rev. 53 webhook retry queue) executed by `erp_sync.php`.
- **Bootstrap**: first run after `erp-provision.sh` seeds the baseline mapping.

### 2.4 Conflict resolution

| Entity | Authoritative owner | Rule |
|---|---|---|
| Company / cost center | ERP | ERP edit wins; SaaS mirrors read-only |
| Customer / vendor | Shared | last-writer by `updated_at`; ERP wins ties |
| Employee | SaaS (HR master in SaaS) | SaaS wins; ERP mirrors; status change logged |
| Event | SaaS | SaaS wins (status/dates/location); ERP keeps financial refs |

- Conflicts are never silently merged: the loser is recorded in a conflict log with both
  versions; if `updated_at` is missing the conservative (no-overwrite) option is used.

## 3. Employee time tracking (`Mitarbeiterzeiterfassung`)

### 3.1 Endpoints

| Direction | Endpoint (ERP REST) | Purpose |
|---|---|---|
| SaaS → ERP | `POST /api/timetracking/entries` | push shift/event working hours |
| SaaS → ERP | `PUT  /api/timetracking/entries/{erp_id}` | reconcile a corrected entry |
| ERP → SaaS | `GET  /api/timetracking/entries?event_ref=…&status=…` | pull approval/post status |
| ERP → SaaS | `GET  /api/timetracking/approvals?since=…` | pull approval decisions |

- Auth: ERP API key from `dev_and_test/docker_containers/.env` only.
- One entry = one employee's work block (per shift / per event).

### 3.2 Entry payload

```json
{
  "schema_version": 1,
  "erp_id": "optional-if-known",
  "event_ref": "evt-000123",
  "cost_center_code": "evt-000123",
  "employee_erp_id": 42,
  "work_date": "2026-12-22",
  "planned": { "start": "17:00", "end": "23:00", "minutes": 360 },
  "actual":  { "start": "17:05", "end": "23:20", "minutes": 375 },
  "breaks":  [ { "start": "20:00", "end": "20:30", "minutes": 30 } ],
  "overtime_minutes": 15,
  "approval_status": "pending",
  "source": "cinehaus"
}
```

- **Planned vs. actual** are separate; `overtime_minutes` is derived (actual − planned −
  breaks) and recomputed server-side (never trusted from the client, `AGENTS.md` §2b).
- **Breaks** are an array; net minutes = actual − breaks.
- **`approval_status`** ∈ `pending | approved | rejected`; SaaS writes `pending`, the ERP
  owns the transition to `approved`/`rejected`, which the pull sync reconciles back.

### 3.3 Validation workflow

1. SaaS validates a shift entry on close: employee exists, shift/event in `ACTIVE`,
   start < end, breaks within range, no duplicate `(employee, shift, date)`.
2. Push to ERP; a `pending` entry is created. Duplicate push with the same key is an
   update, not a new entry (idempotent).
3. ERP returns an `erp_id`; the mapping is stored.
4. Approval status flows back to SaaS on the next pull; an `approved` entry is frozen
   (further edits rejected), a `rejected` entry re-opens for correction in SaaS.

## 4. Cost & financial sync (`Kosten`)

### 4.1 Cost sources

| Cost type | Derived from | Target in ERP |
|---|---|---|
| Personnel cost | approved time-tracking entries × hourly rate | accounting cost lines per event/cost center |
| External vendor invoice | booking confirmations / supplier invoices (from `03_Invoices_Confirmations` context) | AP invoice (Dolibarr / Invoice Ninja / Inkvoice) |
| Budget vs. actual | planned budget (state machine §3.1) vs. booked actuals | cost-center report |

### 4.2 Financial sync payload

- **Personnel cost** is computed from approved time entries (hours × role rate) and posted
  as a cost line against the event's cost center; recomputed when an entry is approved or
  corrected.
- **Vendor invoices** are pushed as AP documents with: vendor id, invoice number, date,
  net/VAT/gross, currency, cost-center/event ref, linked document id in Nextcloud.
- **Budget vs. actual** is pushed monthly: planned budget, committed, actual, variance per
  cost center; the ERP is the accounting book of record and its actuals flow back to SaaS
  read-only for event profitability display.

### 4.3 Reconciliation

- Daily reconcile compares SaaS-computed totals to ERP posted totals per event/cost center
  and surfaces any delta in a sync report.
- A non-zero delta blocks event `COMPLETED` settlement only as a warning (operator may
  override with a reason — audit-logged).

## 5. Sync flow, guard & batching

```
SaaS change ─▶ retry-queue (durable) ─▶ erp_sync.php ─▶ ERP REST
ERP change  ─▶ incremental pull (cursor updated_at) ─▶ SaaS (read-model)
```

- **Trigger** — on-change enqueue + scheduled incremental pull + nightly full reconcile.
- **Guard** — every call is gated by `integration_enabled('erp_master' | 'erp_time' | 'erp_cost')`;
  OFF ⇒ no-op, no throw.
- **Idempotency** — every push is an upsert keyed by the §2.1 key mapping; re-running a
  batch changes nothing.
- **Batching/pagination** — bulk pulls page with `limit`/`offset`; bounded concurrency and
  `429`/`503` backoff identical to sub-spec 2.1 §7.
- **Retry queue** — failures are durable and retried with backoff; after repeated failures
  the item is quarantined and reported (no blind loop, `AGENTS.md` §2d).

## 6. Error handling, reconciliation & audit

- External clients return `['ok'=>bool,'data'=>mixed,'error'=>string]` and never throw.
- A failed push is retried from the durable queue; the SaaS record keeps its state and a
  `pending` marker until the ERP acknowledges.
- Reconciliation compares SaaS vs. ERP per entity key and per cost center; deltas appear
  in a sync report (incl. conflict-log entries from §2.4).
- Every sync write/transition is audit-logged via `audit('erp_sync', entity, detail)`.

## 7. Acceptance criteria

- AC1: Master data (company, cost center, customer, vendor, employee, event) syncs
  bi-directionally keyed by the §2.1 mapping; re-run is idempotent.
- AC2: A conflict resolves by the §2.4 owner table and is logged; no silent overwrite.
- AC3: A closed shift pushes a `pending` time entry; approval flows back and freezes it.
- AC4: Approved time entries produce personnel cost lines; vendor invoices and monthly
  budget-vs-actual post to the ERP accounting module.
- AC5: Daily reconcile reports deltas per event/cost center; a delta warns at settlement.
- AC6: All calls are no-ops when their `erp_*` flag is OFF and never throw.
- AC7: `php -l` clean; `code_audit.py` exits 0.

## 8. References

- Parent spec: [SPEC_nextcloud_and_erp_integration.md](SPEC_nextcloud_and_erp_integration.md)
- State machine: [SPEC_event_lifecycle_state_machine.md](SPEC_event_lifecycle_state_machine.md)
- Provisioning: [SPEC_nc_group_folder_provisioning.md](SPEC_nc_group_folder_provisioning.md)
- Test data: [SPEC_test_data_blueprint_2000.md](SPEC_test_data_blueprint_2000.md)
