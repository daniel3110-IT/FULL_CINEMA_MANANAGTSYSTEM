<?php

/**
 * Rev. 84 (S5b): environment banner for dev/simulation accounts (D6).
 * dev = blue, sim = amber; prod renders nothing. Included by header.php,
 * admin_panel_shell.php and the POS view.
 */

declare(strict_types=1);

$envModus = function_exists('record_mode') ? record_mode() : 'prod';
if ($envModus === 'prod') {
    return;
}
$envLabel = $envModus === 'sim'
    ? __t(
        'SIMULATIONSKONTO — Übungsbetrieb, keine echten Buchungen',
        'SIMULATION ACCOUNT — training mode, no real bookings'
    )
    : __t(
        'ENTWICKLERKONTO — Testdaten, keine echten Buchungen',
        'DEVELOPER ACCOUNT — test data, no real bookings'
    );
?>
<div class="ch-env-banner ch-env-banner--<?= e($envModus) ?>" role="status">
    <strong><?= e(strtoupper($envModus)) ?></strong> · <?= e($envLabel) ?>
</div>
