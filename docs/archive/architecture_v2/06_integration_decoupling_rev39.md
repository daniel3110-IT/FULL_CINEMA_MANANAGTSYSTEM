# Integration decoupling, IAM/RBAC and dev-stack operations (Rev. 39)

> **Status:** implemented (Rev. 39, December 2026). Source of truth for *what*:
> `docs/00_future_project/AUDIT_FIX_PLAN.md`. This document records the
> **as-built** architecture after the audit-fix programme (M1–M7).

## 1. Two-layer principle: CORE vs. INTEGRATIONS

CINEHAUS always runs as **Apache + PHP 8.5 + MariaDB**. Everything else
(OpenLDAP, Nextcloud, Collabora, coturn, payment/mail simulators,
LLM) is optional and can be switched off without breaking a single core page.
**Rev. 49:** Mailcow wurde komplett entfernt (kein externer Mail-Stack mehr).

```mermaid
flowchart TB
    subgraph CORE["CORE (always on)"]
        W["web · Apache + PHP 8.5<br/>front controller index.php"]
        D["db · MariaDB 11.4<br/>cinemagsys"]
        W -->|PDO prepared| D
    end

    subgraph FLAGS["Flag resolution (§5.2)"]
        J["dev_and_test/docker_containers/integrations.json<br/>(written by Control Center)"]
        E["env CINEHAUS_INTEGRATION_*"]
        F["integration_enabled(name)"]
        J --> F
        E --> F
    end

    subgraph INT["INTEGRATIONS (optional)"]
        L["ldap · OpenLDAP"]
        N["nextcloud"]
        C["collabora (office)"]
        T["coturn (talk)"]
        S["sim-payment / sim-mail"]
        A["llm (LM Studio/Ollama, host probe)"]
    end

    F -->|guards every client call| INT
    W -->|only if flag ON, timeout ≤ 3 s| INT
    G["Control Center GUI<br/>dev_and_test/tools_dev/cinehaus_control_gui.py"] -->|docker CLI| DEVSTACK["dev_and_test/docker_containers compose project"]
    G -->|writes| J
```

**Invariants** (checked at every milestone, `PROJECT_MANAGEMENT_PLAN.md` §5.2):

1. `web` + `db` serve every core route with no other container running (scenario **S0**).
2. No core code path performs a network call to an integration unless
   `integration_enabled()` is true.
3. No integration failure surfaces as HTTP 500 or a PHP warning on a core page.
4. LDAP/NC/Collabora/coturn stay compose **profiles** (Rev. 49: Mailcow komplett entfernt).
5. Production never needs the GUI: flags come from env (`CINEHAUS_INTEGRATION_*`).

## 2. Flag resolution (implemented in `app/includes/integrations.php`)

| Priority | Source | Typical use |
|---:|---|---|
| 1 | `dev_and_test/docker_containers/integrations.json` (read-only mount `/etc/cinehaus/integrations.json`) | dev, written by the GUI **before** `compose up` |
| 2 | `CINEHAUS_INTEGRATION_<NAME>=0|1` env | production / LAMP without GUI |
| 3 | default **false** | safe = core only |

`integration_guard('name')` returns a ready-made error array
(`['ok'=>false,'data'=>null,'error'=>"Integration 'x' is switched off."]`) so
clients never throw and never touch the network when the flag is OFF.
`integration_source('name')` exposes where the value came from (admin pages
show it: “LDAP is switched off — source: default”).

### Fallback matrix (as-built)

| Integration | Flag OFF / unreachable | Core behaviour |
|---|---|---|
| LDAP | `ldap_anmeldung()` returns `null` → local password path | staff with `AuthQuelle='ldap'` use break-glass local hash **only** if set (`PassHash <> '!ldap'`) |
| Nextcloud | `NextcloudClient::isConfigured()` = flag AND `nextcloud_aktiv` | admin page shows flag card, no HTTP calls |
| Mail | mode `queue` or flag `mail_sim` OFF → `MailOutbox` row | booking never blocks (§4) |
| Payments | flag `payment_sim` OFF or provider `offline` → `Zahlung.Status='offen'` | checkout completes, pay at box office |
| LLM | flag `llm` OFF or health down → `chat.js` not embedded | no chat icon, no 3 s probe on core pages |
| Docker proxy | proxy unreachable → “Control proxy offline” card | admin page stays 200 |

## 3. IAM: global admin + 8 roles (RBAC)

```mermaid
flowchart LR
    EMP["Mitarbeiter (Benutzer)"] -->|1..n| MR["MitarbeiterRolle<br/>Quelle lokal|ldap"]
    MR --> PR["PersonalRolle (1..8)"]
    PR --> RR["RolleRecht<br/>(permission keys)"]
    MGMT["Rolle mgmt (= global admin)"] -->|R-1 short-circuit| ALL["alle Rechte"]
```

| # | Role key (= LDAP cn = NC group) | Typical staff | Permissions (webapp keys) |
|:-:|---|---|---|
| ★ | `mgmt` (global admin) | owner, IT | every permission |
| 1 | `theater_management` | operations lead | `dashboard.view, stats.view, employees.view, screenings.view, management.view` |
| 2 | `program_planning` | programmer | `films.manage, screenings.manage, halls.view, planner.gantt` |
| 3 | `box_office` | cashier | `pos.use, bookings.create, bookings.cancel, vouchers.redeem, bookings.view` |
| 4 | `admission` | ticket check | `bookings.view, bookings.checkin` |
| 5 | `concessions_bar` | bar/snacks | `snacks.manage, bar.manage, lounge.packages` |
| 6 | `projectionists` | technician | `screenings.view, halls.status, sops.view` |
| 7 | `marketing_events` | marketing | `news.manage, specials.manage, events.manage, rss.manage` |
| 8 | `accounting` | bookkeeping | `payments.view, invoices.view, receipts.preview, exports.csv, members.view` |

Rules: **R-1** mgmt ⇒ all. **R-2** 1..n roles, permissions = union.
**R-3** customers (`kunde`) never get roles / never authenticate via LDAP.
**R-4** legacy enum stays: `mgmt` ⇔ admin, `mitarbeiter` ⇔ ≥ 1 role.

Page→permission mapping lives in `seiten_recht_map()` (`app/includes/auth.php`)
and is evaluated by `requireRolle('mgmt')` via `$GLOBALS['CINEHAUS_SEITE']`.
System/security/AI/docker/LDAP/DB/API pages are **not** mapped → admin only.

### 3.1 LDAP login flow + JIT provisioning (`app/includes/auth_ldap.php`)

```mermaid
sequenceDiagram
    autonumber
    actor U as User
    participant P as pages/login.php
    participant A as auth_ldap.php
    participant L as LdapClient (svc_webapp)
    participant DB as MariaDB

    U->>P: identifier + password
    P->>P: login_gesperrt()? → generic error
    P->>A: ldap_anmeldung(id, pw)
    alt password empty or flag OFF
        A-->>P: null → local password path
    else LDAP reachable
        A->>L: findePerson(uid|mail)  (filter-escaped)
        alt not found
            A-->>P: null → local path (customers)
        else found
            A->>L: pruefeBenutzerBind(dn, pw) (fresh connection, 3 s)
            alt bind failed
                A-->>P: ok=false → definitive reject, NO local fallback
            else bind ok
                A->>L: gruppenVon(dn)
                A->>DB: upsert Benutzer (LdapUid, AuthQuelle='ldap', PassHash='!ldap')
                A->>DB: replace MitarbeiterRolle where Quelle='ldap'
                A-->>P: ok=true, id, rolle (mgmt if group admins)
                P->>P: benutzer_eingeloggt(); audit('login', LDAP)
            end
        end
    end
```

* Empty passwords are rejected **before** `ldap_bind` (F-19: OpenLDAP accepts
  unauthenticated binds).
* Service account `cn=svc_webapp,ou=services` is **not** in `ou=people`, so it
  never appears as a person in LDAP/Nextcloud searches.
* **Break-glass** (R-03): a local `mgmt` account with its own hash keeps
  working when LDAP is down — documented in `test_credentials.md`.

### 3.2 Synchronisation contract (`dev_and_test/tes_seed/iam_sync.php`)

| Direction | Trigger | Rule |
|---|---|---|
| Webapp → LDAP | admin edit (`admin_employees`), LDAP ON | write immediately via svc_webapp |
| Webapp → LDAP | LDAP OFF | `Benutzer.LdapSyncOffen=1`, pushed on next `--push` |
| LDAP → Webapp | login (JIT) + `iam_sync.php --pull` | overwrites only `Quelle='ldap'` rows |
| LDAP → Nextcloud | native `user_ldap` + admin mirror (`nc-provision.sh`) | — |
| Conflict | same uid, different mail | abort row, `AenderungsLog` `iam_conflict` (review via DB/CLI; `admin_ldap` page removed in Rev. 41) |

Idempotency gate: **second run = 0 changes** (`--dry-run` for the plan).

## 4. Mail queue (no blocked bookings)

```mermaid
flowchart LR
    B["booking / receipt"] --> MV["mail_versenden()"]
    MV -->|mode=queue| OB["MailOutbox (Status offen)"]
    MV -->|sim flag OFF| OB
    MV -->|transport error| OB
    MV -->|success| OK["sent"]
    OB -->|cli/mail_queue.php --batch=25<br/>cron/GUI| T["transport"]
    T -->|ok| SENT["Status gesendet"]
    T -->|fail| RETRY["Versuche+1<br/>→ fehler ab max_versuche"]
```

Configuration keys: `mail_modus` (`php|smtp|simulation|queue`),
`mail_outbox_batch`, `mail_outbox_max_versuche`. Admin status:
`mail_outbox_status()` (offen/gesendet/fehler).

## 5. Network & port plan (as-built)

| Service | Host port (dev) | Network(s) | Profile |
|---|---|---|---|
| web | `127.0.0.1:8081` | `ch_core`, `ch_edge`, `ch_integration` | core |
| db | – (internal) | `ch_core`, `ch_integration` | core |
| phpmyadmin | `127.0.0.1:8082` | `ch_core`, `ch_edge` | `tools` |
| nextcloud | `127.0.0.1:8080` | `ch_integration`, `ch_edge` | `nextcloud` |
| ldap | – (internal) | `ch_integration` | `identity` |
| lam | `127.0.0.1:8085` | `ch_integration`, `ch_edge` | `identity` |
| collabora | – (internal) | `ch_integration` | `office` |
| coturn | `127.0.0.1:3478/udp`, `127.0.0.1:5349` | `ch_integration`, `ch_edge` | `talk` |
| sim-paypal/stripe/card | `127.0.0.1:8181/8182/8183` | host docker run | sim |
| sim-mail | `127.0.0.1:8184`, SMTP `2525` | host docker run | sim |
| docker_proxy | `9736` (bind `DOCKER_PROXY_BIND`) | host process | host |
| prod web | `127.0.0.1:8090` | `ch_core`, `ch_edge` | prod compose |
| stalwart-mail | `127.0.0.1:8091` (Web Admin → 8080), SMTP/IMAP `25/465/587/993` (loopback) | `ch_integration`, `ch_edge` | dev `mail` · root compose: host `8091` + `25/465/587/993` |

`ch_core` is `internal: true`; every service with a published port also joins
`ch_edge`. `cinehaus_integration` has a fixed name so integration containers can
attach declaratively (Rev. 49: Mailcow entfernt).

## 6. Control Center (GUI) and executor

| Layer | Implementation | Guarantee |
|---|---|---|
| UI | `customtkinter`, one `CTkSwitch` per row | per-container ON/OFF, core rows locked |
| State | `dev_and_test/tools_dev/stack_model.py` + `~/.config/cinehaus/control_center.json` | defaults ON, persisted, atomic writes |
| Executor | `dev_and_test/tools_dev/stack_executor.py` → `subprocess` docker **CLI** | explicit service list = “OFF = not started” |
| Forbidden | docker SDK, docker socket, psutil, privileged | enforced by `dev_and_test/tools_dev/code_audit.py` |

Budget guard: Σ `ram_mb` of effective rows; >85 % yellow, >100 % red with a
confirm dialog. `plan_commands()` is the dry-run/test
surface: it returns `(cwd, argv)` tuples, so a test can assert the exact
compose call (`dev_and_test/tests/test_stack_executor.py`). When `ldap` is effective the
LDIF render (`dev_and_test/docker_containers/bin/ldap-render.sh`) is planned **before** `compose up`
and a failed render aborts the start (an empty `ldap/generated/` makes the
`ldap` container exit 1). Since Rev. 40 the rendered LDIFs are copied **into**
the `ldap` image (`dev_and_test/docker_containers/ldap/Dockerfile`) instead of being bind-mounted
into `/container/service/slapd/assets/config/bootstrap/ldif/custom`: osixia's
`startup.sh` starts with `chown -R openldap:openldap …` under `set -e`, which
aborts with exit 1 on host mounts (read-only in Rev. 37, unmappable UIDs in
Rev. 39). Rev. 49: Die externe Mailcow-Steuerung (`MAILCOW_DIR`) wurde komplett
entfernt.

## 7. Logging standards

| Layer | Destination |
|---|---|
| Container stdout/stderr | `json-file`, 10 MB × 3 (`x-logging` anchor) |
| Apache vhost | `/proc/self/fd/1` + `/proc/self/fd/2` (visible in `docker compose logs`) |
| PHP errors | `error_log=/proc/self/fd/2` (`php-dev.ini`) |
| App audit | `AenderungsLog` |
| Integration calls | `error_log('[integration] …')` |
| GUI | log pane + `💾 Save log` → `logs/<svc>_<ts>.log` (gitignored) |

## 8. Testing gates (as-built)

| Script | Scenario | Expectation |
|---|---|---|
| `dev_and_test/tests/smoke.sh` | baseline | ≥ 47/49 (two pre-existing failures) |
| `dev_and_test/tests/e2e_core_only.sh` | S0 | core routes < 500, no PHP error markers, no chat widget |
| `dev_and_test/tests/e2e_rbac.sh` + `dev_and_test/tests/rbac_matrix.csv` | RBAC matrix | per-user page status 200/403 |
| `python3 -m unittest discover -s tests` | GUI logic + executor plan | 11/11 |
| `python3 dev_and_test/tools_dev/code_audit.py` | static audit | exit 0 |
| `php dev_and_test/tes_seed/seed_synthetic.php --dry-run` | generator plan | 13 modules listed |

## 9. Operating the dev stack

```bash
bash dev_and_test/docker_containers/bin/preflight.sh        # .env + integrations.json + LDIF render + ports
cd dev_and_test/docker_containers && docker compose up -d --build
docker exec cinehaus-web php cli/seed_all.php                 # baseline demo data
docker exec cinehaus-web php cli/seed_all.php --mit-synthetic # +40/module
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/tests/e2e_core_only.sh            # S0
docker compose --profile identity up -d && bash dev_and_test/docker_containers/bin/nc-provision.sh
python3 dev_and_test/tools_dev/cinehaus_control_gui.py  # per-container switches, budget, IAM sync
```

Troubleshooting highlights:

| Symptom | Fix |
|---|---|
| `could not find driver` | image without `pdo_mysql` → rebuild both Dockerfiles |
| first boot imports nothing | schema mount must point at `app/sql/cinehausdb.sql` |
| `Table 'cinemagsys.Film' doesn't exist` | stale `db_data` volume: the first-boot import of `05_cinehausdb.sh` aborted on older revisions (root password already set by the MariaDB entrypoint) → `bash dev_and_test/docker_containers/bin/db-ensure-schema.sh` (idempotent, no data loss), then `docker exec cinehaus-web php cli/seed_all.php`; alternatively `docker compose down -v` for a clean re-import |
| LDAP bind fails after `.env` change | `bash dev_and_test/docker_containers/bin/ldap-render.sh`, then `docker compose up -d --build ldap` + `docker compose rm -sf ldap && docker volume rm cinehaus-dev_ldap_data cinehaus-dev_ldap_config` (the bootstrap LDIF only runs on an empty volume) |
| `cinehaus-ldap` exits (1) at start | check `docker logs cinehaus-ldap`: out-of-sync volumes → `docker compose rm -sf ldap && docker volume rm cinehaus-dev_ldap_data cinehaus-dev_ldap_config`; since Rev. 40 the LDIFs live in the image (no host bind mount, so the osixia `chown -R` cannot fail) |
| `integrations.json` is a directory | `preflight.sh` removes it and copies the example (R-09) |
| proxy unreachable from container | set `DOCKER_PROXY_BIND=172.17.0.1` |


