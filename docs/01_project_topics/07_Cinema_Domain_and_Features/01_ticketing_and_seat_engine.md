# Ticketing & Seat Engine

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Discovery & Domain Analyst

## Executive Summary
The seat engine is the single source of truth for seat availability, seat holds and
booking commits for both the public web flow and the standalone Kassensystem. It combines
a DB UNIQUE guard, a 5-minute pessimistic `Sitzsperre` and one atomic checkout transaction.

## 1. Seat State Machine

```mermaid
stateDiagram-v2
    [*] --> Frei
    Frei --> Gesperrt: select seat (Sitzsperre, TTL 5 min)
    Gesperrt --> Frei: TTL expires / cancel
    Gesperrt --> Belegt: atomic checkout commit
    Belegt --> [*]
```

## 2. Data Guard & Locking
- **Hard guard:** `Res_beinh_Platz` UNIQUE `UQ_Sitz_belegt (ID_Auffuehrung, Reihe, Spalte)`
  — concurrent commits fail with error 1062 → rollback + friendly message.
- **Soft guard:** `Sitzsperre` (ID_Auffuehrung, Reihe, Spalte, ID_Benutzer, Erstellt);
  `sitz_sperren()` uses INSERT IGNORE + `sitzsperren_bereinigen(5)`; `gesperrte_sitze_holen()`
  merges holds into the occupied set for the seat map.
- **Ownership check at checkout:** `pos_booking.php` verifies each seat hold belongs to the
  current cashier and is younger than 5 minutes before inserting (see §4).

## 3. Seat Catalogue & Pricing
- `Platz` (Reihe, Spalte, ID_Saal, ID_Klasse, Sitztyp) ⨝ `Sitzklasse` (Preis).
- Pair seats (`Sitztyp='paar'`) add `paar_zuschlag`; dynamic pricing applies per seat
  (`dynamischen_preis_berechnen`), see [pricing](../06_AI_and_Automation/02_dynamic_pricing_and_scheduling.md).

## 4. Checkout Transaction (web and POS share one truth)
Sequence (`pos_booking.php` / `controllers/seats.php`):
1. Re-validate seats: existence, not occupied, own active hold.
2. Sum prices server-side; compute discount chain.
3. Payment validation (simulator gateway or local helpers).
4. `BEGIN` → `INSERT Reservierung` → `INSERT Res_beinh_Platz` (each seat) →
   (POS only) `KassenTransaktion` + `KassenZahlung` → `COMMIT`.
5. On success: `sitz_entsperren()`, `query_cache_invalidieren('stats')`, receipt/Bon.

## 5. Edge Cases
| Case | Behaviour |
|---|---|
| Seat occupied already | reject with message; map shows `belegt` |
| Seat held by someone else | `already_locked` → map shows `gesperrt` |
| Hold expired during checkout | error "Sitzreservierung abgelaufen – bitte Saalplan neu laden" |
| Concurrent commit same seat | UNIQUE 1062 → rollback + "Bitte neue Auswahl treffen" |
| Lounge hall without Special | booking blocked (lounge halls are event-only) |

## Cross-References
- [Core schemas](../03_Database_and_DataModels/02_core_schemas.md)
- [POS & concessions](./03_pos_and_concessions.md) · [Slice blueprint 02 (Kassensystem)](../02_Architecture_and_SystemDesign/slice_blueprints/02_kassensystem_pos_and_seat_booking.md)
