# 02 · Authentik SSO IdP (server + worker) Startup Fix

Status: **resolved** (Rev. 87) · Scope: Dev/Test (profile `sso`) · UI: http://localhost:9000

## Symptom

`cinehaus-authentik-server` and `cinehaus-authentik-worker` showed `exited`
while `cinehaus-authentik-db` stayed `running`. Compose logs repeated:

```
level=warning msg="The \"AUTHENTIK_SECRET_KEY\" variable is not set. Defaulting to a blank string."
level=warning msg="The \"AUTHENTIK_POSTGRES_PASS\" variable is not set. Defaulting to a blank string."
```

## Root cause

`dev_and_test/docker_containers/.env` had **no Authentik section at all** (the values
existed only in `.env.example`). The compose file interpolated
`AUTHENTIK_SECRET_KEY` and `AUTHENTIK_POSTGRES_PASS` without defaults, so both
were empty:

- `authentik-server` / `authentik-worker` exit immediately with a blank
  `AUTHENTIK_SECRET_KEY` (Django SECRET_KEY) and a blank DB password.
- `authentik-db` (`postgres:16-alpine`) was initialised with an empty
  `POSTGRES_PASSWORD` (or kept an old volume), so the server could not connect.

The provisioning helper `bin/authentik-provision.sh` would have generated the
secrets, but ContainerControl's group/tree Start never runs it.

## Fix

| File | Change |
|---|---|
| `dev_and_test/docker_containers/.env` | full Authentik section added: `AUTHENTIK_SECRET_KEY`, `AUTHENTIK_BOOTSTRAP_EMAIL`, `AUTHENTIK_BOOTSTRAP_TOKEN`, `AUTHENTIK_POSTGRES_DB/USER/PASS`, `CINEHAUS_SSO_CLIENT_ID/SECRET/REDIRECT_URI/ISSUER`, `NEXTCLOUD_OIDC_CLIENT_ID/SECRET`, `CINEHAUS_SSO_AUTO_REDIRECT=0` (local dev values only) |
| `dev_and_test/docker_containers/.env.example` | documents the two required keys + note that compose carries non-empty fallbacks |
| `dev_and_test/docker_containers/docker-compose.yml` | `authentik-server`, `authentik-worker` and `authentik-db` now interpolate `${AUTHENTIK_SECRET_KEY:-dev-authentik-secret-key-change-me-0001}` and `${AUTHENTIK_POSTGRES_PASS:-authentik-dev-pass-change-me}` — a blank variable can no longer kill the boot |

## Notes

- The password fallback applies to the **first DB init** of the
  `authentik_db_data` volume. If that volume was previously initialised with a
  blank password, reset only the Authentik volumes once:
  `docker compose --profile sso rm -sf authentik-db && docker volume rm cinehaus-dev_authentik_db_data`
  then start the `sso` profile again. (Dev/Test data only — never production.)
- `authentik-worker` runs the image with `command: worker` (unchanged).
- Blueprints mount: `./authentik/blueprints → /blueprints:ro` (unchanged).
- The provisioning helper `bin/authentik-provision.sh` stays idempotent: it
  only replaces `changeme*` / empty values.

## Acceptance

```bash
cd dev_and_test/docker_containers
docker compose --profile sso up -d authentik-db authentik-redis authentik-server authentik-worker
docker compose ps                          # authentik-server healthy, worker running
curl -fsS http://localhost:9000/-/health/live/
```
