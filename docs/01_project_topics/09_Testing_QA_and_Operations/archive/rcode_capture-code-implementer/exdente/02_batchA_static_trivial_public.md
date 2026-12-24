# Batch A — Static & Trivial Public Pages (7 files)

## Objective
Split the zero-POST, low-risk public pages; validates the `$renderView` guard on fresh splits.

## Files (boundary = first HTML line; controller = lines above the closing `?>`, view = below)
| Page | Lines | strict | html@ | Edge cases |
|---|---|---|---|---|
| `accessibility` | 35 | no | 6 | static; no logic after markup |
| `imprint` | 57 | no | 6 | static |
| `privacy` | 70 | no | 9 | static |
| `reservation` | 26 | no | 11 | single `pdo()->query` at top |
| `reviews` | 41 | no | 13 | single query at top |
| `seating_chart` | 47 | no | 24 | helper `saal_typ_label()` (L14) moves with controller head; called from view (pure formatter) |
| `screening` | 73 | no | 44 | 2 early `return;` (L16, L41) before markup → guard suppresses view |

## Paths
`kino/pages/<name>.php` (delegator), `kino/controllers/<name>.php`, `kino/views/<name>.php`.

## Verification
- `php -l` all 21 files; phpcs no new findings (baseline compare per page).
- Purity grep clean.
- HTTP smoke: `accessibility, imprint, privacy, reservation, reviews, seating_chart, screening`
  → 200, `<title>` marker, 0 PHP errors; `screening` without `?film=` → expected error path, 0 warnings.
- Python tests + code_audit. Commit `refactor(g802): split batch A …`.
