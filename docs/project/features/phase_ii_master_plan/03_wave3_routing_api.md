# Wave 3 — Routing, API Governance & Error Handling

> Features: F-140 (M, P1), F-143 (S, P1), F-157 (S, P2), F-144 (S, P1),
> F-145 (M, P2), F-160 (S, P2)
> Depends on: Wave 1 (core structure) · Independent of Wave 2

## Slice order

```
S3-A  F-143  unified error boundary (extend existing error_boundary.php)
S3-B  F-157  structured logs + correlation ids (builds on F-143)
S3-C  F-140  route metadata registry (generator from Seite enum)
S3-D  F-144  API v2 + OpenAPI drift gate
S3-E  F-145  legacy {fehler,code} envelope sunset (deprecation headers)
S3-F  F-160  rate-limit policy matrix
```

---

## F-143 — Unified error boundary (partial: exists already)

**Current:** `app/core/http/error_boundary.php` has `correlation_id()` +
`error_boundary_render()` (Phase II S1-007, F-143).

### Remaining atomic steps

1. Add `api_error_boundary(Throwable $e, string $context = 'api'): void` —
   logs with correlation id, emits JSON
   `{"error":{"code":"server_error","message":"...","correlation_id":"<cid>"}}`
   (`Cache-Control: no-store`), never leaks internals.
2. Wrap dispatch: in `app/core/router/dispatch.php` add
   `set_exception_handler(static fn(Throwable $e) => error_boundary_render($e));`
   right before output buffering.
3. Wrap API: in `app/api/index.php` register
   `set_exception_handler(...api_error_boundary...)` after `api_out()` defs.
4. Acceptance: throw a test exception in a scratch page → HTML error page with
   correlation id; in API → JSON error with correlation_id + `X-Correlation-Id`.

---

## F-157 — Structured logs + request ids

### Atomic steps

1. Create `app/core/platform/logger.php`:
   - `log_event(string $level, string $message, array $context = []): void`
     — JSON line via `error_log()`: `{ts, level, correlation_id, route,
     method, ip, message, context}`.
   - Convenience: `log_info()`, `log_warn()`, `log_error()`.
   - Correlation id from `correlation_id()` when loaded (guarded).
2. Use in `error_boundary.php` (replace raw `error_log` lines) and in
   `app/api/index.php` error paths (keep wording, add correlation id).
3. Webhook delivery (`app/includes/webhooks.php`): persist correlation id in
   the retry log detail where the retry log row is written (read file first).
4. Acceptance: a request writes one JSON log line containing correlation_id;
   `jq`-parseable; API + web share id when `X-Correlation-Id` is sent.

---

## F-140 — Route metadata registry

### Atomic steps

1. Create `dev_and_test/tools_dev/generate_route_registry.php`:
   - Requires `app/core/router/seite_enum.php` + `route_metadata.php` +
     `app/core/auth/rbac_map.php`.
   - Emits `app/core/router/route_registry.generated.php` — a pure PHP array:
     `['route' => ['case'=>'Home','title'=>'...','permission'=>null|string]]`.
2. Create `app/core/router/route_registry.php`:
   - `route_registry(): array` (loads generated file, static cache);
   - `route_meta(string $route): ?array`;
   - `route_registry_is_stale(): bool` — compares enum cases vs registry keys.
3. Quality gate: append a check running the generator with `--check`
   (regenerate to tmp + diff) via a small shell/PHP step.
4. Acceptance: generator output contains every Seite case exactly once; the
   check fails when an enum case is added without regenerating.

---

## F-144 — API v2 + OpenAPI drift gate

### Atomic steps

1. Create `app/api/v2_openapi/openapi_v2.yaml` — OpenAPI 3.0.3, English
   descriptions; endpoints mirror the current API (23 endpoints + health);
   envelope `{error:{code,message,correlation_id}}`.
2. Create `dev_and_test/tools_dev/check_api_drift.py`:
   - Parses `app/api/*.php` for routed endpoint names
     (`$endpunkt === 'x'` / `case 'x':` patterns in endpoints_a/b) and
     compares them with the paths/endpoints listed in the YAML.
   - Exit 1 when an endpoint exists in code but not in the spec (or vice
     versa); prints a diff summary.
3. Wire into `quality_gate.sh`:
   `python3 dev_and_test/tools_dev/check_api_drift.py || fail "api_drift"`.
4. Acceptance: gate green; adding a fake endpoint to code turns it red.

---

## F-145 — Legacy envelope sunset (v1 compatibility with deprecation)

### Atomic steps

1. In `app/api/index.php` `api_fehler()`: add
   `header('Deprecation: true')` +
   `header('X-API-Deprecation: legacy fehler/code envelope; migrate to error.message (v2)')`
   (only for legacy fields; body keeps both keys for v1).
2. Version negotiation: `Accept: application/vnd.cinehaus.v2+json` →
   emit ONLY `{error:{code,message,correlation_id}}` (no `fehler`/`code`).
   Default stays v1 body + deprecation headers.
3. Create `app/api/DEPRECATION_NOTES.md` (English, short): timeline, header
   names, migration path.
4. Acceptance: default request carries deprecation header + both keys;
   v2 Accept header yields the new-only envelope.

---

## F-160 — Rate-limit policy matrix

### Atomic steps

1. Create `docs/project/features/phase_ii_master_plan/F-160_rate_limit_matrix.md`:
   | class | limit | window | storage |
   | public pages | 240/min/IP | 1 min | api_access_logs-style table |
   | API (token) | 300/min/IP (existing) | 1 min | api_access_logs |
   | auth login | 5 fails/email/15 min + 20 fails/IP/15 min | existing | login_attempts |
   | admin | 600/min/session | 1 min | audit-based counter |
2. Create `app/core/security/rate_limit.php`:
   - `rate_limit_check(string $class, string $key): array{allowed:bool,retry_after:int}`
     — DB-backed sliding window (reuse existing table patterns); fail-open
     when storage missing (documented).
3. Headers on API responses: `X-RateLimit-Limit`, `X-RateLimit-Remaining`,
   `X-RateLimit-Reset` (in `api_out()`); 429 + `Retry-After` stays.
4. Wire login form path to the documented limits (verify existing
   `login_gesperrt()` matches the matrix; adjust docs if identical).
5. Acceptance: matrix file exists; headers appear; 429 on overflow.
