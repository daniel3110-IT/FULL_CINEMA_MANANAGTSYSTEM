# Infrastructure & Containers

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Senior Principal Infrastructure Architect

## Executive Summary
Two deployment variants exist: classic LAMP (Apache + PHP + MariaDB on a host) and Docker
Compose for Dev/Test (`dev_and_test/docker_containers`, project `cinehaus-dev`). Production deploys
only `app/` + root compose/Dockerfile; `dev_and_test/` and `services/` are Dev/Test only.

## 1. Dev/Test Stack (`docker-compose.yml`, profiles)
| Service | Profile | Ports (loopback) | Notes |
|---|---|---|---|
| web (Apache+PHP 8.5) | core | 127.0.0.1:8081→80 | mounts `app/`, `integrations.json` ro |
| db (MariaDB 11.4) | core | internal only (opt-in `docker-compose.db-debug.yml` → 127.0.0.1:3306) | first-boot schema import |
| phpmyadmin | `tools` | 127.0.0.1:8082 | DB admin |
| ldap / lam | `identity` | 8085 (lam) | OpenLDAP + phpLDAPadmin |
| nextcloud / nextcloud-db / redis / collabora | `nextcloud`/`office` | 8080 | groupware |
| stalwart-mail | `mail` | 8091/8025/8465/8587/8993 | mail server |
| **pos-simulator** (Rev. 61) | **`sim`** | **127.0.0.1:9090** | `dev_and_test/simulations/services/pos_payment_simulator` (stdlib Python 3.12, non-root); compose build path fixed 2026-12-25 (`../simulations/services/pos_payment_simulator` — Deepdrift report 04, B-01 closed) |
| **sim fleet** (Rev. 71/85) | **`sim`** | **127.0.0.1:9001–9033** | 33 stdlib sims (`docker-compose.sim.yml`, base `dev_and_test/services/sim_base`); consolidation blueprint 38 → 6 `fcms-sim-*` in Deepdrift report 03 |
| sim-payment / sim-mail (host mocks) | sim (host) | 8181–8184 (+2525) | paypal/stripe/credit_card/mail mocks via `simctl.sh` (ephemeral) |
| apps split 5 containers (Rev. 83) | `docker-compose.apps.yml` | 8097/8081/8098/8099/8100 | core-api, public-web, admin-suite, pos-kiosk, cinema-control |
| quickdev (Rev. 70) | root `docker-compose.dev.yml` | 8081 (+8082 pma) | project `cinehaus-quickdev` |

Networks (Rev. 39): `ch_core` (internal), `ch_edge`, `cinehaus_integration` (external).
Hardening: loopback-only published ports, per-service log rotation (`dev-logging` anchor),
healthchecks with `start_period`, `restart: "no"` (manual start only).

## 2. Control Center — Cinema ContainerControl (Rev. 86: native Rust GUI, `dev_and_test/cinema_containercontrol/`)
- **Rev. 86 rewrite:** native Rust desktop GUI (**eframe/egui** + **tokio**) replaces the
  Python/CustomTkinter package (Rev. 85) — instant startup, GPU-rendered 60+ FPS,
  non-blocking docker operations. Build/run: `cargo run --release`; gates
  `cargo check` · `cargo clippy` · `cargo test`; CLI flags unchanged (`--self-check`,
  `--set-pos-bar`, `--set-pos-karte`, `--sync-registry [--write]`, `--list-profiles`).
- Rust project (`Cargo.toml` + `src/`, ~28 modules, every file < 350 lines); the legacy
  Python package was removed in Rev. 87 (`legacy_python/` deleted);
  `tools_dev/cinehaus_control_gui.py` is the launcher shim for the Rust binary.
  `container_registry.json` (v2) is shared unchanged. Wave register:
  `00_OPEN_TOPICS/Rev86_ContainerControl_Rust/`.
- **Top bar** (no sidebar): environment/profile switcher + connection badge + Settings;
  presets Full / Core Only / Custom; Start Stack · Stop All · Restart Selected; Tools menu
  (Scenarios, Seeds, Quick Launch, Connection Tests, IAM Sync, POS Simulation Bar/Karte,
  LDAP-SSO-Bridge) and Info/Help.
- **Collapsible tree**: 3 main groups (Core 17 · Management 10 · Simulation & Test 36) with
  collapsible subgroups, descriptions on every row, rich tooltips, group Start/Stop, live
  `running` counters, Expand/Collapse All, dynamic **Unassigned / New** bucket.
- **Resizable layout**: vertical `PanedWindow` (top bar / tree / collapsible Logs+Shell drawer,
  multi-container streams, tail 100/200/500/All, search/level filter, Copy/Save/Clear,
  `docker exec -it` shell, `--self-check`).
- **Multi-environment profiles** (`~/.config/cinema-containercontrol/profiles.json`, 0600):
  local · docker context · SSH exec · TCP+TLS (dev/staging VMs only, never production).
- Registry v2 `container_registry.json` (63 targets incl. `cinehaus-apps` ×5 + `cinehaus-quickdev`
  ×3) + `--sync-registry [--write]`; optional compose label overlays
  `docker-compose.labels.yml` / `docker-compose.sim.labels.yml`.
- Legacy stack stays untouched for the read-only proxy: `stack_model.py`, `stack_executor.py`,
  `stack_registry.json`, `docker_proxy.py` (status proxy), `integrations.json` written before
  `compose up` (the `sso` flag is preserved since Rev. 85); POS state canonical path
  `dev_and_test/simulations/pos_terminal_state.json` (double-prefix bug fixed).
- `dev_and_test/docker_containers/bin/preflight.sh` ensures `.env`, `integrations.json`, LDIF render.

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
