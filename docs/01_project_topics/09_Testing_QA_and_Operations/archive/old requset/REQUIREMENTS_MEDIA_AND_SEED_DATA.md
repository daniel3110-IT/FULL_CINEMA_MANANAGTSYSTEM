# Requirement — Media Asset Reorganization, AI Poster Generation & SQL Seed Architecture

> Status: DRAFT · 17.12.2026 · Content, media & seed data workstream
> Source: User-provided specification ("AI Movie Poster Generation, Database Seeding & Media Architecture")
> Main project: standalone

## Goal

Replace legacy placeholder images in `kino/assets/img/` with **9 distinct AI-generated theatrical movie posters**, reorganize the media directory structure for scalability, and consolidate all database initialization (schema + seed data + Master Admin Account) into a clean, idempotent SQL seed architecture. Outcome: fresh installations render a polished, professional cinema demo with real poster imagery and a ready-to-use admin account.

## Scope

| In scope | Out of scope |
|---|---|
| Audit `kino/assets/img/` — archive obsolete placeholders, preserve UI icons/logos/seat-maps | External poster scraping or live TMDB/KINO API integration → `requirement_m5_testing_external_apis.md` |
| Generate 9 AI movie posters in 2:3 aspect ratio, save as WebP/PNG in `kino/assets/img/posters/` | Full editorial poster-management CMS (see FR-7, Could) |
| Consolidate schema + seed SQL into `kino/sql/` with idempotent patterns (`CREATE TABLE IF NOT EXISTS`, `INSERT IGNORE`, guarded ALTERs) | Breaking changes to existing film IDs (1–10 legacy/current + 11–93 archive seed stay untouched) |
| Seed Master Admin Account with a valid argon2id hash compatible with `Benutzer.PassHash` | RBAC/permissions rework (existing roles stay: `kunde | mgmt | mitarbeiter`) |
| Seed 9 test movies + screenings for immediate demo functionality | Public route or API contract changes |
| Docs sync (`02_data_model.md`, `09_archive_feature.md`, `docs/README.md`) | Git operations (see business rules / security rule) |

## Business rules

- **Single schema source:** all DDL/seed lives in `kino/sql/cinehausdb.sql` (consolidated since Rev. 39) or a new idempotent seed file (`08_seed_media_and_test.sql`) mirroring the `03_archive_migration.sql` / `04–07_archive_seed_*.sql` pattern — never a second unsynchronized SQL schema file.
- **Idempotency:** `CREATE TABLE IF NOT EXISTS`, `INSERT IGNORE`, guarded ALTERs via `information_schema`; rerun = 0 duplicates / 0 errors.
- **Preserve existing film IDs:** films 1–6 (legacy), 7–10 (current), 11–93 (archive) stay untouched. The 9 new test movies use IDs starting at **100** (reserved block) to avoid collision with existing seed ranges.
- **Poster naming:** deterministic, URL-safe, lowercase `poster_<id>_<slug>.webp` (WebP preferred for smaller file size) stored in `kino/assets/img/posters/`.
- **Password hash:** Master Admin uses `argon2id` (PHP `PASSWORD_ARGON2ID`, matching `Benutzer.PassHash` in `kino/sql/cinehausdb.sql` and the auth flow in `kino/includes/auth.php`). The hash is generated with PHP `password_hash()` and stored only as the hash (never plaintext).
- **SSRF-arm / local-first:** no runtime external URL fetch; posters are generated offline and committed as static files.
- **Security / RBAC:** Master Admin role = `mgmt` (top tier that includes `mitarbeiter` and `kunde` per the `hat_rolle()` hierarchy in `includes/auth.php`).
- **No Git operations by AI:** never run repository-mutating Git commands; all Git/GitHub actions are manual by the user.
- **Gates:** `python3 tools/code_audit.py` exit 0; smoke baseline 47/49 unchanged; no new dependencies.

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Audit `kino/assets/img/` — list all files, classify each as "keep" (icons/logos/seat-maps/structural) vs. "archive" (obsolete placeholder movie graphics) | Must |
| FR-2 | Create `kino/assets/img/posters/`; archive/move legacy placeholder movie images (e.g. to `kino/assets/img/archive/`) while keeping UI icons/logos intact | Must |
| FR-3 | Generate 9 distinct AI movie posters in **2:3 theatrical aspect ratio** (target 800×1200 or 1024×1536 px), each matching a fictional test movie title, with no copyright infringement | Must |
| FR-4 | Seed 9 test movies (IDs 100–108) with complete metadata (`Titel`, `TitelEn`, `Genre`, `FSK`, `Laenge`, `Preis`, `LogenPreis`, `Aktiv`, `Beschreibung`, `BeschreibungEn`, `Format`, `Sprache`, `Premiere`, `Regisseur`, `PosterUrl` → `assets/img/posters/poster_<id>_<slug>.webp`) | Must |
| FR-5 | Seed sample `Auffuehrung` screenings for the 9 test movies across available halls (1–9, colour-named) for the current/upcoming week so the booking flow is testable immediately | Must |
| FR-6 | Seed the Master Admin Account: `Benutzer` row with `Email = 'admin@ki-cinehaus.local'`, `Rolle = 'mgmt'`, an argon2id `PassHash` (known test password documented inline), `Aktiv = 1` | Must |
| FR-7 | Admin/mgmt management UI for posters and test movies (CRUD, RBAC-guarded via `requireRolle('mgmt')`) | Could |
| FR-8 | Provide a copy-pasteable **Master Prompt** (English) in this document for autonomous AI-agent execution in ACT mode | Must |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | Idempotency | Seed rerun = 0 duplicates / 0 errors; guarded DDL |
| NFR-2 | No broken image links | All 9 `PosterUrl` paths resolve to existing files (`<img>` renders without 404) |
| NFR-3 | File size | Each poster ≤ 300 KB (WebP compression); total `posters/` directory ≤ 2.5 MB |
| NFR-4 | SSRF-arm / local-first | No runtime external fetch; data authored offline into seeds |
| NFR-5 | Code quality | `code_audit.py` exit 0; one schema source; English code/comments |
| NFR-6 | Performance | No N+1 queries; existing indexes (`IDX_Auffuehrung_Film`, `IDX_Auffuehrung_Saal`) reused |

## Curated Dataset — 9 Test Movies (IDs 100–108)

| ID | Slug | Title | Genre | Duration (min) | FSK | Language | Poster Filename |
| :--- | :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `100` | `neon_horizon` | **Neon Horizon** | Sci-Fi, Cyberpunk | 142 | 16 | OV | `poster_100_neon_horizon.webp` |
| `101` | `whispering_pines` | **The Whispering Pines** | Mystery, Thriller | 118 | 16 | DE | `poster_101_whispering_pines.webp` |
| `102` | `clockwork_alchemist` | **The Clockwork Alchemist** | Fantasy, Adventure | 129 | 12 | DE | `poster_102_clockwork_alchemist.webp` |
| `103` | `crimson_velocity` | **Crimson Velocity** | Action, Motorsport | 134 | 12 | OV | `poster_103_crimson_velocity.webp` |
| `104` | `stardust_melody` | **Stardust Melody** | Romance, Musical | 112 | 6 | DE | `poster_104_stardust_melody.webp` |
| `105` | `abyssal_echo` | **Abyssal Echo** | Horror, Deep-Sea Sci-Fi | 106 | 18 | OV | `poster_105_abyssal_echo.webp` |
| `106` | `paws_of_valhalla` | **Paws of Valhalla** | Animation, Family | 95 | 0 | DE | `poster_106_paws_of_valhalla.webp` |
| `107` | `the_last_architect` | **The Last Architect** | Drama, Historical | 151 | 12 | DE | `poster_107_the_last_architect.webp` |
| `108` | `midnight_espresso` | **Midnight Espresso** | Crime, Neo-Noir Comedy | 108 | 16 | OV | `poster_108_midnight_espresso.webp` |

**Poster specifications:**

- **Aspect ratio:** 2:3 (standard theatrical, e.g. 800×1200 or 1024×1536 px)
- **Format:** WebP preferred (≤ 300 KB each); PNG fallback if WebP generation is unavailable
- **Visual:** high-contrast, cinematic key art, typography-free or clean title-integrated
- **Copyright:** all 9 movies are **fictional original titles** — no real IP, trademarked names or copyrighted imagery

## Acceptance criteria

- All 9 poster files exist in `kino/assets/img/posters/` with the exact names above, valid WebP/PNG, each ≤ 300 KB.
- All 9 film records inserted (IDs 100–108) with `Aktiv = 1`, valid `PosterUrl` paths, and full metadata (DE + EN).
- Each of the 9 films has ≥ 2 `Auffuehrung` screenings across different halls in the current/upcoming week.
- Master Admin Account exists: `Benutzer` with `Email = 'admin@ki-cinehaus.local'`, `Rolle = 'mgmt'`, argon2id `PassHash`, `Aktiv = 1`; login with the documented password succeeds.
- Re-running the SQL seed produces 0 duplicates / 0 errors; film counts unchanged.
- Web application renders all 9 posters without broken image links (404).
- `python3 tools/code_audit.py` exit 0; smoke baseline 47/49 unchanged; no new dependencies.
- All 9 movies are fictional originals with no copyright-infringing content.

## Dependencies & affected files (planned)

| Area | Path / item | Note |
|---|---|---|
| Media assets | `kino/assets/img/` → `kino/assets/img/posters/` | archive old placeholders; generate 9 new posters |
| Seed SQL | `kino/sql/cinehausdb.sql` (extend) or new `kino/sql/08_seed_media_and_test.sql` | fixed IDs 100–108, `INSERT IGNORE`, verification `SELECT`s |
| Schema reference | `kino/sql/cinehausdb.sql` | `Film` (`PosterUrl`, `TitelEn`, `BeschreibungEn`, `Format`, `Sprache`, `Premiere`, `Regisseur` …), `Benutzer`, `Auffuehrung`, `Saal` |
| Seed-pattern reference | `kino/sql/03_archive_migration.sql`, `04_archive_seed_films.sql` | guarded ALTERs + `INSERT IGNORE` + `DATE_ADD(CURDATE(), …)` |
| Auth reference | `kino/includes/auth.php` | `hat_rolle()` hierarchy, argon2id verification |
| Pages | `kino/pages/program.php`, `kino/pages/archive.php`, film detail page | poster rendering, test-film display |
| Docs to sync | `docs/02_architecture_and_design/02_data_model.md`, `09_archive_feature.md`, `docs/README.md` | new films, poster paths, admin account |

## Implementation plan (draft)

1. **Audit** `kino/assets/img/` — list files, classify keep vs. archive; confirm `SELECT MAX(ID_Film)` to prove IDs 100–108 are free.
2. **Create** `kino/assets/img/posters/`; archive/move obsolete placeholder movie images (keep icons/logos).
3. **Generate** 9 AI movie posters in 2:3 aspect ratio (800×1200 or 1024×1536 px, WebP ≤ 300 KB each) matching the 9 fictional titles.
4. **Generate the argon2id hash** for the Master Admin password via `php -r 'echo password_hash("Admin!Test2026", PASSWORD_ARGON2ID);'`.
5. **Seed SQL:** insert the 9 films (IDs 100–108), their posters, screenings (≥ 2 per film across halls), and the Master Admin Account — all idempotent (`INSERT IGNORE`, `WHERE` guards, verification `SELECT`s).
6. **Verify:** posters render (no 404), admin login works, seed idempotency (rerun = 0 dupes), smoke baseline unchanged.
7. **Docs sync** (`02_data_model.md`, `09_archive_feature.md`, `docs/README.md`) + gates.

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0 |
| `bash dev_and_test/tests/smoke.sh http://localhost:8081` | baseline 47/49 unchanged |
| Poster files in `kino/assets/img/posters/` | 9 files, exact names, ≤ 300 KB each, valid WebP/PNG |
| SQL seed import (twice) | 0 duplicates / 0 errors; film counts unchanged on rerun |
| Admin login | `admin@ki-cinehaus.local` + documented password → success, `mgmt` role |
| Poster rendering in web UI | all 9 posters render without 404 on program/archive/detail pages |
| Screening availability | each of the 9 films has ≥ 2 bookable screenings in the coming week |

## Roles & FinOps

- Lead: `engineering/senior-software-engineer.md` · Support:
  `engineering/senior-ai-engineer.md` (poster generation),
  `quality-docs/lead-senior-audit-specialist.md` (seed verification),
  `quality-docs/senior-documentation-specialist.md` (docs sync)
- Tier: Low + Mid (file ops + SQL seeding + AI poster gen) · High-End: **No** · Cost ceiling:
  ≈ $0.5–2.0 (FINOPS report §5 — analogous M5/M1 row)

## Risks & open questions

- **ID collision:** films 100–108 are in a reserved block; verify `SELECT MAX(ID_Film)` before seeding to confirm no existing films use these IDs (current seed max = 93).
- **WebP availability:** if the image-generation tool cannot produce WebP, fall back to PNG (still ≤ 300 KB) or JPEG.
- **Password-hash portability:** the argon2id hash is algorithm/parameter-specific; document the exact test password and the PHP `password_hash()` parameters so future regenerations match.
- **Existing screening IDs:** the archive seed uses `ID_Auffuehrung` 1–27, 100–114; reserve a fresh screening ID block (e.g. 200+) for the new test films to avoid collision.
- **Open:** extend `cinehausdb.sql` in-place or add a new `08_seed_media_and_test.sql`?
- **Open:** should the test movies be `Aktiv = 1` (visible in the program) or `Aktiv = 0` (archive-only)? Default proposal: `Aktiv = 1` for full demo functionality.

---

## Master Prompt for AI Execution (ACT Mode)

> Copy and paste the following prompt when switching from PLAN Mode to ACT Mode. It instructs an AI coding agent to execute the entire refactoring, image generation/integration and SQL setup autonomously.

````markdown
# MASTER PROMPT: KI_CINEHAUS Media Reorganization, AI Poster Generation & SQL Seed Setup

You are now operating in **ACT Mode** on the project:
`/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem`

Execute the following tasks completely, cleanly, and deterministically:

### 1. Audit Existing Structure
- List all files in `kino/assets/img/` and classify each as:
  - **KEEP**: logos, icons, seat-maps, structural assets, CSS images
  - **ARCHIVE**: obsolete placeholder movie graphics (`placeholder_*`, temporary test thumbnails, dummy posters)
- Inspect `kino/sql/cinehausdb.sql` to confirm:
  - `Film` table schema including `PosterUrl` (varchar(255)), `TitelEn`, `BeschreibungEn`, `Format`, `Sprache`, `Premiere`, `Trailer`, `TrailerEnUrl`, `is_classic`, `series_id`, `series_order`, `Erscheinungsjahr`, `Regisseur`
  - `Benutzer` table with `PassHash` (argon2id), `Rolle` enum('kunde','mgmt','mitarbeiter'), `Email` (nullable)
  - `Auffuehrung` table with `ID_Saal` (1–9, colour-named halls), `ID_Film`, `ID_Special`
  - Existing film IDs: 1–6 (legacy), 7–10 (current), 11–93 (archive), so new films use IDs 100–108
- Confirm how poster paths are resolved in the frontend: search `kino/` for `PosterUrl`, `poster`, `assets/img` to understand the HTML/CSS path-resolution pattern.

### 2. Reorganize `kino/assets/img/` & Generate 9 AI Movie Posters
- Create the directory `kino/assets/img/posters/`.
- Move obsolete placeholder movie images from `kino/assets/img/` into `kino/assets/img/archive/` (create if needed) or delete them if confirmed unused by any PHP/template files.
- **Generate 9 distinct AI movie posters** for the following fictional test movies:

| ID | Slug | Title | Genre | FSK | Poster Filename |
|---|---|---|---|---|---|
| 100 | neon_horizon | **Neon Horizon** | Sci-Fi, Cyberpunk | 16 | `poster_100_neon_horizon.webp` |
| 101 | whispering_pines | **The Whispering Pines** | Mystery, Thriller | 16 | `poster_101_whispering_pines.webp` |
| 102 | clockwork_alchemist | **The Clockwork Alchemist** | Fantasy, Adventure | 12 | `poster_102_clockwork_alchemist.webp` |
| 103 | crimson_velocity | **Crimson Velocity** | Action, Motorsport | 12 | `poster_103_crimson_velocity.webp` |
| 104 | stardust_melody | **Stardust Melody** | Romance, Musical | 6 | `poster_104_stardust_melody.webp` |
| 105 | abyssal_echo | **Abyssal Echo** | Horror, Deep-Sea Sci-Fi | 18 | `poster_105_abyssal_echo.webp` |
| 106 | paws_of_valhalla | **Paws of Valhalla** | Animation, Family | 0 | `poster_106_paws_of_valhalla.webp` |
| 107 | the_last_architect | **The Last Architect** | Drama, Historical | 12 | `poster_107_the_last_architect.webp` |
| 108 | midnight_espresso | **Midnight Espresso** | Crime, Neo-Noir Comedy | 16 | `poster_108_midnight_espresso.webp` |

- **Poster specifications:**
  - Aspect ratio: 2:3 (theatrical standard), target resolution 800×1200 or 1024×1536 px
  - Format: WebP preferred (≤ 300 KB each); PNG or JPEG fallback if WebP is unavailable
  - Style: high-contrast, cinematic, original key art — **NO copyrighted IP or real movie imagery**
  - Save all posters in `kino/assets/img/posters/` with the exact filenames above
````

````markdown
### 3. SQL Seed Consolidation
- **Option A (preferred):** append a new seed block to `kino/sql/cinehausdb.sql` at the appropriate location (after existing film seeds, before verification `SELECT`s).
- **Option B:** create a new idempotent seed file `kino/sql/08_seed_media_and_test.sql` following the `03_archive_migration.sql` / `04_archive_seed_films.sql` pattern.
- **Seed the 9 test movies** (IDs 100–108), e.g.:
  ```sql
  INSERT IGNORE INTO `Film`
   (`ID_Film`,`Titel`,`TitelEn`,`Genre`,`FSK`,`Laenge`,`Preis`,`LogenPreis`,`Aktiv`,`Beschreibung`,`BeschreibungEn`,`Format`,`Sprache`,`Premiere`,`Regisseur`,`PosterUrl`) VALUES
  (100, 'Neon Horizon', 'Neon Horizon', 'Sci-Fi, Cyberpunk', 16, '142 Minuten', 10, 14, 1, '...', '...', '2D', 'OV', '2026-12-20', 'A. Director', 'assets/img/posters/poster_100_neon_horizon.webp'),
  (101, 'The Whispering Pines', 'The Whispering Pines', 'Mystery, Thriller', 16, '118 Minuten', 10, 14, 1, '...', '...', '2D', 'DE', '2026-12-21', 'B. Director', 'assets/img/posters/poster_101_whispering_pines.webp'),
  -- ... films 102–108 follow the same pattern
  ```
  - Each film gets a realistic German + English description (fictional, original)
  - `PosterUrl` must match the exact relative path from the web root
  - `Aktiv = 1` for all 9 test films
- **Seed sample screenings** (`Auffuehrung`) for all 9 films:
  - ≥ 2 screenings per film across different halls (IDs 1–9)
  - Use `DATE_ADD(CURDATE(), INTERVAL N DAY)` for dates in the current/upcoming week
  - Reserve a fresh `ID_Auffuehrung` block (e.g. 200+) to avoid collision with seeds 1–27 / 100–114
  - Include varied times (matinee, evening, late-night) to exercise the booking flow
- **Seed the Master Admin Account:**
  - Generate an argon2id hash for a known test password (e.g. `Admin!Test2026`):
    ```php
    php -r 'echo password_hash("Admin!Test2026", PASSWORD_ARGON2ID);'
    ```
  - Insert into `Benutzer`:
    ```sql
    INSERT IGNORE INTO `Benutzer` (`Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`, `CreatedAt`) VALUES
    ('admin@ki-cinehaus.local', 'CINEHAUS Admin', '$argon2id$v=19$m=65536,t=4,p=1$...', 'mgmt', 1, NOW());
    ```
  - Document the password in an inline SQL comment (and in `test_credentials.md` if applicable)
- Add verification `SELECT`s at the end (counts: 9 films, ≥ 18 screenings, 1 admin) and a closing `SELECT '08_seed_media_and_test OK' AS ergebnis;`.

### 4. Verification & Testing
- Run `python3 tools/code_audit.py` and confirm exit 0.
- Run `bash dev_and_test/tests/smoke.sh http://localhost:8081` and confirm baseline 47/49 unchanged.
- Verify all 9 posters render cleanly in the web application (no 404 on `<img>` tags).
- Verify login with the seeded Master Admin Account succeeds (`mgmt` role).
- Re-run the SQL seed to confirm idempotency (0 duplicates, 0 errors, counts unchanged).
- Confirm each of the 9 films has ≥ 2 bookable screenings in the coming week.

### 5. Documentation Updates
- Update `docs/02_architecture_and_design/02_data_model.md` if any schema changes were made.
- Update `docs/09_archive_feature.md` if archive filters were affected.
- Update `docs/README.md` to reference the new seed data and poster structure.
- Add inline comments to the SQL seed explaining purpose and idempotency guarantees.

### 6. Security Rules
- **Never** run repository-mutating Git commands (`git add`, `git commit`, `git push`, `git pull`, `git merge`, `git branch`, `git reset`, `git checkout`, `git stash`, `gh`).
- All Git/GitHub operations are performed manually by the user; at most a read-only `git status` is allowed.
- The argon2id password hash is stored only as the hash — never the plaintext password in the DB.
- No secrets or real credentials in any committed file.
````
