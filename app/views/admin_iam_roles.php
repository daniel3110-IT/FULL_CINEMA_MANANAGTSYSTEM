<?php

/**
 * View: admin_iam_roles (Rev. 122, F-103) — LDAP role sync dashboard.
 * Variables: $iamAktiv, $iamFehler, $iamLetzter, $iamMapping, $iamDrift.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('LDAP Rollen-Sync (ou=roles ↔ RBAC)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>ldap</code>)</th>
                <td><?= $iamAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>Letzter Pull (read-only)</th>
                <td><?= $iamLetzter !== '' ? e($iamLetzter) : '—' ?></td></tr>
            <tr><th>Drift-Einträge</th><td><?= count($iamDrift) ?></td></tr>
        </tbody>
    </table>
    <?php if ($iamFehler !== '') : ?>
        <div class="ch-alert ch-alert--error" role="alert"><?= e($iamFehler) ?></div>
    <?php endif; ?>
    <?php if (!$iamAktiv) : ?>
        <div class="ch-alert" role="status">LDAP ist deaktiviert (Integration disabled) — Pull gesperrt.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_iam_roles')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="pull"
            <?= $iamAktiv ? '' : 'disabled' ?>>Read-only Pull (ou=roles)</button>
    </form>
    <p class="ch-text-muted">Dieser Pull liest ausschließlich — die Anwendung schreibt nie in LDAP.</p>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Rollen-Mapping</h2>
    <table class="ch-table">
        <thead><tr><th>Lokale Rolle (key)</th><th>Label</th><th>LDAP-Gruppe</th><th>Mitglieder</th></tr></thead>
        <tbody>
        <?php foreach ($iamMapping as $m) : ?>
            <tr>
                <td><code><?= e($m['key']) ?></code></td>
                <td><?= e($m['label']) ?></td>
                <td><?= $m['in_ldap'] ? '✅ vorhanden' : '⛔ fehlt' ?></td>
                <td><?= (int)$m['mitglieder'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Drift-Detection</h2>
    <?php if ($iamDrift === []) : ?>
        <p class="ch-text-muted">Kein Drift — LDAP-Gruppen und RBAC-Rollen sind synchron.</p>
    <?php else : ?>
        <ul>
            <?php foreach ($iamDrift as $d) : ?>
                <li><?= e($d) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
