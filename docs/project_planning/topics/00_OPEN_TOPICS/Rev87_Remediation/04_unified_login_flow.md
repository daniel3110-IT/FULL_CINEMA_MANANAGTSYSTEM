# 04 · Unified Credential Login (No SSO Button)

Status: **implemented** (Rev. 87) · Files: `app/views/login.php` ·
`app/controllers/login.php` · `app/includes/app_mode.php`

## Single credential form

The login page renders ONLY the form:

- **E-Mail oder Benutzername** + **Passwort** → `POST index.php?seite=login`
  (CSRF token from the form).
- The same form serves customers/members and staff/admin — the backend detects
  the account type automatically.

## Removed UI + flow

| Removed | Where |
|---|---|
| "Mit CINEHAUS SSO (Authentik) anmelden" button | `app/views/login.php` |
| GET SSO redirect block (`?sso=1`, auto-redirect) | `app/controllers/login.php` |
| `sso_dev_auto_login()` + `CINEHAUS_SSO_DEV_LOGIN` / `CINEHAUS_SSO_DEV_PASSWORD` | `app/controllers/login.php`, `docker_containers/.env`, `.env.example` |

The `sso` / `sso_callback` routes stay registered (return-path endpoints); they
are no longer linked from the login UI.

## Authentication chain (POST handler)

1. `login_gesperrt()` — 5 failures per email / 20 per IP in 15 min lockout.
2. **LDAP first** (when `ldap_ist_aktiv()` and the container mode is not
   `public`): `ldap_anmeldung()` searches the person by uid/mail, binds, JIT
   provisions the `Benutzer` row, syncs `MitarbeiterRolle` from LDAP groups
   (`Rolle = mgmt` for group `admins`, else `mitarbeiter`).
   A definitive LDAP rejection never falls back to the local table (F-19/R-03).
3. **Local DB fallback** when LDAP is not responsible (customer/member account
   or break-glass `cinewebadmin`): `Benutzer` by `Email`/`Name` +
   `password_verify()`, gated by `login_domaene_ok(rolle, app_modus())`.
4. Post-login redirect: `redirect_nach_login()` → explicit internal
   `?redirect=` → `seite(modus_start_route($modus))` — so admin/pos/control
   containers land on their own entry route (no 404).
5. POS mode marks the session `$_SESSION['kiosk'] = 1` (kiosk lockdown).
6. LDAP logins may trigger the Nextcloud SSO handoff (`sso_bridge.php`) when
   the bridge is active.

## Mode matrix

| Container mode | `login_domaene_ok` | Landing route |
|---|---|---|
| `public` (:8081) | `kunde` only (LDAP skipped) | `home` |
| `admin` (:8098) | staff/admin only | `admin_panel` |
| `pos` (:8099) | staff/admin only (+ kiosk session) | `admin_pos` |
| `control` (:8100) | staff/admin only | `cinema_control` |
| `all` (monolith) | everyone | `home` |

## Acceptance

```bash
# customer login
#   POST index.php?seite=login  email=test1@example.org passwort=Kunde#2026x  → 302 home
# LDAP staff login
#   POST index.php?seite=login  email=super_admin passwort=Admin#2026!        → 302 (admin_panel on :8098)
# wrong password → generic "E-Mail-Adresse oder Passwort ist falsch."
```

## Lockout note (login "fails" with correct credentials)

`login_gesperrt()` blocks an email after 5 failed attempts and an IP after 20
failed attempts within 15 minutes — during that window even correct credentials
return the generic error. Wait 15 minutes or clear the recent failures:

```bash
docker exec cinehaus-db mariadb -u root -p"$MARIADB_ROOT_PASS" cinemagsys \
  -e "DELETE FROM LoginVersuch WHERE Zeit > (NOW() - INTERVAL 15 MINUTE);"
```

