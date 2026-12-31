<?php

/**
 * Rev. 108: View admin_sim_marketing — single unified simulation container.
 * @var array<string,mixed> $data
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Marketing-Simulation', 'Marketing Simulation'));
}
$ctx = $data['context'] ?? ['date' => date('Y-m-d'), 'location_id' => null];
$lobby = $data['lobby'] ?? ['schedule' => [], 'total_loop_sec' => 0];
$web = $data['web'] ?? ['slots' => []];
?>
<div class="ch-container ch-stack ch-mkt-sim-panel">
    <form method="get" class="ch-card" style="display:flex;gap:.5rem;align-items:end;flex-wrap:wrap">
        <input type="hidden" name="seite" value="admin_sim_marketing">
        <label><?= e(__t('Datum (Zeitreise)', 'Date (time travel)')) ?>
            <input class="ch-input" type="date" name="date" value="<?= e((string)$ctx['date']) ?>"></label>
        <label><?= e(__t('Standort-ID', 'Location ID')) ?>
            <input class="ch-input" type="number" name="location_id" value="<?= e((string)($ctx['location_id'] ?? '')) ?>"></label>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Anwenden', 'Apply')) ?></button>
    </form>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Lobby-Display', 'Lobby Display')) ?></h2>
        <?php if (($lobby['schedule'] ?? []) === []): ?>
            <p><?= e(__t('Keine aktiven Lobby-Anzeigen für dieses Datum.', 'No active lobby ads for this date.')) ?></p>
        <?php else: ?>
            <p><?= e(__t('Umlaufzeit', 'Loop time')) ?>: <?= (int)$lobby['total_loop_sec'] ?>s</p>
            <ol>
                <?php foreach ($lobby['schedule'] as $s): ?>
                    <li><?= e((string)$s['title']) ?> (<?= e((string)$s['type']) ?>) @<?= (int)$s['at_sec'] ?>s</li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Website-Slots (Desktop)', 'Website slots (desktop)')) ?></h2>
        <?php if (($web['slots'] ?? []) === []): ?>
            <p><?= e(__t('Keine aktiven Web-Anzeigen.', 'No active web ads.')) ?></p>
        <?php else: ?>
            <ul>
                <?php foreach ($web['slots'] as $s): ?>
                    <li><?= e((string)$s['title']) ?> &rarr; <?= e((string)$s['placement']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Weitere Kanäle', 'Other channels')) ?></h2>
        <p><?= e(__t('Social-, E-Mail-, WhatsApp- und Print-Simulationen werden auf den jeweiligen Seiten eingebettet.', 'Social, email, WhatsApp and print simulations are embedded on their respective pages.')) ?></p>
    </section>
</div>
