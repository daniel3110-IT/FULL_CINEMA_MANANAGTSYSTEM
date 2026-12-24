# change_system.md — Legacy school project → RecodeKI_WebsieteKino

> Created as part of the project takeover (architect review), December 2026.
> Legacy project: `Schuleprojekt_WebseiteKino` ("Filmpalast KinoX", 2017)
> New project: `RecodeKI_WebsieteKino` ("CINEHAUS", PHP 8 + MariaDB, AI refactoring)

## 1. Initial state of the legacy project (as of 2017)

| Aspect | Finding |
|---|---|
| Stack | PHP 7.0.15, MySQL 5.7.17, phpMyAdmin dump, Apache |
| Structure | `app/` with 10 PHP/HTML files, **no** front controller, no common include |
| DB access | `new mysqli('localhost','kino','<old password omitted>','kino')` **hardcoded in every file** |
| Schema | 6 tables (Film, Saal, Platz, Auffuehrung, Reservierung, gaestebuch), latin1, **no foreign keys** |
| UI | Bootstrap 3 + jQuery 1.x via **HTTP CDN**, static `home.html`/`impressum.html` |

## 2. Errors & deficiencies in the legacy project (findings list)

### 2.1 Security (critical)
1. **SQL injection surfaces:** all queries built directly with data from `$_GET` (e.g. `screening.php?filmid=` → `WHERE ID_Film=$id` without checks/prepared statements).
2. **Plaintext credentials** scattered across 6+ places in the code; `test.php` is publicly callable and **DB credentials are readable**.
3. **XSS:** all DB output unescaped (`echo $row['Titel']`).
4. **No authentication:** reservations with name/email only; no roles, no sessions, no CSRF protection, no rate limiting.
5. **Mixed content:** CDNs over `http://` (Bootstrap, jQuery, maxcdn) → browser warnings, outdated libraries (CVEs in jQuery 1.x).

### 2.2 Database schema
6. Typo `ID_Fiml` (instead of `ID_Film`) in `Auffuehrung`; no FK relationships.
7. `Platz.ID_Saal` as `varchar(11)` instead of FK to `Saal.ID_Saal`; primary key from `(Reihe, Spalte, ID_Saal)` — fragile.
8. Character encoding **latin1** (umlaut problems), `double` for prices (rounding errors).
9. `gaestebuch` with test junk ("sfs", "dsfdsf"), no moderation/audit concept.
10. No `Aktiv` flag → films/halls cannot be deactivated, only deleted.

### 2.3 Architecture / code quality
11. DB connection + HTML head **duplicated in every file**; `program.php` contains its own `</body></html>` **inside** an include → nested/invalid HTML documents.
12. No error handling (`die("MYSQL-Verbindungsfehler: "...")` leaks details to visitors).
13. No transaction concept → double bookings of seats possible (no UNIQUE protection on occupancy).
14. Date/time display via `date()` without a timezone concept; `copyright.js` does not replace a footer concept.
15. No tests, no docs, no version-history semantics.

## 3. Changes & improvements in RecodeKI_WebsieteKino (mapping)

| # | Legacy error | Solution in RecodeKI (Rev. 10/11) |
|---|---|---|
| 1 | SQL injection | **Prepared statements everywhere** (mysqli, strict mode `MYSQLI_REPORT_ERROR|STRICT`) |
| 2 | Credentials in code | **Central `config.php`** (in `.gitignore`) + env vars `KINO_DB_*`; `test.php` removed |
| 3 | XSS | `e()` escaping for **all** dynamic output (ENT_QUOTES, UTF-8) |
| 4 | No auth | Sessions (httponly/SameSite/timeout), **argon2id** passwords, roles `kunde`/`mgmt`, `requireRolle()`, **CSRF tokens**, **rate limiting**, `audit()` log |
| 5 | HTTP CDNs | **No external CDNs** anymore; in-house design system `ch-*`, fonts/icons/posters local |
| 6/7/8 | Schema errors | `sql/cinehausdb.sql`: utf8mb4, real FKs + CASCADE, `DECIMAL` prices, `Aktiv` flags, **idempotent**; Rev. 11.1/A3: 9 color-name halls, type enum `gross/klein/imax/lounge`, seat class "Lounge" |
| 9 | Guest book junk | Moderation under `admin_gaestebuch`, test data in fixed ID ranges (seed) |
| 10 | No soft delete | `Film.Aktiv` (soft delete, Rev. 4); Rev. 11.1/A7: archive-delete flow with reference check |
| 11 | Duplicated code | **Front controller** `index.php` with enum routing (`Seite::tryFrom`, 404), layers `includes/` + `pages/` |
| 12 | `die()` leaks | Errors only to the server log (`error_log`), visitors get a generic 500 message |
| 13 | Double bookings | **Transactions** in the booking flow + UNIQUE constraints as the last line of defense |
| 14 | No footer/concept | `header.php`/`footer.php` layout, navigation concept (Luxor structure) |
| 15 | No tests/docs | `tests/smoke.sh`, `docs/01–04` (Mermaid), guides, Docker stack |

### Additionally newly implemented in RecodeKI (no legacy counterpart)
- **AI integration** (OpenAI-compatible, provider selectable without code changes), **knowledge base/RAG** (WikiArtikel/KiChunk), **chat widget "Kinobot"** with source chips and AI-act disclosure; Rev. 11.1: `cli/knowledge_pages_sync.php` (legal pages as RAG articles 101–104)
- **REST API v1** (token via env, rate limit, access log) + **signed webhooks** (HMAC-SHA256) for ERP/CRM/POS + CSV exports
- Code-generated assets (icon sprite, hall-plan SVGs, poster placeholders), test data seeds, `test_credentials.md` concept
- Rev. 11.1: consent banner (`consent.js`), AI default on, owner change to Max Mustermann (A1)

## 4. Deliberately not carried over
- Legacy project credentials remain **untouched** in the old folder (Rev.-3 decision;
  values documented exclusively in `test_credentials.md`, deliberately not repeated here).
- Bootstrap/jQuery dependency, `test.php`, nested HTML documents.