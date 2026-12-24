# PROGRESS_STATE — G8-02 Phase 3 Execution

> Resume instructions: check the table below, then continue with the first batch whose
> status is not `DONE`. Tooling lives in `/tmp/g802_*.py` (recreate from `09_verification_and_reporting.md`
> if missing). Backups: `/tmp/g802_backup_<batch>.tar.gz`.

| Step | Status | Notes |
|---|---|---|
| Plan files 00–09 | DONE | created 15.12.2026 |
| Tooling (split/smoke/phpcs/purity) | DONE | `/tmp/g802_{split,smoke,phpcs_check,purity}.py` |
| Batch 0 — pilot hardening | DONE | guard fix 6 pilots, archive genre precompute, admin_films fetchAll purity, contract doc, `tests/e2e_g802_guards.sh`; lint 18/18, phpcs OK, purity CLEAN, guards 5/5, smoke 11/11, audit clean |
| Batch A — 7 static/trivial public | DONE | commit 764ac3c · lint 21/21 · phpcs OK · purity CLEAN · smoke OK · audit clean |
| Batch B — 7 listings + logout | DONE | commit 4e2c1dc · news manual refactor ($newsModus; 404/catch guarded) · admin_api_view manual (inline `$inAdminShell`) · logout controller-only · lint OK · phpcs OK · purity CLEAN · smoke 9/9 · guards 5/5 |
| Batch C — 6 public forms/booking | DONE | commit 251d527 · reservation_ticket cursor → fetchAll; admin_receipts shell-boundary manual · lint 18/18 · phpcs OK · purity CLEAN · smoke 8/8 + POST write_review OK |
| Batch D — 7 admin read-only/light | DONE | commit 37a23a2 · admin_panel widget ob-capture; shell-boundary helper for guestbook/users/reservations · lint 21/21 · phpcs OK · purity CLEAN · smoke 14/14 |
| Batch E — 6 admin CRUD + partial | DONE | commit 762dd36 · shell splitter for all 6; admin_api `$webhookHinweis`; `_snack_form_fields` → `kino/views/` (git mv) · lint 19/19 · phpcs OK · purity CLEAN · smoke 13/13 |
| Batch F — 4 complex public/integration | DONE | commit 9e1bd20 · account extractions (numbers/kundenNummerAnzeige/mitgliedStatus/mitgliedOk/mitgliedFehler); chat_endpoint controller-only · lint 11/11 · phpcs OK · purity CLEAN · smoke 8/9 (1 spec expectation error: guest=403) |
| Batch G — 4 complex admin | DONE | commits 7f3479c, a900716, d499b81, 31ec664 · employees: `$rollenKatalog`/`$rollenJeNutzer`; knowledge: `$gespeichertFlag`/`$indexiertAnzahl`/`$geloeschtFlag`; ai: `$gespeichertFlag`/`$playgroundPrompt`; system: `$secStatus`+`$gespeichertFlag` · lint 12/12 · phpcs OK · purity CLEAN · smoke 12/12 |
| Final verification | DONE | unittest 32/33 (pre-existing `test_sql_seeds` failure) · code_audit clean · guards 5/5 · smoke.sh 50 OK/0 Fehler · e2e_rbac PASS=26 FAIL=0 GRÜN · phpcs pages+controllers+views: 0 errors / 328 findings (= baseline) |
| Final report | DONE | `FINAL_COMPLETION_REPORT.md` written |

## Batch log

### Batch 0 (15.12.2026) — DONE
- Files: `kino/pages|controllers|views/{home,program,archive,film,seats,admin_films}.php`,
  `docs/02_architecture_and_design/10_frontend_backend_contract.md`, `tests/e2e_g802_guards.sh`.
- Findings fixed: pilot early-return regression (film/seats 400/404 rendered view with
  undefined vars); `views/archive.php` DB helper call; `views/admin_films.php` PDO cursor
  `->fetch` loop (controller now `fetchAll`).
- Gate: php -l 18/18 OK · phpcs no new findings (baseline sums unchanged) ·
  purity CLEAN · guards 5/5 · smoke 11/11 · code_audit clean ·
  unittest 32/33 (1 PRE-EXISTING failure `test_sql_seeds` — unrelated seed generator, files untouched).
- Backup: `/tmp/g802_backup_0/`. Commit: see `git log` (message `fix(g802): harden pilot split…`).

### Batch A (15.12.2026) — DONE — commit 764ac3c
- accessibility, imprint, privacy, reservation, reviews, seating_chart, screening.
- Clean head-cuts; non-strict pages kept without `declare(strict_types=1)`; screening
  early-returns (L16/L41) guarded by `$renderView`.

### Batch B (15.12.2026) — DONE — commit 4e2c1dc
- snacks, specials, deals, combo, admin_api_view, logout (controller-only), news (manual).
- news: `$newsModus` state ('detail' | 'liste'); 404 + PDOException return early; RSS aside
  only in list mode; view indentation adjusted to satisfy phpcs (2 findings = baseline).
- admin_api_view: inline `$inAdminShell` view-control block kept in view.

### Batch C (15.12.2026) — DONE — commit 251d527
- write_review, register, login, vouchers, reservation_ticket, admin_receipts.
- reservation_ticket: DB cursor `$filmeRes->fetch` loop replaced by controller `fetchAll`
  into `$filmeOptionen`; view uses `foreach`.
- POST smoke: write_review CSRF submit → success alert, 0 PHP errors.

### Batch D (15.12.2026) — DONE — commit 37a23a2
- admin_panel, admin_timeline, admin_statistics, admin_containers, admin_guestbook,
  admin_users, admin_reservations.
- admin_panel: Docker widget (`includes/docker_status_widget.php`) rendered in controller
  via `ob_start()` → `$dockerWidgetHtml`; view only echoes it.
- Shell-boundary helper (`/tmp/g802_split_shell.py`) for `<?php if (empty($inAdminShell))`.

### Batch E (15.12.2026) — DONE — commit 762dd36
- admin_schedule, admin_snacks, admin_vouchers, admin_specials, admin_news, admin_api;
  `_snack_form_fields.php` moved `pages/` → `views/` (git mv; include path unchanged).
- admin_api: `$webhookHinweis = isset($_GET['webhook'])` precomputed in controller.

### Batch F (15.12.2026) — DONE — commit 9e1bd20
- account, management, admin_nextcloud, chat_endpoint (controller-only, JSON contract intact).
- account: `numbers.php` require + `kunden_nummer_fuer()` (lazy write) + `mitglied_status()`
  moved to controller; `$_GET` flags → `$mitgliedOk`/`$mitgliedFehler`.

### Batch G (15.12.2026) — DONE — commits 7f3479c / a900716 / d499b81 / 31ec664
- admin_employees: `$rollenKatalog` + `$rollenJeNutzer` map precomputed (no DB helper in view).
- admin_knowledge: `$gespeichertFlag`, `$indexiertAnzahl`, `$geloeschtFlag`.
- admin_ai: `$gespeichertFlag`, `$playgroundPrompt`.
- admin_system: `security.php`/`sec_status()` moved to controller; `$gespeichertFlag`.

## Final verification (15.12.2026)
- php -l: all touched files OK (no errors).
- phpcs (pages+controllers+views): 0 errors, 328 findings = baseline (329 CSV rows incl. header).
- View purity: CLEAN (no pdo/query/fetch/require-includes/curl/csrf_verify/request access).
- `tests/e2e_g802_guards.sh`: 5 OK, 0 FAIL.
- `tests/smoke.sh`: 50 OK, 0 Fehler.
- `tests/e2e_rbac.sh`: PASS=26 FAIL=0, "RBAC matrix GRÜN".
- Python unittest: 33 tests, 32 pass — 1 PRE-EXISTING failure `test_sql_seeds::test_generated_accounts_sql_matches_except_hash_salts`
  (unrelated SQL-seed generator; files untouched by this work).
- `tools/code_audit.py`: clean.

## Resume notes
- Recreate tools from `09_verification_and_reporting.md` if `/tmp/g802_*.py` are missing.
- Smoke needs a valid screening id: `docker exec cinehaus-web php -r '…'` (see batch commands).
- View purity gate must be CLEAN before every commit.
- PHP container suites (run 15.12.2026 via `docker cp tests cinehaus-web:/tmp/tests`):
  - `tests/checkout_chain_test.php` → **CHECKOUT-KETTE GRÜN** (7× OK: Beleg, Buchungsnr.,
    Rechnungsnr., Zahlung, Rechnung, PDF, Mail-Outbox).
  - `tests/ki_mock_test.php` → 8/9 OK; 1 FAIL is a **config precondition**:
    `comfyui_provider` is `auto` in the dev DB, test expects `none`
    (set `comfyui_provider=none` in Konfiguration to make it green — unrelated to G8-02).
  - `tests/api_smoke.php` (symlinked `/tmp/apitest/kino` → `/var/www/html`):
    `health` → `{"status":"ok","version":"v1"}`; `filme` → JSON film list. API contract intact.
