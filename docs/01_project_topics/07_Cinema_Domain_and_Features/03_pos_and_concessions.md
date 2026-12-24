# POS (Kassensystem) & Concessions

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Backend Developer

## Executive Summary
Rev. 60A introduced a standalone **Kassensystem** (`?seite=admin_pos`) with five register
modules, atomic checkout, register sessions and Bar/Karte payment. Rev. 61 added an HTTP
simulator container. Concessions (snacks, combo builder) are available in the web flow and
retained for future POS snack sales.

## 1. Register Modules (`views/admin_pos.php`)
| Module | Content |
|---|---|
| **Kassenstatus** | open session, Startbestand, Bar/Karte sums + counts |
| **Verkauf** | Film → Uhrzeit → Saal select, Saalplan grid, cart, payment |
| **Tagesabschluss** | expected drawer = Startbestand + Bar; close session |
| **Belege & Transaktionen** | last 50 `KassenTransaktion` + `KassenZahlung` (+ Bon link) |
| **Kassenbuch** | current session ledger |

## 2. Payment Flow

```mermaid
sequenceDiagram
    actor Cashier
    participant POS as admin_pos
    participant BOOK as pos_booking.php
    participant GW as pos_payment_client.php
    participant SIM as cinehaus-pos-simulator :9090
    Cashier->>POS: select seats → Sitze reservieren
    POS->>POS: sitz_sperren() → session cart
    Cashier->>POS: Bar/Karte + Zahlung abschließen
    POS->>BOOK: pos_buchung_abschliessen(...)
    BOOK->>GW: pos_zahlung_gateway(art, summe, gegeben)
    alt pos_sim ON + POS_SIM_BASE_URL
        GW->>SIM: card/authorize | cash/settle (idempotent)
        SIM-->>GW: approved/settled | declined | timeout
    else OFF or unreachable
        GW->>GW: local pos_zahlung_bar/karte (file sim)
    end
    BOOK->>BOOK: transaction: Reservierung + Res_beinh_Platz + Kassen* → COMMIT
    BOOK-->>POS: redirect admin_pos_bon&zahlung=<id>
```

## 3. Payments
- **Bar:** server computes `Rueckgeld = Gegeben − Summe`; reject if short.
  Simulator `bar=reject` → "kein Wechselgeld" error (file state) / `DRAWER_ERROR` (container).
- **Karte:** simulator `ok|reject|timeout`; `TerminalRef` stored (e.g. `AUTH-…` / `SIM-…`).
- **Status:** `KassenZahlung.Status` = `simuliert` (card) / `bestaetigt` (cash) / `fehlgeschlagen`.
- Receipt: `admin_pos_bon` (80 mm print view, `window.print()`), reprint from Belege table.

## 4. Concessions
- Web: snack builder & combo (`?modus=combo`), `Res_position` snapshots (Einzelpreis at booking time).
- POS: `KassenTransaktion.Typ` supports `snack`/`combo` (snack sale UI is a planned follow-up).

## 5. Edge Cases
- POS not opened yet → session auto-opens on first booking (Startbestand 0).
- Abort cart → `sitz_entsperren()` + holds cleared.
- RBAC: `pos.use` on `box_office`; `admin_pos_config` (`pos.manage`) mgmt only.

## Cross-References
- [Ticketing & seat engine](./01_ticketing_and_seat_engine.md) · [Simulator contract](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/06_POS_SIMULATOR_CONTRACT.md)
- [Slice blueprint 02b (POS container)](../02_Architecture_and_SystemDesign/slice_blueprints/02b_pos_payment_simulator_container.md)
