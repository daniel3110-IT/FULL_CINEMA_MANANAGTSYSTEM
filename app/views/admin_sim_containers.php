<?php

/**
 * View: admin_sim_containers (Rev. 89) — Management Center subpage
 * "Simulation & Test Containers".
 * Variables: $simmatrix (simulator rows), $simAktiv, $simOk, $simFehler
 * from app/controllers/admin_sim_containers.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/service_urls.php'; // Rev. 90: env-portable URLs
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Simulation & Test-Container', 'Simulation & test containers')) ?></h1>
<?php endif; ?>

<?php if ($simOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($simOk) ?></div>
<?php endif; ?>
<?php if ($simFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $simFehler)) ?></div>
<?php endif; ?>

<section class="ch-card ch-mb" aria-labelledby="sim-title">
    <h2 class="ch-card__title" id="sim-title">
        <?= icon('menu') ?> <?= e(__t('Simulation & Test-Container', 'Simulation & test containers')) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Nur für Super-Admin / autorisierte Admin-Rollen (Recht containers.manage). '
            . 'Die Liste entspricht der Simulator-Matrix des CinemaControlSystem Centers; '
            . 'Start/Stopp der Container erfolgt über das CinemaControlSystem Center '
            . 'bzw. die ContainerControl-GUI.',
            'Restricted to super_admin / authorised admin roles (permission containers.manage). '
            . 'The list mirrors the simulator matrix of the CinemaControlSystem Center; '
            . 'starting/stopping containers runs through the CinemaControlSystem Center '
            . 'or the ContainerControl GUI.'
        )) ?>
    </p>

    <p class="ch-stack-inline">
        <a class="ch-btn ch-btn--primary ch-btn--small"
           href="<?= e(service_url('control_center')) ?>/" target="_blank" rel="noopener noreferrer">
            <?= e(__t('CinemaControlSystem Center öffnen', 'Open CinemaControlSystem Center')) ?>
        </a>
        <form method="post" action="<?= e(seite('admin_sim_containers')) ?>" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="sim_inspect">
                <?= e(__t('Status neu laden', 'Refresh status')) ?>
            </button>
        </form>
    </p>

    <?php if (!$simAktiv) : ?>
        <p class="ch-text-muted"><small>
            <?= e(__t(
                'Simulator-Flags sind aus (sim_cinema_control / sim_chaos_engine).',
                'Simulator flags are OFF (sim_cinema_control / sim_chaos_engine).'
            )) ?>
        </small></p>
    <?php endif; ?>

    <?php if ($simmatrix === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine Simulatoren registriert.', 'No simulators registered.')) ?>
        </p>
    <?php else : ?>
        <table class="sim-table">
            <thead>
            <tr>
                <th><?= e(__t('Container / Simulator', 'Container / simulator')) ?></th>
                <th><?= e(__t('Gruppe', 'Group')) ?></th>
                <th>Port</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($simmatrix as $row) : ?>
                <tr>
                    <td><?= e((string)($row['name'] ?? '')) ?></td>
                    <td><?= e((string)($row['group'] ?? '')) ?></td>
                    <td><?= e((string)($row['port'] ?? '')) ?></td>
                    <td>
                        <?php if (($row['url'] ?? '') !== '') : ?>
                            <a class="ch-btn ch-btn--small" href="<?= e((string)$row['url']) ?>"
                               target="_blank" rel="noopener noreferrer">
                                <?= e(__t('Inspizieren', 'Inspect')) ?>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
