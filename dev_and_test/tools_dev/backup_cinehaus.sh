#!/usr/bin/env bash
# ============================================================================
# backup_cinehaus.sh — Rev. 64 Open Backup & Rollback Safety Gate (S14).
#
# Creates an automated, OPEN-FORMAT Dev/Test backup before any schema
# migration or bulk seed operation:
#   - db_full.sql        full plain-text SQL dump (open format)
#   - tables/<T>.json    JSON exports of the seed-critical tables (open format)
#   - asset_manifest.json  generated poster/backdrop/badge files + SHA-256
#   - backup_metadata.json timestamp, DB name, row counts per table
#   - SHA256SUMS         checksums for every produced file
#
# Usage (from anywhere):
#   bash dev_and_test/tools_dev/backup_cinehaus.sh [--out=<dir>]
#
# Env: KINO_DB_NAME (default cinodamenDB), BACKUP_ROOT (default
#      dev_and_test/backups). Restore: restore_cinehaus.sh --backup-dir=<dir>.
# ============================================================================
set -u

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$REPO_ROOT" || exit 1

DB_NAME="${KINO_DB_NAME:-cinodamenDB}"
BACKUP_ROOT="${BACKUP_ROOT:-dev_and_test/backups}"
STAMP="$(date +%Y%m%d_%H%M%S)"
OUT_DIR="${BACKUP_ROOT}/rev64_${STAMP}"

for arg in "$@"; do
    case "$arg" in
        --out=*) OUT_DIR="${arg#--out=}" ;;
        *) echo "Unknown argument: $arg (allowed: --out=<dir>)" >&2; exit 2 ;;
    esac
done

mkdir -p "$OUT_DIR/tables" || exit 1

SUDO=""
if [ "$(id -u)" -ne 0 ]; then
    SUDO="sudo -n"
fi

DUMP_BIN=""
if command -v mysqldump >/dev/null 2>&1; then
    DUMP_BIN="mysqldump"
elif command -v mariadb-dump >/dev/null 2>&1; then
    DUMP_BIN="mariadb-dump"
fi
CLIENT_BIN=""
if command -v mariadb >/dev/null 2>&1; then
    CLIENT_BIN="mariadb"
elif command -v mysql >/dev/null 2>&1; then
    CLIENT_BIN="mysql"
fi

if [ -z "$DUMP_BIN" ] || [ -z "$CLIENT_BIN" ]; then
    echo "backup_cinehaus: mariadb/mysqldump client missing — cannot back up." >&2
    exit 1
fi

echo "── Rev. 64 Open Backup ─────────────────────────────────────────"
echo "DB: $DB_NAME · target: $OUT_DIR"

# 1) Full SQL dump (open format, authoritative restore source).
if ! $SUDO "$DUMP_BIN" -u root --single-transaction --routines \
        --databases "$DB_NAME" > "$OUT_DIR/db_full.sql" 2> "$OUT_DIR/dump_error.log"; then
    echo "backup_cinehaus: SQL dump failed:" >&2
    cat "$OUT_DIR/dump_error.log" >&2
    exit 1
fi
rm -f "$OUT_DIR/dump_error.log"
echo "SQL dump: $(wc -c < "$OUT_DIR/db_full.sql") bytes"

# 2) JSON exports of the seed-critical tables (open format, inspection aid).
TABLES="Benutzer Film Auffuehrung Reservierung TreueStufe TreuePraemie MitgliedPraemie
 Merkliste Sitzpraeferenz FilmJournal GruppenBuchung GruppenTeilnehmer GruppenSitz
 FilmKollektion KollektionFilm"
for T in $TABLES; do
    TSV="$OUT_DIR/tables/${T}.tsv"
    if ! $SUDO "$CLIENT_BIN" -u root -B -e \
            "SELECT * FROM \`${DB_NAME}\`.\`${T}\`" > "$TSV" 2>/dev/null; then
        echo "  skip ${T} (not present)"
        rm -f "$TSV"
        continue
    fi
    python3 dev_and_test/tools_dev/backup_helper.py jsonify \
        "$TSV" "$OUT_DIR/tables/${T}.json" "$T" || rm -f "$TSV"
    rm -f "$TSV"
done

# 3) Metadata + generated asset manifest (posters/backdrops/badges).
python3 dev_and_test/tools_dev/backup_helper.py metadata "$OUT_DIR" "$DB_NAME" || exit 1

# 4) Checksums for every produced file (verifiable restore input).
(
    cd "$OUT_DIR" || exit 1
    find . -type f ! -name SHA256SUMS -print0 | sort -z \
        | xargs -0 sha256sum > SHA256SUMS
    sha256sum -c SHA256SUMS --quiet || exit 1
) || { echo "backup_cinehaus: checksum verification failed" >&2; exit 1; }

COUNT="$(grep -c . "$OUT_DIR/SHA256SUMS")"
echo "SHA-256 verified: ${COUNT} files"
echo "── Backup complete: ${OUT_DIR} ──"
