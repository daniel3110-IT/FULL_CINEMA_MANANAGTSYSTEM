<?php
/**
 * Rev. 85 (S2): shared DE/EN language switcher partial.
 * Reused by the management shell and any surface without the public header toggle.
 * Relies on i18n.php (i18n_sprache, i18n_sprachlink, i18n_flagge).
 */
declare(strict_types=1);

$lcAktuell = function_exists('i18n_sprache') ? i18n_sprache() : 'de';
$lcZiel = $lcAktuell === 'de' ? 'en' : 'de';
$lcRoute = (string)($GLOBALS['CINEHAUS_SEITE'] ?? ($panelAktiv ?? 'home'));
?>
<div class="ch-lang-switcher" role="group" aria-label="<?= __t('Sprache wählen', 'Choose language') ?>">
    <a class="ch-btn ch-btn--small<?= $lcAktuell === 'de' ? ' is-active' : '' ?>"
       hreflang="de"
       href="<?= e(i18n_sprachlink('de', $lcRoute)) ?>">
        <?= i18n_flagge('de') ?> DE
    </a>
    <a class="ch-btn ch-btn--small<?= $lcAktuell === 'en' ? ' is-active' : '' ?>"
       hreflang="en"
       href="<?= e(i18n_sprachlink('en', $lcRoute)) ?>">
        <?= i18n_flagge('en') ?> EN
    </a>
</div>
