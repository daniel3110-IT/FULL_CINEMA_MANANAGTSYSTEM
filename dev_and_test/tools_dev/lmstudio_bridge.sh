#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – LM Studio Local-API + Docker-Bridge (Rev. 58)
# Läuft auf dem HOST (nicht im Container). Idempotent.
#
# Warum: LM Studio bindet seine Local-API nur an 127.0.0.1:1234; Container
# erreichen den Host aber über `host.docker.internal` (= Docker-Gateway,
# i. d. R. 172.17.0.1). Dieses Skript startet den LM-Studio-Server und legt
# eine socat-Brücke Gateway:1234 -> 127.0.0.1:1234 an. Es wird NICHTS ins
# LAN exponiert (kein "--bind 0.0.0.0").
#
# Aufruf:
#   bash dev_and_test/tools_dev/lmstudio_bridge.sh            # starten
#   bash dev_and_test/tools_dev/lmstudio_bridge.sh --stop     # beenden
#   bash dev_and_test/tools_dev/lmstudio_bridge.sh --status   # nur prüfen
#
# Env: LMS_BIN (Default ~/.lmstudio/bin/lms), LMS_PORT (Default 1234),
#      LMS_CONTAINER (Default cinemagsys-web, nur für die Container-Probe).
# Hinweis: "Verbindung testen" im Admin-Interface nutzt /models – genau das
# prüft die Container-Probe am Ende.
# =============================================================================
set -euo pipefail

LMS_BIN="${LMS_BIN:-$HOME/.lmstudio/bin/lms}"
LMS_PORT="${LMS_PORT:-1234}"
LMS_CONTAINER="${LMS_CONTAINER:-cinemagsys-web}"
AKTION="${1:-start}"

# Docker-Gateway = IP, die Container als host.docker.internal sehen.
GW_IP="$(docker network inspect bridge \
    --format '{{(index .IPAM.Config 0).Gateway}}' 2>/dev/null || true)"
GW_IP="${GW_IP:-172.17.0.1}"

socat_pid() {
    pgrep -f "socat TCP-LISTEN:${LMS_PORT},bind=${GW_IP}" 2>/dev/null || true
}

# Ausgabe vorab in eine Variable holen: `lms ... | grep -q` bricht mit
# `set -o pipefail` an SIGPIPE ab und würde "läuft" fälschlich als "AUS" werten.
lms_laeuft() {
    local ausgabe
    ausgabe="$("$LMS_BIN" server status 2>&1 || true)"
    case "$ausgabe" in
        *"running on port"*) return 0 ;;
        *)                   return 1 ;;
    esac
}

container_laeuft() {
    local namen
    namen="$(docker ps --format '{{.Names}}' 2>/dev/null || true)"
    printf '%s\n' "$namen" | grep -Fxq "$LMS_CONTAINER"
}

status() {
    printf 'LM Studio Server : '
    if lms_laeuft; then
        echo "läuft (Port ${LMS_PORT})"
    else
        echo "AUS"
    fi
    printf 'socat-Brücke     : '
    local pid; pid="$(socat_pid | head -1)"
    if [ -n "$pid" ]; then echo "läuft (PID ${pid}, ${GW_IP}:${LMS_PORT})"; else echo "AUS"; fi
    printf 'Host 127.0.0.1   : '
    curl -s -o /dev/null -w 'HTTP %{http_code}\n' --max-time 4 \
        "http://127.0.0.1:${LMS_PORT}/v1/models" || true
    printf 'Container-Sicht  : '
    if container_laeuft; then
        docker exec "$LMS_CONTAINER" sh -c \
            "curl -s -o /dev/null -w 'HTTP %{http_code}\\n' --max-time 4 \
             http://host.docker.internal:${LMS_PORT}/v1/models" 2>&1 || true
    else
        echo "(Container ${LMS_CONTAINER} läuft nicht)"
    fi
}

stop() {
    local pid; pid="$(socat_pid | head -1)"
    if [ -n "$pid" ]; then kill "$pid" && echo "socat-Brücke beendet (PID ${pid})."; fi
    "$LMS_BIN" server stop >/dev/null 2>&1 || true
    echo "LM Studio Server gestoppt."
}

case "$AKTION" in
    --status|status) status ;;
    --stop|stop)     stop ;;
    start|*)
        # 1) LM Studio Server (127.0.0.1:LMS_PORT) starten, falls aus.
        if lms_laeuft; then
            echo "LM Studio Server läuft bereits auf Port ${LMS_PORT}."
        else
            "$LMS_BIN" server start --port "$LMS_PORT" | tail -2
        fi
        # 2) socat-Brücke Gateway -> Loopback (nur Container-Pfad, kein LAN).
        if [ -z "$(socat_pid)" ]; then
            if ! command -v socat >/dev/null 2>&1; then
                echo "socat fehlt – bitte installieren (z. B. sudo apt install socat)." >&2
                exit 1
            fi
            nohup socat "TCP-LISTEN:${LMS_PORT},bind=${GW_IP},reuseaddr,fork" \
                "TCP:127.0.0.1:${LMS_PORT}" >/dev/null 2>&1 &
            sleep 1
            echo "socat-Brücke gestartet: ${GW_IP}:${LMS_PORT} -> 127.0.0.1:${LMS_PORT}."
        else
            echo "socat-Brücke läuft bereits (${GW_IP}:${LMS_PORT})."
        fi
        status
        ;;
esac
