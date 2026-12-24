<?php

/**
 * View: member/receipts (Rev. 69 / Slice 3) — member's own invoices with PDF access.
 * Variables from app/controllers/member.php: $meineBelege.
 */

declare(strict_types=1);
?>
<h2 class="ch-subsubtitle"><?= e(__t('Meine Belege', 'My receipts')) ?></h2>

<?php if (($meineBelege ?? []) === []) : ?>
    <p class="ch-text-muted">
        <?= e(__t('Noch keine Belege vorhanden – Belege entstehen bei jeder Buchung.', 'No receipts yet – receipts are created with every booking.')) ?>
    </p>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Rechnungs-Nr.', 'Invoice no.')) ?></th>
                <th><?= e(__t('Datum', 'Date')) ?></th>
                <th><?= e(__t('Buchung', 'Booking')) ?></th>
                <th><?= e(__t('Brutto', 'Gross')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($meineBelege as $re) : ?>
                <tr>
                    <td><code><?= e((string)$re['RechnungsNummer']) ?></code></td>
                    <td><?= e(date('d.m.Y', strtotime((string)$re['Datum']))) ?></td>
                    <td><?= e((string)($re['BuchungsNummer'] ?? '–')) ?></td>
                    <td><?= number_format((float)$re['BetragBrutto'], 2, ',', '.') ?> €</td>
                    <td><span class="ch-badge"><?= e((string)$re['Status']) ?></span></td>
                    <td class="ch-table__aktionen">
                        <?php if (!empty($re['PdfPfad'])) : ?>
                            <a class="ch-btn ch-btn--small ch-btn--primary" target="_blank" rel="noopener"
                               href="../receipt_preview.php?id=<?= (int)$re['ID_Rechnung'] ?>">
                                <?= e(__t('PDF ansehen', 'View PDF')) ?>
                            </a>
                            <a class="ch-btn ch-btn--small"
                               href="../receipt_preview.php?id=<?= (int)$re['ID_Rechnung'] ?>&dl=1">
                                <?= e(__t('Download', 'Download')) ?>
                            </a>
                        <?php else : ?>
                            <span class="ch-text-muted"><?= e(__t('kein PDF', 'no PDF')) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
