<?php
/** Rev. 85 admin_organizations: B2B/school organizations. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireRecht('organization.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/i18n.php';
$rows = pdo()->query('SELECT organization_id, customer_number, name, kind, contact_email, is_active FROM organizations ORDER BY organization_id')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Organisationen (B2B & Schule)', 'Organizations (B2B & School)') ?></h1>
<p><?= count($rows) ?> <?= __t('Einträge', 'entries') ?></p>
<table class="ch-table"><thead><tr><th><?= __t('Kundennr.', 'Customer no.') ?></th><th><?= __t('Name', 'Name') ?></th><th><?= __t('Art', 'Kind') ?></th><th>E-Mail</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e((string)$r['customer_number']) ?></td><td><?= e((string)$r['name']) ?></td><td><?= e((string)$r['kind']) ?></td><td><?= e((string)$r['contact_email']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
