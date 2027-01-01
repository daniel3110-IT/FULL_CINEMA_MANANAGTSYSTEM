<?php
/** Rev. 85 admin_services: multi-instance hub list + orchestrator sync trigger. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
requireRecht('services.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/integration_orchestrator.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $res = integration_orchestrator_run('push');
    $msg = ($res['ok'] ?? false) ? __t('Synchronisation ausgeführt.', 'Sync executed.') : __t('Synchronisation fehlgeschlagen.', 'Sync failed.');
}
$instances = orchestrator_instances(null, false);
?>
<section class="ch-container ch-stack">
<h1 class="ch-title"><?= __t('Verbundene Dienste', 'Connected Services') ?></h1>
<?php if ($msg !== ''): ?><p class="ch-note"><?= e($msg) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?><button class="ch-btn ch-btn--primary" type="submit"><?= __t('Sync starten', 'Run sync') ?></button></form>
<table class="ch-table"><thead><tr><th><?= __t('Dienst', 'Service') ?></th><th><?= __t('Instanz', 'Instance') ?></th><th><?= __t('Betrieb', 'Deployment') ?></th><th><?= __t('Aktiv', 'Active') ?></th></tr></thead><tbody>
<?php foreach ($instances as $i): ?>
<tr><td><?= e((string)$i['service_type']) ?></td><td><?= e(i18n_sprache() === 'en' ? (string)$i['label_en'] : (string)$i['label_de']) ?></td><td><?= e((string)$i['deployment']) ?></td><td><?= ((int)$i['is_active'] === 1 ? '✓' : '–') ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
