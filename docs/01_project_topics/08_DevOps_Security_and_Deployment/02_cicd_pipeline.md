# CI/CD Pipeline & Quality Gates

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Senior DevOps Engineer

## Executive Summary
CINEHAUS has no cloud CI by design; the pipeline is a local gate suite run via bash/python.
Every change must pass static gates (code audit, PHP lint fallback, unit tests) and dynamic
gates (quality gate script, idempotent schema, GUI self-check, container health).

## 1. Gate Overview
```mermaid
flowchart LR
    A[Change] --> B[code_audit.py]
    B --> C[php_lint_fallback.py kino]
    C --> D[unit tests dev_and_test/tests]
    D --> E[quality_gate.sh]
    E --> F[schema re-import]
    F --> G[GUI --self-check]
    G --> H{all green?}
    H -->|yes| I[hand-over / commit manually]
    H -->|no| J[fix + repeat]
```

## 2. Commands (Rev. 59–61 runner)
```bash
bash dev_and_test/tests/verify_rev59_61.sh            # all gates + container checks
SKIP_DOCKER=1 SKIP_DB=1 bash dev_and_test/tests/verify_rev59_61.sh   # static only
```
Runner steps: `code_audit.py` → `php_lint_fallback.py kino` →
`unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py'` →
`cinehaus_control_gui.py --self-check` → `quality_gate.sh` → `mariadb import` →
`docker compose --profile sim up -d --build pos-simulator` → health/card/cash curl checks.

## 3. Additional Gates outside the runner
| Gate | Command |
|---|---|
| Full test discovery | `python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py'` |
| Smoke (server) | `bash dev_and_test/tests/smoke.sh http://localhost:8081` |
| RBAC matrix | `bash dev_and_test/tests/e2e_rbac.sh` |
| Core-only gate | `bash dev_and_test/tests/e2e_core_only.sh` |
| PHP syntax per file | `php -l <file>` (host gate; else `php_lint_fallback.py`) |

## 4. Host-Gate Honesty Rule
If a binary is missing (e.g. php CLI) or the shell is unavailable, the run is recorded as
`UNVERIFIED (host gate: …)` — never claimed as passed. All Rev. 59–61 gates are currently
**UNVERIFIED** (shell outage); see
[`04_VERIFICATION_EVIDENCE_REV59-61.md`](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/04_VERIFICATION_EVIDENCE_REV59-61.md).

## 5. Release Handover
- Production stays AI-free; handover via checksummed package (`app/` + root compose/Dockerfile).
- `dev_and_test/` + `services/` excluded; no Git operations by AI (manual by owner).
- Rollback: keep previous handover package; schema is idempotent and additive only.

## Cross-References
- [Infrastructure](./01_infrastructure_and_containers.md) · [Testing strategy](../09_Testing_QA_and_Operations/01_testing_strategy.md)
- [QA release checklist](../09_Testing_QA_and_Operations/02_qa_release_checklist.md)
