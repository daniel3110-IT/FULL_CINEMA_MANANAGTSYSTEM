# Rev. 102 — TASKS (Slice Tracker)

> Status legend: `[x]` implemented & statically verified · `[ ]` open (needs live stack).

## Slice 1 — Two-tier navigation, sidebar removed
- [x] Sidebar markup removed from `app/includes/admin_panel_shell.php` (full-width content)
- [x] 6-category module mega-menu (`includes/mgmt_nav_categories.php`, `includes/mgmt_meganav.php`)
- [x] RBAC-filtered categories mirroring the former sidebar rules
- [x] Command palette data derived from mega-menu; trigger moved left of Tier 1
- [x] Nextcloud standalone header button removed
- [x] Sticky Tier-1/Tier-2, layered dark surfaces, mobile drawer (`assets/css/mgmt_nav.css`, `assets/js/mgmt_nav.js`)
- [x] `assets.php` registers the new stylesheets last

## Slice 2 — Two-level accordion system
- [x] `mc_accordion_start()` KPI preview param (shown only collapsed)
- [x] Management Center KPI card preview (live data)
- [x] Launcher tiles = individually collapsible `<details data-mc-acc>` (localStorage-persisted)
- [x] Global "Alle aufklappen / Alle zuklappen" toolbar kept (shell)
- [x] Nested (level-2) accordion CSS

## Slice 3 — "Mein Profil" modal
- [x] Single entry: user dropdown "Mein Profil" → modal (nav entry + header icon removed)
- [x] Modal shell (920px / 85vh, backdrop blur, ESC, outside-click, focus return)
- [x] AJAX fragment endpoint `?seite=employee_profile&modal=1` (same controller/validation)
- [x] 4 tabs with collapsible sub-cards (`views/profile_modal/_pane_*.php`)
- [x] AJAX form submits inside modal (server-side validation preserved; no-JS fallback = full page)

## Slice 4 — Filmarchiv merge
- [x] `admin_collections` removed from navigation (route still functional)
- [x] Sub-tabs "Alle Filme" | "Film-Kollektionen" in Filmarchiv
- [x] Collections CRUD extracted to `views/_filmarchiv_collections.php` (unchanged aktions)

## Slice 5 — Simulation & Test Container
- [x] Allowlist executor `includes/sim_container_control.php` (registry keys, action set, proc_open array)
- [x] Controller actions (CSRF + `containers.manage`)
- [x] JSON API `pages/admin_sim_containers_api.php` (logs/status, RBAC fail-closed)
- [x] Collapsible cards: status badge, ports, uptime, Start/Stop/Restart (disabled states)
- [x] Log drawer: 50/200/Alle, Refresh, Auto-Refresh, Auto-Scroll, Copy (`sim_containers.js`)

## Slice 6 — Verification (live stack — operator step)
- [ ] `php -l` on all touched files (terminal offline during this session)
- [ ] Load Management Center: mega-menu renders, no sidebar, active category highlight
- [ ] Reload → accordion state persisted (`localStorage mc-acc:<page>`)
- [ ] "Mein Profil" modal: open, tab switch, AJAX save (contact/password/leave), ESC close
- [ ] Filmarchiv: tab switch, collection create/toggle/delete, film assignment badges
- [ ] Sim containers: status badges, start/stop/restart, logs fetch (+ line selector)
- [ ] Regression: smoke test `bash dev_and_test/tests/smoke.sh http://localhost:8081`

## Known constraints
- Docker CLI must be reachable by the PHP process for container actions
  (otherwise the module degrades to `unknown` status; buttons stay enabled only
  for restart when docker is reachable — status shows a neutral badge).
- `php -l` / browser checks deferred: terminal integration was offline in this session.
