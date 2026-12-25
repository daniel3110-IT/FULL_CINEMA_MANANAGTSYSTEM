<?php // ===== Rev. 80/81: Buchungen & Reservierungen — ALLES auf-/zuklappbar =====
// Rev. 81: Abschnitt + jede Buchung einzeln als <details>; zweiter Abschnitt
// „Gruppenbuchungen" (Gruppenkino). Variables: $eigeneReservierungen,
// $gkMeineGruppen (from controllers/account.php, Rev. 81).
$gkGruppenListe = $gkMeineGruppen ?? [];
?>
<section class="ch-card" aria-labelledby="reservierungen-titel">
    <h2 class="ch-card__title" id="reservierungen-titel"><?= e(__t(
        'Buchungen & Reservierungen',
        'Bookings & reservations'
    )) ?></h2>

    <?php // --- Abschnitt 1: eigene Reservierungen (eine <details>-Karte pro Buchung) --- ?>
    <details class="ch-card ch-mb" id="bk-reservierungen"
        <?= $eigeneReservierungen !== [] ? 'open' : '' ?>>
        <summary class="ch-card__title"><?= e(__t(
            'Meine Reservierungen',
            'My reservations'
        )) ?> (<?= count($eigeneReservierungen) ?>)</summary>

        <?php if ($eigeneReservierungen === []) : ?>
            <p class="ch-text-muted">Noch keine Reservierungen.
                <a href="<?= e(seite('reservation')) ?>">Jetzt reservieren</a></p>
        <?php else : ?>
            <?php foreach ($eigeneReservierungen as $r) :
                $rStatus = (string)($r['status'] ?? '');
                ?>
            <details class="ch-card ch-mb" id="bk-res-<?= (int)($r['reservation_id'] ?? 0) ?>">
                <summary class="ch-card__title">
                    <?= e($r['title'] ?? '–') ?>
                    · <?= e($r['date'] ?? '–') ?> <?= e($r['screening_time'] ?? '') ?>
                    <span class="ch-badge ch-badge--<?= e($rStatus) ?>"><?= e($rStatus) ?></span>
                </summary>
                <p class="ch-text-muted">
                    <?= e(__t('Saal', 'Hall')) ?>: <?= e($r['SaalName'] ?? '–') ?>
                    · <?= e(__t('Sitze', 'Seats')) ?>: <?= (int)($r['quantity'] ?? 0) ?>
                    · <?= e(__t('Buchungs-Nr.', 'Booking no.')) ?>: #<?= (int)($r['reservation_id'] ?? 0) ?>
                </p>
                <?php if ($rStatus === 'reserviert') : ?>
                    <form method="post" action="<?= e(seite('account')) ?>"
                          onsubmit="return confirm('Reservierung wirklich stornieren?');">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aktion" value="stornieren">
                        <input type="hidden" name="reservation" value="<?= (int)$r['reservation_id'] ?>">
                        <button class="ch-btn ch-btn--danger" type="submit"><?= icon('trash') ?>Stornieren</button>
                    </form>
                <?php else : ?>
                    <p class="ch-text-muted"><small><?= e(__t(
                        'Stornieren ist nur bei Status „reserviert" möglich.',
                        'Cancelling is only possible with status "reserviert".'
                    )) ?></small></p>
                <?php endif; ?>
            </details>
            <?php endforeach; ?>
        <?php endif; ?>
    </details>

    <?php // --- Abschnitt 2: Gruppenbuchungen (Gruppenkino) --- ?>
    <details class="ch-card" id="bk-gruppen" <?= $gkGruppenListe !== [] ? 'open' : '' ?>>
        <summary class="ch-card__title"><?= e(__t(
            'Gruppenbuchungen (Gruppenkino)',
            'Group bookings (group cinema)'
        )) ?> (<?= count($gkGruppenListe) ?>)</summary>

        <?php if ($gkGruppenListe === []) : ?>
            <p class="ch-text-muted"><?= e(__t(
                'Noch keine Gruppenbuchungen.',
                'No group bookings yet.'
            )) ?>
                <a href="<?= e(seite('account') . '&tab=gruppenkino') ?>"><?= e(__t(
                    'Gruppenkino öffnen',
                    'Open group cinema'
                )) ?></a></p>
        <?php else : ?>
            <?php foreach ($gkGruppenListe as $g) :
                $gAnzahl = max(1, (int)($g['quantity'] ?? 1));
                $gBezahlt = (int)($g['Bezahlt'] ?? 0);
                ?>
            <details class="ch-card ch-mb" id="bk-grp-<?= e((string)$g['code']) ?>">
                <summary class="ch-card__title">
                    <code><?= e((string)$g['code']) ?></code> · <?= e((string)$g['title']) ?>
                    <span class="ch-badge"><?= e((string)$g['status']) ?></span>
                    <span class="ch-badge<?= $gBezahlt >= $gAnzahl ? ' ch-badge--ok' : '' ?>">
                        <?= $gBezahlt ?>/<?= $gAnzahl ?> <?= e(__t('bezahlt', 'paid')) ?></span>
                </summary>
                <p class="ch-text-muted">
                    <?= e((string)($g['FilmTitel'] ?? '–')) ?>
                    · <?= e(date('d.m.Y', strtotime((string)$g['date']))) ?>
                    <?= e(substr((string)$g['screening_time'], 0, 5)) ?>
                    · <?= e(__t('Saal', 'Hall')) ?> <?= e((string)($g['SaalName'] ?? '–')) ?>
                    · <?= e(__t('Gesamt', 'Total')) ?>:
                    <?= e(number_format((float)$g['total_amount'], 2, ',', '.')) ?> €
                </p>
                <p>
                    <a class="ch-btn ch-btn--small"
                       href="<?= e(seite('account') . '&tab=gruppenkino&code=' . urlencode((string)$g['code'])) ?>">
                        <?= e(__t('Gruppe verwalten', 'Manage group')) ?></a>
                </p>
            </details>
            <?php endforeach; ?>
        <?php endif; ?>
    </details>
</section>
