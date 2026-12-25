#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — Rev. 84 AUTOMATED VERIFICATION SWEEP (one command)
#
#   static   : unittest (test_rev84_*.py + test_rev83_*.py baseline + full tree)
#              · code_audit.py · php_lint_fallback.py app · py_compile · bash -n
#              · YAML (ci + internal contract) · JSON (registry + manifest)
#   optional (auto-skipped when tool/stack is absent):
#              php -l sweep · docker compose config · HTTP route smoke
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

echo "== Rev. 84 verification sweep =="

run_gate "unittest test_rev84_*.py" python3 -m unittest discover -s dev_and_test/tests -p 'test_rev84_*.py'
run_gate "unittest test_rev83_*.py (baseline)" python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'
run_gate "full unittest discover" python3 -m unittest discover -s dev_and_test/tests
run_gate "code_audit.py" python3 dev_and_test/tools_dev/code_audit.py
run_gate "php_lint_fallback.py app" python3 dev_and_test/tools_dev/php_lint_fallback.py app
run_gate "py_compile rev84 tests" python3 -m py_compile \
    dev_and_test/tests/test_rev84_brand.py dev_and_test/tests/test_rev84_gastronomy.py \
    dev_and_test/tests/test_rev84_bar.py dev_and_test/tests/test_rev84_payroll.py \
    dev_and_test/tests/test_rev84_modes.py dev_and_test/tests/test_rev84_ai_rbac.py
for f in dev_and_test/tests/verify_rev84.sh dev_and_test/tests/verify_rev83.sh \
         dev_and_test/tests/quality_gate.sh; do
    run_gate "bash -n ${f##*/}" bash -n "$f"
done
run_gate "yaml checks (ci + internal contract)" python3 -c \
    "import yaml; yaml.safe_load(open('.github/workflows/ci.yml')); yaml.safe_load(open('docs/05_openapi/cinehaus-internal-api-v1.yaml'))"
run_gate "json checks (stack_registry + seed_manifest)" python3 -c \
    "import json; json.load(open('dev_and_test/tools_dev/stack_registry.json')); json.load(open('database/seeds/dev_test/seed_manifest.json'))"

if [ "${SKIP_PHP:-0}" != "1" ] && command -v php >/dev/null 2>&1; then
    run_gate "php -l sweep (app)" bash -c "find app -name '*.php' -print0 | xargs -0 -n1 php -l"
else
    skip "php -l (SKIP_PHP=1 or no PHP CLI)" "operator step on the Dev host"
fi

if [ "${SKIP_DOCKER:-0}" != "1" ] && command -v docker >/dev/null 2>&1; then
    run_gate "docker compose config (dev)" bash -c "cd dev_and_test/docker_containers && docker compose config >/dev/null"
else
    skip "docker compose config (docker absent or SKIP_DOCKER=1)" "operator step"
fi

if [ "${SKIP_HTTP:-0}" != "1" ] && command -v curl >/dev/null 2>&1 \
    && curl -fsS -o /dev/null "http://localhost:8081/?seite=home" 2>/dev/null; then
    run_gate "route smoke (home + gastronomie + bar)" bash -c \
        "for p in home gastronomie bar; do curl -fsS -o /dev/null \"http://localhost:8081/?seite=\$p\" || exit 1; done"
else
    skip "http smokes (SKIP_HTTP=1 or stack not running)" "operator: bash dev_and_test/tests/smoke.sh"
fi

echo "-- summary: PASS=${PASS} FAIL=${FAIL} --"
[ "$FAIL" -eq 0 ]
