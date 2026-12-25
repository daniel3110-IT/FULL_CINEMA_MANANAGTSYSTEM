<?php
/** Rev. 85 public fanshop: bilingual active fan-shop catalog. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$items = pdo()->query('SELECT item_id, sku, category, name_de, name_en, description_de, description_en, price FROM fanshop_items WHERE is_active = 1 ORDER BY category, item_id')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Fan-Shop', 'Fan-Shop') ?></h1>
<div class="ch-grid">
<?php foreach ($items as $it): ?>
<article class="ch-card"><h3><?= e(localized_field($it, 'name')) ?></h3><p><?= e(localized_field($it, 'description')) ?></p><p><strong><?= e(number_format((float)$it['price'], 2, ',', '.')) ?> €</strong></p></article>
<?php endforeach; ?>
</div>
</section>
