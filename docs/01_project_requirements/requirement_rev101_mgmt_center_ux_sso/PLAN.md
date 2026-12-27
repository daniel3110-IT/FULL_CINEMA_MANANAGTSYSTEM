# PLAN — Rev. 101: Management Center UX, Employee Profile, Collapsible Program, Authentik SSO Fix

> Requirement slice for FULL_CINEMA_MANANAGTSYSTEM (Tier 3 multi-service stack).
> Activated roles (template library): `design-ux/senior-ui-ux-designer`,
> `engineering/senior-frontend-engineer`, `engineering/senior-backend-engineer`,
> `architecture/security-architect`, `engineering/sre-disaster-recovery`.
> Skills: `skills/debugging`, `skills/refactor`, `skills/testing`.
> Blueprints: `architecture/rbac-auth`, `architecture/decoupling-core-integrations`,
> `frontend/frontend-architecture`, `language-stacks/php-reference`,
> `security/session-hardening`.

## Scope (4 vertical slices)

| Slice | Task | Type |
|---|---|---|
| S1 | UI navigation & header cleanup ("Management Center" badge removed from top header, stays in sidebar) | Micro fix |
| S2 | Authentik SSO & OIDC discovery fix (discovery fallback, browser-facing issuer, OIDC start endpoint, auto-redirect loop guard, split-stack redirect URIs) | Backend/infra fix |
| S3 | Employee Profile page (`seite=employee_profile`) + top-right header icon | Feature slice |
| S4 | Collapsible & structured program schedule (`seite=program`) | Frontend refactor |

## Analysis (files + blast radius)

### S1 — Header cleanup
- `app/includes/header.php` (Management Center branch, lines 193–254): the
  `ch-badge` "Management Center" next to the logo duplicates the sidebar entry.

### S2 — Authentik SSO / OIDC
- `app/includes/sso_client.php`: `discover()` only tries the configured issuer
  (docker-internal `authentik-server:9000`), drops the curl error text on
  connection failures, and `authorizeUrl()` returns the internal host to the
  browser (unresolvable → broken redirect). `authorizeUrl()` is never called —
  no OIDC login start endpoint exists (`sso_state`/`sso_verifier` are only read
  in `app/controllers/sso_callback.php`).
- `app/includes/sso_config.php`: no `public_issuer` setting.
- `app/controllers/sso.php`: add `aktion=oidc_start`.
- `app/controllers/login.php` + `app/views/login.php`: honour `sso_auto_redirect`
  with a `?local=1` / `sso_fehler=1` escape (no redirect loops); optional SSO
  entry button only when Authentik is active.
- `app/controllers/admin_sso.php` + `app/views/admin_sso.php`: public issuer field.
- `dev_and_test/docker_containers/docker-compose.yml`: pass `CINEHAUS_SSO_ISSUER`,
  `CINEHAUS_SSO_PUBLIC_ISSUER`, client id/secret to the split stack; per-container
  `CINEHAUS_SSO_REDIRECT_URI` (8081/8098/8099/8100).
- `dev_and_test/docker_containers/authentik/blueprints/01_oidc_cinehaus.yaml`:
  allow the split-stack callback URIs.
- `dev_and_test/docker_containers/integrations.json`: `authentik` flag → true.
- `dev_and_test/docker_containers/.env.example`: document `CINEHAUS_SSO_PUBLIC_ISSUER`.

### S3 — Employee Profile
- Route: new enum case `employee_profile` in `app/index.php` (+ alias `profile`),
  registered in `$adminShellRoutes`; permission `account.self` in
  `app/includes/auth.php`; sidebar entry in `app/includes/management_nav.php`;
  staff-free visibility in `app/includes/admin_panel_shell.php`.
- New: `app/pages/employee_profile.php`, `app/controllers/employee_profile.php`,
  `app/views/employee_profile.php` (accordion cards via `ui_accordion.php`).
- Data (server-side truth; employees see only their own `member_id`):
  `members` row, `benutzer_rollen()` + `rechte_laden()`, `vouchers` (member),
  `time_entries`/`time_breaks` (`time_tracking.php`), `shifts` (`ess_shifts`),
  `leave_requests` + `ess_leave_summary()`, LDAP HR attributes
  (`LdapClient::findePerson` → `chemploymentstart`, `chweeklyhours`, …).
- `app/includes/header.php`: profile icon button in the Management Center top
  bar next to the role badge + "Mein Profil" dropdown entry.

### S4 — Collapsible program schedule
- `app/controllers/program.php`: group slots by day → film → hall (`$tagesListe`).
- `app/views/program.php`: replace the flat `ch-grid--filme` grid with
  `<details>` day accordions → film accordions → hall rows with time-slot
  badges; expand/collapse-all buttons; quick-filter script adapted.
- New `app/assets/css/program.css` (+ `css_kette()` in `includes/assets.php`).

## Acceptance criteria

- [x] S1: `?seite=management` header shows logo without the "Management Center"
      badge; sidebar keeps the "Management Center" entry.
- [x] S2: `discover()` tries candidate hosts, reports curl error detail, fails
      fast (2 s connect / 5 s total); `authorizeUrl()` rewrites the internal host
      to the browser-facing issuer; `?seite=sso&aktion=oidc_start` starts the
      PKCE flow; login auto-redirect cannot loop (`?local=1` escape).
- [x] S3: `?seite=employee_profile` renders inside the Management Center shell
      with personal data, roles/permissions, vouchers, time entries/shifts and
      HR/contract metadata; non-mgmt requests are pinned to the own member id;
      header shows the profile icon next to the role badge.
- [x] S4: `?seite=program` renders day/film/hall accordions with expand/collapse
      all controls, time badges and auditorium chips; quick filters still work.
- [x] Gates: `php -l` on every touched PHP file, `bash -n` on touched shell,
      `python3 dev_and_test/tools_dev/code_audit.py` exits 0.

## Acceptance commands

```bash
cd /home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/FULL_CINEMA_MANANAGTSYSTEM
php -l app/index.php app/includes/header.php app/includes/sso_client.php \
       app/includes/sso_config.php app/controllers/sso.php app/controllers/login.php \
       app/views/login.php app/controllers/admin_sso.php app/views/admin_sso.php \
       app/controllers/employee_profile.php app/views/employee_profile.php \
       app/pages/employee_profile.php app/controllers/program.php app/views/program.php \
       app/includes/auth.php app/includes/management_nav.php app/includes/admin_panel_shell.php \
       app/includes/assets.php
python3 dev_and_test/tools_dev/code_audit.py
```

## Assumptions / notes

- No new DB tables/migrations (existing tables + LDAP attributes only).
- "Mein Konto" stays the existing `my_account` self-service hub in the sidebar;
  the new `employee_profile` page is the comprehensive profile view linked from
  the header icon.
- Live Docker verification (Authentik, Nextcloud, Dolibarr, Invoice Ninja) is a
  human-run Dev/Test step (`bin/authentik-provision.sh`,
  `bin/sso-downstream-provision.sh`); this slice ships the code/config fixes.
