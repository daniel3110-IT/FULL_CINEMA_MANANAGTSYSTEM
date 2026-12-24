# SaaS Business Model — CINEHAUS

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Lead Technical Strategist

## Executive Summary
CINEHAUS is offered as a multi-tenant SaaS for cinema operators. The technical foundation is a
single database (`cinodamenDB`) with a tenant table (`Mandant`) and tenant-scoped presentation
(`tenant_css_overrides`, `Mandant.TokenOverrides` JSON). This document describes the commercial
layers, the tenant lifecycle and how the architecture supports them.

## 1. Pricing Tiers (draft)
| Tier | Target | Included |
|---|---|---|
| **Lite** | Single-screen, seasonal | Web program, seat booking, basic POS, vouchers (`stack_registry.json` → `lite.modules_core`) |
| **Standard** | 1–3 screens | + loyalty (`TreuePunkte`), dynamic pricing (`Preisregel`), analytics (`TagesKPI`) |
| **Pro** | Multi-hall, multi-site | + external SaaS links (`ExternerLink`), forecasting (`Prognose`), AI assistant |

Tier feature gating is described in `stack_registry.json` → `lite.modules_core` / `modules_optional`
and the `CINEHAUS_INTEGRATION_LITE` flag.

## 2. Tenant Model
- **Default tenant:** ID 1 `CINEHAUS` (subdomain NULL) — cannot be deleted.
- **Onboarding:** admin creates a `Mandant` row (subdomain, JSON token overrides limited to
  `--ch-*` CSS keys), then runs the standard seed chain for that tenant scope.
- **Data ownership:** every reservation, invoice and POS transaction belongs to a tenant via
  the `ID_Mandant` scope (see [tenant isolation](../03_Database_and_DataModels/03_tenant_isolation_and_indexing.md)).

## 3. Revenue Mechanics inside the Product
- **Dynamic pricing** (`Preisregel`, multipliers/discounts) increases yield per screening.
- **Loyalty** (`TreuePunkte`: 10 pts/€, redemption 100 pts = 5.00 €) drives repeat visits.
- **Concessions** (snacks/combo builder) lift average basket at the POS.

```mermaid
flowchart LR
    T[Mandant = tenant] --> S[Subdomain / Theme Overrides]
    T --> F[Feature tier]
    F --> L[lite.modules_core]
    F --> O[modules_optional]
    T --> D[(Tenant-scoped data)]
```

## 4. FinOps / Cost Discipline (AI development)
- Model routing 85/12/3: PLAN `qwen/qwen3.6-plus`, ACT `deepseek/deepseek-v4.1-flash-1214`;
  frontier escalation requires explicit human approval.
- Host tooling: no GPU/AI containers in the dev stack; LLM access is configuration-driven.

## 5. KPIs
| KPI | Source |
|---|---|
| Occupancy rate per screening | `Res_beinh_Platz` vs `Platz` capacity |
| Revenue per show | `Reservierung.GesamtPreis` |
| Average basket | POS `KassenTransaktion.BetragBrutto` |
| Repeat rate | `TreuePunkte` history / `Benutzer` |

## Cross-References
- [Project vision](./01_project_vision.md) · [Personas](./03_user_personas_and_roles.md)
- [SaaS multi-tenancy architecture](../02_Architecture_and_SystemDesign/02_saas_multi_tenancy.md)
- [Ticketing & seat engine](../07_Cinema_Domain_and_Features/01_ticketing_and_seat_engine.md)
