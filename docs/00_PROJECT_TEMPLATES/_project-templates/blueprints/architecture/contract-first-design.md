<!-- tier: -,-,T3,T4 | deps: - | load-when: boundary/API/module change | acceptance: contract test green; caller builds against contract -->

# Blueprint — Contract-First Design

> **Problem it solves:** implementation and consumers drift apart; endpoints change
> shape silently; integration breaks late. **Rule:** define the contract first; the
> caller must be able to build against it before the implementation exists.

## 1. Contracts you must define

| Layer | Contract artefact |
|---|---|
| HTTP API | endpoint + method + request schema + response schema + error shape |
| Module boundary | function signatures + return type (`{ok,data,error}`) |
| DB boundary | tables/columns + who may read/write each |
| Event/queue | message schema + idempotency key + retry semantics |
| External integration | request/response + timeout + failure behaviour |

## 2. API error shape (one format everywhere)

Adopt a single error envelope for all endpoints (RFC 9457 `problem+json` recommended):

```json
{ "type": "validation_error", "title": "Invalid input",
  "status": 422, "detail": "field 'email' is malformed",
  "instance": "/api/v1/users" }
```
No stack traces, no internal paths, no three different error formats.

## 3. Versioning & compatibility
- Version at a stable prefix (`/api/v1`), not in each handler.
- **Additive changes** are non-breaking; removals/renames require a new version or a
  deprecation window.
- Keep an OpenAPI/typed schema file as the single source; generate or validate against it.

## 4. The contract test lock
For every contract, add a test that asserts the shape:
- status code + required fields + types + error envelope.
- Run it in CI. A contract change without a test update is a defect.

## 5. Workflow integration
Used by `workflows/02-architecture-incremental.md` §2. Sequence:
```
define contract → store it → write contract test → implement against it → verify → consumers migrate
```

## 6. Acceptance
- [ ] Every boundary has a written contract stored in the repo.
- [ ] One error envelope used across all APIs.
- [ ] Versioning/prefix strategy defined; breaking changes gated.
- [ ] Contract test exists per boundary and runs in CI.
- [ ] A consumer can build against the contract before implementation exists.
