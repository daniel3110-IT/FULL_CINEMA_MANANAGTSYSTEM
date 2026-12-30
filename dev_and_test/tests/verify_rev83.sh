#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — Rev. 83 AUTOMATED VERIFICATION SWEEP (one command)
#
# Runs ALL Rev. 83 gates and prints PASS/FAIL per gate:
#   static : unittest (test_rev83_*.py) · code_audit.py · php_lint_fallback.py
#            · py_compile (new python) · bash -n (new scripts) · YAML checks
#   optional (auto-skipped when tool/stack is absent):
#            php -l · docker compose config (dev + apps) · route smoke ·
#            internal-API health smoke (needs exported CINEHAUS_SERVICE_TOKEN)
# Skip switches: SKIP_DOCKER=1 · SKIP_HTTP=1 · SKIP_PHP=1
# =============================================================================
set -uo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$REPO_ROOT" || exit 1

PASS=0
FAIL=0

run_gate() {  # $1 = label, rest = command
    local label="$1"
    shift
    if "$@" >/dev/null 2>&1; then
        printf '  [PASS] %s\n' "$label"
        PASS=$((PASS + 1))
    else
        printf '  [FAIL] %s  ->  %s\n' "$label" "$*"
        FAIL=$((FAIL + 1))
    fi
}
skip() { printf '  [SKIP] %s (%s)\n' "$1" "$2"; }

echo "== Rev. 83 verification sweep =="

# --- static gates -------------------------------------------------------------
run_gate "unittest test_rev83_*.py" python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'
run_gate "code_audit.py" python3 dev_and_test/tools_dev/code_audit.py
run_gate "php_lint_fallback.py app" python3 dev_and_test/tools_dev/php_lint_fallback.py app
run_gate "py_compile new python" python3 -m py_compile \
    dev_and_test/tools_dev/cinehaus_control_gui.py dev_and_test/tests/test_rev83_static.py
for f in dev_and_test/docker_containers/bin/db-dml-grants.sh \
         dev_and_test/docker_containers/initdb/15_app_user_dml_only.sh \
         dev_and_test/docker_containers/erpdb-init/10_invoiceninja_db.sh \
         dev_and_test/tests/verify_rev83.sh \
         dev_and_test/bin/rev83_setup.sh \
         scripts/prod_5container_preflight.sh; do
    if [ -f "$f" ]; then
        run_gate "bash -n $f" bash -n "$f"
    fi
done
run_gate "yaml checks (dev apps + prod apps + internal contract)" python3 -c \
    "import yaml; [yaml.safe_load(open(f)) for f in ('dev_and_test/docker_containers/docker-compose.yml','docker-compose.prod.apps.yml','docs/05_openapi/cinehaus-internal-api-v1.yaml')]"

# --- optional: php lint -------------------------------------------------------
if [ "${SKIP_PHP:-0}" = "1" ]; then
    skip "php -l" "SKIP_PHP=1"
elif command -v php >/dev/null 2>&1; then
    run_gate "php -l touched Rev. 83 files" bash -c 'for f in app/includes/app_mode.php app/includes/data_gateway.php app/includes/catalog_gateway.php app/includes/booking_gateway.php app/includes/member_gateway.php app/includes/admin_gateway.php app/includes/weather.php app/api/internal.php dev_and_test/tes_seed/ensure_webadmin.php dev_and_test/tes_seed/erp_sync.php app/controllers/faq.php app/controllers/admin_erp_sync.php app/controllers/admin_shifts.php app/controllers/admin_setup.php app/index.php app/includes/auth.php; do php -l "$f" >/dev/null || exit 1; done'
else
    skip "php -l" "php CLI absent"
fi

# --- optional: docker compose config -----------------------------------------
if [ "${SKIP_DOCKER:-0}" = "1" ] || ! command -v docker >/dev/null 2>&1; then
    skip "docker compose config" "docker absent or SKIP_DOCKER=1"
elif docker ps --format '{{.Names}}' 2>/dev/null | grep -qx 'cinehaus-db'; then
    run_gate "compose config (dev incl. merged apps)" bash -c 'cd dev_and_test/docker_containers && docker compose config >/dev/null'
else
    skip "docker compose config" "dev stack not running"
fi

# --- optional: http smokes ----------------------------------------------------
if [ "${SKIP_HTTP:-0}" = "1" ]; then
    skip "http smokes" "SKIP_HTTP=1"
elif curl -fsS -o /dev/null --max-time 3 'http://127.0.0.1:8081/?seite=home' 2>/dev/null; then
    run_gate "route smoke (home + faq)" bash -c 'curl -fsS -o /dev/null "http://127.0.0.1:8081/?seite=home" && curl -fsS -o /dev/null "http://127.0.0.1:8081/?seite=faq"'
    TOK="${CINEHAUS_SERVICE_TOKEN:-}"
    if [ -n "$TOK" ]; then
        run_gate "internal api health" bash -c "curl -fsS -H 'X-Service-Token: $TOK' 'http://127.0.0.1:8081/api/internal.php?pfad=internal/v1/health' | grep -q '\"ok\"'"
    else
        skip "internal api health" "CINEHAUS_SERVICE_TOKEN not exported"
    fi
else
    skip "http smokes" "app not reachable on 127.0.0.1:8081"
fi

echo "-- summary: PASS=$PASS FAIL=$FAIL --"
[ "$FAIL" -eq 0 ]
