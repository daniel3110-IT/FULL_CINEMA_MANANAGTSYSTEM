# 01 — UI / UX & Workflow Deficiencies (factual findings)

> Audit date: 2027-01-01 · read-only E2E audit · evidence paths relative to `output_test/`

## 1. Method
Every live page was opened with headless Chrome (CDP, 1920×1080), screenshotted 1:1 and
measured for DOM facts (links, forms, `<details>`, console errors, overflow). Findings
below are observations only — no redesign proposals.

## 2. Interactive maps (Visitor & Employee) vs `/docs/interactive_map/` + `site_and_facility/`

| Check | Soll (docs) | Ist (live) | Verdict |
|---|---|---|---|
| Visitor map location | `imap_render(['mode'=>'visitor'])` in `galerie` → tab `lageplan` (Rev. 109) | `?seite=galerie` renders tabbed Galerie with `Lageplan (Map)` tab active, floor bar (Außenanlage (4,5 ha) · EG · 1.OG · 2.OG · 3.OG · 4.OG · 5.OG), zoom, detail/labels/design/display/ton/einstellungen, filters (Alle/Säle/Gastro/WC/Service/Außen/Mobilität), bus controls (Bus rufen, Türen öffnen, Abfahrten) | PASS — matches spec scope |
| Visitor map floors | 7 floors (site, gf, f1..f5) Rev. 110 | Floor bar shows 7 entries incl. Außenanlage + 5. OG | PASS |
| Visitor redaction | "strict visitor redaction" (basements hidden) | Basements hidden; 3 `EMPLOYEE ONLY` blocks visible on site level (shown as restricted blocks per spec zone `employee_only`) | PASS (matches site-level spec) |
| Employee map | `admin_site_map` ("Geländeplan & Grundrisse") 10 floors, 86 rooms, 5 security layers (Rev. 110) | `?seite=admin_site_map` renders map with floor tabs UG -3 … 5. OG, security toggles (Sammelpunkte, Tore, Schleusen, F90/Aufzüge, Fluchtwege), filters and zone labels (Säle 1–6, DCP-Projektor, …) | PASS |
| Employee map on `facility_map` | Rev. 116: `facility_map` = "the every-employee map" (start & live) | `facility_map` initial viewport is empty (map inside collapsed accordion; `Alle aufklappen` button top right; details=9) — map not visible without user action | PARTIAL (F-10) |
| `admin_floor_plans` | redirects to `admin_site_map` (Rev. 109) | 200 — rendered (screenshot 0084) | PASS |

Evidence: `01_public_web/screenshots/Test/0025_galerie.png`,
`02_management/screenshots/super_admin/0083_admin_site_map.png`,
`02_management/screenshots/super_admin/0005_facility_map.png`.

## 3. DOM weight / page size indicators (measured during walkthroughs)

| Route | links | forms | `<details>` | Note |
|---|---:|---:|---:|---|
| combo (public) | 16,250 | 3 | 4 | extreme link count (F-09) |
| program (public) | 1,831 | 3 | 124 | 124 accordions |
| home (public) | 452 | 3 | 65 | |
| admin_employees | — | — | 294 | largest details count |
| admin_snacks | 252 | 304 | 10 | 304 forms in one page |
| admin_schedule | 491 | 205 | 12 | |
| admin_films | 162 | 182 | 10 | |
| admin_users | 108 | 195 | 10 | |

Old deep-checklist target (`docs/reference/audit/01_DEEP_CODE_AND_UI_CHECKLIST.md` §E):
"`<details>` count per page ≤ 10 (hard cap)". Many routes exceed (39 admin routes >10 in
the super_admin sweep; 3 public routes for `Test`) — see
`soll_ist_gap_analysis/runtime_anomalies.md` for the list.
No horizontal overflow (`overflow=0px`) on any audited route at 1920×1080.

## 4. Workflow / interaction observations

1. **Mega-menu overlay:** in the management captures the opened navigation dropdown
   (e.g. "System & Infrastruktur", "Personal & Organisation") stays visible overlaying
   the page content (screenshots 0005, 0049, 0080, 0083). Whether this is a sticky
   hover state or an automation artifact is UNVERIFIED — it is a reproducible capture
   state (F-11).
2. **Cross-language UI labels:** visitor map mixes German and English labels
   ("Hapt-Concessions", "Transif-Foyer & Garderoben", "Arcade & VR-Zone" next to
   "Haupteingang & Winfang", "Besucher-Parkhaus L1–L5") — the site header is DE with
   EN toggle (bilingual governance: DE primary, EN secondary) (observed, S4).
3. **Cookie consent band** (`Datenschutz-Einwilligung`) is displayed on every captured
   page in a fresh browser profile and overlays the page bottom (incl. interactive map
   controls/legend area) — all screenshots (F-13).
4. **Parameter-bound routes without parameters** (`film`, `screening`, `seats`) answer
   HTTP 400 — the error page renders a console error too (F-12/F-17).
5. **Account page after e-mail login:** `?seite=account` shows the tabbed account area
   with 6 tabs (profil, buchungen, gruppenkino, mitgliedschaft, rabatte, zeiterfassung
   — role-gated); `?seite=member` renders the CineClub page with tier/points and the
   reward list (Platin, 999999 points) — verified for user `Test` and `mitglied`.
6. **`gruppenkino` route**: for the member account `Test` this route renders title
   `Mein Account – CINEHAUS` (account tab embedding per Rev. 81); for non-member /
   logged-out it renders `Gruppenkino – CINEHAUS` — different layout per role
   (observed; not a defect claim).
7. **Admin `admin_maintenance`** shows a bare-substance work area: a "Neue Aufgabe" form
   (Titel, Kategorie `cleaning` select, Priorität `medium` select, Datum) plus an empty
   "Aufgaben — Keine Aufgaben." list; a raw job/hash string
   (`a11b7f9f530931170bc8714ca785ec87f2314f8010…`) is rendered next to the form title
   without visible label (observed; S3).
8. **`admin_shifts`** renders three collapsed accordion blocks (Neue Schicht anlegen /
   Geplante Schichten / Abdeckung) — no visible content without expanding (observed).
9. **`admin_craft`** shows a 404 page for super_admin (2 console errors) and 405 for
   staff accounts (F-03).
