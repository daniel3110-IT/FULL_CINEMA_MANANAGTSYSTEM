---
title: Execution Log — Infrastructure Upgrade & Zero-Touch Nextcloud Provisioning (Rev. 51)
type: act-log
version: 1.0
updated: 2026-12-18
---

# Durchführung — Infrastructure Upgrade (Rev. 51)

> Status: **EXECUTED** · 18.12.2026 · Mode: **ACT MODE**
> Requirement: `requirement_infra_upgrade_rev51.md` · Plan: `plan.md`

## 1. Changed files

| File | Change type | Note |
|---|---|---|
| `dev_and_test/docker_containers/docker-compose.yml` | modified | NC 30-apache, -coturn, +redis, +env hardening, +hook mount, Stalwart ports |
| `docker-compose.yml` | modified | Stalwart ports > 8000 + comments |
| `dev_and_test/docker_containers/.env` | modified | `TURN_SECRET` removed |
| `dev_and_test/tools_dev/stack_registry.json` | modified | -coturn, +redis, stalwart endpoint updated |
| `dev_and_test/docker_containers/nextcloud/nextcloud-before-start.sh` | added | idempotent zero-touch hook |
| `docs/.../requirement_infra_upgrade_rev51/*` | added | requirement/plan/act/report |
| `docs/04_status_and_history/effort_estimate_ai_vs_developers.md` | modified | chapter 13 (Rev. 51) |
| `docs/01_project_topics/README.md` | modified | open topics status |

## 2. Port mapping (Stalwart)

| Service | Before | After |
|---|---|---|
| SMTP | `127.0.0.1:25:25` | `127.0.0.1:8025:25` |
| SMTPS | `127.0.0.1:465:465` | `127.0.0.1:8465:465` |
| Submission | `127.0.0.1:587:587` | `127.0.0.1:8587:587` |
| IMAPS | `127.0.0.1:993:993` | `127.0.0.1:8993:993` |
| Web admin | `127.0.0.1:8091:8080` | `127.0.0.1:8091:8080` (unchanged) |

## 3. Nextcloud env hardening (docker-compose.yml, nextcloud service)

```yaml
OVERWRITEPROTOCOL: "http"   # dev loopback, kein TLS (prod hinter TLS-Proxy: https)
OVERWRITEHOST: "localhost:8080"
TRUSTED_PROXIES: "127.0.0.1"
APACHE_DISABLE_REWRITE_IP: "1"
REDIS_HOST: "redis"
REDIS_HOST_PORT: "6379"
SMTP_HOST: "stalwart-mail"
SMTP_PORT: "8025"
SMTP_AUTHTYPE: "NONE"
MAIL_FROM_ADDRESS: "nextcloud"
MAIL_DOMAIN: "cinehaus.local"
```

## 4. Redis service (added)

```yaml
redis:
  image: redis:7-alpine
  container_name: cinehaus-redis
  profiles: ["nextcloud"]
  networks: [ch_integration]
  healthcheck: ["CMD", "redis-cli", "ping"]
```
Nextcloud `depends_on: redis: service_healthy`.

## 5. Zero-touch hook — exact occ commands (nextcloud-before-start.sh)

```bash
# apps (idempotent install+enable)
php occ app:install mail ; php occ app:enable mail
php occ app:install richdocuments ; php occ app:enable richdocuments
php occ app:install deck ; php occ app:enable deck
# collabora
php occ config:app:set richdocuments wopi_url --value="http://collabora:9980"
php occ config:app:set richdocuments public_wopi_url --value="http://localhost:8080"
# memcache
php occ config:system:set memcache.local --value='\OC\Memcache\APCu'
php occ config:system:set memcache.distributed --value='\OC\Memcache\Redis'
php occ config:system:set memcache.locking --value='\OC\Memcache\Redis'
# warnings
php occ config:system:set default_phone_region --value="DE"
php occ config:system:set maintenance_window_start --type=integer --value=1
php occ config:system:set mail_smtpmode --value="smtp"
php occ config:system:set mail_smtphost --value="stalwart-mail"
php occ config:system:set mail_smtpport --value="8025"
php occ config:system:set mail_from_address --value="nextcloud"
php occ config:system:set mail_domain --value="cinehaus.local"
```
HSTS: Apache conf `cinehaus-hsts.conf` written by the hook.

## 6. Verification

| Gate | Command | Result |
|---|---|---|
| Dev compose YAML | `yaml.safe_load` | OK · services: collabora, db, lam, ldap, nextcloud, nextcloud-db, phpmyadmin, redis, stalwart-mail, web |
| Root compose YAML | `yaml.safe_load` | OK · services: db, stalwart-mail, web |
| coturn removed | grep coturn dev compose | gone (only 'return' false-positive) |
| Stalwart ports | grep 8025/8465/8587/8993 | present (dev + root) |
| NC image | grep nextcloud:30-apache | present |
| hook | ls -l nextcloud-before-start.sh | executable |

## 7. Rev. 51.2 — Collabora public + Stalwart bootstrap (Nachtrag)

- Collabora: `ports: 127.0.0.1:9980:9980` in compose; `public_wopi_url=http://localhost:9980`;
  `wopi_url=http://collabora:9980` (server internal, no SSL).
- Stalwart: bootstrap mode (no config); setup wizard at http://localhost:8091/admin (one-time).
  Temporary admin creds: `docker logs cinehaus-stalwart-mail`.

### Nachtrag Rev. 51.3 — Office-Dokument-Laden + NC-Version

- **Ursache "Laden des Dokuments fehlgeschlagen":**
  1. `wopi_allowlist` war auf `collabora` gesetzt — die Middleware erwartet **IP/CIDR** (`IpUtils::checkIp`).
     Ein Hostname matcht nie -> WOPI-Requests von Collabora wurden mit 403 abgelehnt. **Fix:** `wopi_allowlist` geloescht (leer = alle erlaubt).
  2. Collabora-Container ohne Capabilities -> `coolmount: Operation not permitted` (Jail-Setup scheiterte).
     **Fix:** `cap_add: [SYS_ADMIN]` + `security_opt: [seccomp:unconfined]` im Compose.
- **Finale richdocuments-Config:** `wopi_url=http://collabora:9980`, `public_wopi_url=http://localhost:9980`, `wopi_allowlist` leer.
- **Nextcloud-Version:** bereits **30.0.17.2** (Screenshot "Update verfuegbar 30.0.17" war der Stand vor dem 29->30-Upgrade; `occ update:check` meldet dieselbe 30.0.17).
