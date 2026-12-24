<?php
/** Rev. 85: DB side of the LDAP-only staff band (80000-80252) - NO local passwords. */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
$reset = r85_flag('REV85_RESET');
if ($reset && !$dry) { r85_cleanup_band('Benutzer', 'ID_Benutzer', 80000, 80252); }
$rows = [];
$rows[] = [80000, 'super_admin@cinehaus.local', 'Super Admin', '!ldap', 'mgmt', 'super_admin'];
$rows[] = [80001, 'qa01@cinehaus.local', 'QA Primary One', '!ldap', 'mitarbeiter', 'qa01'];
$rows[] = [80002, 'qa02@cinehaus.local', 'QA Primary Two', '!ldap', 'mitarbeiter', 'qa02'];
for ($n = 1; $n <= 250; $n++) {
    $rows[] = [80002 + $n, sprintf('emp%03d@cinehaus.local', $n), sprintf('Employee %03d', $n), '!ldap', 'mitarbeiter', sprintf('emp%03d', $n)];
}
if ($dry) { echo '[dry] would upsert ' . count($rows) . " ldap-linked staff\\n"; }
else {
    $sql = 'INSERT INTO `Benutzer` (`ID_Benutzer`,`Email`,`Name`,`PassHash`,`Rolle`,`Aktiv`,`LdapUid`,`AuthQuelle`)';
    foreach (array_chunk($rows, 50) as $part) {
        $ph = implode(',', array_fill(0, count($part), '(?,?,?,?,?,1,?,?)'));
        $args = [];
        foreach ($part as $r) { $args[] = $r[0]; $args[] = $r[1]; $args[] = $r[2]; $args[] = $r[3]; $args[] = $r[4]; $args[] = $r[5]; $args[] = 'ldap'; }
        pdo()->prepare($sql . ' VALUES ' . $ph . ' ON DUPLICATE KEY UPDATE Email=VALUES(Email),Name=VALUES(Name),PassHash=\'!ldap\',Rolle=VALUES(Rolle),Aktiv=1,LdapUid=VALUES(LdapUid),AuthQuelle=\'ldap\'')->execute($args);
    }
    echo '[ldap_staff] staff=' . count($rows) . " (LDAP-only, PassHash=!ldap)\\n";
}
