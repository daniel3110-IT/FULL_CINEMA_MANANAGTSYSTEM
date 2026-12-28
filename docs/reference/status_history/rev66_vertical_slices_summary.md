# Rev. 66 — vertical slices: bug fix, refactoring, DB sync, layout & IMAX

**Date:** 21.12.2026 · **Environment:** dev/test (`cinehaus-dev`, http://localhost:8081)
**Governance:** only dev/test touched; production stays AI-free. SQL migrations
are idempotent and documented for handover
(`docs/guides/03_guides/MIGRATION_RUNBOOK_REV66_SLICE1.md`).

## Slice 1 — database schema & migration fixes (critical PDO fatals)

- **New migration:** `app/sql/11_slice01_schema_sync.sql` (idempotent,
  62 statements) — creates/extends: `KassenSession`, `KassenTransaktion`,
  `KassenZahlung`, `ExternerLink`, `GruppenBuchung`, `GruppenTeilnehmer`,
  `GruppenSitz`, `FilmKollektion`, `KollektionFilm`, `FilmReihe`, `TreueStufe`,
  `TreuePraemie`, `MitgliedPraemie`, `TreuePunkte`, `Merkliste`,
  `Sitzpraeferenz`, `FilmJournal`; `Benutzer` columns (`Land`,
  `SprachPraeferenz`, `FavoritenGenres`, `BevorzugterSaal`, `NewsletterOptIn`,
  `PushOptIn`, `Plz`, `MitgliedBis`, `TreuePunkteGuthaben`, …); archive columns
  on `Film` (`is_classic`, `series_id`, `series_order`, `Erscheinungsjahr`,
  `Regisseur`).
- **Defensive PDO handling:** `controllers/member.php` (group/profile),
  `includes/member_actions.php` (loyalty base), `controllers/admin_external_links.php`,
  `includes/pos_session.php` (open/open/close) degrade via
  `try/catch (PDOException)` + `error_log` instead of HTTP 500.
- **Dev verification:** migration applied (no errors); `member&tab=gruppe`,
  `member&tab=profil`, `member&tab=club`, `admin_external_links`, `admin_pos`
  → HTTP 200, 0 fatals.

## Slice 2 — full-width management/admin workspace

- The panel shell already returns `ch-container ch-container--full
  ch-container--panel` (Rev. 57) — verified live.
- **Hardened** in `assets/css/cinehaus.css`: `.ch-container.ch-container--full`
  (width 100 %, max-width none, margin-inline 0), horizontal scrolling of wide
  tables inside the content column (`overflow-x: auto`).

## Slice 3 — public programme & navigation cleanup

- `views/program.php`: note "Earlier films, classics … film archive" removed.
- `views/management.php` + `controllers/management.php`: card
  "My rights (read-only)" fully removed (incl. data calculation).
- "KPIs & statistics" moved from the management landing into **Evaluation**:
  sidebar label `admin_statistics` → "KPIs & statistics";
  hall utilisation newly ported into `controllers/views/admin_statistics.php`.

## Slice 4 — films / film archive / collections refactoring

- **Films** (`views/admin_films.php`): only create + active films;
  active/archive toggle and archive filter removed; link "To the film archive".
- **Film archive** (`views/admin_films_archive.php`, new): no create form;
  full-text search (title, director, cast, genre, description — cast only with
  CastCrew tables) + filter (status, genre, year, format, collection,
  classic, sorting). Row actions: archive/reactivate, delete,
  classic toggle, inline genre, assign/remove collection.
- **Film collections consolidated:** management (create/active/delete) in the
  `<details>` block of the film archive; controller actions `koll_erstellen`,
  `koll_aktiv`, `koll_loeschen`, `archiv_genre_set` in `controllers/admin_films.php`.
  Standalone nav entry `admin_collections` removed (route stays compatible).
- `pages/admin_films_archive.php` renders `views/admin_films_archive.php`.

## Slice 5 — seat plan, legend, couple seats & IMAX

- **Central legend:** `includes/seating_legend.php` (`sitz_legende_rendern()`),
  used in `views/seating_chart.php` (hall-wide, once) and
  `views/seats.php` (booking incl. occupied/locked).
- **Per-hall legends removed:** `tools/generate_halls.php` (legend out,
  `$LEGENDE=24`); the 9 existing `assets/img/cinema_assets/halls/hall_*.svg` cleaned by script
  (viewBox height −40).
- **Couple-seat hint contextual:** `data-sitztyp` per seat (controller
  `seats.php`), hint box `#paar-sicht-hinweis` in `views/seats.php`
  (hidden), toggle in `assets/js/seats.js` as soon as a couple seat is selected.
- **IMAX format:** migration `app/sql/12_slice05_imax_format.sql`
  (`Film.Format` enum incl. `IMAX`, `2D+IMAX`, `3D+IMAX`); validation in
  `admin_films` + format selection in films/archive; `admin_schedule` enforces
  IMAX hall "Violett" for IMAX films and 3D capability for 3D variants;
  programme quick filter "IMAX" + 3D substring matching.

## Slice 6 — admin interface overhaul

- **System & Settings:** new live status card "Simulations & Containers"
  (`system_simulatoren_status()` in `controllers/admin_system.php`): POS
  payment simulator container, PayPal/Stripe/credit-card simulation,
  email dispatch simulation with status badge/HTTP/ms; configuration index
  (anchor navigation) + `id` anchor for all sections.
- **API view:** status card (docs/endpoints/OpenAPI/GET·JSON/Auth) and
  endpoint cards with `GET` badges + rate-limit note.
- **AI / Chatbot:** form grid relaxed — provider type/preset as
  2-column row (`.ch-form-row--2` in `layout.css`), fallback chain as
  own `<details>` (previously over-wide/truncated column).

## Changed/new files (excerpt)

- SQL: `app/sql/11_slice01_schema_sync.sql`, `app/sql/12_slice05_imax_format.sql`
- PHP: `controllers/member.php`, `controllers/admin_external_links.php`,
  `controllers/management.php`, `controllers/admin_statistics.php`,
  `controllers/admin_films.php`, `controllers/admin_schedule.php`,
  `controllers/seating_chart.php`, `controllers/seats.php`,
  `controllers/admin_system.php`; `includes/member_actions.php`,
  `includes/pos_session.php`, `includes/management_nav.php`,
  `includes/seating_legend.php` (new); `views/program.php`,
  `views/management.php`, `views/admin_statistics.php`, `views/admin_films.php`,
  `views/admin_films_archive.php` (new), `views/seating_chart.php`,
  `views/seats.php`, `views/admin_system.php`, `views/admin_ai.php`,
  `views/admin_api_view.php`; `pages/admin_films_archive.php`;
  `tools/generate_halls.php`, `assets/img/cinema_assets/halls/hall_*.svg` (9),
  `assets/js/seats.js`, `assets/css/cinehaus.css`, `assets/css/layout.css`.
- Docs: `docs/guides/03_guides/MIGRATION_RUNBOOK_REV66_SLICE1.md`,
  `docs/reference/status_history/rev66_vertical_slices_summary.md` (this file).

## Verification (dev, live)

| Route | Status | Fatals |
|---|---|---|
| `seite=program` | 200 | 0 |
| `seite=member&tab=gruppe` / `profil` / `club` | 200 | 0 |
| `seite=admin_external_links`, `admin_pos` | 200 | 0 |
| `seite=management`, `admin_statistics` | 200 | 0 |
| `seite=admin_films`, `admin_films_archive` (+filter) | 200 | 0 |
| `seite=admin_schedule`, `admin_system`, `admin_ai`, `admin_api_view` | 200 | 0 |
| `seite=seating_chart`, `seats&screening=111` | 200 | 0 |

DB verification: all 13 checked tables present, all 9 profile columns
present, `Film.Format` = `enum('2D','3D','IMAX','2D+IMAX','3D+IMAX')`.
