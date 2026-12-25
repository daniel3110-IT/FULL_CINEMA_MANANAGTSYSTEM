# 02 · Website Accounts (fictional test data)

> Extracted from `test_credentials.md` §0.3/0.4, §1, §8, §8.1 (Rev. 60C; Rev. 87 cleanup).
> Password policy: customers/members `Kunde#2026x` · LDAP staff `Staff#2026x` /
> `Admin#2026!` (see `01_ldap_accounts.md`). Rev. 87: all staff/employee logins
> live in LDAP only — no local DB staff seeds remain.
> Storage: argon2id hashes in the database — never plain text.

## Staff & admin accounts — LDAP only (Rev. 87)

All staff, employees and admins authenticate via OpenLDAP (synced with the
Authentik IdP) — there are **no local DB staff website seeds** anymore:

| Channel | Login (`uid`) | Password | Role |
|---|---|---|---|
| OpenLDAP (web login) | `super_admin` | `Admin#2026!` | `mgmt` (group `admins`) |
| OpenLDAP (web login) | `qa01` · `qa02` | `Staff#2026x` | `mitarbeiter` (role groups) |
| OpenLDAP (web login) | `emp001` … `emp250` | `Staff#2026x` | `mitarbeiter` |

Details, groups and DN layout: [`01_ldap_accounts.md`](01_ldap_accounts.md).
The former `admin@cinehaus.local` local admin seed was removed in Rev. 87.

## Website-Admin account (cinewebadmin, Rev. 83 — fictional demo value)

| Channel | Login | Password | Scope |
|---|---|---|---|
| Website-Admin section (`admin_panel`, users, employees, system, integrations) | `cinewebadmin` | `WebAdmin#2026!` | sole identity admitted (ADR-Rev83-02); LDAP/SSO staff are denied there |

Provision/rotate: `php app/cli/ensure_webadmin.php --login=cinewebadmin --password='<min 10 chars>'`
(real value: `KINO_WEBADMIN_PASSWORD` in `.env` only).

## Customer & member demos (excerpt)

| Account | Login | Password | Role |
|---|---|---|---|
| Main test account | `Test` or `test@example.org` | `Kunde#2026x` | `kunde` |
| Seed users 100–105 | `anna.beispiel@example.org` … | `Kunde#2026x` | `kunde` |
| Test customers 8 | `test1@example.org` … `test8@example.org` | `Kunde#2026x` | `kunde` |
| Member demos 2 | `mitglied@example.org` · `mitglied.monat@example.org` | `Kunde#2026x` | `kunde` + membership |
| Member bulk 20 | `mitglied01@example.org` … `mitglied20@example.org` | `Kunde#2026x` | `kunde` + membership |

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

## Rev. 87 — LDAP-only staff + unified credential login

- Staff authenticate ONLY via LDAP (`PassHash = !ldap`, `AuthQuelle = ldap`).
- LDAP staff DB band 80000-80252 (super_admin, qa01, qa02, emp001-250) via
  `php app/cli/seed_rev85.php`.
- Local customer accounts keep argon2id (`Kunde#2026x`). `cinewebadmin`
  break-glass retained (ADR-Rev83-02).
- Removed for good: the local DB staff seeds `kasse`, `einlass`, `service`,
  `buchhaltung`, `lbergmann`, `trauber`, `esommer`, `dkrause` and the local
  admin seed `admin@cinehaus.local` (seeders `seed_personal.php` /
  `seed_bulk.php` + this doc).
- The login page shows ONLY the single credential form
  ("E-Mail oder Benutzername" + "Passwort") — the frontend
  "Mit CINEHAUS SSO (Authentik) anmelden" button and the former Rev. 86 dev
  auto-login fallback were removed. The backend auto-detects the account type:
  LDAP-first (staff/admin), then the local Benutzer table (customers/members).
- Interactive login test matrix (all accounts): log in via
  `POST index.php?seite=login` (CSRF token from the form). Note the lockout:
  5 failures per email or 20 per IP in 15 minutes block further attempts.
