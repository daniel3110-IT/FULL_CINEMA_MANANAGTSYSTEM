<?php
/** Rev. 85 public fanshop: bilingual active fan-shop catalog. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$items = pdo()->query('SELECT ID_Item, Sku, Category, NameDe, NameEn, DescriptionDe, DescriptionEn, Price FROM FanShopItem WHERE IsActive = 1 ORDER BY Category, ID_Item')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Fan-Shop', 'Fan-Shop') ?></h1>
<div class="ch-grid">
<?php foreach ($items as $it): ?>
<article class="ch-card"><h3><?= e(localized_field($it, 'Name')) ?></h3><p><?= e(localized_field($it, 'Description')) ?></p><p><strong><?= e(number_format((float)$it['Price'], 2, ',', '.')) ?> €</strong></p></article>
<?php endforeach; ?>
</div>
</section>
