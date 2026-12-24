#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Schema-Check fuer bestehende db_data-Volumes (Rev. 40)
#
# Der MariaDB-Entrypoint fuehrt /docker-entrypoint-initdb.d NUR bei leerem
# Datenvolume aus. Ein Volume, das vor der Korrektur von 05_cinehausdb.sh
# (Rev. 40) initialisiert wurde, enthaelt deshalb eine LEERE Datenbank
# `cinodamenDB` – die Webapp meldet dann
#   SQLSTATE[42S02]: Base table or view not found: 1146 Table
#   'cinodamenDB.Film' doesn't exist
#
# Dieses Skript prueft das im laufenden db-Container und importiert bei Bedarf
# die idempotente app/sql/cinehausdb.sql nach (kein Datenverlust, kein
# Volume-Loeschen). Es ist idempotent und mehrfach ausfuehrbar.
#
# Aufruf:  bash dev_and_test/docker_dev/bin/db-ensure-schema.sh
# Danach:  docker exec cinehaus-web php cli/seed_all.php
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPO_ROOT="$(cd "$DEV_DIR/../.." && pwd)"
ENV_FILE="$DEV_DIR/.env"
SQL_FILE="$REPO_ROOT/app/sql/cinehausdb.sql"
CONTAINER="cinehaus-db"

info() { printf '[db-ensure] %s\n' "$*"; }
fehl() { printf '[db-ensure] FEHLER: %s\n' "$*" >&2; exit 1; }

[ -f "$ENV_FILE" ] || fehl "$ENV_FILE fehlt (cp dev_and_test/docker_dev/.env.example dev_and_test/docker_dev/.env)"
[ -f "$SQL_FILE" ] || fehl "$SQL_FILE fehlt"

wert() { grep -E "^$1=" "$ENV_FILE" | head -1 | cut -d= -f2- || true; }

DB_NAME="$(wert KINO_DB_NAME)"
ROOT_PASS="$(wert MARIADB_ROOT_PASS)"
[ -n "$DB_NAME" ] || fehl "KINO_DB_NAME fehlt in $ENV_FILE"
[ -n "$ROOT_PASS" ] || fehl "MARIADB_ROOT_PASS fehlt in $ENV_FILE"

command -v docker >/dev/null 2>&1 || fehl "docker nicht im PATH"
docker inspect -f '{{.State.Running}}' "$CONTAINER" 2>/dev/null | grep -q true \
    || fehl "Container $CONTAINER laeuft nicht (cd dev_and_test/docker_dev && docker compose up -d db)."

# SQL als root ueber den Socket; Passwort per MYSQL_PWD (nicht auf der Kommandozeile).
db_sql() { docker exec -i -e MYSQL_PWD="$ROOT_PASS" "$CONTAINER" mariadb --protocol=socket -u root "$@"; }

vorhanden="$(db_sql -N -B -e \
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${DB_NAME}' AND TABLE_NAME='Film';" \
    2>/dev/null || echo 0)"

if [ "${vorhanden:-0}" != "0" ]; then
    info "Schema vorhanden (${DB_NAME}.Film existiert) – nichts zu tun."
    exit 0
fi

info "Tabelle ${DB_NAME}.Film fehlt – importiere $SQL_FILE ..."
db_sql < "$SQL_FILE"
info "Import abgeschlossen. Testdaten: docker exec cinehaus-web php cli/seed_all.php"