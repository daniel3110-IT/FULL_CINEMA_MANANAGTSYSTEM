<?php

/**
 * Partial: Filmarchiv → "Film-Kollektionen" tab (Rev. 102, Slice 4).
 *
 * Full film-collection management merged into the Filmarchiv; the former
 * standalone "Film-Kollektionen" nav entry was removed (the admin_collections
 * route stays functional for old bookmarks). POST actions unchanged:
 * koll_erstellen · koll_aktiv · koll_loeschen (handled by controllers/admin_films.php).
 *
 * Variables: $kollektionen (from controllers/admin_films.php, ansicht=archiv).
 */

declare(strict_types=1);
?>
<section class="ch-card ch-mb" aria-labelledby="fak-title">
    <h2 class="ch-card__title" id="fak-title">
        <?= e(__t('Film-Kollektionen verwalten', 'Manage film collections')) ?> (<?= count($kollektionen) ?>)
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Kollektionen bündeln Filme zu Themenwochen, Regie-Specials oder Reihen. Ordne Filme im Tab „Alle Filme“ direkt in der Tabellenspalte „Klassiker / Kollektionen“ zu.',
            'Collections bundle films into theme weeks, director spotlights or series. Assign films in the “All films” tab directly in the “Classics / Collections” table column.'
        )) ?>
    </p>
    <?php if ($kollektionen !== []) : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Name', 'Name')) ?></th>
                    <th><?= e(__t('Typ', 'Type')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($kollektionen as $k) : ?>
                    <tr>
                        <td><?= e((string)$k['name']) ?></td>
                        <td><span class="ch-badge"><?= e((string)$k['type']) ?></span></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="koll_aktiv">
                                <input type="hidden" name="id_kollektion" value="<?= (int)$k['collection_id'] ?>">
                                <button class="ch-badge ch-badge--<?= !empty($k['is_active']) ? 'ok' : 'storniert' ?>" type="submit">
                                    <?= !empty($k['is_active']) ? e(__t('aktiv', 'active')) : e(__t('inaktiv', 'inactive')) ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:inline"
                                  onsubmit="return confirm('<?= e((string)$k['name']) ?> <?= e(__t('wirklich löschen?', 'really delete?')) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="koll_loeschen">
                                <input type="hidden" name="id_kollektion" value="<?= (int)$k['collection_id'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                    <?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Film-Kollektionen vorhanden.', 'No film collections yet.')) ?></p>
    <?php endif; ?>
    <h3 class="ch-subsubtitle"><?= e(__t('Neue Kollektion anlegen', 'Create new collection')) ?></h3>
    <form class="ch-form ch-form--inline" method="post" action="<?= e(seite('admin_films_archive')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="koll_erstellen">
        <div class="ch-field">
            <label class="ch-label" for="koll-name"><?= e(__t('Name', 'Name')) ?></label>
            <input class="ch-input" id="koll-name" name="name" maxlength="120" required>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="koll-typ"><?= e(__t('Typ', 'Type')) ?></label>
            <select class="ch-input" id="koll-typ" name="typ">
                <option value="theme_week"><?= e(__t('Themenwoche', 'Theme week')) ?></option>
                <option value="director_spotlight"><?= e(__t('Regie-Spotlight', 'Director spotlight')) ?></option>
                <option value="genre_series"><?= e(__t('Genre-Reihe', 'Genre series')) ?></option>
                <option value="oscar_winners"><?= e(__t('Oscar-Gewinner', 'Oscar winners')) ?></option>
                <option value="restored_4k"><?= e(__t('Restauriert in 4K', 'Restored 4K')) ?></option>
                <option value="special_event"><?= e(__t('Special-Event', 'Special event')) ?></option>
            </select>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('Anlegen', 'Create')) ?></button>
    </form>
</section>
