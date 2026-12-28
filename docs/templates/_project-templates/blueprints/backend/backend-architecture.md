<!-- tier: opt,T2,T3,T4 | deps: blueprints/api/api-contract.md | load-when: any backend/business-logic work | acceptance: domain logic unit-tested without UI; server-side truth enforced; contract owned & versioned -->

# Blueprint — Backend Architecture

> **Problem it solves:** business logic entangled with the UI, or the database leaking
> into the presentation layer. **Rule:** the backend owns **domain logic, persistence,
> authn/authz and the API contract**; it exposes versioned APIs and never emits presentation.

## 1. Layer responsibilities

| Owns (Backend) | Never in the backend |
|---|---|
| domain/business rules (pricing, permissions, state) | HTML/CSS/markup for screens |
| persistence (repositories, migrations) | presentation-only formatting |
| authn/authz, sessions, RBAC | trusting client-supplied truth |
| the API contract (define + version) | business logic duplicated in the FE |

## 2. Domain logic (framework-free, testable)

- Pure functions/services for rules; **no HTML echo**, no request globals inside the domain.
- **Server-side truth:** recompute prices/permissions/occupancy on every request.
- Transactions + constraint handling to protect invariants.

## 3. API contract ownership

- The backend **owns** the contract (`blueprints/api/api-contract.md`); changes are versioned.
- One error envelope (`problem+json`); never leak internals or stack traces.
- Every protected route is guarded **server-side** (client UI hiding is not security).

## 4. Testing (without the UI)

- Unit tests for domain logic **without** UI.
- Contract tests assert the published shape (success **and** error).
- Integration tests against real dependencies (Tier 3+); **core-only gate** with integrations OFF.

## 5. Data & migrations

- Numbered forward migrations + rollback (`blueprints/architecture/database-migrations.md`).
- App DB user is **DML-only**; schema changes via a privileged migration user.

## 6. Acceptance
- [ ] Domain logic unit-tested without any UI dependency.
- [ ] Prices/permissions/state enforced server-side (never trusted from the client).
- [ ] API contract owned + versioned; single error envelope.
- [ ] Every protected route guarded server-side.
- [ ] Migrations forward + reversible; core-only gate green.
