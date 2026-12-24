<?php

/**
 * Controller: faq (Rev. 83 S18) — public FAQ / knowledge base.
 *
 * Reads active WikiArtikel (DE/EN pairs; Sprache de|en|both) and groups them
 * by Kategorie. Language: active locale via i18n_sprache(); the EN view uses
 * TitelEN/InhaltEN and falls back to the German text when the EN fields are
 * empty (bilingual governance: DE primary, EN secondary, no content loss).
 */

declare(strict_types=1);

$faqSprache = i18n_sprache() === 'en' ? 'en' : 'de';
$faqKategorien = [];
$faqFehler = '';

try {
    $stmt = pdo()->query(
        'SELECT ID_Wiki, Titel, TitelEN, Kategorie, Inhalt, InhaltEN, Sprache
           FROM WikiArtikel
          WHERE Aktiv = 1
          ORDER BY Kategorie, Titel'
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $art) {
        if ($faqSprache === 'en') {
            $titelEn = trim((string)($art['TitelEN'] ?? ''));
            $inhaltEn = trim((string)($art['InhaltEN'] ?? ''));
            $titel = $titelEn !== '' ? $titelEn : (string)$art['Titel'];
            $inhalt = $inhaltEn !== '' ? $inhaltEn : (string)($art['Inhalt'] ?? '');
        } else {
            $titel = (string)$art['Titel'];
            $inhalt = (string)($art['Inhalt'] ?? '');
        }
        $kategorie = trim((string)($art['Kategorie'] ?? '')) ?: 'Allgemein';
        $faqKategorien[$kategorie][] = [
            'id'     => (int)$art['ID_Wiki'],
            'titel'  => $titel,
            'inhalt' => $inhalt,
        ];
    }
} catch (Throwable $e) {
    $faqFehler = __t(
        'Die Wissensbasis ist derzeit nicht verfügbar.',
        'The knowledge base is currently unavailable.'
    );
}

$renderView = true;
