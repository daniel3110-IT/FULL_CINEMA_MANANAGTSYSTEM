# Local Admin & Offline Access — Production Without LDAP

> **Audience:** operators running **production without an LDAP directory**
> (offline / break-glass access). **Scope:** how the local administrator accounts
> are created, where the login data belongs, and why they carry full rights.
> Companion docs: [`quick_start.md`](quick_start.md) (clean DB) ·
> [`../operations/production_runbook.md`](../operations/production_runbook.md) ·
> [`../operations/initial_configuration.md`](../operations/initial_configuration.md).

---

## 1. The two local (offline) admin accounts

| Account | Created by | Purpose |
|---|---|---|
| Initial site admin (`role='mgmt'`, `auth_source='lokal'`) | `php dev_and_test/tes_seed/install_clean.php --login=<login> --password=<min10>` (or env `KINO_ADMIN_LOGIN` / `KINO_ADMIN_PASSWORD`) | Mode-A clean-install admin — the production empty-state bootstrap (works together with `database/master_db.sql`) |
| Dedicated website admin (default login `cinewebadmin`) | `php dev_and_test/tes_seed/ensure_webadmin.php --login=<login> --password=<min10>` (or env `KINO_WEBADMIN_LOGIN` / `KINO_WEBADMIN_PASSWORD`) | Optional local break-glass identity for the Website-Admin route group (Rev. 83, relaxed to RBAC by Rev. 92) |

Both: **argon2id** hash (`passwort_hashen()`), minimum 10 characters, login with
**username OR e-mail**, no LDAP connection required.

## 2. Where the login data lives (rule)

| What | Where |
|---|---|
| Real production login values | `.env` (gitignored) — keys `KINO_ADMIN_LOGIN`, `KINO_ADMIN_PASSWORD`, `KINO_WEBADMIN_LOGIN`, `KINO_WEBADMIN_PASSWORD` |
| Placeholders / variable contract | `.env.example` (committed, empty values) |
| Dev/Test **fictional** demo credentials | `dev_and_test/credentials/` · `test_credentials.md` (fictional only by design) |
| This guide | placeholders only (`«…»`) — **never real credentials in docs** (`AGENTS.md` §5: no secret outside the secret store) |

## 3. Step-by-step: production bootstrap without LDAP

```bash
# 1) environment
cp .env.example .env
#    edit: KINO_DB_HOST / KINO_DB_USER / KINO_DB_PASS / KINO_DB_NAME
#          KINO_DB_ROOT_USER / KINO_DB_ROOT_PASS   (for the DDL import)
#          KINO_ADMIN_LOGIN='«admin-login»'  KINO_ADMIN_PASSWORD='«min-10-chars»'
#          optional: KINO_WEBADMIN_LOGIN='cinewebadmin' KINO_WEBADMIN_PASSWORD='«min-10-chars»'

# 2) database: app user + grants, then the CLEAN master schema (zero demo rows)
mariadb -u root < app/sql/00_setup_db_and_users.sql
mariadb -u root < database/master_db.sql        # or: python3 dev_and_test/seed_cli.py schema

# 3) initial local admin (creates or resets the account; idempotent)
php dev_and_test/tes_seed/install_clean.php --login='«admin-login»' --password='«min-10-chars»'

# 4) optional dedicated website admin (creates/rotates; local-guarded)
php dev_and_test/tes_seed/ensure_webadmin.php --login='cinewebadmin' --password='«min-10-chars»'
```

**LDAP stays off by default:** `ldap_ist_aktiv()` resolves the tri-state
`ldap_aktiv` (`'1'` on · `'0'` off · `''` = `integration_enabled('ldap')`, default
OFF). To force it off explicitly set `CINEHAUS_INTEGRATION_LDAP=0` or the admin
switch `ldap_aktiv=0` (Admin → Externe Services → LDAP).

**Sign in:** `?seite=login` → tab **Website-Admin** (local-only) or **Mitarbeiter**
(local fallback when LDAP is off). The login path is the local `members` lookup
with `password_verify()` (`app/controllers/login.php`; LDAP is only queried in
the Mitarbeiter tab when `ldap_ist_aktiv()` is true).

## 4. Why the local admin can configure everything (full rights)

| Mechanism | Evidence (`app/includes/auth.php`) |
|---|---|
| Role hierarchy `kunde` ⊂ `mitarbeiter` ⊂ `mgmt` | `hat_rolle()` — level comparison |
| **`mgmt` short-circuit:** every permission check returns true | `hat_recht()` — `if (role === 'mgmt') return true;` (R-1) |
| Website-Admin group admits `mgmt` (or cinewebadmin or mapped permission) | `route_guard()` (`webadmin_seiten()` branch) |
| Container modes: admin/pos/control accept every non-`kunde` role; public accepts all | `login_domaene_ok()` (`app/includes/app_mode.php`) |
| Write guard `darf_schreiben()` true for `mgmt` | `auth.php` |

So a local `mgmt` account can reach every registered admin area — halls, films,
screenings, users, employees, system settings, modules, integrations — and set up
the whole system **without any LDAP**. (`admin_*` routes *without* a
`seiten_recht_map()` entry are default-deny for everyone — a new admin page opens
only after it is registered there.)

## 5. Known limitations

1. **No fallback on definitive LDAP rejection** (F-19/R-03): only relevant while
   LDAP is ON — a rejected LDAP login in the Mitarbeiter tab is final. The
   Website-Admin tab is local-only and unaffected.
2. **Kiosk session lockdown:** a POS kiosk session cannot leave the POS scope
   (`route_guard()`); use a normal login for administration.
3. **Setup-wizard UI is planned, not wired yet** (wave `refactor_media_data_separation`,
   slice P4). Today the CLI path in §3 is the supported production bootstrap.
4. **`admin_portale` (External Portals) is LDAP-only:** its controller guard
   (`ist_ldap_benutzer()` in `app/controllers/admin_portale.php`) answers 403 for
   local accounts — even `mgmt`. The page is obsolete and no longer in the
   navigation; every configuration area remains reachable.

## 6. Password reset / recovery (offline)

- Rerun `install_clean.php` — an existing login is updated (`role='mgmt'`,
  password reset); a new login is created as `mgmt`.
- Rerun `ensure_webadmin.php` — rotates the dedicated website admin.
- Both are CLI-only, audit-friendly and need no LDAP.

## 7. Security checklist before go-live

- [ ] Rotate `KINO_ADMIN_PASSWORD` / `KINO_WEBADMIN_PASSWORD` (min. 10 chars).
- [ ] `KINO_SECURE_COOKIES=1` behind TLS; production uses `KINO_DEBUG=0`.
- [ ] `.env` stays gitignored — never copy real values into docs or issues.
- [ ] Optional: keep `cinewebadmin` as break-glass only; day-to-day via RBAC roles.
- [ ] Verify: `grep -n "=== 'mgmt'" app/includes/auth.php` (line 524 = the mgmt
  short-circuit in `hat_recht()`) · `grep -n "function ldap_ist_aktiv" app/includes/ldap_config.php`.
