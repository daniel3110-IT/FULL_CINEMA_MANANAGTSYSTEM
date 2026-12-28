# Requirement — Film Catalog Expansion (`Filme erweitern`)

> Status: DRAFT · 17.12.2026 · Content & data workstream
> Source: `docs/00_future_project/Open_New_Topics.md` (raw topic «Filme erweitern»)
> Main project: standalone

## Goal

Refresh the seeded film catalog with real, current cinema content. Research films
that are currently running in cinemas and the upcoming releases, then add **16 new
films** to the film data; add **5 franchise series** (`FilmReihe`, e.g. Star Wars,
Pirates of the Caribbean); and introduce a **cast/crew ("Persönlichkeiten")
capability** for special launch events with **5 seeded entries**, stored in the
original language plus English (English optional, falls back to the original).
Outcome: fresh installations show a richer, current program, the archive/franchise
filters surface 5 new series, and film/event detail pages show the cast/crew
bilingually (DE/EN).

## Scope

| In scope | Out of scope |
|---|---|
| Research current + upcoming cinema releases; seed 16 new films with full metadata (DE + EN) | Live/automatic external metadata sync (TMDB/KINO API) → `requirement_m5_testing_external_apis.md` |
| Add 5 franchise `FilmReihe` rows (incl. Star Wars, Pirates of the Caribbean) and link their films (`series_id`, `series_order`) | Ratings/reviews system → `requirement_m4_ratings_reviews.md` |
| New i18n-aware cast/crew personality entity (original language + English) and 5 seeded entries for special launch events | A parallel 2nd schema source or a 2nd SQL database |
| Read-only surfaces: film/event detail + archive filter/API | Full editorial CMS admin UI (see FR-7, Could) |
| Docs sync (`02_data_model.md`, `09_archive_feature.md`, `docs/README.md`) | Public route/API breaking changes |

## Business rules

- **Real data only:** all 16 films, 5 franchises and 5 personalities are researched,
  verified metadata — no placeholders, no lorem ipsum. "Running" films carry a
  present `Premiere`; "upcoming" films carry a future `Premiere`.
- **Idempotent seeds:** fixed IDs + `INSERT IGNORE` (pattern of
  `kino/sql/04–07_archive_seed_*.sql`); rerun = 0 duplicates, 0 errors; verification
  `SELECT`s at the end of the seed file.
- **Single schema source:** guarded, idempotent DDL (`IF NOT EXISTS` /
  `information_schema` checks, mirroring `kino/sql/03_archive_migration.sql` and
  `kino/sql/cinehausdb.sql`); never a second SQL schema file without a matching
  down-migration.
- **i18n:** German is the default locale; English fields are optional and fall back
  to the original/original-language value (pattern: `Film.Titel`/`TitelEn`,
  `Beschreibung`/`BeschreibungEn`, `News.TitelDE`/`TitelEN` + `news_feld()`); UI
  labels via `__t()`.
- **Security / SSRF-arm:** research happens offline and lands in seeds — no runtime
  external URL fetch. Any admin write path uses CSRF + rate limit + `audit()`; output
  is escaped via `e()`; RBAC per `AGENT.md` (admin/mgmt write, public read).
- **Gates:** `python3 tools/code_audit.py` exit 0; smoke baseline 47/49 unchanged;
  no new dependencies.

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Research currently running and upcoming cinema releases; curate 16 real films with full metadata (`Titel`, `TitelEn`, `Genre`, `FSK`, `Laenge`, `Preis`, `LogenPreis`, `Aktiv`, `Beschreibung`, `BeschreibungEn`, `Format`, `Sprache`, `Premiere`, `Regisseur`, `Erscheinungsjahr`, optional `Trailer`/`TrailerEnUrl`/`PosterUrl`) | Must |
| FR-2 | Seed the 16 films idempotently (fixed IDs, `INSERT IGNORE`); running films `Aktiv=1` with bookable `Auffuehrung` screenings, upcoming films `Aktiv=1` with a future `Premiere` | Must |
| FR-3 | Add 5 franchise series as `FilmReihe` rows (incl. Star Wars and Pirates of the Caribbean); link franchise films via `Film.series_id` / `Film.series_order`; add missing franchise parts as archive entries (`Aktiv=0`) | Must |
| FR-4 | Introduce an i18n-aware cast/crew personality entity (new table + film/event link) with original-language + English fields; English falls back to the original when empty | Must |
| FR-5 | Seed 5 cast/crew personalities for special launch events (`Persönlichkeiten / Cast / Crew`), each with DE/EN fields | Must |
| FR-6 | Surface personalities read-only on film/event detail and in the archive filter/API (`?seite=archive`, `api/index.php` `archiv`/`archive`) | Should |
| FR-7 | Admin/mgmt management UI for films, franchises and personalities (CRUD, RBAC-guarded) | Could |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | Idempotency | Seed rerun = 0 duplicates / 0 errors; guarded DDL |
| NFR-2 | SSRF-arm / local-first | No runtime external fetch; data authored offline into seeds |
| NFR-3 | i18n | DE default + EN fallback; labels via `__t()` |
| NFR-4 | Security | `e()` escaping; CSRF + rate limit + `audit()` on any write |
| NFR-5 | Code quality | `code_audit.py` exit 0; one schema source; English code/comments |
| NFR-6 | Performance | Queries reuse `IDX_Film_serie` / `IDX_Film_jahr`; no N+1 |

## Acceptance criteria

- Verification `SELECT`s report **16** new films, **5** new `FilmReihe` rows and **5**
  personality rows; rerunning the seed leaves the counts unchanged (0 duplicates/errors).
- Each running new film has bookable future screenings; each upcoming film has a
  future `Premiere`.
- Each new franchise has linked films ordered by `series_order`; archive filter
  `reihe=<ID_Reihe>` returns them.
- Personalities expose DE + EN fields; with EN empty the original value is shown;
  displayed on film/event detail and via the archive API.
- `python3 tools/code_audit.py` exit 0; smoke baseline 47/49 unchanged; no new
  dependencies; all metadata is real (researched), not placeholder.

## Dependencies & affected files (planned)

| Area | Path / item | Note |
|---|---|---|
| Seed (films/franchises) | `kino/sql/04_archive_seed_films.sql` or new `kino/sql/08_seed_film_expansion.sql` | fixed ID block, `INSERT IGNORE`, verification `SELECT`s |
| Schema (cast/crew + i18n) | `kino/sql/cinehausdb.sql` (guarded) or new idempotent migration + down-migration | mirror `kino/sql/03_archive_migration.sql` |
| Schema reference | `kino/sql/03_archive_migration.sql` | `FilmReihe` / `Film` metadata pattern |
| Page | `kino/pages/archive.php`, film detail page | show franchise + personalities |
| Filters | `kino/includes/archive_filters.php` | reuse franchise filter |
| API | `kino/api/index.php` (`archiv`/`archive`), `kino/api/openapi.yaml`, `docs/reference/openapi/` | expose cast/crew |
| Docs to sync | `docs/archive/architecture_v2/02_data_model.md`, `09_archive_feature.md`, `docs/README.md` | tables/columns/index/API |

## Implementation plan (draft)

1. Research: compile 16 current/upcoming films, 5 franchises (incl. Star Wars,
   Pirates of the Caribbean) and 5 cast/crew personalities with verified DE/EN
   metadata.
2. Decide seed strategy (extend `04_archive_seed_films.sql` vs. new `08` seed) and
   ID ranges; decide schema placement (`cinehausdb.sql` vs. new idempotent migration
   incl. down-migration).
3. Schema: add the i18n-aware cast/crew personality entity + film/event link
   (guarded, with indexes/FKs).
4. Seeds: idempotent `INSERT IGNORE` for 16 films, 5 `FilmReihe`, 5 personalities,
   screenings for running films; verification `SELECT`s.
5. Surface: film/event detail + archive filter/API (read-only), DE/EN fallback.
6. Docs sync (`02_data_model.md`, `09_archive_feature.md`, `docs/README.md`) + gates.

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0 |
| `bash dev_and_test/tests/smoke.sh http://localhost:8081` | baseline 47/49 unchanged |
| Seed import (twice) | 0 duplicates / 0 errors; verification `SELECT`s = 16 / 5 / 5 |
| Archive filter `reihe` per new franchise | parts returned, ordered by `series_order` |
| Personality DE/EN fallback | EN empty → original value shown |
| Manual page check | no regression on program/archive |

## Roles & FinOps

- Lead: `engineering/senior-software-engineer.md` · Support:
  `quality-docs/research-specialist.md` (film/person research),
  `architecture/senior-principal-software-architect.md` (schema),
  `quality-docs/senior-documentation-specialist.md` (docs sync)
- Tier: Low + Mid (data research + guarded schema) · High-End: **No** · Cost ceiling:
  ≈ $0.5–1.5 (FINOPS report §5 — analogous M5 row)

## Risks & open questions

- Collision risk on fixed IDs → reserve fresh `Film` (next free block > 93) and
  `FilmReihe` (next free block > 5) ranges; verify with `SELECT` counts.
- No cast/crew entity exists today → new table needs a clean FK design (film link,
  event link) and a down-migration; keep it minimal, no over-engineering.
- **Open:** extend `04_archive_seed_films.sql` or add a new `08_seed_film_expansion.sql`?
- **Open:** store personalities with separate `…En` columns (DE + EN) or English-only
  where the original language is already English? (default proposal: original + EN
  fallback)
- **Open:** "special launch events" — attach personalities to existing `Special`
  (`Kategorie='event'`) rows, or directly to the film?
