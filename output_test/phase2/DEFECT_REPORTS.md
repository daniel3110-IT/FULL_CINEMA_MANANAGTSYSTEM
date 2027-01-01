# Phase 2 — Dedicated Defect & Deviation Reports (with reproductions)

> Audit date: 2027-01-01 · every defect cross-references its evidence in `/output_test`
> Severity: S1 blocker · S2 broken feature · S3 degraded/tech-debt · S4 nit

## D-01 — S2 — Maintenance task creation always fails (CSRF token rendered as text)

- **Finding:** F-19
- **Steps to reproduce:**
  1. Login as `super_admin` on http://localhost:8098 (Management Center).
  2. Navigate `?seite=admin_maintenance`.
  3. Fill "Neue Aufgabe" → Titel = `E2E-Audit Wartungsaufgabe`, Kategorie/Prio/Datum stay default.
  4. Click **Speichern**.
- **Expected:** task created (row appears in "Aufgaben").
- **Actual:** HTTP **400** page "Ungültige Formularübersicht (CSRF). Bitte Seite neu laden und erneut versuchen."
  Root cause: the form renders the CSRF token as bare text (`b2a1d3c90d6c187f93a03a61e50ea7b2527c814a6c3683f575673ed6444d3960`)
  instead of a hidden `csrf_token` input (`has_csrf:false`; only inputs: `aktion`, `title`, `scheduled_date`).
- **Evidence:** `interaction_audit/workflow_fixups.md` WF-04b;
  `interaction_audit/shots/wf04b_01_form_filled.png`, `wf04b_02_result.png`.

## D-02 — S2 — UI logout broken: POST `?seite=logout` redirects to unresolvable authentik-server

- **Finding:** F-20
- **Steps to reproduce:**
  1. Login as `super_admin` (8098).
  2. Click the header **Abmelden** button (form `action=index.php?seite=logout` method post).
- **Expected:** session ended, redirect to login/home.
- **Actual:** redirect to `http://authentik-server:…` → Chrome error page
  `chrome-error://chromewebdata/`, title `authentik-server`, DNS_PROBE_FINISHED_NXDOMAIN.
  (`GET ?seite=logout` still works — 200.)
- **Evidence:** `interaction_audit/workflow_fixups.md` W-07;
  `interaction_audit/shots/w07_01_after_logout_post.png`; `interaction_audit/shots/wf02_02_after_login.png`.

## D-03 — S2 — `admin_craft` route broken (404 / 405 + console errors)

- **Finding:** F-03
- **Steps:** Login as `super_admin` → navigate `?seite=admin_craft` → **HTTP 404**, 2 console errors.
  Login as `qa01`/`qa02` → same route → **HTTP 405**, 1 console error.
- **Expected:** protected Signage/VectorCraft admin page (Rev. 107 route exists in enum).
- **Evidence:** `02_management/reports/walkthrough_super_admin.csv` step 68 (and qa01/qa02 CSVs);
  screenshots `02_management/screenshots/super_admin/0068_admin_craft.png` (etc.).

## D-04 — S2 — 14 documented customer usernames cannot log in (username field broken)

- **Finding:** F-01
- **Steps:**
  1. Open http://localhost:8081/?seite=login (tab "Benutzer").
  2. Enter username `test1` + password `Kunde#2026x` → submit.
- **Expected (docs):** username OR e-mail accepted (`02_app_accounts.md` Rev. 94: every demo
  customer/member has a username in `members.name`).
- **Actual:** login form returns (login_form_still_present). Same for `test2..test8`,
  `anna.beispiel`, `bernd.mueller`, `carla.schmidt`, `david.hoffmann`, `mitglied`,
  `mitglied.monat`. The **e-mail** of the same accounts works.
  `Test` works via username (exception).
- **Evidence:** `logs/login_sweep_app.csv`, `logs/login_sweep_app_email.csv`,
  `01_public_web/e2e_logs/walkthrough_test1.md` steps 3–5 (username fail → e-mail retry OK),
  `walkthrough_mitglied.md` steps 3,5.

## D-05 — S2 — `eva.testadmin@example.org` (documented seed user) rejected even by e-mail

- **Finding:** F-01 (part 2)
- **Steps:** `?seite=login` → e-mail `eva.testadmin@example.org` / `Kunde#2026x` → submit.
- **Expected:** login (documented seed users 100–105).
- **Actual:** login form still present (login_form_still_present), both during the sweep
  and the Phase-1 matrix.
- **Evidence:** `logs/login_sweep_app_email_part2.csv`, `phase1/login_matrix_full.csv`
  (row `app,eva.testadmin@example.org,public_8081,False`).

## D-06 — S2 — Documented archive / media-seed credentials fail (7 accounts + 1 inactive by design)

- **Finding:** F-02
- **Steps:** login on 8081 with the documented archive credentials (`02_app_accounts.md` §Archive 501–506, §Media seed Rev. 46):
  - `peter.parkplatz@cinehaus.local` / `Personal#26` → FAIL
  - `sabine.service@cinehaus.local` / `Personal#26` → FAIL
  - `max.mitglied@example.org` / `Kunde#2026x` → FAIL
  - `lisa.langzeit@example.org` / `Kunde#2026x` → FAIL
  - `karl.kostenlos@example.org` / `Kunde#2026x` → FAIL
  - `admin.archive@cinehaus.local` / `Admin#2026!` → FAIL
  - `admin@ki-cinehaus.local` / `Admin!Test2026` → FAIL
  - plus `inactive.mitglied@example.org` → FAIL (plausibly by design — account is inactive)
- **Expected:** accounts usable (documented credentials).
- **Actual:** all `login_form_still_present` (Rev. 87 removed local staff seeds; docs still list them).
- **Evidence:** `phase1/login_matrix_full.csv` (rows `…,False,…` at 17:32:00Z),
  `phase1/LOGIN_MATRIX_ALL_ACCOUNTS.md` §2, `logs/login_sweep_app_email_part2.csv`.

## D-07 — S2 — Invoice Ninja: local login has no admin account (SSO workaround documented)

- **Finding:** F-07
- **Steps:** open http://localhost:8093/login → `admin@cinehaus.local` → Continue →
  **"Email is invalid"**. API `POST /api/v1/login` → 400 "These credentials do not match our records".
- **Expected:** documented admin login / `.env` `INVOICE_NINJA_ADMIN_*` pair.
- **Actual:** no local admin user exists (`INVOICE_NINJA_ADMIN_PASSWORD` absent).
  Workaround (resolved for audit): Authentik OIDC SSO with `sso_super_admin` + Chrome
  host resolver `MAP authentik-server 127.0.0.1` (see `07_invoice_ninja/SYSTEM_REPORT.md` §2).
- **Evidence:** `07_invoice_ninja/e2e_logs/sso_login.md`; `walkthrough_07_invoice_ninja.md`;
  `screenshots/sso_001_login.png`, `sso_002_authentik.png` (DNS error path also `wf02_02_after_login.png`).

## D-08 — S3 — `facility_map` shows no map in initial viewport (collapsed accordion)

- **Finding:** F-10
- **Steps:** login super_admin → `?seite=facility_map` → view.
- **Expected (Rev. 116):** every-employee map visible on the page.
- **Actual:** page renders empty area; the map is inside collapsed `<details>` (9 details,
  `Alle aufklappen` button); `admin_site_map` renders the map instead.
- **Evidence:** `02_management/screenshots/super_admin/0005_facility_map.png` vs
  `0083_admin_site_map.png`.

## D-09 — S3 — No home-page ad slot rendered (no active web ads)

- **Finding:** F-08
- **Steps:** open `/?seite=home` (anonymous) → HTML has 0 hits for marketing/ad markup
  (`marketing-ad`, `ch-ad`, `ad-slot`, `data-ad`); `renderMarketingAdFootnote()` returns ''.
- **Expected (playbook §8):** `renderMarketingAds()` on home/program/specials/gastronomie/bar/galerie.
- **Evidence:** live HTML probe (222,999 bytes, 0 markers); `app/includes/marketing_web_ads.php` L90–115.

## D-10 — S3 — Extreme inline-form DOM weight in management pages

- **Finding:** F-09 / F-21
- **Steps:** login super_admin → open `admin_employees` → discover: **3,506 inputs**,
  294 details; `admin_snacks` 922 inputs; `admin_users` 635; `admin_timeline` 630;
  `admin_schedule` 630; `admin_guestbook` 618; `admin_films` 558.
- **Expected:** reasonable page weight (checklist target details ≤ 10; performance budgets open S5-E).
- **Evidence:** `interaction_audit/inventory_02_management_super_admin.csv`; screenshots
  e.g. `02_management/screenshots/super_admin/0015_admin_employees.png`.

## D-11 — S3 — Surface-specific routes 404 (`pos` on :8099 · `display` on :8101 · `logout` on :8099/:8100)

- **Finding:** F-04 / F-05 / F-06
- **Steps:**
  1. http://localhost:8099/?seite=pos → 404 (works on :8081 → `POS-Terminal – CINEHAUS` 200).
  2. http://localhost:8101/?seite=display → 404 (title still "Kino-Display", 1 console error);
     root `:8101/` redirects to `index.php?key=…` and renders the pairing screen.
  3. `?seite=logout` on :8099 and :8100 → 404.
- **Expected:** enum routes available on their surfaces (Rev. 107/114 docs).
- **Evidence:** `03_pos_kiosk/e2e_logs/walkthrough_super_admin.md` step 4;
  `05_kino_display/e2e_logs/walkthrough_anon.md`; `04_cinemacontrol_web/...md` step 6;
  `logs/surface_probes.md`.

## D-12 — S3 — RBAC breadth: qa01/qa02 reach 99/100 admin routes

- **Finding:** F-14
- **Steps:** login qa01 → walk 100 admin routes → 99 × 200, 1 × 405 (`admin_craft`). Same for qa02.
- **Expected:** least-privilege per permission union (`seiten_recht_map()`).
- **Evidence:** `02_management/reports/walkthrough_qa01.csv`, `..._qa02.csv`.

## D-13 — S3 — `member` route 403 for logged-in non-member (`test1`)

- **Finding:** F-18
- **Steps:** login `test1` (kunde, no membership) → `?seite=member` → 403 (`requireCineClub()`).
  anonymous → 200; members → 200.
- **Expected (RBAC governance rule 4):** non-member users see membership offers.
- **Evidence:** `soll_ist_gap_analysis/route_status_matrices.md`; `01_public_web/reports/walkthrough_test1.csv` step 32.

## D-14 — S4 — Console errors on every 4xx error page

- **Finding:** F-12
- **Steps:** open `film`, `screening`, `seats` without params (400) or the 404 routes → 1–2 console errors each.
- **Evidence:** `soll_ist_gap_analysis/runtime_anomalies.md`.

## D-15 — S3 — Phase II master plan: 21 of 26 slices still open

- **Finding:** F-16
- **Source:** `docs/project/features/phase_ii_master_plan/STATUS.md` — Wave 1 ✅ (5 slices),
  Wave 2–6 ⬜ (S2-A … S6-C).

## D-17 — S3 — Management dashboard "Dienststatus" shows Dolibarr & Invoice Ninja as Offline although both run

- **Steps:** login `super_admin` on 8098 → `?seite=management` → dashboard tile "Dienststatus".
- **Actual:** Nextcloud 35 = Online · Management Center = Online · POS Kiosk = Online ·
  CinemaControlSystem Center = Online — but **Dolibarr ERP/CRM = Offline** and
  **Invoice Ninja = Offline**, while the services respond: `:8092` 200, `:8093` 200
  (SSO dashboard reachable).
- **Expected:** Online status (services live, integration healthy) or a reason text.
- **Evidence:** `phase1/browser_proofs/shots/0001_super_admin_al.png`
  (tile row: Nextcloud Online / Dolibarr ERP/CRM Offline / Invoice Ninja Offline).

## D-16 — S3 — Docs drift: CineClub expanded accounts (2007–2150) not enumerable as documented

- **Steps:** `02_app_accounts.md` lists `mitglied2007 … mitglied2150` as account names.
- **Actual:** `seed_members_expanded.php` generates e-mails `<first>.<last><id>@example.org`
  at seed time (random names) — the documented pattern does not exist.
- **Evidence:** `dev_and_test/tes_seed/seed_members_expanded.php` L130–153; probe
  `logs/login_sweep_app_email_part2.csv` (`mitglied2007@…` etc. rejected).

