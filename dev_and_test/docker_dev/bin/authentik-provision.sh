#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Authentik zero-touch provisioning (Dev/Test SSO IdP)
#
# Idempotent helper run on the HOST before `docker compose --profile sso up`:
#   1) generates missing AUTHENTIK_*/CINEHAUS_SSO_* secrets into .env
#   2) starts the sso profile (server + worker + db + redis) + OpenLDAP
#   3) waits for the Authentik API to answer
#   4) blueprints are auto-applied by Authentik from the mounted /blueprints dir
#      (see authentik/blueprints/*.yaml + docker-compose.yml volume mount)
#   5) prints the admin URL + credentials hint
#
# Run on the HOST:   bash dev_and_test/docker_dev/bin/authentik-provision.sh
# Re-runnable:       safe to run again (idempotent – never overwrites set values)
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1      # -> dev_and_test/docker_dev
log() { printf '[authentik-provision] %s\n' "$*"; }

ENV_FILE=".env"
[ -f "$ENV_FILE" ] || { log "FEHLER: dev_and_test/docker_dev/.env fehlt (cp .env.example .env)"; exit 1; }

# --- helpers ----------------------------------------------------------------
env_get() { grep -E "^$1=" "$ENV_FILE" | tail -1 | cut -d= -f2- \
    | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"; return 0; }

set_env() {   # key value -> set or replace KEY=... in .env (no sed escaping)
    local key="$1" val="$2"
    if grep -qE "^${key}=" "$ENV_FILE"; then
        awk -v k="$key" -v v="$val" 'BEGIN{FS="="} $1==k{$0=k"="v} {print}' "$ENV_FILE" > "$ENV_FILE.tmp"
        mv "$ENV_FILE.tmp" "$ENV_FILE"
    else
        printf '%s=%s\n' "$key" "$val" >> "$ENV_FILE"
    fi
}

ensure_secret() {   # key hex-bytes
    local key="$1" bytes="${2:-32}" cur
    cur="$(env_get "$key" || true)"
    if [ -z "$cur" ] || [[ "$cur" == changeme* ]]; then
        set_env "$key" "$(openssl rand -hex "$bytes")"
        log "Generated $key."
    fi
}

# --- 1) ensure secrets exist in .env ----------------------------------------
ensure_secret AUTHENTIK_SECRET_KEY 32
ensure_secret AUTHENTIK_BOOTSTRAP_TOKEN 24
ensure_secret CINEHAUS_SSO_CLIENT_SECRET 24
ensure_secret NEXTCLOUD_OIDC_CLIENT_SECRET 24

[ -n "$(env_get AUTHENTIK_BOOTSTRAP_EMAIL || true)" ] || set_env AUTHENTIK_BOOTSTRAP_EMAIL "admin@cinehaus.local"
[ -n "$(env_get AUTHENTIK_POSTGRES_DB || true)" ] || set_env AUTHENTIK_POSTGRES_DB "authentik_db"
[ -n "$(env_get AUTHENTIK_POSTGRES_USER || true)" ] || set_env AUTHENTIK_POSTGRES_USER "authentik_app"
cur_db_pass="$(env_get AUTHENTIK_POSTGRES_PASS || true)"
if [ -z "$cur_db_pass" ] || [[ "$cur_db_pass" == changeme* ]]; then
    set_env AUTHENTIK_POSTGRES_PASS "$(openssl rand -hex 16)"
    log "Generated AUTHENTIK_POSTGRES_PASS."
fi
cur_cid="$(env_get CINEHAUS_SSO_CLIENT_ID || true)"
if [ -z "$cur_cid" ]; then
    set_env CINEHAUS_SSO_CLIENT_ID "cinehaus-web"
    log "Set CINEHAUS_SSO_CLIENT_ID=cinehaus-web."
fi

# --- 2) start the sso profile + OpenLDAP ------------------------------------
docker network inspect cinehaus_integration >/dev/null 2>&1 \
    || docker network create cinehaus_integration >/dev/null 2>&1 || true
if [ -f bin/ldap-render.sh ]; then bash bin/ldap-render.sh >/dev/null 2>&1 || true; fi
log "Starte Authentik (Profil sso) + OpenLDAP (Profil identity) ..."
docker compose --profile sso --profile identity up -d \
    authentik-db authentik-redis authentik-server authentik-worker ldap

# --- 3) wait for the Authentik API -----------------------------------------
log "Warte auf Authentik API (http://127.0.0.1:9000) ..."
ready=0
for _ in $(seq 1 60); do
    if curl -fsS "http://127.0.0.1:9000/-/health/live/" >/dev/null 2>&1; then
        ready=1; break
    fi
    sleep 3
done

if [ "$ready" -eq 1 ]; then
    log "Authentik API bereit."
    log "Blueprints werden automatisch aus dem gemounteten /blueprints-Verzeichnis"
    log "angewendet (Authentik Blueprint-Watcher). Pruefe: docker compose logs authentik-worker"
else
    log "HINWEIS: Authentik API noch nicht erreichbar – Logs: docker compose logs authentik-server"
fi

log "Fertig. Admin-UI: http://localhost:9000  (User: $(env_get AUTHENTIK_BOOTSTRAP_EMAIL || true))"
log "CINEHAUS OIDC: issuer=http://authentik-server:9000/application/o/cinehaus/"
