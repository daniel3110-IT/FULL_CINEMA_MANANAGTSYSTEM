<?php
/** Rev. 85 admin_halltech: hall tech features + bilingual descriptions. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$halls = pdo()->query('SELECT ID_Saal, Name, Typ, TechFeatures, DescriptionDe, DescriptionEn FROM Saal ORDER BY ID_Saal')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Saaltechnik', 'Hall Tech') ?></h1>
<table class="ch-table"><thead><tr><th>ID</th><th><?= __t('Saal', 'Hall') ?></th><th>Typ</th><th><?= __t('Technik', 'Tech') ?></th></tr></thead><tbody>
<?php foreach ($halls as $h): ?>
<tr><td><?= (int)$h['ID_Saal'] ?></td><td><?= e((string)$h['Name']) ?></td><td><?= e((string)$h['Typ']) ?></td><td><?= e((string)($h['TechFeatures'] ?? '')) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
