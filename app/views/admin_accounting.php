<?php

/**
 * View: admin_accounting (Rev. 67 / WP3) — Buchungen / Rechnungswesen.
 * Relocated from the Kassensystem: Tagesabschluss + Kassenbuch (current session).
 * Variables from app/controllers/admin_accounting.php:
 * $fehler, $meldungen, $offeneSessions, $kassenbuch.
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Buchungen / Rechnungswesen', 'Bookings / Accounting')) ?></h1>
<?php endif; ?>

<?php foreach ($fehler as $f) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php foreach ($meldungen as $m) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($m) ?></div>
<?php endforeach; ?>

<!-- Rev. 68 (Slice 2): KPI summary cards -->
<section class="ch-grid--kpi ch-mb" aria-label="<?= e(__t('Kennzahlen', 'Key figures')) ?>">
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= number_format((float)$kpi['bar_summe'], 2, ',', '.') ?> €</span>
        <span class="ch-kpi__marke"><?= e(__t('Bar-Einnahmen', 'Cash revenue')) ?></span>
    </div>
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= number_format((float)$kpi['karte_summe'], 2, ',', '.') ?> €</span>
        <span class="ch-kpi__marke"><?= e(__t('EC / Karte-Einnahmen', 'Card revenue')) ?></span>
    </div>
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= (int)$kpi['tickets'] ?></span>
        <span class="ch-kpi__marke"><?= e(__t('Tickets verkauft', 'Tickets sold')) ?></span>
    </div>
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= (int)$kpi['offen'] ?> / <?= (int)$kpi['geschlossen'] ?></span>
        <span class="ch-kpi__marke"><?= e(__t('Sessions offen / abgeschlossen', 'Sessions open / closed')) ?></span>
    </div>
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= number_format((float)$kpi['differenz_summe'], 2, ',', '.') ?> €</span>
        <span class="ch-kpi__marke"><?= e(__t('Kassendifferenzen', 'Cash discrepancies')) ?> (<?= (int)$kpi['differenz_anzahl'] ?>)</span>
    </div>
</section>

<?php // Rev. 69 (Slice 5): membership revenue analytics + unified bookings (web guest/member + POS). ?>
<?php require __DIR__ . '/_accounting_members.php'; ?>
<?php require __DIR__ . '/_accounting_bookings.php'; ?>
<?php // Rev. 72 (Slice 6): invoices & payment-status workflow panel. ?>
<?php require __DIR__ . '/_accounting_invoices.php'; ?>
<?php // Rev. 73 (Slice 4): employee time logs + structured exports (CSV/JSON/DATEV-XML). ?>
<?php require __DIR__ . '/_accounting_timelogs.php'; ?>

<form class="ch-filterbar ch-mb" method="get" action="">
    <input type="hidden" name="seite" value="admin_accounting">
    <div class="ch-field">
        <label class="ch-label" for="acct-status"><?= e(__t('Status', 'Status')) ?></label>
        <select class="ch-input" id="acct-status" name="status">
            <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>><?= e(__t('Alle', 'All')) ?></option>
            <option value="offen" <?= $statusFilter === 'offen' ? 'selected' : '' ?>><?= e(__t('Offen', 'Open')) ?></option>
            <option value="geschlossen" <?= $statusFilter === 'geschlossen' ? 'selected' : '' ?>><?= e(__t('Abgeschlossen', 'Closed')) ?></option>
        </select>
    </div>
    <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Filtern', 'Filter')) ?></button>
    <a class="ch-btn" href="<?= e(seite('admin_accounting') . '&csv=1' . ($statusFilter !== '' ? '&status=' . rawurlencode($statusFilter) : '')) ?>">
        <?= e(__t('CSV exportieren', 'Export CSV')) ?>
    </a>
</form>

<details class="ch-card ch-mb" aria-labelledby="acct-abschluss-titel">
    <?php // Rev. 80: collapsible accordion section. ?>
    <summary class="ch-card__title" id="acct-abschluss-titel"><?= e(__t('Tagesabschluss', 'Daily closing')) ?></summary>
    <?php if ($offeneSessions === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine offene Kasse – kein Abschluss nötig.', 'No open register – nothing to close.')) ?>
        </p>
    <?php else : ?>
        <?php foreach ($offeneSessions as $ks) : ?>
            <?php $erwartet = (float)$ks['opening_balance'] + (float)$ks['bar_summe']; ?>
            <div class="ch-mb">
                <h3 class="ch-subsubtitle">
                    Session #<?= (int)$ks['pos_session_id'] ?>
                    · <?= e((string)($ks['BenutzerName'] ?? '–')) ?>
                    · <?= e(__t('Startbestand', 'Opening float')) ?>:
                    <?= number_format((float)$ks['opening_balance'], 2, ',', '.') ?> €
                </h3>
                <p class="ch-text-muted">
                    <?= e(__t('Bar', 'Cash')) ?>:
                    <strong><?= number_format((float)$ks['bar_summe'], 2, ',', '.') ?> €</strong>
                    (<?= (int)$ks['bar_anzahl'] ?>)
                    · <?= e(__t('Karte', 'Card')) ?>:
                    <strong><?= number_format((float)$ks['karte_summe'], 2, ',', '.') ?> €</strong>
                    (<?= (int)$ks['karte_anzahl'] ?>)
                </p>
                <p class="ch-text-muted">
                    <?= e(__t(
                        'Erwarteter Kassenbestand (Startbestand + Bar):',
                        'Expected cash drawer (opening float + cash):'
                    )) ?>
                    <strong><?= number_format($erwartet, 2, ',', '.') ?> €</strong>
                </p>
                <form method="post" action="<?= e(seite('admin_accounting')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="kasse_schliessen">
                    <input type="hidden" name="session_id" value="<?= (int)$ks['pos_session_id'] ?>">
                    <div class="ch-form-row ch-form-row--2">
                        <div class="ch-field">
                            <label class="ch-label" for="acct-ist-<?= (int)$ks['pos_session_id'] ?>">
                                <?= e(__t('Ist-Bestand gezählt (€, optional)', 'Counted cash (€, optional)')) ?>
                            </label>
                            <input class="ch-input" id="acct-ist-<?= (int)$ks['pos_session_id'] ?>"
                                   name="ist_bestand" type="number" step="0.01" min="0"
                                   placeholder="<?= e(number_format($erwartet, 2, '.', '')) ?>">
                        </div>
                        <div class="ch-field">
                            <label class="ch-label" for="acct-notiz-<?= (int)$ks['pos_session_id'] ?>">
                                <?= e(__t('Differenz-Notiz (optional)', 'Discrepancy note (optional)')) ?>
                            </label>
                            <input class="ch-input" id="acct-notiz-<?= (int)$ks['pos_session_id'] ?>"
                                   name="notiz" maxlength="255"
                                   placeholder="<?= e(__t('z. B. Wechselgeld geprüft', 'e.g. change counted')) ?>">
                        </div>
                    </div>
                    <button class="ch-btn ch-btn--primary" type="submit">
                        <?= e(__t(
                            'Tagesabschluss speichern & Kasse schließen',
                            'Save daily closing & close register'
                        )) ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</details>

<details class="ch-card" aria-labelledby="acct-buch-titel">
    <?php // Rev. 80: collapsible accordion section. ?>
    <summary class="ch-card__title" id="acct-buch-titel">
        <?= e(__t('Kassenbuch (aktuelle Session)', 'Cash book (current session)')) ?>
    </summary>
    <?php if ($kassenbuch === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Buchungen in dieser Session.', 'No entries in this session.')) ?></p>
    <?php else : ?>
        <div style="overflow-x:auto;">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Zeit', 'Time')) ?></th><th><?= e(__t('Zahlungsart', 'Payment')) ?></th>
                <th><?= e(__t('Betrag', 'Amount')) ?></th><th><?= e(__t('Rückgeld', 'Change')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($kassenbuch as $kbz) : ?>
                <tr>
                    <td><?= e(date('d.m.Y H:i', strtotime((string)$kbz['created_at']))) ?></td>
                    <td><?= e((string)$kbz['payment_method']) ?></td>
                    <td><?= number_format((float)$kbz['amount'], 2, ',', '.') ?> €</td>
                    <td>
                        <?= $kbz['change_returned'] !== null
                            ? number_format((float)$kbz['change_returned'], 2, ',', '.') . ' €'
                            : '–' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</details>

<!-- Rev. 68 (Slice 2): Kassensitzungen & Tagesabschlüsse -->
<details class="ch-card ch-mb" aria-labelledby="acct-sessions-titel">
    <?php // Rev. 80: collapsible accordion section. ?>
    <summary class="ch-card__title" id="acct-sessions-titel">
        <?= e(__t('Kassensitzungen & Tagesabschlüsse', 'POS sessions & daily closings')) ?>
    </summary>
    <?php if ($sessionZeilen === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Kassensitzungen vorhanden.', 'No POS sessions yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead>
                <tr>
                    <th>#</th>
                    <th><?= e(__t('Kassierer', 'Cashier')) ?></th>
                    <th><?= e(__t('Geöffnet', 'Opened')) ?></th>
                    <th><?= e(__t('Geschlossen', 'Closed')) ?></th>
                    <th><?= e(__t('Startbestand', 'Opening float')) ?></th>
                    <th><?= e(__t('Bar', 'Cash')) ?></th>
                    <th><?= e(__t('EC/Karte', 'Card')) ?></th>
                    <th><?= e(__t('Stornos', 'Cancellations')) ?></th>
                    <th><?= e(__t('Soll-Bestand', 'Expected')) ?></th>
                    <th><?= e(__t('Ist-Bestand', 'Actual')) ?></th>
                    <th><?= e(__t('Differenz', 'Difference')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Aktionen', 'Actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sessionZeilen as $zeile) : ?>
                    <?php
                    $s = $zeile['session'];
                    $u = $zeile['uebersicht'];
                    $sid = (int)$s['pos_session_id'];
                    $istOffen = (string)$s['status'] === 'offen';
                    ?>
                    <tr>
                        <td>#<?= $sid ?></td>
                        <td><?= e((string)($s['BenutzerName'] ?? '–')) ?></td>
                        <td><?= e(date('d.m.Y H:i', strtotime((string)$s['opened_at']))) ?></td>
                        <td><?= $s['closed_at'] !== null ? e(date('d.m.Y H:i', strtotime((string)$s['closed_at']))) : '–' ?></td>
                        <td><?= number_format((float)$u['startbestand'], 2, ',', '.') ?> €</td>
                        <td><?= number_format((float)$u['bar_summe'], 2, ',', '.') ?> €</td>
                        <td><?= number_format((float)$u['karte_summe'], 2, ',', '.') ?> €</td>
                        <td><?= number_format((float)$u['storno_summe'], 2, ',', '.') ?> € (<?= (int)$u['storno_anzahl'] ?>)</td>
                        <td><?= number_format((float)$u['soll_bestand'], 2, ',', '.') ?> €</td>
                        <td><?= $u['ist_bestand'] !== null ? number_format((float)$u['ist_bestand'], 2, ',', '.') . ' €' : '–' ?></td>
                        <td><?= $u['differenz'] !== null ? number_format((float)$u['differenz'], 2, ',', '.') . ' €' : '–' ?></td>
                        <td>
                            <span class="ch-badge <?= $istOffen ? 'ch-badge--reserviert' : 'ch-badge--abgeholt' ?>">
                                <?= e($istOffen ? __t('Offen', 'Open') : __t('Abgeschlossen', 'Closed')) ?>
                            </span>
                        </td>
                        <td>
                            <details>
                                <summary class="ch-btn ch-btn--small">
                                    <?= e(__t('Belege', 'Receipts')) ?> (<?= count($zeile['belege']) ?>)
                                </summary>
                                <?php if ($zeile['belege'] === []) : ?>
                                    <p class="ch-text-muted"><?= e(__t('Keine Belege in dieser Session.', 'No receipts in this session.')) ?></p>
                                <?php else : ?>
                                    <table class="ch-table">
                                        <thead><tr>
                                            <th><?= e(__t('Zeit', 'Time')) ?></th>
                                            <th><?= e(__t('Buchung', 'Booking')) ?></th>
                                            <th><?= e(__t('Art', 'Type')) ?></th>
                                            <th><?= e(__t('Zahlung', 'Payment')) ?></th>
                                            <th><?= e(__t('Betrag', 'Amount')) ?></th>
                                            <th></th>
                                        </tr></thead>
                                        <tbody>
                                        <?php foreach ($zeile['belege'] as $b) : ?>
                                            <tr>
                                                <td><?= e(date('d.m.Y H:i', strtotime((string)$b['created_at']))) ?></td>
                                                <td><?= e((string)($b['booking_number'] ?? '–')) ?></td>
                                                <td><?= e((string)$b['type']) ?></td>
                                                <td><?= e((string)$b['payment_method']) ?></td>
                                                <td><?= number_format((float)$b['gross_amount'], 2, ',', '.') ?> €</td>
                                                <td><a class="ch-btn ch-btn--small" href="<?= e(seite('admin_pos_bon', ['zahlung' => (int)$b['id']])) ?>"><?= e(__t('Bon', 'Receipt')) ?></a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </details>
                            <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_accounting') . '&zreport=' . $sid) ?>"><?= e(__t('Z-Report', 'Z-Report')) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>

<?php if ($zreportSession !== null && $zreportUebersicht !== null) : ?>
<!-- Rev. 68 (Slice 2): single-session Z-Report (printable) -->
<details class="ch-card ch-mb" id="zreport" aria-labelledby="acct-zreport-titel">
    <?php // Rev. 80: collapsible accordion section. ?>
    <summary class="ch-card__title" id="acct-zreport-titel">
        <?= e(__t('Z-Report', 'Z-Report')) ?> – Session #<?= (int)$zreportSession['pos_session_id'] ?>
    </summary>
    <p class="ch-text-muted">
        <?= e(__t('Kassierer', 'Cashier')) ?>: <?= e((string)($zreportSession['BenutzerName'] ?? '–')) ?>
        · <?= e(__t('Geöffnet', 'Opened')) ?>: <?= e(date('d.m.Y H:i', strtotime((string)$zreportSession['opened_at']))) ?>
        · <?= e(__t('Geschlossen', 'Closed')) ?>: <?= $zreportSession['closed_at'] !== null
            ? e(date('d.m.Y H:i', strtotime((string)$zreportSession['closed_at']))) : '–' ?>
    </p>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <tbody>
            <tr><th><?= e(__t('Startbestand', 'Opening float')) ?></th><td><?= number_format((float)$zreportUebersicht['startbestand'], 2, ',', '.') ?> €</td></tr>
            <tr><th><?= e(__t('Bar-Einnahmen', 'Cash revenue')) ?></th><td><?= number_format((float)$zreportUebersicht['bar_summe'], 2, ',', '.') ?> € (<?= (int)$zreportUebersicht['bar_anzahl'] ?>)</td></tr>
            <tr><th><?= e(__t('EC / Karte-Einnahmen', 'Card revenue')) ?></th><td><?= number_format((float)$zreportUebersicht['karte_summe'], 2, ',', '.') ?> € (<?= (int)$zreportUebersicht['karte_anzahl'] ?>)</td></tr>
            <tr><th><?= e(__t('Stornos', 'Cancellations')) ?></th><td><?= number_format((float)$zreportUebersicht['storno_summe'], 2, ',', '.') ?> € (<?= (int)$zreportUebersicht['storno_anzahl'] ?>)</td></tr>
            <tr><th><?= e(__t('Soll-Bestand', 'Expected balance')) ?></th><td><strong><?= number_format((float)$zreportUebersicht['soll_bestand'], 2, ',', '.') ?> €</strong></td></tr>
            <tr><th><?= e(__t('Ist-Bestand', 'Actual balance')) ?></th><td><?= $zreportUebersicht['ist_bestand'] !== null ? number_format((float)$zreportUebersicht['ist_bestand'], 2, ',', '.') . ' €' : '–' ?></td></tr>
            <tr><th><?= e(__t('Differenz', 'Difference')) ?></th><td><?= $zreportUebersicht['differenz'] !== null ? number_format((float)$zreportUebersicht['differenz'], 2, ',', '.') . ' €' : '–' ?></td></tr>
            <tr><th><?= e(__t('Notiz', 'Note')) ?></th><td><?= e((string)($zreportSession['note'] ?? '–')) ?></td></tr>
            </tbody>
        </table>
    </div>
    <?php if ($zreportBelege !== []) : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Zeit', 'Time')) ?></th>
                    <th><?= e(__t('Buchung', 'Booking')) ?></th>
                    <th><?= e(__t('Art', 'Type')) ?></th>
                    <th><?= e(__t('Zahlung', 'Payment')) ?></th>
                    <th><?= e(__t('Betrag', 'Amount')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($zreportBelege as $b) : ?>
                    <tr>
                        <td><?= e(date('d.m.Y H:i', strtotime((string)$b['created_at']))) ?></td>
                        <td><?= e((string)($b['booking_number'] ?? '–')) ?></td>
                        <td><?= e((string)$b['type']) ?></td>
                        <td><?= e((string)$b['payment_method']) ?></td>
                        <td><?= number_format((float)$b['gross_amount'], 2, ',', '.') ?> €</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <button class="ch-btn ch-btn--primary" type="button" onclick="window.print()">
        <?= e(__t('Z-Report drucken', 'Print Z-Report')) ?>
    </button>
</details>
<?php endif; ?>

