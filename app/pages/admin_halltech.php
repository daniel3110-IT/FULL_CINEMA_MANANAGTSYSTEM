<?php
/** Rev. 85 admin_halltech: hall tech features + bilingual descriptions. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireRecht('halltech.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/i18n.php';
$halls = pdo()->query('SELECT hall_id, name, type, tech_features, description_de, description_en FROM halls ORDER BY hall_id')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Saaltechnik', 'Hall Tech') ?></h1>
<table class="ch-table"><thead><tr><th>ID</th><th><?= __t('Saal', 'Hall') ?></th><th>Typ</th><th><?= __t('Technik', 'Tech') ?></th></tr></thead><tbody>
<?php foreach ($halls as $h): ?>
<tr><td><?= (int)$h['hall_id'] ?></td><td><?= e((string)$h['name']) ?></td><td><?= e((string)$h['type']) ?></td><td><?= e((string)($h['tech_features'] ?? '')) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
