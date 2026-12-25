# Requirement: Management Center UI/UX Architecture Refactor

Status: Implemented (Rev. 95) · Scope: Management Center, Services & Launcher, core management subpages.

## Goal

Refactor and standardize the UI/UX architecture of the CineHouse Management Center
(`index.php?seite=management`, `index.php?seite=admin_launcher`, and related management
subpages) — remove redundant chrome, introduce collapsible navigation and content sections,
clean up the service launcher security presentation, and differentiate action urgency.

## Acceptance criteria

1. No breadcrumb bar and no duplicated page-level `<h1>` inside the panel content area.
2. Top utility bar retains command palette (Ctrl/⌘+K), language switch, role badge,
   Nextcloud shortcut and "Back to Cinema Website".
3. Sidebar groups are collapsible accordion groups, all collapsed by default, with a
   global Expand All / Collapse All toggle next to the "Navigation filtern …" input.
4. Sidebar group open/collapsed state persists via localStorage (`ch-nav-open`).
5. Sidebar menu is a declarative, extensible config (`management_nav.php`):
   `group_id`, `label` [de, en], `requires`, `items` (label pair, icon, requires).
6. Uniform collapsible accordion card component (`includes/ui_accordion.php`) used across
   management, admin_launcher, statistics, reservations, vouchers and films.
7. Every content section card is collapsed by default with a compact summary badge
   (e.g. "4 Aufgaben", "3 Apps") and per-page localStorage state (`mc-acc:<page>`).
8. Global Expand All / Collapse All toggle at the top-right of the content workspace
   (rendered by the panel shell via `mc_accordion_toolbar()`).
9. Services & Launcher: no raw SSO URLs or tokens rendered as visible text; tiles show
   icon, title, 1-line description, status badge and "App öffnen ↗" link using the SSO
   URL only in the `href`.
10. Task list buttons: accent styling only for urgent moderation alerts; routine tasks
    use neutral/outlined buttons.

## Touched files

- `app/includes/ui_accordion.php` (new) — accordion component + toolbar
- `app/includes/panel_titles.php` (new) — `titel_für_panel()` moved out (350-line cap)
- `app/assets/js/mc_accordion.js` (new) — per-page state + expand/collapse all
- `app/assets/css/mc_components.css` (new) — accordion, tiles, sidebar toggle styles
- `app/includes/assets.php` — register `mc_components.css` in `css_kette()`
- `app/includes/management_nav.php` — declarative `$managementNavConfig` registry
- `app/includes/admin_panel_shell.php` — chrome cleanup, sidebar toggle, accordion wiring
- `app/includes/service_launcher.php` — `desc` field for launcher tiles
- `app/controllers/management.php` — `urgent` flag on task list entries
- `app/views/management.php` — accordion cards + urgency-differentiated buttons
- `app/views/admin_launcher.php` — accordion cards + clean tiles (no URL text)
- `app/views/admin_statistics.php`, `admin_reservations.php`, `admin_vouchers.php`,
  `admin_films.php` — sections converted to accordion cards

## Non-goals

- No new dependencies, no build step, no CDN (project rule).
- No changes to RBAC semantics (`seiten_recht_map()` stays the permission source).
- Remaining management subpages adopt the pattern incrementally (same component).
