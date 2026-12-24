# Migration Runbook — Rev. 66 / Slice 1 + Slice 5 (Schema Sync + IMAX Format)

> **Status (dev):** Both migrations were applied and verified successfully on the
dev database (`cinodamenDB`) (62 + 8 statements, 0 errors; all
tables/columns present; the `Film.Format` enum includes the IMAX variants).

## Slice 5 — IMAX format migration

File: `app/sql/12_slice05_imax_format.sql`

- Extends `Film.Format` to `enum('2D','3D','IMAX','2D+IMAX','3D+IMAX')`
  (idempotent via `information_schema` guard; a film can be kept as standard, IMAX
  or both versions).
- Ensures the IMAX hall "Violett" (`ID_Saal = 7`) carries `Typ='imax'` and
  `Formate='2D+3D'`.

Apply as below (same command, different file).

**Goal:** Fixes the four reported PDO fatal errors on partially migrated
`cinodamenDB` databases (dev/test). The migration is **idempotent** —
re-running it is harmless.

## Affected failure cases

| Error | Location | Cause |
|---|---|---|
| `SQLSTATE[42S02] Table 'cinodamenDB.GruppenBuchung' doesn't exist` | `controllers/member.php:181` (My CineClub → group cinema) | Rev. 63 tables missing |
| `SQLSTATE[42S22] Unknown column 'Land' in 'SELECT'` | `controllers/member.php:192` (My CineClub → profile) | user columns missing |
| `SQLSTATE[42S02] Table 'cinodamenDB.ExternerLink' doesn't exist` | `controllers/admin_external_links.php:77` | Rev. 60B table missing |
| `SQLSTATE[42S02] Table 'cinodamenDB.KassenSession' doesn't exist` | `includes/pos_session.php:14` (POS system) | Rev. 60A tables missing |

## Migration

File: `app/sql/11_slice01_schema_sync.sql`

Content (all statements guarded / `IF NOT EXISTS` / `INSERT IGNORE`):
1. POS system: `KassenSession`, `KassenTransaktion`, `KassenZahlung` (+ `pos.use` for role 3)
2. `ExternerLink` + seed rows (Nextcloud, external booking system)
3. Group booking: `GruppenBuchung`, `GruppenTeilnehmer`, `GruppenSitz`
4. `Benutzer` columns: `Land`, `Strasse`, `Plz`, `Ort`, `BevorzugterSaal`,
   `FavoritenGenres`, `SprachPraeferenz`, `Barrierefreiheit`, `NewsletterOptIn`,
   `PushOptIn`, `MitgliederID`, `QrMitgliederCode`, `Mitgliedschaft`,
   `MitgliedBis`, `TreuePunkteGuthaben`, `LoyaltyTier` (+ unique key, FK)
5. Member tables: `MitgliedPraeferenz`, `TreueStufe` (+ seeds),
   `TreuePraemie` (+ seeds), `MitgliedPraemie`, `TreuePunkte`, `Merkliste`,
   `Sitzpraeferenz`, `FilmJournal`
6. Film collections: `FilmKollektion`, `KollektionFilm`
7. Archive metadata: `FilmReihe`; `Film` columns `is_classic`, `series_id`,
   `series_order`, `Erscheinungsjahr`, `Regisseur` (+ index)

## Apply (dev stack)

```bash
# Option A — container (recommended, dev stack cinehaus-dev):
cd dev_and_test/docker_dev
docker exec -i cinehaus-db mariadb -u root -p"$MARIADB_ROOT_PASS" < ../../app/sql/11_slice01_schema_sync.sql

# Option B — host client (DB port is bound only on 127.0.0.1:3306):
mariadb -u root -p -h 127.0.0.1 < app/sql/11_slice01_schema_sync.sql
```

## Verification

```sql
USE cinodamenDB;
SELECT TABLE_NAME FROM information_schema.TABLES
 WHERE TABLE_SCHEMA = 'cinodamenDB'
   AND TABLE_NAME IN ('KassenSession','KassenTransaktion','KassenZahlung',
                      'ExternerLink','GruppenBuchung','GruppenTeilnehmer',
                      'GruppenSitz','FilmKollektion','KollektionFilm');
-- Expect: 9 rows

SHOW COLUMNS FROM Benutzer LIKE 'Land';
SHOW COLUMNS FROM Benutzer LIKE 'SprachPraeferenz';
-- Expect: 1 row each
```

Then check the affected pages:
- `index.php?seite=member&tab=gruppe` — no fatal error, group list empty/populated
- `index.php?seite=member&tab=profil` — profile form loads
- `index.php?seite=admin_external_links` — link list loads
- `index.php?seite=admin_pos` — POS system starts (open/close session)

## Defensive PDO handling (code side)

Regardless of the migration, the reported queries were wrapped with `try/catch`
(`PDOException`) — pages degrade gracefully (empty lists,
log entry via `error_log`) instead of aborting with HTTP 500:

- `app/controllers/member.php` — GruppenBuchung query, profile SELECT
- `app/includes/member_actions.php` — `member_loyalty_uebersicht()` base SELECT
- `app/controllers/admin_external_links.php` — link list (shows note about missing migration)
- `app/includes/pos_session.php` — `pos_session_offen/eroeffnen/schliessen`

## Production handover

Production stays AI-free. The file `11_slice01_schema_sync.sql` contains only
deterministic SQL (no app dependencies) and can be applied 1:1 by the
DB owner. No code deploy needed for the schema part; the PHP changes are pure
error handling.
