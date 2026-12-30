<?php

/**
 * CLI: RAG chunk seeding for the knowledge base (Rev. 108).
 * Call: php dev_and_test/tes_seed/seed_rag_chunks.php
 *
 * Two modes:
 *   1) Embedding model configured (ki_embedding_modell): uses the official
 *      rag_artikel_indexieren() path — real embeddings via the AI runtime.
 *   2) No embedding model configured (Dev/Test default): deterministic feature-
 *      hash embeddings (384 dims, model 'seed-hash-v1') so ai_chunks is
 *      populated; re-run this script (or index in Admin → Knowledge) after
 *      configuring a real embedding model.
 *
 * IDEMPOTENT: fallback rows are identified by model = 'seed-hash-v1' and are
 * replaced on every run; official indexing replaces chunks per article.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_rag_chunks.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/rag.php';     // rag_chunken(), rag_artikel_indexieren()

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

$pdo = pdo();
$ids = $pdo->query('SELECT wiki_id FROM wiki_articles WHERE is_active = 1 ORDER BY wiki_id')
    ->fetchAll(PDO::FETCH_COLUMN);
if ($ids === []) {
    fwrite(STDERR, "No active wiki articles — run seed_wiki_expanded.php first.\n");
    exit(1);
}

$modell = trim((string)ki_config('ki_embedding_modell'));

if ($modell !== '') {
    // --- Mode 1: official indexing (real embeddings) --------------------------
    $ok = 0;
    $failed = 0;
    foreach ($ids as $wid) {
        try {
            rag_artikel_indexieren((int)$wid);
            $ok++;
        } catch (Throwable $e) {
            fwrite(STDERR, 'index failed for wiki_id ' . $wid . ': ' . $e->getMessage() . "\n");
            $failed++;
            if ($failed >= 3) {
                fwrite(STDERR, "3 failures — aborting (AI runtime unreachable?).\n");
                break;
            }
        }
    }
    $chunks = (int)$pdo->query('SELECT COUNT(*) FROM ai_chunks')->fetchColumn();
    echo "indexed articles: {$ok} (failed: {$failed}) · ai_chunks total: {$chunks}\n";
    echo "\n--- seed_rag_chunks completed (mode: embedding model '{$modell}') ---\n";
    exit($failed > 0 ? 1 : 0);
}

// --- Mode 2: deterministic feature-hash embeddings (Dev/Test fallback) --------
/** Feature-hash bag-of-words vector (384 dims, L2-normalised). @return list<float> */
function seed_hash_embedding(string $text, int $dim = 384): array
{
    $vec = array_fill(0, $dim, 0.0);
    $tokens = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach ($tokens as $tok) {
        if (mb_strlen($tok) < 2) {
            continue;
        }
        $h = crc32($tok);
        $idx = $h % $dim;
        $vec[$idx] += (($h >> 16) & 1) === 1 ? 1.0 : -1.0;
    }
    $norm = 0.0;
    foreach ($vec as $v) { $norm += $v * $v; }
    $norm = sqrt($norm);
    if ($norm > 0.0) {
        foreach ($vec as $i => $v) { $vec[$i] = $v / $norm; }
    }
    return $vec;
}

$pdo->beginTransaction();
try {
    $pdo->exec("DELETE FROM ai_chunks WHERE model = 'seed-hash-v1'");
    $ins = $pdo->prepare(
        'INSERT INTO ai_chunks (wiki_id, sequence, text, embedding, model) VALUES (?, ?, ?, ?, ?)'
    );
    $sel = $pdo->prepare(
        'SELECT title, title_en, content, content_en, language FROM wiki_articles WHERE wiki_id = ?'
    );
    $chunkCount = 0;
    $artCount = 0;
    foreach ($ids as $wid) {
        $sel->execute([$wid]);
        $art = $sel->fetch(PDO::FETCH_ASSOC);
        if (!is_array($art)) {
            continue;
        }
        $texts = [((string)$art['title']) . "\n\n" . ((string)$art['content'])];
        if (trim((string)($art['content_en'] ?? '')) !== '') {
            $texts[] = (trim((string)($art['title_en'] ?? '')) ?: (string)$art['title'])
                . "\n\n" . (string)$art['content_en'];
        }
        $seq = 0;
        foreach ($texts as $text) {
            foreach (rag_chunken($text) as $chunk) {
                $ins->execute([
                    (int)$wid, $seq++, $chunk,
                    rag_vektor_packen(seed_hash_embedding($chunk)), 'seed-hash-v1',
                ]);
                $chunkCount++;
            }
        }
        $artCount++;
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_rag_chunks: insert failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "articles processed: {$artCount} · fallback chunks: {$chunkCount} (model: seed-hash-v1)\n";
echo "NOTE: deterministic fallback embeddings — configure ki_embedding_modell and re-run\n";
echo "      this script (or index in Admin → Knowledge) for real semantic search.\n";
echo "\n--- seed_rag_chunks completed (mode: deterministic fallback) ---\n";
