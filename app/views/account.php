<?php

/**
 * View: account (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/account.php).
 * Rev. 80: tabbed interface — Profil (+ Zahlungsmethoden), Buchungen & Reservierungen,
 *          CINEHAUS-Mitgliederprogramm (kunde only), Mitarbeiterrabatte + Zeiterfassung
 *          (staff only, Tag/Woche/Monat/Jahr).
 */

declare(strict_types=1);

?>
<h1 class="ch-title">Mein Konto</h1>

<?php foreach ($fehler as $f) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php foreach ($erfolg as $f) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div>
<?php endforeach; ?>

<?php // Rev. 80: account tab navigation (role-filtered). ?>
<nav class="ch-tabs" aria-label="<?= e(__t('Konto-Bereich', 'Account area')) ?>">
    <a class="ch-tab <?= $tab === 'profil' ? 'ch-tab--active' : '' ?>"
       href="<?= e(seite('account') . '&tab=profil') ?>"><?= e(__t('Profil', 'Profile')) ?></a>
    <a class="ch-tab <?= $tab === 'buchungen' ? 'ch-tab--active' : '' ?>"
       href="<?= e(seite('account') . '&tab=buchungen') ?>"><?= e(__t(
           'Buchungen & Reservierungen',
           'Bookings & reservations'
       )) ?></a>
    <?php // Rev. 81: Gruppenkino lebt im Mein Konto (Tab) — sichtbar für alle angemeldeten Rollen. ?>
    <a class="ch-tab <?= $tab === 'gruppenkino' ? 'ch-tab--active' : '' ?>"
       href="<?= e(seite('account') . '&tab=gruppenkino') ?>"><?= e(__t(
           'Gruppenkino',
           'Group cinema'
       )) ?></a>
    <?php if ($showMembership) : ?>
        <a class="ch-tab <?= $tab === 'mitgliedschaft' ? 'ch-tab--active' : '' ?>"
           href="<?= e(seite('account') . '&tab=mitgliedschaft') ?>">CINEHAUS-Mitgliederprogramm</a>
    <?php endif; ?>
    <?php if ($showStaffPerks) : ?>
        <a class="ch-tab <?= $tab === 'rabatte' ? 'ch-tab--active' : '' ?>"
           href="<?= e(seite('account') . '&tab=rabatte') ?>"><?= e(__t(
               'Mitarbeiterrabatte',
               'Staff discounts'
           )) ?></a>
    <?php endif; ?>
    <?php if ($showTimeTracking) : ?>
        <a class="ch-tab <?= $tab === 'zeiterfassung' ? 'ch-tab--active' : '' ?>"
           href="<?= e(seite('account') . '&tab=zeiterfassung') ?>"><?= e(__t(
               'Zeiterfassung',
               'Time tracking'
           )) ?></a>
    <?php endif; ?>
</nav>

<?php // Rev. 80: tab content via partial (views/account/<tab>.php — member-center pattern). ?>
<?php require __DIR__ . '/account/' . $tab . '.php'; ?>
