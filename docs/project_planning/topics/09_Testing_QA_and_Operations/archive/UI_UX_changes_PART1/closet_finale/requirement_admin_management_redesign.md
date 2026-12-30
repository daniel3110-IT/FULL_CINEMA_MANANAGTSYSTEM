# Requirement — Admin Page & Management Page Redesign (`Verwaltungsseite` → `Managementseite`)

> Status: **DRAFT** · 17.12.2026 · Workstream: UI/UX Redesign
> Source: `docs/00_future_project/Redesign_UI_UX/README.md` roadmap Phase 1+2
> Main project: `Redesign_UI_UX/` · Template: `template_requirement.md`

## Goal

Deliver a complete, modern overhaul of the **Admin Page (Verwaltungsseite)** —
its shell, grouped navigation, landing dashboard and all sub-pages — and,
**immediately afterwards**, redesign the **Management Page (Managementseite)**.
The result must be visually coherent with the `ch-*` design system, fully
keyboard-accessible, faster to navigate, and consistent across desktop and
tablet — **without breaking routes, RBAC, the FE↔BE contract, or any existing
admin function**.

The Admin Page is the primary management front end (`?seite=admin_panel`, full-width
grouped navigation since Rev. 41). The Management Page (`?seite=management`) is the
staff working surface reachable by every staff member and is redesigned right after
the Admin Page so both share one navigation/visual language.

## Scope

| In scope | Out of scope |
|---|---|
| Admin shell (`admin_panel` landing, grouped navigation, sub-page chrome) | Public site pages (covered by `requirement_m2_ui_ux_redesign.md`) |
| All admin sub-pages listed in §Sub-pages below | New backend features / new data model |
| Management Page (`management.php` controller/view) | Login / auth flow changes |
| Navigation, information architecture, icons, states, responsive layout | Changing RBAC rules or permissions |
| Accessibility, contrast, focus-visible, keyboard nav | Third-party UI kits, frameworks, CDN |

## Sub-pages (Admin Page — `kino/pages/admin_*.php`)

The redesign must cover every admin sub-page (grouped as the navigation presents them):

| Group | Pages (`kino/pages/`) |
|---|---|
| Overview | `admin_panel.php`, `admin_statistics.php`, `admin_timeline.php` |
| Catalog | `admin_films.php`, `admin_schedule.php`, `admin_specials.php`, `admin_news.php` |
| Commerce | `admin_snacks.php`, `admin_vouchers.php`, `admin_reservations.php`, `admin_receipts.php` |
| People | `admin_users.php`, `admin_employees.php`, `admin_guestbook.php` |
| System | `admin_system.php`, `admin_knowledge.php`, `admin_ai.php` |
| Integrations | `admin_nextcloud.php`, `admin_api.php`, `admin_api_view.php`, `admin_containers.php` |
| Staff surface | `management.php` (Management Page — Phase 2) |

> Sub-pages render their own `<h1 class="ch-title">` only when `$inAdminShell` is
> empty/false; `$panelAktiv` is set by the router (`AGENT.md` §6 rule 9). The redesign
> keeps this contract intact.

## User flows

### Flow A — Admin Page (Phase 1)

1. Staff user with `mgmt` (or a granted `hat_recht()` permission) opens `?seite=admin_panel`.
2. Land on a full-width admin panel: header + grouped navigation + KPI/overview landing.
3. Pick a navigation group → open a sub-page (`?seite=admin_<x>`).
4. Perform an action (form submit with CSRF, table filter, inline edit) → success/error feedback → return.
5. Deep link directly to any sub-page still works (bookmark/legacy alias).

### Flow B — Management Page (Phase 2, immediately after Admin Page)

1. Any staff member (`mitarbeiter` or `mgmt`) opens `?seite=management`.
2. Sees an ordered, role-aware task surface (extensible area list from `verwaltung_bereiche`):
   "what to do now", list of own rights (read-only), and the AI tool area where permitted.
3. Areas the role may not use are hidden/disabled (RBAC visibility rule).
4. Consistent look/feel with the Admin Page; fast switching between website and staff area.

## Business rules

- **Admin portal stays German**; public pages follow the active `locale` (de/en, `__t()`).
- **No framework, no bundler, no external CDN** — CSS + ES modules only.
- **Design-system only:** reuse `ch-*` classes and `tokens.css` tokens; no new color
  literals outside tokens (see `requirement_m3_design_system_branding.md`).
- **RBAC unchanged:** every protected action keeps `requireRolle()` / `requireRecht()`;
  the redesign never reveals or weakens permissions. Admin/management actions keep
  CSRF (`csrf_token()`/`csrf_verify()`), `e()` escaping and `audit()` logging.
- **Server-side truth:** counts, permissions and state are recomputed server-side.
- **Route stability:** every existing `?seite=…` route keeps working; any rename needs
  a legacy alias entry in `kino/index.php`.
- **No new SQL file**; schema changes (if any) use the guarded `cinehausdb.sql` pattern.

## Functional requirements

| # | Requirement | Priority |
|---|---|---|
| FR-1 | Redesigned admin shell: full-width layout, grouped navigation, persistent header, breadcrumb/context line | Must |
| FR-2 | Information architecture: clear navigation groups (see §Sub-pages) with icons and active-state highlighting | Must |
| FR-3 | Consistent sub-page chrome: page title, action bar, feedback banners (success/error), empty states | Must |
| FR-4 | Tables → responsive (scroll/priority columns), consistent pagination and filter controls | Must |
| FR-5 | Forms → consistent field groups, validation messages, inline help; CSRF preserved | Must |
| FR-6 | Admin landing shows actionable KPI cards + quick links (reuse dashboard data) | Should |
| FR-7 | Keyboard navigation + focus-visible on every interactive element; ARIA labels for icon-only actions | Must |
| FR-8 | Responsive layouts verified on 360 / 768 / 1280 / 1920 px; no horizontal scroll | Must |
| FR-9 | Management Page redesign (Phase 2): role-aware, ordered task surface + rights list + AI area, same visual language | Must |
| FR-10 | Website ↔ staff-area switching stays reachable from both shells | Should |
| FR-11 | All direct `?seite=` deep links keep returning 200 with content markers | Must |
| FR-12 | Empty/edge states documented and implemented (no records, no permission, integration off) | Should |

## Non-functional requirements

| # | Requirement | Target |
|---|---|---|
| NFR-1 | No new dependencies; no external requests | `code_audit.py` exit 0 |
| NFR-2 | Accessibility | WCAG 2.1 AA contrast; focus-visible everywhere |
| NFR-3 | Regression safety | Admin-shell e2e stays green (all admin-shell routes 200) |
| NFR-4 | Performance | No layout shift; images/icons in code/SVG |
| NFR-5 | Maintainability | Controller + view split per existing pattern; `declare(strict_types=1)`; ≤120 cols |

## Edge cases

- **Role without permission** opening a sub-page → existing "Kein Zugriff" behaviour, consistent styling.
- **Integration disabled** (Nextcloud/API/containers flags OFF) → page renders a clear disabled state, no fatal error.
- **Empty datasets** (no films, no receipts, no news) → empty-state component, no broken tables.
- **Long text / German compound labels** → truncation/wrapping without breaking the grid.
- **Legacy alias routes** (`kino/index.php` alias map) → still resolve to the redesigned screens.
- **Machine/vision layout check** must not require a frontier model (use cheap vision tier).
- **Mobile staff use** (management on small viewport) → task surface stays usable at 360 px.

## Acceptance criteria

- All admin sub-pages and `management` render 200 with intact content markers; the
  admin-shell e2e (`dev_and_test/tests/e2e_admin_shell.sh`) stays green.
- Navigation exposes every group/sub-page; active state, breadcrumb and back-navigation work.
- No hex/rgb color literals introduced outside `tokens.css` for touched stylesheets.
- Keyboard-only walk-through of the admin landing, one table page and one form page succeeds.
- Layout verified at 360/768/1280/1920 px with no horizontal scroll.
- `python3 tools/code_audit.py` exit 0; no new dependencies; no new SQL file.
- RBAC unchanged (permission matrix for admin routes identical before/after).
- `docs/architecture/guidelines/DESIGN_SYSTEM.md` updated with any new/changed `ch-*` components.

## Dependencies & affected files (planned)

| Area | Path / item | Note |
|---|---|---|
| Router | `kino/index.php` (`Seite` enum + alias map) | no route removal |
| Admin shell | `kino/includes/header.php`, `kino/includes/footer.php` (admin shell) | `$panelAktiv`, `$inAdminShell` |
| Admin pages | `kino/pages/admin_*.php` + `kino/controllers/admin_*.php` + `kino/views/admin_*.php` | controller/view split |
| Management | `kino/pages/management.php` + `kino/controllers/management.php` + `kino/views/management.php` | Phase 2 |
| Styles | `kino/assets/css/tokens.css`, `kino/assets/css/components.css` (`ch-*`) | reuse tokens |
| Design ref | `docs/architecture/guidelines/DESIGN_SYSTEM.md` | update component catalogue |
| Tests | `dev_and_test/tests/e2e_admin_shell.sh` (extend) | keep green |

## Implementation plan (draft)

1. **PLAN MODE:** UX audit of current admin shell + sub-pages; inventory components; wireframes in `Redesign_UI_UX/docs/`; effort/cost estimate in `Redesign_UI_UX/analysis/`.
2. **Foundations:** align with `requirement_m3_design_system_branding.md` tokens; define admin shell layout + navigation component.
3. **Phase 1 — Admin Page:** implement shell, grouped navigation, landing, then migrate sub-pages group by group (Overview → Catalog → Commerce → People → System → Integrations).
4. **Phase 2 — Management Page:** apply the shared shell/visual language to `management`; verify role-aware task surface.
5. **Verification:** accessibility + responsive checks, admin-shell e2e, `code_audit.py`.
6. **Handover:** move this requirement to `docs/project/requirements/requirement_admin_management_redesign/`, produce `completion_report.md`, sync `/docs`.

## Verification gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0 |
| `bash dev_and_test/tests/e2e_admin_shell.sh` | all admin-shell routes 200 |
| `bash dev_and_test/tests/e2e_rbac.sh` | unchanged permissions |
| Responsive check 360/768/1280/1920 px | no horizontal scroll |
| Keyboard walk-through | focus-visible everywhere |

## Roles & FinOps

- Lead: `roles/design-ux/senior-ui-ux-designer.md` · Support: `roles/design-ux/lead-designer.md`, `roles/engineering/senior-software-engineer.md`
- Tier: Mid (vision model for layout audits) · High-End model: **No** · Cost ceiling: «≈ $2–5 (estimate; see `docs/_project-templates/finops/FINOPS_MODEL_OPTIMIZATION_REPORT.md` §5)»

## Risks & open questions

- **Scope risk:** 21 admin sub-pages is large → slice group by group (vertical slices), no big-bang.
- **Regression risk:** shared shell changes can affect all admin routes → rely on `e2e_admin_shell.sh` after each group.
- **Open:** should the Admin landing KPI cards reuse `admin_statistics.php` data or a lighter query?
- **Open:** keep `admin_containers` read-only per Rev. 41 (yes — no start/stop buttons in the web UI).
- **Open:** mobile-first breakpoints for the management task surface (support tablets first)?

## Implementation status — Rev. 48 (18.12.2026, ACT pass)

Presentation pass for **Phase 1 (Admin Page)** and **Phase 2 (Management Page)** implemented:

- **Admin shell** (`kino/includes/admin_panel_shell.php`): `.ch-panel-header` + `.ch-breadcrumb`
  (CSS-only, inline `<style>` removed), `aria-current="page"` on active nav links, command-palette
  styles moved to `components.css`, focus restored on close.
- **Admin landing** (`kino/controllers|views/admin_panel.php`): actionable KPI cards (each links to
  the matching sub-page) + quick links + consistent page header.
- **Sub-page chrome**: breadcrumb/back link on `admin_statistics` + `admin_timeline`; `.ch-empty`
  empty states (films, schedule, vouchers, receipts, guestbook, employees, users); `.ch-frame`
  for the API view iframe; inline color literal in `admin_timeline` replaced by `.ch-text-danger`.
- **Management page** (`kino/views/management.php`): shared admin visual language — topbar with
  website ↔ admin switch, role badge, header, rights chips, task KPI cards, ordered area grid with
  status badges, AI area; empty-state fallback; full-width shell (`header.php`).
- **Tokens (M3)**: `--ch-color-on-accent`, `--ch-nav-bg`, `--ch-footer-bg`, `--ch-overlay-bg`,
  `--ch-btn-bg-hover`, `--ch-btn-primary-bg-hover`, `--ch-table-row-alt/-hover`, `--ch-hero-tint`,
  `--ch-logo-glow`; `components.css` and `cinehaus.css` are now free of color literals.
- **Docs**: `docs/architecture/guidelines/DESIGN_SYSTEM.md` component catalogue + token table extended.

Still open: the runtime verification gates (`python3 dev_and_test/tools_dev/code_audit.py`,
`bash dev_and_test/tests/e2e_admin_shell.sh`, `bash dev_and_test/tests/e2e_rbac.sh`, responsive +
keyboard walk-through) must be executed against a running stack.


## Rev. 48.2 Updates (18.12.2026)
- Single language toggle button (DE<->EN) in header nav
- Archiv removed from public navigation
- Poster paths migrated to media/poster (backward compat maintained)
- admin_films_archiv direct nav entry added (Programmierung -> Filmarchiv)
- smoke.sh, e2e_admin_shell.sh, rbac_matrix.csv updated

## Rev. 48.3 Updates (18.12.2026 — master prompt implementation pass)

- `kino/includes/docker_client.php`: PHP 8.5 `curl_close()` deprecation guarded (`PHP_VERSION_ID < 80000`).
- Admin shell topbar (`admin_panel_shell.php`, `views/admin_panel.php`): Dev/Simulation badge + Container-Status button removed.
- Docker "Simulations-Testumgebung" widget removed from `admin_panel` controller/view and the admin shell; `docker_status_widget.php` no longer referenced.
- `admin_nav.php`: `admin_containers` moved to **System & Integration** as a standard entry; dev-only "Dev & Simulation" group removed.
- Public nav (`header.php`): internal admin/management link removed from the main nav; staff links remain in the account dropdown (master prompt §3.4; supersedes older Rev. 25/30 comment — owner confirmation recommended).
- `program.php`: quick-filter bar above "Im Kino" (Tag · Format · Genre) — controller metadata + vanilla JS; controller adds `genres`/`tage` per film and `$genreOptionen`.
- `home.php`: three placeholder SVGs replaced by three `.ch-card` welcome cards.
- `components.css`: `.ch-qf*` styles (tokens only) + 44px coarse-pointer target.
- Docs: `UI_UX_SPECIFICATION.md`, `FINAL_AUDIT_REPORT.md`, `HANDOVER_RUNBOOK.md` in `Redesign_UI_UX/`; DESIGN_SYSTEM.md catalogue updated.
- Static gates green (`code_audit.py`, 115 Python unit tests). Runtime gates remain UNVERIFIED (host gate: `php`, `docker` absent) — see `HANDOVER_RUNBOOK.md`.

## Rev. 48.4 Updates (18.12.2026 — master prompt §3/§4.4 sidebar + viewport shell)

- `admin_nav.php`: `admin_pos` entry `Kasse & Verkauf (coming soon)` directly beneath `Verwaltungspanel` (Start group); subtle `.ch-panel-nav__link--soon` style.
- `kino/index.php`: `Seite::AdminPos = 'admin_pos'` + title entry + `$adminShellRoutes` entry; `auth.php` `seiten_recht_map()` → `admin_pos => dashboard.view`.
- New `kino/pages|controllers|views/admin_pos.php` — clean "coming soon" placeholder (`ch-empty`, back/management links), zero broken links.
- `kino/includes/header.php`: `ch-container--panel` on `main` for panel shell routes (+ `$vollBreite` list now includes `admin_pos`); `cinehaus.css`: full-viewport flex shell (`100dvh - --ch-header-h`), sidebar/workspace scroll independently, mobile fallback.
- `views/management.php` + `controllers/management.php`: Management-Interface now uses the same two-column `ch-panel-layout` shell, sidebar built from `admin_nav.php` filtered role-aware (`hat_rolle('mgmt') || hat_recht(seiten_recht_map()[…])`).
- Tests: `e2e_admin_shell.sh` ROUTES + `admin_pos`; `rbac_matrix.csv` adds admin 200 / kasse 403 for `admin_pos`.

## Rev. 48.5 Updates (18.12.2026 — `qwen3_6_plus_master_prompt.md`: tab migration + navigation restructuring)

- **New `kino/includes/management_nav.php`** — canonical Management-Interface navigation holding the 12 operational tabs exclusively: `Programmierung` (Filme, Filmarchiv, Kinoplan, Specials, Deals & Events), `Vertrieb & Kasse` (Reservierungen, Gutscheine, Snacks & Getränke), `Inhalte & Community` (Gästebuch / Rezensionen, News-CMS, Fotogalerie); plus the `Verwaltung` group with `Verwaltungspanel` and `Kasse & Verkauf (Coming Soon)` directly underneath.
- **`kino/includes/admin_nav.php` trimmed to the retained Verwaltungspanel scope** — `Start` (Verwaltungspanel), `Auswertung` (Statistiken, Vorführ-Zeitplan), `Benutzer & Rollen` (Mitarbeiter, Benutzer & Kunden), `System & Integration` (Einstellungen, KI, Wissensbasis, API, Nextcloud, API-Ansicht, Container-Status). The migrated operational tabs are gone from the Verwaltungspanel sidebar; their routes still resolve (no dead routes).
- **`kino/controllers/management.php`** — uses `management_nav.php` (+ role-aware filter); `$zielSeite['kasse'] = 'admin_pos'`, `$seitenRolle['admin_pos'] = 'mgmt'` so the data-driven "Bereiche" list links the Kasse area to the placeholder page.
- **`kino/includes/admin_panel_shell.php`** — migrated tab routes (`admin_films`, `admin_films_archiv`, `admin_schedule`, `admin_specials`, `admin_reservations`, `admin_vouchers`, `admin_snacks`, `admin_guestbook`, `admin_news`, `admin_gallery`) and the `admin_pos` placeholder render with the Management-Interface tab sidebar (route ownership derived from `management_nav.php`); retained routes keep the Verwaltungspanel nav.
- **Label** — `Kasse & Verkauf (Coming Soon)` (capitalisation per master prompt §3) in `management_nav.php`, `titel_für_panel()` and the `admin_pos` route title + view heading.
- **Docs** — `README.md` (parent), `Redesign_UI_UX/README.md`, `Redesign_UI_UX/qwen3_6_plus_master_prompt.md` reference, this requirement; `act.md` updated.

## Rev. 48.6 Updates (18.12.2026 — `qwen3_6_plus_management_interface_master_prompt.md`: rebrand + standalone "Kasse & Verkauf")

- **Global rebrand** — user-facing `Verwaltung` → `Management-Interface` across `kino/` UI strings (page `<title>`s in `index.php`, `<h1>` headings in `views/admin_*.php`, breadcrumbs, sidebar labels, command palette, i18n pairs DE + EN, messages). No internal identifiers/DB/config keys touched (`verwaltung_bereiche` unchanged).
- **Sidebar** — `management_nav.php` group `Verwaltung` → `Management-Interface`; `admin_panel` / `admin_pos` entries per new branding; `Kasse & Verkauf` (suffix removed).
- **Standalone "Kasse & Verkauf" window** — `admin_pos` removed from `$adminShellRoutes` (renders without the Management-Interface sidebar shell); `$navigation = false` for the route; the sidebar link opens in a new browser tab (`target="_blank" rel="noopener noreferrer"` + `aria-label` listing "opens in a new tab"); same for the management "Bereiche" Kasse link.
- **Prepared in the background** — POS register functions not implemented yet; `controllers/admin_pos.php` supplies live `Kennzahlen (Live)` (same dashboard queries) and `views/admin_pos.php` adds the `Auswertung & Statistiken` entry; auth reuses the existing PHP session (`requireRolle('mgmt')` + `seiten_recht_map()` → `dashboard.view`), no separate POS login.
- **Cleanup** — `.ch-panel-nav__link--soon` CSS rule + usages removed; no leftover `Verwaltung` strings in `kino/`.
- Tests: static assertion updated for the renamed route-guard message; `code_audit.py` clean; 115 Python unit tests OK.

## Rev. 48.7 Updates (18.12.2026 — `cinehaus_admin_interface_masterprompt.md`: Admin-Interface refactoring)

- **Global rename** — every user-facing `Management-Interface` → `Admin-Interface` (DE) / `Admin Interface` (EN) in `kino/` (titles, `<h1>`, breadcrumbs, sidebar labels, command palette, i18n pairs, messages; 79 files).
- **Unified dashboard** (`kino/controllers|views/admin_panel.php`) — `Kennzahlen (Live)`, `Statistiken` (Umsatzverlauf 14 Tage, Top-Filme, Saal-Auslastung) and `Vorführ-Zeitplan` (Heute/Morgen/Datum, Auslastung, Status-Badges, Aktionen) integrated into the `Admin-Interface` view; sidebar links for `Statistiken` / `Vorführ-Zeitplan` scroll to `#statistiken` / `#vorfuehrungs-zeitplan`.
- **Bug fixes** — breadcrumb `Admin-Interface › Übersicht` (no duplicate), `mgmt` role badge removed from the account chip, quick-search input widened (`.ch-input--search`), sidebar scrollbar styled, smooth anchor scrolling (`html { scroll-behavior: smooth }`), legacy route aliases (`admin`, `admin_interface`, `admin-interface`, `management_interface`, `management-interface` → `admin_panel`).

## Rev. 48.8 Update (18.12.2026 — two interfaces, two names)

The global rename of Rev. 48.7 collapsed two distinct pages under one label. Restored separation:

- **`admin_panel` route (`views/admin_panel.php`)** = **Admin-Interface** (Kennzahlen (Live), Statistiken, Vorführ-Zeitplan, Schnellsuche, Schnellzugriff) — unchanged.
- **`management` route (`views/management.php`)** = **Management-Interface** (Meine Rechte, Was ist jetzt zu tun?, Bereiche, Sidebar aus `management_nav.php`) — breadcrumb + `<h1>` back to `Management-Interface` / `Management Interface`.
- **`index.php`** `<title>` `management` → `Management-Interface – CINEHAUS`; **`includes/header.php`** account dropdown entry → `Management-Interface`; **`views/admin_pos.php`** back-link → `← Zurück zum Management-Interface`; **`views/admin_api_view.php`** `management` button → `Management-Interface`.

## Rev. 48.9 Update (18.12.2026 — dashboard sections into the Management-Interface)

- **Moved** `Kennzahlen (Live)`, `Statistiken` and `Vorführ-Zeitplan` from `admin_panel` (Admin-Interface) to `management` (Management-Interface): data in `controllers/management.php`, output in `views/management.php` (anchors `#statistiken` / `#vorfuehrungs-zeitplan`), sidebar group `Auswertung` in `includes/management_nav.php`.
- **Shared helpers** in new `kino/includes/statistics_lib.php` (no role gate): `stat_zahl`, `stat_euro`, `stat_summe`, `stat_umsatz_verlauf`, `stat_top_filme`, `stat_svg_balken`, `stat_svg_verlauf`; `controllers/admin_statistics.php` requires them instead of defining them.
- **Admin-Interface (admin_panel)** keeps grouped navigation, `Schnellsuche` and `Schnellzugriff`; the three sections plus their data queries were removed from `controllers|views/admin_panel.php`.

## Rev. 48.10 Update (18.12.2026 — Vorführ-Zeitplan under "Programmierung")

- **Removed from the Management-Interface dashboard** (`views/management.php`): the `Vorführ-Zeitplan` section; the dashboard keeps `Kennzahlen (Live)` and `Statistiken` (`#statistiken`, `Saal-Auslastung (heute, in %)`); the timetable dataset in `controllers/management.php` is gone.
- **Sidebar:** `Vorführ-Zeitplan` (`admin_timeline`) now sits in the `Programmierung` group (`includes/management_nav.php`, right after `Kinoplan`) and links to the dedicated page (`views/admin_timeline.php`); `Auswertung` keeps `Statistiken`.
