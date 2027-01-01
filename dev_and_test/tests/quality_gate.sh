#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Quality Gate (Rev. 46, H-4 / G-3)
#
# Verpflichtendes Gate vor jedem Commit/Release (AGENT.md §5):
#   1) php -l über alle app/**/*.php (blockiert; php muss vorhanden sein)
#   2) bash -n über alle dev_and_test/**/*.sh
#   3) python3 -m py_compile über dev_and_test tools/tests
#   4) python3 dev_and_test/tools_dev/code_audit.py (Style/Secret-Gate)
#   5) PHPStan Level 5 (phpstan.neon) – sofern phpstan.phar / Vendor-Binary da
#
# Aufruf:
#   bash dev_and_test/tests/quality_gate.sh
# Env:
#   PHP_BIN=php          PHP-Binary (default: php)
#   PHPSTAN_PHAR=...     Pfad zum phpstan.phar (sonst ./phpstan.phar, vendor/bin/phpstan, phpstan)
#   SKIP_PHPSTAN=1       PHPStan überspringen (Notausgang; Standard = Pflicht)
# Exit: 0 = alles grün, 1 = mindestens ein Gate-Fehler.
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"

PHP_BIN="${PHP_BIN:-php}"
FAIL=0

fail() { echo "[quality-gate] FAIL: $*" >&2; FAIL=$((FAIL + 1)); }

# --- 1) PHP lint sweep -------------------------------------------------------
if command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo "[quality-gate] php -l sweep …"
    count=0
    while IFS= read -r -d '' f; do
        count=$((count + 1))
        if ! "$PHP_BIN" -l "$f" >/dev/null 2>&1; then
            "$PHP_BIN" -l "$f" >&2 || true
            fail "php -l: $f"
        fi
    done < <(find app -name '*.php' -print0)
    echo "[quality-gate] php -l ok ($count Dateien)."
else
    fail "php ($PHP_BIN) nicht gefunden – PHP-Lint nicht ausgeführt (Docker: docker exec cinehaus-web …)."
fi

# --- 2) Shell syntax ----------------------------------------------------------
echo "[quality-gate] bash -n …"
while IFS= read -r -d '' f; do
    if ! bash -n "$f"; then
        fail "bash -n: $f"
    fi
done < <(find dev_and_test -name '*.sh' -print0)
echo "[quality-gate] bash -n ok."

# --- 3) Python syntax ----------------------------------------------------------
echo "[quality-gate] py_compile …"
python3 -m py_compile dev_and_test/tools_dev/*.py dev_and_test/tests/*.py || fail "py_compile"
echo "[quality-gate] py_compile ok."

# --- 4) Static audit -----------------------------------------------------------
echo "[quality-gate] code_audit.py …"
python3 dev_and_test/tools_dev/code_audit.py || fail "code_audit.py"

# --- 4a) Phase II F-166 + F-153 gates (single-tenant guard, secret scan) ------
echo "[quality-gate] F-166 single-tenant guard …"
python3 dev_and_test/tools_dev/guard_single_tenant.py || fail "single_tenant_guard"
echo "[quality-gate] F-153 secret scan …"
python3 dev_and_test/tools_dev/secret_scan.py || fail "secret_scan"

# --- 4b) Rev. 122 CI gates (F-135 credential drift + F-120 contract static) ----
echo "[quality-gate] F-135 credential drift check …"
python3 dev_and_test/tools_dev/check_credential_drift.py || fail "credential_drift"
echo "[quality-gate] F-120 integration contract static test …"
python3 -m unittest dev_and_test.tests.test_integration_contract_static || fail "contract_static"

# --- 4c) Rev. 123 CI gates (F-185 demo manifest integrity) --------------------
echo "[quality-gate] F-185 demo manifest integrity (manifest <-> SQL <-> credentials) …"
python3 dev_and_test/tests/manifest_integrity_check.py || fail "manifest_integrity"

# --- 5) PHPStan level 5 --------------------------------------------------------
if [ "${SKIP_PHPSTAN:-0}" = "1" ]; then
    echo "[quality-gate] PHPStan uebersprungen (SKIP_PHPSTAN=1)."
else
    PHPSTAN="${PHPSTAN_PHAR:-}"
    [ -n "$PHPSTAN" ] || { [ -f phpstan.phar ] && PHPSTAN="phpstan.phar"; } || true
    [ -n "$PHPSTAN" ] || { [ -f vendor/bin/phpstan ] && PHPSTAN="vendor/bin/phpstan"; } || true
    [ -n "$PHPSTAN" ] || { command -v phpstan >/dev/null 2>&1 && PHPSTAN="$(command -v phpstan)"; } || true
    if [ -n "$PHPSTAN" ] && command -v "$PHP_BIN" >/dev/null 2>&1; then
        echo "[quality-gate] PHPStan (Level 5) …"
        "$PHP_BIN" "$PHPSTAN" analyse --no-progress -c phpstan.neon || fail "phpstan"
    else
        echo "[quality-gate] WARN: PHPStan nicht verfügbar (phpstan.phar fehlt) – übersprungen."
    fi
fi

if [ "$FAIL" -gt 0 ]; then
    echo "[quality-gate] $FAIL Gate-Fehler." >&2
    exit 1
fi
# Rev. 123 (F-190): consolidated summary across all gates.
echo "[quality-gate] summary: php-lint + bash-n + py_compile + code_audit + credential_drift + contract_static + manifest_integrity -> all gates passed."
echo "[quality-gate] GRÜN."
exit 0
