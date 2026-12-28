# Planning Doc: Classic Admin Panel (`admin_panel`) — Rev. 25

> Client request from `Neu_Kunde_Anfforderung.txt`: "classic external admin page
> with classic link-page navigation … migrate all existing admin functions into
> one panel, better structuring of the admin area."

## Research (summary)

Proven pattern of classic administration panels (phpMyAdmin, Webmin, cPanel,
Plesk legacy):
1. **Persistent left link column**, grouped by domains (sales, catalog,
   system …) — users find functions without searching in < 2 seconds.
2. **Right content area** context-aware; start page = KPI tiles.
3. **Clear context switch** website ↔ administration (always-visible toggle).
4. No framework lock-in: delivered as a normal server page + minimal CSS/JS.

## Implementation (deliberately lean, risk-free)

- **No risky rewrite** of the 15 existing `admin_*` pages; instead
  central aggregation: new page `app/pages/admin_panel.php`
  (route `?seite=admin_panel`, mgmt-only) in the classic two-column layout.
- Left column: complete group-based navigation of ALL functions
  (incl. new: screening schedule, admin panel start). Right column:
  real-time quick search (filters the links) + live KPI cards (customers, admins,
  bookings/revenue 7 days, active films/specials).
- **Website↔admin toggle**: the public nav gets the link "Admin panel" for mgmt,
  every admin page gets the toggle "← Back to website".
- Structure support additionally via the existing grouped NAV (header) + this panel start page.

## Acceptance

1. `?seite=admin_panel` reachable only for role mgmt (requireRolle).
2. All admin_* functions reachable from one click.
3. Cards show plausible live values; search field filters links without page reload.

## Rev. 41 update — full-width panel, bottom bar removed

- The separate grouped admin bar (`ch-adminnav` in `includes/header.php`) is
  gone; `includes/admin_nav.php` is the single navigation source used by
  `pages/admin_panel.php` (all admin functions, incl. employees, Nextcloud,
  API view, and the dev-only `admin_containers`).
- `admin_panel` uses `ch-container--full` and fills the viewport below the top
  navigation (sticky left nav, full-height grid). The container status page is
  strictly read-only; container control stays CLI/Control Center.
- Removed: `admin_docker`, `admin_ldap`, System → "Simulationen".

4. `php -l` clean; no external assets/libraries used.

## Rev. 38 update — Admin-Subpage Embedding & Docker Status Widget

- **PHP-Include-based SPA embedding:** All `admin_*` sub-pages (except `admin_panel`,
  `admin_containers`, `admin_timeline`, `admin_statistics`) are now rendered inside
  the Verwaltungspanel shell via `app/includes/admin_panel_shell.php`.
  The left navigation persists; only the right content area switches dynamically.
  Sub-page `<h1 class="ch-title">` elements are stripped from the embedded content
  (the panel shell provides its own title via `titel_für_panel()`).
- **Docker Simulation status widget:** A real-time status card for the Docker
  Simulations-Testumgebung is displayed on the Verwaltungspanel dashboard (when
  `KINO_DEBUG=1`). It shows running/stopped counts, an expandable detail table,
  and a link to the full `admin_containers` standalone view. Uses the existing
  `DockerProxyClient->containers()` read-only endpoint.
- **Full viewport fill:** `.ch-container--full` now uses a flexbox column layout
  with `min-height: calc(100dvh - var(--ch-header-h, 4rem))`. The panel grid
  uses `flex: 1 1 auto` and a reduced `min-height: calc(100dvh - 8rem)`. A new
  `.ch-panel-content` class ensures correct grid expansion.
- **Header expansion:** `ch-container--full` is applied to all embedded admin
  routes (`admin_films`, `admin_schedule`, `admin_specials`, `admin_reservations`,
  `admin_vouchers`, `admin_receipts`, `admin_snacks`, `admin_employees`,
  `admin_users`, `admin_guestbook`, `admin_news`, `admin_system`, `admin_ai`,
  `admin_knowledge`, `admin_api`, `admin_nextcloud`, `admin_api_view`).