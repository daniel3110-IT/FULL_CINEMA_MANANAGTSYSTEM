# Webhooks & Events

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Backend Developer

## Executive Summary
Outgoing events are queued in `WebhookQueue` and delivered by a CLI worker. This document
describes the event model, signing, retry behaviour, and the admin UI (`admin_webhooks`).

## 1. Event Pipeline

```mermaid
sequenceDiagram
    participant C as Controller (booking/seat/POS)
    participant Q as WebhookQueue (DB)
    participant W as dev_and_test/tes_seed/webhook_cron.php
    participant T as Target URL (customer ERP/CRM)
    C->>Q: webhook_zustellen(event, payload)
    W->>Q: fetch pending rows
    W->>T: POST JSON + HMAC-SHA256 signature
    alt 2xx
        W->>Q: mark delivered
    else error/timeout
        W->>Q: attempts++ , retry later (backoff)
    end
```

## 2. Event Types (examples)
| Event | Trigger |
|---|---|
| `booking.created` | successful `Reservierung` commit (web or POS) |
| `payment.settled` | `KassenZahlung` / `Zahlung` confirmed |
| `ticket.scanned` | `admin_scan` QR validation |
| `receipt.generated` | invoice PDF written |

Payload envelope:
```json
{"event":"booking.created","timestamp":"2026-12-20T14:30:00Z",
 "data":{"booking":"B-2026-00001","screening":212,"seats":2,"amount":"17.00","currency":"EUR"}}
```

## 3. Signing & Security
- Header: `X-Cinehaus-Signature: sha256=<hmac>` over raw body — secret `KINO_WEBHOOK_SECRET`.
- Empty secret → unsigned POSTs (local dev only; document in `.env.example`).
- Targets configured in Admin (`admin_api` / `admin_webhooks`), no arbitrary URL from request input.

## 4. Retry Policy & Worker
- Worker: `php dev_and_test/tes_seed/webhook_cron.php` (cron or manual "run now" in `admin_webhooks`).
- Failures increment attempts; UI supports **retry now**, **run worker**, **clear queue**.
- Timeout per delivery (curl), max attempts bounded; payload stored as JSON snapshot.

## 5. Edge Cases
- Target down → queue retained, no blocking of the booking transaction.
- Duplicate delivery acceptable — consumer should use `event` + `data.booking` as idempotency key.

## Cross-References
- [API guidelines](01_api_design_guidelines.md) · [Endpoints](03_endpoints_specification.md)
- [Integration architecture](../02_Architecture_and_SystemDesign/04_integration_architecture.md)
