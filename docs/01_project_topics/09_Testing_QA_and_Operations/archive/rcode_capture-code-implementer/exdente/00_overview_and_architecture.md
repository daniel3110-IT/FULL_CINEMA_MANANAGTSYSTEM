# G8-02 Phase 3 — Full Controller/View Split: Overview & Architecture

> Pre-plan basis: `/tmp/g802_host.txt` (environment/verification context) + approved
> audit roadmap (Batches 0, A–G). Generated 15.12.2026. Execute files 01→09 in order.
> State tracking: `PROGRESS_STATE.md`. Final report: `FINAL_COMPLETION_REPORT.md`.

## 1. Objective & Scope
Split the remaining **42 files** in `kino/pages/` into Controller (logic/state) + View
(pure presentation), following the 6 pilot pages (`home`, `program`, `archive`, `film`,
`seats`, `admin_films`). **Zero behavior change**: routes (`enum Seite`), legacy aliases,
guards, RBAC, admin-shell embedding, JSON contracts and URLs stay identical.
Project root: `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem`
Stack: PHP 8.5 + MariaDB 11.4, no framework/Composer/build step. "Type safety" =
`declare(strict_types=1)` (where originally present) + explicit casts + PSR-12 (`phpcs.xml.dist`).

## 2. Target pattern (extracted from pilots)
- `kino/pages/<name>.php` — thin delegator.
- `kino/controllers/<name>.php` — flat, snake_case, same basename. Guards, validation,
  CSRF, PDO, POST handling, redirects, side effects, view-variable prep.
- `kino/views/<name>.php` — flat. Docblock header + markup; loops/conditions/escaping only.

### 2.1 Guard convention (fixes latent pilot early-return defect)
Controller sets `$renderView = true;` as its LAST statement on the success path.
Early exits (`return;` after 400/404 echo) leave it unset → view is skipped.
Delegator template:
```php
<?php

/**
 * Page "<name>" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: kino/controllers/<name>.php · Ausgabe: kino/views/<name>.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/<name>.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/<name>.php';
}
```
Controller-only pages (`logout`, `chat_endpoint`): delegator requires only the controller.
`chat_endpoint` keeps `exit` semantics and reads `$roh` from front-controller scope.

### 2.2 strict_types preservation rule (regression-critical)
`declare(strict_types=1)` is per-file. 15 of 42 pages are NON-strict (coercive calls).
For those, controller AND view get **no** declare; strict pages keep it in both.
Non-strict: `_snack_form_fields, accessibility, combo, deals, imprint, privacy,
reservation, reservation_ticket, reviews, screening, seating_chart, snacks, specials,
vouchers, write_review`.

### 2.3 View purity gate
Forbidden in `kino/views/`: `pdo()`, `db()`, `->prepare(`, `->query(`, `->exec(`,
`->fetch`, `curl_`, `require`/`include` of `includes/`, `csrf_verify`, `requireRolle/Recht`,
`$_POST/$_GET/$_SESSION/$_SERVER/$_FILES`, `header(`, `umleitung(`, `file_put_contents`,
`exit`, top-level `return;`.
Allowed (pilot precedent, read-only helpers): `e()`, `__t()`, `icon()`, `seite()`,
`csrf_token()`, `hat_rolle()`/`benutzer()`/`ist_personal()` (visibility only),
config accessors `konfiguration()`/`ki_config()`/`gutschein_varianten()`,
formatting helpers (`poster_pfad()`, `saison_badge()`, `snack_groessen_text()`,
`secret_maskieren()`, `saal_farbchip()`), view partials `include __DIR__ . '/_*.php'`.
Side-effectful helpers (e.g. `kunden_nummer_fuer()` lazy generation) MUST run in the controller.
Rationale: admin forms read config 15–30× per page; precomputing all would balloon the diff.
Documented in `10_frontend_backend_contract.md` (Batch 0).

## 3. Environment & verification tooling (from pre-plan g802_host.txt)
VS Code runs in a Flatpak sandbox → host tools via `flatpak-spawn --host`:
- `flatpak-spawn --host php -l <file>` (PHP 8.5.4)
- `flatpak-spawn --host phpcs --standard=phpcs.xml.dist --report=csv <files>`
- App: `http://localhost:8081` (`cinehaus-web` + `cinehaus-db` healthy)
- Admin smoke login: `admin@cinehaus.local` / `Admin#2026!` (CSRF form flow)
- Python 3.14 in sandbox: `python3 -m unittest discover -s tests -p 'test_*.py'` (27 tests),
  `python3 tools/code_audit.py` (CI gate).
- phpcs baseline: `/tmp/g802_phpcs_baseline.csv` (329 findings pre-split). Gate = per page:
  findings(controller)+findings(view)+findings(page) ≤ findings(original page). NO global reformat.

## 4. Batches (detail files 01–08)
| Batch | Plan file | Files |
|---|---|---|
| 0 | 01_batch0_pilot_hardening.md | 6 pilots guard fix + archive purity + contract doc |
| A | 02_batchA_static_trivial_public.md | accessibility, imprint, privacy, reservation, reviews, seating_chart, screening |
| B | 03_batchB_listings_and_special_pages.md | snacks, specials, deals, combo, news, admin_api_view, logout |
| C | 04_batchC_public_forms_booking.md | write_review, register, login, vouchers, reservation_ticket, admin_receipts |
| D | 05_batchD_admin_readonly_light.md | admin_panel, admin_timeline, admin_statistics, admin_containers, admin_guestbook, admin_users, admin_reservations |
| E | 06_batchE_admin_crud.md | admin_schedule, admin_snacks (+_snack_form_fields), admin_vouchers, admin_specials, admin_news, admin_api |
| F | 07_batchF_complex_public_integration.md | account, management, admin_nextcloud, chat_endpoint |
| G | 08_batchG_complex_admin.md | admin_employees, admin_knowledge, admin_ai, admin_system |

## 5. Per-batch gate (all must pass before commit)
1. `php -l` on every created/changed file (host).
2. phpcs per-file finding count ≤ baseline (no new findings).
3. View purity grep (§2.3) over all `kino/views/`.
4. HTTP smoke: every touched route → expected status, `<title>` marker, zero
   `Fatal error|Uncaught|Warning:|Deprecated:`; guest + admin session; negative paths
   (invalid IDs → 400/404 without warnings).
5. `python3 -m unittest discover -s tests -p 'test_*.py'` + `python3 tools/code_audit.py`.
6. Milestones (0, C, E, G): `tests/smoke.sh`, `tests/e2e_rbac.sh`, `tests/checkout_chain_test.php`.
7. Backup tar of touched originals to `/tmp/g802_backup_<batch>.tar.gz`; git commit
   (only touched files; unrelated dirty working-tree files are NOT committed).
8. Update `PROGRESS_STATE.md` (checkpoint after every batch).

## 6. Risks & mitigations
- Early-return semantics → guard convention (§2.1) + negative-path smoke.
- strict_types coercion changes → §2.2 preservation rule.
- Admin shell double-buffering / `$inAdminShell` h1 contract → keep conditional h1 verbatim.
- Interleaved logic (8 files) → explicit extractions specified per batch file.
- Side-effect integrations (LDAP/Nextcloud/LLM/Docker) → verbatim moves, integrations OFF default.
- Dirty git tree (175 files, branch master) → commit ONLY batch-touched paths.
