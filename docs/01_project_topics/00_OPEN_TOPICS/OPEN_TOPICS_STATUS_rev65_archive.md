# OPEN_TOPICS_STATUS — Rev. 65 detail archive (split in Rev. 84 due to the 350-line cap)


## 2. OT-001 — PDOException `Unknown column 'LoyaltyTier'` (Mein CineCube)

**Goal (one sentence):** "Mein CineCube" (`?seite=member`) loads cleanly for an authorized
member without any `SQLSTATE[42S22]` error.

**Actors:** customer (`kunde`) opening the member center; admin reviewing the page.

**Root cause / technical scope (investigated):**
- Error trace: `member_loyalty_uebersicht()` in `app/includes/member_actions.php:22`
  → `controllers/member.php:146` → `pages/member.php:10` → `index.php:334`.
- The function runs `SELECT TreuePunkteGuthaben, LoyaltyTier, MitgliedBis FROM Benutzer`
  (line 23). `TreuePunkteGuthaben` (Rev. 53, guarded `information_schema` PREPARE block)
  and `MitgliedBis` (line 1515) exist in older schemas; **`LoyaltyTier` exists only in the
  Rev. 63 block** of `app/sql/cinehausdb.sql` (line 2214, `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`,
  MariaDB-only syntax).
- The running dev database was provisioned before Rev. 63: `db-ensure-schema.sh` only
  re-imports when `cinemagsys.Film` is missing, so the Rev. 63 block never reached the
  volume → **unapplied schema migration**. The `LoyaltyTier` value is not even used by the
  function (the tier is derived from points via `treue_stufe_fuer_punkte()`).
- Fix (non-destructive, canonical schema rule = single `cinehausdb.sql`):
  1. Align the query to the canonical truth: drop the unused `LoyaltyTier` select
     (`TreuePunkteGuthaben`, `MitgliedBis` remain); tier stays point-derived.
  2. Make the loyalty queries degrade gracefully when optional Rev. 63 tables are missing
     (`try/catch + error_log`, same contract as `rechte_laden()`: "older DB → empty set, core stays usable").
  3. Harden the schema: convert the `LoyaltyTier` column add to the portable guarded
     `information_schema` PREPARE pattern + backfill `LoyaltyTier` from `TreueStufe`
     thresholds (idempotent, additive only, no `DROP`/`DELETE`).

**Strict constraints:** no second SQL file (project `AGENT.md` §10); only the guarded
`IF NOT EXISTS` / `information_schema` pattern; additive statements only; no secrets.

**Acceptance criteria (verifiable):**
- [x] AC1: `member_actions.php` no longer selects the `LoyaltyTier` column.
- [x] AC2: `php_lint_fallback.py kino` exits 0 with 0 findings.
- [x] AC3: Rev. 63 SQL guard tests stay green (`test_rev63_member_expansion_static.py`).
- [x] AC4: schema contains the guarded `LoyaltyTier` add + backfill in the Rev. 63 block.
- [x] AC5: `member_loyalty_uebersicht()` returns the documented array shape
      (`tier`, `punkte`, `praemien`, `vouchers`, `historie`, …) even when optional tables are absent.

**Verification log:**
- AC1 ✅ `app/includes/member_actions.php` — SELECT is now `TreuePunkteGuthaben, MitgliedBis`;
  `LoyaltyTier` remains only in comments. Also aligned `member_statistik()` /
  `member_digital_pass()` (`member_profile_lib.php`) to the point-derived tier
  (`treue_stufe_fuer_punkte()`), and wrapped the optional `Merkliste` count in try/catch.
- AC2 ✅ `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` → **294 files, 0 findings**.
- AC3 ✅ `unittest … test_rev63_member_expansion_static.py` → **Ran 22 tests — OK**
  (assertions updated: `LoyaltyTier` now verified as the portable guarded block).
- AC4 ✅ `app/sql/cinehausdb.sql` — `information_schema` PREPARE guard
  (`COLUMN_NAME = 'LoyaltyTier'`) + idempotent backfill
  `UPDATE Benutzer … SET LoyaltyTier = COALESCE((SELECT … TreueStufe …), 'bronze')`.
- AC5 ✅ optional Rev. 63 queries (`TreuePraemie`, `MitgliedPraemie`, `TreuePunkte`) wrapped
  in `try/catch` → empty lists + `error_log` on pre-Rev. 63 DBs; return contract unchanged.
- Covered by `dev_and_test/tests/test_rev65_static.py` (`Rev65LoyaltyTierFixTest`).
- `UNVERIFIED:` live DB re-import + HTTP smoke — run on the Dev host
  (`mariadb < app/sql/cinehausdb.sql`, then `?seite=member`).

---

## 3. OT-002 — RBAC: Kassensystem + "Mein CineCube" permissions

**Goal:** Admin has full permission and functional access to the POS ("Kassensystem") AND
"Mein CineCube"; regular staff ("Mitarbeiter") can use the POS but must not see or reach
"Mein CineCube" anywhere (UI + backend).

**Actors:** admin (`mgmt`), regular staff (`mitarbeiter`), customer (`kunde`).

**Root cause / technical scope (investigated):**
- Role hierarchy `hat_rolle()`: `kunde` (0) ⊂ `mitarbeiter` (1) ⊂ `mgmt` (2) —
  `requireRolle('kunde')` in `controllers/member.php:14` therefore admits **everyone**
  (including `mitarbeiter`) → violates the "staff must not see Mein CineCube" rule.
- `header.php:162-164` renders the "Mein CineClub" account-chip link for every logged-in
  user → visible to staff.
- POS: `seiten_recht_map()['admin_pos' => 'pos.use']`; `route_guard()` admits `mgmt` via
  short-circuit and staff via `pos.use` (granted to the Kasse role `box_office`).
  Admin functional access must be re-verified end-to-end (POS controller guard, nav entry).

**Strict constraints:**
- Server-side truth: hiding the link is not enough — direct URL/endpoint access by a
  `mitarbeiter` must return `403` (or a safe redirect) for `?seite=member`.
- Customers keep access to their member center; admins must see the link in the account
  menu and keep full access.
- No new dependencies; use the existing `auth.php` RBAC helpers and audit pattern.

**Acceptance criteria (verifiable):**
- [x] AC1: a `mitarbeiter` session gets `403` for `?seite=member` (guard in the controller,
      server-side, before any output).
- [x] AC2: `mgmt` keeps access to `?seite=member`; a `kunde` keeps access.
- [x] AC3: `header.php` renders the "Mein CineClub" link only for roles allowed to use it
      (admin + customer; never for `mitarbeiter`).
- [x] AC4: POS: admin (`mgmt`) is explicitly admitted on `admin_pos` (route_guard +
      controller); a staff member with `pos.use` still is; an unprivileged user is not.
- [x] AC5: static wiring tests updated/extended and green; lint exits 0.

**Verification log:**
- AC1/AC2 ✅ `app/includes/auth.php`: `darf_mitgliederbereich()` (whitelist `['kunde','mgmt']`)
  + `requireMitgliederbereich()` (403); `controllers/member.php` now calls the new guard
  instead of `requireRolle('kunde')` (the hierarchy previously admitted staff too).
- AC3 ✅ `app/includes/header.php` — the "Mein CineClub" account-chip link is wrapped in
  `if (darf_mitgliederbereich())` (visible for admin + customer, hidden for staff).
- AC4 ✅ POS unchanged but re-verified: `seiten_recht_map()['admin_pos' => 'pos.use']`,
  `route_guard()` `hat_rolle('mgmt') || hat_recht($permission)` (admin short-circuit +
  `pos.use` for the Kasse role), controller `requireRolle('mgmt')` keeps the RBAC fallback.
- AC5 ✅ `api/v2.php` blocks staff server-side (`v2_fehler(403, 'forbidden', …)` after the
  session check); `test_rev65_static.py` (`Rev65MemberCenterRbacTest`) green; lint 0 findings.
- `UNVERIFIED:` live role-matrix HTTP run (mitarbeiter → 403, mgmt/kunde → 200) — requires
  the running Dev stack.

---

## 4. OT-003 — "Klassiker und Film-Kollektionen" exclusively in Management: Filmarchiv

**Goal:** Classics & Film Collections exist **only** inside the Management Interface:
Filmarchiv (`admin_films_archive`) as a sorting, grouping and filtering feature — with
assignment of films to Classics/collections persisted server-side.

**Actors:** admin/manager (permission `films.manage`) managing the film archive.

**Root cause / technical scope (investigated):**
- Public exposure today (must be removed/relocated):
  - `header.php` main nav: `'kollektionen' => Kollektionen` (line 72) and
    `'klassiker' => Klassiker` (line 74).
  - `index.php` public routes: enum `Kollektionen`/`Kollektion`/`Klassiker` + titles +
    aliases (`filmkollektionen`, `film_kollektion`, `classics`).
- Existing management pieces: `admin_films_archive` → `controllers/admin_films.php`
  (`ansicht=archiv`, `Aktiv=0` films) + `views/admin_films.php`; `admin_collections`
  (`films.manage`) CRUD for `FilmKollektion` + `KollektionFilm`; schema has
  `Film.is_classic` (Rev. 44), `FilmKollektion`, `KollektionFilm`.
- Delivery: in the Film Archive management view add a "Klassiker & Film-Kollektionen"
  filter/group block — filter by classic (yes/no), by collection (select of
  `FilmKollektion`), sort (title / year / classic first / collection order), and
  per-film assignment actions (toggle `is_classic`, add/remove `KollektionFilm` link)
  with CSRF + audit. All persistence in the controller (prepared statements).

**Strict constraints (mandatory placement):**
- "Klassiker und Film-Kollektionen" MUST NOT appear in the main navigation, main menu or
  public/main landing views. Any existing nav item/route link for it is removed/relocated.
- All sorting/filtering logic lives in the backend/data layer; the management view stays
  consistent with the existing Filmarchiv controls.
- Permission gate: `films.manage` (mgmt / program planning) — fail-closed (`route_guard`).

**Acceptance criteria (verifiable):**
- [x] AC1: `grep -n "kollektionen\|klassiker" app/includes/header.php` → no public nav entries.
- [x] AC2: public routes `?seite=kollektionen`, `?seite=kollektion`, `?seite=klassiker`
      no longer resolve (removed from the `Seite` enum + alias map).
- [x] AC3: Film Archive view offers the "Klassiker & Film-Kollektionen" filter/group panel
      (classic filter, collection filter, sort) backed by prepared backend queries.
- [x] AC4: authorized users can assign/unassign a film to Classics / a collection from
      the Film Archive (POST + CSRF + audit).
- [x] AC5: static tests updated to the new placement and green; lint exits 0; no
      regression in the existing suites.

**Verification log:**
- AC1 ✅ `app/includes/header.php` — `'kollektionen'` and `'klassiker'` nav entries removed
  (comment only); `test_rev63`/`test_rev64` now assert their absence.
- AC2 ✅ `app/index.php` — enum cases `Kollektionen`/`Kollektion`/`Klassiker`, their titles
  and the aliases `filmkollektionen`/`film_kollektion`/`classics` removed → `Seite::tryFrom()`
  returns null → 404.
- AC3 ✅ `app/controllers/admin_films.php` — `$archivFilter` (status / klassiker / kollektion /
  sort) with prepared SQL; sort `kollektion` groups by `KollektionFilm.Sortierung`
  sub-query. `app/views/admin_films.php` — panel "Klassiker & Film-Kollektionen" inside
  the `$ansicht === 'archiv'` Filmarchiv view.
- AC4 ✅ POST actions `archiv_klassiker_toggle` (`Film.is_classic`), `archiv_koll_add`
  (`INSERT … ON DUPLICATE KEY UPDATE`), `archiv_koll_remove` — `csrf_verify()` + `audit()`;
  per-film badges/assign controls in the archive table.
- AC5 ✅ `test_rev63` 22 OK · `test_rev64` 21 OK · `test_rev65` 14 OK · lint 0 findings ·
  `code_audit.py` **152 = accepted baseline, 0 new**.
- `UNVERIFIED:` live HTTP smoke `?seite=admin_films_archive&klassiker=ja&sort=klassiker` — needs
  the Dev stack.

---

## 4b. OT-004 — Dead-code cleanup after OT-003 (follow-up slice)

**Goal:** remove the unrouted public collections/classics MVC files left dead by
OT-003 and align verifier scripts, tests and docs with the new placement.

**Removed (10 files, none reachable since OT-003 — `Seite::tryFrom()` → null → 404):**
`app/pages|controllers|views/kollektionen.php` · `…/kollektion.php` ·
`…/klassiker.php` · `app/includes/classics_filters.php`.

**Aligned artefacts:**
- `test_rev63_member_expansion_static.py` — dead-file absence assertions.
- `test_rev64_static.py` — `test_mvc_trio_removed`; obsolete filters/view tests dropped.
- `verify_rev63.sh` / `verify_rev64.sh` — php-lint lists trimmed; HTTP smokes now
  expect **404** for the removed routes (was 200).
- `dev_and_test/credentials/03_rbac_matrix.md` — Rev. 65 viewer matrix (staff → 403 on
  `?seite=member`; `?seite=kollektionen` → 404) + Rev. 65 guard note.

**Verification log:**
- ✅ `php_lint_fallback.py kino` → **284 files, 0 findings** (−10 deleted files).
- ✅ `code_audit.py` → **152 findings = accepted baseline, 0 new**.
- ✅ `bash -n verify_rev63.sh` / `verify_rev64.sh` → syntax OK.
- ✅ unittest: rev63 **22 OK** · rev64 **19 OK** (2 obsolete tests removed) · rev65 **14 OK**.

---

## 4c. OT-005 — Stale Phase-4 poster guard aligned with Rev. 64 assets (full-suite sweep)

**Goal:** the complete `unittest discover` sweep (219 tests) surfaced one pre-existing
failure: `test_phase4_media_static.PosterAssetTest.test_exact_nine_files_exist` asserted
that `app/media/movies/posters/` holds exactly the 9 legacy
`poster_<id>_<slug>.webp` files — but Rev. 64 added 104 generated assets
(`<slug>_poster.svg|png`) to the same folder.

**Fix:** scoped the exact-match check to the nine legacy webp posters
(`POSTER_DIR.glob("poster_*.webp")`) — the guard's intent is unchanged; the Rev. 64
assets remain covered by `test_rev64_static.py`.

**Verification log:**
- ✅ `python3 -m unittest discover -s dev_and_test/tests` → **Ran 219 tests — OK**.
- ✅ `SKIP_DB=1 SKIP_SEED=1 SKIP_HTTP=1 bash dev_and_test/tests/verify_rev63.sh` →
  **5 passed, 0 failed, 5 skipped**.
- ✅ `SKIP_HTTP=1 bash dev_and_test/tests/verify_rev64.sh` → **9 passed, 0 failed, 2 skipped**.

---

## 8. Session verification evidence (Rev. 65, 20.12.2026)

| Gate | Result |
|---|---|
| `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | ✅ 284 files, 0 findings (exit 0; −10 dead files after OT-004) |
| `python3 dev_and_test/tools_dev/code_audit.py` | ✅ 152 findings = accepted baseline (`long-line=151, sql-interpolation=1`) — 0 new |
| `python3 -m unittest discover -s dev_and_test/tests -p 'test_rev63_member_expansion_static.py'` | ✅ Ran 22 — OK |
| `… -p 'test_rev64_static.py'` | ✅ Ran 19 — OK (2 obsolete klassiker tests removed, OT-004) |
| `… -p 'test_rev65_static.py'` (new) | ✅ Ran 14 — OK |
| `python3 -m unittest discover -s dev_and_test/tests` (full suite) | ✅ Ran 219 — OK (after OT-005) |
| `verify_rev63.sh` (SKIP_DB/SEED/HTTP) | ✅ 5 passed / 0 failed / 5 skipped |
| `verify_rev64.sh` (SKIP_HTTP) | ✅ 9 passed / 0 failed / 2 skipped |
| `secret_scanner.py --root .` (template) | ✅ 1433 files, 0 findings |
| `verify_repo_integrity.py --root .` (template) | ⚠ pre-existing legacy findings only (German legacy docs i18n noise; no broken links in `roles/` / `AGENTS.md`) |
| Live DB re-import + HTTP smoke | ⚠ **UNVERIFIED** — no php/mariadb/docker CLI on this workstation |

## 9. Hand-off snapshot (fresh thread, ≤ 15 lines)

- Wave: **Rev. 65** — governance onboarding (AGENTS.md · PROJECT_PROFILE.yaml · roles/ ·
  workflows/ · .clinerules) + slices OT-001…OT-005 — all `DONE`, gates green (see §8).
- Touched: `app/includes/{member_actions,member_profile_lib,auth,header}.php` ·
  `app/api/v2.php` · `app/controllers/{member,admin_films}.php` · `app/views/admin_films.php` ·
  `app/index.php` · `app/sql/cinehausdb.sql` · `dev_and_test/tests/test_rev{63,64,65}*.py`.
- OT-004 cleanup: the unrouted public collections/classics MVC files + `classics_filters.php`
  are removed; verifiers/tests/RBAC matrix aligned (rev64: 19 tests after removing 2 obsolete).
- Next human step (Dev host): `mariadb < app/sql/cinehausdb.sql` then smoke
  `?seite=member` (kunde), `?seite=member` (mitarbeiter → 403), `?seite=admin_pos` (admin),
  `?seite=admin_films_archive&klassiker=ja&sort=kollektion` (admin).

---

## 5. Constraints & NFRs (all tasks)

- Language contract: English only (code, SQL, comments, identifiers, docs).
- Environment boundary: Dev/Test only — production stays AI-free (`AGENTS.md` §2e).
- Single schema file: `app/sql/cinehausdb.sql`, guarded/idempotent patterns only.
- Anti-drift: targeted diffs, files ≤ ~350 lines, 3-failure circuit breaker.
- Server-side truth for all permissions and state transitions.

## 6. Non-goals

- No framework/Composer/npm/CDN, no new top-level folders (project `AGENT.md` §10).
- No rewrite of the member center or the existing collections CRUD page.
- No changes to pricing, checkout, or the POS payment flow.

## 7. Open questions / assumptions (risk)

- The running dev DB state cannot be probed from this workstation (no php/mariadb CLI)
  → OT-001 is verified statically + by graceful-degradation contract; the host-side
  re-import (`bash dev_and_test/docker_containers/bin/db-ensure-schema.sh` after dropping the
  `Film`-exists short-circuit, or `mariadb < app/sql/cinehausdb.sql`) remains a
  documented operator step (UNVERIFIED here).
- Assumption: "Mein CineCube" == the existing member center route `member`
  ("Mein CineClub" label) — no separate page exists in the codebase.


---

## 10. Rev. 69 — POS / Booking / PDF / Accounting overhaul (2026-12-21)

> Plan: [`99_Unsort/PLAN_POS_BOOKING_PDF_ACCOUNTING.md`](99_Unsort/PLAN_POS_BOOKING_PDF_ACCOUNTING.md).
> One vertical slice per step; each slice ends green before the next starts.

### 10.1 Rev. 69 Slice 1 — POS snacks, cash-payment simulation, Belege line items (`DONE`)

**Goal:** POS sells snacks (add-on to tickets or standalone), the `Barzahlung` flow is a real
cash-payment simulation (tendered amount, change preview, validation), and `Belege & Transaktionen`
shows complete line items (tickets, snacks, payment method incl. tendered/change, timestamps).

**Files touched:**
- **New** `app/includes/pos_snacks.php` — `pos_snacks_bereinigen()` (clamp 1..SNACK_MAX_MENGE),

> Fortsetzung: [`OPEN_TOPICS_STATUS_rev65_archive_part2.md`](OPEN_TOPICS_STATUS_rev65_archive_part2.md).
