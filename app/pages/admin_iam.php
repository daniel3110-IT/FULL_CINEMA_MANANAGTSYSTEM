<?php
/** Rev. 92 admin_iam: bilingual 16-role registry + departments + LDAP staff (read view). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$roles = pdo()->query('SELECT r.role_id, r.key_name, r.label_de, r.label_en, r.department_id, d.label_de AS DeptDe, d.label_en AS DeptEn FROM roles r LEFT JOIN departments d ON d.department_id = r.department_id ORDER BY r.sort_order')->fetchAll(PDO::FETCH_ASSOC);
$depts = pdo()->query('SELECT department_id, key_name, label_de, label_en FROM departments ORDER BY sort_order')->fetchAll(PDO::FETCH_ASSOC);
$staff = pdo()->query("SELECT member_id, name, email, ldap_uid, role FROM members WHERE ldap_uid IS NOT NULL ORDER BY member_id LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('IAM & Personal', 'IAM & Staff') ?></h1>
<p><?= __t('Abteilungen', 'Departments') ?>: <?= count($depts) ?> · <?= __t('Rollen', 'Roles') ?>: <?= count($roles) ?></p>
<table class="ch-table"><thead><tr><th>ID</th><th><?= __t('Rolle', 'Role') ?></th><th><?= __t('Abteilung', 'Department') ?></th></tr></thead><tbody>
<?php foreach ($roles as $r): ?>
<tr><td><?= (int)$r['role_id'] ?></td><td><?= e(i18n_sprache() === 'en' ? ($r['label_en'] ?: $r['key_name']) : ($r['label_de'] ?: $r['key_name'])) ?></td><td><?= e(i18n_sprache() === 'en' ? (string)($r['DeptEn'] ?? '') : (string)($r['DeptDe'] ?? '')) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<h2><?= __t('LDAP-Mitarbeitende (Auszug)', 'LDAP staff (excerpt)') ?></h2>
<table class="ch-table"><thead><tr><th>ID</th><th><?= __t('Name', 'Name') ?></th><th>E-Mail</th><th>uid</th></tr></thead><tbody>
<?php foreach ($staff as $s): ?>
<tr><td><?= (int)$s['member_id'] ?></td><td><?= e((string)$s['name']) ?></td><td><?= e((string)$s['email']) ?></td><td><?= e((string)$s['ldap_uid']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
