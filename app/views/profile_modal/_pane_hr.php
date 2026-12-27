<?php

/**
 * Partial: "Mein Profil" modal — tab 4 "HR, Vertrag & Vorteile" (Rev. 102).
 * Sub-cards: HR & Vertragsdaten · Gutscheine & Mitarbeiter-Rabatte.
 */

declare(strict_types=1);

$pmKey = 'hr';
?>
<div class="ch-pmodal__pane<?= $pmActive === $pmKey ? ' is-active' : '' ?>"
     id="ch-pmodal-pane-<?= e($pmKey) ?>" data-pmodal-pane="<?= e($pmKey) ?>"
     role="tabpanel" aria-labelledby="ch-pmodal-tab-<?= e($pmKey) ?>">

    <?php mc_accordion_start(
        'pm-hr',
        __t('HR & Vertragsdaten', 'HR & contract data'),
        $profilIstLdap ? 'OpenLDAP' : '',
        'key',
        true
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
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start(
        'pm-gutscheine',
        __t('Gutscheine & Mitarbeiter-Rabatte', 'Vouchers & staff discounts'),
        (string)count($profilGutscheine),
        'gift',
        true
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
</div>
