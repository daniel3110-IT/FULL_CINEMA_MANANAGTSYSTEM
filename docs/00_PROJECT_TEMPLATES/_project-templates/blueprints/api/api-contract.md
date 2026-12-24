<!-- tier: -,T2,T3,T4 | deps: blueprints/backend/backend-architecture.md | load-when: any FE↔BE boundary / API change | acceptance: versioned contract stored; contract test green; FE builds against it without backend impl -->

# Blueprint — API Contract (Frontend ↔ Backend)

> **Problem it solves:** the frontend and backend drift apart; one side breaks the other
> silently. **Rule:** the FE↔BE boundary is a **versioned contract** (REST/GraphQL/WebSocket
> + JSON schema), defined **first**; both sides build and test against it independently.

## 1. Contract types

| Boundary | Contract artefact |
|---|---|
| REST/HTTP | OpenAPI: method+path, request/response schema, status codes, error shape |
| GraphQL | SDL schema (types, queries, mutations, subscriptions) + error extensions |
| WebSocket/realtime | message schema (event type + payload) + lifecycle/heartbeat |
| State boundary | which fields are **server-authoritative** vs **client presentation state** |

## 2. One error envelope

RFC 9457 `problem+json` (or the stack equivalent) for **all** errors. No stack traces, no internal paths.

## 3. Versioning & compatibility

- Version at a stable prefix (`/api/v1`, versioned GraphQL fields, versioned WS messages).
- **Additive = non-breaking**; removals/renames require a new version or a deprecation window.
- Keep the spec as the single source of truth; generate or validate against it.

## 4. FE/BE boundary rules

- Frontend **consumes**, backend **provides**; neither reaches into the other's internals.
- FE can build + test against a **mock server**; the backend unit-tests the domain without the FE.
- Server-authoritative fields are documented; the FE must not treat cached values as truth.

## 5. Contract test lock

- A test asserts the shape (status/fields/types/error) for **every** changed endpoint.
- CI blocks a contract change that has no accompanying test update.

## 6. Acceptance
- [ ] Versioned contract stored in the repo (OpenAPI / SDL / JSON schema).
- [ ] Single error envelope across the API.
- [ ] Versioning strategy defined; breaking changes gated.
- [ ] Contract test per boundary, green in CI.
- [ ] Frontend builds against a mock; backend tested without the frontend.
