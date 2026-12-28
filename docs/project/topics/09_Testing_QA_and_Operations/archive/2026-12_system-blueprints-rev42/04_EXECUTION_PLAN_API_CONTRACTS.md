# 04_EXECUTION_PLAN_API_CONTRACTS.md — API contract sync & gates (Rev. 42)

> **Status:** execution plan · **Priority: P2** · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus

## 1. OpenAPI v1 sync check

**Target:** `kino/api/index.php` (routes) vs `kino/api/openapi.yaml` (spec) vs `docs/reference/openapi/cinehaus-api-v2.yaml` (v2 target)

**Problem:** The API has grown to 20+ handlers through Rev. 24–31. The `openapi.yaml` must match the actual endpoints.

**Verification command:**
```bash
# Count actual route handlers in api/index.php
grep -c "case '" kino/api/index.php
# Count paths in openapi.yaml
grep -c "^  /" kino/api/openapi.yaml
# They must match
```

**Action:** If counts differ, update `openapi.yaml` to match `index.php`. Add any missing endpoints with their parameters, request/response schemas, and auth requirements.

## 2. Error envelope consistency

**Rule:** All API endpoints MUST return the standard envelope:
```json
{"ok": true/false, "data": ..., "error": "..."}
```

**Verification:**
```bash
bash tests/api_smoke.php "film&id=11"  # should return valid JSON envelope
```

Any endpoint that returns a raw string, HTML, or a different JSON structure is a defect.

## 3. Contract gate (for code_audit.py extension)

Add a check to `tools/code_audit.py`:
- Parse `kino/api/openapi.yaml` for all `paths`
- Parse `kino/api/index.php` for all route cases
- Report missing/inconsistent endpoints

## 4. v2 spec stays target-only

`docs/reference/openapi/cinehaus-api-v2.yaml` is a future target (`2.0.0-dev`). It is NOT implemented yet. Do NOT modify it as part of v1 fixes. Any changes to v2 must be tagged as such.

## 5. Verification checklist

- [ ] `openapi.yaml` path count matches `api/index.php` route count
- [ ] `bash tests/api_smoke.php "film&id=11"` returns valid JSON envelope
- [ ] `bash tests/api_smoke.php "benutzer"` returns 401 without token, 200 with token
- [ ] `code_audit.py` includes API contract check (new)
- [ ] v2 spec unchanged

## 6. Rollback

`git checkout -- kino/api/openapi.yaml`
