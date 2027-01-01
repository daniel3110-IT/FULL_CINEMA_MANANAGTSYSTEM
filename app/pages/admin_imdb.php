<?php
/** Rev. 85 admin_imdb: ImdbRecord dataset (excerpt). */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireRecht('imdb.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/i18n.php';
$rows = pdo()->query('SELECT imdb_id, title_de, title_en, year, rating, film_id FROM imdb_records ORDER BY imdb_record_id LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('IMDb-Katalog', 'IMDb Catalog') ?></h1>
<table class="ch-table"><thead><tr><th>IMDb</th><th><?= __t('Titel', 'Title') ?></th><th>Jahr</th><th>Rating</th><th>Film-ID</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e((string)$r['imdb_id']) ?></td><td><?= e(i18n_sprache() === 'en' ? (string)($r['title_en'] ?: $r['title_de']) : (string)$r['title_de']) ?></td><td><?= (int)$r['year'] ?></td><td><?= e(number_format((float)$r['rating'], 1, ',', '.')) ?></td><td><?= (int)$r['film_id'] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
