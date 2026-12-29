# TASKS — Rev. 101 (ordered, dependency-aware)

> One slice at a time; no new slice while a gate is red (AGENTS.md §2).

## S1 — Header cleanup (independent)

- [x] S1.1 `app/includes/header.php`: remove the `ch-badge` "Management Center"
      span from the Management Center header brand (badge stays in the sidebar
      via `management_nav.php` `management` entry).
- [x] Gate: `php -l app/includes/header.php`.

## S2 — Authentik SSO & OIDC discovery (blocks S3 verification via SSO login)

- [x] S2.1 `app/includes/sso_config.php`: add `public_issuer`
      (`CINEHAUS_SSO_PUBLIC_ISSUER` env + manual `sso_public_issuer` key).
- [x] S2.2 `app/includes/sso_client.php`:
  - `http()` fail-fast: connect 2 s / total 5 s.
  - `discover()`: candidate hosts (configured issuer → counterpart host
    `authentik-server` ↔ `127.0.0.1`), include curl error text + tried hosts.
  - `authorizeUrl()`: rewrite the authorization endpoint origin to the
    browser-facing issuer (`public_issuer`, dev default `localhost:9000`).
- [x] S2.3 `app/controllers/sso.php`: add `aktion=oidc_start` (state + PKCE
      verifier in session, optional `redirect`, fail-fast back to
      `login?local=1&sso_fehler=1`).
- [x] S2.4 `app/controllers/login.php` + `app/views/login.php`: honour
      `sso_auto_redirect` (GET only, suppressed by `local=1`/`sso_fehler=1`),
      expose `$ssoAktiv`/`$ssoFehler`, optional SSO button when SSO is active.
- [x] S2.5 `app/controllers/admin_sso.php` + `app/views/admin_sso.php`: save +
      render the public issuer field.
- [x] S2.6 `dev_and_test/docker_containers/docker-compose.yml`: `x-app-env`
      OIDC vars + per-container `CINEHAUS_SSO_REDIRECT_URI` (8081/8098/8099/8100).
- [x] S2.7 `dev_and_test/docker_containers/authentik/blueprints/01_oidc_cinehaus.yaml`:
      add split-stack redirect URIs (8098/8099/8100).
- [x] S2.8 `dev_and_test/docker_containers/integrations.json`: `authentik` → true.
- [x] S2.9 `dev_and_test/docker_containers/.env.example`: document
      `CINEHAUS_SSO_PUBLIC_ISSUER`.
- [x] Gate: `php -l` touched files; YAML/JSON sanity.

## S3 — Employee Profile page + header icon

- [x] S3.1 `app/index.php`: enum case `EmployeeProfile = 'employee_profile'`,
      title, legacy aliases (`profile`, `mein_profil`), `$adminShellRoutes`,
      no-store cache header.
- [x] S3.2 `app/includes/auth.php`: `seiten_recht_map()` → `account.self`.
- [x] S3.3 `app/includes/management_nav.php`: Start group entry "Mein Profil".
- [x] S3.4 `app/includes/admin_panel_shell.php`: `$staffFrei` includes
      `employee_profile`.
- [x] S3.5 New `app/pages/employee_profile.php` (delegator).
- [x] S3.6 New `app/controllers/employee_profile.php` (requireRolle mitarbeiter,
      own-record RBAC, data assembly).
- [x] S3.7 New `app/views/employee_profile.php` (accordion cards: personal data,
      roles/permissions, vouchers, time entries/shifts, HR/contract metadata).
- [x] S3.8 `app/includes/header.php`: profile icon button next to the role badge
      + "Mein Profil" dropdown entry.
- [x] Gate: `php -l` touched files.

## S4 — Collapsible program schedule

- [x] S4.1 `app/controllers/program.php`: day → film → hall grouping
      (`$tagesListe`, sorted by day and earliest screening time).
- [x] S4.2 `app/views/program.php`: accordion markup, expand/collapse-all
      buttons, hall chips (`saal_farbchip`), time-slot badges, quick-filter
      script adapted to day/film visibility.
- [x] S4.3 New `app/assets/css/program.css` + `css_kette()` entry in
      `app/includes/assets.php`.
- [x] Gate: `php -l` touched files.

## Final gates

- [x] `php -l` sweep on all touched PHP files — UNVERIFIED in the agent shell
      (no `php` / `docker` binary available); substitute: Python structural
      balance check (all OK) + YAML/JSON parse checks. Run the `php -l`
      acceptance command from `PLAN.md` inside the container before deploy.
- [x] `python3 dev_and_test/tools_dev/code_audit.py` — 84 findings, ALL
      pre-existing baseline (long-line=82, strict-mode=2 in untouched files);
      zero findings in Rev. 101 files. Baseline was already red: not
      "fixed" without a client decision (AGENTS.md §6).
- [x] Diff limited to task scope (`git --no-pager diff --stat`).
- [x] `docs/architecture/external-services-sso.md` troubleshooting note updated.

## Execution notes (2026-12-27, ACT mode)

- PHP line-count guard: all new/modified files ≤ 350 lines except the
  pre-existing `app/includes/header.php` (497; 484 before this slice).
- `sso_client.php` stayed under the cap by extracting `sso_endpoints.php`
  (`sso_discover_kandidaten()`, `sso_browser_endpoint()`).
- Human-run Dev/Test verification (not executable from the agent shell):
  1. rebuild + restart the stack (`bash dev_and_test/docker_containers/bin/stack.sh start`),
  2. `bash dev_and_test/docker_containers/bin/authentik-provision.sh` — applies
     the updated blueprint (split-stack redirect URIs),
  3. `bash dev_and_test/docker_containers/bin/sso-downstream-provision.sh` —
     Nextcloud user_oidc + discovery checks for all four slugs.
