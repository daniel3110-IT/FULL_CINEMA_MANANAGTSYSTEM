<?php

/**
 * CLI: expanded knowledge-base seed (Rev. 108) — 50 bilingual DE/EN articles.
 * Call: php dev_and_test/tes_seed/seed_wiki_expanded.php
 * IDEMPOTENT: fixed IDs 501–550 (cleanup → insert). Content lives in
 * dev_and_test/tes_seed/data/wiki_articles_content.php ([category, title_de, title_en,
 * content_de, content_en]). Language = 'both'; visibility = 'public'.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_wiki_expanded.php\n");
}

require __DIR__ . '/../../app/db.php';

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

$artikel = require __DIR__ . '/data/wiki_articles_content.php';
if (!is_array($artikel) || $artikel === []) {
    fwrite(STDERR, "Wiki content file missing or empty.\n");
    exit(1);
}

$pdo = pdo();
$pdo->beginTransaction();
try {
    $pdo->exec('DELETE FROM wiki_articles WHERE wiki_id BETWEEN 501 AND 550');
    $ins = $pdo->prepare(
        'INSERT INTO wiki_articles
            (wiki_id, title, title_en, content, content_en, language, category, is_active, visibility)
         VALUES (?, ?, ?, ?, ?, \'both\', ?, 1, \'public\')'
    );
    $id = 501;
    foreach ($artikel as [$category, $titleDe, $titleEn, $contentDe, $contentEn]) {
        $ins->execute([$id++, $titleDe, $titleEn, $contentDe, $contentEn, $category]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_wiki_expanded: insert failed: ' . $e->getMessage() . "\n"
        . "Hint: Rev. 84 visibility column missing? -> sudo mariadb -u root < app/sql/cinehausdb.sql\n");
    exit(1);
}

$count = (int)$pdo->query('SELECT COUNT(*) FROM wiki_articles WHERE wiki_id BETWEEN 501 AND 550')->fetchColumn();
$gaps = (int)$pdo->query(
    "SELECT COUNT(*) FROM wiki_articles WHERE wiki_id BETWEEN 501 AND 550
      AND (title = '' OR title_en IS NULL OR title_en = '' OR content = '' OR content_en IS NULL OR content_en = '')"
)->fetchColumn();
$cats = $pdo->query(
    'SELECT category, COUNT(*) AS n FROM wiki_articles WHERE wiki_id BETWEEN 501 AND 550'
    . ' GROUP BY category ORDER BY category'
)->fetchAll(PDO::FETCH_KEY_PAIR);

echo "wiki articles seeded (IDs 501-550): {$count}\n";
echo "rows with missing DE/EN field: {$gaps} (must be 0)\n";
echo "categories: ";
$parts = [];
foreach ($cats as $cat => $n) { $parts[] = $cat . '=' . $n; }
echo implode(', ', $parts) . "\n";
echo "\n--- seed_wiki_expanded completed ---\n";
echo "Next: php dev_and_test/tes_seed/seed_rag_chunks.php (index the articles for RAG/AI chat).\n";
