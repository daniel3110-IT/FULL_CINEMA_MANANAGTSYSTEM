#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Uptime-/Monitoring-Probe (Rev. 46, H-7)
#
# Probt GET /api/index.php?endpunkt=health mit dem API-Token und beendet sich
# mit Exit != 0 bei Ausfall — gedacht für Cron/systemd-Timer oder einen
# externen Uptime-Dienst. Fehlerrate in KiLog/ApiZugriff: Alarm-Schwellwert
# > 5 % Fehler über 15 Minuten (siehe GUIDE_Production.md §C.3).
#
# Aufruf / Cron (alle 5 Minuten):
#   */5 * * * * KINO_API_TOKEN=<token> bash /path/to/dev_and_test/tests/health_probe.sh \
#       || logger -t cinehaus-alarm "health probe FAILED"
#
# Env: BASE_URL (default http://localhost:8081), KINO_API_TOKEN (Pflicht — der
#      health-Endpunkt nutzt denselben Token wie die REST-API), TIMEOUT (10 s).
# Exit: 0 = gesund, 1 = Probe fehlgeschlagen, 2 = Konfigurationsfehler.
# =============================================================================
set -euo pipefail

BASE="${BASE_URL:-http://localhost:8081}"
TOKEN="${KINO_API_TOKEN:-}"
TIMEOUT="${TIMEOUT:-10}"

if [ -z "$TOKEN" ]; then
    echo "[health-probe] FEHLER: KINO_API_TOKEN nicht gesetzt." >&2
    exit 2
fi

URL="${BASE%/}/api/index.php?endpunkt=health"
body="$(curl -sS --max-time "$TIMEOUT" -w $'\n%{http_code}' \
    -H "X-API-Token: $TOKEN" "$URL")" \
    || { echo "[health-probe] FEHLER: kein HTTP-Response von $URL" >&2; exit 1; }

code="${body##*$'\n'}"
json="${body%$'\n'*}"

if [ "$code" != "200" ] || ! printf '%s' "$json" | grep -q '"status":"ok"'; then
    echo "[health-probe] FEHLER: HTTP $code – $json" >&2
    exit 1
fi
echo "[health-probe] OK (HTTP 200, status=ok, $(date -Is))"
exit 0
