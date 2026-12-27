<?php

/**
 * Gemeinsamer Kopfbereich.
 * Rev. 11.3 – Corporate-Design-Refresh (A6, design_analysis D1–D3 / V1–V3):
 *  - D1: login status bar is dropped; account chip (avatar + name) with dropdown
 *        in the nav (My account / Admin interface / Log out).
 *  - D2: Nav-Cluster: Home, Programm flach; „Angebote“ (Specials, Deals,
 *        Vouchers, snacks) and "info" (seat plan, reviews, imprint)
 *        als nativen <details>-Dropdowns (funktionieren ohne JS).
 *  - D3/V1: Admin-Nav in 5 Gruppen (Programmierung, Vertrieb, Katalog, Haus,
 *        System) als aufklappbare Gruppen statt 11 flacher Links.
 */

require_once __DIR__ . '/media_paths.php';
require_once __DIR__ . '/assets.php';   // Rev. 81: css_links() — filemtime-versioned layer
require_once __DIR__ . '/sso_bridge.php';   // Rev. 89: cross-container SSO hand-off URLs
require_once __DIR__ . '/service_urls.php'; // Rev. 90: env-portable service base URLs

$angemeldet = benutzer();

// Rev. 71: Cinema Control Center (cinema_control) — standalone admin dark
// control room with its own minimal document shell, no public header/nav/footer.
// Rev. 94: the login/logout routes of the control container render inside the
// same dark shell (no public header/footer with dead navigation links).
$ccShellAktiv = ((string)($aktiv ?? '')) === 'cinema_control'
    || (function_exists('app_modus') && app_modus() === 'control'
        && in_array((string)($aktiv ?? ''), ['login', 'logout'], true));
if ($ccShellAktiv) {
    $ccCssVer = (int)(@filemtime(__DIR__ . '/../assets/css/cinema_control.css') ?: 1);
    // Rev. 94: TMS UI layer (rich cards, quick-switch, cue timeline, DCP/KDM).
    $ccUiVer = (int)(@filemtime(__DIR__ . '/../assets/css/cinema_control_ui.css') ?: 1);
    ?><!DOCTYPE html>
<html lang="<?= i18n_sprache() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titel ?? 'CineHouse') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= CINEMA_ASSETS_WEB ?>/logo/favicon.svg">
<?= css_links() ?>
    <link rel="stylesheet" href="assets/css/cinema_control.css?v=<?= $ccCssVer ?>">
    <link rel="stylesheet" href="assets/css/cinema_control_ui.css?v=<?= $ccUiVer ?>">
</head>
<body class="ch-cc-body">
<?php
    // Rev. 89: CinemaControlSystem Center top bar — design-system parity with the
    // Cinema Website / Management Center: logo top-left; DE/EN language switch,
    // login status and "Back to Management Center" top-right.
    $ccSprache = i18n_sprache() === 'de' ? 'en' : 'de';
    $ccName = '';
    if ($angemeldet !== null) {
        $ccName = trim((string)($angemeldet['name'] ?? '')) !== ''
            ? (string)$angemeldet['name']
            : (string)($angemeldet['email'] ?? 'Konto');
    }
    // Rev. 89: signed SSO hand-off to the Management Center for LDAP accounts
    // (falls back to the plain URL when the bridge is off / local accounts).
    $ccHandoff = $angemeldet !== null
        && strtolower((string)($angemeldet['auth_source'] ?? '')) === 'ldap';
    $ccMcUrl = $ccHandoff
        ? sso_container_url(service_url('management_center') . '/',
            (int)($angemeldet['member_id'] ?? 0), (string)($angemeldet['email'] ?? ''))
        : service_url('management_center') . '/';
    ?>
<header class="ch-cc-topbar">
    <a href="<?= e(seite('cinema_control')) ?>" class="ch-cc-topbar__brand ch-brand"
       aria-label="CinemaControlSystem Center">
        <?= icon('cinehouse') ?>
        <span class="ch-wordmark">CineHouse</span>
        <span class="ch-badge">CinemaControlSystem Center</span>
    </a>
    <div class="ch-cc-topbar__tools">
        <a class="ch-btn ch-btn--small ch-lang-toggle" hreflang="<?= e($ccSprache) ?>"
           href="<?= e(i18n_sprachlink($ccSprache, 'cinema_control')) ?>">
            <?= i18n_flagge($ccSprache) ?> <?= e($ccSprache === 'en' ? 'EN · English' : 'DE · Deutsch') ?>
        </a>
        <?php if ($ccName !== '') : ?>
            <span class="ch-konto-chip ch-konto-chip--static">
                <span class="ch-konto-chip__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($ccName, 0, 1))) ?></span>
                <span class="ch-konto-chip__name"><?= e($ccName) ?></span>
            </span>
        <?php else : ?>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('login')) ?>">
                <?= icon('lock') ?> <?= __t('Anmelden', 'Log in') ?>
            </a>
        <?php endif; ?>
        <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e($ccMcUrl) ?>">
            ← <?= __t('Zurück zum Management Center', 'Back to Management Center') ?>
        </a>
    </div>
</header>
<main class="ch-cc-main" id="inhalt">
<?php
    return;
}

// Rev. 60A (T2.1): the Kassensystem (admin_pos / admin_pos_bon) is a standalone
// workspace — own minimal document shell, no public header/nav/footer/hero.
// Rev. 94: login/logout on the POS container render inside the same minimal shell.
$posSeite = in_array((string)($aktiv ?? ''), ['admin_pos', 'admin_pos_bon', 'kiosk'], true)
    || (function_exists('app_modus') && app_modus() === 'pos'
        && in_array((string)($aktiv ?? ''), ['login', 'logout'], true));
if ($posSeite) {
    ?><!DOCTYPE html>
<?php // Rev. 83 (ADR-Rev83-04a): POS renders in the dark Boutique Cinema theme (default). ?>
<html lang="<?= i18n_sprache() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titel ?? 'CineHouse') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= CINEMA_ASSETS_WEB ?>/logo/favicon.svg">
    <?php // Rev. 81: full design-system chain, each file versioned by its own filemtime. ?>
<?= css_links() ?>
    <link rel="stylesheet" href="assets/css/pos.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/pos.css') ?: 1) ?>">
    <?php // Rev. 68 (Slice 1): 3-column POS workspace styles (uses --ch-pos-* tokens). ?>
    <link rel="stylesheet" href="assets/css/pos_workspace.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/pos_workspace.css') ?: 1) ?>">
    <?php // Rev. 94: premium station layer (switcher, context panels, kiosk lock). ?>
    <link rel="stylesheet" href="assets/css/pos_stations.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/pos_stations.css') ?: 1) ?>">
    <?php // Rev. 97: full-width 70/30 redesign (catalog grid, numpad, live search). ?>
    <link rel="stylesheet" href="assets/css/pos_redesign.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/pos_redesign.css') ?: 1) ?>">
</head>
<body class="ch-pos-body">
<main class="ch-pos-main" id="inhalt">
<?php if ((string)($aktiv ?? '') === 'admin_pos' || (string)($aktiv ?? '') === 'kiosk') : ?>
    <script src="assets/js/pos_workspace.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/pos_workspace.js') ?: 1) ?>" defer></script>
    <?php // Rev. 94: context-scoped station rendering (show only active station panels). ?>
    <script src="assets/js/pos_stations.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/pos_stations.js') ?: 1) ?>" defer></script>
    <?php // Rev. 97: JSON checkout + toast notifications. ?>
    <script src="assets/js/pos_checkout.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/pos_checkout.js') ?: 1) ?>" defer></script>
    <?php // Rev. 97: touch numpad, live search, unified category chips. ?>
    <script src="assets/js/pos_numpad.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/pos_numpad.js') ?: 1) ?>" defer></script>
    <?php // Rev. 100: collapsible POS sections (accordion state + Expand/Collapse all). ?>
    <script src="assets/js/pos_collapse.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/pos_collapse.js') ?: 1) ?>" defer></script>
<?php endif; ?>
<?php
    return;
}
?>
<!DOCTYPE html>
<html lang="<?= i18n_sprache() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titel ?? 'CineHouse') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= CINEMA_ASSETS_WEB ?>/logo/favicon.svg">
    <link rel="alternate icon" type="image/x-icon" href="<?= CINEMA_ASSETS_WEB ?>/logo/favicon.ico">
    <link rel="apple-touch-icon" href="<?= CINEMA_ASSETS_WEB ?>/logo/logo.png">
    <?php // Rev. 57 (perf): cache-busting via filemtime — long browser cache + fresh asset after edits. ?>
    <?php // Rev. 81: every design-system stylesheet gets its own <link> + ?v=filemtime (css_links()). ?>
<?= css_links() ?>
    <link rel="stylesheet" href="assets/css/consent.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/consent.css') ?: 1) ?>">
    <?php // Rev. 98: unified Gastronomie & Shop module layout — loaded ONLY on the
          // four scoped pages (gastronomie, bar, snacks, shop); unrelated pages untouched. ?>
    <?php if (in_array((string)($aktiv ?? ''), ['gastronomie', 'bar', 'snacks', 'shop'], true)) : ?>
    <link rel="stylesheet" href="assets/css/gastro-shop-layout.css?v=<?= (int)(@filemtime(__DIR__ . '/../assets/css/gastro-shop-layout.css') ?: 1) ?>">
    <?php endif; ?>
</head>
<body<?= in_array((string)($aktiv ?? ''), ['gastronomie', 'bar', 'snacks', 'shop'], true) ? ' class="ch-body-gastro-shop"' : '' ?>>
<?php require __DIR__ . '/env_banner.php'; // Rev. 84 (S5b): dev/sim banner ?>
<a class="ch-skip" href="#inhalt">Zum Inhalt springen</a>
<?php
// Rev. 89: the Management Center (:8098, CINEHAUS_APP_MODE=admin) renders its own
// slim top bar: logo top-left; DE/EN language switch, user/login status and the
// "Back to Cinema Website" button top-right. The public navigation is not part of
// the admin route scope (app_mode.php allowlist).
$istMgmtCenter = function_exists('app_modus') && app_modus() === 'admin';
$mcSprache = i18n_sprache() === 'de' ? 'en' : 'de';
$mcZielRoute = (string)($aktiv ?? '');
if ($mcZielRoute === '') {
    $mcZielRoute = function_exists('modus_start_route') ? modus_start_route() : 'home';
}
$mcName = '';
if ($angemeldet !== null) {
    $mcName = trim((string)($angemeldet['name'] ?? '')) !== ''
        ? (string)$angemeldet['name']
        : (string)($angemeldet['email'] ?? 'Konto');
}
// Rev. 92: role indicator for the Management Center profile badge.
$mcRolle = (string)($angemeldet['role'] ?? '');
$mcRolleLabel = match ($mcRolle) {
    'mgmt'        => __t('Super Admin', 'Super Admin'),
    'mitarbeiter' => __t('Mitarbeiter', 'Employee'),
    default       => __t('Kunde', 'Customer'),
};
// Rev. 89: signed SSO hand-off back to the Cinema Website for LDAP accounts.
$mcHandoff = $angemeldet !== null
    && strtolower((string)($angemeldet['auth_source'] ?? '')) === 'ldap';
$mcWebsiteUrl = $mcHandoff
    ? sso_container_url(service_url('cinema_website') . '/',
        (int)($angemeldet['member_id'] ?? 0), (string)($angemeldet['email'] ?? ''))
    : service_url('cinema_website') . '/';
?>
<?php if ($istMgmtCenter) : ?>
<header class="ch-header ch-header--mgmtcenter">
    <div class="ch-header__logo">
        <?php // Rev. 101: redundant "Management Center" header badge removed —
              // the label lives strictly in the module navigation
              // (Rev. 102: Tier-2 mega-menu, management_nav.php registry). ?>
        <a href="<?= e(seite($mcZielRoute)) ?>" class="ch-brand" aria-label="Management Center">
            <?= icon('cinehouse') ?>
            <span class="ch-wordmark">CineHouse</span>
        </a>
        <?php // Rev. 102: global command palette trigger — Tier 1 left, next to the brand. ?>
        <?php if (!empty($inAdminShell)) : ?>
            <button class="ch-btn ch-btn--small ch-cmd-trigger" type="button" data-cmd-open
                    title="<?= e(__t('Befehlspalette (Strg/⌘ + K)', 'Command palette (Ctrl/⌘ + K)')) ?>">
                ⌘K <?= e(__t('Befehlspalette', 'Command palette')) ?>
            </button>
        <?php endif; ?>
    </div>
    <div class="ch-header__tools">
        <a class="ch-btn ch-btn--small ch-lang-toggle" hreflang="<?= e($mcSprache) ?>"
           href="<?= e(i18n_sprachlink($mcSprache, $mcZielRoute)) ?>">
            <?= i18n_flagge($mcSprache) ?> <?= e($mcSprache === 'en' ? 'EN · English' : 'DE · Deutsch') ?>
        </a>
        <?php if ($mcName !== '') : ?>
            <?php // Rev. 102 (Slice 3): standalone profile icon removed — "Mein Profil"
                  // exists exactly once, inside the user dropdown below. ?>
            <?php // Rev. 92: profile badge with role indicator + profile/logout dropdown. ?>
            <details class="ch-nav__details ch-konto-chip-details">
                <summary class="ch-konto-chip" aria-label="<?= e(__t('Konto', 'Account') . ': ' . $mcName) ?>">
                    <span class="ch-konto-chip__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($mcName, 0, 1))) ?></span>
                    <span class="ch-konto-chip__name"><?= e($mcName) ?></span>
                    <span class="ch-konto-chip__rolle"><?= e($mcRolleLabel) ?></span>
                </summary>
                <ul class="ch-nav__sub">
                    <?php // Rev. 101: "Mein Profil" + "Mein Konto" merged into one page.
                          // Rev. 102 (Slice 3): single entry point — opens the modal
                          // (href stays as no-JS fallback to the full profile page). ?>
                    <li>
                        <a class="ch-nav__link" href="<?= e(seite('employee_profile')) ?>"
                           data-profile-modal-open>
                            <?= icon('shield') ?><?= __t('Mein Profil', 'My profile') ?>
                        </a>
                    </li>
                    <li>
                        <form class="ch-nav__form" method="post" action="<?= e(seite('logout')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <button class="ch-nav__link ch-nav__link--abmelden" type="submit">
                                <?= icon('logout') ?><?= __t('Abmelden', 'Log out') ?>
                            </button>
                        </form>
                    </li>
                </ul>
            </details>
        <?php else : ?>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('login')) ?>">
                <?= icon('lock') ?> <?= __t('Anmelden', 'Log in') ?>
            </a>
        <?php endif; ?>
        <?php // Rev. 102 (Slice 1): standalone Nextcloud header button removed — Nextcloud
              // stays reachable via the Services & Launcher cards only. ?>
        <a class="ch-btn ch-btn--small ch-btn--primary" href="<?= e($mcWebsiteUrl) ?>">
            ← <?= __t('Zurück zur Cinema Website', 'Back to Cinema Website') ?>
        </a>
    </div>
</header>
<?php else : ?>
<header class="ch-header">
    <div class="ch-header__logo">
        <?php // Rev. 84 (D1): CineHouse brand mark — house roof + film perforations + play. ?>
        <a href="<?= e(seite('home')) ?>" class="ch-brand"
           aria-label="CineHouse – <?= __t('Startseite', 'Home') ?>">
            <?= icon('cinehouse') ?>
            <span class="ch-wordmark">CineHouse</span>
        </a>
    </div>
<?php if ($navigation ?? true) : ?>
    <nav class="ch-nav" aria-label="Hauptnavigation">
        <button class="ch-nav__toggle" type="button" aria-expanded="false"
                aria-controls="ch-nav-liste" data-menu-toggle>
            <span class="ch-visually-hidden">Menü</span>
            <span class="ch-nav__burger" aria-hidden="true"></span> <?= __t('Menü', 'Menu') ?>
        </button>
        <ul class="ch-nav__liste" id="ch-nav-liste" data-menu-liste>
            <?php
            // Rev. 11.3 (D2): Kernseiten flach, Service-Inhalte in Clustern.
            // Rev. 17: Labels zweisprachig via __t(); News als flacher Link.
            $nav = [
                'home'         => [__t('Home', 'Home'), 'home'],
                'program' => [__t('Programm', 'Program'), 'film'],
                // Rev. 81: „Gruppenkino“ aus der Hauptnavigation entfernt — das Feature
                // ist zurückgestellt (kommt später wieder). Die öffentliche Route
                // ?seite=gruppenkino bleibt registriert und per direkter URL erreichbar.
                // Rev. 65 (OT-003): "Classics and film collections" live EXCLUSIVELY
                // in the Management-Interface Filmarchiv (admin_films_archive) — no
                // public/main-navigation entries here.
                // Rev. 105c: Galerie is ONE flat nav link — every subcategory
                // (Lageplan/Map, Kinosäle, Foyer, Bar, Technik, Fotogalerie) is
                // reached ONLY through the Gallery page tabs (?seite=galerie&tab=…).
                'galerie'      => [__t('Galerie', 'Gallery'), 'image'],
                'news'         => [__t('News', 'News'), 'mail'],
            ];
            $angeboteNav = [
                'specials'   => [__t('Specials', 'Specials'), 'star'],
                'deals'      => [__t('Deals', 'Deals'), 'ticket'],
                'vouchers' => [__t('Gutscheine', 'Vouchers'), 'gift'],
            ];
            // Rev. 88: top-level "Gastronomie" dropdown (restaurant, bar, snacks).
            // Rev. 98: renamed to "Gastronomie & Shop" + new Shop entry (seite=shop).
            $gastroNav = [
                'gastronomie' => [__t('Restaurant', 'Restaurant'), 'drink'],
                'bar' => [__t('Bar & Lounge', 'Bar & Lounge'), 'cocktail'],
                'snacks' => [__t('Snacks & Getränke', 'Snacks & Drinks'), 'popcorn'],
                'shop' => [__t('Shop', 'Shop'), 'shop'],
            ];
            $infoNav = [
                // Rev. 106b (client order): "Saalplan" removed from the Info menu —
                // the seat plans now live under Galerie → Kinosäle & Lounges
                // (the ?seite=seating_chart route stays reachable directly).
                'reviews' => [__t('Rezensionen', 'Reviews'), 'star'],
                // Rev. 83 (S18): public FAQ / knowledge base.
                'faq' => [__t('FAQ', 'FAQ'), 'info'],
                'imprint'       => [__t('Impressum', 'Imprint'), 'info'],
            ];
            foreach ($nav as $ziel => [$label, $iconName]) :
                $istAktiv = (($aktiv ?? 'home') === $ziel);
                ?>
            <li>
                <a class="ch-nav__link<?= $istAktiv ? ' is-active' : '' ?>"
                   href="<?= e(seite($ziel)) ?>"
                   <?= $istAktiv ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a>
            </li>
            <?php endforeach; ?>

            <?php
            // "Offers" cluster (D2) – active when a sub-item is running.
            $angeboteAktiv = in_array((string)($aktiv ?? ''), array_keys($angeboteNav), true);
            ?>
            <li class="ch-nav__dropdown">
                <details class="ch-nav__details" <?= $angeboteAktiv ? 'open' : '' ?>>
                    <summary class="ch-nav__link<?= $angeboteAktiv ? ' is-active' : '' ?>">
                        <?= icon('ticket') ?><?= __t('Angebote', 'Offers') ?>
                    </summary>
                    <ul class="ch-nav__sub">
                        <?php foreach ($angeboteNav as $ziel => [$label, $iconName]) : ?>
                            <li>
                                <a class="ch-nav__link<?= (($aktiv ?? '') === $ziel) ? ' is-active' : '' ?>"
                                   href="<?= e(seite($ziel)) ?>"
                                   <?= ($aktiv ?? '') === $ziel ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </li>

            <?php
            // Rev. 88: "Gastronomie" dropdown (Restaurant / Bar & Lounge /
            // Snacks & Getränke) — opens + highlights when a sub-page is active.
            $gastroAktiv = in_array((string)($aktiv ?? ''), array_keys($gastroNav), true);
            ?>
            <li class="ch-nav__dropdown">
                <details class="ch-nav__details" <?= $gastroAktiv ? 'open' : '' ?>>
                    <summary class="ch-nav__link<?= $gastroAktiv ? ' is-active' : '' ?>">
                        <?= icon('shop') ?><?= __t('Gastronomie & Shop', 'Gastronomy & Shop') ?>
                    </summary>
                    <ul class="ch-nav__sub">
                        <?php foreach ($gastroNav as $ziel => [$label, $iconName]) : ?>
                            <li>
                                <a class="ch-nav__link<?= (($aktiv ?? '') === $ziel) ? ' is-active' : '' ?>"
                                   href="<?= e(seite($ziel)) ?>"
                                   <?= ($aktiv ?? '') === $ziel ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </li>

            <?php
            // "info" dropdown as native <details> – works without JS too.
            $infoAktiv = ($aktiv ?? null) !== null && array_key_exists((string)$aktiv, $infoNav);
            ?>
            <li class="ch-nav__dropdown">
                <details class="ch-nav__details" <?= $infoAktiv ? 'open' : '' ?>>
                    <summary class="ch-nav__link<?= $infoAktiv ? ' is-active' : '' ?>">
                        <?= icon('info') ?><?= __t('Info', 'Info') ?>
                    </summary>
                    <ul class="ch-nav__sub">
                        <?php foreach ($infoNav as $ziel => [$label, $iconName]) : ?>
                            <li>
                                <a class="ch-nav__link<?= (($aktiv ?? '') === $ziel) ? ' is-active' : '' ?>"
                                   href="<?= e(seite($ziel)) ?>"
                                   <?= ($aktiv ?? '') === $ziel ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </li>

            <?php if ($angemeldet === null) : ?>
                <li><a class="ch-nav__link" href="<?= e(seite('login')) ?>"><?= icon('lock') ?><?= __t('Anmelden', 'Log in') ?></a></li>
                <li><a class="ch-nav__link" href="<?= e(seite('register')) ?>"><?= icon('plus') ?><?= __t('Registrieren', 'Sign up') ?></a></li>
            <?php else : ?>
                <?php
                // Rev. 11.3 (D1): account chip replaces the separate login status bar.
                $kontoName = trim((string)($angemeldet['name'] ?? '')) !== ''
                    ? (string)$angemeldet['name']
                    : (string)($angemeldet['email'] ?? 'Konto');
                $kontoInit = mb_strtoupper(mb_substr($kontoName, 0, 1));
                $kontoAktiv = in_array((string)($aktiv ?? ''), ['account', 'member', 'admin_films'], true);
                // Rev. 89: signed SSO hand-off to the Management Center (LDAP accounts)
                // so the login on the Cinema Website carries over without a second prompt.
                $mcButtonUrl = strtolower((string)($angemeldet['auth_source'] ?? '')) === 'ldap'
                    ? sso_container_url(service_url('management_center') . '/',
                        (int)($angemeldet['member_id'] ?? 0), (string)($angemeldet['email'] ?? ''))
                    : service_url('management_center') . '/';
                ?>
                <?php // Rev. 89: single "Management Center" button replaces the former
                      // Admin-Interface / Management-Interface dropdown items (staff only). ?>
                <?php if (ist_personal()) : ?>
                <li class="ch-nav__mgmtcenter">
                    <a class="ch-btn ch-btn--primary ch-btn--small" href="<?= e($mcButtonUrl) ?>"
                       target="_blank" rel="noopener noreferrer">
                        <?= icon('menu') ?> <?= __t('Management Center', 'Management Center') ?>
                    </a>
                </li>
                <?php endif; ?>
                <li class="ch-nav__konto">
                    <details class="ch-nav__details ch-konto-chip-details" <?= $kontoAktiv ? 'open' : '' ?>>
                        <summary class="ch-konto-chip" aria-label="Konto: <?= e($kontoName) ?>">
                            <span class="ch-konto-chip__avatar" aria-hidden="true"><?= e($kontoInit) ?></span>
                            <span class="ch-konto-chip__name"><?= e($kontoName) ?></span>
                        </summary>
                        <ul class="ch-nav__sub">
                            <?php // Rev. 89: staff use the Management Center button; "Mein Konto" stays customer-only. ?>
                            <?php if (!ist_personal()) : ?>
                            <li><a class="ch-nav__link" href="<?= e(seite('account')) ?>"><?= icon('user') ?><?= __t('Mein Konto', 'My account') ?></a></li>
                            <?php endif; ?>
                            <?php // Rev. 80: "Mein CineClub" visible ONLY for active members ?>
                            <?php // (strict gate in controllers/member.php: requireCineClub) ?>
                            <?php if (hat_aktive_mitgliedschaft(benutzer_id())) : ?>
                            <li>
                                <a class="ch-nav__link" href="<?= e(seite('member')) ?>">
                                    <?= icon('star') ?><?= __t('Mein CineClub', 'My CineClub') ?>
                                </a>
                            </li>
                            <?php endif; ?>
                            <?php // Rev. 89: the former Admin-Interface / Management-Interface
                                  // dropdown entries moved to the top-level "Management Center"
                                  // button above (opens the Management Center :8098 in a new tab). ?>
                            <li>
                                <form class="ch-nav__form" method="post" action="<?= e(seite('logout')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <button class="ch-nav__link ch-nav__link--abmelden" type="submit">
                                        <?= icon('logout') ?><?= __t('Abmelden', 'Log out') ?>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </details>
                </li>
            <?php endif; ?>
            <?php // Rev. 48.3 (master prompt §3.4): internal admin/management links live
                    // in the account dropdown only (see above) — no admin link in the
                    // public visitor navigation bar. ?>
            <?php /* Rev. 48.2: Single interactive language toggle (DE <-> EN). */ ?>
            <li class="ch-nav__sprache" aria-label="<?= __t('Sprache wählen', 'Choose language') ?>">
                <?php $zielSprache = i18n_sprache() === 'de' ? 'en' : 'de'; ?>
                <a class="ch-nav__link ch-lang-toggle"
                   hreflang="<?= e($zielSprache) ?>"
                   title="<?= e($zielSprache === 'en'
                                ? __t('Zur englischen Sprache wechseln', 'Switch to English')
                                : __t('Zur deutschen Sprache wechseln', 'Switch to German')) ?>"
                   href="<?= e(i18n_sprachlink($zielSprache, (string)($aktiv ?? 'home'))) ?>">
                    <?= i18n_flagge($zielSprache) ?>
                    <?= e($zielSprache === 'en' ? 'EN · English' : 'DE · Deutsch') ?>
                </a>
            </li>
        </ul>
    </nav>
<?php endif; ?>
</header>
<?php endif; // Rev. 89: end of Management Center top bar vs. public header ?>
<?php
// Rev. 48.4 (master prompt §2.1): full-width + full-viewport panel shell routes.
// Rev. 57: EVERY admin_* route and the management interface fill the full
// viewport width — no centred ch-container cap anymore (previously routes like
// admin_pricing_rules / admin_loyalty / admin_webhooks / admin_scan /
// admin_statistics / admin_timeline fell back to the narrow 1100px container).
$aktivRoute = (string)($aktiv ?? '');
$panelShell = !empty($inAdminShell)
    || in_array($aktivRoute, ['admin_panel', 'management'], true);
$vollBreite = $panelShell
    || str_starts_with($aktivRoute, 'admin_')
    || $aktivRoute === 'management';
$mainKlasse = 'ch-container'
    . ($vollBreite ? ' ch-container--full' : '')
    . ($panelShell ? ' ch-container--panel' : '')
    // Rev. 91: login page — flex-centres the login card in the viewport area below the nav.
    . ($aktivRoute === 'login' ? ' ch-login-page' : '');
?>
<main class="<?= $mainKlasse ?>" id="inhalt">