<?php

/**
 * View: admin_receipts (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_receipts.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Belege / PDF-Vorschau', 'Admin Interface: Receipts / PDF preview')) ?></h1><?php
endif; ?>
<p class="ch-text-muted">
    <?= e(__t('Automatisch erzeugte Rechnungen und Buchungsbestätigungen (Rev. 24-Pipeline).', 'Automatically generated invoices and booking confirmations (Rev. 24 pipeline).')) ?>
    <strong><?= e(__t('PDF-Vorschau', 'PDF preview')) ?></strong>
    <?= e(__t(
        'zeigt exakt das Dokument, das per Mail versendet wurde — inline im Browser, nur für Admin-Interface-Rolle (abgesicherter Viewer).',
        'shows exactly the document that was sent by email — inline in the browser, admin role only (secured viewer).'
    )) ?>
</p>

<?php // Rev. 59 (T1.6): detail preview with inline layout controls (live print/PDF preview). ?>
<?php if ($vorschau !== null) : ?>
<section class="ch-card ch-mb" aria-labelledby="beleg-vorschau-titel">
    <div class="ch-panel-topbar">
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_receipts')) ?>">← <?= e(__t('Zurück zur Liste', 'Back to list')) ?></a>
    </div>
    <h2 class="ch-card__title" id="beleg-vorschau-titel"><?= e(__t('Beleg-Vorschau', 'Receipt preview')) ?>: <?= e($vorschau['RechnungsNummer']) ?></h2>
    <?php if ($layoutMeldung !== '') : ?>
        <div class="ch-alert ch-alert--success" role="status"><?= e($layoutMeldung) ?></div>
    <?php endif; ?>
    <div class="ch-preview-layout">
        <form class="ch-form ch-preview-controls" method="post"
              action="<?= e(seite('admin_receipts', ['vorschau' => (int)$vorschau['ID_Rechnung']])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="layout_speichern">
            <h3 class="ch-subsubtitle"><?= e(__t('Layout', 'Layout')) ?></h3>
            <label><input type="checkbox" name="logo" value="1" <?= !empty($layout['logo']) ? 'checked' : '' ?>>
                <?= e(__t('Logo anzeigen', 'Show logo')) ?></label>
            <div class="ch-field">
                <label class="ch-label" for="bl-kopf"><?= e(__t('Kopfzeile', 'Header line')) ?></label>
                <input class="ch-input" id="bl-kopf" name="kopfzeile" maxlength="80" value="<?= e($layout['kopfzeile']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="bl-fuss"><?= e(__t('Fußzeile', 'Footer line')) ?></label>
                <input class="ch-input" id="bl-fuss" name="fusszeile" maxlength="120" value="<?= e($layout['fusszeile']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="bl-groesse"><?= e(__t('Schriftgröße (px)', 'Font size (px)')) ?></label>
                <input class="ch-input" id="bl-groesse" name="schriftgroesse" type="number" min="9" max="18"
                       value="<?= (int)$layout['schriftgroesse'] ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="bl-rand"><?= e(__t('Rand (px)', 'Margin (px)')) ?></label>
                <input class="ch-input" id="bl-rand" name="rand" type="number" min="4" max="30"
                       value="<?= (int)$layout['rand'] ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="bl-breite"><?= e(__t('Papierbreite', 'Paper width')) ?></label>
                <select class="ch-input" id="bl-breite" name="breite">
                    <?php foreach (['58' => '58 mm', '80' => '80 mm', 'a4' => 'A4'] as $bWert => $bLabel) : ?>
                        <option value="<?= e($bWert) ?>" <?= $layout['breite'] === $bWert ? 'selected' : '' ?>><?= e($bLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Layout speichern', 'Save layout')) ?></button>
        </form>
        <div class="ch-preview-stage">
                        <div class="ch-preview-page"
                 style="font-size:<?= (int)$layout['schriftgroesse'] ?>px;padding:<?= (int)$layout['rand'] ?>px;max-width:<?= $layout['breite'] === 'a4' ? '210mm' : ((int)$layout['breite'] * 4) . 'mm' ?>;">
                <?php if (!empty($layout['logo'])) : ?><div class="ch-preview-logo">CINEHAUS</div><?php endif; ?>
                <?php if ($layout['kopfzeile'] !== '') : ?><h4><?= e($layout['kopfzeile']) ?></h4><?php endif; ?>
                <p><strong><?= e(__t('Rechnung', 'Invoice')) ?>:</strong> <?= e($vorschau['RechnungsNummer']) ?></p>
                <p><strong><?= e(__t('Datum', 'Date')) ?>:</strong> <?= e(date('d.m.Y', strtotime((string)$vorschau['Datum']))) ?></p>
                <p><strong><?= e(__t('Buchung', 'Booking')) ?>:</strong> <?= e($vorschau['BuchungsNummer'] ?? '–') ?></p>
                <p><strong><?= e(__t('Kunden-Nr.', 'Customer no.')) ?>:</strong> <?= e($vorschau['KundenNummer'] ?? '–') ?></p>
                <p><strong><?= e(__t('Brutto', 'Gross')) ?>:</strong> <?= number_format((float)$vorschau['BetragBrutto'], 2, ',', '.') ?> €</p>
                <p><strong>Status:</strong> <?= e($vorschau['Status']) ?></p>
                <?php if ($layout['fusszeile'] !== '') : ?>
                    <p class="ch-preview-footer"><?= e($layout['fusszeile']) ?></p>
                <?php endif; ?>
            </div>
            <div class="ch-preview-pages">
                <span class="ch-badge"><?= e(__t('Seite', 'Page')) ?> <?= (int)$vorschauSeite ?>/<?= (int)$vorschauSeiten ?></span>
                <?php if ($vorschauSeiten > 1) : ?>
                    <?php if ($vorschauSeite < $vorschauSeiten) : ?>
                        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_receipts', ['vorschau' => (int)$vorschau['ID_Rechnung'], 'seite_nr' => $vorschauSeite + 1])) ?>"><?= e(__t('Weitere Seiten ›', 'More pages ›')) ?></a>
                    <?php endif; ?>
                    <?php if ($vorschauSeite > 1) : ?>
                        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_receipts', ['vorschau' => (int)$vorschau['ID_Rechnung'], 'seite_nr' => $vorschauSeite - 1])) ?>">‹ <?= e(__t('Vorherige Seite', 'Previous page')) ?></a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($vorschau['PdfPfad'])) : ?>
                    <a class="ch-btn ch-btn--small ch-btn--primary" target="_blank" rel="noopener"
                       href="../receipt_preview.php?id=<?= (int)$vorschau['ID_Rechnung'] ?>#page=<?= (int)$vorschauSeite ?>">
                        <?= icon('info') ?> <?= e(__t('PDF öffnen', 'Open PDF')) ?>
                    </a>
                <?php endif; ?>
            </div>
            <?php if (!empty($vorschau['PdfPfad'])) : ?>
                <iframe class="ch-preview-frame" title="<?= e(__t('PDF-Vorschau', 'PDF preview')) ?>"
                        src="../receipt_preview.php?id=<?= (int)$vorschau['ID_Rechnung'] ?>#page=<?= (int)$vorschauSeite ?>"
                        style="width:100%;min-height:480px;border:1px solid var(--ch-color-line);border-radius:var(--ch-radius-sm);"></iframe>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($rechnungen === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('ticket') ?></span>
        <span class="ch-empty__titel"><?= e(__t('Noch keine Belege vorhanden', 'No receipts yet')) ?></span>
        <span class="ch-empty__text">
            <?= e(__t('Sie entstehen bei Buchungen', 'They are created on bookings')) ?>
            (<?= e(__t('solange „Belege erzeugen“ aktiv ist', 'while “Generate receipts” is enabled')) ?>)
            <?= e(__t('oder per', 'or via')) ?> <code>cli/seed_sim_test_data.php</code>.
        </span>
    </div>
<?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Rechnungs-Nr.', 'Invoice no.')) ?></th><th><?= e(__t('Datum', 'Date')) ?></th>
                <th><?= e(__t('Buchung', 'Booking')) ?></th><th class="ch-hide-sm"><?= e(__t('Kunden-Nr.', 'Customer no.')) ?></th>
                <th><?= e(__t('Brutto', 'Gross')) ?></th><th>Status</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rechnungen as $re) : ?>
                <tr>
                    <td><a href="<?= e(seite('admin_receipts', ['vorschau' => (int)$re['ID_Rechnung']])) ?>"><code><?= e($re['RechnungsNummer']) ?></code></a></td>
                    <td><?= e(date('d.m.Y', strtotime((string)$re['Datum']))) ?></td>
                    <td><?= e($re['BuchungsNummer'] ?? '–') ?></td>
                    <td class="ch-hide-sm"><?= e($re['KundenNummer'] ?? '–') ?></td>
                    <td><?= number_format((float)$re['BetragBrutto'], 2, ',', '.') ?> €</td>
                    <td><span class="ch-badge"><?= e($re['Status']) ?></span></td>
                    <td class="ch-table__aktionen">
                        <?php if (!empty($re['PdfPfad'])) : ?>
                            <a class="ch-btn ch-btn--small ch-btn--primary" target="_blank" rel="noopener"
                               href="../receipt_preview.php?id=<?= (int)$re['ID_Rechnung'] ?>">
                                <?= icon('info') ?> <?= e(__t('PDF-Vorschau', 'PDF preview')) ?>
                            </a>
                        <?php else : ?>
                            <span class="ch-text-muted"><?= e(__t('kein PDF (Schalter prüfen)', 'no PDF (check setting)')) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php // Rev. 69 (Slice 3): POS receipts (Kassensystem) with branded PDF links. ?>
<section class="ch-card ch-mb" aria-labelledby="belege-pos-titel">
    <h2 class="ch-card__title" id="belege-pos-titel">
        <?= e(__t('Kassensystem-Belege', 'POS receipts')) ?> (<?= count($posBelege) ?>)
    </h2>
    <?php if ($posBelege === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Kassen-Belege vorhanden.', 'No POS receipts yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Zeit', 'Time')) ?></th>
                    <th><?= e(__t('Bon-Nr.', 'Receipt no.')) ?></th>
                    <th><?= e(__t('Buchung', 'Booking')) ?></th>
                    <th><?= e(__t('Art', 'Type')) ?></th>
                    <th><?= e(__t('Zahlung', 'Payment')) ?></th>
                    <th><?= e(__t('Betrag', 'Amount')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($posBelege as $pb) : ?>
                    <tr>
                        <td><?= e(date('d.m.Y H:i', strtotime((string)$pb['Zeit']))) ?></td>
                        <td><code>#<?= (int)$pb['ID_KassenZahlung'] ?></code></td>
                        <td><?= e((string)($pb['BuchungsNummer'] ?? '–')) ?></td>
                        <td><?= e((string)$pb['Typ']) ?></td>
                        <td><?= e((string)$pb['Zahlungsart']) ?></td>
                        <td><?= number_format((float)$pb['Betrag'], 2, ',', '.') ?> €</td>
                        <td><span class="ch-badge"><?= e((string)$pb['Status']) ?></span></td>
                        <td class="ch-table__aktionen">
                            <a class="ch-btn ch-btn--small ch-btn--primary" target="_blank" rel="noopener"
                               href="../pos_bon_pdf.php?zahlung=<?= (int)$pb['ID_KassenZahlung'] ?>">
                                <?= e(__t('PDF öffnen', 'Open PDF')) ?>
                            </a>
                            <a class="ch-btn ch-btn--small"
                               href="../pos_bon_pdf.php?zahlung=<?= (int)$pb['ID_KassenZahlung'] ?>&dl=1">
                                <?= e(__t('Download', 'Download')) ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>