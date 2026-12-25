# 05 · Split-Stack Port & Routing Map (:8081 · :8098 · :8099 · :8100)

Status: **resolved** (Rev. 87) · Files: `app/index.php`,
`app/includes/app_mode.php`, `app/controllers/login.php`,
`dev_and_test/docker_containers/docker-compose.yml`

## Single-stack merge (Rev. 87)

The five apps containers were merged from `docker-compose.apps.yml` (project
`cinehaus-apps`) into the default `docker-compose.yml` (project `cinehaus-dev`),
so the strict CMD lifecycle `docker compose --profile sso up -d --build` from
`dev_and_test/docker_containers` brings up the complete split stack (db healthy →
core-api/public-web/admin-suite/pos-kiosk/cinema-control + ldap + authentik×4).

- `docker-compose.apps.yml` is **deleted**; its services now live in
  `docker-compose.yml` (each has `depends_on: db: service_healthy`).
- Legacy monolith `web` (:8081) is gated behind `profiles: ["legacy-web"]` —
  OFF by default; `public-web` exclusively owns :8081.
- `ldap` is un-gated from the `identity` profile (core identity — LDAP-only
  staff auth requires it in the default stack).
- ContainerControl: the 5 registry entries moved to `stack: dev`, project
  `cinehaus-dev`, and are `default_on: true` + `core_preset: true`; the 4
  Authentik entries are `default_on: true` + `core_preset: true` as well, so
  GUI "Start Stack" with a fresh config matches the CMD stack.
- `compose_sync.rs` no longer audits an `apps` bundle; `actions.rs` / `logs.rs`
  / `stack_ops.rs` / `transport::compose_files_for` only treat `dev`
  (+ legacy `quickdev`) stacks; `paths::apps_compose_file()` was removed.

## Port map (apps split — exclusive)

| Port | Container | `CINEHAUS_APP_MODE` | Landing route `/` |
|---|---|---|---|
| 127.0.0.1:8081 | `cinehaus-public-web` | `public` | `home` |
| 127.0.0.1:8098 | `cinehaus-admin-suite` | `admin` | `admin_panel` |
| 127.0.0.1:8099 | `cinehaus-pos-kiosk` | `pos` | `admin_pos` |
| 127.0.0.1:8100 | `cinehaus-cinema-control` | `control` | `cinema_control` |
| 127.0.0.1:8097 | `cinehaus-core-api` | `api` | REST only (no web route) |

All five share `build: ./apache` + the same `cinehaus-dev.conf`; the per-container
mode is the `CINEHAUS_APP_MODE` environment variable interpreted by
`app/includes/app_mode.php` (`modus_routen()` allowlists).

## 404 "Seite nicht gefunden" root cause

`app/index.php` defaulted a bare `/` request to `?seite=home`. In the `admin`,
`pos` and `control` modes `home` is **not** in the mode allowlist
(`modus_erlaubt_route('home') === false`), so `$gueltig` became false and the
front controller rendered the 404 page. The same problem hit the post-login
fallback redirect (`seite('home')`).

## Fix

- New helper `modus_start_route()` in `app/includes/app_mode.php`:
  `admin → admin_panel`, `pos → admin_pos`, `control → cinema_control`,
  default (`public`/`all`) → `home`.
- `app/index.php`: `$roh = isset($_GET['seite']) ? $_GET['seite'] : modus_start_route();`
- `app/controllers/login.php`: post-login fallback uses
  `seite(modus_start_route($modus))`.
- Admin-Suite allowlist additions (Rev. 87): `chat_mgmt_send` /
  `chat_mgmt_status` (management AI chat JSON endpoints, not in
  `seiten_recht_map()`, would otherwise 404 on :8098); public allowlist
  additions: `fanshop`, `api_rev85` (Rev. 85 public routes, would otherwise 404
  on :8081).
- The Apache vhost/upstreams are unchanged — there is no separate reverse
  proxy: each container binds its own loopback port (127.0.0.1:80xx:80) and
  Apache serves `/var/www/html` directly (no base path rewriting needed).

## Port collision elimination

The monolith `cinehaus-web` (:8081) and the quick-dev `cinehaus-quick-web`
(:8081) entries were removed from `container_registry.json` (see topic 07), so
`cinehaus-public-web` is the only container bound to :8081 on the dev host.

## Acceptance

```bash
curl -sI http://localhost:8081/ | head -1   # HTTP/1.1 200
curl -sI http://localhost:8098/ | head -1   # HTTP/1.1 200 (redirects to admin_panel content)
curl -sI http://localhost:8099/ | head -1   # HTTP/1.1 200
curl -sI http://localhost:8100/ | head -1   # HTTP/1.1 200
# body check: no "404 – Seite nicht gefunden"
```
