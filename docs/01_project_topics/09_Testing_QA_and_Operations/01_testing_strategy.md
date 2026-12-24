# Testing Strategy

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** QA / Verification Engineer

## Executive Summary
Testing combines shell/curl smoke suites, RBAC E2E matrices, Python `unittest` suites for
tooling/simulator logic, and a static gate (`code_audit.py`, `php_lint_fallback.py`).
All assets live in `dev_and_test/tests/`.

## 1. Test Pyramid

```mermaid
flowchart TB
    E2E["E2E suites (curl/shell): smoke.sh, e2e_core_only.sh, e2e_rbac.sh"]
    INT["Integration: API smoke (api_smoke.php), config_check, DB schema import"]
    UNIT["Unit (unittest): test_stack_model.py, test_pos_payment_simulator.py (10 cases)"]
    STATIC["Static gates: code_audit.py, php_lint_fallback.py"]
    UNIT --> INT --> E2E
    STATIC --> UNIT
```

## 2. Suites & Commands
| Suite | Command |
|---|---|
| One-command gate runner | `bash dev_and_test/tests/verify_rev59_61.sh` |
| Smoke baseline | `bash dev_and_test/tests/smoke.sh http://localhost:8081` |
| Core-only gate S0 | `bash dev_and_test/tests/e2e_core_only.sh` |
| RBAC matrix | `bash dev_and_test/tests/e2e_rbac.sh` (`rbac_matrix.csv`) |
| API smoke | `php dev_and_test/tests/api_smoke.php` |
| Unit tests (Python) | `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py' -v` |
| POS simulator unit | `python3 -m unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py' -v` |
| Static audit | `python3 dev_and_test/tools_dev/code_audit.py` · `python3 dev_and_test/tools_dev/php_lint_fallback.py kino` |
| GUI self-check | `python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check` |

## 3. What Gets Tested (Rev. 59–61 focus)
| Area | Evidence |
|---|---|
| Seat locking | `Sitzsperre` rows appear/clear; `e2e` smoke; manual two-session test |
| POS cash/card | unit tests `test_pos_payment_simulator.py`; curl card/cash in runner; file toggle `--set-pos-bar/karte` |
| RBAC | `rbac_matrix.csv` rows incl. `kasse → admin_pos 200`, `kunde → 403` |
| Schema idempotency | re-import `cinehausdb.sql` twice without errors |
| Receipts/stats | manual smoke: preview, layout controls, filters, cache |
| Simulator container | `/health`, approve/settle curl checks |

## 4. Test Data & Environments
- Dev/Test only: `dev_and_test/credentials/credentials.json`, seed CLIs (`seed_all.php`,
  `seed_personal.php`, `seed_bulk.php`, `seed_synthetic.php`).
- Host gate rule: mark `UNVERIFIED (host gate: …)` when a binary/shell is unavailable.

## Cross-References
- [QA release checklist](./02_qa_release_checklist.md) · [Runbooks](./03_runbooks_and_monitoring.md)
- [Verification evidence](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/04_VERIFICATION_EVIDENCE_REV59-61.md)
