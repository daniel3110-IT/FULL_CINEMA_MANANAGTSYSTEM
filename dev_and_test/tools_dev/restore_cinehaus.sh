#!/usr/bin/env bash
# ============================================================================
# restore_cinehaus.sh — Rev. 64 Open Backup Rollback (S14).
#
# Restores a backup produced by backup_cinehaus.sh:
#   1. verifies SHA256SUMS (fail-closed on tampered/incomplete backups)
#   2. imports db_full.sql into MariaDB as root (DROP + CREATE via dump)
#   3. compares restored row counts against backup_metadata.json
#
# Usage:
#   bash dev_and_test/tools_dev/restore_cinehaus.sh --backup-dir=<dir> [--yes]
#
# Without --yes the script is a DRY RUN (prints the plan, changes nothing).
# The restore is DESTRUCTIVE (replaces the database) — --yes is mandatory
# for execution (Dev/Test only, AGENTS.md §2e).
# ============================================================================
set -u

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$REPO_ROOT" || exit 1

BACKUP_DIR=""
CONFIRMED=0
for arg in "$@"; do
    case "$arg" in
        --backup-dir=*) BACKUP_DIR="${arg#--backup-dir=}" ;;
        --yes) CONFIRMED=1 ;;
        *) echo "Unknown argument: $arg (allowed: --backup-dir=<dir> --yes)" >&2; exit 2 ;;
    esac
done

if [ -z "$BACKUP_DIR" ] || [ ! -d "$BACKUP_DIR" ]; then
    echo "restore_cinehaus: --backup-dir=<dir> fehlt oder existiert nicht." >&2
    exit 2
fi
if [ ! -f "$BACKUP_DIR/db_full.sql" ] || [ ! -f "$BACKUP_DIR/SHA256SUMS" ]; then
    echo "restore_cinehaus: db_full.sql / SHA256SUMS fehlen in $BACKUP_DIR" >&2
    exit 1
fi

DB_NAME="${KINO_DB_NAME:-cinodamenDB}"
if [ -f "$BACKUP_DIR/backup_metadata.json" ]; then
    META_DB="$(python3 -c 'import json,sys; print(json.load(open(sys.argv[1], encoding="utf-8")).get("db_name",""))' \
        "$BACKUP_DIR/backup_metadata.json" 2>/dev/null || true)"
    if [ -n "$META_DB" ]; then
        DB_NAME="$META_DB"
    fi
fi

SUDO=""
if [ "$(id -u)" -ne 0 ]; then
    SUDO="sudo -n"
fi
CLIENT_BIN=""
if command -v mariadb >/dev/null 2>&1; then
    CLIENT_BIN="mariadb"
elif command -v mysql >/dev/null 2>&1; then
    CLIENT_BIN="mysql"
fi

echo "── Rev. 64 Restore ─────────────────────────────────────────────"
echo "Backup: $BACKUP_DIR · Ziel-DB: $DB_NAME"

# 1) Verify checksums (fail-closed).
if ! (cd "$BACKUP_DIR" && sha256sum -c SHA256SUMS --quiet); then
    echo "restore_cinehaus: SHA-256 verification FAILED — abort." >&2
    exit 1
fi
echo "SHA-256 verification: OK"

if [ "$CONFIRMED" -ne 1 ]; then
    echo "DRY RUN — no changes. Plan:"
    echo "  1. mariaDB import: $BACKUP_DIR/db_full.sql -> $DB_NAME (replaces the DB)"
    echo "  2. row-count check against backup_metadata.json"
    echo "Re-run with --yes to execute."
    exit 0
fi

if [ -z "$CLIENT_BIN" ]; then
    echo "restore_cinehaus: mariadb/mysql client missing." >&2
    exit 1
fi

# 2) Import the SQL dump (contains DROP/CREATE + data — open format).
if ! $SUDO "$CLIENT_BIN" -u root < "$BACKUP_DIR/db_full.sql"; then
    echo "restore_cinehaus: SQL import failed." >&2
    exit 1
fi
echo "SQL import: OK"

# 3) Compare restored counters against the backup metadata.
if [ ! -f "$BACKUP_DIR/backup_metadata.json" ]; then
    echo "restore_cinehaus: no backup_metadata.json — counters not compared."
    exit 0
fi
MISMATCH=0
while IFS=$'\t' read -r TABLE EXPECTED; do
    [ -n "$TABLE" ] || continue
    ACTUAL="$($SUDO "$CLIENT_BIN" -u root -N -B \
        -e "SELECT COUNT(*) FROM \`${DB_NAME}\`.\`${TABLE}\`" 2>/dev/null || echo "ERR")"
    if [ "$ACTUAL" = "$EXPECTED" ]; then
        printf '  OK   %-22s %s\n' "$TABLE" "$ACTUAL"
    else
        printf '  FAIL %-22s expected %s, got %s\n' "$TABLE" "$EXPECTED" "$ACTUAL"
        MISMATCH=1
    fi
done < <(python3 dev_and_test/tools_dev/backup_helper.py pairs "$BACKUP_DIR")

if [ "$MISMATCH" -ne 0 ]; then
    echo "restore_cinehaus: row counts differ — inspect the tables above." >&2
    exit 1
fi
echo "── Restore complete: counters match the backup ──"
