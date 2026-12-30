# TESTING_AND_QA.md — Test strategy and quality gates (Rev. 54)

> **Status:** implemented · **Source of truth for:** test suites, gates, baselines · 20.12.2026
> Reference: [`../flach/TESTING_AND_QA.md`](../../archive/flach/TESTING_AND_QA.md) · [`CODING_GUIDELINES.md`](CODING_GUIDELINES.md) §9

## 1. Test suites

| Suite | Command | Baseline | Scope |
|---|---|---|---|
| Smoke | `bash dev_and_test/tests/smoke.sh http://localhost:8081` | 47/49 (2 seat-data deviations by design); 42 OK without DB client | Public routes, static assets, seed checks |
| Admin shell | `bash dev_and_test/tests/e2e_admin_shell.sh` | all admin-shell routes 200 | Admin route reachability |
| Core only | `bash dev_and_test/tests/e2e_core_only.sh` | S0 green | Core works with all integrations OFF |
| RBAC matrix | `bash dev_and_test/tests/e2e_rbac.sh` | green | Role/permission matrix |
| API smoke | `php dev_and_test/tests/api_smoke.php "film&id=11"` | 200 | REST endpoint probe |
| Python unit | `python3 -m unittest discover -s dev_and_test/tests` | green | Stack model and executor |

## 2. Quality gates (run before every commit)

```bash
bash dev_and_test/tests/quality_gate.sh   # php -l sweep + bash -n + py_compile + code_audit.py + PHPStan level 5
php -l <file>                             # single-file PHP syntax
bash -n <script>                          # shell syntax
python3 -m py_compile <file>              # Python syntax
python3 dev_and_test/tools_dev/code_audit.py   # style/secret gate, must exit 0
phpcs --standard=phpcs.xml.dist <file>    # optional, if installed
ruff check <file>                         # optional, if installed
```

## 3. Static analysis rules (code_audit.py)

| Rule | Threshold |
|---|---|
| `strict-types` | `declare(strict_types=1);` required in every scanned PHP file |
| `long-line` | maximum 120 columns (baseline-tolerated counts in `code_audit_baseline.txt`) |
| `tabs` | none |
| `sql-interpolation` | no variables inside `query()` strings |
| `eval` | forbidden |
| `secret` | no hardcoded secret-like assignments |
| `todo` | no TODO/FIXME markers |
| `curl-close`, `cbc-encrypt`, `emulate-prepares` | forbidden (Rev. P2 hygiene) |

Baseline: `dev_and_test/tools_dev/code_audit_baseline.txt` tolerates recorded pre-existing findings; only findings ABOVE baseline fail the gate. Regenerate with `python3 dev_and_test/tools_dev/code_audit.py --update-baseline`.

## 4. Test data

- Schema and static seeds: `sudo mariadb -u root < app/sql/cinehausdb.sql` (idempotent).
- Account data: `php dev_and_test/tes_seed/seed_all.php` (one command, all seeders).
- Demo lifecycle: `bash dev_and_test/bin/demo.sh import|reset --yes|seed|status`.
- Fictional credentials: `test_credentials.md` (§1 web accounts, §0 LDAP, §9 Rev. 53 data).

## 5. Adding a test (T-TEST card)

- File naming: `dev_and_test/tests/<type>_<scope>.{sh,php,py}` (e.g. `e2e_rbac.sh`).
- Shell files start with `#!/usr/bin/env bash` plus `set -euo pipefail`.
- Acceptance: the test exits 0; the smoke baseline stays unchanged.
