# Analysis — Admin & Management Interface Refactoring (Rev. 57)

> Status: APPROVED · 20.12.2026 · Author: PLAN MODE (`qwen/qwen3.6-plus`)
> Requirement: `requirement_admin_management_refactoring.md` · Mode: **PLAN MODE**

## 1. Current state & gap analysis

| Area | Current state (with evidence) | Gap to target |
|---|---|---|
| Admin navigation | `kino/includes/admin_nav.php` still carried an "Auswertung" group with `admin_statistics` + `admin_timeline`; `controllers/admin_panel.php` quick links pointed to both | Obsolete links must disappear from the Admin-Interface |
| Admin users | `views/admin_users.php` offered "Zu Admin befördern" (POST `rolle=mgmt`); controller accepted both directions; no customer delete existed | Remove promotion (UI + handler); add customer delete with confirm/CSRF/transaction/audit |
| Management shell | `management.php` rendered its own `ch-panel-layout` + inline sidebar + "Bereiche" card grid; `admin_statistics` / `admin_timeline` rendered outside the panel shell with their own breadcrumb/H1 | One shared shell for both interfaces; no duplicate navigation cards |
| Shell ownership | `admin_panel_shell.php` swapped the sidebar to `management_nav.php` per route key; `management_nav.php` began with an `admin_panel` link | `management` landing + 6 functional areas live in the management nav; admin nav keeps start + users |
| Layout width | `header.php` maintained a manual `$vollBreite` route list; `admin_pricing_rules`, `admin_loyalty`, `admin_webhooks`, `admin_scan`, `admin_statistics`, `admin_timeline` fell back to the centred 1100 px `ch-container` | Every `admin_*` + `management` route uses `ch-container--full` + `ch-container--panel` |
| News page | `views/news.php` floated the RSS aside (`.ch-rss-aside { float:right; width:33% }`) next to the news grid | Proper two-column split (`.ch-news-split`), stacked below 960 px |
| Performance | RSS fetch: 6 s timeout/feed, empty result cached over stale data; no asset cache-busting; session lock held during blocking RSS/LLM work | 4 s timeout, stale-cache fallback + mtime backoff, `?v=filemtime`, `session_write_close()` before blocking I/O |

### Findings

- **F-1** `admin_nav.php` duplicated the reporting entries owned by `management_nav.php` (dual presence).
- **F-2** `controllers/admin_users.php` accepted `rolle=mgmt` from any mgmt user — privilege-escalation path for customer accounts.
- **F-3** `views/management.php` duplicated sidebar navigation in the "Bereiche" card grid (`ch-area-list`), plus a stale footnote referencing a removed docs path.
- **F-4** `header.php` route whitelist drifted from `index.php` shell routes → several panel pages silently rendered narrow.
- **F-5** `rss_news_holen()` overwrote a stale cache with an empty list when all feeds failed.
- **F-6** No cache-busting on `cinehaus.css` / JS assets; PHP session file lock held during feed fetches (up to 6 s × sources).

## 2. Effort, complexity & cost estimation

| Task | Complexity | Estimated effort | Notes |
|---|---|---|---|
| Navigation + quick-link cleanup | Low | ~0.5 h | two files |
| `admin_users` promotion removal + delete | Mid | ~1 h | transaction + FK review (Gutschein CASCADE, Reservierung SET NULL) |
| Shell integration (management/statistics/timeline) | Mid | ~1 h | shell already had the sidebar switch mechanism |
| Management view/controller cleanup | Mid | ~1 h | remove Bereiche + inline layout + dead data |
| Full-width header/CSS fix | Low | ~0.5 h | single condition + one CSS rule |
| News split-screen | Low | ~0.5 h | view + CSS |
| Performance (RSS, assets, session) | Mid | ~1 h | rss.php, header.php, footer.php |

| Dimension | Assessment |
|---|---|
| Overall complexity | Mid |
| Model tier | cheap / mid — High-End: No |
| Cost ceiling | negligible (local models) |
| Risk | Low — no schema changes; server-side gates untouched |

## 3. Technical architecture & affected files

| Layer | Path | Change |
|---|---|---|
| Navigation | `kino/includes/admin_nav.php` | only Start + Benutzerverwaltung (admin_users) |
| Navigation | `kino/includes/management_nav.php` | Start (`management`, `admin_pos`), Auswertung, 4 operational groups, Personalverwaltung, System & Einstellungen |
| Shell | `kino/includes/admin_panel_shell.php` | interface-aware `$panelName`, breadcrumb root, H1 prefix (`titel_für_panel($key, $istMgmt)`), palette placeholder |
| Router | `kino/index.php` | `admin_timeline`, `admin_statistics`, `management` added to `$adminShellRoutes` |
| Layout | `kino/includes/header.php` | `$vollBreite` = every `admin_*` + `management`; `?v=filemtime` CSS |
| Layout | `kino/assets/css/cinehaus.css` | `.ch-rss-aside` float removed; `.ch-container--panel .ch-form { max-width: none; }` |
| Layout | `kino/assets/css/components.css` | `.ch-news-split` grid (2fr/1fr ≥ 960 px; stacked below) |
| Admin users | `kino/controllers/admin_users.php` | `rolle` action demotes only; new `loeschen` action (role check, transaction, audit) |
| Admin users | `kino/views/admin_users.php` | promote form removed; delete form with confirm + CSRF |
| Management | `kino/controllers/management.php` | Bereiche data (`verwaltung_bereiche`, `$zielSeite`, `$seitenRolle`, `$mgmtNavGruppen`) removed |
| Management | `kino/views/management.php` | inline `ch-panel-layout` + sidebar + Bereiche grid removed; `$inAdminShell` guard |
| Statistics / Timeline | `kino/views/admin_statistics.php`, `kino/views/admin_timeline.php` | own topbar/breadcrumb/H1 guarded by `$inAdminShell` |
| News | `kino/views/news.php` | `.ch-news-split` (section news articles / aside RSS) |
| Performance | `kino/includes/rss.php` | stale-cache fallback + mtime backoff, timeout 4 s, `session_write_close()` |
| Performance | `kino/includes/footer.php` | `?v=filemtime` JS; `session_write_close()` before LLM health probe |
| Docs | `docs/01_project_topics/*` | new project folder + hub/status/queue updates |

### Dependencies & constraints

- Route ownership is derived from `managementGruppen` keys in `admin_panel_shell.php` — the single source of truth; do not duplicate keys between both nav files.
- DB: no schema change required. FK review: `Gutschein`, `MitgliedAbo`, `Mitarbeiter`, `MitarbeiterRolle`, `TreuePunkte` → CASCADE; `Reservierung`, `gaestebuch`, `AenderungsLog` → SET NULL; `LoginVersuch` (by Email) and `ChatNachricht.ID_Benutzer` have no FK → explicit cleanup inside the delete transaction.
- Project rules: `e()`, `__t()`, CSRF on every POST, `audit()` on state changes, no external libraries/CDNs.

### Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Sidebar switch breaks a panel page | Low | Mid | ownership map is data-driven; all keys verified against routes |
| `management` route in shell double-renders header | Low | Mid | view chrome wrapped in `if (empty($inAdminShell))` |
| Delete removes linked customer data | Low | Mid | transaction + role check + FK cascades documented; bookings anonymised via SET NULL |
| RSS stale fallback loops on outage | Low | Low | cache mtime touched on fallback (60 min retry backoff) |

## 4. Phased execution plan

| Phase | Steps | Exit condition |
|---|---|---|
| 1 | Admin nav + quick links cleanup | no Auswertung entries in `admin_nav.php` |
| 2 | `admin_users` promote removed, delete added | forms + handler + audit in place |
| 3 | Shell routes (`management`, `admin_statistics`, `admin_timeline`), nav restructure, view guards, Bereiche removal | `?seite=management` renders in shell without cards |
| 4 | Full-width header logic + CSS form override | no narrow panel pages |
| 5 | News split-screen (view + CSS) | `.ch-news-split` rendered |
| 6 | Performance (RSS, cache-busting, session) | code audit clean |
| 7 | Docs sync (project folder, status, queue, hub README) | README tree/link truth-sync |

## 5. Open questions / decisions

- **Decision:** reporting entries (`admin_statistics`, `admin_timeline`) stay real routes and render inside the shared shell with the management sidebar (recorded 20.12.2026).
- **Decision:** Admin-Interface scope = panel start + user/customer management; everything operational/system-related is management-owned (recorded 20.12.2026).
- **Open:** none.
