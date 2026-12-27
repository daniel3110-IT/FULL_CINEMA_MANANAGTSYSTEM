#!/usr/bin/env bash
# =============================================================================
# invoice-ninja-rbac-sync.sh — Rev. 106h: OpenLDAP role groups → Invoice Ninja
#
# Invoice Ninja has no LDAP group support. This sync ensures every LDAP admin
# identity (members of cn=cinema_management + the literal `super_admin`) has a
# full Invoice Ninja account:
#   - users row (email from OpenLDAP `mail`)
#   - company_user row with is_admin=1 (first company)
#
# Idempotent (INSERT ... WHERE NOT EXISTS); runs on the host via
# `docker exec cinemagsys-erp-db mariadb` (same pattern as dolibarr-rbac-sync).
#
# Usage: bash dev_and_test/docker_containers/bin/invoice-ninja-rbac-sync.sh
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
cd "${STACK_DIR}" || exit 1

log() { printf '[invoice-ninja-rbac] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

LDAP_BASE="${LDAP_BASE_DN:-dc=cinehaus,dc=local}"
IN_DB="${INVOICE_NINJA_DB_NAME:-invoiceninja}"
ERP_CT="${ERP_DB_CONTAINER:-cinemagsys-erp-db}"
ERP_ROOT="${ERP_DB_ROOT_PASS:-erp-root-dev}"
LDAP_ADMIN_PASS="${LDAP_ADMIN_PASS:?LDAP_ADMIN_PASS missing in .env}"

# --- 1) admin identities from LDAP ------------------------------------------
# Rev. 106j: Invoice Ninja admin = cinema_management + admin_it_compliance +
# finance_controlling (+ the literal super_admin system account).
ADMIN_UIDS="$(docker compose exec -T ldap ldapsearch -x -LLL \
    -D "cn=admin,${LDAP_BASE}" -w "${LDAP_ADMIN_PASS}" \
    -b "ou=roles,${LDAP_BASE}" -s one \
    "(|(cn=cinema_management)(cn=admin_it_compliance)(cn=finance_controlling))" uniqueMember 2>/dev/null \
    | awk '/^uniqueMember: uid=/{ m=$2; sub(/^uid=/,"",m); sub(/,ou=people.*/,"",m); print m }')"
ADMIN_UIDS="$(printf '%s\nsuper_admin\n' "${ADMIN_UIDS}" | sort -u | grep -v '^$')"
log "Admin LDAP uids: $(echo "${ADMIN_UIDS}" | tr '\n' ' ')"

# --- 2) resolve their mail addresses from ou=people --------------------------
EMAILS="$(docker compose exec -T ldap ldapsearch -x -LLL \
    -D "cn=admin,${LDAP_BASE}" -w "${LDAP_ADMIN_PASS}" \
    -b "ou=people,${LDAP_BASE}" "(objectClass=inetOrgPerson)" uid mail 2>/dev/null \
    | awk -v admins="$(echo "${ADMIN_UIDS}" | tr '\n' ' ')" '
        BEGIN { n = split(admins, a, " "); for (i = 1; i <= n; i++) ok[a[i]] = 1; RS = ""; FS = "\n" }
        {
            uid = ""; mail = ""
            for (i = 1; i <= NF; i++) {
                if ($i ~ /^uid: /)  uid  = substr($i, 6)
                if ($i ~ /^mail: /) mail = substr($i, 7)
            }
            if (uid != "" && (uid in ok) && mail != "") print uid "\t" mail
        }')"

if [ -z "${EMAILS}" ]; then
    log "WARN: no admin mail addresses resolved from LDAP – nothing to sync."
    exit 0
fi

# --- 3) build idempotent SQL ---------------------------------------------------
SQL_TMP="$(mktemp /tmp/invoice-ninja-rbac-XXXXXX.sql)"
trap 'rm -f "${SQL_TMP}"' EXIT

{
    echo "START TRANSACTION;"
    while IFS=$'\t' read -r uid mail; do
        [ -n "${mail}" ] || continue
        mail_esc="$(printf '%s' "${mail}" | sed "s/'/''/g")"
        uid_esc="$(printf '%s' "${uid}" | sed "s/'/''/g")"

        # users row (account of the first company)
        printf "INSERT INTO users (account_id, first_name, last_name, email, password) SELECT c.account_id, 'LDAP', '%s', '%s', '' FROM companies c WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email='%s') ORDER BY c.id LIMIT 1;\n" \
            "${uid_esc}" "${mail_esc}" "${mail_esc}"

        # company_user row: full admin (is_admin=1)
        printf "INSERT INTO company_user (company_id, account_id, user_id, permissions, notifications, is_owner, is_admin, is_locked, slack_webhook_url, created_at, updated_at) SELECT c.id, c.account_id, u.id, NULL, '{\"email\":[\"invoice_sent_all\"]}', 0, 1, 0, '', NOW(), NOW() FROM companies c JOIN users u ON u.email='%s' WHERE c.id=(SELECT MIN(id) FROM companies) AND NOT EXISTS (SELECT 1 FROM company_user cu WHERE cu.user_id=u.id AND cu.company_id=c.id);\n" \
            "${mail_esc}"

        # existing link rows: make sure they are admin and unlocked
        printf "UPDATE company_user cu JOIN users u ON u.id=cu.user_id SET cu.is_admin=1, cu.is_locked=0 WHERE u.email='%s';\n" \
            "${mail_esc}"
    done <<< "${EMAILS}"
    echo "COMMIT;"
} > "${SQL_TMP}"

log "Executing $(wc -l < "${SQL_TMP}") SQL statements in ${ERP_CT}/${IN_DB} ..."
docker exec -i -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" \
    mariadb -u root "${IN_DB}" < "${SQL_TMP}" \
    && log "sync OK" || log "WARN: SQL reported errors"

# --- 4) summary ---------------------------------------------------------------
docker exec -e MYSQL_PWD="${ERP_ROOT}" "${ERP_CT}" \
    mariadb -u root -N -B "${IN_DB}" \
    -e "SELECT u.email, COALESCE(cu.is_admin, -1) FROM users u LEFT JOIN company_user cu ON cu.user_id=u.id ORDER BY u.id;" 2>/dev/null \
    | while IFS=$'\t' read -r mail isadm; do
        log "  IN user ${mail} — is_admin=${isadm}"
    done
