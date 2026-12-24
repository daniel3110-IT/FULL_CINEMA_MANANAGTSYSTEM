<?php

/**
 * Gemeinsamer Kopfbereich.
 * Rev. 11.3 – Corporate-Design-Refresh (A6, design_analysis D1–D3 / V1–V3):
 *  - D1: login status bar is dropped; account chip (avatar + name) with dropdown
 *        in the nav (My account / Admin interface / Log out).
 *  - D2: Nav-Cluster: Home, Programm flach; „Angebote“ (Specials, Deals,
 *        Vouchers, snacks) and "Info" (seat plan, reviews, imprint)
 *        als nativen <details>-Dropdowns (funktionieren ohne JS).
 *  - D3/V1: Admin-Nav in 5 Gruppen (Programmierung, Vertrieb, Katalog, Haus,
 *        System) als aufklappbare Gruppen statt 11 flacher Links.
 */

require_once __DIR__ . '/media_paths.php';
require_once __DIR__ . '/assets.php';   // Rev. 81: css_links() — filemtime-versioned layer

$angemeldet = benutzer();

// Rev. 71: Cinema Control Center (cinema_control) — standalone admin dark
// control room with its own minimal document shell, no public header/nav/footer.
if (((string)($aktiv ?? '')) === 'cinema_control') {
    $ccCssVer = (int)(@filemtime(__DIR__ . '/../assets/css/cinema_control.css') ?: 1);
    ?><!DOCTYPE html>
<html lang="<?= i18n_sprache() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titel ?? 'CineHouse') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= CINEMA_ASSETS_WEB ?>/logo/favicon.svg">
<?= css_links() ?>
    <link rel="stylesheet" href="assets/css/cinema_control.css?v=<?= $ccCssVer ?>">
</head>
<body class="ch-cc-body">
<main class="ch-cc-main" id="inhalt">
<?php
    return;
}

// Rev. 60A (T2.1): the Kassensystem (admin_pos / admin_pos_bon) is a standalone
// workspace — own minimal document shell, no public header/nav/footer/hero.
$posSeite = in_array((string)($aktiv ?? ''), ['admin_pos', 'admin_pos_bon'], true);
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
</head>
<body class="ch-pos-body">
<main class="ch-pos-main" id="inhalt">
<?php if ((string)($aktiv ?? '') === 'admin_pos') : ?>
    <script src="assets/js/pos_workspace.js?v=<?= (int)(@filemtime(__DIR__ . '/../assets/js/pos_workspace.js') ?: 1) ?>" defer></script>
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
</head>
<body>
<?php require __DIR__ . '/env_banner.php'; // Rev. 84 (S5b): dev/sim banner ?>
<a class="ch-skip" href="#inhalt">Zum Inhalt springen</a>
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
                'gallery'      => [__t('Galerie', 'Gallery'), 'image'],
                'news'         => [__t('News', 'News'), 'mail'],
            ];
            $angeboteNav = [
                'specials'   => [__t('Specials', 'Specials'), 'star'],
                'deals'      => [__t('Deals', 'Deals'), 'ticket'],
                'vouchers' => [__t('Gutscheine', 'Vouchers'), 'gift'],
                // Rev. 84 (S2): public gastronomy & restaurant entry.
                'gastronomie' => [__t('Gastronomie', 'Gastronomy'), 'drink'],
                // Rev. 84 (S3): public bar & lounge entry.
                'bar' => [__t('Bar & Lounge', 'Bar & Lounge'), 'cocktail'],
                'snacks'     => [__t('Snacks & Getränke', 'Snacks & Drinks'), 'popcorn'],
            ];
            $infoNav = [
                'seating_chart'        => [__t('Saalplan', 'Seating chart'), 'seat'],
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
            // "Info" dropdown as native <details> – works without JS too.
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
                $kontoName = trim((string)($angemeldet['Name'] ?? '')) !== ''
                    ? (string)$angemeldet['Name']
                    : (string)($angemeldet['Email'] ?? 'Konto');
                $kontoInit = mb_strtoupper(mb_substr($kontoName, 0, 1));
                $kontoAktiv = in_array((string)($aktiv ?? ''), ['account', 'member', 'admin_films'], true);
                ?>
                <li class="ch-nav__konto">
                    <details class="ch-nav__details ch-konto-chip-details" <?= $kontoAktiv ? 'open' : '' ?>>
                        <summary class="ch-konto-chip" aria-label="Konto: <?= e($kontoName) ?>">
                            <span class="ch-konto-chip__avatar" aria-hidden="true"><?= e($kontoInit) ?></span>
                            <span class="ch-konto-chip__name"><?= e($kontoName) ?></span>
                        </summary>
                        <ul class="ch-nav__sub">
                            <li><a class="ch-nav__link" href="<?= e(seite('account')) ?>"><?= icon('user') ?><?= __t('Mein Konto', 'My account') ?></a></li>
                            <?php // Rev. 80: "Mein CineClub" visible ONLY for active members ?>
                            <?php // (strict gate in controllers/member.php: requireCineClub) ?>
                            <?php if (hat_aktive_mitgliedschaft(benutzer_id())) : ?>
                            <li>
                                <a class="ch-nav__link" href="<?= e(seite('member')) ?>">
                                    <?= icon('star') ?><?= __t('Mein CineClub', 'My CineClub') ?>
                                </a>
                            </li>
                            <?php endif; ?>
                            <?php if (hat_rolle('mgmt')) : ?>
                                <li><a class="ch-nav__link" href="<?= e(seite('admin_panel')) ?>"><?= icon('menu') ?><?= __t('Admin-Interface', 'Admin Interface') ?></a></li>
                            <?php endif; ?>
                            <?php // Rev. 30: management interface for ALL staff (admins + employees) ?>
                            <?php if (ist_personal()) : ?>
                                <li><a class="ch-nav__link" href="<?= e(seite('management')) ?>">
                                    <?= icon('menu') ?><?= __t('Management-Interface', 'Management Interface') ?>
                                </a></li>
                            <?php endif; ?>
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
    . ($panelShell ? ' ch-container--panel' : '');
?>
<main class="<?= $mainKlasse ?>" id="inhalt">