# 08_IMPLEMENTATION_SEQUENCE_AND_VERIFICATION_PROTOCOL.md — Safe execution order (Rev. 42)

> **Status:** execution plan · **Priority: P0** (governs ALL implementation) · **Date:** 14.12.2026

## 1. Git branching & checkpoint strategy

### 1.1 Branch
```bash
git checkout -b rev42/remediation
```

### 1.2 Checkpoint tags (one per execution file)
After each file's changes are applied and verified:
```bash
git tag -a rev42/m1-docker-fix -m "M1: Docker dev stack fixed"
git tag -a rev42/m2-prod-infra -m "M2: Prod infrastructure"
git tag -a rev42/m3-backend-routing -m "M3: Backend routing P0 fixes"
git tag -a rev42/m4-api-contracts -m "M4: API contract sync"
git tag -a rev42/m5-frontend-arch -m "M5: Frontend architecture"
git tag -a rev42/m6-ui-ux -m "M6: UI/UX layout restoration"
git tag -a rev42/m7-testing -m "M7: Integration testing"
```

### 1.3 Commit convention
```
fix: <finding-id> <short description>
  e.g. fix: F-COD-01 assign $panelAktiv in index.php
```

## 2. Strict execution order (dependency chain)

| Phase | File | Must pass before next | Why blocking |
|---|---|---|---|
| **M1** | `01_FIX_DOCKER_CONTAINERS_STACK_EXECUTION.md` | Smoke test + seed_all | No DB = nothing works |
| **M2** | `02_EXECUTION_PLAN_INFRASTRUCTURE_PROD_HOST.md` | DB connects on prod compose | Prod parity |
| **M3** | `03_EXECUTION_PLAN_BACKEND_CORE_ROUTING.md` | All 17 admin routes return 200 | Fatal TypeError blocks all admin |
| **M4** | `04_EXECUTION_PLAN_API_CONTRACTS.md` | OpenAPI sync clean | API consumers depend on it |
| **M5** | `05_EXECUTION_PLAN_FRONTEND_ARCHITECTURE.md` | KPI readable, no token violations | Broken UI blocks acceptance |
| **M6** | `06_EXECUTION_PLAN_UI_UX_LAYOUT_RESTORATION.md` | All Rev.38 §3 checks pass | Full UX acceptance |
| **M7** | `07_EXECUTION_PLAN_INTEGRATION_TESTING.md` | All e2e tests green | Release gate |

**Do NOT skip phases.** M3 depends on M1 (DB must work before testing admin routes). M6 depends on M5 (CSS tokens must be fixed before testing contrast).

## 3. Health gates between phases

After each phase, run:

| Gate | Command | Pass criteria |
|---|---|---|
| Syntax | `php -l kino/index.php` (all touched files) | exit 0 |
| Audit | `python3 tools/code_audit.py` | exit 0 |
| Smoke | `bash tests/smoke.sh http://localhost:8081` | ≥47/49 |
| Core-only | `bash tests/e2e_core_only.sh` | exit 0 |
| RBAC | `bash tests/e2e_rbac.sh` | exit 0 |
| Admin shell | `bash tests/e2e_admin_shell.sh http://localhost:8081` | 17/17 (after M3+) |

## 4. Rollback protocol

### 4.1 Per-phase rollback
```bash
git checkout rev42/m2-prod-infra  # rollback to before M3
# OR
git checkout main  # rollback everything
```

### 4.2 Data safety rules
- **NEVER** run `docker compose down -v` without explicit user confirmation (destroys all data)
- **NEVER** modify SQL schema without `IF NOT EXISTS` guards
- **NEVER** delete seed data without backup
- All DB changes are idempotent (rev 42 guarantee)

### 4.3 Partial rollback
If a single file causes issues:
```bash
git checkout HEAD -- kino/index.php
git commit -m "revert: F-COD-01 fix (causes X issue)"
```

## 5. Zero-downtime rules

- Apply changes to a branch, merge only after all gates pass
- Dev stack: `docker compose down` → apply → `docker compose up -d`
- Prod: changes must work with existing data (idempotent migrations)
- No changes to booking/payment flows during active operation

## 6. Implementation model handoff instructions

Each execution file (01–09) is designed for atomic execution by:
- **Qwen4 35B A3B** (primary implementation)
- **DeepSeek V4.1 Flash 1017** (review/verification)
- **Qwen 3.6 Plus** (final integration)

**Rules for implementation models:**
1. Read the referenced finding ID from `00_MASTER_SYSTEM_ARCHITECTURE.md` §3 first
2. Read ONLY the target file(s) specified in the execution file
3. Apply the minimal diff (no rewrites)
4. Run the verification commands
5. Report: files changed + verification result (≤3 lines per AGENT.md §3)
6. If verification fails twice: STOP and report failing line + cause
