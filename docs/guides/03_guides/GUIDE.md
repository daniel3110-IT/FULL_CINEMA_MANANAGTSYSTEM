# GUIDE — Set up and operate CINEHAUS

For the local Ubuntu development environment with **Apache 2.4 + PHP 8 (mod_php) + MariaDB**.

Target stack per PLAN.md: PHP ≥ 8.6, MariaDB 12.3.4 — but the code runs
from **PHP 8.1** and **MariaDB 10.x** (verified with PHP 8.5.4 + MariaDB 11.8.6).

Table of contents:
1. [Check prerequisites](#1-check-prerequisites)
2. [Activate PHP for Apache (important!)](#2-activate-php-for-apache-important)
3. [Create database user](#3-create-database-user)
4. [Import consolidated schema](#4-import-consolidated-schema-sqlcinehausdbsql)
5. [Create management account](#5-create-management-account)
6. [Test website](#6-test-website)
7. [Troubleshooting](#7-troubleshooting)
8. [Security checklist](#8-security-checklist)
9. [Backup](#9-backup)

---

## 1. Check prerequisites

```bash
php -v                          # expected: 8.x (at least 8.1 for enum/match)
php -m | grep -i mysqli          # mysqli extension must be listed!
apache2ctl -v
mariadb --version
```

If something is missing (once, with sudo):

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server libapache2-mod-php8.5 php8.5-mysql
```

**`php8.5-mysql` is mandatory** — without it `mysqli` is missing and every DB page
returns a 500 error (`Call to undefined function mysqli_report()`).

## 2. Activate PHP for Apache (important!)

**Symptom without this step:** when calling `http://localhost/…/index.php` in the
browser, the browser shows the **PHP source code** instead of the website.
Cause: Apache has no PHP module loaded and therefore sends the file as
plain text (`Content-Type` without PHP processing). There is **no
index.html** — the entry point is exclusively `index.php` via Apache.

```bash
sudo a2enmod php8.5          # activate mod_php for PHP 8.5
sudo systemctl restart apache2
# Check: the header must contain "X-Powered-By: PHP"
curl -sI http://localhost/RecodeKI_WebsieteKino/app/index.php | grep -i x-powered-by
```

If an old PHP 8.3 leftover configuration interferes (`/etc/apache2/mods-available/php8.3.*`):

```bash
sudo a2dismod php8.3 2>/dev/null; sudo systemctl restart apache2
```

## 3. Create database user

Open MariaDB as root (root authenticates via unix_socket):

```bash
sudo mariadb
```

Then run **once** in the MariaDB monitor:

```sql
-- 1) Create database with utf8mb4 (if it already exists, no problem)
CREATE DATABASE IF NOT EXISTS cinemagsys
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2) Create own DB user with fresh password
--    (Rev. 19: password comes from the .env or env var KINO_DB_PASS —
--     config.php has NO hardcoded fallback anymore; template: .env.example)
CREATE USER IF NOT EXISTS 'cinehaus_app'@'localhost'
  IDENTIFIED BY '<DB password from test_credentials.md>';

-- 3) Rights: only on the cinemagsys database, only DML (no DDL)
GRANT SELECT, INSERT, UPDATE, DELETE
  ON cinemagsys.* TO 'cinehaus_app'@'localhost';

FLUSH PRIVILEGES;
SHOW GRANTS FOR 'cinehaus_app'@'localhost';
```

*Why only SELECT/INSERT/UPDATE/DELETE?* The website does not need
DDL (CREATE/DROP) in normal operation. Schema changes are deliberately only applied as root
→ smaller damage potential with a compromised webserver.

Test connection:

```bash
mariadb -u cinehaus_app -p \
  -e "SELECT VERSION(); SHOW DATABASES;"   # enter password interactively (see test_credentials.md)
```

## 4. Import consolidated schema (`sql/cinehausdb.sql`)

Since Rev. 8 there is **only one** SQL file: `app/sql/cinehausdb.sql`.
It replaces `kino.sql` + `erweiterung_rev4.sql` + `erweiterung_rev6_saele.sql`
(all three old files were deleted) and is **idempotent** — it can
be executed multiple times on an existing database.

The script is imported **as root** (it contains DDL: CREATE/ALTER TABLE —
the app user deliberately does not have these rights):

```bash
# Full schema + seed data (specials/deals, snacks, films incl. premieres,
# 6 halls with couple seats, configuration) — runnable multiple times
sudo mariadb -u root < /path/to/AI_CINEHAUS_Cinemasystem/app/sql/cinehausdb.sql
```

Check:

```bash
mariadb -u cinehaus_app -p cinemagsys \
  -e "SELECT COUNT(*) AS filme FROM Film; SELECT COUNT(*) AS sitze FROM Platz; SHOW TABLES;"
```

Expected: 10 films (incl. 1 upcoming premiere), 300 seats (2×60 + 4×30),
tables: Film, Saal, Sitzklasse, Special, Benutzer, LoginVersuch,
AenderungsLog, Konfiguration, gaestebuch, Auffuehrung, Platz, Reservierung,
Gutschein, Snack, Res_position, Res_beinh_Platz.

## 5. Create management account

The role `mgmt` (administration pages) is **never** assigned via the website itself,
but only via the CLI script (deliberately not as a web route):

```bash
php /path/to/AI_CINEHAUS_Cinemasystem/dev_and_test/tes_seed/seed_mgmt.php <email> <password - see test_credentials.md>
```

- creates the account (role `mgmt`) or promotes an existing one,
- password is stored as argon2id hash (never plaintext),
- minimum length 10 characters (enforced).

Publicly registered accounts always have the role `kunde`.

## 6. Test website

1. Open browser: **`http://localhost/RecodeKI_WebsieteKino/app/index.php`**
   (alternatively `http://cinehaus.local/…` after an entry in `/etc/hosts`).
   Do not open via `file://` — then the browser shows the source code,
   because no PHP mode applies. This is normal, not an error.
2. Click through publicly: **Home → Program → Reservation → choose film →
   screening → interactive seat plan** (as guest: viewing yes, booking only after login).
3. Test booking: **Register** → automatically logged in → **My account** →
   reservation appears; cancellation only possible ≥ 30 min before the screening.
4. Check the test connection in the DB:

```sql
SELECT r.ID_Reservierung, r.ID_Benutzer, r.Status, COUNT(p.Reihe) AS sitze
FROM Reservierung r LEFT JOIN Res_beinh_Platz p ON p.ID_Reservierung = r.ID_Reservierung
GROUP BY r.ID_Reservierung ORDER BY r.ID_Reservierung DESC LIMIT 5;
```

5. Management: log in with the seed account → **Administration** (navigation bar):
   films (soft delete via active flag), cinema program (conflict check: same hall
   at the same time is rejected), reservations (seat plan read-only),
   users (roles/status; the own account is protected), guest book.
6. Test guest book: write a review → "Read reviews".

## 7. Troubleshooting

| Symptom | Cause / solution |
|---|---|
| **Browser shows PHP source code** | Apache has no PHP module → step 2 (`a2enmod php8.5`, restart Apache). Also `file://` calls show source code — always open via `http://localhost/…`. |
| "The service is currently not available." (500) | `config.php` credentials wrong or MariaDB stopped → `sudo systemctl status mariadb`; test connection from step 3. |
| 500 with `mysqli_report()` undefined | `php8.5-mysql` missing → `sudo apt install php8.5-mysql && sudo systemctl restart apache2` |
| 500 with `Unknown named parameter $host` | Legacy state of `db.php` (named arguments in the mysqli constructor are rejected by PHP). Current state uses positional arguments — use git pull/current file. |
| "Access denied for user 'cinehaus_app'@'localhost'" | Repeat step 3; if needed: `ALTER USER 'cinehaus_app'@'localhost' IDENTIFIED BY '…'; FLUSH PRIVILEGES;` |
| "Incorrect date value" in the cinema program | check bind_param types (date/time = `s`, IDs = `i`) — was a fix from 2026-12-11 in `admin_schedule.php`. |
| Umlauts broken (â€œ instead of „) | connection is not on utf8mb4 → `SET NAMES utf8mb4` is already in all SQL files. |
| Seat cannot be selected | JS blocked (check browser console) or seat is occupied (disabled seats). |
| Port 80 occupied | `sudo ss -tulpn \| grep :80` → what is blocking? |
| Login locked ("wrong" message despite correct password) | rate limiting: 5 failed attempts per email in 15 min → wait 15 min or `DELETE FROM LoginVersuch WHERE Email='…';` |
| No AI icon on the pages | `ki_aktiv=0` → set the checkbox in "Administration → AI"; alternatively check `index.php?seite=chat_status` (must deliver `{"aktiv":true,…}`); check browser console for JS errors |
| Kinobot answers "currently not reachable" (502) | AI runtime down/endpoint wrong → "Administration → AI → Check endpoint now"; start Ollama/service; check `KiLog` for error entries |
| Chat says wrong/outdated knowledge | change knowledge articles in "Administration → Knowledge" and hit "Index now" there (regenerate embeddings); on model change re-index all articles |
| REST API returns 503 | env variable from `api_token_env` (default `KINO_API_TOKEN`) is not set → enter `SetEnv KINO_API_TOKEN …` in the vhost or Docker `environment:`, restart Apache/container |
| REST API returns 401 | header `X-API-Token` missing/wrong (`hash_equals` comparison against env value); or 429 = rate limit (300/min per IP) |

## 8. Security checklist

- [ ] `.env` contains `KINO_DB_PASS` (template `.env.example` copied; `config.php` loads it, no hardcode — Rev. 19); file is in `.gitignore`
      (for Git usage better environment variables `KINO_DB_USER`/`KINO_DB_PASS`).
- [ ] DB user `cinehaus_app` has **no** global rights (only `cinemagsys.*`, only DML).
- [ ] Passwords: argon2id hash (`password_hash`), minimum length 10, never logged in plaintext.
- [ ] Sessions: `httponly` + `SameSite=Lax`, `session_regenerate_id(true)` after login,
      inactivity timeout 30 min (`includes/auth.php`).
- [ ] CSRF token on every state-changing POST (`csrf_verify`).
- [ ] Role check **server-side per request** (`requireRolle()`), never only hiding menu items.
- [ ] Apache runs as `www-data`; directory belongs to `daniel:www-data` or is world-readable.
- [ ] Production: HTTPS + `session.cookie_secure` (automatic via `secure` flag in auth.php),
      rotate password: `SET PASSWORD FOR 'cinehaus_app'@'localhost' = NEWPW;`
- [ ] Legacy project credentials (app/kino etc.) remain untouched in the school project folder.
- [ ] AI/sync secrets only via env: `ki_api_key_env` (AI key), `KINO_API_TOKEN`
      (REST API), `KINO_WEBHOOK_SECRET` (webhook HMAC) — values **never** in DB/code.
- [ ] Kinobot: global emergency off switch `ki_aktiv` (Administration → AI); `chat_send`
      is CSRF-protected and rate-limited (20 requests/10 min per session/account);
      the widget carries the disclosure "AI-supported · without warranty" (EU AI Act).
- [ ] REST API (`app/api/index.php`): only with token (401 without/invalid), rate limit
      300/min, access log `ApiZugriff`; use endpoint `benutzer` (GDPR) only with
      legal basis.

## 9. Backup

Take a backup before upgrade phases (migrations):

```bash
sudo mariadb-dump -u root cinemagsys > kino_backup_$(date +%F).sql
```

Replay: `sudo mariadb -u root cinemagsys < kino_backup_….sql`

---

*State: December 2026 (Rev. 10; Rev. 9/10: AI Kinobot, knowledge base/RAG,
REST API + webhooks — security checklist and troubleshooting extended).
This guide is the detailed troubleshooting
reference; the consolidated setup for the test environment is in
[GUIDE_Test_Environment.md](GUIDE_Test_Environment.md), production operation in
[GUIDE_Production.md](GUIDE_Production.md). Architecture docs:
[01_system_overview.md](../../archive/architecture_v2/01_system_overview.md) ff. Historic
docs (PLAN, LOADSHEET, UI_MODERNIZATION) are under
[docs/archive/](../../archive).*
## Rev. 84 — Guest & staff quick guide

- **Guests:** `?seite=gastronomie` (alias `restaurant`) — menu tabs + dietary pills, cinema-dinner combos, in-seat dining (halls by type), showtime-synced table reservation (pre/post-show slots). `?seite=bar` (alias `lounge-bar`) — live occupancy meter, signature drinks, lounge booking (18:00–23:00 hourly), queue-free drink pre-order for ticket holders (preshow/intermission pickup).
- **Staff:** clock in/out under `?seite=account` (Zeiterfassung tab); clock-out enforces the mandatory break (>6 h ⇒ 30 min, >9 h ⇒ 45 min); optional cost center per session (kino/gastronomie/bar). Shift planning `?seite=admin_shifts` now supports zones (Kino / Lounges 11–14 / Club 15 / Restaurant / Bar) plus a coverage summary.
- **Management:** `?seite=admin_restaurant` (menus, plans, reservation confirm), `?seite=admin_bar` (drinks, occupancy override, pickup queue), `?seite=admin_floors` (zone board), `?seite=admin_talk` (Talk rooms, optional), `?seite=admin_ai_chat` (management AI, RBAC-filtered answers).
- **Dev/Sim accounts:** `php dev_and_test/tes_seed/seed_mode_accounts.php` creates `dev@cinehaus.local` (#88001) and `sim@cinehaus.local` (#88002); a colored banner marks dev (blue) / sim (amber) sessions; sim writes are stamped `RecordMode='sim'` and never appear in payroll/timelog exports.
