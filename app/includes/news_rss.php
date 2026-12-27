<?php

/**
 * Rev. 107: internal, locale-aware RSS feed for the bilingual cinema news.
 *
 * The public news page (?seite=news) falls back to this feed whenever a locale
 * has no external RSS sources configured (e.g. `rss_quellen_en` empty). The
 * public endpoint (?seite=news_rss&lang=en) returns RSS 2.0 with the matching
 * <language> metadata and localized titles / descriptions / article links.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Resolve a bilingual news column for a locale ('de'|'en'), DE fallback. */
function news_rss_feld(array $row, string $base, string $locale): string
{
    if ($locale === 'en') {
        $en = trim((string)($row[$base . '_en'] ?? ''));
        if ($en !== '') {
            return $en;
        }
    }
    return (string)($row[$base . '_de'] ?? '');
}

/** Short plain-text summary (summary_* column if present, else trimmed body). */
function news_rss_summary(array $row, string $locale): string
{
    $sum = $locale === 'en'
        ? trim((string)($row['summary_en'] ?? ''))
        : trim((string)($row['summary_de'] ?? ''));
    if ($sum === '') {
        $sum = trim((string)($row['summary_de'] ?? ''));
    }
    if ($sum === '') {
        $text = (string)preg_replace('/\s+/u', ' ', news_rss_feld($row, 'text', $locale));
        $sum  = mb_strimwidth($text, 0, 200, '…');
    }
    return $sum;
}

/** Absolute base URL of the front controller (scheme://host/index.php). */
function news_rss_base(): string
{
    $forwarded = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($forwarded !== '' && trim(explode(',', $forwarded)[0]) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host   = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    return $scheme . '://' . $host . $script;
}

/** Absolute, localized link to a news article (honours ?lang=). */
function news_rss_article_url(int $id, string $locale): string
{
    return news_rss_base() . '?seite=news&news=' . $id . '&lang=' . rawurlencode($locale);
}

/**
 * Localized news items in the same shape as rss_feed_meldungen().
 *
 * @return list<array{titel:string, link:string, datum:string, beschreibung:string}>
 */
function news_rss_items_internal(int $max = 6, string $locale = 'de'): array
{
    $locale = in_array($locale, ['de', 'en'], true) ? $locale : 'de';
    $limit  = max(1, $max);
    try {
        $stmt = pdo()->prepare(
            'SELECT id, category, title_de, title_en, text_de, text_en, published_at
               FROM news
              WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())
              ORDER BY published_at DESC
              LIMIT ' . $limit
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    $items = [];
    foreach ($rows as $row) {
        $items[] = [
            'titel'        => news_rss_feld($row, 'title', $locale),
            'link'         => news_rss_article_url((int)$row['id'], $locale),
            'datum'        => date(DATE_RSS, strtotime((string)$row['published_at']) ?: time()),
            'beschreibung' => news_rss_summary($row, $locale),
        ];
    }
    return $items;
}

/** Full RSS 2.0 XML document for the internal, localized cinema news feed. */
function news_rss_xml(string $locale = 'de', int $max = 20): string
{
    $locale = in_array($locale, ['de', 'en'], true) ? $locale : 'de';
    $title  = $locale === 'en' ? 'CINEHAUS Cinema News' : 'CINEHAUS Kino-News';
    $desc   = $locale === 'en'
        ? 'Current cinema news, premieres and specials at CINEHAUS.'
        : 'Aktuelle Kinonews, Premieren und Specials im CINEHAUS.';
    $esc    = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $self   = $esc(news_rss_base() . '?seite=news_rss&lang=' . $locale);
    $home   = $esc(news_rss_base() . '?seite=news');

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n";
    $xml .= '  <channel>' . "\n";
    $xml .= '    <title>' . $esc($title) . '</title>' . "\n";
    $xml .= '    <link>' . $home . '</link>' . "\n";
    $xml .= '    <description>' . $esc($desc) . '</description>' . "\n";
    $xml .= '    <language>' . $locale . '</language>' . "\n";
    $xml .= '    <atom:link href="' . $self . '" rel="self" type="application/rss+xml"/>' . "\n";
    foreach (news_rss_items_internal($max, $locale) as $it) {
        $xml .= '    <item>' . "\n";
        $xml .= '      <title>' . $esc($it['titel']) . '</title>' . "\n";
        $xml .= '      <link>' . $esc($it['link']) . '</link>' . "\n";
        $xml .= '      <description>' . $esc($it['beschreibung']) . '</description>' . "\n";
        $xml .= '      <pubDate>' . $esc($it['datum']) . '</pubDate>' . "\n";
        $xml .= '      <guid isPermaLink="true">' . $esc($it['link']) . '</guid>' . "\n";
        $xml .= '    </item>' . "\n";
    }
    $xml .= '  </channel>' . "\n";
    $xml .= '</rss>' . "\n";
    return $xml;
}