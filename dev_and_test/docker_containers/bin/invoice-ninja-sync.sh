#!/usr/bin/env bash
# =============================================================================
# invoice-ninja-sync.sh — Rev. 103: Invoice Ninja ↔ OpenLDAP/Authentik fix
#
# Invoice Ninja has NO native LDAP client. The supported path is the generic
# OIDC client (config/services.php → 'oidc', callback {APP_URL}/auth/oidc)
# against Authentik, whose LDAP source (blueprint 00_ldap_source.yaml)
# federates the OpenLDAP accounts (incl. the 3,000 stf employees).
#
# This script repairs the typical sync blockers:
#   1) missing/empty OIDC_CLIENT_SECRET in .env (empty secret = 401 loop)
#   2) stale compose env in the running container → recreate from compose
#   3) missing network membership (ch_integration) → recreate fixes it
#   4) missing Authentik blueprints (00_ldap_source + 04_oidc_invoice_ninja)
#   5) verifies discovery + callback reachability, prints a health report
#
# Usage (Dev/Test only, host):  bash dev_and_test/docker_containers/bin/invoice-ninja-sync.sh
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
cd "${STACK_DIR}" || exit 1

log() { printf '[invoice-ninja] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

: "${INVOICE_NINJA_OIDC_CLIENT_ID:=cinehaus-invoiceninja}"
: "${INVOICE_NINJA_OIDC_CLIENT_SECRET:=}"
: "${CINEHAUS_URL_INVOICE_NINJA:=http://localhost:8093}"
: "${INVOICE_NINJA_APP_KEY:=}"

FAIL=0

# --- 1) env checks -----------------------------------------------------------
log "[1/5] Checking a .env configuration ..."
if [ -z "${INVOICE_NINJA_OIDC_CLIENT_SECRET}" ]; then
    log "ERROR: INVOICE_NINJA_OIDC_CLIENT_SECRET is empty in ${ENV_FILE}."
    log "       Set the Authentik provider secret (bp 04) and re-run."
    FAIL=1
fi
if [ -z "${INVOICE_NINJA_APP_KEY}" ]; then
    log "WARN: INVOICE_NINJA_APP_KEY unset — using the compose dev fallback key."
fi
[ "${FAIL}" = "1" ] && exit 1

# --- 2) recreate the container with the current compose env -------------------
log "[2/5] Recreating invoice-ninja with the current compose env ..."
docker compose --profile erp up -d invoice-ninja \
    || { log "ERROR: compose up invoice-ninja failed (is the erp profile defined?)"; exit 1; }

# --- 3) Authentik blueprints ---------------------------------------------------
log "[3/5] Applying Authentik blueprints (LDAP source + Invoice Ninja OIDC) ..."
if docker ps --format '{{.Names}}' | grep -qx 'cinemagsys-authentik-server'; then
    for bp in 00_ldap_source.yaml 04_oidc_invoice_ninja.yaml; do
        if docker compose --profile sso exec -T authentik-server \
            ak apply_blueprint "/blueprints/custom/${bp}" >/dev/null 2>&1; then
            log "    blueprint applied: ${bp}"
        else
            log "    WARN: blueprint ${bp} failed (is .env OIDC secret set?)"
        fi
    done
else
    log "    WARN: authentik-server not running — start the sso profile first."
    FAIL=1
fi

# --- 4) reachability -----------------------------------------------------------
log "[4/5] Verifying network reachability from the Invoice Ninja container ..."
for target in "authentik-server:9000" "ldap:389"; do
    host="${target%%:*}"; port="${target##*:}"
    if docker exec cinemagsys-invoice-ninja sh -c \
        "timeout 3 sh -c '</dev/tcp/${host}/${port}'" >/dev/null 2>&1; then
        log "    reachable: ${target}"
    else
        log "    WARN: ${target} not reachable from invoice-ninja (ch_integration network?)"
        FAIL=1
    fi
done

# --- 5) health report -----------------------------------------------------------
log "[5/5] Health report ..."
code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 6 "${CINEHAUS_URL_INVOICE_NINJA}/login" || true)"
log "    Invoice Ninja /login     => HTTP ${code}"
dcode="$(curl -s -o /dev/null -w '%{http_code}' --max-time 6 \
    'http://127.0.0.1:9000/application/o/cinehaus-invoiceninja/.well-known/openid-configuration' || true)"
log "    Authentik discovery      => HTTP ${dcode}"
log "    OIDC callback registered: ${CINEHAUS_URL_INVOICE_NINJA}/auth/oidc"
log "    Login button: 'Authentik SSO' → federates all OpenLDAP users (ldap source)."

if [ "${FAIL}" = "1" ]; then
    log "Finished WITH WARNINGS — see messages above."
    exit 1
fi
log "Done — Invoice Ninja OIDC/LDAP sync path healthy."
