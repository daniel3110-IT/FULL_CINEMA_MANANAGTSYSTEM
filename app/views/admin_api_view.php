<?php

/**
 * View: admin_api_view (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_api_view.php).
 * Rev. 58: full-height frame + expandable endpoint viewer. The endpoint list is
 * parsed read-only from app/api/docs/index.php ($endpunkte) — single source
 * of truth, no duplicated endpoint definitions.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

// Rev. 58: endpoint list from the interactive docs (read-only parsed).
$apiEndpunkte = [];
$docsDatei = __DIR__ . '/../api/docs/index.php';
$docsRoh = is_file($docsDatei) ? @file_get_contents($docsDatei) : false;
if (
    is_string($docsRoh)
    && preg_match_all("/'([a-z_]+)'\\s*=>\\s*\\['Beschreibung'\\s*=>\\s*'([^']+)'/", $docsRoh, $apiTreffer, PREG_SET_ORDER)
) {
    foreach ($apiTreffer as $t) {
        $apiEndpunkte[] = ['name' => (string)$t[1], 'beschreibung' => (string)$t[2]];
    }
}
?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: API-Ansicht (live)', 'Admin Interface: API view (live)')) ?><?php
endif; ?>
<p class="ch-text-muted"><small>
    <?= e(__t('Reine Ansicht der interaktiven API-Dokumentation', 'Read-only view of the interactive API documentation')) ?> (<code>app/api/docs/</code>) –
    <?= e(__t(
        'alle Endpunkte, Parameter und Try-it. Wechseln Sie hier zwischen Portal und API-Ansicht hin und her.',
        'all endpoints, parameters and try-it. Switch back and forth between the portal and the API view here.'
    )) ?>
</small></p>

<div class="ch-actionbar">
    <a class="ch-btn ch-btn--primary" href="api/docs/index.php" target="_blank" rel="noopener"><?= icon('info') ?> <?= e(__t('In neuem Tab öffnen', 'Open in new tab')) ?></a>
    <a class="ch-btn" href="<?= e(seite('admin_api')) ?>"><?= icon('ticket') ?> <?= e(__t('API & Sync (Einstellungen)', 'API & Sync (settings)')) ?></a>
    <a class="ch-btn" href="<?= e(seite('admin_panel')) ?>"><?= icon('menu') ?> <?= e(__t('Admin-Interface', 'Admin Interface')) ?></a>
    <a class="ch-btn" href="<?= e(seite('management')) ?>"><?= icon('users') ?> <?= e(__t('Management-Interface', 'Management Interface')) ?></a>
</div>

<?php
// Rev. 66 (Slice 6): API status overview — documentation, spec, auth badges.
$apiDokuVorhanden  = is_file(__DIR__ . '/../api/docs/index.php');
$apiSpecVorhanden  = is_file(__DIR__ . '/../api/openapi.yaml')
    || is_file(__DIR__ . '/../../docs/05_openapi/cinehaus-api-v2.yaml');
?>
<section class="ch-card ch-mb" aria-labelledby="api-status-titel">
    <h2 class="ch-card__title" id="api-status-titel"><?= e(__t('API-Status', 'API status')) ?></h2>
    <div class="ch-stack-inline">
        <span class="ch-badge ch-badge--<?= $apiDokuVorhanden ? 'ok' : 'storniert' ?>">
            <?= e(__t('Dokumentation', 'Documentation')) ?>: <?= $apiDokuVorhanden ? __t('verfügbar', 'available') : __t('fehlt', 'missing') ?>
        </span>
        <span class="ch-badge ch-badge--<?= $apiEndpunkte !== [] ? 'ok' : 'storniert' ?>">
            <?= count($apiEndpunkte) ?> <?= e(__t('Endpunkte erkannt', 'endpoints detected')) ?>
        </span>
        <span class="ch-badge ch-badge--<?= $apiSpecVorhanden ? 'ok' : 'storniert' ?>">
            OpenAPI-Spec: <?= $apiSpecVorhanden ? __t('vorhanden', 'present') : __t('fehlt', 'missing') ?>
        </span>
        <span class="ch-badge">GET · JSON</span>
        <span class="ch-badge"><?= e(__t('Auth: X-API-Token', 'Auth: X-API-Token')) ?></span>
    </div>
</section>

<?php if ($apiEndpunkte !== []) : ?>
<?php // Rev. 58 / Rev. 66 (Slice 6): expandable endpoint viewer — badges, monospace, full width. ?>
<section class="ch-card ch-mb" aria-labelledby="api-endpunkte-titel">
    <h2 class="ch-card__title" id="api-endpunkte-titel">
        <?= e(__t('Endpunkte', 'Endpoints')) ?> (<?= count($apiEndpunkte) ?>)
    </h2>
    <div class="ch-api-list">
        <?php foreach ($apiEndpunkte as $ep) : ?>
            <details class="ch-api-item">
                <summary>
                    <span class="ch-badge ch-badge--ok">GET</span>
                    <code>?endpunkt=<?= e($ep['name']) ?></code>
                    — <?= e($ep['beschreibung']) ?>
                </summary>
                <code class="ch-api-url">curl -H "X-API-Token: $KINO_API_TOKEN" "&lt;Basis-URL&gt;/api/index.php?endpunkt=<?= e($ep['name']) ?>"</code>
                <p class="ch-text-muted"><small>
                    <?= e(__t(
                        'Authentifizierung ausschließlich per X-API-Token-Header (kein ?token= mehr). Rate-Limit: 300 Anfragen/Minute.',
                        'Authentication via X-API-Token header only (no ?token= anymore). Rate limit: 300 requests/minute.'
                    )) ?>
                </small></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php // Rev. 58: full-height responsive frame (.ch-api-frame) instead of the cramped .ch-frame. ?>
<?php $frameTitel = e(__t(
    'Interaktive API-Dokumentation (CINEHAUS REST API v1)',
    'Interactive API documentation (CINEHAUS REST API v1)'
)); ?>
<iframe class="ch-api-frame" src="api/docs/index.php" title="<?= $frameTitel ?>"></iframe>

<p class="ch-text-muted"><small>
    <?= e(__t(
        'Falls der Browser das Einbetten blockiert (X-Frame-Options), nutzen Sie „In neuem Tab öffnen“.'
        . ' Maschinenlesbare Spezifikation:',
        'If the browser blocks embedding (X-Frame-Options), use “Open in new tab”.'
        . ' Machine-readable specification:'
    )) ?> <code>app/api/openapi.yaml</code>.
</small></p>