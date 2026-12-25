<?php

/**
 * View: gruppenkino (Rev. 80) — public Gruppenkino (universal access).
 * Variables from app/controllers/gruppenkino.php:
 * $gruppenFilme, $meineGruppen, $gruppe, $codeParam, $benutzerId, $fehler, $meldungen.
 */

declare(strict_types=1);
?>

<h1 class="ch-title"><?= icon('users') ?> Gruppenkino</h1>
<p class="ch-text-muted"><?= e(__t(
    'Gruppenbuchungen für alle – ohne Account (Kasse), mit Account oder als Mitglied.',
    'Group bookings for everyone – without an account (box office), with an account or as a member.'
)) ?></p>

<?php foreach ($fehler as $f) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php foreach ($meldungen as $m) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($m) ?></div>
<?php endforeach; ?>

<section class="ch-card ch-mb" aria-labelledby="gk-erst-titel">
    <h2 class="ch-card__title" id="gk-erst-titel"><?= e(__t(
        'Gruppenkino starten',
        'Start a group cinema trip'
    )) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('gruppenkino')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="gruppe_anlegen">
        <div class="ch-field">
            <label class="ch-label" for="gk-vorstellung"><?= e(__t('Film & Vorstellung', 'Film & screening')) ?></label>
            <select class="ch-input" id="gk-vorstellung" name="auffuehrung" required>
                <option value="">— <?= e(__t('Bitte wählen', 'Please choose')) ?> —</option>
                <?php foreach ($gruppenFilme as $film) : ?>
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
                <label class="ch-label" for="gk-anzahl"><?= e(__t('Teilnehmer (2–8)', 'Participants (2–8)')) ?></label>
                <input class="ch-input" id="gk-anzahl" type="number" name="anzahl"
                       min="2" max="8" value="4" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gk-titel"><?= e(__t('Titel (optional)', 'Title (optional)')) ?></label>
                <input class="ch-input" id="gk-titel" type="text" name="titel" maxlength="120"
                       placeholder="<?= e(__t('z. B. Geburtstag Samstag', 'e.g. birthday Saturday')) ?>">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
            'Gruppe erstellen',
            'Create group'
        )) ?></button>
        <?php if ($benutzerId === null) : ?>
            <p class="ch-text-muted"><small><?= e(__t(
                'Als Gast erhältst du einen Code, den du an der Kasse einlöst – oder du meldest dich an, '
                . 'um online beizutreten und zu bezahlen.',
                'As a guest you receive a code to redeem at the box office – or log in to join and pay online.'
            )) ?></small></p>
        <?php endif; ?>
    </form>
</section>

<section class="ch-card ch-mb" aria-labelledby="gk-join-titel">
    <h2 class="ch-card__title" id="gk-join-titel"><?= e(__t('Gruppe beitreten', 'Join a group')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('gruppenkino')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="gruppe_beitreten">
        <div class="ch-field">
            <label class="ch-label" for="gk-code"><?= e(__t('Gruppen-Code', 'Group code')) ?></label>
            <input class="ch-input" id="gk-code" type="text" name="code"
                   maxlength="20" placeholder="GRP-XXXXXX" required>
        </div>
        <button class="ch-btn" type="submit"><?= e(__t('Beitreten', 'Join')) ?></button>
        <?php if ($benutzerId === null) : ?>
            <p class="ch-text-muted"><small><?= e(__t(
                'Zum Beitreten ist ein Login nötig – oder den Code direkt an der Kasse vorzeigen.',
                'Logging in is required to join – or show the code directly at the box office.'
            )) ?></small></p>
        <?php endif; ?>
    </form>
</section>

<?php if ($benutzerId !== null) : ?>
<section class="ch-card ch-mb" aria-labelledby="gk-meine-titel">
    <h2 class="ch-card__title" id="gk-meine-titel"><?= e(__t('Meine Gruppen', 'My groups')) ?></h2>
    <?php if ($meineGruppen === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Noch keine Gruppenbuchungen.',
            'No group bookings yet.'
        )) ?></p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Code', 'Code')) ?></th>
                <th><?= e(__t('Titel', 'Title')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Gesamt', 'Total')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($meineGruppen as $g) : ?>
                <tr>
                    <td>
                        <a href="<?= e(seite('gruppenkino') . '&code=' . urlencode((string)$g['code'])) ?>">
                            <code><?= e((string)$g['code']) ?></code>
                        </a>
                    </td>
                    <td><?= e((string)$g['title']) ?></td>
                    <td><span class="ch-badge"><?= e((string)$g['status']) ?></span></td>
                    <td><?= e(number_format((float)$g['total_amount'], 2, ',', '.')) ?> €</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($gruppe !== null) : ?>
<?php
$g0 = $gruppe['gruppe'];
$istTeilnehmer = false;
$eigenerStatus = '';
if ($benutzerId !== null) {
    foreach ($gruppe['teilnehmer'] as $t) {
        if ((int)($t['member_id'] ?? 0) === (int)$benutzerId) {
            $istTeilnehmer = true;
            $eigenerStatus = (string)$t['status'];
        }
    }
}
?>
<section class="ch-card" aria-labelledby="gk-detail-titel">
    <h2 class="ch-card__title" id="gk-detail-titel">
        Gruppe <code><?= e((string)$g0['code']) ?></code> – <?= e((string)$g0['title']) ?>
        <span class="ch-badge"><?= e((string)$g0['status']) ?></span>
    </h2>
    <p class="ch-text-muted">
        <?= e((string)($g0['FilmTitel'] ?? '')) ?>
        · <?= e(date('d.m.Y', strtotime((string)$g0['date']))) ?>
        <?= e(substr((string)$g0['screening_time'], 0, 5)) ?>
        · Saal <?= e((string)($g0['SaalName'] ?? '–')) ?>
        · Anteil: <?= e(number_format((float)$g0['total_amount'] / max(1, $gruppe['anzahl']), 2, ',', '.')) ?> €
    </p>
    <table class="ch-table">
        <thead><tr><th><?= e(__t('Teilnehmer', 'Participant')) ?></th>
            <th><?= e(__t('Status', 'Status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($gruppe['teilnehmer'] as $t) : ?>
            <tr>
                <td><?= e((string)$t['name']) ?></td>
                <td><span class="ch-badge"><?= e((string)$t['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($benutzerId !== null) : ?>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem;">
        <?php if ((int)$g0['creator_member_id'] === (int)$benutzerId && $gruppe['sitze'] === []
               && (string)$g0['status'] !== 'storniert') : ?>
            <form method="post" action="<?= e(seite('gruppenkino')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_reservieren">
                <input type="hidden" name="code" value="<?= e((string)$g0['code']) ?>">
                <button class="ch-btn" type="submit"><?= e(__t('Sitze reservieren', 'Reserve seats')) ?></button>
            </form>
        <?php endif; ?>
        <?php if (!$istTeilnehmer && !in_array((string)$g0['status'], ['storniert', 'bezahlt'], true)) : ?>
            <form method="post" action="<?= e(seite('gruppenkino')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_beitreten">
                <input type="hidden" name="code" value="<?= e((string)$g0['code']) ?>">
                <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Beitreten', 'Join')) ?></button>
            </form>
        <?php endif; ?>
        <?php if ($istTeilnehmer && $eigenerStatus !== 'bezahlt'
               && (string)$g0['status'] !== 'storniert') : ?>
            <form method="post" action="<?= e(seite('gruppenkino')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_zahlen">
                <input type="hidden" name="code" value="<?= e((string)$g0['code']) ?>">
                <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t(
                    'Anteil zahlen',
                    'Pay share'
                )) ?></button>
            </form>
        <?php endif; ?>
    </div>
    <?php else : ?>
    <p class="ch-text-muted"><small><?= e(__t(
        'Als Gast: Code an der Kasse vorzeigen, um beizutreten und zu bezahlen.',
        'As a guest: show the code at the box office to join and pay.'
    )) ?></small></p>
    <?php endif; ?>
</section>
<?php endif; ?>

