# Rev. 102 — CineHouse Management Center UI/UX Overhaul (PLAN)

> Scope: 6 vertical slices (approved in PLAN mode). Rev. 102.
> Basis: `workflows/05-vertical-slice-protocol.md`, `AGENTS.md` (350-line cap,
> diff-only, FE/BE boundary), `docs/architecture/guidelines/ui-ux-guidelines.md`.

## Activated roles, skills & blueprints

| Category | Artefact | Purpose |
|---|---|---|
| Role | `design-ux/senior-ui-ux-designer.md` | Navigation redesign, accordion UX, modal design |
| Role | `design-ux/lead-designer.md` | Dark-mode surface hierarchy |
| Role | `engineering/senior-software-engineer.md` | Frontend architecture, implementation |
| Role | `quality-docs/security-hardening-auditor.md` | Container control RBAC / allowlist review |
| Skill | `skills/localization-i18n/SKILL.md` | DE/EN labels via `__t()` |
| Blueprint | `blueprints/frontend/frontend-architecture.md` | Component separation, no business logic in FE |
| Blueprint | `blueprints/api/api-contract.md` | JSON endpoints (container API) |
| Workflow | `workflows/05-vertical-slice-protocol.md` | Anti-regression gates |

## Slice 1 — Two-tier top navigation (replaces left sidebar)
- Removed the `<aside class="ch-panel-aside">` sidebar from
  `app/includes/admin_panel_shell.php`; content now spans full width
  (`ch-panel-layout--horizontal`).
- Tier 2 mega-menu: `app/includes/mgmt_nav_categories.php` (6 categories:
  Start & Übersicht · Programm & Kinoplan · Verkauf & Kasse · Finanzen & Belege ·
  Benutzer & HR · System & Infrastruktur with sub-groups KI & Logs / Inhalte & Katalog),
  rendered by `app/includes/mgmt_meganav.php` (native `<details>`; JS
  `mgmt_nav.js` adds outside-click/Escape + mobile drawer ≤900px).
- Tier 1 header (`app/includes/header.php`): command palette trigger moved next to
  the brand (left), standalone Nextcloud button removed (Nextcloud stays in the
  Services & Launcher cards), standalone profile icon removed.
- CSS: `app/assets/css/mgmt_nav.css` (sticky two tiers, layered dark surfaces
  `#0B0F17 / #111827 / #1A2234`, border `rgba(255,255,255,0.08)`, gaps 16/24px,
  sub-tabs, responsive drawer). Loaded last via `includes/assets.php`.

## Slice 2 — Universal two-level accordion system
- `includes/ui_accordion.php`: `mc_accordion_start()` gains `$preview` — compact
  KPI summary shown only while the card is collapsed (`.mc-acc__preview`).
- `views/management.php`: KPI card renders a live preview (first 3 key figures).
- Level 2: `views/admin_launcher.php` service tiles are now `<details
  class="svc-tile" data-mc-acc="…">` — individually collapsible, persisted by the
  existing `mc_accordion.js` (`mc-acc:<page>` localStorage) + global toolbar.
- CSS additions in `mc_components.css` (preview, nested cards, tile summaries).

## Slice 3 — "Mein Profil" consolidation & self-service modal
- Single entry point: only the "Mein Profil" item inside the top-right user
  profile dropdown (`header.php`, `data-profile-modal-open`); the nav entry in
  `management_nav.php` and the header person icon were removed.
- Modal shell: `includes/profile_modal.php` (+ `profile_modal.js/.css`) —
  max-width 920px, max-height 85vh, backdrop blur, ESC + outside-click close,
  fixed header (avatar, name, role badge, employee ID, ✕).
- AJAX fragment: `pages/employee_profile_modal.php` +
  `views/employee_profile_modal.php` + `views/profile_modal/_pane_{profil,rollen,zeit,hr}.php`
  (dispatched in `index.php` for `seite=employee_profile&modal=1`).
- 4 tabs with `mc_accordion` sub-cards: Profil & Sicherheit · Persönliches &
  Rollen · Zeit, Schichten & Urlaub · HR, Vertrag & Vorteile. Forms keep the
  exact POST actions; `profile_modal.js` submits them via fetch to the same
  controller (server-side validation unchanged; no-JS falls back to the page).

## Slice 4 — Film-Kollektionen merged into Filmarchiv
- `admin_collections` removed from `management_nav.php` (route + controller
  remain functional for old bookmarks; shell keeps mgmt ownership).
- `views/admin_films_archive.php`: top sub-tabs "Alle Filme" |
  "Film-Kollektionen" (`?tab=kollektionen`), collections block extracted to
  `views/_filmarchiv_collections.php` (same aktions: koll_erstellen/aktiv/loeschen).

## Slice 5 — Simulation & Test Container control & logs
- `includes/sim_container_control.php`: allowlist from the simulator registry
  (stack_registry.json `sim-*` ids = compose container names), fixed action set
  start|stop|restart, `proc_open()` argument array (no shell), logs via
  `docker logs --tail`.
- `controllers/admin_sim_containers.php`: CSRF + `containers.manage` RBAC,
  `container_action` POST handler, per-container status map.
- `pages/admin_sim_containers_api.php`: JSON API (`api=logs|status`), RBAC-gated,
  dispatched pre-layout in `index.php`.
- View: collapsible cards (status badge Running/Stopped/Starting/Error, ports,
  uptime, ▶ Start / ■ Stop / ↻ Restart with disabled states) + log drawer
  (50/200/Alle, Refresh, Auto-Refresh, Auto-Scroll, Copy) via `sim_containers.js`.

## Slice 6 — Verification
- Static verification (php CLI unavailable in this environment — terminal
  integration offline): manual structure reads of every touched file
  (if/endif, foreach/endforeach, array brackets, asset registration).
- Test matrix: see `TASKS.md` (§Verification) — to be executed in a running
  dev stack (`bash scripts/test_setup.sh --with-demo`, http://localhost:8081).
