#!/usr/bin/env bash
# =============================================================================
# nc-oidc-provision.sh — Nextcloud Authentik OIDC auto-login (Rev. 94)
#
# Enables the user_oidc app in the running Nextcloud container, registers the
# Authentik OIDC provider and switches on the automatic login redirect so staff
# launched from the Management Center Services & Launcher land signed-in
# (no manual Nextcloud login form). See docs/external-services-sso.md §3.
#
# Usage (Dev/Test only, human-run):
#   bash dev_and_test/docker_containers/bin/nc-oidc-provision.sh
# Requires: NEXTCLOUD_OIDC_CLIENT_ID / NEXTCLOUD_OIDC_CLIENT_SECRET in .env
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
CONTAINER="${NC_CONTAINER:-cinemagsys-nextcloud}"

if [[ -f "${ENV_FILE}" ]]; then
  # shellcheck disable=SC1090
  set -a; source "${ENV_FILE}"; set +a
fi

: "${NEXTCLOUD_OIDC_CLIENT_ID:=cinehaus-nextcloud}"
: "${NEXTCLOUD_OIDC_CLIENT_SECRET:=}"

if [[ -z "${NEXTCLOUD_OIDC_CLIENT_SECRET}" ]]; then
  echo "ERROR: NEXTCLOUD_OIDC_CLIENT_SECRET is empty — set it in ${ENV_FILE} first." >&2
  exit 1
fi

occ() {
  docker exec -u www-data "${CONTAINER}" php occ "$@"
}

echo "[1/4] Enabling user_oidc app …"
occ app:enable user_oidc

echo "[2/4] Allow local remote servers (Authentik runs on the compose network) …"
occ config:app:set user_oidc allow_local_remote_servers --value 1

echo "[3/4] Registering the Authentik OIDC provider …"
occ user_oidc:provider authentik \
  --clientid="${NEXTCLOUD_OIDC_CLIENT_ID}" \
  --clientsecret="${NEXTCLOUD_OIDC_CLIENT_SECRET}" \
  --discoveryuri="http://authentik-server:9000/application/o/cinehaus-nextcloud/.well-known/openid-configuration" \
  --scope="openid email profile" \
  --uid-claim=preferred_username \
  --mapping-uid=preferred_username

echo "[4/4] Session lifetime + OIDC auto-redirect (opt-in) …"
occ config:system:set allow_local_remote_servers --value true --type boolean
# Rev. 97: 4-hour Nextcloud sessions (14400 s) — antipattern to the broken
# "?direct=1" login loop; auto SSO login never drops users on refresh.
occ config:system:set session_lifetime --value 14400 --type integer
# Rev. 101: the auto-redirect pointed at the compose-internal authorize URL and
# locked users out of the LDAP login form (user_ldap) → OFF by default; enable
# explicitly with NC_OIDC_AUTO_REDIRECT=1 when Authentik is browser-reachable.
occ config:app:set user_oidc auto_redirect_on_login --value "${NC_OIDC_AUTO_REDIRECT:-0}"

echo "Done. Nextcloud SSO entry point: http://localhost:8080/apps/user_oidc/login/1"
