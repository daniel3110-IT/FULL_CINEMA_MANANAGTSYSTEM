# System Report — Dolibarr

> Generated: 2027-01-01T16:29:07Z · Base URL: `http://localhost:8092`
> Screenshots: 6 PNG · walkthrough logs: 1

## Walkthrough result (CDP, 1920×1080)

- `/` → 200 — login page (title "Benutzername @ 24.0.4").
- Login `admin` / `dolibarr` (DOLIBARR_ADMIN_LOGIN / DOLIBARR_ADMIN_PASSWORD default
  from `.env.example`) → **"Start - Dolibarr 24.0.4"** (`index.php?mainmenu=home`).
- Screens: `0001_landing.png`, `0010_login_screen.png`, `0011_login_filled.png`,
  `0012_after_login.png`, `0099_final_landing.png`.

## Data presence (REST API probe)

- `GET /api/index.php/products` with header `DOLAPIKEY: <DOLIBARR_API_KEY>` → **200**
  with product rows (e.g. id `133` …) — master data present.
- `DOLIBARR_API_KEY=cinehausdevshopkey2026` present in stack `.env`.

## Notes

- Version: Dolibarr **24.0.4**; standard username/password login form.
- **LDAP staff login** (Phase 1 probe): `super_admin` / `Admin#2026!` logs in
  successfully → "Start - Dolibarr 24.0.4" (LDAP auth provisioned via `svc_webapp`).
  Evidence: `phase1/evidence/p1_dol_ldap_login.txt`.

Evidence: `e2e_logs/walkthrough_08_dolibarr.md`, `screenshots/*.png`.
