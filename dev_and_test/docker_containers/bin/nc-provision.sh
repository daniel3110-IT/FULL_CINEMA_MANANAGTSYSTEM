#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Nextcloud FULL auto-provisioning (Rev. 45)
#
# One idempotent command that, from a clean checkout:
#   1) generates the NCAdmin master-admin password (12 chars, mixed) + DB pass
#   2) writes them to dev_and_test/docker_containers/.env and test_credentials.md (gitignored)
#   3) starts nextcloud + its dedicated PostgreSQL (nextcloud-db) [+ collabora]
#   4) waits for the automatic occ maintenance:install to finish
#   5) sets trusted_domains (incl. detected host IP / reverse-proxy host)
#   6) enables apps: Office(richdocuments), Calendar, Contacts, Tasks, Deck,
#      Draw.io, Whiteboard, Talk
#   7) configures Nextcloud Office (Collabora :9980) incl. WOPI + local servers
#   8) configures user_ldap against OpenLDAP :389 (+ group mirroring + folders)
#
# Run on the HOST:   bash dev_and_test/docker_containers/bin/nc-provision.sh
# Re-runnable:       safe to run again (idempotent).
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1      # -> dev_and_test/docker_containers
log() { printf '[nc-provision] %s\n' "$*"; }

ENV_FILE=".env"
CRED_FILE="../../test_credentials.md"

[ -f "$ENV_FILE" ] || { log "FEHLER: dev_and_test/docker_containers/.env fehlt (cp .env.example .env)"; exit 1; }

# --- helpers ----------------------------------------------------------------
set_env() {   # key value -> set or replace KEY=... in .env (no sed escaping)
    local key="$1" val="$2"
    if grep -qE "^${key}=" "$ENV_FILE"; then
        awk -v k="$key" -v v="$val" 'BEGIN{FS="="} $1==k{$0=k"="v} {print}' "$ENV_FILE" > "$ENV_FILE.tmp"
        mv "$ENV_FILE.tmp" "$ENV_FILE"
    else
        printf '%s=%s\n' "$key" "$val" >> "$ENV_FILE"
    fi
}

gen_pass() {  # 12 chars incl. upper + lower + digit + special
    # NB: the tr set must NOT contain a stray '-' (it becomes an invalid range,
    # e.g. '_-+'). '-' is deliberately omitted from the allowed specials here.
    local pw
    while :; do
        pw="$(openssl rand -base64 128 | tr -dc 'A-Za-z0-9!@#$%^&*_+=' | head -c 12)"
        [ "${#pw}" -eq 12 ] || continue
        if printf '%s' "$pw" | grep -q '[[:upper:]]' && \
           printf '%s' "$pw" | grep -q '[[:lower:]]' && \
           printf '%s' "$pw" | grep -q '[[:digit:]]' && \
           printf '%s' "$pw" | grep -q '[^[:alnum:]]'; then
            printf '%s' "$pw"; return
        fi
    done
}

# --- 1) read the variables we need from .env ---------------------------------
# SAFE: do NOT `source` .env — values with spaces (NEXTCLOUD_TRUSTED_DOMAINS)
# would be executed as commands and abort under `set -e`.
env_get() { grep -E "^$1=" "$ENV_FILE" | tail -1 | cut -d= -f2- \
    | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"; return 0; }
NEXTCLOUD_ADMIN_USER="$(env_get NEXTCLOUD_ADMIN_USER)"
NEXTCLOUD_ADMIN_PASS="$(env_get NEXTCLOUD_ADMIN_PASS)"
NEXTCLOUD_DB_NAME="$(env_get NEXTCLOUD_DB_NAME)"
NEXTCLOUD_DB_USER="$(env_get NEXTCLOUD_DB_USER)"
NEXTCLOUD_DB_PASS="$(env_get NEXTCLOUD_DB_PASS)"
NEXTCLOUD_TRUSTED_DOMAINS="$(env_get NEXTCLOUD_TRUSTED_DOMAINS)"
LDAP_NC_BIND_PASS="$(env_get LDAP_NC_BIND_PASS)"
LDAP_ADMIN_PASS="$(env_get LDAP_ADMIN_PASS)"

# --- 2) generate credentials if missing/placeholder -------------------------
if [ "${NEXTCLOUD_ADMIN_USER:-}" != "NCAdmin" ]; then
    set_env NEXTCLOUD_ADMIN_USER NCAdmin
    NEXTCLOUD_ADMIN_USER=NCAdmin
fi
if [ -z "${NEXTCLOUD_ADMIN_PASS:-}" ] || [[ "${NEXTCLOUD_ADMIN_PASS:-}" == changeme* ]] \
   || [ "${#NEXTCLOUD_ADMIN_PASS}" -ne 12 ]; then
    NEXTCLOUD_ADMIN_PASS="$(gen_pass)"; set_env NEXTCLOUD_ADMIN_PASS "$NEXTCLOUD_ADMIN_PASS"
    log "Generated NCAdmin password (12 chars)."
fi
: "${NEXTCLOUD_DB_NAME:=nextcloud_db}"
: "${NEXTCLOUD_DB_USER:=nextcloud_app}"
set_env NEXTCLOUD_DB_NAME "$NEXTCLOUD_DB_NAME"
set_env NEXTCLOUD_DB_USER "$NEXTCLOUD_DB_USER"
if [ -z "${NEXTCLOUD_DB_PASS:-}" ] || [[ "${NEXTCLOUD_DB_PASS:-}" == changeme* ]]; then
    NEXTCLOUD_DB_PASS="$(gen_pass)"; set_env NEXTCLOUD_DB_PASS "$NEXTCLOUD_DB_PASS"
    log "Generated Nextcloud DB password."
fi

# --- 3) trusted domains (incl. detected host LAN IP) ------------------------
HOST_IP="$(ip -4 route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="src"){print $(i+1); exit}}' || true)"
TRUSTED="localhost 127.0.0.1 nextcloud cinehaus-nextcloud host.docker.internal"
[ -n "${HOST_IP:-}" ] && TRUSTED="$TRUSTED $HOST_IP"
set_env NEXTCLOUD_TRUSTED_DOMAINS "$TRUSTED"

# --- 4) write credentials file (gitignored) ---------------------------------
write_creds() {
    if [ -f "$CRED_FILE" ]; then
        awk '/^# === Nextcloud \(auto-provisioned/{f=1} /^# === End Nextcloud/{f=0;next} !f' \
            "$CRED_FILE" > "$CRED_FILE.tmp" && mv "$CRED_FILE.tmp" "$CRED_FILE"
    else
        printf '# CINEHAUS — Test & Simulation Credentials (generated)\n' > "$CRED_FILE"
    fi
    cat >> "$CRED_FILE" <<EOF

# === Nextcloud (auto-provisioned, Rev. 45) ===
- URL: http://localhost:8080
- Master admin user: ${NEXTCLOUD_ADMIN_USER}
- Master admin password: ${NEXTCLOUD_ADMIN_PASS}
- Database: PostgreSQL @ nextcloud-db:5432  db=${NEXTCLOUD_DB_NAME}  user=${NEXTCLOUD_DB_USER}  pass=${NEXTCLOUD_DB_PASS}
- LDAP: ldap://ldap:389  base=dc=cinehaus,dc=local  bind=cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local
- Collabora (Nextcloud Office): http://collabora:9980
# === End Nextcloud ===
EOF
    log "Wrote credentials to $CRED_FILE"
}
write_creds

# --- 5) start the stack -----------------------------------------------------
# Ensure the shared external network exists (normally created by preflight.sh).
docker network inspect cinemagsys_integration >/dev/null 2>&1 \
    || docker network create cinemagsys_integration >/dev/null 2>&1 || true
log "Starte nextcloud-db + nextcloud (+ collabora)..."
docker compose --profile nextcloud --profile office up -d nextcloud-db nextcloud collabora
# Bring up OpenLDAP too (identity profile) so user_ldap can bind to :389.
if [ -f bin/ldap-render.sh ]; then bash bin/ldap-render.sh >/dev/null 2>&1 || true; fi
docker compose --profile identity up -d ldap >/dev/null 2>&1 \
    || log "HINWEIS: ldap-Service konnte nicht gestartet werden (Profil identity)."

occ() { docker compose exec -T -u 33 nextcloud php occ "$@"; }

# --- 5.5) Nextcloud DB role/password sync (Rev. P2, N-02) -------------------
# If the postgres volume was initialised with an older .env (e.g. the
# "changeme-…" placeholder), the stored password no longer matches the freshly
# generated NEXTCLOUD_DB_PASS -> "nextcloud_app access denied" and the Nextcloud
# healthcheck stays on "starting". We re-sync the role password + DB
# idempotently over the local socket (no password needed inside the container).
log "Synchronisiere Nextcloud-DB-Rolle (${NEXTCLOUD_DB_USER}) ..."
db_ready=0
for _ in $(seq 1 30); do
    if docker compose exec -T nextcloud-db \
        pg_isready -U "${NEXTCLOUD_DB_USER}" >/dev/null 2>&1; then
        db_ready=1; break
    fi
    sleep 2
done
if [ "$db_ready" -eq 1 ]; then
    docker compose exec -T nextcloud-db \
        psql -U "${NEXTCLOUD_DB_USER}" -d postgres -v ON_ERROR_STOP=1 >/dev/null 2>&1 <<SQL || true
DO \$\$
BEGIN
   IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${NEXTCLOUD_DB_USER}') THEN
      CREATE ROLE "${NEXTCLOUD_DB_USER}" LOGIN PASSWORD '${NEXTCLOUD_DB_PASS}';
   END IF;
END
\$\$;
ALTER ROLE "${NEXTCLOUD_DB_USER}" WITH LOGIN PASSWORD '${NEXTCLOUD_DB_PASS}';
SELECT 'CREATE DATABASE "' || '${NEXTCLOUD_DB_NAME}' || '" OWNER "' || '${NEXTCLOUD_DB_USER}' || '"'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = '${NEXTCLOUD_DB_NAME}')\gexec
SQL
    log "Nextcloud-DB-Rolle/DB synchronisiert (N-02)."
else
    log "HINWEIS: nextcloud-db nicht rechtzeitig bereit – DB-Sync uebersprungen."
fi

# --- 5.6) Stale Nextcloud config repair (Rev. P2, N-02) ---------------------
# A persisted nextcloud_data volume may still carry a config.php from the old
# shared-MariaDB setup (dbtype=mysql, dbhost=db). Nextcloud then keeps getting
# "Access denied" and its healthcheck stalls on "starting". Detect that stale
# config and re-install against the dedicated PostgreSQL.
if docker compose exec -T -u 33 nextcloud test -f /var/www/html/config/config.php 2>/dev/null; then
    cfgtype="$(docker compose exec -T -u 33 nextcloud php -r \
        'require "/var/www/html/config/config.php"; echo trim(strtolower((string)($CONFIG["dbtype"] ?? "")));' \
        2>/dev/null || true)"
    cfghost="$(docker compose exec -T -u 33 nextcloud php -r \
        'require "/var/www/html/config/config.php"; echo trim((string)($CONFIG["dbhost"] ?? ""));' \
        2>/dev/null || true)"
    if [ "${cfgtype:-}" != "pgsql" ] || [ "${cfghost:-}" != "nextcloud-db" ]; then
        log "Veraltete Nextcloud-Config erkannt (dbtype=${cfgtype:-?}, dbhost=${cfghost:-?}) – Backup + PostgreSQL-Neuinstallation ..."
        docker compose exec -T -u 33 nextcloud sh -c \
            'cd /var/www/html/config && cp -p config.php "config.php.stale-$(date +%Y%m%d%H%M%S).bak" && rm -f config.php' \
            2>/dev/null || true
        docker compose exec -T -u 33 nextcloud php occ maintenance:install -n \
            --admin-user "$NEXTCLOUD_ADMIN_USER" --admin-pass "$NEXTCLOUD_ADMIN_PASS" \
            --data-dir /var/www/html/data \
            --database pgsql --database-name "$NEXTCLOUD_DB_NAME" \
            --database-user "$NEXTCLOUD_DB_USER" --database-host nextcloud-db \
            --database-pass "$NEXTCLOUD_DB_PASS" \
            || log "WARNUNG: occ maintenance:install (PostgreSQL) fehlgeschlagen – Logs pruefen."
        i=0
        for d in $TRUSTED; do
            occ config:system:set trusted_domains "$i" --value "$d" >/dev/null 2>&1 || true; i=$((i+1))
        done
    fi
fi

# --- 6) wait for the automatic occ maintenance:install ----------------------
log "Warte auf automatische Installation (occ status: installed true)..."
installed=0
for _ in $(seq 1 60); do
    if occ status 2>/dev/null | grep -qE 'installed: *true|"installed": *true'; then installed=1; break; fi
    sleep 5
done
[ "$installed" -eq 1 ] || { log "FEHLER: Nextcloud wurde nicht installiert (Logs: docker compose logs nextcloud)"; exit 1; }
log "Nextcloud ist installiert."

# --- 7) trusted domains via occ (env only applies on first install) ---------
i=0
for d in $TRUSTED; do
    occ config:system:set trusted_domains "$i" --value "$d" >/dev/null 2>&1 || true; i=$((i+1))
done

# --- 8) productivity & collaboration apps -----------------------------------
install_app() { occ app:install --force "$1" >/dev/null 2>&1 || true; occ app:enable "$1" >/dev/null 2>&1 || true; }
for app in calendar contacts tasks deck drawio richdocuments; do log "App: $app"; install_app "$app"; done
# Talk (spreed) with alias fallback
install_app spreed; occ app:enable talk >/dev/null 2>&1 || true
# Whiteboard: Nextcloud 29 -> integration_whiteboard; fallback to legacy whiteboard id
if ! occ app:install --force integration_whiteboard >/dev/null 2>&1; then
    occ app:install --force whiteboard >/dev/null 2>&1 || true
fi
occ app:enable integration_whiteboard >/dev/null 2>&1 || occ app:enable whiteboard >/dev/null 2>&1 || true

# --- 9) Nextcloud Office (Collabora :9980) ----------------------------------
if docker ps --filter name=cinemagsys-collabora --filter status=running -q 2>/dev/null | grep -q .; then
    log "Konfiguriere richdocuments (Nextcloud Office) -> http://collabora:9980 ..."
    occ config:app:set richdocuments wopi_url --value "http://collabora:9980" >/dev/null 2>&1 || true
    occ config:app:set richdocuments disable_certificate_verification --value yes >/dev/null 2>&1 || true
    occ config:app:set richdocuments wopi_allowlist --value "collabora:9980,localhost,127.0.0.1" >/dev/null 2>&1 || true
else
    log "HINWEIS: collabora läuft nicht – richdocuments-Konfiguration übersprungen."
fi

# --- 10) user_ldap against OpenLDAP -----------------------------------------
if docker compose ps --status running ldap 2>/dev/null | grep -q ldap; then
    log "Konfiguriere user_ldap (svc_nextcloud, read-only)..."
    install_app user_ldap
    CFG="$(occ ldap:show-config --output=json 2>/dev/null | grep -oE '"s[0-9]+"' | head -1 | tr -d '"' || true)"
    if [ -z "$CFG" ]; then
        CFG="$(occ ldap:create-empty-config 2>/dev/null | grep -oE 's[0-9]+' | head -1 || true)"
    fi
    [ -n "$CFG" ] || { log "FEHLER: keine LDAP-Config-ID ermittelbar"; exit 1; }
    log "LDAP-Config: $CFG"
    : "${LDAP_NC_BIND_PASS:?LDAP_NC_BIND_PASS fehlt in dev_and_test/docker_containers/.env}"
    : "${LDAP_ADMIN_PASS:?LDAP_ADMIN_PASS fehlt in dev_and_test/docker_containers/.env}"

    occ ldap:set-config "$CFG" ldapHost ldap
    occ ldap:set-config "$CFG" ldapPort 389
    occ ldap:set-config "$CFG" ldapBase "dc=cinehaus,dc=local"
    occ ldap:set-config "$CFG" ldapBaseUsers "ou=people,dc=cinehaus,dc=local"
    # Rev. 92: group base = base DN (finds the 16 ou=roles + 6 ou=departments
    # groups); the legacy ou=groups tier was removed completely.
    occ ldap:set-config "$CFG" ldapBaseGroups "dc=cinehaus,dc=local"
    occ ldap:set-config "$CFG" ldapAgentName "cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local"
    occ ldap:set-config "$CFG" ldapAgentPassword "$LDAP_NC_BIND_PASS"
    occ ldap:set-config "$CFG" ldapUserFilter "(objectClass=inetOrgPerson)"
    occ ldap:set-config "$CFG" ldapLoginFilter "(&(objectClass=inetOrgPerson)(|(uid=%uid)(mail=%uid)(mail=%uid@cinehaus.local)))"
    occ ldap:set-config "$CFG" ldapGroupFilter "(objectClass=groupOfUniqueNames)"
    occ ldap:set-config "$CFG" ldapGroupMemberAssocAttr uniqueMember
    occ ldap:set-config "$CFG" ldapExpertUsernameAttr uid
    occ ldap:set-config "$CFG" ldapEmailAttribute mail
    occ ldap:set-config "$CFG" ldapUserDisplayName cn
    occ ldap:set-config "$CFG" ldapConfigurationActive 1
    occ ldap:test-config "$CFG" || log "WARNUNG: ldap:test-config nicht OK (LDIF gerendert?)"

    # Rev. 92: 16 consolidated roles (ou=roles) as local NC groups.
    for group in cinema_management program_booking finance_controlling admin_it_compliance \
                 marketing_crm_pr events_b2b_vip customer_support boxoffice_sales \
                 usher_guest_service concessions_bar restaurant_catering kitchen_stewarding \
                 entertainment_host projection_media_tech facility_logistics safety_security_haccp; do
        occ group:add "$group" >/dev/null 2>&1 || true
    done

    # Rev. 92: LDAP admins (cinema_management role) → local NC "admin" group.
    ADMIN_UIDS="$(docker compose exec -T ldap ldapsearch -x \
        -D "cn=admin,dc=cinehaus,dc=local" -w "$LDAP_ADMIN_PASS" \
        -b "ou=roles,dc=cinehaus,dc=local" "(cn=cinema_management)" uniqueMember 2>/dev/null \
        | grep -E '^uniqueMember:' | sed -E 's/.*uid=([^,]+),.*/\1/' || true)"
    for uid in $ADMIN_UIDS; do
        occ user:add "$uid" >/dev/null 2>&1 || true
        occ group:adduser admin "$uid" >/dev/null 2>&1 || true
        log "NC-Admin gespiegelt: $uid"
    done
    occ user:list --output=json >/dev/null 2>&1 || true

    # --- Groupfolders je Rolle (idempotent) ---------------------------------
    install_app groupfolders
    if occ app:list 2>/dev/null | grep -q groupfolders; then
        ensure_folder() {   # name, group, permission(read|write)
            local name="$1" group="$2" perm="$3" folder_id
            folder_id="$(occ groupfolders:list --output=json 2>/dev/null \
                | tr ',' '\n' | grep -B1 -A1 "\"name\":\"$name\"" \
                | grep -oE '"id":[0-9]+' | head -1 | cut -d: -f2 || true)"
            if [ -z "$folder_id" ]; then
                occ groupfolders:create "$name" >/dev/null 2>&1 || true
                folder_id="$(occ groupfolders:list --output=json 2>/dev/null \
                    | tr ',' '\n' | grep -B1 -A1 "\"name\":\"$name\"" \
                    | grep -oE '"id":[0-9]+' | head -1 | cut -d: -f2 || true)"
            fi
            if [ -n "$folder_id" ]; then
                occ groupfolders:group "$folder_id" "$group" "$perm" >/dev/null 2>&1 || true
            fi
            log "Groupfolder $name -> $group ($perm) [id=${folder_id:-?}]"
        }
        # Rev. 92: group folders mapped to the 16 consolidated role CNs.
        ensure_folder "Leitung"       cinema_management      write
        ensure_folder "Programm"      program_booking        write
        ensure_folder "SOPs"          projection_media_tech  read
        ensure_folder "Technik"       projection_media_tech  write
        ensure_folder "Marketing"     marketing_crm_pr       write
        ensure_folder "Buchhaltung"   finance_controlling    write
        ensure_folder "Schichtplaene" boxoffice_sales        read
    fi
else
    log "HINWEIS: ldap-Service läuft nicht – user_ldap übersprungen (Profil: identity)."
fi

# --- 11) Authentik SSO (user_oidc) — Rev. 82 (profile sso) -----------------
# Seamless single sign-on: the user_oidc app trusts the Authentik OIDC provider
# (blueprint 02_oidc_nextcloud.yaml). Only configured when Authentik is running.
# NOTE (Dev): the discovery URI is the compose-internal address; browsers reach
# Authentik at http://localhost:9000 — a reverse proxy/origin fix for the
# browser-side authorization redirect is a documented follow-up (see docs).
if docker compose ps --status running authentik-server 2>/dev/null | grep -q authentik-server; then
    log "Konfiguriere user_oidc -> Authentik ..."
    NC_OIDC_ID="$(env_get NEXTCLOUD_OIDC_CLIENT_ID)"; NC_OIDC_ID="${NC_OIDC_ID:-cinehaus-nextcloud}"
    NC_OIDC_SECRET="$(env_get NEXTCLOUD_OIDC_CLIENT_SECRET)"
    NC_OIDC_DISCOVERY="$(env_get NEXTCLOUD_OIDC_DISCOVERY_URI)"
    NC_OIDC_DISCOVERY="${NC_OIDC_DISCOVERY:-http://authentik-server:9000/application/o/cinehaus-nextcloud/.well-known/openid-configuration}"
    install_app user_oidc
    if [ -n "${NC_OIDC_SECRET:-}" ]; then
        occ user_oidc:provider authentik \
            --client-id "$NC_OIDC_ID" \
            --client-secret "$NC_OIDC_SECRET" \
            --discovery-uri "$NC_OIDC_DISCOVERY" \
            --scope "openid profile email" \
            --unique-uid 0 \
            --auto-provision 2>/dev/null \
            || log "HINWEIS: user_oidc:provider – ggf. bereits konfiguriert."
    else
        log "HINWEIS: NEXTCLOUD_OIDC_CLIENT_SECRET fehlt – user_oidc uebersprungen."
    fi
else
    log "HINWEIS: Authentik laeuft nicht (Profil sso) – user_oidc uebersprungen."
fi

log "Fertig. Nextcloud: http://localhost:8080 · LDAP-UI: http://localhost:8085"
log "NCAdmin: ${NEXTCLOUD_ADMIN_USER} / Passwort siehe test_credentials.md"

# =============================================================================
# 12) Rev. 106: Nextcloud 35 hardening — skeleton OFF + automated tagging
# =============================================================================
# 12a) Disable the default skeleton (manual, sample photos, intro video) for
#      ALL new/synced accounts. Configured via occ — never by editing
#      /var/www/nextcloud/core/skeleton directly (survives image upgrades).
log "Disabling skeleton files for new accounts (skeletondirectory = empty) ..."
occ config:system:set skeletondirectory --value="" >/dev/null 2>&1 || true

# 12b) Automated tagging (Flow) — classification rules based on filename
#      patterns; persisted declaratively so re-provisioning re-applies them.
log "Enabling automated tagging (files_automatedtagging) ..."
install_app files_automatedtagging
RULE_JSON='[{"pattern":"^INV-","tag":"Rechnung"},{"pattern":"^CONTRACT-","tag":"Vertrag"},{"pattern":"^SCHEDULE-","tag":"Spielplan"},{"pattern":"^DCP-","tag":"DCP-Technik"},{"pattern":"^HR-","tag":"Personal"},{"pattern":"^POSTER-","tag":"Marketing-Assets"}]'
occ config:app:set files_automatedtagging mapping --value "$RULE_JSON" >/dev/null 2>&1 || true
# Alternative fallback: Nextcloud Flow (workflowengine) file-tagging workflows
# for the same patterns when the app exposes the flow API.
for rule in \
    "^INV-|Rechnung" "^CONTRACT-|Vertrag" "^SCHEDULE-|Spielplan" \
    "^DCP-|DCP-Technik" "^HR-|Personal" "^POSTER-|Marketing-Assets"; do
    pat="${rule%%|*}"; tag="${rule##*|}"
    occ config:app:set files_automatedtagging "rule_${tag}" \
        --value "{\"pattern\":\"${pat}\",\"tag\":\"${tag}\"}" >/dev/null 2>&1 || true
done
log "Automated tagging rules applied (INV/CONTRACT/SCHEDULE/DCP/HR/POSTER)."

# 12c) Talk (spreed) — TURN server from the Rev. 106 talk-turn container.
if occ app:list 2>/dev/null | grep -q spreed; then
    TURN_PASS="$(env_get TALK_TURN_PASS)"; TURN_PASS="${TURN_PASS:-talk-dev-pass}"
    occ config:app:set spreed turn_servers --value \
        "[{\"schemes\":\"turn\",\"server\":\"talk-turn:3478\",\"secret\":\"${TURN_PASS}\",\"protocols\":\"udp,tcp\"}]" \
        >/dev/null 2>&1 || true
    log "Talk TURN server configured (talk-turn:3478)."
fi
