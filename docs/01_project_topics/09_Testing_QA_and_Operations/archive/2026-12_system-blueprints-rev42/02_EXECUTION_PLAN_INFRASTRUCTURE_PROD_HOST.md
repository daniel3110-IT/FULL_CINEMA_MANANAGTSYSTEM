# 02_EXECUTION_PLAN_INFRASTRUCTURE_PROD_HOST.md — Prod infrastructure fixes (Rev. 42)

> **Status:** execution plan · **Priority: P0** (prod DB broken — F-INF-01) · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus
> **Finding:** F-INF-01

## 1. F-INF-01: Add DB identity to prod compose

**Target:** root `docker-compose.yml` (lines 60–92, db service)

**Current:**
```yaml
db:
  image: mariadb:11
  environment:
    MARIADB_ROOT_PASSWORD: ${KINO_DB_ROOT_PASS:?bitte KINO_DB_ROOT_PASS setzen}
    MARIADB_DATABASE: cinodamenDB
```

**Add two lines under `MARIADB_DATABASE`:**
```yaml
    MARIADB_USER: cinehaus_app
    MARIADB_PASSWORD: ${KINO_DB_PASS:?bitte KINO_DB_PASS setzen}
```

**Why:** The MariaDB official image creates the user and grants ALL on the specified database on first boot when `MARIADB_USER` + `MARIADB_PASSWORD` are set. This is the standard mechanism; `kino/sql/cinehausdb.sql` does NOT contain CREATE USER/GRANT (grep verified), and `grants_cinehaus_app.sql` is never mounted.

**Existing volume handling:** If the volume already exists and the user was never created, run:
```bash
docker exec cinehaus-db mariadb -u root -p<ROOT_PASS> -e "CREATE USER IF NOT EXISTS 'cinehaus_app'@'%' IDENTIFIED BY '<PASS>'; GRANT ALL ON cinodamenDB.* TO 'cinehaus_app'@'%'; FLUSH PRIVILEGES;"
```
Or use the `db-sync-credentials.sh` script from file 01.

**Verification:**
```bash
docker compose up -d --build
docker exec cinehaus-web php cli/config_check.php  # should show 0 errors
curl -s http://localhost:8090/?seite=home | grep -o 'CINEHAUS'
```

## 2. Create root `.dockerignore`

**Target:** `/.dockerignore` (NEW FILE)

```
.git/
docs/
logs/
kino/backups/
*.log
*.sql.bak
__pycache__/
*.pyc
.env
node_modules/
```

**Why:** Prod Docker build context transfers `.git`, docs, backups, logs — bloating build and potentially exposing secrets in layers.

## 3. NFS/uid-33 write path remediation (F-INF-05)

**Problem:** Repo is on NFS mount; `logs/` owned by `nfsnobody`; bind-mounted write paths can fail for uid 33.

**Fix in `Dockerfile`** (after COPY kino):
```dockerfile
RUN mkdir -p /var/www/html/kino/receipts /var/www/html/kino/backups \
    /var/www/html/kino/assets/img/poster/archiveposter \
    && chown -R www-data:www-data /var/www/html/kino
```

**Verification:** `docker exec cinehaus-web touch /var/www/html/kino/receipts/test && docker exec cinehaus-web rm /var/www/html/kino/receipts/test`

## 4. Backup automation for cinehaus-db volume

**Target:** New cron job or systemd timer on the host:
```bash
docker exec cinehaus-db mariadb-dump -u root -p<ROOT_PASS> cinodamenDB | gzip > /backup/cinehaus_$(date +%Y%m%d_%H%M%S).sql.gz
```

Keep last 7 daily backups + 4 weekly. Rotation via `find /backup -mtime +30 -delete`.

## 5. F-INF-06: Fix .env comments + generate KINO_SECRET_KEY

**File:** `docker/dev/.env`
- Update comment block at lines 8–11: remove "must stay changeme-nextcloud" claim
- Generate key: `openssl rand -hex 32` → paste as `KINO_SECRET_KEY=<value>`

## 6. Verification checklist

- [ ] Prod compose: `docker compose up -d --build` succeeds
- [ ] `docker exec cinehaus-web php cli/seed_all.php` completes without SQL errors
- [ ] `curl -s http://localhost:8090/?seite=home` → CINEHAUS, 200
- [ ] `.dockerignore` present at repo root
- [ ] Write paths accessible inside container
- [ ] KINO_SECRET_KEY non-empty

## 7. Rollback

- `git checkout -- docker-compose.yml Dockerfile`
- Remove `.dockerignore` if it causes issues (unlikely)
- If prod user creation breaks: `docker exec cinehaus-db mariadb -u root -p<ROOT_PASS> -e "DROP USER 'cinehaus_app'@'%';"` then re-create
