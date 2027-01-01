#!/usr/bin/env bash
# =============================================================================
# CINEHAUS Simulatoren – Helferskript (Rev. 24)
#
# Ephemere Testsimulationen per Docker: Container werden NUR bei Bedarf
# gestartet (docker run --rm -d) und beim Stop gelöscht (docker rm -f).
#
# Nutzung:
#   bash dev_and_test/simulations/simctl.sh start <paypal|stripe|credit_card|mail|--alle>
#   bash dev_and_test/simulations/simctl.sh stop  <dienst|--alle>
#   bash dev_and_test/simulations/simctl.sh status|logs|clean
#   bash dev_and_test/simulations/simctl.sh fleet <up|down|status> <group|all>
#   bash dev_and_test/simulations/simctl.sh mode <test|continuous>   # Rev. 123 F-201
#   bash dev_and_test/simulations/simctl.sh mode-status|guest-status # guard + scenarios
#
# Ports (defaults, per ENV ueberschreibbar): paypal 8181, stripe 8182,
# credit_card 8183, mail HTTP 8184 / SMTP 2525.
#
# Rev. 39 (F-03): Die Simulatoren lagen mit 8081-8084 exakt auf den Host-Ports
# des Dev-Stacks (web 8081, phpMyAdmin 8082). Sie laufen jetzt
# auf 818x; ihre CONTAINER-internen Ports bleiben unveraendert (server.py),
# nur die Host-Seite des Port-Mappings ist verschoben.
# =============================================================================
set -euo pipefail

SIM_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly DIENSTE=(paypal stripe credit_card mail)

declare -A PORTS=( [paypal]=8181 [stripe]=8182 [credit_card]=8183 [mail]=8184 )
# Rev. 52 (B-07): Der Server IM Container lauscht auf 8081-8084 (SIM_PORT /
# SIM_MAIL_HTTP im Image), nicht auf dem Host-Port. Vorher war das Mapping
# 818x:818x → nichts lauschte auf 818x, der Simulator war auch vom Host
# aus nicht erreichbar. Jetzt: Host 818x -> Container 808x.
declare -A CPORTS=( [paypal]=8081 [stripe]=8082 [credit_card]=8083 [mail]=8084 )
declare -A IMAGES=( [paypal]=cinehaus-sim-paypal [stripe]=cinehaus-sim-stripe \
                    [credit_card]=cinehaus-sim-credit_card [mail]=cinehaus-sim-mail )

name() { echo "cinehaus-sim-$1"; }
glaeuft() { docker ps --format '{{.Names}}' | grep -qx "cinehaus-sim-$1"; }
bau() {
    docker build -q -f "$SIM_DIR/$1/Dockerfile" -t "${IMAGES[$1]}" "$SIM_DIR" >/dev/null
    echo "Image ${IMAGES[$1]} gebaut."
}

start_dienst() {
    local d="$1" port_args=()
    glaeuft "$d" && { echo "$d läuft bereits ($(name "$d"))."; return 0; }
    # Image fehlt? Dann bauen (einmalig, cached danach).
    docker image inspect "${IMAGES[$d]}" >/dev/null 2>&1 || bau "$d"
    if [ "$d" = "mail" ]; then
        port_args=(-p "${PORTS[$d]}:${CPORTS[$d]}" -p 2525:2525)
    else
        port_args=(-p "${PORTS[$d]}:${CPORTS[$d]}")
    fi
    # Rev. 52 (B-07/N-03): Simulatoren muessen im Integrationsnetz des Dev-Stacks
    # erreichbar sein. web laeuft in ch_core/ch_edge/cinemagsys_integration – nicht
    # im Docker-Default-Bridge-Netz. Netz wird bei Bedarf angelegt.
    docker network inspect cinemagsys_integration >/dev/null 2>&1 \
        || docker network create cinemagsys_integration >/dev/null
    # EPHEMER: --rm löscht den Container automatisch beim Beenden/Stop.
    docker run --rm -d --name "$(name "$d")" \
        --network cinemagsys_integration \
        --network-alias "$(name "$d")" \
        "${port_args[@]}" "${IMAGES[$d]}" >/dev/null
    echo "Simulator '$d' gestartet → http://localhost:${PORTS[$d]} + http://$(name "$d"):${CPORTS[$d]}"
    echo "(Container $(name "$d"), ephemeral, Netz cinemagsys_integration)."
}

stop_dienst() {
    local d="$1"
    if glaeuft "$d"; then
        docker rm -f "$(name "$d")" >/dev/null
        echo "Simulator '$d' gestoppt und gelöscht."
    else
        echo "Simulator '$d' läuft nicht."
    fi
}

aktion="${1:-help}"; ziel="${2:-}"

# Rev. 112: simulator fleet = 10 bundle containers in docker-compose.sim-bundles.yml
# (39 functions consolidated; one container serves several functions in parallel).
# Usage:  simctl.sh fleet <up|down|status> <group|all>
FLEET_DIR="$(cd "$SIM_DIR/../docker_containers" 2>/dev/null && pwd)"
declare -A FLEET_GROUPS=(
    [hardware]="sim-bundle-hardware"
    [pos]="sim-bundle-pos"
    [gate]="sim-bundle-gate"
    [chaos]="sim-bundle-chaos"
    [foyer]="sim-bundle-foyer"
    [a11y]="sim-bundle-a11y"
    [data]="sim-bundle-data"
    [transit]="sim-bundle-transit"
    [payment]="sim-bundle-payment"
    [mail]="sim-bundle-mail"
    [gastro]="sim-bundle-gastro"
)

# Rev. 123 (F-201/F-168): dual-mode orchestration — mode lives in
# sim_state.json -> controller.mode. test = Test/Chaos (<=10 events guard),
# continuous = always-on Guest & Event Sim (F-201, not bound by the guard).
sim_mode_action() {
    local mode="$1"
    python3 - "$SIM_DIR/sim_state.json" "$mode" <<'PY'
import json
import sys

path, mode = sys.argv[1], sys.argv[2]
if mode not in ("test", "continuous"):
    print(f"invalid mode {mode!r} (allowed: test|continuous)")
    sys.exit(2)
with open(path, encoding="utf-8") as fh:
    raw = json.load(fh)
raw.setdefault("controller", {})["mode"] = mode
cont = raw.setdefault("continuous_sim", {})
cont["enabled"] = mode == "continuous"
with open(path, "w", encoding="utf-8") as fh:
    json.dump(raw, fh, indent=2, ensure_ascii=False)
    fh.write("\n")
print(f"simulation mode -> {mode}")
PY
}

sim_mode_status() {
    python3 - "$SIM_DIR/sim_state.json" <<'PY'
import json
import sys

with open(sys.argv[1], encoding="utf-8") as fh:
    raw = json.load(fh)
ctrl = raw.get("controller", {})
cont = raw.get("continuous_sim", {})
mode = ctrl.get("mode", "test")
print(f"mode: {mode}")
print(f"max_events_per_cycle: {ctrl.get('max_events_per_cycle', 10)}")
print(f"continuous_enabled: {bool(cont.get('enabled', False))}")
print(f"guest_scenarios: {', '.join(cont.get('scenarios', []))}")
if mode == "continuous":
    print("event_guard: inactive (continuous guest & event mode, F-201)")
else:
    print("event_guard: active (Test/Chaos, <=10 events per cycle)")
PY
}

# Rev. 123 (F-168/F-170): fire one named chaos group event from chaos_catalog.json.
# Unknown ids list the catalog; a known id POSTs {"event": ...} to its target.
sim_group_event() {
    python3 - "$SIM_DIR/chaos_catalog.json" "$1" <<'PY'
import json
import sys
import urllib.request

path, wanted = sys.argv[1], sys.argv[2]
try:
    with open(path, encoding="utf-8") as fh:
        catalog = json.load(fh).get("scenarios", [])
except (OSError, ValueError):
    print("chaos catalog not readable")
    sys.exit(2)
entry = next((s for s in catalog if s.get("id") == wanted), None)
if entry is None:
    print("unknown chaos id. available: " + ", ".join(str(s.get("id")) for s in catalog))
    sys.exit(2)
data = json.dumps({"event": entry.get("event", "")}).encode("utf-8")
req = urllib.request.Request(
    entry.get("target", ""), data=data,
    headers={"Content-Type": "application/json"}, method="POST",
)
try:
    with urllib.request.urlopen(req, timeout=3) as resp:
        print(f"{wanted} -> HTTP {resp.status}")
except OSError as exc:
    print(f"{wanted} -> target unreachable ({exc})")
    sys.exit(1)
print(f"auto_stop_s={entry.get('auto_stop_s')} blast_radius={entry.get('blast_radius', '')}")
PY
}

fleet_action() {
    local op="$1" group="$2" services=""
    if [ "$group" = "all" ]; then
        services=""
    elif [ -n "${FLEET_GROUPS[$group]+x}" ]; then
        services="${FLEET_GROUPS[$group]}"
    else
        echo "Unbekannte Gruppe: $group (erlaubt: all ${!FLEET_GROUPS[*]})" >&2
        exit 2
    fi
    [ -n "$FLEET_DIR" ] && [ -f "$FLEET_DIR/docker-compose.sim-bundles.yml" ] \
        || { echo "docker-compose.sim-bundles.yml nicht gefunden" >&2; exit 2; }
    case "$op" in
        up|start)
            ( cd "$FLEET_DIR" && docker compose -f docker-compose.sim-bundles.yml --profile "*" up -d $services ) ;;
        down|stop)
            ( cd "$FLEET_DIR" && docker compose -f docker-compose.sim-bundles.yml --profile "*" stop $services ) ;;
        status)
            ( cd "$FLEET_DIR" && docker compose -f docker-compose.sim-bundles.yml ps $services ) ;;
        *) echo "Verwendung: simctl.sh fleet <up|down|status> <group|all>" >&2; exit 2 ;;
    esac
}

case "$aktion" in
    fleet)
        fleet_action "$ziel" "${3:-all}" ;;
    mode)
        [ -n "$ziel" ] || { echo "Verwendung: simctl.sh mode <test|continuous>" >&2; exit 2; }
        sim_mode_action "$ziel" ;;
    mode-status|guest-status)
        sim_mode_status ;;
    group-event)
        [ -n "$ziel" ] || { echo "Verwendung: simctl.sh group-event <chaos-id>" >&2; exit 2; }
        sim_group_event "$ziel" ;;
    start)
        case "$ziel" in
            paypal|stripe|credit_card|mail) start_dienst "$ziel" ;;
            --alle) for d in "${DIENSTE[@]}"; do start_dienst "$d"; done ;;
            *) echo "Verwendung: simctl.sh start <${DIENSTE[*]}|--alle>" >&2; exit 2 ;;
        esac ;;
    stop)
        case "$ziel" in
            paypal|stripe|credit_card|mail) stop_dienst "$ziel" ;;
            --alle) for d in "${DIENSTE[@]}"; do stop_dienst "$d"; done ;;
            *) echo "Verwendung: simctl.sh stop <${DIENSTE[*]}|--alle>" >&2; exit 2 ;;
        esac ;;
    status)
        for d in "${DIENSTE[@]}"; do
            if glaeuft "$d"; then echo "$d: LÄUFT  (http://localhost:${PORTS[$d]})"; else echo "$d: stopped"; fi
        done ;;
    logs)
        [ -n "$ziel" ] || { echo "Verwendung: simctl.sh logs <dienst>" >&2; exit 2; }
        docker logs --tail 50 "$(name "$ziel")" ;;
    clean)
        for n in $(docker ps -a --format '{{.Names}}' | grep '^cinehaus-sim-' || true); do
            docker rm -f "$n" >/dev/null && echo "Gelöscht: $n"
        done
        echo "Clean fertig." ;;
    *)
        sed -n '2,16p' "${BASH_SOURCE[0]}" ;;
esac