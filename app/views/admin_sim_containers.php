<?php

/**
 * View: admin_sim_containers (Rev. 89) — Management Center subpage
 * "Simulation & Test Containers".
 * Variables: $simmatrix (simulator rows), $simAktiv, $simOk, $simFehler
 * from app/controllers/admin_sim_containers.php.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

require_once __DIR__ . '/../includes/service_urls.php'; // Rev. 90: env-portable URLs
require_once __DIR__ . '/../includes/ui_accordion.php'; // Rev. 102: accordion cards
?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Simulation & Test-Container', 'Simulation & test containers')) ?>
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
            . 'Start, Stopp und Restart laufen serverseitig über eine strikte Allowlist '
            . '(Simulator-Registry) und die feste Aktionsliste start|stop|restart — '
            . 'niemals über rohe Benutzereingaben.',
            'Restricted to super_admin / authorised admin roles (permission containers.manage). '
            . 'Start, stop and restart run server-side through a strict allowlist '
            . '(simulator registry) and the fixed action list start|stop|restart — '
            . 'never from raw user input.'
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

    <?php // Rev. 112: event budget hint — functions, not containers. ?>
    <p class="ch-text-muted">
        <?= e(__t(
            'Event-Budget pro Zyklus: maximal',
            'Event budget per cycle: max'
        )) ?> <strong><?= (int)($simMaxEvents ?? 10) ?></strong>
        <?= e(__t(
            'Simulations-Events (Funktionen). Ein Container kann mehrere Funktionen gleichzeitig simulieren.',
            'simulation events (functions). One container may simulate several functions simultaneously.'
        )) ?>
    </p>

    <?php if (!$simAktiv) : ?>
        <p class="ch-text-muted"><small>
            <?= e(__t(
                'Simulator-Flags sind aus (sim_cinema_control / sim_chaos_engine).',
                'Simulator flags are OFF (sim_cinema_control / sim_chaos_engine).'
            )) ?>
        </small></p>
    <?php endif; ?>

    <?php if (empty($simDockerOk)) : ?>
        <p class="ch-text-muted"><small>
            <?= e(__t(
                'Hinweis: Live-Status und Start/Stop benötigen die Docker-CLI auf dem Web-Host (Host-LAMP). '
                . 'Im Container-Stack kommt die Liste aus der ContainerControl-Registry (Simulation & Test) '
                . '— Aktionen und Live-Logs bitte über das Cinema ContainerControl auf dem Host ausführen.',
                'Note: live status and start/stop require the Docker CLI on the web host (host LAMP). '
                . 'In the container stack the list comes from the ContainerControl registry (simulation & test) '
                . '— run actions and live logs via the Cinema ContainerControl on the host.'
            )) ?>
        </small></p>
    <?php endif; ?>

    <?php if ($simAllowlist === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine Simulatoren registriert.', 'No simulators registered.')) ?>
        </p>
    <?php else : ?>
        <?php // Rev. 102 (Slice 5): one collapsible card per allowlisted container. ?>
        <div class="sim-grid" data-sim-grid>
            <?php foreach ($simAllowlist as $simKey => $simMeta) : ?>
                <?php
                $simSt = $simStatuses[$simKey] ?? [];
                $simBadge = (string)($simSt['badge'] ?? 'stopped');
                $simState = (string)($simSt['state'] ?? 'unknown');
                $simUptime = (string)($simSt['uptime'] ?? '');
                $simPorts = (string)($simSt['ports'] ?? '');
                $simRunning = $simState === 'running';
                $simBadgeText = match ($simBadge) {
                    'running'  => __t('Running', 'Running'),
                    'starting' => __t('Starting', 'Starting'),
                    'error'    => __t('Error', 'Error'),
                    default    => __t('Stopped', 'Stopped'),
                };
                ?>
                <details class="mc-acc ch-card sim-card" data-mc-acc="sim-<?= e($simKey) ?>">
                    <summary class="mc-acc__summary">
                        <span class="mc-acc__icon" aria-hidden="true"><?= icon('menu') ?></span>
                        <?php // Rev. 106d: friendly label from the ContainerControl registry. ?>
                        <span class="mc-acc__title"><?= e((string)($simMeta['label'] ?? $simKey)) ?></span>
                        <span class="sim-badge sim-badge--<?= e($simBadge) ?>"><?= e($simBadgeText) ?></span>
                        <?php if ($simMeta['port'] !== '') : ?>
                            <span class="mc-acc__badge">:<?= e($simMeta['port']) ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="mc-acc__body">
                        <dl class="ch-kv">
                            <dt><?= e(__t('Container', 'Container')) ?></dt>
                            <dd><code><?= e($simKey) ?></code></dd>
                            <?php // Rev. 112: bundle functions hosted by this container. ?>
                            <?php $simFns = is_array($simMeta['functions'] ?? null) ? $simMeta['functions'] : []; ?>
                            <?php if ($simFns !== []) : ?>
                                <dt><?= e(__t('Funktionen', 'Functions')) ?> (<?= count($simFns) ?>)</dt>
                                <dd>
                                    <?php foreach ($simFns as $fn) : ?>
                                        <code><?= e((string)$fn) ?></code>
                                    <?php endforeach; ?>
                                </dd>
                            <?php endif; ?>
                            <dt><?= e(__t('Status', 'Status')) ?></dt>
                            <dd>
                                <span class="sim-badge sim-badge--<?= e($simBadge) ?>"><?= e($simBadgeText) ?></span>
                                <small class="ch-text-muted"><?= e($simState) ?></small>
                            </dd>
                            <dt><?= e(__t('Port-Mapping', 'Port mapping')) ?></dt>
                            <dd><?= e($simPorts !== '' ? $simPorts : ($simMeta['port'] !== '' ? '127.0.0.1:' . $simMeta['port'] : '—')) ?></dd>
                            <dt><?= e(__t('Uptime', 'Uptime')) ?></dt>
                            <dd><?= e($simUptime !== '' ? $simUptime : '—') ?></dd>
                        </dl>
                        <form method="post" action="<?= e(seite('admin_sim_containers')) ?>" class="sim-actions">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="container_action">
                            <input type="hidden" name="container_key" value="<?= e($simKey) ?>">
                            <button class="ch-btn ch-btn--small" type="submit" name="container_action"
                                    value="start" <?= $simRunning ? 'disabled' : '' ?>>▶ Start</button>
                            <button class="ch-btn ch-btn--small" type="submit" name="container_action"
                                    value="stop" <?= !$simRunning ? 'disabled' : '' ?>>■ Stop</button>
                            <button class="ch-btn ch-btn--small" type="submit" name="container_action"
                                    value="restart" <?= !$simDockerOk ? 'disabled' : '' ?>>↻ Restart</button>
                            <button class="ch-btn ch-btn--small" type="button"
                                    data-sim-logs="<?= e($simKey) ?>" aria-expanded="false"
                                    data-url="<?= e(seite('admin_sim_containers') . '&api=logs&key=' . rawurlencode($simKey)) ?>">
                                <?= e(__t('Logs anzeigen', 'Show logs')) ?>
                            </button>
                        </form>
                        <div class="sim-logs" data-sim-logs-panel="<?= e($simKey) ?>" hidden>
                            <div class="sim-logs__bar">
                                <label class="sim-logs__ctl">
                                    <?= e(__t('Zeilen', 'Lines')) ?>:
                                    <select data-sim-lines>
                                        <option value="50">50</option>
                                        <option value="200">200</option>
                                        <option value="0"><?= e(__t('Alle', 'All')) ?></option>
                                    </select>
                                </label>
                                <button type="button" class="ch-btn ch-btn--small" data-sim-refresh>
                                    ↻ <?= e(__t('Aktualisieren', 'Refresh')) ?>
                                </button>
                                <label class="sim-logs__ctl">
                                    <input type="checkbox" data-sim-auto> <?= e(__t('Auto-Refresh', 'Auto-refresh')) ?>
                                </label>
                                <label class="sim-logs__ctl">
                                    <input type="checkbox" data-sim-scroll checked> <?= e(__t('Auto-Scroll', 'Auto-scroll')) ?>
                                </label>
                                <button type="button" class="ch-btn ch-btn--small" data-sim-copy>
                                    ⧉ <?= e(__t('Kopieren', 'Copy')) ?>
                                </button>
                            </div>
                            <pre class="sim-logs__pre" data-sim-logs-pre><?= e(__t('Logs werden geladen …', 'Loading logs …')) ?></pre>
                        </div>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
