<?php

/**
 * CLI: knowledge-base import from Markdown files (Rev. 25, client request).
 *
 * Aufruf:  php dev_and_test/tes_seed/import_knowledge.php [--pfad=app/knowledge]
 *
 * Reads all *.md files from the knowledge path and writes them IDEMPOTENTLY
 * into the WikiArtikel table (upsert by title; category = '#' heading line
 * or filename). Afterwards the existing RAG pipeline indexes the articles for
 * the chatbot (Admin interface → Knowledge → index).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/import_knowledge.php\n");
}

require __DIR__ . '/../../app/db.php';

$pfad = __DIR__ . '/../../app/knowledge';
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach ($argv as $arg) {
    if (preg_match('/^--pfad=(.+)$/', $arg, $m)) {
        $kandidat = realpath($m[1]);
        if ($kandidat !== false && is_dir($kandidat)) {
            $pfad = $kandidat;
        }
    }
}

$dateien = glob($pfad . '/*.md') ?: [];
if ($dateien === []) {
    fwrite(STDERR, "Keine .md-Dateien gefunden in: $pfad\n");
    exit(1);
}

$anzahlNeu = 0;
$anzahlAktualisiert = 0;
foreach ($dateien as $datei) {
    $inhaltRaw = (string)file_get_contents($datei);
    if (trim($inhaltRaw) === '') {
        continue;
    }
    // First '# ' line = title; the rest = content (Markdown is preserved).
    $titel = basename($datei, '.md');
    $inhalt = $inhaltRaw;
    if (preg_match('/^#\s+(.+)$/m', $inhaltRaw, $treffer) === 1) {
        $titel = trim($treffer[1]);
        $inhalt = trim(substr($inhaltRaw, strpos($inhaltRaw, $treffer[0]) + strlen($treffer[0])));
    }
    $titel = mb_substr($titel, 0, 200);
    $kategorie = mb_substr(basename($datei, '.md'), 0, 60);

    $pruef = pdo()->prepare('SELECT wiki_id FROM wiki_articles WHERE title = ?');
    $pruef->execute([$titel]);
    $vorhanden = ($pruef->fetch(PDO::FETCH_ASSOC) ?: null);
    if ($vorhanden !== null) {
        $stmt = pdo()->prepare('UPDATE wiki_articles SET content = ?, category = ? WHERE wiki_id = ?');
        $idBestehend = (int)$vorhanden['wiki_id'];
        $stmt->execute([$inhalt, $kategorie, $idBestehend]);
        $anzahlAktualisiert++;
    } else {
        $stmt = pdo()->prepare('INSERT INTO wiki_articles (title, content, category, is_active) VALUES (?, ?, ?, 1)');
        $stmt->execute([$titel, $inhalt, $kategorie]);
        $anzahlNeu++;
    }
    echo 'verarbeitet: ' . basename($datei) . " („$titel\")\n";
}

echo "import_knowledge OK — neu: $anzahlNeu, aktualisiert: $anzahlAktualisiert\n";
