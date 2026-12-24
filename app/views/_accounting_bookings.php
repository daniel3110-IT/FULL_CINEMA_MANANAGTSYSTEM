<?php

/**
 * Partial: Buchungen / Rechnungswesen — alle Buchungen (Web-Gast / Web-Mitglied / Kasse).
 * Rev. 69 (Slice 5) · Rev. 72 (Slice 6): multi-criteria filter, summary KPIs, CSV export.
 * Rev. 80: collapsible (<details>) + sorting + grouping (periode|zahlart) + JSON/DATEV exports.
 * Variables: $alleBuchungenAnzeige (filtered list), $buchungenFilterAktiv,
 *            $buchungenSummen, $quelleLabels (view-local),
 *            $sortBy, $sortDir, $groupBy (Rev. 80).
 */

declare(strict_types=1);
$quelleLabels = [
    'web_guest' => __t('Web (Gast)', 'Web (guest)'),
    'web_member' => __t('Web (Mitglied)', 'Web (member)'),
    'pos' => __t('Kassensystem', 'POS'),
];
$hatFilter = (bool)($buchungenFilterAktiv ?? false);
$aktuellerSort = (string)($sortBy ?? 'datum');
$aktuellerDir = (string)($sortDir ?? 'DESC');
$aktuellerGruppe = (string)($groupBy ?? '');
$sortQ = static function (string $key) use ($aktuellerSort, $aktuellerDir): string {
    $dir = ($aktuellerSort === $key && $aktuellerDir === 'ASC') ? 'DESC' : 'ASC';
    return http_build_query(array_merge($_GET, ['sort' => $key, 'dir' => $dir]));
};
$exportBase = array_filter([
    'q' => $bq ?? '', 'quelle' => $bQuelle ?? '', 'zahlart' => $bZahlart ?? '',
    'von' => $bVon ?? '', 'bis' => $bBis ?? '',
    'betrag_min' => $bMin !== null ? (string)$bMin : '',
    'betrag_max' => $bMax !== null ? (string)$bMax : '',
], static fn (string $v): bool => $v !== '');
$exportCsv = array_merge($exportBase, ['export' => 'buchungen']);
$exportJson = array_merge($exportBase, ['export' => 'buchungen_json']);
$exportDatev = array_merge($exportBase, ['export' => 'buchungen_datev']);
?>
<details class="ch-card ch-mb" id="acct-buchungen">
    <summary class="ch-card__title" id="acct-buchungen-titel">
        <?= e(__t('Alle Buchungen (Web + Kasse)', 'All bookings (web + POS)')) ?>
        (<?= count($alleBuchungenAnzeige ?? []) ?>)
    </summary>

    <?php // Rev. 80: sorting bar (click to sort; toggles ASC/DESC). ?>
    <div class="ch-actionbar ch-mb">
        <span class="ch-text-muted"><small><?= e(__t('Sortieren:', 'Sort:')) ?></small></span>
        <?php foreach ([
            ['datum', __t('Datum', 'Date')],
            ['betrag', __t('Betrag', 'Amount')],
            ['status', __t('Status', 'Status')],
            ['zahlungsart', __t('Zahlungsart', 'Payment')],
            ['quelle', __t('Quelle', 'Source')],
        ] as [$skey, $slabel]) : ?>
            <a class="ch-btn ch-btn--small<?= $aktuellerSort === $skey ? ' ch-btn--primary' : '' ?>"
               href="?<?= e($sortQ($skey)) ?>">
                <?= e($slabel) ?><?= $aktuellerSort === $skey ? ($aktuellerDir === 'ASC' ? ' ↑' : ' ↓') : '' ?>
            </a>
        <?php endforeach; ?>
        <?php // Rev. 80: grouping helper (keeps the links within the 120-col rule). ?>
        <?php $gruppeQ = static fn (string $g): string
            => http_build_query(array_merge($_GET, ['gruppe' => $g])); ?>
        <span class="ch-text-muted"><small><?= e(__t('Gruppieren:', 'Group:')) ?></small></span>
        <a class="ch-btn ch-btn--small<?= $aktuellerGruppe === '' ? ' ch-btn--primary' : '' ?>"
           href="?<?= e($gruppeQ('')) ?>"><?= e(__t('Keine', 'None')) ?></a>
        <a class="ch-btn ch-btn--small<?= $aktuellerGruppe === 'periode' ? ' ch-btn--primary' : '' ?>"
           href="?<?= e($gruppeQ('periode')) ?>"><?= e(__t('Periode', 'Period')) ?></a>
        <a class="ch-btn ch-btn--small<?= $aktuellerGruppe === 'zahlart' ? ' ch-btn--primary' : '' ?>"
           href="?<?= e($gruppeQ('zahlart')) ?>"><?= e(__t('Zahlungsart', 'Payment type')) ?></a>
    </div>

    <?php // Rev. 72 (Slice 6): advanced multi-criteria booking filter (GET). ?>
    <form class="ch-form ch-mb" method="get" action="">
        <input type="hidden" name="seite" value="admin_accounting">
        <div class="ch-form-row ch-form-row--2">
            <div class="ch-field">
                <label class="ch-label" for="ab-q"><?= e(__t(
                    'Suche (Buchung / Kunde / Art)',
                    'Search (booking / customer / type)'
                )) ?></label>
                <input class="ch-input" id="ab-q" name="q" type="search" maxlength="80"
                       value="<?= e($bq ?? '') ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ab-quelle"><?= e(__t('Quelle', 'Source')) ?></label>
                <select class="ch-input" id="ab-quelle" name="quelle">
                    <option value=""><?= e(__t('Alle', 'All')) ?></option>
                    <?php foreach ($quelleLabels as $qKey => $qLabel) : ?>
                        <option value="<?= e($qKey) ?>" <?= ($bQuelle ?? '') === $qKey ? 'selected' : '' ?>>
                            <?= e($qLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ab-zahlart"><?= e(__t('Zahlungsart', 'Payment type')) ?></label>
                <select class="ch-input" id="ab-zahlart" name="zahlart">
                    <option value=""><?= e(__t('Alle', 'All')) ?></option>
                    <option value="bar" <?= ($bZahlart ?? '') === 'bar' ? 'selected' : '' ?>>
                        <?= e(__t('Bar', 'Cash')) ?></option>
                    <option value="karte" <?= ($bZahlart ?? '') === 'karte' ? 'selected' : '' ?>>
                        <?= e(__t('EC / Karte', 'Card')) ?></option>
                </select>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ab-von"><?= e(__t('Von (Datum)', 'From (date)')) ?></label>
                <input class="ch-input" id="ab-von" name="von" type="date" value="<?= e($bVon ?? '') ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ab-bis"><?= e(__t('Bis (Datum)', 'To (date)')) ?></label>
                <input class="ch-input" id="ab-bis" name="bis" type="date" value="<?= e($bBis ?? '') ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ab-min"><?= e(__t('Betrag min (€)', 'Amount min (€)')) ?></label>
                <input class="ch-input" id="ab-min" name="betrag_min" type="number" step="0.01" min="0"
                       value="<?= $bMin !== null ? e((string)$bMin) : '' ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ab-max"><?= e(__t('Betrag max (€)', 'Amount max (€)')) ?></label>
                <input class="ch-input" id="ab-max" name="betrag_max" type="number" step="0.01" min="0"
                       value="<?= $bMax !== null ? e((string)$bMax) : '' ?>">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
            'Buchungen filtern',
            'Filter bookings'
        )) ?></button>
        <a class="ch-btn" href="<?= e(seite('admin_accounting')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
        <?php // Rev. 80: CSV / JSON / DATEV exports (filtered when a filter is active). ?>
        <a class="ch-btn" href="<?= e(seite('admin_accounting', $exportCsv)) ?>">
            <?= e(__t('CSV Export', 'CSV export')) ?>
        </a>
        <a class="ch-btn" href="<?= e(seite('admin_accounting', $exportJson)) ?>">
            <?= e(__t('JSON Export', 'JSON export')) ?>
        </a>
        <a class="ch-btn" href="<?= e(seite('admin_accounting', $exportDatev)) ?>">
            <?= e(__t('DATEV Export', 'DATEV export')) ?>
        </a>
    </form>

    <?php if ($hatFilter) : ?>
        <?php
        // Rev. 72 (Slice 6): summary of the filtered selection.
        $summeFmt = number_format((float)($buchungenSummen['summe'] ?? 0), 2, ',', '.') . ' €';
        $schnittFmt = number_format((float)($buchungenSummen['schnitt'] ?? 0), 2, ',', '.') . ' €';
        $webGastFmt = number_format((float)($buchungenSummen['web_guest'] ?? 0), 2, ',', '.') . ' €';
        $webMitgliedFmt = number_format((float)($buchungenSummen['web_member'] ?? 0), 2, ',', '.') . ' €';
        $posFmt = number_format((float)($buchungenSummen['pos'] ?? 0), 2, ',', '.') . ' €';
        ?>
        <section class="ch-grid--kpi ch-mb" aria-label="<?= e(__t(
            'Summen der gefilterten Buchungen',
            'Totals of the filtered bookings'
        )) ?>">
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= (int)($buchungenSummen['anzahl'] ?? 0) ?></span>
                <span class="ch-kpi__marke"><?= e(__t('Buchungen (Treffer)', 'Bookings (matches)')) ?></span>
            </div>
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= e($summeFmt) ?></span>
                <span class="ch-kpi__marke"><?= e(__t('Summe', 'Total')) ?></span>
            </div>
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= e($schnittFmt) ?></span>
                <span class="ch-kpi__marke"><?= e(__t('Ø Betrag', 'Avg. amount')) ?></span>
            </div>
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= e($webGastFmt) ?></span>
                <span class="ch-kpi__marke"><?= e($quelleLabels['web_guest']) ?></span>
            </div>
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= e($webMitgliedFmt) ?></span>
                <span class="ch-kpi__marke"><?= e($quelleLabels['web_member']) ?></span>
            </div>
            <div class="ch-kpi">
                <span class="ch-kpi__wert"><?= e($posFmt) ?></span>
                <span class="ch-kpi__marke"><?= e($quelleLabels['pos']) ?></span>
            </div>
        </section>
    <?php endif; ?>

    <?php if (($alleBuchungenAnzeige ?? []) === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Buchungen vorhanden.', 'No bookings yet.')) ?></p>
    <?php elseif ($aktuellerGruppe !== '') : ?>
        <?php
        // Rev. 80: grouped view — collapsible accordion groups (period / payment type).
        $gruppen = [];
        foreach ($alleBuchungenAnzeige as $b) {
            $gKey = $aktuellerGruppe === 'periode'
                ? substr((string)$b['zeit'], 0, 7)
                : ((string)$b['zahlungsart'] !== '' ? (string)$b['zahlungsart'] : '–');
            $gruppen[$gKey][] = $b;
        }
        krsort($gruppen);
        ?>
        <?php foreach ($gruppen as $gKey => $gRows) : ?>
            <?php
            $gSumme = 0.0;
            foreach ($gRows as $gr) {
                $gSumme = round($gSumme + (float)$gr['betrag'], 2);
            }
            ?>
            <details class="ch-card ch-mb">
                <summary class="ch-card__title">
                    <?= e((string)$gKey) ?> (<?= count($gRows) ?> ·
                    <?= number_format((float)$gSumme, 2, ',', '.') ?> €)
                </summary>
                <div class="ch-table-scroll">
                    <table class="ch-table">
                        <thead><tr>
                            <th><?= e(__t('Quelle', 'Source')) ?></th>
                            <th><?= e(__t('Buchung', 'Booking')) ?></th>
                            <th><?= e(__t('Kunde', 'Customer')) ?></th>
                            <th><?= e(__t('Art', 'Type')) ?></th>
                            <th><?= e(__t('Zahlung', 'Payment')) ?></th>
                            <th><?= e(__t('Betrag', 'Amount')) ?></th>
                            <th><?= e(__t('Status', 'Status')) ?></th>
                            <th><?= e(__t('Beleg', 'Document')) ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($gRows as $b) : ?>
                            <tr>
                                <td><span class="ch-badge">
                                    <?= e($quelleLabels[$b['quelle']] ?? (string)$b['quelle']) ?>
                                </span></td>
                                <td><?= e((string)$b['buchung']) ?></td>
                                <td><?= e((string)$b['kunde']) ?></td>
                                <td><?= e((string)$b['typ']) ?></td>
                                <td><?= e((string)$b['zahlungsart']) ?></td>
                                <td><?= number_format((float)$b['betrag'], 2, ',', '.') ?> €</td>
                                <td><?= e((string)$b['status']) ?></td>
                                <td>
                                    <?php if ((string)$b['pdf_link'] !== '') : ?>
                                        <a class="ch-btn ch-btn--small" target="_blank" rel="noopener"
                                           href="<?= e((string)$b['pdf_link']) ?>">PDF</a>
                                    <?php else : ?>–<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endforeach; ?>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Quelle', 'Source')) ?></th>
                    <th><?= e(__t('Buchung', 'Booking')) ?></th>
                    <th><?= e(__t('Kunde', 'Customer')) ?></th>
                    <th><?= e(__t('Art', 'Type')) ?></th>
                    <th><?= e(__t('Zahlung', 'Payment')) ?></th>
                    <th><?= e(__t('Betrag', 'Amount')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Beleg', 'Document')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($alleBuchungenAnzeige as $b) : ?>
                    <tr>
                        <td><span class="ch-badge">
                            <?= e($quelleLabels[$b['quelle']] ?? (string)$b['quelle']) ?>
                        </span></td>
                        <td><?= e((string)$b['buchung']) ?></td>
                        <td><?= e((string)$b['kunde']) ?></td>
                        <td><?= e((string)$b['typ']) ?></td>
                        <td><?= e((string)$b['zahlungsart']) ?></td>
                        <td><?= number_format((float)$b['betrag'], 2, ',', '.') ?> €</td>
                        <td><?= e((string)$b['status']) ?></td>
                        <td>
                            <?php if ((string)$b['pdf_link'] !== '') : ?>
                                <a class="ch-btn ch-btn--small" target="_blank" rel="noopener"
                                   href="<?= e((string)$b['pdf_link']) ?>">PDF</a>
                            <?php else : ?>–<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>



