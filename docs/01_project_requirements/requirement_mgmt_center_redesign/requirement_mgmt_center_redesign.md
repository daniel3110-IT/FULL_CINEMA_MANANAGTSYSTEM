# Requirement: Management Center Redesign & SSO Unification (Rev. 92)

**Status:** Implemented & verified live (2026-12-25) · **Slice:** Rev. 92

## 0. Verification results (live dev stack)

- `php -l` clean on all 12 touched PHP files; `code_audit.py` exit 0.
- Guest `:8098/` → `302 index.php?seite=login&rolle=mitarbeiter`;
  `?seite=admin_schedule` → `302 …&redirect=admin_schedule`.
- Login screen renders `ch-login--mc`, "Mitarbeiter-Anmeldung", Management Center badge.
- super_admin (LDAP) login → `302 ?seite=management`; dashboard shows
  Dashboard & Start · Programmierung & Zeitplan · Vertrieb & Kasse ·
  Admin Interface · Services & Launcher, KPI section "Kennzahlen auf einen Blick",
  "Schnellzugriff", role badge "Super Admin".
- RBAC: super_admin `admin_system=200`; emp001 (mitarbeiter) `admin_system=403`,
  `admin_users=403`, no Admin Interface group rendered.
- Launcher: "Interne Dienste & Apps" + "Externe Systeme & Portale"; POS link
  carries `?seite=sso&aktion=einloesen&token=…`.
- Seamless SSO: redeem on `:8099` → `302 admin_pos` + `CINEHAUSSESS_POS` cookie
  (`admin_pos=200`); redeem on `:8100` → `302 cinema_control` (`200`) — no second prompt.
- Dev SSO activated: `"sso": true` in `integrations.json` + `CINEHAUS_SSO_SECRET`
  in `dev_and_test/docker_containers/.env`; 5 split-stack containers recreated.

## 1. Context

Refactoring and extension of the Management Center (Admin Suite container,
`:8098`, split-stack architecture) inside FULL_CINEMA_MANANAGTSYSTEM.

## 2. Scope

1. **Unauthenticated entry (:8098)** — replace the raw 403 error wall with a
   dedicated CineHouse Management Center employee login screen (first view
   when logged out).
2. **Redesign / Re-UI** — unify Management-Interface and Admin Interface in
   the Management Center: top navigation bar, collapsible permission-aware
   sidebar, actionable dashboard.
3. **Services & Launcher** — card-based grid split into Internal Services /
   Apps and External Systems & Portals, built on the modular registry
   (`app/includes/service_launcher.php`).
4. **Strict code separation (split-stack)** — Management Center (:8098),
   Public Web (:8081), POS Kiosk (:8099), CinemaControl Web Shell (:8100).
5. **OpenLDAP (IAM) + Authentik SSO audit & fix** — seamless SSO hand-off
   across containers; documented in `sso_audit_report.md`.

## 3. Acceptance criteria (implemented)

| # | Criterion |
|---|---|
| 1 | Guest visits `:8098` → redirected to `?seite=login&rolle=mitarbeiter` (employee login screen) |
| 2 | Login screen shows CineHouse logo + Management Center badge, "Mitarbeiter-Anmeldung", e-mail/username + password fields, "Anmelden", "Zurück zur Cinema Website" |
| 3 | Successful login → redirect to the redesigned Management Center workspace |
| 4 | Sidebar groups: Dashboard & Start · Programmierung & Zeitplan · Vertrieb & Kasse · Admin Interface · Services & Launcher (+ existing groups) |
| 5 | RBAC visibility: only authorized groups/items rendered; route_guard enforces server-side |
| 6 | Dashboard: KPI quick-stats, task list, quick-access widgets |
| 7 | Launcher: Internal Services & Apps / External Systems & Portals card sections |
| 8 | Top bar: brand, language switcher, role badge + profile/logout dropdown, command palette trigger, back-to-website |
| 9 | SSO: LDAP login on one container carries over via signed hand-off token to POS Kiosk / CinemaControl / Cinema Website (no second prompt) |
| 10 | No regressions: monolith RBAC matrix unchanged (guest 403s stay in `all` mode) |

## 4. Files touched (Rev. 92)

| File | Change |
|---|---|
| `app/includes/auth.php` | `route_guard()`: guest → employee login redirect in admin mode; Admin Interface gate now RBAC (webadmin OR mgmt OR mapped permission) |
| `app/views/login.php` | Management Center employee login screen variant (`.ch-login--mc`) |
| `app/includes/management_nav.php` | New groups (Dashboard & Start, Programmierung & Zeitplan, Vertrieb & Kasse, Admin Interface, Services & Launcher) |
| `app/includes/admin_panel_shell.php` | Sidebar heading + live filter input, palette trigger listener, missing panel titles |
| `app/includes/header.php` | MC top bar: role indicator, profile/logout dropdown, command-palette trigger |
| `app/controllers/management.php` | KPI quick-stats + permission-filtered quick-access widgets |
| `app/views/management.php` | Dashboard grid layout (KPIs, tasks, widgets) |
| `app/includes/service_launcher.php` | `gruppe` (internal/external) per registry entry |
| `app/controllers/admin_launcher.php` | Split entries into internal/external sections |
| `app/views/admin_launcher.php` | Two-section card grid |
| `app/controllers/sso.php`, `app/controllers/sso_callback.php` | Kiosk flag parity for POS container on SSO redeem |
| `app/assets/css/management_center.css` | Login screen, sidebar, dashboard widget, launcher styles |
| `docs/01_project_requirements/requirement_mgmt_center_redesign/sso_audit_report.md` | Verified SSO flow + troubleshooting |

## 5. Acceptance commands

```bash
php -l app/includes/auth.php
bash dev_and_test/tests/e2e_rbac.sh http://localhost:8081     # monolith unchanged
# admin container: guest on :8098 -> 302 to ?seite=login&rolle=mitarbeiter
curl -si http://localhost:8098/ | head -5
```
