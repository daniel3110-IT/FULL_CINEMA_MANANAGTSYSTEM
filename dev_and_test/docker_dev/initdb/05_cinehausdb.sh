#!/bin/bash
# ---------------------------------------------------------------------------
# CINEHAUS – Erststart-Import der Hauptdatenbank (Rev. 36)
#
# Wird vom mariadb-Image automatisch ausgeführt, NUR wenn das Datenvolume
# leer ist (Erststart). Liegt in /docker-entrypoint-initdb.d und läuft
# alphabetisch VOR 20_nextcloud_db.sql.
#
# Hintergrund: Ein Einzel-Datei-Bind-Mount von app/sql/cinehausdb.sql in
# das read-only gemountete initdb-Verzeichnis scheitert mit
# "read-only file system". Daher: app/sql wird read-only nach
# /opt/cinehaus/sql gemountet (siehe docker-compose.yml) und dieses Skript
# importiert die idempotente SQL-Datei als root ueber den Socket – das
# Root-Passwort ist zu diesem Zeitpunkt bereits gesetzt (siehe Rev. 40).
#
# Die Datei selbst enthält CREATE DATABASE IF NOT EXISTS + USE, ist also
# idempotent (Rev. 30) und kann mehrfach laufen.
# ---------------------------------------------------------------------------
# Rev. 40: Der mariadb-Entrypoint setzt das root-Passwort
# (SET PASSWORD FOR 'root'@'localhost' = PASSWORD(...)) in docker_setup_db,
# BEVOR er /docker-entrypoint-initdb.d ausfuehrt. Ein passwortloses
# `mariadb -u root` scheitert dort mit ERROR 1045; der Import brach ab, das
# Volume war danach initialisiert, aber die Tabellen fehlten
# ("Table 'cinodamenDB.Film' doesn't exist"). Deshalb wird das Root-Passwort
# jetzt per MYSQL_PWD aus der Service-Env uebergeben (gleicher Mechanismus
# wie docker_process_sql im Entrypoint).
set -euo pipefail

SQL_FILE="/opt/cinehaus/sql/cinehausdb.sql"

if [ ! -f "$SQL_FILE" ]; then
    echo "[cinehaus-init] WARNUNG: $SQL_FILE nicht gefunden – Import übersprungen."
    exit 0
fi

echo "[cinehaus-init] Importiere $SQL_FILE (Erststart) ..."
# Ohne Root-Passwort schlaegt der Import fehl (siehe Kopf, Rev. 40).
: "${MARIADB_ROOT_PASSWORD:?MARIADB_ROOT_PASSWORD fehlt im db-Service-Env}"
MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb --protocol=socket -u root < "$SQL_FILE"
echo "[cinehaus-init] cinehausdb.sql importiert."