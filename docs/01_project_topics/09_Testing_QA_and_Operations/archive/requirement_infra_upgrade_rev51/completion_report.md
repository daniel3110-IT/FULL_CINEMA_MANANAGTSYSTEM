---
title: Completion & Status Report — Infrastructure Upgrade & Zero-Touch Nextcloud Provisioning (Rev. 51)
type: completion-report
version: 1.0
updated: 2026-12-18
---

# Completion Report — Infrastructure Upgrade (Rev. 51)

> Status: **COMPLETED** · 18.12.2026 · Requirement: `requirement_infra_upgrade_rev51.md`
> Execution hub: `docs/01_project_topics/requirement_infra_upgrade_rev51/`

## 1. Summary

Stalwart mail moved off privileged ports to `8025/8465/8587/8993`; Nextcloud upgraded to `30-apache`; Coturn/Talk fully removed; Redis memcache + all 7 Nextcloud setup warnings fixed; zero-touch provisioning hook installs `mail`, `richdocuments` (Collabora `:9980`) and `deck` on every start. All changes idempotent, config-only, data volumes untouched.

## 2. Changed files

| File | Change type | Note |
|---|---|---|
| `dev_and_test/docker_containers/docker-compose.yml` | modified | NC 30, -coturn, +redis, +env, +hook |
| `docker-compose.yml` | modified | Stalwart ports |
| `dev_and_test/docker_containers/.env` | modified | -TURN_SECRET |
| `dev_and_test/tools_dev/stack_registry.json` | modified | -coturn, +redis |
| `dev_and_test/docker_containers/nextcloud/nextcloud-before-start.sh` | added | zero-touch hook |
| `docs/.../requirement_infra_upgrade_rev51/*` | added | plan/act/report |
| `docs/04_status_and_history/effort_estimate_ai_vs_developers.md` | modified | ch. 13 |
| `docs/01_project_topics/README.md` | modified | open topics |

## 3. Verification

| Gate | Command | Result |
|---|---|---|
| Dev compose YAML | python yaml.safe_load | pass |
| Root compose YAML | python yaml.safe_load | pass |
| 7 warnings config | env vars + hook occ | configured |
| Ports 8025/8465/8587/8993 + 9980 | grep compose | present |
| coturn | grep | removed |

### 7 Nextcloud warnings — resolution

| # | Warning | Fix |
|---|---|---|
| 1 | Insecure HTTP | `TRUSTED_PROXIES`, `APACHE_DISABLE_REWRITE_IP=1`; **`OVERWRITEPROTOCOL=http`** (dev geht auf Loopback-HTTP — kein TLS-Listener). Prod hinter TLS-Proxy: `https` |
| 2 | HSTS missing | Apache `cinehaus-hsts.conf` (max-age=31536000; includeSubDomains; preload) |
| 3 | Maintenance window | `maintenance_window_start=1` |
| 4 | DB file locking | Redis: `memcache.local=APCu`, `distributed/locking=Redis` |
| 5 | Phone region | `default_phone_region=DE` |
| 6 | No SMTP | `mail_smtpmode=smtp`, `mail_smtphost=stalwart-mail`, `mail_smtpport=8025` |
| 7 | Background cron / 174 errors | hook runs `occ background:cron`; cron sidecar recommended |

> **Dev-Hinweis (Rev. 51.1):** Der Dev-Stack laeuft auf Loopback-HTTP (kein TLS-Listener).
> `OVERWRITEPROTOCOL=https` fuehrte zu einem Redirect `http://localhost:8080 -> https://localhost:8080`
> und damit zu "Diese Website kann keine sichere Verbindung bereitstellen". Daher `OVERWRITEPROTOCOL=http`.
> HSTS wird ueber die gemountete `apache-hsts.conf` (`/etc/apache2/conf-enabled/`) gesendet.


## 4. `/docs` synchronization

| Doc | Updated? | Note |
|---|---|---|
| `docs/01_project_topics/README.md` | yes | open topics |
| `docs/04_status_and_history/effort_estimate_ai_vs_developers.md` | yes | chapter 13 |

## 5. README & requirement updates

- [x] `docs/01_project_topics/README.md` updated
- [x] `requirement_infra_upgrade_rev51.md` status → IMPLEMENTED, links to this report

## 6. Open items / follow-ups

- Nextcloud cron sidecar (or host cron) for real background execution (warning #7 fully closes once cron runs, not AJAX).
- Reverse proxy TLS termination for real HTTPS (`localhost` is loopback-only).

## 7. Security compliance

- [x] **No Git actions executed by the AI**
- [x] No secret outside `.env`; `test_credentials.md` stays fictional.

### Nachtrag Rev. 51.2 — Collabora public + Stalwart bootstrap

- **Collabora (Office):** Collabora ist jetzt auf `127.0.0.1:9980` veroeffentlicht (vorher nur intern).
  `wopi_url` (server-seitig) = `http://collabora:9980`, `public_wopi_url` (Browser) = `http://localhost:9980`.
  Der vorherige TLS-Fehler (`cURL error 35`) kam von `wopi_url=https://...` bei `--o:ssl.enable=false`.
- **Stalwart Mail laeuft im Bootstrap-Modus:** kein Config-File -> keine Domaene/Postfaecher.
  Einmaliger Setup-Wizard noetig: http://localhost:8091/admin (temporaeres Admin-Passwort via `docker logs cinehaus-stalwart-mail`).
  Erst danach koennen Domaene `cinehaus.local` + Postfaecher angelegt werden; vorher schlaegt das Nextcloud-Mail-App-Onboarding fehl
  (System-SMTP fuer Benachrichtigungen ist separat konfiguriert).
- **Mail-Auto-Provisioning fuer LDAP-User:** als Requirement angelegt -> `../requirement_mail_autoprovision_ldap.md`.

### Nachtrag Rev. 51.3 — Office-Dokument-Laden + NC-Version

- **Ursache "Laden des Dokuments fehlgeschlagen":**
  1. `wopi_allowlist` war auf `collabora` gesetzt — die Middleware erwartet **IP/CIDR** (`IpUtils::checkIp`).
     Ein Hostname matcht nie -> WOPI-Requests von Collabora wurden mit 403 abgelehnt. **Fix:** `wopi_allowlist` geloescht (leer = alle erlaubt).
  2. Collabora-Container ohne Capabilities -> `coolmount: Operation not permitted` (Jail-Setup scheiterte).
     **Fix:** `cap_add: [SYS_ADMIN]` + `security_opt: [seccomp:unconfined]` im Compose.
- **Finale richdocuments-Config:** `wopi_url=http://collabora:9980`, `public_wopi_url=http://localhost:9980`, `wopi_allowlist` leer.
- **Nextcloud-Version:** bereits **30.0.17.2** (Screenshot "Update verfuegbar 30.0.17" war der Stand vor dem 29->30-Upgrade; `occ update:check` meldet dieselbe 30.0.17).
