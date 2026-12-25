#!/bin/bash
# ---------------------------------------------------------------------------
# CINEHAUS — Rev. 83 (S9): second database on the dedicated erp-db server
#
# The erp-db container creates MARIADB_DATABASE (Dolibarr) via its entrypoint;
# Invoice Ninja needs its own database on the same server. Sourced-safe by
# design (no `set -e`, no `exit`).
# ---------------------------------------------------------------------------
if [ -z "${MARIADB_USER:-}" ] || [ -z "${MARIADB_ROOT_PASSWORD:-}" ] || [ -z "${INVOICE_NINJA_DB_NAME:-}" ]; then
    echo "[erpdb-init] invoiceninja DB skipped (env incomplete)."
else
    if MYSQL_PWD="${MARIADB_ROOT_PASSWORD}" mariadb --protocol=socket -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${INVOICE_NINJA_DB_NAME}\`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${INVOICE_NINJA_DB_NAME}\`.* TO '${MARIADB_USER}'@'%';
FLUSH PRIVILEGES;
SQL
    then
        echo "[erpdb-init] database ${INVOICE_NINJA_DB_NAME} ready for ${MARIADB_USER}@%."
    else
        echo "[erpdb-init] WARN: could not create ${INVOICE_NINJA_DB_NAME}."
    fi
fi
