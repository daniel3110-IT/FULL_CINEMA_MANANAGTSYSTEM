# GUIDE — Test environment (local, Ubuntu)

> Rev. 24 · drift-fixed 16.12.2026 (Rev. 45 basis) · This guide is the
> **consolidated setup/test guide** for the local development environment
> (Apache 2.4 + mod_php + MariaDB). Simulator ports now **8181–8184** (Rev. 39
> F-03); full dependency matrix: `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`.
> **Rev. 24 addendum:** complete test configuration for payment system,
> email/PDF receipts and Docker simulations directly here (section 0 as
> overall checklist + section 4d in detail). Fictional test/simulator credentials:
> canonical [`dev_and_test/credentials/00_README.md`](../../dev_and_test/credentials/00_README.md)
> (Rev. 60C: `01_ldap_accounts` · `02_app_accounts` · `03_rbac_matrix` · `04_seed_data` ·
> `05_pos_simulation` + machine-readable `credentials.json`); root
> [`test_credentials.md`](../../test_credentials.md) is a pointer (committed deliberately);
> real local secrets exclusively in `.env`.
> Rev. history: 10 — AI chat widget (modern slide-over UI with prompt chips,
> status, stop/regenerate, source chips), knowledge base (4b/4c) and REST API/webhooks
> (P11–P14) documented; playground runs even with `ki_aktiv=0`.
> 9 — owner/copyright names updated (Daniel Buschmann &
> Sherjeel Ahmed); notes on missing mgmt accounts for login problems added;
> section 4b: AI setup via "Administration → AI" documented (P9/P10 implemented).
> For production operation see [GUIDE_Production.md](GUIDE_Production.md).
> Detailed troubleshooting: [GUIDE.md](GUIDE.md) (section 7).

## Table of contents

- [0. Overall checklist](#0-overall-checklist--complete-test-environment-on-one-page-rev-24)
- [1. Prerequisites](#1-prerequisites) · [1b. Secrets via `.env`](#1b-secrets-via-env-rev-19--mandatory-for-local-operation)
- [2. Set up database](#2-set-up-database) · [2b. Complete Setup ONLY via SQL](#2b-complete-setup-only-via-sql-without-php-cli--rev-31) · [3. Import schema + seed data](#3-import-schema--seed-data)
- [4. Apply test data](#4-apply-test-data-phase-6) — [4a2 operational CLIs](#4a2-operational-clis--hardening-rev-11x) · [4b AI](#4b-get-ai-ready-locally-optional--rev-9-phases-p9p10) · [4c chat/API](#4c-test-ai-icon-kinobot-knowledge-base--rest-api-locally) · [4d payments/email](#4d-rev-24--test-payment-system-emailpdf-simulations--receipts)
- [5. Start website & click-test](#5-start-website--click-test) · [6. Smoke tests](#6-smoke-tests-phase-8)
- [7. Troubleshooting](#7-troubleshooting-summary) — [7a error 1045](#7a-sqlstatehy000-1045-access-denied-for-user-cinehaus_applocalhost-using-password-yes) · [7b without `.env`](#7b-operation-without-env--apply-test-data-direct-configphp-or-single-env-variables)

## 0. Overall checklist — complete test environment on one page (Rev. 24)

All steps of the local test configuration in order (details in the
sections 1–6):

```bash
# 1) Secrets/environment
cp .env.example .env && nano .env          # set KINO_DB_PASS etc.

# 2) Database + complete schema + ALL static test data
#    (Rev. 30 client order: ONE file – every former migration is merged in)
sudo mariadb -u root < app/sql/cinehausdb.sql

# 3) Apply account-based test data (Rev. 30: ONE command, all idempotent)
php app/cli/seed_all.php                 # users, bookings, dashboard records,
                                           # news, catalog, knowledge base (in order)

# 4) Start simulators (payment + email) on demand — ephemeral containers
bash dev_and_test/simulations/simctl.sh start --alle    # paypal:8181 stripe:8182 credit_card:8183 mail:8184(+SMTP 2525) — Rev. 39 F-03
bash dev_and_test/simulations/simctl.sh status          # runtime control; stop --alle deletes everything again

# 4b) POS payment simulator container (Rev. 61, profile "sim", Dev/Test only)
(cd dev_and_test/docker_dev && docker compose --profile sim up -d pos-simulator)
#     health http://127.0.0.1:9090/health · API /api/v1/payments/{card/authorize,cash/settle}

# 5) Payment/receipt system settings (web): Administration → System
#    Payment: provider=stripe, mode=simulation · Email: mode=simulation
#    Receipts: check company data

# 6) Generate Rev. 24 simulation records (30 each + fake data snapshot)
set -a; . ./.env; set +a
php app/cli/seed_sim_test_data.php        # writes snapshot to test_credentials.md

# 7) Verification
bash dev_and_test/tests/smoke.sh http://localhost:8081   # dev_and_test/docker_dev stack base URL (classic LAMP: your webroot URL)
bash dev_and_test/tests/e2e_rev16.sh && bash dev_and_test/tests/e2e_rev23.sh
curl -s http://localhost:8182/api/health   # simulator health checks (:8181/:8183/:8184 analog)
```

Fictional test accounts/test cards/simulator credentials: **`test_credentials.md`**
(committed). Real local passwords: only `.env`.

## 1. Prerequisites

```bash
php -v                            # ≥ 8.5 (images: php:8.5-apache)
php -m | grep -i mysqli           # mandatory! (pdo_mysql + mysqli)
mariadb --version                 # MariaDB 11 (prod image mariadb:11, dev 11.4)
apache2ctl -v
```

If something is missing: `sudo apt install -y apache2 mariadb-server libapache2-mod-php8.5 php8.5-mysql`

Activate PHP for Apache (otherwise the browser shows source code):
```bash
sudo a2enmod php8.5 && sudo systemctl restart apache2
curl -sI http://localhost/RecodeKI_WebsieteKino/app/index.php | grep -i x-powered-by
```

## 1b. Secrets via `.env` (Rev. 19 — mandatory for local operation)

```bash
cp .env.example .env      # .env is in .gitignore — is NEVER committed
nano .env                 # fill in values (fictional test accounts: test_credentials.md)
```

> **Every dev/test system — TWO valid ways (client order Rev. 30.1, documented):**
> **Way 1 (.env, recommended):** maintain the credentials in `.env` (as above),
> then align the MariaDB user ONCE with the one-block fix in section **7a**.
> **Way 2 (classic login, without `.env`):** maintain the values directly in
> `app/config.php` or pass them per run as env variables (section **7b**).
> Both ways work for web AND CLI (the seeds load the same `db.php`/`config.php`
> chain); real environment variables always take precedence.
> **Error 1045 ("Access denied for user 'cinehaus_app'")** means exactly one of
> these sources is missing/wrong → run the section 7a block. Since Rev. 30.1
> `php app/cli/seed_all.php` checks the connection FIRST and prints this fix
> hint automatically (instead of letting every seeder fail silently).

Most important line: `KINO_DB_PASS=…` (the locally chosen DB password; identical
to the user-creation section below). `app/config.php` loads the `.env` automatically
(simple loader, no library); real environment variables (e.g.
Docker Compose) take precedence.
**Rev. 19:** `config.php` contains no password anymore (no fallback) — without
`.env` the app does not connect (deliberate).
**Rev. 24:** the earlier plaintext logins (admin/owner/legacy project) were also
pulled as a `CINEHAUS_*` comment block into the local `.env` — the committed
`test_credentials.md` contains only FICTIONAL test data.

For CLI tests take over the `.env` into the shell:
```bash
set -a; . ./.env; set +a    # then: php app/cli/…, bash dev_and_test/tests/smoke.sh, python3 dev_and_test/tests/…
```
(`dev_and_test/tests/smoke.sh` loads the `.env` automatically too for its DB checks.)

> **Operation without `.env`?** Explicitly possible: maintain credentials directly in
> `app/config.php` or pass them per run as env variables — complete
> guide (incl. seed order, verification and 1045 troubleshooting):
> **sections 7a/7b** of this doc.

## 2. Set up database

```bash
sudo mariadb
```
```sql
CREATE DATABASE IF NOT EXISTS cinodamenDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'cinehaus_app'@'localhost' IDENTIFIED BY '<DB password – identical to KINO_DB_PASS in .env>';
GRANT SELECT, INSERT, UPDATE, DELETE ON cinodamenDB.* TO 'cinehaus_app'@'localhost';
FLUSH PRIVILEGES;
```
(Rev. 19: the password comes from the `.env` (`KINO_DB_PASS`) or env variables —
`config.php` loads the `.env` automatically and contains no password anymore.)

## 2b. Complete Setup ONLY via SQL (without PHP-CLI) — Rev. 31

No PHP-CLI available on the machine (or want to set up everything using a single
tool)? Then there is the **pure SQL path** — all files live in `app/sql/` and are
idempotent (each can be executed multiple times; every script ends with a
verification `... OK`).

**Run from the REPO ROOT** — every path below is relative to it (a shell in `~`
cannot find `.env` or `app/sql/`):

```bash
# 0) Repo root + required root .env (KINO_DB_PASS). NOT dev_and_test/docker_dev/.env!
cd /path/to/FULL_CINEMA_MANANAGTSYSTEM
test -f .env || cp .env.example .env
grep -q '^KINO_DB_PASS=' .env || echo 'MISSING: set KINO_DB_PASS in .env first!'
mariadb --version                     # MariaDB server installed (section 1)?

# 1) Database + user cinehaus_app@localhost AND @127.0.0.1 with FULL privileges
#    on cinodamenDB (local convenience). The password is taken from the root
#    .env via sed – never run this without KINO_DB_PASS (empty password!).
#    Production keeps the DML-only grant from section 2 / grants_cinehaus_app.sql.
sed "s/BITTE_AENDERN/$(grep '^KINO_DB_PASS=' .env | cut -d= -f2-)/" \
    app/sql/00_setup_db_and_users.sql | sudo mariadb -u root
#    expected: "00_setup OK – Benutzer cinehaus_app hat volle Rechte auf cinodamenDB"
#    Password contains "/" or "&"? Use another sed delimiter or set it in the
#    file directly (sed replacement rules apply).

# 2) Schema + all static data (idempotent – identical to section 3):
sudo mariadb -u root < app/sql/cinehausdb.sql
#    expected: "cinehausdb.sql OK (Rev. 31)"

# 3) ALL accounts with fixed argon2id hashes (test customers 110–117, staff
#    120–123, admin demo admin@cinehaus.local -> documented password
#    Admin#2026!, main admin 160, 6 named employees 170–175,
#    20 members 180–199 valid from next Monday until 2050-12-31):
sudo mariadb -u root < app/sql/01_seed_accounts.sql
#    expected: "01_seed_accounts OK"

# 4) Bulk test data (~440 records: 300 reservations incl. seat assignments
#    + snacks, 50 vouchers, 20 payments + invoices, 50 guestbook entries):
sudo mariadb -u root < app/sql/02_seed_bulk.sql
#    expected: "02_seed_bulk OK"
```

If step 2 already ran via section 3, it can be skipped here (idempotent anyway).
**Docker dev stack instead of a local MariaDB?** Import inside the `db` container
(`docker compose exec -T db mariadb -uroot -p"$MARIADB_ROOT_PASS" < …`,
`MARIADB_ROOT_PASS` from `dev_and_test/docker_dev/.env`) — see
[INSTALLATION_DOCKER_DEV.md](../flach/INSTALLATION_DOCKER_DEV.md).

The hashes in `01_seed_accounts.sql` are generated by
`app/tools/generate_sql_seeds.py` (`argon2-cffi`; parameters `m=65536/t=4/p=1`
identical to the PHP defaults) and are fully compatible with `password_verify()`.
The PHP seeders (`seed_all.php`, etc.) remain as an alternative — both paths
generate the exact same accounts and ID ranges.

## 3. Import schema + seed data

Since Rev. 30 there is **only one** SQL file — idempotent, also runnable multiple times on
existing databases (root required, because of DDL); it contains the schema AND all
static test data (former migrations news_tabelle/rev24–rev29/ki_aktivieren merged):

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql
```

Expected check output at the end: `cinehausdb.sql OK (Rev. 31)` plus hall capacities.
**Rev. 11.1/A3 (Frankfurt new-build):** 9 halls — Rot/Blau/Violett(IMAX) each **80**
seats (each 4 couple-seat groups: 2× Loge + 2× Komfort), Grün/Gelb/Orange/Türkis
each **30** (each **1** couple seat: last row center), Gold/Platin (lounge) each
**25** (seat class "Lounge", without pairs).

## 4. Apply test data (phase 6)

> **Without `.env`?** The seeds work identically via `app/config.php` or
> env variables — full order + check steps: **sections 7b.1–7b.4**.

```bash
# Official management account (main admin account per test_credentials.md):
php app/cli/seed_mgmt.php admin@cinehaus.local '<PW from test_credentials.md>'
# ATTENTION: If the email already exists, seed_mgmt.php does NOT reset the
# password – it only sets role='mgmt' and Aktiv=1. For a new
# password either change the email in the DB or delete the account beforehand.

# Optional legacy entry (earlier test inventory weise@kino.de, not official):
# php app/cli/seed_mgmt.php <email> <password - see test_credentials.md>

# 5 test users + simulated bookings/vouchers/logs (idempotent):
php app/cli/seed_test_data.php
```

Optional asset generators (all idempotent):
```bash
php app/tools/icon_generator.php      # icon sprite
php app/tools/generate_halls.php      # 9 hall plan SVGs (color names, Rev. 11.1/A3)
php app/tools/generate_poster.php     # poster SVGs (already in the repo)
```

### 4a2. Operational CLIs & hardening (Rev. 11.x)

```bash
php app/cli/config_check.php          # config/env/hall check (exit code 0 = ok)
php app/cli/backup.php --behalten=14  # SQL dump to app/backups/ + rotation
php app/cli/knowledge_pages_sync.php    # legal pages (101–104) into knowledge base
php app/cli/gdpr_delete.php <email> [--anonymisiert]   # GDPR deletion

# Real posters/trailers (optional, env required):
export TMDB_API_KEY='<tmdb-key>'
php app/tools/fetch_posters.php          # films without PosterUrl
php app/tools/fetch_posters.php --alle   # reconcile all active films
```

### 4b. Get AI ready locally (optional – Rev. 9, phases P9/P10)

Prerequisite is an **OpenAI-compatible runtime** with a model, e.g. Ollama:

```bash
ollama serve                      # endpoint afterwards: http://localhost:11434/v1
ollama pull qwen4-35b-a2b         # load model (adjust name to your runtime if needed)
```

Then in the website: **management login → Administration → AI**:
1. **Nothing is preset (Rev. 48):** enter endpoint and model yourself. The provider
   preset is an optional helper only (selecting it just *fills* the endpoint field);
   saving is allowed with empty fields since the operator configures everything
   themselves. Optionally adjust temperature/tokens.
2. Leave API key *locally* empty (the field "API key" only accepts the NAME of an env variable
   e.g. `OPENAI_API_KEY` – the value itself belongs in the environment, never in the DB).
3. Set the **"Activate AI"** checkbox and save – **no Apache restart needed**,
   the change takes effect from the next page load.
4. With "Check endpoint now" and the playground the connection can be tested directly
   in the backend; every migration/change lands audited in the `AenderungsLog`,
   every AI call in the `KiLog` (token consumption visible there too).
   **Embedding model (RAG) is only needed for the knowledge base (Rev. 48):** chat
   and the connection test work without it; set e.g. `nomic-embed-text` (Ollama) or
   `text-embedding-nomic-embed-text-v1.5` (LM Studio) and re-index afterwards —
   there is no fallback to the chat model anymore.
5. Once "Activate AI" is set, the floating chat icon appears **bottom right on all pages**
   (Kinobot, phase P12) – with current day program context,
   conversation history per session and rate limit (20 requests/10 min). Deactivating the
   switch hides the widget again immediately.

Apply SQL migration (if not done yet): section 3 (`cinehausdb.sql`, contains
`KiLog`, `WikiArtikel`/`KiChunk`, `ChatNachricht`, `Webhook`/`WebhookLog`, `ApiZugriff` + all
AI/API defaults). Maintain & index knowledge base: **Administration → Knowledge** or
`php app/cli/seed_knowledge.php` (requires reachable AI runtime). REST API + webhooks:
**Administration → API & Sync** (env `KINO_API_TOKEN`, optional `KINO_WEBHOOK_SECRET`;
cron: `php app/cli/webhook_cron.php`). Overview: `README.md` ("Current state").

### 4c. Test AI icon (Kinobot), knowledge base & REST API locally

- **Switch icon on immediately (without browser detour):** since **Rev. 11.1
  `ki_aktiv` is ON by default** (default in `cinehausdb.sql` + code). For
  legacy DBs that still have `ki_aktiv=0`: re-import `cinehausdb.sql`
  (Rev. 30: `ki_aktivieren.sql` was merged into it) or flip the switch in
  Administration → AI.
  Check in browser: `index.php?seite=chat_status` must deliver `"aktiv":true`.
  If it delivers `false`, the icon deliberately does not appear (emergency off: Administration → AI).
- **Chat icon:** once "Activate AI" (4b) is set **and saved**,
  the floating AI icon appears **bottom right on all pages**
  (💬 with "KI" badge; hard-reload the browser so `chat.js` reloads). Click
  opens the slide-over panel with quick question chips, working status,
  stop/regenerate and source chips; questions automatically use the
  day program + knowledge base (RAG). The backend playground ("Administration →
  AI") works even **without** the activated switch – test an
  answer there first, then "Activate AI".
- **Knowledge base:** maintain articles under **Administration → Knowledge** and
  "Index now" (or `php app/cli/seed_knowledge.php`); seed articles
  (opening hours, tickets, house rules, snacks) are already in `cinehausdb.sql`.
  Test question in chat: "When is CINEHAUS open?"
- **REST API locally:** set env variable and test with token:
  ```bash
  export KINO_API_TOKEN='lokaler-test-token'
  curl -H "X-API-Token: $KINO_API_TOKEN" \
    "http://localhost/RecodeKI_WebsieteKino/app/api/index.php?endpunkt=filme"
  ```
  Without token: 401; without env variable: 503. Accesses appear under
  **Administration → API & Sync**. Create webhook targets there + "Send test payload".

### 4d. Rev. 24 — test payment system, email/PDF simulations & receipts

Prerequisite: migration applied (section 0, step 2). Sequence for a
complete test run:

```bash
# Start simulators (builds the images once; containers are ephemeral):
bash dev_and_test/simulations/simctl.sh start stripe     # or --alle / individually paypal|credit_card|mail

# Maintain web settings (as mgmt): Administration → System
#   "Payment":     provider e.g. stripe, operating mode simulation
#   "Email":       mode simulation (mailbox web view http://localhost:8184/)
#   "Receipts":    check company data/prefixes/VAT rate
#   "Simulations": read-only container status page (admin_containers, Rev. 41);
#                  start/stop only via CLI (simctl.sh) or the Control Center

# Make a booking on the web (select seats or reserve ticket) → expected:
#   * payment is created and confirmed via the simulator (table Zahlung)
#   * invoice + booking confirmation as PDF under app/receipts/ (gitignored)
#   * confirmation mail with PDF attachments visible in the mail simulator mailbox

# Alternative/load test: generate 30+30 records per CLI
set -a; . ./.env; set +a
php app/cli/seed_sim_test_data.php
```

Test cards for the credit card simulator (fictional, Luhn-valid): `4242 4242
4242 4242` = success; ending in `0002` = rejection scenario. Further fresh
snapshots are written by the seeder to `test_credentials.md` (section
"Generated simulator snapshots"). API check of the transactions:
`curl -s -H "X-API-Token: $KINO_API_TOKEN" 'http://localhost/.../api/index.php?endpunkt=zahlungen'`
(analog `rechnungen`). Clean up: `bash dev_and_test/simulations/simctl.sh stop --alle`.

## 5. Start website & click-test

1. Open `http://localhost/RecodeKI_WebsieteKino/app/index.php`
   (`RecodeKI_WebsieteKino` = name of your Apache webroot — adjust it if your
   folder differs). Not via `file://` — then the browser shows source code.
2. Public: home (hero, "Now in cinema", specials, premieres, teaser) →
   program → film details (trailers!) → specials/deals → snacks & drinks.
3. Log in as customer (test accounts, see file end) →
   **combo builder**: screening → seats → snacks → voucher
   `CH-TEST03-OFFEN` → book (check sum breakdown).
4. Log in as management → administration (films, cinema program, reservations,
   snacks, specials & deals, vouchers, users, guest book).

## 6. Smoke tests (phase 8)

```bash
bash dev_and_test/tests/smoke.sh          # routes (HTTP status + markers) + SVG hall plans
bash dev_and_test/tests/smoke.sh http://localhost/RecodeKI_WebsieteKino/kino   # alternative base URL
```
The script additionally checks (if `mariadb` client is available) seed verification
and hall capacity/couple seats via SQL. Record results in `Test_Analyse.md`.

## 7. Troubleshooting (summary)

See [GUIDE.md](GUIDE.md) section 7 (symptom-cause table),
in particular: PHP source code instead of page → `a2enmod`; 500 → `config.php`/MariaDB;
`mysqli_report()` undefined → `php8.5-mysql` missing; login locked →
`DELETE FROM LoginVersuch WHERE Email='…';`.

### 7a. "SQLSTATE[HY000] [1045] Access denied for user 'cinehaus_app'@'localhost' (using password: YES)"

**Meaning:** the password set in the `.env` (`KINO_DB_PASS`) is passed to MariaDB
but does **not** match the user password there (the user
may not exist or was newly created/reset — e.g. after a DB reset).
**Important:** `sudo php …` NEVER helps — the app always authenticates as
the DB user from the `.env`, never as system root. Also `php app/cli/seed_mgmt.php
admin@cinehaus.local` without a second argument only shows the usage (password mandatory parameter).

**Solution (one block; the password is taken over automatically from the `.env`):**
```bash
cd /path/to/AI_CINEHAUS_Cinemasystem
PW=$(grep '^KINO_DB_PASS=' .env | cut -d= -f2-)
sudo mariadb <<SQL
CREATE USER IF NOT EXISTS 'cinehaus_app'@'localhost'  IDENTIFIED BY '$PW';
CREATE USER IF NOT EXISTS 'cinehaus_app'@'127.0.0.1'  IDENTIFIED BY '$PW';
ALTER USER 'cinehaus_app'@'localhost' IDENTIFIED BY '$PW';
ALTER USER 'cinehaus_app'@'127.0.0.1' IDENTIFIED BY '$PW';
GRANT SELECT, INSERT, UPDATE, DELETE ON cinodamenDB.* TO 'cinehaus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON cinodamenDB.* TO 'cinehaus_app'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
# Verification (must deliver "1"):
set -a; . ./.env; set +a
mariadb -u "$KINO_DB_USER" -p"$KINO_DB_PASS" -h 127.0.0.1 "$KINO_DB_NAME" -e 'SELECT 1;'
# Then run the seeds again:
php app/cli/seed_test_data.php
```

Create both host variants (`localhost` AND `127.0.0.1`), because `.env` uses
`KINO_DB_HOST=127.0.0.1` (TCP) by default, but MariaDB then reports the connection as
`@localhost` depending on resolution. If the password in the `.env` itself does not fit:
correct the `.env` instead OR replace the block above with the desired password.

### 7b. Operation WITHOUT `.env` — apply test data (direct `config.php` or single env variables)

The app obtains the DB credentials in this **priority order**:

1. real environment variables (started per shell/server),
2. `.env` (loaded automatically by `app/config.php`),
3. otherwise the values directly from `app/config.php`.

Whoever deliberately operates their local system **without `.env`** ("other method") has two
clean ways — both work for web AND CLI (the seed scripts load the same
`db.php`/`config.php` chain):

**Method A — maintain `app/config.php`** (the file is protected by `.gitignore`):
complete the returned array with matching values:
```php
return [
    'db' => [
        'host' => '127.0.0.1',
        'user' => 'cinehaus_app',
        'pass' => '<PASSWORD that is really set in MariaDB>',
        'name' => 'cinodamenDB',
    ],
    'debug' => false,
];
```
Then run the seeds completely normally:
```bash
php app/cli/seed_test_data.php      # user "Test"/Kunde#2026x + bookings/vouchers
php app/cli/seed_demo_data.php      # dashboard records
php app/cli/seed_sim_test_data.php --benutzer=45   # Rev. 24/27 simulation data
```
ATTENTION: If a `.env` WITH `KINO_DB_*` values exists nonetheless, these win over the
config.php values → for pure config.php operation either remove the `.env`
or comment out the lines (# in front).

**Method B — single env variables only for the seed run** (without any permanent configuration):
```bash
KINO_DB_HOST=127.0.0.1 KINO_DB_USER=cinehaus_app \
KINO_DB_PASS='<YourDBPassword>' KINO_DB_NAME=cinodamenDB \
  php app/cli/seed_test_data.php
```
Real env variables always override `.env` and `config.php` — ideal for
occasional runs on foreign systems.

**What remains important:** regardless of the storage location, the password must FIRST fit in MariaDB —
otherwise it stays at error 1045 (use the solution block from section 7a and replace
`$PW` there with the value of your choice).

#### 7b.1 Quick check before the seed (30 seconds)

```bash
cd /path/to/AI_CINEHAUS_Cinemasystem

# 1) Which configuration sources are active at all?
grep '^KINO_DB' .env 2>/dev/null || echo 'no .env with KINO_DB_* values (or file missing)'
grep -n "'pass'" app/config.php | head -2    # possibly hardcoded value in config.php

# 2) Does the password fit in MariaDB? (Replace <PW> with your value)
mariadb -u cinehaus_app -p'<PW>' -h 127.0.0.1 cinodamenDB -e 'SELECT 1;'   # must deliver 1
```

**Note:** there should be **exactly one** source with `KINO_DB_*` or `'pass'` values that
all contain the same credentials — stubborn mixtures (e.g. old `.env` + new
config.php value) produce exactly error 1045.

#### 7b.2 Complete seed order (fresh test environment)

```bash
# A) Schema + ALL static test data (root; idempotent; Rev. 30: ONE file):
sudo mariadb -u root < app/sql/cinehausdb.sql

# B) Account-based test data (app user suffices — no DDL needed):
php app/cli/seed_all.php          # Rev. 30: ONE command – runs test users
                                    # (IDs 100–105), dashboard records, demo
                                    # news, catalog extension, knowledge base
                                    # import (all idempotent, in order)
php app/cli/seed_sim_test_data.php --benutzer=45   # optional: payment/receipt simulation (Rev. 24/27)
```

#### 7b.3 Method B comfortable: one export block per shell session

Instead of long one-liners the shell can also be "switched on" like this:

```bash
export KINO_DB_HOST=127.0.0.1
export KINO_DB_USER=cinehaus_app
export KINO_DB_PASS='<YourDBPassword>'
export KINO_DB_NAME=cinodamenDB
php app/cli/seed_test_data.php        # now automatically uses these values
```
Applies only to this shell session (disappears on closing) — deliberate, since passwords
then land nowhere on the disk.

#### 7b.4 Verify after the seed

```bash
# Login in browser: http://localhost/RecodeKI_WebsieteKino/app/index.php?seite=login
#   Account: username "Test" OR test@example.org · password: Kunde#2026x
php app/cli/seed_test_data.php | tail -3        # script end must report "… OK"
mariadb -u cinehaus_app -p'<PW>' -h 127.0.0.1 cinodamenDB \
  -e "SELECT COUNT(*) AS benutzer FROM Benutzer; SELECT COUNT(*) AS buchungen FROM Reservierung;"
```
Expectation after both seeds: clearly > 0 rows in both tables.

#### 7b.5 FAQ (frequent questions on this topic)

- **Why does `sudo php …` not help?** System root and DB user are separate worlds;
  the script always logs in with the config values (`using password: YES` = a
  password was transmitted, it just did not fit).
- **Why both hosts (`localhost`+`127.0.0.1`)?** `.env`/configuration uses TCP
  (`127.0.0.1`), MariaDB may report the connection as `@localhost` depending on
  name resolution — without both entries it gets stuck depending on configuration.
- **Web AND CLI behave differently?** Then they run in **different
  directories**: webroot copy (`/var/www/html/...`) and project folder each need
  their own `config.php`/`.env` (both gitignored). Don't forget to sync changes in the
  project folder: `cp -a app/. /var/www/html/RecodeKI_WebsieteKino/app/`
  (webroot name as deployed — adjust it if your folder differs).
- **`seed_mgmt.php admin@cinehaus.local` only showed the usage?** It needs TWO
  arguments (`<email> <password>`); with an already existing email it only changes
  role/active, NOT the password (see login section below).

**Login not possible ("Login failed")** → check whether the account
exists in the DB at all:
```sql
SELECT ID_Benutzer, Email, Name, Rolle, Aktiv FROM Benutzer WHERE Email = '…';
```
Empty result? Then the seed was never (successfully) run on **this** database
→ run section 4 again (`seed_test_data.php` creates IDs
101–105; `seed_mgmt.php <email> <password>` for mgmt accounts). With an already
existing email `seed_mgmt.php` does NOT change the password (only role/active) –
then create a new account with a different email or update `PassHash` manually via
PHP: `php -r "echo password_hash('<PW>', PASSWORD_ARGON2ID);"`

---

## Test users & credentials (end of guide, phase 6)

**DB (local):** database `cinodamenDB` · app user `cinehaus_app` (DML only) · root via `sudo mariadb` (unix_socket).

> **Client order Rev. 18 / Rev. 24 / Rev. 45:** all credentials, usernames and
> passwords are located **exclusively in `test_credentials.md`** — gitignored
> since Rev. 45 (contains generated credentials from `nc-provision.sh`; real
> secrets: `.env` only).

**Web accounts (test environment only! – created via `php app/cli/seed_test_data.php`
and `php app/cli/seed_demo_data.php`):**

> **Client order Rev. 18 / Rev. 24 / Rev. 45:** all accounts, usernames and passwords
> are located **exclusively in `test_credentials.md`** (single source of truth for
> credentials; gitignored since Rev. 45 — real secrets stay in `.env`). There
> are documented among others: the main test account (login since Rev. 16 also via
> **username**), the mgmt test account for administration as well as the
> demo sets (seed ranges). This doc deliberately lists NO credentials.

**Demo data for the statistics dashboard (Rev. 16):**
`php app/cli/seed_demo_data.php` creates 150 records (20 users,
80 reservations 9100–9179 with status mix over 30 days, snack positions,
15 vouchers 8100–8114, 15 guest book entries 7100–7114). View:
Administration → **Statistics** (`admin_statistiken`).

**Test vouchers:** `CH-TEST01-BETRAG` (€10, redeemed in #9004) ·
`CH-TEST02-PROZENT` (15 %, redeemed in #9005) ·
`CH-TEST03-OFFEN` (€5, **open** – for live tests in the combo builder).

**Simulated data:** reservations #9001–#9008 (single, couple, combo,
voucher bookings, cancellation), guest book #7001–#7003, LoginVersuch/
AenderungsLog demo entries.

**E2E test (Rev. 16):** `bash dev_and_test/tests/e2e_rev16.sh` checks login (test customer +
mgmt account per `test_credentials.md`), dashboard content and the separate
admin/customer list in `admin_benutzer`.

**News + language switch (Rev. 17):**

1. **Schema** (table `News`): part of `sql/cinehausdb.sql` since Rev. 30 —
   ```bash
   sudo mariadb -u root < app/sql/cinehausdb.sql
   ```
2. **Apply demo news** (6 test news + 1 expired demo):
   ```bash
   php app/cli/seed_news.php
   ```
3. **Check:** public `index.php?seite=news` (list + detail
   `?news=<ID>`), administration → house → **News** (`admin_news`: active toggle,
   expiry date, status). Language switch **DE·EN** far right in the
   main navigation (German = default; cookie-based, 180 days).

Details + research: `docs/01_project_requirements/requirement_i18n_news.md`.
