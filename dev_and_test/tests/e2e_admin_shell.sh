#!/usr/bin/env bash
# ============================================================================
# CINEHAUS E2E: Admin panel shell routes (Rev. 42)
# Verifies all 18 admin-shell routes return 200 with panel markup.
# ============================================================================
set -u
BASE="${1:-http://localhost:8081}"
ADMIN_USER="${ADMIN_USER:-admin@cinehaus.local}"
ADMIN_PASS="${ADMIN_PASS:-Admin#2026!}"      # fiktives Demo-Passwort (seed_personal.php)
PASS=0; FAIL=0

# Rev. 45: ohne Login antworten alle Admin-Routen mit 403 (requireRolle) – das
# Skript meldet sich daher zuerst als Admin an (Cookie-Jar wie dev_and_test/tests/e2e_rbac.sh).
JAR="$(mktemp)"
trap 'rm -f "$JAR" /tmp/e2e_shell_tmp' EXIT
TOKEN="$(curl -sS -c "$JAR" "${BASE}/index.php?seite=login" \
    | grep -oE 'name="csrf_token" value="[a-f0-9]+"' \
    | head -1 | sed -E 's/.*value="([a-f0-9]+)"/\1/')" || true
if [ -n "${TOKEN}" ]; then
    curl -sS -b "$JAR" -c "$JAR" -o /dev/null \
        -d "csrf_token=${TOKEN}" -d "email=${ADMIN_USER}" -d "passwort=${ADMIN_PASS}" \
        "${BASE}/index.php?seite=login" >/dev/null 2>&1 || true
fi

pruefe() {
    local name="$1" url="$2" erwartet="$3" marker="${4:-}"
    local status
    status=$(curl -s -b "$JAR" -o /tmp/e2e_shell_tmp -w '%{http_code}' --max-time 10 "$url" || echo "000")
    local ok=1
    [ "$status" = "$erwartet" ] || ok=0
    if [ -n "$marker" ] && ! grep -q "$marker" /tmp/e2e_shell_tmp; then ok=0; fi
    if [ "$ok" -eq 1 ]; then
        PASS=$((PASS+1))
        printf 'OK      %-40s (%s)\n' "$name" "$status"
    else
        FAIL=$((FAIL+1))
        printf 'FEHLER  %-40s (Status %s, erwartet %s%s)\n' \
            "$name" "$status" "$erwartet" "${marker:+, Marker '$marker' fehlt}"
    fi
}

ROUTES="admin_films admin_schedule admin_specials admin_reservations admin_vouchers admin_receipts admin_snacks admin_employees admin_users admin_guestbook admin_news admin_system admin_ai admin_knowledge admin_api admin_nextcloud admin_api_view admin_gallery admin_films_archive admin_accounting admin_time_tracking admin_accounting_config"

for route in $ROUTES; do
    pruefe "shell: $route" "$BASE/index.php?seite=$route" "200" "ch-panel-layout"
done

# admin_pos is intentionally standalone (Rev. 48.6, not in $adminShellRoutes) and
# renders the 3-column POS workspace shell (ch-pos-shell), not the panel shell.
pruefe "shell: admin_pos" "$BASE/index.php?seite=admin_pos" "200" "ch-pos-shell"

echo "=== Admin Shell E2E: $PASS passed, $FAIL failed ==="
[ "$FAIL" -eq 0 ]
