# DB — FK- / Index-Integritätsreport (A-12)

> **Zweck:** Schema-Vollständigkeit (33 Basis-Tabellen + `FilmReihe` = 34), FKs auf existierende Tabellen, Indizes (u. a. `IDX_Film_classic/_serie/_jahr`), neue Archiv-Spalten.
> **Quellen (15.12.2026):** `kino/sql/cinehausdb.sql` (33 `CREATE TABLE`), `kino/sql/03_archive_migration.sql` (`FilmReihe` + Archiv-Spalten/Indizes/FKs), `kino/sql/*` (11 SQL-Dateien).
> **Status:** `[x]` G1-04 (A-12) erledigt.

## 1. Tabellenliste — 34 (33 + `FilmReihe`)

**`cinehausdb.sql` (33):** `Film`, `Saal`, `Sitzklasse`, `Special`, `Benutzer`, `LoginVersuch`, `AenderungsLog`, `Konfiguration`, `KiLog`, `ChatNachricht`, `gaestebuch`, `Auffuehrung`, `Platz`, `Reservierung`, `Gutschein`, `Snack`, `Res_position`, `Res_beinh_Platz`, `WikiArtikel`, `KiChunk`, `Webhook`, `WebhookLog`, `ApiZugriff`, `KontaktAnfrage`, `News`, `Zahlung`, `MailOutbox`, `Rechnung`, `MitgliedAbo`, `Mitarbeiter`, `PersonalRolle`, `RolleRecht`, `MitarbeiterRolle`.

**`03_archive_migration.sql` (1):** `FilmReihe` (Z.25–31; `ID_Reihe` PK, `UQ_FilmReihe_Name`).

→ **Gesamt: 34 Tabellen** (33 Basis + `FilmReihe`) — bestätigt.

## 2. Neue Archiv-Spalten — vorhanden

**`Film`** (`03_archive_migration.sql` Z.36–40):
`is_classic` tinyint(1) NOT NULL DEFAULT 0 · `series_id` bigint UNSIGNED NULL · `series_order` int NULL · `Erscheinungsjahr` smallint NULL · `Regisseur` varchar(120) NULL.
Zusätzlich: `Genre` varchar(25) → varchar(60) (Z.43–49, guarded).

**`gaestebuch`** (`03_archive_migration.sql` Z.93–96):
`ID_Film` bigint UNSIGNED NULL · `ID_Benutzer` bigint UNSIGNED NULL · `Bewertung` tinyint(3) UNSIGNED NULL · `Erstellt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP.

## 3. Foreign Keys — 28 eindeutige Constraints

> Gesamt: **26 `FOREIGN KEY`-Vorkommen** in `cinehausdb.sql` (25 eindeutige Namen; `FK_Auffuehrung_Special` erscheint sowohl im `CREATE TABLE` Z.518 als auch als guarded `ALTER` Z.534) + **3** in `03_archive_migration.sql` (Z.86, 111, 120) = **28 eindeutige FK-Constraints**.

| Constraint | Von → Nach | Fundstelle (cinehausdb.sql) |
|---|---|---|
| `FK_Special_Film` | `Special.ID_Film` → `Film.ID_Film` (SET NULL) | Z.282 |
| `FK_AenderungsLog_Benutzer` | `AenderungsLog.ID_Benutzer` → `Benutzer.ID_Benutzer` (SET NULL) | Z.391–392 |
| `FK_Auffuehrung_Film` | `Auffuehrung.ID_Film` → `Film.ID_Film` | Z.516 |
| `FK_Auffuehrung_Saal` | `Auffuehrung.ID_Saal` → `Saal.ID_Saal` | Z.517 |
| `FK_Auffuehrung_Special` | `Auffuehrung.ID_Special` → `Special.ID` | Z.518 / Z.534 (guarded) |
| `FK_Platz_Saal` | `Platz.ID_Saal` → `Saal.ID_Saal` | Z.607 |
| `FK_Platz_Klasse` | `Platz.ID_Klasse` → `Sitzklasse.ID_Klasse` | Z.608 |
| `FK_Reservierung_Auffuehrung` | `Reservierung.ID_Auffuehrung` → `Auffuehrung.ID_Auffuehrung` | Z.697 |
| `FK_Reservierung_Benutzer` | `Reservierung.ID_Benutzer` → `Benutzer.ID_Benutzer` (SET NULL) | Z.738 |
| `FK_Gutschein_Benutzer` | `Gutschein.ID_Benutzer` → `Benutzer.ID_Benutzer` (CASCADE) | Z.761–762 |
| `FK_ResPosition_Res` | `Res_position.ID_Reservierung` → `Reservierung.ID_Reservierung` (CASCADE) | Z.890–891 |
| `FK_ResPosition_Snack` | `Res_position.ID_Snack` → `Snack.ID` | Z.892–893 |
| `FK_ResPlatz_Res` | `Res_beinh_Platz.ID_Reservierung` → `Reservierung.ID_Reservierung` | Z.908 |
| `FK_ResPlatz_Auffuehrung` | `Res_beinh_Platz.ID_Auffuehrung` → `Auffuehrung.ID_Auffuehrung` | Z.909 |
| `FK_Reservierung_Gutschein` | `Reservierung.ID_Gutschein` → `Gutschein.ID` (SET NULL) | Z.922 |
| `FK_Gutschein_Reservierung` | `Gutschein.ID_Reservierung` → `Reservierung.ID_Reservierung` (SET NULL) | Z.931 |
| `FK_KiChunk_Wiki` | `KiChunk.ID_Wiki` → `WikiArtikel.ID_Wiki` (CASCADE) | Z.963–964 |
| `FK_Zahlung_Reservierung` | `Zahlung.ID_Reservierung` → `Reservierung.ID_Reservierung` (SET NULL) | Z.1172–1173 |
| `FK_Rechnung_Reservierung` | `Rechnung.ID_Reservierung` → `Reservierung.ID_Reservierung` (SET NULL) | Z.1238–1239 |
| `FK_MitgliedAbo_Benutzer` | `MitgliedAbo.ID_Benutzer` → `Benutzer.ID_Benutzer` (CASCADE) | Z.1382–1383 |
| `FK_Mitarbeiter_Benutzer` | `Mitarbeiter.ID_Benutzer` → `Benutzer.ID_Benutzer` (CASCADE) | Z.1427–1428 |
| `FK_Mitarbeiter_ErstelltVon` | `Mitarbeiter.ID_ErstelltVon` → `Benutzer.ID_Benutzer` (SET NULL) | Z.1429–1430 |
| `fk_rr_rolle` | `RolleRecht.ID_Rolle` → `PersonalRolle.ID_Rolle` (CASCADE) | Z.1467–1468 |
| `fk_mr_ben` | `MitarbeiterRolle.ID_Benutzer` → `Benutzer.ID_Benutzer` (CASCADE) | Z.1477–1478 |
| `fk_mr_rolle` | `MitarbeiterRolle.ID_Rolle` → `PersonalRolle.ID_Rolle` (CASCADE) | Z.1479–1480 |
| `FK_Film_Reihe` | `Film.series_id` → `FilmReihe.ID_Reihe` (SET NULL) | 03 Z.85–86 |
| `FK_Gaestebuch_Film` | `gaestebuch.ID_Film` → `Film.ID_Film` (SET NULL) | 03 Z.110–111 |
| `FK_Gaestebuch_Benutzer` | `gaestebuch.ID_Benutzer` → `Benutzer.ID_Benutzer` (SET NULL) | 03 Z.119–120 |

**Referenzierte Tabellen (alle vorhanden):** `Film`, `Benutzer`, `Saal`, `Special`, `Sitzklasse`, `Auffuehrung`, `Reservierung`, `Snack`, `Gutschein`, `WikiArtikel`, `PersonalRolle`, `FilmReihe` → **0 dangling FKs**.

## 4. Indizes

- `cinehausdb.sql`: **34 eindeutige `KEY`/`UNIQUE KEY`-Definitionen** (28 `IDX_*` + 6 `UQ_*`-Kombinationen), u. a. `IDX_Reservierung_Auffuehrung`, `IDX_Auffuehrung_Film`, `IDX_Snack_Kategorie`, `IDX_MailOutbox_Status`, `UQ_Sitz_belegt`, `UQ_Gutschein_Code`, `UQ_Rechnung_Nummer`.
- `03_archive_migration.sql` (guarded, Z.54–104): **`IDX_Film_classic`** (`is_classic`), **`IDX_Film_serie`** (`series_id`), **`IDX_Film_jahr`** (`Erscheinungsjahr`), **`IDX_Gaestebuch_Film`** (`ID_Film`).
- `FilmReihe`: `UQ_FilmReihe_Name` (Z.30).
→ **`IDX_Film_classic` / `IDX_Film_serie` / `IDX_Film_jahr` vorhanden/nachgewiesen.**

## 5. Abnahme G1-04

- [x] Tabellen **34** gezählt (33 in `cinehausdb.sql` + `FilmReihe` in `03_archive_migration.sql`).
- [x] Alle 28 FK-Constraints referenzieren existierende Tabellen (0 dangling).
- [x] Indizes vorhanden/nachgewiesen (inkl. `IDX_Film_classic/_serie/_jahr`).
- [x] Neue Spalten `Film.{is_classic,series_id,series_order,Erscheinungsjahr,Regisseur}` und `gaestebuch.{ID_Film,ID_Benutzer,Bewertung,Erstellt}` verifiziert.
