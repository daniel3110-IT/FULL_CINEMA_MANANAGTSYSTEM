<?php

/**
 * Controller: faq (Rev. 83 S18, Rev. 108 search) — public FAQ / knowledge base.
 *
 * Reads active WikiArtikel (DE/EN pairs) and groups them by category.
 * Rev. 108: keyword search + category filter (pre-filter first, FULLTEXT for
 * terms >= 4 chars, LIKE fallback below; errors never crash the page).
 */

declare(strict_types=1);

$faqSprache = i18n_sprache() === 'en' ? 'en' : 'de';
$faqKategorien = [];
$faqFehler = '';
$faqSearchParam = trim((string)($_GET['search'] ?? ''));
$faqCategoryParam = trim((string)($_GET['category'] ?? ''));
$faqErrors = [];
$faqTotal = 0;

// Validation: <2 chars → hint; unknown category → show all.
if ($faqSearchParam !== '' && mb_strlen($faqSearchParam) < 2) {
    $faqErrors[] = __t('Bitte mindestens 2 Zeichen für die Suche eingeben.',
        'Please enter at least 2 characters to search.');
    $faqSearchParam = '';
}

try {
    $where  = ['is_active = 1'];
    $params = [];
    if ($faqCategoryParam !== '') {
        $where[] = 'category = ?';
        $params[] = $faqCategoryParam;
    }
    $useFulltext = mb_strlen($faqSearchParam) >= 4;
    if ($useFulltext) {
        $where[] = 'MATCH(title, title_en, content, content_en) AGAINST (? IN BOOLEAN MODE)';
        $params[] = $faqSearchParam . '*';
    } elseif ($faqSearchParam !== '') {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $faqSearchParam) . '%';
        $where[] = '(title LIKE ? OR title_en LIKE ? OR content LIKE ? OR content_en LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    $whereSql = implode(' AND ', $where);
    $order = $useFulltext
        ? 'ORDER BY MATCH(title, title_en, content, content_en) AGAINST (? IN BOOLEAN MODE) DESC, category, title'
        : 'ORDER BY category, title';

    $sql = "SELECT wiki_id, title, title_en, category, content, content_en, language
              FROM wiki_articles WHERE {$whereSql} {$order} LIMIT 50";
    $stmt = pdo()->prepare($sql);
    $dataParams = $params;
    if ($useFulltext) {
        $dataParams[] = $faqSearchParam . '*';        // match-score sort argument
    }
    $stmt->execute($dataParams);
    $faqTotal = $stmt->rowCount();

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
    // Category dropdown list (independent of the current filter).
    $faqAlleKategorien = pdo()->query(
        'SELECT DISTINCT category FROM wiki_articles WHERE is_active = 1 ORDER BY category'
    )->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Throwable $e) {
    error_log('faq search failed: ' . $e->getMessage());
    $faqAlleKategorien = $faqAlleKategorien ?? [];
    $faqFehler = __t(
        'Die Wissensbasis ist derzeit nicht verfügbar.',
        'The knowledge base is currently unavailable.'
    );
}

$renderView = true;
