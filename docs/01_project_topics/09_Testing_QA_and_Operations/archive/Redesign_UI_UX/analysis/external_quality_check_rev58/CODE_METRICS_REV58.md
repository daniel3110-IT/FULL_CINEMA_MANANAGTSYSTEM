# Code Metrics — Rev. 58 Snapshot (20.12.2026)

> Measured on 20.12.2026 via Python/shell on `FULL_CINEMA_MANANAGTSYSTEM`.

## Totals

| Metric | Value |
|---|---:|
| PHP files (`kino/`) | 243 |
| PHP lines (`kino/`) | 29,497 |
| Routes (`Seite` enum cases) | 58 |
| DB tables (`cinehausdb.sql`) | 45 |
| RBAC page→permission entries (`seiten_recht_map`) | 29 |
| API endpoints (interactive docs) | 16 |
| CSS files / lines | 10 / 1,821 |
| JS files / lines | 10 / 796 |
| Markdown files (`docs/`) | 412 |
| Shell routes (`$adminShellRoutes` items) | 26 |

## Touched file sizes (Rev. 58)

| File | Lines |
|---|---:|
| `kino/controllers/admin_schedule.php` | 323 |
| `kino/includes/admin_panel_shell.php` | 279 |
| `kino/views/admin_schedule.php` | 269 |
| `kino/views/admin_reservations.php` | 255 |
| `kino/controllers/admin_reservations.php` | 184 |
| `kino/views/_schedule_timeline.php` (new) | 100 |
| `kino/views/admin_api_view.php` | 84 |
| `kino/includes/query_cache.php` (new) | 71 |
| `kino/includes/management_nav.php` | 57 |
| `kino/includes/admin_nav.php` | 45 |

All touched files are below the 350-line cap (AGENTS.md §2d).

## Gate snapshot

| Gate | Result |
|---|---|
| `python3 dev_and_test/tools_dev/code_audit.py` | exit 0 — "clean – baseline-tolerated" |
| `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` | 243 files, 0 findings — exit 0 |
| `php -l` (changed files) | UNVERIFIED (host gate: php CLI not installed) |

## Notes on the numbers

- The route enum includes 4 chat endpoints (`chat_status`, `chat_send`,
  `chat_vorschlaege`, `chat_kontakt`) that bypass the page layout.
- `seiten_recht_map` retains 29 entries; the `admin_containers` entry stays for
  route-guard compatibility although the page is deprecated (no nav entry).
- The `docs/` tree (412 Markdown files) includes the archive; this package adds
  10 files.
