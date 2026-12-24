# 09 — Film archive feature (Rev. 44/45)

> **Purpose:** Documentation of the film archive (classics, film series/franchises,
> archive filters) introduced in Rev. 44/45.
> **Sources (verified 15.12.2026):** `app/pages/archive.php`, `app/includes/archive_filters.php`,
> `app/api/index.php` (`archiv`/`archive`), `app/sql/03_archive_migration.sql`,
> `app/sql/04–07_archive_seed_*.sql`.
> **Status:** implemented (Rev. 44/45); docs updated in Gate G2.

## 1. Purpose / scope

The archive shows **archived films** (`Film.Aktiv = 0`) with:

- classics (`Film.is_classic`),
- film series / franchises (`FilmReihe` + `Film.series_id` / `series_order`),
- release year (`Film.Erscheinungsjahr`) and director (`Film.Regisseur`),
- free-text / genre / type / series / year filters.

## 2. Data model

Schema source: `app/sql/03_archive_migration.sql` (idempotent, guarded ALTERs);
full model: [`02_data_model.md`](02_data_model.md).

- **New table `FilmReihe`** (`ID_Reihe` PK, `Name` UNIQUE `UQ_FilmReihe_Name`, `Beschreibung`) → 34 tables total.
- **`Film` new columns:** `is_classic` (tinyint), `series_id` (FK `FK_Film_Reihe` → `FilmReihe.ID_Reihe`, ON DELETE SET NULL), `series_order`, `Erscheinungsjahr`, `Regisseur`; `Genre` widened to varchar(60).
- **`gaestebuch` new columns:** `ID_Film` (FK `FK_Gaestebuch_Film`), `ID_Benutzer` (FK `FK_Gaestebuch_Benutzer`), `Bewertung`, `Erstellt`.
- **Indexes:** `IDX_Film_classic`, `IDX_Film_serie`, `IDX_Film_jahr`, `IDX_Gaestebuch_Film`.

## 3. Route `?seite=archive` + filters

- Route: `archive` (enum `Seite::Archiv`), page: `app/pages/archive.php`; alias `?seite=archiv` (`$altRouten`).
- **Public page** — no `requireRolle()` guard (login not required).
- Shows only archived films (`f.Aktiv = 0`), ordered by `series_order` within a series, otherwise `Premiere DESC, Titel ASC`.
- Filter (GET parameters, normalized by `archiv_filter()` in `app/includes/archive_filters.php`):
  - `suche` — free text over `Titel`, `TitelEn`, `FilmReihe.Name` (LIKE; `%`, `_`, `\` are escaped)
  - `genre` — curated keyword list (`archiv_genre_liste()`), LIKE `%keyword%`
  - `typ` — `alle` | `classic` | `serie` | `standard`
  - `reihe` — `ID_Reihe` (series parts, ordered by `series_order`)
  - `jahr` — `Erscheinungsjahr` (exact, 1900..2100)

## 4. API `archiv` / `archive`

Implementation: `app/api/index.php` (`case 'archiv': case 'archive':`) —
see [`05_api_documentation.md`](05_api_documentation.md) §2.12.

- Parameters: same filter keys (`suche`, `genre`, `typ`, `reihe`, `jahr`) via `archiv_filter()`.
- Response: `{"filter": {…}, "anzahl": <n>, "archiv": [ … ]}`.
- Data source: `Film` LEFT JOIN `FilmReihe` (`includes/archive_filters.php` → `archiv_filme()`).

## 5. Seeds `04–07_archive_seed_*.sql`

Import order: `03_archive_migration.sql` → `04` → `05` → `06` → `07`.

| File | Content |
|---|---|
| `04_archive_seed_films.sql` | Film series/franchises + expanded catalog; ID ranges: running 11–15, upcoming 16–20, classics 31–50, past 51–80, franchise completions 81–93, screenings 100–120 (`INSERT IGNORE`) |
| `05_archive_seed_users.sql` | 6 test users IDs 501–506 (1 `mgmt`, 2 `mitarbeiter`, 2 expired members, 1 without membership); UPSERT on PK — fictional demo passwords, see `test_credentials.md` |
| `06_archive_seed_reviews.sql` | 15 reviews/comments, IDs 10001–10015, linked to `Film` + `Benutzer` with `Bewertung` + `Erstellt` |
| `07_archive_seed_transactions.sql` | 275 reservations IDs 30000–30274 (120 `reserviert`, 120 `abgeholt`, 35 `storniert`, of which 25 refunded) + payment/invoice rows; FK-safe cleanup of own ID range |

## 6. Tests & references

- **Archive-specific tests:** none found in `dev_and_test/tests/` (grep for `archive|archiv` on 15.12.2026 → no matches). **Test gap** tracked in Step G2-10 (m-08).
- General suites: `dev_and_test/tests/smoke.sh`, `dev_and_test/tests/api_smoke.php`, `dev_and_test/tests/e2e_rbac.sh`.
- SQL seed test helper: `dev_and_test/tests/test_sql_seeds.py`.

## 7. References

- [`02_data_model.md`](02_data_model.md) — tables, columns, indexes, FKs
- [`05_api_documentation.md`](05_api_documentation.md) — API endpoint `archiv`/`archive`
- `app/sql/03_archive_migration.sql`, `app/sql/04–07_archive_seed_*.sql`
- `app/sql/03_archive_migration_down.sql` (down migration)
