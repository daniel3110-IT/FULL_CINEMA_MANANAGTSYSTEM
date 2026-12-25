# Analysis — Management Center Redesign & SSO Unification (Rev. 92)

## 1. Activated roles & skills (TEMPLATE LIBRARY)

| Role / Skill | Source | Reason |
|---|---|---|
| Senior Software Engineer | `roles/engineering/senior-software-engineer.md` | PHP controller/view/auth changes |
| Senior UI/UX Designer | `roles/design-ux/senior-ui-ux-designer.md` | Login screen, sidebar, dashboard, launcher UI |
| Senior System Engineer | `roles/engineering/senior-system-engineer.md` | SSO / session cookie / container audit |
| Senior Coordinator | `roles/strategy-management/senior-coordinator.md` | T3 cross-role orchestration |

Workflow: `workflows/05-vertical-slice-protocol.md` (Analyze → Specify → Plan →
Implement → Unit/Integration/UI verify → Regression check).

## 2. Blast radius (key files, state before Rev. 92)

- `app/index.php` — enum `Seite` router; `route_guard($roh)` runs before layout.
- `app/includes/auth.php` — `route_guard()`: admin routes need `mgmt` or mapped
  permission; `webadmin_seiten()` (ADR-Rev83-02) was hard-gated to the single
  local `cinewebadmin` account.
- `app/includes/management_nav.php` / `admin_nav.php` — separate sidebars;
  `admin_panel_shell.php` derives route ownership from `management_nav.php`.
- `app/views/login.php` — account-type toggle (Kunde / Mitarbeiter), no
  Management Center branding.
- `app/includes/service_launcher.php` — flat RBAC list with SSO hand-off URLs.
- `app/includes/sso_bridge.php` — signed HMAC hand-off tokens
  (`sso_container_url()`), TTL 30–600 s (default 120).
- `dev_and_test/docker_containers/docker-compose.yml` — split stack containers
  admin-suite :8098, public-web :8081, pos-kiosk :8099, cinema-control :8100.

### Problem 1 — 403 wall on :8098
Bare `:8098` resolves to `modus_start_route()` → `management` for non-webadmin,
then `controllers/management.php` `requireRolle('mitarbeiter')` aborts inside
the buffered shell with a raw 403 (`Zugriff verweigert`). Guests never reach
the login form.

### Problem 2 — cluttered layout / missing Admin Interface
- Sidebar had no Admin Interface group in the Management Center.
- `webadmin_seiten()` blocked `mgmt` LDAP admins from admin_* routes.
- Dashboard showed only "Was ist jetzt zu tun?" + AI tool; no KPIs/widgets.

### Problem 3 — SSO gaps
- Cross-container hand-off (LDAP only) existed via `sso_container_url()` and is
  redeemed by `?seite=sso&aktion=einloesen` (`controllers/sso.php`).
- POS container kiosk flag (`$_SESSION['kiosk']`) was only set on the direct
  login path — an SSO hand-off into :8099 produced a non-kiosk session.

## 3. Decisions (Rev. 92)

1. **Guest redirect only in admin container mode** (`app_modus() === 'admin'`):
   monolith (`all`) keeps its 403 responses so `rbac_matrix.csv` / `e2e_rbac.sh`
   stay green. Login redirects to `?seite=login&rolle=mitarbeiter[&redirect=…]`.
2. **Admin Interface follows RBAC** — revises ADR-Rev83-02: `ist_webadmin()`
   keeps full access, `mgmt` (global admin) and holders of the mapped
   permission (`seiten_recht_map()`) are admitted; all others fail closed (403).
   Sidebar visibility mirrors the same rule (shell filter + `hat_recht()`).
3. **Unified sidebar**: admin modules moved from `admin_nav.php` into
   `management_nav.php` → the panel shell swaps to the Management Center
   sidebar for every former admin route (`$istMgmtBereich` = true).
4. **No shared cookie domain** — per-container session names
   (`CINEHAUSSESS_ADMIN` etc.) stay isolated; seamless SSO uses the signed
   hand-off token (documented in `sso_audit_report.md`).
5. **No schema changes, no new dependencies, no build step.**

## 4. Known limits / follow-ups

- No dedicated "Audit Logs" viewer route exists in the codebase
  (`seiten_recht_map()` has no audit route); the Admin Interface group lists
  all existing admin modules. A viewer would be a separate slice.
- Local (non-LDAP) accounts are not admitted by the SSO token redeem
  (`controllers/sso.php` requires `auth_source = 'ldap'`); this is deliberate —
  local break-glass accounts authenticate directly.
- Nextcloud SSO requires the Nextcloud-side handoff consumer
  (`CINEHAUS_SSO_HANDOFF_URL`) / OIDC app — see `sso_audit_report.md`.

## 5. Acceptance commands

```bash
php -l app/includes/auth.php
php -l app/views/login.php
php -l app/includes/management_nav.php
php -l app/includes/admin_panel_shell.php
php -l app/includes/header.php
php -l app/controllers/management.php
php -l app/views/management.php
php -l app/includes/service_launcher.php
php -l app/controllers/admin_launcher.php
php -l app/views/admin_launcher.php
python3 dev_and_test/tools_dev/code_audit.py       # repo style/secret gate (exit 0)
bash dev_and_test/tests/e2e_rbac.sh http://localhost:8081
curl -si http://localhost:8098/ | head -3          # 302 → ?seite=login&rolle=mitarbeiter
```
