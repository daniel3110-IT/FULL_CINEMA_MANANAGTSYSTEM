# 02 · Website Accounts (fictional test data)

> Extracted from `test_credentials.md` §0.3/0.4, §1, §8, §8.1 (Rev. 60C).
> Password policy (Rev. 30.3): one password per account class —
> customers/members `Kunde#2026x` · staff `Personal#26` · admin demo `Admin#2026!`.
> Storage: argon2id hashes in the database — never plain text.

## Application admin (break-glass)

| Channel | Login | Password | Role |
|---|---|---|---|
| Website | `admin@cinehaus.local` | `Admin#2026!` | `mgmt` (global admin, `AuthQuelle='lokal'`) |
| OpenLDAP | `uid=admin,ou=people,dc=cinehaus,dc=local` | `Admin#2026!` | group `admins` |

## Website-Admin account (cinewebadmin, Rev. 83 — fictional demo value)

| Channel | Login | Password | Scope |
|---|---|---|---|
| Website-Admin section (`admin_panel`, users, employees, system, integrations) | `cinewebadmin` | `WebAdmin#2026!` | sole identity admitted (ADR-Rev83-02); LDAP/SSO staff are denied there |

Provision/rotate: `php app/cli/ensure_webadmin.php --login=cinewebadmin --password='<min 10 chars>'`
(real value: `KINO_WEBADMIN_PASSWORD` in `.env` only).

## Staff website logins (seed accounts)

| Login (`flastname`) | Password | Roles | Note |
|---|---|---|---|
| `kasse` | `Personal#26` | `box_office` (ID 3) | Demo cashier — `admin_reservations` 200 · `admin_snacks` 403; **`admin_pos` 200 (pos.use, Rev. 60A)** |
| `einlass` | `Personal#26` | `admission` (ID 4) | username-only login demo (no email) |
| `service` | `Personal#26` | `concessions_bar` (ID 5) | `admin_snacks` 200 · `admin_reservations` 403 |
| `buchhaltung` | `Personal#26` | `accounting` (ID 8) | `admin_receipts` 200 · `admin_news` 403 |
| `lbergmann` | `Personal#26` | `box_office` | LDAP-linked staff (see 01_ldap_accounts.md) |
| `trauber` | `Personal#26` | `projectionists` | LDAP-linked staff |
| `esommer` | `Personal#26` | `marketing_events` | LDAP-linked staff |
| `dkrause` | `Personal#26` | 1 + 6 (`theater_management`, `program_planning`) | `admin_news` 200 · `admin_statistics` 200 |
| `admin@cinehaus.local` | `Admin#2026!` | global admin (`mgmt`) | everything 200 (e.g. `admin_system`, `admin_containers`) |

## Customer & member demos (excerpt)

| Account | Login | Password | Role |
|---|---|---|---|
| Main test account | `Test` or `test@example.org` | `Kunde#2026x` | `kunde` |
| Seed users 100–105 | `anna.beispiel@example.org` … | `Kunde#2026x` | `kunde` |
| Test customers 8 | `test1@example.org` … `test8@example.org` | `Kunde#2026x` | `kunde` |
| Member demos 2 | `mitglied@example.org` · `mitglied.monat@example.org` | `Kunde#2026x` | `kunde` + membership |
| Member bulk 20 | `mitglied01@example.org` … `mitglied20@example.org` | `Kunde#2026x` | `kunde` + membership |

Second admin (seed_bulk): `admin.haupt@cinehaus.local` / `AdminHaupt#2026!` (ID 160, `mgmt`).

## Archive & catalog accounts (Rev. 44, IDs 501–506)

| ID | Name | Email | Password | Role |
|---|---|---|---|---|
| 501 | Peter Parkplatz | `peter.parkplatz@cinehaus.local` | `Personal#26` | mitarbeiter |
| 502 | Sabine Service | `sabine.service@cinehaus.local` | `Personal#26` | mitarbeiter |
| 503 | Max Mitglied | `max.mitglied@example.org` | `Kunde#2026x` | kunde (expired membership) |
| 504 | Lisa Langzeit | `lisa.langzeit@example.org` | `Kunde#2026x` | kunde (expired membership) |
| 505 | Karl Kostenlos | `karl.kostenlos@example.org` | `Kunde#2026x` | kunde (no membership) |
| 506 | Archive Admin | `admin.archive@cinehaus.local` | `Admin#2026!` | mgmt |

## Media seed master admin (Rev. 46, `08_seed_media_and_test.sql`)

| Email | Password | Role |
|---|---|---|
| `admin@ki-cinehaus.local` | `Admin!Test2026` | `mgmt` |

## Synthetic test data accounts (Rev. 39)

`php app/cli/seed_synthetic.php` — IDs `50000–79999` (uid `syn.<name>`),
password `Synthetic#2026!` (fictional).

## Creating own management accounts

`app/cli/seed_mgmt.php <email> <password>` — min. 10 characters (Rev. 30.3 policy);
values are deliberately NOT listed here (local notes / `.env`).

## Rev. 85 — Zero local staff credentials
- Staff authenticate ONLY via LDAP (`PassHash = !ldap`, `AuthQuelle = ldap`).
- LDAP staff DB band 80000-80252 (super_admin, qa01, qa02, emp001-250) via `php app/cli/seed_rev85.php`. 
- Local customer accounts keep argon2id (`Kunde#2026x`). `cinewebadmin` break-glass retained (ADR-Rev83-02). 
- Local staff logins (kasse/einlass/service/buchhaltung) are superseded — use LDAP uids above. 
