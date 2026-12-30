<?php

/**
 * CLI: Wissensbasis einseeds + indexieren (Rev. 9, Phase P11).
 *
 * Invocation (webserver, with DB access from config.php):
 *   php dev_and_test/tes_seed/seed_knowledge.php          # Seed-Artikel (idempotent) + Index-Lauf
 *   php dev_and_test/tes_seed/seed_knowledge.php --ohne-index
 *
 * - The seed articles already exist in app/sql/cinehausdb.sql (fixed IDs 1–4);
 *   this script also ensures them and indexes all active
 *   Artikel (Embeddings via ki_embedding → KiChunk).
 * - Indexing requires a reachable AI runtime (Admin interface → AI).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_knowledge.php [--ohne-index]\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/rag.php';

/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$indexieren = !in_array('--ohne-index', $argv, true);

// 1) Seed-Artikel absichern (identisch zu cinehausdb.sql, feste IDs → idempotent).
$seed = [
    [1, 'Öffnungszeiten & Kontakt', 'Allgemein',
     "Öffnungszeiten: Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr.\nBei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.\nDie Kinokasse schließt jeweils 30 Minuten nach dem letzten Start."],
    [2, 'Tickets & Reservierung', 'Tickets',
     "Kinotickets gibt es online über die Seite Reservierung oder an der Kinokasse.\nPreise nach Sitzklasse: Standard 8,50 Euro, Komfort 11,00 Euro, Loge 15,00 Euro; pro Pärchensitz wird ein Zuschlag von 4,00 Euro fällig.\nEine Storno ist bis mindestens 30 Minuten vor Vorstellungsbeginn möglich."],
    [3, 'Hausordnung', 'Allgemein',
     "Bitte kommen Sie spätestens 10 Minuten vor Beginn zu Ihrer Vorstellung.\nDas Filmen und Tonaufnehmen ist im Saal nicht erlaubt. Getränke und Snacks dürfen aus dem Foyer in den Saal mitgenommen werden."],
    [4, 'Snacks, Getränke & Gutscheine', 'Snacks',
     "An der Kinokasse gibt es Popcorn, Nachos, Chips, Süßwaren, Eis sowie Softdrinks, Biere und Heißgetränke.\nGutscheine sind als Betragsgutschein oder Prozentgutschein gültig und werden online im Kombi-Builder oder an der Kinokasse eingelöst."],
];
foreach ($seed as [$id, $titel, $kategorie, $inhalt]) {
    $stmt = pdo()->prepare(
        'INSERT IGNORE INTO wiki_articles (wiki_id, title, category, content) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$id, $titel, $kategorie, $inhalt]);
}
// Rev. 88: refresh the ORIGINAL opening-hours text on existing databases —
// guarded on the old seed prefix so custom Knowledge edits stay untouched.
pdo()->prepare(
    "UPDATE wiki_articles SET content = ?
      WHERE wiki_id = 1
        AND content LIKE 'Das CINEHAUS ist täglich geöffnet: montags bis donnerstags von 14:00%'"
)->execute([$seed[0][3]]);
echo "Seed-Artikel gesichert (IDs 1–4, idempotent).\n";

// 2) Alle aktiven Artikel indexieren.
if (!$indexieren) {
    echo "Index-Lauf übersprungen (--ohne-index).\n";
    exit(0);
}
$rest = pdo()->query('SELECT wiki_id, title FROM wiki_articles WHERE is_active = 1 ORDER BY wiki_id');
$gesamt = 0;
while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
    try {
        $anzahl = rag_artikel_indexieren((int)$zeile['wiki_id']);
        $gesamt += $anzahl;
        printf("  Artikel #%d „%s“: %d Chunks indexiert.\n", (int)$zeile['wiki_id'], $zeile['title'], $anzahl);
    } catch (RuntimeException $ex) {
        fwrite(STDERR, 'Indexierung fehlgeschlagen: ' . $ex->getMessage()
             . "\n(KI-Endpoint/Modell in Admin-Interface → KI prüfen, danach erneut ausführen.)\n");
        exit(1);
    }
}
printf("Fertig: %d Chunks aus aktiven Artikeln indexiert.\n", $gesamt);
