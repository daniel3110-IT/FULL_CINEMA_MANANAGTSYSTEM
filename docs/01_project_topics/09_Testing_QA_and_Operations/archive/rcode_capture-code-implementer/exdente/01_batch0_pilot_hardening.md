# Batch 0 — Pilot Hardening & Contract Sync

## Objective
Fix the two latent pilot defects BEFORE replicating the pattern 42×, and document the
final conventions. No route/behavior change except the bug fixes themselves.

## Defects (verified in audit)
1. `controllers/film.php` (returns at L24/L36) and `controllers/seats.php` (L36/L56)
   abort early, but `pages/film.php` / `pages/seats.php` still `require` the view →
   undefined-variable warnings + duplicate error markup on 400/404 paths.
2. `views/archive.php` L55 calls DB-reading `archiv_genre_liste()` inside the view.

## Changes (exact paths, relative to project root)
| File | Change |
|---|---|
| `kino/controllers/{home,program,archive,film,seats,admin_films}.php` | append `$renderView = true;` (with comment) as last statement |
| `kino/pages/{home,program,archive,film,seats,admin_films}.php` | wrap view require in `if ($renderView ?? false) { … }` |
| `kino/controllers/archive.php` | add `$genreListe = archiv_genre_liste();` after `$reihen = archiv_reihen();` |
| `kino/views/archive.php` | `foreach (archiv_genre_liste() as $g)` → `foreach ($genreListe as $g)` |
| `docs/02_architecture_and_design/10_frontend_backend_contract.md` | §3: flat layout (matches pilots), `$renderView` guard, helper exception rule, status update (Phase 3) |
| `tests/e2e_g802_guards.sh` (NEW) | negative-path regression: film/seats/news invalid+missing IDs → 400/404, zero PHP warnings, no duplicate markup |

## Edge cases
- `controllers/seats.php` POST path calls `umleitung()` (exits) — guard unaffected.
- `admin_films` controller has no early return; guard added for uniformity.
- Pilot controllers/views keep their existing `declare(strict_types=1)` (all strict).

## Verification
1. `php -l` on all 12 touched PHP files.
2. phpcs: no new findings vs baseline for touched files.
3. Purity grep on `kino/views/` (now incl. archive fix).
4. HTTP: home/program/archive/film?film=1/seats?screening=<valid>/admin_films (admin)
   → 200 + markers; `film?film=abc` → 400, `film?film=999999` → 404,
   `seats?screening=abc` → 400, `seats?screening=999999` → 404 — all WITHOUT warnings
   and WITHOUT the regular view markup appearing after the error block.
5. Python unit tests + code_audit.
6. Commit `fix(g802): harden pilot split with renderView guard + view purity`.
