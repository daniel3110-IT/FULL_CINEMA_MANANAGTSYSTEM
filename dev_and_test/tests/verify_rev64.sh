#!/usr/bin/env bash
# ============================================================================
# verify_rev64.sh — one-command verification for Rev. 64 (slices S14–S19).
#
# Usage (from the repo root):
#   bash dev_and_test/tests/verify_rev64.sh
#
# Optional environment switches:
#   SKIP_ASSETS=1  skip the deterministic asset generation runs
#   SKIP_HTTP=1    skip the curl smoke checks (no running app)
#   BASE_URL=...   app base URL (default http://localhost:8081)
#
# Exit code: 0 = all executed checks passed, 1 = at least one failed.
# ============================================================================
set -u

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$REPO_ROOT" || exit 1

BASE_URL="${BASE_URL:-http://localhost:8081}"
AUDIT_BASELINE=152   # Rev. 62 baseline finding count — no new findings allowed
PASS=0
FAIL=0
SKIP=0
RESULTS=()

run() {
    local name="$1"
    shift
    echo ""
    echo "── ${name} ──────────────────────────────────────────────"
    if "$@"; then
        PASS=$((PASS + 1))
        RESULTS+=("PASS  ${name}")
    else
        FAIL=$((FAIL + 1))
        RESULTS+=("FAIL  ${name}")
    fi
}

skip() {
    SKIP=$((SKIP + 1))
    RESULTS+=("SKIP  $1")
    echo ""
    echo "-- SKIP $1 ($2)"
}

# 1) Static gates -------------------------------------------------------------
run "php_lint_fallback (app)" python3 dev_and_test/tools_dev/php_lint_fallback.py app
run "static tests (Rev. 64)" python3 -m unittest discover -s dev_and_test/tests \
    -p 'test_rev64_static.py'

run "bash -n (backup/restore)" bash -c \
    'bash -n dev_and_test/tools_dev/backup_cinehaus.sh && bash -n dev_and_test/tools_dev/restore_cinehaus.sh'

audit_baseline_check() {
    local out rc count
    out="$(python3 dev_and_test/tools_dev/code_audit.py 2>&1)"
    rc=$?
    if [ "$rc" -eq 0 ]; then
        echo "code_audit: exit 0 (clean / baseline-tolerated)"
        return 0
    fi
    count="$(printf '%s\n' "$out" | grep -oE '[0-9]+ finding' | tail -1 | grep -oE '[0-9]+')"
    echo "code_audit findings: ${count:-unknown} (baseline ${AUDIT_BASELINE})"
    [ -n "${count:-}" ] && [ "$count" -le "$AUDIT_BASELINE" ]
}
run "code_audit baseline (<= ${AUDIT_BASELINE})" audit_baseline_check

# 2) Tier-1 asset generation (deterministic, byte-identical on re-run) --------
manifest_check() {
    python3 - <<'PY'
import json
import sys

data = json.load(open("dev_and_test/assets/dev_test_media/asset_manifest.json", encoding="utf-8"))
sections = data.get("sections", {})
print("manifest sections:", {k: len(v) for k, v in sections.items()})
ok = (len(sections.get("posters", [])) >= 104
      and len(sections.get("backdrops", [])) >= 104
      and len(sections.get("badges", [])) >= 19)
sys.exit(0 if ok else 1)
PY
}

if [ "${SKIP_ASSETS:-0}" = "1" ]; then
    skip "asset generators (posters/backdrops/badges)" "SKIP_ASSETS=1"
else
    run "generate UI badges" python3 app/tools/generate_ui_icons.py
    run "generate movie posters" python3 app/tools/generate_movie_posters.py
    run "generate movie backdrops" python3 app/tools/generate_movie_backdrops.py
    run "asset manifest counters" manifest_check
fi

# 3) Backup helper smoke (no DB needed) ----------------------------------------
backup_helper_smoke() {
    local tmp
    tmp="$(mktemp -d)"
    python3 dev_and_test/tools_dev/backup_helper.py metadata "$tmp" cinodamenDB
    local rc=$?
    rm -rf "$tmp"
    return "$rc"
}
run "backup helper metadata smoke" backup_helper_smoke

# 4) PHP syntax (host php CLI) --------------------------------------------------
php_lint_rev64() {
    local f
    for f in app/includes/poster.php \
             app/views/home.php app/index.php app/includes/header.php; do
        php -l "$f" >/dev/null || return 1
    done
}
if command -v php >/dev/null 2>&1; then
    run "php -l (Rev. 64 files)" php_lint_rev64
else
    skip "php -l (Rev. 64 files)" "php CLI not installed"
fi

# 5) HTTP smoke (running app) ----------------------------------------------------
http_klassiker_gone() {
    # Rev. 65 (OT-003): public classics route removed — Filmarchiv only.
    [ "$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php?seite=klassiker")" = "404" ]
}
http_klassiker_alias_gone() {
    [ "$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php?seite=classics")" = "404" ]
}
if [ "${SKIP_HTTP:-0}" = "1" ] || ! command -v curl >/dev/null 2>&1; then
    skip "HTTP smoke (klassiker gone, classics alias gone)" "SKIP_HTTP=1 or curl missing"
else
    run "klassiker route gone (404)" http_klassiker_gone
    run "classics alias gone (404)" http_klassiker_alias_gone
fi

echo ""
echo "================================================================"
printf '%s\n' "${RESULTS[@]}"
echo "----------------------------------------------------------------"
echo "Result: ${PASS} passed, ${FAIL} failed, ${SKIP} skipped"
[ "$FAIL" -eq 0 ]
