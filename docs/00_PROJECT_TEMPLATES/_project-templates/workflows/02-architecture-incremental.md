# 02 — Architecture & Incremental Implementation

> From approved spec to an ordered build plan: isolate the feature, map its
> dependencies, define contracts, then implement incrementally. Output artefact:
> a build plan + contract definitions.

## 1. Feature isolation

1. **Name the boundary**: which module/service owns this? Does it cross a boundary?
2. **Dependency map**: list every dependency (data, services, integrations, other modules).
3. **Blast radius**: what existing behaviour could this change? List it.
4. **Ownership**: who writes the authoritative data this feature reads/writes?

If the feature crosses a boundary, apply `blueprints/architecture/contract-first-design.md`.

## 2. Contract-first design

Define the contract **before** implementation:

| Contract type | Artefact |
|---|---|
| HTTP API | endpoint + request/response schema + error shape (e.g. `problem+json`) |
| Module interface | function/method signatures + return contract (`{ok, data, error}`) |
| DB boundary | which tables/columns + who may write them |
| Event/queue | message schema + idempotency key |

Rule: the caller must be able to build against the contract **without** the
implementation existing. A contract test (Workflow 03) then locks it.

## 2b. Frontend ↔ Backend Contract-First

The frontend and backend are separate layers; the **only** coupling is the versioned API contract.

| Boundary | Contract artefact | Owner |
|---|---|---|
| REST/HTTP | OpenAPI (path+method, request/response schema, status, error shape) | Backend |
| GraphQL | SDL schema (types, queries, mutations, subscriptions) | Backend |
| WebSocket/realtime | message schema (event + payload) + heartbeat/lifecycle | Backend |
| JSON payloads | JSON schema + shared fixtures for frontend mocks | Backend (published) |

Rules:
- **Frontend consumes, backend provides.** No FE code calls persistence; no BE code emits presentation.
- Define the contract **before** either side is implemented; the frontend builds against a **mock** of it.
- Server-authoritative fields are marked; the frontend treats them as read-only and never recomputes them.
- Both sides are independently testable: FE vs. mock contract; BE domain without UI.
- Detail: `blueprints/api/api-contract.md`, `blueprints/frontend/frontend-architecture.md`, `blueprints/backend/backend-architecture.md`.

## 3. Incremental build order

Order work so each step is independently verifiable and reversible:

1. Schema/migration (forward + reversible).
2. Domain logic (no HTML, unit-tested).
3. Data/API layer against the contract.
4. UI/presentation.
5. Integration wiring (behind a flag, default OFF).
6. Observability (logs/metrics) for the new path.

Never build the whole feature in one big-bang diff. Each step must pass its gate.

## 4. Backwards-compatibility & migrations

- Adding columns/tables: safe; do it first.
- Changing/removing: additive-then-migrate (expand → migrate → contract), never a single destructive step.
- Renaming routes/symbols: keep an alias until consumers are migrated, then remove.
- Record structural decisions as ADRs.

## 5. Decision checklist

- [ ] Boundary + owner named.
- [ ] Dependency + blast-radius list written.
- [ ] Contracts defined and stored.
- [ ] Build order is incremental and each step verifiable.
- [ ] Integration is behind a flag (default OFF) if optional.
- [ ] Migration path is expand→migrate→contract.
- [ ] ADR recorded for any structural trade-off.

## 6. Exit criteria
- [ ] Build plan written (ordered, each step with its acceptance command).
- [ ] Contracts defined (and shared with consumers).
- [ ] Blast radius + mitigation listed.
- [ ] ADRs created for structural decisions.
