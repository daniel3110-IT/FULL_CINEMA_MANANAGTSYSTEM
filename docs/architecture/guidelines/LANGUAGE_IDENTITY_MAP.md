# Language & Identity Map — English Naming Governance (Rev. 70)

> **Purpose:** records the Rev. 70 repository cleanup (German → English file,
> route and enum renames) and lists the German identifiers that intentionally
> remain (database schema per AGENT.md §9 rule 1 — backward compatibility) with
> their planned English replacements for a later rename wave.
> **Related:** `docs/architecture/guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md` ·
> root `AGENT.md` §9.

---

## 1. Renamed in Rev. 70 (files, routes, enum cases)

### 1.1 Files (renamed, references updated)

| Old (German) | New (English) | References updated |
|---|---|---|
| `dev_and_test/tes_seed/passwort_zuruecksetzen.php` | `dev_and_test/tes_seed/reset_password.php` | new English CLI content; docs `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` |
| `app/pages/admin_films_archiv.php` | `app/pages/admin_films_archive.php` | route + view + nav + RBAC map + tests |
| `app/views/admin_films_archiv.php` | `app/views/admin_films_archive.php` | all `seite('…')` links, hidden inputs |
| `app/views/_pos_belege_modal.php` | `app/views/_pos_receipts_modal.php` | `views/admin_pos.php` include, rev69 tests |
| `app/views/_accounting_buchungen.php` | `app/views/_accounting_bookings.php` | `views/admin_accounting.php` include |
| `app/views/_accounting_mitglieder.php` | `app/views/_accounting_members.php` | `views/admin_accounting.php` include |
| `app/views/member/belege.php` | `app/views/member/receipts.php` | member tab key `belege` → `receipts` (+ legacy alias) |
| `app/sql/00_setup_db_und_benutzer.sql` | `app/sql/00_setup_db_and_users.sql` | generator `app/tools/generate_sql_seeds.py`, docs |
| `app/sql/01_seed_konten.sql` | `app/sql/01_seed_accounts.sql` | generator, `seed_all.php` comment, tests, docs |

### 1.2 Route rename with legacy aliases (app/index.php)

| Old route value | New route value | Legacy aliases kept |
|---|---|---|
| `admin_films_archiv` | `admin_films_archive` | `admin_films_archiv`, `admin_filme_archiv` → `admin_films_archive` |

### 1.3 `Seite` enum case names (app/index.php)

All 33 German-backed enum case names were renamed to English without changing
their route values (`case Kinoprogramm = 'program'` → `case Program = 'program'`,
`AdminFilmeArchiv` → `AdminFilmsArchive`, `AdminBelege` → `AdminReceipts`,
`Mitgliederbereich` → `MemberArea`, …). `Seite::` is referenced only by
`app/index.php` and `app/controllers/login.php` (`Seite::tryFrom`), so no
further call sites were affected. Route values and the German legacy alias map
(`$altRouten`) are unchanged.

### 1.4 Member tab keys + view partials

| Old tab key / partial | New tab key / partial | Legacy alias |
|---|---|---|
| `?tab=belege` → `views/member/belege.php` | `?tab=receipts` → `views/member/receipts.php` | `belege` → `receipts` |
| `?tab=merkliste` → `views/member/merkliste.php` | `?tab=watchlist` → `views/member/watchlist.php` | `merkliste` → `watchlist` |
| `?tab=gruppe` → `views/member/gruppe.php` | `?tab=group` → `views/member/group.php` | `gruppe` → `group` |
| `?tab=profil` → `views/member/profil.php` | `?tab=profile` → `views/member/profile.php` | `profil` → `profile` |

All aliases resolve in `app/controllers/member.php` via `$tabAliases`
(`sitz` → `profile` legacy mapping kept). POST action names renamed in the same
wave: `merkliste_add` → `watchlist_add`, `merkliste_remove` → `watchlist_remove`,
`profil_speichern` → `profile_save`.

### 1.5 Dead-code removal (verified zero callers)

| Removed path | Evidence |
|---|---|
| `Films` (0-byte root file) | Deepdrift audit B-3 junk; no references |
| `docker-compose.yml.bak` (root) | tracked backup; no functional references |
| `dev_and_test/docker_containers/docker-compose.yml.bak` | tracked backup; no functional references |
| `dev_and_test/tools_dev/stack_registry.json.bak` | tracked backup; no functional references |

Retained on purpose: root `cinehaus_control_gui.py` + `stalwart_service.py`
(referenced by `docs/guides/03_guides/STALWART_MAIL_DOCKER.md`); local untracked
`dev_and_test/docker_containers/.env.bak` (operator-local backup, gitignored).

## 2. Intentionally retained German identifiers (deferred rename)

Per root `AGENT.md` §9 rule 1 ("existing German DB columns stay for backward
compatibility"), the database schema is NOT renamed in this wave. Companion
naming debt (functions/variables/tab keys) is listed so the next wave can be
planned without a fresh audit.

### 2.1 Database tables (German names kept; English target names)

| Table (kept) | Target English name |
|---|---|
| `Film` | `Film` (domain word — kept) |
| `Saal` | `Hall` |
| `Sitzklasse` | `SeatClass` |
| `Auffuehrung` | `Screening` |
| `Platz` | `Seat` |
| `Benutzer` | `User` |
| `LoginVersuch` | `LoginAttempt` |
| `AenderungsLog` | `ChangeLog` |
| `Konfiguration` | `Configuration` |
| `gaestebuch` | `Guestbook` |
| `KiLog` | `AiLog` |
| `ChatNachricht` | `ChatMessage` |
| `Zahlung` | `Payment` |
| `Rechnung` | `Invoice` |
| `Sitzsperre` | `SeatLock` |
| `Preisregel` | `PricingRule` |
| `TreuePunkte` | `LoyaltyPoints` |
| `TreueStufe` / `TreuePraemie` | `LoyaltyTier` / `LoyaltyReward` |
| `MitgliedAbo` | `MemberSubscription` |
| `MitgliedPraeferenz` | `MemberPreference` |
| `Merkliste` | `Watchlist` |
| `Sitzpraeferenz` | `SeatPreference` |
| `GruppenBuchung` / `GruppenTeilnehmer` / `GruppenSitz` | `GroupBooking` / `GroupParticipant` / `GroupSeat` |
| `FilmKollektion` / `KollektionFilm` | `FilmCollection` / `CollectionFilm` |

German column names (`Titel`, `Beschreibung`, `Preis`, `Rolle`, `Aktiv`,
`Wert`, `Schlüssel`, …) follow the same rule: kept for compatibility, renamed
only together with a dedicated migration + API version bump.

### 2.2 Code identifiers deferred (English target in brackets)

| Location | Identifier | Target |
|---|---|---|
| `app/index.php` | German route alias keys in `$altRouten` (kinoprogramm, saalplan, …) | kept forever (legacy URL compatibility by design) |
| `app/controllers/member.php` + views | variables `$merkliste`, `$profil`, `$gruppe`; helper names `member_merkliste_hinzufuegen()`, `member_merkliste_entfernen()` (`includes/member_actions.php`) | `$watchlist`, `$profile`, `$group`; `member_watchlist_add()`, `member_watchlist_remove()` |
| `app/includes/auth.php` | `passwort_hashen()`, `sec_heads_anwenden()` call sites | `password_hash_secure()`, `apply_security_headers()` |
| `app/includes/i18n.php` | `i18n_sprache_setzen()` | `i18n_set_locale()` |
| `app/assets/css/pos_workspace.css` | CSS class names `.ch-pos-belege`, `.ch-pos-belege__detail` | kept (CSS contract; Rev. 30.2 precedent) |
| Admin UI labels | German admin locale | kept by governance (admin portal stays German, AGENT.md §9 rule 3) |
| Inline code comments | Remaining German comments across `app/` | translated file-by-file in follow-up slices (mixing waves would exceed the diff budget) |

### 2.3 Verification commands for future renames

```bash
grep -rn "admin_films_archiv" app/ dev_and_test/tests/ --include='*.php' --include='*.sh' --include='*.py'
grep -rn "01_seed_accounts\|00_setup_db_and_users" app/ dev_and_test/ --include='*.php' --include='*.py'
python3 -m unittest discover -s dev_and_test/tests -p 'test_*_static.py'
```

---

## 3. Rev. 112 rename wave — Admin Suite → Management

| Old label | New label | Scope |
|---|---|---|
| `admin-suite` (container registry service id) | `management` | `dev_and_test/cinema_containercontrol_py/container_registry.json` |
| `Admin Suite (apps split)` (label) | `Management (apps split)` | container registry |
| `in-app (Admin Suite)` (image text) | `in-app (Management)` | container registry |

**Container name preserved:** the Docker container name `cinemagsys-admin-suite`
is intentionally unchanged (compose service identity; avoids rebuilds and
broken links). Only labels, registry ids and UI text changed.

**Verification:**
```bash
grep -rn "Admin Suite" dev_and_test/ docs/ --include='*.json' --include='*.md' | grep -v IDENTITY_MAP
grep -n '"id": "management"' dev_and_test/cinema_containercontrol_py/container_registry.json
```

---

*Rev. 70 (2026-12-21) — created by the WP-1 repository cleanup wave.*
*Rev. 112 (2026-12-28) — Admin Suite → Management rename entry added.*
