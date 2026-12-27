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
            echo '<p><a class="ch-btn" href="' . e(seite('news')) . '">&larr; ' . __t('Zurück zu allen News', 'Back to all news') . '</a></p>';
            return;
        }

        $newsModus = 'detail';
        $titel = news_feld($eintrag, 'title');
        $text  = news_feld($eintrag, 'text');
    } else {
        // ----- Liste -----
        // Rev. 107: include summary/tags when the migration columns exist; fall
        // back to the legacy column set for un-migrated databases.
        try {
            $eintraege = pdo()->query(
                'SELECT id, category, title_de, title_en, text_de, text_en, published_at, valid_until,
                        summary_de, summary_en, tags
                 FROM news
                 WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())
                 ORDER BY published_at DESC
                 LIMIT 50'
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            $eintraege = pdo()->query(
                'SELECT id, category, title_de, title_en, text_de, text_en, published_at, valid_until
                 FROM news
                 WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())
                 ORDER BY published_at DESC
                 LIMIT 50'
            )->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (PDOException) {
    // Tabelle fehlt (Bestands-DB ohne Migration): sauberer Hinweis statt Fehler.
    echo '<h1 class="ch-title">' . __t('News', 'News') . '</h1>';
    echo '<p>' . __t('News sind derzeit nicht verfügbar.', 'News are currently unavailable.') . '</p>';
    echo '<p class="ch-text-muted">' . __t(
        'Hinweis (Betrieb): Tabelle per sql/cinehausdb.sql anlegen oder Seed ausführen:',
        'Hint (operations): create the table via sql/cinehausdb.sql or run the seed:'
    ) . ' <code>php app/cli/seed_news.php</code></p>';
    return;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
