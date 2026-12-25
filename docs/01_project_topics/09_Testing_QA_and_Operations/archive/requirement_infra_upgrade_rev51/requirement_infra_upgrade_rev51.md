---
title: Infrastructure Upgrade — Stalwart Port Migration, Nextcloud 30.x, Coturn Removal, 7-Warning Hardening & Zero-Touch Provisioning
type: requirement
version: 1.0
updated: 2026-12-18
status: IMPLEMENTED
---

# Requirement — Infrastructure Upgrade & Zero-Touch Nextcloud Provisioning (Rev. 51)

> Status: **IMPLEMENTED** · 18.12.2026 · Infrastructure / DevOps
> Source: client order (Rev. 51 sprint)
> Main project: standalone

## Goal

Move the Stalwart mail stack off privileged ports (`:25`, `:465`, `:587`, `:993` → `> 8000`), upgrade Nextcloud from the EOL `29-apache` line to `30-apache`, remove the unused Coturn/Talk stack, resolve all 7 Nextcloud admin-overview setup warnings and make the Nextcloud app setup (Mail, Office/Collabora, Deck) fully zero-touch via idempotent Docker lifecycle hooks.

## Scope

| In scope | Out of scope |
|---|---|
| Stalwart ports > 8000 (8025/8465/8587/8993), global `:25` cleanup | Real SMTP STARTTLS/TLS certificates |
| Nextcloud image `29-apache` → `30-apache` | Nextcloud database schema rewrites |
| Coturn/Talk complete removal (compose, .env, registry, comments) | Nextcloud Talk re-introduction |
| 7 setup warnings fixed (HTTPS, HSTS, maint. window, Redis lock, phone region, SMTP, cron) | Office/Deck per-user provisioning |
| Zero-touch apps: `mail`, `richdocuments` (Collabora :9980), `deck` | Third-party app marketplace policy |
| Docs: plan / act / report + effort recalculation | UI/UX redesign backlog (separate project) |

## Business rules

- All scripts/hooks **idempotent** — safe for repeated container restarts.
- Secrets only in `dev_and_test/docker_containers/.env` (gitignored); `test_credentials.md` stays fictional.
- No Git actions performed by the AI (project security rule, `README.md` §7).
- Pinned image tags only (no `:latest`, code-audit rule).

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Stalwart SMTP/SMTPS/Submission/IMAPS published on ports > 8000 | Must |
| FR-2 | Nextcloud runs on `nextcloud:30-apache` | Must |
| FR-3 | Coturn + all Talk references removed | Must |
| FR-4 | All 7 Nextcloud setup warnings eliminated | Must |
| FR-5 | `mail`, `richdocuments`, `deck` installed + configured on start | Must |
| FR-6 | `richdocuments` → Collabora on internal `:9980` | Must |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | Idempotency | Hook can run on every start without side effects |
| NFR-2 | Reproducibility | `docker compose config` valid; YAML parses |
| NFR-3 | Security | Redis for transactional file locking, HTTPS overwrite + HSTS |

## Acceptance criteria

- `docker-compose.yml` (dev + root) parse as valid YAML; services expose ports 8025/8465/8587/8993.
- `grep -ri coturn` returns no service/comment leftovers in the compose files.
- Nextcloud image tag = `nextcloud:30-apache`.
- Hook `nextcloud-before-start.sh` exists, is executable and idempotent.
- All 7 warnings resolved (verified via list below).

## Dependencies & affected files (planned)

| Area | Path / item | Note |
|---|---|---|
| Dev compose | `dev_and_test/docker_containers/docker-compose.yml` | ports, NC 30, redis, env, hook mount |
| Prod compose | `docker-compose.yml` | Stalwart ports |
| Env | `dev_and_test/docker_containers/.env` | remove `TURN_SECRET` |
| Registry | `dev_and_test/tools_dev/stack_registry.json` | remove coturn, add redis |
| Hook | `dev_and_test/docker_containers/nextcloud/nextcloud-before-start.sh` | zero-touch provisioning |
| Docs | `docs/01_project_topics/requirement_infra_upgrade_rev51/*` | plan/act/report |
