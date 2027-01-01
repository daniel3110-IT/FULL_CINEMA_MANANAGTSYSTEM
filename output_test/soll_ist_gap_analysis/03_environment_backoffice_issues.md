# 03 — Environment & Backoffice Issues (stability, integrations, master/test data)

> Audit date: 2027-01-01 · read-only audit · evidence paths relative to `output_test/`

## 1. Live surface inventory (all 10 probed ports)

| Port | Surface | HTTP | State |
|---:|---|---|---|
| 8081 | Public Web | 200 | running |
| 8098 | Management Center | 302 → login | running |
| 8099 | POS Kiosk | 302 → `?seite=login&rolle=mitarbeiter` | running |
| 8100 | CinemaControl WEB | 302 → `?seite=login&rolle=mitarbeiter` | running |
| 8101 | Kino-Display | 302 → `/index.php?key=<code>` | running (pairing screen) |
| 8080 | Nextcloud | 302 → /login | running |
| 8092 | Dolibarr | 200 | running |
| 8093 | Invoice Ninja | 200 (SPA login) | running — SSO via Authentik OK (F-07 resolved for audit) |
| 8082 | phpMyAdmin | 200 | running |
| 8085 | phpLDAPadmin | 200 | running |

Reference: `logs/batch_walkthrough.log`, `logs/surface_probes.md`.

## 2. Backoffice data / integration findings

### 2.1 Invoice Ninja — local login blocked; RESOLVED via Authentik OIDC SSO (F-07)
- Login UI (`/login`, 2-step: e-mail → continue) answers "Email is invalid" for the
  documented admin `admin@cinehaus.local`; API `POST /api/v1/login` → HTTP 400
  `{"message":"These credentials do not match our records"}`.
- `dev_and_test/docker_containers/.env` has no `INVOICE_NINJA_ADMIN_PASSWORD`
  (documented prerequisite of `seed_invoiceninja_demo.py`).
- **Resolution (login exception):** compose configures Authentik OIDC
  (`OIDC_ISSUER=http://authentik-server:9000/application/o/cinehaus-invoiceninja`,
  `OIDC_AUTO=true`). Two blockers removed for the audit:
  1. Chrome host-resolver `MAP authentik-server 127.0.0.1` (Authentik lives on
     localhost:9000; the docker-internal hostname is not resolvable from the host);
  2. The Authentik username is **`sso_super_admin`** (email super_admin@cinehaus.local),
     not `super_admin` — users in Authentik (`/api/v3/core/users/`):
     `akadmin`, `sso_super_admin`, `ak-outpost-…` service account.
- **Result:** SSO login OK → `http://localhost:8093/dashboard`; 17-section walkthrough
  (dashboard, clients, products, invoices, …) all 200; data present (clients like
  Nordwind Logistik GmbH, products like Saalmiete $350, invoices RE-2026-0014…).
- Residual after login: company name shows **"Untitled Company"**; `/vendors` renders a
  "Vendor Portal" page instead of the vendor list; local admin still never provisioned.

### 2.2 Nextcloud — running, data present
- NCAdmin / stack password logs in (`/apps/dashboard/`, title "Dashboard - Nextcloud").
- WebDAV PROPFIND `/remote.php/dav/files/NCAdmin/` → 207, 26 entries:
  `Cinehaus/`, `E-Mail-Test/`, `Theaterleitung/`, `Vertrieb Events/`,
  `Geschäftsführung/`, `Technik/`, `Templates/`, `Vorlagen/`, `Documents/` + defaults.
- LDAP-account login to Nextcloud (super_admin) not exercised (NCAdmin succeeded first).

### 2.3 Dolibarr — running, data present
- `admin` / `dolibarr` login OK → "Start - Dolibarr 24.0.4".
- REST API with `DOLIBARR_API_KEY` → `/api/index.php/products` HTTP 200 with rows.

## 3. Authentication / lockout environment behaviour

1. **IP lockout is live** (`docs` say: 5 failures per e-mail or 20 per IP per 15 min):
   the audit's negative username probes (12) + 4 manual negatives accumulated to 20
   failures; from the 20th failure onward even **valid** credentials were rejected
   (observed 16:11:49Z on `mitglied@example.org`, previously verified OK) until the
   15-minute window passed. Evidence: `logs/login_sweep_app.csv` + email sweep CSV.
2. **LDAP login sweep:** all 253 LDAP accounts (super_admin, qa01, qa02,
   emp001…emp250) logged in successfully on :8098 → `logs/login_sweep_ldap.csv`
   (total=253 ok=253).
3. **App account sweep (username):** 1 ok (`Test`), 12 fail → guard stop
   (`logs/login_sweep_app.csv`). **Email sweep:** 13 ok then lockout artifacts;
   see §3.1. Verified working emails: `test@…`, `test1..8@…`, `anna.beispiel@…`,
   `bernd.mueller@…`, `carla.schmidt@…`, `david.hoffmann@…` (+ later part-2 sweep).
4. Failing documented credentials: `peter.parkplatz@cinehaus.local` (`Personal#26`) and
   `admin@ki-cinehaus.local` (`Admin!Test2026`) → F-02.

## 4. Runtime anomalies observed

| Where | What | Evidence |
|---|---|---|
| `admin_craft` | super_admin 404 (2 console errors); qa01/qa02 405 | `02_management/reports/walkthrough_*.csv` |
| `?seite=pos` on :8099 | 404 (expected pairing route lives on :8081 → 200) | `03_pos_kiosk/.../walkthrough_super_admin.md` step 4 |
| `?seite=display` on :8101 | 404, title still "Kino-Display", 1 console error | `05_kino_display/.../walkthrough_anon.md` step 2 |
| `?seite=logout` on :8099/:8100 | 404 | step 7 / step 6 of respective walkthroughs |
| 400 routes without params | `film`, `screening`, `seats` (all accounts) | all route CSVs |
| Console errors on 4xx pages | 1–2 per error page | notes in CSVs |
| No horizontal overflow | 0px across all 1920×1080 captures | notes in CSVs |

## 5. Test-host environment notes

- No `docker` CLI in the audit shell; no `playwright` module installed; the repo's
  `scripts/audit_e2e_screenshots.py` (Playwright + `.venv_audit`) cannot run as
  documented → the audit used a stdlib-only CDP client (`output_test/scripts/cdp.py`)
  with system Chrome 159 at `/opt/google/chrome/chrome` (present).
- The template library path `../AI_PROJECT_TEMPLATES` was not present on disk
  (local template routing unavailable; audit used `docs/reference/audit/` instead).
- `output_test/` was empty at audit start.
