# Infrastructure & Containers

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Senior Principal Infrastructure Architect

## Executive Summary
Two deployment variants exist: classic LAMP (Apache + PHP + MariaDB on a host) and Docker
Compose for Dev/Test (`dev_and_test/docker_dev`, project `cinehaus-dev`). Production deploys
only `app/` + root compose/Dockerfile; `dev_and_test/` and `services/` are Dev/Test only.

## 1. Dev/Test Stack (`docker-compose.yml`, profiles)
| Service | Profile | Ports (loopback) | Notes |
|---|---|---|---|
| web (Apache+PHP 8.5) | core | 127.0.0.1:8081→80 | mounts `app/`, `integrations.json` ro |
| db (MariaDB 11.4) | core | 127.0.0.1:3306 | first-boot schema import |
| phpmyadmin | `tools` | 127.0.0.1:8082 | DB admin |
| ldap / lam | `identity` | 8085 (lam) | OpenLDAP + phpLDAPadmin |
| nextcloud / nextcloud-db / redis / collabora | `nextcloud`/`office` | 8080 | groupware |
| stalwart-mail | `mail` | 8091/8025/8465/8587/8993 | mail server |
| **pos-simulator** (Rev. 61) | **`sim`** | **127.0.0.1:9090** | `services/pos_payment_simulator` (stdlib Python 3.12, non-root, healthcheck) |
| sim-payment / sim-mail (host mocks) | sim (host) | 8181–8184 | paypal/stripe/credit_card/mail mocks |

Networks (Rev. 39): `ch_core` (internal), `ch_edge`, `cinehaus_integration` (external).
Hardening: loopback-only published ports, per-service log rotation (`dev-logging` anchor),
healthchecks with `start_period`, `restart: "no"` (manual start only).

## 2. Control Center (`dev_and_test/tools_dev/`)
- `cinehaus_control_gui.py`: sidebar + container table with **3 groups** (Core / Identity &
  Groupware / Tools & Simulation via `stack_registry.json` `group` field + `Service.group`),
  Start/Stop/Restart per container, logs, `--self-check`.
- POS simulation panel: Bar/Karte outcome toggles (file state) + **Sim ▶/■** quick buttons
  for `pos-simulator`; CLI `--set-pos-bar`, `--set-pos-karte`.
- `stack_model.py` (registry state, RAM planning budget), `stack_executor.py` (docker CLI),
  `docker_proxy.py` (read-only status proxy), `integrations.json` written before compose up.
- `dev_and_test/docker_dev/bin/preflight.sh` ensures `.env`, `integrations.json`, LDIF render.

## 3. Environment Variables (root `.env.example`)
| Group | Vars |
|---|---|
| DB | `KINO_DB_HOST/USER/PASS/NAME` |
| API/webhooks | `KINO_API_TOKEN`, `KINO_WEBHOOK_SECRET` |
| AI | `KINO_SECRET_KEY` (AES key), `KINO_LLM_PROVIDER`, `KINO_LLM_BASE_URL`, `KINO_LLM_MODEL`, `OPENAI_API_KEY` |
| Flags | `CINEHAUS_INTEGRATION_LDAP|NEXTCLOUD|PAYMENT_SIM|MAIL_SIM|LLM|POS_SIM` (default OFF) |
| POS simulator | `POS_SIM_BASE_URL` (empty in Prod) |
| External links | `NEXTCLOUD_URL`, `EXT_BOOKING_URL` |

Dev stack has **no per-container CPU/RAM limits** (Rev. 47); registry `ram_mb` = planning estimate.

## Cross-References
- [CI/CD pipeline](./02_cicd_pipeline.md) · [Security & GDPR](./03_security_and_gdpr_compliance.md)
- [Integration architecture](../02_Architecture_and_SystemDesign/04_integration_architecture.md)
