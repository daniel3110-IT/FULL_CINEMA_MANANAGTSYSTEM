<?php
/** Rev. 85 admin_fanshop: bilingual fan-shop item list. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireRecht('fanshop.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/i18n.php';
$items = pdo()->query('SELECT item_id, sku, category, name_de, name_en, price, stock, is_active FROM fanshop_items ORDER BY item_id')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Fan-Shop', 'Fan-Shop') ?></h1>
<p><?= count($items) ?> <?= __t('Artikel', 'items') ?></p>
<table class="ch-table"><thead><tr><th>SKU</th><th><?= __t('Name', 'Name') ?></th><th><?= __t('Kategorie', 'Category') ?></th><th>Preis</th><th>Stock</th></tr></thead><tbody>
<?php foreach ($items as $it): ?>
<tr><td><?= e((string)$it['sku']) ?></td><td><?= e(localized_field($it, 'name')) ?></td><td><?= e((string)$it['category']) ?></td><td><?= e(number_format((float)$it['price'], 2, ',', '.')) ?></td><td><?= (int)$it['stock'] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
