# 03 · RBAC Test Matrix (Rev. 60C)

> Role → permission expectations for `dev_and_test/tests/e2e_rbac.sh`.
> Website login = `flastname`; admin = `admin@cinehaus.local`.
> Global admin (`mgmt`) short-circuits every permission (R-1).

## Demo accounts → roles

| Login (webapp) | Password | Roles (ID) | Expectation (excerpt) |
|---|---|---|---|
| `kasse` | `Personal#26` | 3 `box_office` | `admin_reservations` 200 · `admin_snacks` 403 · **`admin_pos` 200** · `admin_pos_bon` 200 · `admin_pos_config` 403 |
| `einlass` | `Personal#26` | 4 `admission` | `admin_reservations` 200 · `admin_vouchers` 403 |
| `service` | `Personal#26` | 5 `concessions_bar` | `admin_snacks` 200 · `admin_reservations` 403 |
| `buchhaltung` | `Personal#26` | 8 `accounting` | `admin_receipts` 200 · `admin_news` 403 |
| `lbergmann` | `Personal#26` | 3 `box_office` | `admin_reservations` 200 · `admin_films` 403 · `admin_pos` 200 |
| `trauber` | `Personal#26` | 4 | `admin_reservations` 200 · `admin_films` 403 |
| `esommer` | `Personal#26` | 7 | `admin_news` 200 · `admin_receipts` 403 |
| `dkrause` | `Personal#26` | 1 + 6 (`theater_management`, `program_planning`) | `admin_news` 200 · `admin_statistics` 200 |
| `admin@cinehaus.local` | `Admin#2026!` | global admin (`mgmt`) | everything 200 (e.g. `admin_system`, `admin_containers`) |

Break-glass: `admin@cinehaus.local` (ID 130) also works when LDAP fails (`AuthQuelle='lokal'`).
LDAP-provisioned accounts have `PassHash='!ldap'` and no local fallback (by design).

## Permission seeds added in Rev. 60A/60B (`app/sql/cinehausdb.sql`, guarded)

| Permission | Seeded to | Purpose | Route gate |
|---|---|---|---|
| `pos.use` | `PersonalRolle` 3 (`box_office`) | Standalone Kassensystem access | `admin_pos`, `admin_pos_bon` |
| `pos.manage` | mgmt only (short-circuit; no role seed) | Admin POS configuration | `admin_pos_config` |
| `links.manage` | mgmt only (short-circuit; no role seed) | External link CRUD | `admin_external_links` |
| `links.use` | all `PersonalRolle` rows (1–8) | Management view of external systems | `admin_saas_links` |

## Rev. 63 routes (member area, API v2, collections admin)

| Permission | Seeded to | Purpose | Route gate |
|---|---|---|---|
| `loyalty.manage` | mgmt only (short-circuit; no new role seed) | CineClub tier editor, reward catalog CRUD, tier-discount toggle | `admin_loyalty_tiers` |
| `films.manage` | `PersonalRolle` 2 (`program_planning`) — existing seed | Curated collections CRUD + `KollektionFilm` links | `admin_collections` |

| Viewer | `admin_loyalty_tiers` | `admin_collections` | `?seite=member` | `?seite=kollektionen` |
|---|---|---|---|---|
| `admin@cinehaus.local` (mgmt) | 200 | 200 | 200 | 404 |
| demo staff without the right (e.g. `lbergmann`, `dkrause`) | 403 | 403 | 403 | 404 |
| `kunde` (logged-in customer) | 403 | 403 | 200 | 404 |
| anonymous | 403 | 403 | 403 | 404 |

**Rev. 65 (OT-002/OT-003):** `?seite=member` ("Mein CineCube") is gated by
`darf_mitgliederbereich()` in `app/includes/auth.php` — customers (`kunde`) and
admins (`mgmt`) only; regular staff (`mitarbeiter`) gets **403** (controller guard
+ `api/v2.php` 403 `forbidden`). The public `?seite=kollektionen` / `?seite=klassiker`
routes were removed — classics & film collections live exclusively in the
Management-Interface Filmarchiv (`admin_films_archiv`, permission `films.manage`).

Member API v2 (`app/api/v2.php`): session cookie `CINEHAUSSESS` + `X-CSRF-Token`
(POST **and** DELETE) + ownership check `{id} === benutzer_id()` (403 otherwise);
anonymous → 401. `GET v2.php?pfad=health` needs no auth.

## External link gating expectations (Rev. 60B, `ExternerLink.LdapGruppe`)

| Viewer | `LdapGruppe` = NULL | `admins` | `box_office` |
|---|---|---|---|
| `admin@cinehaus.local` (mgmt) | visible | visible | visible |
| `dkrause` (`theater_management`, `program_planning`) | visible | visible | hidden |
| `lbergmann` (`box_office`) | visible | hidden | visible |
| `kunde` (customer) | 403 (route guard) | 403 | 403 |
| anonymous | 403 | 403 | 403 |

## Notes

- Route guard: `route_guard()` enforces `seiten_recht_map()` **before** any output;
  unmapped `admin_*` routes are denied (fail-closed).
- `requireRolle('mgmt')` in controllers falls back to the mapped permission of the current route.
- Links group resolution uses `benutzer_rollen()` (role keys = LDAP group names);
  works with LDAP ON or OFF.
