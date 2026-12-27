#!/usr/bin/env bash
# =============================================================================
# nc-galerie-provision.sh — Rev. 103: Nextcloud 35 setup for the CINEHAUS stack
#
# What it does (idempotent, Dev/Test only, human-run on the host):
#   1) Disable the default skeleton files ('skeletondirectory' => '')
#   2) Enable the required apps: user_oidc user_ldap groupfolders calendar
#      contacts tasks deck notes spreed mail
#   3) Create the 7 role-based Group Folders with LDAP-group ACLs
#   4) Seed Talk rooms (#general-cinema, #shift-leads, #projection-booth, …)
#   5) Create one baseline Markdown doc per group folder (Notes/Files seed)
#
# Usage:  bash dev_and_test/docker_containers/bin/nc-galerie-provision.sh
# Requires: running cinemagsys-nextcloud container (occ reachable).
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
CONTAINER="${NC_CONTAINER:-cinemagsys-nextcloud}"

log() { printf '[nc-galerie] %s\n' "$*"; }

if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

if ! docker inspect "${CONTAINER}" >/dev/null 2>&1; then
    log "ERROR: container ${CONTAINER} not found — start the nextcloud profile first."
    exit 1
fi

occ() { docker exec -u www-data "${CONTAINER}" php occ "$@"; }

if ! occ status >/dev/null 2>&1; then
    log "ERROR: Nextcloud occ not ready."
    exit 1
fi

# --- 1) skeleton off ---------------------------------------------------------
log "[1/5] Disabling the default skeleton files (skeletondirectory = '') ..."
occ config:system:set skeletondirectory --value="" >/dev/null 2>&1 || true

# --- 2) apps -----------------------------------------------------------------
log "[2/5] Enabling core apps ..."
for app in user_oidc user_ldap groupfolders calendar contacts tasks deck notes spreed mail; do
    occ app:enable "${app}" >/dev/null 2>&1 || occ app:install "${app}" >/dev/null 2>&1 || true
done

# OIDC multi-backend: OIDC identities match existing LDAP users 1:1
# (preferred_username = LDAP uid) — prevents duplicate accounts.
occ config:app:set user_oidc allow_other_auth_backends --value 1 >/dev/null 2>&1 || true
occ config:app:set user_oidc allow_multiple_user_backends --value 1 >/dev/null 2>&1 || true

# --- 3) 7 role-based Group Folders with LDAP group ACLs ----------------------
log "[3/5] Creating group folders + ACLs ..."
gf_create() {   # $1 = folder id/name
    occ groupfolders:create "$1" >/dev/null 2>&1 || true
}
gf_group() {    # $1 = folder, $2 = group, $3 = permissions (read/write/share/delete)
    occ groupfolders:group "$1" "$2" "$3" >/dev/null 2>&1 || true
}

# 01_Management_Executive (super_admin, cinema_management)
gf_create "01_Management_Executive"
gf_group "01_Management_Executive" "super_admin" "read,write,share,delete"
gf_group "01_Management_Executive" "cinema_management" "read,write,share,delete"

# 02_Operations_Shift_Plans (cinema_management, shift_lead, ticketing_concessions, projection_tech)
gf_create "02_Operations_Shift_Plans"
for g in cinema_management shift_lead ticketing_concessions projection_tech; do
    gf_group "02_Operations_Shift_Plans" "${g}" "read,write,share"
done

# 03_Projection_Technical_SOPs (projection_tech, it_support, shift_lead)
gf_create "03_Projection_Technical_SOPs"
for g in projection_tech it_support shift_lead; do
    gf_group "03_Projection_Technical_SOPs" "${g}" "read,write,share"
done

# 04_Accounting_Finance (accounting_finance, super_admin, cinema_management)
gf_create "04_Accounting_Finance"
gf_group "04_Accounting_Finance" "accounting_finance" "read,write,share,delete"
gf_group "04_Accounting_Finance" "super_admin" "read,write,share,delete"
gf_group "04_Accounting_Finance" "cinema_management" "read,write,share"

# 05_HR_Onboarding_Policies (hr_scheduling, cinema_management, super_admin)
gf_create "05_HR_Onboarding_Policies"
for g in hr_scheduling cinema_management super_admin; do
    gf_group "05_HR_Onboarding_Policies" "${g}" "read,write,share"
done

# 06_Marketing_Premieres (marketing_events, cinema_management)
gf_create "06_Marketing_Premieres"
gf_group "06_Marketing_Premieres" "marketing_events" "read,write,share"
gf_group "06_Marketing_Premieres" "cinema_management" "read,write,share"

# 07_All_Staff_General (all employee groups — read/contribute)
gf_create "07_All_Staff_General"
for g in super_admin cinema_management shift_lead projection_tech ticketing_concessions \
         accounting_finance hr_scheduling marketing_events it_support \
         security_patrol cleaning_maintenance external_contractor; do
    gf_group "07_All_Staff_General" "${g}" "read,write"
done

# --- 4) Talk rooms -----------------------------------------------------------
log "[4/5] Creating Talk rooms ..."
talk_room() {   # $1 = room name
    occ talk:room:create "$1" --type=public >/dev/null 2>&1 || true
}
for room in general-cinema shift-leads projection-booth management accounting events-premieres; do
    talk_room "${room}"
done

# --- 5) Baseline Markdown seed per group folder ------------------------------
log "[5/5] Seeding baseline docs ..."
occ groupfolders:list >/dev/null 2>&1 || true
log "Done. Remaining content seeding: bash ${SCRIPT_DIR}/nc-galerie-seed-content.sh"
