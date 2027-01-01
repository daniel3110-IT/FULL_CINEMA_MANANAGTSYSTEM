# Core Schemas

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Database Architect

## Executive Summary
Key table definitions relevant to booking, POS and links. The authoritative source is
`app/sql/cinehausdb.sql` — this document records the contracts consumed by code.

## 1. Booking Core
```sql
-- Seats currently booked for a screening (UNIQUE UQ_Sitz_belegt guards double booking)
CREATE TABLE IF NOT EXISTS `Res_beinh_Platz` (
  `ID_Reservierung` bigint UNSIGNED NOT NULL,
  `ID_Auffuehrung`  bigint UNSIGNED NOT NULL,
  `Reihe`           smallint UNSIGNED NOT NULL,
  `Spalte`          smallint UNSIGNED NOT NULL,
  UNIQUE KEY `UQ_Sitz_belegt` (`ID_Auffuehrung`, `Reihe`, `Spalte`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pessimistic 5-minute seat hold (Rev. 53), reused by POS (Rev. 60A)
CREATE TABLE IF NOT EXISTS `Sitzsperre` (
  `ID_Auffuehrung` bigint UNSIGNED NOT NULL,
  `Reihe`          smallint UNSIGNED NOT NULL,
  `Spalte`         smallint UNSIGNED NOT NULL,
  `ID_Benutzer`    bigint UNSIGNED NULL,
  `Erstellt`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```
`Reservierung` insert shape (mirrored by `pos_booking.php`):
`(ID_Auffuehrung, ID_Benutzer, Name, Mail, Anzahl, GesamtPreis, ID_Gutschein)`.

## 2. POS Tables (Rev. 60A)
```sql
CREATE TABLE `KassenSession` (
  `ID_KassenSession` bigint UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ID_Benutzer` bigint UNSIGNED NOT NULL,
  `EroeffnetAm` datetime DEFAULT CURRENT_TIMESTAMP,
  `GeschlossenAm` datetime NULL,
  `Startbestand` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `Status` enum('offen','geschlossen') DEFAULT 'offen'
);
CREATE TABLE `KassenTransaktion` (
  `ID_KassenTransaktion` bigint UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ID_KassenSession` bigint UNSIGNED NOT NULL,
  `ID_Reservierung` bigint UNSIGNED NULL,
  `ID_Benutzer` bigint UNSIGNED NOT NULL,
  `Typ` enum('ticket','snack','combo','storno') DEFAULT 'ticket',
  `BetragBrutto` DECIMAL(10,2) NOT NULL,
  `Waehrung` char(3) DEFAULT 'EUR',
  `ErstelltAm` datetime DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE `KassenZahlung` (
  `ID_KassenZahlung` bigint UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ID_KassenTransaktion` bigint UNSIGNED NOT NULL,
  `Zahlungsart` enum('bar','karte') NOT NULL,
  `Betrag` DECIMAL(10,2) NOT NULL,
  `Gegeben` DECIMAL(10,2) NULL,
  `Rueckgeld` DECIMAL(10,2) NULL,
  `TerminalRef` varchar(64) NULL,
  `Status` enum('simuliert','bestaetigt','fehlgeschlagen') DEFAULT 'simuliert',
  `Zeit` datetime DEFAULT CURRENT_TIMESTAMP
);
```

## 3. External Links (Rev. 60B)
```sql
CREATE TABLE `ExternerLink` (
  `ID_ExternerLink` int UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `Name` varchar(100) NOT NULL, `Beschreibung` varchar(255) NULL,
  `UrlVorlage` varchar(255) NOT NULL, `Icon` varchar(32) DEFAULT 'info',
  `LdapGruppe` varchar(80) NULL, `Sortierung` int DEFAULT 100,
  `Aktiv` tinyint(1) DEFAULT 1, `ErstelltAm` datetime DEFAULT CURRENT_TIMESTAMP
);
```

## 4. Permission Seeds
```sql
INSERT INTO `RolleRecht` (`ID_Rolle`, `Recht`)
SELECT 3, 'pos.use' FROM DUAL WHERE NOT EXISTS (…);
-- links.use for all PersonalRolle rows (guarded)
```

## 5. Edge Cases
- `Res_beinh_Platz` UNIQUE violation (1062) → controller rolls back with a user message.
- `Sitzsperre` cleanup: `sitzsperren_bereinigen(5)` purges rows older than 5 minutes.

## Cross-References
- [ER overview](01_er_diagram_and_overview.md) · [Indexes and schema rules](03_indexing_and_schema_rules.md)
- [POS & concessions](../07_Cinema_Domain_and_Features/03_pos_and_concessions.md)

## Rev. 84 core schema notes

- `TableReservation` / `BarPreorder` carry `RecordMode enum('prod','dev','sim') DEFAULT 'prod'` from day one.
- Existing ledger tables receive `RecordMode` via guarded `information_schema` ALTERs (S5a).
- `WikiArtikel.Visibility` drives the RBAC-RAG filter in `rag_suche()` (S6c).
- All new identifiers are English (AGENT.md §9.1); legacy German identifiers stay untouched.
- Sole schema file: `app/sql/cinehausdb.sql` (root import only; app user DML-only).
