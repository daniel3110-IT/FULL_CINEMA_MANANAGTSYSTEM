<?php

/**
 * CLI: News-Seed (Rev. 17) – 6 Test-News + 1 abgelaufene Demo.
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_news.php
 *
 * ID range 6001–6007 (idempotent: rebuilt on each run).
 * Alters-Streuung (Kundenwunsch): Tage / Wochen / Monate / Jahre.
 * Entry 6007 is intentionally expired (GueltigBis in the past) and
 * demonstrates the CMS feature "automatic disappearance".
 *
 * Hinweis: Die Tabellenerstellung (CREATE TABLE) scheitert als App-Benutzer
 * (DML rights only) – then run as root or import sql/cinehausdb.sql;
 * the seed script prints instructions for this.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_news.php\n");
}

require __DIR__ . '/../../app/db.php';

// Ensure table: check first (possible without CREATE privilege), then
// only CREATE if needed (fails as app user → print instructions).
$tableExistiert = false;
try {
    $pruef = pdo()->query("SHOW TABLES LIKE 'news'")->fetch(PDO::FETCH_NUM);
    $tableExistiert = $pruef !== false;
} catch (PDOException) {
    $tableExistiert = false;
}

if (!$tableExistiert) {
    try {
        pdo()->query(
            'CREATE TABLE IF NOT EXISTS `news` (
           `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
           `category`    varchar(40)  NOT NULL DEFAULT \'Allgemein\',
           `title_de`      varchar(160) NOT NULL,
           `text_de`       text         NOT NULL,
           `title_en`      varchar(160) DEFAULT NULL,
           `text_en`       text         DEFAULT NULL,
           `published_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
           `valid_until`   date         DEFAULT NULL,
           `is_active`        tinyint(1)   NOT NULL DEFAULT 1,
           PRIMARY KEY (`id`),
           KEY `IDX_News_Publiziert` (`published_at`),
           KEY `IDX_News_Aktiv_Gueltig` (`is_active`, `valid_until`)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    } catch (PDOException $e) {
        fwrite(STDERR, "Tabelle „News“ konnte nicht angelegt werden (" . $e->getMessage() . ").\n"
            . "Bitte einmal als DB-Root ausführen (Rev. 30: cinehausdb.sql ist die einzige SQL-Datei):\n"
            . "  sudo mariadb -u root < app/sql/cinehausdb.sql\n"
            . "danach Seed wiederholen: php dev_and_test/tes_seed/seed_news.php\n");
        exit(1);
    }
}

// Idempotent: Seed-Bereich zuerst leeren.
pdo()->query('DELETE FROM news WHERE id BETWEEN 6001 AND 6007');

/** Relative Vergangenheit als datetime. */
function news_zeit(int $tageZurueck, string $zeit = '10:00'): string
{
    return date('Y-m-d ' . $zeit, strtotime("-{$tageZurueck} day"));
}
$eintraege = [
    [6001, 'premiere_date', news_zeit(3),
        'Premiere: „Avatar – Fire and Ash“',
        'Am 17.12.2026 startet die neue Avatar-Generation bei uns in allen Sälen – '
        . 'inkl. IMAX-Loge und Vorab-Vorpremieren-Showtimes. Ticket-Vorverkauf läuft!',
        'Premiere: "Avatar – Fire and Ash"',
        'The new Avatar generation starts 17 Dec 2026 in all our halls – including IMAX '
        . 'and preview screenings. Pre-sale is running now!', 1, null],

    [6002, 'Programm', news_zeit(14),
        'Neue Filme im Programm: RRR & Perfect Days',
        'Zwei Highlights unserer internationalen Reihe sind jetzt im Programm: das indische '
        . 'Epopee-Duo „RRR“ (OV) und Wim Wenders’ „Perfect Days“ (OV, Japan). '
        . 'Beide Filme laufen mit deutschen und englischen Trailern.',
        'New in our program: RRR & Perfect Days',
        'Two highlights of our international series are now showing: the Indian epic duo '
        . '"RRR" (OV) and Wim Wenders\' "Perfect Days" (OV, Japanese). Both with German '
        . 'and English trailers.', 1, null],

    [6003, 'specials', news_zeit(30),
        'Winter-Specials: Preview-Vorpremieren',
        'Sehen Sie die neuen Highlights einige Tage vor dem offiziellen Start – '
        . 'exklusive Preview-Vorpremieren in der Violett-Lounge und im IMAX. '
        . 'Kombi-Tickets mit Popcorn & Getränk verfügbar.',
        'Winter specials: preview screenings',
        'See the new highlights several days before the official release – exclusive '
        . 'preview screenings in the Violet lounge and IMAX. Combo tickets with popcorn '
        . '& drink available.', 1, null],

    [6004, 'Programm', news_zeit(120),
        'Mittwochs-Überraschung erweitert',
        'Ab sofort gibt es jeden Mittwoch einen Überraschungsfilm – 1× Popcorn und '
        . '1× Getränk für nur 5,60 €. Die Filmbekanntgabe erfolgt kurz vor Showtime '
        . 'am Einlass (keep it surprising!).',
        'Wednesday surprise expanded',
        'From now on, every Wednesday features a surprise film – 1× popcorn and 1× drink '
        . 'for only €5.60. The title is revealed shortly before showtime at the door '
        . '(keep it surprising!).', 1, null],

    [6005, 'Haus', news_zeit(240),
        'Logen-Sanierung abgeschlossen',
        'Die Logen (Gold & Platin) wurden komplett saniert: neue Polster, besseres '
        . 'Klimakonzept und eigene Eingangszone. Buchungen sind wie gewohnt möglich – '
        . 'Logen-Preise inklusive Pärchensitzen.',
        'Lounge renovation completed',
        'The lounges (Gold & Platinum) have been fully renovated: new upholstery, a better '
        . 'climate concept and a private entrance zone. Bookings as usual – lounge prices '
        . 'include couple seats.', 1, null],

    [6006, 'Haus', news_zeit(730),
        'CINEHAUS nach Umbau wieder geöffnet',
        'Vor zwei Jahren haben wir nach dem großen Umbau wieder geöffnet: 9 Säle '
        . '(inkl. IMAX & 2 Lounge), neues Designsystem und barrierefreier Ausbau. '
        . 'Danke an alle Gäste für die Unterstützung!',
        'CINEHAUS reopened after renovation',
        'Two years ago we reopened after the major renovation: 9 halls (incl. IMAX & '
        . '2 lounges), a new design system and accessibility upgrades. Thank you to all '
        . 'our guests for the support!', 1, null],

    // Demo for the CMS feature: expired → already gone publicly.
    [6007, 'specials', news_zeit(330),
        'Halloween-Special Night (abgelaufen)',
        'Diese Special Night war auf den 31.10. begrenzt und ist öffentlich nicht mehr '
        . 'sichtbar – im Admin-Interface→News-Bereich bleibt der Eintrag mit Status '
        . '„abgelaufen“ erhalten (Archiv-Funktion).',
        'Halloween special night (expired)',
        'This special night was limited to 31 Oct and is no longer visible publicly – '
        . 'in the admin area the entry remains with status "expired" (archive function).',
        1, date('Y-m-d', strtotime('-30 day'))],
];

$stmt = pdo()->prepare(
    'INSERT INTO news (id, category, title_de, text_de, title_en, text_en, published_at, valid_until, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($eintraege as [$id, $kat, $zeit, $titelDe, $textDe, $titelEn, $textEn, $aktiv, $bis]) {
    $stmt->execute([$id, $kat, $titelDe, $textDe, $titelEn, $textEn, $zeit, $bis, $aktiv]);
}

printf("7 News-Einträge angelegt (ID 6001–6007): 6 aktiv mit unterschiedlichem Alter"
    . " (3 Tage bis 2 Jahre) + 1 abgelaufene Demo (6007).\n");
printf("Öffentlich: index.php?seite=news · Admin-Interface: index.php?seite=admin_news\n");
