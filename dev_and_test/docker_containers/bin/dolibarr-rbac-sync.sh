#!/usr/bin/env bash
# =============================================================================
# dolibarr-rbac-sync.sh — Rev. 103, fixed Rev. 106h: Dolibarr 1:1 LDAP sync
#
# 1) Bulk-imports EVERY OpenLDAP ou=people account into llx_user (idempotent).
# 2) Admin grant (Rev. 106h, groups Rev. 106j): the LDAP directory has NO
#    cn=super_admin group — uid=super_admin is a USER. Full Dolibarr admin
#    (admin=1) is granted to the members of cn=cinema_management +
#    cn=admin_it_compliance plus the literal login 'super_admin'.
# 3) Deterministic cross-system RBAC: creates the 16 consolidated LDAP role
#    groups in llx_usergroup and mirrors their uniqueMember lists 1:1.
#
# Usage (Dev/Test only, host):  bash dev_and_test/docker_containers/bin/dolibarr-rbac-sync.sh
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
cd "${STACK_DIR}" || exit 1

log() { printf '[dolibarr-rbac] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

LDAP_BASE="${LDAP_BASE_DN:-dc=cinehaus,dc=local}"
ERP_DB="${DOLIBARR_DB_NAME:-dolibarr}"
ERP_CT="${ERP_DB_CONTAINER:-cinemagsys-erp-db}"
ERP_ROOT="${ERP_DB_ROOT_PASS:-erp-root-dev}"
LDAP_ADMIN_PASS="${LDAP_ADMIN_PASS:?LDAP_ADMIN_PASS missing in .env}"

# Rev. 106h: the 16 real LDAP role groups (ou=roles, see 16_roles_01.ldif).
ROLE_GROUPS="cinema_management program_booking finance_controlling admin_it_compliance \
marketing_crm_pr events_b2b_vip customer_support boxoffice_sales usher_guest_service \
concessions_bar restaurant_catering kitchen_stewarding entertainment_host \
projection_media_tech facility_logistics safety_security_haccp"

ldapsearch_people() {
    docker compose exec -T ldap ldapsearch -x -LLL \
        -D "cn=admin,${LDAP_BASE}" -w "${LDAP_ADMIN_PASS}" \
        -b "ou=people,${LDAP_BASE}" "(objectClass=inetOrgPerson)" \
        uid sn givenName mail employeeNumber 2>/dev/null
}

ldapsearch_groups() {
    local filter="(|"
    for g in ${ROLE_GROUPS}; do filter="${filter}(cn=${g})"; done
    filter="${filter})"
    docker compose exec -T ldap ldapsearch -x -LLL \
        -D "cn=admin,${LDAP_BASE}" -w "${LDAP_ADMIN_PASS}" \
        -b "ou=roles,${LDAP_BASE}" -s one "${filter}" cn uniqueMember 2>/dev/null
}

SQL_TMP="$(mktemp /tmp/dolibarr-rbac-XXXXXX.sql)"
trap 'rm -f "${SQL_TMP}"' EXIT

# --- 1) users: LDIF → idempotent INSERT ... WHERE NOT EXISTS ----------------
log "[1/3] Building bulk llx_user import from OpenLDAP ..."
{
    echo "START TRANSACTION;"
    ldapsearch_people | awk '
        BEGIN { RS=""; FS="\n" }
        {
            uid=""; sn=""; gn=""; mail="";
            for (i = 1; i <= NF; i++) {
                if ($i ~ /^uid: /)          { sub(/^uid: /, "", $i); uid = $i }
                if ($i ~ /^sn: /)           { sub(/^sn: /, "", $i); sn = $i }
                if ($i ~ /^givenName: /)    { sub(/^givenName: /, "", $i); gn = $i }
                if ($i ~ /^mail: /)         { sub(/^mail: /, "", $i); mail = $i }
            }
            if (uid == "") next;
            gsub(/\047/, "\047\047", uid); gsub(/\047/, "\047\047", sn);
            gsub(/\047/, "\047\047", gn);  gsub(/\047/, "\047\047", mail);
            printf "INSERT INTO llx_user (entity,login,lastname,firstname,email,admin,statut,employee,datec) SELECT 1,\047%s\047,\047%s\047,\047%s\047,\047%s\047,0,1,1,NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM llx_user WHERE login=\047%s\047);\n", uid, sn, gn, mail, uid;
        }'
    echo "COMMIT;"
} > "${SQL_TMP}"

log "    SQL statements: $(wc -l < "${SQL_TMP}") — executing in ${ERP_CT}/${ERP_DB} ..."
docker exec -i -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" \
    mariadb -u root "${ERP_DB}" < "${SQL_TMP}" \
    && log "    bulk import OK" || log "WARN: bulk import reported errors"

# --- 2) admin grant (Rev. 106h: cinema_management + literal super_admin) ----
log "[2/3] Granting admin=1 to cn=cinema_management members + login super_admin ..."
SUPER_UIDS="$(ldapsearch_groups | awk '
    BEGIN { RS=""; FS="\n" }
    {
        g = ""; n = 0
        for (i = 1; i <= NF; i++) {
            if ($i ~ /^cn: /) g = substr($i, 5)
            if ($i ~ /^uniqueMember: /) {
                m = $i; sub(/^uniqueMember: /, "", m)
                # Rev. 106j: Dolibarr admin = cinema_management + admin_it_compliance
                if ((g == "cinema_management" || g == "admin_it_compliance") && m ~ /^uid=/) {
                    sub(/^uid=/, "", m); sub(/,ou=people.*/, "", m)
                    u[++n] = m
                }
            }
        }
        for (i = 1; i <= n; i++) printf "%s\047%s\047", (i > 1 ? "," : ""), u[i]
        if (n > 0) print ""
    }' | paste -sd, -)"

if [ -n "${SUPER_UIDS}" ]; then
    docker exec -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" \
        mariadb -u root -N -B "${ERP_DB}" \
        -e "UPDATE llx_user SET admin=1 WHERE login IN (${SUPER_UIDS});" \
        && log "    admin=1 granted for: ${SUPER_UIDS}" \
        || log "WARN: cinema_management admin update failed"
else
    log "WARN: no cn=cinema_management members found (ldap group empty?)"
fi
# The literal super_admin account is always a full admin (client order).
docker exec -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" \
    mariadb -u root -N -B "${ERP_DB}" \
    -e "UPDATE llx_user SET admin=1 WHERE login='super_admin';" \
    && log "    admin=1 ensured for login super_admin" \
    || log "WARN: super_admin admin update failed"

# --- 3) cross-system RBAC group mirroring ------------------------------------
log "[3/3] Mirroring LDAP role groups into llx_usergroup / llx_usergroup_user ..."
{
    echo "START TRANSACTION;"
    for g in ${ROLE_GROUPS}; do
        printf "INSERT INTO llx_usergroup (nom, entity, datec) SELECT '%s',1,NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM llx_usergroup WHERE nom='%s' AND entity=1);\n" "${g}" "${g}"
    done
    ldapsearch_groups | awk '
        BEGIN { RS=""; FS="\n" }
        {
            g = "";
            for (i = 1; i <= NF; i++) {
                if ($i ~ /^cn: /) g = substr($i, 5)
            }
            if (g == "") next;
            for (i = 1; i <= NF; i++) {
                if ($i ~ /^uniqueMember: /) {
                    m = $i; sub(/^uniqueMember: /, "", m)
                    if (m !~ /^uid=/) continue;
                    sub(/^uid=/, "", m); sub(/,ou=people.*/, "", m)
                    printf "INSERT INTO llx_usergroup_user (fk_user, fk_usergroup, entity) SELECT u.rowid, g.rowid, 1 FROM llx_user u, llx_usergroup g WHERE u.login=\047%s\047 AND g.nom=\047%s\047 AND g.entity=1 AND NOT EXISTS (SELECT 1 FROM llx_usergroup_user x WHERE x.fk_user=u.rowid AND x.fk_usergroup=g.rowid);\n", m, g;
                }
            }
        }'
    echo "COMMIT;"
} > "${SQL_TMP}"

docker exec -i -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" \
    mariadb -u root "${ERP_DB}" < "${SQL_TMP}" \
    && log "    group mirroring OK" || log "WARN: group mirroring reported errors"

# --- summary -----------------------------------------------------------------
CNT="$(docker exec -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" mariadb -u root -N -B "${ERP_DB}" \
    -e "SELECT COUNT(*) FROM llx_user WHERE statut=1;" 2>/dev/null | tr -d '[:space:]')"
ADM="$(docker exec -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" mariadb -u root -N -B "${ERP_DB}" \
    -e "SELECT COUNT(*) FROM llx_user WHERE admin=1;" 2>/dev/null | tr -d '[:space:]')"
log "Done. llx_user active=${CNT:-?} admin=${ADM:-?}"
log "Next: trigger the Nextcloud LDAP sync (see nc-ldap-sync-3000.sh)."

