# Redesign_UI_UX — KI_CINEHAUS UI/UX Redesign Initiative

> **Status:** 🟢 ACTIVE (Rev. 48.3 implementation pass) · **Date:** 18.12.2026 · **Owner:** `roles/design-ux/`
> **Parent:** [`../../README.md`](../../../README.md) · **Templates:** [`../../_project-templates/`](../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md)

## 1. Module Title & Objective

**UI/UX Redesign Initiative — Admin Page → Management Page → General UI/UX**

Modernize the CINEHAUS user experience in a coordinated, phased effort:

1. **Admin Page (Verwaltungsseite)** — complete overhaul of its sub-pages and navigation.
2. **Management Page (Managementseite)** — redesign immediately afterwards.
3. **General UI/UX** — public interface refresh inside the existing `ch-*` design system.

All changes stay within the existing `ch-*` design system, the FE↔BE contract
(`docs/02_architecture_and_design/10_frontend_backend_contract.md`) and the
project rule of **no framework, no bundler, no external CDN**.

### Scope & purpose in the KI_CINEHAUS ecosystem

- Scope: public frontend, Admin Control Panel (`Verwaltungspanel`) and Management Interface (`Management-Interface`) of the CINEHAUS cinema web application (PHP 8.5 · MariaDB 11.4 · Apache `mod_php`).
- Benchmark: German cinema industry standards — **Yorck Kinos** (rapid program filtering) and **ASTOR Film Lounge / Zoo Palast** (clean, distraction-free premium aesthetics).
- Theme: dark-mode cinema UI (`#0d0f14` / `#13161d` surfaces, `#1c2029` cards, `#e50914` cinema crimson accents, crisp white/grey typography).
- Roles: public visitors, registered `Kunden`, `mgmt`, `admin`.

---

## 2. Key Artifacts & Prompts

| Artifact | Purpose |
|---|---|
| [`cinehaus_admin_interface_masterprompt.md`](cinehaus_admin_interface_masterprompt.md) | **CINEHAUS Admin Interface Refactoring & Consolidation master prompt (Qwen 3.6 Plus)** — the active working prompt (Rev. 48.7): global `Management-Interface` → `Admin-Interface` rename, integrated dashboard (`Kennzahlen (Live)`, `Statistiken`, `Vorführ-Zeitplan`), bug fixes. See [below](#active-master-prompt--admin-interface-refactoring-rev-487). |
| [`closet_finale/qwen3_6_plus_management_interface_master_prompt.md`](closet_finale/qwen3_6_plus_management_interface_master_prompt.md) | **UI & Navigation Refactoring master prompt (Qwen 3.6 Plus)** — the working prompt of Rev. 48.6: global `Verwaltung` → `Management-Interface` rebrand, standalone `Kasse & Verkauf` window (new browser tab, own layout), codebase audit & cleanup. See [below](#active-master-prompt--ui--navigation-refactoring-rev-486). |
| [`closet_finale/qwen3_6_plus_master_prompt.md`](closet_finale/qwen3_6_plus_master_prompt.md) | **UI Refactoring & Navigation Restructuring master prompt (Qwen 3.6 Plus)** — the working prompt of Rev. 48.5: full-viewport layout unification, the 12 operational tabs exclusively in the Management-Interface, Verwaltungspanel cleanup, `Kasse & Verkauf (Coming Soon)` placement. See [below](#active-master-prompt--ui-refactoring--navigation-restructuring-rev-485). |
| [`closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md`](closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md) | **Master prompt for the Cinema Admin & Management Interface consolidation (Qwen 3.6 Plus)** — previous consolidation prompt (Rev. 48.3); purpose and scope described [below](#active-master-prompt--cinema-admin--management-interface-consolidation). |
| [`chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md`](chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md) | **Master prompt for the UI/UX overhaul** (exported session copy) — full-width Verwaltungspanel layout, Filme/Filmarchiv split, Management-Interface unification, public frontend enhancements. |
| [`closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md`](closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md) | **Dual-model end-to-end pipeline prompt** — STAGE 1 PLAN (`qwen/qwen3.6-plus`) → STAGE 2 ACT (`deepseek/deepseek-v4.1-flash-1214`). |
| [`closet_finale/MASTER_PROMPT_rev30.md`](closet_finale/MASTER_PROMPT_rev30.md) | Earlier revision of the dual-model master prompt. |
| [`closet_finale/MASTER_PROMPT_UI_UX_REDESIGN.md`](closet_finale/MASTER_PROMPT_UI_UX_REDESIGN.md) | Archive: UI/UX redesign planning prompt. |
| [`closet_finale/cinema_ui_ux_research.md`](closet_finale/cinema_ui_ux_research.md) | Benchmark research (Yorck Kinos, ASTOR Film Lounge, Zoo Palast). |
| [`analysis/initial_analysis.md`](analysis/initial_analysis.md) | Initial deep-dive analysis & planning (current state, cost/effort, phases). |
| [`UI_UX_SPECIFICATION.md`](UI_UX_SPECIFICATION.md) | UI/UX specification: tokens, layout, admin shell, quick-filter, accessibility (Rev. 48.3). |
| [`chats/FINAL_AUDIT_REPORT.md`](chats/FINAL_AUDIT_REPORT.md) | Per-module audit & completion report (Rev. 48.3; runtime gates host-gated). |
| [`chats/HANDOVER_RUNBOOK.md`](chats/HANDOVER_RUNBOOK.md) | Owner-action runbook: runtime gates, marker checks, commit commands. |
| [`docs/`](docs/README.md) | Architecture, wireframes, design tokens, specifications (add `admin_wireframes.md`, `design_tokens.md`). |
| [`chats/`](chats/README.md) | Exported AI planning sessions, decision logs (e.g. `2026-12-18_rev48_redesign_session_export.md`). |
| [`bugs/`](bugs/README.md) | UI/UX defects, visual regressions, issue tracking. |
| [`proposals/`](proposals/README.md) | Enhancement ideas, next steps, design alternatives. |

### Active master prompt — Admin-Interface Refactoring (Rev. 48.7)

`cinehaus_admin_interface_masterprompt.md` drives the Rev. 48.7 pass:

- **Global rename** — every user-facing `Management-Interface` → `Admin-Interface` (DE) / `Admin Interface` (EN), including `<title>`, `<h1>`, breadcrumbs, sidebar labels and i18n strings.
- **Unified dashboard** — `Kennzahlen (Live)`, `Statistiken` (revenue trend, top films, hall occupancy) and `Vorführ-Zeitplan` (today/tomorrow/date, occupancy, status badges) are integrated into the `Admin-Interface` view; the sidebar links scroll to the sections (`#statistiken`, `#vorfuehrungs-zeitplan`).
- **Bug fixes** — duplicate breadcrumb fixed (`Admin-Interface › Übersicht`), `mgmt` badge removed from the account chip, quick-search input widened, sidebar scrollbar styled, legacy route aliases (`admin`, `admin_interface`, `management_interface`, …) resolve to `admin_panel`.

### Active master prompt — UI & Navigation Refactoring (Rev. 48.6)

`qwen3_6_plus_management_interface_master_prompt.md` drives the Rev. 48.6 pass:

- **Global rebrand** — user-facing `Verwaltung` → `Management-Interface` in `<title>`s, `<h1>` headings, breadcrumbs, sidebar labels and i18n strings (German + English).
- **Standalone "Kasse & Verkauf" window** — the sidebar entry opens in a new browser tab (`target="_blank" rel="noopener noreferrer"` + `aria-label`), renders without the sidebar shell (`?seite=admin_pos`), reuses the existing PHP session (no separate POS login).
- **Prepared, not exposed** — the POS register functions are not implemented yet; the window shows the live `Kennzahlen (Live)` KPIs and the `Auswertung & Statistiken` entries.
- **Cleanup** — no leftover `Verwaltung` UI labels, no orphaned routes, ARIA labels announce "opens in a new tab".

### Active master prompt — UI Refactoring & Navigation Restructuring (Rev. 48.5)

`qwen3_6_plus_master_prompt.md` drives the current pass (executed as **Rev. 48.5**):

- **Full-viewport layout unification** — Verwaltungspanel and Management-Interface fill the full page width/height (`ch-container--panel`, independent sidebar/workspace scroll).
- **Tab & feature migration** — the 12 operational tabs (`Programmierung`, `Filme`, `Filmarchiv`, `Kinoplan`, `Specials, Deals & Events`, `Vertrieb & Kasse`, `Reservierungen`, `Gutscheine`, `Snacks & Getränke`, `Gästebuch / Rezensionen`, `News-CMS`, `Fotogalerie`) live **exclusively** in the Management-Interface (`kino/includes/management_nav.php`).
- **Verwaltungspanel cleanup** — retains only core system, user, role and global configuration settings (`kino/includes/admin_nav.php`).
- **Sidebar adjustment** — `Kasse & Verkauf (Coming Soon)` sits directly below the `Verwaltung` entry in the primary sidebar.

### Active master prompt — Cinema Admin & Management Interface Consolidation

`Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md` is the Active prompt for the next consolidation pass. It instructs the model to refactor, unify and migrate the **Administration Panel (`Verwaltungspanel`)** and the **Management Interface (`Management-Interface`)** into one seamless, full-viewport workspace:

- **Full-viewport shell** — flex / CSS-Grid application shell (`100vw` × `100vh`, `overflow: hidden`), `260–280px` collapsible sidebar, `flex: 1` workspace, sticky header, no `max-width` boxes.
- **Design system parity** — identical tokens for surfaces, radii, shadows, buttons, inputs and data tables across both interfaces.
- **Sidebar hierarchy (German labels)** — `Verwaltung` (with `Kasse & Verkauf (coming soon)` directly underneath), `Programmierung`, `Vertrieb & Kasse`, `Inhalte & Community`.
- **Complete module migration** — `Filme`, `Filmarchiv`, `Kinoplan`, `Specials, Deals & Events`, `Reservierungen`, `Gutscheine`, `Snacks & Getränke`, `Gästebuch / Rezensionen`, `News-CMS`, `Fotogalerie`.
- **Implementation guardrails** — preserve business logic, RBAC, CSRF and `audit()`; remove legacy shells (`AdminLayout`, `LegacyManagementLayout`) in favour of a single `UnifiedManagementLayout`.

### Core requirements from the master prompt

- **Admin Control Panel** — 100% full-width viewport layout (flush-left sidebar `260px` + fluid workspace), remove `Dev / Simulation` toggle and simulation card, relocate `Container-Status` to a dedicated subpage, fix the PHP 8.5 `curl_close()` deprecation in `includes/docker_client.php:87`.
- **Filme / Filmarchiv split** — active program only on `Verwaltung: Filme`; standalone `admin/filmarchiv.php` with multi-criteria search (Title, Year, Tags, Name, Genre) + `Reactivate` / `Delete` lifecycle actions.
- **Management-Interface unification** — same full-width two-column layout + dark-mode cards as the Verwaltungspanel, role-based sidebar rendering (`mgmt` vs `admin`).
- **Public frontend** — clean top nav (admin links only in account dropdown), quick-filter bar above `Im Kino` (Yorck-Kinos style), replace placeholder footer graphics.

### Design references

- **Design system:** `kino/assets/css/` (`ch-*`, `tokens.css`); design reference `docs/guidelines/DESIGN_SYSTEM.md`.
- **FE↔BE contract:** `docs/02_architecture_and_design/10_frontend_backend_contract.md`.
- **Admin panel planning:** `docs/02_architecture_and_design/admin_panel_planning.md`, `docs/02_architecture_and_design/IMPLEMENTATION_PLAN_ADMIN_PANEL.md`.

---

## 3. Design Principles & Constraints

### UI/UX guidelines

- Stay within the `ch-*` token system; colors only from `tokens.css` (brand red `#e50914` on ink navy `#0b0e14`; card `#1c2029`, border `#2a2f3d`).
- Dark-mode consistency: no high-glare white cards; KPI/action cards match `Kennzahlen (Live)` styling.
- Responsive: full-width two-column layout with flush-left sidebar (`260px`) + fluid workspace.
- Accessibility: WCAG AA contrast, SVG ARIA roles for the seat map, adequate touch targets.
- Clean section titles — strip raw key prefixes (e.g. `1Kasse & Verkauf vor Ort` → `Kasse & Verkauf vor Ort`).

### Layout rules

- Admin/mgmt: 100% full-width viewport layout — no centered `max-width` wrapper; flush-left sidebar; main `flex: 1` / `width: calc(100% - 260px)`.
- `Filme` (active) and `Filmarchiv` (standalone) are separate routes under `PROGRAMMPLANUNG`.
- Admin portal stays German; public pages follow the active `locale` (de/en, `__t()` wrapped).
- Admin/management pages live in `kino/pages/admin_*.php` + controllers/views (`kino/controllers/`, `kino/views/`).
- Z-index layering: open nav/dropdown menus never obscure hero text.

### AI generation standards

- **PLAN MODE** (`qwen/qwen3.6-plus`): read-only analysis, file-by-file blueprint, no code/doc mutation.
- **ACT MODE** (`deepseek/deepseek-v4.1-flash-1214`): continuous execution — mockups, code, docs, tests and `chats/FINAL_AUDIT_REPORT.md`.
- Local-first only: no external CDN / npm additions; inspect `package.json` / vendor first.
- 2-Failure Stop Rule: a gate failing twice stops the run and reports file/line/root cause.
- Host-gate honesty: mark checks `UNVERIFIED (host gate: <command>)` when the host lacks the binary.

### Constraints / non-negotiables

- **No new dependencies** — PHP stdlib only, CSS + ES modules, no CDN; no framework/bundler/Composer.
- **RBAC:** `mgmt` ⊇ `mitarbeiter` ⊇ `kunde`; `hat_recht()` / `requireRecht()` and `seiten_recht_map()` must not be weakened.
- **Security:** CSRF, `e()` escaping, `audit()` on state changes stay mandatory.
- **Zero-breakage guarantee:** every legacy feature and DB operation must remain intact.
- **Layout regression gate:** screenshot diff / vision-model review at cheap tier.

---

## 4. Folder Map

| Path | Purpose |
|---|---|
| [`README.md`](README.md) | This overview |
| [`cinehaus_admin_interface_masterprompt.md`](cinehaus_admin_interface_masterprompt.md) | CINEHAUS Admin Interface Refactoring & Consolidation master prompt (Qwen 3.6 Plus) — active pass (Rev. 48.7) |
| [`closet_finale/qwen3_6_plus_management_interface_master_prompt.md`](closet_finale/qwen3_6_plus_management_interface_master_prompt.md) | UI & Navigation Refactoring master prompt (Qwen 3.6 Plus) — rebrand + standalone POS window (Rev. 48.6) |
| [`closet_finale/qwen3_6_plus_master_prompt.md`](closet_finale/qwen3_6_plus_master_prompt.md) | UI Refactoring & Navigation Restructuring master prompt (Qwen 3.6 Plus) — tab migration pass (Rev. 48.5) |
| [`closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md`](closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md) | Master prompt for the Cinema Admin & Management Interface consolidation (Qwen 3.6 Plus) |
| [`UI_UX_SPECIFICATION.md`](UI_UX_SPECIFICATION.md) | UI/UX specification: tokens, layout, admin shell, accessibility (Rev. 48.3) |
| [`chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md`](chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md) | Master prompt for the UI/UX overhaul (exported session copy) |
| [`chats/FINAL_AUDIT_REPORT.md`](chats/FINAL_AUDIT_REPORT.md) | Per-module audit & completion report (Rev. 48.3) |
| [`chats/HANDOVER_RUNBOOK.md`](chats/HANDOVER_RUNBOOK.md) | Owner-action runbook (runtime gates, marker checks, commit commands) |
| [`analysis/`](analysis/README.md) | UX audits, status assessments, cost/effort estimates, feasibility |
| [`bugs/`](bugs/README.md) | UI/UX defects, visual regressions, issue tracking |
| [`proposals/`](proposals/README.md) | Enhancement ideas, next steps, design alternatives |
| [`chats/`](chats/README.md) | Exported AI planning sessions, transcripts, decision logs |
| [`docs/`](docs/README.md) | Architecture, wireframes, design tokens, specifications |
| [`closet_finale/`](closet_finale/) | Finalized master prompts + requirement drafts (admin/management redesign, M1–M3) |

---

## 5. Linked Requirements & Roadmap

### Linked requirements (in `closet_finale/`)

| Requirement | Scope | Status |
|---|---|---|
| `requirement_admin_management_redesign.md` | Complete overhaul of Admin Page incl. sub-pages & navigation, then Management Page | IN PROGRESS — Rev. 48 presentation pass |
| `requirement_m2_ui_ux_redesign.md` | General public UI/UX refresh (M2) | IN PROGRESS — Rev. 48 touch-target + breakpoint pass |
| `requirement_m3_design_system_branding.md` | Design system & branding foundation (M3) | IN PROGRESS — Rev. 48 token audit pass |
| `requirement_m1_photo_gallery.md` | Public photo gallery view + navigation (M1) | IMPLEMENTED — Rev. 48 |

### Roadmap

| Phase | Deliverable | Requirement | Status |
|---|---|---|---|
| 1 | **Admin Page (Verwaltungsseite)** overhaul — sub-pages, navigation, shell | `requirement_admin_management_redesign.md` | IN PROGRESS — Rev. 48 |
| 2 | **Management Page (Managementseite)** redesign | `requirement_admin_management_redesign.md` | IN PROGRESS — Rev. 48 |
| 3 | General UI/UX redesign (public interface) | `requirement_m2_ui_ux_redesign.md` | IN PROGRESS — Rev. 48 |
| — | Foundations: design system & branding tokens/components | `requirement_m3_design_system_branding.md` | IN PROGRESS — Rev. 48 |
| — | Photo gallery view + navigation | `requirement_m1_photo_gallery.md` | IMPLEMENTED — Rev. 48 |

### Handover rule (to execution hub)

When a requirement here is selected for implementation:

1. Create a `requirement_<name>/` folder next to the requirement file in [`closet_finale/`](closet_finale/).
2. **Move** the `requirement_<name>.md` file from here into that folder.
3. Run mandatory **PLAN MODE** (analysis + implementation plan), then **ACT MODE** (implementation + `completion_report.md`) per [`../../_project-templates/README.md`](../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md) (canonical: `docs/00_PROJECT_TEMPLATES/`).
4. Update this README and the parent [`../../README.md`](../../../README.md).

---

## 6. Deliverables Checklist

### Prompts & specifications

- [x] `Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md` — Cinema Admin & Management Interface consolidation master prompt (Qwen 3.6 Plus)
- [x] `chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md` — UI/UX overhaul master prompt (exported session copy)
- [x] `closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md` — dual-model PLAN/ACT pipeline
- [x] `UI_UX_SPECIFICATION.md` — design system specification (ACT-mode prompt Step 1)
- [x] `chats/FINAL_AUDIT_REPORT.md` — per-module audit & completion report (Rev. 48.3)
- [ ] `docs/admin_wireframes.md` — wireframes
- [ ] `docs/design_tokens.md` — token catalogue

### Wireframes & design

- [ ] Admin Page (Verwaltung) wireframes — full-width two-column layout
- [ ] Filmarchiv standalone page layout + search/filter bar
- [ ] Management-Interface unified layout + dark-mode action cards
- [x] Public `Im Kino` quick-filter bar (Rev. 48.3)
- [x] Footer graphic replacement (CINEHAUS / Bar / Finger Food) → UI cards (Rev. 48.3)

### Components & implementation

- [ ] `admin-layout.css` — shared full-width sidebar + workspace styles
- [x] Shared sidebar component reorg (`Filme`, `Filmarchiv`, `Container-Status`, no `Dev/Simulation`) (Rev. 48.3)
- [ ] `admin/filmarchiv.php` — search/filter + Reactivate/Delete (PDO + CSRF)
- [ ] Management-Interface template aligned to Verwaltungspanel
- [x] `docker_client.php` PHP 8.5 `curl_close()` fix (Rev. 48.3)
- [x] Top nav cleanup (admin links only in account dropdown) + z-index verified (Rev. 48.3)
- [x] Sidebar placeholder `Kasse & Verkauf (Coming Soon)` + `admin_pos` placeholder route (Rev. 48.4)
- [x] Full-viewport `ch-container--panel` shell + management sidebar parity (Rev. 48.4)
- [x] Management-Interface tab ownership — the 12 operational tabs exclusively (`kino/includes/management_nav.php`) (Rev. 48.5)
- [x] Verwaltungspanel reduced to retained scope (`kino/includes/admin_nav.php` trimmed) (Rev. 48.5)
- [x] `Kasse & Verkauf (Coming Soon)` directly below `Verwaltung` in the primary sidebar (Rev. 48.5)
- [x] Global rebrand `Verwaltung` → `Management-Interface` in titles, headings, breadcrumbs and i18n strings (Rev. 48.6)
- [x] Standalone `Kasse & Verkauf` window: new browser tab (`target="_blank" rel="noopener noreferrer"`), no sidebar shell, KPI + Auswertung/Statistik overview (Rev. 48.6)
- [x] POS route `admin_pos` prepared in the background (standalone layout, session-based auth, no separate POS login) (Rev. 48.6)
- [x] Global rename `Management-Interface` → `Admin-Interface` (DE) / `Admin Interface` (EN) (Rev. 48.7)
- [x] `Kennzahlen (Live)`, `Statistiken` and `Vorführ-Zeitplan` integrated into the Admin-Interface dashboard (Rev. 48.7)
- [x] Bug fixes: breadcrumb `Admin-Interface › Übersicht`, `mgmt` badge removed, quick-search width, sidebar scrollbar, route aliases (Rev. 48.7)

### Review stages

- [ ] PLAN-MODE blueprint reviewed/approved (`qwen/qwen3.6-plus`)
- [ ] ACT-MODE implementation verified (`deepseek/deepseek-v4.1-flash-1214`)
- [ ] Layout regression gate — screenshot diff / vision review
- [ ] Doc truth-sync (`AGENT.md`, `docs/`) complete
- [ ] Rev. 48 presentation pass closed → flip status to DONE

### Implementation records (plan → act)

- [x] [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md) — Rev. 48 / 48.3 implementation record
- [x] [`closet_finale/requirement_m2_ui_ux_redesign/act.md`](closet_finale/requirement_m2_ui_ux_redesign/act.md) — Rev. 48 implementation record
- [x] [`closet_finale/requirement_m3_design_system_branding/act.md`](closet_finale/requirement_m3_design_system_branding/act.md) — Rev. 48.3 partial implementation record + remaining scope

---

## 7. Parent Reference

- Parent hub: [`../../README.md`](../../../README.md)
- Templates: [`../../_project-templates/`](../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md) · Global: `docs/00_PROJECT_TEMPLATES/`
- Linked analysis: [`analysis/initial_analysis.md`](analysis/initial_analysis.md)

---

## 8. ⚠️ Strict Security Rule — No Git Actions by AI

> The AI agent must **never** run repository-mutating Git commands — no
> `git add`, `git commit`, `git push`, `git pull`, `git merge`, `git branch`,
> `git reset`, `git checkout`, `git stash`, or `gh`. All Git and GitHub
> operations are performed **manually by the user** for security reasons.
> At most, read-only inspection (`git status`) is allowed. See `AGENT.md`.

---

## 9. Standard Workflow & Conventions

### 9.1 Standard workflow

1. **Review the Master Prompt** — read [`closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md`](closet_finale/Cinema_Management_Interface_Master_Prompt_Qwen3_6_Plus.md) (and, where relevant, [`chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md`](chats/CINEHAUS_Qwen3.6_Plus_Master_Prompt.md) or [`closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md`](closet_finale/MASTER_PROMPT_REDESIGN_UI_UX.md)); confirm scope, layout rules, German sidebar labels and constraints.
2. **Execute the prompt / generate the prototype** — run it against the target model (STAGE 1 PLAN `qwen/qwen3.6-plus` → STAGE 2 ACT `deepseek/deepseek-v4.1-flash-1214`) to produce the refactored shell, migrated modules and prototypes.
3. **Iterate & document the artifacts** — review the output against the layout / regression gates, refine the prompt if needed, then file every artifact here: audits and effort estimates in [`analysis/`](analysis/README.md), defects in [`bugs/`](bugs/README.md), ideas in [`proposals/`](proposals/README.md), session exports and decision logs in [`chats/`](chats/README.md), architecture / wireframes / design tokens in [`docs/`](docs/README.md) — and update this `README.md`.

### 9.2 Conventions & navigation

| Aspect | Value |
|---|---|
| **Target platform** | KI_CINEHAUS (PHP 8.5 · MariaDB 11.4 · Apache `mod_php` · no framework / bundler / CDN) |
| **Documentation language** | English — UI labels remain German (e.g. `Verwaltung`, `Kasse & Verkauf (Coming Soon)`) |
| **Prompt naming** | Model + version tag in the filename (e.g. `*_Qwen3_6_Plus.md`) |
| **Links** | Relative only — e.g. back to the hub: [`../../README.md`](../../../README.md) |
| **Parent hub** | [`../../README.md`](../../../README.md) · Templates: [`../../_project-templates/README.md`](../../../02_Architecture_and_SystemDesign/slice_blueprints/README.md) |

---

## 10. Implementation Status Matrix

> **Rev. 48.10 (18.12.2026):** `Vorführ-Zeitplan` nicht mehr auf der Management-Interface-Hauptseite – eigene Seite (`admin_timeline`), Sidebar-Gruppe **Programmierung** (statt `Auswertung`); `Saal-Auslastung (heute, in %)` bleibt bei den Statistiken. See [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.9 (18.12.2026):** `Kennzahlen (Live)`, `Statistiken` und `Vorführ-Zeitplan` vom Admin-Interface ins **Management-Interface** migriert; gemeinsame SQL/SVG-Helfer in `kino/includes/statistics_lib.php`; `admin_panel` zeigt nur noch Navigation + Schnellsuche + Schnellzugriff. See [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.8 (18.12.2026):** two interfaces, two names — `admin_panel` stays **Admin-Interface**; `management` (`views/management.php`) is the **Management-Interface** again (breadcrumb, `<h1>`, `<title>`, header dropdown, `admin_pos` back-link, `admin_api_view` button). See [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.7 (18.12.2026):** `cinehaus_admin_interface_masterprompt.md` executed — global rename `Management-Interface` → `Admin-Interface` (DE) / `Admin Interface` (EN); dashboard integrates `Kennzahlen (Live)`, `Statistiken`, `Vorführ-Zeitplan`; bug fixes (breadcrumb, `mgmt` badge, quick search, sidebar scrollbar, route aliases). See [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.6 (18.12.2026):** `qwen3_6_plus_management_interface_master_prompt.md` executed — global `Verwaltung` → `Management-Interface` rebrand (titles, headings, breadcrumbs, i18n), standalone `Kasse & Verkauf` window (new browser tab, no sidebar shell, KPIs + statistics), POS route prepared in the background. See [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.5 (18.12.2026):** `qwen3_6_plus_master_prompt.md` executed — the 12 operational tabs live exclusively in the Management-Interface (`kino/includes/management_nav.php`); the Verwaltungspanel keeps the retained scope (`kino/includes/admin_nav.php` trimmed); `Kasse & Verkauf (Coming Soon)` sits directly below `Verwaltung`. See [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).
>
> **Rev. 48.4 (18.12.2026):** `Kasse & Verkauf (coming soon)` sidebar entry + `admin_pos` placeholder route, full-viewport `ch-container--panel` shell and unified management sidebar are implemented; see [`closet_finale/requirement_admin_management_redesign/act.md`](closet_finale/requirement_admin_management_redesign/act.md).

Consolidated gate status across the active requirements (18.12.2026, Rev. 48.3). Static gates were executed; runtime gates are **UNVERIFIED** because the host lacks `php` / `docker` — exact commands in [`chats/HANDOVER_RUNBOOK.md`](chats/HANDOVER_RUNBOOK.md).

| Requirement | Requirement file | PLAN | ACT record | Static gates | Runtime gates |
|---|---|---|---|---|---|
| Admin & Management Page Redesign | [`requirement_admin_management_redesign.md`](closet_finale/requirement_admin_management_redesign.md) | [`plan.md`](closet_finale/requirement_admin_management_redesign/plan.md) | [`act.md`](closet_finale/requirement_admin_management_redesign/act.md) | ✅ `code_audit.py` + 115 Python unit tests green | ⚠️ UNVERIFIED — `e2e_admin_shell.sh`, `e2e_rbac.sh`, responsive, keyboard |
| M2 — UI/UX Redesign | [`requirement_m2_ui_ux_redesign.md`](closet_finale/requirement_m2_ui_ux_redesign.md) | [`plan.md`](closet_finale/requirement_m2_ui_ux_redesign/plan.md) | [`act.md`](closet_finale/requirement_m2_ui_ux_redesign/act.md) | ✅ `code_audit.py` green | ⚠️ UNVERIFIED — smoke baseline, viewports, vision-mid diff |
| M3 — Design System & Branding | [`requirement_m3_design_system_branding.md`](closet_finale/requirement_m3_design_system_branding.md) | [`plan.md`](closet_finale/requirement_m3_design_system_branding/plan.md) | [`act.md`](closet_finale/requirement_m3_design_system_branding/act.md) | ✅ zero color literals in `components.css` / `cinehaus.css` | ⚠️ PARTIAL — catalogue still incomplete |
| M1 — Photo Gallery | [`requirement_m1_photo_gallery.md`](closet_finale/requirement_m1_photo_gallery.md) | — | — | ✅ IMPLEMENTED (Rev. 48) | — |

### Owner action required (runtime gates)

```bash
python3 dev_and_test/tools_dev/code_audit.py
bash dev_and_test/tests/e2e_admin_shell.sh
bash dev_and_test/tests/e2e_rbac.sh
```

Then verify the 360/768/1280/1920 px viewports and a keyboard-only walk-through. Close the Rev. 48 presentation pass only after these pass.
