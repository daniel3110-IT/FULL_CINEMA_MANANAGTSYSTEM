# 05 — Native Software Feature Comparison (Nextcloud · Invoice Ninja · Dolibarr)

> Audit date: 2027-01-01 · Phase 2 report · evidence in `06_nextcloud/`, `07_invoice_ninja/`, `08_dolibarr/`
> Compared: live Dev/Test environment vs. the standard/built-in feature set of the
> installed software versions (probed via UI nav + OCS/API capabilities).

## 1. Nextcloud (localhost:8080)

**OCS capabilities** (`/ocs/v2.php/cloud/capabilities`, Basic NCAdmin):
`activity, app_api, bruteforce, calendar, circles, client_integration, core, dav,
downloadlimit, files, files_sharing, groupfolders, notifications, password_policy,
provisioning_api, recommendations, richdocuments, spreed, systemtags, theming,
user_status, weather_status`

| Native feature | State in Dev/Test | Evidence |
|---|---|---|
| Files / WebDAV | ✅ 26 entries (Cinehaus/, E-Mail-Test/, Theaterleitung/, Vertrieb Events/, Geschäftsführung/, Technik/, Templates/, Vorlagen/, Documents/ + defaults) | WebDAV PROPFIND 207 (07 WF-05) |
| Upload / Download | ✅ MKCOL 201 · PUT 201 · GET 200 content verified | WF-05 steps 1–3 |
| Sharing (public link) | ✅ OCS share created (id 10848, token `Do8gDxsFWixd…`), deleted again | WF-05 steps 5–6 |
| Talk (spreed) | ✅ conversations visible on dashboard: „Allgemein-Chehaus", „Events-Planung", „Technik-Support", „Marketing" | nav probe (`/tmp` transcript) |
| Calendar / Deck / Circles / Groupfolders / Richdocuments / Systemtags / Activity / Notifications / User status / Weather | capability advertised; content not exercised in this audit | capabilities list |
| Login | ✅ NCAdmin (stack .env) → Dashboard | `06_nextcloud/e2e_logs/walkthrough_06_nextcloud.md` |
| LDAP-backed user login | ❌ rejected for `super_admin`, `super_admin@cinehaus.local`, `qa01` (redirect to `/login?direct=1&user=…`) — only NCAdmin works | `phase1/evidence/p1_nc_ldap_login2.txt` |

**Notes / deviations:** Nextcloud ships its full capability set; only the seeded
structural data (folders) + Talk content exist — calendar/deck/collabora have no
verified seeded content.

## 2. Invoice Ninja (localhost:8093, v5.14.1)

**Modules in the left nav (17 sections, all HTTP 200 after SSO login):**
Dashboard · Clients · Products · Invoices · Recurring Invoices · Payments · Quotes ·
Credits · Projects · Tasks · Vendors · Purchase Orders · Expenses · Recurring Expenses ·
Transactions · Reports · Settings (Company Details …)

| Native feature | State in Dev/Test | Evidence |
|---|---|---|
| Clients | ✅ 10+ clients (Nordwind Logistik GmbH, Alster & Partner Werbeagentur GmbH, Licht & Ton Hamburg GmbH, Projektionsdienst Altona e.K. …) | `screenshots/sso_super_admin/0003_clients.png` + after-load probe |
| Products | ✅ GEMA-Gebühr $95 · Saalmiete inkl. Bestuhlung $350 · Marketing/Werbematerial $120 · Servicepersonal $180 · Filmvorführung – Eintritt … | `0004_products.png` + probe |
| Invoices | ✅ RE-2026-0014 … RE-2026-0011 (Paid / Past Due; Apr–Jun 2026) | `0005_invoices.png` + probe |
| Payments / Quotes / Credits / Projects / Tasks / Purchase Orders / Expenses / Recurring / Transactions / Reports | ✅ routes load (200); records not enumerated | walkthrough steps 7–17 |
| Vendors | ⚠ `/vendors` opens a **"Vendor Portal"** page (title "Vendor") instead of the vendor list | `0012_vendors.png` |
| Settings / Company | ⚠ company name shows **"Untitled Company"** (Company Details unconfigured) | `0001_dashboard.png`, `/settings/company_details` |
| Login | ⚠ local e-mail/password login has **no account**; ✅ works via **Authentik OIDC SSO** (`sso_super_admin`) | `e2e_logs/sso_login.md` |

**Deviations:** local admin never provisioned (F-07); company details unset; vendor
route shows the portal instead of the list.

## 3. Dolibarr (localhost:8092, 24.0.4)

**Top navigation (19 modules measured after admin login):** Start · Mitglieder ·
Geschäftspartner · Produkte | Leistungen · Produktion (MRP) · Projekte ·
Einkauf | Vertrieb · Rechnung | Zahlung · Banken | Kasse · Buchhaltung · Personal ·
Dokumente (ECM) · Agenda · Tickets · Tools · Collab · FTP · Websites · POS (TakePOS)
(+ Archiv, Lesezeichen, Administration).

| Native feature | State in Dev/Test | Evidence |
|---|---|---|
| Login | ✅ admin / dolibarr → "Start - Dolibarr 24.0.4"; ✅ LDAP `super_admin` also accepted | `08_dolibarr/e2e_logs/walkthrough_08_dolibarr.md`; `phase1/evidence/p1_dol_ldap_login.txt` |
| REST API | ✅ `/api/index.php/status` → 24.0.4; `/api/index.php/products` rows (id 133…); thirdparty create+list+delete | WF-06, API probes |
| Products / Services | ✅ data present | API probe |
| Third parties (CRM) | ✅ CRUD via API (created "E2E Audit Kunde 2027" id 14 → deleted) | WF-06 |
| Orders / Invoices / Stock / Accounting / HRM / ECM / Agenda / Tickets / POS | modules visible in nav; not exercised in depth | nav probe |
| `/api/index.php/setup` | 404 — expected (no such API route) | probe |

**Notes:** all 19 Dolibarr modules are enabled and reachable in the menu; the seeded
gastronomy/catalog data is reachable via API.

## 4. Cross-check summary

| System | Native modules visible | Exercised end-to-end | Deviations |
|---|---:|---|---|
| Nextcloud | 20 capabilities | files CRUD, share, login | calendar/deck/collabora content not verified |
| Invoice Ninja | 17 sections | 17 routes visited; data verified | local admin missing; Untitled Company; /vendors portal |
| Dolibarr | 19 modules | login, API CRUD (thirdparty/products) | none observed |
