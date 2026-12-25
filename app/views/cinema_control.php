<?php

/**
 * View: cinema_control (Rev. 71) — standalone admin cinema operations room.
 * Variables are provided by the controller (app/controllers/cinema_control.php):
 * $hallen, $tabs, $aktiverTab. Rendered inside the standalone dark shell
 * (includes/header.php cinema_control branch – no public navigation/footer).
 */

declare(strict_types=1);

?>
<header class="ch-cc-head">
    <div class="ch-cc-head__brand">
        <h1 class="ch-cc-title"><?= e(__t('CinemaControlSystem Center', 'CinemaControlSystem Center')) ?></h1>
        <p class="ch-cc-sub"><?= e(__t(
            'Kontrollraum für Säle, Technik und Simulationen',
            'Control room for halls, hardware and simulators'
        )) ?></p>
    </div>
    <nav class="ch-cc-tabs" aria-label="<?= e(__t('Bereiche', 'Sections')) ?>">
        <?php foreach ($tabs as $tabKey => $tabLabel) : ?>
            <a class="ch-cc-tab<?= $tabKey === $aktiverTab ? ' is-active' : '' ?>"
               href="<?= e(seite('cinema_control') . '&tab=' . rawurlencode((string)$tabKey)) ?>"
               <?= $tabKey === $aktiverTab ? 'aria-current="page"' : '' ?>>
                <?= e($tabLabel) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php if (!empty($ccReadOnly)) : ?>
        <p class="ch-cc-readonly" role="status">
            <?= e(__t('Nur-Lese-Zugriff – Hardware-Steuerung deaktiviert', 'Read-only access – hardware controls disabled')) ?>
        </p>
    <?php endif; ?>
</header>

<?php // Rev. 97: quick grouped module switcher — same collapsible accordion style
      // as the Management Center sidebar groups (Start · Programmierung · Vertrieb). ?>
<details class="ch-panel-group ch-cc-modules" data-nav-group="cc-modules">
    <summary class="ch-panel-nav__gruppe"><?= e(__t('Module & Bereiche', 'Modules & sections')) ?></summary>
    <div class="ch-cc-modules__grid">
        <a class="ch-panel-nav__link" href="<?= e(seite('management')) ?>">
            <?= icon('menu') ?> <?= e(__t('Management Center', 'Management Center')) ?></a>
        <a class="ch-panel-nav__link" href="<?= e(seite('admin_schedule')) ?>">
            <?= icon('calendar') ?> <?= e(__t('Kinoplan & Zeitplan', 'Cinema schedule')) ?></a>
        <a class="ch-panel-nav__link" href="<?= e(seite('admin_statistics')) ?>">
            <?= icon('star') ?> <?= e(__t('Kennzahlen & Statistiken', 'Statistics')) ?></a>
        <a class="ch-panel-nav__link" href="<?= e(seite('admin_films')) ?>">
            <?= icon('film') ?> <?= e(__t('Filme', 'Films')) ?></a>
        <a class="ch-panel-nav__link" href="<?= e(seite('admin_pos')) ?>"
           target="_blank" rel="noopener noreferrer">
            <?= icon('ticket') ?> <?= e(__t('Kassensystem', 'Box office system')) ?></a>
        <a class="ch-panel-nav__link" href="<?= e(seite('admin_system')) ?>">
            <?= icon('menu') ?> <?= e(__t('System & Split-Stack', 'System & split-stack')) ?></a>
    </div>
</details>

<?php // Rev. 94: Auditorium quick-switch tabs (client-side filter, persists choice). ?>
<?php if ($aktiverTab === 'operations' && $hallen !== []) : ?>
<nav class="ch-cc-quick" aria-label="<?= e(__t('Saal schnell wechseln', 'Quick auditorium switch')) ?>">
    <button type="button" class="ch-cc-quick__tab is-active" data-cc-quick-hall="all">
        <?= e(__t('Alle', 'All')) ?>
    </button>
    <?php foreach ($hallen as $saalSchnell) : ?>
        <button type="button" class="ch-cc-quick__tab"
                data-cc-quick-hall="<?= (int)($saalSchnell['hall_id'] ?? 0) ?>">
            <?= e((string)($saalSchnell['name'] ?? '')) ?>
        </button>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if ($aktiverTab === 'operations') : ?>
    <?php require __DIR__ . '/cinema_control/_tab_operations.php'; ?>
<?php elseif ($aktiverTab === 'timeline') : ?>
    <?php require __DIR__ . '/cinema_control/_tab_timeline.php'; ?>
<?php elseif ($aktiverTab === 'dcpkdm') : ?>
    <?php require __DIR__ . '/cinema_control/_tab_dcp_kdm.php'; ?>
<?php else : ?>
    <?php require __DIR__ . '/cinema_control/_tab_simdeck.php'; ?>
<?php endif; ?>

<?php // Rev. 94: quick-switch filter + localStorage persistence (no libraries). ?>
<script>
(function () {
    var tabs = document.querySelectorAll('[data-cc-quick-hall]');
    var karten = document.querySelectorAll('.ch-cc-tile[data-hall]');
    if (!tabs.length || !karten.length) { return; }
    function setzen(wert) {
        tabs.forEach(function (t) {
            t.classList.toggle('is-active', t.getAttribute('data-cc-quick-hall') === wert);
        });
        karten.forEach(function (karte) {
            karte.hidden = !(wert === 'all' || karte.getAttribute('data-hall') === wert);
        });
        try { localStorage.setItem('ch_cc_quick_hall', wert); } catch (e) {}
    }
    tabs.forEach(function (t) {
        t.addEventListener('click', function () { setzen(t.getAttribute('data-cc-quick-hall')); });
    });
    try {
        var gemerkt = localStorage.getItem('ch_cc_quick_hall');
        if (gemerkt) { setzen(gemerkt); }
    } catch (e) {}
})();
</script>

<script src="assets/js/cinema_control.js?v=71" defer></script>
