<?php

/**
 * Partial: CineClub wallet — tier status, rewards catalog, own vouchers, history.
 * Variables: $loyalty (member_loyalty_uebersicht()).
 */

declare(strict_types=1);

?>
<section class="ch-card ch-mb" aria-labelledby="club-status-titel">
    <h2 class="ch-card__title" id="club-status-titel"><?= icon('star') ?> CineClub-Status</h2>
    <p>
        Stufe: <span class="ch-badge ch-badge--ok"><?= e((string)$loyalty['bezeichnung']) ?></span>
        · Punkte: <strong><?= (int)$loyalty['punkte'] ?></strong>
    </p>
    <?php if ($loyalty['naechste_stufe'] !== null) : ?>
        <p class="ch-text-muted">
            Nächste Stufe: <?= e((string)$loyalty['naechste_stufe']['bezeichnung']) ?>
            (noch <?= (int)$loyalty['naechste_stufe']['fehlend'] ?> Punkte)
        </p>
    <?php endif; ?>
    <?php if ($loyalty['vorteile'] !== []) : ?>
        <ul>
            <?php foreach ($loyalty['vorteile'] as $vorteil) : ?>
                <li><?= e((string)$vorteil) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="ch-card ch-mb" aria-labelledby="club-praemien-titel">
    <h2 class="ch-card__title" id="club-praemien-titel">Prämien einlösen</h2>
    <table class="ch-table">
        <thead>
            <tr><th>Prämie</th><th>Punkte</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($loyalty['praemien'] as $p) : ?>
            <tr>
                <td>
                    <?= e((string)$p['Name']) ?>
                    <?php if (!empty($p['Beschreibung'])) : ?>
                        <br><span class="ch-text-muted"><?= e((string)$p['Beschreibung']) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= (int)$p['PunkteKosten'] ?></td>
                <td>
                    <form method="post" action="<?= e(seite('member')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="aktion" value="praemie">
                        <input type="hidden" name="id_praemie" value="<?= (int)$p['ID_Praemie'] ?>">
                        <button class="ch-btn" type="submit"
                            <?= (int)$loyalty['punkte'] < (int)$p['PunkteKosten'] ? 'disabled' : '' ?>>
                            Einlösen
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="ch-card ch-mb" aria-labelledby="club-vouchers-titel">
    <h2 class="ch-card__title" id="club-vouchers-titel">Meine Prämien-Gutscheine</h2>
    <?php if ($loyalty['vouchers'] === []) : ?>
        <p class="ch-text-muted">Noch keine Prämien eingelöst.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Code</th><th>Prämie</th><th>Status</th><th>Gültig bis</th></tr></thead>
            <tbody>
            <?php foreach ($loyalty['vouchers'] as $v) : ?>
                <tr>
                    <td><code><?= e((string)$v['Code']) ?></code></td>
                    <td><?= e((string)$v['Name']) ?></td>
                    <td><span class="ch-badge"><?= e((string)$v['Status']) ?></span></td>
                    <td><?= !empty($v['GueltigBis'])
                        ? e(date('d.m.Y', strtotime((string)$v['GueltigBis']))) : '–' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="ch-card" aria-labelledby="club-historie-titel">
    <h2 class="ch-card__title" id="club-historie-titel">Punktehistorie</h2>
    <?php if ($loyalty['historie'] === []) : ?>
        <p class="ch-text-muted">Noch keine Punktebewegungen.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Datum</th><th>Quelle</th><th>Punkte</th><th>Notiz</th></tr></thead>
            <tbody>
            <?php foreach ($loyalty['historie'] as $h) : ?>
                <tr>
                    <td><?= e(date('d.m.Y', strtotime((string)$h['Erstellt']))) ?></td>
                    <td><?= e((string)$h['Quelle']) ?></td>
                    <td><?= (int)$h['Punkte'] ?></td>
                    <td><?= e((string)($h['Notiz'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
