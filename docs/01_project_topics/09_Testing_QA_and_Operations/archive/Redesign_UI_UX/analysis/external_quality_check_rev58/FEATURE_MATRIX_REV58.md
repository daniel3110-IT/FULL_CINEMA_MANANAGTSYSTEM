# Feature & Route Matrix — Rev. 58 Snapshot (20.12.2026)

> Status legend: **DONE** (implemented + static-verified) · **DONE\*** (implemented,
> runtime gate pending) · **DEPRECATED** · **REDIRECT** · **PRE-EXISTING**.

## 1. Admin-Interface routes (`admin_nav.php` ownership)

| Route | Nav group | Status | Note |
|---|---|---|---|
| `admin_panel` | Start | DONE\* | Dashboard + command palette (Rev. 48/57) |
| `admin_users` | Benutzerverwaltung | DONE\* | Promote removed; "Kunde löschen" added (Rev. 57) |
| `admin_employees` | Benutzerverwaltung | DONE\* | Moved from Management (Rev. 58) |
| `admin_system` | System & Einstellungen | DONE\* | Moved from Management (Rev. 58) |
| `admin_ai` | System & Einstellungen | DONE\* | Moved (Rev. 58) |
| `admin_knowledge` | System & Einstellungen | DONE\* | Moved (Rev. 58) |
| `admin_api` | System & Einstellungen | DONE\* | Moved (Rev. 58) |
| `admin_nextcloud` | System & Einstellungen | DONE\* | Moved (Rev. 58) |
| `admin_api_view` | System & Einstellungen | DONE\* | Redesigned: full-height frame + endpoint viewer (Rev. 58) |
| `admin_webhooks` | System & Einstellungen | DONE\* | Moved (Rev. 58) |
| `admin_containers` | — | **DEPRECATED** | No nav entry; route kept + warning (Rev. 58) |

## 2. Management-Interface routes (`management_nav.php` ownership)

| Route | Nav group | Status | Note |
|---|---|---|---|
| `management` | Start | DONE\* | Shell landing dashboard (Rev. 57) |
| `admin_pos` | Start | DONE\* | Standalone POS window, new tab (Rev. 48.6) |
| `admin_statistics` | Auswertung | DONE\* | Dedicated page (Rev. 57) |
| `admin_films` | Programmierung | DONE\* | Operational |
| `admin_films_archiv` | Programmierung | DONE\* | Operational |
| `admin_schedule` | Programmierung | DONE\* | **Merged** Kinoplan + Zeitplan, edit mode, filters (Rev. 58) |
| `admin_timeline` | — | **REDIRECT** | → `admin_schedule&ansicht=zeitplan#zeitplan` (Rev. 58) |
| `admin_specials` | Programmierung | DONE\* | Operational |
| `admin_reservations` | Vertrieb & Kasse | DONE\* | Flat list + filters + pagination (Rev. 58) |
| `admin_vouchers` | Vertrieb & Kasse | DONE\* | Operational |
| `admin_snacks` | Vertrieb & Kasse | DONE\* | Operational |
| `admin_receipts` | Vertrieb & Kasse | DONE\* | Operational |
| `admin_pricing_rules` | Vertrieb & Kasse | DONE\* | Rev. 53 |
| `admin_loyalty` | Vertrieb & Kasse | DONE\* | Rev. 53 |
| `admin_scan` | Vertrieb & Kasse | DONE\* | Rev. 54 |
| `admin_guestbook` | Inhalte & Community | DONE\* | Operational |
| `admin_news` | Inhalte & Community | DONE\* | Operational |
| `admin_gallery` | Inhalte & Community | DONE\* | Rev. 48 M1 |

## 3. Routes outside panel nav/shell (pre-existing)

| Route | Status | Note |
|---|---|---|
| `admin_shifts` | PRE-EXISTING | Rev. 56; not in shell/nav |
| `admin_analytics` | PRE-EXISTING | Rev. 55; not in shell/nav |
| `admin_forecasting` | PRE-EXISTING | Rev. 55; not in shell/nav |
| `admin_tenant` | PRE-EXISTING | Rev. 56; not in shell/nav |
| public routes (`program`, `news`, `gallery`, …) | DONE | Rev. 57 news split-screen |

## 4. Cross-cutting features

| Feature | Status | Evidence |
|---|---|---|
| Full-width panel layout | DONE | header rule + `ch-container--full`/`--panel` |
| News split-screen (news \| RSS) | DONE | `.ch-news-split` (Rev. 57) |
| RSS stale-cache + 4 s timeout | DONE | `includes/rss.php` (Rev. 57) |
| Asset cache-busting `?v=filemtime` | DONE | header/footer (Rev. 57) |
| Query cache + invalidation | DONE | `includes/query_cache.php` (Rev. 58) |
| Panel HTML `no-store` | DONE | `index.php` (Rev. 58) |
| Edit-mode conflict check | DONE | `controllers/admin_schedule.php` (Rev. 58) |
| Multi-hall badges | DONE | view `admin_schedule.php` (Rev. 58) |
| Automated PHP structural lint | DONE | `dev_and_test/tools_dev/php_lint_fallback.py` (Rev. 57 follow-up) |
| Real `php -l` / E2E / browser | UNVERIFIED | host gate |
