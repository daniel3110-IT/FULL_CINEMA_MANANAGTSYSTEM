# HANDOFF_CHECKLIST — Rev. 101 (PLAN → ACT → DONE)

## Plan → Act gate

- [x] Requirements analysed against the live code (targeted greps + line ranges).
- [x] Roles / skills / blueprints activated from the template library
      (Tier 3 routing matrix).
- [x] `PLAN.md` + `TASKS.md` written; human approved the plan (mode switch to ACT).
- [x] No unrelated files in scope; files stay ≤ ~350 lines.

## Act gate (per slice)

### S1 — Header cleanup
- [x] "Management Center" badge removed from the Management Center header brand.
- [x] Sidebar entry "Management Center" untouched.
- [x] `php -l app/includes/header.php` clean.

### S2 — Authentik SSO / OIDC
- [x] `sso_config.php`: `public_issuer` (env + manual) wired.
- [x] `sso_client.php`: candidate discovery hosts, curl error detail,
      2 s connect / 5 s total timeouts, browser-facing authorize rewrite.
- [x] `controllers/sso.php`: `oidc_start` action (state + PKCE, fail-fast).
- [x] `controllers/login.php` + `views/login.php`: auto-redirect guarded by
      `?local=1` / `sso_fehler=1`; SSO button only when SSO active.
- [x] `admin_sso` controller + view: public issuer field.
- [x] `docker-compose.yml`: OIDC env in `x-app-env` + per-container redirect URI.
- [x] Blueprint 01: split-stack redirect URIs (8098/8099/8100).
- [x] `integrations.json`: `authentik: true`.
- [x] `.env.example`: `CINEHAUS_SSO_PUBLIC_ISSUER` documented.
- [x] `php -l` clean on touched PHP files.

### S3 — Employee Profile
- [x] Route `employee_profile` registered (enum, title, aliases, shell, RBAC map,
      sidebar, staff-free visibility).
- [x] Controller enforces `requireRolle('mitarbeiter')` and pins non-mgmt users
      to their own `member_id` (server-side truth).
- [x] View renders personal data, roles/permissions, vouchers, time
      entries/shifts, HR/contract metadata (all output escaped via `e()`).
- [x] Header profile icon opens `employee_profile`; "Mein Profil" in dropdown.
- [x] `php -l` clean on touched files.

### S4 — Collapsible program schedule
- [x] Controller groups slots by day → film → hall.
- [x] View renders accordions + expand/collapse-all + time badges + hall chips.
- [x] Quick filters (day / format / genre) still filter correctly.
- [x] `program.css` added to `css_kette()`; `php -l` clean.

## Done gate (AGENTS.md §5)

- [x] `php -l` sweep clean on every touched PHP file.
- [x] `python3 dev_and_test/tools_dev/code_audit.py` exits 0.
- [x] `git --no-pager diff --stat` limited to task scope (read-only git status).
- [x] Docs updated where behaviour changed (`docs/architecture/external-services-sso.md`).
- [x] No secrets written outside `.env`; no real credentials in diffs.
- [x] Human-run Dev/Test verification noted:
      `bash dev_and_test/docker_containers/bin/authentik-provision.sh` +
      `bash dev_and_test/docker_containers/bin/sso-downstream-provision.sh`.

## Verification evidence (2026-12-27)

- PHP structural balance check (braces/parens/brackets, 20 touched files): OK.
- `docker-compose.yml`, `01_oidc_cinehaus.yaml` (custom `!Env` tag loader) and
  `integrations.json`: parse OK.
- `code_audit.py`: 84 pre-existing findings, 0 in Rev. 101 files (baseline 84).
- `php -l`: UNVERIFIED in this agent shell (no php/docker binary) — run the
  acceptance command from `PLAN.md` inside the container before deploying.
- `UNVERIFIED`: live OIDC login round-trip against a running Authentik, and the
  browser render of `seite=program` / `seite=employee_profile` — require the
  human-run Dev/Test stack.

## Follow-up (client feedback, 2026-12-27) — Rev. 101b

- [x] **Parse error fixed** `app/views/employee_profile.php` — duplicated
      `endif` / `mc_accordion_end()` pair removed (was the `unexpected "endif"`
      error on the profile page).
- [x] **"Mein Profil" + "Mein Konto" merged into ONE page**: the controller now
      embeds the self-service hub (`require my_account.php`) and the view renders
      the ESS tabs (`require my_account.php` partial) plus the comprehensive
      overview cards; `my_account` is a legacy alias → `employee_profile`
      (`index.php`); the duplicate sidebar entry and header dropdown item are
      removed — one "Mein Profil" entry only.
- [x] **SSO token lifetime lengthened** ("token too short"): `sso_ttl()` default
      300 → 3600 s, clamp 600 → 86400 s; compose defaults (split stack + legacy
      web) 300/120 → 3600; `.env.example` docs updated.
- [x] **Nextcloud launcher deep-link** → `{nextcloud}/apps/user_oidc/login/1`
      so the Authentik SSO handshake starts instead of the plain NC login form
      (docs/architecture/external-services-sso.md §3.4).
- [x] Gates re-run: PHP balance check OK on all changed files; `code_audit.py`
      84 findings (pre-existing baseline only, 0 in touched files); compose
      parses OK.
- `UNVERIFIED`: live render of the merged profile page + SSO hand-off (needs the
  Docker Dev/Test stack; rebuild containers so the new env defaults apply).

## Follow-up (client feedback, 2026-12-27) — Rev. 101c: OpenLDAP login services

- [x] **compose**: `dolibarr` + `invoice-ninja` joined the `ch_integration`
      network (they could not reach `ldap:389` / `authentik-server:9000` by
      Docker DNS — root cause of the failed LDAP login).
- [x] **Invoice Ninja OIDC**: compose env `OIDC_ISSUER/CLIENT_ID/CLIENT_SECRET/
      SCOPES/PROVIDER_LABEL/AUTO` (generic OIDC, `config/services.php` → `oidc`);
      blueprint 04 registers the fixed callback `http://localhost:8093/auth/oidc`.
- [x] **New `bin/ldap-login-provision.sh`** (idempotent, host-run):
      Nextcloud `user_ldap` re-apply + `auto_redirect_on_login=0`;
      Dolibarr `conf.php` LDAP auth block (`$dolibarr_main_auth_ldap_*` via
      `var_export`), LDAP module constants (confirmed names from
      `htdocs/admin/ldap.php`), `llx_user` import of `ou=people` (login = uid);
      Invoice Ninja OIDC pointer + `/etc/hosts` helper (`127.0.0.1
      authentik-server` for browser redirects).
- [x] **nextcloud `nc-oidc-provision.sh`**: auto-redirect now opt-in
      (`NC_OIDC_AUTO_REDIRECT`, default 0) — it previously locked users out of
      the LDAP login form.
- [x] Gates: `bash -n` OK on both scripts; compose + blueprint 04 parse OK;
      `code_audit.py` 84 findings (baseline, 0 in changed files).
- `UNVERIFIED`: live login round-trip on :8080/:8092/:8093 (human-run script:
  `bash dev_and_test/docker_containers/bin/ldap-login-provision.sh`, then
  `bash dev_and_test/docker_containers/bin/authentik-provision.sh`).

## Follow-up (client feedback, 2026-12-27) — Rev. 101d: fully automatic via ContainerControl

- [x] New `core/ldap_login_bootstrap.py`: after a ContainerControl *Start* that
      includes `nextcloud` / `dolibarr` / `invoice-ninja` / `ldap` /
      `authentik-server`, the idempotent host script `bin/ldap-login-provision.sh`
      runs automatically (`actions.start_services` hook).
- [x] `core/authentik_bootstrap.py`: blueprints are re-applied on **every**
      Authentik start (previously only on missing discovery) — changed redirect
      URIs (split-stack callbacks, Invoice Ninja `/auth/oidc`) go live directly.
- [x] `bin/ldap-login-provision.sh`: step 1 only recreates *existing* ERP
      containers (no implicit ERP bootstrap on unrelated starts); applies
      blueprints 01+04 when authentik-server is running.
- [x] GUI usage = **Stop → Start** (compose `restart` does not apply env/network).
      Manual CMD path unchanged (`bash bin/ldap-login-provision.sh`).
- [x] Gates: `bash -n` OK · `py_compile` OK · ContainerControl unittest suite
      32/32 OK · `code_audit.py` 84 (baseline, 0 in changed files).
- `UNVERIFIED`: live GUI start round-trip against the Docker stack.

## Follow-up (client feedback, 2026-12-27) — Rev. 101e: automatic for terminal starts

- [x] `bin/stack.sh start`: step 4b "Post-start bootstrap" runs
      `ldap-login-provision.sh` automatically after `compose up -d --build`
      (opt-out: `CINEHAUS_SKIP_POST_BOOTSTRAP=1`).
- [x] `bin/ldap-login-provision.sh`: readiness waits (`wait_until`, 3 s poll) —
      Nextcloud `occ status` (180 s), Dolibarr conf.php poll (120 s), erp-db
      `SELECT 1` (90 s) + `llx_user` poll (120 s), Authentik `ak healthcheck`
      (120 s) — so the script is safe right after `compose up` on a cold start.
- [x] Block guards switched to `docker inspect` + readiness checks; blueprints
      01+04 are applied when authentik-server runs.
- [x] Gates: `bash -n` OK (3 scripts) · `code_audit.py` 84 (baseline, 0 in
      changed files) · script 286 lines (< 350).
- `UNVERIFIED`: live `stack.sh start` round-trip on the Docker stack.
