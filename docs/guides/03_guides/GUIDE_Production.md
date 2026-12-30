# GUIDE — Production operation

> Rev. 8 · December 2026 (drift-fixed 16.12.2026, Rev. 45 basis). Two variants:
> **A) classic server** (Apache + PHP + MariaDB) and **B) Docker** (Compose with web + DB).
> Secrets: real secrets live only in `.env` / environment variables (gitignored).
> `test_credentials.md` is gitignored since Rev. 45 (it receives real generated
> credentials from `nc-provision.sh`; earlier revisions committed a fictional-only
> version). Before production rotate ALL passwords.
> Full PROD/DEV dependency matrix: [`SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`](SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md).
> **Rev. 60C:** never ship `dev_and_test/` to production — it holds fictional test
> credentials (`dev_and_test/credentials/`), simulators and the POS simulator state
> file (`dev_and_test/simulations/pos_terminal_state.json`). Production deploys only
> `app/` + the root compose/Dockerfile; `dev_and_test/` is excluded from handover packages.

## 0. Universal checklist (both variants)

- [ ] Set secrets via `.env` (Rev. 19): copy `.env.example` → `.env`,
      fill in values (`KINO_DB_HOST`, `KINO_DB_USER`, `KINO_DB_PASS`,
      `KINO_DB_NAME`, `KINO_DEBUG=0`, `KINO_API_TOKEN`, …). `.env` and
      `app/config.php` are in `.gitignore` (since Rev. 45 `test_credentials.md`
      is gitignored too — it holds generated credentials);
      `config.php` contains **no** password fallback anymore — when in doubt
      use also/only real environment variables (e.g. Docker Compose).
- [ ] DB user has **no** global rights, only `cinemagsys.*` and only DML:
      `GRANT SELECT, INSERT, UPDATE, DELETE ON cinemagsys.* TO …`
- [ ] `sudo mariadb -u root < app/sql/cinehausdb.sql` (schema + seed data).
- [ ] **No** test data on production: run `cli/seed_test_data.php` and
      `cli/seed_mgmt.php` locally only; create the mgmt account directly.
- [ ] Enforce HTTPS (session `cookie_secure` follows automatically from
      `$_SERVER['HTTPS']`) **and security headers active** (Rev. 11.3/C2:
      `docker/apache-vhost.conf` or analogous vhost configuration — CSP,
      nosniff, X-Frame-Options; comment in HSTS once HTTPS runs).
- [ ] Rotate passwords (DB + all web accounts); reset `.env`/env values
      (Rev. 19/C1: `config.php` has no fallback anymore — source is only
      `.env` or the environment).
- [ ] `php -l` across all files (syntax gate), `bash dev_and_test/tests/smoke.sh`
      against the production URL and `php dev_and_test/tes_seed/config_check.php`.
- [ ] AI/sync secrets set as env (see section D): AI key env,
      `KINO_API_TOKEN`, `KINO_WEBHOOK_SECRET` — values never in DB/repo.
      Optional `TMDB_API_KEY` for real posters (Rev. 11.2/A4).
- [ ] **Attention Rev. 11.1:** `ki_aktiv` is **on** by default — before
      production check whether the AI runtime is reachable, else emergency off
      in "Administration → AI"; set embedding model + index knowledge articles
      (else error bubbles in the bot, see `current_state.md` chapter 2).
- [ ] **Session-Cookie Secure** (Rev. 46/K-1): `.env` set
      `KINO_SECURE_COOKIES=1` behind a TLS terminator/reverse proxy (unset =
      auto-detect via `HTTPS` or `X-Forwarded-Proto: https`).
- [ ] Backup via cron: `php dev_and_test/tes_seed/backup.php --behalten=14` (Rev. 11.3/N1;
      cron example + restore-test: section C, Rev. 46/K-4)
      + hypervisor/volume snapshots; GDPR tool known:
      `php dev_and_test/tes_seed/gdpr_delete.php <email>` (Rev. 11.3/C7).
- [ ] Consent banner checked (first-visit banner, `consent.js`/`consent.css`
      delivered — Rev. 11.1/chapter 8).

## A) Classic server (Ubuntu/Debian)

```bash
# 1) Packages
sudo apt update
sudo apt install -y apache2 libapache2-mod-php8.5 php8.5-mysql mariadb-server

# 2) Code deploy (e.g. /var/www/cinehaus) — repo/backup here
sudo chown -R www-data:www-data /var/www/cinehaus

# 3) VirtualHost (/apache2 sites-available/cinehaus.conf)
#    DocumentRoot /var/www/cinehaus/kino
#    <Directory …> Require all granted; AllowOverride None
#    then: sudo a2ensite cinehaus && sudo a2enmod php8.5 headers rewrite
#    and set a header for the HTTPS redirect (e.g. RewriteRule
#    RewriteCond %{HTTPS} off → RewriteRule … [R=301,L])

# 4) Harden MariaDB
sudo mysql_secure_installation
#    User/rights as in the checklist above; import of cinehausdb.sql as root.

# 5) certbot for TLS
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d cinehaus.example.org
```

Cron/hygiene: delete older entries of `AenderungsLog` and `LoginVersuch` regularly
(e.g. monthly `DELETE FROM LoginVersuch WHERE Zeit < NOW() - INTERVAL 30 DAY;`).

## B) Docker (Compose)

Shipped files in the project root (Rev. 39 state):
- `Dockerfile` (php:8.5-apache + mysqli, pdo_mysql, ldap, intl; DocumentRoot → `app/`)
- `docker/apache-vhost.conf` (VirtualHost; `config.php` blocked via `<Files>`;
  **Rev. 11.3/C2:** security headers incl. CSP built in, HSTS prepared;
  **Rev. 28:** mod_deflate + mod_expires asset caching)
- `docker-compose.yml` (`cinehaus-prod`: services `web` + `db`, internal
  `ch_core` network, port `127.0.0.1:8090:80`, volume `cinehaus-db`;
  `cinehausdb.sql` is imported automatically on first DB start.
  **Rev. 11.3/N3:** healthchecks (web+db), `depends_on: service_healthy`,
  limits 512M/1G, log rotation; optional envs incl. `TMDB_API_KEY`)

```bash
# 1) Set env values (or create .env):
#    KINO_DB_HOST=db  KINO_DB_USER=cinehaus_app  KINO_DB_PASS=<strong>  KINO_DB_NAME=cinemagsys
export KINO_DB_PASS='please-replace-with-your-own-strong-password'

# 2) Start up
docker compose up -d --build

# 3) Import schema (once; db container must be ready)
docker compose exec -T db mariadb -uroot -p'<root-pw-from-compose>' \
  < app/sql/cinehausdb.sql

# 4) Create app user in the DB (once)
docker compose exec db mariadb -uroot -p'<root-pw>' -e "
  CREATE USER IF NOT EXISTS 'cinehaus_app'@'%' IDENTIFIED BY '$KINO_DB_PASS';
  GRANT SELECT, INSERT, UPDATE, DELETE ON cinemagsys.* TO 'cinehaus_app'@'%';
  FLUSH PRIVILEGES;"

# 5) Create mgmt account (local/dev only! On production use an own account)
docker compose exec web php cli/seed_mgmt.php admin@example.org '<strong-pw>'
```

Afterwards: `http://localhost:8090` (Compose port mapping since Rev. 39) or a reverse proxy
(Traefik/Nginx) in front for TLS. Never publish the DB port
externally (Compose binds `db` to the internal network only).

## D) AI Kinobot, knowledge base & interfaces (Rev. 9/10)

The floating AI chat (icon bottom right, all pages) and the external
interfaces (REST API, webhooks) are optional building blocks — without setup
they remain harmlessly deactivated (`ki_aktiv=0`, API without env token = 503).

1. **Provide AI runtime** — local (Ollama/LM Studio/llama.cpp/vLLM on the host
   or an external server) or cloud. **Since Rev. 35 there are no AI containers
   in the CINEHAUS stacks**: endpoints are configured at runtime in the admin
   panel (Verwaltung → KI), DB-first with `.env` fallback; host runtimes are
   reachable via `host.docker.internal` (`docs/archive/flach/AI_INTEGRATION_GUIDE.md`).
2. **Administration → AI:** **nothing is preset (Rev. 48)** — enter endpoint and
   model yourself (the provider preset is an optional helper that only fills the
   endpoint field), API key only as env name (`ki_api_key_env`, e.g.
   `OPENAI_API_KEY`), set the "Activate AI" checkbox — no Apache restart needed.
   Connection test + playground directly on the same page.
3. **Knowledge base:** apply `sudo mariadb -u root < app/sql/cinehausdb.sql`
   (seed articles), set a dedicated embedding model under Administration → AI →
   „Embedding-Modell (RAG)“ (Rev. 48: required for RAG only — no fallback to the
   chat model), then check/re-index in "Administration → Knowledge" or
   `php dev_and_test/tes_seed/seed_knowledge.php` (cron not needed, once after maintenance).
4. **REST API:** set env `KINO_API_TOKEN=<strong value>` (Apache: `SetEnv`
   in the vhost; Docker: `environment:` of the web service). Test:
   `curl -H "X-API-Token: $KINO_API_TOKEN" https://HOST/api/index.php?endpunkt=health`.
   Use endpoint `benutzer` (personal data) only with a GDPR legal basis.
5. **Webhooks (ERP/CRM/POS):** create targets in "Administration → API & Sync",
   set env `KINO_WEBHOOK_SECRET` (HMAC signature `X-Cinehaus-Signatur`),
   send test payload and set up cron:
   ```
   */5 * * * * www-data php /path/to/dev_and_test/tes_seed/webhook_cron.php >> /var/log/cinehaus-webhooks.log 2>&1
   ```
6. **Hygiene:** delete older entries of `KiLog`, `WebhookLog` and `ApiZugriff`
   regularly (analogy `LoginVersuch`, see cron/hygiene above).

## C) Backup & update

```bash
# Backup (before every schema update!) — recommended since Rev. 11.3/N1:
php dev_and_test/tes_seed/backup.php --behalten=14          # SQL dump + rotation into app/backups/
# Alternative/raw dump:
sudo mariadb-dump -u root cinemagsys > backup_$(date +%F).sql

# Apply update: code (git pull/rsync) + on schema changes
sudo mariadb -u root < app/sql/cinehausdb.sql     # idempotent
php app/tools/generate_halls.php              # regenerate hall plans (9 halls, Rev. 11.1/A3)
php dev_and_test/tes_seed/config_check.php                  # post-migration checks keys/capacities
sudo systemctl restart apache2                 # or docker compose restart web
```

**Restoration:** `sudo mariadb -u root cinemagsys < backup_….sql`.

### C.1 Scheduled backup (cron) — Rev. 46, K-4

```cron
# Daily 03:00 – SQL dump + rotation (14 files) into app/backups/
0 3 * * * www-data php /var/www/cinehaus/dev_and_test/tes_seed/backup.php --behalten=14 >> /var/log/cinehaus-backup.log 2>&1
# Daily 03:30 – retention prune for logs (KiLog/ApiZugriff/LoginVersuch/ChatNachricht)
30 3 * * * www-data php /var/www/cinehaus/dev_and_test/tes_seed/prune.php >> /var/log/cinehaus-prune.log 2>&1
```

Docker variant: `docker exec cinehaus-web php cli/backup.php --behalten=14`
(run on the host cron). Store a second copy off-host (volume snapshot / remote).

### C.2 Backups are only as good as their restore — prove it

`dev_and_test/tests/restore_test.sh` (Rev. 46, K-4) runs the full round trip on
the dev stack: backup -> fresh temporary database -> import -> table and row
count comparison against the source -> cleanup. Run it before every release:

```bash
bash dev_and_test/tests/restore_test.sh
```

Expected: `RESTORE-TEST GRUEN` (exit 0). Run it on an otherwise idle stack so
the row counts cannot drift while the dump is compared.

### C.3 Monitoring / uptime probe — Rev. 46, H-7

`dev_and_test/tests/health_probe.sh` probes `api/index.php?endpunkt=health`
with the API token and exits non-zero on failure. Wire it into cron/systemd or
an external uptime monitor:

```cron
*/5 * * * * KINO_API_TOKEN=<token> bash /path/to/dev_and_test/tests/health_probe.sh \
    >> /var/log/cinehaus-health.log || logger -t cinehaus-alarm "health probe FAILED"
```

**Alarm thresholds (definition):**

- Probe fails 2 consecutive times (≥ 10 min) → page the operator.
- `ApiZugriff.Erfolg = 0` share > 5 % over 15 minutes → investigate.
- `KiLog.Fehler IS NOT NULL` count > 10 in 15 minutes → check the AI runtime.
- REST lockout entries (`AenderungsLog.Aktion = 'api_lockout'`) → security alert.

## D) Quality gate — Rev. 46, H-4 / G-3

Before every release run the mandatory gate on a host with PHP 8.5:

```bash
bash dev_and_test/tests/quality_gate.sh     # php -l sweep, bash -n, py_compile,
                                            # code_audit.py, PHPStan level 5
```

CI (`.github/workflows/ci.yml`) runs the same gates: Python unit tests, shell
syntax, code audit, and a second job with the PHP 8.5 lint sweep + PHPStan
level 5 (`phpstan.neon`). If the legacy code produces findings on the first
PHPStan run, generate a baseline once (`phpstan analyse --generate-baseline`,
see `phpstan.neon` header) and commit `phpstan-baseline.neon`.