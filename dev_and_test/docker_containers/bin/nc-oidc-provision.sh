#!/usr/bin/env bash
# =============================================================================
# nc-oidc-provision.sh — Nextcloud Authentik OIDC auto-login (Rev. 94, 106c)
#
# Rev. 106c: fixes "Seite nicht gefunden (404)" on /apps/user_oidc/login/1.
#   - registers the provider with the option names the installed user_oidc
#     version actually accepts (--clientid vs. --client-id, detected from
#     `occ user_oidc:provider --help`)
#   - probes the live login route (identifier "authentik" vs. numeric id)
#   - persists the working path to .env (CINEHAUS_NC_OIDC_LOGIN_PATH) AND to
#     app/cache/nc_oidc_login_path.txt (read by externe_portale.php without a
#     container restart — the app dir is bind-mounted)
#
# Usage (Dev/Test only, human-run on the HOST, idempotent):
#   bash dev_and_test/docker_containers/bin/nc-oidc-provision.sh
# Requires: NEXTCLOUD_OIDC_CLIENT_ID / NEXTCLOUD_OIDC_CLIENT_SECRET in .env
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
APP_CACHE="${STACK_DIR}/../../app/cache"
CONTAINER="${NC_CONTAINER:-cinemagsys-nextcloud}"
NC_BASE="${NC_BASE:-http://localhost:8080}"

log() { printf '[nc-oidc] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
  # shellcheck disable=SC1090
  set -a; source "${ENV_FILE}"; set +a
fi

set_env() {   # key value -> set or replace KEY=... in .env
    local key="$1" val="$2"
    if grep -qE "^${key}=" "${ENV_FILE}"; then
        awk -v k="$key" -v v="$val" 'BEGIN{FS="="} $1==k{$0=k"="v} {print}' "${ENV_FILE}" > "${ENV_FILE}.tmp"
        mv "${ENV_FILE}.tmp" "${ENV_FILE}"
    else
        printf '%s=%s\n' "$key" "$val" >> "${ENV_FILE}"
    fi
}

: "${NEXTCLOUD_OIDC_CLIENT_ID:=cinehaus-nextcloud}"
: "${NEXTCLOUD_OIDC_CLIENT_SECRET:=}"
if [[ -z "${NEXTCLOUD_OIDC_CLIENT_SECRET}" ]]; then
  log "ERROR: NEXTCLOUD_OIDC_CLIENT_SECRET is empty — set it in ${ENV_FILE} first."
  exit 1
fi

occ() { docker exec -u www-data "${CONTAINER}" php occ "$@"; }

# --- 1) user_oidc app + local remote servers --------------------------------
log "[1/5] Enabling user_oidc app …"
occ app:enable user_oidc || log "WARN: app:enable user_oidc failed"
occ config:app:set user_oidc allow_local_remote_servers --value 1 \
  || log "WARN: allow_local_remote_servers not set"
log "[2/5] System local remote servers + session lifetime …"
occ config:system:set allow_local_remote_servers --value true --type boolean \
  || log "WARN: system allow_local_remote_servers not set"
occ config:system:set session_lifetime --value 72000 --type integer \
  || log "WARN: session_lifetime not set"
# Rev. 106f: disable the Nextcloud skeleton (sample manual/photos/intro video)
# for NEW accounts — empty personal file root on first login (client order).
occ config:system:set skeletondirectory --value="" \
  || log "WARN: skeletondirectory not set"
# Rev. 106j: super_admin is the system admin account → Nextcloud admin group.
occ group:adduser admin super_admin >/dev/null 2>&1 || true

# --- 3) register / update the Authentik provider (option names detected) ----
# Rev. 106c: user_oidc versions differ in their occ option style
# (--clientid/--clientsecret/--discoveryuri vs. --client-id/…). Read the
# command help and use what the installed version really offers.
PROVIDER_HELP="$(occ user_oidc:provider --help 2>&1 || true)"
pick_flag() {   # pick_flag "cand1" "cand2" ... -> first option found in help
  local c
  for c in "$@"; do
    if printf '%s' "${PROVIDER_HELP}" | grep -q -- "$c"; then printf '%s' "$c"; return 0; fi
  done
  return 1
}
F_CLIENTID="$(pick_flag --clientid --client-id || echo '--clientid')"
F_SECRET="$(pick_flag --clientsecret --client-secret || echo '--clientsecret')"
F_DISCOVERY="$(pick_flag --discoveryuri --discovery-uri || echo '--discoveryuri')"
F_SCOPE="$(pick_flag --scope || true)"
F_UIDCLAIM="$(pick_flag --uid-claim || true)"
F_MAPPINGUID="$(pick_flag --mapping-uid || true)"
DISCOVERY_URI="http://authentik-server:9000/application/o/cinehaus-nextcloud/.well-known/openid-configuration"

log "[3/5] Registering the Authentik OIDC provider (options: ${F_CLIENTID} ${F_SECRET} ${F_DISCOVERY}) …"
REG_ARGS=("${F_CLIENTID}=${NEXTCLOUD_OIDC_CLIENT_ID}" "${F_SECRET}=${NEXTCLOUD_OIDC_CLIENT_SECRET}" "${F_DISCOVERY}=${DISCOVERY_URI}")
[ -n "${F_SCOPE}" ] && REG_ARGS+=("${F_SCOPE}=openid email profile")
[ -n "${F_UIDCLAIM}" ] && REG_ARGS+=("${F_UIDCLAIM}=preferred_username")
[ -n "${F_MAPPINGUID}" ] && REG_ARGS+=("${F_MAPPINGUID}=preferred_username")
if ! occ user_oidc:provider authentik "${REG_ARGS[@]}"; then
  log "WARN: user_oidc:provider reported an error (provider may already exist — continuing)."
fi

# --- 4) probe the live login route ------------------------------------------
# A working /apps/user_oidc/login/<provider> answers with a 30x redirect to
# Authentik (Location contains /application/o/). Everything else (404) means
# the route/provider is missing.
probe_login() {   # probe_login <path> -> 0 when it redirects to Authentik
  local hdr
  hdr="$(curl -s -o /dev/null -D - --max-time 5 "${NC_BASE}$1" 2>/dev/null || true)"
  printf '%s' "${hdr}" | head -1 | grep -qE 'HTTP/[0-9.]+ 30[2378]' || return 1
  printf '%s' "${hdr}" | grep -qi '^location:.*application/o' || return 1
  return 0
}

LOGIN_PATH=""
log "[4/5] Probing user_oidc login routes …"
for cand in "/apps/user_oidc/login/authentik" "/apps/user_oidc/login/1"; do
  code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 "${NC_BASE}${cand}" || true)"
  if probe_login "${cand}"; then
    LOGIN_PATH="${cand}"
    log "    ${cand} -> HTTP ${code} (redirects to Authentik) ✓"
    break
  fi
  log "    ${cand} -> HTTP ${code} (not usable)"
done

if [ -n "${LOGIN_PATH}" ]; then
  mkdir -p "${APP_CACHE}"
  printf '%s' "${LOGIN_PATH}" > "${APP_CACHE}/nc_oidc_login_path.txt"
  chmod 644 "${APP_CACHE}/nc_oidc_login_path.txt" 2>/dev/null || true
  set_env CINEHAUS_NC_OIDC_LOGIN_PATH "${LOGIN_PATH}"
  log "Persisted login path: ${LOGIN_PATH} (app/cache + .env)"
else
  log "WARN: no working user_oidc login route found."
  log "      Checks:  docker compose ps nextcloud   ·   docker compose logs nextcloud"
  log "      Provider: docker exec -u www-data ${CONTAINER} php occ user_oidc:provider --help"
  log "      Authentik app cinehaus-nextcloud present?  bash bin/authentik-provision.sh"
fi

# --- 5) auto-redirect stays OFF (opt-in) ------------------------------------
log "[5/5] Session lifetime + OIDC auto-redirect (opt-in) …"
occ config:app:set user_oidc auto_redirect_on_login --value "${NC_OIDC_AUTO_REDIRECT:-0}" \
  || log "WARN: auto_redirect_on_login not set"

log "Done. Nextcloud SSO entry: ${NC_BASE}${LOGIN_PATH:-/apps/user_oidc/login/authentik}"

