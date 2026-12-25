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
</header>

<?php if ($aktiverTab === 'operations') : ?>
    <?php require __DIR__ . '/cinema_control/_tab_operations.php'; ?>
<?php else : ?>
    <?php require __DIR__ . '/cinema_control/_tab_simdeck.php'; ?>
<?php endif; ?>

<script src="assets/js/cinema_control.js?v=71" defer></script>
