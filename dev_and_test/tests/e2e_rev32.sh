#!/usr/bin/env bash
# =============================================================================
# e2e_rev32.sh – Rev. 32 smoke test: Docker dev stack, AI concierge endpoint,
# image tooling, docker proxy connections endpoint.
#
# Usage:
#   BASE_URL=http://localhost:8081 API_TOKEN=*** bash dev_and_test/tests/e2e_rev32.sh
# Works against the Docker stack (default) or a host LAMP vhost.
# =============================================================================
set -u
BASE_URL="${BASE_URL:-http://localhost:8081}"
API_TOKEN="${API_TOKEN:-dev-api-token-please-change}"
PASS=0
FAIL=0

check() { # $1=label $2=expected $3=actual
    if [ "$2" = "$3" ]; then
        echo "OK   $1"
        PASS=$((PASS + 1))
    else
        echo "FAIL $1 (expected '$2', got '$3')"
        FAIL=$((FAIL + 1))
    fi
}

code_of() { # HTTP status of a URL (GET)
    curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$1"
}

echo "== CINEHAUS Rev. 32 smoke test ($BASE_URL) =="

# 1) App reachable
check "home page 200" "200" "$(code_of "$BASE_URL/index.php?seite=home")"

# 2) REST API v1 health (token configured → 200, missing → 503)
# Rev. 45: 401 = Token konfiguriert, aber nicht mitgeschickt (siehe smoke.sh:
# „REST-API ohne Token: 401 oder 503" – beides ist erwartetes Verhalten).
API_CODE="$(code_of "$BASE_URL/api/index.php?endpunkt=health")"
if [ "$API_CODE" = "200" ] || [ "$API_CODE" = "503" ] || [ "$API_CODE" = "401" ]; then
    echo "OK   api v1 health ($API_CODE)"; PASS=$((PASS + 1))
else
    echo "FAIL api v1 health ($API_CODE)"; FAIL=$((FAIL + 1))
fi

# 3) AI concierge endpoint: no token → 401; with token → 200 or 503 (no LLM up)
check "ai.php without token → 401" "401" \
    "$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 -X POST "$BASE_URL/api/ai.php")"
AI_CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 70 -X POST \
    -H "X-API-Token: $API_TOKEN" -H 'Content-Type: application/json' \
    -d '{"message":"ping","context":"faq"}' "$BASE_URL/api/ai.php")"
if [ "$AI_CODE" = "200" ] || [ "$AI_CODE" = "503" ]; then
    echo "OK   ai.php with token ($AI_CODE)"; PASS=$((PASS + 1))
else
    echo "FAIL ai.php with token ($AI_CODE)"; FAIL=$((FAIL + 1))
fi

# 4) Image tool exists and lists jobs (PHP CLI available?)
if command -v php >/dev/null 2>&1; then
    E2E32_DIR="$(cd "$(dirname "$0")" && pwd -P)"
    E2E32_ROOT="$(cd "$E2E32_DIR/../.." && pwd)"
    php "$E2E32_ROOT/app/tools/generate_ai_images.php" --list >/dev/null 2>&1
    check "generate_ai_images --list" "0" "$?"
else
    echo "SKIP php CLI not available (image tool list test)"
fi

# 5) Docker proxy (optional; only when running on the host)
if command -v curl >/dev/null 2>&1; then
    PROXY_CODE="$(code_of "http://127.0.0.1:9736/status")"
    if [ "$PROXY_CODE" = "401" ]; then
        echo "OK   docker proxy rejects unauthenticated request"; PASS=$((PASS + 1))
    elif [ "$PROXY_CODE" = "000" ]; then
        echo "SKIP docker proxy not running (python3 dev_and_test/tools_dev/docker_proxy.py)"
    else
        echo "FAIL docker proxy unexpected status ($PROXY_CODE)"; FAIL=$((FAIL + 1))
    fi
fi

echo "== Result: $PASS passed, $FAIL failed =="
[ "$FAIL" -eq 0 ]