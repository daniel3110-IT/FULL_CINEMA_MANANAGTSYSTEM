# Rev. 63 — Schema & Seed Reference (DDL Summary + Contracts)

> **Authoritative DDL:** `app/sql/cinehausdb.sql` — Rev. 63 block (append-only,
> idempotent, before the final status SELECT). This file is the human-readable
> contract; the SQL file is the source of truth.

## 1. New/modified objects (all idempotent: `IF NOT EXISTS` / guarded / `INSERT IGNORE`)

### 1.1 `Benutzer` — 10 additive columns (guarded `ADD COLUMN IF NOT EXISTS`)

| Column | Type | Purpose | GDPR note |
|---|---|---|---|
| `Land` | varchar(60) NOT NULL DEFAULT 'DE' | full address | business data, DSGVO Art. 6(1b) |
| `BevorzugterSaal` | bigint UNSIGNED NULL → FK `Saal` | preferred cinema hall | preference, opt-in editable |
| `FavoritenGenres` | varchar(200) NULL | JSON array of genres | preference, opt-in editable |
| `SprachPraeferenz` | enum('DE','OV','OmU','Dubbed') DEFAULT 'DE' | language/subtitle preference | preference |
| `Barrierefreiheit` | varchar(200) NULL | accessibility needs | sensitive — member + need-to-know admin only |
| `NewsletterOptIn` | tinyint(1) DEFAULT 0 | consent flag | explicit consent (Art. 7) |
| `PushOptIn` | tinyint(1) DEFAULT 0 | consent flag | explicit consent (Art. 7) |
| `MitgliederID` | varchar(20) NULL UNIQUE | `CH-M-000001` membership ID (QR pass) | pseudonymous identifier |
| `QrMitgliederCode` | varchar(64) NULL | HMAC-SHA256 member pass payload | derived pseudonym |
| `LoyaltyTier` | enum('bronze','silver','gold','platinum') DEFAULT 'bronze' | derived from `TreuePunkteGuthaben` | – |
| *(pre-existing)* | `Geburtsdatum`, `Telefon`, `Strasse`, `Plz`, `Ort` | Rev. 25 — FSK age check | existing |

Indexes: `UQ_Benutzer_MitgliederID`, `FK_Benutzer_BevorzugterSaal` (both guarded).

### 1.2 New tables (12)

| Table | PK | Key columns | Slice |
|---|---|---|---|
| `MitgliedPraeferenz` | `ID_Praeferenz` | ID_Benutzer→Benutzer, PraeferenzTyp enum(genre/auditorium/language/accessibility), Wert, Prioritaet | S6 |
| `TreueStufe` | `ID_Stufe` | Schluessel UNIQUE (bronze/silver/gold/platinum), MinPunkte, RabattProzent, Vorteile JSON | S7 |
| `TreuePraemie` | `ID_Praemie` | Name, PunkteKosten, Typ enum(freiticket/snack/rabatt/vip), Wert | S7 |
| `MitgliedPraemie` | `ID_MitgliedPraemie` | ID_Benutzer, ID_Praemie, Code UNIQUE (`CH-LOY-#####`), Status, GueltigBis | S7 |
| `Merkliste` | `ID_Merkliste` | UNIQUE (ID_Benutzer, ID_Film), Benachrichtigen | S8 |
| `Sitzpraeferenz` | `ID_Sitzpraeferenz` | UNIQUE (ID_Benutzer, ID_Saal), Reihe, Spalte, Notiz | S8 |
| `FilmJournal` | `ID_Journal` | ID_Benutzer, ID_Film, ID_Reservierung NULL, BesuchtAm, Bewertung 1–5 NULL, Notiz | S10 |
| `GruppenBuchung` | `ID_Gruppe` | ID_Ersteller, ID_Auffuehrung, Code UNIQUE (`GRP-XXXXXX`), Status enum(offen/reserviert/bezahlt/storniert), GesamtBetrag | S9 |
| `GruppenTeilnehmer` | `ID_Teilnehmer` | ID_Gruppe CASCADE, ID_Benutzer NULL, Anteil, Status enum(eingeladen/beigetreten/bezahlt) | S9 |
| `GruppenSitz` | (ID_Gruppe, Reihe, Spalte) | ID_Auffuehrung | S9 |
| `FilmKollektion` | `ID_Kollektion` | Name UNIQUE, Typ enum(theme_week/director_spotlight/genre_series/oscar_winners/restored_4k/special_event), Start/EndDatum, Aktiv | S13 |
| `KollektionFilm` | (ID_Kollektion, ID_Film) | Sortierung, Notiz | S13 |

### 1.3 Static SQL seeds

- `TreueStufe` (4 rows): bronze 0 / silver 500 / gold 1500 / platinum 4000 points;
  RabattProzent 0 / 2 / 5 / 10 (display only until checkout wiring — safety note below).
- `TreuePraemie` (5 rows): Popcorn-Upgrade 300, 5€-Gutschein 250, Freiticket 500,
  Kombi-Upgrade 800, VIP-Premieren-Zugang 1200 points.
- `Konfiguration` keys: `gruppe_max_teilnehmer`=8, `journal_aktiv`=1, `merkliste_aktiv`=1,
  `loyalty_tier_aktiv`=1.

> **Safety note:** `TreueStufe.RabattProzent` is a *display/marketing* attribute.
> It does **not** change the existing checkout discount chain (member discount,
> `Preisregel`, `loyalty_euro_per_100_points`) — wiring it into pricing needs its
> own slice + acceptance tests.

## 2. `Film` catalog derivation (no new column)

Existing columns are sufficient — do **not** add a status column:

| Catalog state | Query rule |
|---|---|
| Now Showing | `Aktiv = 1 AND (Premiere IS NULL OR Premiere <= CURDATE())` |
| Upcoming | `Aktiv = 1 AND Premiere > CURDATE()` |
| Archive | `Aktiv = 0` (existing archive view) |
| Classics | `is_classic = 1` (Rev. 52 column) |

## 3. Seed contracts (PHP CLI, all idempotent, deterministic)

| Script | ID range | Content | Determinism |
|---|---|---|---|
| `dev_and_test/tes_seed/seed_movies_2026.php` | Film 401–422 | 12 Now Showing + 10 Upcoming (fictional titles, DE+EN metadata, Regisseur, Erscheinungsjahr) + 3 bookable showtimes per Now Showing film (slot-conflict guarded) | fixed data arrays |
| `dev_and_test/tes_seed/seed_archive_collections.php` | Film 501–530; Kollektion 1–8 | 20 classics (is_classic=1, Aktiv=1) + 10 archive (Aktiv=0) + 8 collections with title-resolved links | fixed arrays; links skip missing titles |
| `dev_and_test/tes_seed/seed_members_expanded.php` | Benutzer 2001–2150 | 6 documented edge cases + 144 generic members; MitgliedAbo, TreuePunkte history, MitgliedPraemie, Merkliste (3–8), FilmJournal (2–12), Sitzpraeferenz + MitgliedPraeferenz (every 5th), 5 GruppenBuchung + Teilnehmer + Sitze | `mt_srand(20261220)` |

All accounts password `Kunde#2026x` (argon2id via `passwort_hashen()`).
`seed_all.php` chain order: … `seed_films.php` → `seed_movies_2026.php` →
`seed_archive_collections.php` → `seed_members_expanded.php` → `import_knowledge.php`.

### 3.1 Member distribution (150 records, IDs 2001–2150)

| Group | Count | Notes |
|---|---:|---|
| Documented edge cases | 6 | 2001 standard/bronze · 2002 VIP/gold · 2003 platinum · 2004 minor (DOB 2012-05-14) · 2005 expired Abo · 2006 inactive (Aktiv=0) |
| Generic members | 144 | 10 cities, genre/language prefs; 10 deterministic minors (n % 14 === 0, DOB 2010–2013); ~30 % jahr / ~15 % monat memberships |
| Minors total | 11 | FSK edge-case coverage |
| Watchlist rows | ~700–1000 | 3–8 films per active member, `Benachrichtigen` mix |
| Journal rows | ~900–1400 | 2–12 per active member, ratings 1–5 or NULL |
| Group bookings | 5 | creators 2002/2003/2010/2020/2030, 3–6 participants, 2–4 seats each |

### 3.2 Collection catalogue (8)

70er Kult-Klassiker · 80er Blockbuster · 90er Meisterwerke · Oscar-Gewinner ·
4K-Restaurierungen · Sci-Fi Saga Marathon · Horror Night · Familien-Matinee.
Links resolve by film title at run time (missing titles are skipped).

## 4. Helper library — `app/includes/member_center.php`

| Function | Returns |
|---|---|
| `treue_stufen()` | active tiers ordered by MinPunkte (request-cached) |
| `treue_stufe_fuer_punkte(int $punkte)` | tier row for a balance |
| `treue_stufe_aktualisieren(int $benutzerId)` | recomputes + persists `Benutzer.LoyaltyTier` |
| `mitgliedsnummer(int $benutzerId)` | `CH-M-000001` |
| `mitglied_qr_berechnen(string $mitgliederId)` | HMAC-SHA256 (KINO_SECRET_KEY) or plain hash fallback |
| `mitglied_identitaet_sichern(int $benutzerId)` | ensures MitgliederID + QrMitgliederCode (idempotent) |
| `merkliste_filme(int $benutzerId)` | watchlist rows joined with Film |
| `journal_statistik(int $benutzerId)` | filme / bewertung_schnitt / top_genre |

All helpers degrade gracefully (empty array/string) when the Rev. 63 tables are absent.

## 5. Import order (fresh + existing DBs)

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql   # idempotent; adds Rev. 63 objects
php dev_and_test/tes_seed/seed_all.php                         # includes the 3 new seeders
# or individually:
php dev_and_test/tes_seed/seed_movies_2026.php
php dev_and_test/tes_seed/seed_archive_collections.php
php dev_and_test/tes_seed/seed_members_expanded.php
```

## 6. Verification SQL (expected values after full seed)

```sql
SELECT COUNT(*) FROM Benutzer WHERE ID_Benutzer BETWEEN 2001 AND 2150;  -- 150
SELECT LoyaltyTier, COUNT(*) FROM Benutzer WHERE ID_Benutzer BETWEEN 2001 AND 2150 GROUP BY 1;
SELECT COUNT(*) FROM Merkliste WHERE ID_Benutzer BETWEEN 2001 AND 2150;       -- > 0
SELECT COUNT(*) FROM FilmJournal WHERE ID_Benutzer BETWEEN 2001 AND 2150;     -- > 0
SELECT COUNT(*) FROM GruppenBuchung WHERE ID_Ersteller BETWEEN 2001 AND 2150; -- 5
SELECT COUNT(*) FROM Film WHERE ID_Film BETWEEN 401 AND 422;                  -- 22
SELECT COUNT(*) FROM Film WHERE ID_Film BETWEEN 501 AND 530;                  -- 30
SELECT COUNT(*) FROM FilmKollektion;                                          -- 8
SELECT COUNT(*) FROM KollektionFilm;                                          -- > 0
SELECT COUNT(*) FROM Film WHERE is_classic = 1;                               -- >= 20 (Bestand + neu)
SELECT COUNT(*) FROM TreueStufe WHERE Aktiv = 1;                              -- 4
SELECT COUNT(*) FROM TreuePraemie WHERE Aktiv = 1;                            -- 5
```

