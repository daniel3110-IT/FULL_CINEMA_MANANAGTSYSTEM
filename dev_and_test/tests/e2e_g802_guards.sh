#!/usr/bin/env bash
# ============================================================================
# G8-02 Phase 3 – Guard-Regression (Controller/View-Split)
#
# Prüft die frühen 400/404-Ausstiege der Controller: Antwort MUSS den erwarteten
# Status liefern, KEINE PHP-Warnungen enthalten und den normalen View NICHT
# nach dem Fehlerblock rendern ($renderView-Guard).
#
# Aufruf: bash dev_and_test/tests/e2e_g802_guards.sh [BASE_URL]
# Exit-Code: 0 = alles OK, 1 = mindestens ein Fehler.
# ============================================================================
set -u
BASE="${1:-http://localhost:8081}"
PASS=0
FAIL=0
TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT

# pruefe <Name> <URL> <erwarteter Status> <verbotener View-Marker>
pruefe() {
    local name="$1" url="$2" want="$3" forbid="$4" code errs bad=0
    code=$(curl -s -o "$TMP" -w '%{http_code}' --max-time 20 "$url" || echo 000)
    errs=$(grep -ciE 'Fatal error|Uncaught|Warning:|Deprecated:|Notice:' "$TMP" || true)
    [ "$code" = "$want" ] || bad=1
    [ "$errs" -eq 0 ] || bad=1
    if [ -n "$forbid" ] && grep -q "$forbid" "$TMP"; then
        bad=1
    fi
    if [ "$bad" -eq 0 ]; then
        PASS=$((PASS + 1))
        printf 'OK   %-34s (%s)\n' "$name" "$code"
    else
        FAIL=$((FAIL + 1))
        printf 'FAIL %-34s (http=%s want=%s php_errs=%s)\n' "$name" "$code" "$want" "$errs"
    fi
}

pruefe "film invalid id"     "$BASE/index.php?seite=film&film=abc"            400 "ch-filmdetail"
pruefe "film missing id"     "$BASE/index.php?seite=film&film=999999"         404 "ch-filmdetail"
SEATS_VIEW_H1='<h1 class="ch-title">Sitzplätze wählen</h1>'
pruefe "seats invalid id"    "$BASE/index.php?seite=seats&screening=abc"      400 "$SEATS_VIEW_H1"
pruefe "seats missing id"    "$BASE/index.php?seite=seats&screening=999999"   404 "$SEATS_VIEW_H1"
pruefe "news missing id"     "$BASE/index.php?seite=news&news=999999"         404 "ch-rss-aside"

echo "G802 GUARDS: $PASS OK, $FAIL FAIL"
[ "$FAIL" -eq 0 ]
