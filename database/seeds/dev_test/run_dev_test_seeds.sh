#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# CINEHAUS - Dev/Test SQL-only seed runner (Mode B; NEVER for production)
#
# Imports database/seeds/dev_test/sql/*.sql in order into the database.
# Prerequisite: app/sql/00_setup_db_and_users.sql + app/sql/cinehausdb.sql
# are already imported (base schema + static demo catalogue).
#
# Env: KINO_DB_HOST (default 127.0.0.1), KINO_DB_PORT (default 3306),
#      KINO_DB_NAME (default cinodamenDB), privileged credentials via
#      MARIADB_ROOT_PASS or KINO_DB_ROOT_PASS, KINO_DB_ROOT_USER (default root).
# Requires the mariadb (or mysql) CLI on PATH.
# =============================================================================

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
SQL_DIR="$PROJECT_ROOT/database/seeds/dev_test/sql"

DB_HOST="${KINO_DB_HOST:-127.0.0.1}"
DB_PORT="${KINO_DB_PORT:-3306}"
DB_NAME="${KINO_DB_NAME:-cinodamenDB}"
DB_USER="${KINO_DB_ROOT_USER:-root}"
DB_PASS="${MARIADB_ROOT_PASS:-${KINO_DB_ROOT_PASS:-}}"

if [[ -z "$DB_PASS" ]]; then
    echo "[seeds] set MARIADB_ROOT_PASS or KINO_DB_ROOT_PASS first." >&2
    exit 1
fi

CLIENT="mariadb"
command -v mariadb >/dev/null 2>&1 || CLIENT="mysql"

FILES=(
    "01_seed_accounts.sql"
    "02_seed_bulk.sql"
    "04_archive_seed_films.sql"
    "05_archive_seed_users.sql"
    "06_archive_seed_reviews.sql"
    "07_archive_seed_transactions.sql"
    "08_seed_media_and_test.sql"
    "10_seed_film_expansion.sql"
)

for f in "${FILES[@]}"; do
    if [[ ! -f "$SQL_DIR/$f" ]]; then
        echo "[seeds] missing: $SQL_DIR/$f" >&2
        exit 1
    fi
    echo "[seeds] importing $f ..."
    MYSQL_PWD="$DB_PASS" "$CLIENT" -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" < "$SQL_DIR/$f"
done

echo "[seeds] Dev/Test SQL seeds applied (Mode B)."
