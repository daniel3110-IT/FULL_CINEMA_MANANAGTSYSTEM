#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – OpenLDAP ACL: grant the `cn=cinema_management` role full read/write
# (Rev. 44; Rev. 92: consolidated admin role replaces the legacy cn=admins group)
#
# Goal: members of cn=cinema_management,ou=roles,dc=cinehaus,dc=local
# (e.g. uid=super_admin, uid=admin) get full read/write in the data subtree,
# so they can administer via phpLDAPadmin without the root account.
#
# The ACL is applied to the mdb database in cn=config (persists in the
# ldap_config volume). It is IDEMPOTENT: running it again replaces the whole
# olcAccess value set with the same ordered rules.
#
# IMPORTANT: `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes` recreates the LDAP
# volumes and WIPES this ACL → re-run this script afterwards.
#
# Usage:  bash dev_and_test/docker_containers/bin/apply-ldap-acl.sh [--yes]
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$DEV_DIR/.env"
CONTAINER="cinemagsys-ldap"
ACL_DIR="$DEV_DIR/ldap/acl"
BASE_DN="dc=cinehaus,dc=local"
ADMINS_GROUP="cn=cinema_management,ou=roles,dc=cinehaus,dc=local"
ADMIN_DN="uid=admin,ou=people,dc=cinehaus,dc=local"
YES=0

info() { printf '[ldap-acl] %s\n' "$*"; }
fehl() { printf '[ldap-acl] FEHLER: %s\n' "$*" >&2; exit 1; }

for arg in "$@"; do
    case "$arg" in
        --yes|-y) YES=1 ;;
        -h|--help) printf 'Aufruf: bash dev_and_test/docker_containers/bin/apply-ldap-acl.sh --yes\n'; exit 0 ;;
        *) fehl "unbekannte Option: $arg (erlaubt: --yes)" ;;
    esac
done

command -v docker >/dev/null 2>&1 || fehl "docker nicht im PATH"
[ -f "$ENV_FILE" ] || fehl "$ENV_FILE fehlt (cp dev_and_test/docker_containers/.env.example dev_and_test/docker_containers/.env)"
docker inspect "$CONTAINER" >/dev/null 2>&1 || fehl "Container $CONTAINER läuft nicht (Profil 'identity' starten)"

# .env einlesen (nur für das Admin-Passwort der Verifikation).
set -a
# shellcheck disable=SC1090
. "$ENV_FILE"
set +a
ADMIN_PW="${LDAP_ADMIN_USER_PASS:-}"
[ -n "$ADMIN_PW" ] || fehl "LDAP_ADMIN_USER_PASS fehlt in $ENV_FILE"

if [ "$YES" -ne 1 ]; then
    info "Trockenlauf – nichts geändert. Ausführen mit: --yes"
    info "Setzt olcAccess auf der mdb-Datenbank in cn=config (Backup wird angelegt)."
    exit 0
fi

# --- 1) Datenbank-DN (mdb) in cn=config ermitteln ---------------------------
DBDN="$(docker exec "$CONTAINER" ldapsearch -Y EXTERNAL -H ldapi:/// \
    -b "cn=config" -s one "(olcDatabase=*)" dn olcDatabase 2>/dev/null \
  | awk '/^dn: /{dn=substr($0,5)} /^olcDatabase:/{ if (index($0,"mdb")>0) { print dn; exit } }' || true)"
[ -n "$DBDN" ] || DBDN="olcDatabase={1}mdb,cn=config"
info "Datenbank-DN: $DBDN"

# --- 2) Bestehende ACL sichern ---------------------------------------------
mkdir -p "$ACL_DIR"
BACKUP="$ACL_DIR/olcAccess-backup-$(date +%Y%m%d-%H%M%S).ldif"
docker exec "$CONTAINER" ldapsearch -Y EXTERNAL -H ldapi:/// \
    -b "$DBDN" -s base "(objectClass=*)" olcAccess >"$BACKUP" 2>/dev/null || true
info "Backup der bisherigen ACL: $BACKUP"

# --- 3) Neue, geordnete ACL setzen (atomarer Modify) -----------------------
#  {0} Passwörter: Self + Admins-Gruppe dürfen schreiben, Anonym nur auth
#  {1} RootDSE lesbar
#  {2} children: Admins-Gruppe darf Einträge ANLEGEN (Add Operation)
#  {3} alle Einträge: Admins-Gruppe full write, sonst weiter (break)
#  {4} svc_nextcloud: explicit read-only grant (Phase II S1-013, FM-26, F-108)
#  {5} Fallback wie osixia-Default: self write, users read, anonymous auth
docker exec -i "$CONTAINER" ldapmodify -Y EXTERNAL -H ldapi:/// <<LDIF
dn: $DBDN
changetype: modify
delete: olcAccess
-
add: olcAccess
olcAccess: {0}to attrs=userPassword,shadowLastChange by self write by group/groupOfUniqueNames/uniqueMember="$ADMINS_GROUP" write by dn.exact="cn=svc_webapp,ou=services,dc=cinehaus,dc=local" write by anonymous auth by * none
olcAccess: {1}to dn.base="" by * read
olcAccess: {2}to dn.subtree="$BASE_DN" attrs=children by group/groupOfUniqueNames/uniqueMember="$ADMINS_GROUP" write by dn.exact="cn=svc_webapp,ou=services,dc=cinehaus,dc=local" write by * break
olcAccess: {3}to * by group/groupOfUniqueNames/uniqueMember="$ADMINS_GROUP" write by dn.exact="cn=svc_webapp,ou=services,dc=cinehaus,dc=local" write by * break
olcAccess: {4}to * by dn.exact="cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local" read by * break
olcAccess: {5}to * by self write by users read by anonymous auth
LDIF

info "olcAccess gesetzt."

# --- 4) Verifikation: Bind als uid=admin + Lesen ----------------------------
info "Verifiziere Bind als $ADMIN_DN ..."
docker exec "$CONTAINER" ldapwhoami -x -H ldap://localhost \
    -D "$ADMIN_DN" -w "$ADMIN_PW" >/dev/null \
  || fehl "Bind als $ADMIN_DN fehlgeschlagen (Passwort/LDIF prüfen)"
docker exec "$CONTAINER" ldapsearch -x -H ldap://localhost \
    -D "$ADMIN_DN" -w "$ADMIN_PW" -b "$BASE_DN" -s base "(objectClass=*)" dn >/dev/null \
  || fehl "Lesetest als $ADMIN_DN fehlgeschlagen"

# --- 5) Verifikation: Schreibtest über die Admins-Gruppe -------------------
info "Verifiziere Schreibzugriff (Admins-Gruppe) auf $ADMINS_GROUP ..."
docker exec -i "$CONTAINER" ldapmodify -x -H ldap://localhost \
    -D "$ADMIN_DN" -w "$ADMIN_PW" >/dev/null <<LDIF
dn: $ADMINS_GROUP
changetype: modify
replace: description
description: Global Admin (Webapp mgmt, Nextcloud-Admin, alle Rechte)
LDIF
info "Schreibtest OK – uid=admin hat volle Rechte über die Admins-Gruppe."

info "Fertig. phpLDAPadmin neu laden und als uid=admin / Admin#2026! anmelden."
