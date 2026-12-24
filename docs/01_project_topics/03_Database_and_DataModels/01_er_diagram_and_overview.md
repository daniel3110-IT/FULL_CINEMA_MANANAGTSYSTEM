# ER Diagram & Database Overview

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Database Architect

## Executive Summary
The CINEHAUS schema is a single idempotent SQL file (`app/sql/cinehausdb.sql`, 45+ tables
after Rev. 56; Rev. 60A added `KassenSession`, `KassenTransaktion`, `KassenZahlung`;
Rev. 60B added `ExternerLink`). All tables: InnoDB, utf8mb4, guarded `CREATE TABLE IF NOT EXISTS`
plus `information_schema` ALTER guards and `INSERT IGNORE` seeds.

## 1. Core ER Diagram

```mermaid
erDiagram
    Film ||--o{ Auffuehrung : hat
    Saal ||--o{ Auffuehrung : spielt_in
    Saal ||--o{ Platz : enthaelt
    Sitzklasse ||--o{ Platz : klassifiziert
    Auffuehrung ||--o{ Reservierung : gebucht_fuer
    Reservierung ||--o{ Res_beinh_Platz : belegt
    Auffuehrung ||--o{ Sitzsperre : gesperrt
    Benutzer ||--o{ Reservierung : kunde
    Reservierung ||--o| Rechnung : erzeugt
    Reservierung ||--o{ Zahlung : bezahlt_mit
    KassenSession ||--o{ KassenTransaktion : bucht
    KassenTransaktion ||--|| KassenZahlung : enthaelt
    Reservierung ||--o| KassenTransaktion : verknuepft
    Mandant ||--o{ Reservierung : tenant_scope
    Schicht ||--o{ Reservierung : schicht_ref
```

## 2. Domain Groups
| Group | Tables |
|---|---|
| Catalog | `Film`, `FilmReihe`, `CastCrew`, `FilmCastCrew`, `SpecialCastCrew`, `Special`, `Snack`, `GalerieBild`, `News`, `WikiArtikel`, `KiChunk` |
| Screening & seats | `Auffuehrung`, `Saal`, `Platz`, `Sitzklasse`, `Sitzsperre` |
| Booking & money | `Reservierung`, `Res_beinh_Platz`, `Res_position`, `Zahlung`, `Rechnung`, `Gutschein`, `Preisregel`, `TreuePunkte` |
| POS (Rev. 60A) | `KassenSession`, `KassenTransaktion`, `KassenZahlung` |
| Identity/RBAC | `Benutzer`, `PersonalRolle`, `RolleRecht`, `MitarbeiterRolle`, `Mitarbeiter`, `LoginVersuch` |
| SaaS/ops | `Mandant`, `Schicht`, `TagesKPI`, `Prognose`, `ExternerLink` (Rev. 60B), `WebhookQueue`, `ApiZugriff`, `MailOutbox`, `AenderungsLog`, `Konfiguration` |

## 3. Conventions
- Money: `DECIMAL(10,2)` / `DECIMAL(8,2)` everywhere (no double/float columns).
- Money audit query: `information_schema.COLUMNS … DATA_TYPE <> 'decimal'` → 0 rows expected.
- Seeds: fixed ID bands (users 100–199, bookings 9001–9099, etc.), fictional data only.

## 4. Multi-Tenancy Note
Shared schema; tenant via `Mandant` (see [tenant isolation](./03_tenant_isolation_and_indexing.md)).

## Cross-References
- [Core schemas](./02_core_schemas.md) · [Multi-tenancy](../02_Architecture_and_SystemDesign/02_saas_multi_tenancy.md)
- [Ticketing engine](../07_Cinema_Domain_and_Features/01_ticketing_and_seat_engine.md)

## Rev. 84 schema additions (guarded, idempotent, English identifiers)

| Table | Purpose |
|---|---|
| `MenuItem`, `MenuPlan`, `DiningTable`, `TableReservation` | Gastronomy/restaurant domain (menu, combos, tables, slots; `RecordMode` D6) |
| `BarDrink`, `BarPreorder` | Luxury bar (signature drinks/cellar; queue-free pre-orders with `RecordMode`) |
| `Holiday`, `TipPool` | Payroll calendar + daily tip pools (`RecordMode`) |
| `OpsZone` | Floor/zone registry (foyer, halls, lounges, club, kitchen, bar) |

Guard themes: `Saal.Typ` enum gains `club` (halls 10–15 added; 8/9 untouched, D2);
`Benutzer.AccountMode` + `RecordMode` on `Reservierung`, `Zahlung`, `Rechnung`,
`KassenTransaktion`, `MitarbeiterZeiterfassung`, `Schicht` (D6); `MitarbeiterZeiterfassung.CostCenter`
(kino/gastronomie/bar); `Schicht.Zone`; `WikiArtikel.Visibility` (public/staff/mgmt/accounting).
Seeded ID bands: MenuItem 1–15, MenuPlan 1–4, DiningTable 1–10, BarDrink 1–12, OpsZone 1–6;
mode accounts 88001–88002 (`cli/seed_mode_accounts.php`).
