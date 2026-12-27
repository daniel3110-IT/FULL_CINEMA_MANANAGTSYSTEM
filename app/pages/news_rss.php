<?php

/**
 * Page "news_rss" (Rev. 107): public, locale-aware RSS 2.0 feed of the
 * internal bilingual cinema news. No layout; dispatched before the shell.
 *
 * URL:  ?seite=news_rss            (active UI locale)
 *       ?seite=news_rss&lang=en    (explicit locale override)
 *       ?seite=news_rss&lang=de
 *
 * Public — no authentication required (RSS readers / website embedding).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/news_rss.php';

$rssLang = (string)($_GET['lang'] ?? '');
if (!in_array($rssLang, ['de', 'en'], true)) {
    $rssLang = function_exists('i18n_sprache') ? i18n_sprache() : 'de';
}

// Drop the outer output buffer set up by index.php and stream raw XML.
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=600');
header('X-Content-Type-Options: nosniff');

echo news_rss_xml($rssLang, 20);
exit;