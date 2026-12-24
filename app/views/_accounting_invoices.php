<?php

/**
 * Partial: Buchungen / Rechnungswesen — Rechnungen & Zahlungsstatus (Rev. 72 / Slice 6).
 * Invoice/receipt management: status filter, PDF preview link and the payment-status
 * workflow (offen → bezahlt → storniert; POST `rechnung_status` in admin_accounting).
 * Variables: $rechnungen (list), $rechnungStatusFilter (''|offen|bezahlt|storniert).
 */

declare(strict_types=1);
$reStatusLabels = [
    'offen' => __t('Offen', 'Open'),
    'bezahlt' => __t('Bezahlt', 'Paid'),
    'storniert' => __t('Storniert', 'Cancelled'),
];
?>
<details class="ch-card ch-mb" aria-labelledby="acct-rechnungen-titel">
    <?php // Rev. 80: collapsible accordion section. ?>
    <summary class="ch-card__title" id="acct-rechnungen-titel">
        <?= e(__t('Rechnungen & Zahlungsstatus', 'Invoices & payment status')) ?>
        (<?= count($rechnungen ?? []) ?>)
    </summary>
    <form class="ch-filterbar ch-mb" method="get" action="">
        <input type="hidden" name="seite" value="admin_accounting">
        <div class="ch-field">
            <label class="ch-label" for="acct-re-status"><?= e(__t('Rechnungsstatus', 'Invoice status')) ?></label>
            <select class="ch-input" id="acct-re-status" name="rechnung_status">
                <option value=""><?= e(__t('Alle', 'All')) ?></option>
                <?php foreach ($reStatusLabels as $rKey => $rLabel) : ?>
                    <option value="<?= e($rKey) ?>" <?= ($rechnungStatusFilter ?? '') === $rKey ? 'selected' : '' ?>>
                        <?= e($rLabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Filtern', 'Filter')) ?></button>
        <a class="ch-btn" href="<?= e(seite('admin_accounting')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
    </form>

    <?php if (($rechnungen ?? []) === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Rechnungen vorhanden.', 'No invoices yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Rechnung', 'Invoice')) ?></th>
                    <th><?= e(__t('Buchung', 'Booking')) ?></th>
                    <th><?= e(__t('Datum', 'Date')) ?></th>
                    <th><?= e(__t('Typ', 'Type')) ?></th>
                    <th><?= e(__t('Betrag', 'Amount')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Beleg', 'Document')) ?></th>
                    <th><?= e(__t('Zahlungsstatus setzen', 'Set payment status')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($rechnungen as $re) : ?>
                    <?php $reId = (int)$re['ID_Rechnung']; $reStatus = (string)$re['Status']; ?>
                    <tr>
                        <td><code><?= e((string)$re['RechnungsNummer']) ?></code></td>
                        <td><?= e((string)($re['BuchungsNummer'] ?? '–')) ?></td>
                        <td><?= e((string)$re['Datum']) ?></td>
                        <td><?= e((string)$re['Typ']) ?></td>
                        <td><?= number_format((float)$re['BetragBrutto'], 2, ',', '.') ?> €</td>
                        <td><span class="ch-badge"><?= e($reStatusLabels[$reStatus] ?? $reStatus) ?></span></td>
                        <td>
                            <?php if (!empty($re['PdfPfad'])) : ?>
                                <a class="ch-btn ch-btn--small" target="_blank" rel="noopener"
                                   href="../receipt_preview.php?id=<?= $reId ?>">PDF</a>
                            <?php else : ?>–<?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_accounting')) ?>"
                                  class="ch-stack-inline" style="margin:0;gap:.4rem;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="rechnung_status">
                                <input type="hidden" name="rechnung_id" value="<?= $reId ?>">
                                <label class="ch-visually-hidden" for="re-status-<?= $reId ?>">
                                    <?= e(__t('Neuer Status', 'New status')) ?>
                                </label>
                                <select class="ch-input" id="re-status-<?= $reId ?>" name="neuer_status">
                                    <?php foreach ($reStatusLabels as $rKey => $rLabel) : ?>
                                        <option value="<?= e($rKey) ?>"<?= $reStatus === $rKey ? ' selected' : '' ?>>
                                            <?= e($rLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="ch-btn ch-btn--small" type="submit">
                                    <?= e(__t('Setzen', 'Apply')) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>
