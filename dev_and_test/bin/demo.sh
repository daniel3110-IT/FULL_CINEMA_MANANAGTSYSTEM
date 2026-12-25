#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — one-command demo-data lifecycle (Rev. 46, Phase 03)
#
# Usage:  bash dev_and_test/bin/demo.sh <import|reset|seed|status|help> [args]
#   import            idempotent schema + static seed import (cinehausdb.sql)
#   reset --yes       DROP + CREATE database, then import (wipes demo data)
#   seed [seed_all args]  e.g. --ohne=news,films · --mit-synthetic · --benutzer=45
#   status            container health + table counter
#
# PROD GUARD: this script only ever targets the DEV container `cinemagsys-db`
# (compose project label must be `cinehaus-dev`). The production stack
# (`cinehaus-prod`, port 8090) is never addressed — no prod configuration is read
# or written. Do NOT pass prod credentials into this script.
# =============================================================================
set -euo pipefail

DB_CT="cinemagsys-db"
WEB_CT="cinemagsys-web"
DEV_PROJECT="cinehaus-dev"
DB_NAME="cinemagsys"
SQL_IN_CT="/opt/cinehaus/sql/cinehausdb.sql"   # read-only mount from docker_containers compose

CMD="${1:-help}"
[ $# -gt 0 ] && shift

die()  { echo "[demo] FEHLER: $*" >&2; exit 1; }
info() { echo "[demo] $*"; }

running() { docker ps --format '{{.Names}}' | grep -qx "$1"; }

guard_dev() {
    command -v docker >/dev/null 2>&1 || die "docker CLI nicht gefunden – dev stack erforderlich."
    running "$DB_CT" || die "Container $DB_CT läuft nicht (Start: cd dev_and_test/docker_containers && docker compose up -d)."
    local proj dbname
    proj="$(docker inspect -f '{{ index .Config.Labels "com.docker.compose.project" }}' "$DB_CT" 2>/dev/null || true)"
    [ "$proj" = "$DEV_PROJECT" ] || die "Container $DB_CT gehört zu Projekt '$proj' (erwartet '$DEV_PROJECT') – Abbruch (PROD-Schutz)."
    dbname="$(docker exec "$DB_CT" sh -c 'printf %s "${MARIADB_DATABASE:-}"')"
    [ "$dbname" = "$DB_NAME" ] || die "Unerwartete Datenbank in $DB_CT: '$dbname' (erwartet '$DB_NAME') – Abbruch."
}

sql_root() {   # $1 = SQL string
    docker exec "$DB_CT" sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot "$MARIADB_DATABASE" -N -B -e "$1"' _ "$1"
}

import_schema() {
    docker exec "$DB_CT" sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot "$MARIADB_DATABASE" < '"$SQL_IN_CT"
}

case "$CMD" in
    import)
        guard_dev
        info "Importiere $SQL_IN_CT (idempotent) in $DB_CT …"
        import_schema
        info "Fertig. Tabellen: $(sql_root 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')"
        ;;
    reset)
        YES="no"; for a in "$@"; do [ "$a" = "--yes" ] && YES="yes"; done
        guard_dev
        if [ "$YES" != "yes" ]; then
            die "reset löscht die Demo-Datenbank. Bestätigen: bash dev_and_test/bin/demo.sh reset --yes"
        fi
        info "WARNUNG: DROP DATABASE $DB_NAME in $DB_CT (Dev only) …"
        docker exec "$DB_CT" sh -c "MYSQL_PWD=\"\$MARIADB_ROOT_PASSWORD\" mariadb -uroot -e \"DROP DATABASE IF EXISTS $DB_NAME; CREATE DATABASE $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\""
        import_schema
        info "Reset + Import fertig. Tabellen: $(sql_root 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')"
        ;;
    seed)
        guard_dev
        running "$WEB_CT" || die "Container $WEB_CT läuft nicht."
        info "php cli/seed_all.php $*"
        docker exec "$WEB_CT" php cli/seed_all.php "$@"
        info "Seed fertig."
        ;;
    status)
        guard_dev
        info "Container-Status:"
        docker ps -a --format '  {{.Names}}\t{{.Status}}' | grep -E 'cinehaus-' || true
        info "Tabellen: $(sql_root 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')"
        info "Benutzer:  $(sql_root 'SELECT COUNT(*) FROM Benutzer') · Filme: $(sql_root 'SELECT COUNT(*) FROM Film') · Filme-Reihen: $(sql_root 'SELECT COUNT(*) FROM FilmReihe' 2>/dev/null || echo n/a)"
        ;;
    help|*)
        sed -n '2,16p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
        ;;
esac
