# System Report — Nextcloud

> Generated: 2027-01-01T16:29:07Z · Base URL: `http://localhost:8080`
> Screenshots: 6 PNG · walkthrough logs: 1

## Walkthrough result (CDP, 1920×1080)

- `/` → 302 to `/login` (title "Anmelden – Nextcloud") — `0001_landing.png`
- Login with `NCAdmin` (NEXTCLOUD_ADMIN_USER/PASS from stack `.env`) →
  **Dashboard - Nextcloud** (`/apps/dashboard/`) — `0012_after_login.png`.

## Data presence (WebDAV probe)

`PROPFIND /remote.php/dav/files/NCAdmin/` (Basic auth) → **207**, 26 entries:
`Cinehaus/`, `E-Mail-Test/`, `Theaterleitung/`, `Vertrieb Events/`,
`Geschäftsführung/`, `Technik/`, `Templates/`, `Vorlagen/`, `Documents/` + Nextcloud defaults.

## Notes

- Docs (`02_app_accounts.md`) list only LDAP `super_admin` for web login; the Nextcloud
  admin comes from the stack `.env` (`NEXTCLOUD_ADMIN_USER=NCAdmin`).
- **LDAP staff login attempts** (Phase 1): `super_admin`, `super_admin@cinehaus.local`
  and `qa01` with their LDAP passwords → all rejected (redirect back to
  `/login?direct=1&user=…`). Only the local `NCAdmin` account works.
  Evidence: `phase1/evidence/p1_nc_ldap_login2.txt`.

Evidence: `e2e_logs/walkthrough_06_nextcloud.md`, `screenshots/*.png`.
