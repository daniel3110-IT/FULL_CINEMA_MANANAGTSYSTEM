# Vertical-Slice Checklist — Rev. 63 (S6–S13)

> **Protocol:** `00_AI_PROJECT_TEMPLATES/workflows/05-vertical-slice-protocol.md`
> + `AGENTS.md` §2 (Anti-Regression). A slice is DONE only when every applicable gate
> is green: `ANALYZE → SPECIFY → PLAN → IMPLEMENT → UNIT-TEST → INTEGRATION-TEST →
> LAYOUT/UI-VERIFY → REGRESSION-CHECK`.
> **How to use:** tick only with evidence. No Git actions by AI.

## Gate commands (run after every slice)

```bash
python3 dev_and_test/tools_dev/code_audit.py             # exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py kino  # 0 findings
bash dev_and_test/tests/quality_gate.sh                   # green (when host php CLI exists)
sudo mariadb -u root < app/sql/cinehausdb.sql            # idempotent, no errors
php dev_and_test/tes_seed/seed_all.php                                 # all seeders green
php -l app/includes/member_center.php                    # UNVERIFIED when php CLI missing
bash dev_and_test/tests/verify_rev63.sh                   # Rev. 63 one-command runner (S6–S13)
```

Host gate honesty: if `php` is not installed, record `UNVERIFIED` — never claim a pass.

## Slice overview (dependency order)

| Slice | Rev. | Pillar | Scope | Depends on | Status (2026-12-20) |
|---|---|---|---|---|---|
| **S6** | 63 | A1 | Extended member master data (Benutzer columns + MitgliedPraeferenz) | – | ✅ DB + seeds + profile tab/API; lint PASS, audit baseline, php/DB UNVERIFIED |
| **S7** | 63 | A2 | CineClub Loyalty & Rewards Wallet (TreueStufe/TreuePraemie/MitgliedPraemie) | S6 | ✅ DB + helper + seeds + API + club tab; lint PASS, audit baseline, php/DB UNVERIFIED |
| **S8** | 63 | A3 | Digital pass, Watchlist, Seat preferences (Merkliste/Sitzpraeferenz) | S6 | ✅ DB + helper + seeds + API + tabs; lint PASS, audit baseline, php/DB UNVERIFIED |
| **S9** | 63 | A4 | Group booking / split-pay (GruppenBuchung + Teilnehmer + Sitz) | S6, S8 | ✅ DB + service + seeds + API + gruppe tab; lint PASS, audit baseline, php/DB UNVERIFIED |
| **S10** | 63 | A5 | Movie journal, stats, recommendations (FilmJournal) | S6, S7 | ✅ DB + helper + seeds + API + journal tab; lint PASS, audit baseline, php/DB UNVERIFIED |
| **S11** | 63 | B | 150+ member seed + test credentials | S6–S10 schema | ✅ code in place (seed + docs), seed run UNVERIFIED |
| **S12** | 63 | C | 20+ movie catalog (Now Showing & Upcoming) + showtimes | – | ✅ code in place (seed), seed run UNVERIFIED |
| **S13** | 63 | D | Archive, classics, curated collections (FilmKollektion) | S12 (optional links) | ✅ seed + collections UI in place; seed run UNVERIFIED |

## Per-slice gate matrix (tick with evidence)

### S6 — Extended member master data
- [x] **Analyze** — `Benutzer` end state mapped (Rev. 25/27/53 columns already present; 10 new columns defined).
- [x] **Specify** — acceptance criteria in `../_New_Topics.md` Pillar A1.
- [x] **Plan** — DDL block in `06_rev63_schema_and_seeds.md` §2.
- [x] **Implement (DB)** — guarded ALTERs + `MitgliedPraeferenz` in `app/sql/cinehausdb.sql` (Rev. 63 block).
- [ ] **Unit-test** — profile persistence (pending API slice).
- [ ] **Integration-test** — checkout/member reads with new fields (pending).
- [ ] **Layout/UI-verify** — member profile page (pending UI slice).
- [ ] **Regression-check** — gates above.

### S7 — CineClub loyalty wallet
- [x] **Implement (DB)** — `TreueStufe` (4 tiers), `TreuePraemie` (5 rewards), `MitgliedPraemie`; config keys.
- [x] **Implement (helper)** — `treue_stufen()`, `treue_stufe_fuer_punkte()`, `treue_stufe_aktualisieren()` in `app/includes/member_center.php`.
- [x] **Seed** — tier-derived `LoyaltyTier`, `TreuePunkte` history, `MitgliedPraemie` vouchers (`seed_members_expanded.php`).
- [ ] **API/UI** — wallet endpoints + member UI (pending slice).
- [ ] **Regression-check** — gates above.

### S8 — Digital pass, watchlist, seat preferences
- [x] **Implement (DB)** — `Merkliste`, `Sitzpraeferenz`.
- [x] **Implement (helper)** — `mitgliedsnummer()`, `mitglied_qr_berechnen()`, `mitglied_identitaet_sichern()`, `merkliste_filme()`.
- [x] **Seed** — 3–8 watchlist rows + seat prefs (every 5th member).
- [ ] **API/UI** — digital pass QR view, watchlist grid, seat-pref picker (pending slice).
- [ ] **Regression-check** — gates above.

### S9 — Group booking / split-pay
- [x] **Implement (DB)** — `GruppenBuchung`, `GruppenTeilnehmer`, `GruppenSitz`.
- [x] **Seed** — 5 groups (3–6 participants, 2–4 seats each, status mix).
- [ ] **API/UI** — create/join/pay-share flow (must reuse `Sitzsperre`; atomic checkout) (pending slice).
- [ ] **Regression-check** — gates above.

### S10 — Movie journal, stats, recommendations
- [x] **Implement (DB)** — `FilmJournal` (private ratings 1–5).
- [x] **Implement (helper)** — `journal_statistik()`.
- [x] **Seed** — 2–12 journal entries per member.
- [ ] **API/UI** — journal timeline, stats charts, recommendation engine (pending slice).
- [ ] **Regression-check** — gates above.

### S11 — 150+ member seed
- [x] **Implement** — `dev_and_test/tes_seed/seed_members_expanded.php` (IDs 2001–2150, deterministic `mt_srand(20261220)`).
- [x] **Chain** — wired into `dev_and_test/tes_seed/seed_all.php`.
- [x] **Docs** — `test_credentials.md` §13 + `dev_and_test/credentials/04_seed_data.md`.
- [ ] **Verify** — `php dev_and_test/tes_seed/seed_members_expanded.php` run + counters (host php CLI).
- [ ] **Regression-check** — gates above.

### S12 — 20+ movie catalog
- [x] **Implement** — `dev_and_test/tes_seed/seed_movies_2026.php` (22 films: 12 Now Showing + 10 Upcoming, IDs 401–422).
- [x] **Showtimes** — 3 slots per Now Showing film (slot-conflict guarded).
- [ ] **Verify** — run + catalog counters (host php CLI).
- [ ] **Regression-check** — gates above.

### S13 — Archive, classics, collections
- [x] **Implement (DB)** — `FilmKollektion`, `KollektionFilm`.
- [x] **Implement (seed)** — `dev_and_test/tes_seed/seed_archive_collections.php` (20 classics + 10 archive + 8 collections).
- [ ] **UI** — classics page, collections browser (pending UI slice).
- [ ] **Verify** — run + collection counters (host php CLI).
- [ ] **Regression-check** — gates above.

## Slice report format (append per slice, ≤ 5 lines)

```
SLICE: <feature>   TIER: T<N>
GATES: 1✅ 2✅ 3✅ 4✅ 5[n.a.] 6[n.a.] 7[n.a.] 8[ ]
CHANGED: <files>
VERIFY: <acceptance command + result>
REGRESSIONS: none | <list with cause>
```

## Session 9 note (20.12.2026) — API v2 + UI gates

- **Delivered:** `app/includes/member_actions.php`, `app/includes/group_booking.php`,
  `app/api/v2.php` (21 session routes), route `member` (7 tabs, MVC trio + partials),
  routes `kollektionen`/`kollektion` (MVC trios), `app/index.php` enum wiring
  (3 cases, 3 titles, 4 aliases). Tasks T6.3, T7.4–T7.5, T8.4–T8.5, T9.3–T9.4,
  T10.3–T10.4, T13.3 closed (see `../Open_New_Topics.md` session-9 log).
- **Gate results (real runs):** `php_lint_fallback.py kino` PASS — 283 files, 0 findings;
  `code_audit.py` — 152 findings = Rev. 62 baseline, 0 new.
- **Still UNVERIFIED:** `php -l` (no host CLI), schema import, seed runs, runtime smoke —
  run on a host with php CLI + MariaDB before the final regression sign-off.

## Session 10 note (20.12.2026) — follow-ups closed

- **Permanent group-seat blocks:** `gruppen_blockierte_sitze()` (group_booking.php) merged into
  `controllers/seats.php` (POST validation + display grid) and `controllers/admin_pos.php`;
  the 5-min hold is released after the persistent `GruppenSitz` block is written.
- **Journal SVG charts:** `member_journal_diagramme()` + `stat_svg_balken()` → journal tab
  shows "Filme pro Monat (12M)" + "Genre-Verteilung (Top 6)".
- **Runner:** `bash dev_and_test/tests/verify_rev63.sh` (switches `SKIP_DB`/`SKIP_SEED`/`SKIP_HTTP`,
  `BASE_URL`). Real run here: `SKIP_DB=1 SKIP_SEED=1 SKIP_HTTP=1` → **2 passed / 0 failed /
  5 skipped** (lint 283 files 0 findings; audit 152 = baseline, 0 new).

## Session 11 note (20.12.2026) — open questions 1–3 resolved

- **Q1 tier discount:** `treue_rabatt_betrag()` (`member_center.php`) applied in
  `controllers/seats.php` after the member discount; toggle `loyalty_tier_rabatt_aktiv`
  (SQL seed default `0` = OFF, managed on `admin_loyalty_tiers`) — pricing unchanged by default.
- **Q2 split-pay ledger:** `gruppe_anteil_zahlen()` writes a `Zahlung` row
  (`offline`/`simulation`/`bestätigt`, `TransaktionId <CODE>-T<ID>`).
- **Q3 admin CRUD:** routes `admin_loyalty_tiers` (`loyalty.manage`) and `admin_collections`
  (`films.manage`) — MVC trios, Management-Interface nav + panel title map + `$adminShellRoutes`
  + `seiten_recht_map()`; public header links (`Kollektionen`, account chip `Mein CineClub`).
- **Gates (real run):** runner → **2 passed / 0 failed / 5 skipped** (lint 289 files 0 findings;
  audit 152 = baseline, 0 new; 2 initial long-lines fixed).

## Session 12 note (20.12.2026) — static test suite + OpenAPI v2

- **Static wiring tests:** `dev_and_test/tests/test_rev63_member_expansion_static.py`
  (13 tests, stdlib only, no PHP/DB needed) — route enum↔titles↔shell↔permission map↔nav↔
  title map; API v2 route patterns↔service helpers; group seat blocks in seats+POS;
  split-pay ledger row; Rev. 63 SQL block; seeders + chain order; tabs↔partials; OpenAPI.
  Real run: `Ran 13 tests … OK`.
- **OpenAPI v2:** `app/api/v2_openapi.yaml` (OpenAPI 3.0.3, 20 paths, cookie auth +
  `X-CSRF-Token`, `yaml.safe_load` OK).
- **Runner:** now includes the static tests → **3 passed / 0 failed / 5 skipped**, exit 0.

## Session 13 note (20.12.2026) — deepened static checks

- Suite extended **13 → 19 tests**: OpenAPI path ↔ api/v2.php route consistency;
  ownership check count (≥ 14) + CSRF verify in 3 controllers; POST-form ↔ csrf_token
  parity in 7 views; Rev. 63 SQL block additive-only guards (no DROP/TRUNCATE/DELETE FROM;
  all CREATE TABLE IF NOT EXISTS; PK per table; INSERT IGNORE; ≥ 10 guarded columns).
- Runner gained `OpenAPI v2 yaml` gate (PyYAML) → **4 passed / 0 failed / 5 skipped**,
  exit 0 (`Ran 19 tests … OK`, lint 289 files 0 findings, audit 152 = baseline 0 new).
- Host probe confirmed: no php/docker/mariadb on this workstation → host checks stay SKIP here.

## Session 14 note (20.12.2026) — DELETE-CSRF hardening + seed acceptance tests

- `api/v2.php`: CSRF check now covers **POST and DELETE**; OpenAPI spec documents `CsrfToken`
  on the watchlist DELETE (info text "POST/DELETE").
- `Rev63SeedContentTest` (static acceptance): 150 members (6 specials 2001–2006 + 144 loop),
  22 films 401–422 (12× 2026-1x + ≥10× 2027), 30 archive 501–530, 8 collections 1–8.
- Docs/credentials: `03_rbac_matrix.md` Rev. 63 permission + viewer matrix; `credentials.json`
  `rev63` block; runner gate `credentials.json valid`.
- Runner: **5 passed / 0 failed / 5 skipped**, exit 0 (`Ran 22 tests … OK`).
