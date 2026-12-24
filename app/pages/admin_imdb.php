<?php
/** Rev. 85 admin_imdb: ImdbRecord dataset (excerpt). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/i18n.php';
$rows = pdo()->query('SELECT ImdbId, TitleDe, TitleEn, Year, Rating, ID_Film FROM ImdbRecord ORDER BY ID_Imdb LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('IMDb-Katalog', 'IMDb Catalog') ?></h1>
<table class="ch-table"><thead><tr><th>IMDb</th><th><?= __t('Titel', 'Title') ?></th><th>Jahr</th><th>Rating</th><th>Film-ID</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e((string)$r['ImdbId']) ?></td><td><?= e(i18n_sprache() === 'en' ? (string)($r['TitleEn'] ?: $r['TitleDe']) : (string)$r['TitleDe']) ?></td><td><?= (int)$r['Year'] ?></td><td><?= e(number_format((float)$r['Rating'], 1, ',', '.')) ?></td><td><?= (int)$r['ID_Film'] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
