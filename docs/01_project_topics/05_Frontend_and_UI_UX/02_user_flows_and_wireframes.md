# User Flows & Wireframes

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Senior UI/UX Designer

## Executive Summary
This document describes the key end-to-end flows: the customer web booking, the box-office
Kassensystem sale (Rev. 60A), and the admin configuration/test flows. Wireframes are ASCII
skeletons matching the actual CSS layout.

## 1. Web Booking Flow (customer)
```mermaid
flowchart LR
    A[Program] --> B[Film detail] --> C[Screening pick]
    C --> D[Seat map: choose seats]
    D --> E[Lock: Sitzsperre 5 min]
    E --> F[Login/guest details]
    F --> G[Checkout: voucher/combo/loyalty]
    G --> H[Commit: Reservierung + Rechnung + PDF]
```

## 2. Kassensystem Flow (box office — Rev. 60A)
```mermaid
flowchart TD
    S1[?seite=admin_pos] --> S2[Choose Film · Uhrzeit · Saal]
    S2 --> S3[Load Saalplan]
    S3 --> S4[Select free seats → Sitze reservieren]
    S4 --> S5[Cart: count + Summe]
    S5 --> S6{Bar oder Karte}
    S6 -->|Bar| S7[Gegeben input → Rueckgeld]
    S6 -->|Karte| S8[Terminal simulation OK/reject/timeout]
    S7 --> S9[Zahlung abschließen]
    S8 --> S9
    S9 --> S10[admin_pos_bon&zahlung=ID: Bon print]
```

### Wireframe — POS workspace (muted palette)
```
┌──────────────────────────────────────────────────────────────┐
│ Kassensystem                                  ← Zurück zum MI │
├──────────────────────────────────────────────────────────────┤
│ [Kassenstatus]  Session #12 · Start 50,00 € · Bar 120 € …    │
│ [Verkauf]       Vorstellung wählen ▾  [Saalplan laden]        │
│ [Saalplan]      R1 [ ][ ][×][⏳][ ]   (frei/belegt/gesperrt)   │
│ [Warenkorb]     2 Sitze · 18,00 €  [Bar▾] Gegeben 20,00 [Pay] │
│ [Tagesabschluss] expected drawer …     [Kasse schließen]      │
│ [Belege & Transaktionen]  …  [Bon]                            │
│ [Kassenbuch]     current session ledger                       │
└──────────────────────────────────────────────────────────────┘
```

## 3. Admin POS Config & Simulator Test (Rev. 61)
1. Admin-Interface → System & Einstellungen → POS-Konfiguration.
2. Set simulator mode (disabled/dev_simulator/manual_offline), URL (`http://127.0.0.1:9090`),
   register/terminal IDs; **Verbindung testen (Health)**; **Test-Zahlung (Karte, 1 Cent)**;
   preset select (`auto/approved/declined/timeout/insufficient_funds/random_realistic`).
3. Result JSON rendered in a `<pre>` block; audit entry `pos_simulator_test`.

## 4. Receipt Preview & Layout Controls (Rev. 59)
- `?seite=admin_receipts&vorschau=<ID>` shows controls left, live A4 page + PDF iframe right.
- Controls: logo toggle, header/footer text, font size 9–18 px, margin 4–30 px, paper width 58/80/A4.
- Persisted to `app/cache/beleg_layout.json` (CSRF + audit `beleg_layout_geaendert`).

## 5. Edge Cases
- No upcoming screenings → explicit empty state on Verkauf card.
- Cart `Abbrechen` → `sitz_entsperren()` + session cart cleared.
- Insufficient cash → inline error, seat holds remain active (retry within TTL).

## Cross-References
- [UI architecture](./01_ui_architecture.md) · [Design system](./03_design_system_and_theming.md)
- [POS & concessions domain](../07_Cinema_Domain_and_Features/03_pos_and_concessions.md)
