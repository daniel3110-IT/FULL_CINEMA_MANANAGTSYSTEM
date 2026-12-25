# =============================================================================
# CINEHAUS dev LDAP – ACLs (Rev. 41, replaces the osixia default ACLs)
#
# osixia's default database ACL ends with `by * none`, so the read-only
# service account (svc_nextcloud) and the web service account
# could bind but not search. This bootstrap LDIF (processed with ldapmodify by
# the osixia startup) grants:
#   - cn=admin            → write everything
#   - uid=super_admin     → manage everything (Rev. 88: Hauptadmin, Mitglied
#                           aller Gruppen; sieht/bearbeitet den kompletten Baum,
#                           auch phpLDAPadmin-Browsing + Passwörter + ACLs)
#   - cn=svc_webapp       → write (provisioning people/groups + passwords)
#   - cn=svc_nextcloud    → read (user_ldap sync)
#   - anonymous           → auth only (simple bind of end users), no reads
# =============================================================================
dn: olcDatabase={1}mdb,cn=config
changetype: modify
replace: olcAccess
olcAccess: {0}to * by dn.exact=gidNumber=0+uidNumber=0,cn=peercred,cn=external,cn=auth manage by * break
olcAccess: {1}to attrs=userPassword,shadowLastChange by self write by anonymous auth by dn="cn=admin,{{ LDAP_BASE_DN }}" write by dn="uid=super_admin,ou=people,{{ LDAP_BASE_DN }}" manage by dn="cn=svc_webapp,ou=services,{{ LDAP_BASE_DN }}" write by * none
olcAccess: {2}to * by self read by dn="cn=admin,{{ LDAP_BASE_DN }}" write by dn="uid=super_admin,ou=people,{{ LDAP_BASE_DN }}" manage by dn="cn=svc_webapp,ou=services,{{ LDAP_BASE_DN }}" write by dn="cn=svc_nextcloud,ou=services,{{ LDAP_BASE_DN }}" read by * none
