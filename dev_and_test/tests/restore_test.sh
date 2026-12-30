#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — Backup-Restore-Integrationstest (Rev. 46, K-4)
#
# Beweist, dass ein mit dev_and_test/tes_seed/backup.php erzeugter Dump vollstaendig und
# wieder importierbar ist:
#   1) Backup im Web-Container erzeugen (php cli/backup.php)
#   2) frische temporaere DB cinehaus_restore_test anlegen
#   3) Dump hinein importieren (mariadb-Client im DB-Container)
#   4) Tabellen- + Zeilenanzahl je Tabelle Quelle vs. Restore vergleichen
#   5) temporaere DB wieder entfernen (auch bei Fehler, per trap)
#
# Aufruf (Docker-Host, dev stack laeuft; moeglichst ohne parallele Schreiblast):
#   bash dev_and_test/tests/restore_test.sh
#
# PROD GUARD wie demo.sh: nur der Dev-Container cinehaus-db (Projekt
# cinehaus-dev) wird adressiert. Exit: 0 = Restore identisch, 1 = Abweichung.
# =============================================================================
set -euo pipefail

DB_CT="${DB_CT:-cinehaus-db}"
WEB_CT="${WEB_CT:-cinehaus-web}"
DEV_PROJECT="cinehaus-dev"
DB_NAME="cinemagsys"
TEST_DB="cinehaus_restore_test"

die()  { echo "[restore-test] FEHLER: $*" >&2; exit 1; }
info() { echo "[restore-test] $*"; }

command -v docker >/dev/null 2>&1 || die "docker CLI nicht gefunden."
docker ps --format '{{.Names}}' | grep -qx "$DB_CT"  || die "Container $DB_CT laeuft nicht."
docker ps --format '{{.Names}}' | grep -qx "$WEB_CT" || die "Container $WEB_CT laeuft nicht."
proj="$(docker inspect -f '{{ index .Config.Labels "com.docker.compose.project" }}' "$DB_CT" 2>/dev/null || true)"
[ "$proj" = "$DEV_PROJECT" ] || die "Container $DB_CT gehoert zu '$proj' (erwartet '$DEV_PROJECT') – Abbruch (PROD-Schutz)."

sql_db() {   # $1 = database, $2 = SQL
    docker exec "$DB_CT" sh -c \
        'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot "$1" -N -B -e "$2"' _ "$1" "$2"
}

# 1) Frisches Backup erzeugen und Dateiname aus der Ausgabe lesen.
info "Erzeuge Backup (cli/backup.php) …"
backup_out="$(docker exec "$WEB_CT" php cli/backup.php --behalten=14)"
echo "$backup_out"
dump_name="$(printf '%s\n' "$backup_out" | sed -n 's/^Backup fertig: \([^ ]*\).*/\1/p' | head -1)"
[ -n "$dump_name" ] || die "Backup-Dateiname nicht erkennbar."
DOCKER_DUMP="/var/www/html/app/backups/$dump_name"
docker exec "$WEB_CT" test -s "$DOCKER_DUMP" || die "Dump $DOCKER_DUMP fehlt oder ist leer."

# 2) Temporaere DB anlegen; Aufraeumen immer (auch bei Fehlern).
cleanup() {
    docker exec "$DB_CT" sh -c \
        'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot -e "DROP DATABASE IF EXISTS `'"$TEST_DB"'`"' \
        >/dev/null 2>&1 || true
}
trap cleanup EXIT
cleanup
sql_db mysql "CREATE DATABASE \`$TEST_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 3) Dump ueber stdout in den DB-Container streamen und importieren.
docker exec "$WEB_CT" cat "$DOCKER_DUMP" | docker exec -i "$DB_CT" sh -c \
    'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb -uroot "$1"' _ "$TEST_DB"

# 4) Struktur + Zeilenzahl je Tabelle vergleichen.
src_tables="$(sql_db "$DB_NAME" "SELECT COUNT(*) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA='$DB_NAME' AND TABLE_TYPE='BASE TABLE'")"
dst_tables="$(sql_db "$TEST_DB" "SELECT COUNT(*) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA='$TEST_DB' AND TABLE_TYPE='BASE TABLE'")"
info "Tabellen: Quelle=$src_tables Restore=$dst_tables"
[ "$src_tables" = "$dst_tables" ] || die "Tabellenanzahl weicht ab ($src_tables != $dst_tables)."

mismatch=0
tables="$(sql_db "$DB_NAME" "SELECT TABLE_NAME FROM information_schema.TABLES
    WHERE TABLE_SCHEMA='$DB_NAME' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")"
for t in $tables; do
    src_rows="$(sql_db "$DB_NAME" "SELECT COUNT(*) FROM \`$t\`")"
    dst_rows="$(sql_db "$TEST_DB" "SELECT COUNT(*) FROM \`$t\`")"
    if [ "$src_rows" != "$dst_rows" ]; then
        echo "[restore-test] ABWEICHUNG $t: Quelle=$src_rows Restore=$dst_rows" >&2
        mismatch=$((mismatch + 1))
    fi
done

if [ "$mismatch" -gt 0 ]; then
    die "$mismatch Tabelle(n) mit abweichender Zeilenzahl – Dump nicht verlustfrei."
fi
info "RESTORE-TEST GRUEN: $src_tables Tabellen, alle Zeilenzahlen identisch."
exit 0
