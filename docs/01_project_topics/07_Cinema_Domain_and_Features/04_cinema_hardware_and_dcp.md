# Cinema Hardware & DCP Management

> **Version:** 1.0 · **Status:** Draft · **Last Updated:** 2026-12-20 · **Owner:** System Architect

## Executive Summary
This document maps the boundary between CINEHAUS software and physical cinema hardware
(projectors, DCP servers, card terminals, ticket scanners) and records what is simulated vs.
integrated today. Hardware integration is intentionally out of scope for the current cycle;
the interfaces are defined here so future integrations have a stable contract.

## 1. Hardware Landscape & Status
| Hardware | Current state | Integration path |
|---|---|---|
| Card terminal (ZVT-OPI) | **simulated** (`cinehaus-pos-simulator`, Bar/Karte) | future: bridge to real ZVT terminal via terminal driver; keep same HTTP contract |
| Cash drawer | simulated (`drawer_opened`, `drawer_jam`) | future: printer/drawer via receipt printer SDK |
| Receipt printer | browser print (`admin_pos_bon`, 80 mm) | future: ESC/POS driver |
| Ticket scanner | QR payload validation (`admin_scan`, `tickets.scan`) | scanner input pastes/scans signed JSON |
| Projector / DCP server | not integrated | planned: read-only playback status per hall |
| KDM (Key Delivery Message) | not managed | planned: KDM inbox + expiry tracker (`Auffuehrung`–`Film` scope) |
| DCP ingest | not managed | planned: ingest checklist per screening |

## 2. Simulator Boundary (today)
- POS payment: `services/pos_payment_simulator/` (Rev. 61) — HTTP/JSON, loopback, dev only;
  file fallback `dev_and_test/simulations/pos_terminal_state.json`.
- All hardware state is **simulated** — no production hardware calls exist in `app/`.

## 3. Planned Integration Contracts
```mermaid
flowchart LR
    APP[kino monolith] -->|HTTP/JSON| SIM[POS simulator]
    APP -.->|future| ZVT[Card terminal driver]
    APP -.->|future| DCP[DCP / KDM tracker tables]
    APP --> SCAN[QR scan page admin_scan]
    SCAN --> PAYLOAD[signed QrHash JSON]
```
- **DCP/KDM domain (proposed):** tables `DcpAuftrag` (film, hall, ingest status, checksum),
  `KdmNachricht` (film, serial, valid_from/until, server). Both idempotent via the single
  schema file; seeded demo rows only in Dev/Test.
- **Rule:** any hardware integration must stay optional (`integration_enabled()`), log into
  `AenderungsLog`, and never block core booking when unavailable.

## 4. Security & Compliance Notes
- DCP/KDM handling touches licensed content — access restricted (permission-gated admin view),
  audit every status change.
- Card terminal contract must never store PAN; only `masked_pan` + `terminal_ref` as today.

## Cross-References
- [POS & concessions](./03_pos_and_concessions.md) · [Ticketing engine](./01_ticketing_and_seat_engine.md)
- [Integration architecture](../02_Architecture_and_SystemDesign/04_integration_architecture.md)
