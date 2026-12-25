# Rev. 89 — Analysis & Vertical-Slice Plan

## 1. Activated roles (TEMPLATE LIBRARY routing)

| Role | Used for |
|---|---|
| Architecture & System Design | service topology, port map, SSO flow, provisioning pipeline |
| Frontend/UI/UX | header refactoring, Management Center top bar, "Mein Konto" tabs, launcher cards |
| Backend/API Integration | OpenLDAP provisioning, Dolibarr REST provisioning, profile sync, leave/time helpers |
| Auth/SSO/LDAP/Security | LDAP group memberships, RBAC map (`seiten_recht_map`), CSRF + role guards |
| DevOps/Docker | compose service labels, healthcheck fix (`healthz.php`), app-mode allowlist |
| Documentation | architecture doc + wave register |

Rules applied: AGENTS.md §1/§2 (plan before act, vertical slice), §2d (350-line cap, targeted diff edits), AGENT.md §6 (code rules: `pdo()` prepared statements, `e()`, `csrf_token()`/`csrf_verify()`, `audit()`, `__t()`), §9 (English code/docs, bilingual UI), §10 (no framework/CDN, no Git actions).

## 2. Current state (Rev. 87 baseline, measured)

- `docker-compose.yml`: apps split in `cinehaus-dev` — `public-web` :8081 (`public`),
  `admin-suite` :8098 (`admin`), `pos-kiosk` :8099 (`pos`), `cinema-control` :8100
  (`control`), `core-api` :8097 (`api`); Nextcloud :8080, Dolibarr :8092,
  Invoice Ninja :8093, Authentik :9000, LDAP internal.
- Header (`includes/header.php`): account dropdown carried "Mein Konto",
  "Admin-Interface", "Management-Interface"; cinema_control had a minimal
  dark shell without top bar.
- All five apps container healthchecks probed `curl -fsS http://localhost/`
  (route-guard dependent → :8100 stuck `running · unhealthy`).
- No "Mein Konto" employee hub in the Management Center; self-service lived
  only in the public `account` page tabs.
- Employee creation (`controllers/admin_employees.php` `erstelle`) created only
  local DB rows (no LDAP/Dolibarr provisioning).
- No unified launcher; simulation matrix only in the Cinema Control view.

## 3. Vertical slices

| Slice | Content | Files |
|---|---|---|
| S1 | Planning docs + architecture doc | `docs/01_project_topics/08_DevOps_Security_and_Deployment/04_service_naming_and_sso_architecture.md`, this register |
| S2 | Service renaming in compose (comments + labels + healthcheck `/healthz.php`) | `dev_and_test/docker_containers/docker-compose.yml`, `app/healthz.php` |
| S3 | Cinema Website header: single "Management Center" button (new tab), remove old entries | `app/includes/header.php` |
| S4 | Management Center top bar + CSS chain | `app/includes/header.php`, `app/assets/css/management_center.css`, `app/includes/assets.php`, `app/includes/admin_panel_shell.php` |
| S5 | "Mein Konto" hub (tabs: profile, time_tracking, shifts, leave) + schema `UrlaubsAntrag` | `app/pages/my_account.php`, `app/controllers/my_account.php`, `app/views/my_account.php`, `app/views/my_account/_tab_*.php`, `app/includes/employee_self_service.php`, `app/sql/cinehausdb.sql` |
| S6 | Employee provisioning LDAP + Dolibarr | `app/includes/employee_provisioning.php`, `app/controllers/admin_employees.php` |
| S7 | CinemaControlSystem Center rebrand + top bar + back-to-management | `app/views/cinema_control.php`, `app/index.php`, `app/includes/header.php`, `app/includes/admin_nav.php`, compose labels |
| S8 | Unified app launcher (RBAC filtered) | `app/includes/service_launcher.php`, `app/pages/admin_launcher.php`, `app/controllers/admin_launcher.php`, `app/views/admin_launcher.php`, `app/includes/management_nav.php` |
| S9 | Simulation & Test Containers subpage | `app/pages/admin_sim_containers.php`, `app/controllers/admin_sim_containers.php`, `app/views/admin_sim_containers.php` |
| S10 | Routing/RBAC plumbing for all new routes | `app/index.php` (enum + shell routes), `app/includes/app_mode.php`, `app/includes/auth.php` |
| S11 | Completion report + docs sync | `02_COMPLETION_REPORT.md`, architecture doc |

## 4. Decisions (conservative defaults, flagged)

- **SSO cross-service strategy:** reuse the existing HMAC hand-off bridge
  (`includes/sso_bridge.php`, `CINEHAUS_SSO_SECRET`); no new external IdP wiring
  added in this wave — Authentik blueprints stay as-is (Rev. 82/87 baseline).
- **Provisioning is best-effort:** local account is always created; LDAP and
  Dolibarr steps report `ok/error` and are audited, never blocking.
- **Sim container lifecycle:** the Docker proxy intentionally exposes no
  start/stop endpoints (AGENT.md §4) — the subpage lists/inspects and links to
  the CinemaControlSystem Center / ContainerControl GUI for lifecycle actions.
- **Healthcheck fix:** deterministic `/healthz.php` endpoint instead of relying
  on the router/route-guard chain.
- **Shell outage on the AI workstation:** all runtime gates remain UNVERIFIED
  here; static verification by inspection only (documented in Rev. 83 as well).
