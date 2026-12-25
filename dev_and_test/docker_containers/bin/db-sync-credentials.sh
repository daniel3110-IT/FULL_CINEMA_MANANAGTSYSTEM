#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Sync DB credentials in existing volumes (Rev. 42)
# Reconciles cinehaus_app + nextcloud_app passwords with dev_and_test/docker_containers/.env.
# Idempotent: ALTER USER sets the password regardless of current state.
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$DEV_DIR/.env"

[ -f "$ENV_FILE" ] || { echo "[db-sync] FEHLER: $ENV_FILE fehlt"; exit 1; }

wert() { grep -E "^$1=" "$ENV_FILE" | head -1 | cut -d= -f2- || true; }

ROOT_PASS="$(wert MARIADB_ROOT_PASS)"
APP_PASS="$(wert KINO_DB_PASS)"
NC_PASS="$(wert NEXTCLOUD_DB_PASS)"
APP_USER="$(wert KINO_DB_USER)"
NC_USER="$(wert NEXTCLOUD_DB_USER)"

: "${ROOT_PASS:?MARIADB_ROOT_PASS fehlt}"
: "${APP_PASS:?KINO_DB_PASS fehlt}"
: "${NC_PASS:?NEXTCLOUD_DB_PASS fehlt}"

CONTAINER="cinemagsys-db"
docker inspect -f '{{.State.Running}}' "$CONTAINER" 2>/dev/null | grep -q true \
    || { echo "[db-sync] FEHLER: Container $CONTAINER laeuft nicht (cd dev_and_test/docker_containers && docker compose up -d db)"; exit 1; }

db_sql() { docker exec -i -e MYSQL_PWD="$ROOT_PASS" "$CONTAINER" mariadb --protocol=socket -u root "$@"; }

echo "[db-sync] Syncing ${APP_USER} password ..."
db_sql -e "ALTER USER '${APP_USER}'@'%' IDENTIFIED BY '${APP_PASS}';" 2>/dev/null \
    || db_sql -e "CREATE USER IF NOT EXISTS '${APP_USER}'@'%' IDENTIFIED BY '${APP_PASS}';"

echo "[db-sync] Syncing ${NC_USER} password ..."
db_sql -e "ALTER USER '${NC_USER}'@'%' IDENTIFIED BY '${NC_PASS}';" 2>/dev/null \
    || db_sql -e "CREATE USER IF NOT EXISTS '${NC_USER}'@'%' IDENTIFIED BY '${NC_PASS}';"

db_sql -e "FLUSH PRIVILEGES;"

echo "[db-sync] Done. Verify: docker exec cinemagsys-web php cli/seed_all.php"
