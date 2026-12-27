#!/usr/bin/env bash
# =============================================================================
# sso-auto-login-provision.sh — Rev. 103: seamless SSO for launcher + NC apps
#
# Orchestrates the single sign-on chain so a Management Center session (LDAP
# user) auto-authenticates every launcher target without a second prompt:
#   1) Nextcloud user_oidc provider (nc-oidc-provision.sh) + multi-backend
#      mapping (preferred_username = LDAP uid → no duplicate users)
#   2) Nextcloud user_ldap + Dolibarr LDAP login (ldap-login-provision.sh)
#   3) Invoice Ninja OIDC sync (invoice-ninja-sync.sh)
#   4) Launcher URL wiring check (Management Center → Services & Launcher)
#
# Usage (Dev/Test only, host):  bash dev_and_test/docker_containers/bin/sso-auto-login-provision.sh
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
APP_DIR="$(cd "${STACK_DIR}/../../app" && pwd)"
ENV_FILE="${STACK_DIR}/.env"
CONTAINER="${NC_CONTAINER:-cinemagsys-nextcloud}"

log() { printf '[sso-auto-login] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

occ() { docker exec -u www-data "${CONTAINER}" php occ "$@"; }

# --- 1) Nextcloud OIDC provider ------------------------------------------------
log "[1/5] Nextcloud user_oidc provider ..."
bash "${SCRIPT_DIR}/nc-oidc-provision.sh" || log "WARN: nc-oidc-provision.sh reported errors"

log "[2/5] Nextcloud user_oidc multi-backend + uid mapping ..."
if docker inspect "${CONTAINER}" >/dev/null 2>&1; then
    occ config:app:set user_oidc allow_other_auth_backends --value 1 >/dev/null 2>&1 || true
    occ config:app:set user_oidc allow_multiple_user_backends --value 1 >/dev/null 2>&1 || true
    occ config:app:set user_oidc single_logout --value 1 >/dev/null 2>&1 || true
    # Auto-redirect to Authentik when the browser can reach it (env opt-in).
    if [ "${NC_OIDC_AUTO_REDIRECT:-0}" = "1" ]; then
        occ config:app:set user_oidc auto_redirect_on_login --value 1 >/dev/null 2>&1 || true
        log "    auto_redirect_on_login = 1 (NC_OIDC_AUTO_REDIRECT=1)"
    else
        log "    auto_redirect_on_login left off — users start SSO via the launcher deep-link"
        log "    (/apps/user_oidc/login/authentik?redirect_url=… — probed by nc-oidc-provision.sh)."
    fi
else
    log "WARN: ${CONTAINER} not running — Nextcloud OIDC skipped."
fi

# --- 2) LDAP logins for Nextcloud + Dolibarr ------------------------------------
log "[3/5] LDAP login provisioning (Nextcloud + Dolibarr) ..."
bash "${SCRIPT_DIR}/ldap-login-provision.sh" || log "WARN: ldap-login-provision.sh reported errors"

# --- 3) Invoice Ninja -----------------------------------------------------------
log "[4/5] Invoice Ninja OIDC sync ..."
bash "${SCRIPT_DIR}/invoice-ninja-sync.sh" || log "WARN: invoice-ninja-sync.sh reported problems"

# --- 4) Launcher wiring check ------------------------------------------------------
log "[5/5] Checking the launcher deep-link wiring ..."
if grep -q "apps/user_oidc/login" "${APP_DIR}/includes/externe_portale.php" 2>/dev/null; then
    log "    externe_portale.php: Nextcloud app deep-links route via user_oidc ✓"
else
    log "    WARN: externe_portale.php does not route via user_oidc login"
fi
if grep -q "apps/user_oidc/login" "${APP_DIR}/includes/service_launcher.php" 2>/dev/null; then
    log "    service_launcher.php: Nextcloud tile routes via user_oidc ✓"
else
    log "    WARN: service_launcher.php Nextcloud tile missing the OIDC deep-link"
fi
log "Done. Verify in the browser: Management Center → Start & Übersicht → Services & Launcher."
