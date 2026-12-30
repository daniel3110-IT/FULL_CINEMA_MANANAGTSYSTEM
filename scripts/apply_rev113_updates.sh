#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# CINEHAUS — Rev. 113 one-shot DB updates (wave refactor_media_data_separation)
#
# Applies to the RUNNING dev database (idempotent, safe to re-run):
#   1) database/schema/99_modules_table.sql          — `modules` registry table
#   2) dev_and_test/demo_data/sql/91_modules_seed.sql — 7 extension-module rows
#   3) database/migrations/rev113_address_altenhoeferallee.sql — address fix
#
# Usage (any directory):   bash scripts/apply_rev113_updates.sh
# Auto-detects the DB container (cinemagsys-db or cinemagsys-quick-db).
# DB name: env KINO_DB_NAME or default `cinemagsys`.
# Requires docker in PATH (run in your normal terminal — not in a restricted shell).
# =============================================================================

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
die() { echo "[rev113] FEHLER: $*" >&2; exit 1; }

command -v docker >/dev/null 2>&1 \
    || die "docker nicht im PATH — bitte im normalen Terminal ausfuehren (oder phpMyAdmin nutzen)."

CONTAINER=""
for c in cinemagsys-db cinemagsys-quick-db; do
    if [ "$(docker inspect -f '{{.State.Running}}' "$c" 2>/dev/null || true)" = "true" ]; then
        CONTAINER="$c"
        break
    fi
done
[ -n "$CONTAINER" ] || die "kein laufender DB-Container gefunden (cinemagsys-db / cinemagsys-quick-db). Stack zuerst starten."

DB="${KINO_DB_NAME:-cinemagsys}"
echo "[rev113] DB-Container: ${CONTAINER} · Datenbank: ${DB}"

run_sql_file() {
    local datei="$1"
    [ -f "$datei" ] || die "Datei fehlt: $datei"
    echo "[rev113] -> ${datei#"$ROOT"/}"
    docker exec -i "$CONTAINER" sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$1"' sh "$DB" < "$datei"
}

run_sql_file "$ROOT/database/schema/99_modules_table.sql"
run_sql_file "$ROOT/dev_and_test/demo_data/sql/91_modules_seed.sql"
run_sql_file "$ROOT/database/migrations/rev113_address_altenhoeferallee.sql"

echo "[rev113] Kontrolle:"
docker exec -i "$CONTAINER" sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$1" -e "
  SELECT COUNT(*) AS module_rows FROM modules;
  SELECT module_key, is_active FROM modules ORDER BY module_key;
  SELECT key_name, value FROM configurations
   WHERE key_name IN (\x27firma_strasse\x27, \x27firma_ort\x27, \x27standort_info_text\x27);"' sh "$DB"

echo ""
echo "[rev113] OK — jetzt im Management Center neu laden:"
echo "  System & Infrastruktur -> Modul-Konfiguration (?seite=admin_module_config)"
echo "  Impressum/Footer zeigen die neue Adresse (DB-Werte sind gesetzt)."
