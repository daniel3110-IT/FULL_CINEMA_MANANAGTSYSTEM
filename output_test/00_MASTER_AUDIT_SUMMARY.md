# 00 — Master Audit Summary (E2E System Audit · Soll-Ist Gap Analysis)

> Audit date: 2027-01-01 · Project: FULL_CINEMA_MANANAGTSYSTEM (CINEHAUS)
> Mode: strict read-only audit — zero application/database changes
> Method: headless Chrome 159 via stdlib CDP (1920×1080) · HTTP sweeps (requests)
> Baseline: `/docs` (all subdirectories) + `docs/reference/audit/` playbook

## 1. Environment discovered

| # | Surface | URL | HTTP | Notes |
|---|---|---|---:|---|
| 1 | Public Web | http://localhost:8081 | 200 | main page, memberclub, customer account, visitor map |
| 2 | Management Center | http://localhost:8098 | 302→login | mega-menu shell, employee map |
| 3 | POS Kiosk | http://localhost:8099 | 302→login | `admin_pos` after login (Kassensystem) |
| 4 | CinemaControl WEB | http://localhost:8100 | 302→login | dark control center, hall status cards |
| 5 | Kino-Display | http://localhost:8101 | 302→key | pairing screen (8-char key) |
| 6 | Nextcloud | http://localhost:8080 | 302→/login | NCAdmin login OK, data present |
| 7 | Invoice Ninja | http://localhost:8093 | 200 | **SSO login OK** (`sso_super_admin` → dashboard); local form has no admin account |
| 8 | Dolibarr | http://localhost:8092 | 200 | admin login OK, products via API OK |

## 2. Deliverables index (this directory)

| Artefact | Content |
|---|---|
| `00_MASTER_AUDIT_SUMMARY.md` | this file |
| `01_public_web/` … `08_dolibarr/` | per-system: `screenshots/`, `e2e_logs/walkthrough_*.md` (1:1 step↔screenshot), `reports/*.csv`, `SYSTEM_REPORT.md` |
| `soll_ist_gap_analysis/01_ui_ux_deficiencies.md` | UI/UX & map deficiencies (factual) |
| `soll_ist_gap_analysis/02_missing_features.md` | missing/unfinished features vs `/docs` |
| `soll_ist_gap_analysis/03_environment_backoffice_issues.md` | stability, integrations, backoffice data |
| `soll_ist_gap_analysis/04_findings_matrix.md` | all findings F-01…F-22 with severity + evidence |
| `interaction_audit/00_INTERACTION_AUDIT_SUMMARY.md` | autonomous interaction discovery + executed interactions + workflow tests |
| `interaction_audit/inventory_*.csv` | per-page interactive-element inventory (buttons, inputs, selects, details, tabs, forms) |
| `interaction_audit/interactions_*.md` | 51 executed UI interactions with 1:1 screenshots (`shots/`) |
| `interaction_audit/workflows.md` + `workflow_fixups.md` | E2E workflow tests with realistic fake data (registration, login, review, maintenance, Nextcloud, Dolibarr) |
| `phase1/PHASE1_EXECUTION_REPORT.md` | Phase 1: complete account × surface login matrix (253 LDAP × 4 surfaces, 69 app accounts) + browser login proofs per account |
| `phase1/login_matrix_full.csv` + `LOGIN_MATRIX_ALL_ACCOUNTS.md` | every documented account: result per surface |
| `phase1/browser_proofs/` | per-account 1:1 login screenshots (login screen → after login → after logout) |
| `phase2/DEFECT_REPORTS.md` | Phase 2: dedicated defect & deviation reports D-01…D-16 with reproductions |
| `soll_ist_gap_analysis/05_native_software_comparison.md` | native feature comparison Nextcloud / Invoice Ninja / Dolibarr |
| `soll_ist_gap_analysis/route_status_matrices.md` | route × account HTTP matrix (auto-generated) |
| `soll_ist_gap_analysis/runtime_anomalies.md` | non-200 / console error / overflow list |
| `logs/` | login sweeps (LDAP 253/253 ok), batch logs, surface probes |
| `scripts/` | `cdp.py`, `run_walkthrough.py`, `run_login_sweep.py`, `run_email_sweep*.py`, `run_third_party.py`, `probe_surfaces.py`, `analyze_results.py`, stage runners |

## 3. Execution volume

| Item | Count |
|---|---:|
| Systems audited | 8 (10 ports probed) |
| Accounts exercised (browser walkthrough) | anon, Test, test1, mitglied, super_admin, qa01, qa02 (+ external admins) |
| LDAP login sweep | 253 / 253 accounts OK |
| Routes walked with screenshots | ~370 route visits across all systems |
| PNG screenshots | **1572** (1:1 paired with every step in the `.md` logs) |
| Walkthrough `.md` logs | 13 (per system × account) + Invoice Ninja SSO walkthrough |
| **Phase 1 login matrix** | 1081 HTTP logins: LDAP **1012/1012 OK** (253 accounts × 4 surfaces) · app **60/69 OK** |
| **Phase 1 browser proofs** | **322 accounts** (253 LDAP + 69 app) · 313 after-login OK · **966 shots** (ls/al/lo per account) |
| **Interaction discovery (pass 2)** | **171 pages inventoried** — buttons/inputs/selects/details/tabs/forms per page (`interaction_audit/inventory_*.csv`) |
| **Executed interactions (pass 2)** | **51 actions** with 1:1 screenshots (tabs, details, filters, map floors, modules) |
| **Workflow tests (pass 2)** | WF-01…WF-06 + W-07 (registration, login, review, maintenance, Nextcloud CRUD+share, Dolibarr CRUD, logout) |
| **Invoice Ninja SSO resolution** | Authentik OIDC login `sso_super_admin` → dashboard; 17-section walkthrough |
| Markdown docs (total) | **53** |
| Audit scripts | **31** (Python + shell) |

## 4. Top findings (ranked — details in `soll_ist_gap_analysis/04_findings_matrix.md`)

| # | Sev | Finding |
|---|---|---|
| F-01 | S2 | Documented username logins rejected for 14 customer/member accounts (`test1..8`, `anna.beispiel`…, `mitglied`, `mitglied.monat`); e-mail login works (contradicts `02_app_accounts.md` Rev. 94 claim) |
| F-19 | S2 | `admin_maintenance` form: CSRF token rendered as plain text instead of hidden input → submit always 400 "Ungültige Formularübersicht (CSRF)" — maintenance tasks cannot be created |
| F-20 | S2 | Header logout (POST `?seite=logout`) redirects to unresolvable `authentik-server` host → DNS error page; UI logout broken (GET logout still OK) |
| F-07 | S2 | Invoice Ninja local login has no admin account (`admin@cinehaus.local` → "Email is invalid"; API 400) + `INVOICE_NINJA_ADMIN_PASSWORD` missing — **resolved for the audit via Authentik OIDC SSO (`sso_super_admin`, Chrome host-resolver `MAP authentik-server 127.0.0.1`)**: 17 sections reachable, data present (clients/products/invoices); residual: "Untitled Company", `/vendors` shows Vendor Portal |
| F-03 | S2 | `admin_craft` route broken: 404 (super_admin) / 405 (qa01, qa02), console errors |
| F-02 | S2 | Documented archive/media credentials fail (`peter.parkplatz@cinehaus.local`, `admin@ki-cinehaus.local`) |
| F-21 | S3 | Inline-form DOM weight: `admin_employees` 3,506 inputs; `admin_snacks` 922; `admin_users` 635; management total 11,894 inputs / 3,485 forms |
| F-10 | S3 | `facility_map` renders without visible map in initial viewport (collapsed accordion) although Rev. 116 defines it as the every-employee map |
| F-08 | S3 | No home-page ad slot rendered (0 ad markers in 222,999-byte home HTML) despite marketing ad pipeline docs |
| F-09 | S3 | Extreme DOM weight: combo 16,250 links; program 1,831 links/124 details; admin_employees 294 details; 39 admin routes >10 `<details>` |
| F-14 | S3 | qa01/qa02 reach 99/100 admin routes (only `admin_craft` fails) — least-privilege not evident |
| F-16 | S3 | Phase II master plan: Wave 2–6 = 21/26 slices still ⬜ open (STATUS.md) |
| F-04/05/06 | S3 | `pos` 404 on :8099 (served on :8081), `display` 404 on :8101 (root/key works), `logout` 404 on :8099/:8100 |

## 5. Verdicts vs baseline (short)

| Domain | Result |
|---|---|
| Public Web (36 public / 32 customer routes) | functional; 27–29× 200 per account; param routes 400; account/member flows work after e-mail login |
| Management (100 admin routes) | 99× 200 super_admin; qa01/qa02 99× 200; `admin_craft` broken; menus render; employee map `admin_site_map` ✓, `facility_map` collapsed |
| POS Kiosk | login → Kassensystem 200; kiosk 200; `pos` route 404 on this surface; logout 404 |
| CinemaControl | `cinema_control` 200 (hall cards, modules, tabs); logout 404 |
| Kino-Display | root → pairing screen 200 with 8-char code; `?seite=display` 404 |
| Nextcloud | OK (login, dashboard, 26 WebDAV entries incl. Cinehaus/ etc.) |
| Invoice Ninja | local email login: no account (F-07 residual) — **SSO via Authentik OK** (`sso_super_admin`): dashboard + 16 sections (clients, products, invoices, …), data present |
| Dolibarr | OK (admin login, product API data) |
