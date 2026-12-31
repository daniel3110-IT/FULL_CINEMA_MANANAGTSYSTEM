<?php

/**
 * Partial: Admin-Interface → System → Belege (Firmendaten, Nummernkreise)
 * (extracted from admin_system.php – Phase II S2-005 split, keeps the
 * host view under the 350-line cap). Controller variables live in scope.
 */

declare(strict_types=1);
?>
<!-- ===== Rev. 24: Belege (Firmendaten, Nummernkreise, Schalter) ===== -->
<details class="ch-card ch-mb" id="sys-belege">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('edit') ?> <?= e(__t(
            'Belege – Rechnung & Buchungsbestätigung',
            'Receipts – invoice & booking confirmation'
        )) ?>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Firmendaten und Präfixe für automatisch erzeugte PDF-Belege (§14-UStG-Pflichtangaben)',
            'Company data and prefixes for automatically generated PDF receipts (mandatory details per §14 UStG)'
        )) ?>
        <?= e(__t(
            'sowie Bestätigungsmails. Generierte PDFs liegen unter',
            'and confirmation emails. Generated PDFs are stored under'
        )) ?> <code>app/receipts/</code>
        (gitignored). <?= e(__t(
            'Nummernkreise: Kunden',
            'Number ranges: customers'
        )) ?> <code>K-######</code>, <?= e(__t(
            'Buchung',
            'booking'
        )) ?>
        <code>B-JJJR-#####</code>, <?= e(__t(
            'Rechnung',
            'invoice'
        )) ?> <code>RE-JJJR-#####</code> <?= e(__t(
            '(jahresbezogen).',
            '(year-based).'
        )) ?>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_system')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="receipts_speichern">
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Firmenname', 'Company name')) ?></label>
                <input class="ch-input" name="firma_name" maxlength="100"
                       value="<?= e(konfiguration('firma_name', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Straße', 'Street')) ?></label>
                <input class="ch-input" name="firma_strasse" maxlength="100"
                       value="<?= e(konfiguration('firma_strasse', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('PLZ/Ort', 'Postcode/City')) ?></label>
                <input class="ch-input" name="firma_ort" maxlength="100"
                       value="<?= e(konfiguration('firma_ort', '')) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'USt-IdNr. (oder leer)',
                'VAT ID (or empty)'
            )) ?></label>
                <input class="ch-input" name="firma_ust_id" maxlength="100"
                       value="<?= e(konfiguration('firma_ust_id', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'Steuernummer (optional)',
                'Tax number (optional)'
            )) ?></label>
                <input class="ch-input" name="firma_steuernr" maxlength="100"
                       value="<?= e(konfiguration('firma_steuernr', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t(
                'IBAN (optional, Hinweis auf Beleg)',
                'IBAN (optional, note on receipt)'
            )) ?></label>
                <input class="ch-input" name="firma_konto_iban" maxlength="100"
                       value="<?= e(konfiguration('firma_konto_iban', '')) ?>"></div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Präfix Rechnung', 'Invoice prefix')) ?></label>
                <input class="ch-input" name="rechnung_prefix" maxlength="10"
                       value="<?= e(konfiguration('rechnung_prefix', 'RE')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Präfix Buchung', 'Booking prefix')) ?></label>
                <input class="ch-input" name="buchung_prefix" maxlength="10"
                       value="<?= e(konfiguration('buchung_prefix', 'B')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Präfix Kunde', 'Customer prefix')) ?></label>
                <input class="ch-input" name="kunden_prefix" maxlength="10"
                       value="<?= e(konfiguration('kunden_prefix', 'K')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('USt-Satz in %', 'VAT rate in %')) ?></label>
                <input class="ch-input" name="ust_satz_prozent" type="number" step="0.1" min="0" max="30"
                       value="<?= e(konfiguration('ust_satz_prozent', '19')) ?>"></div>
        </div>
        <p>
            <?php $chBelegMail = konfiguration('beleg_mail_aktiv', '1') === '1' ? 'checked' : ''; ?>
            <label><input type="checkbox" name="beleg_mail_aktiv" <?= $chBelegMail ?>>
                <?= e(__t(
                    'Bestätigungsmail nach Buchung senden',
                    'Send confirmation email after booking'
                )) ?></label><br>
            <?php $chBelegPdf = konfiguration('beleg_pdf_aktiv', '1') === '1' ? 'checked' : ''; ?>
            <label><input type="checkbox" name="beleg_pdf_aktiv" <?= $chBelegPdf ?>>
                <?= e(__t(
                    'PDF-Belege (Bestätigung + Rechnung) erzeugen',
                    'Generate PDF receipts (confirmation + invoice)'
                )) ?></label>
        </p>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t(
            'Belege speichern',
            'Save receipts'
        )) ?></button>
    </form>
</details>
