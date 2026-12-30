#!/usr/bin/env bash
# ============================================================================
# verify_rev63.sh — one-command verification for Rev. 63 (slices S6–S13).
#
# Usage (from the repo root):
#   bash dev_and_test/tests/verify_rev63.sh
#
# Optional environment switches:
#   SKIP_DB=1     skip schema re-import + SQL counters (no local MariaDB/root)
#   SKIP_SEED=1   skip the three Rev. 63 seeders (needs php CLI)
#   SKIP_HTTP=1   skip the curl smoke checks (no running app)
#   BASE_URL=...  app base URL (default http://localhost:8081)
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
run "static wiring tests (Rev. 63)" python3 -m unittest discover -s dev_and_test/tests \
    -p 'test_rev63_member_expansion_static.py'

if python3 -c 'import yaml' >/dev/null 2>&1; then
    run "OpenAPI v2 yaml" python3 -c 'import sys, yaml; d = yaml.safe_load(open("app/api/v2_openapi.yaml", encoding="utf-8")); sys.exit(0 if str(d.get("openapi", "")).startswith("3.") and len(d.get("paths", {})) >= 20 else 1)'
else
    skip "OpenAPI v2 yaml" "pyyaml not installed"
fi

run "credentials.json valid" python3 -c 'import json, sys; d = json.load(open("dev_and_test/credentials/credentials.json", encoding="utf-8")); sys.exit(0 if isinstance(d, dict) and "rev63" in d else 1)'

audit_baseline_check() {
    local out count
    out="$(python3 dev_and_test/tools_dev/code_audit.py 2>&1 || true)"
    count="$(printf '%s\n' "$out" | grep -oE '[0-9]+ finding' | tail -1 | grep -oE '[0-9]+')"
    echo "code_audit findings: ${count:-unknown} (baseline ${AUDIT_BASELINE})"
    [ -n "${count:-}" ] && [ "$count" -le "$AUDIT_BASELINE" ]
}
run "code_audit baseline (<= ${AUDIT_BASELINE})" audit_baseline_check

# 2) PHP syntax (host php CLI) ------------------------------------------------
php_lint_rev63() {
    local f
    for f in app/includes/member_center.php app/includes/member_actions.php \
             app/includes/group_booking.php app/api/v2.php \
             app/controllers/member.php app/controllers/seats.php \
             app/controllers/admin_pos.php dev_and_test/tes_seed/seed_members_expanded.php \
             dev_and_test/tes_seed/seed_movies_2026.php dev_and_test/tes_seed/seed_archive_collections.php; do
        php -l "$f" >/dev/null || return 1
    done
}
if command -v php >/dev/null 2>&1; then
    run "php -l (Rev. 63 files)" php_lint_rev63
else
    skip "php -l (Rev. 63 files)" "php CLI not installed"
fi

# 3) Schema + seeders (optional; needs MariaDB + php CLI) --------------------
if [ "${SKIP_DB:-0}" = "1" ] || ! command -v mariadb >/dev/null 2>&1; then
    skip "schema re-import" "SKIP_DB=1 or mariadb client missing"
else
    run "schema re-import" bash -c 'sudo -n mariadb -u root < app/sql/cinehausdb.sql'
fi

if [ "${SKIP_SEED:-0}" = "1" ] || ! command -v php >/dev/null 2>&1; then
    skip "Rev. 63 seeders (movies/archive/members)" "SKIP_SEED=1 or php CLI missing"
else
    run "seed: movies 2026" bash -c 'php dev_and_test/tes_seed/seed_movies_2026.php'
    run "seed: archive/collections" bash -c 'php dev_and_test/tes_seed/seed_archive_collections.php'
    run "seed: members expanded" bash -c 'php dev_and_test/tes_seed/seed_members_expanded.php'
fi

rev63_counters() {
    local n
    n="$(sudo -n mariadb -u root -N -B -e \
        "SELECT COUNT(*) FROM cinemagsys.Benutzer WHERE member_id BETWEEN 2001 AND 2150" 2>/dev/null || true)"
    echo "Benutzer 2001-2150: ${n:-?} (expected 150)"
    [ "${n:-0}" = "150" ] || return 1
    n="$(sudo -n mariadb -u root -N -B -e \
        "SELECT COUNT(*) FROM cinemagsys.Film WHERE film_id BETWEEN 401 AND 422" 2>/dev/null || true)"
    echo "Film 401-422: ${n:-?} (expected 22)"
    [ "${n:-0}" = "22" ] || return 1
    n="$(sudo -n mariadb -u root -N -B -e \
        "SELECT COUNT(*) FROM cinemagsys.FilmKollektion" 2>/dev/null || true)"
    echo "FilmKollektion: ${n:-?} (expected 8)"
    [ "${n:-0}" = "8" ]
}
if [ "${SKIP_DB:-0}" = "1" ] || ! command -v mariadb >/dev/null 2>&1; then
    skip "Rev. 63 counters (SQL)" "SKIP_DB=1 or mariadb client missing"
else
    run "Rev. 63 counters (SQL)" rev63_counters
fi

# 4) HTTP smoke (running app) --------------------------------------------------
http_health_v2() { curl -fsS "${BASE_URL}/api/v2.php?pfad=health" | grep -q '"version":"v2"'; }
http_kollektionen_gone() {
    # Rev. 65 (OT-003): public collection routes removed — Filmarchiv only.
    [ "$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php?seite=kollektionen")" = "404" ]
}
http_member_anon() {
    [ "$(curl -s -o /dev/null -w '%{http_code}' "${BASE_URL}/index.php?seite=member")" = "403" ]
}
if [ "${SKIP_HTTP:-0}" = "1" ] || ! command -v curl >/dev/null 2>&1; then
    skip "HTTP smoke (API v2 health, kollektionen gone, member 403)" "SKIP_HTTP=1 or curl missing"
else
    run "API v2 health" http_health_v2
    run "kollektionen route gone (404)" http_kollektionen_gone
    run "member page 403 anonymous" http_member_anon
fi

echo ""
echo "================================================================"
printf '%s\n' "${RESULTS[@]}"
echo "----------------------------------------------------------------"
echo "Result: ${PASS} passed, ${FAIL} failed, ${SKIP} skipped"
[ "$FAIL" -eq 0 ]

