# Tenant Isolation & Indexing

> **Superseded 2027-01-01:** see [`03_indexing_and_schema_rules.md`](03_indexing_and_schema_rules.md)
> for indexes, schema rules and storage. The tenant section below is history only (single-tenant
> since Rev. 57).

> **Version:** 1.0 · **Status:** Draft · **Last Updated:** 2026-12-20 · **Owner:** Database Architect

## Executive Summary
This document covers (1) how tenant separation is enforced today and what remains open,
(2) the indexing strategy for hot paths (booking, POS, statistics, links), and (3) migration
rules for the single idempotent schema file.

## 1. Tenant Isolation (historical — superseded by Rev. 57)

> **Rev. 57 (single-tenant cleanup):** all multi-tenant code was removed
> (`Mandant`, `includes/tenant.php`, `admin_tenant`, `tenant.manage`,
> `tenant_css_overrides()`). CINEHAUS is single-tenant; this section is kept as
> history for the indexing/retention rules in §2–§4.
> **Rev. 83 (S23) truth-sync:** this table previously still listed the removed
> tenant features as ✅ — corrected.

| Concern | Implementation | Status |
|---|---|---|
| Tenant registry | removed (Rev. 57) | ⛔ gone |
| Presentation overrides | removed — theme tokens live in `tokens.css` + `[data-theme]` | ⛔ gone |
| Data scoping | single tenant — no tenant identifiers on rows | — |
| Tenant admin | removed (`admin_tenant`) | ⛔ gone |
| Resolution source | none | — |

**Rules for contributors:** single tenant — do not reintroduce `ID_Mandant` or
tenant parameters; theming happens exclusively via `--ch-*` tokens in
`app/assets/css/tokens.css`.

## 2. Indexing Strategy (hot paths)
| Table | Index | Purpose |
|---|---|---|
| `Auffuehrung` | `IDX_Auffuehrung_Datum` (`Datum`) | program/schedule queries, stats |
| `Auffuehrung` | `IDX_Auffuehrung_Saal` (`ID_Saal`) | conflict detection |
| `Reservierung` | `IDX_Reservierung_Status_GeaendertAm` (`Status`,`GeaendertAm`) | statistics filters (Rev. 54) |
| `Res_beinh_Platz` | `UQ_Sitz_belegt` (`ID_Auffuehrung`,`Reihe`,`Spalte`) | double-booking guard |
| `Sitzsperre` | UNIQUE (`ID_Auffuehrung`,`Reihe`,`Spalte`) | hold idempotency |
| `KassenTransaktion` | `IDX_KassenTransaktion_Session` | session ledger |
| `KassenZahlung` | `IDX_KassenZahlung_Zeit` | daily closing / reports |
| `ExternerLink` | `IDX_ExternerLink_Aktiv` (`Aktiv`,`Sortierung`) | public link list |
| `Sitzsperre` lookups | indexed by `ID_Auffuehrung` | merge into seat map |

## 3. Migration Rules
- **One file only:** `app/sql/cinehausdb.sql` (idempotent, safe re-import).
- New table: `CREATE TABLE IF NOT EXISTS …` (InnoDB, utf8mb4, `COLLATE utf8mb4_unicode_ci`).
- New column: guarded `information_schema.COLUMNS` check + `PREPARE`/`EXECUTE` ALTER.
- New index: guarded `information_schema.STATISTICS` check.
- Seeds: `INSERT IGNORE` (fixed IDs) or `WHERE NOT EXISTS` guards (permission rows).
- Never alter money column types on live data without a guarded migration + audit note.

## 4. Retention & Data Hygiene
- `Sitzsperre`: TTL 5 min (purged lazily by `sitzsperren_bereinigen(5)`).
- `LoginVersuch`: rate-limit window 15 min (rows older than window are ignored).
- Test data lives only in Dev/Test (`dev_and_test/credentials/`, seed CLIs).

## Cross-References
- Single-tenant since Rev. 57 (no tenant layer; `Organization` models B2B customers)
- [Core schemas](02_core_schemas.md) · [Security & GDPR](../08_DevOps_Security_and_Deployment/03_security_and_gdpr_compliance.md)
