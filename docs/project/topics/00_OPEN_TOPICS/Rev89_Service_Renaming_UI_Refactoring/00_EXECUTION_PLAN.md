# Rev. 89 — Service Renaming, SSO Architecture, Employee Self-Service & UI Refactoring (Execution Plan)

Status: **implemented (Dev/Test, static)** · Date: 2026-12-24 · Scope: Dev/Test only (AGENTS.md §2e)

This wave rebrands the split-stack services ("Cinema Website", "Management
Center", "CinemaControlSystem Center"), refactors the public header
(Management Center button), adds the Management Center top bar + "Mein Konto"
HR self-service hub, wires OpenLDAP ↔ Dolibarr employee provisioning, builds
the RBAC-filtered app launcher and the "Simulation & Test Containers" subpage,
and fixes the :8100 container healthcheck.

## 1. Topic index

| # | File | Topic |
|---|---|---|
| 01 | [`01_ANALYSIS_AND_PLAN.md`](01_ANALYSIS_AND_PLAN.md) | analysis, activated roles/skills, vertical slices S1–S11 |
| 02 | [`02_COMPLETION_REPORT.md`](02_COMPLETION_REPORT.md) | slice report, files changed, verification evidence, open items |
| — | [`../../08_DevOps_Security_and_Deployment/04_service_naming_and_sso_architecture.md`](../../08_DevOps_Security_and_Deployment/04_service_naming_and_sso_architecture.md) | architecture reference: naming, ports, SSO/LDAP, provisioning, HR modules, RBAC, UI spec |

## 2. Scope summary

| Area | Deliverable |
|---|---|
| Service renaming | "Public Web (apps split)" → **Cinema Website** (:8081); "Admin Suite (apps split)" → **Management Center** (:8098); "CinemaControl Web Shell" → **CinemaControlSystem Center** (:8100); compose labels `de.cinehaus.service.name` |
| Cinema Website header | single **"Management Center"** button (staff) opening `http://localhost:8098/` in a new tab; old "Admin Interface" / "Management Interface" / staff "Mein Konto" dropdown entries removed |
| Management Center | slim top bar (logo top-left; DE/EN switch + login status + "Zurück zur Cinema Website" top-right); panel shell back link → :8081 |
| "Mein Konto" hub | route `my_account`, extensible tab architecture: Profile & Identity (OpenLDAP sync), Time Tracking, Shift Roster, Leave & Absence (`UrlaubsAntrag`) |
| Employee provisioning | Management Center employee creation → local DB + OpenLDAP account (+ group) + Dolibarr employee record (best effort, audited) |
| App launcher | route `admin_launcher` — RBAC-filtered deep-links: POS :8099, CinemaControlSystem :8100, Nextcloud :8080, Dolibarr :8092, Invoice Ninja :8093, Cinema Website :8081 |
| Simulation & Test Containers | route `admin_sim_containers` — admins only (`containers.manage`), simulator matrix + inspect deep-links + link to CinemaControlSystem Center |
| Healthcheck :8100 | `app/healthz.php` (router-independent 200) + compose healthchecks switched to `/healthz.php` |

## 3. Acceptance commands

```bash
php -l app/index.php && php -l app/includes/header.php && php -l app/includes/app_mode.php
php -l app/includes/auth.php && php -l app/controllers/my_account.php
bash dev_and_test/tests/quality_gate.sh
cd dev_and_test/docker_containers && docker compose config -q
# Host stack up:
curl -fsS http://localhost:8100/healthz.php     # ok
docker compose ps                               # cinema-control healthy
```
