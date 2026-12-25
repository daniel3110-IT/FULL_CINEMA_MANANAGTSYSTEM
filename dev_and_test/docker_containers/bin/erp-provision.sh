#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – ERP first-boot provisioning (Rev. 71 S10; Rev. 83 S9/S17)
#
# Prepares the databases on the DEDICATED erp-db server (profile `erp`):
#   dolibarr        → service dolibarr      (127.0.0.1:8092)
#   invoiceninja    → service invoice-ninja (127.0.0.1:8093)
# The ERP containers use their OWN MariaDB (`cinemagsys-erp-db`, 127.0.0.1:3307)
# with own credentials (ERP_DB_*) — the application database is never shared.
# Inkvoice is intentionally NOT part of the stack (client decision, Rev. 71).
#
# Run on the HOST:  bash dev_and_test/docker_containers/bin/erp-provision.sh
# Idempotent: CREATE DATABASE IF NOT EXISTS; grants are re-applied safely.
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1
log() { printf '[erp-provision] %s\n' "$*"; }

ENV_FILE=".env"
[ -f "$ENV_FILE" ] || { log "ERROR: dev_and_test/docker_containers/.env missing"; exit 1; }
# shellcheck disable=SC1090
set -a; . "$ENV_FILE"; set +a

DB_ROOT_PASS="${ERP_DB_ROOT_PASS:-erp-root-dev}"
DB_USER="${ERP_DB_USER:-erp_app}"
DOLI_DB="${DOLIBARR_DB_NAME:-dolibarr}"
IN_DB="${INVOICE_NINJA_DB_NAME:-invoiceninja}"
ERP_CT="cinemagsys-erp-db"

[ -n "$DB_ROOT_PASS" ] || { log "ERP_DB_ROOT_PASS missing – abort"; exit 1; }

psql_exec() {
    docker exec -e MYSQL_PWD="$DB_ROOT_PASS" "$ERP_CT" \
        mariadb -u root -N -B -e "$1"
}

for db in "$DOLI_DB" "$IN_DB"; do
    psql_exec "CREATE DATABASE IF NOT EXISTS \`$db\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    psql_exec "GRANT ALL PRIVILEGES ON \`$db\`.* TO '$DB_USER'@'%'; FLUSH PRIVILEGES;"
    log "database ensured on $ERP_CT: $db (grant to $DB_USER)"
done

# Rev. 97: ensure a real random Laravel APP_KEY for Invoice Ninja — the old
# all-zero placeholder caused an early crash → ERR_CONNECTION_REFUSED on :8093.
cur_key="$(grep -E '^INVOICE_NINJA_APP_KEY=' "$ENV_FILE" | tail -1 | cut -d= -f2- || true)"
case "$cur_key" in
    base64:*AAAAAAAA*|"")
        new_key="base64:$(openssl rand -base64 32)"
        if grep -qE '^INVOICE_NINJA_APP_KEY=' "$ENV_FILE"; then
            awk -v k="INVOICE_NINJA_APP_KEY" -v v="$new_key" \
                'BEGIN{FS="="} $1==k{$0=k"="v} {print}' "$ENV_FILE" > "$ENV_FILE.tmp" \
                && mv "$ENV_FILE.tmp" "$ENV_FILE"
        else
            printf 'INVOICE_NINJA_APP_KEY=%s\n' "$new_key" >> "$ENV_FILE"
        fi
        log "Generated a fresh INVOICE_NINJA_APP_KEY in .env — restart invoice-ninja afterwards."
        ;;
esac

log "ERP databases ready — start the stack with: docker compose --profile erp up -d"
log "Dolibarr      : http://127.0.0.1:8092 (admin from .env DOLIBARR_ADMIN_*)"
log "Invoice Ninja : http://127.0.0.1:8093"
