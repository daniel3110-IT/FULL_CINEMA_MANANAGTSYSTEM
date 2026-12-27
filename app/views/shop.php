<?php

/**
 * View: shop (Rev. 98) — public cinema merchandise & gift shop.
 * Variables are provided by the controller (app/controllers/shop.php).
 * Uses the unified corporate catalog partial (gastro_catalog.php) so the
 * Gastronomie & Shop modules share accordions, pills, search and card grid.
 */

declare(strict_types=1);

?>
<section class="ch-hero ch-hero--split ch-glass ch-scope-lux" data-reveal>
    <div>
        <nav class="ch-breadcrumb" aria-label="<?= e(__t('Brotkrumen-Navigation', 'Breadcrumb')) ?>">
            <a href="<?= e(seite('home')) ?>"><?= e(__t('Home', 'Home')) ?></a>
            <span aria-hidden="true">›</span>
            <span><?= e(__t('Gastronomie & Shop', 'Gastronomy & Shop')) ?></span>
            <span aria-hidden="true">›</span>
            <span aria-current="page"><?= e(__t('Shop', 'Shop')) ?></span>
        </nav>
        <h1 class="ch-title"><?= e(__t('CineHouse Shop', 'CineHouse Shop')) ?></h1>
        <p class="ch-text-muted"><?= e(__t(
            'Merchandise, Sammlerstücke und Geschenkideen für Filmfans — Abholung und Bezahlung an der Kino-Theke.',
            'Merchandise, collectibles and gift ideas for film fans — pick up and pay at the cinema counter.'
        )) ?></p>
        <p>
            <a class="ch-btn ch-btn--primary" href="#shop-catalog-title">
                <?= e(__t('Zum Sortiment', 'Browse the range')) ?>
            </a>
            <a class="ch-btn" href="<?= e(seite('gastronomie')) ?>">
                <?= e(__t('Zum Restaurant', 'To the restaurant')) ?>
            </a>
        </p>
    </div>
    <div class="ch-hero__status">
        <span class="ch-badge ch-badge--lux"><?= icon('shop') ?> <?= e(__t('Merch & Gifts', 'Merch & Gifts')) ?></span>
        <small class="ch-text-muted"><?= e(__t('Alle Preise inkl. MwSt.', 'All prices incl. VAT.')) ?></small>
    </div>
</section>

<?php if ($shopOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($shopOk) ?></div>
<?php endif; ?>
<?php if ($shopFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $shopFehler)) ?></div>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="shop-catalog-title">
    <h2 class="ch-title" id="shop-catalog-title"><?= icon('shop') ?> <?= e(__t('Sortiment', 'Range')) ?></h2>
    <?php require __DIR__ . '/gastro_catalog.php'; ?>
</section>

<section id="shop-cart" class="ch-card ch-glass ch-scope-lux ch-shop-cart" data-reveal
         data-shop-cart hidden aria-labelledby="shop-cart-title">
    <h2 class="ch-title" id="shop-cart-title"><?= icon('gift') ?> <?= e(__t('Ihre Auswahl', 'Your selection')) ?></h2>
    <div class="ch-shop-cart__lines" data-shop-cart-lines></div>
    <form method="post" action="<?= e(seite('shop')) ?>#shop-cart" data-shop-cart-form>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="shop_bestellung">
        <div data-shop-cart-inputs></div>
        <p class="ch-text-muted"><small><?= e(__t(
            'Unverbindliche Bestellanfrage — Abholung und Bezahlung an der Kino-Theke.',
            'Non-binding order request — pick up and pay at the cinema counter.'
        )) ?></small></p>
        <p>
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= e(__t('Bestellanfrage senden', 'Send order request')) ?>
            </button>
            <button class="ch-btn" type="button" data-shop-cart-clear>
                <?= e(__t('Auswahl leeren', 'Clear selection')) ?>
            </button>
        </p>
    </form>
</section>

<?php
$vShopCartJs = (int)(@filemtime(__DIR__ . '/../assets/js/shop_cart.js') ?: 1);
$vGastroJs   = (int)(@filemtime(__DIR__ . '/../assets/js/gastronomie.js') ?: 1);
?>
<script src="assets/js/gastronomie.js?v=<?= $vGastroJs ?>" defer></script>
<script src="assets/js/shop_cart.js?v=<?= $vShopCartJs ?>" defer></script>
