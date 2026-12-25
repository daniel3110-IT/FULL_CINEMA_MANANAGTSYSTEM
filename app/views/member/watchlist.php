<?php

/**
 * Partial: Merkliste (watchlist) — add form + entry list with remove buttons.
 * Variables: $merkliste (merkliste_filme()), $alleFilme (active film list).
 */

declare(strict_types=1);

?>
<section class="ch-card ch-mb" aria-labelledby="merkliste-add-titel">
    <h2 class="ch-card__title" id="merkliste-add-titel">Film zur Merkliste hinzufügen</h2>
    <form class="ch-form" method="post" action="<?= e(seite('member')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="watchlist_add">
        <div class="ch-field">
            <label class="ch-label" for="merk-film">Film</label>
            <select class="ch-input" id="merk-film" name="film" required>
                <?php foreach ($alleFilme as $f) : ?>
                    <option value="<?= (int)$f['film_id'] ?>"><?= e((string)$f['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">Hinzufügen</button>
    </form>
</section>

<section class="ch-card" aria-labelledby="merkliste-titel">
    <h2 class="ch-card__title" id="merkliste-titel">
        Meine Merkliste (<?= count($merkliste) ?>)
    </h2>
    <?php if ($merkliste === []) : ?>
        <p class="ch-text-muted">Noch keine Filme auf der Merkliste.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Film</th><th>Start</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($merkliste as $mFilm) :
                $kommend = !empty($mFilm['premiere_date'])
                    && strtotime((string)$mFilm['premiere_date']) > time(); ?>
                <tr>
                    <td>
                        <?= e((string)$mFilm['title']) ?>
                        <?php if ($kommend) : ?>
                            <span class="ch-badge">Kommt bald</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= !empty($mFilm['premiere_date'])
                            ? e(date('d.m.Y', strtotime((string)$mFilm['premiere_date']))) : '–' ?>
                    </td>
                    <td>
                        <form method="post" action="<?= e(seite('member')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="watchlist_remove">
                            <input type="hidden" name="film" value="<?= (int)$mFilm['film_id'] ?>">
                            <button class="ch-btn" type="submit">Entfernen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
