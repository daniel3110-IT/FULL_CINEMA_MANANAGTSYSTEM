# Plan — Admin & Management Page Redesign

> Source: [`../requirement_admin_management_redesign.md`](../requirement_admin_management_redesign.md)
> Status: PLAN · 17.12.2026 · Phase: PLAN MODE

## Analysis (current state)

- Admin page = `?seite=admin_panel` (full-width grouped navigation since Rev. 41); shell via `includes/header.php`/`footer.php` (`$panelAktiv`, `$inAdminShell`).
- Management page = `?seite=management` (staff working surface, `mitarbeiter` + `mgmt`).
- 21 admin sub-pages under `kino/pages/admin_*.php` + `controllers/` + `views/` (Overview, Catalog, Commerce, People, System, Integrations) + `management.php`.
- RBAC unchanged: `requireRolle()` / `requireRecht()`; CSRF, `e()`, `audit()`. Router `kino/index.php` (`Seite` enum + alias map).

## Affected files / areas

| Area | Path | Note |
|---|---|---|
| Shell | `kino/includes/header.php`, `footer.php` | `$panelAktiv`, `$inAdminShell` |
| Sub-pages | `kino/pages/admin_*.php` + `controllers/admin_*.php` + `views/admin_*.php` | group-by-group |
| Management | `kino/pages/management.php` + controller/view | Phase 2 |
| Styles | `kino/assets/css/tokens.css`, `components.css` (`ch-*`) | reuse tokens |
| Design ref | `docs/architecture/guidelines/DESIGN_SYSTEM.md` | update catalogue |
| Tests | `dev_and_test/tests/e2e_admin_shell.sh` | keep green |

## Architecture & design (vertical slices)

- Phase 1 (Admin shell → groups): Overview → Catalog → Commerce → People → System → Integrations.
- Phase 2 (Management page) reuses the same shell/visual language.
- No framework/bundler/CDN; `ch-*` + tokens only; no new color literals.
- Route stability: every `?seite=` deep link keeps 200 + markers; renaming needs a legacy alias.

## Risks & open questions

- 21 sub-pages = large scope → slice group by group, gate after each.
- **Open:** KPI cards reuse `admin_statistics.php` data or lighter query?
- **Open:** keep `admin_containers` read-only (yes per Rev. 41).
- **Open:** mobile-first breakpoints for management task surface (tablets first)?
