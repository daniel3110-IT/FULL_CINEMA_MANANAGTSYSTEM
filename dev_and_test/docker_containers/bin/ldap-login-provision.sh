#!/usr/bin/env bash
# =============================================================================
# ldap-login-provision.sh — Rev. 101: OpenLDAP login for the connected services
#
# Fixes "can't login with OpenLDAP account" on:
#   Nextcloud (:8080)     → user_ldap app (bind svc_nextcloud) + OIDC auto-redirect OFF
#   Dolibarr  (:8092)     → conf.php LDAP password auth + LDAP module constants
#                            + llx_user import of all ou=people accounts
#   Invoice Ninja (:8093) → generic OIDC via Authentik (OIDC_* compose env; the
#                            Authentik LDAP source accepts the OpenLDAP creds)
#
# Why this is needed:
#   - dolibarr/invoice-ninja were NOT on the `ch_integration` network → they
#     could not reach `ldap:389` or `authentik-server:9000` by Docker DNS.
#   - Dolibarr only authenticates against LDAP when conf.php carries the
#     $dolibarr_main_auth_ldap_* settings (wiki.dolibarr.org: Module LDAP).
#   - Nextcloud user_oidc auto_redirect_on_login pointed at a compose-internal
#     authorize URL → the login form (with the LDAP tab) was unreachable.
#
# Usage (Dev/Test only, human-run on the HOST, idempotent):
#   bash dev_and_test/docker_containers/bin/ldap-login-provision.sh
#
# Resilience note: intentionally NO 'set -euo pipefail' — every step is
# idempotent and logs WARN instead of aborting the remaining services.
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
cd "${STACK_DIR}" || exit 1

log()  { printf '[ldap-login] %s\n' "$*"; }
fail() { printf '[ldap-login] FAIL: %s\n' "$*" >&2; exit 1; }

# Rev. 101: readiness helper — poll a command every 3 s until it succeeds.
# Used when stack.sh / ContainerControl call this script right after compose up
# (containers may still be booting).
wait_until() {   # secs cmd...
    local secs="$1"; shift
    local i=0
    while [ "${i}" -lt "${secs}" ]; do
        "$@" >/dev/null 2>&1 && return 0
        sleep 3; i=$((i+3))
    done
    return 1
}

command -v docker >/dev/null 2>&1 || fail "docker CLI not found"
[ -f "${ENV_FILE}" ] || fail "${ENV_FILE} missing (cp .env.example .env)"

# shellcheck disable=SC1090
set -a; . "${ENV_FILE}"; set +a

: "${LDAP_BIND_PASS:?LDAP_BIND_PASS fehlt in .env}"
: "${LDAP_NC_BIND_PASS:?LDAP_NC_BIND_PASS fehlt in .env}"
: "${LDAP_ADMIN_PASS:?LDAP_ADMIN_PASS fehlt in .env}"

LDAP_BASE="${LDAP_BASE_DN:-dc=cinehaus,dc=local}"
ERP_DB_ROOT="${ERP_DB_ROOT_PASS:-erp-root-dev}"
DOLI_DB="${DOLIBARR_DB_NAME:-dolibarr}"
NC_CT="cinemagsys-nextcloud"
DOLI_CT="cinemagsys-dolibarr"
ERP_CT="cinemagsys-erp-db"

# --- 0) hosts helper: the browser must resolve authentik-server --------------
# Discovery runs server-side (docker DNS), so Authentik answers with absolute
# URLs on http://authentik-server:9000 — the browser reaches the same endpoint
# on the loopback-published port when
#     127.0.0.1 authentik-server
# is present in the host /etc/hosts (idempotent, loopback only).
if ! grep -qE '^[^#]*\bauthentik-server\b' /etc/hosts 2>/dev/null; then
    if sudo -n true 2>/dev/null; then
        printf '127.0.0.1 authentik-server\n' | sudo tee -a /etc/hosts >/dev/null \
            && log "/etc/hosts: 127.0.0.1 authentik-server added."
    else
        log "ACTION REQUIRED (browser SSO): echo '127.0.0.1 authentik-server' | sudo tee -a /etc/hosts"
    fi
else
    log "/etc/hosts already resolves authentik-server."
fi

# --- 1) (re)create existing dolibarr + invoice-ninja containers so the new ----
#    compose env/network applies (ch_integration + Invoice Ninja OIDC_* env).
#    Only containers that already exist are touched — starting other services
#    never bootstraps the ERP profile implicitly (ContainerControl-safe).
for svc in dolibarr invoice-ninja; do
    cname="cinemagsys-${svc}"
    if docker inspect "${cname}" >/dev/null 2>&1; then
        log "Recreating ${svc} (compose env/network) ..."
        docker compose --profile erp up -d "${svc}" \
            || log "WARN: compose up ${svc} failed – is the erp profile up?"
    fi
done

# --- 2) Nextcloud: user_ldap + disable broken OIDC auto-redirect -------------
if ! docker inspect "${NC_CT}" >/dev/null 2>&1; then
    log "WARN: ${NC_CT} not running – Nextcloud LDAP skipped."
elif ! wait_until 180 docker exec -u www-data "${NC_CT}" php occ status; then
    log "WARN: Nextcloud not ready (occ status) – user_ldap skipped; re-run later."
else
    occ() { docker exec -u www-data "${NC_CT}" php occ "$@"; }
    log "Nextcloud: configuring user_ldap (svc_nextcloud, read-only) ..."
    occ app:enable user_ldap >/dev/null 2>&1 || true
    CFG="$(occ ldap:show-config --output=json 2>/dev/null | grep -oE '"s[0-9]+"' | head -1 | tr -d '"' || true)"
    if [ -z "${CFG}" ]; then
        CFG="$(occ ldap:create-empty-config 2>/dev/null | grep -oE 's[0-9]+' | head -1 || true)"
    fi
    if [ -n "${CFG}" ]; then
        occ ldap:set-config "${CFG}" ldapHost ldap >/dev/null
        occ ldap:set-config "${CFG}" ldapPort 389 >/dev/null
        occ ldap:set-config "${CFG}" ldapBase "${LDAP_BASE}" >/dev/null
        occ ldap:set-config "${CFG}" ldapBaseUsers "ou=people,${LDAP_BASE}" >/dev/null
        occ ldap:set-config "${CFG}" ldapBaseGroups "${LDAP_BASE}" >/dev/null
        occ ldap:set-config "${CFG}" ldapAgentName "cn=svc_nextcloud,ou=services,${LDAP_BASE}" >/dev/null
        occ ldap:set-config "${CFG}" ldapAgentPassword "${LDAP_NC_BIND_PASS}" >/dev/null
        occ ldap:set-config "${CFG}" ldapUserFilter "(objectClass=inetOrgPerson)" >/dev/null
        occ ldap:set-config "${CFG}" ldapLoginFilter "(&(objectClass=inetOrgPerson)(|(uid=%uid)(mail=%uid)(mail=%uid@cinehaus.local)))" >/dev/null
        occ ldap:set-config "${CFG}" ldapGroupFilter "(objectClass=groupOfUniqueNames)" >/dev/null
        occ ldap:set-config "${CFG}" ldapGroupMemberAssocAttr uniqueMember >/dev/null
        occ ldap:set-config "${CFG}" ldapExpertUsernameAttr uid >/dev/null
        occ ldap:set-config "${CFG}" ldapEmailAttribute mail >/dev/null
        occ ldap:set-config "${CFG}" ldapUserDisplayName cn >/dev/null
        occ ldap:set-config "${CFG}" ldapConfigurationActive 1 >/dev/null
        occ ldap:test-config "${CFG}" || log "WARN: ldap:test-config not OK – run bin/ldap-render.sh / ldap-reset.sh?"
        log "Nextcloud: user_ldap ready (config ${CFG}, login = LDAP uid e.g. l.bergmann)."
    else
        log "WARN: Nextcloud LDAP config id not resolvable – run bin/nc-provision.sh instead."
    fi
    # Rev. 101: the OIDC auto-redirect pointed at a compose-internal authorize
    # URL and locked users out of the LDAP login form → switch it OFF.
    occ config:app:set user_oidc auto_redirect_on_login --value 0 >/dev/null 2>&1 || true
    log "Nextcloud: user_oidc auto_redirect_on_login = 0 (login form reachable)."
    # Rev. 106e: register the Authentik user_oidc provider + probe the live
    # login route (fixes "Seite nicht gefunden" on /apps/user_oidc/login/1).
    # Part of the automatic post-start bootstrap (stack.sh + ContainerControl).
    if [ -f "${SCRIPT_DIR}/nc-oidc-provision.sh" ]; then
        bash "${SCRIPT_DIR}/nc-oidc-provision.sh" \
            || log "WARN: nc-oidc-provision.sh reported errors (details above)"
    fi
    # Rev. 106l: Stalwart v1.3 wizard-less first-run setup (LDAP directory,
    # domain cinehaus.local, SMTP/IMAP listeners) — must run before Mail.
    if [ -f "${SCRIPT_DIR}/stalwart-provision.sh" ]; then
        bash "${SCRIPT_DIR}/stalwart-provision.sh" \
            || log "WARN: stalwart-provision.sh reported errors (details above)"
    fi
    # Rev. 106g: Nextcloud Mail ↔ Stalwart auto-provisioning (mail account
    # appears automatically when a cinehaus.local user opens Mail).
    if [ -f "${SCRIPT_DIR}/mail-provision.sh" ]; then
        bash "${SCRIPT_DIR}/mail-provision.sh" \
            || log "WARN: mail-provision.sh reported errors (details above)"
    fi
    # Rev. 106n: organise the Nextcloud seed data by area — group shares for
    # Cinehaus/<area> + department groups in the Talk rooms (idempotent).
    # Runs in the background: the first run takes ~30-60 min because Talk
    # expands every group through user_ldap member by member.
    NC_ORG_SCRIPT="${SCRIPT_DIR}/../../tools_dev/nc_area_org.py"
    if [ "${CINEHAUS_SKIP_NC_AREA_ORG:-0}" != "1" ] && [ -f "${NC_ORG_SCRIPT}" ] \
            && command -v python3 >/dev/null 2>&1; then
        mkdir -p "${SCRIPT_DIR}/../.cache" 2>/dev/null || true
        nohup python3 "${NC_ORG_SCRIPT}" >> "${SCRIPT_DIR}/../.cache/nc-area-org.log" 2>&1 &
    fi
fi

# --- 3) Dolibarr: LDAP password login (conf.php) + module constants + users --
sql_erp() {   # $1 = database, $2 = SQL
    docker exec -e MYSQL_PWD="${ERP_DB_ROOT}" "${ERP_CT}" \
        mariadb -u root -N -B "${1}" -e "${2}"
}
sql_esc() { printf '%s' "$1" | sed "s/'/''/g"; }

if ! docker inspect "${DOLI_CT}" >/dev/null 2>&1; then
    log "WARN: ${DOLI_CT} not running – Dolibarr LDAP skipped."
elif ! wait_until 60 docker exec "${DOLI_CT}" true; then
    log "WARN: ${DOLI_CT} not ready – Dolibarr LDAP skipped."
else
    log "Dolibarr: patching conf.php LDAP auth block ..."
    CONF_PATH=""; _i=0
    while [ -z "${CONF_PATH}" ] && [ "${_i}" -lt 120 ]; do
        CONF_PATH="$(docker exec "${DOLI_CT}" sh -c \
            'for p in /var/www/html/conf/conf.php /var/www/documents/conf/conf.php; do [ -f "$p" ] && echo "$p" && break; done' \
            | tr -d '\r' | head -1)"
        [ -n "${CONF_PATH}" ] && break
        sleep 3; _i=$((_i+3))
    done
    if [ -z "${CONF_PATH}" ]; then
        log "WARN: Dolibarr conf.php not found – open http://localhost:8092 once (install auto) and re-run."
    else
        # Rev. 101: build the PHP block with var_export() (safe quoting) and
        # append it to conf.php (later assignments override the installer ones).
        docker exec -i -e CINE_CONF="${CONF_PATH}" \
            -e CINE_LDAP_BASE="${LDAP_BASE}" \
            -e CINE_LDAP_PW="${LDAP_BIND_PASS}" \
            "${DOLI_CT}" php <<'PHP'
<?php
$conf = (string)getenv('CINE_CONF');
$base = (string)getenv('CINE_LDAP_BASE');
$pw   = (string)getenv('CINE_LDAP_PW');
$src  = (string)@file_get_contents($conf);
$m1 = '# --- Rev. 101: LDAP login';
$m2 = '# --- /Rev. 101 LDAP ---';
$p1 = strpos($src, $m1);
$p2 = strpos($src, $m2);
if ($p1 !== false && $p2 !== false && $p2 > $p1) {
    $src = substr($src, 0, $p1) . substr($src, $p2 + strlen($m2) + 1);
}
$nl = chr(10);
$lines = [
    $nl . '# --- Rev. 101: LDAP login (managed by bin/ldap-login-provision.sh) ---',
    '$dolibarr_main_authentication=' . var_export('ldap,dolibarr', true) . ';',
    '$dolibarr_main_auth_ldap_host=' . var_export('ldap://ldap', true) . ';',
    '$dolibarr_main_auth_ldap_port=' . var_export('389', true) . ';',
    '$dolibarr_main_auth_ldap_version=' . var_export('3', true) . ';',
    '$dolibarr_main_auth_ldap_servertype=' . var_export('openldap', true) . ';',
    '$dolibarr_main_auth_ldap_login_attribute=' . var_export('uid', true) . ';',
    '$dolibarr_main_auth_ldap_dn=' . var_export('ou=people,' . $base, true) . ';',
    '$dolibarr_main_auth_ldap_filter=' . var_export('', true) . ';',
    '$dolibarr_main_auth_ldap_admin_login=' . var_export('cn=svc_webapp,ou=services,' . $base, true) . ';',
    '$dolibarr_main_auth_ldap_admin_pass=' . var_export($pw, true) . ';',
    '$dolibarr_main_auth_ldap_debug=' . var_export('false', true) . ';',
    '# --- /Rev. 101 LDAP ---',
];
file_put_contents($conf, rtrim($src) . $nl . implode($nl, $lines) . $nl);
PHP
        log "Dolibarr: conf.php patched (${CONF_PATH})."
    fi


    # readiness: erp-db accepts queries + Dolibarr installed (llx_user exists)
    wait_until 90 docker exec -e MYSQL_PWD="${ERP_DB_ROOT}" "${ERP_CT}" \
        mariadb -u root -N -B -e "SELECT 1"
    _i=0
    until [ "$(sql_erp "${DOLI_DB}" "SHOW TABLES LIKE 'llx_user'" 2>/dev/null | tr -d '[:space:]')" = "llx_user" ] \
        || [ "${_i}" -ge 120 ]; do
        sleep 3; _i=$((_i+3))
    done
    if [ "$(sql_erp "${DOLI_DB}" "SHOW TABLES LIKE 'llx_user'" 2>/dev/null | tr -d '[:space:]')" = "llx_user" ]; then
        log "Dolibarr: enabling LDAP module + constants ..."
        for kv in \
            "MAIN_MODULE_LDAP|1" \
            "LDAP_SERVER_TYPE|openldap" \
            "LDAP_SERVER_PROTOCOLVERSION|3" \
            "LDAP_SERVER_HOST|ldap" \
            "LDAP_SERVER_PORT|389" \
            "LDAP_SERVER_DN|${LDAP_BASE}" \
            "LDAP_ADMIN_DN|cn=svc_webapp,ou=services,${LDAP_BASE}" \
            "LDAP_ADMIN_PASS|${LDAP_BIND_PASS}" \
            "LDAP_SERVER_USE_TLS|0" \
            "LDAP_USER_FILTER|(objectClass=inetOrgPerson)"; do
            k="${kv%%|*}"; v="${kv#*|}"
            sql_erp "${DOLI_DB}" "INSERT INTO llx_const (\`name\`,\`entity\`,\`value\`,\`type\`,\`visible\`,\`note\`) VALUES ('$(sql_esc "${k}")',1,'$(sql_esc "${v}")','chaine',0,'Rev. 101 LDAP login') ON DUPLICATE KEY UPDATE value=VALUES(value);" >/dev/null \
                || log "WARN: const ${k} not set"
        done

        log "Dolibarr: importing ou=people as llx_user rows (login = LDAP uid) ..."
        PEOPLE="$(docker compose exec -T ldap ldapsearch -x -LLL \
            -D "cn=admin,${LDAP_BASE}" -w "${LDAP_ADMIN_PASS}" \
            -b "ou=people,${LDAP_BASE}" "(objectClass=inetOrgPerson)" uid sn givenName mail 2>/dev/null || true)"
        imported=0
        uid=""; sn=""; gn=""; mail=""
        import_uid() {   # flush the current LDIF record into llx_user
            if [ -n "${uid}" ]; then
                adm=0; [ "${uid}" = "admin" ] && adm=1
                sql_erp "${DOLI_DB}" "INSERT INTO llx_user (entity,login,lastname,firstname,email,admin,statut,employee,datec) SELECT 1,'$(sql_esc "${uid}")','$(sql_esc "${sn}")','$(sql_esc "${gn}")','$(sql_esc "${mail}")',${adm},1,1,NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM llx_user WHERE login='$(sql_esc "${uid}")');" >/dev/null 2>&1 && imported=$((imported+1))
            fi
            uid=""; sn=""; gn=""; mail=""
        }
        while IFS= read -r line; do
            case "${line}" in
                "uid: "*)       uid="${line#uid: }" ;;
                "sn: "*)        sn="${line#sn: }" ;;
                "givenName: "*) gn="${line#givenName: }" ;;
                "mail: "*)      mail="${line#mail: }" ;;
                "")             import_uid ;;
            esac
        done <<< "${PEOPLE}"
        import_uid   # final record (ldapsearch may omit the trailing blank line)
        log "Dolibarr: ${imported} LDAP account(s) ensured (login = uid, e.g. l.bergmann)."
    else
        log "WARN: Dolibarr tables (llx_user) not found in ${DOLI_DB} – open http://localhost:8092 once and re-run."
    fi
fi

# --- 4) Invoice Ninja: OIDC via Authentik (env from compose) ----------------
# Invoice Ninja has NO native LDAP; the generic OIDC client (config/services.php
# → 'oidc', callback {APP_URL}/auth/oidc) authenticates against Authentik, whose
# LDAP source federates the OpenLDAP accounts (blueprint 00_ldap_source.yaml).
log "Invoice Ninja: OIDC env comes from docker-compose.yml (OIDC_ISSUER/…)."
log "  Callback registered in blueprint 04: http://localhost:8093/auth/oidc"

# Rev. 101: (re)apply the CINEHAUS blueprints when Authentik is running so
# changed redirect URIs are live immediately (ak apply_blueprint is idempotent).
if docker ps --format '{{.Names}}' 2>/dev/null | grep -qx 'cinemagsys-authentik-server'; then
    log "Authentik: waiting for API (max 120 s) ..."
    wait_until 120 docker exec cinemagsys-authentik-server ak healthcheck \
        || log "WARN: Authentik API not ready – applying blueprints anyway."
    log "Authentik: applying blueprints (idempotent, all mounted files) ..."
    # Rev. 106e: apply EVERY blueprint (incl. 02_nextcloud, 03_dolibarr,
    # 05_matrix) — previously only 01 + 04 were re-applied automatically.
    for bp_path in "${SCRIPT_DIR}/../authentik/blueprints"/*.yaml; do
        [ -f "${bp_path}" ] || continue
        bp="$(basename "${bp_path}")"
        if docker compose --profile sso exec -T authentik-server \
            ak apply_blueprint "/blueprints/custom/${bp}" >/dev/null 2>&1; then
            log "  blueprint applied: ${bp}"
        else
            log "  WARN: blueprint ${bp} failed (docker compose logs authentik-server)"
        fi
    done
else
    log "HINWEIS: authentik-server läuft nicht – Blueprint-Apply übersprungen."
fi

# --- 5) Rev. 106h: RBAC sync — OpenLDAP role groups → Dolibarr / Invoice Ninja --
# Dolibarr: admin=1 for cn=cinema_management + super_admin; 16 role groups
#           mirrored into llx_usergroup (+ memberships).
# Invoice Ninja: admin identities get users + company_user (is_admin=1).
if docker ps --format '{{.Names}}' 2>/dev/null | grep -qx 'cinemagsys-erp-db'; then
    if [ -f "${SCRIPT_DIR}/dolibarr-rbac-sync.sh" ]; then
        bash "${SCRIPT_DIR}/dolibarr-rbac-sync.sh" \
            || log "WARN: dolibarr-rbac-sync.sh reported errors"
    fi
    if [ -f "${SCRIPT_DIR}/invoice-ninja-rbac-sync.sh" ]; then
        bash "${SCRIPT_DIR}/invoice-ninja-rbac-sync.sh" \
            || log "WARN: invoice-ninja-rbac-sync.sh reported errors"
    fi
else
    log "HINWEIS: erp-db läuft nicht – RBAC-Sync übersprungen."
fi

echo
log "Done. Log in with your OpenLDAP credentials:"
log "  Nextcloud     http://localhost:8080        (user: l.bergmann / LDAP password)"
log "  Dolibarr      http://localhost:8092        (user: l.bergmann / LDAP password)"
log "  Invoice Ninja http://localhost:8093/login  → button 'Authentik SSO' (Authentik checks LDAP)"

