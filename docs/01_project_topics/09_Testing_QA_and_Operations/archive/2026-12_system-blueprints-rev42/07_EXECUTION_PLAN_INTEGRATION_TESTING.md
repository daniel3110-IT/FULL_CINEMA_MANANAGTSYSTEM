# 07_EXECUTION_PLAN_INTEGRATION_TESTING.md — Test gates & probe fix (Rev. 42)

> **Status:** execution plan · **Priority: P1** (probe bug + missing admin shell test) · **Date:** 14.12.2026
> **Executor:** Qwen4 35B A3B / DeepSeek V4.1 Flash 1017 / Qwen 3.6 Plus
> **Findings:** F-INF-04, new test coverage gaps

## 1. Fix Control Center probe bug (F-INF-04)

**Evidence:** `logs/web_20261214_193339.log` line 3865: `[run] (cd probe && h t t p : / / 1 2 7 . 0 . 0 . 1 : 1 2 3 4 ...)` → `command not found: h` → `rc=127`.

**Root cause:** A URL string is being iterated character-by-character and passed as a shell command. Also a leftover `cd probe` directory change from an old LM-Studio probe path.

**Target:** `tools/cinehaus_control_gui.py`

### 1.1 Find the bug

Search for:
- `cd probe` string
- A for-loop iterating over a URL string: `for c in url:` or similar
- Any code that constructs a shell command from a URL without proper quoting

### 1.2 Fix

Replace the faulty probe section with a proper HTTP call:

```python
import urllib.request
try:
    urllib.request.urlopen('http://127.0.0.1:1234/v1/models', timeout=5)
    lmstudio_ok = True
except Exception:
    lmstudio_ok = False
```

Remove any `cd probe` path changes.

**Verification:** After fix, "Start All" in the GUI returns rc=0, not 127.

## 2. Create `tests/e2e_admin_shell.sh` (NEW FILE)

**Target:** `tests/e2e_admin_shell.sh`

**Purpose:** Verify every admin-shell route returns 200 with panel markup and no TypeError.

**Content (shell script, bash-compatible):**
```bash
#!/usr/bin/env bash
# CINEHAUS E2E: Admin panel shell routes (Rev. 42)
# Runs against a live web instance.
set -u
BASE="${1:-http://localhost:8081}"
PASS=0; FAIL=0

pruefe() {
    local name="$1" url="$2" erwartet="$3" marker="${4:-}"
    local status
    status=$(curl -s -o /tmp/e2e_shell_tmp -w '%{http_code}' --max-time 10 "$url" || echo "000")
    local ok=1
    [ "$status" = "$erwartet" ] || ok=0
    if [ -n "$marker" ] && ! grep -q "$marker" /tmp/e2e_shell_tmp; then ok=0; fi
    if [ "$ok" -eq 1 ]; then PASS=$((PASS+1)); printf 'OK      %-40s (%s)\n' "$name" "$status"
    else FAIL=$((FAIL+1)); printf 'FEHLER  %-40s (Status %s, erwartet %s)\n' "$name" "$status" "$erwartet"
    fi
}

# All shell routes (from index.php $adminShellRoutes)
ROUTES="admin_films admin_schedule admin_specials admin_reservations admin_vouchers admin_receipts admin_snacks admin_employees admin_users admin_guestbook admin_news admin_system admin_ai admin_knowledge admin_api admin_nextcloud admin_api_view"

for route in $ROUTES; do
    pruefe "shell: $route" "$BASE/index.php?seite=$route" "200" "ch-panel-layout"
done

# Verify NO TypeError
pruefe "no TypeError in admin_films" "$BASE/index.php?seite=admin_films" "200" "TypeError" && { echo "WARN: TypeError found in admin_films output"; FAIL=$((FAIL-1)); PASS=$((PASS-1)); } || true

echo "=== Admin Shell E2E: $PASS passed, $FAIL failed ==="
[ "$FAIL" -eq 0 ]
```

**Make executable:** `chmod +x tests/e2e_admin_shell.sh`

**Run:** `bash tests/e2e_admin_shell.sh http://localhost:8081`

**Expected:** 17/17 passed (all routes return 200 with `ch-panel-layout` marker).

## 3. Extend smoke.sh baseline (if needed)

The existing `tests/smoke.sh` covers public routes. After all fixes, re-run and verify baseline remains ≥47/49. The 2 known deviations (seat data) must NOT be "fixed" without client decision.

## 4. CI workflow (from blueprint template)

**Source:** `docs/blueprint/templates/ci.yml`

Adapt for this project:
```yaml
name: CINEHAUS CI
on: [push, pull_request]
jobs:
  lint:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - name: PHP syntax
        run: find kino/ -name '*.php' -exec php -l {} \;
      - name: Shell syntax
        run: find tests/ docker/ -name '*.sh' -exec bash -n {} \;
      - name: Python syntax
        run: find tools/ tests/ simulations/ -name '*.py' -exec python3 -m py_compile {} \;
      - name: Code audit
        run: python3 tools/code_audit.py
  e2e:
    needs: lint
    runs-on: ubuntu-latest
    services:
      mariadb:
        image: mariadb:11
        env:
          MARIADB_ROOT_PASSWORD: test
          MARIADB_DATABASE: cinodamenDB
          MARIADB_USER: cinehaus_app
          MARIADB_PASSWORD: test
    steps:
      - uses: actions/checkout@v4
      - name: Import schema
        run: mariadb -h 127.0.0.1 -u root -ptest cinodamenDB < kino/sql/cinehausdb.sql
      - name: Run smoke tests
        run: bash tests/smoke.sh http://localhost
```

## 5. Verification checklist

- [ ] Control Center "Start All" → rc=0 (not 127)
- [ ] `bash tests/e2e_admin_shell.sh http://localhost:8081` → 17/17 passed
- [ ] `bash tests/smoke.sh http://localhost:8081` → ≥47/49
- [ ] `bash tests/e2e_core_only.sh` → green
- [ ] `bash tests/e2e_rbac.sh` → green

## 6. Rollback

- Probe fix: `git checkout -- tools/cinehaus_control_gui.py`
- Test file: `rm tests/e2e_admin_shell.sh` (no production impact)
