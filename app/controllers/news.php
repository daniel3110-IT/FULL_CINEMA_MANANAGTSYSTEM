<?php

/**
 * Controller: news (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/news.php.
 * News (Rev. 17): public news – list + detail (?news=<ID>).
 *
 * CMS-Regeln (aus Admin-Interface → News, admin_news.php):
 *   - only Aktiv=1 entries
 *   - GueltigBis abgelaufen → Eintrag verschwindet automatisch
 *   - bilingual: EN fields if filled, otherwise fallback DE
 * Relative Zeitangaben („vor 3 Tagen“ / „3 days ago“) via i18n_relativ().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/i18n.php';

// Rev. 21 (R4): RSS section. Defensive require check: if the helper file is missing
// (e.g. incomplete file sync on the webserver), the page does NOT die
// with a fatal error, but simply hides the section.
if (is_file(__DIR__ . '/../includes/rss.php')) {
    require_once __DIR__ . '/../includes/rss.php';
}

// Rev. 107: optional non-persistent ?lang=de|en override (RSS deep links).
$newsLangParam = (string)($_GET['lang'] ?? '');
$newsLocale = in_array($newsLangParam, ['de', 'en'], true) ? $newsLangParam : i18n_sprache();
$en = $newsLocale === 'en';

// Rev. 21 (R4): active RSS messages (cached; empty = section omitted).
// Rev. 43/107: locale-aware RSS — external sources or the internal bilingual feed.
$locale = $newsLocale;
$rssMeldungen = function_exists('rss_news_holen') ? rss_news_holen(6, $locale) : [];

/** Rev. 107: title/text for the active locale (EN → DE fallback); fixed columns. */
function news_feld(array $zeile, string $basis, ?string $locale = null): string
{
    $loc = $locale;
    if ($loc === null) {
        $lang = (string)($_GET['lang'] ?? '');
        $loc = in_array($lang, ['de', 'en'], true) ? $lang : i18n_sprache();
    }
    if ($loc === 'en') {
        $enWert = trim((string)($zeile[$basis . '_en'] ?? ''));
        if ($enWert !== '') {
            return $enWert;
        }
    }
    return (string)($zeile[$basis . '_de'] ?? '');
}

/** Rev. 107: short summary (summary_* column if present, else trimmed body). */
function news_summary(array $zeile, string $basis = 'text'): string
{
    $loc = in_array((string)($_GET['lang'] ?? ''), ['de', 'en'], true)
        ? (string)$_GET['lang'] : i18n_sprache();
    $sum = trim((string)($zeile['summary_' . $loc] ?? ''));
    if ($sum === '') {
        $sum = trim((string)($zeile['summary_de'] ?? ''));
    }
    if ($sum !== '') {
        return $sum;
    }
    $text = (string)preg_replace('/\s+/u', ' ', news_feld($zeile, $basis, $loc));
    return mb_strimwidth($text, 0, 160, '…');
}

$detailId = filter_var($_GET['news'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

// Rev. 108: search & filter params for the news list (keyword, category, dates).
$newsSearchParam = trim((string)($_GET['search'] ?? ''));
$newsCategoryParam = trim((string)($_GET['category'] ?? ''));
$newsDateFrom = trim((string)($_GET['date_from'] ?? ''));
$newsDateTo = trim((string)($_GET['date_to'] ?? ''));
$newsPage = max(1, (int)($_GET['page'] ?? 1));
$newsPerPage = 20;
$newsErrors = [];
$newsTotal = 0;
$newsHasMore = false;

// Validation: enforce sensible inputs, never crash on garbage.
$validNewsCategories = ['Premiere', 'Programm', 'Special', 'Haus', 'Technik', 'Community', 'Allgemein'];
if ($newsCategoryParam !== '' && !in_array($newsCategoryParam, $validNewsCategories, true)) {
    $newsCategoryParam = '';                          // silently ignore unknown category
}
if ($newsSearchParam !== '' && mb_strlen($newsSearchParam) < 2) {
    $newsErrors[] = __t('Bitte mindestens 2 Zeichen für die Suche eingeben.', 'Please enter at least 2 characters to search.');
    $newsSearchParam = '';
}
$toDate = static function (string $v): ?string {
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $v);
    return ($d !== false && $d->format('Y-m-d') === $v) ? $v : null;
};
$newsDateFrom = $toDate($newsDateFrom) ?? '';
$newsDateTo = $toDate($newsDateTo) ?? '';
if ($newsDateFrom !== '' && $newsDateTo !== '' && $newsDateFrom > $newsDateTo) {
    [$newsDateFrom, $newsDateTo] = [$newsDateTo, $newsDateFrom];   // auto-correct inversion
}

$newsModus = 'liste';
try {
    if ($detailId !== false && $detailId !== null && $detailId > 0) {
        // ----- Detailansicht -----
        $stmt = pdo()->prepare(
            'SELECT * FROM news
             WHERE id = ? AND is_active = 1
               AND (valid_until IS NULL OR valid_until >= CURDATE())'
        );
        $stmt->execute([$detailId]);
        $eintrag = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

        if ($eintrag === null) {
            http_response_code(404);
            echo '<h1 class="ch-title">' . __t('News nicht gefunden', 'News not found') . '</h1>';
            echo '<p>' . __t('Dieser Beitrag ist nicht (mehr) öffentlich.', 'This entry is no longer public.') . '</p>';
            echo '<p><a class="ch-btn" href="' . e(seite('news')) . '">&larr; '
                . __t('Zurück zu allen News', 'Back to all news') . '</a></p>';
            return;
        }

        $newsModus = 'detail';
        $titel = news_feld($eintrag, 'title');
        $text  = news_feld($eintrag, 'text');
    } else {
        // ----- Liste with search/filter (Rev. 108) -----
        // Pre-filter first (active, category, dates), then text search.
        // FULLTEXT index ft_news_search for terms >= 4 chars, LIKE fallback below.
        $where  = ['is_active = 1', '(valid_until IS NULL OR valid_until >= CURDATE())'];
        $params = [];
        if ($newsCategoryParam !== '') {
            $where[] = 'category = ?';
            $params[] = $newsCategoryParam;
        }
        if ($newsDateFrom !== '') {
            $where[] = 'published_at >= ?';
            $params[] = $newsDateFrom . ' 00:00:00';
        }
        if ($newsDateTo !== '') {
            $where[] = 'published_at <= ?';
            $params[] = $newsDateTo . ' 23:59:59';
        }
        $useFulltext = mb_strlen($newsSearchParam) >= 4;
        if ($useFulltext) {
            $where[] = 'MATCH(title_de, title_en, text_de, text_en) AGAINST (? IN BOOLEAN MODE)';
            $params[] = $newsSearchParam . '*';
        } elseif ($newsSearchParam !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $newsSearchParam) . '%';
            $where[] = '(title_de LIKE ? OR title_en LIKE ? OR text_de LIKE ? OR text_en LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);

        $cntStmt = pdo()->prepare("SELECT COUNT(*) FROM news WHERE {$whereSql}");
        $cntStmt->execute($params);
        $newsTotal = (int)$cntStmt->fetchColumn();

        $offset = ($newsPage - 1) * $newsPerPage;
        $limit = min($newsPerPage, max(0, 50 - $offset));   // hard cap: 50 results
        if ($limit > 0) {
            $order = $useFulltext
                ? 'ORDER BY MATCH(title_de, title_en, text_de, text_en)'
                    . ' AGAINST (? IN BOOLEAN MODE) DESC, published_at DESC'
                : 'ORDER BY published_at DESC';
            $sql = "SELECT id, category, title_de, title_en, text_de, text_en, published_at, valid_until,
                           summary_de, summary_en, tags
                      FROM news WHERE {$whereSql} {$order} LIMIT {$offset}, {$limit}";
            $dataStmt = pdo()->prepare($sql);
            $dataParams = $params;
            if ($useFulltext) {
                $dataParams[] = $newsSearchParam . '*';     // for the ORDER BY match score
            }
            $dataStmt->execute($dataParams);
            $eintraege = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $eintraege = [];
        }
        $newsHasMore = ($offset + count($eintraege)) < $newsTotal;
    }
} catch (PDOException) {
    // Search must never crash the page: log server-side, show friendly hint.
    error_log('news search failed: ' . (string)($_SERVER['REQUEST_URI'] ?? '?'));
    echo '<h1 class="ch-title">' . __t('News', 'News') . '</h1>';
    echo '<p>' . __t('News sind derzeit nicht verfügbar.', 'News are currently unavailable.') . '</p>';
    echo '<p class="ch-text-muted">' . __t(
        'Hinweis (Betrieb): Tabelle per sql/cinehausdb.sql anlegen oder Seed ausführen:',
        'Hint (operations): create the table via sql/cinehausdb.sql or run the seed:'
    ) . ' <code>php dev_and_test/tes_seed/seed_news.php</code></p>';
    return;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
