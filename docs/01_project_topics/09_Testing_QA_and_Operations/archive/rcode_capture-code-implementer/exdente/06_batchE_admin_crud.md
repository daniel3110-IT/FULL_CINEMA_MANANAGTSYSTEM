# Batch E — Admin CRUD Cluster (6 routes + 1 partial)

## Objective
Split homogeneous admin CRUD pages following the `admin_films` pilot; relocate the
shared form partial into `kino/views/`.

## Files
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `admin_schedule` | 225 | yes | 141 | shell page; POST CRUD (CSRF 3) |
| `admin_snacks` | 229 | yes | 148 | shell page; POST CRUD; **includes `_snack_form_fields.php` twice (L165, L176)** — path unchanged after partial moves to `kino/views/` (same `__DIR__`) |
| `_snack_form_fields` | 50 | **no** | 10 | **partial, no route** → moved to `kino/views/_snack_form_fields.php` (`git mv`), `kino/pages/_snack_form_fields.php` deleted. No delegator/controller. Docblock updated (path reference). Pure view partial (allowed include in views). |
| `admin_vouchers` | 222 | yes | 118 | shell; POST CRUD; `gutschein_varianten()` helper allowed in view |
| `admin_specials` | 273 | yes | 132 | shell; POST CRUD |
| `admin_news` | 248 | yes | 124 | shell; POST CRUD; page function `news_status()` (L109, pure formatter) moves with controller head, callable from view |
| `admin_api` | 246 | yes | 101 | shell; POST CRUD; **mid-view `isset($_GET['webhook'])` (L111)** → controller precomputes `$webhookHinweis`, view uses it |

## Paths
`kino/pages|controllers|views/<name>.php`; partial → `kino/views/_snack_form_fields.php`.

## Verification
- `php -l` all files incl. partial; phpcs no new findings; purity grep (partial include whitelisted).
- HTTP smoke: admin 200 + `ch-panel-layout` + 0 errors; guest 403; POST round-trip for
  admin_snacks (create→edit→delete on dev DB via CSRF) + admin_vouchers validation path.
- Milestone suites: `tests/smoke.sh`, `tests/e2e_rbac.sh`; Python tests + code_audit.
- Commit `refactor(g802): split batch E …`.
