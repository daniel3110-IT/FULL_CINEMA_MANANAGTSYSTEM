# 02 — Data model (MariaDB `cinodamenDB`)

> Rev. 11.3 · State December 2026 · Schema source: `app/sql/cinehausdb.sql` (idempotent).
> All tables: InnoDB, utf8mb4/utf8mb4_unicode_ci, real foreign keys.
> Rev. 9: + `KiLog`, `ChatNachricht`, `WikiArtikel`, `KiChunk`, `Webhook`,
> `WebhookLog`, `ApiZugriff` as well as `Reservierung.GeaendertAm` (AI/API/sync).
> Rev. 11.1–11.3: + `Saal.Typ` extended by `imax`/`lounge` (9 color-name halls, A3),
> `Sitzklasse` 4 "Lounge", `Snack.Kombifaehig` (A2), `Film.TrailerEnUrl`/
> `Film.PosterUrl` (A4), config keys `kombi_rabatt_prozent/ab` (A2).
> Rev. 20: + `Saal.Formate` ENUM `2D|2D+3D` (Rot + IMAX "Violett" 3D-capable, A3).
> Rev. 30: + `Mitarbeiter` table, `Benutzer.Email` nullable, `Rolle` ENUM +
> `mitarbeiter`, config keys `verwaltung_bereiche`/`kasse_*` (see section 3).
> Rev. 31: + config keys `nextcloud_*` (AIO Docker integration, section 3.3).
> Rev. 44/45 (archive): + `FilmReihe` table → **34 tables** (33 base in `cinehausdb.sql` +
> `FilmReihe` in `03_archive_migration.sql`); `Film` + `is_classic`, `series_id` (FK),
> `series_order`, `Erscheinungsjahr`, `Regisseur`; `gaestebuch` + `ID_Film` (FK),
> `ID_Benutzer` (FK), `Bewertung`, `Erstellt`; indexes `IDX_Film_classic`,
> `IDX_Film_serie`, `IDX_Film_jahr`, `IDX_Gaestebuch_Film`.
> Feature documentation: [`09_archive_feature.md`](09_archive_feature.md).

## 1. Entity relationships

```mermaid
erDiagram
    Film ||--o{ Auffuehrung : "runs as"
    FilmReihe ||--o{ Film : "series_id"
    Saal ||--o{ Auffuehrung : "takes place in"
    Special ||--o{ Auffuehrung : "assigned to"
    Saal ||--o{ Platz : "has"
    Sitzklasse ||--o{ Platz : "categorizes"
    Auffuehrung ||--o{ Res_beinh_Platz : "occupied seats"
    Benutzer ||--o{ Reservierung : "books"
    Auffuehrung ||--o{ Reservierung : "draws on"
    Reservierung ||--o{ Res_beinh_Platz : "comprises"
    Reservierung ||--o{ Res_position : "comprises"
    Snack ||--o{ Res_position : "booked as"
    Benutzer ||--o{ Gutschein : "owns"
    Reservierung ||--o| Gutschein : "redeemed with"
    Benutzer ||--o{ AenderungsLog : "caused"
    Benutzer ||--o{ ChatNachricht : "conducts (account binding)"
    WikiArtikel ||--o{ KiChunk : "splits into"
    Webhook ||--o{ WebhookLog : "delivers to"

    Film {
        bigint ID_Film PK
        varchar Titel
        varchar Genre
        int FSK
        varchar Laenge
        double Preis "standard ticket"
        double LogenPreis
        tinyint Aktiv "soft delete (Rev. 4)"
        text Beschreibung
        enum_Format "2D | 3D (Rev. 8)"
        enum_Sprache "DE | OV (Rev. 8)"
        date Premiere "official start (Rev. 8)"
        varchar Trailer "YouTube URL DE (Rev. 8/phase 3)"
        varchar TrailerEnUrl "YouTube URL EN (Rev. 11.2/A4)"
        varchar PosterUrl "real poster e.g. TMDB (Rev. 11.2/A4); empty = generator SVG"
        tinyint is_classic "archive classic flag (Rev. 44/45)"
        bigint series_id "FK → FilmReihe.ID_Reihe (Rev. 44/45)"
        int series_order "position within series (Rev. 44/45)"
        smallint Erscheinungsjahr "release year for archive filter (Rev. 44/45)"
        varchar Regisseur "director metadata (Rev. 44/45)"
    }
    Saal {
        bigint ID_Saal PK
        varchar Name "color names Rev. 11.1/A3: Rot/Blau/Grün/Gelb/Orange/Türkis/Violett/Gold/Platin (9 halls)"
        enum_Typ "gross | klein | imax | lounge (Rev. 11.1/A3)"
        enum_Formate "2D | 2D+3D (Rev. 20/A3: Rot + IMAX-Violett 3D-capable)"
    }
    Sitzklasse {
        tinyint ID_Klasse PK
        varchar Name "Standard/Komfort/Loge/Lounge (Lounge = Rev. 11.1/A3, €25.00)"
        decimal Preis
        char Farbe
    }
    Platz {
        int Reihe PK
        int Spalte PK
        bigint ID_Saal FK_PK
        tinyint ID_Klasse FK
        enum_Sitztyp "normal | paar (Rev. 6)"
        tinyint PaarGruppe "1-3 per hall"
    }
    Special {
        bigint ID PK
        varchar Name
        text Beschreibung
        enum_Kategorie "special | deal (Rev. 8)"
        tinyint Aktiv
    }
    Auffuehrung {
        bigint ID_Auffuehrung PK
        date Datum
        time Uhrzeit
        bigint ID_Saal FK
        bigint ID_Film FK
        bigint ID_Special FK "nullable (Rev. 8)"
    }
    Benutzer {
        bigint ID_Benutzer PK
        varchar Email UK "login name"
        varchar Name
        varchar PassHash "argon2id"
        enum_Rolle "kunde | mgmt"
        tinyint Aktiv
        datetime CreatedAt
    }
    Reservierung {
        bigint ID_Reservierung PK
        bigint ID_Auffuehrung FK
        bigint ID_Benutzer FK "nullable"
        varchar Name
        varchar Mail
        int Anzahl
        enum_Status "reserviert | abgeholt | storniert"
        decimal GesamtPreis "after voucher (Rev. 8)"
        bigint ID_Gutschein FK "nullable (Rev. 8)"
        datetime GeaendertAm "webhook sync + revenue (Rev. 9)"
    }
    Res_beinh_Platz {
        bigint ID_Reservierung PK_FK
        bigint ID_Auffuehrung FK
        int Reihe PK
        int Spalte PK
    }
    Res_position {
        bigint ID PK
        bigint ID_Reservierung FK "ON DELETE CASCADE"
        bigint ID_Snack FK
        int Anzahl
        decimal Einzelpreis "price snapshot"
    }
    Snack {
        bigint ID PK
        enum_Kategorie "getraenk|snack|essen|special|suesse|eis|menue"
        varchar Name
        varchar Beschreibung
        varchar Groesse "portion label"
        int VolumenMl "drinks"
        int GewichtG "snacks/sweets/ice cream"
        decimal Preis
        varchar Allergene
        tinyint Aktiv "soft delete (phase 4)"
        tinyint Kombifaehig "selectable in combo builder (Rev. 11.1/A2)"
    }
    Gutschein {
        bigint ID PK
        bigint ID_Benutzer FK "nullable (admin code)"
        varchar Code UK "cryptographic, CH-XXXXX-XXXXX"
        enum_Typ "betrag | prozent"
        decimal Wert
        enum_Status "offen | eingeloest | gesperrt (Rev. 8)"
        datetime EingeloestAm
        bigint ID_Reservierung FK "ON DELETE SET NULL"
        datetime ErstelltAm
    }
    Konfiguration {
        varchar Schluessel PK "e.g. paar_zuschlag, ki_*, api_token_env, kombi_rabatt_prozent/ab (Rev. 11.1/A2)"
        text Wert "TEXT since Rev. 9 (long ki_system_prompts)"
        varchar Beschreibung
    }
    WikiArtikel {
        bigint ID_Wiki PK
        varchar Titel
        mediumtext Inhalt "verified content (Rev. 9)"
        varchar Kategorie
        tinyint Aktiv
        datetime Erstellt
        datetime Aktualisiert
    }
    KiChunk {
        bigint ID_Chunk PK
        bigint ID_Wiki FK "ON DELETE CASCADE"
        int Seq
        mediumtext Text
        longblob Embedding "float32 little-endian"
        varchar Modell "embedding model (reindex on change)"
    }
    ChatNachricht {
        bigint ID_Chat PK
        char Session_ID "IDX (Session_ID, Erstellt)"
        bigint ID_Benutzer FK "nullable, NULL = guest (Rev. 9)"
        enum_Rolle "system | user | assistant"
        text Inhalt
        datetime Erstellt
    }
    KiLog {
        bigint ID_KiLog PK
        datetime Zeit
        enum_Zweck "chat | embed | playground"
        varchar Modell
        int Tokens_in
        int Tokens_out
        int Dauer_ms
        varchar Fehler "nullable"
    }
    Webhook {
        bigint ID PK
        varchar URL
        enum_Event "reservierung_geaendert"
        tinyint Aktiv
        datetime Erstellt
    }
    WebhookLog {
        bigint ID PK
        datetime Zeit
        bigint ID_Webhook "nullable"
        bigint ID_Reservierung "nullable"
        tinyint Erfolg
        varchar Info
    }
    ApiZugriff {
        bigint ID PK
        datetime Zeit
        varchar IP
        varchar Endpunkt
        tinyint Erfolg
    }
    KontaktAnfrage {
        bigint ID PK
        datetime Zeit
        char Session_ID "spam limit per session"
        varchar Name
        varchar Email
        text Nachricht
        enum_Status "neu | bearbeitet (Rev. 10)"
    }
    gaestebuch {
        bigint id PK
        varchar name
        varchar mail
        text text
        bigint ID_Film FK "nullable (Rev. 44/45)"
        bigint ID_Benutzer FK "nullable (Rev. 44/45)"
        tinyint Bewertung "1..5 (Rev. 44/45)"
        datetime Erstellt "Rev. 44/45"
    }
    FilmReihe {
        bigint ID_Reihe PK
        varchar Name UK "UNIQUE UQ_FilmReihe_Name"
        text Beschreibung
    }
    LoginVersuch {
        bigint ID PK
        varchar Email
        varchar IP
        tinyint Erfolg
        datetime Zeit
    }
    AenderungsLog {
        bigint ID PK
        datetime Zeit
        bigint ID_Benutzer FK "ON DELETE SET NULL"
        varchar Aktion
        varchar Objekt
        text Detail
    }
```

## 2. Important constraints & invariants

| Constraint | Table | Effect |
|---|---|---|
| `UQ_Sitz_belegt` UNIQUE(ID_Auffuehrung, Reihe, Spalte) | Res_beinh_Platz | double bookings of a seat are impossible at DB level (even under race conditions → mysqli error 1062) |
| `UQ_Benutzer_Email` UNIQUE(Email) | Benutzer | login name unique |
| `UQ_Gutschein_Code` UNIQUE(Code) | Gutschein | no duplicate redemption codes |
| `UQ_ResPosition_Res_Snack` UNIQUE(ID_Reservierung, ID_Snack) | Res_position | one position per item per booking (quantities are aggregated) |
| `FK_ResPosition_Res` ON DELETE CASCADE | Res_position | cancellation/deletion clears snack positions too |
| `FK_Gutschein_Reservierung` ON DELETE SET NULL | Gutschein | deleting a reservation decouples the voucher (history remains) |
| `FK_AenderungsLog_Benutzer` ON DELETE SET NULL | AenderungsLog | audit history survives user deletion |
| `FK_KiChunk_Wiki` ON DELETE CASCADE | KiChunk | deleting an article clears all chunks/embeddings too |
| `IDX_Chat_Session` (Session_ID, Erstellt) | ChatNachricht | history + rate limit per session/account performant |
| `IDX_KiLog_Zeit` / `IDX_WebhookLog_Zeit` / `IDX_ApiZugriff_Zeit` | logs | evaluation "last 20/15 entries" + rate-limit windows |
| `Session_ID` + time-window count | KontaktAnfrage | spam limit: max. 5 contact requests per session/10 min (analogy chat rate limit) |

## 3. Price logic (short form)

- **Seat price** = `Sitzklasse.Preis` (+ `Konfiguration.paar_zuschlag` for
  `Platz.Sitztyp = 'paar'`).
- **Ticket checkout** (`reserv_ticket`): quantity × `Film.Preis`.
- **Combo checkout** (`sitze?modus=kombi`): seats + snacks (`Snack.Preis`,
  snapshot in `Res_position.Einzelpreis`) − voucher (`betrag`: min(value,
  sum); `prozent`: sum × value/100), result in `Reservierung.GesamtPreis`.
- All amounts are calculated **server-side** from the DB and rounded to cents;
  the client only delivers selection IDs and quantities.

## 4. News table (Rev. 17 — mini CMS)

```sql
CREATE TABLE IF NOT EXISTS `News` (
  `ID`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Kategorie`    varchar(40)  NOT NULL DEFAULT 'Allgemein',
  `TitelDE`      varchar(160) NOT NULL,          -- required
  `TextDE`       text         NOT NULL,          -- required
  `TitelEN`      varchar(160) DEFAULT NULL,      -- optional (fallback: DE)
  `TextEN`       text         DEFAULT NULL,
  `PubliziertAm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GueltigBis`   date         DEFAULT NULL,      -- NULL = unlimited
  `Aktiv`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID`),
  KEY `IDX_News_Publiziert` (`PubliziertAm`),
  KEY `IDX_News_Aktiv_Gueltig` (`Aktiv`, `GueltigBis`)
);
```

**CMS logic (Administration → News, `admin_news`):**
- Publicly visible only if `Aktiv = 1` **and** (`GueltigBis` NULL or
  `>= CURDATE()`) — expired entries disappear automatically.
- Bilingualism: EN fields optional, fallback to DE (`news_feld()` in
  `pages/news.php`).
- Migration: merged into `sql/cinehausdb.sql` since Rev. 30 (the ONLY SQL
  file; run as root — the app user has DML only).
- Demo seed: `cli/seed_news.php` (ID range 6001–6007: 6 active + 1
  expired demo). Since Rev. 30 the same entries are ALSO static seeds in
  `sql/cinehausdb.sql` (fresh installs show news without any seed run).

## 3. Rev. 30/31 additions (staff management, POS config, Nextcloud)

> Schema source: `app/sql/cinehausdb.sql` (the ONLY SQL file since Rev. 30 –
> all former per-revision migrations merged; idempotent, guarded ALTERs
> upgrade legacy databases in place).

### 3.1 `Benutzer` changes (Rev. 30)
- `Email` → **nullable**: staff/admins log in with USERNAME only
  (`WHERE Email = ? OR Name = ?` in `pages/login.php`); customers still
  register with an email.
- `Rolle` ENUM extended: `kunde | mitarbeiter | mgmt` — hierarchy
  mgmt ⊇ mitarbeiter ⊇ kunde (`includes/auth.php::hat_rolle()`, helper
  `ist_personal()`).
- Rev. 24–27 fields unchanged (`KundenNummer`, profile fields,
  `Mitgliedschaft/MitgliedSeit/MitgliedBis`).

### 3.2 New table `Mitarbeiter` (Rev. 30)
| Column | Type | Note |
|---|---|---|
| `ID_Mitarbeiter` | bigint UNSIGNED AI **PK** | |
| `ID_Benutzer` | bigint UNSIGNED **UNIQUE** | login account; FK → `Benutzer` (CASCADE) |
| `PersonalNummer` | varchar(20) **UNIQUE** | pattern `P-######` |
| `Rolle` | ENUM(`admin`,`mitarbeiter`) | **admins are employees too** (role `admin`) |
| `Abteilung` / `Notiz` | varchar(60) / varchar(255) | e.g. Kasse, Einlass, Service |
| `ID_ErstelltVon` | bigint UNSIGNED NULL | creating admin; FK → `Benutzer` (SET NULL) |
| `Erstellt` | datetime | |

Employees can ONLY be created/changed by admins (page `admin_employees`,
`requireRolle('mgmt')`); legacy staff accounts can be synced into the
directory ("Bestands-Konten aufnehmen").

### 3.3 Configuration keys (Rev. 30/31, table `Konfiguration`)
- **Rev. 30:** `verwaltung_bereiche` (ordered JSON list driving the
  management interface – extensible), `kasse_aktiv`, `kasse_zahlarten`
  (`["bar","ec"]` = cash + EC/Girocard), `kasse_provider`
  (`eigen|sumup|zettle|stripe`), `kasse_terminal_env` (env NAME only –
  secret rule Rev. 24/29).
- **Rev. 31:** `nextcloud_aktiv` (default `0`), `nextcloud_url` (default
  `http://localhost:8080` – local Nextcloud AIO Docker stack),
  `nextcloud_user_env`, `nextcloud_app_password_env` (env NAMES only),
  `nextcloud_sync_pfad` (WebDAV, default `/remote.php/dav/files`).

### 3.4 Demo/test accounts (Rev. 30.1, `cli/seed_personal.php`)
Fixed ID ranges (idempotent): **110–117** 8 test customers · **120–123**
4 staff accounts (shared password; `Mitarbeiter` entries P-000101–P-000104;
two WITHOUT email → username-only login demo) · **130** admin demo
(`admin@cinehaus.local` + P-000001, role `admin`; existing accounts keep
their password) · **140–141** 2 member accounts with active `MitgliedAbo`
rows. All logins documented in `test_credentials.md` (committed, fictional).

## 5. Rev. 44/45 archive additions (source: `app/sql/03_archive_migration.sql`)

### 5.1 New table `FilmReihe` (1 → **34 tables total**)
`ID_Reihe` bigint UNSIGNED AI PK · `Name` varchar(110) NOT NULL (UNIQUE `UQ_FilmReihe_Name`) · `Beschreibung` text NULL.

### 5.2 `Film` — new columns
| Column | Type | Note |
|---|---|---|
| `is_classic` | tinyint(1) NOT NULL DEFAULT 0 | archive classic flag |
| `series_id` | bigint UNSIGNED NULL | FK `FK_Film_Reihe` → `FilmReihe.ID_Reihe` (ON DELETE SET NULL) |
| `series_order` | int NULL | position within the series |
| `Erscheinungsjahr` | smallint NULL | release year (archive filter) |
| `Regisseur` | varchar(120) NULL | director metadata |

Also widened: `Film.Genre` varchar(25) → varchar(60) (guarded ALTER, 03 Z.43–49).

### 5.3 `gaestebuch` — new columns
| Column | Type | Note |
|---|---|---|
| `ID_Film` | bigint UNSIGNED NULL | FK `FK_Gaestebuch_Film` → `Film.ID_Film` (ON DELETE SET NULL) |
| `ID_Benutzer` | bigint UNSIGNED NULL | FK `FK_Gaestebuch_Benutzer` → `Benutzer.ID_Benutzer` (ON DELETE SET NULL) |
| `Bewertung` | tinyint(3) UNSIGNED NULL | rating |
| `Erstellt` | datetime NOT NULL DEFAULT CURRENT_TIMESTAMP | creation timestamp |

### 5.4 Archive indexes
- `IDX_Film_classic` (`Film.is_classic`)
- `IDX_Film_serie` (`Film.series_id`)
- `IDX_Film_jahr` (`Film.Erscheinungsjahr`)
- `IDX_Gaestebuch_Film` (`gaestebuch.ID_Film`)

Feature details, route/API and seeds: [`09_archive_feature.md`](09_archive_feature.md).

## Rev. 46 (M-5 / M4) schema additions

| Table | File | Purpose |
|---|---|---|
| `CastCrew` | `app/sql/09_castcrew_migration.sql` | Cast/crew personalities, i18n (`Name`/`NameEn`, `Rolle`/`RolleEn`, `Beschreibung`/`BeschreibungEn`), EN falls back to original |
| `FilmCastCrew` | `app/sql/09_castcrew_migration.sql` | Film link (role, `Sortierung`), FK Film/CastCrew CASCADE |
| `SpecialCastCrew` | `app/sql/09_castcrew_migration.sql` | Special/launch-event link, FK Special/CastCrew CASCADE |
| `gaestebuch.Status` | `app/sql/cinehausdb.sql` (guarded) | Moderation: `pending|approved|rejected` (default pending; legacy rows approved once) |
| `UQ_Gaestebuch_UserFilm` | `app/sql/cinehausdb.sql` (guarded) | One rating per user + film (upsert) |
| `IDX_Gaestebuch_Film_Status` | `app/sql/cinehausdb.sql` (guarded) | Aggregate queries (avg/count, approved only) |
| `WebhookQueue` | `app/sql/cinehausdb.sql` | Rev. 46 (M-2) retry queue (Event, Payload, Versuche, NaechsterVersuch) + due index |

Seed files: `08_seed_media_and_test.sql` (test films 100–108, Master Admin), `10_seed_film_expansion.sql` (real films 109–124, franchises 6–10, archive parts 125–134, screenings 300–317, 5 personalities).
