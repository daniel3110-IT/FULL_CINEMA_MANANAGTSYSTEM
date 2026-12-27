<?php

/**
 * Partial: "Mein Profil" modal — tab 2 "Persönliches & Rollen" (Rev. 102).
 * Sub-cards: Persönliche Daten · Rollen & Berechtigungen (permission badges).
 */

declare(strict_types=1);

$pmKey = 'rollen';
$pmName = trim((string)($profil['name'] ?? '')) !== ''
    ? (string)$profil['name'] : (string)($profil['email'] ?? '—');
$pmRolleLabel = match ((string)($profil['role'] ?? '')) {
    'mgmt'        => __t('Super Admin', 'Super Admin'),
    'mitarbeiter' => __t('Mitarbeiter', 'Employee'),
    default       => __t('Kunde', 'Customer'),
};
?>
<div class="ch-pmodal__pane<?= $pmActive === $pmKey ? ' is-active' : '' ?>"
     id="ch-pmodal-pane-<?= e($pmKey) ?>" data-pmodal-pane="<?= e($pmKey) ?>"
     role="tabpanel" aria-labelledby="ch-pmodal-tab-<?= e($pmKey) ?>">

    <?php mc_accordion_start('pm-daten', __t('Persönliche Daten', 'Personal data'), '', 'user', true); ?>
    <dl class="ch-kv">
        <dt><?= e(__t('Name', 'Name')) ?></dt>
        <dd><?= e($pmName) ?></dd>
        <dt><?= e(__t('E-Mail', 'E-mail')) ?></dt>
        <dd><?= e((string)($profil['email'] ?? '—')) ?></dd>
        <dt><?= e(__t('Rolle', 'Role')) ?></dt>
        <dd><?= e($pmRolleLabel) ?> <small class="ch-text-muted">(<?= e((string)($profil['role'] ?? '')) ?>)</small></dd>
        <dt><?= e(__t('Authentifizierung', 'Authentication')) ?></dt>
        <dd><?= $profilIstLdap ? 'OpenLDAP / Authentik SSO' : e(__t('Lokales Konto', 'Local account')) ?></dd>
        <dt><?= e(__t('Status', 'Status')) ?></dt>
        <dd>
            <span class="ch-badge ch-badge--<?= (int)($profil['is_active'] ?? 0) === 1 ? 'ok' : 'storniert' ?>">
                <?= (int)($profil['is_active'] ?? 0) === 1
                    ? e(__t('aktiv', 'active'))
                    : e(__t('inaktiv', 'inactive')) ?>
            </span>
        </dd>
        <dt><?= e(__t('Konto seit', 'Member since')) ?></dt>
        <dd><?= e((string)($profil['created_at'] ?? '—')) ?></dd>
    </dl>
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start(
        'pm-rechte',
        __t('Rollen & Berechtigungen', 'Roles & permissions'),
        count($profilRechte) . ' ' . __t('Rechte', 'permissions'),
        'shield',
        true
    ); ?>
    <?php if ($profilRollen !== []) : ?>
        <p class="ch-text-muted"><?= e(__t('Zugewiesene Rollen', 'Assigned roles')) ?>:</p>
        <p class="ch-stack-inline">
            <?php foreach ($profilRollen as $rolleKey) : ?>
                <span class="ch-badge"><?= e((string)$rolleKey) ?></span>
            <?php endforeach; ?>
        </p>
    <?php else : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine zusätzlichen Rollen zugewiesen.', 'No additional roles assigned.')) ?>
        </p>
    <?php endif; ?>
    <?php if ($profilVollzugriff) : ?>
        <p>
            <span class="ch-badge ch-badge--ok">
                <?= e(__t('Vollzugriff (Admin-Kurzschluss)', 'Full access (admin short-circuit)')) ?>
            </span>
        </p>
    <?php elseif ($profilRechte !== []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Effektive Berechtigungen (Rollen ∪ Abteilungen)',
            'Effective permissions (roles ∪ departments)'
        )) ?>:</p>
        <p class="ch-stack-inline">
            <?php foreach ($profilRechte as $recht) : ?>
                <span class="ch-badge"><?= e((string)$recht) ?></span>
            <?php endforeach; ?>
        </p>
    <?php else : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine Berechtigungen zugewiesen.', 'No permissions assigned.')) ?>
        </p>
    <?php endif; ?>
    <?php mc_accordion_end(); ?>
</div>
