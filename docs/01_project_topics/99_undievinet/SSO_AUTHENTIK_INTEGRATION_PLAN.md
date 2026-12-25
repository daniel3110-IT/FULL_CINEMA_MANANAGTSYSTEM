# SSO – Authentik Integration Plan (Rev. 82)

> **Status:** `IN_PROGRESS` → implemented in this wave (Rev. 82).
> **Dev/Test only** — production stays AI-free (AGENTS.md §2e).
> **Language:** English (code, docs, identifiers). German only as product language (`Kassensystem`).
> **Tier:** T3 · **Domain:** `01_software_engineering` · Plan mode `qwen/qwen3.6-plus`.

## 1. Goal

Integrate **Authentik** as the central Open-Source SSO Identity Provider (IdP) into the
full dev stack (`dev_and_test/docker_containers/`) with zero-touch auto-configuration, LDAP
federation, seamless single sign-on across stack services, and full toggle/config
controls in the CINEHAUS Admin Panel.

## 2. Activated roles & skills (routing matrix §1)

| Role | Purpose |
|---|---|
| `architecture/senior-principal-system-architect.md` | Cross-system SSO/IdP architecture |
| `engineering/senior-infrastructure-engineer.md` | Authentik + PostgreSQL + Redis containers |
| `engineering/senior-software-engineer.md` | PHP OIDC client, admin panel, LDAP bridge |
| `quality-docs/security-hardening-auditor.md` | SSO security, secret management |
| `quality-docs/senior-documentation-specialist.md` | Plan + docs |

**Skills:** `skills/cross-platform-scripting/SKILL.md` (provision scripts).

## 3. Current state (analyzed)

- **Stack** (`dev_and_test/docker_containers/docker-compose.yml`, Rev. 51): web · db · phpMyAdmin ·
  ldap · lam · nextcloud-db · nextcloud · redis · collabora · stalwart-mail · pos-simulator.
  Networks: `ch_core` (internal), `ch_edge`, `ch_integration` (external).
- **LDAP** (`ldap` service, profile `identity`): OpenLDAP at `dc=cinehaus,dc=local`;
  `ou=people` (inetOrgPerson), `ou=groups` (groupOfUniqueNames), `ou=services`.
  Groups: `admins` + 8 roles (`theater_management`, `program_planning`, `box_office`,
  `admission`, `concessions_bar`, `projectionists`, `marketing_events`, `accounting`).
- **Auth/RBAC** (`app/includes/auth.php`): roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`;
  `hat_recht()` mgmt short-circuit; `route_guard()` + `seiten_recht_map()` fail-closed.
- **LDAP client** (`app/includes/ldap_client.php`, `ldap_config.php` Rev. 81):
  env/DB config resolution, tri-state activation.
- **Rev. 72 SSO bridge** (`sso_bridge.php`): signed HMAC handoff tokens (CINEHAUS ⇄ Nextcloud).
- **Integrations** (`integrations.php`): `integration_enabled('name')` → `integrations.json`
  → `CINEHAUS_INTEGRATION_*` → false.

## 4. Architecture

```
ch_integration network
  OpenLDAP (ldap) ──► Authentik (authentik-server + authentik-worker)
                          ├─ authentik-db (PostgreSQL 16)
                          └─ authentik-redis (Redis 7)
  CINEHAUS web ──OIDC──► Authentik   (authorization-code + PKCE)
  Nextcloud    ──OIDC──► Authentik   (user_oidc app)
```

### 4.1 New services (profile `sso`, default OFF)

| Service | Image | Port | Networks |
|---|---|---|---|
| authentik-server | ghcr.io/goauthentik/server:2024.12 | 127.0.0.1:9000 | ch_integration, ch_edge |
| authentik-worker | ghcr.io/goauthentik/server:2024.12 (`command: worker`) | – | ch_integration |
| authentik-db | postgres:16-alpine | – | ch_integration |
| authentik-redis | redis:7-alpine | – | ch_integration |

Volumes: `authentik_db_data`, `authentik_media`; blueprints mounted at `/blueprints:ro`.

## 5. Zero-touch auto-configuration (blueprints)

`dev_and_test/docker_containers/authentik/blueprints/*.yaml` — auto-applied by Authentik's
blueprint watcher from the mounted `/blueprints` directory on first boot:

| Blueprint | Creates |
|---|---|
| `00_ldap_source.yaml` | LDAP User Source (`ldap://ldap:389`, bind `svc_webapp`, sync groups) |
| `01_oidc_cinehaus.yaml` | OIDC provider + `cinehaus` application (redirect `?seite=sso_callback`) |
| `02_oidc_nextcloud.yaml` | OIDC provider + `cinehaus-nextcloud` application (`user_oidc`) |

Secrets are injected from the container env (`!Env [VAR, ""]`) — never inline.
`bin/authentik-provision.sh` generates missing secrets into `.env` (idempotent), starts the
`sso` + `identity` profiles, waits for the API, and prints the admin URL.

## 6. CINEHAUS application integration

| File | Purpose |
|---|---|
| `app/includes/sso_config.php` | Tri-state activation, env + DB manual override (after `ldap_config.php`) |
| `app/includes/sso_client.php` | `AuthentikSsoClient` — discovery, PKCE authorize, token exchange, userinfo, id_token sanity, role map, health probe |
| `app/controllers/sso_callback.php` | OIDC callback: state/PKCE check, token exchange, user find/provision, role map, session |
| `app/pages/sso_callback.php` | Thin page delegator (dispatched before layout) |
| `app/controllers/login.php` | Auto-redirect to Authentik (GET, auto_redirect) + `?sso=1` trigger; `?local=1` fallback |
| `app/controllers/logout.php` | Global single logout → Authentik `end_session_endpoint` |
| `app/views/login.php` | "Sign in with CINEHAUS SSO" button when SSO active |

### 6.1 Role mapping (Authentik/LDAP group → CINEHAUS role)

`admins`/`mgmt` → `mgmt`; the 8 employee role groups + `service_staff`/`mitarbeiter` →
`mitarbeiter`; `kunde` → `kunde`. Precedence `mgmt > mitarbeiter > kunde`. The role is
recomputed from IdP groups on every login (server-side truth); local break-glass accounts
are never demoted.

### 6.2 User provisioning

Existing `Benutzer` (by Email) is reused; an IdP-managed (`AuthQuelle='ldap'`) account gets
its role synced. New users are provisioned with `PassHash='!sso'`, `AuthQuelle='ldap'`
(compatible with the existing enum), `Rolle` from the mapping. No schema change.

## 7. Admin Panel controls (`admin_sso`, permission `sso.manage`, mgmt-only)

- **Toggle & status**: dynamic on/off toggle (`authentik_aktiv`), source (admin/env), live
  Authentik OIDC discovery health + LDAP bridge status.
- **Configuration**: issuer URL, client id/secret (encrypted via `secrets.php`), redirect
  URI, scopes, auto-redirect toggle, role-mapping JSON editor.
- **Role mapping preview** table. All writes CSRF-protected + audited.

Route wiring: `Seite::AdminSso`, title, `$adminShellRoutes`, `seiten_recht_map()`
`'admin_sso' => 'sso.manage'`, `admin_nav.php` entry under "System & Einstellungen".

## 8. Security & clean-install compatibility

- SSO **disabled by default**: profile `sso` off, `integrations.json` `flags.authentik=false`,
  `authentik_aktiv=''` (auto → flag). `install_clean.php` works unchanged.
- Zero hardcoded secrets: `.env` only (`AUTHENTIK_*`, `CINEHAUS_SSO_CLIENT_*`,
  `NEXTCLOUD_OIDC_*`); client secret encrypted in `Konfiguration`.
- Loopback-only ports; DB/Redis/worker on internal `ch_integration` only.
- `sso.manage` is mgmt-only by short-circuit (no employee role seed, same as `cinema_control`).

## 9. Implementation slices (vertical-slice protocol)

1. **S1 Infrastructure** — compose services + volumes + `.env.example` + blueprints + provision script + preflight port 9000. ✅
2. **S2 SSO client + config** — `sso_config.php`, `sso_client.php`. ✅
3. **S3 Login/logout + callback** — `sso_callback.php`, `login.php`, `logout.php`, `views/login.php`, routes. ✅
4. **S4 Admin panel** — `admin_sso` controller/view/page, route + permission + nav + SQL seed. ✅
5. **S5 Nextcloud + docs + tests** — `nc-provision.sh` user_oidc, docs, static test. ✅

## 10. Acceptance criteria

- [ ] AC1 `docker compose --profile sso up -d` → server/worker/db/redis healthy.
- [ ] AC2 Blueprints auto-apply (LDAP source + OIDC providers).
- [ ] AC3 LDAP users/groups synced into Authentik.
- [ ] AC4 Login redirects to Authentik (auto-redirect / `?sso=1`); `?local=1` fallback works.
- [ ] AC5 OIDC callback provisions/links user with correct role mapping.
- [ ] AC6 Logout triggers global single logout.
- [ ] AC7 Admin page shows config, health, role mapping; toggle is dynamic.
- [ ] AC8 Nextcloud `user_oidc` configured when Authentik runs.
- [ ] AC9 Clean install works with SSO disabled; no hardcoded secrets.
- [ ] AC10 `php -l` + `code_audit.py` + existing tests green (0 new failures).

## 11. Risks / known dev caveats

- **Browser vs. container OIDC hostnames**: Authentik advertises internal URLs
  (`authentik-server:9000`) when discovery is fetched over the compose network, while the
  browser reaches `localhost:9000`. A reverse-proxy/origin fix (public `AUTHENTIK_*` host)
  is a documented follow-up — `NEXTCLOUD_OIDC_DISCOVERY_URI` is overridable.
- Blueprint API shape can shift between Authentik versions → image pinned to `2024.12`.
- Live Docker/HTTP E2E is `UNVERIFIED` on this workstation (no Docker/PHP/DB CLI).

## 12. Non-goals

- Production SSO (Dev/Test only; human runbook handover).
- SAML, multi-tenant SSO, Stalwart/POS SSO.
