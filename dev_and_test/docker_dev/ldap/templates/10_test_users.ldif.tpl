# =============================================================================
# CINEHAUS dev LDAP – Testkonten TEMPLATE (Rev. 43)
# FIKTIVE Demo-Daten (test_credentials.md). Passwörter kommen aus .env:
#   {{ LDAP_ADMIN_USER_PASS }}  Default Admin#2026!
#   {{ LDAP_TEST_USER_PASS }}   Default Personal#26 (Mitarbeiter-Demo)
#
# Namens-Standard (Rev. 43, verbindlich):
#   uid  = <erster Buchstabe Vorname>.<Nachname> in Kleinbuchstaben  (z. B. l.bergmann)
#   mail = <erster Buchstabe Vorname><Nachname>@cinehaus.local       (z. B. lbergmann@cinehaus.local)
#   Website-Login (Benutzer.Name) = <erster Buchstabe Vorname><Nachname> (z. B. lbergmann)
# =============================================================================
dn: uid=admin,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: admin
cn: Eva Testadmin
sn: Testadmin
givenName: Eva
mail: admin@cinehaus.local
title: Filialleitung
departmentNumber: Management
userPassword: {{ LDAP_ADMIN_USER_PASS }}

dn: uid=d.krause,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: d.krause
cn: David Krause
sn: Krause
givenName: David
mail: dkrause@cinehaus.local
title: Betriebsleiter
departmentNumber: Management
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=l.bergmann,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: l.bergmann
cn: Lena Bergmann
sn: Bergmann
givenName: Lena
mail: lbergmann@cinehaus.local
title: Kassierin
departmentNumber: Kasse
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=m.schulz,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: m.schulz
cn: Miriam Schulz
sn: Schulz
givenName: Miriam
mail: mschulz@cinehaus.local
title: Einlass
departmentNumber: Service
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=t.rauber,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: t.rauber
cn: Tim Rauber
sn: Rauber
givenName: Tim
mail: trauber@cinehaus.local
title: Vorspann
departmentNumber: Technik
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=r.kuhn,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: r.kuhn
cn: Robert Kuhn
sn: Kuhn
givenName: Robert
mail: rkuhn@cinehaus.local
title: Projectionist (Saal 1-5)
departmentNumber: Technik
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=e.sommer,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: e.sommer
cn: Evelyn Sommer
sn: Sommer
givenName: Evelyn
mail: esommer@cinehaus.local
title: Marketing
departmentNumber: Marketing
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=s.winter,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: s.winter
cn: Sophie Winter
sn: Winter
givenName: Sophie
mail: swinter@cinehaus.local
title: Presse- und Eventkoordination
departmentNumber: Marketing
userPassword: {{ LDAP_TEST_USER_PASS }}

dn: uid=j.krueger,ou=people,dc=cinehaus,dc=local
objectClass: top
objectClass: inetOrgPerson
uid: j.krueger
cn: Jonathan Krueger
sn: Krueger
givenName: Jonathan
mail: jkrueger@cinehaus.local
title: Service und Konzession
departmentNumber: Service
userPassword: {{ LDAP_TEST_USER_PASS }}

# Gruppenmitgliedschaften (uniqueMember) stehen in 00_structure.ldif.tpl,
# weil das osixia-Image Bootstrap-Dateien per ldapadd (ADD only) einspielt.
