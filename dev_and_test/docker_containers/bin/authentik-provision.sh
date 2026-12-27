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
# Run on the HOST:   bash dev_and_test/docker_containers/bin/authentik-provision.sh
# Re-runnable:       safe to run again (idempotent – never overwrites set values)
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1      # -> dev_and_test/docker_containers
log() { printf '[authentik-provision] %s\n' "$*"; }

ENV_FILE=".env"
[ -f "$ENV_FILE" ] || { log "FEHLER: dev_and_test/docker_containers/.env fehlt (cp .env.example .env)"; exit 1; }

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
# Rev. 100: downstream OIDC clients (Dolibarr + Invoice Ninja blueprints).
ensure_secret DOLIBARR_OIDC_CLIENT_SECRET 24
ensure_secret INVOICE_NINJA_OIDC_CLIENT_SECRET 24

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
docker network inspect cinemagsys_integration >/dev/null 2>&1 \
    || docker network create cinemagsys_integration >/dev/null 2>&1 || true
if [ -f bin/ldap-render.sh ]; then bash bin/ldap-render.sh >/dev/null 2>&1 || true; fi
log "Starte Authentik DB + Redis ..."
docker compose --profile sso up -d authentik-db authentik-redis

# --- 2b) DB-Rollenpasswort mit .env abgleichen (idempotent) ------------------
# Rev. 88: POSTGRES_PASSWORD wird vom postgres-Image NUR bei der Erst-
# initialisierung des Volumes gesetzt. Ein bestehendes Volume behaelt das
# ALTE Rollen-Passwort – server/worker laufen dann in "password
# authentication failed" (Retry-Loop). Deshalb die Rolle hier per local
# trust (unix socket) auf den .env-Wert setzen, BEVOR server/worker starten.
log "Synchronisiere PostgreSQL-Rollenpasswort mit .env ..."
db_user="$(env_get AUTHENTIK_POSTGRES_USER || true)"; db_user="${db_user:-authentik_app}"
db_name="$(env_get AUTHENTIK_POSTGRES_DB || true)"; db_name="${db_name:-authentik_db}"
for _ in $(seq 1 40); do
    if docker exec cinemagsys-authentik-db pg_isready -U "$db_user" -d "$db_name" >/dev/null 2>&1; then break; fi
    sleep 1
done
pw_sql="${cur_db_pass//\'/\'\'}"
docker exec cinemagsys-authentik-db psql -U "$db_user" -d "$db_name" -v ON_ERROR_STOP=1 \
    -c "ALTER ROLE \"$db_user\" WITH PASSWORD '$pw_sql';" >/dev/null \
    || log "WARN: Passwort-Sync fehlgeschlagen – siehe docker logs cinemagsys-authentik-db"

log "Starte Authentik (server + worker) + OpenLDAP (Profil identity) ..."
docker compose --profile sso --profile identity up -d \
    authentik-server authentik-worker ldap

# --- 3) wait for the Authentik API -----------------------------------------
log "Warte auf Authentik API (http://127.0.0.1:9000) ..."
ready=0
for _ in $(seq 1 60); do
    if curl -fsS "http://127.0.0.1:9000/-/health/live/" >/dev/null 2>&1; then
        ready=1; break
    fi
    sleep 3
done

# --- 4) verify OIDC discovery; apply blueprints explicitly when missing ----
# Rev. 100: the 404 "OIDC discovery failed" in the CineHouse admin panel means
# the Authentik application/provider (blueprint) was never applied. The worker
# normally applies /blueprints automatically; when it did not (fresh worker,
# crashed task, un-bootstrapped DB) we apply them explicitly here.
oidc_ready() {   # slug -> 0 when the discovery document returns HTTP 200
    local code
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 8 \
        "http://127.0.0.1:9000/application/o/$1/.well-known/openid-configuration" || true)"
    [ "$code" = "200" ]
}

apply_blueprints() {
    local bp
    for bp in 00_ldap_source.yaml 01_oidc_cinehaus.yaml 02_oidc_nextcloud.yaml \
              03_oidc_dolibarr.yaml 04_oidc_invoice_ninja.yaml; do
        [ -f "authentik/blueprints/$bp" ] || continue
        log "Applying blueprint $bp ..."
        docker compose --profile sso exec -T authentik-server \
            ak apply_blueprint "/blueprints/custom/$bp" >/dev/null 2>&1 \
            || log "WARN: apply_blueprint $bp failed – see docker compose logs authentik-server"
    done
}

if [ "$ready" -eq 1 ]; then
    log "Authentik API bereit."
    if oidc_ready cinehaus && oidc_ready cinehaus-nextcloud \
       && oidc_ready cinehaus-dolibarr && oidc_ready cinehaus-invoiceninja; then
        log "OIDC discovery OK (cinehaus, nextcloud, dolibarr, invoiceninja)."
    else
        log "OIDC discovery NOT 200 – applying blueprints explicitly ..."
        apply_blueprints
        if oidc_ready cinehaus && oidc_ready cinehaus-nextcloud \
           && oidc_ready cinehaus-dolibarr && oidc_ready cinehaus-invoiceninja; then
            log "OIDC discovery OK after blueprint apply."
        else
            log "WARN: OIDC discovery still failing (cinehaus / cinehaus-nextcloud)."
            log "      Blueprint log: docker compose logs authentik-worker | grep -i blueprint"
            log "      Un-bootstrapped Authentik DB (default flows missing)? Reset the"
            log "      Authentik volumes once, then re-run this script:"
            log "      docker compose --profile sso rm -sf authentik-server authentik-worker authentik-db"
            log "      docker volume rm \$(docker volume ls -q --filter name=authentik_db_data)"
            log "      bash bin/authentik-provision.sh"
        fi
    fi
else
    log "HINWEIS: Authentik API noch nicht erreichbar – Logs: docker compose logs authentik-server"
fi

log "Fertig. Admin-UI: http://localhost:9000  (User: $(env_get AUTHENTIK_BOOTSTRAP_EMAIL || true))"
log "CINEHAUS OIDC: issuer=http://authentik-server:9000/application/o/cinehaus/"
log "Nextcloud OIDC: bash bin/nc-oidc-provision.sh (after the stack is up)"
