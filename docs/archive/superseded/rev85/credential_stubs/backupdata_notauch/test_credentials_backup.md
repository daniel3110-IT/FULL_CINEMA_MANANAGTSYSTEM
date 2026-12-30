# CINEHAUS — Test & Simulation Credentials (moved — pointer)

> **Stand:** 20.12.2026 (Rev. 61) · **Rev. 60C: the canonical credential folder is [`credentials/`](credentials/00_README.md)**
> — modular files (`01_ldap_accounts.md`, `02_app_accounts.md`, `03_rbac_matrix.md`,
> `04_seed_data.md`, `05_pos_simulation.md`), machine-readable
> [`credentials.json`](credentials/credentials.json) and `env_test.example`.
> Import contract, append rule and production boundary: `dev_and_test/credentials/00_README.md`.
> **Rev. 61:** POS payment simulator container `cinehaus-pos-simulator` (`services/pos_payment_simulator/`,
> `--profile sim`, `http://127.0.0.1:9090`; API contract: `docs/project/topics/_project-templates/02b_pos_payment_simulator_container.md`).
>
> **Scope:** This file contains **fictional test/demo data only**
> and is intentionally committed (removed from `.gitignore` in Rev. 24).
> Real, machine-specific secrets (DB password, real admin logins, API tokens)
> live **exclusively in the local `.env`** (gitignored, template: `.env.example`).
> Full setup guide: [`../docs/guides/03_guides/GUIDE_Test_Environment.md`](../docs/guides/03_guides/GUIDE_Test_Environment.md).
>
> ⚠️ **Legacy body below:** kept as historical reference until trimmed — for new work
> use `dev_and_test/credentials/` (single source: `credentials.json`).
---

## 0. Authentication Standard & LDAP Credentials (Rev. 43)

This section is the **authoritative reference** for every login flow (Website + OpenLDAP + phpLDAPadmin) and supersedes the older e-mail/full-name logins mentioned further below.

### 0.1 Authentication standard specification

| Where | Account class | Accepted login identifier(s) | Notes |
|---|---|---|---|
| Website (`index.php?seite=login`) | Application admin | `admin@cinehaus.local` | E-mail login, role `mgmt` |
| Website | Employee (Mitarbeiter) | `<first initial><lastname>` lowercase, e.g. `mmustermann` | Also accepts their e-mail and (via LDAP) `f.lastname` |
| Website | Customer (Kunde) | e-mail **or** username | unchanged (see §1) |
| OpenLDAP (bind/search) | Employee | `mail` (`flastname@cinehaus.local`) **or** `uid` (`f.lastname`) | e.g. `lbergmann@cinehaus.local` or `l.bergmann` |
| phpLDAPadmin | LDAP master admin | full DN `cn=admin,dc=cinehaus,dc=local` | **not** just `admin` (see 0.2) |

Canonical derivation for "Firstname Lastname" (all lowercase):

- **Website username** = `flastname` → Max Mustermann → `mmustermann`
- **LDAP `uid`** = `f.lastname` → Max Mustermann → `m.mustermann`
- **Email / `mail`** = `flastname@cinehaus.local` → `mmustermann@cinehaus.local`

The webapp resolves all three formats in `LdapClient::findePerson()` / `loginVarianten()` (Rev. 43): a website `flastname` is expanded to `f.lastname` and to `flastname@domain` before the LDAP filter runs, so `mmustermann`, `m.mustermann` and `mmustermann@cinehaus.local` all bind the same person. Website-local accounts additionally match `Benutzer.Email` or `Benutzer.Name` (= the `flastname`).

### 0.2 Master OpenLDAP & phpLDAPadmin credentials

| Item                             | Value                                                                              |
| -------------------------------- | ---------------------------------------------------------------------------------- |
| LDAP server (compose-internal)   | `ldap://ldap:389` (service `ldap`, dev profile `identity`)                         |
| Base DN                          | `dc=cinehaus,dc=local`                                                             |
| Organisation / Domain            | `CINEHAUS Kino` / `cinehaus.local`                                                 |
| **Master Bind DN** (`olcRootDN`) | `cn=admin,dc=cinehaus,dc=local`                                                    |
| **Master Password**              | `LDAP#Admin2026x` (value of `LDAP_ADMIN_PASS` in the gitignored `docker/dev/.env`) |
| phpLDAPadmin UI                  | http://localhost:8085                                                              |

> **Avoiding `Invalid DN syntax (34)`:** phpLDAPadmin authenticates with a **full DN**. In the *Login DN* field type `cn=admin,dc=cinehaus,dc=local` — typing only `admin` raises error 34. If you additionally see `Unable to connect to LDAP server ldap`, the ldap container is not healthy yet (`depends_on: service_healthy` waits for it) or the bootstrap volume is half-initialised → fix with `bash docker/dev/bin/ldap-reset.sh --yes`.

> The master `cn=admin,dc=cinehaus,dc=local` (olcRootDN) is **not** the same account as the application admin `uid=admin,ou=people,...` (mail `admin@cinehaus.local`) — see 0.3.

> **Login options (Rev. 44):** phpLDAPadmin offers two servers — *Login per uid*
> (type `admin` / `dkrause`, resolved via the `svc_webapp` search bind, so no
> `Invalid DN syntax (34)`) and *Login per DN* (full DN; guaranteed fallback incl.
> root `cn=admin`). Config: `docker/dev/phpldapadmin/config.php`, built with
> `docker/dev/phpldapadmin/Dockerfile`.

**Grant admins full write (ACL):** members of `cn=admins,ou=groups,dc=cinehaus,dc=local`
(including `uid=admin`) get read/write over `dc=cinehaus,dc=local`:

```bash
cd docker/dev && docker compose --profile identity up -d --build ldap lam && cd ../..
bash docker/dev/bin/apply-ldap-acl.sh --yes
```

The script backs up the existing `olcAccess`, replaces it with an ordered rule set
(userPassword: self/admin write; `children`: admins may add; `*`: admins full write)
and verifies **bind + write** as `uid=admin`. Re-run it after `ldap-reset.sh --yes`.

### 0.3 Application admin credentials (`admin@cinehaus.local`)

| Channel | Login | Password | Role |
|---|---|---|---|
| Website | `admin@cinehaus.local` | `Admin#2026!` (local break-glass hash, `AuthQuelle='lokal'`) | `mgmt` (global admin) |
| OpenLDAP | `uid=admin,ou=people,dc=cinehaus,dc=local` (`mail=admin@cinehaus.local`) | `Admin#2026!` (`LDAP_ADMIN_USER_PASS`) | group `admins` |

Break-glass: the website admin keeps a local argon2id hash, so it still logs in when LDAP is off. If your local `.env` sets `CINEHAUS_ADMIN_PASS`, that value wins for the host/LAMP install.

### 0.4 Employee test accounts (Mitarbeiter)

Password for every row: `Personal#26`. Website login = `flastname`; LDAP bind accepts the e-mail (`mail`) **or** `f.lastname` (`uid`).

| Full name | Website username (`flastname`) | LDAP username (`f.lastname`) | Email (`mail`) | Full LDAP DN | Role / groups |
|---|---|---|---|---|---|
| Lena Bergmann | `lbergmann` | `l.bergmann` | `lbergmann@cinehaus.local` | `uid=l.bergmann,ou=people,dc=cinehaus,dc=local` | mitarbeiter · box_office |
| Tim Rauber | `trauber` | `t.rauber` | `trauber@cinehaus.local` | `uid=t.rauber,ou=people,dc=cinehaus,dc=local` | mitarbeiter · projectionists |
| Miriam Schulz | `mschulz` | `m.schulz` | `mschulz@cinehaus.local` | `uid=m.schulz,ou=people,dc=cinehaus,dc=local` | mitarbeiter · admission, concessions_bar |
| Robert Kuhn | `rkuhn` | `r.kuhn` | `rkuhn@cinehaus.local` | `uid=r.kuhn,ou=people,dc=cinehaus,dc=local` | mitarbeiter · projectionists |
| Evelyn Sommer | `esommer` | `e.sommer` | `esommer@cinehaus.local` | `uid=e.sommer,ou=people,dc=cinehaus,dc=local` | mitarbeiter · marketing_events |
| David Krause | `dkrause` | `d.krause` | `dkrause@cinehaus.local` | `uid=d.krause,ou=people,dc=cinehaus,dc=local` | admins, theater_management, program_planning |
| Eva Testadmin (app admin) | `admin@cinehaus.local` | `admin` | `admin@cinehaus.local` | `uid=admin,ou=people,dc=cinehaus,dc=local` | mgmt · admins (pw `Admin#2026!`) |

Website-only staff (no LDAP account, login by simple username): `kasse`, `einlass`, `service`, `buchhaltung` (password `Personal#26`).

Verify the binds (dev stack):

```bash
# master LDAP admin (must NOT raise error 34)
docker exec cinehaus-ldap ldapwhoami -x -H ldap://localhost \
  -D "cn=admin,dc=cinehaus,dc=local" -w "$(grep '^LDAP_ADMIN_PASS=' docker/dev/.env | cut -d= -f2-)"
# employee by uid (f.lastname)
docker exec cinehaus-ldap ldapsearch -x -H ldap://localhost \
  -D "uid=l.bergmann,ou=people,dc=cinehaus,dc=local" -w "Personal#26" \
  -b "dc=cinehaus,dc=local" "(uid=l.bergmann)" mail uid
```

After changing the LDIF templates, re-render and rebuild the LDAP volume:

```bash
bash docker/dev/bin/ldap-render.sh
bash docker/dev/bin/ldap-reset.sh --yes
```

## 1. Web test accounts (local demo environment)

Demo passwords follow the **Rev. 30.3 policy** (client order): 11 characters
with upper case, lower case, digits and a special character — one password per
account class: customers/members `Kunde#2026x` · staff shared `Personal#26` ·
admin demo `Admin#2026!` (supersedes the former Rev. 16 unified password).
Passwords are stored as argon2id hashes in the database — never in plain text.

| Account                        | Username / Login                                                                                                                                                                                                                     | Password                                         | Role               | Notes                                                                                                                                                                                                                            |
| ------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------ | ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Main test account**          | `Test` or `test@example.org`                                                                                                                                                                                                         | `Kunde#2026x`                                    | kunde              | Documented primary test user (login accepts username OR email)                                                                                                                                                                   |
| Anna Beispiel                  | `anna.beispiel@example.org`                                                                                                                                                                                                          | `Kunde#2026x`                                    | kunde              | Seed users 100–105                                                                                                                                                                                                               |
| Bernd Müller                   | `bernd.mueller@example.org`                                                                                                                                                                                                          | `Kunde#2026x`                                    | kunde              | Seed users 100–105                                                                                                                                                                                                               |
| Carla Schmidt                  | `carla.schmidt@example.org`                                                                                                                                                                                                          | `Kunde#2026x`                                    | kunde              | Seed users 100–105                                                                                                                                                                                                               |
| David Hoffmann                 | `david.hoffmann@example.org`                                                                                                                                                                                                         | `Kunde#2026x`                                    | kunde              | Seed users 100–105                                                                                                                                                                                                               |
| Eva Testadmin                  | `eva.testadmin@example.org`                                                                                                                                                                                                          | `Kunde#2026x`                                    | mgmt               | Demo management account (seed only, never via web UI)                                                                                                                                                                            |
| Dashboard demo users           | `demo.*` (seeds 201–220)                                                                                                                                                                                                             | `Kunde#2026x`                                    | kunde              | 150 records for the statistics dashboard                                                                                                                                                                                         |
| **Test customers (8)**         | `test1@example.org` … `test8@example.org` (usernames `Test Kunde 1` … `Test Kunde 8`)                                                                                                                                                | `Kunde#2026x`                                    | kunde              | `seed_personal.php` (Rev. 30.1), IDs 110–117                                                                                                                                                                                     |
| **Staff demo (4 employees)**   | usernames `kasse` · `einlass` · `service` · `buchhaltung`                                                                                                                                                                            | `Personal#26` (**shared password for all four**) | mitarbeiter        | `seed_personal.php`, IDs 120–123; `einlass`/`buchhaltung` have NO email → demo of the username-only staff login; `Mitarbeiter` entries P-000101–P-000104                                                                         |
| **Admin demo**                 | `admin@cinehaus.local` (website e-mail login; LDAP `uid=admin`)                                                                                                                                                                                            | `Admin#2026!`                                    | mgmt               | `seed_personal.php`, ID 130 + `Mitarbeiter` P-000001 (role `admin` – "admins are employees too"). If the account already exists (e.g. created via `seed_mgmt.php`), its password is NOT changed – then your own password applies |
| **Member demos (2)**           | `mitglied@example.org` (yearly) · `mitglied.monat@example.org` (monthly)                                                                                                                                                             | `Kunde#2026x`                                    | kunde + membership | `seed_personal.php`, IDs 140–141 with active `MitgliedAbo` rows                                                                                                                                                                  |
| **Admin Haupt (2nd admin)**    | `admin.haupt@cinehaus.local` (username `Admin Haupt`)                                                                                                                                                                                | `AdminHaupt#2026!`                               | mgmt               | `seed_bulk.php` (Rev. 31), ID 160 + `Mitarbeiter` P-000002 (role `admin`). Second admin alongside the admin demo – same procedure as ID 130.                                                                                     |
| **Staff bulk (6, with names)** | Website login = `<first initial><lastname>` lowercase: `lbergmann` · `trauber` · `mschulz` · `rkuhn` · `esommer` · `dkrause` (LDAP: `f.lastname` e.g. `l.bergmann`, or e-mail `lbergmann@cinehaus.local`) | `Personal#26` (**shared password for all six**)  | mitarbeiter        | `seed_bulk.php`, IDs 170–175; `Mitarbeiter` P-000301–P-000306 (box office/admission/service/accounting/operations); website username `flastname`, LDAP uid `f.lastname`, mail `flastname@cinehaus.local` (Rev. 43, see §0.4).                |
| **Member bulk (20)**           | `mitglied01@example.org` … `mitglied20@example.org` (usernames `Mitglied 01` … `Mitglied 20`)                                                                                                                                        | `Kunde#2026x`                                    | kunde + membership | `seed_bulk.php`, IDs 180–199; alternating yearly/monthly `MitgliedAbo`; valid **from the next Monday until 31.12.2050** (client requirement).                                                                                    |

Seed commands (idempotent, fixed ID ranges):

```bash
php dev_and_test/tes_seed/seed_all.php         # Rev. 30: ONE command – users 100–105 incl. "Test",
                                   # staff/members via seed_personal.php (8 test users,
                                   # 4 employees, admin demo, 2 members), bookings
                                   # 9001–9099, vouchers 8001–8003, guestbook, 150
                                   # dashboard records, news, catalog, knowledge base.
                                   # Since Rev. 31 the chain also runs seed_bulk.php:
                                   # admin "Admin Haupt" (ID 160), 6 employees with names
                                   # (170–175), 20 members (180–199, valid from the next
                                   # Monday until 31.12.2050) + ~440 bulk records
                                   # (bookings 9500–9799 incl. seat occupancy/snacks,
                                   # vouchers 8500–8549, payment/invoice,
                                   # guestbook 7500–7549).
php dev_and_test/tes_seed/seed_sim_test_data.php  # optional: Rev. 24 payment + receipt sim records
```

> **SQL-only path (Rev. 31):** Without the PHP CLI the same accounts and
> bulk data can be loaded purely via SQL: `app/sql/00_setup_db_und_benutzer.sql`
> (database + user `cinehaus_app`@localhost/@127.0.0.1 with full privileges;
> set the password first) → `cinehausdb.sql` → `01_seed_konten.sql` (all
> accounts with fixed argon2id hashes; the existing `admin@cinehaus.local`
> receives the demo password documented here) → `02_seed_bulk.sql` (~440
> test records). Details + commands: `GUIDE_Test_Environment.md` section 2b.
> Generator of the hash files: `app/tools/generate_sql_seeds.py`.

Management accounts with their own passwords are created locally via
`dev_and_test/tes_seed/seed_mgmt.php <email> <password>` — choose values yourself; they are
deliberately **not** listed here (they go into your local notes/`.env`).
The script enforces a **minimum of 10 characters** — use a strong password
with upper/lower case, digits and a special character (Rev. 30.3 policy, e.g.
the documented `Admin#2026!` pattern).

## 2. Test vouchers (legacy stock, still valid locally)

| Code | Type |
|---|---|
| `CH-TEST01-BETRAG` | Fixed-amount voucher |
| `CH-TEST02-PROZENT` | Percentage voucher |
| `CH-TEST03-OFFEN` | Open/unredeemed |

New codes: Admin → Vouchers. Clean-up before production use: seeds do not exist
in production — delete by ID ranges (see `seed_test_data.php` header).

## 3. Payment simulators (Rev. 24 — fictional sandbox data)

Ephemeral Docker mocks from `simulations/` (start: `bash simulations/simctl.sh
start <service>` or the CINEHAUS Control Center). All data
below is **generated fiction** following recognizable public sandbox
conventions (official role models: Stripe test cards, PayPal sandbox accounts).
It can never work for real transactions.

| Service | Base URL | Key endpoints |
|---|---|---|
| PayPal mock | http://localhost:8081 | `GET /api/fake_data`, `POST /api/zahlung`, `GET /api/health` |
| Stripe mock | http://localhost:8082 | same shape (checkout/payment-intent flavored responses) |
| Credit card mock | http://localhost:8083 | adds Luhn validation of submitted numbers |
| Mail mock | http://localhost:8084 (SMTP :2525) | `POST /api/send`, `GET /api/mails`, web inbox at `/` |

(Quick usage/reference: see [`simulations/README.md`](simulations/README.md).)

Fixed scenario cards recognized by the mocks (Luhn-valid fakes):

| Card number (grouped) | Scenario |
|---|---|
| `4242 4242 4242 4242` (and any freshly generated 4242…/5555… numbers) | Payment succeeds |
| Ends on `0002` (e.g. `4000 0000 0000 0002`) | Declined — insufficient funds scenario |

Per container start, `GET /api/fake_data` returns fresh fake cards (brand,
expiry, CVC, holder), PayPal-style sandbox accounts (`buyer-sandbox-…@sandbox.example`)
and sample transaction IDs. The CLI seeder appends a snapshot of these to this
file's simulator section automatically.

## 4. Mail simulation

Mode `simulation` (Admin → System → E-Mail) delivers all outgoing mails to the
mail mock instead of a real server. Inspect via its web inbox
(http://localhost:8084/) or `GET /api/mails`. SMTP mode against a real server
(e.g. your own SMTP server) uses host/port/user from the admin panel; the password is only
referenced by environment-variable **name** (`mail_smtp_pass_env`).

## 5. Environment variable names (values never live here)

| Variable | Purpose |
|---|---|
| `KINO_DB_HOST` / `KINO_DB_USER` / `KINO_DB_PASS` / `KINO_DB_NAME` | Database access (app user is DML-only) |
| `KINO_API_TOKEN` | REST API v1 header `X-API-Token` |
| `KINO_WEBHOOK_SECRET` | HMAC signature for outgoing webhooks |
| `PAYPAL_CLIENT_ID` / `PAYPAL_CLIENT_SECRET` | PayPal **live** mode only |
| `STRIPE_SECRET_KEY` | Stripe **live** mode only |
| `KINO_SMTP_PASS` (or custom name) | SMTP password, referenced by name in Admin → System |

## 6. Rotation & production rules

- Rotate every credential before production; test accounts/seeds must not exist
  in production at all.
- Never add real secrets to this file — it is committed by design. Use `.env`.

## 7. Infrastructure Test Accounts (Rev. 33 – OpenLDAP / Groupware)

> Fictional demo data per project policy. Real local secrets live
> exclusively in `docker/dev/.env` (gitignored).
> Architecture: `docs/REQUIREMENTS_AND_ARCHITECTURE.md`.
> **Rev. 49:** Mailcow wurde komplett entfernt (kein `svc_mailcow`, kein `mailcow.conf`).

### 7.1 OpenLDAP (profile `identity`, service `ldap`, internal :389)

| Purpose | Bind DN | Password | Source |
|---|---|---|---|
| Admin (phpLDAPadmin/provisioning) | `cn=admin,dc=cinehaus,dc=local` | `LDAP_ADMIN_PASS` | `docker/dev/.env` (not here) |
| Webapp service account (read+write) | `cn=svc_webapp,ou=services,dc=cinehaus,dc=local` | `LDAP_BIND_PASS` | `docker/dev/.env` → rendered into `ldap/generated/` |
| Nextcloud (read-only) | `cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local` | `LDAP_NC_BIND_PASS` | `docker/dev/.env` |

Rev. 39: service accounts live in `ou=services` (not `ou=people`) and are
generated by `docker/dev/bin/ldap-render.sh` from `docker/dev/ldap/templates/*.tpl`
– **no** passwords in LDIF files (F-08).

Base DN: `dc=cinehaus,dc=local` · Structure: `ou=people` (inetOrgPerson),
`ou=groups` (groupOfUniqueNames), `ou=services` (simpleSecurityObject).
Web GUI: **http://localhost:8085** (phpLDAPadmin).

### 7.2 LDAP Employee Accounts (Bootstrap LDIF, First Boot)

Password policy as above (Rev. 30.3): admin `Admin#2026!` · staff shared `Personal#26`.

**Naming standard (Rev. 43):** `uid` = `f.lastname` (`l.bergmann`), `mail` = `flastname@cinehaus.local`
(`lbergmann@cinehaus.local`), website login = `flastname` (`lbergmann`). See §0 for the full specification.

| uid (`f.lastname`) | Name (cn) | E-Mail (`mail`) | Password | Role (title) | Department | Groups (Rev. 39) |
|---|---|---|---|---|---|---|
| `admin` | Eva Testadmin | admin@cinehaus.local | `Admin#2026!` | Filialleitung (branch management) · **Nextcloud Super Admin** | Management | `admins` |
| `d.krause` | David Krause | dkrause@cinehaus.local | `Personal#26` | Betriebsleiter (operations manager) | Management | `admins`, `theater_management`, `program_planning` |
| `l.bergmann` | Lena Bergmann | lbergmann@cinehaus.local | `Personal#26` | Kassierin (cashier) | Kasse (box office) | `box_office` (+ legacy `service_staff`) |
| `m.schulz` | Miriam Schulz | mschulz@cinehaus.local | `Personal#26` | Einlass (admission) | Service | `admission`, `concessions_bar` |
| `j.krueger` | Jonathan Krueger | jkrueger@cinehaus.local | `Personal#26` | Service und Konzession (service & concessions) | Service | `admission` |
| `t.rauber` | Tim Rauber | trauber@cinehaus.local | `Personal#26` | Vorspann (projection) | Technik (technical) | `projectionists` |
| `r.kuhn` | Robert Kuhn | rkuhn@cinehaus.local | `Personal#26` | Projectionist (Saal 1–5 / auditorium 1–5) | Technik (technical) | `projectionists` |
| `e.sommer` | Evelyn Sommer | esommer@cinehaus.local | `Personal#26` | Marketing | Marketing | `marketing_events` |
| `s.winter` | Sophie Winter | swinter@cinehaus.local | `Personal#26` | Presse- und Eventkoordination (press & event coordination) | Marketing | `marketing_events` |

> **Nextcloud Super Admin:** Mitglieder der LDAP-Gruppe `cn=admins` (also `admin` und
> `david.krause`) werden von `dev_and_test/docker_containers/bin/nc-provision.sh` in die lokale
> Nextcloud-Gruppe `admin` gespiegelt und sind damit **Nextcloud-Administratoren**.
> Login: `admin` (bzw. `admin@cinehaus.local`) / `Admin#2026!` — Web: http://localhost:8080,
> WebDAV/OCS mit Basic Auth `admin:Admin#2026!` (OCS `/cloud/users` → 200).
> Zusätzlich existiert ein lokaler Bootstrap-Admin `test` (Backend Database, nur Gruppe `admin`).
> Der in `.env` gesetzte `NEXTCLOUD_ADMIN_USER=NCAdmin` ist im Live-Stack nicht angelegt.

Staff passwords are likewise template values: `LDAP_ADMIN_USER_PASS`
(`admin`) and `LDAP_TEST_USER_PASS` (all other staff accounts) in
`docker/dev/.env`; the documented defaults are `Admin#2026!` and
`Personal#26` (see `docker/dev/.env.example`). `docker/dev/bin/ldap-render.sh`
renders them into `docker/dev/ldap/generated/10_test_users.ldif` and aborts if
either variable is missing. With an existing `ldap_data` volume, changed LDIFs
only take effect after
`docker compose rm -sf ldap && docker volume rm cinehaus-dev_ldap_data`.

### 7.3 Groups / Roles

Rev. 39: `admins` (global admin) + 8 roles `theater_management`,
`program_planning`, `box_office`, `admission`, `concessions_bar`,
`projectionists`, `marketing_events`, `accounting` – plus the legacy alias
`service_staff` (one revision only). Role mapping → webapp/NC:
`docs/archive/architecture_v2/06_integration_decoupling_rev39.md` §3.

### 7.4 URLs & Ports (Rev. 39)

| Service | URL/Endpoint | Profile |
|---|---|---|
| CINEHAUS app | http://localhost:8081 | core |
| Nextcloud (groupware) | http://localhost:8080 | `nextcloud` |
| phpMyAdmin | http://localhost:8082 | `tools` |
| phpLDAPadmin (IAM GUI) | http://localhost:8085 | `identity` |
| OpenLDAP | `ldap://ldap:389` (internal to the Compose network only) | `identity` |
| Payment simulators | http://localhost:8181 / 8182 / 8183 | sim (host) |
| Mail simulator | http://localhost:8184 · SMTP 2525 | sim (host) |
| Production (compose) | http://127.0.0.1:8090 | prod |

### 7.5 Nextcloud Service Account for Seeding & API

`tools/seed_infra.sh` and the `nc_*` API endpoints use a service account
(env names per the secrets policy, e.g. `NEXTCLOUD_SEED_USER` / app password):
generate the app password in Nextcloud → Einstellungen → Sicherheit
(“Settings → Security”) →

### 7.6 Webapp RBAC: Demo Accounts → Roles (Rev. 43)

Since Rev. 39 `seed_bulk.php`/`seed_personal.php` assign roles
(`MitarbeiterRolle`). Matrix for `tests/e2e_rbac.sh` (fictional passwords).
Website login = `flastname`; the admin logs in with `admin@cinehaus.local`:

| Login (webapp) | Password | Roles (ID) | Expectation (excerpt) |
|---|---|---|---|
| `kasse` | `Personal#26` | 3 box_office | `admin_reservations` 200 · `admin_snacks` 403 |
| `einlass` | `Personal#26` | 4 admission | `admin_reservations` 200 · `admin_vouchers` 403 |
| `service` | `Personal#26` | 5 concessions_bar | `admin_snacks` 200 · `admin_reservations` 403 |
| `buchhaltung` | `Personal#26` | 8 accounting | `admin_receipts` 200 · `admin_news` 403 |
| `lbergmann` | `Personal#26` | 3 | `admin_reservations` 200 · `admin_films` 403 |
| `trauber` | `Personal#26` | 4 | `admin_reservations` 200 · `admin_films` 403 |
| `esommer` | `Personal#26` | 7 | `admin_news` 200 · `admin_receipts` 403 |
| `dkrause` | `Personal#26` | 1 + 6 | `admin_news` 200 · `admin_statistics` 200 |
| `admin@cinehaus.local` | `Admin#2026!` | global admin (`mgmt`) | everything 200 (e.g. `admin_system`, `admin_containers`) |

Break-glass: `admin@cinehaus.local` (ID 130) also remains usable if LDAP fails,
because its hash is stored locally (`AuthQuelle='lokal'`). LDAP-provisioned
accounts have `PassHash='!ldap'` and **no** local fallback (by design).

### 7.7 Synthetic Test Data (Rev. 39)

| Generator | Area | Scope |
|---|---|---|
| `php dev_and_test/tes_seed/seed_synthetic.php` | IDs `50000–79999` (user slots of 2,500 each) | +40 per module (factor 1) … +2,480 (factor 62) |
| `php dev_and_test/tes_seed/seed_sim_test_data.php` | `Reservierung.Mail LIKE 'sim.kunde.%'` | 30 runs, now idempotent (`--keep` for repeated runs) |
| `php dev_and_test/tes_seed/seed_synthetic.php --ldif=…` | generated LDIF | `uid=syn.<name>` (LDAP parity test) |

Password of all synthetic accounts: `Synthetic#2026!` (fictional). All names/
addresses are invented; domains exclusively `example.org`/`cinehaus.local`.

“Geräte & Sitzungen” (“Devices & sessions”) → App password. Values exclusively in `.env`.

## 8. Archive & Catalog Test Accounts (Rev. 44, IDs 501–505)

Seeded by `app/sql/05_archive_seed_users.sql` (idempotent). Six accounts total
including the existing admin (ID 130). Passwords are argon2id hashes.

| ID | Name | Email | Password | Role | Membership | `MitgliedBis` |
|---|---|---|---|---|---|---|
| 501 | Peter Parkplatz | `peter.parkplatz@cinehaus.local` | `Personal#26` | mitarbeiter | keine | – |
| 502 | Sabine Service | `sabine.service@cinehaus.local` | `Personal#26` | mitarbeiter | keine | – |
| 503 | Max Mitglied | `max.mitglied@example.org` | `Kunde#2026x` | kunde | jahr | **2025-12-31** |
| 504 | Lisa Langzeit | `lisa.langzeit@example.org` | `Kunde#2026x` | kunde | jahr | **2025-12-31** |
| 505 | Karl Kostenlos | `karl.kostenlos@example.org` | `Kunde#2026x` | kunde | keine | – (no membership) |
| 506 | Archive Admin | `admin.archive@cinehaus.local` | `Admin#2026!` | mgmt | keine | – |

> The pre-existing primary demo admin (ID 130, `admin@cinehaus.local` /
> `Admin#2026!`) remains available; account 506 is the **1 admin** among the
> six new archive test accounts.

> **Membership note:** `2025-12-31` is in the past relative to 15 Dec 2026, so
> accounts 503/504 are **expired** (`MitgliedAbo.Status='abgelaufen'`). This is
> intentional to test expired-membership handling in the UI. Account 505 has
> **no** membership tier (`Mitgliedschaft='keine'`, no `MitgliedAbo` row).

**Catalog seeded alongside** (`app/sql/04_archive_seed_films.sql`): 5 running
movies, 5 upcoming, 30 past/archive films, **20 classics** (`is_classic=1`) and
**5 complete film series** (The Godfather · The Dark Knight · Back to the Future
· The Matrix · Jurassic Park, 3–6 parts each). Public archive:
`index.php?seite=archive` (alias `archiv`).

## 8.1 Media & Test-Film Seed (Rev. 46, M-6) — `app/sql/08_seed_media_and_test.sql`

Idempotent seed (fixed IDs, `INSERT IGNORE`): 9 fictional test films (IDs
100–108, all currently running, with DE+EN metadata and generated 2:3 WebP
posters in `app/media/movies/posters/`), 18 bookable screenings (IDs 200–217),
and a **Master Admin** account:

| Email | Password (fictional test value) | Role | Note |
|---|---|---|---|
| `admin@ki-cinehaus.local` | `Admin!Test2026` | `mgmt` | argon2id hash (PHP defaults t=4, m=65536, p=2); idempotent via `UQ_Benutzer_Email` |

> Posters are original, typography-free key art generated deterministically by
> `dev_and_test/tools_dev/generate_test_posters.py` (tier-1, stdlib + `cwebp`).
> Regenerate: `python3 dev_and_test/tools_dev/generate_test_posters.py`.

## 7.8 Stalwart Mail Server (Rev. 51 automation)

| Item | Value |
|---|---|
| Service | Stalwart Mail Server (`cinehaus-stalwart-mail`) |
| Domain | `inehaus.local` |
| Master account | `swadmin@inehaus.local` |
| Generated password | `iLQhAaTt4fUZiXXoRVav3QgF` |
| SMTP (submission, STARTTLS) | Host `stalwart-mail` port `587` (host-mapped `localhost:8587`) |
| SMTP (MX/relay) | Host `stalwart-mail` port `25` (host-mapped `localhost:8025`) |
| IMAP (TLS/SSL) | Host `stalwart-mail` port `993` (host-mapped `localhost:8993`) |
| Web admin UI | http://localhost:8091/admin |

> Generated automatically (random 24-char password). Nextcloud system SMTP is configured to use this account.

## 9. Rev. 53 — Seat holds, dynamic pricing, loyalty & QR test data (fictional)

> Everything in this section is **fictional test data by design** (see header).
> Schema + seeds: `sudo mariadb -u root < app/sql/cinehausdb.sql` (idempotent).

### 9.1 Seat hold (Sitzsperre) — 5-minute pessimistic lock

| Item | Value |
|---|---|
| Table | `Sitzsperre` (ID_Auffuehrung, Reihe, Spalte, ID_Benutzer, Erstellt) |
| Hold duration | 5 minutes (auto-expired by `sitzsperren_bereinigen(5)`) |
| Test | Open the seat map for a screening in two browser sessions; a held seat renders as `.sitz-gesperrt` (orange, disabled) in both views |
| Inspect | `SELECT * FROM Sitzsperre WHERE ID_Auffuehrung = <id>;` — rows disappear after a successful booking (released on commit) or after 5 minutes |
| Helpers | `app/includes/seats_lock.php`: `sitz_sperren()`, `sitz_entsperren()`, `gesperrte_sitze_holen()`, `sitzsperren_bereinigen()` |

### 9.2 Dynamic pricing rules (`Preisregel`) — seeded defaults

| Rule name | Weekday | Time window | Multiplier | Discount | Expected effect on Standard 8.50 € |
|---|---|---|---|---:|---|
| Weekend surcharge Saturday (+20%) | sa | — | 1.20 | — | 10.20 € |
| Weekend surcharge Sunday (+20%) | so | — | 1.20 | — | 10.20 € |
| Late-night surcharge (22:00-23:59, +10%) | — | 22:00–23:59 | 1.10 | — | 9.35 € (weekday night) |
| (Example custom rule) Matinee Mon–Fri 10–14 | one rule per weekday | 10:00–14:00 | 1.00 | 2.00 € | 6.50 € |

Admin CRUD: `?seite=admin_pricing_rules` (permission `pricing.manage`, mgmt-only).
Calculation chain: base seat price → pair surcharge → dynamic rule(s) → member discount → voucher.

### 9.3 Loyalty points (`TreuePunkte`) — test scenarios

| Item | Value |
|---|---|
| Defaults | `loyalty_points_per_euro = 10` · `loyalty_euro_per_100_points = 5.00` (Admin → `?seite=admin_loyalty`) |
| Earn | Booking of 20.00 € grants 200 points (recorded with source `booking`) |
| Bonus | Admin grants 500 bonus points to user #110 → balance 700 points |
| Value | 100 points = 5.00 € → 700 points = 35.00 € (redemption at checkout is a follow-up) |
| Inspect | `SELECT ID_Benutzer, TreuePunkteGuthaben FROM Benutzer ORDER BY TreuePunkteGuthaben DESC;` · `SELECT * FROM TreuePunkte WHERE ID_Benutzer = <id>;` |

### 9.4 QR e-ticket payload (`Reservierung.QrHash`)

| Item | Value |
|---|---|
| Creation | After every successful booking (`app/controllers/seats.php` → `qr_hash_fuer_reservierung()`) |
| Format | Signed JSON `{"p":"{…}","h":"<hmac-sha256>"}` — payload fields: `r` reservation ID, `c` booking number, `s` screening ID, `seats`, `t` unix timestamp |
| Key | `KINO_SECRET_KEY` via `secret_schluessel()` (`includes/secrets.php`); **no key → no QR hash (fail-closed)** |
| Validity | 24 hours (`qr_payload_pruefen()` rejects older payloads) |
| Inspect | `SELECT ID_Reservierung, BuchungsNummer, LEFT(QrHash, 60) FROM Reservierung ORDER BY ID_Reservierung DESC LIMIT 5;` |
| SVG preview | `qr_svg_erzeugen($qrJson)` (deterministic 21×21 matrix, no external library) |

### 9.5 Rev. 53 admin routes & permissions (mgmt global admin sees all)

| Route | Permission key | Notes |
|---|---|---|
| `admin_pricing_rules` | `pricing.manage` | CRUD for `Preisregel` (create/toggle/delete) |
| `admin_loyalty` | `loyalty.manage` | Rates, bonus grants, top-100 balances, per-user history (`?benutzer=<ID>`) |
| `admin_webhooks` | `webhooks.manage` | WebhookQueue view, retry now, run worker, clear; targets list |

### 9.6 API query-token rejection (Rev. 53, P1-4)

```bash
# must return HTTP 401 with error code query_token_deprecated (not counted in lockout)
curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8081/app/api/index.php?endpunkt=health&token=xyz'
# valid: token via header only
curl -s -H "X-API-Token: $KINO_API_TOKEN" 'http://localhost:8081/app/api/index.php?endpunkt=health'
```

### 9.7 Money columns (DECIMAL audit)

`Film.LogenPreis` and `Film.Preis` are now `DECIMAL(10,2)` (previously `double`).
All other money columns were already `DECIMAL`:
`Reservierung.GesamtPreis(8,2)`, `Zahlung.Betrag(8,2)`, `Rechnung.BetragNetto/Ust/Brutto(8,2)`,
`Sitzklasse.Preis(6,2)`, `Snack.Preis(6,2)`, `Gutschein.Wert(6,2)`, `MitgliedAbo.Preis(8,2)`,
`Res_position.Einzelpreis(6,2)`.

Check: `SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND COLUMN_NAME IN ('Preis','LogenPreis','GesamtPreis','Betrag','Wert') AND DATA_TYPE <> 'decimal';` → 0 rows expected.

## 10. Rev. 54 — QR ticket scan test data (fictional)

| Item | Value |
|---|---|
| Route | `?seite=admin_scan` (mgmt or permission `tickets.scan`) |
| Input | Paste the signed JSON payload from `Reservierung.QrHash` (copy from the latest-tickets table on the page) |
| Valid scan | reservation status switches `reserviert` to `abgeholt`; audit entry `ticket_scan` |
| Repeat scan | error: already redeemed (status: abgeholt) |
| Invalid payload | error: invalid QR code (HMAC mismatch or older than 24 h) |
| Key | `KINO_SECRET_KEY` must be set (fail-closed without it) |

## 11. Rev. 55 — Loyalty redemption, analytics & forecasting test data (fictional)

| Item | Value |
|---|---|
| Loyalty redemption | Combo checkout (`?seite=seats&screening=<id>&modus=combo`), logged-in user with >= 100 points: field `loyalty_redeem` (step 100, min 100, max = balance) |
| Redemption rate | `loyalty_euro_per_100_points` (default 5.00) -> 100 pts = 5.00 EUR discount |
| KPI aggregation | `php dev_and_test/tes_seed/aggregate_kpi.php --all` (or `--date=YYYY-MM-DD`) fills `TagesKPI` |
| Analytics page | `?seite=admin_analytics` (mgmt or `analytics.view`) — date range `von`/`bis` (YYYY-MM-DD) |
| Forecasting page | `?seite=admin_forecasting` (mgmt or `forecasting.view`) — button "Prognose erstellen" calls the configured LLM |
| Forecasting without AI | Expected friendly error "Forecast failed: ..." (no fatal) |

## 12. Rev. 56 — Multi-tenant & staff shifts test data (fictional)

| Item | Value |
|---|---|
| Tenant admin | `?seite=admin_tenant` (mgmt or `tenant.manage`) — create tenant, subdomain, JSON token overrides (only `--ch-*` keys) |
| Default tenant | ID 1 `CINEHAUS` (subdomain NULL); cannot be deleted |
| Token override example | `{"--ch-color-accent":"#00aa55","--ch-color-bg":"#001122"}` |
| Shift page | `?seite=admin_shifts` (mgmt or `shifts.manage`) — Start shift / End shift buttons for the logged-in user |
| Active shift check | `SELECT * FROM Schicht WHERE Status = 'aktiv';` |
| Shift audit | `AenderungsLog` entries `shift_start` / `shift_end` |

## 13. Rev. 63 — Expanded member & catalog seed data (fictional)

> All data fictional (project policy). Password for ALL Rev. 63 accounts: **`Kunde#2026x`**
> (argon2id, Rev. 30.3 policy). Requires the Rev. 63 schema block + seeders.

### 13.1 Seed commands (idempotent, fixed ID ranges)

```bash
sudo mariadb -u root < app/sql/cinehausdb.sql   # Rev. 63 block: 12 tables + 10 Benutzer columns + seeds
php dev_and_test/tes_seed/seed_all.php                        # chain incl. the 3 Rev. 63 seeders below
php dev_and_test/tes_seed/seed_movies_2026.php                # 22 films (IDs 401–422) + showtimes
php dev_and_test/tes_seed/seed_archive_collections.php        # 30 archive/classics (501–530) + 8 collections
php dev_and_test/tes_seed/seed_members_expanded.php           # 150 members (IDs 2001–2150) + satellites
```

### 13.2 Documented member logins (IDs 2001–2006, password `Kunde#2026x`)

| ID | Login (email) | Name | Tier / points | Membership | Edge case |
|---|---|---|---|---|---|
| 2001 | `standard.mitglied@example.org` | CineClub Standard | bronze · 120 | jahr (aktiv) | standard member |
| 2002 | `vip.mitglied@example.org` | CineClub VIP | gold · 2300 | jahr (aktiv) | VIP, newsletter+push opt-in, preferred hall 1 |
| 2003 | `platinum.mitglied@example.org` | CineClub Platin | platinum · 5200 | jahr (aktiv) | top tier, preferred hall 7 (IMAX), OmU |
| 2004 | `minor.mitglied@example.org` | CineClub Minor | bronze · 40 | keine | **minor (DOB 2012-05-14)** — FSK edge case |
| 2005 | `expired.mitglied@example.org` | CineClub Abgelaufen | silver · 800 | jahr (**abgelaufen**) | expired `MitgliedAbo` (Status `abgelaufen`) |
| 2006 | `inactive.mitglied@example.org` | CineClub Inaktiv | bronze · 0 | keine | **`Aktiv = 0`** inactive account |

**Generic members:** `mitglied2007@example.org` … `mitglied2150@example.org` (144 accounts,
mixed tiers/cities/genres, ~30 % yearly + ~15 % monthly memberships, 10 more minors, some
with accessibility flags). **Membership ID format:** `CH-M-002001` … `CH-M-002150` + signed
`QrMitgliederCode`. **Loyalty:** 4 tiers (`SELECT * FROM TreueStufe`), 5 reward templates
(`TreuePraemie`), sample vouchers `CH-LOY-02001`-style (`MitgliedPraemie` for selected members).
**Group bookings:** 5 seeded groups — inspect `SELECT Code, Status, GesamtBetrag FROM GruppenBuchung ORDER BY ID_Gruppe;`
(2–4 seats each, participants in `GruppenTeilnehmer`).

### 13.3 Catalog & archive seeds

| Seed | IDs | Content |
|---|---|---|
| `seed_movies_2026.php` | Film 401–422 | 12 Now Showing (premiere 2026-11-12 … 2026-12-18, 3 showtimes each) + 10 Upcoming (premiere 2027-01-14 … 2027-06-10); fictional titles, DE+EN metadata |
| `seed_archive_collections.php` | Film 501–530; Kollektion 1–8 | 20 classics (`is_classic=1`, Aktiv=1) + 10 archive (`Aktiv=0`) + 8 collections (70er Kult-Klassiker, 80er Blockbuster, 90er Meisterwerke, Oscar-Gewinner, 4K-Restaurierungen, Sci-Fi Saga Marathon, Horror Night, Familien-Matinee) |

**Catalog derivation:** Now Showing = `Aktiv=1 AND Premiere <= CURDATE()` · Upcoming =
`Aktiv=1 AND Premiere > CURDATE()` · Archive = `Aktiv=0` · Classics = `is_classic=1`.
