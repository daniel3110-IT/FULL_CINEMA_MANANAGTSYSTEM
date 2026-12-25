#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — Rev. 83 (S9): DML-only grants for the app DB user (existing volumes)
#
# Aligns a running dev database with the documented contract (AGENT.md §4:
# the app user is DML-only). Fresh volumes get the same rule automatically from
# initdb/15_app_user_dml_only.sh. Idempotent; root via container socket.
#
# Usage: bash dev_and_test/docker_containers/bin/db-dml-grants.sh
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$DEV_DIR/.env"
CONTAINER="cinemagsys-db"

info() { printf '[dml-grants] %s\n' "$*"; }
fehl() { printf '[dml-grants] FEHLER: %s\n' "$*" >&2; exit 1; }

[ -f "$ENV_FILE" ] || fehl "$ENV_FILE fehlt (cp dev_and_test/docker_containers/.env.example dev_and_test/docker_containers/.env)"
wert() { grep -E "^$1=" "$ENV_FILE" | head -1 | cut -d= -f2- || true; }

DB_NAME="$(wert KINO_DB_NAME)"
DB_USER="$(wert KINO_DB_USER)"
ROOT_PASS="$(wert MARIADB_ROOT_PASS)"
[ -n "$DB_NAME" ] || fehl "KINO_DB_NAME fehlt in $ENV_FILE"
[ -n "$DB_USER" ] || fehl "KINO_DB_USER fehlt in $ENV_FILE"
[ -n "$ROOT_PASS" ] || fehl "MARIADB_ROOT_PASS fehlt in $ENV_FILE"

command -v docker >/dev/null 2>&1 || fehl "docker nicht im PATH"
docker inspect -f '{{.State.Running}}' "$CONTAINER" 2>/dev/null | grep -q true \
    || fehl "Container $CONTAINER laeuft nicht (cd dev_and_test/docker_containers && docker compose up -d db)."

docker exec -i -e MYSQL_PWD="$ROOT_PASS" "$CONTAINER" mariadb --protocol=socket -u root <<SQL
REVOKE ALL PRIVILEGES, GRANT OPTION FROM '${DB_USER}'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`${DB_NAME}\`.* TO '${DB_USER}'@'%';
FLUSH PRIVILEGES;
SQL
info "${DB_USER}@% ist auf DML (SELECT/INSERT/UPDATE/DELETE) in ${DB_NAME} beschraenkt."
info "DDL bleibt root-only (initdb, Schema-Import, install_clean.php mit KINO_DB_ROOT_*)."
