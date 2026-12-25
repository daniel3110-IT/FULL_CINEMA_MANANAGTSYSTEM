<?php

/**
 * View: account/gruppenkino (Rev. 81) — Gruppenkino im „Mein Konto".
 *
 * Alles auf-/zuklappbar (<details>): „Meine Gruppen" (jede Gruppe einzeln),
 * „Gruppe erstellen", „Gruppe beitreten". Aktionen (Rev. 81 erweitert):
 * Sitze reservieren · Anteil zahlen · Gruppe verlassen · Gruppe stornieren.
 * Variables from app/controllers/account.php: $gkFilme, $gkMeineGruppen, $gkCode, $b.
 */

declare(strict_types=1);

$gkBenutzerId = (int)$b['member_id'];
$gkMaxTeilnehmer = max(2, min(20, (int)konfiguration('gruppe_max_teilnehmer', '8')));
?>
<section class="ch-card ch-mb" aria-labelledby="gk-account-titel">
    <h2 class="ch-card__title" id="gk-account-titel"><?= icon('users') ?> <?= e(__t(
        'Gruppenkino',
        'Group cinema'
    )) ?></h2>
    <p class="ch-text-muted"><?= e(__t(
        'Gruppe anlegen, Code mit Freunden teilen, Sitze reservieren – jede:r zahlt den eigenen Anteil (Split-Pay).',
        'Create a group, share the code with friends, reserve seats – everyone pays their own share (split-pay).'
    )) ?></p>
</section>

<?php // --- Meine Gruppen: Abschnitt + jede Gruppe einzeln auf-/zuklappbar --- ?>
<details class="ch-card ch-mb" id="gk-meine" <?= $gkMeineGruppen !== [] ? 'open' : '' ?>>
    <summary class="ch-card__title"><?= e(__t('Meine Gruppen', 'My groups')) ?>
        (<?= count($gkMeineGruppen) ?>)</summary>

    <?php if ($gkMeineGruppen === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Noch keine Gruppenbuchungen – lege unten eine Gruppe an oder tritt mit einem Code bei.',
            'No group bookings yet – create a group below or join with a code.'
        )) ?></p>
    <?php else : ?>
        <?php foreach ($gkMeineGruppen as $g) :
            $istErsteller = (int)$g['creator_member_id'] === $gkBenutzerId;
            $status = (string)$g['status'];
            $anzahl = max(1, (int)$g['quantity']);
            $bezahlt = (int)$g['Bezahlt'];
            $anteil = round((float)$g['total_amount'] / $anzahl, 2);
            $offen = round($anteil * max(0, $anzahl - $bezahlt), 2);
            $meinStatus = (string)($g['MeinStatus'] ?? '');
            $istTeilnehmer = $meinStatus !== '';
            $codeAktiv = $gkCode !== '' && $gkCode === strtoupper((string)$g['code']);
            ?>
        <details class="ch-card ch-mb" id="gk-gruppe-<?= e((string)$g['code']) ?>"
            <?= $codeAktiv ? 'open' : '' ?>>
            <summary class="ch-card__title">
                <code><?= e((string)$g['code']) ?></code> · <?= e((string)$g['title']) ?>
                <span class="ch-badge"><?= e($status) ?></span>
                <span class="ch-badge<?= $bezahlt >= $anzahl ? ' ch-badge--ok' : '' ?>">
                    <?= $bezahlt ?>/<?= $anzahl ?> <?= e(__t('bezahlt', 'paid')) ?></span>
            </summary>
            <p class="ch-text-muted">
                <?= e((string)($g['FilmTitel'] ?? '–')) ?>
                · <?= e(date('d.m.Y', strtotime((string)$g['date']))) ?>
                <?= e(substr((string)$g['screening_time'], 0, 5)) ?>
                · <?= e(__t('Saal', 'Hall')) ?> <?= e((string)($g['SaalName'] ?? '–')) ?>
            </p>
            <p>
                <?= e(__t('Anteil', 'Share')) ?>:
                <strong><?= e(number_format($anteil, 2, ',', '.')) ?> €</strong>
                · <?= e(__t('Offen', 'Open')) ?>:
                <strong><?= e(number_format($offen, 2, ',', '.')) ?> €</strong>
                · <?= e(__t('Gesamt', 'Total')) ?>:
                <?= e(number_format((float)$g['total_amount'], 2, ',', '.')) ?> €
                <?php if ($istErsteller) : ?>
                    · <span class="ch-badge"><?= e(__t('von dir erstellt', 'created by you')) ?></span>
                <?php endif; ?>
            </p>
            <div class="ch-table-scroll">
                <table class="ch-table ch-table--compact">
                    <thead><tr>
                        <th><?= e(__t('Teilnehmer', 'Participant')) ?></th>
                        <th><?= e(__t('Status', 'Status')) ?></th>
                        <th><?= e(__t('Anteil', 'Share')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($g['Teilnehmer'] as $t) : ?>
                        <tr>
                            <td>
                                <?= e((string)$t['name']) ?><?php if ((int)($t['member_id'] ?? 0) === $gkBenutzerId) : ?>
                                    (<strong><?= e(__t('du', 'you')) ?></strong>)<?php endif; ?>
                            </td>
                            <td><span class="ch-badge"><?= e((string)$t['status']) ?></span></td>
                            <td><?= e(number_format((float)($t['share_amount'] ?? 0), 2, ',', '.')) ?> €</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($g['Sitze'] !== []) : ?>
                <p><?= e(__t('Reservierte Sitze:', 'Reserved seats:')) ?>
                    <code><?php
                        $sitzListe = [];
                        foreach ($g['Sitze'] as $s) {
                            $sitzListe[] = __t('Reihe', 'Row') . ' ' . (int)$s['seat_row']
                                . ' / ' . __t('Platz', 'Seat') . ' ' . (int)$s['seat_column'];
                        }
                        echo e(implode(', ', $sitzListe));
                    ?></code></p>
            <?php else : ?>
                <p class="ch-text-muted"><small><?= e(__t(
                    'Noch keine Sitze reserviert – der/die Ersteller:in kann den Sitzblock reservieren.',
                    'No seats reserved yet – the creator can reserve the seat block.'
                )) ?></small></p>
            <?php endif; ?>

            <p class="ch-text-muted"><small><?= e(__t('Code zum Beitreten:', 'Code to join:')) ?>
                <code><?= e((string)$g['code']) ?></code></small></p>

            <div class="ch-actionbar">
                <?php if ($istErsteller && $g['Sitze'] === [] && $status !== 'storniert') : ?>
                    <form method="post" action="<?= e(seite('account') . '&tab=gruppenkino') ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aktion" value="gruppe_reservieren">
                        <input type="hidden" name="code" value="<?= e((string)$g['code']) ?>">
                        <button class="ch-btn" type="submit"><?= e(__t(
                            'Sitze reservieren',
                            'Reserve seats'
                        )) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($istTeilnehmer && $meinStatus !== 'bezahlt' && $status !== 'storniert') : ?>
                    <form method="post" action="<?= e(seite('account') . '&tab=gruppenkino') ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aktion" value="gruppe_zahlen">
                        <input type="hidden" name="code" value="<?= e((string)$g['code']) ?>">
                        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
                            'Anteil zahlen',
                            'Pay share'
                        )) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($istTeilnehmer && !$istErsteller && $meinStatus !== 'bezahlt' && $status !== 'storniert') : ?>
                    <form method="post" action="<?= e(seite('account') . '&tab=gruppenkino') ?>"
                          onsubmit="return confirm('<?= e(__t(
                              'Gruppe wirklich verlassen? Dein Platz wird wieder frei.',
                              'Really leave the group? Your slot becomes free again.'
                          )) ?>');">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aktion" value="gruppe_verlassen">
                        <input type="hidden" name="code" value="<?= e((string)$g['code']) ?>">
                        <button class="ch-btn" type="submit"><?= e(__t(
                            'Gruppe verlassen',
                            'Leave group'
                        )) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($istErsteller && !in_array($status, ['storniert', 'bezahlt'], true)) : ?>
                    <form method="post" action="<?= e(seite('account') . '&tab=gruppenkino') ?>"
                          onsubmit="return confirm('<?= e(__t(
                              'Gruppe wirklich stornieren? Die Sitze werden freigegeben.',
                              'Really cancel the group? The seats will be released.'
                          )) ?>');">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aktion" value="gruppe_stornieren">
                        <input type="hidden" name="code" value="<?= e((string)$g['code']) ?>">
                        <button class="ch-btn ch-btn--danger" type="submit"><?= e(__t(
                            'Gruppe stornieren',
                            'Cancel group'
                        )) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </details>
        <?php endforeach; ?>
    <?php endif; ?>
</details>

<?php // --- Gruppe erstellen (auf-/zuklappbar) --- ?>
<details class="ch-card ch-mb" id="gk-erstellen" <?= $gkMeineGruppen === [] ? 'open' : '' ?>>
    <summary class="ch-card__title"><?= e(__t('Gruppe erstellen', 'Create a group')) ?></summary>
    <form class="ch-form" method="post" action="<?= e(seite('account') . '&tab=gruppenkino') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="gruppe_anlegen">
        <div class="ch-field">
            <label class="ch-label" for="gk-vorstellung"><?= e(__t(
                'Film & Vorstellung',
                'Film & screening'
            )) ?></label>
            <select class="ch-input" id="gk-vorstellung" name="auffuehrung" required>
                <option value="">— <?= e(__t('Bitte wählen', 'Please choose')) ?> —</option>
                <?php foreach ($gkFilme as $film) : ?>
                    <optgroup label="<?= e($film['titel']) ?> (FSK <?= (int)$film['fsk'] ?>)">
                        <?php foreach ($film['vorstellungen'] as $v) : ?>
                            <option value="<?= (int)$v['id'] ?>">
                                <?= e(date('d.m.Y', strtotime($v['datum']))) ?>
                                <?= e(substr($v['uhrzeit'], 0, 5)) ?> · <?= e($v['saal']) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="gk-anzahl"><?= e(__t(
                    'Teilnehmer',
                    'Participants'
                )) ?> (2–<?= $gkMaxTeilnehmer ?>)</label>
                <input class="ch-input" id="gk-anzahl" type="number" name="anzahl"
                       min="2" max="<?= $gkMaxTeilnehmer ?>" value="4" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gk-titel"><?= e(__t(
                    'Titel (optional)',
                    'Title (optional)'
                )) ?></label>
                <input class="ch-input" id="gk-titel" type="text" name="titel" maxlength="120"
                       placeholder="<?= e(__t(
                           'z. B. Geburtstag Samstag',
                           'e.g. birthday Saturday'
                       )) ?>">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
            'Gruppe erstellen',
            'Create group'
        )) ?></button>
    </form>
</details>

<?php // --- Gruppe beitreten (auf-/zuklappbar) --- ?>
<details class="ch-card" id="gk-beitreten">
    <summary class="ch-card__title"><?= e(__t('Gruppe beitreten', 'Join a group')) ?></summary>
    <form class="ch-form" method="post" action="<?= e(seite('account') . '&tab=gruppenkino') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="gruppe_beitreten">
        <div class="ch-field">
            <label class="ch-label" for="gk-code"><?= e(__t('Gruppen-Code', 'Group code')) ?></label>
            <input class="ch-input" id="gk-code" type="text" name="code"
                   maxlength="20" placeholder="GRP-XXXXXX" required>
        </div>
        <button class="ch-btn" type="submit"><?= e(__t('Beitreten', 'Join')) ?></button>
    </form>
</details>
