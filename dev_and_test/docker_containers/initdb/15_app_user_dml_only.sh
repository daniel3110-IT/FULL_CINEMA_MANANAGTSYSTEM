#!/bin/bash
# ---------------------------------------------------------------------------
# CINEHAUS — Rev. 83 (S9): restrict the app DB user to DML-only
#
# Fresh volumes only (runs from /docker-entrypoint-initdb.d AFTER the official
# entrypoint created MARIADB_USER with ALL PRIVILEGES and after
# 05_cinehausdb.sh imported the schema as root).
# Existing volumes:  bash dev_and_test/docker_containers/bin/db-dml-grants.sh
#
# Sourced-safe by design (the MariaDB entrypoint sources non-executable .sh
# files): NO `set -e`, NO `exit` — plain if/else guards only.
# ---------------------------------------------------------------------------
if [ -z "${MARIADB_USER:-}" ] || [ -z "${MARIADB_DATABASE:-}" ] || [ -z "${MARIADB_ROOT_PASSWORD:-}" ]; then
    echo "[cinehaus-init] DML-only grant skipped (env incomplete)."
elif [ "${MARIADB_USER}" = "root" ]; then
    echo "[cinehaus-init] DML-only grant skipped (root user)."
else
    if MYSQL_PWD="${MARIADB_ROOT_PASSWORD}" mariadb --protocol=socket -u root <<SQL
REVOKE ALL PRIVILEGES, GRANT OPTION FROM '${MARIADB_USER}'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`${MARIADB_DATABASE}\`.* TO '${MARIADB_USER}'@'%';
FLUSH PRIVILEGES;
SQL
    then
        echo "[cinehaus-init] ${MARIADB_USER}@% restricted to DML on ${MARIADB_DATABASE}."
    else
        echo "[cinehaus-init] WARN: DML-only grant failed — run bin/db-dml-grants.sh manually."
    fi
fi
