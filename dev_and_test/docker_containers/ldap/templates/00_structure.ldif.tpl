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
# DIT (AUDIT §6.5):
#   dc=cinehaus,dc=local
#   ├── ou=people     inetOrgPerson (Mitarbeiter, NICHT Service-Konten)
#   ├── ou=groups     groupOfUniqueNames: admins + 8 Rollen (+ service_staff)
#   └── ou=services   Service-Konten (svc_webapp / svc_nextcloud)
# =============================================================================
dn: ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: people
description: Cinehaus-Mitarbeiterkonten

dn: ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: groups
description: Rollen- und Abteilungsgruppen

dn: ou=services,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: services
description: Service-Konten Webapp/Nextcloud

# Rev. 85 (S4): two-tier DIT - area/department groups (parent) + 60 operational roles.
dn: ou=departments,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: departments
description: Area and Department groups (parent tier)

dn: ou=roles,dc=cinehaus,dc=local
objectClass: top
objectClass: organizationalUnit
ou: roles
description: Operational role groups (60 roles)

# ---------------------------------------------------------------------------
# Rollen-Gruppen (= PersonalRolle.Schluessel = Nextcloud-Gruppe, §6.2).
# groupOfUniqueNames verlangt mindestens ein uniqueMember.
# Rev. 88: super_admin (Hauptadmin) ist Mitglied JEDER Gruppe der DIT –
# ou=groups (hier) UND ou=roles + ou=departments (generate_ldap_staff.py).
# Dazu volle LDAP-Rechte via 05_acl («manage» überall).
# ---------------------------------------------------------------------------
dn: cn=admins,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: admins
description: Global Admin (Webapp mgmt, Nextcloud-Admin, alle Rechte)
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=d.krause,ou=people,dc=cinehaus,dc=local

dn: cn=theater_management,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: theater_management
description: Theaterleitung / Betriebsfuehrung
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=d.krause,ou=people,dc=cinehaus,dc=local

dn: cn=program_planning,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: program_planning
description: Programmplanung
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=d.krause,ou=people,dc=cinehaus,dc=local

dn: cn=box_office,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: box_office
description: Kasse / Box Office
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=l.bergmann,ou=people,dc=cinehaus,dc=local

dn: cn=admission,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: admission
description: Einlass / Ticketkontrolle
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=m.schulz,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=j.krueger,ou=people,dc=cinehaus,dc=local

dn: cn=concessions_bar,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: concessions_bar
description: Bar, Snacks und Lounge
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=m.schulz,ou=people,dc=cinehaus,dc=local

dn: cn=projectionists,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: projectionists
description: Vorfuehrung und Technik
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=t.rauber,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=r.kuhn,ou=people,dc=cinehaus,dc=local

dn: cn=marketing_events,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: marketing_events
description: Marketing, Presse und Events
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=e.sommer,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=s.winter,ou=people,dc=cinehaus,dc=local

dn: cn=accounting,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: accounting
description: Buchhaltung
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=admin,ou=people,dc=cinehaus,dc=local

# Legacy-Alias für genau eine Revision (AUDIT L-4): Mitglieder = Union der
# Rollen box_office/admission/concessions_bar.
dn: cn=service_staff,ou=groups,dc=cinehaus,dc=local
objectClass: top
objectClass: groupOfUniqueNames
cn: service_staff
description: LEGACY - Alias fuer box_office+admission+concessions_bar
uniqueMember: uid=super_admin,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=l.bergmann,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=m.schulz,ou=people,dc=cinehaus,dc=local
uniqueMember: uid=j.krueger,ou=people,dc=cinehaus,dc=local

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
