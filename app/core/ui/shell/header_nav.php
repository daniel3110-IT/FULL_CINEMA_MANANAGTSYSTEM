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
