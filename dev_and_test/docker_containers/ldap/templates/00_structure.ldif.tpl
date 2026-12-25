# =============================================================================
# CINEHAUS dev LDAP – TEMPLATE (Rev. 39, AUDIT §6.5)
#
# TEMPLATE-Datei. docker/dev/bin/ldap-render.sh rendert sie mit den Werten aus
# docker/dev/.env nach docker/dev/ldap/generated/00_structure.ldif; NUR dieser
# generierte Ordner wird vom osixia-Image als Bootstrap eingespielt.
#
# Warum: In Rev. 33 stand das Service-Passwort hart im LDIF (Webapp#2026x),
# während .env.example einen anderen Wert (changeme-ldap-bind) lieferte →
# der Bind schlug immer fehl (F-08). Platzhalter + Render-Schritt machen
# .env zur einzigen Quelle (L-2).
#
# DIT (Rev. 92 — two-tier; the former legacy group tier was removed):
#   dc=cinehaus,dc=local
#   ├── ou=people       inetOrgPerson (Mitarbeiter, NICHT Service-Konten)
#   ├── ou=departments  6 area/department groups (parent tier)
#   ├── ou=roles        16 consolidated operational role groups
#   └── ou=services     Service-Konten (svc_webapp / svc_nextcloud)
# =============================================================================
dn: ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: people
description: Cinehaus-Mitarbeiterkonten

dn: ou=services,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: services
description: Service-Konten Webapp/Nextcloud

# Rev. 92: two-tier DIT — area/department groups (parent) + 16 consolidated roles.
# The former legacy group tier (10 deprecated groups) was REMOVED completely.
dn: ou=departments,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: departments
description: Area and Department groups (parent tier)

dn: ou=roles,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: roles
description: Operational role groups (16 consolidated roles)

# ---------------------------------------------------------------------------
# Role + department group entries/members live in generate_ldap_staff.py
# (ou=roles / ou=departments). super_admin (root admin) is a uniqueMember of
# all 16 role groups and all 6 department groups; full LDAP rights via 05_acl.
# ---------------------------------------------------------------------------

# ---------------------------------------------------------------------------
# Service-Konten (ou=services) – Passwoerter AUSSCHLIESSLICH aus .env.
# svc_webapp: provisioning (write) · svc_nextcloud: read-only.
# ---------------------------------------------------------------------------
dn: cn=svc_webapp,ou=services,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalRole
objectClass: simpleSecurityObject
cn: svc_webapp
description: CINEHAUS Webapp - read people/groups, write people/groups
userPassword: {{ LDAP_BIND_PASS }}

dn: cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalRole
objectClass: simpleSecurityObject
cn: svc_nextcloud
description: Nextcloud user_ldap - read-only
userPassword: {{ LDAP_NC_BIND_PASS }}
