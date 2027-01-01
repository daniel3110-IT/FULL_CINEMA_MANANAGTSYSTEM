# Phase II — Slice Status Register

> Single source of truth for Wave 1–6 execution status.
> Rule: update after every completed slice (≤5 lines per slice report).
> Gate legend: ✅ done & verified · 🟡 in progress · ⬜ open · ⛔ blocked

## Wave 1 — Foundation

| Slice | Feature | Status | Notes |
|---|---|---|---|
| S1-A | F-137a core/bootstrap extraction + request/response helpers | ✅ | `app/core/bootstrap.php`, `app/core/http/{request,response}.php`; `app/index.php` → 18 lines |
| S1-B | F-166 single-tenant guard | ✅ | `dev_and_test/tools_dev/guard_single_tenant.py` wired into `quality_gate.sh`; exit 0 |
| S1-C | F-153 secret scan CI gate | ✅ | `dev_and_test/tools_dev/secret_scan.py` wired into `quality_gate.sh`; exit 0; pre-commit guide `docs/guides/setup/pre_commit_secret_scan.md` |
| S1-D | F-158 health endpoints | ✅ | `?seite=health` (all app modes) + `api/index.php?endpunkt=health`; `app/core/http/health_check.php` |
| S1-E | F-137b conventions doc + core README | ✅ | `app/core/README.md`; architecture map in `01_wave1_foundation.md` |

### Wave 1 slice report (2027-01-01)

```
SLICE: F-137a/F-166/F-153/F-158/F-137b   TIER: T3
GATES: php_lint_fallback ✅ (11 files, 0 findings) · py_compile ✅ · bash -n ✅ ·
       guard_single_tenant ✅ exit 0 · secret_scan ✅ exit 0 ·
       code_audit ⚠ 14 PRE-EXISTING long-line findings in untouched Rev.122 files
       (baseline file predates them; NOT introduced by this change — open item)
       smoke ❌ not runnable here (host has no php/docker — UNVERIFIED runtime)
CHANGED: app/index.php, app/core/bootstrap.php, app/core/http/{health_check,request,response}.php,
       app/pages/health.php, app/core/router/{seite_enum,route_metadata,dispatch}.php,
       app/includes/app_mode.php, app/api/index.php, app/sql/cinehausdb.sql (1 comment),
       dev_and_test/tools_dev/{guard_single_tenant,secret_scan}.py,
       dev_and_test/tests/quality_gate.sh, app/core/README.md,
       docs/project/features/phase_ii_master_plan/* (8 files),
       docs/guides/setup/pre_commit_secret_scan.md, docs/README.md (index row)
VERIFY: python3 dev_and_test/tools_dev/guard_single_tenant.py → clean;
        python3 dev_and_test/tools_dev/secret_scan.py → clean;
        python3 dev_and_test/tools_dev/php_lint_fallback.py <11 files> → 0 findings
REGRESSIONS: none observed (runtime smoke UNVERIFIED — no php/docker on host)
```

**Next slices:** S2-A (F-147 English schema) → S2-B (F-146) → S2-C (F-161).


## Wave 2 — Data

| Slice | Feature | Status | Notes |
|---|---|---|---|
| S2-A | F-147 English schema conversion | ⬜ | next after Wave 1 green |
| S2-B | F-146 migration runner | ⬜ | |
| S2-C | F-161 GDPR toolkit | ⬜ | |

## Wave 3 — Routing & API

| Slice | Feature | Status | Notes |
|---|---|---|---|
| S3-A | F-143 error boundary completion | ⬜ | partial exists (error_boundary.php) |
| S3-B | F-157 structured logs | ⬜ | |
| S3-C | F-140 route metadata registry | ⬜ | |
| S3-D | F-144 API v2 + OpenAPI drift gate | ⬜ | |
| S3-E | F-145 legacy envelope sunset | ⬜ | |
| S3-F | F-160 rate-limit matrix | ⬜ | |

## Wave 4 — Frontend

| Slice | Feature | Status | Notes |
|---|---|---|---|
| S4-A | F-142 token lint gate | ⬜ | |
| S4-B | F-141 UI kit docs | ⬜ | |
| S4-C | F-149 accessibility baseline | ⬜ | |

## Wave 5 — Runtime Platform

| Slice | Feature | Status | Notes |
|---|---|---|---|
| S5-A | F-139 module registry v2 | ⬜ | registry exists; contract+deps open |
| S5-B | F-159 feature flags | ⬜ | |
| S5-C | F-148 i18n v2 coverage | ⬜ | |
| S5-D | F-151 page cache | ⬜ | |
| S5-E | F-150 performance budgets | ⬜ | |
| S5-F | F-154 PHPStan ramp | ⬜ | |

## Wave 6 — Security & Ops

| Slice | Feature | Status | Notes |
|---|---|---|---|
| S6-A | F-152 session hardening | ⬜ | |
| S6-B | F-155 parity checklist | ⬜ | |
| S6-C | F-156 backup/restore drills | ⬜ | |

## Excluded (by constraint)

| Feature | Reason |
|---|---|
| F-138 | Obsolete 350-line debt note — out of scope |
| F-162 … F-165 | Multi-tenancy prohibited (Rev. 57 single-tenant) |
