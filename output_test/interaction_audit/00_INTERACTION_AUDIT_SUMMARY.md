# 00 — Interaction Audit Summary (Autonomous Discovery + Execution)

> Audit date: 2027-01-01 · Read-only except E2E test data (registration, maintenance form,
> Nextcloud/Dolibarr API create+delete-cycles) · all artifacts in `output_test/interaction_audit/`

## 1. Autonomous discovery volume (every page, all interactive elements)

| Surface | Pages | Buttons | Inputs | Selects | Textareas | Details | Tabs | Forms | Dialogs |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| 01_public_web (anon 36 + Test 32) | 68 | 1,227 | 759 | 36 | – | 697 | 14 | 194 | 66 |
| 02_management (super_admin 100 routes) | 100 | 1,195 | **11,894** | 519 | – | 1,260 | 204 | 3,485 | 289 |
| 03_pos_kiosk (kiosk + admin_pos) | 2 | 147 | 50 | 1 | – | 16 | 0 | 4 | 2 |
| 04_cinemacontrol_web | 1 | 38 | 5 | 0 | – | 1 | 0 | 2 | 0 |

Full inventory CSVs: `inventory_<system>_<account>.csv` (cols: route, http, title,
counts, `btn_labels`, `tab_labels`, `detail_labels`).

### Most interaction-heavy pages (buttons+inputs)

| Rank | Page | Buttons | Inputs | Details |
|---:|---|---:|---:|---:|
| 1 | admin_employees | 9 | **3,506** | 294 |
| 2 | admin_snacks | 10 | 922 | 10 |
| 3 | admin_users | 9 | 635 | 10 |
| 4 | admin_timeline | 13 | 630 | 12 |
| 5 | admin_schedule | 13 | 630 | 12 |
| 6 | admin_guestbook | 9 | 618 | 10 |
| 7 | admin_films | 12 | 558 | 10 |
| 8 | admin_groups_roles | 9 | 479 | 27 |
| 9 | admin_shifts | 9 | 461 | 11 |
| 10 | admin_knowledge | 10 | 382 | 10 |

(see finding F-21 — extreme inline-form DOM weight)

## 2. Executed interactions (`interactions_*.md`, 51 actions, 1:1 screenshots)

| Group | Steps | Result |
|---|---:|---|
| `interactions_01_public_web_anon.md` | 11 | 11 × clicked (program filter chips, Alle ausklappen, home details, FAQ details, map floors/filters/zoom/Display-Ansicht) |
| `interactions_01_public_web_Test.md` | 12 | 12 × clicked (account tabs ×4, member-center tabs ×5, visitor map floor/filter/labels) |
| `interactions_02_management_super_admin.md` | 14 | 12 × clicked (employee-map floor switches, details expansions in admin_shifts / device_registration / employees / maintenance); 2 × not_found (security-layer toggles are checkbox labels, not buttons) |
| `interactions_03_pos_kiosk_super_admin.md` | 9 | 9 × clicked (POS detail expansions, Belege & Transaktionen, Ticketschalter, Gastronomie-Katalog, Restaurant, Bar, Shop & Event-Kasse, Tischplan, Alle aufklappen) |
| `interactions_04_cinemacontrol_web_super_admin.md` | 5 | 4 × clicked (module chips, Cue-Timeline, DCP & KDM, Simulation & Dev-Lab); 1 × not_found ('Alle' chip gone after tab switch) |

All 51 screenshots: `shots/<system>_<account>_<route>_<n>.png` (every row in the `.md` links its shot).

## 3. E2E workflow tests (`workflows.md` + `workflow_fixups.md`)

| WF | Flow | Result |
|---|---|---|
| WF-01 | **Registration** (fake data: `auditkunde2027` / audit.kunde2027@example.org) | **PASS** — user created, auto-logged-in (header: "auditkunde2027 · Mein Konto · Abmelden") |
| WF-02b | Clean-session **login** as the registered account | **PASS** — home `index.php?seite=home`, account page 200 |
| WF-03 | **Write review** (name/mail/text fragment) | **PASS** — "Ihre Rezension … wurde gespeichert und erscheint…" confirmation |
| WF-04b | **Maintenance task create** (admin_maintenance, `title=E2E-Audit Wartungsaufgabe`) | **FAIL — HTTP 400 "Ungültige Formularübersicht (CSRF)"** (finding F-19) |
| WF-05 | **Nextcloud**: MKCOL 201 → PUT 201 → GET 200 (content verified) → PROPFIND 207 → OCS public share link created (id 10848, token `Do8gDxsFWixd…`) → share deleted → file+folder deleted 204 | **PASS** (full lifecycle incl. cleanup) |
| WF-06 | **Dolibarr**: POST /thirdparties → id 14 → GET list (count 5) → GET products (count 3) → DELETE cleanup | **PASS** |
| W-07 | **Header logout form (POST ?seite=logout)** | **FAIL — redirects to `http://authentik-server/...` → chrome error DNS_PROBE_FINISHED_NXDOMAIN** (finding F-20). GET `?seite=logout` still works (first audit) |
| — | Invoice Ninja | **resolved via Authentik OIDC SSO** (`sso_super_admin`) → dashboard + 16 sections walkthrough (`07_invoice_ninja/e2e_logs/walkthrough_sso_super_admin.md`); local email login has no account (F-07 residual) |

## 4. New findings (added to `soll_ist_gap_analysis/04_findings_matrix.md`)

- **F-19 (S2)** — `admin_maintenance` "Neue Aufgabe" form: CSRF token rendered as plain text
  (`b2a1d3…` visible) instead of a hidden `csrf_token` input (`has_csrf:false`) → submit
  always returns HTTP 400 "Ungültige Formularübersicht (CSRF)". Screenshots
  `wf04b_01_form_filled.png`, `wf04b_02_result.png`.
- **F-20 (S2)** — Header **logout** form (POST `?seite=logout`) redirects to
  `http://authentik-server/…` which does not resolve in the dev environment
  (chrome-error, DNS_PROBE_FINISHED_NXDOMAIN) → users cannot log out through the UI;
  screenshot `w07_01_after_logout_post.png`. GET `?seite=logout` works.
- **F-21 (S3)** — Extreme inline-form DOM weight: `admin_employees` renders **3,506**
  `<input>` elements (294 `<details>`), `admin_snacks` 922 inputs, `admin_users` 635,
  `admin_timeline`/`admin_schedule` 630 each, `admin_guestbook` 618, `admin_films` 558,
  `admin_groups_roles` 479, `admin_shifts` 461 — measured via autonomous discovery.

## 5. Notes / limits

- Interaction pass is a curated safe set (tabs, details, filters, module chips, view
  switches) — destructive controls (delete/purge/emergency-stop) were deliberately
  not clicked.
- WF-02/WF-04 in `workflows.md` first attempts were invalidated by clicking the header
  logout form's submit button (first submit button in DOM order) — corrected in
  `workflow_fixups.md`; the mis-click itself surfaced F-20.
- Test data created during workflows: user `auditkunde2027` (registration), one good
  review entry; maintenance task NOT created (CSRF failure); Nextcloud/Dolibarr
  artifacts created and deleted again.
