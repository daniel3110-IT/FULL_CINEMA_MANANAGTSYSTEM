<?php

/**
 * View: admin_statistics (G8-02 Phase 3; Rev. 72 / Slice 5 redesign) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_statistics.php).
 *
 * Modern luxury statistics dashboard:
 *  - KPI tiles (.ch-kpi) — expanded operational + financial figures
 *  - inline-SVG charts with hover tooltips (<title>) — no external CDN/library
 *  - period selector (7/14/30/90 days) for the revenue trend
 *  - multi-criteria filter + CSV export for the booking list
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

require_once __DIR__ . '/../includes/ui_accordion.php';
?>
<?php if (empty($inAdminShell)) : ?>
<div class="ch-panel-topbar">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('management')) ?>"><?= e(__t('← Zurück zur Übersicht', '← Back to overview')) ?></a>
</div>
<?php endif; ?>
<p class="ch-text-muted ch-mb">
    <?= e(__t(
        'Live-Kennzahlen des CINEHAUS – modernes Dashboard mit interaktiven Diagrammen (Rev. 72).',
        'Live key figures for CINEHAUS – modern dashboard with interactive charts (Rev. 72).'
    )) ?>
    <?= e(__t('Datenstand:', 'Data as of:')) ?> <?= date('d.m.Y H:i') ?> <?= e(__t('Uhr', 'h')) ?>.
</p>

<?php
/** KPI tile renderer (luxury .ch-kpi component, Rev. 72 / Slice 5). */
$kpiKachel = static function (string $label, string $wert, string $sub = ''): void {
    ?>
    <div class="ch-kpi">
        <span class="ch-kpi__kopf"><span class="ch-kpi__marke"><?= e($label) ?></span></span>
        <span class="ch-kpi__wert"><?= e($wert) ?></span>
        <?php if ($sub !== '') : ?><span class="ch-text-muted"><small><?= e($sub) ?></small></span><?php endif; ?>
    </div>
    <?php
};
/** Phase II S2-006: per-chart CSV link (real aggregate export via ?csv=<key>). */
$chartCsv = static fn (string $key, array $extra = []): string
    => e(seite('admin_statistics', ['csv' => $key] + $extra));
?>

<!-- ======================== Filter & Suche (Rev. 59 T1.5) ======================== -->
<?php mc_accordion_start(
    'stat-filters',
    __t('Suchfunktionen', 'Search & filters'),
    $filterAktiv ? __t('Filter aktiv', 'Filters active') : __t('Filter', 'Filters'),
    'info'
); ?>
    <form class="ch-form" method="get" action="">
        <input type="hidden" name="seite" value="admin_statistics">
        <input type="hidden" name="zeitraum" value="<?= (int)$zeitraum ?>">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="stat-q"><?= e(__t('Suche (Film/Genre)', 'Search (film/genre)')) ?></label>
                <input class="ch-input" id="stat-q" name="q" type="search" value="<?= e($filterQ) ?>" maxlength="80">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="stat-von"><?= e(__t('Von (Datum)', 'From (date)')) ?></label>
                <input class="ch-input" id="stat-von" name="von" type="date" value="<?= e($filterVon) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="stat-bis"><?= e(__t('Bis (Datum)', 'To (date)')) ?></label>
                <input class="ch-input" id="stat-bis" name="bis" type="date" value="<?= e($filterBis) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="stat-status"><?= e(__t('Status', 'Status')) ?></label>
                <input class="ch-input" id="stat-status" name="status" value="<?= e($filterStatus) ?>" maxlength="20">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Filtern', 'Apply filters')) ?></button>
        <a class="ch-btn" href="<?= e(seite('admin_statistics')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
        <?php if ($filterAktiv) : ?>
            <a class="ch-btn" href="<?= e(seite('admin_statistics', [
                'csv' => 1, 'q' => $filterQ, 'von' => $filterVon,
                'bis' => $filterBis, 'status' => $filterStatus,
            ])) ?>"><?= e(__t('CSV exportieren', 'Export CSV')) ?></a>
        <?php endif; ?>
    </form>
    <?php if ($filterAktiv) : ?>
        <h3 class="ch-subsubtitle"><?= e(__t('Gefilterte Buchungen', 'Filtered bookings')) ?> (<?= count($buchungenFilter) ?>)</h3>
        <?php if ($buchungenFilter === []) : ?>
            <p class="ch-text-muted"><?= e(__t('Keine Treffer für die aktuellen Filter.', 'No matches for the current filters.')) ?></p>
        <?php else : ?>
            <div class="ch-table-scroll">
                <table class="ch-table">
                    <thead><tr>
                        <th><?= e(__t('Buchung', 'Booking')) ?></th><th><?= e(__t('Film', 'Film')) ?></th>
                        <th><?= e(__t('Vorstellung', 'Screening')) ?></th><th>Status</th>
                        <th><?= e(__t('Betrag', 'Amount')) ?></th><th><?= e(__t('Geändert', 'Changed')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($buchungenFilter as $bf) : ?>
                        <tr>
                            <td><code><?= e($bf['booking_number'] ?? '–') ?></code></td>
                            <td><?= e($bf['title'] ?? '–') ?></td>
                            <td><?= e(trim((string)($bf['date'] ?? '') . ' ' . substr((string)($bf['screening_time'] ?? ''), 0, 5))) ?></td>
                            <td><span class="ch-badge"><?= e($bf['status'] ?? '–') ?></span></td>
                            <td><?= number_format((float)$bf['total_price'], 2, ',', '.') ?> €</td>
                            <td><?= e(date('d.m.Y H:i', strtotime((string)$bf['updated_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php mc_accordion_end(); ?>

<!-- ==================== KPI-Dashboard (Rev. 72 / Slice 5) ==================== -->
<?php mc_accordion_start(
    'stat-kpis',
    __t('Kennzahlen', 'Key figures'),
    __t('17 Kennzahlen', '17 key figures'),
    'star'
); ?>
    <div class="ch-grid ch-grid--kpi">
        <?php
        $kpiKachel(
            __t('Umsatz (7 Tage)', 'Revenue (7 days)'),
            stat_euro((float)$stat['umsatz_7_tage']),
            __t('30 Tage: ', '30 days: ') . stat_euro((float)$stat['umsatz_30_tage'])
        );
        $kpiKachel(
            __t('Buchungen', 'Bookings'),
            (string)(int)$stat['res_gesamt'],
            __t('7 Tage: ', '7 days: ') . (int)$stat['res_7_tage']
                . __t(' · 30 Tage: ', ' · 30 days: ') . (int)$stat['res_30_tage']
        );
        $kpiKachel(
            __t('Tickets verkauft', 'Tickets sold'),
            (string)(int)$statErweitert['tickets_gesamt'],
            __t('30 Tage: ', '30 days: ') . (int)$statErweitert['tickets_30']
        );
        $kpiKachel(
            __t('Ø Tickets je Buchung (30 Tage)', 'Avg. tickets per booking (30 days)'),
            number_format($ticketsProBuchung, 2, ',', '.'),
            __t('Tickets ÷ Buchungen', 'Tickets ÷ bookings')
        );
        $kpiKachel(
            __t('Ø Bon (30 Tage)', 'Avg. basket (30 days)'),
            number_format($durchschnittsBon, 2, ',', '.') . ' €',
            __t('Umsatz ÷ Buchungen (30 Tage)', 'Revenue ÷ bookings (30 days)')
        );
        $kpiKachel(
            __t('Offene Reservierungen', 'Open reservations'),
            (string)(int)$offeneReservierungen,
            __t('heute + Zukunft', 'today + future')
        );
        $kpiKachel(
            __t('Umsatz je Kunde (30 Tage)', 'Revenue per customer (30 days)'),
            number_format($umsatzProKunde, 2, ',', '.') . ' €',
            (int)$stat['kunden'] . ' ' . __t('Kunden gesamt', 'customers total')
        );
        $kpiKachel(
            __t('POS-Umsatz (30 Tage)', 'POS revenue (30 days)'),
            stat_euro($posUmsatz30),
            __t('Bar: ', 'Cash: ') . stat_euro((float)$statErweitert['pos_bar_30'])
                . ' · ' . __t('Karte: ', 'Card: ') . stat_euro((float)$statErweitert['pos_karte_30'])
        );
        $kpiKachel(
            __t('Kartenanteil (30 Tage)', 'Card share (30 days)'),
            number_format($kartenAnteil, 1, ',', '.') . ' %',
            (int)$statErweitert['pos_trans_30'] . ' ' . __t('POS-Transaktionen', 'POS transactions')
        );
        $kpiKachel(
            __t('Snack-Umsatz (30 Tage)', 'Snack revenue (30 days)'),
            stat_euro((float)$statErweitert['snack_umsatz_30']),
            __t('ohne Stornos', 'excluding cancellations')
        );
        $kpiKachel(
            __t('Storno-Quote', 'Cancellation rate'),
            number_format($stornoQuote, 1, ',', '.') . ' %',
            (int)$statErweitert['storno_gesamt'] . ' ' . __t('Stornos gesamt', 'cancellations total')
        );
        $kpiKachel(
            __t('Mitglieder aktiv', 'Active members'),
            (string)(int)$statErweitert['mitglieder_aktiv'],
            __t('gültige Abos', 'valid subscriptions')
        );
        $kpiKachel(
            __t('Filme', 'Films'),
            (int)$stat['filme_aktiv'] . ' ' . __t('aktiv', 'active'),
            __t('Vorstellungen: heute ', 'Screenings: today ') . (int)$stat['vo_heute']
                . __t(' · 7 Tage ', ' · 7 days ') . (int)$stat['vo_7_tage']
        );
        $kpiKachel(
            __t('Konten', 'Accounts'),
            (int)$stat['kunden'] . ' ' . __t('Kunden', 'Customers'),
            (int)$stat['admins'] . ' ' . __t('Administratoren', 'Administrators')
        );
        $kpiKachel(
            __t('Gutscheine', 'Vouchers'),
            (int)$stat['gutschein_offen'] . ' ' . __t('offen', 'open'),
            __t('eingelöst: ', 'redeemed: ') . (int)$gutStatus['eingeloest']
                . __t(' · gesperrt: ', ' · locked: ') . (int)$gutStatus['gesperrt']
        );
        $kpiKachel(
            __t('Sortiment', 'Range'),
            (int)$stat['snacks_aktiv'] . ' ' . __t('Snacks', 'Snacks'),
            (int)$stat['specials_aktiv'] . ' ' . __t('Specials/Deals aktiv', 'Specials/deals active')
        );
        $kpiKachel(
            __t('System (24 h)', 'System (24 h)'),
            (int)$stat['api_24h'] . ' ' . __t('API-Zugriffe', 'API accesses'),
            (int)$stat['chat_nachrichten'] . ' ' . __t('Chat-Nachrichten gesamt', 'Chat messages total')
        );
        ?>
    </div>
<?php mc_accordion_end(); ?>

<!-- ============================ Diagramme ============================ -->
<?php mc_accordion_start(
    'stat-charts',
    __t('Diagramme', 'Charts'),
    __t('8 Diagramme', '8 charts'),
    'star'
); ?>
    <div class="ch-stack-inline" role="group"
         aria-label="<?= e(__t('Zeitraum für den Umsatzverlauf', 'Period for the revenue trend')) ?>">
        <?php foreach ([7, 14, 30, 90] as $tageOption) : ?>
            <a class="ch-chip ch-qf__chip<?= $zeitraum === $tageOption ? ' is-active' : '' ?>"
               href="<?= e(seite('admin_statistics', ['zeitraum' => $tageOption])) ?>">
                <?= (int)$tageOption ?> <?= e(__t('Tage', 'days')) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="ch-grid" style="grid-template-columns:repeat(auto-fit,minmax(430px,1fr));gap:1.25rem;">
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(sprintf(
            __t('Umsatzverlauf (letzte %d Tage)', 'Revenue trend (last %d days)'),
            $zeitraum
        )) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small"
           href="<?= $chartCsv('verlauf', ['zeitraum' => $zeitraum]) ?>">CSV</a>
        <?= stat_svg_verlauf($umsatzAchs) ?>
        <p class="ch-text-muted"><small><?= e(__t('Balkenhöhe = Tagesumsatz (ohne Stornos); Hover für Details.', 'Bar height = daily revenue (excluding cancellations); hover for details.')) ?></small></p>
    </section>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Buchungen pro Wochentag (30 Tage)', 'Bookings per weekday (30 days)')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('wochentag') ?>">CSV</a>
        <?php $bwWerte = $bwMap ?? []; ?>
        <?= stat_svg_balken(array_map(
            static fn (string $tag): array => ['label' => $tag, 'wert' => (float)($bwWerte[$tag] ?? 0)],
            $wochentage
        ), '#0f4c5c') ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: Buchungen (Anzahl) · Zeitraum: letzte 30 Tage · Hover für Details.', 'Unit: bookings (count) · period: last 30 days · hover for details.')) ?></small></p>
    </section>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Top-Filme (Buchungen)', 'Top films (bookings)')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('topfilme') ?>">CSV</a>
        <?= stat_chart_body($topFilme, static fn (array $d): string => stat_svg_balken(array_map(
            static fn (array $f): array => ['label' => (string)$f['title'], 'wert' => (int)$f['n']],
            $d
        ))) ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: Buchungsanzahl je Film · Hover für Details.', 'Unit: booking count per film · hover for details.')) ?></small></p>
    </section>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Gutschein-Status', 'Voucher status')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('gutscheine') ?>">CSV</a>
        <?= stat_svg_balken([
            ['label' => __t('offen', 'open'), 'wert' => $gutStatus['offen']],
            ['label' => __t('eingelöst', 'redeemed'), 'wert' => $gutStatus['eingeloest']],
            ['label' => __t('gesperrt', 'locked'), 'wert' => $gutStatus['gesperrt']],
        ], '#b8860b') ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: Gutscheine (Anzahl) nach Status · gesamt:', 'Unit: vouchers (count) by status · total:')) ?> <?= (int)array_sum($gutStatus) ?> <?= e(__t('Stück.', 'items.')) ?></small></p>
    </section>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Genres (aktive Filme)', 'Genres (active films)')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('genres') ?>">CSV</a>
        <?= stat_chart_body($genre, static fn (array $d): string => stat_svg_balken(array_map(
            static fn (array $g): array => ['label' => (string)$g['genre'], 'wert' => (int)$g['n']],
            $d
        ), '#134e5e')) ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: aktive Filme je Genre · Hover für Details.', 'Unit: active films per genre · hover for details.')) ?></small></p>
    </section>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Saal-Auslastung (heute, in %)', 'Hall occupancy (today, in %)')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('auslastung') ?>">CSV</a>
        <?= stat_chart_body($saalAuslastung ?? [], static fn (array $d): string => stat_svg_balken($d)) ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: Auslastung in Prozent (belegte Sitze ÷ Kapazität, heute) · Hover für Details.', 'Unit: occupancy in percent (occupied seats ÷ capacity, today) · hover for details.')) ?></small></p>
    </section>
    <?php // Rev. 72 (Slice 5): new payment + revenue-split charts. ?>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Zahlungsarten – POS (30 Tage)', 'Payment methods – POS (30 days)')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('zahlungsarten') ?>">CSV</a>
        <?= stat_svg_balken([
            ['label' => __t('Bar', 'Cash'), 'wert' => round((float)$statErweitert['pos_bar_30'], 2)],
            ['label' => __t('EC / Karte', 'Card'), 'wert' => round((float)$statErweitert['pos_karte_30'], 2)],
        ], '#b8860b') ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: Euro (30 Tage) · Kartenanteil:', 'Unit: euro (30 days) · card share:')) ?> <?= number_format($kartenAnteil, 1, ',', '.') ?> %</small></p>
    </section>
    <section class="ch-card ch-stat-chart">
        <h2 class="ch-card__title"><?= e(__t('Umsatzverteilung (30 Tage)', 'Revenue split (30 days)')) ?></h2>
        <a class="ch-btn ch-btn--ghost ch-btn--small" href="<?= $chartCsv('umsatzsplit') ?>">CSV</a>
        <?= stat_svg_balken([
            ['label' => __t('Tickets', 'Tickets'), 'wert' => round(
                max(0.0, (float)$stat['umsatz_30_tage'] - (float)$statErweitert['snack_umsatz_30']),
                2
            )],
            ['label' => __t('Snacks', 'Snacks'), 'wert' => round((float)$statErweitert['snack_umsatz_30'], 2)],
        ], '#0f4c5c') ?>
        <p class="ch-text-muted"><small><?= e(__t('Einheit: Euro (30 Tage, ohne Stornos).', 'Unit: euro (30 days, excluding cancellations).')) ?></small></p>
    </section>
    </div>
<?php mc_accordion_end(); ?>

<p class="ch-text-muted">
    <?= e(__t('Hinweis: Alle Diagramme werden serverseitig als Inline-SVG gerendert', 'Note: all charts are rendered server-side as inline SVG')) ?>
    (<?= e(__t('Projektregel „keine externe CDN/Bibliothek“', 'project rule “no external CDN/library”')) ?>). <?= e(__t('Rohdaten-Exporte:', 'Raw data exports:')) ?>
    REST-API (`umsatz`, `reservierungen`, `saele`) – <?= e(__t('siehe Admin-Interface → API & Sync.', 'see Admin Interface → API & Sync.')) ?>
</p>
