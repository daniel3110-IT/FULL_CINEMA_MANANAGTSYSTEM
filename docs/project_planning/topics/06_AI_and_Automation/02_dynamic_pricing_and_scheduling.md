# Dynamic Pricing & Scheduling Automation

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Backend Developer

## Executive Summary
Ticket prices are computed per seat at booking time by a rule engine (`Preisregel`) plus
built-in surcharges/discounts. This document describes the calculation chain, seeding,
and the planned LLM-assisted pricing/forecast integration.

## 1. Price Calculation Chain
1. **Base price** — `Sitzklasse.Preis` (+ pair surcharge `paar_zuschlag` for `Sitztyp='paar'`).
2. **Dynamic rule** — `dynamischen_preis_berechnen(price, auffuehrungId, weekdayN, uhrzeit)`:
   rules matched by `Wochentag`/`UhrzeitVon`–`UhrzeitBis`/`ID_Film`/`ID_Saal`; multiplier
   first, then fixed discount.
3. **Member discount** — `mitglied_rabatt()` (default 15 % on ticket sum).
4. **Voucher/Kombi/loyalty** — applied after seat sum (web combo checkout).

```mermaid
flowchart LR
    B[Base seat price] --> P{pair seat?}
    P -->|yes| PZ[+ paar_zuschlag]
    P -->|no| D
    PZ --> D[Dynamic rule multiplier]
    D --> M[Member discount]
    M --> V[Voucher / combo / loyalty]
    V --> T[Reservierung.GesamtPreis]
```

## 2. Seeded Rules (Rev. 53)
| Name | Weekday | Time | Multiplier |
|---|---|---|---|
| Weekend surcharge Saturday (+20%) | `sa` | – | 1.20 |
| Weekend surcharge Sunday (+20%) | `so` | – | 1.20 |
| Late-night surcharge (22:00–23:59, +10%) | – | 22:00–23:59 | 1.10 |

Admin CRUD: `?seite=admin_pricing_rules` (`pricing.manage`, mgmt-only).

## 3. Scheduling & Forecasting
- **KPI aggregation:** `php dev_and_test/tes_seed/aggregate_kpi.php --all` fills `TagesKPI` (date + revenue/occupancy).
- **Forecast:** `admin_forecasting` button calls the configured LLM → rows in `Prognose`.
  Without AI: friendly error "Forecast failed: …" (no fatal).
- **Staff shifts** (`Schicht`): `admin_shifts` start/end flow, `Reservierung.ID_Schicht` link.
- **Gantt overlap guard:** `admin_schedule` conflict detection per hall/time on save.

## 4. Edge Cases & Rules
- Rules: most specific first; inactive (`Aktiv=0`) skipped.
- Money: DECIMAL(10,2); rounding `round(...,2)` at each stage boundary only.
- Timezone: DB session UTC (`SET time_zone = "+00:00"`); display local Europe/Berlin.
- Never trust client-side prices: recomputed inside the booking transaction.

## Cross-References
- [Ticketing & seat engine](../07_Cinema_Domain_and_Features/01_ticketing_and_seat_engine.md)
- [Screening & programming](../07_Cinema_Domain_and_Features/02_screening_and_programming.md)
- [AI use cases](01_ai_use_cases_overview.md)
