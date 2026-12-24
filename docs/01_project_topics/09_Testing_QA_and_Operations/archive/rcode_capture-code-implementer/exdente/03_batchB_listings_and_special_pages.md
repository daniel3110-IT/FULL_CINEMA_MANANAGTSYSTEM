# Batch B — Public Listings, Specials & First Controller-Only Pages (7 files)

## Objective
Split helper-driven read-only listings and the first controller-only page (`logout`).

## Files
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `snacks` | 79 | no | 24 | data via `includes/snacks.php` helpers at top; `snack_groessen_text()` formatter stays callable from view |
| `specials` | 79 | no | 16 | `specials_*` helpers at top; `saison_badge()` formatter |
| `deals` | 118 | no | 22 | `saison_badge()`, `mitglied_rabatt_prozent()` (read-only helpers, allowed) |
| `combo` | 106 | no | 40 | 2 queries at top |
| `news` | 166 | **yes** | 65 | **MANUAL**: detail branch renders article + `return` (L78); list query (L82-88) after markup; `PDOException` catch echoes + `return` (L97); function `news_feld()` (L32) → controller. Refactor: controller sets `$newsModus='detail'`/`'liste'`; 404 & catch return early (guard); view: `if ($newsModus === 'detail')` article `else` list + RSS aside |
| `admin_api_view` | 49 | yes | 20 | guard `requireRolle('mgmt')` + pure iframe markup; keeps `$inAdminShell` h1 condition |
| `logout` | 20 | yes | — | **controller-only** (POST+CSRF, `session_destroy`, `umleitung` exits); pre-layout include per `index.php` |

## Paths
`kino/pages|controllers|views/<name>.php`; `pages/logout.php` = delegator requiring controller only.

## Verification
- `php -l`; phpcs no new findings; purity grep (admin_api_view view has no guard).
- HTTP smoke: `snacks, specials, deals, combo, news` → 200 + `<title>` + 0 PHP errors;
  `news?news=999999` → 404 error block only (no list markup, no warnings);
  `admin_api_view` as admin → 200 + `ch-panel-layout`, as guest → 403;
  `logout` GET → redirect to home (302/200), POST w/ CSRF → session destroyed.
- Python tests + code_audit. Commit `refactor(g802): split batch B …`.
