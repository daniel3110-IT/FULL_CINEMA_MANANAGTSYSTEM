#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Schema-Check / Schema-Sync fuer bestehende db_data-Volumes
# (Rev. 40: leere DB – erweitert: Drift-Erkennung fuer spaetere Revisionen)
#
# Der MariaDB-Entrypoint fuehrt /docker-entrypoint-initdb.d NUR bei leerem
# Datenvolume aus. Ein Volume, das vor spaeteren Schema-Erweiterungen
# initialisiert wurde, hat deshalb einen veralteten Stand. Typische Symptome:
#   * SQLSTATE[42S02] ... Table 'cinemagsys.films' doesn't exist (leere DB)
#   * SQLSTATE[42S22] Unknown column 'name_en' in 'SELECT' (snacks-Seite, Rev. 83)
#   * leere Speisekarte auf /gastronomie (Tabelle menu_items fehlt, Rev. 84)
#   * Saalplan ohne die neuen Saele 10-15 (Rev. 84)
#   * fehlende Rev.-85-Tabellen (departments, document_templates, ...)
#
# Dieses Skript prueft das im laufenden db-Container und importiert bei Bedarf
# die idempotente app/sql/cinehausdb.sql nach (kein Datenverlust, kein
# Volume-Loeschen): CREATE TABLE IF NOT EXISTS, guarded ALTERs ueber
# information_schema, INSERT IGNORE + ON DUPLICATE KEY UPDATE – mehrfach
# ausfuehrbar. Danach werden die Saalplan-SVGs neu erzeugt
# (tools/generate_halls.php), damit die neuen Saele im Saalplan erscheinen.
#
# Aufruf:  bash dev_and_test/docker_containers/bin/db-ensure-schema.sh
# Danach:  docker exec cinemagsys-web php cli/seed_all.php
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPO_ROOT="$(cd "$DEV_DIR/../.." && pwd)"
ENV_FILE="$DEV_DIR/.env"
SQL_FILE="$REPO_ROOT/app/sql/cinehausdb.sql"
CONTAINER="cinemagsys-db"
# Rev. 90: apps split — the monolith cinemagsys-web is legacy (profile legacy-web);
# the standard web container is now cinemagsys-public-web.
WEB_CONTAINER="cinemagsys-public-web"

info() { printf '[db-ensure] %s\n' "$*"; }
fehl() { printf '[db-ensure] FEHLER: %s\n' "$*" >&2; exit 1; }

[ -f "$ENV_FILE" ] || fehl "$ENV_FILE fehlt (cp dev_and_test/docker_containers/.env.example dev_and_test/docker_containers/.env)"
[ -f "$SQL_FILE" ] || fehl "$SQL_FILE fehlt"

wert() { grep -E "^$1=" "$ENV_FILE" | head -1 | cut -d= -f2- || true; }

DB_NAME="$(wert KINO_DB_NAME)"
ROOT_PASS="$(wert MARIADB_ROOT_PASS)"
[ -n "$DB_NAME" ] || fehl "KINO_DB_NAME fehlt in $ENV_FILE"
[ -n "$ROOT_PASS" ] || fehl "MARIADB_ROOT_PASS fehlt in $ENV_FILE"

command -v docker >/dev/null 2>&1 || fehl "docker nicht im PATH"
docker inspect -f '{{.State.Running}}' "$CONTAINER" 2>/dev/null | grep -q true \
    || fehl "Container $CONTAINER laeuft nicht (cd dev_and_test/docker_containers && docker compose up -d db)."

# SQL als root ueber den Socket; Passwort per MYSQL_PWD (nicht auf der Kommandozeile).
db_sql() { docker exec -i -e MYSQL_PWD="$ROOT_PASS" "$CONTAINER" mariadb --protocol=socket -u root "$@"; }

zaehle() { db_sql -N -B -e "$1" 2>/dev/null | tr -d '[:space:]' || echo 0; }
hat_tabelle() {
    [ "$(zaehle "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${DB_NAME}' AND TABLE_NAME='$1';")" != "0" ]
}
hat_spalte() {
    [ "$(zaehle "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='${DB_NAME}' AND TABLE_NAME='$1' AND COLUMN_NAME='$2';")" != "0" ]
}

# Drift-Landmarks: je eine fehlende Erweiterung genuegt fuer einen Re-Import.
fehlend=""
merke() { fehlend="${fehlend}${fehlend:+, }$1"; }

if ! hat_tabelle films; then
    merke "Basis-Schema (Tabelle films fehlt)"
else
    hat_spalte snacks name_en || merke "snacks.name_en (Rev. 83 S23)"
    hat_tabelle menu_items       || merke "Tabelle menu_items (Rev. 84 – Speisekarte)"
    hat_tabelle bar_drinks       || merke "Tabelle bar_drinks (Rev. 84)"
    [ "$(zaehle "SELECT COUNT(*) FROM halls WHERE hall_id = 10;")" != "0" ] \
        || merke "Saele 10-15 (Rev. 84 – Saalplan)"
    hat_tabelle departments         || merke "Tabelle departments (Rev. 85)"
    hat_tabelle document_templates  || merke "Tabelle document_templates (Rev. 85)"
fi

if [ -z "$fehlend" ]; then
    info "Schema ist aktuell (${DB_NAME}) – nichts zu tun."
    exit 0
fi

info "Schema-Drift erkannt: ${fehlend}"
info "Importiere $SQL_FILE (idempotent: guarded ALTERs, INSERT IGNORE) ..."
db_sql < "$SQL_FILE"
info "Import abgeschlossen."

# Saalplan-SVGs neu erzeugen, damit neue Saele (10-15) im Saalplan erscheinen.
if docker inspect -f '{{.State.Running}}' "$WEB_CONTAINER" 2>/dev/null | grep -q true; then
    info "Regeneriere Saalplan-SVGs (php tools/generate_halls.php) ..."
    docker exec "$WEB_CONTAINER" php tools/generate_halls.php \
        || info "WARNUNG: generate_halls.php fehlgeschlagen – Saalplan-SVGs bitte manuell erzeugen."
fi

info "Fertig. Testdaten bei Bedarf: docker exec $WEB_CONTAINER php cli/seed_all.php"