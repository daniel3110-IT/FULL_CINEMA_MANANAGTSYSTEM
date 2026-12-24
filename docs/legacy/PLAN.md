# Project plan — Cinema website "Filmpalast KinoX" (redevelopment)

State: December 2026 · Baseline: school project `Schuleprojekt_WebseiteKino` (2017, PHP 7 / MySQL 5.7)

## 1. Goal

Take over the cinema website from the school project and modernize it technically:
same functionality (film program, hall plan, reservation, guest book),
but secure, maintainable and without legacy burdens.

## 2. Issues in the legacy code → solutions

| # | Problem in legacy code | Solution in new code |
|---|---|---|
| 1 | **SQL injection**: `$_GET['filmid']`, `$_POST` values concatenated directly into queries | **Prepared statements** (`mysqli::prepare` + `bind_param`) in all DB pages |
| 2 | **Stored XSS**: DB content output unfiltered via `echo` | output helper `e()` = `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` at **every** output |
| 3 | DB password hardcoded in every PHP file + 2 plaintext txt with **different** passwords | one central `config.php` (environment variables with fallback), no credentials in page logic |
| 4 | Schema typo `ID_Fiml` (column in `Auffuehrung`) → query `WHERE ID_Film` would fail | `sql/kino.sql` rebuilt: column correctly named `ID_Film`, plus real **FK relationships** |
| 5 | Inconsistent error handling (`connect_errno` vs. `if(!$mysql)`) | `mysqli_report(...STRICT)` + `try/catch` centrally in `db.php`; errors are logged, not shown to the user |
| 6 | jQuery loaded twice (1.11.3 + 1.10.1), Bootstrap 3 from `http://` | **no jQuery** anymore, Bootstrap 5 (CSS only) via HTTPS CDN, a single `<head>` central |
| 7 | No CSRF protection, no input validation | CSRF token (session) for all forms; validation: email format, quantity as int 1–20, film ID cast to `int` |
| 8 | Copied `<head>` in 8 files, empty `<title>`, `<center>`, `test.php` | one layout (`includes/header.php` + `footer.php`), page title per page, semantic HTML5, no test files |
| 9 | `latin1` charset | `utf8mb4` throughout (DB, connection, HTML) |
| 10 | Typo "Rezession", inconsistent file names | correct "Rezensionen", uniform file names |
| 11 | `reservation_ticket.php` wrote to table `reservierungkarte` — does **not** exist in the schema (it is called `Reservierung`) | INSERT uses the correctly existing table `Reservierung` |
| 12 | `Platz.ID_Saal` as varchar with hall name instead of ID | int column with real FK to `Saal` |

## 3. New project structure

```
Recode_WebsieteKino/
├── PLAN.md                  ← this plan
└── kino/
    ├── index.php            ← front controller (router via ?seite=…)
    ├── config.php           ← DB credentials (central, ONCE)
    ├── db.php               ← connection (singleton) + helpers e(), csrf_*()
    ├── includes/
    │   ├── header.php       ← common header area/navigation
    │   └── footer.php       ← common footer area
    ├── pages/
    │   ├── home.php                ← welcome + trailer grid
    │   ├── program.php        ← current films (prepared statement)
    │   ├── seating_chart.php            ← hall plans (static)
    │   ├── reservation.php        ← film choice → continue to screenings
    │   ├── screening.php         ← screenings of a film (prepared, ?film=int)
    │   ├── seats.php               ← NEW (Rev. 2): interactive seat selection
    │   ├── reservation_ticket.php       ← reservation form (CSRF + validation)
    │   ├── write_review.php ← guest book input
    │   ├── reviews.php     ← guest book output
    │   └── imprint.php
    ├── sql/kino.sql          ← corrected schema (utf8mb4, FK, demo data)
    └── assets/
        ├── css/style.css    ← modern cinema design (Rev. 2, see section 7)
        ├── js/seats.js      ← NEW (Rev. 2): interactive seat plan
        ├── js/copyright.js  ← footer year number
        └── img/…            ← logo, hall plans, advertising
```

## 4. Security decisions

- **Prepared statements** everywhere user data (GET/POST) flows into SQL.
- **Output escaping** with `e()` at all dynamic outputs.
- **CSRF tokens** for all POST forms (session-based, `hash_equals`).
- **Error message outward**: generic ("Currently not available"), details only to the error log.
- Credentials exclusively in `config.php`; overridable per environment variables
  at deploy (`KINO_DB_USER` / `KINO_DB_PASS`) and excluded from the VCS.

## 5. Milestones / work packages

- [x] AP1 — analyze legacy code, document issues (section 2)
- [x] AP2 — recut schema (`sql/kino.sql`: `ID_Film` corrected, utf8mb4, FKs, demo data)
- [x] AP3 — basic skeleton: `config.php`, `db.php`, router `index.php`, layout header/footer
- [x] AP4 — read-only pages: home, kinoprogramm, saalplan, reservierung, auffuehrung, impressum
- [x] AP5 — writing pages with CSRF + validation: reservation, guest book
- [ ] AP6 — tests on local LAMP stack (MariaDB + PHP 8.x), then move to productive hoster
- [x] AP7 — actually occupy reserved seats: interactive seat selection with categories/prices (section 7)
- [x] AP8 — design modernization: dark cinema theme, card grid, seat plan CSS (section 7)
- [ ] AP9 — browser test of seat selection (selecting, sum, double booking) on real stack

## 6. Commissioning (summary)

1. Import `sql/kino.sql`: `mysql -u root -p < kino/sql/kino.sql`
2. Enter credentials in `kino/config.php` (or env `KINO_DB_USER` / `KINO_DB_PASS`).
3. Place `kino/` as DocumentRoot (or into `htdocs`) and call: `http://localhost:8080/index.php`

Requirements: PHP ≥ 8.0 with `mysqli`, MySQL ≥ 5.7 / MariaDB.

---

## 7. Rev. 2 (Dec 2026): Design modernization + interactive seat reservation

### 7.1 New feature: interactive seat selection with seat categories

**New reservation flow:**

```
Reservation (film choice)  →  choose screening (screenings of a film)
        →  interactive seat plan (?seite=seats&auffuehrung=N)
        →  click seats (categories color-coded, prices visible)
        →  book (name + email, CSRF) → reservation + occupied seats in the DB
```

**Seat categories (cheap → expensive), table `Sitzklasse` (NEW):**

| ID | Category | Price | Color (display) | Row assignment (seed) |
|----|-----------|-------|------------------|--------------------------|
| 1 | Standard | €8.50 | blue | front rows (1–2) |
| 2 | Comfort | €11.00 | green | middle row (3, resp. 3–4) |
| 3 | Loge | €15.00 | orange | back row (4 resp. 5) |

The color is maintained per category in the DB and passed to the CSS
(`style="--sitz-farbe: …"`) — new categories are a pure data change, without code change.

### 7.2 Database extensions (`sql/kino.sql`, Rev. 2)

| Change | Purpose |
|----------|-------|
| NEW table `Sitzklasse` (ID, name, price, color) | seat categories cheap→expensive with price |
| `Platz` + `ID_Klasse` (FK → Sitzklasse) | every seat has a category; seed assigns categories by row position |
| `Reservierung` + `ID_Auffuehrung` (FK → Auffuehrung) | reservation belongs to a concrete screening |
| `Res_beinh_Platz` + `ID_Auffuehrung`, **UNIQUE(ID_Auffuehrung, Reihe, Spalte)** | occupied seats; double bookings are impossible even under simultaneous requests **at DB level** |

### 7.3 Seat selection implementation (`pages/seats.php` + `assets/js/seats.js`)

- **Client:** seat grid is rendered server-side; `seats.js` toggles selection
  (click = off/back on, max. 10 seats), shows count + **price sum live** and
  writes the selection into a hidden field (`row-column,…`). Occupied seats are disabled.
- **Server (decisive, do not trust the client):**
  - CSRF check, name/email validation,
  - selection is parsed and **re-checked against the DB** (does the seat exist? is it occupied?),
  - **sum is recalculated server-side** from `Sitzklasse.Preis` (not from client data),
  - booking in a **transaction** (`Reservierung` + `Res_beinh_Platz`),
  - duplicate key (error 1062, enforced by the UNIQUE limit) → understandable message "Seat was just occupied".

### 7.4 Design modernization (`assets/css/style.css`, Rev. 2)

- **Dark cinema theme** via CSS variables (`--kp-*`): dark base tone, red
  cinema accent (#e50914), subtle radial gradient in the background.
- **Navigation:** dark navbar with blur, active page highlighted red; logo with glow.
- **Film program:** instead of table **card grid** (Bootstrap grid) with hover lift.
- **Seat plan CSS:** seats as rounded cinema chairs in category color
  (`--sitz-farbe` from DB), glow on hover, hatched "occupied" seats,
  screen look, legend, responsive (smaller seats on mobile devices).
- Forms, tables, alert boxes and footer adapted to the theme.

### 7.5 Affected/extended files (Rev. 2)

| File | Change |
|-------|----------|
| `sql/kino.sql` | Rev. 2: `Sitzklasse` new; `Platz`, `Reservierung`, `Res_beinh_Platz` extended |
| `pages/seats.php` | NEW: interactive seat selection + booking |
| `assets/js/seats.js` | NEW: selection toggling, live price sum, hidden field |
| `assets/css/style.css` | complete: cinema theme + seat plan styles |
| `pages/program.php` | card grid instead of table |
| `pages/screening.php` | "Choose & reserve seats" leads to the seat selection of the screening |
| `pages/seating_chart.php` | note about the new reservation flow |
| `index.php` | route `sitze` added to the whitelist |

---

## 8. Rev. 3 (Dec 2026): PHP 8.6 + MariaDB 12.3.4 + rename "CINEHAUS" + new credentials

### 8.1 PHP modernization: PHP 7 (2017) → PHP ≥ 8.6

All PHP-8 building blocks used in the project are contained in 8.6 and are
used where they make the code clearer/safer (no playthings for the sake of playthings):

| PHP-8 feature | Use in the project |
|---|---|
| `declare(strict_types=1)` | in **every** PHP file (strict types instead of loose conversions) |
| **Backed enums** | `index.php`: routes/page titles as `enum Seite: string` instead of array whitelist; `Seite::tryFrom()` replaces the `isset()` routing |
| **`match`** | title assignment in the enum (`titel(): string`) — exhaustive, no "forgotten case" possible anymore |
| **Named arguments** | `db.php`: `new mysqli(host: …, username: …, passwd: …, db: …)` — self-documenting, order-error-safe |
| Null-safe access (`??`, `?->`) | throughout for `$_GET`/`$_POST` evaluation (`filter_var(...)` instead of `intval($_GET[...])`) |
| Exceptions as error model | `mysqli_report(STRICT)` + `try/catch` centrally in `db.php` (instead of `connect_errno` checks in every file) |

Deliberately **not** changed: `mysqli` stays (instead of PDO), because it is used in the school
material and with `strict_types` + prepared statements there is no security
difference; the switch to PDO is optionally prepared (only touching `db.php` +
calls).

**Minimum requirement:** PHP ≥ 8.1 (enums/match); tested/thought for 8.6.

### 8.2 DB migration: MySQL 5.7 → MariaDB 12.3.4

The schema (`sql/kino.sql`) is kept **version-neutral** and runs on
MySQL 5.7 **and** MariaDB 10–12 without change. Migration = import dump.

| Topic | MySQL 5.7 (old) | MariaDB 12.3.4 (new) | Implementation |
|---|---|---|---|
| Import client | `mysql -u root -p < kino.sql` | `mariadb -u root -p < kino.sql` | guide in `GUIDE.md` |
| Charset | `latin1` in the old dump | `utf8mb4` (now default) | `kino.sql` uses `utf8mb4_unicode_ci` everywhere |
| Collation rules | `latin1_swedish_ci` | `utf8mb4_uca1400_ai_ci` possible | deliberately stayed at `unicode_ci` (compatible with both systems) |
| Engine | InnoDB | InnoDB (default in MariaDB 10.6+; Aria only for temporary tables) | no change needed |
| SQL mode | `NO_AUTO_VALUE_ON_ZERO` in the dump | identically supported | dump sets removed, schema is standalone |
| User | `kino` (insecure passwords see section 2) | **new: `cinehaus_app`** | see 8.4 |

### 8.3 Rename of the website: "Filmpalast KinoX" → **"CINEHAUS"**

- All visible names (page titles, navigation, footer, start page, imprint)
  were replaced; centrally the name now lives in the enum `Seite` in `index.php`
  (one place for all titles → future re-branding is one line of code).
- **New logo generated per code (Rev. 3b):** `assets/img/logo/` contains
  `cinehaus-logo.svg` (wordmark "CINEHAUS" + film reel badge, vector),
  `favicon.svg` (brand only) as well as raster fallbacks `favicon.ico`
  (16/32/48 px) and `logo.png` (512 px, incl. apple-touch-icon).
  The old `icon_Filmpalast_KinoX.ico` was removed; `header.php` embeds
  SVG icon, ICO fallback and PNG logo. Motifs: film reel = cinema, red =
  accent color of the theme (`--kp-accent #e50914`), white = lettering.
- DB name stays `kino` (neutral, avoids migrations at every naming dispute).

### 8.4 New credentials (freshly generated, 28 characters)

| Purpose | Value |
|---|---|
| DB user | `cinehaus_app` |
| DB password | *(omitted — see logindaten.txt)* |
| Database | `kino` |

- Stored as **default in `config.php`**, overridable per environment
  variables `KINO_DB_USER` / `KINO_DB_PASS` / `KINO_DB_HOST` / `KINO_DB_NAME`.
- The old credentials from the legacy project are **no longer** used
  (passwords omitted; history lies only in the legacy project folder).
- Setting up the DB user on the target system: step-by-step in
  **`GUIDE.md`** (incl. `CREATE USER`/`GRANT` commands and hardening).

### 8.5 Affected/extended files (Rev. 3)

| File | Change |
|-------|----------|
| `index.php` | enum `Seite` + `match` + `tryFrom` routing, new titles "CINEHAUS" |
| `db.php` | named arguments in the `mysqli` setup, docs |
| `config.php` | new default credentials (`cinehaus_app`), env overrides documented |
| `pages/*.php`, `includes/*.php` | rename "Filmpalast KinoX" → "CINEHAUS" (titles/texts) |
| `sql/kino.sql` | header: MariaDB-12.3.4 note, import command, neutrality note |
| `GUIDE.md` | NEW: setup guide Ubuntu/Apache/PHP/MariaDB + DB user |
| `assets/img/logo/cinehaus-logo.svg`, `favicon.svg`, `favicon.ico`, `logo.png` | NEW (Rev. 3b): logo/brand generated per code (vector + raster fallbacks) |
| `includes/header.php` | new icon/logo embedding (svg + ico + apple-touch) |
| `assets/img/logo/icon_Filmpalast_KinoX.ico` | REMOVED (old branding) |

---

## 9. Rev. 4 roadmap: accounts, reservation system, cinema program (planned)

The next expansion stage (users/customers/management, registration+login,
customer site, admin pages, reservation end-to-end with cinema program) is **not
implemented**, but detailedly planned in **[`LOADSHEET.md`](LOADSHEET.md)**:

- Role concept (guest / customer / management) with server-side rights enforcement
- FR-1…FR-5 with DB migrations, step-by-step approach and effort estimation
- Cross-cutting duties (argon2id, session hardening, CSRF, GDPR, backup)
- Phase plan P1–P6: **18 person-days** (≈ 4 weeks full-time / ≈ 9 weeks school project pace)
- Improvement backlog (email verification, seat hold timer, cancellation unique problem, …)
- Acceptance criteria as test matrix

**New milestones (mirror of LOADSHEET section 6):**

- [ ] AP10 – P1: `Benutzer` table + role helper (`requireRolle`)
- [ ] AP11 – P2: registration + login (session hardening, rate limit)
- [ ] AP12 – P3: customer site (profile, own reservations, cancellation)
- [ ] AP13 – P4: admin pages (film CRUD, cinema program grid, seat view, audit log)
- [ ] AP14 – P5: reservation end-to-end (login mandatory, status, cancellation)
- [ ] AP15 – P6: hardening, privacy page, backup, acceptance per test matrix