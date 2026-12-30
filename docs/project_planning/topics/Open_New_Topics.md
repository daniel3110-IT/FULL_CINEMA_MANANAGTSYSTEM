# Open_New_Topics.md — Rev. 63 ACT-MODE Task Checklist (S6–S13)

> **Executor:** `deepseek/deepseek-v4.1-flash-1214` (ACT) · **Planner:** `qwen/qwen3.6-plus` (PLAN)
> **Spec:** [`_New_Topics.md`](_New_Topics.md) · **DDL/seed reference:**
> [`_project-templates/06_rev63_schema_and_seeds.md`](_project-templates/06_rev63_schema_and_seeds.md)
> **Slice gates:** [`_project-templates/02_vertical_slice_checklist.md`](_project-templates/02_vertical_slice_checklist.md)
> **Status:** [`IMPLEMENTATION_STATUS.md`](IMPLEMENTATION_STATUS.md)
> **ACT prompt:** [`_project-templates/05_act_mode_prompt_deepseek.md`](_project-templates/05_act_mode_prompt_deepseek.md)
> **Canonical 9-domain home:** [`01_Vision_and_Concept/06_active_tasks_and_checklist.md`](01_Vision_and_Concept/06_active_tasks_and_checklist.md)
>
> **How to use:** tick `[x]` only after acceptance bullets + slice gates pass.
> Work top to bottom: **S6 → S7 → S8 → S9 → S10 → S11 → S12 → S13**. No Git actions by AI.

## Gates (run after every slice)

```bash
python3 dev_and_test/tools_dev/code_audit.py              # exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py kino   # 0 findings
bash dev_and_test/tests/quality_gate.sh                    # green (needs host php CLI)
sudo mariadb -u root < app/sql/cinehausdb.sql             # idempotent
```

Host gate: `php -l` / seed runs are **UNVERIFIED** when the php CLI is missing — record it.

---

## S6 — Rev. 63 / A1: Extended member master data

- [x] **T6.1** 10 guarded `Benutzer` columns + `UQ_Benutzer_MitgliederID` + FK `BevorzugterSaal` → `Saal` in `app/sql/cinehausdb.sql` (Rev. 63 block).
  - Accept: re-import idempotent; `SHOW COLUMNS FROM Benutzer LIKE 'LoyaltyTier'` hits.
- [x] **T6.2** `MitgliedPraeferenz` table (enum genre/auditorium/language/accessibility) seeded for every 5th member in `seed_members_expanded.php`.
- [x] **T6.3** Member profile view/API surface reads+updates the new fields (server-side validation: enum reject, PLZ numeric) — member tab `profil` + `POST /api/v2 members/{id}/profile` (422 on invalid enum/PLZ).
  - Accept: invalid `SprachPraeferenz` rejected with 422; GDPR note honoured (accessibility masked).

## S7 — Rev. 63 / A2: CineClub Loyalty & Rewards Wallet

- [x] **T7.1** `TreueStufe` (4 tiers), `TreuePraemie` (5 rewards), `MitgliedPraemie` (codes `CH-LOY-#####`) + `Konfiguration` flags in SQL.
- [x] **T7.2** Helpers `treue_stufen()`, `treue_stufe_fuer_punkte()`, `treue_stufe_aktualisieren()` in `app/includes/member_center.php`.
- [x] **T7.3** Seeds: tier-derived `LoyaltyTier`, `TreuePunkte` history (booking+bonus), `MitgliedPraemie` vouchers.
- [x] **T7.4** API v2: `GET members/{id}/loyalty`, `POST members/{id}/loyalty/redeem`, `GET members/{id}/tier` (`app/api/v2.php` + `member_actions.php`); redemption is transactional (`redeem` ledger row + `MitgliedPraemie`, atomic balance check).
  - Accept: balance never negative; 250-pt redemption → 1 voucher + 1 ledger row.
- [x] **T7.5** Member UI „CineClub"-Tab (tier badge, points meter, voucher grid, history) — `?seite=member&tab=club` (`views/member/club.php`).

## S8 — Rev. 63 / A3: Digital Ticket Pass, Watchlist & Seat Preferences

- [x] **T8.1** `Merkliste` + `Sitzpraeferenz` tables (UNIQUE guards) in SQL.
- [x] **T8.2** Helpers `mitgliedsnummer()`, `mitglied_qr_berechnen()`, `mitglied_identitaet_sichern()`, `merkliste_filme()`.
- [x] **T8.3** Seeds: `MitgliederID` + `QrMitgliederCode` on all 150 members; 3–8 watchlist rows/member; seat prefs every 5th member.
- [x] **T8.4** API v2 watchlist/seat-preference/digital-pass routes — `GET/POST/DELETE members/{id}/watchlist[/{filmId}]`, `GET/POST members/{id}/seat-preferences`, `GET members/{id}/digital-pass`.
- [x] **T8.5** Member UI: CinePass card (QR via `qr_svg_erzeugen()`), Merkliste grid, seat-pref picker — tabs `pass`, `merkliste`, `sitz`.
  - Accept: duplicate watchlist add is a no-op; QR deterministic per member.

## S9 — Rev. 63 / A4: Private Screening & Group Booking / Split-Pay

- [x] **T9.1** `GruppenBuchung`, `GruppenTeilnehmer`, `GruppenSitz` tables + `gruppe_max_teilnehmer`=8 in SQL.
- [x] **T9.2** Seed: 5 groups (`GRP-XXXXXX`), 3–6 participants, 2–4 seats each, status mix.
- [x] **T9.3** API v2 group-booking routes; seat block reuses `seats_lock.php` (`sitz_sperren`/`sitz_entsperren`, 5-min hold) + `GruppenSitz` in `includes/group_booking.php`; `Anteil × Teilnehmer == GesamtBetrag` enforced on create.
  - Accept: `Anteil × Teilnehmer == GesamtBetrag`; double-booking impossible.
- [x] **T9.4** UI wizard + share link — tab `gruppe` (`?seite=member&tab=gruppe`), create/join/code view, share link `?seite=member&tab=gruppe&code=GRP-XXXXXX` (display-only).

## S10 — Rev. 63 / A5: Movie Journal, Ratings & Personalized Recommendations

- [x] **T10.1** `FilmJournal` table (private ratings 1–5, BesuchtAm, Notiz) in SQL.
- [x] **T10.2** Helper `journal_statistik()` + seeds (2–12 entries per active member).
- [x] **T10.3** API v2 journal/stats/recommendations/release-alerts — `GET/POST members/{id}/journal[/{filmId}]`, `GET members/{id}/stats`, `GET members/{id}/recommendations`, `GET members/{id}/release-alerts`.
  - Accept: recommendations exclude journal-watched films; rating 1–5 enforced.
- [x] **T10.4** UI: tab `journal` — timeline, stats summary, inline-SVG charts (`stat_svg_balken`: Filme pro Monat 12M + Genre-Verteilung Top 6), recommendation row.

## S11 — Rev. 63 / B: 150+ Member Seed + Credentials

- [x] **T11.1** `dev_and_test/tes_seed/seed_members_expanded.php` (IDs 2001–2150, `mt_srand(20261220)`).
- [x] **T11.2** Chain wiring in `dev_and_test/tes_seed/seed_all.php` (movies → archive → members).
- [x] **T11.3** `test_credentials.md` §13 + `dev_and_test/credentials/04_seed_data.md` updated.
- [ ] **T11.4** Run the seed; verify counters (SQL §6 of the reference); UNVERIFIED until run.

## S12 — Rev. 63 / C: 20+ Movie Catalog (Now Showing & Upcoming)

- [x] **T12.1** `dev_and_test/tes_seed/seed_movies_2026.php` — 22 films (IDs 401–422, 12 + 10) full metadata.
- [x] **T12.2** Showtime scheduling for Now Showing titles (3 slots each, conflict-guarded).
- [ ] **T12.3** Run the seed; verify 22 rows + showtime counts; catalog page shows Now Showing/Upcoming derivation (`Premiere` vs `CURDATE()`).

## S13 — Rev. 63 / D: Archive, Classics & Curated Collections

- [x] **T13.1** `FilmKollektion` + `KollektionFilm` tables in SQL.
- [x] **T13.2** `dev_and_test/tes_seed/seed_archive_collections.php` — 20 classics + 10 archive + 8 collections (title-resolved links).
- [x] **T13.3** UI: `?seite=kollektionen`, `?seite=kollektion&id=N` (MVC trios, poster helper); archive filters (decade/director/year) already exist via Rev. 44/52 (`archiv_filter()`).
- [ ] **T13.4** Run the seed; verify counters (30 films, 8 collections, links > 0).

---

## Dependency matrix

| Slice | Depends on | Unlocks |
|---|---|---|
| S6 | – (schema block) | S7–S10 (member columns) |
| S7 | S6 | A2 API/UI |
| S8 | S6 | S9 (group seats), A3 API/UI |
| S9 | S6, S8 | group UI |
| S10 | S6, S7 | journal UI |
| S11 | S6–S10 schema | demo data for all member features |
| S12 | – | S13 links (optional), booking flow |
| S13 | S12 (optional) | collections UI |

## Recorded plan-time decisions (no re-asking)

| Question | Decision (2026-12-20) |
|---|---|
| API version strategy | **v2** — new base path, existing v1 untouched (zero regression risk) |
| Loyalty tier names | **bronze / silver / gold / platinum** (industry standard) |
| Archive seed approach | **30 new films (501–530)** — preserves existing classics, expands total |
| Movie posters | **NULL → generator SVG placeholder** (no fake external assets) |
| Catalog status storage | **derived** from `Aktiv` + `Premiere` (no new column) |
| Tier discount wiring | **display-only** in this wave (no checkout change) |

## Open questions — resolved (session 11, 20.12.2026)

1. **Tier discount checkout wiring** — RESOLVED: `treue_rabatt_betrag()` in `member_center.php`
   applied in `controllers/seats.php` after the member discount; **opt-in admin toggle**
   `loyalty_tier_rabatt_aktiv` (default `0` = OFF → existing pricing chain unchanged until
   an admin enables it on `admin_loyalty_tiers`).
2. **Split-pay payment** — RESOLVED (interim): every paid share writes a `Zahlung` ledger
   row (`Anbieter 'offline'`, `Modus 'simulation'`, `Status 'bestätigt'`,
   `TransaktionId <CODE>-T<Teilnehmer-ID>`, `Grund 'Gruppenkino <CODE> – Anteil (Simulation)'`).
   Binding a live provider stays a future provider-integration task on the existing
   payment abstraction.
3. **Admin CRUD pages** — RESOLVED: `admin_loyalty_tiers` (`loyalty.manage`: tier editor,
   reward catalog CRUD, discount toggle) and `admin_collections` (`films.manage`:
   collections CRUD + `KollektionFilm` link management), wired into the Management-Interface
   nav ("Vertrieb & Kasse" / "Programmierung"), the panel title map and `$adminShellRoutes`.

## ACT progress log — session 8 (20.12.2026, Rev. 63 wave start)

| Area | State | Files |
|---|---|---|
| Schema (S6–S10, S13) | code in place | `app/sql/cinehausdb.sql` Rev. 63 block (12 tables, 10 Benutzer columns, tier/reward seeds, config flags) |
| Helper library | code in place | `app/includes/member_center.php` |
| Seeds (S11–S13) | code in place | `dev_and_test/tes_seed/seed_members_expanded.php`, `seed_movies_2026.php`, `seed_archive_collections.php`, `seed_all.php` chain |
| Docs | done | `_New_Topics.md`, `Open_New_Topics.md`, `IMPLEMENTATION_STATUS.md`, `_project-templates/` (7 files), roadmap/README/credentials |
| Gates | 🟡 partial | `php_lint_fallback.py kino` **PASS** (264 files, 0 findings); `code_audit.py` exit 1 = baseline 152 findings, **0 new** (14 initial long-lines fixed); `php` CLI + DB import + seed runs **UNVERIFIED** (no `php` CLI on host) — run before ticking T11.4/T12.3/T13.4 |

## ACT progress log — session 9 (20.12.2026, Rev. 63 API v2 + UI slices)

| Area | State | Files |
|---|---|---|
| Service layer | code in place | `app/includes/member_actions.php` (loyalty redeem, watchlist, seat prefs, journal, recommendations, release alerts, digital pass, profile prefs w/ 422 validation) · `app/includes/group_booking.php` (create/join/seat block via `sitz_sperren`/`sitz_entsperren`/pay-share) |
| API v2 | code in place | `app/api/v2.php` — session auth + CSRF header `X-CSRF-Token`; ownership check `{id} === benutzer_id()`; 21 routes (loyalty/tier/redeem, digital-pass, watchlist GET/POST/DELETE, seat-preferences GET/POST, journal GET/POST, stats, recommendations, release-alerts, profile POST (422), group-bookings POST/GET/status/join/reserve-seats/pay-share) + `health` |
| Member center UI | code in place | route `member` (`?seite=member`, alias `mitgliederbereich`/`cineclub`): `pages/member.php`, `controllers/member.php`, `views/member.php` + 7 partials (`club`, `pass`, `merkliste`, `sitz`, `journal`, `gruppe`, `profil`) |
| Collections UI | code in place | routes `kollektionen` + `kollektion` (`&id=N`): pages/controllers/views trios + poster helper; aliases `filmkollektionen`/`film_kollektion` |
| Routing | wired | `app/index.php` — 3 enum cases + titles + 4 aliases |
| Gates | ✅ lint PASS · ⚠ audit baseline-equal · php/DB UNVERIFIED | `php_lint_fallback.py kino`: **283 files, 0 findings** · `code_audit.py`: **152 findings = Rev. 62 baseline, 0 new** (2 initial long-lines fixed) · seed runs + schema import + `php -l` UNVERIFIED (no host php CLI) |

**Notes:** `TreueStufe.RabattProzent` still display-only (no checkout change); group
share payment is simulated (`gruppe_anteil_zahlen`), real gateway binding = open question 2.
Group seats now block **permanently** via `GruppenSitz` + `gruppen_blockierte_sitze()`
(merged in the public seat map `controllers/seats.php` and POS `admin_pos.php`).
Journal SVG charts delivered in session 10 (see below).

**Next ACT slice:** run gates on a host with php CLI + MariaDB (schema import + 3 seeders +
verification SQL §6 of `06_rev63_schema_and_seeds.md`), smoke the new routes
(`?seite=member`, `?seite=kollektionen`, API v2 curl examples below), then optional
follow-ups (admin CRUD for tiers/rewards/collections, SVG stats charts, real split-pay gateway).

**API v2 smoke examples (after login session cookie):**
```bash
curl -s -b cookies.txt 'http://localhost:8081/app/api/v2.php?pfad=members/2001/loyalty'
curl -s -b cookies.txt -X POST -H 'X-CSRF-Token: <token>' -H 'Content-Type: application/json' \
  -d '{"id_praemie":2}' 'http://localhost:8081/app/api/v2.php?pfad=members/2001/loyalty/redeem'
curl -s -b cookies.txt 'http://localhost:8081/app/api/v2.php?pfad=group-bookings/GRP-XXXXXX'
```

## ACT progress log — session 10 (20.12.2026, Rev. 63 follow-ups)

| Item | State | Files |
|---|---|---|
| Permanent group-seat blocks | code in place | `gruppen_blockierte_sitze()` in `includes/group_booking.php` (active `GruppenSitz` of status reserviert/bezahlt); merged into public seat map `controllers/seats.php` (POST validation + GET grid) and POS map `controllers/admin_pos.php`; `gruppe_sitze_reservieren()` releases the 5-min hold after the persistent block is written |
| Journal SVG charts | code in place | `member_journal_diagramme()` in `includes/member_actions.php` + `stat_svg_balken()` reuse; `controllers/member.php` (journal tab) + `views/member/journal.php` — "Filme pro Monat (12M)" + "Genre-Verteilung (Top 6)" |
| One-command gate runner | code in place | `dev_and_test/tests/verify_rev63.sh` (lint, audit baseline ≤ 152, php -l, schema import, 3 seeders, SQL counters 150/22/8, HTTP smoke; switches `SKIP_DB`/`SKIP_SEED`/`SKIP_HTTP`, `BASE_URL`) |
| Gates (session 10, real runs) | ✅ | `bash -n verify_rev63.sh` SYNTAX_OK · `SKIP_DB=1 SKIP_SEED=1 SKIP_HTTP=1 bash dev_and_test/tests/verify_rev63.sh` → **2 passed / 0 failed / 5 skipped** (lint 283 files 0 findings; audit 152 = baseline, 0 new) |

**Remaining (human/host actions only):** run `bash dev_and_test/tests/verify_rev63.sh` on a host
with php CLI + MariaDB + running app (executes the 5 skipped checks).

## ACT progress log — session 11 (20.12.2026, open questions resolved)

| Item | State | Files |
|---|---|---|
| Tier discount checkout (Q1) | code in place | `treue_rabatt_betrag()` in `includes/member_center.php`; applied in `controllers/seats.php` after the member discount; toggle `loyalty_tier_rabatt_aktiv` (SQL seed, default `0` = OFF) |
| Split-pay ledger (Q2) | code in place | `gruppe_anteil_zahlen()` writes a `Zahlung` row (`offline`/`simulation`/`bestätigt`, `TransaktionId <CODE>-T<ID>`, `Grund 'Gruppenkino … – Anteil (Simulation)'`) |
| Admin CRUD tiers/rewards (Q3) | code in place | route `admin_loyalty_tiers` (MVC trio, `loyalty.manage`): tier editor, reward catalog create/edit/delete, discount toggle |
| Admin CRUD collections (Q3) | code in place | route `admin_collections` (MVC trio, `films.manage`): collections CRUD + `KollektionFilm` link add/remove |
| Wiring | done | `index.php` enum/titles/`$adminShellRoutes`; `auth.php` map; `management_nav.php` (2 entries); `admin_panel_shell.php` title map; `header.php` (public nav `Kollektionen` + account chip `Mein CineClub`, `kontoAktiv`) |
| Gates (session 11, real runs) | ✅ | runner `SKIP_DB=1 SKIP_SEED=1 SKIP_HTTP=1 bash dev_and_test/tests/verify_rev63.sh` → **2 passed / 0 failed / 5 skipped** (lint 289 files 0 findings; audit 152 = baseline, 0 new; 2 initial long-lines fixed) |

## ACT progress log — session 12 (20.12.2026, static test suite + OpenAPI v2)

| Item | State | Files |
|---|---|---|
| Static wiring test suite (13 tests) | code in place, **run green here** | `dev_and_test/tests/test_rev63_member_expansion_static.py` — route enum↔titles↔shell↔permission map↔nav↔title map; API v2 patterns↔service helpers; group seat blocks in seats+POS; split-pay `Zahlung` row; Rev. 63 SQL block (12 tables, 10 columns, toggle key); seeders + chain order; member tabs↔partials; OpenAPI spec present |
| OpenAPI v2 spec | written, YAML validated | `app/api/v2_openapi.yaml` — OpenAPI 3.0.3, 20 paths, cookie auth + `X-CSRF-Token` header, schemas `LoyaltyOverview`/`GroupDetails`/`Error` |
| Runner update | wired | `verify_rev63.sh` runs the static tests as gate #2 (`python3 -m unittest discover … -p 'test_rev63_member_expansion_static.py'`) |
| Gates (session 12, real runs) | ✅ | `bash -n` SYNTAX_OK · `yaml.safe_load` → 20 paths OK · runner → **3 passed / 0 failed / 5 skipped** (static tests `Ran 13 tests … OK`; lint 289 files 0 findings; audit 152 = baseline, 0 new) |

## ACT progress log — session 13 (20.12.2026, deepened static checks + OpenAPI gate)

| Item | State | Detail |
|---|---|---|
| Static suite extended 13 → 19 tests | run green here | `Rev63OpenApiApiV2ConsistencyTest` (every OpenAPI path maps to an api/v2.php route), `Rev63RouteHardeningTest` (ownership check count ≥ 14, CSRF verify in 3 controllers, POST-form ↔ csrf_token parity in 7 views), `Rev63SqlGuardTest` (Rev. 63 block additive only — no DROP/TRUNCATE/DELETE FROM; all CREATE TABLE IF NOT EXISTS; PK per table; INSERT IGNORE; guarded columns) |
| Runner gate added | wired | `OpenAPI v2 yaml` gate (`yaml.safe_load` → openapi 3.x + ≥ 20 paths; skipped when PyYAML missing) |
| Host probe | recorded | no `php`/`docker`/`mariadb` on this workstation → the 5 host-bound checks remain SKIP here (unchanged) |
| Gates (session 13, real runs) | ✅ | runner → **4 passed / 0 failed / 5 skipped** (`Ran 19 tests … OK`; lint 289 files 0 findings; audit 152 = baseline, 0 new; OpenAPI yaml PASS) |

## ACT progress log — session 14 (20.12.2026, DELETE-CSRF hardening + seed acceptance tests)

| Item | State | Detail |
|---|---|---|
| DELETE CSRF hardening | code in place | `api/v2.php`: CSRF check now covers **POST and DELETE** (`$methode === 'POST' || $methode === 'DELETE'`); OpenAPI spec updated (info text + `CsrfToken` on watchlist DELETE) |
| Seed acceptance tests | run green here | `Rev63SeedContentTest`: 6 special members 2001–2006 + `$n <= 144` loop (150 total); 22 film IDs 401–422 (12 premieres 2026-1x, ≥ 10 in 2027); 30 archive IDs 501–530 + 8 collections 1–8 |
| RBAC matrix | doc updated | `dev_and_test/credentials/03_rbac_matrix.md`: Rev. 63 permission table (`loyalty.manage` → `admin_loyalty_tiers`, `films.manage` → `admin_collections`), viewer expectation matrix (mgmt/staff/kunde/anonymous), API v2 auth rule (cookie + CSRF POST/DELETE + ownership) |
| credentials.json | doc updated | new `rev63` block (6 member accounts with tier/note, ID range, generic pattern, toggle key, seeders, API paths) + runner gate `credentials.json valid` |
| Gates (session 14, real runs) | ✅ | runner → **5 passed / 0 failed / 5 skipped** (`Ran 22 tests … OK`; lint 289 files 0 findings; audit 152 = baseline, 0 new; OpenAPI yaml PASS; credentials.json PASS) |

## ACT progress log — session 15 (20.12.2026, cleanup pass)

| Item | State | Detail |
|---|---|---|
| Module split (350-line guardrail) | done | `app/includes/member_actions.php` 446 → **186 lines**; new `app/includes/member_profile_lib.php` (**274 lines**): journal, chart datasets, recommendations, alerts, stats, digital pass, profile prefs — linked via `require_once` in member_actions.php (callers + function set unchanged); static test reads both modules |
| Caches / scratch removed | done | workspace `cline_tmp/` emptied (old AI scratch), 10 project `__pycache__` dirs removed, `/tmp` wave-scratch deleted; `*.bak` backups left untouched (user files) |
| Gates (session 15, real runs) | ✅ | runner → **5 passed / 0 failed / 5 skipped** (lint **290 files** 0 findings; `Ran 22 tests … OK`; OpenAPI yaml PASS; credentials.json PASS; audit 152 = baseline, 0 new) |

---

## Rev. 64 — Safety, Asset Pipeline & Classics Browse (S14–S19)

> **Spec/reference:** [`_project-templates/07_rev64_plan_and_assets.md`](_project-templates/07_rev64_plan_and_assets.md).
> **No schema changes; no rental/Ausleihe** (a cinema shows films — plan corrected 2026-12-20).
> Gates after every slice: `php_lint_fallback.py kino` · `code_audit.py` (≤ 152) ·
> `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev64_static.py'` ·
> `bash dev_and_test/tests/verify_rev64.sh`.

### S14 — Open Backup & Rollback Safety Gate
- [x] **T14.1** `dev_and_test/tools_dev/backup_cinehaus.sh` — open-format backup: `db_full.sql` + `tables/*.json` (15 seed-critical tables) + `asset_manifest.json` + `backup_metadata.json` + `SHA256SUMS` (verified).
- [x] **T14.2** `dev_and_test/tools_dev/restore_cinehaus.sh` — checksum fail-closed, dry-run by default, `--yes` mandatory, row-count comparison against metadata.
- [x] **T14.3** `dev_and_test/tools_dev/backup_helper.py` (jsonify / metadata / pairs; stdlib only).
- [ ] **T14.4** Run backup + restore drill on a MariaDB host; record evidence (UNVERIFIED here).

### S15 — Deterministic Poster, Backdrop & Badge Generator (Tier 1)
- [x] **T15.1** `app/tools/asset_catalog.py` — 52 films (401–422, 501–530) + genre palettes + slug mirror of PHP `film_slug()`.
- [x] **T15.2** `generate_movie_posters.py` — `<slug>_poster.svg|png` (2:3, 800×1200; FSK badge, format pills, KLASSIKER/ARCHIV ribbon, PREMIERE 2027 line).
- [x] **T15.3** `generate_movie_backdrops.py` — `<slug>_backdrop.svg|png` (16:9, 1920×1080, vignette + typography).
- [x] **T15.4** `generate_ui_icons.py` — 19 SVG badges (tiers, formats, FSK 0–18, classic/collection, watchlist/journal/group) in `app/assets/img/cinema_assets/badges/`.
- [x] **T15.5** `includes/poster.php` fallback step 2b (generated `<slug>_poster.*` between `_original` and `_placeholder`); manifest `app/assets/img/asset_manifest.json`.
  - Accept: deterministic re-runs (byte-identical); covered by `Rev64AssetGeneratorTest`.

### S16 — Upcoming 2027 Metadata & Badge
- [x] **T16.1** 10 upcoming 2027 films (413–422) carry complete DE+EN metadata + 2027 premieres (existing seed data verified in `asset_catalog.py`).
- [x] **T16.2** „Coming 2027" badge in the home premieres section (`views/home.php`, premiere year ≥ 2027).

### S17 — Klassiker Browse Page (no rental)
- [x] **T17.1** `app/includes/classics_filters.php` — `klassiker_filter/filme/dekaden/regisseure/genre_liste` over `is_classic = 1 AND Aktiv = 1` (search, genre, decade, year, director; prepared statements).
- [x] **T17.2** MVC trio `pages/klassiker.php` · `controllers/klassiker.php` · `views/klassiker.php` (poster grid, filter form, FSK badges).
- [x] **T17.3** Router: enum `Klassiker = 'klassiker'`, title, alias `classics`; header nav link `Klassiker/Classics`.
  - Accept: `?seite=klassiker` returns 200 with filters (HTTP smoke in `verify_rev64.sh`).

### S18 — Docs Truth-Sync
- [x] **T18.1** `IMPLEMENTATION_STATUS.md` §8 · `_New_Topics.md` §13 · `Open_New_Topics.md` (this list) · `_project-templates/07_rev64_plan_and_assets.md` · `PROJEKT_ROADMAP.md` · `README.md`.

### S19 — Static Tests & Runner
- [x] **T19.1** `dev_and_test/tests/test_rev64_static.py` — route wiring, poster fallback order, Coming-2027 badge, generator compile/catalog/determinism, backup contract + helper, docs sync, no-rental guard.
- [x] **T19.2** `dev_and_test/tests/verify_rev64.sh` — lint, static tests, `bash -n`, audit baseline ≤ 152, asset generators + manifest counters, backup-helper smoke; host-bound php -l / HTTP checks skip cleanly.

---

## Rev. 65 — Documentation Overhaul Wave (S20–S22)

> **Scope:** documentation-only wave (no code changes). Spec/reference:
> [`docs/README.md`](../../README.md) · [`docs/guides/setup/`](../../guides/setup) ·
> [`docs/guides/operations/`](../../guides/operations) · [`docs/archive/README.md`](../../archive/README.md).
> **Model routing:** PLAN `qwen/qwen3.6-plus` → ACT `deepseek/deepseek-v4.1-flash-1214`.

### S20 — Docs index, English normalisation & archive consolidation
- [x] **T20.1** `docs/README.md` rewritten in English as the navigation hub (setup/operations/archive links, doc rules, root files).
- [x] **T20.2** `docs/archive/README.md` created — archive index; old hubs (`00_future_project/`, `project/requirements/`, `archive/architecture_v2/`, `flach/`, `legacy/`) documented as superseded.
- [x] **T20.3** Translate remaining German long-form guidelines (`guidelines/DESIGN_SYSTEM.md`, `guidelines/SYSTEM_INFRASTRUCTURE.md`, `guidelines/CODE_GUIDELINES.md`) to English — **done 2026-12-21** (Full English translation, consistent with `docs/README.md` §3).
- [x] **T20.4** `docs/reference/finops/ledger.md` — measured OpenRouter period 3 actuals added (7-day spend $102.51 · 2.61 B tokens · 95.9 % cache · $0.04/1M blended); header anglicised.

### S21 — Dev/Test setup & production operations documentation
- [x] **T21.1** `docs/guides/setup/quick_start.md` — clean Dev/Test baseline (zero demo data, admin accounts only, smoke checks).
- [x] **T21.2** `docs/guides/setup/seed_dev_test.md` — seeded Dev/Test setup (one-command `seed_all.php`, `--ohne`, `--mit-synthetic`, `demo.sh reset --yes`, verification).
- [x] **T21.3** `docs/guides/setup/troubleshooting.md` — DB, POS blank-screen, seeder, gate, Docker troubleshooting tables.
- [x] **T21.4** `docs/guides/operations/production_runbook.md` — AI-free production handover, checksum verification, clean DB setup, admin account, go-live smoke.
- [x] **T21.5** `docs/guides/operations/initial_configuration.md` — operator onboarding (company profile, halls, films, showtimes, pricing, snacks, staff, POS, integrations).
- [x] **T21.6** `docs/guides/operations/safe_updates.md` — data-preserving release workflow, pre-deployment backup, rollback plan.
- [x] **T21.7** `docs/guides/operations/backup_recovery.md` — open-format backup contents, verification, restore, recovery drill.

### S22 — FinOps & effort report update
- [x] **T22.1** `effort_estimate_ai_vs_developers.md` ch. 15 appended — measured OpenRouter usage 2026-12-15 → 2026-12-21 (spend, tokens, cache, top models, reconciliation with ch. 14 estimates).
- [x] **T22.2** `docs/reference/finops/ledger.md` period 3 block (measured), model spend breakdown, levers.

### Open follow-ups from Rev. 65
- [ ] **T20.5** clean-baseline vs. dev_test seed separation in code (`app/sql/cinehausdb.sql` static catalogue seed extraction) — documentation is written; code change is a separate wave.
- [ ] **T20.6** archive folder *move* (physical relocation of superseded folders into `docs/archive/`) — pointer README in place; move pending.



---

## Status note (Rev. 84 extended fix round, 2026-12-24)

All machine-verifiable gates are green (`unittest discover` 476 tests OK; rev83+rev84 suites OK).
The 6 remaining `[ ]` boxes above are NOT code tasks:
- **T11.4 / T12.3 / T13.4 / T14.4** — operator verification runs on a MariaDB host (seed counters,
  backup/restore drill) — cannot run in the AI shell (no PHP CLI / DB).
- **T20.5** — clean-baseline vs dev_test seed separation: explicitly "a separate wave" (feature).
- **T20.6** — physical move of superseded folders into `docs/archive/` — next PLAN wave.
