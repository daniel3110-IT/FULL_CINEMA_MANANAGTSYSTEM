<?php

/**
 * View: snacks (Rev. 88) — unified gastronomy catalog for "Snacks & Getränke".
 * Variables: $gastroKatalog + $gastroPills (app/controllers/snacks.php),
 * $snackThekeOffen (live counter status). The old "current week" empty-state
 * blocker is gone — the Dolibarr/DB catalog always renders when data exists.
 */

declare(strict_types=1);

?>
<section class="ch-hero ch-hero--split ch-glass ch-scope-lux" data-reveal>
    <div>
        <nav class="ch-breadcrumb" aria-label="<?= e(__t('Brotkrumen-Navigation', 'Breadcrumb')) ?>">
            <a href="<?= e(seite('home')) ?>"><?= e(__t('Home', 'Home')) ?></a>
            <span aria-hidden="true">›</span>
            <span><?= e(__t('Gastronomie', 'Gastronomy')) ?></span>
            <span aria-hidden="true">›</span>
            <span aria-current="page"><?= e(__t('Snacks & Getränke', 'Snacks & Drinks')) ?></span>
        </nav>
        <h1 class="ch-title"><?= e(__t('Snacks & Getränke', 'Snacks & Drinks')) ?></h1>
        <p class="ch-text-muted"><?= e(__t(
            'Popcorn, Nachos, Süßwaren und kalte Getränke — alle Preise inkl. MwSt.',
            'Popcorn, nachos, sweets and cold drinks — all prices incl. VAT.'
        )) ?></p>
        <p>
            <a class="ch-btn ch-btn--primary" href="<?= e(seite('combo')) ?>">
                <?= e(__t('Im Kombi-Builder hinzufügen', 'Add in the combo builder')) ?>
            </a>
            <a class="ch-btn" href="<?= e(seite('gastronomie')) ?>">
                <?= e(__t('Zum Restaurant', 'To the restaurant')) ?>
            </a>
        </p>
    </div>
    <div class="ch-hero__status">
        <span class="ch-badge <?= $snackThekeOffen ? 'ch-badge--lux' : '' ?>">
            <?= e($snackThekeOffen
                ? __t('Kino-Theke geöffnet', 'Cinema counter open')
                : __t('Kino-Theke geschlossen', 'Cinema counter closed')) ?>
        </span>
        <small class="ch-text-muted">
            <?= e(__t('Täglich zu allen Vorstellungen', 'Daily during all screenings')) ?>
        </small>
    </div>
</section>

<?php if (!hat_rolle('kunde')) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        Im <a href="<?= e(seite('login', ['redirect' => 'combo'])) ?>">Kombi-Builder</a> kombinieren
        angemeldete Nutzer Tickets, Sitze, Snacks und Gutscheine in einem Buchungsfluss.
    </div>
<?php endif; ?>

<section class="ch-stack ch-scope-lux" data-reveal aria-labelledby="snacks-catalog-title">
    <h2 class="ch-title" id="snacks-catalog-title"><?= icon('popcorn') ?> <?= e(__t('Sortiment', 'Range')) ?></h2>
    <?php require __DIR__ . '/gastro_catalog.php'; ?>
</section>

<p class="ch-text-muted">
    <?= icon('popcorn') ?> <?= e(__t(
        'Alle Artikel sind auch im Kombi-Builder direkt zur Buchung kombinierbar.',
        'All items can be combined directly in the combo builder.'
    )) ?>
    <a href="<?= e(seite('combo')) ?>"><?= e(__t('Kombi-Builder', 'Combo builder')) ?></a>
</p>
<?php $vGastroJs = (int)(@filemtime(__DIR__ . '/../assets/js/gastronomie.js') ?: 1); ?>
<script src="assets/js/gastronomie.js?v=<?= $vGastroJs ?>" defer></script>