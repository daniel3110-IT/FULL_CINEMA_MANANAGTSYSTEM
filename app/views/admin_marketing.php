<?php

/**
 * Rev. 108: View admin_marketing — marketing dashboard.
 * Rev. 124 (client order 2026-12-31): tabbed marketing hub — ONE view, tab-separated
 * areas: Übersicht · Kampagnen · Anzeigen · Social Media · E-Mail-Kampagnen · Messenger.
 * @var array<string,int> $stats
 * @var array<int,array<string,mixed>> $activity
 * @var array<int,array<string,mixed>> $upcoming
 * @var string $mktTab
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Marketing', 'Marketing'));
}
$mktTabNow = is_string($mktTab ?? null) ? $mktTab : 'overview';
$mktTabDefs = [
    'overview'  => __t('Übersicht', 'Overview'),
    'campaigns' => __t('Kampagnen', 'Campaigns'),
    'ads'       => __t('Anzeigen', 'Ads'),
    'social'    => __t('Social Media', 'Social Media'),
    'email'     => __t('E-Mail-Kampagnen', 'Email campaigns'),
    'messenger' => __t('Messenger', 'Messenger'),
];
$mktSubViews = [
    'campaigns' => 'admin_campaigns.php',
    'ads'       => 'admin_ads.php',
    'social'    => 'admin_social_posts.php',
    'email'     => 'admin_email_campaigns.php',
    'messenger' => 'admin_messenger.php',
];
?>
<div class="ch-container ch-stack">
    <nav class="ch-stack" style="display:flex;flex-wrap:wrap;gap:.5rem"
         aria-label="<?= e(__t('Marketing-Bereiche', 'Marketing areas')) ?>">
        <?php foreach ($mktTabDefs as $mkKey => $mkLabel): ?>
            <?php $mkActive = $mktTabNow === $mkKey; ?>
            <a class="ch-btn<?= $mkActive ? ' ch-btn--primary' : '' ?>"
               href="<?= e(seite('admin_marketing', ['tab' => $mkKey])) ?>"
               <?= $mkActive ? 'aria-current="page"' : '' ?>>
                <?= e($mkLabel) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<?php if ($mktTabNow !== 'overview' && isset($mktSubViews[$mktTabNow])): ?>
    <?php // Rev. 124: tab content re-uses the existing area view (own container). ?>
    <?php require __DIR__ . '/' . $mktSubViews[$mktTabNow]; ?>
<?php else: ?>
<div class="ch-container ch-stack">
    <div class="ch-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem">
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['campaigns_total'] ?? 0) ?></div>
            <div><?= e(__t('Kampagnen gesamt', 'Total campaigns')) ?></div></div>
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['active_campaigns'] ?? 0) ?></div>
            <div><?= e(__t('Aktiv', 'Active')) ?></div></div>
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['ads_total'] ?? 0) ?></div>
            <div><?= e(__t('Anzeigen', 'Ads')) ?></div></div>
        <div class="ch-card"><div class="ch-kpi"><?= (int)($stats['impressions_week'] ?? 0) ?></div>
            <div><?= e(__t('Impressionen (7 Tage)', 'Impressions (7d)')) ?></div></div>
    </div>

    <nav class="ch-stack" style="display:flex;flex-wrap:wrap;gap:.5rem">
        <a class="ch-btn" href="<?= e(seite('admin_promo_codes')) ?>"><?= e(__t('Promo-Codes', 'Promo Codes')) ?></a>
        <a class="ch-btn" href="<?= e(seite('admin_event_marketing')) ?>"><?= e(__t('Event-Marketing', 'Event Marketing')) ?></a>
        <a class="ch-btn" href="<?= e(seite('admin_template_editor')) ?>"><?= e(__t('Template-Editor', 'Template Editor')) ?></a>
        <a class="ch-btn ch-btn--primary" href="<?= e(seite('admin_sim_marketing')) ?>"><?= e(__t('Simulation', 'Simulation')) ?></a>
    </nav>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Letzte Aktivität', 'Recent activity')) ?></h2>
        <?php if ($activity === []): ?>
            <p><?= e(__t('Keine Aktivität.', 'No activity.')) ?></p>
        <?php else: ?>
            <table class="ch-table">
                <thead><tr><th><?= e(__t('Zeit', 'Time')) ?></th><th><?= e(__t('Aktion', 'Action')) ?></th><th><?= e(__t('Objekt', 'Object')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($activity as $row): ?>
                    <tr>
                        <td><?= e((string)($row['created_at'] ?? '')) ?></td>
                        <td><?= e((string)($row['action'] ?? '')) ?></td>
                        <td><?= e((string)($row['object'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
<?php
// Rev. 108: embedded single unified simulation container (marketing context).
require_once __DIR__ . '/../includes/marketing_simulation.php';
$sim = new MarketingSimulation();
$simData = [
    'lobby' => $sim->simulateLobbyPlayback(),
    'web' => $sim->simulateWebSlots('desktop'),
];
?>
<section class="ch-card ch-mkt-sim-panel">
    <h2 class="ch-subtitle"><?= e(__t('Marketing-Simulation', 'Marketing Simulation')) ?></h2>
    <p><?= e(__t('Lobby-Anzeigen im Umlauf', 'Lobby ads in rotation')) ?>:
        <?= (int)(count($simData['lobby']['schedule'] ?? [])) ?></p>
    <p><?= e(__t('Web-Slots', 'Web slots')) ?>: <?= (int)(count($simData['web']['slots'] ?? [])) ?></p>
</section>
<?php endif; ?>
