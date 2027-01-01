<?php

/**
 * View: admin_sso_telemetry (Rev. 122, F-106) — SSO telemetry monitor.
 * Variables: $ssoAktiv, $ssoStats, $ssoEvents, $ssoFallback, $ssoIdpLatencyMs.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('SSO Telemetrie (Authentik)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Flags <code>sso</code> + <code>authentik</code></th>
                <td><?= $ssoAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>IdP-Latenz (letzter Health-Probe)</th>
                <td><?= $ssoIdpLatencyMs !== null ? ((int)$ssoIdpLatencyMs . ' ms') : '— (IdP aus/inaktiv)' ?></td></tr>
        </tbody>
    </table>
    <?php if (!$ssoAktiv) : ?>
        <div class="ch-alert" role="status">
            SSO/Authentik ist deaktiviert (Integration disabled) — lokale Anmeldung bleibt aktiv.
        </div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Login-Erfolgsquote (7 Tage)</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Versuche gesamt</th><td><?= (int)$ssoStats['total'] ?></td></tr>
            <tr><th>Erfolgreich</th><td><?= (int)$ssoStats['success'] ?></td></tr>
            <tr><th>Fehlgeschlagen</th><td><?= (int)$ssoStats['failed'] ?></td></tr>
            <tr><th>Lokale Fallback-Logins (7 Tage)</th><td><?= (int)$ssoFallback ?></td></tr>
        </tbody>
    </table>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">SSO-Ereignisse (Audit)</h2>
    <?php if ($ssoEvents === []) : ?>
        <p class="ch-text-muted">Keine SSO-Ereignisse protokolliert.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Zeit</th><th>Aktion</th><th>Objekt</th><th>Detail</th></tr></thead>
                <tbody>
                <?php foreach ($ssoEvents as $ev) : ?>
                    <tr>
                        <td><?= e((string)$ev['created_at']) ?></td>
                        <td><?= e((string)$ev['action']) ?></td>
                        <td><?= e((string)($ev['object'] ?? '')) ?></td>
                        <td><?= e((string)($ev['detail'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
