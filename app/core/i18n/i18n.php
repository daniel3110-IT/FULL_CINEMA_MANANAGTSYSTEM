<?php

/**
 * Leichtgewichtiges i18n (Rev. 17): Sprachumschalter DE/EN.
 *
 * German is the default language; switch via ?sprache=en|de (session +
 * Cookie „cinehaus_sprache“). Muster: __t('Deutsch', 'English') inline –
 * keine Key-Registry, minimaler Eingriff in bestehende Seiten.
 *
 * Scope (roadmap): shell (header/nav/footer), news area and shared
 * UI elements are bilingual; the remaining pages follow step by step
 * (Details + Recherche: docs/01_project_requirements/requirement_i18n_news.md).
 *
 * Usage: require __DIR__ . '/includes/i18n.php';  (already runs via
 * index.php)  dann:  __t('Programm', 'Program')
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/i18n_dictionary.php';

/** Valid languages (default = first = German). */
const I18N_SPRACHEN = ['de', 'en'];

/** Aktuelle Sprache ('de'|'en'); Session > Cookie > Default 'de'. */
function i18n_sprache(): string
{
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['sprache'])) {
        $ws = (string)$_SESSION['sprache'];
        return in_array($ws, I18N_SPRACHEN, true) ? $ws : 'de';
    }
    $cookie = (string)($_COOKIE['cinehaus_sprache'] ?? 'de');
    return in_array($cookie, I18N_SPRACHEN, true) ? $cookie : 'de';
}

/** Sprache setzen (Session + Cookie, 180 Tage haltbar). */
function i18n_sprache_setzen(string $sprache): void
{
    if (!in_array($sprache, I18N_SPRACHEN, true)) {
        return;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $_SESSION['sprache'] = $sprache;
    // Rev. P2 (UI-10): secure + httponly flags for the language cookie.
    $sicher = function_exists('session_cookie_secure')
        ? session_cookie_secure()
        : (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTPS'] ?? '') === '1');
    setcookie('cinehaus_sprache', $sprache, [
        'expires'  => time() + 86400 * 180,
        'path'     => '/',
        'secure'   => $sicher,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Inline translation: __t('Deutsch', 'English').
 * Ohne zweiten String bleibt Deutsch (Default-Sprache).
 */
function __t(string $deutsch, string $englisch = ''): string
{
    return (i18n_sprache() === 'en' && $englisch !== '') ? $englisch : $deutsch;
}

/**
 * Vergangenen Zeitstempel relativ ausgeben (z. B. „vor 3 Tagen“ / „3 days ago“).
 * Stufen: Minute, Stunde, Tag, Woche, Monat, Jahr.
 */
function i18n_relativ(?string $zeitpunkt): string
{
    if ($zeitpunkt === null || trim($zeitpunkt) === '') {
        return __t('Unbekannt', 'Unknown');
    }
    $ts = strtotime($zeitpunkt);
    if ($ts === false) {
        return __t('Unbekannt', 'Unknown');
    }
    $diff = time() - $ts;
    $en   = i18n_sprache() === 'en';
    if ($diff < 60) {
        return $en ? 'just now' : 'gerade eben';
    }
    if ($diff < 3600) {
        $n = (int)floor($diff / 60);
        return $en ? "{$n} min ago" : "vor {$n} Min.";
    }
    if ($diff < 86400) {
        $n = (int)floor($diff / 3600);
        return $en ? "{$n} h ago" : "vor {$n} Std.";
    }
    if ($diff < 7 * 86400) {
        $n = (int)floor($diff / 86400);
        return $en ? "{$n} day" . ($n > 1 ? 's' : '') . ' ago' : "vor {$n} " . ($n > 1 ? 'Tagen' : 'Tag');
    }
    if ($diff < 28 * 86400) {
        $n = (int)floor($diff / (7 * 86400));
        return $en ? "{$n} week" . ($n > 1 ? 's' : '') . ' ago' : "vor {$n} Wochen";
    }
    if ($diff < 365 * 86400) {
        $n = (int)floor($diff / (30 * 86400));
        return $en ? "{$n} month" . ($n > 1 ? 's' : '') . ' ago' : "vor {$n} Monaten";
    }
    $n = (int)floor($diff / (365 * 86400));
    return $en ? "{$n} year" . ($n > 1 ? 's' : '') . ' ago' : "vor {$n} Jahren";
}

/** Language link (preserves the current page, appends ?sprache=…). */
function i18n_sprachlink(string $sprache, string $aktuelleSeite): string
{
    return seite($aktuelleSeite !== '' ? $aktuelleSeite : 'home', ['sprache' => $sprache]);
}

/**
 * Flag for the language switcher (Rev. 24, client request).
 * Inline SVG generated in code — compliant with the project convention "no external
 * CDNs/Dateien“. DE = Dreifarbflagge; EN = vereinfachter Union-Jack (wiedererkennbar).
 */
function i18n_flagge(string $sprache): string
{
    if ($sprache === 'en') {
        return '<svg class="ch-flagge" width="18" height="12" viewBox="0 0 60 40" role="img" aria-hidden="true" focusable="false">'
            . '<rect width="60" height="40" fill="#012169"/>'
            . '<path d="M0,0 L60,40 M60,0 L0,40" stroke="#ffffff" stroke-width="9"/>'
            . '<path d="M0,0 L60,40 M60,0 L0,40" stroke="#C8102E" stroke-width="4"/>'
            . '<path d="M30,0 V40 M0,20 H60" stroke="#ffffff" stroke-width="14"/>'
            . '<path d="M30,0 V40 M0,20 H60" stroke="#C8102E" stroke-width="8"/>'
            . '</svg>';
    }
    return '<svg class="ch-flagge" width="18" height="12" viewBox="0 0 5 3" role="img" aria-hidden="true" focusable="false">'
        . '<rect width="5" height="1" fill="#000000"/>'
        . '<rect y="1" width="5" height="1" fill="#DD0000"/>'
        . '<rect y="2" width="5" height="1" fill="#FFCE00"/>'
        . '</svg>';
}

/**
 * Rev. 85 (S2): resolve a bilingual dynamic DB field for the active locale.
 * The base column holds the German value; $base.'En' holds the English value.
 * Falls back to the German value when the English one is empty.
 *
 * @param array<string,mixed> $row   Associative DB row.
 * @param string              $base  Base column name without suffix (e.g. 'Name', 'Titel').
 * @param string|null         $locale Optional explicit locale ('de'|'en'); default = active.
 */
function localized_field(array $row, string $base, ?string $locale = null): string
{
    $loc = $locale ?? i18n_sprache();
    $de = (string)($row[$base] ?? '');
    if ($loc === 'en') {
        $en = (string)($row[$base . 'En'] ?? '');
        if ($en !== '') {
            return $en;
        }
    }
    return $de;
}
