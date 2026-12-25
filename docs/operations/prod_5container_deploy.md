# Production Deployment — 5-container Docker stack (Rev. 83)

> **Audience:** human operator (AI-free execution — `AGENTS.md` §2e).
> **Files:** `docker-compose.prod.apps.yml` · `scripts/prod_5container_preflight.sh`
> **Related:** [`production_runbook.md`](production_runbook.md) · [`backup_recovery.md`](backup_recovery.md) · [`safe_updates.md`](safe_updates.md)
> **Dev/Test:** the same 5-container split exists for development in
> `dev_and_test/docker_containers/docker-compose.apps.yml` — one-command automation:
> `bash dev_and_test/bin/rev83_setup.sh --yes` and `bash dev_and_test/tests/verify_rev83.sh`.

## 1. Prerequisites (one VM)

- Docker Engine ≥ 24 with the **Compose v2** plugin
- 2 vCPU / 4 GB RAM recommended (MariaDB ≈ 1 GB, 5 PHP containers ≈ 2–3 GB)
- Persistent volumes: `cinehaus-db-prod` (MariaDB) + repo-local media/uploads
- Ports 8090–8094 are bound to **127.0.0.1 only** — public access via your reverse proxy (§7)

## 2. Get the files

```bash
# reviewed, checksummed handover package (see blueprints …prod-handover-protocol)
cd /opt/cinehaus && tar -xzf cinehaus-release.tar.gz && cd cinehaus
sha256sum -c checksums.sha256
```

## 3. Create `.env.prod` (secrets — NEVER commit)

```bash
cp .env.example .env.prod
# required keys (preflight checks all of them):
#   KINO_DB_ROOT_PASS=  KINO_DB_PASS=            # generate: openssl rand -hex 24
#   KINO_SECRET_KEY=    KINO_API_TOKEN=          # openssl rand -hex 32 / 24
#   KINO_WEBHOOK_SECRET=(optional)
#   KINO_WEBADMIN_LOGIN=cinewebadmin
#   KINO_WEBADMIN_PASSWORD=                      # >= 10 chars (argon2id on create)
#   CINEHAUS_SERVICE_TOKENS=public:<tok>,admin:<tok>,pos:<tok>,control:<tok>   # each >= 16 chars
#   CINEHAUS_SERVICE_TOKEN_PUBLIC=<tok>  CINEHAUS_SERVICE_TOKEN_ADMIN=<tok>
#   CINEHAUS_SERVICE_TOKEN_POS=<tok>     CINEHAUS_SERVICE_TOKEN_CONTROL=<tok>
chmod 600 .env.prod
```

## 4. Preflight (read-only)

```bash
bash scripts/prod_5container_preflight.sh .env.prod
# expect: -- preflight: FAIL=0 --
```

## 5. Build & start

```bash
docker compose --env-file .env.prod -f docker-compose.prod.apps.yml up -d --build
# first boot: MariaDB imports app/sql/cinehausdb.sql (guarded, idempotent) — takes ~1–3 min
docker compose --env-file .env.prod -f docker-compose.prod.apps.yml ps      # all healthy
```

Then create the Website-Admin account (the ONLY identity for the Website-Admin area) — optional since Rev. 92 (the Website-Admin route group follows RBAC: `mgmt` / mapped permission; `cinewebadmin` is no longer required):

```bash
docker exec -e KINO_WEBADMIN_PASSWORD='<from .env.prod>' cinehaus-admin-suite \
  php cli/ensure_webadmin.php --login=cinewebadmin
```

## 6. First-boot verification (operator checklist)

| Check | Command / URL (loopback) | Expected |
|---|---|---|
| stack healthy | `docker compose … ps` | db + 5 apps healthy |
| public site | `curl -I http://127.0.0.1:8090/?seite=home` | 200 |
| FAQ route | `curl -I http://127.0.0.1:8090/?seite=faq` | 200 |
| admin suite | `curl -I http://127.0.0.1:8091/?seite=login` | 200 |
| POS kiosk | `curl -I http://127.0.0.1:8092/?seite=login` | 200 |
| cinema control | `curl -I http://127.0.0.1:8093/?seite=login` | 200 |
| internal API (token) | `curl -s -H 'X-Service-Token: <public-token>' 'http://127.0.0.1:8094/api/internal.php?pfad=internal/v1/health'` | `{"data":{"status":"ok","db":true…}}` |
| isolation smoke | on 8091 open `?seite=faq` | 404 (public route not served by admin container) |
| kiosk lockdown | login on 8092 → open `?seite=admin_panel` | 403/404 |
| website admin | login as `super_admin` (LDAP) on 8091 → `?seite=admin_panel` | 200 |
| LDAP staff without permission | login as `emp001` on 8091 → `?seite=admin_panel` | 403 |

## 7. Reverse proxy (TLS) — operator-managed

```nginx
server {
  listen 443 ssl; server_name kino.example.org;
  # ssl_certificate … (your cert store)
  location /       { proxy_pass http://127.0.0.1:8090; proxy_set_header Host $host; }
}
server {
  listen 443 ssl; server_name kino.example.org:8443;      # or a separate host
  location /       { proxy_pass http://127.0.0.1:8091; proxy_set_header Host $host; }   # admin
}
# POS terminals reach 8092 in their LAN segment; cinema-control 8093 is ops-only.
```

Set `KINO_SECURE_COOKIES=1` behind TLS (cookie `Secure` flag).

## 8. Transitional note (until S16 lockdown)

The UI containers currently keep `ch_core` + `KINO_DB_*` (documented deviation —
write paths still use local SQL). After the write-gateway wave: remove `ch_core`
from the four UI services, remove `KINO_DB_*` from `.env.prod`, set
`CINEHAUS_DATA_MODE=service` per container — then only `core-api` holds DB access.

## 9. Backups (nightly, human-run cron)

```cron
15 3 * * * cd /opt/cinehaus/cinehaus && docker exec cinehaus-db mariadb-dump -u root -p"$KINO_DB_ROOT_PASS" --all-databases > /var/backups/cinehaus/db_$(date +%F).sql && sha256sum /var/backups/cinehaus/db_$(date +%F).sql >> /var/backups/cinehaus/SHA256SUMS
```
Full open-format procedure + restore drill: [`backup_recovery.md`](backup_recovery.md).

## 10. Upgrades & rollback

```bash
# upgrade (human, after checksum verification of the new package)
docker compose --env-file .env.prod -f docker-compose.prod.apps.yml up -d --build
docker exec cinehaus-db mariadb -u root -p"$KINO_DB_ROOT_PASS" < app/sql/cinehausdb.sql   # guarded migrations
# rollback: previous package directory + `up -d --build`; DB restore from the nightly dump
```

## 11. Security checklist

- [ ] `chmod 600 .env.prod`; secrets only there
- [ ] `KINO_SECURE_COOKIES=1` behind TLS
- [ ] DB has **no** host port (internal network only)
- [ ] Only 127.0.0.1 ports published; UFW/firewall blocks 8090–8094 externally
- [ ] optional: `cinewebadmin` password rotated via `ensure_webadmin.php` (argon2id) — not required since Rev. 92 (Website-Admin is RBAC)
- [ ] Service tokens ≥ 16 chars, distinct per container
