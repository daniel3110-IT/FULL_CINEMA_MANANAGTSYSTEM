# Rev. 89 — Completion Report

Date: 2026-12-24 · Status: **code landed (static verification only — shell outage)** · Dev/Test only

## 1. Files changed / created

### Created
| File | Purpose |
|---|---|
| `app/healthz.php` | router-independent 200 healthcheck endpoint (fixes :8100 unhealthy) |
| `app/assets/css/management_center.css` | top-bar styles, `ess-*` tabs, `svc-*` launcher cards, `sim-table` |
| `app/includes/employee_self_service.php` | "Mein Konto" helpers: tabs registry, leave requests/summary, shifts, time summary |
| `app/includes/employee_provisioning.php` | OpenLDAP + Dolibarr employee provisioning pipeline (best effort) |
| `app/includes/service_launcher.php` | RBAC-filtered app launcher registry |
| `app/pages/my_account.php` · `app/controllers/my_account.php` · `app/views/my_account.php` | "Mein Konto" hub (route `my_account`) |
| `app/views/my_account/_tab_profile.php` · `_tab_time_tracking.php` · `_tab_shifts.php` · `_tab_leave.php` | modular tab partials |
| `app/pages/admin_launcher.php` · `app/controllers/admin_launcher.php` · `app/views/admin_launcher.php` | Services & Launcher page |
| `app/pages/admin_sim_containers.php` · `app/controllers/admin_sim_containers.php` · `app/views/admin_sim_containers.php` | Simulation & Test Containers subpage |
| `docs/01_project_topics/08_DevOps_Security_and_Deployment/04_service_naming_and_sso_architecture.md` | architecture reference |
| `docs/01_project_topics/00_OPEN_TOPICS/Rev89_Service_Renaming_UI_Refactoring/*` | wave register (this set) |

### Modified
| File | Change |
|---|---|
| `app/includes/header.php` | Public: single "Management Center" button (staff, new tab :8098), old Admin/Management dropdown entries removed, "Mein Konto" customer-only; Management Center slim top bar (admin mode); CinemaControlSystem Center top bar (logo, DE/EN, login status, back button) |
| `app/index.php` | enum cases `MyAccount`, `AdminLauncher`, `AdminSimContainers` + titles; `CinemaControl` title → "CinemaControlSystem Center"; shell routes +3 |
| `app/includes/app_mode.php` | `my_account` added to admin allowlist; naming comments (Cinema Website / Management Center / CinemaControlSystem Center) |
| `app/includes/auth.php` | `seiten_recht_map`: `my_account => account.self`, `admin_launcher => launcher.use`, `admin_sim_containers => containers.manage` |
| `app/includes/admin_panel_shell.php` | sidebar filter (my_account + admin_launcher staff-free), panel name "Management Center", back link → :8081 |
| `app/includes/management_nav.php` | Start group: Mein Konto + Services & Launcher; new group "Entwicklung & Simulation" → Simulation & Test-Container; label "Management Center" |
| `app/includes/admin_nav.php` | CinemaControl label → "CinemaControlSystem Center" |
| `app/views/cinema_control.php` | heading → "CinemaControlSystem Center" |
| `app/includes/assets.php` | `management_center.css` added to the stylesheet chain |
| `app/controllers/admin_employees.php` | `erstelle` now runs `provisioning_employee()` (LDAP + Dolibarr, audited) |
| `app/sql/cinehausdb.sql` | guarded `CREATE TABLE IF NOT EXISTS UrlaubsAntrag` + `urlaub_tage_jahr` config seed (Rev. 89 block at EOF) |
| `dev_and_test/docker_containers/docker-compose.yml` | naming comments, `de.cinehaus.service.name` labels (5 services), healthchecks → `/healthz.php` |

## 2. Verification reality (honesty rule)

- The AI workstation shell is unavailable (documented Rev. 83 outage); every
  command below is **UNVERIFIED here** — run on the Dev host:
```bash
php -l app/index.php app/includes/header.php app/includes/app_mode.php \
       app/includes/auth.php app/controllers/my_account.php \
       app/includes/employee_self_service.php app/includes/employee_provisioning.php \
       app/includes/service_launcher.php app/controllers/admin_launcher.php \
       app/controllers/admin_sim_containers.php
bash dev_and_test/tests/quality_gate.sh
cd dev_and_test/docker_containers && docker compose config -q
docker compose --profile sso up -d --build && docker compose ps
curl -I http://localhost:8081/ ; curl -I http://localhost:8098/ ; curl -I http://localhost:8100/
curl -fsS http://localhost:8100/healthz.php
# DB: sudo mariadb -u root < app/sql/cinehausdb.sql   (adds UrlaubsAntrag)
```

## 3. Manual UI checklist (host stack up)

1. Log in as staff on http://localhost:8081/ → header shows single
   "Management Center" button (top-level, opens :8098 in a new tab); no
   "Admin Interface" / "Management Interface" entries in the account dropdown.
2. http://localhost:8098/ → slim top bar: logo left; DE/EN, user chip,
   "Zurück zur Cinema Website" right.
3. Management Center → Mein Konto → 4 tabs (Profil, Zeiterfassung, Dienstplan,
   Urlaub) render; clock-in/out works; leave request persists (table present).
4. Management Center → Personalverwaltung → create employee → success list
   shows OpenLDAP/Dolibarr provisioning state; LDAP entry + Dolibarr user exist.
5. Management Center → Services & Launcher → cards filtered by permission.
6. Management Center → Simulation & Test-Container → visible only for mgmt
   (super_admin); matrix + inspect links + CinemaControlSystem link.
7. http://localhost:8100/ → CinemaControlSystem Center title/top bar;
   "Zurück zum Management Center" present; `docker compose ps` → healthy.

## 4. Open items / notes

- **UNVERIFIED:** runtime gates (php -l, quality_gate, compose config, HTTP
  smokes, DB schema import) — shell outage on the AI workstation.
- LDAP group names used during provisioning (`super_admin`, `staff_member`) must
  exist in the rendered LDIF (`ou=roles`); adjust in
  `app/includes/employee_provisioning.php` if the DIT naming differs.
- Dolibarr `POST /api/index.php/users` requires `DOLAPIKEY` in `.env`
  (Home → Setup → API/Web services on the Dolibarr instance).
- Cross-service SSO relies on the existing HMAC hand-off bridge + Authentik
  OIDC blueprints (Rev. 72/82/87); no new IdP wiring in this wave.
- `urlaub_tage_jahr` default 30 days (Konfiguration); per-employee entitlements
  can be added in a follow-up slice.

---

## 5. Extension addendum (Rev. 89 — seamless SSO & self-service follow-up)

| Area | Change | Files |
|---|---|---|
| Public allowlist SSO gap | `sso` + `sso_callback` added to the `public` allowlist — Authentik redirect URI `http://localhost:8081/?seite=sso_callback` and hand-off redemption now work on the Cinema Website | `app/includes/app_mode.php` |
| Cross-container hand-off helper | `sso_container_url($base, $userId, $email)` — signed `aud=container` redeem URL, plain-URL fallback (`signed HMAC`, existing `CINEHAUS_SSO_SECRET`) | `app/includes/sso_bridge.php` |
| Container-aware SSO redirects | `einloesen` / `logout` (`controllers/sso.php`) and the Authentik callback fallback (`controllers/sso_callback.php`) redirect via `modus_start_route()` instead of hard `home` (would 404 on admin/pos/control) | `app/controllers/sso.php`, `app/controllers/sso_callback.php` |
| Seamless navigation | "Management Center" button (Cinema Website), "Zurück zur Cinema Website" (Management Center top bar), "Zurück zum Management Center" (CinemaControlSystem Center top bar) carry the SSO hand-off for LDAP accounts | `app/includes/header.php` |
| Launcher deep-links | Same-stack container cards (Cinema Website, POS Kiosk, CinemaControlSystem Center) are upgraded to signed hand-off URLs (`sso` flag in the registry) | `app/includes/service_launcher.php` |
| Staff launcher access | `route_guard()` exempts `admin_launcher` for staff (entries remain permission-filtered; controller guards with `requireRolle`) | `app/includes/auth.php` |
| Leave cancellation | `ess_leave_cancel()` + `urlaub_stornieren` action + cancel button for pending requests in the leave tab | `employee_self_service.php`, `controllers/my_account.php`, `_tab_leave.php` |
| Nextcloud cross-links (role-based) | Management Center ↔ Nextcloud deep-links (Kalender/Plan, Mail, Tasks, Notes/Docs, Deck, Talk, Kontakte) with per-entry RBAC gates (`permission` in `externe_portale_katalog()`; Deck = `management.view`, Talk = `talk.use`, rest = all LDAP staff). Shown in "Externe Portale" and the Services & Launcher page; every link opens in a **new window/tab**. Management Center top bar adds a "Nextcloud" quick-switch button for LDAP staff (new window). | `app/includes/externe_portale.php`, `controllers/admin_launcher.php`, `views/admin_launcher.php`, `views/admin_portale.php`, `app/includes/header.php` |

Verification unchanged: **UNVERIFIED** runtime gates (shell outage); static
re-read of every edited region done. Additional manual check: log in on :8081
as an LDAP staff account → click "Management Center" → :8098 opens already
authenticated; "Zurück zur Cinema Website" returns authenticated as well.
