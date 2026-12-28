<!-- tier: opt,T2,T3,T4 | deps: blueprints/api/api-contract.md | load-when: any UI work | acceptance: FE consumes versioned API only; no business logic/DB in FE; UI tests pass against mocked API -->

# Blueprint — Frontend Architecture

> **Problem it solves:** UI code that hides business logic, reads the database, or
> duplicates server rules → untestable and brittle. **Rule:** the frontend is a pure
> **consumer** of a versioned API contract; it owns presentation and client-side state,
> never business logic, persistence or authn/authz.

## 1. Layer responsibilities

| Owns (Frontend) | Never in the frontend |
|---|---|
| Views/templates, components, design tokens | business rules, pricing, permission logic |
| client-side state (form, UI toggles) | direct database access |
| calling versioned APIs + rendering results | authoritative server values (recompute server-side) |
| accessibility, loading/empty/error states | secret / credential handling |

## 2. Contract consumption

- The frontend depends on the API contract (`blueprints/api/api-contract.md`), **not** on backend internals.
- One client module per bounded context; responses validated against the schema.
- Cached server data is **referenced, never trusted as truth** — prices/permissions are recomputed server-side.

## 3. Client-side state boundaries

- State is **presentation state only** (form input, UI toggles, TTL'd cache of fetched data).
- Server-derived truth is read-only; the frontend never owns pricing/permission/occupancy logic.
- No global mutable singleton shared across features.

## 4. Testing (independent of the backend)

- **Mock the API** with fixtures derived from the contract → UI/component/layout tests need **no backend**.
- Component tests render + assert structure/behaviour; layout-regression gate (see `testing/layout-regression.md`).
- Accessibility: keyboard/focus/contrast/`prefers-reduced-motion`.

## 5. Design system

- Tokens = single source of visual truth (color/space/radius/type), light + dark.
- Components consume tokens only; no hardcoded hex outside the token file.
- No inline styles/handlers (CSP-strict ready).

## 6. Acceptance
- [ ] Frontend calls **only versioned APIs**; zero DB access; zero business rules in FE.
- [ ] Server-derived values treated as read-only (recomputed on the backend).
- [ ] UI tests run against a **mocked API** (no backend required).
- [ ] Layout + accessibility verified; only design tokens used.
- [ ] No inline styles/handlers.
