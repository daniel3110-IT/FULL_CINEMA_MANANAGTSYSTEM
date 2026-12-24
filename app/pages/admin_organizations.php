<?php
/** Rev. 85 admin_organizations: B2B/school organizations. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$rows = pdo()->query('SELECT ID_Organization, CustomerNumber, Name, Kind, ContactEmail, IsActive FROM Organization ORDER BY ID_Organization')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Organisationen (B2B & Schule)', 'Organizations (B2B & School)') ?></h1>
<p><?= count($rows) ?> <?= __t('Einträge', 'entries') ?></p>
<table class="ch-table"><thead><tr><th><?= __t('Kundennr.', 'Customer no.') ?></th><th><?= __t('Name', 'Name') ?></th><th><?= __t('Art', 'Kind') ?></th><th>E-Mail</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e((string)$r['CustomerNumber']) ?></td><td><?= e((string)$r['Name']) ?></td><td><?= e((string)$r['Kind']) ?></td><td><?= e((string)$r['ContactEmail']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
