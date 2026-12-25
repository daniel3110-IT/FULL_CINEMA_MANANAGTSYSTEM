# Plan: Management Center UI/UX Architecture Refactor (Rev. 95)

## Activated roles / skills (template routing matrix)

- `design-ux/senior-ui-ux-designer.md` — layout, components, a11y
- `engineering/senior-software-engineer.md` — PHP refactor, JS persistence
- `architecture/senior-principal-software-architect.md` — declarative nav registry
- `quality-docs/security-hardening-auditor.md` — SSO URL/token hygiene
- `workflows/05-vertical-slice-protocol.md` — slice ordering and gates

## Ordered steps

1. Create reusable accordion card component `app/includes/ui_accordion.php`
   (`mc_accordion_start/end`, `mc_accordion_toolbar`).
2. Create `app/assets/js/mc_accordion.js`: per-page state in localStorage
   (`mc-acc:<page>`) and the global Expand/Collapse All toggle.
3. Create `app/assets/css/mc_components.css` and register it in
   `app/includes/assets.php` (`css_kette()`), loaded after `management_center.css`.
4. Move `titel_für_panel()` out of the shell into `app/includes/panel_titles.php`
   (keeps `admin_panel_shell.php` under 350 lines).
5. Refactor `app/includes/management_nav.php` into the declarative
   `$managementNavConfig` (group_id, label pair, requires, items) while deriving
   the legacy `$managementGruppen` shape for route ownership.
6. Refactor `app/includes/admin_panel_shell.php`:
   - remove the breadcrumb + duplicated `<h1>` header block,
   - build sidebar sections from `$managementNavConfig`,
   - add the sidebar Expand/Collapse All toggle (state persisted in `ch-nav-open`),
   - render `mc_accordion_toolbar()` and include `mc_accordion.js`.
7. Management landing (`app/controllers/management.php` + `app/views/management.php`):
   - add `urgent` flag to task entries (moderation alerts when count > 0),
   - wrap KPI, Schnellzugriff, tasks and AI tool in accordion cards with badges,
   - neutral buttons for routine tasks, accent only for urgent alerts.
8. Services & Launcher (`app/includes/service_launcher.php`, `app/views/admin_launcher.php`):
   - add `desc` per catalogue entry, pass through `service_launcher_sichtbar()`,
   - remove visible raw URL text (`svc-card__url`), add `svc-tile` markup with
     cache-safe `href`-only SSO URL, status badge and "App öffnen ↗" action,
   - three independent accordion cards (internal, external, Nextcloud apps).
9. Apply the accordion pattern to statistics, reservations, vouchers and films views.
10. Write requirement docs under `docs/01_project_requirements/requirement_ui_ux_arch_refactor/`.

## Acceptance command

- `php -l` on every touched PHP file (no syntax errors),
- `wc -l` of every touched file < 350 lines,
- manual UI check: collapsed cards + badges + toggle, launcher without URL text.
