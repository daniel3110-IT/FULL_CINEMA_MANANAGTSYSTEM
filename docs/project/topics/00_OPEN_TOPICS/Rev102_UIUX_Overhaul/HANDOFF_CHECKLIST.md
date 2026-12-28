# Rev. 102 — HANDOFF_CHECKLIST

> Copy into a fresh chat / next session to resume without re-reading the repo.
> Baseline: after Rev. 102 (UI/UX overhaul, 6 slices implemented).

## What changed (file map)

### New files
| File | Slice | Purpose |
|---|---|---|
| `app/includes/mgmt_nav_categories.php` | 1 | 6-category mega-menu registry + RBAC builder |
| `app/includes/mgmt_meganav.php` | 1 | Tier-2 renderer (native details dropdowns) |
| `app/assets/css/mgmt_nav.css` | 1 | Sticky two-tier nav, layered dark surfaces, sub-tabs, mobile drawer |
| `app/assets/js/mgmt_nav.js` | 1 | Dropdown exclusivity, outside/Escape close, mobile drawer |
| `app/includes/profile_modal.php` | 3 | "Mein Profil" modal shell |
| `app/assets/js/profile_modal.js` | 3 | Modal open/close, tab panes, AJAX form submits |
| `app/assets/css/profile_modal.css` | 3 | Modal styles (920px / 85vh / blur) |
| `app/pages/employee_profile_modal.php` | 3 | AJAX fragment page (no layout) |
| `app/views/employee_profile_modal.php` | 3 | Fragment view: 4 tabs |
| `app/views/profile_modal/_pane_{profil,rollen,zeit,hr}.php` | 3 | Tab panes with collapsible sub-cards |
| `app/views/_filmarchiv_collections.php` | 4 | Film-Kollektionen CRUD partial |
| `app/includes/sim_container_control.php` | 5 | Allowlist executor (proc_open array, no shell) |
| `app/pages/admin_sim_containers_api.php` | 5 | JSON API logs/status (RBAC) |
| `app/assets/js/sim_containers.js` | 5 | Log drawer UX |
| `app/assets/css/sim_containers.css` | 5 | Container cards + log drawer |

### Modified files
- `app/includes/admin_panel_shell.php` — sidebar removed, mega-menu + modal + scripts
- `app/includes/header.php` — cmd palette left, Nextcloud button removed, profile icon removed, "Mein Profil" modal trigger
- `app/includes/management_nav.php` — `employee_profile` and `admin_collections` removed from nav items
- `app/includes/ui_accordion.php` — `$preview` KPI param
- `app/assets/css/mc_components.css` — preview + nested + tile summary styles
- `app/assets/css/management_center.css` — untouched (still used by other shells)
- `app/includes/assets.php` — new CSS files registered last
- `app/index.php` — pre-layout endpoints: modal fragment, sim containers API
- `app/views/management.php` — KPI preview
- `app/views/admin_launcher.php` — collapsible tiles (details)
- `app/views/admin_films_archive.php` — sub-tabs + collections partial include
- `app/controllers/admin_sim_containers.php` — actions + statuses
- `app/views/admin_sim_containers.php` — container cards + log drawer markup

## Resume checklist (live stack)
1. `php -l` on every changed PHP file (no `php` binary in the offline session).
2. Start dev stack (`bash scripts/test_setup.sh --with-demo`, http://localhost:8081);
   to see the Management Center top bar use the admin container (:8098, `CINEHAUS_APP_MODE=admin`)
   or the monolith `all` mode.
3. Verify per `TASKS.md` §Slice 6.
4. Update the open-topics register (`docs/project/topics/.../OPEN_TOPICS_STATUS.md`)
   and the development history (`docs/reference/status_history/development_history.md`)
   with Rev. 102.
5. Known limitations: container actions require Docker CLI reachable from the PHP
   process (dev host LAMP or docker-socket-enabled container); otherwise the
   module shows degraded status badges.
