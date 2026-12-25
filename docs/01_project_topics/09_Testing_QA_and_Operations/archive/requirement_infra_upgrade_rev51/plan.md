---
title: Planning Phase — Infrastructure Upgrade & Zero-Touch Nextcloud Provisioning (Rev. 51)
type: plan
version: 1.0
updated: 2026-12-18
---

# Planungsphase — Infrastructure Upgrade (Rev. 51)

> Status: **APPROVED / EXECUTED** · 18.12.2026 · Author: DevOps / IAM Engineer
> Requirement: `requirement_infra_upgrade_rev51.md` · Mode: **PLAN MODE**

## 1. Current state & gap analysis

| Area | Current state (with evidence) | Gap to target |
|---|---|---|
| Stalwart ports | dev compose `25:25 · 465:465 · 587:587 · 993:993` | must be > 8000 (8025/8465/8587/8993) |
| Nextcloud image | `nextcloud:29-apache` (EOL) | upgrade to `nextcloud:30-apache` |
| Coturn/Talk | service block in dev compose + `TURN_SECRET` in .env + registry entry | remove completely |
| Memcache | no Redis / no memcache.* config | Redis for distributed+locking |
| HTTPS/HSTS | plain HTTP, no overwrite/proxy config | OVERWRITEPROTOCOL=https + HSTS header |
| Apps | `mail`, `richdocuments`, `deck` not provisioned | zero-touch via hooks |
| SMTP | Nextcloud mail not configured | point to Stalwart 8025 |

### Findings

- **F-1** Stalwart SMTP on privileged port `:25` — needs root / collides with host MTAs (dev compose line 366).
- **F-2** Coturn service (`coturn/coturn:4.6.2`, profile `talk`) unused → removal reduces attack surface & RAM.
- **F-3** Nextcloud 29-apache is EOL (Hub 8) → 30-apache required.
- **F-4** Nextcloud admin overview reported 7 warnings (HTTPS, HSTS, maintenance window, file locking, phone region, SMTP, background jobs).
- **F-5** No entrypoint hooks → apps not installed on fresh start.

## 2. Effort, complexity & cost estimation

| Task | Complexity | Estimated effort | Notes |
|---|---|---|---|
| Stalwart port migration (8025/8465/8587/8993) | Low | ≈ 2 h | dev + prod compose, comments, registry |
| Remove coturn/Talk | Low | ≈ 1 h | 4 files |
| Nextcloud 30.x upgrade | Low-Mid | ≈ 3 h | image tag + verify |
| Redis memcache service | Mid | ≈ 4 h | service + healthcheck + depends_on |
| 7-warnings hardening | Mid | ≈ 6 h | env vars + occ + HSTS |
| Zero-touch hook (mail/office/deck) | Mid | ≈ 6 h | idempotent occ script |
| Documentation (plan/act/report + effort) | Mid | ≈ 5 h | templates |

| Dimension | Assessment |
|---|---|
| Overall complexity | Mid |
| Model tier | mid / reasoning |
| Risk | low (config-only; data volumes untouched) |

## 3. Technical architecture & affected files

| Layer | Path | Change |
|---|---|---|
| Dev compose | `dev_and_test/docker_containers/docker-compose.yml` | ports, NC 30, redis, env, hook mount, coturn removed |
| Prod compose | `docker-compose.yml` | Stalwart ports |
| Env | `dev_and_test/docker_containers/.env` | remove `TURN_SECRET` |
| Registry | `dev_and_test/tools_dev/stack_registry.json` | -coturn, +redis, +endpoint |
| Hook | `dev_and_test/docker_containers/nextcloud/nextcloud-before-start.sh` | new |
| Docs | `docs/.../requirement_infra_upgrade_rev51/*`, `effort_estimate…` | new/updated |

### Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Env-block replaced at wrong anchor | Mid | Mid | verify after edit (found & fixed: nextcloud-db vs nextcloud) |
| Redis not reachable at NC start | Low | Low | depends_on service_healthy + healthcheck |
| Hook failure blocks start | Low | Mid | `set -uo pipefail`, guarded `|| true`, skip if not installed |

## 4. Phased execution plan

| Phase | Steps | Exit condition |
|---|---|---|
| 1 | Stalwart ports > 8000 | ports in dev+prod compose; grep clean |
| 2 | coturn removal | no coturn service/comment/env |
| 3 | NC 30.x | image tag 30-apache |
| 4 | Redis + ENV | redis service healthy, NC memcache env |
| 5 | zero-touch hook | script executable, idempotent |
| 6 | docs | plan/act/report + effort chapter 13 |

## 5. Open questions / decisions

- **Decision:** keep Stalwart web-admin at `8091` (unchanged) — only SMTP/IMAP moved > 8000.
- **Decision:** Redis in profile `nextcloud` (colocated with NC).
