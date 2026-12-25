<?php
/** Rev. 85: 500 customers (Benutzer 51000-51499) + 100 organizations. Bilingual org names. */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
$reset = r85_flag('REV85_RESET');
$hash = password_hash('Kunde#2026x', PASSWORD_ARGON2ID);
$first = ['Anna','Ben','Clara','David','Elena','Felix','Greta','Hannes','Ida','Jonas','Klara','Lukas','Mia','Noah','Olga','Paul','Rosa','Simon','Tina','Viktor'];
$last = ['Albrecht','Bauer','Conrad','Dorn','Engel','Faber','Graf','Hoff','Ismail','Jäger','Keller','Lange','Maier','Neumann','Otto','Pohl','Richter','Seidel','Timm','Vogel'];
if ($reset && !$dry) { r85_cleanup_band('members', 'member_id', 51000, 51499); r85_cleanup_band('organizations', 'organization_id', 1, 100); }
$rows = [];
for ($n = 0; $n < 500; $n++) {
    $id = 51000 + $n;
    $fn = $first[$n % count($first)]; $ln = $last[($n * 7) % count($last)];
    $rows[] = [$id, 'cust' . sprintf('%03d', $n + 1) . '@example.org', "$fn $ln", $hash, 'kunde', 1];
}
if ($dry) { echo '[dry] would upsert ' . count($rows) . " customers\\n"; }
else {
    $sql = 'INSERT INTO `members` (`member_id`,`email`,`name`,`password_hash`,`role`,`is_active`)';
    $done = 0;
    foreach (array_chunk($rows, 50) as $part) {
        $ph = implode(',', array_fill(0, count($part), '(?,?,?,?,?,?)'));
        $args = []; foreach ($part as $r) { foreach ($r as $v) { $args[] = $v; } }
        pdo()->prepare($sql . ' VALUES ' . $ph . ' ON DUPLICATE KEY UPDATE email=VALUES(email),name=VALUES(name),password_hash=VALUES(password_hash),is_active=1')->execute($args);
        $done += count($part);
    }
    echo "[customers_orgs] customers=$done\\n";
}
$orgs = [];
for ($n = 1; $n <= 100; $n++) {
    $kind = ($n % 2 === 0) ? 'school' : 'b2b';
    $name = ($kind === 'school' ? 'Schule ' : 'Firma ') . sprintf('%03d', $n);
    $orgs[] = [$n, sprintf('ORG-%04d', $n), $name, $kind, 'org' . $n . '@example.org', 'DE' . sprintf('%09d', 100000000 + $n), 1];
}
if (!$dry) {
    $sql = 'INSERT INTO `organizations` (`organization_id`,`customer_number`,`name`,`kind`,`contact_email`,`vat_id`,`is_active`)';
    foreach (array_chunk($orgs, 50) as $part) {
        $ph = implode(',', array_fill(0, count($part), '(?,?,?,?,?,?,?)'));
        $args = []; foreach ($part as $r) { foreach ($r as $v) { $args[] = $v; } }
        pdo()->prepare($sql . ' VALUES ' . $ph . ' ON DUPLICATE KEY UPDATE name=VALUES(name),kind=VALUES(kind),is_active=1')->execute($args);
    }
    echo "[customers_orgs] organizations=100\\n";
}
