<?php

/**
 * Partial: POS receipts & transactions modal (Rev. 69 / Slice 1).
 * Variables: $letzteTransaktionen (list), $belegDetails (map ID_Reservierung => film/sitze/snacks).
 */

declare(strict_types=1);
?>
<!-- Receipts & transactions modal -->
<div class="ch-modal" id="pos-belege-modal" hidden role="dialog" aria-modal="true" aria-labelledby="pos-belege-titel">
    <div class="ch-modal__dialog ch-pos-belege">
        <h2 class="ch-card__title" id="pos-belege-titel"><?= e(__t('Belege & Transaktionen', 'Receipts & transactions')) ?></h2>
        <?php if ($letzteTransaktionen === []) : ?>
            <p class="ch-pos-sub"><?= e(__t('Noch keine Transaktionen.', 'No transactions yet.')) ?></p>
        <?php else : ?>
            <div style="overflow-x:auto;">
                <table class="ch-pos-table">
                    <thead><tr>
                        <th><?= e(__t('Zeit', 'Time')) ?></th><th><?= e(__t('Buchung', 'Booking')) ?></th>
                        <th><?= e(__t('Art', 'Type')) ?></th><th><?= e(__t('Zahlungsart', 'Payment')) ?></th>
                        <th><?= e(__t('Betrag', 'Amount')) ?></th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($letzteTransaktionen as $tr) : ?>
                        <?php $det = $belegDetails[(int)($tr['ID_Reservierung'] ?? 0)] ?? []; ?>
                        <tr>
                            <td class="ch-pos-belege__zeit"><?= e(date('d.m.Y H:i', strtotime((string)$tr['ErstelltAm']))) ?></td>
                            <td class="ch-pos-belege__buchung"><?= e($tr['BuchungsNummer'] ?? '–') ?></td>
                            <td class="ch-pos-belege__art"><?= e((string)$tr['Typ']) ?></td>
                            <td class="ch-pos-belege__zahlung">
                                <?= e((string)$tr['Zahlungsart']) ?>
                                <?php if ((string)$tr['Zahlungsart'] === 'bar' && ($tr['Gegeben'] ?? null) !== null) : ?>
                                    <small class="ch-pos-belege__change"><?= e(__t('Gegeben', 'Tendered')) ?>: <?= number_format((float)$tr['Gegeben'], 2, ',', '.') ?> €
                                    · <?= e(__t('Rückgeld', 'Change')) ?>: <?= number_format((float)($tr['Rueckgeld'] ?? 0), 2, ',', '.') ?> €</small>
                                <?php endif; ?>
                            </td>
                            <td class="ch-pos-belege__betrag"><?= number_format((float)$tr['BetragBrutto'], 2, ',', '.') ?> €</td>
                            <td style="white-space:nowrap;">
                                <a class="ch-pos-btn ch-pos-btn--small" href="<?= e(seite('admin_pos_bon', ['zahlung' => (int)$tr['ID_KassenZahlung']])) ?>"><?= e(__t('Bon', 'Receipt')) ?></a>
                                <?php // Rev. 69 (Slice 3): branded PDF receipt preview (new tab). ?>
                                <a class="ch-pos-btn ch-pos-btn--small" target="_blank" rel="noopener"
                                   href="../pos_bon_pdf.php?zahlung=<?= (int)$tr['ID_KassenZahlung'] ?>"><?= e(__t('PDF', 'PDF')) ?></a>
                            </td>
                        </tr>
                        <?php if ($det !== []) : ?>
                        <tr class="ch-pos-belege__detail">
                            <td colspan="6">
                                <?php $film = $det['film'] ?? null; ?>
                                <?php if (is_array($film) && !empty($film['Titel'])) : ?>
                                    <p class="ch-pos-belege__line">
                                        <strong><?= e((string)$film['Titel']) ?></strong>
                                        <?php if (!empty($film['Datum'])) : ?>
                                            · <?= e(date('d.m.Y', strtotime((string)$film['Datum']))) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($film['Uhrzeit'])) : ?>
                                            <?= e(substr((string)$film['Uhrzeit'], 0, 5)) ?> <?= e(__t('Uhr', 'h')) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($film['SaalName'])) : ?>
                                            · <?= e((string)$film['SaalName']) ?>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($det['sitze'])) : ?>
                                    <p class="ch-pos-belege__line">
                                        <?= e(__t('Sitze', 'Seats')) ?>: <?= e(implode(', ', array_map('strval', $det['sitze']))) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($det['snacks'])) : ?>
                                    <p class="ch-pos-belege__line">
                                        <?php
                                        $snackParts = [];
                                        foreach ($det['snacks'] as $sn) {
                                            $snackParts[] = (int)$sn['Anzahl'] . '× ' . (string)$sn['Name']
                                                . ' (' . number_format((float)$sn['Einzelpreis'], 2, ',', '.') . ' €)';
                                        }
                                        echo e(__t('Snacks', 'Snacks') . ': ' . implode(', ', $snackParts));
                                        ?>
                                    </p>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="ch-pos-zreport__actions">
            <button class="ch-pos-btn" type="button" data-pos-close-modal><?= e(__t('Schließen', 'Close')) ?></button>
        </div>
    </div>
</div>
