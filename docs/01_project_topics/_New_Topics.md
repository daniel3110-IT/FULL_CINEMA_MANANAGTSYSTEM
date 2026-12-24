# _New_Topics.md — Rev. 63 Technical Specification: Member Area Expansion & Catalog/Data Wave

> **Status:** PLAN complete (2026-12-20) → ACT implemented schema + seeds + docs;
> API v2 + UI slices pending → see [`Open_New_Topics.md`](Open_New_Topics.md).
> **Canonical intake home (Rev. 62 restructure):** intake row 7 in
> [`01_Vision_and_Concept/05_topic_intake_queue.md`](01_Vision_and_Concept/05_topic_intake_queue.md).
> This file is the detailed wave specification named by the master prompt.
> **DDL/seed reference:** [`_project-templates/06_rev63_schema_and_seeds.md`](_project-templates/06_rev63_schema_and_seeds.md) ·
> **Gates:** [`_project-templates/02_vertical_slice_checklist.md`](_project-templates/02_vertical_slice_checklist.md) ·
> **FinOps routing:** [`_project-templates/01_model_routing_table.md`](_project-templates/01_model_routing_table.md)
> (PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214`, 85/12/3, **0 frontier**).

## 1. Overview & wave architecture

Four pillars in one wave: **A** member area expansion (extended master data + 4
features), **B** 150+ member seed, **C** 20+ movie catalog (Now Showing & Upcoming),
**D** archive / classics / curated collections.

```mermaid
flowchart LR
    subgraph Member["Member Area (Pillar A)"]
        A1["A1 Stammdaten\nBenutzer + MitgliedPraeferenz"]
        A2["A2 CineClub Wallet\nTreueStufe · TreuePraemie · MitgliedPraemie"]
        A3["A3 CinePass · Merkliste\nSitzpraeferenz · QrMitgliederCode"]
        A4["A4 Gruppenkino\nGruppenBuchung · Teilnehmer · Sitz"]
        A5["A5 Journal & Statistik\nFilmJournal · journal_statistik()"]
    end
    subgraph Catalog["Catalog & Archive (Pillar C/D)"]
        C1["Now Showing / Upcoming\nFilm 401–422"]
        D1["Klassiker / Archiv\nFilm 501–530"]
        D2["Kollektionen\nFilmKollektion · KollektionFilm"]
    end
    subgraph Data["Seed Layer (Pillar B)"]
        B1["seed_members_expanded.php\nIDs 2001–2150"]
        B2["seed_movies_2026.php"]
        B3["seed_archive_collections.php"]
    end
    LIB["includes/member_center.php\nserver-side truth (tier · identity · watchlist · stats)"]
    MC["app/sql/cinehausdb.sql\nRev. 63 block (12 tables + 10 Benutzer columns)"]
    A1 & A2 & A3 & A4 & A5 --> LIB --> MC
    B1 --> MC
    B2 --> MC
    B3 --> MC
    C1 --> D2
    D1 --> D2
```

**Boundary rule (AGENTS.md §2b):** all loyalty/points/tier calculations, group shares
and pricing stay server-side (`member_center.php` + future API v2). Frontend renders only.

## 2. Pillar A1 — Extended member master data (slice S6)

`Benutzer` gains 10 additive, guarded columns (full table in
`_project-templates/06_rev63_schema_and_seeds.md` §1.1):
`Land`, `BevorzugterSaal` (FK Saal), `FavoritenGenres` (JSON),
`SprachPraeferenz` (DE/OV/OmU/Dubbed), `Barrierefreiheit`, `NewsletterOptIn`,
`PushOptIn`, `MitgliederID` (`CH-M-000001`, UNIQUE), `QrMitgliederCode` (HMAC),
`LoyaltyTier` (bronze/silver/gold/platinum).
Existing Rev. 25 fields (`Geburtsdatum`, `Telefon`, `Strasse`, `Plz`, `Ort`) cover
age verification for FSK checks (age = derived server-side from `Geburtsdatum`).

**GDPR / privacy:** consent flags (`NewsletterOptIn`, `PushOptIn`) are explicit
opt-ins (Art. 7 DSGVO); `Barrierefreiheit` is treated as sensitive (member +
need-to-know admin, member area UI masks it by default); `MitgliederID` /
`QrMitgliederCode` are pseudonymous identifiers; member can view/edit all own
fields; no production data in Dev/Test (`AGENTS.md` §2e).

**Acceptance criteria:**
1. Re-import of `cinehausdb.sql` succeeds idempotently with the 10 columns + FK + unique index.
2. New members seeded with complete master data (150 records, see Pillar B).
3. Server-side validation rejects invalid `SprachPraeferenz` values (enum) and non-numeric Plaza.

## 3. Pillar A2 — Feature 1: CineClub Loyalty & Rewards Wallet (slice S7)

```mermaid
erDiagram
    Benutzer ||--o{ TreuePunkte : sammelt
    Benutzer ||--o{ MitgliedPraemie : besitzt
    TreuePraemie ||--o{ MitgliedPraemie : praegt
    TreueStufe ||--o{ Benutzer : stufe
    Benutzer {
      enum LoyaltyTier "bronze|silver|gold|platinum"
      int TreuePunkteGuthaben
    }
    TreueStufe { varchar Schluessel "bronze|silver|gold|platinum" int MinPunkte decimal RabattProzent }
    TreuePraemie { varchar Name int PunkteKosten enum Typ }
    MitgliedPraemie { varchar Code "CH-LOY-#####" enum Status date GueltigBis }
```

**Tiers (seeded):** bronze 0 · silver 500 · gold 1500 · platinum 4000 points.
**Rewards (seeded):** Popcorn-Upgrade 300 · 5€-Gutschein 250 · Freiticket 500 ·
Kombi-Upgrade 800 · VIP-Premieren-Zugang 1200 points.

**API contract (v2, pending ACT slice):**

| Method | Path | Response (JSON envelope) |
|---|---|---|
| GET | `/api/v2/members/{id}/loyalty` | `{tier, bezeichnung, punkte, naechste_stufe:{schluessel, fehlend}, praemien:[...], historie:[...]}` |
| POST | `/api/v2/members/{id}/loyalty/redeem` | body `{id_praemie}` → `{code, status:'offen', gueltig_bis}` (server-side point check) |
| GET | `/api/v2/members/{id}/tier` | `{schluessel, vorteile:[...], fortschritt_pct}` |

**Server-side truth:** redemption recomputes balance in one transaction,
inserts a negative `TreuePunkte` row (`Quelle='redeem'`) and a `MitgliedPraemie`
row; `treue_stufe_aktualisieren()` persists `LoyaltyTier`.

**UI flow:** member area tab **„CineClub"** — tier badge + progress meter →
voucher catalog (cards with point cost) → „Einlösen" (CSRF, confirm) →
voucher code `CH-LOY-#####` with `qr_svg_erzeugen()` preview → history timeline.

**Acceptance criteria:** balance never goes negative; 250-pt redemption creates
one `MitgliedPraemie` + one `redeem` ledger row; UI shows tier progress; admin can
edit `TreueStufe`/`TreuePraemie` via SQL (admin CRUD is a follow-up, not in this slice).

## 4. Pillar A3 — Feature 2: Digital Ticket Pass, Watchlist & Seat Preferences (slice S8)

**Schema:** `Merkliste` (UNIQUE Benutzer+Film, `Benachrichtigen`),
`Sitzpraeferenz` (UNIQUE Benutzer+Saal, Reihe/Spalte/Notiz); identity columns
`Benutzer.MitgliederID` + `QrMitgliederCode`.
**Helpers:** `mitgliedsnummer()`, `mitglied_qr_berechnen()` (HMAC-SHA256 via
`KINO_SECRET_KEY`, plain-hash fallback), `mitglied_identitaet_sichern()`,
`merkliste_filme()`.

**API contract (v2, pending):**

| Method | Path | Notes |
|---|---|---|
| GET | `/api/v2/members/{id}/digital-pass` | `{mitglieder_id, qr_code, tier, gueltig_bis}` — QR SVG via `qr_svg_erzeugen()` |
| GET | `/api/v2/members/{id}/watchlist` | list joined with Film (Titel, Premiere, PosterUrl) |
| POST | `/api/v2/members/{id}/watchlist/{filmId}` | add (idempotent via UNIQUE) |
| DELETE | `/api/v2/members/{id}/watchlist/{filmId}` | remove |
| GET | `/api/v2/members/{id}/seat-preferences` | per-hall prefs |
| POST | `/api/v2/members/{id}/seat-preferences` | upsert `{id_saal, reihe, spalte, notiz}` |

**UI flow:** **„Mein CinePass"** — wallet-style card: member ID, tier badge,
QR hash preview (`qr_svg_erzeugen()`), validity; **„Merkliste"** — film grid with
„Kommt bald"-badge (Premiere > today) + bell toggle (`Benachrichtigen`);
**„Sitzpräferenzen"** — mini seat picker per hall (reads `Platz`), used as
suggestion in the booking flow (soft highlight only — no auto-booking).

**Acceptance criteria:** watchlist survives re-login; duplicate add is a no-op;
QR code is deterministic per member (same input → same hash); seat prefs
reject non-existent `Platz` combinations (server-side FK/validation).

## 5. Pillar A4 — Feature 3: Private Screening & Group Booking / Split-Pay (slice S9)

```mermaid
stateDiagram-v2
    [*] --> offen: POST /group-bookings (Code GRP-XXXXXX)
    offen --> reserviert: Teilnehmer beitreten + Sitze blockieren (Sitzsperre)
    reserviert --> bezahlt: alle Anteile bezahlt (Summe == GesamtBetrag)
    offen --> storniert: Ersteller bricht ab
    reserviert --> storniert: Frist abgelaufen / Ersteller bricht ab
    bezahlt --> [*]
```

**Schema:** `GruppenBuchung` (Code UNIQUE, Status, GesamtBetrag),
`GruppenTeilnehmer` (Anteil, Status eingeladen/beigetreten/bezahlt),
`GruppenSitz` (Block-Sitze). Config: `gruppe_max_teilnehmer` = 8.

**API contract (v2, pending):**

| Method | Path | Notes |
|---|---|---|
| POST | `/api/v2/group-bookings` | body `{id_auffuehrung, titel?, anzahl}` → `{code, anteil}` |
| GET | `/api/v2/group-bookings/{code}` | group + participants + seats + status |
| POST | `/api/v2/group-bookings/{code}/join` | join as member (server sets `beigetreten`) |
| POST | `/api/v2/group-bookings/{code}/reserve-seats` | block seats **via existing `Sitzsperre`** |
| POST | `/api/v2/group-bookings/{code}/pay-share` | pay own share via existing payment abstraction |
| GET | `/api/v2/group-bookings/{code}/status` | `{aller_bezahlt:bool, offen_betrag}` |

**Invariants (server-side):** seat block MUST reuse `app/includes/seats_lock.php`
(`sitz_sperren`/`sitz_entsperren`, 5-min TTL) and run in ONE transaction;
`Anteil × Teilnehmer == GesamtBetrag`; join/pay verify session user;
`gruppe_max_teilnehmer` enforced; share link `?gruppe=GRP-XXXXXX` is display-only.

**UI flow:** **„Gruppenkino"** wizard (Film → Vorstellung → Saalblock wählen →
Teilnehmer einladen → Share-Link) → participant view (beitreten → Sitz wählen →
Anteil zahlen → status „bezahlt").

**Acceptance criteria:** double-booking impossible (Sitzsperre + seat-block UNIQUE);
status transitions only per state diagram; paying all shares flips `bezahlt`;
seed data provides 5 groups (codes in DB) for immediate testing.

## 6. Pillar A5 — Feature 4: Movie Journal, Ratings & Recommendations (slice S10)

**Schema:** `FilmJournal` (`BesuchtAm` date, `Bewertung` 1–5 private, `Notiz`,
optional `ID_Reservierung`; private by design — separate from public `gaestebuch`
reviews, which stay untouched).

**API contract (v2, pending):**

| Method | Path | Notes |
|---|---|---|
| GET | `/api/v2/members/{id}/journal` | paginated timeline (film join, Bewertung, Notiz) |
| POST | `/api/v2/members/{id}/journal/{filmId}` | body `{besucht_am, bewertung?, notiz?}` (1–5 validated) |
| GET | `/api/v2/members/{id}/stats` | `{filme, bewertung_schnitt, top_genre, ...}` via `journal_statistik()` |
| GET | `/api/v2/members/{id}/recommendations` | genre match from `FavoritenGenres` ∪ journal top genre, excluding watched titles, only `Aktiv=1` |
| GET | `/api/v2/members/{id}/release-alerts` | upcoming films matching prefs (`Premiere > CURDATE()`) ∩ watchlist |

**UI flow:** **„Mein Kino-Journal"** — timeline cards with rating stars + note;
**„Kino-Statistik"** — inline SVG charts (films per month, genre distribution,
spend) following the `admin_statistics` pattern; **„Empfehlungen"** — film row
with reason chips („Dir gefällt Sci-Fi").

## 7. Pillar B — Expanded test & seed data: 150+ members (slice S11)

**Script:** `app/cli/seed_members_expanded.php` — ID range **2001–2150** (150 rows),
deterministic `mt_srand(20261220)`, idempotent (own range cleanup → re-insert),
wrapped in one transaction. Password for all accounts: `Kunde#2026x`.

| Group | IDs | Content |
|---|---|---|
| Edge cases (6) | 2001–2006 | Standard (bronze) · VIP (gold) · Platinum · Minor (DOB 2012) · Expired Abo · Inactive (Aktiv=0) |
| Generic (144) | 2007–2150 | diverse names/cities/phones/addresses, favorite genres JSON, language pref, accessibility flags, opt-ins, tiers by points |
| Satellites | – | MitgliedAbo, TreuePunkte history, MitgliedPraemie vouchers, Merkliste (3–8/member), FilmJournal (2–12/member), Sitzpraeferenz + MitgliedPraeferenz (every 5th), 5 GruppenBuchung with participants/seats |

Edge cases include **11 minors total** (FSK checks), ~30 % yearly / ~15 % monthly
memberships, 10 cities, 4 accessibility types. Documented in `test_credentials.md` §13
and `dev_and_test/credentials/04_seed_data.md`.

## 8. Pillar C — Movie catalog expansion: 20+ Now Showing & Upcoming (slice S12)

**Script:** `app/cli/seed_movies_2026.php` — IDs **401–422** (22 fictional films):
**12 Now Showing** (premiere 2026-11-12 … 2026-12-18) + **10 Upcoming**
(premiere 2027-01-14 … 2027-06-10). Per film: Titel, TitelEn, Genre (multi),
FSK (0–16), Laenge, Preis/LogenPreis (DECIMAL), Format 2D/3D, Sprache DE/OV,
Premiere, Regisseur, Erscheinungsjahr, Beschreibung DE+EN.
**Showtimes:** 3 bookable slots per Now Showing film (today +1/+3/+6 days,
17:00/20:15/18:30, hall rotation 1–7, slot-conflict guarded); Upcoming films get
none (prevue/premiere events are a follow-up). Poster column stays NULL →
generator SVG placeholder fallback; Trailer NULL (no fake YouTube IDs).

**Catalog derivation (no new column):** Now Showing = `Aktiv=1 AND Premiere <= CURDATE()`;
Upcoming = `Aktiv=1 AND Premiere > CURDATE()`; Archive = `Aktiv=0`.

## 9. Pillar D — Archive, Classics & Curated Film Collections (slice S13)

**Schema:** `FilmKollektion` (Name UNIQUE, Typ enum: theme_week, director_spotlight,
genre_series, oscar_winners, restored_4k, special_event; Start/EndDatum; Aktiv) +
`KollektionFilm` (M:N, Sortierung, Notiz).
**Script:** `app/cli/seed_archive_collections.php` —
**20 classics** (`is_classic=1`, `Aktiv=1`, IDs 501–520, 1960–2000, directors,
Erscheinungsjahr) · **10 archive films** (`is_classic=0`, `Aktiv=0`, IDs 521–530) ·
**8 curated collections**: 70er Kult-Klassiker · 80er Blockbuster · 90er Meisterwerke ·
Oscar-Gewinner · 4K-Restaurierungen · Sci-Fi Saga Marathon · Horror Night ·
Familien-Matinee (3–8 films each; links resolve by title → missing titles skipped).
**UI (pending):** `?seite=kollektionen` browser, `?seite=kollektion&id=N` detail,
classics filter + decade/director/year search on the existing `?seite=archive`.

| Acceptance | Evidence |
|---|---|
| 30 new films + 8 collections + links exist after seed | verification SQL §6 of `06_rev63_schema_and_seeds.md` |
| Archive films not in daily rotation | `Aktiv=0` excluded from program queries |
| Classics eligible for special screenings | `is_classic=1 AND Aktiv=1` |
| Collections browsable with linked films | `KollektionFilm` count > 0 |

## 10. Consolidated API contract summary (all v2, pending ACT slice)

```text
GET    /api/v2/members/{id}/loyalty            POST /api/v2/members/{id}/loyalty/redeem
GET    /api/v2/members/{id}/tier               GET  /api/v2/members/{id}/digital-pass
GET    /api/v2/members/{id}/watchlist          POST /api/v2/members/{id}/watchlist/{filmId}
DEL    /api/v2/members/{id}/watchlist/{filmId} GET  /api/v2/members/{id}/seat-preferences
POST   /api/v2/members/{id}/seat-preferences   GET  /api/v2/members/{id}/journal
POST   /api/v2/members/{id}/journal/{filmId}   GET  /api/v2/members/{id}/stats
GET    /api/v2/members/{id}/recommendations    GET  /api/v2/members/{id}/release-alerts
POST   /api/v2/group-bookings                  GET  /api/v2/group-bookings/{code}
POST   /api/v2/group-bookings/{code}/join      POST /api/v2/group-bookings/{code}/reserve-seats
POST   /api/v2/group-bookings/{code}/pay-share GET  /api/v2/group-bookings/{code}/status
```

Envelope conventions follow `04_Backend_and_API/01_api_design_guidelines.md`;
auth: session (`benutzer_id()`) for member routes + ownership check
(`{id}` MUST equal the session user — server-side truth, never trust the path id
without the check). Existing v1 endpoints (`app/api/index.php`) stay untouched.

## 11. Out-of-scope guard (non-goals)

- No changes to the existing checkout pricing chain (member discount, `Preisregel`,
  `loyalty_euro_per_100_points`); `TreueStufe.RabattProzent` is display-only for now.
- No changes to public `gaestebuch` reviews/moderation (journal is private).
- No new libraries, Composer, CDN, SASS or build steps; no new JS frameworks.
- No production deployment, no real payment/terminal work, no multi-tenant changes.
- No Git actions by the AI agent; Dev/Test only; fictional data only.

## 12. Verification gate summary (run by ACT after each slice)

```bash
python3 dev_and_test/tools_dev/code_audit.py              # exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py kino   # 0 findings
sudo mariadb -u root < app/sql/cinehausdb.sql            # idempotent
php app/cli/seed_all.php                                  # includes 3 new seeders
```

Status tracking: [`IMPLEMENTATION_STATUS.md`](IMPLEMENTATION_STATUS.md) ·
task list: [`Open_New_Topics.md`](Open_New_Topics.md) ·
slice gates: [`_project-templates/02_vertical_slice_checklist.md`](_project-templates/02_vertical_slice_checklist.md).

---

## 13. Rev. 64 Wave — Safety, Asset Pipeline & Classics Browse (S14–S19)

> **Correction (2026-12-20):** an earlier draft planned a film *rental* system.
> A cinema **shows** films — the rental idea (and its tables `BenutzerAusleihe` /
> `FilmAusleiheKonfig`) was **dropped**. No schema changes in this wave.
> **Full reference:** [`_project-templates/07_rev64_plan_and_assets.md`](_project-templates/07_rev64_plan_and_assets.md).

```mermaid
flowchart LR
    S14["S14 Open Backup\nbackup/restore + SHA256"] --> SAFE["Safety gate before mutations"]
    S15["S15 Asset Generator\nposters · backdrops · badges"] --> POSTER["poster_pfad() step 2b\nmedia/movies/posters"]
    S16["S16 Upcoming 2027\n+ Coming-2027 badge"] --> HOME["views/home.php"]
    S17["S17 Klassiker Browse\n?seite=klassiker (alias classics)"] --> UI["filter form + poster grid"]
    S18["S18 Docs truth-sync"] --- ALL["wave docs + roadmap + README"]
    S19["S19 test_rev64_static.py\nverify_rev64.sh"] --- GATES["lint · unittest · audit ≤152"]
```

### S14 — Open Backup & Rollback (open formats)
`backup_cinehaus.sh` writes `db_full.sql` (SQL dump), `tables/<T>.json` (15
seed-critical tables: Benutzer, Film, Auffuehrung, Reservierung, TreueStufe,
TreuePraemie, MitgliedPraemie, Merkliste, Sitzpraeferenz, FilmJournal,
GruppenBuchung, GruppenTeilnehmer, GruppenSitz, FilmKollektion, KollektionFilm),
`asset_manifest.json`, `backup_metadata.json` and a verified `SHA256SUMS`.
`restore_cinehaus.sh` verifies checksums (fail-closed), is a dry run unless
`--yes`, imports the dump and compares restored row counts with the metadata.

### S15 — Tier-1 deterministic asset generation (stdlib only)
`app/tools/asset_catalog.py` mirrors the Rev. 63 seed metadata (IDs 401–422,
501–530). Three generators write into `app/assets/img/`:
- `generate_movie_posters.py` → `posters/<slug>_poster.svg|png` (2:3, 800×1200;
  genre palette, title wrap, year · director, FSK badge, format pills,
  KLASSIKER/ARCHIV ribbon, PREMIERE dd.mm.2027 line, CINEHAUS brand)
- `generate_movie_backdrops.py` → `backdrops/<slug>_backdrop.svg|png` (16:9, 1920×1080)
- `generate_ui_icons.py` → `badges/` (tier_bronze…platinum, badge_imax/3d/ov/omu/de,
  fsk_0/6/12/16/18, badge_classic/collection/watchlist/journal/group)

Every run merges its file list + SHA-256 into `app/assets/img/asset_manifest.json`.
`poster_pfad()` gained fallback step 2b (generated poster between `_original`
and `_placeholder`); **no external hotlinks**. Deterministic: same film → same bytes.

### S16 — Upcoming 2027
Films 413–422 carry 2027 premieres with full DE+EN metadata (seed unchanged);
the home premieres section shows a „Coming 2027" badge for premiere year ≥ 2027.

### S17 — Klassiker browse page (browse only — no rental)
Route `?seite=klassiker` (alias `classics`), header nav „Klassiker/Classics".
`includes/classics_filters.php`: `klassiker_filter()`, `klassiker_filme()`,
`klassiker_dekaden()`, `klassiker_regisseure()`, `klassiker_genre_liste()` —
prepared statements over `is_classic = 1 AND Aktiv = 1`; filters: search
(title/director), genre, decade, exact year, director. MVC trio
`pages|controllers|views/klassiker.php` renders the poster grid (via
`poster_pfad()`) with Klassiker/year/FSK badges.

### Acceptance (S14–S19)
1. `test_rev64_static.py` green (route wiring, fallback order, badge, generator
   determinism, backup contract, docs sync, no-rental guard).
2. `php_lint_fallback.py kino` 0 findings; `code_audit.py` ≤ 152 baseline.
3. Asset generators deterministic (byte-identical re-run) and manifest ≥ 104/104/19.
4. Host-bound: `php -l`, DB backup/restore drill, `?seite=klassiker` HTTP 200.


