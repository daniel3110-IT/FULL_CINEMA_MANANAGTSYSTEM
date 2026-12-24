<?php
/** Rev. 85 admin_iam: bilingual 60-role registry + departments + LDAP staff (read view). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$roles = pdo()->query('SELECT r.ID_Rolle, r.Schluessel, r.LabelDe, r.LabelEn, r.ID_Department, d.LabelDe AS DeptDe, d.LabelEn AS DeptEn FROM PersonalRolle r LEFT JOIN Department d ON d.ID_Department = r.ID_Department ORDER BY r.Sortierung')->fetchAll(PDO::FETCH_ASSOC);
$depts = pdo()->query('SELECT ID_Department, Schluessel, LabelDe, LabelEn FROM Department ORDER BY Sortierung')->fetchAll(PDO::FETCH_ASSOC);
$staff = pdo()->query("SELECT ID_Benutzer, Name, Email, LdapUid, Rolle FROM Benutzer WHERE LdapUid IS NOT NULL ORDER BY ID_Benutzer LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('IAM & Personal', 'IAM & Staff') ?></h1>
<p><?= __t('Abteilungen', 'Departments') ?>: <?= count($depts) ?> · <?= __t('Rollen', 'Roles') ?>: <?= count($roles) ?></p>
<table class="ch-table"><thead><tr><th>ID</th><th><?= __t('Rolle', 'Role') ?></th><th><?= __t('Abteilung', 'Department') ?></th></tr></thead><tbody>
<?php foreach ($roles as $r): ?>
<tr><td><?= (int)$r['ID_Rolle'] ?></td><td><?= e(i18n_sprache() === 'en' ? ($r['LabelEn'] ?: $r['Schluessel']) : ($r['LabelDe'] ?: $r['Schluessel'])) ?></td><td><?= e(i18n_sprache() === 'en' ? (string)($r['DeptEn'] ?? '') : (string)($r['DeptDe'] ?? '')) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<h2><?= __t('LDAP-Mitarbeitende (Auszug)', 'LDAP staff (excerpt)') ?></h2>
<table class="ch-table"><thead><tr><th>ID</th><th><?= __t('Name', 'Name') ?></th><th>E-Mail</th><th>uid</th></tr></thead><tbody>
<?php foreach ($staff as $s): ?>
<tr><td><?= (int)$s['ID_Benutzer'] ?></td><td><?= e((string)$s['Name']) ?></td><td><?= e((string)$s['Email']) ?></td><td><?= e((string)$s['LdapUid']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
