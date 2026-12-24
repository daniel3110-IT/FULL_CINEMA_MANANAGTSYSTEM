<?php

/**
 * View: admin_pos_bon — printable POS receipt (Rev. 60A).
 * Variables come from the controller (app/controllers/admin_pos_bon.php).
 */

declare(strict_types=1);
?>
<div class="ch-pos-wrap">
<div class="ch-pos-topbar ch-pos-noprint">
    <a class="ch-pos-btn" href="<?= e(seite('admin_pos')) ?>">← <?= e(__t('Zurück zum Kassensystem', 'Back to box office system')) ?></a>
    <a class="ch-pos-btn ch-pos-topbar__zurueck" href="<?= e(seite('management')) ?>">← <?= e(__t('Zurück zum Management-Interface', 'Back to Management Interface')) ?></a>
</div>

<?php if ($bon === null) : ?>
    <div class="ch-pos-alert ch-pos-alert--error" role="alert"><?= e(__t('Bon nicht gefunden.', 'Receipt not found.')) ?></div>
<?php else : ?>
    <div class="ch-pos-bon" id="pos-bon">
        <h1>CINEHAUS</h1>
        <p class="ch-pos-sub"><?= e(__t('Kassenbon', 'Register receipt')) ?> · <?= e(date('d.m.Y H:i', strtotime((string)$bon['Zeit']))) ?></p>
        <div class="ch-pos-bon__zeile"><span><?= e(__t('Bon-Nr.', 'Receipt no.')) ?></span><span>#<?= (int)$bon['ID_KassenZahlung'] ?></span></div>
        <?php if (!empty($bon['BuchungsNummer'])) : ?>
            <div class="ch-pos-bon__zeile"><span><?= e(__t('Buchung', 'Booking')) ?></span><span><?= e((string)$bon['BuchungsNummer']) ?></span></div>
        <?php endif; ?>
        <div class="ch-pos-bon__zeile"><span><?= e(__t('Art', 'Type')) ?></span><span><?= e((string)$bon['Typ']) ?></span></div>
        <div class="ch-pos-bon__zeile"><span><?= e(__t('Zahlungsart', 'Payment')) ?></span><span><?= $bon['Zahlungsart'] === 'bar' ? e(__t('Bar', 'Cash')) : e(__t('Karte', 'Card')) ?></span></div>
        <?php // Rev. 69 (Slice 3): itemized line items (film/seats/snacks) on the HTML receipt. ?>
        <?php if (is_array($bonDaten) && !empty($bonDaten['film']['Titel'])) : ?>
            <div class="ch-pos-bon__zeile"><span><?= e(__t('Film', 'Film')) ?></span><span><?= e((string)$bonDaten['film']['Titel']) ?></span></div>
        <?php endif; ?>
        <?php if (is_array($bonDaten) && !empty($bonDaten['sitze'])) : ?>
            <div class="ch-pos-bon__zeile"><span><?= e(__t('Sitze', 'Seats')) ?></span><span><?= e(implode(', ', array_map('strval', $bonDaten['sitze']))) ?></span></div>
        <?php endif; ?>
        <?php if (is_array($bonDaten)) : ?>
            <?php foreach ((array)$bonDaten['snacks'] as $sn) : ?>
                <div class="ch-pos-bon__zeile">
                    <span><?= (int)$sn['Anzahl'] ?>× <?= e((string)$sn['Name']) ?></span>
                    <span><?= number_format((int)$sn['Anzahl'] * (float)$sn['Einzelpreis'], 2, ',', '.') ?> €</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div class="ch-pos-bon__zeile ch-pos-bon__summe"><span><?= e(__t('Summe', 'Total')) ?></span><span><?= number_format((float)$bon['Betrag'], 2, ',', '.') ?> €</span></div>
        <?php if ($bon['Zahlungsart'] === 'bar') : ?>
            <div class="ch-pos-bon__zeile"><span><?= e(__t('Gegeben', 'Tendered')) ?></span><span><?= number_format((float)$bon['Gegeben'], 2, ',', '.') ?> €</span></div>
            <div class="ch-pos-bon__zeile"><span><?= e(__t('Rückgeld', 'Change')) ?></span><span><?= number_format((float)$bon['Rueckgeld'], 2, ',', '.') ?> €</span></div>
        <?php elseif (!empty($bon['TerminalRef'])) : ?>
            <div class="ch-pos-bon__zeile"><span><?= e(__t('Terminal-Ref.', 'Terminal ref.')) ?></span><span><?= e((string)$bon['TerminalRef']) ?></span></div>
        <?php endif; ?>
        <div class="ch-pos-bon__zeile"><span><?= e(__t('Status', 'Status')) ?></span><span><?= e((string)$bon['Status']) ?></span></div>
        <p class="ch-pos-sub"><?= e(__t('Vielen Dank für Ihren Besuch!', 'Thank you for your visit!')) ?></p>
    </div>
    <p class="ch-pos-noprint" style="text-align:center;margin-top:1rem;">
        <button class="ch-pos-btn ch-pos-btn--primary" type="button" onclick="window.print()"><?= e(__t('Bon drucken', 'Print receipt')) ?></button>
        <?php // Rev. 69 (Slice 3): branded PDF receipt — preview or download. ?>
        <a class="ch-pos-btn" target="_blank" rel="noopener"
           href="../pos_bon_pdf.php?zahlung=<?= (int)$bon['ID_KassenZahlung'] ?>"><?= e(__t('PDF ansehen', 'View PDF')) ?></a>
        <a class="ch-pos-btn" href="../pos_bon_pdf.php?zahlung=<?= (int)$bon['ID_KassenZahlung'] ?>&dl=1"><?= e(__t('PDF herunterladen', 'Download PDF')) ?></a>
    </p>
<?php endif; ?>
</div>
