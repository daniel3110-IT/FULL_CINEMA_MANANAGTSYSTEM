#!/usr/bin/env bash
# ============================================================================
# verify_rev59_61.sh — one-command verification for Rev. 59–61 (slices S1–S5).
#
# Usage (from the repo root):
#   bash dev_and_test/tests/verify_rev59_61.sh
#
# Optional environment switches:
#   SKIP_DOCKER=1   skip the POS-simulator Compose + curl section (no Docker)
#   SKIP_DB=1       skip the schema re-import (no local MariaDB/root)
#
# Exit code: 0 = all checks passed, 1 = at least one failed.
# ============================================================================
set -u

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$REPO_ROOT" || exit 1

PASS=0
FAIL=0
RESULTS=()

run() {
    local name="$1"
    shift
    echo ""
    echo "── ${name} ──────────────────────────────────────────────"
    if "$@"; then
        PASS=$((PASS + 1))
        RESULTS+=("PASS  ${name}")
    else
        FAIL=$((FAIL + 1))
        RESULTS+=("FAIL  ${name}")
    fi
}

# 1) Static gates
run "code_audit.py"            python3 dev_and_test/tools_dev/code_audit.py
run "php_lint_fallback (app)" python3 dev_and_test/tools_dev/php_lint_fallback.py app
run "pos simulator unit tests" python3 -m unittest discover -s dev_and_test/tests -p 'test_pos_payment_simulator.py'
run "GUI self-check"           python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check

# 2) Quality gate (if present in this checkout)
if [ -f dev_and_test/tests/quality_gate.sh ]; then
    run "quality_gate.sh"      bash dev_and_test/tests/quality_gate.sh
fi

# 3) Schema re-import (idempotent) — optional
if [ "${SKIP_DB:-0}" != "1" ] && command -v mariadb >/dev/null 2>&1; then
    run "schema re-import"     bash -c 'sudo -n mariadb -u root < app/sql/cinehausdb.sql'
fi

# 4) POS payment simulator container (Rev. 61) — optional (Docker)
if [ "${SKIP_DOCKER:-0}" != "1" ] && command -v docker >/dev/null 2>&1; then
    run "pos-simulator up"     bash -c 'cd dev_and_test/docker_containers && docker compose --profile sim up -d --build pos-simulator'
    run "pos-simulator health" bash -c 'for i in $(seq 1 20); do curl -fsS http://127.0.0.1:9090/health >/dev/null 2>&1 && curl -fsS http://127.0.0.1:9090/health && exit 0; sleep 1; done; exit 1'
    run "pos-simulator card"   bash -c 'curl -fsS -X POST http://127.0.0.1:9090/api/v1/payments/card/authorize -H "Content-Type: application/json" -d "{\"transaction_id\":\"VERIFY-1\",\"idempotency_key\":\"verify-1\",\"amount_cents\":1299,\"currency\":\"EUR\",\"terminal_id\":\"TERM-01\"}" | grep -q "\"status\": \"approved\""'
    run "pos-simulator cash"   bash -c 'curl -fsS -X POST http://127.0.0.1:9090/api/v1/payments/cash/settle -H "Content-Type: application/json" -d "{\"transaction_id\":\"VERIFY-2\",\"idempotency_key\":\"verify-2\",\"amount_due_cents\":1299,\"amount_tendered_cents\":2000,\"register_id\":\"KASSE-01\"}" | grep -q "\"change_cents\": 701"'
fi

echo ""
echo "================================================================"
printf '%s\n' "${RESULTS[@]}"
echo "----------------------------------------------------------------"
echo "Result: ${PASS} passed, ${FAIL} failed"
[ "$FAIL" -eq 0 ]
