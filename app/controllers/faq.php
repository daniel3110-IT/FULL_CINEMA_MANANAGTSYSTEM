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
        'SELECT wiki_id, title, title_en, category, content, content_en, language
           FROM wiki_articles
          WHERE is_active = 1
          ORDER BY category, title'
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $art) {
        if ($faqSprache === 'en') {
            $titelEn = trim((string)($art['title_en'] ?? ''));
            $inhaltEn = trim((string)($art['content_en'] ?? ''));
            $titel = $titelEn !== '' ? $titelEn : (string)$art['title'];
            $inhalt = $inhaltEn !== '' ? $inhaltEn : (string)($art['content'] ?? '');
        } else {
            $titel = (string)$art['title'];
            $inhalt = (string)($art['content'] ?? '');
        }
        $kategorie = trim((string)($art['category'] ?? '')) ?: 'Allgemein';
        $faqKategorien[$kategorie][] = [
            'id'     => (int)$art['wiki_id'],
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
