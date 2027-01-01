# System Report — Invoice Ninja

> Generated: 2027-01-01T16:29:07Z · updated after login fix · Base URL: `http://localhost:8093`
> Screenshots: 7 PNG (login) + sso_login set + 17-section walkthrough (`screenshots/sso_super_admin/`)

## 1. Initial state — local email/password login has no account

- `/` → 302 → `/login` — SPA login "Invoice Ninja: Login" (2-step: e-mail → Continue → password).
  The page also offers **"Sign in with Authentik SSO"**.
- `admin@cinehaus.local` → Continue → **"Email is invalid"**; API `POST /api/v1/login` → 400
  `{"message":"These credentials do not match our records"}`.
- `.env` has **no `INVOICE_NINJA_ADMIN_PASSWORD`**; `seed_invoiceninja_demo.py` prerequisite
  ("create admin once in the web UI") was never fulfilled.
- → original finding **F-07**.

## 2. Login blocker resolution (documented, task login-exception)

The compose stack configures Invoice Ninja for **Authentik OIDC** (`OIDC_ISSUER:
http://authentik-server:9000/application/o/cinehaus-invoiceninja`, `OIDC_AUTO=true`).
Two blockers were found and removed for the audit:

1. **Hostname `authentik-server` is Docker-internal** → not resolvable from the host
   (Chrome error DNS_PROBE_FINISHED_NXDOMAIN). Fix for the audit browser: start Chrome with
   `--host-resolver-rules='MAP authentik-server 127.0.0.1'` (Authentik is published on
   `localhost:9000`). Workspace audit tooling: CDP port 9334.
2. **Authentik username is `sso_super_admin`** (email `super_admin@cinehaus.local`), not
   `super_admin`. Verified via Authentik API (`/api/v3/core/users/` with the
   `AUTHENTIK_BOOTSTRAP_TOKEN` from stack `.env`): users = `akadmin`, `sso_super_admin`,
   `ak-outpost-…` service account.

**Successful SSO login (1:1 log: `e2e_logs/sso_login.md`, screenshots `sso_030`–`sso_040`):**
Invoice Ninja `/login` → click "Sign in with Authentik SSO" → Authentik flow
(`/if/flow/default-authentication-flow/`, Lit Web Components → Shadow DOM) →
`ak-stage-identification` `input[name=uidField]` = `sso_super_admin` → Log in →
password stage `Admin#2026!` → OIDC callback → **`http://localhost:8093/dashboard`**
(title "Invoice Ninja: Dashboard").

## 3. Post-login audit walkthrough (`e2e_logs/walkthrough_sso_super_admin.md`)

17 steps, screenshots `screenshots/sso_super_admin/0001…0017`:
dashboard · clients · products · invoices · recurring_invoices · payments · quotes ·
credits · projects · tasks · vendors · purchase_orders · expenses · recurring_expenses ·
transactions · reports — all HTTP 200.

## 4. Data presence (verified in UI)

- **Clients** (10+): Nordwind Logistik GmbH, Alster & Partner Werbeagentur GmbH,
  Licht & Ton Hamburg GmbH, Projektionsdienst Altona e.K. … (created 29/Dec/2026)
- **Products**: GEMA-Gebühr (Musiknutzung) $95, Saalmiete inkl. Bestuhlung $350,
  Marketing und Werbematerial $120, Servicepersonal Veranstaltungsbetreuung $180,
  Filmvorführung – Eintritt …
- **Invoices**: RE-2026-0014 … RE-2026-0011 (statuses Paid / Past Due, dates Apr–Jun 2026)
- → demo data EXISTS; the earlier assumption "no data" was wrong.

## 5. Observations after login

- Company name shows **"Untitled Company"** (company details not configured) — see
  `/settings/company_details`.
- `/vendors` opens a **"Vendor Portal"** page (title "Vendor") instead of the vendor list.
- Local login (email/password) remains unusable (no local admin account) — only SSO works;
  the documented `INVOICE_NINJA_ADMIN_*` .env pair is still absent.
- OIDC issuer hostname (`authentik-server`) is not resolvable from the host — only from
  inside the Docker network (host needs localhost:9000).

Evidence: `e2e_logs/sso_login.md`, `e2e_logs/walkthrough_sso_super_admin.md`,
`reports/walkthrough_sso_super_admin.csv`, `screenshots/sso_super_admin/*.png`.
