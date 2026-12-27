<?php

/**
 * RSS news helper (Rev. 21 R4; Rev. 23: multiple sources + central management).
 *
 * Configuration (table `Konfiguration`, managed under Admin-Interface → System →
 * General settings, admin_system.php):
 *   - news_rss_aktiv : master switch for the RSS section ('1'/'0', default '0')
 *   - rss_quellen    : JSON list [{id, name, url, aktiv}, …] — any number of feeds
 *   - news_rss_url   : LEGACY (Rev. 21) — single feed URL; automatically used as
 *                      "Standard-Feed" source if rss_quellen is empty.
 *   - rss_quellen_en : English RSS feed sources (Rev. 43)
 *
 * Fetches all active sources, parses RSS 2.0 (and Atom as fallback), returns
 * up to $max messages:
 *   [['titel' => …, 'link' => …, 'datum' => …, 'beschreibung' => …], …]
 *
 * Rev. 43: locale parameter — uses rss_quellen_en when locale='en'.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * All configured RSS sources (normalized). Empty list = nothing to fetch.
 * Rev. 23: shared basis for rss_news_holen() and the admin page.
 * Legacy compatibility: without its own list, the old single URL
 * (news_rss_url, Rev. 21) is used as "Standard-Feed" source.
 *
 * Rev. 43: locale parameter — uses rss_quellen_en when locale='en'.
 *
 * @return list<array{id:int, name:string, url:string, aktiv:bool}>
 */
function rss_quellen_liste(string $locale = 'de'): array
{
    $configKey = ($locale === 'en') ? 'rss_quellen_en' : 'rss_quellen';
    $roh  = trim(konfiguration($configKey, ''));
    $list = $roh !== '' ? json_decode($roh, true) : null;
    if (!is_array($list) || $list === []) {
        $altUrl = trim(konfiguration('news_rss_url', ''));
        $list   = $altUrl !== ''
            ? [['id' => 1, 'name' => 'Standard-Feed', 'url' => $altUrl, 'aktiv' => true]]
            : [];
    }
    $out = [];
    foreach ($list as $q) {
        if (!is_array($q)) {
            continue;
        }
        $url = trim((string)($q['url'] ?? ''));
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            continue;   // unvalide Zeile überspringen (graceful statt Fehler)
        }
        $name = trim((string)($q['name'] ?? ''));
        if ($name === '') {
            $host = parse_url($url, PHP_URL_HOST);
            $name = (is_string($host) && $host !== '') ? $host : $url;
        }
        $out[] = [
            'id'    => (int)($q['id'] ?? (count($out) + 1)),
            'name'  => mb_substr($name, 0, 60),
            'url'   => mb_substr($url, 0, 255),
            'aktiv' => (bool)($q['aktiv'] ?? true),
        ];
    }
    // Rev. 25: zweite Quellenliste „rss_quellen_zusatz“ (Kino-/Cinema-Feeds DE+EN,
    // Seed in rev25_kunde_neu.sql) appended additionally — same normalization.
    $rohZusatz = trim(konfiguration('rss_quellen_zusatz', ''));
    if ($rohZusatz !== '') {
        $zusatz = json_decode($rohZusatz, true);
        if (is_array($zusatz)) {
            foreach ($zusatz as $q) {
                if (!is_array($q)) {
                    continue;
                }
                $url = trim((string)($q['url'] ?? ''));
                if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
                    continue;
                }
                $out[] = [
                    'id'    => (int)($q['id'] ?? (count($out) + 1)),
                    'name'  => mb_substr(trim((string)($q['name'] ?? '')) ?: (string)(parse_url($url, PHP_URL_HOST) ?: $url), 0, 60),
                    'url'   => mb_substr($url, 0, 255),
                    'aktiv' => (bool)($q['aktiv'] ?? true),
                ];
            }
        }
    }
    return $out;
}

/**
 * Active RSS messages from all active sources (cached).
 * Empty list = section simply hidden.
 *
 * Rev. 43: locale parameter — uses locale-specific RSS sources.
 *
 * @return list<array{titel:string, link:string, datum:string, beschreibung:string}>
 */
function rss_news_holen(int $max = 6, string $locale = 'de'): array
{
    if (konfiguration('news_rss_aktiv', '0') !== '1') {
        return [];   // master switch off (Admin-Interface → System → General)
    }
    $quellen = array_values(array_filter(
        rss_quellen_liste($locale),
        static fn (array $q): bool => $q['aktiv']
    ));
    if ($quellen === []) {
        // Rev. 107: no external sources for this locale → serve the internal
        // localized cinema news (bilingual DE/EN) as the RSS feed.
        if (is_file(__DIR__ . '/news_rss.php')) {
            require_once __DIR__ . '/news_rss.php';
            if (function_exists('news_rss_items_internal')) {
                return news_rss_items_internal($max, $locale);
            }
        }
        return [];
    }

    // ----- Cache (60 min fresh, locale-aware; stale cache as network fallback) -----
    $cacheDir = __DIR__ . '/../cache';
    $cacheKey = ($locale === 'en') ? 'rss_news_en' : 'rss_news';
    $cacheDatei = $cacheDir . '/' . $cacheKey . '.json';
    $gecacht = null;
    if (is_file($cacheDatei)) {
        $roh = @file_get_contents($cacheDatei);
        $decoded = $roh !== false ? json_decode($roh, true) : null;
        if (is_array($decoded)) {
            $gecacht = $decoded;
            if ((time() - (int)@filemtime($cacheDatei)) < 3600) {
                return array_slice($gecacht, 0, $max);   // fresh cache hit
            }
        }
    }
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }

    // Rev. 57 (perf): release the PHP session lock BEFORE the blocking HTTP
    // fetches so parallel requests of the same session are not queued.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    // ----- Alle Quellen abrufen (Timeout 4 s pro Feed, kein Nutzer-Kontext) -----
    $context = stream_context_create([
        'http' => ['timeout' => 4, 'user_agent' => 'CINEHAUS-RSS/1.0 (+localhost)',
                   'follow_location' => 1, 'max_redirects' => 3],
        'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $items = [];
    $quelleErfolgreich = false;
    foreach ($quellen as $quelle) {
        $inhalt = @file_get_contents($quelle['url'], false, $context);
        if ($inhalt === false || $inhalt === '') {
            continue;   // Einzel-Feed ausgefallen → übrige Quellen liefern weiter
        }
        $quelleErfolgreich = true;
        foreach (rss_feed_meldungen($inhalt) as $meldung) {
            $items[] = $meldung;
        }
    }

    // Rev. 57: every source unreachable → serve the stale cache instead of an
    // empty section; the cache file mtime is refreshed to back off retries.
    if (!$quelleErfolgreich && $gecacht !== null) {
        @touch($cacheDatei);
        return array_slice($gecacht, 0, $max);
    }

    // Keep only valid entries, clean by link (duplicates across
    // sources possible), truncate and cache.
    $items = array_values(array_filter(
        $items,
        static fn (array $i): bool => $i['titel'] !== '' && filter_var($i['link'], FILTER_VALIDATE_URL) !== false
    ));
    $gesehen   = [];
    $eindeutig = [];
    foreach ($items as $zeile) {
        if (isset($gesehen[$zeile['link']])) {
            continue;
        }
        $gesehen[$zeile['link']] = true;
        $eindeutig[]             = $zeile;
    }
    $eindeutig = array_slice($eindeutig, 0, $max);
    @file_put_contents($cacheDatei, json_encode($eindeutig, JSON_UNESCAPED_UNICODE));

    return $eindeutig;
}

/**
 * Parse a single feed content (RSS 2.0 or Atom fallback).
 * Rev. 22/23: SimpleXML where available – otherwise an internal regex fallback
 * (no external libraries, project rule). Invalid XML → empty list.
 *
 * @return list<array{titel:string, link:string, datum:string, beschreibung:string}>
 */
function rss_feed_meldungen(string $inhalt): array
{
    if (!function_exists('simplexml_load_string') || !class_exists('SimpleXMLElement')) {
        // On some server PHPs the extension "simplexml" is missing (e.g. Ubuntu/
        // Apache without the php8.x-xml package) – then the regex fallback takes over.
        return rss_items_ohne_simplexml($inhalt);
    }

    $xml = @simplexml_load_string(
        $inhalt,
        SimpleXMLElement::class,
        LIBXML_NOCDATA | LIBXML_NOERROR | LIBXML_NOWARNING
    );
    if ($xml === false) {
        return [];   // ungültiges XML → graceful
    }

    $items = [];
    if (isset($xml->channel->item)) {
        // RSS 2.0
        foreach ($xml->channel->item as $item) {
            $items[] = [
                'titel'        => trim((string)$item->title),
                'link'         => trim((string)$item->link),
                'datum'        => trim((string)$item->pubDate),
                'beschreibung' => mb_substr(strip_tags((string)$item->description), 0, 180),
            ];
        }
    } elseif (isset($xml->entry)) {
        // Atom-Fallback
        foreach ($xml->entry as $entry) {
            $link = '';
            foreach ($entry->link as $l) {
                $rel = (string)($l['rel'] ?? 'alternate');
                if ($rel === 'alternate' || $rel === '') {
                    $link = (string)$l['href'];
                    break;
                }
            }
            $items[] = [
                'titel'        => trim((string)$entry->title),
                'link'         => trim($link),
                'datum'        => trim((string)($entry->updated ?? $entry->published ?? '')),
                'beschreibung' => mb_substr(strip_tags((string)($entry->summary ?? '')), 0, 180),
            ];
        }
    }
    return $items;
}

/**
 * Minimaler RSS/Atom-Parser OHNE SimpleXML (Rev. 22 – Fallback).
 *
 * Used exclusively when the extension "simplexml" is missing in server PHP
 * (otherwise rss_feed_meldungen() uses the native parser). Deliberately extracts
 * only title/link/date/short description – matches 1:1 the SimpleXML path
 * (inkl. CDATA-Behandlung). Keine externen Libraries (Projektregel).
 *
 * @return list<array{titel:string, link:string, datum:string, beschreibung:string}>
 */
function rss_items_ohne_simplexml(string $inhalt): array
{
    /** Single field from an <item>/<entry> block (CDATA-aware, tags stripped). */
    $feld = static function (string $block, string $tag): string {
        if (preg_match('#<' . $tag . '\\b[^>]*>(.*?)</' . $tag . '>#is', $block, $treffer) !== 1) {
            return '';
        }
        $wert = trim($treffer[1]);
        $wert = (string)preg_replace('/^\\s*<!\\[CDATA\\[(.*)\\]\\]>\\s*$/s', '$1', $wert);
        return trim(html_entity_decode(strip_tags($wert), ENT_QUOTES, 'UTF-8'));
    };

    $zeilen = [];
    if (preg_match_all('#<item\\b[^>]*>(.*?)</item>#is', $inhalt, $funde) > 0) {
        // RSS 2.0
        foreach ($funde[1] as $block) {
            $zeilen[] = [
                'titel'        => $feld($block, 'title'),
                'link'         => $feld($block, 'link'),
                'datum'        => $feld($block, 'pubDate'),
                'beschreibung' => mb_substr(strip_tags($feld($block, 'description')), 0, 180),
            ];
        }
    } elseif (preg_match_all('#<entry\\b[^>]*>(.*?)</entry>#is', $inhalt, $funde) > 0) {
        // Atom-Fallback
        foreach ($funde[1] as $block) {
            $link = '';
            if (preg_match('#<link\\b[^>]*href="([^"]+)"#i', $block, $treffer) === 1) {
                $link = html_entity_decode($treffer[1], ENT_QUOTES, 'UTF-8');
            }
            $zeilen[] = [
                'titel'        => $feld($block, 'title'),
                'link'         => $link,
                'datum'        => $feld($block, 'updated') !== '' ? $feld($block, 'updated') : $feld($block, 'published'),
                'beschreibung' => mb_substr(strip_tags($feld($block, 'summary')), 0, 180),
            ];
        }
    }
    return $zeilen;
}
