#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – data-driven RBAC matrix (Rev. 39, AUDIT §7.5 T-05 / Task T-407)
#
# Reads dev_and_test/tests/rbac_matrix.csv (user,password,page,expected_http),
# logs in with a cookie jar per row and asserts the HTTP status of the page.
#
# A 403 page must ALSO not contain the page's admin form (defence in depth),
# so the script searches for "Zugriff verweigert" on expected 403.
#
# Aufruf:
#   bash dev_and_test/tests/e2e_rbac.sh [BASE_URL] [CSV]
# Defaults: http://localhost:8081 · <script-dir>/rbac_matrix.csv
# Env: ADMIN_PASS (default Admin#2026! – fictional demo value, username Admin)
# Exit: 0 = matrix green, 1 = deviations.
# =============================================================================
set -euo pipefail

BASE="${1:-http://localhost:8081}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
# Rev. 46: canonical CSV lives next to this script (compat symlink dev_and_test/tests/ removed).
CSV="${2:-$SCRIPT_DIR/rbac_matrix.csv}"
[ -f "$CSV" ] || CSV="$SCRIPT_DIR/rbac_matrix.csv"
ADMIN_PASS="${ADMIN_PASS:-Admin#2026!}"
PASS=0
FAIL=0
FEHLER=()

[ -f "$CSV" ] || { echo "ERROR: matrix $CSV not found" >&2; exit 1; }

login() {
    local user="$1" pass="$2" jar="$3"
    rm -f "$jar"
    local token
    token="$(curl -sS -c "$jar" "${BASE}/index.php?seite=login" \
        | grep -oE 'name="csrf_token" value="[a-f0-9]+"' \
        | head -1 | sed -E 's/.*value="([a-f0-9]+)"/\1/')" || true
    if [ -z "${token}" ]; then
        echo "" ; return 1
    fi
    curl -sS -b "$jar" -c "$jar" -o /dev/null \
        -d "csrf_token=${token}" -d "email=${user}" -d "passwort=${pass}" \
        "${BASE}/index.php?seite=login" >/dev/null 2>&1 || true
    echo "$jar"
}

echo "== RBAC matrix against ${BASE} (${CSV}) =="
while IFS=, read -r user pass page expected; do
    [ -z "${user}" ] && continue
    case "${user}" in \#*) continue ;; esac
    if [ "${pass}" = "ADMIN_PASS" ]; then
        pass="${ADMIN_PASS}"
    fi
    jar="$(mktemp)"
    login "${user}" "${pass}" "${jar}" >/dev/null || true
    body="$(curl -sS -b "${jar}" --max-time 20 \
        -w $'\n%{http_code}' "${BASE}/index.php?seite=${page}" 2>/dev/null)" || true
    code="${body##*$'\n'}"
    html="${body%$'\n'*}"
    rm -f "${jar}"

    ok=0
    if [ "${code}" = "${expected}" ]; then ok=1; fi
    if [ "${expected}" = "403" ] && ! printf '%s' "${html}" | grep -q 'Zugriff verweigert'; then
        ok=0
    fi
    if [ "${ok}" = "1" ]; then
        printf 'ok    %-16s %-20s %s\n' "${user}" "${page}" "${code}"
        PASS=$((PASS + 1))
    else
        printf 'FAIL  %-16s %-20s got %s, want %s\n' "${user}" "${page}" "${code}" "${expected}"
        FAIL=$((FAIL + 1))
        FEHLER+=("${user}@${page}: ${code} != ${expected}")
    fi
done < "${CSV}"

# ---------------------------------------------------------------------------
# G3-06/B-06: optional break-glass check (local mgmt account with own password
# hash must be able to log in even when LDAP is enabled/disabled).
# Run with: BREAKGLASS_CHECK=1 bash dev_and_test/tests/e2e_rbac.sh ...
# Case doc: docs/flach/TESTING_AND_QA.md -> A-LDAP-04
# ---------------------------------------------------------------------------
if [ "${BREAKGLASS_CHECK:-0}" = "1" ]; then
    bg_jar="$(mktemp)"
    bg_token="$(curl -sS -c "${bg_jar}" "${BASE}/index.php?seite=login" \
        | grep -oE 'name="csrf_token" value="[a-f0-9]+"' \
        | head -1 | sed -E 's/.*value="([a-f0-9]+)"/\1/')" || true
    bg_code="$(curl -sS -b "${bg_jar}" -c "${bg_jar}" -o /dev/null -w '%{http_code}' \
        -d "csrf_token=${bg_token}" -d "email=Admin" -d "passwort=${ADMIN_PASS}" \
        "${BASE}/index.php?seite=login")" || true
    rm -f "${bg_jar}"
    if [ "${bg_code}" = "302" ]; then
        echo "ok    break-glass local admin login (${bg_code})"
    else
        echo "FAIL  break-glass local admin login (${bg_code}, want 302)"
        FAIL=$((FAIL + 1))
    fi
fi

echo "------------------------------------------------------------"
echo "PASS=${PASS}  FAIL=${FAIL}"
if [ "${FAIL}" -gt 0 ]; then
    printf '  - %s\n' "${FEHLER[@]}"
    exit 1
fi
echo "RBAC matrix GRÜN."
exit 0
