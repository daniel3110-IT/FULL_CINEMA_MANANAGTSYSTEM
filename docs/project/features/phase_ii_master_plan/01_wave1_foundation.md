# Wave 1 — Governance, Security Gates & Core Folder Architecture

> Features: F-137 (L), F-166 (S), F-153 (S), F-158 (S) · Priority P1
> Depends on: nothing (foundation wave) · Blocks: Waves 2–6

## Slice order (strict)

```
S1-A  F-137a  core/bootstrap.php extraction + architecture map      (additive, zero behaviour change)
S1-B  F-166   single-tenant runtime guard (CI/lint script)        (additive gate)
S1-C  F-153   secret scan CI gate                                 (additive gate)
S1-D  F-158   /health endpoints (Web + API + surfaces)            (new route + API branch)
S1-E  F-137b  app/modules + app/views target conventions          (documentation + safe scaffolding)
```

Each slice ends green: `php -l` clean → `quality_gate.sh` exits 0 →
smoke (`?seite=home` renders) → `STATUS.md` updated.

---

## F-137 — Core / Modules / Views folder architecture

### Target layout (authoritative mapping)

| Path | Purpose | Existing? |
|---|---|---|
| `app/index.php` | Thin front controller: bootstrap + router requires | YES (37 lines) |
| `app/core/bootstrap.php` | Central init: db, integrations, auth, app_mode, i18n, security, session, locale switch | NEW (S1-A) |
| `app/core/db.php` | `pdo()`, `e()`, CSRF, `seite()`, `konfiguration()`, `icon()` | YES |
| `app/core/router/` | `seite_enum.php`, `route_metadata.php`, `dispatch.php` | YES |
| `app/core/auth/` | `session.php`, `identity.php`, `rbac_map.php`, `route_guard.php` | YES |
| `app/core/http/` | `json_envelope.php`, `error_boundary.php`, + `health_check.php` (F-158), + `request.php`/`response.php` (S1-A) | PARTIAL |
| `app/core/i18n/i18n.php` | `__t()`, locale | YES |
| `app/core/ui/` | **Designated UI kit path**: `ch_table`, `ch_form`, `ch_modal`, `ch_toast`, `ch_skeleton`, `page_anatomy`, `shell/` | YES (keep name; referenced by 100+ views) |
| `app/core/security/security.php` | `sec_heads_anwenden()` | YES |
| `app/modules/` | Extension-module registry (`module_registry.php`, `route_map.php`, `<module>/module.json`) | YES |
| `app/views/` | Flat page-view templates per route | YES |
| `app/controllers/` | Route controllers | YES |
| `app/pages/` | Route entry stubs / JSON endpoints | YES |
| `app/includes/` | Legacy shims (delegate to `core/`) + shared services | YES |
| `app/api/` | REST API v1 (`index.php`, `endpoints_a.php`, `endpoints_b.php`, `openapi.yaml`) | YES |

**Decision D-F137-01:** `app/core/ui/` IS the designated UI kit path. A rename
to `core/ui-kit/` would touch 100+ view `require_once` lines with zero
functional value; documented here instead (plan deviation flag).

**Autoloading rule (no Composer):** plain `require_once` with `__DIR__`
relative paths. New shared helpers go to `app/core/<area>/`; new feature
logic goes to `app/modules/<module>/` with a `module.json` contract; page
output stays in `app/views/`; route entry files in `app/pages/` stay thin.

### S1-A atomic steps

1. Create `app/core/bootstrap.php`:
   - requires: `db.php` (app root shim), `includes/integrations.php`,
     `includes/auth.php`, `includes/app_mode.php`, `includes/i18n.php`,
     `includes/security.php`
   - `sec_heads_anwenden();` + `session_start_secure();`
   - `?sprache=` PRG redirect block (moved verbatim from `index.php`)
2. Rewrite `app/index.php` to: require `core/bootstrap.php`, then
   `core/router/seite_enum.php`, `core/router/route_metadata.php`,
   `core/router/dispatch.php` (docblock updated, ≤40 lines total).
3. Create `app/core/http/request.php` — `request_method()`,
   `request_header(string $name): string`, `request_is_json(): bool`.
4. Create `app/core/http/response.php` — `json_response(int $code, array $data): never`,
   `json_problem(int $code, string $code, string $message, array $extra = []): never`.
5. Verify: `php -l` on all four files; `quality_gate.sh`; smoke home page.

### Acceptance
- `app/index.php` ≤ 40 lines; zero behaviour change (home, admin_panel, api 200).
- New helpers exist and are `declare(strict_types=1);` + English.

---

## F-166 — Single-tenant runtime guard

**Goal:** policy check that fails CI when any multi-tenant pattern enters `app/`.

### Atomic steps

1. Create `dev_and_test/tools_dev/guard_single_tenant.py` (stdlib only):
   - Scope: `app/**/*.php`, `app/**/*.js`, `app/sql/*.sql`, `app/api/*.yaml`.
   - Banned regexes (case-insensitive):
     - `\btenant_id\b`, `\bmandant\w*`
     - `tenant[_ ]?resolver`, `resolveTenant`, `getTenant`, `setTenant`
     - `TenantMiddleware`, `MultiTenant`, `multi[-_ ]?tenant`
   - `ALLOW` list (empty initially); exit 0 clean / 1 on findings with
     `path:line [rule] detail` output.
2. Append to `dev_and_test/tests/quality_gate.sh` after the `code_audit.py`
   block: `python3 dev_and_test/tools_dev/guard_single_tenant.py || fail "single_tenant_guard"`.
3. Verify: run script → exit 0; plant a temp violation → exit 1; remove it.

### Acceptance
- Gate green on current tree; catches `tenant_id` in any `app/` file.

---

## F-153 — Secret scan CI gate

### Atomic steps

1. Create `dev_and_test/tools_dev/secret_scan.py` (stdlib only):
   - Scans: `app/`, `dev_and_test/`, `scripts/`, `docs/`, root `*.yml`,
     root `*.md` (excluding `test_credentials.md` fictional data),
     `.env.example` files (placeholders allowed).
   - Patterns: AWS `AKIA[0-9A-Z]{16}`, GitHub `ghp_[A-Za-z0-9]{36}`,
     Slack `xox[baprs]-`, OpenAI `sk-[A-Za-z0-9]{20,}`,
     `BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY`,
     generic `password|secret|api_key = '<literal >=6 chars>'` minus
     allowlist (`REPLACE|changeme|example|placeholder|getenv|${...}`).
   - Also verifies `.gitignore` contains `.env`.
2. Append to `quality_gate.sh`:
   `python3 dev_and_test/tools_dev/secret_scan.py || fail "secret_scan"`.
3. Create `docs/guides/setup/pre_commit_secret_scan.md` — how a human
   enables the local `.git/hooks/pre-commit` calling the scanner (human
   action; the AI never writes git hooks itself).
4. Verify: clean run exits 0; planted fake key exits 1.

### Acceptance
- Gate green; detection works; `.env` guard verified.

---

## F-158 — Health endpoints standard

### Contract

```
GET /?seite=health                      (web surfaces, per app-mode allowlist)
GET /api/index.php?endpunkt=health      (API, no token)
200 {"status":"ok|degraded|error","service":"web|api","mode":"<app-mode>",
     "checks":{"db":true|false,"php":true},"version":"1",
     "timestamp":"<ISO-8601>","correlation_id":"<cid>"}
503 when db=false; Cache-Control: no-store.
```

### Atomic steps

1. Create `app/core/http/health_check.php`:
   - `health_db_ok(): bool` — own PDO connect w/ `ATTR_TIMEOUT => 1`,
     `SELECT 1`; never calls `pdo()` (avoids its HTML `exit`).
   - `health_snapshot(string $service): array` — payload above; `mode` from
     `app_modus()` when available; `correlation_id()` when available.
2. Create `app/pages/health.php` — pure JSON, `ob_end_clean()` loop,
   `Content-Type: application/json; charset=utf-8`,
   `X-Content-Type-Options: nosniff`, no layout, no auth.
3. `app/core/router/seite_enum.php`: add `case Health = 'health';`.
4. `app/core/router/route_metadata.php`: add title `Health – CINEHAUS`.
5. `app/core/router/dispatch.php`: early JSON branch before layout:
   `if ($gueltig && $roh === 'health') { include $appRoot . '/pages/health.php'; exit; }`.
6. `app/includes/app_mode.php`: add `'health'` to `$public`, `$pos`,
   `$kioskDisplay`, `$control` lists and the `'admin'` extras array
   (`'api'` mode stays `[]` — API health lives in `app/api/index.php`).
7. `app/api/index.php`: before the lockout/auth section add an
   unauthenticated health branch (`endpunkt === 'health'` or
   `PATH_INFO` `/health`) → `require_once ../core/http/health_check.php`,
   emit snapshot, exit.
8. Verify: `curl -s "http://localhost:8081/?seite=health" | jq .status` →
   `"ok"`; `curl -s "http://localhost:8081/api/index.php?endpunkt=health"`.

### Acceptance
- Both endpoints answer JSON 200 (503 if DB down), no auth, no layout.

---

## S1-E — F-137b conventions (documentation groundwork)

- `app/core/README.md`: folder map + autoload rules (short, English).
- `app/modules/` — existing registry documented as the canonical module home.
- `app/views/` — flat views stay; per-surface subfolders only for NEW pages.
- No file moves in this wave beyond S1-A.

