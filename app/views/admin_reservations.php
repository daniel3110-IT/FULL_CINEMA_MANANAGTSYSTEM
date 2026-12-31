<?php

/**
 * View: admin_reservations (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_reservations.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

require_once __DIR__ . '/../includes/ui_accordion.php';
?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: Reservierungen', 'Admin Interface: Reservations')) ?><?php
endif; ?>

<?php // Rev. 58/95: flat overview of ALL reservations in a collapsible accordion card. ?>
<?php mc_accordion_start(
    'res-all',
    __t('Alle Reservierungen', 'All reservations'),
    (int)$gesamtRes . ' ' . __t('Reservierungen', 'reservations'),
    'seat'
); ?>
    <form class="ch-filterbar" method="get" action="index.php" role="search">
        <input type="hidden" name="seite" value="admin_reservations">
        <div class="ch-field">
            <label class="ch-label" for="res-q"><?= e(__t('Suche (Name, E-Mail, #)', 'Search (name, email, #)')) ?></label>
            <input class="ch-input" id="res-q" type="search" name="q" value="<?= e($fSuche) ?>">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="res-status">Status</label>
            <select class="ch-input" id="res-status" name="status">
                <option value=""><?= e(__t('Alle', 'All')) ?></option>
                <?php foreach (['reserviert', 'abgeholt', 'storniert'] as $stOpt) : ?>
                    <option value="<?= e($stOpt) ?>" <?= $fStatus === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="res-von"><?= e(__t('Von (Datum)', 'From (date)')) ?></label>
            <input class="ch-input" id="res-von" type="date" name="von" value="<?= e($fVon) ?>">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="res-bis"><?= e(__t('Bis (Datum)', 'To (date)')) ?></label>
            <input class="ch-input" id="res-bis" type="date" name="bis" value="<?= e($fBis) ?>">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('info') ?> <?= e(__t('Filtern', 'Filter')) ?></button>
        <a class="ch-btn" href="<?= e(seite('admin_reservations')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
    </form>

    <?php if ($alleReservierungen === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Reservierungen für die aktuellen Filter.', 'No reservations match the current filters.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th>#</th><th><?= e(__t('Vorstellung', 'Screening')) ?></th>
                    <th><?= e(__t('Name', 'Name')) ?></th><th><?= e(__t('E-Mail', 'Email')) ?></th>
                    <th><?= e(__t('Anzahl', 'Count')) ?></th><th><?= e(__t('Summe', 'Total')) ?></th><th>Status</th>
                </tr></thead>
                <tbody>
                <?php foreach ($alleReservierungen as $rFlat) : ?>
                    <tr>
                        <td><?= (int)$rFlat['reservation_id'] ?></td>
                        <td>
                            <?php if (($rFlat['date'] ?? null) !== null) : ?>
                                <?= e(date('d.m.Y', strtotime((string)$rFlat['date']))) ?>
                                <?= e(substr((string)$rFlat['screening_time'], 0, 5)) ?> ·
                                <?= e((string)($rFlat['SaalName'] ?? '–')) ?>: <?= e((string)($rFlat['title'] ?? '–')) ?>
                            <?php else : ?>–<?php endif; ?>
                        </td>
                        <td><?= e($rFlat['name']) ?></td>
                        <td><?= e($rFlat['mail']) ?></td>
                        <td><?= (int)$rFlat['quantity'] ?></td>
                        <td><?= $rFlat['total_price'] !== null ? number_format((float)$rFlat['total_price'], 2, ',', '.') . ' €' : '–' ?></td>
                        <td><span class="ch-badge ch-badge--<?= e($rFlat['status']) ?>"><?= e($rFlat['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($maxSeite > 1) : ?>
            <?php $basisFilter = array_filter(
                ['q' => $fSuche, 'status' => $fStatus, 'von' => $fVon, 'bis' => $fBis],
                static fn(string $v): bool => $v !== ''
            ); ?>
            <nav class="ch-stack-inline" aria-label="<?= e(__t('Seiten', 'Pages')) ?>">
                <?php if ($seiteNr > 1) : ?>
                    <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_reservations', $basisFilter + ['seite_nr' => $seiteNr - 1])) ?>">← <?= e(__t('Zurück', 'Previous')) ?></a>
                <?php endif; ?>
                <span class="ch-text-muted"><?= e(__t('Seite', 'Page')) ?> <?= (int)$seiteNr ?> / <?= (int)$maxSeite ?></span>
                <?php if ($seiteNr < $maxSeite) : ?>
                    <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_reservations', $basisFilter + ['seite_nr' => $seiteNr + 1])) ?>"><?= e(__t('Weiter', 'Next')) ?> →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
<?php mc_accordion_end(); ?>

<?php // Rev. 58/95: the two classic views are collapsible accordion cards (default closed). ?>
<?php mc_accordion_start(
    'res-screening',
    __t('Ansicht pro Vorstellung (Sitzplan)', 'View per screening (seat map)'),
    __t('Sitzplan', 'Seat map'),
    'seat'
); ?>
<form class="ch-form ch-form--inline" method="get" action="index.php">
    <input type="hidden" name="seite" value="admin_reservierungen">
    <div class="ch-field">
        <label class="ch-label" for="vorstellung"><?= e(__t('Vorstellung wählen', 'Select screening')) ?></label>
        <select class="ch-input" id="vorstellung" name="auffuehrung" onchange="this.form.submit()">
            <option value=""><?= e(__t('– Bitte wählen –', '– Please select –')) ?></option>
            <?php foreach ($vorstellungen as $v) : ?>
                <option value="<?= (int)$v['screening_id'] ?>"
                    <?= $gewaehlt === (int)$v['screening_id'] ? 'selected' : '' ?>>
                    <?= e($v['date']) ?> <?= e(substr((string)$v['screening_time'], 0, 5)) ?> —
                    <?= e($v['SaalName'] ?? '?') ?>: <?= e($v['title'] ?? '?') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <noscript><button class="ch-btn" type="submit"><?= e(__t('Anzeigen', 'Show')) ?></button></noscript>
</form>

<?php if ($gewaehlt > 0 && $idSaal > 0) : ?>
    <h2 class="ch-subtitle"><?= e($titel) ?> — <?= e(__t('Saal', 'Auditorium')) ?> <?= e((string)$idSaal) ?></h2>

    <div class="sitzplan ch-mb" aria-label="<?= e(__t('Belegte Sitze (schreibgeschützt)', 'Occupied seats (read-only)')) ?>">
        <?php foreach ($grid as $reihe => $spalten) : ?>
            <div class="sitzplan-reihe">
                <span class="sitzplan-reihe-label"><?= (int)$reihe ?></span>
                <?php foreach ($spalten as $spalte) :
                    $istBelegt = isset($belegt[$reihe . '-' . $spalte]); ?>
                    <span class="sitz<?= $istBelegt ? ' sitz-belegt' : '' ?>"
                          title="<?= $istBelegt ? e(__t('belegt', 'occupied')) : e(__t('frei', 'free')) ?>"><?= $spalte ?></span>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <section class="ch-card">
        <h2 class="ch-card__title"><?= e(__t('Reservierungen', 'Reservations')) ?> (<?= $resListe ? count($resListe) : 0 ?>)</h2>
        <?php if ($resListe !== null && $resListe !== []) : ?>
            <div class="ch-table-scroll">
                <table class="ch-table">
                    <thead><tr>
                        <th>#</th><th><?= e(__t('Name', 'Name')) ?></th>
                        <th><?= e(__t('E-Mail', 'Email')) ?></th><th><?= e(__t('Sitze', 'Seats')) ?></th>
                        <th><?= e(__t('Anzahl', 'Count')) ?></th>
                        <th class="ch-hide-sm"><?= e(__t('Snacks', 'Snacks')) ?></th>
                        <th class="ch-hide-sm"><?= e(__t('Gutschein', 'Voucher')) ?></th>
                        <th><?= e(__t('Summe', 'Total')) ?></th><th>Status</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($resListe as $r) : ?>
                        <tr>
                            <td><?= (int)$r['reservation_id'] ?></td>
                            <td><?= e($r['name']) ?></td>
                            <td><?= e($r['mail']) ?></td>
                            <td><?= ($r['Sitze'] ?? '') !== '' ? e($r['Sitze']) : '–' ?></td>
                            <td><?= (int)$r['quantity'] ?></td>
                            <td class="ch-hide-sm"><?= ($r['Snacks'] ?? '') !== '' ? e($r['Snacks']) : '–' ?></td>
                            <td class="ch-hide-sm">
                                <?= ($r['GutscheinCode'] ?? '') !== ''
                                    ? '<span class="ch-code">' . e($r['GutscheinCode']) . '</span>' : '–' ?>
                            </td>
                            <td>
                                <?= $r['total_price'] !== null
                                    ? number_format((float)$r['total_price'], 2, ',', '.') . ' €' : '–' ?>
                            </td>
                            <td>
                                <span class="ch-badge ch-badge--<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <p class="ch-text-muted">
                <?= e(__t('Keine Reservierungen für diese Vorstellung.', 'No reservations for this screening.')) ?>
            </p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php mc_accordion_end(); ?>

<?php mc_accordion_start(
    'res-user',
    __t('Übersicht pro Benutzer', 'Overview per user'),
    __t('Benutzer', 'Users'),
    'user'
); ?>
    <form class="ch-form ch-form--inline" method="get" action="index.php">
        <input type="hidden" name="seite" value="admin_reservierungen">
        <div class="ch-field">
            <label class="ch-label" for="benutzer"><?= e(__t('Benutzer wählen', 'Select user')) ?></label>
            <select class="ch-input" id="benutzer" name="benutzer" onchange="this.form.submit()">
                <option value=""><?= e(__t('– Bitte wählen –', '– Please select –')) ?></option>
                <?php foreach ($benutzerMitBuchungen as $b) : ?>
                    <option value="<?= (int)$b['member_id'] ?>"
                        <?= $gewaehlterBenutzer === (int)$b['member_id'] ? 'selected' : '' ?>>
                        <?= e($b['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <noscript><button class="ch-btn" type="submit"><?= e(__t('Anzeigen', 'Show')) ?></button></noscript>
    </form>

    <?php if ($gewaehlterBenutzer > 0 && $benutzerBuchungen !== null) : ?>
        <?php if ($benutzerBuchungen !== []) : ?>
            <div class="ch-table-scroll">
                <table class="ch-table">
                    <thead><tr>
                        <th>#</th><th><?= e(__t('Film / Termin', 'Film / Date')) ?></th>
                        <th><?= e(__t('Sitze', 'Seats')) ?></th><th><?= e(__t('Anzahl', 'Count')) ?></th>
                        <th class="ch-hide-sm"><?= e(__t('Snacks', 'Snacks')) ?></th>
                        <th class="ch-hide-sm"><?= e(__t('Gutschein', 'Voucher')) ?></th>
                        <th><?= e(__t('Summe', 'Total')) ?></th><th>Status</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($benutzerBuchungen as $b2) : ?>
                        <tr>
                            <td><?= (int)$b2['reservation_id'] ?></td>
                            <td>
                                <?= e($b2['title'] ?? 'Ticket (ohne Vorstellung)') ?>
                                <?php if ($b2['date'] !== null) : ?>
                                    <br><small class="ch-text-muted">
                                        <?= e(date('d.m.Y', strtotime((string)$b2['date']))) ?>
                                        <?= e(substr((string)$b2['screening_time'], 0, 5)) ?> Uhr
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= ($b2['Sitze'] ?? '') !== '' ? e($b2['Sitze']) : '–' ?></td>
                            <td><?= (int)$b2['quantity'] ?></td>
                            <td class="ch-hide-sm"><?= ($b2['Snacks'] ?? '') !== '' ? e($b2['Snacks']) : '–' ?></td>
                            <td class="ch-hide-sm">
                                <?= ($b2['GutscheinCode'] ?? '') !== ''
                                    ? '<span class="ch-code">' . e($b2['GutscheinCode']) . '</span>' : '–' ?>
                            </td>
                            <td>
                                <?= $b2['total_price'] !== null
                                    ? number_format((float)$b2['total_price'], 2, ',', '.') . ' €' : '–' ?>
                            </td>
                            <td>
                                <span class="ch-badge ch-badge--<?= e($b2['status']) ?>"><?= e($b2['status']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <p class="ch-text-muted">
                <?= e(__t('Dieser Benutzer hat keine Reservierungen.', 'This user has no reservations.')) ?>
            </p>
        <?php endif; ?>
    <?php elseif ($benutzerMitBuchungen === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t(
                'Bisher gibt es keine kontogebundenen Reservierungen.',
                'There are no account-bound reservations yet.'
            )) ?>
        </p>
    <?php endif; ?>
<?php mc_accordion_end(); ?>
