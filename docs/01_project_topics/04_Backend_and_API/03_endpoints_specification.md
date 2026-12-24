# Endpoints Specification

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Backend Developer

## Executive Summary
Overview of route families: the public site, admin/management routes (enum `Seite`), and the
REST v1 API. Concrete payloads focus on the Rev. 59–61 additions (POS simulator, external links).

## 1. Public Routes (excerpt)
| Route (`?seite=`) | Purpose |
|---|---|
| `home`, `program`, `film`, `screening`, `seats`, `reservation` | programme & booking |
| `vouchers`, `specials`, `deals`, `snacks`, `combo` | offers |
| `login`, `register`, `account`, `logout` | accounts |
| `imprint`, `privacy`, `accessibility`, `reviews` | legal/info |

## 2. Admin / Management Routes (Rev. 59–61 additions)
| Route | Permission | Notes |
|---|---|---|
| `admin_pos` | `pos.use` | standalone **Kassensystem** (seat map → pay → receipt) |
| `admin_pos_bon` | `pos.use` | printable receipt (`?zahlung=<ID_KassenZahlung>`) |
| `admin_pos_config` | `pos.manage` | POS settings + simulator test panel |
| `admin_external_links` | `links.manage` | CRUD `ExternerLink` |
| `admin_saas_links` | `links.use` | management card grid (filtered by group) |
| `admin_statistics` | `stats.view` | unified statistics + filters (`q,von,bis,status`) |
| `admin_receipts` | `receipts.preview` | list + `?vorschau=<ID>` preview + layout controls |
| `admin_scan` | `tickets.scan` | QR validation |
| `admin_webhooks` | `webhooks.manage` | queue + retry |
| `admin_analytics` / `admin_forecasting` | `analytics.view` / `forecasting.view` | KPI / forecast |
| `admin_tenant` / `admin_shifts` | `tenant.manage` / `shifts.manage` | SaaS ops |

## 3. POS Simulator HTTP Contract (port 9090)
| Method | Path | Body → Result |
|---|---|---|
| GET | `/health` | `{status,preset,transactions}` |
| GET/POST | `/api/v1/simulator/config` | `{preset}` → config |
| GET | `/api/v1/simulator/transactions` | last 50 |
| POST | `/api/v1/simulator/reset` | clears log |
| POST | `/api/v1/payments/card/authorize` | `{transaction_id, idempotency_key, amount_cents, currency, terminal_id, simulated_outcome}` → `{status, auth_code, masked_pan, scheme, …}` |
| POST | `/api/v1/payments/cash/settle` | `{transaction_id, amount_due_cents, amount_tendered_cents, register_id}` → `{status, change_cents, change_breakdown, drawer_opened, …}` |

Full sample payloads: [`external analysis — POS contract`](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/06_POS_SIMULATOR_CONTRACT.md).

## 4. REST API v1 (excerpt)
- `GET ?endpunkt=health` · `programm` · `film&id=…` · `kinoplan` · `buchungen` · `saele` · `umsatz`.
- All v1 calls require `X-API-Token` header only.

## 5. Error Envelope
```json
{"ok": false, "error": {"code": "seat_locked", "message": "Sitz bereits gesperrt."}}
```

## Cross-References
- [API guidelines](./01_api_design_guidelines.md) · [Webhooks](./04_webhooks_and_events.md)
- [Ticketing engine](../07_Cinema_Domain_and_Features/01_ticketing_and_seat_engine.md)

## Rev. 84 REST API additions (app/api/index.php, GET-only)

| Endpoint (`?endpunkt=`) | Method | Returns |
|---|---|---|
| `gastronomie` | GET | `{speisekarte:[MenuItem…], menueplaene:[MenuPlan…]}` (active rows, DE/EN fields) |
| `bar` | GET | `{getraenke:[BarDrink…], auslastung:{level,load}}` |

Note: the legacy API is GET-only by design; table reservations and bar pre-orders stay on the
CSRF-protected web flows (`?seite=gastronomie` / `?seite=bar`) with server-side truth.
