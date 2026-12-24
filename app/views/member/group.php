<?php

/**
 * Partial: Gruppenkino — create group booking, join by code, split-pay.
 * Variables: $gruppe (gruppe_details()|null), $auffuehrungen, $meineGruppen,
 *            $codeParam, $benutzerId.
 */

declare(strict_types=1);

$istTeilnehmer = false;
$eigenerStatus = '';
if ($gruppe !== null) {
    foreach ($gruppe['teilnehmer'] as $t) {
        if ((int)($t['ID_Benutzer'] ?? 0) === (int)$benutzerId) {
            $istTeilnehmer = true;
            $eigenerStatus = (string)$t['Status'];
        }
    }
}
?>
<section class="ch-card ch-mb" aria-labelledby="gruppe-erst-titel">
    <h2 class="ch-card__title" id="gruppe-erst-titel">Gruppenkino starten</h2>
    <p class="ch-text-muted">
        Wähle eine Vorstellung und die Gruppengröße – du erhältst einen Code, den du
        mit deinen Freunden teilst. Jeder zahlt seinen Anteil (Split-Pay).
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('member')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="gruppe_erstellen">
        <div class="ch-field">
            <label class="ch-label" for="gruppe-vorstellung">Vorstellung</label>
            <select class="ch-input" id="gruppe-vorstellung" name="id_auffuehrung" required>
                <?php foreach ($auffuehrungen as $vo) : ?>
                    <option value="<?= (int)$vo['ID_Auffuehrung'] ?>">
                        <?= e(date('d.m.Y', strtotime((string)$vo['Datum']))) ?>
                        <?= e(substr((string)$vo['Uhrzeit'], 0, 5)) ?> –
                        <?= e((string)$vo['Titel']) ?>
                        (Saal <?= e((string)($vo['SaalName'] ?? '–')) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="gruppe-anzahl">Teilnehmer (2–8)</label>
                <input class="ch-input" type="number" id="gruppe-anzahl" name="anzahl"
                       min="2" max="8" value="4" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gruppe-titel">Titel (optional)</label>
                <input class="ch-input" type="text" id="gruppe-titel" name="titel"
                       maxlength="120" placeholder="z. B. Geburtstag Samstag">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">Gruppe erstellen</button>
    </form>
</section>

<section class="ch-card ch-mb" aria-labelledby="gruppe-join-titel">
    <h2 class="ch-card__title" id="gruppe-join-titel">Gruppe beitreten</h2>
    <form class="ch-form" method="post" action="<?= e(seite('member')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="gruppe_beitreten">
        <div class="ch-field">
            <label class="ch-label" for="gruppe-code">Gruppen-Code</label>
            <input class="ch-input" type="text" id="gruppe-code" name="code"
                   maxlength="20" placeholder="GRP-XXXXXX" required>
        </div>
        <button class="ch-btn" type="submit">Beitreten</button>
    </form>
</section>

<section class="ch-card ch-mb" aria-labelledby="gruppe-meine-titel">
    <h2 class="ch-card__title" id="gruppe-meine-titel">Meine Gruppen</h2>
    <?php if ($meineGruppen === []) : ?>
        <p class="ch-text-muted">Noch keine Gruppenbuchungen.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Code</th><th>Titel</th><th>Status</th><th>Gesamt</th></tr></thead>
            <tbody>
            <?php foreach ($meineGruppen as $g) : ?>
                <tr>
                    <td>
                        <a href="<?= e(seite('member') . '&tab=group&code=' . urlencode((string)$g['Code'])) ?>">
                            <code><?= e((string)$g['Code']) ?></code>
                        </a>
                    </td>
                    <td><?= e((string)$g['Titel']) ?></td>
                    <td><span class="ch-badge"><?= e((string)$g['Status']) ?></span></td>
                    <td><?= e(number_format((float)$g['GesamtBetrag'], 2, ',', '.')) ?> €</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php if ($gruppe !== null) : ?>
<?php $g0 = $gruppe['gruppe']; ?>
<section class="ch-card" aria-labelledby="gruppe-detail-titel">
    <h2 class="ch-card__title" id="gruppe-detail-titel">
        Gruppe <code><?= e((string)$g0['Code']) ?></code> – <?= e((string)$g0['Titel']) ?>
        <span class="ch-badge"><?= e((string)$g0['Status']) ?></span>
    </h2>
    <p class="ch-text-muted">
        <?= e((string)($g0['FilmTitel'] ?? '')) ?>
        · <?= e(date('d.m.Y', strtotime((string)$g0['Datum']))) ?>
        <?= e(substr((string)$g0['Uhrzeit'], 0, 5)) ?>
        · Saal <?= e((string)($g0['SaalName'] ?? '–')) ?>
        · Anteil: <?= e(number_format((float)$g0['GesamtBetrag'] / max(1, $gruppe['anzahl']), 2, ',', '.')) ?> €
        · Offen: <?= e(number_format((float)$gruppe['offen_betrag'], 2, ',', '.')) ?> €
    </p>
    <p>Teilen: <code><?= e(seite('member') . '&tab=group&code=' . urlencode((string)$g0['Code'])) ?></code></p>

    <table class="ch-table">
        <thead><tr><th>Teilnehmer</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($gruppe['teilnehmer'] as $t) : ?>
            <tr>
                <td><?= e((string)$t['Name']) ?></td>
                <td><span class="ch-badge"><?= e((string)$t['Status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($gruppe['sitze'] !== []) : ?>
        <p>Sitze: <?php
            $sitzNamen = [];
            foreach ($gruppe['sitze'] as $s) {
                $sitzNamen[] = 'Reihe ' . (int)$s['Reihe'] . ' / Spalte ' . (int)$s['Spalte'];
            }
            echo e(implode(', ', $sitzNamen));
        ?></p>
    <?php endif; ?>

    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem;">
        <?php if ((int)$g0['ID_Ersteller'] === (int)$benutzerId && $gruppe['sitze'] === []
               && (string)$g0['Status'] !== 'storniert') : ?>
            <form method="post" action="<?= e(seite('member')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_reservieren">
                <input type="hidden" name="code" value="<?= e((string)$g0['Code']) ?>">
                <button class="ch-btn" type="submit">Sitze reservieren</button>
            </form>
        <?php endif; ?>
        <?php if (!$istTeilnehmer
               && !in_array((string)$g0['Status'], ['storniert', 'bezahlt'], true)) : ?>
            <form method="post" action="<?= e(seite('member')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_beitreten">
                <input type="hidden" name="code" value="<?= e((string)$g0['Code']) ?>">
                <button class="ch-btn ch-btn--primary" type="submit">Beitreten</button>
            </form>
        <?php endif; ?>
        <?php if ($istTeilnehmer && $eigenerStatus !== 'bezahlt'
               && (string)$g0['Status'] !== 'storniert') : ?>
            <form method="post" action="<?= e(seite('member')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_zahlen">
                <input type="hidden" name="code" value="<?= e((string)$g0['Code']) ?>">
                <button class="ch-btn ch-btn--primary" type="submit">Anteil zahlen</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
