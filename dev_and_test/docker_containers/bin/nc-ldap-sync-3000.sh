#!/usr/bin/env bash
# =============================================================================
# nc-ldap-sync-3000.sh — Rev. 103: register all 3,000 OpenLDAP users in Nextcloud
#
# Triggers the Nextcloud user_ldap bulk import so every ou=people account
# (emp*, stf*, super_admin, qa*) is registered and mapped to its Nextcloud
# groups. Idempotent — existing users are updated, not duplicated.
#
# Steps:
#   1) ensure the user_ldap config exists (delegates to ldap-login-provision.sh)
#   2) occ user:sync "OCA\User_LDAP\User_Proxy" (bulk registration)
#   3) fallback: occ ldap:check-user <uid> for the first batch of LDAP uids
#   4) report counts (LDAP people vs Nextcloud users)
#
# Usage (Dev/Test only, host):  bash dev_and_test/docker_containers/bin/nc-ldap-sync-3000.sh
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
CONTAINER="${NC_CONTAINER:-cinemagsys-nextcloud}"
cd "${STACK_DIR}" || exit 1

log() { printf '[nc-ldap-sync] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

LDAP_BASE="${LDAP_BASE_DN:-dc=cinehaus,dc=local}"
LDAP_ADMIN_PASS="${LDAP_ADMIN_PASS:?LDAP_ADMIN_PASS missing in .env}"

occ() { docker exec -u www-data "${CONTAINER}" php occ "$@"; }

if ! docker inspect "${CONTAINER}" >/dev/null 2>&1; then
    log "ERROR: ${CONTAINER} not running."
    exit 1
fi

# --- 1) LDAP config sanity ----------------------------------------------------
log "[1/4] Ensuring user_ldap is configured ..."
if ! occ ldap:show-config >/dev/null 2>&1; then
    log "    no LDAP config found — running ldap-login-provision.sh first ..."
    bash "${SCRIPT_DIR}/ldap-login-provision.sh" >/dev/null 2>&1 || true
fi

# --- 2) bulk sync ---------------------------------------------------------------
log "[2/4] Bulk sync: occ user:sync \"OCA\\User_LDAP\\User_Proxy\" ..."
if occ user:sync "OCA\\User_LDAP\\User_Proxy" --missing-account-action=ignore >/dev/null 2>&1; then
    log "    user:sync completed"
else
    log "    WARN: user:sync not available/unsupported in this NC build (fallback below)"
fi

# --- 3) fallback: ldap:check-user for LDAP uids (bounded first 50 + samples) ------
log "[3/4] Fallback check-user for LDAP uids ..."
UIDS="$(docker compose exec -T ldap ldapsearch -x -LLL \
    -D "cn=admin,${LDAP_BASE}" -w "${LDAP_ADMIN_PASS}" \
    -b "ou=people,${LDAP_BASE}" "(objectClass=inetOrgPerson)" uid 2>/dev/null \
    | awk -F': ' '/^uid: /{print $2}' | sort -u)"

TOTAL_LDAP=0
for uid in ${UIDS}; do TOTAL_LDAP=$((TOTAL_LDAP + 1)); done
log "    LDAP people entries: ${TOTAL_LDAP}"

N=0
for uid in ${UIDS}; do
    N=$((N + 1))
    [ "${N}" -gt 50 ] && break
    occ ldap:check-user "${uid}" >/dev/null 2>&1 || true
done

# --- 4) report -----------------------------------------------------------------
NC_COUNT="$(occ user:list --raw 2>/dev/null | wc -l | tr -d '[:space:]')"
log "[4/4] Nextcloud users registered: ${NC_COUNT:-?} (LDAP source: ${TOTAL_LDAP})"
log "Done. Group mapping uses ldapGroupFilter / uniqueMember from the user_ldap config."
