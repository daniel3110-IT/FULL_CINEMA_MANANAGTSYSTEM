# Service Naming, Port Mapping, SSO/LDAP, Provisioning & "Mein Konto" Architecture (Rev. 89)

> **Status:** implemented (Dev/Test) · **Date:** 2026-12-24 · **Scope:** Dev/Test only (AGENTS.md §2e)
> **Wave register:** [`../00_OPEN_TOPICS/Rev89_Service_Renaming_UI_Refactoring/00_EXECUTION_PLAN.md`](../00_OPEN_TOPICS/Rev89_Service_Renaming_UI_Refactoring/00_EXECUTION_PLAN.md)

## 1. Service naming convention (Rev. 89)

| Display name (canonical) | Former label | Container | Port | `CINEHAUS_APP_MODE` |
|---|---|---|---|---|
| **Cinema Website** | "Public Web (apps split)" / "Customer website + customer login" | `cinehaus-public-web` | `127.0.0.1:8081` | `public` |
| **Management Center** | "Admin Suite (apps split)" | `cinehaus-admin-suite` | `127.0.0.1:8098` | `admin` |
| **POS Kiosk** | "POS Kiosk (apps split)" | `cinehaus-pos-kiosk` | `127.0.0.1:8099` | `pos` |
| **CinemaControlSystem Center** | "CinemaControl Web Shell" / "Cinema Control Center" | `cinehaus-cinema-control` | `127.0.0.1:8100` | `control` |
| Core API | — | `cinehaus-core-api` | `127.0.0.1:8097` | `api` |
| Nextcloud 35 | — | `cinehaus-nextcloud` | `127.0.0.1:8080` | external (profile `nextcloud`) |
| Dolibarr ERP/CRM | — | `cinehaus-dolibarr` | `127.0.0.1:8092` | external (profile `erp`) |
| Invoice Ninja | — | `cinehaus-invoice-ninja` | `127.0.0.1:8093` | external (profile `erp`) |
| Authentik IdP | — | `cinehaus-authentik-server` | `127.0.0.1:9000` | external (profile `sso`) |
| OpenLDAP | — | `cinehaus-ldap` | internal `ldap:389` | core identity (un-gated) |

Display names are also carried as Docker labels
(`de.cinehaus.service.name`) in `dev_and_test/docker_containers/docker-compose.yml`.

## 2. SSO / LDAP authentication flow

1. **Centralized login** happens exclusively on the **Cinema Website (:8081)** —
   single credential form (no separate SSO button, Rev. 87), `auth.php` +
   `includes/auth_ldap.php`; local accounts fall back to `password_verify()`.
2. **OpenLDAP** (`ou=people,dc=cinehaus,dc=local`) is the identity source:
   `uid=<user>` entries, role groups under `ou=roles`, departments under
   `ou=departments` (two-tier DIT, Rev. 85/87 group lookup fix).
3. **Authentik** (profile `sso`) consumes the same LDAP source and exposes
   OIDC providers (`cinehaus-web`, `cinehaus-nextcloud`); blueprints live in
   `dev_and_test/docker_containers/authentik/blueprints/`.
4. **Cross-service hand-off** — `includes/sso_bridge.php` issues HMAC-SHA256
   signed hand-off tokens (`CINEHAUS_SSO_SECRET`, TTL `CINEHAUS_SSO_TTL`,
   default 120 s): `?seite=sso&aktion=token|weiter|einloesen|logout`
   (`controllers/sso.php`). Nextcloud uses the same credentials via LDAP.
5. **Per-container session cookies** (`CINEHAUSSESS_PUBLIC`, `_ADMIN`, `_POS`,
   `_CONTROL`) isolate the split stack; the hand-off token bridges the session
   between containers without a second login prompt.
   **Rev. 89 seamless container SSO:** `sso_container_url()` (sso_bridge.php)
   mints `aud=container` redeem URLs (`{base}/index.php?seite=sso&aktion=einloesen&token=…`)
   used by the "Management Center" button, the Management Center
   "Zurück zur Cinema Website" link, the CinemaControlSystem Center
   "Zurück zum Management Center" link and the app launcher cards (same-stack
   containers, LDAP accounts only; falls back to the plain URL otherwise).
   `sso` + `sso_callback` are now in the **public allowlist** (Authentik
   redirect URI `http://localhost:8081/?seite=sso_callback`), and the
   redeem/logout/OIDC-callback redirects use `modus_start_route()` so the
   landing route is valid inside every container (`home` would 404 on
   admin/pos/control).
6. **super_admin**: `uid=super_admin,ou=people,dc=cinehaus,dc=local`,
   `super_admin@cinehaus.local`, role `mgmt` (global-admin short-circuit in
   `hat_recht()` — full access across all services and "Mein CineClub").

## 3. OpenLDAP ↔ Dolibarr employee provisioning & profile sync

**Provisioning pipeline** (`app/includes/employee_provisioning.php`, Rev. 89)
runs when an admin creates a new employee in the Management Center
(`controllers/admin_employees.php` → action `erstelle`):

1. Local DB: `Benutzer` + `Mitarbeiter` (+ `MitarbeiterRolle` 1..n roles) — always.
2. **OpenLDAP**: `LdapClient::kontoAnlegen()` creates
   `uid=<user>,ou=people,dc=cinehaus,dc=local` with `{SSHA}` password and adds
   the group membership (`super_admin` / `staff_member`) for Authentik SSO.
3. **Dolibarr**: `provisioning_dolibarr_employee()` POSTs
   `/api/index.php/users` (`DOLAPIKEY` auth via `includes/erp_client.php`,
   flag `erp_dolibarr`).
4. Every step is best-effort, returns `['ok'=>bool,'error'=>string]`, never
   throws; results are audited (`mitarbeiter_provisioning`).

**Profile sync** ("Mein Konto" → Profile & Identity):
contact e-mail and password changes write the local `Benutzer` row and are
pushed to OpenLDAP (`findePerson` → `kontoAktualisieren` / `passwortSetzen`).
Dolibarr keeps the personnel/employee file (sync via ERP client).

## 4. "Mein Konto" HR self-service modules (Management Center)

Route `?seite=my_account` (admin-mode allowlist; `requireRolle('mitarbeiter')`).
Extensible tab registry `ess_tabs()` (`app/includes/employee_self_service.php`):

| Tab | Module | Backing store |
|---|---|---|
| `profile` | Profile & Identity — master data, password/security, roles/permissions | `Benutzer` + OpenLDAP sync |
| `time_tracking` | Zeiterfassung — clock in/out, breaks, daily/monthly hours | `MitarbeiterZeiterfassung` + `ZeiterfassungPause` (Rev. 73/80 helpers) |
| `shifts` | Dienstplan / Schichtplan — personal shifts, zones, status | `Schicht` (Rev. 83/84) |
| `leave` | Urlaub & Abwesenheiten — balance + leave/sick-day requests + cancel own pending request (`urlaub_stornieren`) | `UrlaubsAntrag` (Rev. 89), entitlement `urlaub_tage_jahr` (default 30) |

**Plugin/tab extension:** append a key to `ess_tabs()` and add the matching
partial `app/views/my_account/_tab_<key>.php` (e.g. payslips, notices,
training) — no layout change needed.

## 5. RBAC structure

- Hierarchy `kunde` ⊂ `mitarbeiter` ⊂ `mgmt` (`hat_rolle()`), global-admin
  short-circuit for `mgmt` (super_admin).
- Permission map `seiten_recht_map()` (`includes/auth.php`) — central
  `route_guard()` before any output; unknown `admin_*` routes are fail-closed.
- Rev. 89 additions: `my_account => account.self`,
  `admin_launcher => launcher.use`, `admin_sim_containers => containers.manage`.
- Sidebar filter (`admin_panel_shell.php`): `my_account` and `admin_launcher`
  are visible for every staff member; `admin_sim_containers` only for mgmt /
  holders of `containers.manage` (super_admin + authorised admin roles).
- `route_guard()` exempts `admin_launcher` for staff (self-service; the entries
  stay permission-filtered); `my_account` is not an `admin_*` route and is
  guarded by `requireRolle('mitarbeiter')` in its controller.
- Launcher entries are permission-filtered via `service_launcher_sichtbar()`
  (POS `pos.use`, CinemaControlSystem `cinema_control`, Nextcloud
  `nextcloud.use`, Dolibarr/Invoice Ninja `erp.manage`).

## 6. UI specifications (design-system parity)

- **Cinema Website (:8081)** — logged-in staff see a single **"Management
  Center"** button in the header (opens `http://localhost:8098/` in a **new
  tab**); the former "Admin Interface" / "Management Interface" / staff
  "Mein Konto" dropdown entries are removed. Customers keep "Mein Konto".
- **Management Center (:8098)** — slim top bar: Cinema logo top-left; top-right
  DE/EN language switch, user/login status, **"Zurück zur Cinema Website"**
  (`http://localhost:8081/`). The panel shell back link also targets :8081.
- **CinemaControlSystem Center (:8100)** — top bar with logo, DE/EN switch,
  login status and **"Zurück zum Management Center"** (`http://localhost:8098/`);
  page title "CinemaControlSystem Center".
- **Management Center ↔ Nextcloud cross-links (Rev. 89):** role-based deep-links
  (Kalender/Plan, Mail, Tasks, Notes/Docs, Deck, Talk, Kontakte) via
  `externe_portale_katalog()` — per-entry `permission` gate (Deck =
  `management.view`, Talk = `talk.use`, rest = all LDAP staff; mgmt sees all).
  Surfaces: "Externe Portale" page, the Services & Launcher page
  (`admin_launcher`, LDAP staff only) and a "Nextcloud" quick-switch button in
  the Management Center top bar (LDAP staff, new window). Every cross-link
  opens in a **new window/tab**.
- Shared design DNA: the same `--ch-*` token chain
  (`css_links()` in `includes/assets.php`), extended by
  `app/assets/css/management_center.css` (top bars, `ess-*` tabs, `svc-*`
  launcher cards, `sim-table`).
- **Healthcheck fix (:8100):** all five apps containers now probe
  `http://localhost/healthz.php` — a router-independent 200 endpoint
  (`app/healthz.php`), replacing the route-guard-dependent `/` probe.

## 7. Acceptance commands (host stack up)

```bash
cd dev_and_test/docker_containers && docker compose config -q     # interpolation clean
docker compose --profile sso up -d --build
docker compose ps                                                  # 5 apps + ldap + authentik healthy
curl -I http://localhost:8081/   # 200 Cinema Website
curl -I http://localhost:8098/   # 200 Management Center
curl -I http://localhost:8099/   # 200 POS Kiosk
curl -I http://localhost:8100/   # 200 CinemaControlSystem Center (now healthy)
curl -fsS http://localhost:8100/healthz.php                        # ok
php -l app/includes/header.php && php -l app/controllers/my_account.php
python3 dev_and_test/tools_dev/code_audit.py                       # exit 0
```
