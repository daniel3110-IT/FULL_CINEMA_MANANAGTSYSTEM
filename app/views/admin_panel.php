<?php

/**
 * View: admin_panel (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_panel.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) : ?>
<div class="ch-panel-topbar">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('home')) ?>"><?= e(__t('← Zur Website', '← Back to site')) ?></a>
</div>
<header class="ch-panel-header">
    <nav class="ch-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(seite('admin_panel')) ?>"><?= e(__t('Admin-Interface', 'Admin Interface')) ?></a>
        <span aria-hidden="true">›</span>
        <span aria-current="page"><?= e(__t('Übersicht', 'Overview')) ?></span>
    </nav>
    <h1 class="ch-title"><?= e(__t('Admin-Interface', 'Admin Interface')) ?></h1>
    <p class="ch-panel-header__kontext">
        <?= e(__t(
            'Alle Admin-Interface-Funktionen zentral an einem Ort: links die gruppierte Navigation, '
            . 'rechts Schnellsuche und Schnellzugriffe. Kennzahlen und Statistiken stehen im '
            . 'Management-Interface, der Vorführ-Zeitplan unter Programmierung.',
            'All Admin Interface functions in one central place: grouped navigation on the left, '
            . 'quick search and quick links on the right. Key figures and statistics live in the '
            . 'Management Interface, the screening schedule under Programming.'
        )) ?>
    </p>
</header>
<?php endif; ?>

<div class="ch-panel-layout">
    <!-- Linke Spalte: persistente Link-Navigation (Rev. 73: Gruppen einklappbar, Default eingeklappt) -->
    <nav class="ch-panel-nav ch-card" aria-label="<?= e(__t('Admin-Interface-Navigation', 'Admin Interface navigation')) ?>">
        <?php $apGruppeNr = 0; foreach ($adminGruppen as $gruppe => $einträge) : ?>
            <details class="ch-panel-group" data-nav-group="ap-<?= $apGruppeNr ?>">
                <summary class="ch-panel-nav__gruppe"><?= e($gruppe) ?></summary>
                <ul>
                <?php foreach ($einträge as $seiteKey => [$label, $ico]) : ?>
                    <?php
                    $navKlasse = 'ch-panel-nav__link' . ($seiteKey === ($aktiv ?? 'admin_panel') ? ' is-active' : '');
                    // Rev. 48.9: statistics/screening schedule live in the Management-Interface again –
                    // the sidebar links point to the dedicated pages (no dashboard anchors here).
                    $navHref = seite($seiteKey);
                    ?>
                    <li><a class="<?= $navKlasse ?>" href="<?= e($navHref) ?>"
                           <?= $seiteKey === ($aktiv ?? 'admin_panel') ? ' aria-current="page"' : '' ?>><?= icon($ico) ?> <?= e($label) ?></a></li>
                <?php endforeach; ?>
                </ul>
            </details>
        <?php $apGruppeNr++; endforeach; ?>
    </nav>

    <!-- Rechte Spalte: Suche + Schnellzugriffe -->
    <div class="ch-panel-content">
        <details class="ch-card ch-mb">
            <summary class="ch-card__title"><?= e(__t('Schnellsuche', 'Quick search')) ?></summary>
            <label class="ch-label" for="panel-suche"><?= e(__t('Funktion suchen', 'Search function')) ?></label>
            <input class="ch-input ch-input--search" id="panel-suche" type="search"
                   placeholder="<?= e(__t(
                       'Funktion suchen … (z. B. Filme, Buchungen, Vorführ-Zeitplan)',
                       'Search function … (e.g. films, bookings, screening schedule)'
                   )) ?>" autocomplete="off">
            <p class="ch-text-muted"><small><?= e(__t('Filtert die Navigationslinks links in Echtzeit.', 'Filters the navigation links on the left in real time.')) ?></small></p>
        </details>

        <details class="ch-card ch-mb">
            <summary class="ch-card__title"><?= e(__t('Schnellzugriff', 'Quick links')) ?></summary>
            <div class="ch-actionbar">
                <?php foreach ($schnellzugriff as $s) : ?>
                    <a class="ch-btn ch-btn--small" href="<?= e(seite($s['link'])) ?>"><?= icon($s['icon']) ?> <?= e($s['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </details>
    </div>
</div>

<script>
/* Rev. 25: minimal real-time filtering of the panel navigation (no libraries). */
(function () {
    var feld = document.getElementById('panel-suche');
    if (!feld) { return; }
    feld.addEventListener('input', function () {
        var begriff = feld.value.toLowerCase();
        document.querySelectorAll('.ch-panel-nav__link').forEach(function (link) {
            var treffer = link.textContent.toLowerCase().indexOf(begriff) !== -1;
            link.parentElement.hidden = !treffer;
        });
    });
})();
</script>