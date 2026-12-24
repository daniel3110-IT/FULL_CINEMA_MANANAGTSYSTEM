<?php
/** Rev. 85 admin_fanshop: bilingual fan-shop item list. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$items = pdo()->query('SELECT ID_Item, Sku, Category, NameDe, NameEn, Price, Stock, IsActive FROM FanShopItem ORDER BY ID_Item')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Fan-Shop', 'Fan-Shop') ?></h1>
<p><?= count($items) ?> <?= __t('Artikel', 'items') ?></p>
<table class="ch-table"><thead><tr><th>SKU</th><th><?= __t('Name', 'Name') ?></th><th><?= __t('Kategorie', 'Category') ?></th><th>Preis</th><th>Stock</th></tr></thead><tbody>
<?php foreach ($items as $it): ?>
<tr><td><?= e((string)$it['Sku']) ?></td><td><?= e(localized_field($it, 'Name')) ?></td><td><?= e((string)$it['Category']) ?></td><td><?= e(number_format((float)$it['Price'], 2, ',', '.')) ?></td><td><?= (int)$it['Stock'] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
