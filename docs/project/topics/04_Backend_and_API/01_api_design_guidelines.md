# API Design Guidelines

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Senior Principal Software Architect

## Executive Summary
CINEHAUS exposes a REST API v1 (`app/api/index.php`) for external systems (ERP, CRM, POS)
plus internal HTTP/JSON contracts (POS simulator). This document states the conventions that
every endpoint and internal client must follow.

## 1. General Conventions
- **Base:** `app/api/index.php?endpunkt=<name>`; JSON in/out (`Content-Type: application/json`).
- **Auth header:** `X-API-Token` only. Query `?token=` is rejected: HTTP 401
  `{"ok":false,"error":{"code":"query_token_deprecated"}}` (not counted in lockout).
- **Rate limit:** 300 req/min; lockout after 10 failed tokens / 15 min per IP.
- **Envelope:** success `{"ok":true,"data":…}` · error `{"ok":false,"error":{"code","message"}}`.
- **Languages:** field names English; user messages may be German where shown in UI.

## 2. Versioning
- API version is part of the URL contract (`v1`); breaking changes require `v2`.
- OpenAPI: `app/api/openapi.yaml` (v1.6.0 implemented) + `docs/reference/openapi/cinehaus-api-v2.yaml` (target).

## 3. Error Handling
| HTTP | Code example | Meaning |
|---|---|---|
| 400 | `invalid_parameter` | bad payload/query |
| 401 | `unauthorized` / `query_token_deprecated` | missing/invalid token |
| 403 | `forbidden` | permission missing |
| 404 | `not_found` | unknown endpoint/resource |
| 409 | `seat_locked` | seat hold conflict |
| 429 | `rate_limited` | quota exceeded |
| 503 | `integration_disabled` | optional integration OFF |

## 4. Security Rules
- All output escaped via `e()`; SQL strictly prepared statements.
- Never expose data or internal IDs of other customers; scope every query to the signed-in person or session (single-tenant since Rev. 57).
- Webhooks signed with HMAC-SHA256 (`KINO_WEBHOOK_SECRET`).

## 5. Internal Contract Pattern (POS simulator)
- Idempotency: `idempotency_key` header/field; server caches responses 5 min.
- Timeouts: PHP client 3000–5000 ms; on transport failure `status: terminal_offline`.
- Contract snapshot: [`06_POS_SIMULATOR_CONTRACT.md`](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/06_POS_SIMULATOR_CONTRACT.md).

## Cross-References
- [Auth & RBAC](02_auth_and_rbac.md) · [Endpoints](03_endpoints_specification.md) · [Webhooks](04_webhooks_and_events.md)
- [Integration architecture](../02_Architecture_and_SystemDesign/04_integration_architecture.md)
