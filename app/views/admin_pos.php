<?php

/**
 * View: admin_pos — standalone Kassensystem (Rev. 68 / Slice 1 redesign).
 * 3-column Cinema POS workspace: film/showtime selector · seat map · live cart.
 * Variables come from app/controllers/admin_pos.php.
 */

declare(strict_types=1);

// Rev. 94: env-portable service URLs — the Management link goes to the
// Management Center Services & Launcher (:8098), not to a stale :8089.
require_once __DIR__ . '/../includes/service_urls.php';
?>
<?php require __DIR__ . '/../includes/env_banner.php'; // Rev. 84 (S5b): dev/sim banner ?>
<div class="ch-pos-shell" data-pos-root
     data-api-url="<?= e(seite('admin_pos')) ?>"
     data-csrf="<?= e(csrf_token()) ?>">

    <!-- Top session & Z-Report header bar -->
    <header class="ch-pos-header">
        <div class="ch-pos-header__brand">
            <h1 class="ch-pos-title"><?= e(__t('Kassensystem', 'Box office system')) ?></h1>
        </div>
        <?php if ($session === null) : ?>
            <form class="ch-pos-header__open" method="post" action="<?= e(seite('admin_pos')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="kasse_oeffnen">
                <label class="ch-pos-stat__label" for="pos-start"><?= e(__t('Startbestand (€)', 'Opening float (€)')) ?></label>
                <input class="ch-pos-input ch-pos-input--sm" id="pos-start" name="startbestand" type="number" step="0.01" min="0" value="0.00">
                <button class="ch-pos-btn ch-pos-btn--primary" type="submit"><?= e(__t('Kasse öffnen', 'Open register')) ?></button>
            </form>
        <?php else : ?>
            <div class="ch-pos-header__stats">
                <div class="ch-pos-stat">
                    <span class="ch-pos-stat__label"><?= e(__t('Session', 'Session')) ?></span>
                    <span class="ch-pos-stat__wert">#<?= (int)$session['pos_session_id'] ?></span>
                </div>
                <div class="ch-pos-stat">
                    <span class="ch-pos-stat__label"><?= e(__t('Startbestand', 'Opening float')) ?></span>
                    <span class="ch-pos-stat__wert"><?= number_format((float)$session['opening_balance'], 2, ',', '.') ?> €</span>
                </div>
                <div class="ch-pos-stat">
                    <span class="ch-pos-stat__label"><?= e(__t('Aktueller Kassenstand', 'Live register total')) ?></span>
                    <span class="ch-pos-stat__wert"><?= number_format($kassenstand, 2, ',', '.') ?> €</span>
                </div>
            </div>
        <?php endif; ?>
        <div class="ch-pos-header__actions">
            <button class="ch-pos-btn" type="button" data-pos-belege><?= e(__t('Belege & Transaktionen', 'Receipts & transactions')) ?></button>
            <?php if ($session !== null) : ?>
                <button class="ch-pos-btn ch-pos-btn--primary" type="button" data-pos-zreport>
                    <?= e(__t('Tagesabschluss speichern & Kasse schließen', 'Save daily closing & close register')) ?>
                </button>
            <?php endif; ?>
            <?php
            // DE/EN language toggle — the standalone POS shell has no public nav,
            // so the switch lives here (keeps datum + screening in the link).
            $zielSprache = i18n_sprache() === 'de' ? 'en' : 'de';
            $sprachParams = ['sprache' => $zielSprache, 'datum' => $datumFilter];
            if ($screeningId > 0) {
                $sprachParams['screening'] = $screeningId;
            }
            ?>
            <a class="ch-pos-btn ch-lang-toggle" hreflang="<?= e($zielSprache) ?>"
               href="<?= e(seite('admin_pos', $sprachParams)) ?>">
                <?= i18n_flagge($zielSprache) ?> <?= e($zielSprache === 'en' ? 'EN · English' : 'DE · Deutsch') ?>
            </a>
            <?php // Rev. 94: routes cleanly to the Management Center Services & Launcher. ?>
            <a class="ch-pos-btn" href="<?= e(service_url('management_center') . '/?seite=admin_launcher') ?>">
                ← <?= e(__t('Management Center', 'Management Center')) ?>
            </a>
        </div>
    </header>

    <?php foreach ($fehler as $f) : ?>
        <div class="ch-pos-alert ch-pos-alert--error" role="alert"><?= e($f) ?></div>
    <?php endforeach; ?>
    <?php foreach ($meldungen as $m) : ?>
        <div class="ch-pos-alert ch-pos-alert--success" role="status"><?= e($m) ?></div>
    <?php endforeach; ?>

    <?php // Rev. 94: the read-only bar pre-order queue moved into the Bar station
          // panel (_pos_bar.php) — context-scoped rendering, no duplicate widget. ?>

    <?php // Rev. 94: touch station switcher — context-scoped views, one active station. ?>
    <nav class="ch-pos-stations" aria-label="<?= e(__t('Arbeitsstation', 'Station')) ?>">
        <?php
        $posStationen = [
            'kasse'      => __t('Ticketschalter', 'Box office'),
            'snacks'     => __t('Gastronomie-Katalog', 'Gastronomy catalogue'),
            'restaurant' => __t('Restaurant', 'Restaurant'),
            'bar'        => __t('Bar', 'Bar'),
            'shop'       => __t('Shop & Event-Kasse', 'Shop & Event till'),
            // Rev. 97: Self-Service Kiosk moved to the standalone route ?seite=kiosk.
        ];
        $ersteStation = true;
        foreach ($posStationen as $stationKey => $stationLabel) : ?>
            <button type="button" class="ch-pos-station-tab<?= $ersteStation ? ' is-active' : '' ?>"
                    data-pos-station="<?= e((string)$stationKey) ?>"
                    aria-pressed="<?= $ersteStation ? 'true' : 'false' ?>">
                <?= e($stationLabel) ?>
            </button>
        <?php $ersteStation = false; endforeach; ?>
    </nav>

    <?php // Rev. 97: unified catalog toolbar — instant live search + category chips. ?>
    <div class="ch-pos-catalog-head">
        <input class="ch-pos-live-search" id="pos-live-search" type="search"
               placeholder="<?= e(__t('Filme, Tickets, Getränke, Snacks & Merch suchen …', 'Search movies, tickets, drinks, snacks & merch …')) ?>"
               aria-label="<?= e(__t('Katalog durchsuchen', 'Search catalog')) ?>" autocomplete="off">
        <div class="ch-pos-cat-chips" role="group" aria-label="<?= e(__t('Kategorie filtern', 'Filter by category')) ?>">
            <button type="button" class="ch-pos-cat-chip is-active" data-snack-filter="alle"><?= e(__t('Alle', 'All')) ?></button>
            <button type="button" class="ch-pos-cat-chip" data-cat-filter="tickets" data-cat-jump="kasse"><?= e(__t('Tickets', 'Tickets')) ?></button>
            <button type="button" class="ch-pos-cat-chip" data-snack-filter="drinks"><?= e(__t('Drinks & Bar', 'Drinks & Bar')) ?></button>
            <button type="button" class="ch-pos-cat-chip" data-snack-filter="food"><?= e(__t('Snacks & Food', 'Snacks & Food')) ?></button>
            <button type="button" class="ch-pos-cat-chip" data-cat-filter="shop" data-cat-jump="shop"><?= e(__t('Shop', 'Shop')) ?></button>
        </div>
        <?php // Rev. 100: universal POS accordion toggle (all categories/panels). ?>
        <button type="button" class="ch-pos-btn ch-pos-btn--small ch-pos-acc-all" data-pos-acc-all
                data-label-open="<?= e(__t('Alle aufklappen', 'Expand all')) ?>"
                data-label-close="<?= e(__t('Alle einklappen', 'Collapse all')) ?>">
            <?= e(__t('Alle aufklappen', 'Expand all')) ?>
        </button>
    </div>

    <div class="ch-pos-layout">
        <!-- LEFT: movie + showtime selector (date tabs, no dropdown) -->
        <?php // Rev. 84 (fix): film-select column extracted to a partial — 350-line cap (§2d). ?>
        <?php require __DIR__ . '/_pos_filmselect.php'; ?>

        <!-- CENTER: station-scoped panels (Rev. 94: only the active station is visible) -->
        <section class="ch-pos-col ch-pos-col--mitte" aria-label="<?= e(__t('Arbeitsbereich', 'Workspace')) ?>">
            <div class="ch-pos-view" id="pos-view-saalplan" data-pos-panel="kasse">
                <div class="ch-pos-leinwand"><?= e(__t('Leinwand', 'Screen')) ?></div>
                <div id="pos-seatmap" class="ch-pos-saalplan" data-screening="<?= $screeningId ?: '' ?>">
                    <?php if ($saalplan === null) : ?>
                        <p class="ch-pos-sub"><?= e(__t('Bitte links eine Vorstellung wählen – der Saalplan lädt ohne Seitenneuladen.', 'Choose a showtime on the left – the seat map loads without a page reload.')) ?></p>
                    <?php else : ?>
                        <?php
                        $reihen = [];
                        foreach ($saalplan['sitze'] as $sitz) {
                            $reihen[(int)$sitz['reihe']][] = $sitz;
                        }
                        ksort($reihen);
                        ?>
                        <?php foreach ($reihen as $reiheNr => $sitzeDerReihe) : ?>
                            <div class="ch-pos-reihe">
                                <span class="ch-pos-reihe__nr"><?= $reiheNr ?></span>
                                <?php foreach ($sitzeDerReihe as $sitz) : ?>
                                    <?php
                                    $gewhlt = isset($gewaehlteSitze[$sitz['key']]);
                                    $statusKlasse = $sitz['status'] === 'belegt' ? 'ch-pos-sitz--belegt'
                                        : ($sitz['status'] === 'gesperrt' ? 'ch-pos-sitz--gesperrt' : 'ch-pos-sitz--frei');
                                    ?>
                                    <button type="button" class="ch-pos-sitz <?= $statusKlasse ?><?= $gewhlt ? ' ch-pos-sitz--gewaehlt' : '' ?>"
                                            data-seat="<?= e($sitz['key']) ?>"
                                            data-preis="<?= e(number_format((float)$sitz['preis'], 2, '.', '')) ?>"
                                            data-klasse="<?= e($sitz['klasse']) ?>"
                                            <?= $sitz['status'] !== 'frei' ? 'disabled' : '' ?>
                                            title="<?= e($sitz['klasse'] . ' · ' . number_format((float)$sitz['preis'], 2, ',', '.') . ' €') ?>">
                                        <?= (int)$sitz['spalte'] ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="ch-pos-legende">
                    <span class="ch-pos-legende__item ch-pos-legende__item--frei"><?= e(__t('Frei', 'Available')) ?></span>
                    <span class="ch-pos-legende__item ch-pos-legende__item--gewaehlt"><?= e(__t('Ausgewählt', 'Selected')) ?></span>
                    <span class="ch-pos-legende__item ch-pos-legende__item--gesperrt"><?= e(__t('Reserviert', 'Held')) ?></span>
                    <span class="ch-pos-legende__item ch-pos-legende__item--belegt"><?= e(__t('Verkauft', 'Sold')) ?></span>
                </div>
            </div>
            <?php // Rev. 84 (fix): concessions view extracted to a partial — 350-line cap (§2d). ?>
            <?php require __DIR__ . '/_pos_snacks.php'; ?>
            <?php // Rev. 94: station-scoped panels (hidden until their station tab is active). ?>
            <?php require __DIR__ . '/_pos_restaurant.php'; ?>
            <?php require __DIR__ . '/_pos_bar.php'; ?>
            <?php require __DIR__ . '/_pos_shop.php'; ?>
            <?php // Rev. 97: the kiosk lock panel was moved to the standalone ?seite=kiosk view. ?>
        </section>

        <!-- RIGHT: live cart & fast checkout -->
        <aside class="ch-pos-col ch-pos-col--rechts" aria-label="<?= e(__t('Warenkorb', 'Cart')) ?>">
            <div class="ch-pos-cart">
                <h2 class="ch-pos-cart__titel"><?= e(__t('Warenkorb', 'Cart')) ?></h2>
                <div id="pos-cart-lines" class="ch-pos-cart__lines">
                    <?php if ($gewaehlteSitze === []) : ?>
                        <p class="ch-pos-sub" data-pos-empty><?= e(__t('Noch keine Sitze ausgewählt.', 'No seats selected yet.')) ?></p>
                    <?php else : ?>
                        <?php foreach ($gewaehlteSitze as $sitzKey => $tarifKey) : ?>
                            <div class="ch-pos-cart__item">
                                <span class="ch-pos-cart__item-name"><?= e(__t('Sitz', 'Seat')) ?> <?= e((string)$sitzKey) ?></span>
                                <select class="ch-pos-input ch-pos-input--sm" data-tarif="<?= e((string)$sitzKey) ?>">
                                    <?php foreach ($tarifeListe as $tKey => $tInfo) : ?>
                                        <option value="<?= e($tKey) ?>" <?= $tKey === $tarifKey ? 'selected' : '' ?>><?= e($tInfo['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php // Rev. 69 (Slice 1): snack lines rendered by pos_workspace.js from the live cart. ?>
                <div id="pos-cart-snacks" class="ch-pos-cart__lines"></div>
                <div class="ch-pos-cart__summen">
                    <div class="ch-pos-cart__zeile"><span><?= e(__t('Netto', 'Net')) ?></span><span id="pos-netto">–</span></div>
                    <div class="ch-pos-cart__zeile"><span id="pos-ust-label"><?= e(__t('USt.', 'VAT')) ?></span><span id="pos-ust">–</span></div>
                    <div class="ch-pos-cart__zeile ch-pos-cart__zeile--summe"><span><?= e(__t('Gesamt', 'Total')) ?></span><span id="pos-summe">— €</span></div>
                </div>
                <?php // Rev. 97: touch numpad (0-9, comma, 00, C, Qty ×, Cash Given, Custom Price). ?>
                <?php require __DIR__ . '/_pos_numpad.php'; ?>
                <div class="ch-pos-paybar">
                    <button class="ch-pos-btn ch-pos-pay ch-pos-pay--bar" type="button" data-pos-pay="bar"><?= e(__t('Barzahlung', 'Cash payment')) ?></button>
                    <button class="ch-pos-btn ch-pos-pay ch-pos-pay--karte" type="button" data-pos-pay="karte"><?= e(__t('EC / Karte', 'Card payment')) ?></button>
                    <button class="ch-pos-btn ch-pos-pay ch-pos-pay--leer" type="button" data-pos-clear><?= e(__t('Warenkorb leeren', 'Clear cart')) ?></button>
                </div>
            </div>
        </aside>
    </div>

    <!-- Hidden payment form (populated by pos_workspace.js) -->
    <form id="pos-payform" method="post" action="<?= e(seite('admin_pos')) ?>" hidden>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="bezahlen">
        <input type="hidden" name="screening" value="">
        <input type="hidden" name="zahlungsart" value="">
        <input type="hidden" name="gegeben" value="">
        <span id="pos-payform-sitze"></span>
        <span id="pos-payform-tarife"></span>
        <span id="pos-payform-snacks"></span>
    </form>

    <!-- Z-Report modal -->
    <?php if ($session !== null) : ?>
    <div class="ch-modal" id="pos-zreport-modal" hidden role="dialog" aria-modal="true" aria-labelledby="pos-zreport-titel">
        <div class="ch-modal__dialog ch-pos-zreport">
            <h2 class="ch-card__title" id="pos-zreport-titel"><?= e(__t('Tagesabschluss – Z-Report', 'Daily closing – Z-Report')) ?></h2>
            <p class="ch-pos-sub">Session #<?= (int)$session['pos_session_id'] ?> · <?= e((string)($session['opened_at'] ?? '')) ?></p>
            <table class="ch-pos-table">
                <tbody>
                    <tr><th><?= e(__t('Startbestand', 'Opening float')) ?></th><td><?= number_format((float)$session['opening_balance'], 2, ',', '.') ?> €</td></tr>
                    <tr><th><?= e(__t('Bar-Einnahmen', 'Cash sales')) ?></th><td><?= number_format((float)$sessionSummen['bar_summe'], 2, ',', '.') ?> € (<?= (int)$sessionSummen['bar_anzahl'] ?>)</td></tr>
                    <tr><th><?= e(__t('EC / Karte-Einnahmen', 'Card sales')) ?></th>
                        <td><?= number_format((float)$sessionSummen['karte_summe'], 2, ',', '.') ?> €
                            (<?= (int)$sessionSummen['karte_anzahl'] ?>)</td></tr>
                    <tr><th><?= e(__t('Erwarteter Kassenbestand', 'Expected cash total')) ?></th>
                        <td><strong><?=
                            number_format((float)$session['opening_balance']
                                + (float)$sessionSummen['bar_summe'], 2, ',', '.') ?> €</strong></td></tr>
                </tbody>
            </table>
            <form method="post" action="<?= e(seite('admin_pos')) ?>" class="ch-pos-zreport__form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="tagesabschluss">
                <div class="ch-pos-field">
                    <label class="ch-pos-label" for="pos-ist"><?=
                        e(__t('Gezählter Ist-Bestand (€, optional)',
                            'Counted actual cash (€, optional)')) ?></label>
                    <input class="ch-pos-input" id="pos-ist" name="ist_bestand" type="number" step="0.01" min="0"
                           placeholder="<?=
                               e(number_format((float)$session['opening_balance']
                                   + (float)$sessionSummen['bar_summe'], 2, '.', '')) ?>">
                </div>
                <div class="ch-pos-field">
                    <label class="ch-pos-label" for="pos-notiz"><?=
                        e(__t('Differenz-Notiz (optional)',
                            'Discrepancy note (optional)')) ?></label>
                    <input class="ch-pos-input" id="pos-notiz" name="notiz" maxlength="255">
                </div>
                <div class="ch-pos-zreport__actions">
                    <button class="ch-pos-btn ch-pos-btn--primary" type="submit"><?=
                        e(__t('Tagesabschluss speichern & Kasse schließen',
                            'Save daily closing & close register')) ?></button>
                    <button class="ch-pos-btn" type="button" data-pos-close-modal><?=
                        e(__t('Abbrechen', 'Cancel')) ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php // Rev. 69 (Slice 1): cash payment modal + enriched receipts modal (partials). ?>
    <?php require __DIR__ . '/_pos_bar_modal.php'; ?>
    <?php require __DIR__ . '/_pos_receipts_modal.php'; ?>
</div>

<?php
// Rev. 68 (Slice 1): initial state for pos_workspace.js (seat map + cart).
// Rev. 69 (Slice 1): + snack catalogue meta for the live snack cart.
$snackMeta = [];
foreach ($snacks as $sn) {
    $snackMeta[(string)(int)$sn['id']] = [
        'name' => (string)$sn['name'],
        'meta' => (string)($sn['size_label'] ?? ''),
        'preis' => round((float)$sn['price'], 2),
    ];
}
$initialState = [
    'screening' => $saalplan !== null ? $saalplan['screening'] : null,
    'sitze' => $saalplan !== null ? $saalplan['sitze'] : [],
    'maxReihe' => $saalplan !== null ? (int)$saalplan['maxReihe'] : 0,
    'maxSpalte' => $saalplan !== null ? (int)$saalplan['maxSpalte'] : 0,
    'auswahl' => $gewaehlteSitze,
    'tarife' => array_keys($tarifeListe),
    'snacksMeta' => $snackMeta,
];
?>
<script type="application/json" id="pos-initial-state"><?=
    json_encode(
        $initialState,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    ) ?></script>
<?php
// Rev. 114: registered POS device instance — 15 s heartbeat worker via
// device_pairing.js when the workspace was opened with ?device=pos-0001.
$posDeviceParam = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['device'] ?? ''))) ?? '';
if ($posDeviceParam !== '' && str_starts_with($posDeviceParam, 'pos-')) {
    $posPairJsVer = (int)(@filemtime(__DIR__ . '/../assets/js/device_pairing.js') ?: 1);
    ?>
<div data-device-root data-device-type="POS" data-device-id="<?= e($posDeviceParam) ?>"></div>
<script src="assets/js/device_pairing.js?v=<?= $posPairJsVer ?>" defer></script>
<?php } ?>

