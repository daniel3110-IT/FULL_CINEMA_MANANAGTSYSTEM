#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – F-108 LDAP Read-Only Enforcement Gate (Rev. 122)
#
# Runs dev_and_test/e2e/test_ldap_readonly.py: every write/modify/delete
# attempt with the Dev/Test service credentials (svc_nextcloud / svc_webapp)
# MUST be rejected by the OpenLDAP ACLs (result 50 = insufficientAccess).
#
# Aufruf:
#   bash dev_and_test/tests/e2e_ldap_ro.sh
# Exit: 0 = Gate grün (oder LDAP nicht erreichbar → SKIP), 1 = Verstoß.
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"

if ! python3 -c 'import ldap3' >/dev/null 2>&1; then
    echo "[F-108] SKIP: python3 ldap3 module missing."
    exit 0
fi

python3 dev_and_test/e2e/test_ldap_readonly.py
