# External Services Reachability & Authentik SSO (Rev. 94)

> External business services connected to the CineHouse split stack and launched from
> the Management Center **Services & Launcher** with seamless Authentik IdP auto-login.
> The existing CineHouse Authentik + OpenLDAP SSO session across the 5 split-stack
> containers stays intact.

## 1. Service inventory

| Service | URL | Compose service | Profile | DB |
|---|---|---|---|---|
| Nextcloud | http://localhost:8080/ | `nextcloud` | `nextcloud` | `nextcloud-db` (PostgreSQL 16) |
| Dolibarr ERP/CRM | http://localhost:8092/ | `dolibarr` | `erp` | `erp-db` (MariaDB, DB `dolibarr`) |
| Invoice Ninja | http://localhost:8093/ | `invoice-ninja` | `erp` | `erp-db` (MariaDB, DB `invoiceninja`) |
| Authentik IdP | http://localhost:9000/ | `authentik-server` | `sso` | `authentik-db` (PostgreSQL 16) |

Both `dolibarr` and `invoice-ninja` are gated by the `erp` profile. If they are not
running, the browser shows **ERR_CONNECTION_REFUSED** on :8092 / :8093.

## 2. Reachability fix (ERR_CONNECTION_REFUSED on :8092 & :8093)

### 2.1 Diagnosis checklist

1. `docker compose --profile erp ps` — are `erp-db`, `dolibarr`, `invoice-ninja` up/healthy?
2. `docker compose --profile erp up -d erp-db dolibarr invoice-ninja` — start them.
3. `docker compose logs dolibarr` / `invoice-ninja` — look for bootstrap errors.
4. Port binding: compose maps `127.0.0.1:8092:80` (Dolibarr Apache) and
   `127.0.0.1:8093:9000` (Invoice Ninja app on 9000). Loopback-only by design.

### 2.2 Concrete fixes in `dev_and_test/docker_containers/docker-compose.yml`

| Issue | Fix |
|---|---|
| Dolibarr fails on first boot with unwritable documents dir | Named volume `cinemagsys_dolibarr_documents:/var/www/documents` |
| Dolibarr has no healthcheck (compose shows running while Apache is dead) | Add `curl -fsS http://localhost/ -o /dev/null` healthcheck |
| Dolibarr `DOLI_URL_ROOT` missing → redirects to `http://0.0.0.0` | Set `DOLI_URL_ROOT: ${CINEHAUS_URL_DOLIBARR:-http://localhost:8092}` |
| Invoice Ninja placeholder `APP_KEY` causes Laravel boot failure | Document generating a real key (`base64:` + 32 bytes) in `.env`; safe fallback kept |
| Invoice Ninja storage not persisted | Named volume `cinemagsys_invoice_ninja_storage:/var/lib/app/storage` |
| Invoice Ninja has no healthcheck | Add `curl -fsS http://localhost:9000/ -o /dev/null` healthcheck |

> **Note:** Invoice Ninja v5 runs on port 9000 inside the container. If the container
> exits immediately, check `docker compose logs invoice-ninja` for a missing env var
> (`APP_KEY`, `DB_*`). `erp-db` init (`./erpdb-init`) creates both `dolibarr` and
> `invoiceninja` databases via `INVOICE_NINJA_DB_NAME`.

### 2.3 Startup profile (human-run, Dev/Test only)

> **Rev. 94:** a bare `docker compose --profile sso up` starts ONLY the core
> split stack + Authentik. **Nextcloud (`nextcloud` profile) and the ERP stack
> (`erp` profile: erp-db, Dolibarr :8092, Invoice Ninja :8093) are NOT started**
> → the browser shows ERR_CONNECTION_REFUSED on :8092 / :8093. Always include
> the profiles (or use the managed starters below).

```bash
cd dev_and_test/docker_containers
docker compose --profile sso --profile nextcloud --profile erp up -d --build
```

**Managed starters (Rev. 94):**

| Starter | Behaviour |
|---|---|
| `bash dev_and_test/docker_containers/bin/stack.sh start` | now runs `docker compose --profile sso --profile nextcloud --profile erp up -d --build` and HTTP-checks :8081 :8098 :8099 :8100 :9000 :8080 :8092 :8093 |
| `bash stack.sh stop` / `clean` | `docker compose --profile "*" down --remove-orphans` (all profiles — ERP included) |
| Cinema ContainerControl (GUI) → **Start Stack** | starts every service whose switch is ON; the `--profile` flag is derived per service from `container_registry.json` (erp-db / dolibarr / invoice-ninja carry `"profile": "erp"` and are `default_on: true` since Rev. 94) |

**Fresh start / recovery (after `down`):**

```bash
cd dev_and_test/docker_containers
docker compose --profile "*" down --remove-orphans      # stop everything (volumes kept)
bash bin/stack.sh start                                  # rebuild + start all profiles
docker compose --profile erp ps                          # erp-db, dolibarr, invoice-ninja healthy?
curl -sI --max-time 5 http://localhost:8092/ | head -1   # Dolibarr
curl -sI --max-time 5 http://localhost:8093/ | head -1   # Invoice Ninja
```

If only the two ERP services are missing (stack already up):

```bash
docker compose --profile erp up -d erp-db dolibarr invoice-ninja
docker compose logs --tail=50 dolibarr invoice-ninja     # boot errors (DB, APP_KEY)
```

**One-command ERP doctor (Rev. 94):**

```bash
bash dev_and_test/docker_containers/bin/erp-doctor.sh
```

Starts `erp-db` → `dolibarr` → `invoice-ninja`, probes `:8092`/`:8093`,
prints an OK/FAIL summary and the last log lines on failure. In Cinema
ContainerControl, prefer the per-service **Start** on the *Dolibarr ERP/CRM* /
*Invoice Ninja* rows over the global **Start Stack** when another switched-on
service is failing (the global action is one compose call and aborts on any
error).

## 3. Nextcloud auto-login SSO (:8080)

Goal: staff/admins landing on Nextcloud from Services & Launcher are signed in
automatically via Authentik OIDC — no manual Nextcloud login form.

### 3.1 Required Nextcloud app

- App **`user_oidc`** (OpenID Connect user backend, v8.x on Nextcloud 35).
- Enable via occ: `docker exec -u www-data cinemagsys-nextcloud php occ app:enable user_oidc`

### 3.2 Authentik OIDC provider (blueprint)

- `./authentik/blueprints/` defines the Nextcloud provider
  (`NEXTCLOUD_OIDC_CLIENT_ID=cinehaus-nextcloud`). Required redirect URI:
  `http://localhost:8080/apps/user_oidc/code`

### 3.3 Nextcloud user_oidc config (occ)

```bash
occ config:app:set user_oidc allow_local_remote_servers --value 1
occ user_oidc:provider authentik \
  --clientid=<NEXTCLOUD_OIDC_CLIENT_ID> \
  --clientsecret=<NEXTCLOUD_OIDC_CLIENT_SECRET> \
  --discoveryuri=http://authentik-server:9000/application/o/cinehaus-nextcloud/.well-known/openid-configuration \
  --scope="openid email profile" \
  --uid-claim=preferred_username \
  --mapping-uid=preferred_username
```

### 3.4 Auto-redirect (skip the Nextcloud login form)

```bash
occ config:system:set allow_local_remote_servers --value true --type boolean
occ config:app:set user_oidc auto_redirect_on_login --value 1
```

The Services & Launcher card for Nextcloud then deep-links to
`http://localhost:8080/apps/user_oidc/login/1` so the SSO handshake starts immediately.

## 4. Dolibarr SSO auto-login (:8092)

Dolibarr's strongest native path is **LDAP authentication** against the existing
OpenLDAP (`cinemagsys-ldap`). Recommended approach (no new dependency):

1. Enable the Dolibarr LDAP module (Setup → Modules → LDAP); point to
   `ldap://ldap:389`, base `dc=cinehaus,dc=local`, bind account
   `cn=svc_webapp,ou=services,...` (password `${LDAP_BIND_PASS}` from `.env`).
2. Enable "Create user in Dolibarr database for new LDAP users" so the first login
   auto-provisions the account from the LDAP directory.
3. From the Services & Launcher, deep-link to `http://localhost:8092/` — staff sign in
   with the same OpenLDAP credentials as everywhere else.

**Optional enhancement (ForwardAuth):** an Authentik proxy-outpost in front of Dolibarr
injecting `REMOTE_USER` would give zero-prompt login, but it needs an Nginx sidecar and
is an infrastructure (cost-bearing) decision — recorded for the human decision gate
(§2c), not applied automatically.

## 5. Invoice Ninja SSO auto-login (:8093)

Invoice Ninja v5 supports OAuth2/OIDC social login from its login page. Configure:

- Register an Authentik OIDC/OAuth2 provider for Invoice Ninja with redirect URI
  `http://localhost:8093/auth/sso/callback` (exact path depends on the v5 release —
  verify in the Invoice Ninja login page).
- Set the corresponding `SOCIAL_AUTH_*` / OIDC env variables on the `invoice-ninja`
  service in `docker-compose.yml` once the provider is registered in Authentik.
- Store provider secrets in `.env` only (`INVOICE_NINJA_OIDC_CLIENT_SECRET`).

## 6. Verification

```bash
curl -fsS http://localhost:8080/status.php -o /dev/null && echo "Nextcloud OK"
curl -fsS -o /dev/null -w '%{http_code}\n' http://localhost:8092/   # expect 200/302
curl -fsS -o /dev/null -w '%{http_code}\n' http://localhost:8093/   # expect 200/302
docker compose --profile erp ps
```

Services & Launcher entries come from `app/includes/service_launcher.php` and use
`service_url('nextcloud'|'dolibarr'|'invoice_ninja')` (env-portable via `CINEHAUS_URL_*`),
so :8080/:8092/:8093 work in Dev and Test/Prod without code edits.

## 7. Troubleshooting: `OIDC discovery failed (404)` (Rev. 100)

Symptom: `admin_sso` shows `Authentik IdP (OIDC-Discovery)` = `nicht erreichbar` with
`OIDC discovery failed (404) at http://authentik-server:9000/application/o/cinehaus/.well-known/openid-configuration`.

Meaning: the Authentik server answers (`/-/health/*` = 200) but the `cinehaus`
application/provider does not exist. Diagnose on the host:

```bash
curl -s -o /dev/null -w '%{http_code}\n' \
  http://localhost:9000/application/o/cinehaus/.well-known/openid-configuration   # 404 = app missing
curl -s -o /dev/null -w '%{http_code}\n' \
  http://localhost:9000/api/v3/flows/executor/default-authentication-flow/        # 404 = DB not bootstrapped
```

Fix order:

1. `bash dev_and_test/docker_containers/bin/authentik-provision.sh` — applies the
   blueprints (`ak apply_blueprint /blueprints/*.yaml`) and verifies discovery for
   `cinehaus`, `cinehaus-nextcloud`, `cinehaus-dolibarr`, `cinehaus-invoiceninja`.
2. If the default authentication flow also returns 404, the Authentik database has
   no default flows (un-bootstrapped volume) — reset only the Authentik volumes and
   start the `sso` profile again (Dev/Test data only), then re-run step 1.
3. `bash dev_and_test/docker_containers/bin/sso-downstream-provision.sh` — Nextcloud
   `user_oidc` provisioning + discovery checks + Dolibarr/Invoice Ninja checklist.

### 7.1 Rev. 101: OIDC start flow, browser-facing issuer, redirect-loop guard

- **OIDC login start (was missing):** `?seite=sso&aktion=oidc_start`
  (`app/controllers/sso.php`) creates state + PKCE verifier in the session and
  redirects to Authentik. The login form shows an "Mit Authentik SSO anmelden"
  button while SSO is active; `sso_auto_redirect=1` performs the redirect
  automatically on GET.
- **Loop guard / decoupling:** `?local=1` and the fail marker `?sso_fehler=1`
  suppress the auto-redirect; any discovery failure lands on
  `login?local=1&sso_fehler=1` — the local credential login always stays
  reachable and no redirect loop can form.
- **Internal vs. browser-facing issuer:** server-side discovery/token/userinfo
  use `CINEHAUS_SSO_ISSUER` (docker-internal `authentik-server:9000`); the
  authorize redirect is rewritten to `CINEHAUS_SSO_PUBLIC_ISSUER`
  (dev default `http://localhost:9000`) so the browser never gets an
  unresolvable hostname. Manual override: Admin → SSO → "Öffentliche
  Issuer-URL (Browser)" (`sso_public_issuer`).
- **Discovery fallback:** `AuthentikSsoClient::discover()` tries the configured
  issuer, then the counterpart host (`authentik-server` ↔ `127.0.0.1`), with
  fail-fast timeouts (2 s connect / 5 s total) and the curl error in the
  message. `integrations.json` now ships `"authentik": true`.
- **Split-stack redirect URIs:** each container overrides
  `CINEHAUS_SSO_REDIRECT_URI` (`:8081/:8098/:8099/:8100`); blueprint
  `01_oidc_cinehaus.yaml` registers all four callbacks as strict redirects.
- After rebuilding the stack re-run `bash bin/authentik-provision.sh` (applies
  the updated blueprint) and `bash bin/sso-downstream-provision.sh`.

## 8. OpenLDAP login for Nextcloud, Dolibarr and Invoice Ninja (Rev. 101)

Symptom: "can't login with OpenLDAP account" on :8080 / :8092 / :8093.
One idempotent host script fixes all three:

```bash
bash dev_and_test/docker_containers/bin/ldap-login-provision.sh
```

**Automatic path (Rev. 101, ContainerControl):** the script runs by itself —
`core/ldap_login_bootstrap.py` triggers it after every ContainerControl *Start*
that includes `nextcloud`, `dolibarr`, `invoice-ninja`, `ldap` or
`authentik-server`; `core/authentik_bootstrap.py` re-applies the blueprints
after every Authentik start. So in the GUI a **Stop → Start** is all it takes
(use Stop+Start, not Restart — compose `restart` does not apply new env or
networks). The CMD path above stays the same and is fully idempotent.

**Automatic path for terminal starts too (Rev. 101e):** `bash
dev_and_test/docker_containers/bin/stack.sh start` calls the same
`ldap-login-provision.sh` automatically after `compose up` (step "Post-start
bootstrap"); the script now waits for container readiness itself (Nextcloud
`occ status`, Dolibarr conf.php/llx_user, erp-db `SELECT 1`, Authentik
`ak healthcheck`, generous timeouts) so it also works on a cold start. Skip
via `CINEHAUS_SKIP_POST_BOOTSTRAP=1 bash bin/stack.sh start`. A raw
`docker compose up -d` cannot hook into the host scripts — either use
`stack.sh start`, ContainerControl, or run the provisioning script once
afterwards.

| Service | Root cause | Fix |
|---|---|---|
| **Nextcloud** (:8080) | `user_oidc auto_redirect_on_login=1` redirected the browser to a compose-internal authorize URL → the login form (with the LDAP backend tab) was unreachable; also `user_ldap` only configured when `nc-provision.sh` had run. | Script re-applies the `user_ldap` config (bind `svc_nextcloud`, read-only, base `ou=people,…`) and sets `auto_redirect_on_login=0`. Login = LDAP uid (e.g. `l.bergmann` + LDAP password). |
| **Dolibarr** (:8092) | Was not on the `ch_integration` network (no route to `ldap:389`), and Dolibarr only accepts LDAP passwords when `conf.php` carries the `$dolibarr_main_auth_ldap_*` settings (wiki.dolibarr.org: Module LDAP) — plus a matching `llx_user` row must exist. | Compose: `ch_integration` added. Script patches `conf.php` (managed block, `$dolibarr_main_authentication='ldap,dolibarr'`, host `ldap://ldap:389`, login attribute `uid`, base `ou=people,…`, bind `cn=svc_webapp`), upserts the LDAP module constants (`MAIN_MODULE_LDAP`, `LDAP_SERVER_*`, `LDAP_ADMIN_*`) and imports every `ou=people` entry as `llx_user` (login = uid). |
| **Invoice Ninja** (:8093) | Has no native LDAP. | Compose: `ch_integration` added + generic OIDC env (`OIDC_ISSUER=http://authentik-server:9000/application/o/cinehaus-invoiceninja`, `OIDC_CLIENT_ID/SECRET`, label `Authentik SSO`). Blueprint 04 registers the fixed callback `http://localhost:8093/auth/oidc` (`{APP_URL}/auth/oidc`). The Authentik LDAP source federates the OpenLDAP accounts, so the SSO button accepts the same credentials. |

Browser-side SSO requirement: Authentik discovery answers with absolute URLs on
`http://authentik-server:9000`; the script adds `127.0.0.1 authentik-server` to
the host `/etc/hosts` (idempotent, asks for sudo; prints the one-liner if sudo
is unavailable) so the browser follows those redirects to the loopback port.

Afterwards: `bash dev_and_test/docker_containers/bin/authentik-provision.sh`
(applies the updated blueprint 04) and rebuild note — the script recreates
`dolibarr` + `invoice-ninja` so the new compose env/network applies.

Full change log: `docs/01_project_topics/00_OPEN_TOPICS/Rev100_Remediation/01_sso_ai_pos_ui_fix.md`.

## 9. Rev. 106c: "kein automatisches SSO" — 404 on `/apps/user_oidc/login/1` fixed

Symptoms seen in the browser:

| URL | Symptom | Root cause | Fix |
|---|---|---|---|
| `localhost:8080/apps/user_oidc/login/1` | Nextcloud "Seite nicht gefunden" (404) | The `user_oidc` provider is registered with the **identifier `authentik`** (`occ user_oidc:provider authentik …`) — the login route is `/apps/user_oidc/login/authentik`. The numeric `1` route only exists for numeric provider ids. | `externe_portale_oidc_login_path()` default → identifier path; `bin/nc-oidc-provision.sh` probes the live route and persists the working path (app/cache + .env). |
| `localhost:8092` (Dolibarr) | Login form (no SSO) | Dolibarr has no native OIDC; LDAP login only. | `bin/ldap-login-provision.sh` (LDAP form, same OpenLDAP creds). Zero-prompt needs an Authentik proxy outpost (ForwardAuth sidecar) — infrastructure decision, not applied automatically. |
| `localhost:8093/login` (Invoice Ninja) | "Sign in with Authentik SSO" button — not automatic | compose had `OIDC_AUTO: "false"` | compose now sets `OIDC_AUTO: "true"` → the login page redirects to Authentik automatically (recreate `invoice-ninja`). |

Additional change: **all Authentik OIDC providers (blueprints 01–05) now use
`default-provider-authorization-implicit-consent`** (was `…-explicit-consent`).
The explicit-consent flow showed an extra consent screen per application on
first login — implicit consent is what makes the cross-application handshake
silent (zero prompts) once the Authentik session exists.

### 9.1 Apply the fix (host, Dev/Test)

```bash
# 1) Authentik blueprints (implicit consent) + discovery check
bash dev_and_test/docker_containers/bin/authentik-provision.sh
# 2) Nextcloud user_oidc provider + login-route probe (writes the path cache)
bash dev_and_test/docker_containers/bin/nc-oidc-provision.sh
# 3) Invoice Ninja: recreate to pick up OIDC_AUTO=true
cd dev_and_test/docker_containers && docker compose --profile erp up -d invoice-ninja
# 4) Verify (expects 30x redirects)
bash dev_and_test/docker_containers/bin/sso-downstream-provision.sh
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8080/apps/user_oidc/login/authentik
```

### 9.2 How the portal resolves the Nextcloud OIDC path (Rev. 106c)

1. `CINEHAUS_NC_OIDC_LOGIN_PATH` env (docker-compose `x-app-env` / stack `.env`)
2. `app/cache/nc_oidc_login_path.txt` — written by `nc-oidc-provision.sh` after
   probing (bind-mounted app dir → effective without container restart)
3. Fallback `/apps/user_oidc/login/authentik`

`service_launcher.php` (nextcloud tile) and `externe_portale.php` (all
Nextcloud app cards) share this helper — no hardcoded `/login/1` remains.
The browser still needs `127.0.0.1 authentik-server` in `/etc/hosts`
(added by `bin/ldap-login-provision.sh`) so Authentik's compose-internal
authorize URL resolves in the browser.
