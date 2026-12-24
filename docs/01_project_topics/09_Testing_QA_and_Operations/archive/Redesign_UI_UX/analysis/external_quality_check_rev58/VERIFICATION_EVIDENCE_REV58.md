# Verification Evidence — Rev. 57 / Rev. 58 (reproducible)

> All commands run from repo root `FULL_CINEMA_MANANAGTSYSTEM/` on 20.12.2026.
> Captured outputs are verbatim from the gate runs.

## 1. Repo audit

```bash
python3 dev_and_test/tools_dev/code_audit.py
# → code_audit: clean – baseline-tolerated.  (exit 0)
```

## 2. PHP structural lint (fallback, host gate for `php -l`)

```bash
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
# → php_lint_fallback: 243 file(s) checked, 0 finding(s) — OK  (exit 0)
```

```bash
php -l <changed files>
# → UNVERIFIED (host gate: php CLI not installed)
```

Fallback tool self-check: `python3 -m py_compile dev_and_test/tools_dev/php_lint_fallback.py`
→ OK. Negative test (deliberately broken sample: unclosed `if:` + unterminated string)
→ correctly reported both findings, exit 1.

## 3. Structural grep audits (Rev. 58 acceptance)

| Check | Command | Captured result |
|---|---|---|
| Management nav has no system/HR routes | `grep -n 'admin_system\|admin_ai\|…\|admin_employees\|admin_containers\|admin_timeline' kino/includes/management_nav.php` | only a comment line (`route admin_timeline redirects here`); **0 entries** |
| Admin nav has migrated routes | `grep -n 'admin_employees\|admin_system\|admin_ai\|admin_knowledge\|admin_api\|admin_nextcloud\|admin_api_view\|admin_webhooks' kino/includes/admin_nav.php` | **8 hits** (lines 34, 37–43) |
| Container-Status residue | `grep -rn 'admin_containers' kino --include='*.php'` | route enum + guard (comment) + deprecated title + view alert + controller/page comments; **zero nav links**; dead widget stubbed |
| Merged schedule markers | `grep -n 'id="kinoplan"\|id="zeitplan"\|_schedule_timeline' kino/views/admin_schedule.php` | hits at lines 80, 232, 246 |
| Reservations filter default | `grep -n 'ch-filterbar\|Alle Reservierungen' kino/views/admin_reservations.php` | hits at lines 17, 18 |
| API frame + endpoint viewer | `grep -n 'ch-api-frame\|ch-api-item' kino/views/admin_api_view.php` | hits (endpoint `<details>`, iframe) |
| Query cache wiring | `grep -n 'query_cache_' kino/controllers/admin_schedule.php` | invalidation line 219; cached list 225; cached timeline 252 |

## 4. Metrics snapshot

| Metric | Value |
|---|---:|
| PHP files / lines (`kino/`) | 243 / 29,497 |
| Routes (enum cases) | 58 |
| DB tables | 45 |
| RBAC map entries | 29 |
| API endpoints (docs) | 16 |
| CSS files / lines | 10 / 1,821 |
| JS files / lines | 10 / 796 |
| Shell routes (`$adminShellRoutes`) | 26 |

## 5. File-size cap check (AGENTS.md §2d, < 350 lines)

`controllers/admin_schedule.php` 323 · `includes/admin_panel_shell.php` 279 ·
`views/admin_schedule.php` 269 · `views/admin_reservations.php` 255 ·
`controllers/admin_reservations.php` 184 · `views/_schedule_timeline.php` 100 ·
`views/admin_api_view.php` 84 · `includes/query_cache.php` 71 ·
`includes/management_nav.php` 57 · `includes/admin_nav.php` 45 — all compliant.

## 6. Not executed (owner runbook)

| Gate | Status | Command |
|---|---|---|
| Real PHP syntax | UNVERIFIED (host gate) | `php -l <changed files>` |
| Browser rendering | UNVERIFIED (host gate) | open `?seite=admin_schedule`, `?seite=admin_reservations`, `?seite=admin_api_view`, `?seite=admin_panel`, `?seite=admin_timeline` |
| E2E suites | UNVERIFIED (host gate) | `bash dev_and_test/tests/e2e_admin_shell.sh` · `bash dev_and_test/tests/e2e_rbac.sh` |
| Smoke baseline | UNVERIFIED (host gate) | dev_and_test smoke runner |
