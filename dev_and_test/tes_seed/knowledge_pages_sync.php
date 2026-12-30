<?php

/**
 * CLI: import static pages into the knowledge base (RAG) (Rev. 11, ch. 6
 * of the improvement doc; client request: privacy · imprint ·
 * Barrierefreiheit · Rezensionen sollen im Kinobot suchbar sein).
 *
 * Invocation (webserver, with DB access from config.php):
 *   php dev_and_test/tes_seed/knowledge_pages_sync.php              # Abgleich + Indexierung
 *   php dev_and_test/tes_seed/knowledge_pages_sync.php --ohne-index # sync only, no embeddings
 *   php dev_and_test/tes_seed/knowledge_pages_sync.php --alles      # alle 4 Artikel neu indexieren
 *
 * Vorgehen:
 * - The pages (pages/privacy.php, imprint.php, accessibility.php) are
 *   rendered in the app context (e()/seite() are available) and reduced to plain text
 *   reduziert (HTML-Tags entfernen, Entities dekodieren, Whitespace normalisieren).
 * - Reviews/guestbook: static topic article (no raw data in RAG).
 * - Fixed WikiArtikel IDs 101–104 (own range, does not collide with seeds 1–4);
 *   update content only when the text has changed (compare against DB).
 * - Indexing (embeddings) optional; if the runtime fails, the previous
 *   index is preserved (Rev.-11 behaviour from rag.php).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/knowledge_pages_sync.php [--ohne-index] [--alles]\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/rag.php';

/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$indexieren = !in_array('--ohne-index', $argv, true);

/**
 * Renders a page file and reduces it to plain-text paragraphs.
 */
function seiten_als_text(string $datei): string
{
    if (!is_file($datei)) {
        return '';
    }
    ob_start();
    try {
        include $datei;
    } catch (Throwable $ex) {
        ob_end_clean();
        fwrite(STDERR, 'Hinweis: ' . basename($datei) . ' konnte nicht gerendert werden (' . $ex->getMessage() . ").\n");
        return '';
    }
    $html = (string)ob_get_clean();

    $trenner = ['<br>', '<br/>', '<br />', '</li>', '</p>', '</h1>', '</h2>', '</h3>'];
    $text = strip_tags(str_replace($trenner, "\n", $html));
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Whitespace normalisieren: Leerzeilen verdoppeln sich nicht, Zeilen compacten.
    $zeilen = preg_split('/\r\n|\r|\n/', $text) ?: [];
    $ausgabe = [];
    $hatText = false;
    foreach ($zeilen as $zeile) {
        $zeile = trim((string)preg_replace('/\s+/', ' ', $zeile));
        if ($zeile === '') {
            $hatText = false;
            continue;
        }
        if ($hatText) {
            $ausgabe[] = '';
        }
        $ausgabe[] = $zeile;
        $hatText = true;
    }
    return trim(implode("\n", $ausgabe));
}

/**
 * Create/update article (fixed ID, idempotent, only on content change).
 * @return array{status:string, geaendert:bool}
 */
function artikel_sichern(int $id, string $titel, string $kategorie, string $inhalt): array
{
    if (trim($inhalt) === '') {
        return ['status' => 'übersprungen (leerer Text)', 'geaendert' => false];
    }
    $stmt = pdo()->prepare('SELECT content FROM wiki_articles WHERE wiki_id = ?');
    $stmt->execute([$id]);
    $alt = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

    if ($alt === null) {
        $stmt = pdo()->prepare('INSERT INTO wiki_articles (wiki_id, title, category, content, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$id, $titel, $kategorie, $inhalt]);
        return ['status' => 'angelegt', 'geaendert' => true];
    }
    if ((string)$alt['content'] !== $inhalt) {
        $stmt = pdo()->prepare('UPDATE wiki_articles SET title = ?, category = ?, content = ?, is_active = 1 WHERE wiki_id = ?');
        $stmt->execute([$titel, $kategorie, $inhalt, $id]);
        return ['status' => 'aktualisiert', 'geaendert' => true];
    }
    return ['status' => 'unverändert', 'geaendert' => false];
}

// ---------------------------------------------------------------------------
// Hauptlauf
// ---------------------------------------------------------------------------
$seiten = [
    101 => ['Datenschutz', 'permission', __DIR__ . '/../../app/pages/privacy.php'],
    102 => ['Impressum', 'permission', __DIR__ . '/../../app/pages/imprint.php'],
    103 => ['accessibility', 'Haus', __DIR__ . '/../../app/pages/accessibility.php'],
];

$geaendert = [];
foreach ($seiten as $id => [$titel, $kategorie, $datei]) {
    $text = seiten_als_text($datei);
    if ($text === '') {
        fwrite(STDERR, "Warnung: Seite #$id ($titel) lieferte keinen Text – übersprungen.\n");
        continue;
    }
    $inhalt = $titel . "\n\n" . $text;
    $ergebnis = artikel_sichern($id, $titel, $kategorie, $inhalt);
    printf("  #%d „%s“: %s\n", $id, $titel, $ergebnis['status']);
    if ($ergebnis['geaendert']) {
        $geaendert[] = $id;
    }
}

// Reviews/guestbook: topic article instead of raw data (quality in RAG).
$rezensionen = "Rezensionen & Gästebuch\n\n"
    . "Besucher können ihre Eindrücke vom CINEHAUS im Gästebuch hinterlassen. Einträge werden "
    . "durch die Admin-Interface moderiert (Admin-Interface → Gästebuch) und erscheinen auf der Seite "
    . "„Rezensionen“. Für inhaltliche Fragen, Beschwerden oder Lob steht die Kontakt-Möglichkeit "
    . "„Mit einem Menschen sprechen“ im KI-Chat zur Verfügung.";
$ergebnis = artikel_sichern(104, 'Rezensionen & Gästebuch', 'Haus', $rezensionen);
printf("  #104 „Rezensionen & Gästebuch“: %s\n", $ergebnis['status']);
if ($ergebnis['geaendert']) {
    $geaendert[] = 104;
}

// Indexing (only changed/newly created articles; --all for all 4).
if (!$indexieren) {
    echo "Abgleich fertig. Index-Lauf übersprungen (--ohne-index).\n";
    exit(0);
}
$ids = in_array('--alles', $argv, true) ? [101, 102, 103, 104] : $geaendert;
if ($ids === []) {
    echo "Keine Änderungen – keine Neu-Indexierung nötig.\n";
    exit(0);
}
$gesamt = 0;
foreach ($ids as $id) {
    try {
        $anzahl = rag_artikel_indexieren($id);
        $gesamt += $anzahl;
        printf("  Artikel #%d indexiert (%d Chunks).\n", $id, $anzahl);
    } catch (RuntimeException $ex) {
        fwrite(STDERR, 'Indexierung #' . $id . ' fehlgeschlagen: ' . $ex->getMessage() . "\n");
        exit(1);
    }
}
printf("Fertig: %d Chunks aus %d Artikel(n) (neu) indexiert.\n", $gesamt, count($ids));
