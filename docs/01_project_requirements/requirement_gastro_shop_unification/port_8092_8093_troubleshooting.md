# Port 8092 & 8093 Architecture & ERR_CONNECTION_REFUSED Fix (Rev. 98)

## 1. Service architecture

| Port | Service | Compose service | Container | Internal port | Profile |
|---|---|---|---|---|---|
| 8081 | Cinema Website (main portal) | `public-web` | `cinemagsys-public-web` | 80 | default |
| 8092 | Dolibarr ERP/CRM | `dolibarr` | `cinemagsys-dolibarr` | 80 | `erp` |
| 8093 | Invoice Ninja | `invoice-ninja` | `cinemagsys-invoice-ninja` | 9000 | `erp` |
| 3307 (loopback) | shared ERP database | `erp-db` | `cinemagsys-erp-db` | 3306 | `erp` |

All volumes/loopback bindings live in `dev_and_test/docker_containers/docker-compose.yml`.
The stack `.env` sets `COMPOSE_PROFILES=sso,nextcloud,erp`, so a plain
`docker compose up -d --build` starts the complete stack including the ERP services.

### Services & Launcher target URLs

`app/includes/service_launcher.php` resolves launcher deep-links through
`service_url()` (`app/includes/service_urls.php` → `CINEHAUS_URL_*` env values):

- `CINEHAUS_URL_DOLIBARR` → default `http://localhost:8092` (launcher entry "Dolibarr ERP/CRM")
- `CINEHAUS_URL_INVOICE_NINJA` → default `http://localhost:8093` (launcher entry "Invoice Ninja")

Both defaults are set in the compose `x-app-env` anchor (lines ~61–67) and match the
published loopback ports exactly. No code change was needed for the launcher links.

## 2. Root cause of ERR_CONNECTION_REFUSED

Diagnosis via the Docker Engine API (`/var/run/docker.sock`):

1. Containers `cinemagsys-dolibarr` and `cinemagsys-invoice-ninja` were **running**
   but `NetworkSettings.Ports` showed `{"80/tcp": null}` / `{"9000/tcp": null}` —
   the port bindings from `HostConfig.PortBindings` were **not applied**.
2. Both services were attached **only to `ch_core`** — a compose network declared
   `internal: true` (no gateway/NAT). Modern Docker (28+) does not publish ports for
   containers connected exclusively to internal networks.
3. Invoice Ninja additionally exited once with `SQLSTATE[HY000] [2002] Connection
   refused` because it booted before `erp-db` was healthy (first-start races).
4. The Dolibarr healthcheck used PHP `get_headers("http://localhost/")`, which fails
   when the image ships `PHP_INI_ALLOW_URL_FOPEN=0` (container marked unhealthy even
   though Apache answered 200 internally).

## 3. Fix (applied AND persisted in compose)

Runtime repair (already executed):
```bash
docker network connect cinemagsys-dev_ch_edge cinemagsys-dolibarr
docker restart cinemagsys-dolibarr
docker network connect cinemagsys-dev_ch_edge cinemagsys-invoice-ninja
docker start cinemagsys-invoice-ninja
```

Persisted in `dev_and_test/docker_containers/docker-compose.yml`:

- `dolibarr.networks`: `[ch_core]` → `[ch_core, ch_edge]` (Rev. 98 comment)
- `invoice-ninja.networks`: `[ch_core]` → `[ch_core, ch_edge]`
- the existing Rev. 94 guards stay: `DOLI_URL_ROOT=http://localhost:8092`,
  `DOLI_INSTALL_AUTO=1`, documents volume, healthchecks.

## 4. Verification commands & expected results

```bash
cd dev_and_test/docker_containers && docker compose ps      # dolibarr/invoice-ninja show 127.0.0.1:8092->80, 127.0.0.1:8093->9000
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8081/   # 200
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8092/   # 200 (Dolibarr)
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8093/   # 302/200 (Invoice Ninja, first boot takes ~1–2 min)
```

Recovery from a wedged ERP state:

```bash
cd dev_and_test/docker_containers
docker compose --profile erp up -d --force-recreate dolibarr invoice-ninja
docker logs --tail 50 cinemagsys-dolibarr
```

## 5. Notes

- If only `8092/8093` fail after a Docker daemon restart, re-running
  `docker compose up -d` recreates the containers with the corrected network sets.
- The Dolibarr REST API used by the catalog sync requires the `Api` module enabled
  (`MAIN_MODULE_API=1` in `llx_const`) and an API key on the user
  (`llx_user.api_key`). Dev key configured for `admin` (see shop_pos_dolibarr_seeder.md).
