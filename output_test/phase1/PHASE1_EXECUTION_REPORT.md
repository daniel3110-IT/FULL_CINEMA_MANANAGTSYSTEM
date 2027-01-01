# Phase 1 — Complete Execution & 1:1 Documentation Report

> Generated 2027-01-01T17:47:01Z · all artifacts inside `output_test/`

## 1. Account inventory (from 01_ldap_accounts.md / 02_app_accounts.md)

- LDAP staff: **253** accounts (`super_admin`, `qa01`, `qa02`, `emp001`…`emp250`)
- App accounts enumerated: **69** (Test, test1–8, seed 100–105, mitglied/-monat, mitglied01–20,
  standard/vip/platinum/minor/expired/inactive.mitglied, 20 × demo.*, archive 501–506, media admin)
- Not enumerable by design (documented drift D-16): CineClub 2007–2150 generated e-mails; syn.* band; cinewebadmin optional

## 2. HTTP login matrix (`login_matrix_full.csv`)

- LDAP × 4 surfaces (mgmt 8098 · public 8081 · pos 8099 · control 8100): **1012/1012 OK**
- App accounts × public 8081: **60/69 OK**
- App failures: `admin.archive@cinehaus.local`, `admin@ki-cinehaus.local`, `eva.testadmin@example.org`, `inactive.mitglied@example.org`, `karl.kostenlos@example.org`, `lisa.langzeit@example.org`, `max.mitglied@example.org`, `peter.parkplatz@cinehaus.local`, `sabine.service@cinehaus.local`

## 3. Browser login proofs (1:1 screenshots per account)

- Accounts with after-login proof: **322** · successful: **313** · screenshots: **966**
- Files: `browser_proofs/shots/<NN>_<account>_{ls,al,lo}.png` (login screen · after login · after logout)
- Machine-readable: `browser_proofs/browser_proofs.csv`

## 4. Login fixes applied during Phase 1

| # | Block | Root cause | Fix / resolution | Evidence |
|---|---|---|---|---|
| L-1 | LDAP staff login on public 8081 returned 'login_form_still_present' with `rolle=kunde` | Rev. 89: two-button login — the 'Benutzer' tab (kunde) is **local-DB only** (LDAP never queried); staff must use the 'Mitarbeiter' tab (`rolle=mitarbeiter`) | Matrix+proofs post `rolle=mitarbeiter` for LDAP accounts on all four surfaces | `phase1/evidence/p1_8081_role_test.txt`; `app/controllers/login.php` L21–35 |
| L-2 | Invoice Ninja: no local admin account; OIDC issuer hostname unresolved | `authentik-server` is Docker-internal; Authentik username is `sso_super_admin` | Chrome host-resolver `MAP authentik-server 127.0.0.1` + Authentik user `sso_super_admin` (`Admin#2026!`) | `07_invoice_ninja/e2e_logs/sso_login.md` |
| L-3 | IP lockout blocked valid logins during earlier sweeps | Documented lockout: 5 fails/email · 20 fails/IP/15 min | Pacing: failure guard (12/run) + waiting for the 15-min window before the 'questionable' batch | `logs/login_sweep_app.csv`, `phase1/login_matrix_full.csv` |

## 5. Per-system execution ledger (what was executed in Phase 1)

| System | Accounts exercised | Walkthrough / interactions | Evidence |
|---|---|---|---|
| 1 Public Web | anon, Test, test1, mitglied + login-matrix (253 LDAP × public surface, 69 app) | 36+32+32+32 route steps; 11+12 interacted controls; 61-account app matrix | `01_public_web/` |
| 2 Management | super_admin, qa01, qa02 + all 253 LDAP login matrix | 100 routes ×3 accounts; 14 interactions | `02_management/` |
| 3 POS Kiosk | super_admin (+ LDAP matrix) | kiosk + admin_pos, 9 POS interactions | `03_pos_kiosk/` |
| 4 CinemaControl | super_admin (+ LDAP matrix) | cinema_control, 5 interactions | `04_cinemacontrol_web/` |
| 5 Kino-Display | anon | root pairing screen + routes | `05_kino_display/` |
| 6 Nextcloud | NCAdmin | login, WebDAV full lifecycle, share | `06_nextcloud/` + WF-05 |
| 7 Invoice Ninja | sso_super_admin (SSO) | 17-section walkthrough | `07_invoice_ninja/` |
| 8 Dolibarr | admin | login + API CRUD | `08_dolibarr/` + WF-06 |
