#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Core-only E2E Gate (Rev. 39, §5.3 Szenario S0 / Task T-209)
#
# Läuft NUR gegen web + db (alle Integrations-Schalter AUS) und stellt sicher,
# dass der Core ohne LDAP/Nextcloud/Simulatoren vollständig trägt:
#   * jede Kernroute antwortet (< 500)
#   * KEIN "Warning", "Fatal error", "Uncaught" oder "could not find driver"
#     im HTML (Fehler dürfen nicht als 200 durchrutschen)
#   * im HTML ist KEIN Chat-Widget eingebunden (LLM-Flag AUS)
#
# Aufruf:
#   bash dev_and_test/tests/e2e_core_only.sh [BASE_URL]
# Default BASE_URL: http://localhost:8081
#
# Voraussetzungen: dev_and_test/docker_containers ohne Profile gestartet (web + db), DB importiert.
# Exit: 0 = Gate grün, 1 = mindestens ein Verstoß.
# =============================================================================
set -euo pipefail

BASE="${1:-http://localhost:8081}"
PASS=0
FAIL=0
FAIL_ZEILEN=()

pruefe() {
    local pfad="$1" name="$2"
    local body code
    body="$(curl -sS --max-time 20 -w $'\n%{http_code}' "${BASE}${pfad}" 2>/dev/null)" || true
    code="${body##*$'\n'}"
    body="${body%$'\n'*}"

    if [ -z "${code}" ] || ! [[ "${code}" =~ ^[0-9]{3}$ ]]; then
        printf 'FAIL  %-28s keine HTTP-Antwort (%s)\n' "${name}" "${pfad}"
        FAIL=$((FAIL + 1)); FAIL_ZEILEN+=("${name}: no response")
        return
    fi
    if [ "${code}" -ge 500 ]; then
        printf 'FAIL  %-28s HTTP %s\n' "${name}" "${code}"
        FAIL=$((FAIL + 1)); FAIL_ZEILEN+=("${name}: HTTP ${code}")
        return
    fi
    if printf '%s' "${body}" | grep -qiE 'Fatal error|Parse error|Uncaught|Warning:|could not find driver|SQLSTATE'; then
        printf 'FAIL  %-28s PHP-Fehler im HTML\n' "${name}"
        FAIL=$((FAIL + 1)); FAIL_ZEILEN+=("${name}: php error marker")
        return
    fi
    printf 'ok    %-28s HTTP %s\n' "${name}" "${code}"
    PASS=$((PASS + 1))
}

echo "== Core-only E2E gegen ${BASE} =="

# Öffentliche Kernrouten (Front-Controller)
for route in home program seating_chart reservation screening news deals \
             specials vouchers snacks combo accessibility privacy imprint reviews; do
    pruefe "/index.php?seite=${route}" "${route}"
done

# Konto-/Auth-Routen: 200 oder Redirect (302/303) sind beide zulässig.
# Rev. 45: account ist login-pflichtig – requireRolle() antwortet ohne Login
# bewusst mit 403 + Login-Link (Rev. 39 I-02), das ist kein Fehler.
for route in login register logout account; do
    body="$(curl -sS --max-time 20 -o /dev/null -w '%{http_code}' \
            "${BASE}/index.php?seite=${route}" 2>/dev/null)" || true
    if [ "${body}" = "200" ] || [ "${body}" = "302" ] || [ "${body}" = "303" ] \
       || { [ "${route}" = "account" ] && [ "${body}" = "403" ]; }; then
        printf 'ok    %-28s HTTP %s\n' "${route}" "${body}"; PASS=$((PASS + 1))
    else
        printf 'FAIL  %-28s HTTP %s\n' "${route}" "${body}"; FAIL=$((FAIL + 1))
        FAIL_ZEILEN+=("${route}: HTTP ${body}")
    fi
done

# REST-API ohne Token: 401/503 (nie 500).
api_code="$(curl -sS --max-time 20 -o /dev/null -w '%{http_code}' \
            "${BASE}/api/index.php?endpunkt=filme" 2>/dev/null)" || true
if [ "${api_code}" = "401" ] || [ "${api_code}" = "503" ] || [ "${api_code}" = "403" ]; then
    printf 'ok    %-28s HTTP %s (ohne Token)\n' "api" "${api_code}"; PASS=$((PASS + 1))
else
    printf 'FAIL  %-28s HTTP %s (erwartet 401/503)\n' "api" "${api_code}"
    FAIL=$((FAIL + 1)); FAIL_ZEILEN+=("api: HTTP ${api_code}")
fi

# Chat-Widget darf im Core-only-Betrieb NICHT eingebunden sein.
home_html="$(curl -sS --max-time 20 "${BASE}/index.php?seite=home" 2>/dev/null)" || true
if printf '%s' "${home_html}" | grep -q 'assets/js/chat.js'; then
    printf 'FAIL  %-28s Chat-Widget trotz LLM-Flag AUS\n' "chat-widget"
    FAIL=$((FAIL + 1)); FAIL_ZEILEN+=("chat-widget: still embedded")
else
    printf 'ok    %-28s kein Chat-Widget\n' "chat-widget"; PASS=$((PASS + 1))
fi

echo "------------------------------------------------------------"
echo "PASS=${PASS}  FAIL=${FAIL}"
if [ "${FAIL}" -gt 0 ]; then
    printf 'Verstöße:\n'
    printf '  - %s\n' "${FAIL_ZEILEN[@]}"
    exit 1
fi
echo "Core-only-Gate GRÜN (Szenario S0)."
exit 0
