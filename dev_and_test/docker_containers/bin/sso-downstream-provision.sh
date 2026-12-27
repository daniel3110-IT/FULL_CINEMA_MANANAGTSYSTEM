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

# --- 3) Dolibarr + Invoice Ninja checklist --------------------------------
cat <<'EOF'
[sso-downstream] Remaining manual steps (UI, Dev/Test):
  Dolibarr   (http://localhost:8092):
    Setup → Modules → enable LDAP; Server ldap://ldap:389, base dc=cinehaus,dc=local,
    bind cn=svc_webapp,ou=services,dc=cinehaus,dc=local / ${LDAP_BIND_PASS} from .env,
    enable "create user from LDAP". Optional OIDC app exists (cinehaus-dolibarr).
  Invoice Ninja (http://localhost:8093):
    Settings → Integrations → OAuth / SSO; use the Authentik app cinehaus-invoiceninja
    (client id/secret from .env: INVOICE_NINJA_OIDC_CLIENT_ID / _SECRET).
EOF
