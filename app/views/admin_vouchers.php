<?php

/**
 * View: admin_vouchers (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_vouchers.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ui_accordion.php';
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)) : ?>
    <?= ch_page_header(__t('Admin-Interface: Gutscheine', 'Admin Interface: Vouchers')) ?>
<?php endif; ?>

<?= ch_page_feedback([], implode(' · ', $fehler), implode(' · ', $erfolg)) ?>
<?php if ($neu !== null) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        Neuer Code: <strong class="ch-code"><?= e($neu['code']) ?></strong>
        (<?= e($neu['label']) ?>) – beim Kunden unter „Gutscheine“ einsehbar,
        falls er dem Konto zugeordnet wurde.
    </div>
<?php endif; ?>

<!-- Rev. 95: collapsible accordion cards for the voucher generator and list. -->
<?php mc_accordion_start(
    'voucher-new',
    __t('Neuen Gutschein generieren', 'Generate new voucher'),
    __t('Neu', 'New'),
    'gift'
); ?>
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
                <label class="ch-label" for="g-anzahl"><?= e(__t('Anzahl (1–50)', 'Count (1–50)')) ?></label>
                <input class="ch-input" id="g-anzahl" type="number" name="anzahl" min="1" max="50" value="1">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="g-benutzer"><?= e(__t('Benutzerkonto (optional zuordnen)', 'User account (optional assignment)')) ?></label>
                <select class="ch-input" id="g-benutzer" name="id_benutzer">
                    <option value="0"><?= e(__t('– ohne –', '– none –')) ?></option>
                    <?php foreach ($benutzer as $b) : ?>
                        <option value="<?= (int)$b['member_id'] ?>"><?= e($b['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('gift') ?><?= e(__t('Code generieren', 'Generate code')) ?></button>
        <p class="ch-text-muted">
            Der Code wird kryptografisch sicher erzeugt (random_int) und ist sofort einlösbar.
        </p>
    </form>
<?php mc_accordion_end(); ?>

<?php mc_accordion_start(
    'voucher-list',
    __t('Alle Gutscheine', 'All vouchers'),
    count($gutscheine) . ' ' . __t('Gutscheine', 'vouchers'),
    'ticket'
); ?>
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
                        <td><span class="ch-code"><?= e($g['code']) ?></span></td>
                        <td><?= $g['type'] === 'prozent'
                                ? number_format((float)$g['value'], 0, ',', '.') . ' %'
                                : number_format((float)$g['value'], 2, ',', '.') . ' €' ?></td>
                        <td><?= ($g['BenutzerEmail'] ?? '') !== '' ? e($g['BenutzerEmail']) : '– (ohne Konto)' ?></td>
                        <td>
                            <?php
                            $statusKlasse = match ((string)$g['status']) {
                                'offen'      => 'ok',
                                'eingeloest' => 'reserviert',
                                default      => 'storniert',
                            };
                            $statusText = match ((string)$g['status']) {
                                'offen'      => __t('offen', 'open'),
                                'eingeloest' => __t('eingelöst', 'redeemed'),
                                default      => __t('gesperrt', 'locked'),
                            };
    ?>
                            <span class="ch-badge ch-badge--<?= $statusKlasse ?>"><?= $statusText ?></span>
                        </td>
                        <td><?= $g['redeemed_at'] !== null
                                ? e(date('d.m.Y H:i', strtotime((string)$g['redeemed_at'])))
                                : '–' ?></td>
                        <td><?= $g['reservation_id'] !== null ? '#' . (int)$g['reservation_id'] : '–' ?></td>
                        <td>
                            <?php if ((string)$g['status'] !== 'eingeloest') : ?>
                                <form method="post" action="<?= e(seite('admin_vouchers')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="status_toggle">
                                    <input type="hidden" name="id_gutschein" value="<?= (int)$g['id'] ?>">
                                    <button class="ch-btn ch-btn--small <?= (string)$g['status'] === 'offen' ? 'ch-btn--danger' : 'ch-btn--primary' ?>"
                                            type="submit">
                                        <?= (string)$g['status'] === 'offen' ? e(__t('Sperren', 'Lock')) : e(__t('Entsperren', 'Unlock')) ?>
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
<?php mc_accordion_end(); ?>