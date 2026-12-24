#!/usr/bin/env bash
# purge_legacy.sh - Rev. 85 S1: idempotent legacy purge (Dev/Test only).
#
# Moves superseded credential stubs / legacy SQL migrations / archive seed SQL /
# superseded working plans into docs/archive/superseded/rev85/ and removes runtime
# artifacts. Idempotent: re-run is a no-op once items are gone.
#
# Usage:
#   bash dev_and_test/bin/purge_legacy.sh            # dry-run (default)
#   bash dev_and_test/bin/purge_legacy.sh --apply    # execute
#
# Never touches docs/04_status_and_history/ (status history is preserved).
set -euo pipefail

APPLY=0
[ "${1:-}" = "--apply" ] && APPLY=1
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ARCH="$ROOT/docs/archive/superseded/rev85"

moved=0
would=0

move_item() { # $1 = repo-relative path, $2 = dest sub-path under ARCH
    local src="$ROOT/$1" dest="$ARCH/$2"
    [ -e "$src" ] || return 0
    if [ "$APPLY" = "1" ]; then
        mkdir -p "$(dirname "$dest")"
        mv -f "$src" "$dest"
        echo "MOVED   $1 -> docs/archive/superseded/rev85/$2"
        moved=$((moved + 1))
    else
        echo "WOULD   $1 -> docs/archive/superseded/rev85/$2"
        would=$((would + 1))
    fi
}

remove_glob() { # $1 = repo-relative glob
    local f
    for f in $ROOT/$1; do
        [ -e "$f" ] || continue
        if [ "$APPLY" = "1" ]; then
            if rm -rf "$f" 2>/dev/null; then
                echo "REMOVED ${f#"$ROOT"/}"
                moved=$((moved + 1))
            else
                echo "SKIP (no permission) ${f#"$ROOT"/}"
            fi
        else
            echo "WOULD REMOVE ${f#"$ROOT"/}"
            would=$((would + 1))
        fi
    done
}

# 1) Superseded credential stubs (consolidated into dev_and_test/credentials/)
move_item "test_credentials.md" "credential_stubs/test_credentials.md"
move_item "dev_and_test/backupdata_notauch" "credential_stubs/backupdata_notauch"

# 2) Stray nested duplicate
move_item "dev_and_test/dev_and_test" "stray/dev_and_test"

# 3) Legacy SQL migrations (superseded by consolidated cinehausdb.sql)
for f in 03_archive_migration.sql 03_archive_migration_down.sql \
         09_castcrew_migration.sql 09_castcrew_migration_down.sql \
         11_slice01_schema_sync.sql 12_slice05_imax_format.sql 13_pos_zreport_columns.sql; do
    move_item "app/sql/$f" "legacy_sql/$f"
done

# 4) Archive seed SQL (superseded by CLI seeders)
for f in 04_archive_seed_films.sql 05_archive_seed_users.sql \
         06_archive_seed_reviews.sql 07_archive_seed_transactions.sql; do
    move_item "database/seeds/dev_test/sql/$f" "archive_seed_sql/$f"
done

# 5) Superseded working plans (Rev. 80/84) - archived, never deleted history
for f in PLAN.md TASKS.md EXECUTION_PLAN.md HANDOFF_CHECKLIST.md; do
    move_item "$f" "plans/$f"
done
move_item "docs/plans/PLAN_POS_MANAGEMENT_PROFILE_GUI.md" "plans/PLAN_POS_MANAGEMENT_PROFILE_GUI.md"

# 6) Runtime artifacts (regenerated)
remove_glob "app/receipts/*.pdf"
remove_glob "app/cache/pos_config.json"
remove_glob "app/cache/query/*"

echo "--- purge_legacy summary: moved/removed=$moved would=$would apply=$APPLY ---"
