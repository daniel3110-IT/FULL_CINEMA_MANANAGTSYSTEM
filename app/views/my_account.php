<?php

/**
 * View: my_account (Rev. 89) — Management Center "Mein Konto" hub.
 * Variables from controllers/my_account.php: $essTabs, $essTab, $fehler,
 * $erfolg, $profil, $zeitOffen, $zeitSumme, $schichten, $antraege, $urlaub,
 * $meineRollen, $istLdapKonto.
 *
 * Modular tab architecture: each tab renders my_account/_tab_<key>.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/service_urls.php'; // Rev. 90: env-portable URLs
?>
<?php if (empty($inAdminShell)) : ?>
<div class="ch-panel-topbar">
    <a class="ch-btn ch-btn--small" href="<?= e(service_url('cinema_website')) ?>/">
        <?= __t('← Zurück zur Cinema Website', '← Back to Cinema Website') ?>
    </a>
</div>
<header class="ch-panel-header">
    <h1 class="ch-title"><?= e(__t('Mein Konto', 'My account')) ?></h1>
</header>
<?php endif; ?>

<?php if ($fehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $fehler)) ?></div>
<?php endif; ?>
<?php if ($erfolg !== []) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(implode(' ', array_filter($erfolg))) ?></div>
<?php endif; ?>

<nav class="ess-tabs" aria-label="<?= e(__t('Mein Konto Bereiche', 'My account sections')) ?>">
    <?php foreach ($essTabs as $tabKey => [$tabDe, $tabEn]) : ?>
        <a class="ess-tab<?= $tabKey === $essTab ? ' is-active' : '' ?>"
           href="<?= e(seite('my_account') . '&tab=' . rawurlencode((string)$tabKey)) ?>"
           <?= $tabKey === $essTab ? 'aria-current="page"' : '' ?>>
            <?= e(__t($tabDe, $tabEn)) ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php require __DIR__ . '/my_account/_tab_' . $essTab . '.php'; ?>
