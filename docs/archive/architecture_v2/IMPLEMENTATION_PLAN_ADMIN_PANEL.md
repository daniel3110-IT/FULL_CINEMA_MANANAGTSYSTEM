# Implementation Plan — Admin Panel Refactor (Rev. 41)

Status: approved for execution (Phase 2 deliverable).
Scope: `admin_panel` layout, removal of obsolete admin pages/sections, read-only
container status page, OpenLDAP SSO verification, documentation update.

## 1. Goals
- Move the grouped admin navigation (`ch-adminnav` in `includes/header.php`) into
  `pages/admin_panel.php`; remove the separate bar incl. its CSS.
- `admin_panel` fills the viewport below the top navigation (100 % width).
- Remove `admin_docker`, `admin_ldap` and the System "Simulationen" section.
- New read-only page `admin_containers` for the dev/simulation targets.
- Container control only via CLI / CINEHAUS Control Center (no web actions).
- Verify/document SSO: Website (LDAP first), Nextcloud (`user_ldap`)
  (Rev. 49: Mailcow entfernt).

## 2. Architecture Changes
- `app/includes/admin_nav.php`: single source for the grouped admin navigation
  (route => [label, icon]); consumed by `admin_panel`.
- Router: drop `Seite::AdminDocker`; add `Seite::AdminContainers =
  'admin_containers'` (+ title).
- `dev_and_test/tools_dev/docker_proxy.py`: strictly read-only. New `GET /containers`; remove
  `POST /action`, `/up`, `/down`; `docker_client.php` mirrors this.
- No PHP → Docker socket; the page uses the token-protected host proxy and
  degrades to "unknown" when it is offline.

## 3. UI/UX Layout Refactoring
- `header.php`: `main` gets `ch-container--full` for `admin_panel` and
  `admin_containers`; remove the `ch-adminnav` block (Z. 182–258).
- `layout.css`: `.ch-container--full { width:100%; max-width:none; ... }`.
- `cinehaus.css`: `.ch-panel-layout` full height (`min-height: calc(100dvh -
  12rem)`), 280px sticky nav, panel topbar styles; drop `.ch-adminnav__switch`.
- `components.css`: remove all `.ch-adminnav*` rules (two blocks).
- `admin_panel.php`: topbar ("← Zur Website", mode badge), full navigation from
  the shared include, search + KPIs unchanged; active state per route.
- Account chip "Verwaltung" links to `admin_panel`.

## 4. Removal List
| Object | Action |
|---|---|
| `app/pages/admin_docker.php` | delete |
| `Seite::AdminDocker` + title | remove |
| `app/pages/admin_ldap.php` | delete (was not routed → link 404) |
| header/panel links to both pages | remove |
| `admin_system.php`: `SIM_*`, `simulation_*`, POST handlers `simulation_toggle|start|stop`, UI `<details>`, `$simAktiv`, `sim_meldung` | remove |
| Payment copy "(Abschnitt Simulationen unten)" | replace with CLI/Control Center hint |
| `docker_proxy.py` POST endpoints; `DockerProxyClient::action()/up()` | remove |
| `dev_and_test/tools_dev/code_audit.py` globs; `dev_and_test/tests/rbac_matrix.csv` | update |

## 5. New Subpage: Container Status (Dev / Simulation)
- Route `?seite=admin_containers`, `requireRolle('mgmt')`, title
  "Verwaltung: Container-Status (Dev)".
- Mode: badge "Dev/Simulation"; nav entry only when `KINO_DEBUG=1`; direct
  access in production shows a notice.
- Rows: Payment Simulation (3 containers), Mail Simulation, OpenLDAP,
  phpLDAPadmin, Nextcloud, Collabora, Coturn (Rev. 49: Mailcow entfernt).
- States: Running / Stopped / Unhealthy / Not found / Partial / Unknown.
- Data: `GET /containers` on `dev_and_test/tools_dev/docker_proxy.py`
  (`docker ps -a --format json` + name mapping).
- Strictly read-only: one "Status aktualisieren" link, no forms/actions/logs.

## 6. SSO / OpenLDAP Verification
Website:
- `ldapwhoami` with `cn=svc_webapp,ou=services,…` (`LDAP_BIND_PASS`) → DN.
- LDAP search rights: `05_acl.ldif.tpl` grants svc_webapp write and
  svc_nextcloud read (osixia default was `by * none`).
- Login `david.krause` (admins group) → JIT `AuthQuelle='ldap'`, role `mgmt`;
  `lena.bergmann` → `mitarbeiter`.
Nextcloud:
- `bash dev_and_test/docker_containers/bin/nc-provision.sh`; `occ ldap:test-config s01`;
  LDAP login; admin mirror + groupfolders.
Rev. 49: Mailcow (externe IdP-/Mailbox-Anbindung) wurde komplett entfernt.

## 7. Testing Plan
- `php -l` changed pages/includes; `bash -n` scripts; `py_compile` proxy.
- `python3 dev_and_test/tools_dev/code_audit.py` = 0; `docker compose config -q`.
- Proxy: 401 without token; `/containers` returns the target list; `POST /action` 404/405.
- UI: admin_panel full width, no bottom bar, all links; containers page;
  `admin_docker`/`admin_ldap` → 404; System without simulation section.
- Regression: `dev_and_test/tests/smoke.sh`, `dev_and_test/tests/e2e_rev23.sh`, `dev_and_test/tests/e2e_rbac.sh`
  (updated matrix).
- SSO checklist §6 (Rev. 49: ohne Mailcow).

## 8. Documentation (Phase 4)
README, AGENT.md, docs/README.md, admin_panel_planning.md,
06_integration_decoupling_rev39.md, DESIGN_SYSTEM.md, SYSTEM_INFRASTRUCTURE.md,
docs/archive/flach/{CHANGELOG_AND_MIGRATION,REQUIREMENTS_AND_ARCHITECTURE,
API_SPECIFICATION,TOOLS_GUIDE}.md, dev_and_test/tools_dev/TOOLS_GUIDE.md, test_credentials.md,
current_state.md (3u). Historical docs stay dated, get a "removed in Rev. 41"
note where they describe the old pages.

## 9. Risks / Rollback
- Proxy write endpoints removed (breaking for external clients; none in repo).
- `admin_ldap` removal safe (`LdapClient`/`auth_ldap` stay).
- Full-width scoped to panel routes.
Rollback: revert this commit; no schema changes, no data migration.
