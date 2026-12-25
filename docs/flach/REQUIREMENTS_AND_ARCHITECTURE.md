# CINEHAUS – Requirements & Architecture (Rev. 33: On-Premise IAM & Groupware)

Status: **planned/implemented in this revision** · Scope: local dev stack
(`dev_and_test/docker_containers/`), Cinehaus SaaS webapp (`app/`).
Rev. 49: Mailcow wurde komplett entfernt.

---

## 1. Requirement profile

### 1.1 Functional requirements

| ID | Area | Requirement |
|----|------|-------------|
| FR-1 | IAM | OpenLDAP is the **single source of truth** for employee identities, roles and groups (admins, theater_management, projectionists, service_staff, marketing_events). |
| FR-2 | IAM | A web GUI (phpLDAPadmin, dev profile `identity`) allows admins to browse/edit the directory. |
| FR-3 | Groupware | Nextcloud provides Mail-Client, Calendar, Tasks, Deck (Kanban), Notes/Markdown and (optional profile `talk`) Talk chat/video. |
| FR-4 | Sync | Nextcloud authenticates users/groups against OpenLDAP via the `user_ldap` app. |
| FR-5 | Mail | Rev. 49: Mailcow (separate stack) wurde komplett entfernt; der Mailversand der Webapp läuft über `MailOutbox`/SMTP. |
| FR-6 | Webapp | The Cinehaus admin panel manages LDAP connection parameters (env-name pattern), groups/roles and employee accounts (auto-usable for Nextcloud). |
| FR-7 | Webapp | Staff area links directly into Nextcloud (portal tab / deep links) – no media break between webapp and groupware. |
| FR-8 | Integration | Backend API exposes directory/group reads and Nextcloud file/calendar reads; workflows push cinema events, special screenings, tasks and shift plans into Nextcloud (CalDAV/Tasks/WebDAV). |
| FR-9 | Control | All services of all stacks are start/stoppable, restartable, loggable and linkable from `dev_and_test/tools_dev/cinehaus_control_gui.py`. |
| FR-10 | Seeding | One automated seeding path (LDIF + occ + API) creates realistic test identities, documents, events and tasks – identical in local dev and docker test env. |

### 1.2 Non-functional requirements

- **Secrets policy (binding, Rev. 24/29/32):** secret VALUES only in
  `dev_and_test/docker_containers/.env` (gitignored); databases and
  the admin panel store only env-variable **names**. Nothing in global OS env.
- **No Docker socket in the webapp:** container management is CLI / CINEHAUS
  Control Center only; the web admin uses the read-only host proxy
  `dev_and_test/tools_dev/docker_proxy.py` (port 9736, token auth) for status.
- **Dev-first port plan:** 8080 Nextcloud · 8081 webapp · 8082 phpMyAdmin ·
  **8085 phpLDAPadmin** · 9736 docker proxy. LDAP (389/636)
  stays **internal** to the compose network. (Rev. 49: Mailcow komplett entfernt.)

---

## 2. System architecture

```mermaid
graph TB
    subgraph HOST["Ubuntu host"]
        GUI["cinehaus_control_gui.py<br/>(multi-stack control)"]
        PROXY["docker_proxy.py :9736<br/>(read-only status + token)"]
    end

    subgraph DEV["compose project: cinehaus-dev (dev_and_test/docker_containers)"]
        WEB["web :8081<br/>Apache + PHP 8.5 (app/)"]
        DB[("MariaDB 11.4<br/>cinemagsys")]
        LDAP["OpenLDAP (osixia)<br/>dc=cinehaus,dc=local :389 int."]
        LAM["phpLDAPadmin :8085<br/>profile: identity"]
        NC["Nextcloud :8080<br/>profile: nextcloud<br/>mail/calendar/tasks/deck/text<br/>user_ldap (+ talk profile)"]
        PMA["phpMyAdmin :8082<br/>profile: tools"]
        COL["Collabora :9980 int.<br/>profile: office"]
        TURN["coturn :3478/udp, :5349<br/>profile: talk"]
    end

    GUI -->|docker compose| DEV
    WEB <--> DB
    WEB -->|ldap ext| LDAP
    WEB -->|OCS/CalDAV/WebDAV| NC
    WEB --> PROXY
    LAM --> LDAP
    NC -->|user_ldap sync| LDAP
    WEB -->|host.docker.internal| LLM["LM Studio :1234 / Ollama :11434"]
```

### 2.1 Directory design (OpenLDAP, Rev. 39)

```
dc=cinehaus,dc=local
├── ou=people                     inetOrgPerson (employees/admins only)
│   ├── uid=admin                 mail admin@cinehaus.local
│   └── uid=<vorname.nachname>    test accounts (LDIF templates)
├── ou=groups                     groupOfUniqueNames
│   ├── cn=admins                 global admin (= webapp mgmt = NC admin)
│   ├── cn=theater_management     role 1
│   ├── cn=program_planning       role 2
│   ├── cn=box_office             role 3
│   ├── cn=admission              role 4
│   ├── cn=concessions_bar        role 5
│   ├── cn=projectionists         role 6
│   ├── cn=marketing_events       role 7
│   ├── cn=accounting             role 8
│   └── cn=service_staff          legacy alias (roles 3+4+5, one revision)
└── ou=services                   simpleSecurityObject (NEW Rev. 39)
    ├── cn=svc_webapp             read people/groups + write (provisioning)
    └── cn=svc_nextcloud          read-only
```

Service accounts live **outside** `ou=people`, so Nextcloud user
filters never import them. Passwords come exclusively from `.env` via
`dev_and_test/docker_containers/bin/ldap-render.sh` (no hardcoded values in LDIF – F-08).

Attributes per user: `uid`, `cn` (full name), `sn`/`givenName`, `mail`,
`title`, `departmentNumber`; group membership via `uniqueMember` on the group side.

### 2.2 Identity flows

| Flow | Mechanism |
|------|-----------|
| Employee login (webapp) | **LDAP first** (`svc_webapp` search + user bind, 3 s timeout) → JIT provisioning; local password path only for non-LDAP/customers |
| Employee login (Nextcloud) | `user_ldap` app authenticates against OpenLDAP (`svc_nextcloud`, active config) |
| Provisioning | Admin panel (LDAP tab / `admin_employees`) writes via `svc_webapp`; `iam_sync.php --push` for deferred writes |
| Cinema → groupware sync | Webapp API/CLI pushes events, special screenings, VTODO tasks and shift-plan `.md` files into Nextcloud (CalDAV/WebDAV) |

> Rev. 39 decoupling: every external client is guarded by
> `integration_enabled()` (`app/includes/integrations.php`). With all flags
> OFF the core (Apache+PHP+MariaDB) serves every page – see
> `docs/02_architecture_and_design/06_integration_decoupling_rev39.md`.

---

## 3. Security & permission concept

1. **Trust boundary:** LDAP is internal-only (no published 389/636). Only
   `lam`, `web`, `nextcloud` (via attached network) may bind.
2. **Bind identities:**
   - Admin bind (phpLDAPadmin, provisioning): `cn=admin,dc=cinehaus,dc=local`,
     password from `dev_and_test/docker_containers/.env` (`LDAP_ADMIN_PASS`).
   - Webapp bind (read + user create): dedicated `cn=webapp,ou=people`
     service account with delegated write rights on `ou=people`/`ou=groups`
     (`LDAP_BIND_PASS` env name pattern in the admin panel).
3. **Role mapping:** LDAP group → Cinehaus role:
   `admins` → `mgmt`, `theater_management` → `mgmt` (read),
   `projectionists`/`service_staff`/`marketing_events` → `mitarbeiter`.
4. **Secrets:** never in DB, never committed. `test_credentials.md` holds
   **fictional** demo data only (project policy Rev. 24).
5. **Proxy (Rev. 41):** the webapp never sees the Docker socket; the proxy is
   strictly read-only (`/status`, `/logs`, `/containers`, `/connections`).
   Container actions happen only via CLI or the CINEHAUS Control Center.
6. **Dev hardening:** LDAP TLS off and phpLDAPadmin HTTP are acceptable ONLY
   for the local dev network; production requires LDAPS/TLS everywhere.

---

## 4. Component map (what changed in Rev. 33)

| Component | Path | Change |
|-----------|------|--------|
| OpenLDAP | `dev_and_test/docker_containers/docker-compose.yml` (profile `identity`) | new service + bootstrap LDIF templates (`dev_and_test/docker_containers/ldap/templates/*.ldif.tpl`, rendered to `ldap/generated/`) |
| phpLDAPadmin | same profile, port 8085 | new service |
| Nextcloud apps | `dev_and_test/docker_containers/bin/nc-provision.sh` | mail/calendar/tasks/deck/text + `user_ldap` config via occ |
| Talk | Talk app enabled via `nc-provision.sh`; optional coturn block in compose (commented, profile `talk`) | video experimental in dev; TURN snippet documented in compose |
| GUI | `dev_and_test/tools_dev/cinehaus_control_gui.py` | services ldap/lam + identity profile checkbox |
| Proxy | `dev_and_test/tools_dev/docker_proxy.py` | read-only status bridge since Rev. 41 (container actions via CLI/Control Center) |
| Webapp | `app/includes/ldap_client.php`, `nextcloud_client.php` | new PHP clients (graceful degradation without extensions) |
| Admin panel | `app/pages/admin_nextcloud.php` (portal tab) | NC portal deep links; the former `admin_ldap.php` was removed in Rev. 41 (LDAP SSO unchanged) |
| API | `app/api/index.php` | new read endpoints: `ldap_gruppen`, `ldap_benutzer`, `nc_dateien`, `nc_kalender` |
| Seeding | `dev_and_test/tools_dev/seed_infra.sh`, LDIF bootstrap | deterministic test identities + groupware data |
| Docs | this file, `API_SPECIFICATION.md`, READMEs, `test_credentials.md` | updated to Rev. 33 |