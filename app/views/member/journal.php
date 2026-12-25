<?php

/**
 * Partial: Film-Journal — stats, add form, recommendations, timeline.
 * Variables: $journal, $stats, $empfehlungen, $alleFilme.
 */

declare(strict_types=1);

?>
<section class="ch-card ch-mb" aria-labelledby="journal-stats-titel">
    <h2 class="ch-card__title" id="journal-stats-titel">Kino-Statistik</h2>
    <p>
        Filme im Journal: <strong><?= (int)$stats['filme'] ?></strong>
        · Ø-Bewertung: <strong><?= e(number_format((float)$stats['bewertung_schnitt'], 2, ',', '.')) ?></strong>
        · Lieblingsgenre: <strong><?= e((string)($stats['top_genre'] !== '' ? $stats['top_genre'] : '–')) ?></strong>
        · Merkliste: <strong><?= (int)$stats['merkliste'] ?></strong>
        · CineClub-Punkte: <strong><?= (int)$stats['punkte'] ?></strong>
    </p>
    <div class="ch-grid ch-grid--2" style="margin-top:.75rem;">
        <div>
            <h3 class="ch-card__title" style="font-size:1rem;">Filme pro Monat (12 Monate)</h3>
            <?= $journalMonateSvg ?>
        </div>
        <div>
            <h3 class="ch-card__title" style="font-size:1rem;">Genre-Verteilung (Top 6)</h3>
            <?= $journalGenreSvg ?>
        </div>
    </div>
</section>

<section class="ch-card ch-mb" aria-labelledby="journal-add-titel">
    <h2 class="ch-card__title" id="journal-add-titel">Eintrag hinzufügen</h2>
    <form class="ch-form" method="post" action="<?= e(seite('member')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="journal_add">
        <div class="ch-field">
            <label class="ch-label" for="journal-film">Film</label>
            <select class="ch-input" id="journal-film" name="film" required>
                <?php foreach ($alleFilme as $f) : ?>
                    <option value="<?= (int)$f['film_id'] ?>"><?= e((string)$f['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="journal-datum">Besucht am</label>
                <input class="ch-input" type="date" id="journal-datum" name="besucht_am"
                       value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="journal-bewertung">Bewertung (privat)</label>
                <select class="ch-input" id="journal-bewertung" name="bewertung">
                    <option value="">– keine –</option>
                    <?php for ($i = 1; $i <= 5; $i++) : ?>
                        <option value="<?= $i ?>"><?= $i ?> / 5 ★</option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="journal-notiz">Notiz (optional)</label>
            <textarea class="ch-input" id="journal-notiz" name="notiz" rows="2"
                      maxlength="1000"></textarea>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">Speichern</button>
    </form>
</section>

<section class="ch-card ch-mb" aria-labelledby="journal-empf-titel">
    <h2 class="ch-card__title" id="journal-empf-titel">Empfehlungen für dich</h2>
    <?php if ($empfehlungen === []) : ?>
        <p class="ch-text-muted">Noch keine Empfehlungen – speichere Sitzpräferenzen oder Genres.</p>
    <?php else : ?>
        <ul>
            <?php foreach ($empfehlungen as $eFilm) : ?>
                <li>
                    <strong><?= e((string)$eFilm['title']) ?></strong>
                    <span class="ch-text-muted">· <?= e((string)$eFilm['genre']) ?>
                    · FSK <?= (int)$eFilm['age_rating'] ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="ch-card" aria-labelledby="journal-liste-titel">
    <h2 class="ch-card__title" id="journal-liste-titel">
        Mein Kino-Journal (<?= count($journal) ?>)
    </h2>
    <?php if ($journal === []) : ?>
        <p class="ch-text-muted">Noch keine Einträge – trage deinen ersten Kinobesuch ein.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Datum</th><th>Film</th><th>Bewertung</th><th>Notiz</th></tr></thead>
            <tbody>
            <?php foreach ($journal as $j) : ?>
                <tr>
                    <td><?= e(date('d.m.Y', strtotime((string)$j['visited_at']))) ?></td>
                    <td><?= e((string)$j['title']) ?></td>
                    <td><?= $j['rating'] !== null
                        ? str_repeat('★', (int)$j['rating']) : '–' ?></td>
                    <td><?= e((string)($j['note'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
