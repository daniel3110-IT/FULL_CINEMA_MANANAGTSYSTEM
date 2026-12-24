#!/usr/bin/env bash
# =============================================================================
# __PROJECT_NAME__ - smoke / core-only gate (target: tests/e2e/smoke.sh)
# Derived from AI_CINEHAUS_Cinemasystem tests/e2e_core_only.sh (Rev. 39):
#   * every route answers with the expected HTTP status
#   * no PHP error markers in the body (errors must never slip through as 200)
#   * expected content marker present
#
# Usage:  bash tests/e2e/smoke.sh [BASE_URL]      (default http://localhost:8081)
# Exit:   0 = green, 1 = at least one violation
# Extend: add one line per route to the CHECKS array: "path|status|marker"
# =============================================================================
set -euo pipefail

BASE="${1:-http://localhost:8081}"
PASS=0
FAIL=0

CHECKS=(
    "/index.php?page=home|200|<main"
    "/index.php?page=health|200|\"status\":\"ok\""
    "/index.php?page=does-not-exist|404|404"
    "/|200|<main"
)

ERROR_MARKERS='Fatal error|Parse error|Uncaught|Warning:|Notice:|Deprecated:|could not find driver|SQLSTATE'

for check in "${CHECKS[@]}"; do
    IFS='|' read -r path expected marker <<< "${check}"
    body_file="$(mktemp)"
    code="$(curl -sS --max-time 15 -o "${body_file}" -w '%{http_code}' "${BASE}${path}" 2>/dev/null || echo 000)"
    reason=""
    if [ "${code}" != "${expected}" ]; then
        reason="HTTP ${code}, expected ${expected}"
    elif grep -qiE "${ERROR_MARKERS}" "${body_file}"; then
        reason="PHP error marker in body"
    elif [ -n "${marker}" ] && ! grep -qF -- "${marker}" "${body_file}"; then
        reason="marker '${marker}' missing"
    fi
    rm -f "${body_file}"
    if [ -z "${reason}" ]; then
        printf 'ok    %-40s %s\n' "${path}" "${code}"
        PASS=$((PASS + 1))
    else
        printf 'FAIL  %-40s %s\n' "${path}" "${reason}"
        FAIL=$((FAIL + 1))
    fi
done

echo "------------------------------------------------------------"
echo "PASS=${PASS}  FAIL=${FAIL}"
[ "${FAIL}" -eq 0 ]
