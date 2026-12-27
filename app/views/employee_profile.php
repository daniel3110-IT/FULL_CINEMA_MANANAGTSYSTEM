<?php

/**
 * View: employee_profile (Rev. 101) — single merged "Mein Profil" page.
 *
 * "Mein Profil" and "Mein Konto" are ONE page: the employee self-service hub
 * (tabs from views/my_account.php: profile forms, time tracking, shift roster,
 * leave) plus the comprehensive overview accordion cards.
 *
 * Variables from controllers/employee_profile.php: $profil, $profilRollen,
 * $profilRechte, $profilVollzugriff, $profilGutscheine, $profilZeitSumme,
 * $profilZeitOffen, $profilZeitEintraege, $profilSchichten, $profilUrlaub,
 * $profilAntraege, $profilHr, $profilIstLdap, $profilIstEigenes (plus the
 * $essTabs/$essTab/$fehler/$erfolg values used by the self-service partial).
 *
 * Accordion cards (Rev. 95 mc_accordion_start/end) — the panel shell provides
 * the global Expand/Collapse all toolbar (mc_accordion.js).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ui_accordion.php';

$profilName = trim((string)($profil['name'] ?? '')) !== ''
    ? (string)$profil['name'] : (string)($profil['email'] ?? '—');
$profilRolleLabel = match ((string)($profil['role'] ?? '')) {
    'mgmt'        => __t('Super Admin', 'Super Admin'),
    'mitarbeiter' => __t('Mitarbeiter', 'Employee'),
    default       => __t('Kunde', 'Customer'),
};
$profilHrWert = static function (array $hr, string ...$keys): string {
    foreach ($keys as $key) {
        $wert = trim((string)($hr[$key] ?? ''));
        if ($wert !== '') {
            return $wert;
        }
    }
    return '—';
};
?>
<?php if (empty($inAdminShell)) : ?>
    <h1 class="ch-title"><?= e(__t('Mein Profil', 'My profile')) ?></h1>
<?php endif; ?>

<p class="ch-text-muted">
    <?= e(__t('Mitarbeiterprofil', 'Employee profile')) ?>:
    <strong><?= e($profilName) ?></strong>
    · <?= e($profilRolleLabel) ?>
    <?php if (!$profilIstEigenes) : ?>
        · <?= e(__t('Ansicht als Administrator', 'Administrator view')) ?>
    <?php endif; ?>
</p>

<?php /* 0) Mein Konto — self-service (Rev. 101: merged into this page) ------- */ ?>
<h2 class="ch-subtitle"><?= e(__t('Mein Konto — Self-Service', 'My account — self-service')) ?></h2>
<?php require __DIR__ . '/my_account.php'; ?>

<?php /* 1) Personal data ---------------------------------------------------- */ ?>
<?php mc_accordion_start('ep-daten', __t('Persönliche Daten', 'Personal data'), '', 'user', true); ?>
<dl class="ch-kv">
    <dt><?= e(__t('Name', 'Name')) ?></dt>
    <dd><?= e($profilName) ?></dd>
    <dt><?= e(__t('E-Mail', 'E-mail')) ?></dt>
    <dd><?= e((string)($profil['email'] ?? '—')) ?></dd>
    <dt><?= e(__t('Rolle', 'Role')) ?></dt>
    <dd><?= e($profilRolleLabel) ?>
        <small class="ch-text-muted">(<?= e((string)($profil['role'] ?? '')) ?>)</small></dd>
    <dt><?= e(__t('Authentifizierung', 'Authentication')) ?></dt>
    <dd><?= $profilIstLdap
        ? 'OpenLDAP / Authentik SSO'
        : e(__t('Lokales Konto', 'Local account')) ?></dd>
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

<?php /* 2) Roles & permissions ------------------------------------------------ */ ?>
<?php mc_accordion_start(
    'ep-rechte',
    __t('Rollen & Berechtigungen', 'Roles & permissions'),
    count($profilRechte) . ' ' . __t('Rechte', 'permissions'),
    'shield'
); ?>
<?php if ($profilRollen !== []) : ?>
    <p><?= e(__t('Zugewiesene Rollen', 'Assigned roles')) ?>:</p>
    <p>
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
    <p>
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

<?php /* 3) Vouchers & staff discounts ----------------------------------------- */ ?>
<?php mc_accordion_start(
    'ep-gutscheine',
    __t('Gutscheine & Mitarbeiter-Rabatte', 'Vouchers & staff discounts'),
    (string)count($profilGutscheine),
    'gift'
); ?>
<?php if ($profilGutscheine === []) : ?>
    <p class="ch-text-muted">
        <?= e(__t('Keine persönlichen Gutscheine hinterlegt.', 'No personal vouchers on file.')) ?>
    </p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead>
            <tr>
                <th><?= e(__t('Code', 'Code')) ?></th>
                <th><?= e(__t('Wert', 'Value')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Eingelöst am', 'Redeemed at')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($profilGutscheine as $gutschein) : ?>
                <tr>
                    <td><code><?= e((string)($gutschein['code'] ?? '')) ?></code></td>
                    <td>
                        <?php if ((string)($gutschein['type'] ?? '') === 'prozent') : ?>
                            <?= e(number_format((float)($gutschein['value'] ?? 0), 0, ',', '.')) ?> %
                        <?php else : ?>
                            <?= e(number_format((float)($gutschein['value'] ?? 0), 2, ',', '.')) ?>&nbsp;&euro;
                        <?php endif; ?>
                    </td>
                    <?php $gutscheinKlasse = (string)($gutschein['status'] ?? '') === 'offen'
                        ? 'ok' : 'storniert'; ?>
                    <td>
                        <span class="ch-badge ch-badge--<?= $gutscheinKlasse ?>">
                            <?= e((string)($gutschein['status'] ?? '')) ?>
                        </span>
                    </td>
                    <td><?= e((string)($gutschein['redeemed_at'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php mc_accordion_end(); ?>

<?php /* 4) Time entries & shift logs ------------------------------------------ */ ?>
<?php mc_accordion_start(
    'ep-zeit',
    __t('Zeiterfassung & Schichten', 'Time entries & shifts'),
    (string)count($profilZeitEintraege) . ' ' . __t('Einträge', 'entries'),
    'clock'
); ?>
<div class="ess-grid">
    <div class="ess-stat">
        <span><?= e(__t('Heute', 'Today')) ?></span>
        <span class="ess-stat__wert">
            <?= e(number_format((float)($profilZeitSumme['heute_stunden'] ?? 0), 2, ',', '.')) ?> h
        </span>
    </div>
    <div class="ess-stat">
        <span><?= e(__t('Dieser Monat', 'This month')) ?></span>
        <span class="ess-stat__wert">
            <?= e(number_format((float)($profilZeitSumme['monat_stunden'] ?? 0), 2, ',', '.')) ?> h
        </span>
    </div>
    <div class="ess-stat">
        <span><?= e(__t('Status', 'Status')) ?></span>
        <span class="ess-stat__wert">
            <?= $profilZeitOffen !== null
                ? e(__t('Eingestempelt', 'Clocked in'))
                : e(__t('Nicht eingestempelt', 'Not clocked in')) ?>
        </span>
    </div>
</div>
<h3 class="ch-subsubtitle"><?= e(__t('Letzte Zeiteinträge', 'Recent time entries')) ?></h3>
<?php if ($profilZeitEintraege === []) : ?>
    <p class="ch-text-muted"><?= e(__t('Keine Zeiteinträge vorhanden.', 'No time entries recorded.')) ?></p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Beginn', 'Start')) ?></th>
                <th><?= e(__t('Ende', 'End')) ?></th>
                <th><?= e(__t('Dauer', 'Duration')) ?></th>
                <th><?= e(__t('Projekt', 'Project')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($profilZeitEintraege as $eintrag) : ?>
                <tr>
                    <td><?= e((string)($eintrag['started_at'] ?? '—')) ?></td>
                    <td><?= e((string)($eintrag['ended_at'] ?? '—')) ?></td>
                    <td><?= e(number_format(time_tracking_net_hours($eintrag), 2, ',', '.')) ?> h</td>
                    <td><?= e((string)($eintrag['project'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<h3 class="ch-subsubtitle"><?= e(__t('Schichtprotokoll', 'Shift log')) ?></h3>
<?php if ($profilSchichten === []) : ?>
    <p class="ch-text-muted"><?= e(__t('Keine Schichten vorhanden.', 'No shifts recorded.')) ?></p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Beginn', 'Start')) ?></th>
                <th><?= e(__t('Ende', 'End')) ?></th>
                <th><?= e(__t('Bereich', 'Zone')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($profilSchichten as $schicht) : ?>
                <tr>
                    <td><?= e((string)($schicht['start_time'] ?? '—')) ?></td>
                    <td><?= e((string)($schicht['end_time'] ?? '—')) ?></td>
                    <td><?= e((string)($schicht['zone'] ?? '—')) ?></td>
                    <td><span class="ch-badge"><?= e((string)($schicht['status'] ?? '')) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php mc_accordion_end(); ?>

<?php /* 5) HR & contract metadata --------------------------------------------- */ ?>
<?php mc_accordion_start(
    'ep-hr',
    __t('HR & Vertragsdaten', 'HR & contract data'),
    $profilIstLdap ? 'OpenLDAP' : '',
    'key'
); ?>
<dl class="ch-kv">
    <dt><?= e(__t('Personalnummer', 'Employee number')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'employeenumber', 'chrefext')) ?></dd>
    <dt><?= e(__t('Abteilung', 'Department')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'departmentnumber')) ?></dd>
    <dt><?= e(__t('Position', 'Job title')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'title')) ?></dd>
    <dt><?= e(__t('Standort', 'Location')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'chstandort')) ?></dd>
    <dt><?= e(__t('Eintritt', 'Employment start')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'chemploymentstart')) ?></dd>
    <dt><?= e(__t('Austritt', 'Employment end')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'chemploymentend')) ?></dd>
    <dt><?= e(__t('Wochenstunden', 'Weekly hours')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'chweeklyhours')) ?></dd>
    <dt><?= e(__t('Stundenlohn', 'Hourly rate')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'chhourlyrate')) ?></dd>
    <dt><?= e(__t('Vorgesetzter', 'Manager')) ?></dt>
    <dd><?= e($profilHrWert($profilHr, 'manager')) ?></dd>
    <dt><?= e(__t('Dolibarr-Sync', 'Dolibarr sync')) ?></dt>
    <dd>
        <?= e($profilHrWert($profilHr, 'chsyncstatus')) ?>
        <?php if (trim((string)($profilHr['chdolibarruserid'] ?? '')) !== '') : ?>
            · ID <?= e((string)$profilHr['chdolibarruserid']) ?>
        <?php endif; ?>
    </dd>
    <dt><?= e(__t('Urlaub', 'Vacation')) ?></dt>
    <dd>
        <?= (int)($profilUrlaub['anspruch'] ?? 0) ?> <?= e(__t('Tage Anspruch', 'days entitlement')) ?>
        · <?= (int)($profilUrlaub['genommen'] ?? 0) ?> <?= e(__t('genommen', 'taken')) ?>
        · <?= (int)($profilUrlaub['rest'] ?? 0) ?> <?= e(__t('Rest', 'remaining')) ?>
    </dd>
</dl>
<?php if (!$profilIstLdap) : ?>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'HR-Stammdaten liegen für LDAP-Mitarbeiterkonten in OpenLDAP (ou=people) — '
            . 'lokale Konten haben keine Vertragsdaten.',
            'HR master data lives in OpenLDAP (ou=people) for LDAP employee accounts — '
            . 'local accounts carry no contract data.'
        )) ?>
    </small></p>
<?php endif; ?>
<h3 class="ch-subsubtitle"><?= e(__t('Letzte Urlaubsanträge', 'Recent leave requests')) ?></h3>
<?php if ($profilAntraege === []) : ?>
    <p class="ch-text-muted"><?= e(__t('Keine Anträge vorhanden.', 'No requests on file.')) ?></p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Art', 'Type')) ?></th>
                <th><?= e(__t('Von', 'From')) ?></th>
                <th><?= e(__t('Bis', 'To')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($profilAntraege as $antrag) : ?>
                <tr>
                    <td><?= e((string)($antrag['type'] ?? '')) ?></td>
                    <td><?= e((string)($antrag['date_from'] ?? '—')) ?></td>
                    <td><?= e((string)($antrag['date_to'] ?? '—')) ?></td>
                    <td><span class="ch-badge"><?= e((string)($antrag['status'] ?? '')) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php mc_accordion_end(); ?>


