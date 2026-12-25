#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Nextcloud bulk event-scoped provisioning (Rev. 71)
#
# Creates N event-scoped groups + workspaces at scale (default 1,000):
#   group      evt-0001 … evt-NNNN
#   workspace  /CINEHAUS/Events/evt-NNNN/{01_Planning,02_Operations,
#              03_Finance,04_Documents,05_Staff_Assignments}
#
# Flags:  --count N (default 1000)   --delay-ms N (default 0)
# Run:    bash dev_and_test/docker_containers/bin/nc-provision-bulk.sh --count 1000
# Idempotent: existing groups/folders are skipped. Honours a small delay
# between batches to stay below server-side rate limits (SPEC §2.1 §7).
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1
log() { printf '[nc-bulk] %s\n' "$*"; }

COUNT=1000
DELAY_MS=0
while [ $# -gt 0 ]; do
    case "$1" in
        --count) COUNT="$2"; shift 2 ;;
        --delay-ms) DELAY_MS="$2"; shift 2 ;;
        *) log "unknown flag: $1"; exit 2 ;;
    esac
done

ENV_FILE=".env"
[ -f "$ENV_FILE" ] || { log "ERROR: dev_and_test/docker_containers/.env missing"; exit 1; }
# shellcheck disable=SC1090
set -a; . "$ENV_FILE"; set +a

NC_ADMIN_USER="${NC_ADMIN_USER:-admin}"
NC_ADMIN_PASS="${NC_ADMIN_PASS:-}"
NC_URL="${NC_URL:-http://127.0.0.1:8080}"
[ -n "$NC_ADMIN_PASS" ] || { log "NC_ADMIN_PASS missing – abort"; exit 1; }

OCC=(docker exec -u www-data cinemagsys-nextcloud php occ)
SUBFOLDERS=(01_Planning 02_Operations 03_Finance 04_Documents 05_Staff_Assignments)

dav_mkcol() {
    curl -sf -u "$NC_ADMIN_USER:$NC_ADMIN_PASS" -X MKCOL \
        "$NC_URL/remote.php/dav/files/$NC_ADMIN_USER/$1" >/dev/null 2>&1 || true
}

dav_mkcol "CINEHAUS/Events"

for i in $(seq 1 "$COUNT"); do
    name=$(printf 'evt-%04d' "$i")
    "${OCC[@]}" group:add "$name" >/dev/null 2>&1 || true
    base="CINEHAUS/Events/$name"
    dav_mkcol "$base"
    for sub in "${SUBFOLDERS[@]}"; do
        dav_mkcol "$base/$sub"
    done
    if [ $((i % 100)) -eq 0 ]; then
        log "provisioned $i / $COUNT workspaces"
        [ "$DELAY_MS" -gt 0 ] && sleep "$(awk -v ms="$DELAY_MS" 'BEGIN{print ms/1000}')"
    fi
done

log "done: $COUNT event groups + workspaces (5 mandatory subfolders each)"
