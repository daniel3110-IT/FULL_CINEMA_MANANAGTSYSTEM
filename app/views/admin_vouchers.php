<?php

/**
 * View: admin_vouchers (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_vouchers.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Gutscheine', 'Admin Interface: Vouchers')) ?></h1><?php
endif; ?>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div><?php
endforeach; ?>
<?php if ($neu !== null) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        Neuer Code: <strong class="ch-code"><?= e($neu['Code']) ?></strong>
        (<?= e($neu['Label']) ?>) – beim Kunden unter „Gutscheine“ einsehbar,
        falls er dem Konto zugeordnet wurde.
    </div>
<?php endif; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Neuen Gutschein generieren', 'Generate new voucher')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_vouchers')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="generieren">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="g-variante"><?= e(__t('Variante', 'Variant')) ?></label>
                <select class="ch-input" id="g-variante" name="variante" required>
                    <?php foreach (gutschein_varianten() as $i => $v) : ?>
                        <option value="<?= (int)$i ?>"><?= e($v['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="g-benutzer"><?= e(__t('Benutzerkonto (optional zuordnen)', 'User account (optional assignment)')) ?></label>
                <select class="ch-input" id="g-benutzer" name="id_benutzer">
                    <option value="0"><?= e(__t('– ohne –', '– none –')) ?></option>
                    <?php foreach ($benutzer as $b) : ?>
                        <option value="<?= (int)$b['ID_Benutzer'] ?>"><?= e($b['Email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('gift') ?><?= e(__t('Code generieren', 'Generate code')) ?></button>
        <p class="ch-text-muted">
            Der Code wird kryptografisch sicher erzeugt (random_int) und ist sofort einlösbar.
        </p>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Alle Gutscheine', 'All vouchers')) ?> (<?= count($gutscheine) ?>)</h2>
    <?php if ($gutscheine === []) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('gift') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Gutscheine vorhanden.', 'No vouchers yet.')) ?></span>
            <span class="ch-empty__text">
                <?= e(__t('Erzeuge oben den ersten Code.', 'Generate the first code above.')) ?>
            </span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Code</th><th><?= e(__t('Typ/Wert', 'Type/Value')) ?></th><th><?= e(__t('Inhaber', 'Owner')) ?></th><th>Status</th><th><?= e(__t('Eingelöst am', 'Redeemed on')) ?></th><th><?= e(__t('Reservierung', 'Reservation')) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($gutscheine as $g) : ?>
                    <tr>
                        <td><span class="ch-code"><?= e($g['Code']) ?></span></td>
                        <td><?= $g['Typ'] === 'prozent'
                                ? number_format((float)$g['Wert'], 0, ',', '.') . ' %'
                                : number_format((float)$g['Wert'], 2, ',', '.') . ' €' ?></td>
                        <td><?= ($g['BenutzerEmail'] ?? '') !== '' ? e($g['BenutzerEmail']) : '– (ohne Konto)' ?></td>
                        <td>
                            <?php
                            $statusKlasse = match ((string)$g['Status']) {
                                'offen'      => 'ok',
                                'eingeloest' => 'reserviert',
                                default      => 'storniert',
                            };
                            $statusText = match ((string)$g['Status']) {
                                'offen'      => __t('offen', 'open'),
                                'eingeloest' => __t('eingelöst', 'redeemed'),
                                default      => __t('gesperrt', 'locked'),
                            };
    ?>
                            <span class="ch-badge ch-badge--<?= $statusKlasse ?>"><?= $statusText ?></span>
                        </td>
                        <td><?= $g['EingeloestAm'] !== null
                                ? e(date('d.m.Y H:i', strtotime((string)$g['EingeloestAm'])))
                                : '–' ?></td>
                        <td><?= $g['ID_Reservierung'] !== null ? '#' . (int)$g['ID_Reservierung'] : '–' ?></td>
                        <td>
                            <?php if ((string)$g['Status'] !== 'eingeloest') : ?>
                                <form method="post" action="<?= e(seite('admin_vouchers')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="status_toggle">
                                    <input type="hidden" name="id_gutschein" value="<?= (int)$g['ID'] ?>">
                                    <button class="ch-btn ch-btn--small <?= (string)$g['Status'] === 'offen' ? 'ch-btn--danger' : 'ch-btn--primary' ?>"
                                            type="submit">
                                        <?= (string)$g['Status'] === 'offen' ? e(__t('Sperren', 'Lock')) : e(__t('Entsperren', 'Unlock')) ?>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="ch-text-muted">–</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>