# Batch D — Admin Read-Only & Light Pages (7 files)

## Objective
Split admin-shell pages (mostly read-only); verify `$inAdminShell` h1 contract & shell embedding.

## Files
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `admin_panel` | 128 | yes | 44 | **MID-VIEW widget include** (L105 `require_once docker_status_widget.php`) → controller pre-renders: `ob_start(); require_once …; $dockerWidgetHtml = ob_get_clean();`; view outputs `<?= $dockerWidgetHtml ?>`. KPI queries top block. NOT shell-embedded (own layout). |
| `admin_timeline` | 154 | yes | 70 | own layout (not shell), 2 queries |
| `admin_statistics` | 262 | yes | 182 | own layout; helper funcs `stat_zahl/stat_euro/stat_summe/stat_svg_*` (L19–154) move with controller head; **verify no `stat_zahl/stat_summe` calls in markup** (SQL helpers); `stat_svg_*` formatters allowed in view |
| `admin_containers` | 145 | yes | 31 | own layout; DockerProxyClient read-only; `exec=6` grep hits are method names, no shell exec |
| `admin_guestbook` | 142 | yes | 55 | shell page; POST moderation (CSRF) |
| `admin_users` | 167 | yes | 59 | shell page; POST role changes (CSRF) |
| `admin_reservations` | 235 | yes | 114 | shell page; read-only listing (no POST/CSRF in source) |

## Paths
`kino/pages|controllers|views/<name>.php`.

## Verification
- `php -l`; phpcs no new findings; purity grep.
- HTTP smoke: admin session 200 + marker (`ch-panel-layout` for shell pages: guestbook,
  users, reservations; own-layout pages: timeline `ch-title`, statistics, containers, panel);
  guest → 403 for all 7; 0 PHP errors/warnings.
- Python tests + code_audit. Commit `refactor(g802): split batch D …`.
