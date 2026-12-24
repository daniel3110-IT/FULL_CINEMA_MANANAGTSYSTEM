<?php

/**
 * View: member (Rev. 63) — member center shell with tab navigation.
 * Variables from app/controllers/member.php: $tab, $status, $meldung.
 */

declare(strict_types=1);

$tabLabels = [
    'club'      => 'CineClub',
    'pass'      => 'CinePass',
    'watchlist' => 'Merkliste',
    'journal'   => 'Journal',
    // Rev. 80: "Gruppenkino" tab removed — public route ?seite=gruppenkino instead.
    'profile'   => 'Profil',
    'receipts'  => 'Belege',
];
?>
<h1 class="ch-title">Mein CineClub</h1>

<?php if ($meldung !== null && $meldung !== '') : ?>
    <div class="ch-alert <?= $status === 'ok' ? 'ch-alert--success' : 'ch-alert--error' ?>"
         role="<?= $status === 'ok' ? 'status' : 'alert' ?>"><?= e($meldung) ?></div>
<?php endif; ?>

<nav aria-label="Mitgliederbereich"
     style="display:flex;gap:.5rem;flex-wrap:wrap;margin:.75rem 0 1rem;">
    <?php foreach ($tabLabels as $key => $label) : ?>
        <a class="ch-btn <?= $tab === $key ? 'ch-btn--primary' : '' ?>"
           href="<?= e(seite('member') . '&tab=' . $key) ?>"
           <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php require __DIR__ . '/member/' . $tab . '.php'; ?>
