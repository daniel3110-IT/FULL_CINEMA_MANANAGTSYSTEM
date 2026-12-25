<?php
/**
 * CINEHAUS – custom phpLDAPadmin config (Rev. 44)
 *
 * Fixes "Unable to connect to LDAP server" and "Invalid DN syntax (34)":
 *   - host/port/base are fixed to the compose service `ldap` (:389) / dc=cinehaus,dc=local
 *   - a login-by-uid server resolves a bare username (e.g. `admin`, `dkrause`)
 *     to its full DN via a service-account search (no anonymous search needed)
 *   - a second login-by-DN server remains as a guaranteed fallback (root cn=admin)
 *
 * The osixia startup substitutes {{ PHPLDAPADMIN_CONFIG_BLOWFISH }} (and, if
 * present, {{ PHPLDAPADMIN_SERVERS }}). We intentionally define our own servers.
 *
 * NOTE: `login','bind_pass` is the phpLDAPAdmin 1.2.x key for the password that
 * accompanies `bind_id`. If a future PLA build ever ignores it, admins can still
 * log in through the "Login per DN" server using the full DN.
 */

/** Make sure the first line of this file is `<?php` (no leading whitespace). */

$config->custom->debug['level'] = 0;
$config->custom->debug['syslog'] = true;
$config->custom->jpeg['tmpdir'] = '/var/www/tmp';
$config->custom->session['blowfish'] = '{{ PHPLDAPADMIN_CONFIG_BLOWFISH }}';
$config->custom->appearance['hide_template_warning'] = true;

$servers = new Datastore();

/* ---------------------------------------------------------------------------
 * Server 1 – login by uid (f.lastname). Recommended for day-to-day admins.
 * Search bind account: cn=svc_webapp,ou=services (password from LDAP_BIND_PASS).
 * ------------------------------------------------------------------------- */
$servers->newServer('ldap_pla');
$servers->setValue('server','name','CINEHAUS IAM – Login per uid (f.lastname)');
$servers->setValue('server','host','ldap');
$servers->setValue('server','port',389);
$servers->setValue('server','base',array('dc=cinehaus,dc=local'));
$servers->setValue('server','tls',false);
$servers->setValue('login','auth_type','cookie');
$servers->setValue('login','attr','uid');
$servers->setValue('login','class',array('inetOrgPerson'));
$servers->setValue('login','fallback_dn',false);
$servers->setValue('login','anon_bind',false);
$servers->setValue('login','bind_id','cn=svc_webapp,ou=services,dc=cinehaus,dc=local');
$servers->setValue('login','bind_pass', getenv('LDAP_BIND_PASS') ?: '');
// Rev. 45: `appearance.password_hash` is NOT a predefined index in newer
// phpLDAPadmin/PHP 8 builds and throws
//   "Setting a index [appearance,password_hash] that isnt predefined."
// Password hashing is handled server-side (default SSHA) anyway. If a build
// ever needs it, the valid key is `appearance,password_hash_custom`.

/* ---------------------------------------------------------------------------
 * Server 2 – login by full DN. Always works (incl. root cn=admin,…).
 * Enter e.g. uid=admin,ou=people,dc=cinehaus,dc=local
 * ------------------------------------------------------------------------- */
$servers->newServer('ldap_pla');
$servers->setValue('server','name','CINEHAUS IAM – Login per DN (root/fallback)');
$servers->setValue('server','host','ldap');
$servers->setValue('server','port',389);
$servers->setValue('server','base',array('dc=cinehaus,dc=local'));
$servers->setValue('server','tls',false);
$servers->setValue('login','auth_type','cookie');
$servers->setValue('login','attr','dn');
$servers->setValue('login','fallback_dn',false);
