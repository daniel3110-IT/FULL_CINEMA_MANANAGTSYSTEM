#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Nextcloud extended provisioning (Rev. 71)
#
# Adds to the base nc-provision.sh (Rev. 45):
#   * staff groups      cinehaus-mgmt · cinehaus-shift-lead · cinehaus-technical
#                       cinehaus-pos · cinehaus-b2b · cinehaus-auditor
#   * department tree   /CINEHAUS/Management|Admin|Staff|Accounting|Technical
#   * seeded documents  fictional, no secrets (shift plan, distributor report,
#                       z-bons, dsfinvk sample, cue sheet, contracts)
#
# Run on the HOST:  bash dev_and_test/docker_containers/bin/nc-provision-extended.sh
# Idempotent: re-runs skip existing groups/folders. WebDAV steps need
# NC_ADMIN_USER / NC_ADMIN_PASS (set in dev_and_test/docker_containers/.env).
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1
log() { printf '[nc-ext] %s\n' "$*"; }

ENV_FILE=".env"
[ -f "$ENV_FILE" ] || { log "ERROR: dev_and_test/docker_containers/.env missing"; exit 1; }
# shellcheck disable=SC1090
set -a; . "$ENV_FILE"; set +a

NC_ADMIN_USER="${NC_ADMIN_USER:-admin}"
NC_ADMIN_PASS="${NC_ADMIN_PASS:-}"
NC_URL="${NC_URL:-http://127.0.0.1:8080}"

OCC=(docker exec -u www-data cinemagsys-nextcloud php occ)

# --- 1) staff groups ----------------------------------------------------------
for group in cinehaus-mgmt cinehaus-shift-lead cinehaus-technical \
             cinehaus-pos cinehaus-b2b cinehaus-auditor; do
    "${OCC[@]}" group:add "$group" >/dev/null 2>&1 || true
done
log "groups ensured (6)"

# --- 2) department folder tree + seeded documents (WebDAV, idempotent) --------
if [ -z "$NC_ADMIN_PASS" ]; then
    log "NC_ADMIN_PASS not set – skipping WebDAV folder/document seeding"
    exit 0
fi

dav_mkcol() {   # path under /remote.php/dav/files/<user>/
    curl -sf -u "$NC_ADMIN_USER:$NC_ADMIN_PASS" -X MKCOL \
        "$NC_URL/remote.php/dav/files/$NC_ADMIN_USER/$1" >/dev/null 2>&1 || true
}

dav_put() {     # remote path, local content (stdin)
    curl -sf -u "$NC_ADMIN_USER:$NC_ADMIN_PASS" -T - \
        "$NC_URL/remote.php/dav/files/$NC_ADMIN_USER/$1" >/dev/null 2>&1 || true
}

for f in CINEHAUS CINEHAUS/Management CINEHAUS/Admin CINEHAUS/Staff \
         CINEHAUS/Accounting CINEHAUS/Technical CINEHAUS/Management/contracts; do
    dav_mkcol "$f"
done
log "department tree ensured (/CINEHAUS/...)"

# fictional seeded documents (placeholders, no real data)
echo "# CINEHAUS cue sheet (Rev. 71 seed)" \
    | dav_put "CINEHAUS/Technical/cue_sheet_rev71.md"
echo "staff_name;shift;role" \
    | dav_put "CINEHAUS/Staff/shift_plan_rev71.csv"
echo "date;distributor;amount" \
    | dav_put "CINEHAUS/Management/distributor_report_rev71.csv"
echo "z-bon placeholder (fictional dev data)" \
    | dav_put "CINEHAUS/Accounting/z_bons_rev71.txt"
echo "dsfinvk_export_sample" \
    | dav_put "CINEHAUS/Accounting/dsfinvk_export_sample.csv"
echo "# Contract placeholder (fictional)" \
    | dav_put "CINEHAUS/Management/contracts/demo_partner_contract.md"
log "seeded 6 fictional documents"
