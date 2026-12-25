#!/usr/bin/env bash
# =============================================================================
# erp-doctor.sh — bring Dolibarr (:8092) + Invoice Ninja (:8093) up and
# diagnose ERR_CONNECTION_REFUSED (Rev. 94, Dev/Test only).
#
# Usage (from anywhere; Git-Bash on Windows works too):
#   bash dev_and_test/docker_containers/bin/erp-doctor.sh
#
# What it does:
#   1. ensures COMPOSE_PROFILES=sso,nextcloud,erp exists in the stack .env
#   2. starts erp-db, waits until it is healthy
#   3. starts dolibarr + invoice-ninja (compose starts erp-db automatically)
#   4. waits for HTTP readiness on :8092 and :8093
#   5. prints a clear OK/FAIL summary + the last log lines on failure
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "${STACK_DIR}" || exit 1

info() { printf '[erp-doctor] %s\n' "$*"; }
fail() { printf '[erp-doctor] FAIL: %s\n' "$*" >&2; }

command -v docker >/dev/null 2>&1 || { fail "docker CLI not found"; exit 1; }
docker compose version >/dev/null 2>&1 || { fail "docker compose plugin missing"; exit 1; }
[ -f "${STACK_DIR}/docker-compose.yml" ] || { fail "docker-compose.yml missing in ${STACK_DIR}"; exit 1; }

# --- 1) .env: COMPOSE_PROFILES default ---------------------------------------
if [ -f .env ] && ! grep -q '^COMPOSE_PROFILES=' .env; then
    printf '\nCOMPOSE_PROFILES=sso,nextcloud,erp\n' >> .env
    info ".env: COMPOSE_PROFILES=sso,nextcloud,erp added"
fi

# --- 2) current state --------------------------------------------------------
info "current ERP service state:"
docker compose --profile erp ps -a 2>&1 | sed 's/^/  /' || true

# --- 3) erp-db first, wait for healthy ---------------------------------------
info "starting erp-db ..."
docker compose --profile erp up -d erp-db || true

health_of() {   # $1 = container name -> healthy|starting|unhealthy|running|exited|missing
    docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' "$1" 2>/dev/null || echo missing
}

db_state="missing"
for _ in $(seq 1 30); do
    db_state="$(health_of cinemagsys-erp-db)"
    [ "${db_state}" = "healthy" ] && break
    sleep 4
done
info "erp-db state: ${db_state}"

# --- 4) start the two apps ---------------------------------------------------
info "starting dolibarr + invoice-ninja ..."
docker compose --profile erp up -d dolibarr invoice-ninja || true

# --- 5) wait for HTTP readiness (curl if available, else healthcheck state) --
probe() {   # $1 = url, $2 = container; echoes "code=NNN state=..." ; rc 0 = OK
    local url="$1" cname="$2" code="000" i
    if command -v curl >/dev/null 2>&1; then
        for i in $(seq 1 30); do
            code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 3 "${url}" 2>/dev/null || true)"
            case "${code}" in
                2??|3??|401|403) echo "HTTP ${code} state=$(health_of "${cname}")"; return 0 ;;
            esac
            sleep 4
        done
        echo "HTTP ${code:-000} state=$(health_of "${cname}")"
        return 1
    fi
    # no curl: rely on the Docker healthcheck (Rev. 94 compose healthchecks)
    for i in $(seq 1 30); do
        [ "$(health_of "${cname}")" = "healthy" ] && { echo "state=healthy (no curl)"; return 0; }
        sleep 4
    done
    echo "state=$(health_of "${cname}") (no curl)"
    return 1
}

info "waiting for Dolibarr :8092 ..."
doli_out="$(probe 'http://localhost:8092/' cinemagsys-dolibarr)"; doli_rc=$?
info "waiting for Invoice Ninja :8093 ..."
invo_out="$(probe 'http://localhost:8093/' cinemagsys-invoice-ninja)"; invo_rc=$?

# --- 6) summary --------------------------------------------------------------
echo
echo "================= ERP DOCTOR SUMMARY ================="
printf '  erp-db        : %s\n' "${db_state}"
printf '  Dolibarr      : %s  -> http://localhost:8092  %s\n' "${doli_out}" "$([ ${doli_rc} -eq 0 ] && echo OK || echo FAIL)"
printf '  Invoice Ninja : %s  -> http://localhost:8093  %s\n' "${invo_out}" "$([ ${invo_rc} -eq 0 ] && echo OK || echo FAIL)"
echo "======================================================"

if [ ${doli_rc} -eq 0 ] && [ ${invo_rc} -eq 0 ]; then
    info "both ERP services are reachable — open http://localhost:8092 and http://localhost:8093"
    exit 0
fi

# --- 7) failure diagnostics ---------------------------------------------------
echo
info "diagnostics (last log lines):"
docker compose --profile erp logs --tail=40 dolibarr 2>&1 | sed 's/^/  [dolibarr] /' || true
docker compose --profile erp logs --tail=40 invoice-ninja 2>&1 | sed 's/^/  [invoice-ninja] /' || true
docker compose --profile erp logs --tail=20 erp-db 2>&1 | sed 's/^/  [erp-db] /' || true
echo
info "hints:"
printf '  - Docker Desktop running?  ->  %s\n' "$(docker info >/dev/null 2>&1 && echo yes || echo NO)"
printf '  - profile gate             ->  docker compose --profile erp ps -a / up -d erp-db dolibarr invoice-ninja\n'
printf '  - blocked image pulls      ->  docker compose --profile erp pull dolibarr invoice-ninja\n'
printf '  - fresh start (all)        ->  bash %s/stack.sh start\n' "${SCRIPT_DIR}"
exit 1
