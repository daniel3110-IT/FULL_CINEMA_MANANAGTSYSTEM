#!/usr/bin/env bash
# =============================================================================
# sso-downstream-provision.sh — Rev. 100
#
# Wrapper run on the HOST (Dev/Test only) after the stack is up:
#   1) applies the Nextcloud user_oidc provisioning (bin/nc-oidc-provision.sh)
#   2) verifies the Authentik OIDC discovery for all four application slugs
#   3) prints the remaining Dolibarr / Invoice Ninja login checklist
#
# Usage:  bash dev_and_test/docker_containers/bin/sso-downstream-provision.sh
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "${STACK_DIR}" || exit 1

log() { printf '[sso-downstream] %s\n' "$*"; }

# --- 1) Nextcloud user_oidc ------------------------------------------------
if [ -x "${SCRIPT_DIR}/nc-oidc-provision.sh" ] || [ -f "${SCRIPT_DIR}/nc-oidc-provision.sh" ]; then
    log "Nextcloud OIDC provisioning (nc-oidc-provision.sh) ..."
    bash "${SCRIPT_DIR}/nc-oidc-provision.sh" \
        || log "WARN: nc-oidc-provision.sh failed – is the nextcloud container running?"
fi

# --- 2) Authentik discovery check -----------------------------------------
check_slug() {
    local code
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 6 \
        "http://127.0.0.1:9000/application/o/$1/.well-known/openid-configuration" || true)"
    log "discovery $1 => HTTP $code"
    [ "$code" = "200" ]
}

ALL_OK=1
for slug in cinehaus cinehaus-nextcloud cinehaus-dolibarr cinehaus-invoiceninja; do
    check_slug "${slug}" || ALL_OK=0
done

if [ "${ALL_OK}" != "1" ]; then
    log "One or more OIDC applications are missing in Authentik."
    log "Run: bash bin/authentik-provision.sh   (applies the blueprints, idempotent)"
fi

# --- 2b) Rev. 106c: verify the effective Nextcloud SSO login route -----------
NC_PATH="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 \
    "http://localhost:8080/apps/user_oidc/login/authentik" || true)"
log "Nextcloud user_oidc login (authentik) => HTTP ${NC_PATH} (30x = redirect to Authentik)"

# --- 2c) Rev. 106c: Invoice Ninja auto-login hint ----------------------------
IN_CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 \
    "http://localhost:8093/login" || true)"
log "Invoice Ninja /login => HTTP ${IN_CODE} (30x with OIDC_AUTO=true when Authentik is reachable)"

# --- 3) Remaining service notes (Rev. 106c) --------------------------------
cat <<'EOF'
[sso-downstream] Status after provisioning (Rev. 106c):
  Nextcloud  (:8080) — user_oidc deep-link /apps/user_oidc/login/authentik
                       (auto-detected + cached in app/cache/nc_oidc_login_path.txt).
                       Authentik providers now use IMPLICIT consent (no consent click).
  Invoice Ninja (:8093) — OIDC_AUTO=true in docker-compose.yml: the login page
                       auto-redirects to Authentik (restart invoice-ninja to apply:
                       docker compose --profile erp up -d invoice-ninja).
  Dolibarr   (:8092) — native LDAP login only (run bin/ldap-login-provision.sh).
                       Zero-prompt browser SSO needs an Authentik proxy outpost
                       (ForwardAuth sidecar) — infrastructure decision, not applied.
EOF
