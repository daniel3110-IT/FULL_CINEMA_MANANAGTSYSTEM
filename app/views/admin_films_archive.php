<?php

/**
 * View: admin_films_archive (Rev. 66, Slice 4) – reine Ausgabe.
 * Dedicated Filmarchiv management: full-text search + multi-criteria filter
 * bar, archive/unarchive, delete, categorisation (genre, classics, film
 * collections), and consolidated Film-Kollektionen management.
 * No "create new film" form here — creation belongs exclusively to "Filme".
 * Variables delivered by app/controllers/admin_films.php (ansicht=archiv).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Management-Interface: Filmarchiv', 'Management Interface: Film archive')) ?></h1><?php
endif; ?>

<?php foreach ($fehler as $f) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php foreach ($erfolg as $f) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div>
<?php endforeach; ?>

<div class="ch-actionbar">
    <a class="ch-btn" href="<?= e(seite('admin_films')) ?>">
        <?= icon('plus') ?><?= e(__t('Neue Filme anlegen unter „Filme“', 'Create new films under “Films”')) ?>
    </a>
    <span class="ch-actionbar__spacer"></span>
    <small class="ch-text-muted"><?= e(__t(
        'Archivierte Filme sind öffentlich nicht sichtbar; Poster liegen in',
        'Archived films are not publicly visible; posters are stored in'
    )) ?> <code>archiveposter/</code> <?= e(__t('und werden beim Reaktivieren zurückgeholt.', 'and are restored on reactivation.')) ?></small>
</div>

<!-- Rev. 66 (Slice 4): comprehensive search & filter bar -->
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Suche & Filter', 'Search & filters')) ?></h2>
    <form class="ch-form" method="get" action="index.php">
        <input type="hidden" name="seite" value="admin_films_archive">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="af-suche"><?= e(__t('Volltextsuche (Titel, Regie, Cast, Genre, Beschreibung)', 'Full-text search (title, director, cast, genre, description)')) ?></label>
                <input class="ch-input" id="af-suche" name="suche" type="search" maxlength="100"
                       value="<?= e($archivFilter['suche']) ?>"
                       placeholder="<?= e(__t('z. B. Titel, Regisseur oder Stichwort …', 'e.g. title, director or keyword …')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="af-status"><?= e(__t('Bestand', 'Stock')) ?></label>
                <select class="ch-input" id="af-status" name="status">
                    <option value="archiviert" <?= $archivFilter['status'] === 'archiviert' ? 'selected' : '' ?>>
                        <?= e(__t('Nur archivierte Filme', 'Archived films only')) ?></option>
                    <option value="aktiv" <?= $archivFilter['status'] === 'aktiv' ? 'selected' : '' ?>>
                        <?= e(__t('Nur aktive Filme', 'Active films only')) ?></option>
                    <option value="alle" <?= $archivFilter['status'] === 'alle' ? 'selected' : '' ?>>
                        <?= e(__t('Alle Filme', 'All films')) ?></option>
                </select>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="af-genre"><?= e(__t('Genre', 'Genre')) ?></label>
                <select class="ch-input" id="af-genre" name="genre">
                    <option value=""><?= e(__t('Alle Genres', 'All genres')) ?></option>
                    <?php foreach ($genreOptionen as $g) : ?>
                        <option value="<?= e((string)$g) ?>" <?= $archivFilter['genre'] === (string)$g ? 'selected' : '' ?>>
                            <?= e((string)$g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="af-jahr"><?= e(__t('Erscheinungsjahr', 'Release year')) ?></label>
                <select class="ch-input" id="af-jahr" name="jahr">
                    <option value="0"><?= e(__t('Alle Jahre', 'All years')) ?></option>
                    <?php foreach ($jahrOptionen as $j) : ?>
                        <option value="<?= (int)$j ?>" <?= $archivFilter['jahr'] === (int)$j ? 'selected' : '' ?>>
                            <?= (int)$j ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="af-format"><?= e(__t('Format', 'Format')) ?></label>
                <?php // Rev. 66 (Slice 5): IMAX variants included in the format filter. ?>
                <select class="ch-input" id="af-format" name="format">
                    <option value=""><?= e(__t('Alle Formate', 'All formats')) ?></option>
                    <?php foreach (['2D', '3D', 'IMAX', '2D+IMAX', '3D+IMAX'] as $fOpt) : ?>
                        <option value="<?= e($fOpt) ?>" <?= $archivFilter['format'] === $fOpt ? 'selected' : '' ?>>
                            <?= e($fOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="af-kollektion"><?= e(__t('Film-Kollektion', 'Film collection')) ?></label>
                <select class="ch-input" id="af-kollektion" name="kollektion">
                    <option value="0"><?= e(__t('Alle Kollektionen', 'All collections')) ?></option>
                    <?php foreach ($kollektionen as $k) : ?>
                        <option value="<?= (int)$k['collection_id'] ?>"
                            <?= $archivFilter['kollektion'] === (int)$k['collection_id'] ? 'selected' : '' ?>>
                            <?= e((string)$k['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="af-klassiker"><?= e(__t('Klassiker', 'Classics')) ?></label>
                <select class="ch-input" id="af-klassiker" name="klassiker">
                    <option value="" <?= $archivFilter['klassiker'] === '' ? 'selected' : '' ?>>
                        <?= e(__t('Alle', 'All')) ?></option>
                    <option value="ja" <?= $archivFilter['klassiker'] === 'ja' ? 'selected' : '' ?>>
                        <?= e(__t('Nur Klassiker', 'Classics only')) ?></option>
                    <option value="nein" <?= $archivFilter['klassiker'] === 'nein' ? 'selected' : '' ?>>
                        <?= e(__t('Keine Klassiker', 'No classics')) ?></option>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="af-sort">
                    <?= e(__t('Sortierung / Gruppierung', 'Sorting / grouping')) ?></label>
                <select class="ch-input" id="af-sort" name="sort">
                    <option value="titel" <?= $archivFilter['sort'] === 'titel' ? 'selected' : '' ?>>
                        <?= e(__t('Titel', 'Title')) ?></option>
                    <option value="jahr" <?= $archivFilter['sort'] === 'jahr' ? 'selected' : '' ?>>
                        <?= e(__t('Erscheinungsjahr', 'Release year')) ?></option>
                    <option value="klassiker" <?= $archivFilter['sort'] === 'klassiker' ? 'selected' : '' ?>>
                        <?= e(__t('Klassiker zuerst', 'Classics first')) ?></option>
                    <option value="kollektion" <?= $archivFilter['sort'] === 'kollektion' ? 'selected' : '' ?>>
                        <?= e(__t('Nach Kollektion (Gruppierung)', 'By collection (grouping)')) ?></option>
                </select>
            </div>
        </div>
        <p class="ch-stack-inline">
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= icon('check') ?><?= e(__t('Filtern & sortieren', 'Filter & sort')) ?></button>
            <a class="ch-btn" href="<?= e(seite('admin_films_archive')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
            <span class="ch-text-muted"><small><?= count($filme) ?> <?= e(__t('Film(e) gefunden', 'film(s) found')) ?></small></span>
        </p>
    </form>
</section>

<!-- Rev. 66 (Slice 4): archive results — management actions per row -->
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Filme im Archiv', 'Films in the archive')) ?></h2>
    <?php if ($filme === []) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('film') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Keine Filme für die aktuellen Filter gefunden.', 'No films found for the current filters.')) ?></span>
            <span class="ch-empty__text"><?= e(__t('Passe Suche oder Filter an – oder lege unter „Filme“ einen neuen Film an.', 'Adjust search or filters — or create a new film under “Films”.')) ?></span>
        </div>
    <?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Titel', 'Title')) ?></th>
                <th>Genre</th>
                <th><?= e(__t('Format/Sprache', 'Format/Language')) ?></th>
                <th>FSK</th>
                <th class="ch-hide-sm"><?= e(__t('Preise', 'Prices')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Klassiker / Kollektionen', 'Classics / Collections')) ?></th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($filme as $f) : ?>
                <tr>
                    <td>
                        <?= e($f['title']) ?>
                        <?php if (!empty($f['director'])) : ?>
                            <br><small class="ch-text-muted"><?= e((string)$f['director']) ?></small>
                        <?php endif; ?>
                        <?php if (!empty($f['release_year'])) : ?>
                            <small class="ch-text-muted">· <?= (int)$f['release_year'] ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php // Rev. 66 (Slice 4): inline genre categorisation. ?>
                        <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:flex;gap:0.25rem;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="archiv_genre_set">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <input class="ch-input" style="width:9rem;padding:0.2rem 0.4rem;" name="genre"
                                   maxlength="60" value="<?= e((string)$f['genre']) ?>"
                                   aria-label="<?= e(__t('Genre', 'Genre')) ?>">
                            <button class="ch-btn ch-btn--small" type="submit"
                                    title="<?= e(__t('Genre speichern', 'Save genre')) ?>"><?= icon('check') ?></button>
                        </form>
                    </td>
                    <td>
                        <span class="ch-badge"><?= e((string)$f['format']) ?></span>
                        <span class="ch-badge"><?= e((string)$f['language']) ?></span>
                    </td>
                    <td><?= e(__t('ab', 'from')) ?> <?= (int)$f['age_rating'] ?></td>
                    <td class="ch-hide-sm"><?= number_format((float)$f['price'], 2, ',', '.') ?> € /
                        <?= e(__t('Loge', 'Box')) ?> <?= number_format((float)$f['loge_price'], 2, ',', '.') ?> €</td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_films_archive')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="aktiv_toggle">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <button class="ch-badge ch-badge--<?= (int)$f['is_active'] === 1 ? 'ok' : 'storniert' ?>"
                                    type="submit"
                                    title="<?= (int)$f['is_active'] === 1 ? e(__t('Klicken zum Archivieren', 'Click to archive')) : e(__t('Klicken zum Reaktivieren', 'Click to reactivate')) ?>">
                                <?= (int)$f['is_active'] === 1 ? e(__t('im Programm', 'in program')) : e(__t('archiviert', 'archived')) ?>
                            </button>
                        </form>
                    </td>
                    <td>
                        <?php $istKlassiker = !empty($f['is_classic']); ?>
                        <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="archiv_klassiker_toggle">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <button class="ch-badge ch-badge--<?= $istKlassiker ? 'ok' : 'storniert' ?>"
                                    type="submit"
                                    title="<?= e(__t('Klassiker-Markierung umschalten',
                                        'Toggle classics flag')) ?>">
                                <?= $istKlassiker
                                    ? e(__t('Klassiker', 'Classic'))
                                    : e(__t('kein Klassiker', 'no classic')) ?>
                            </button>
                        </form>
                        <?php foreach (($filmKollektionen[(int)$f['film_id']] ?? []) as $fk) : ?>
                        <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="archiv_koll_remove">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <input type="hidden" name="id_kollektion" value="<?= (int)$fk['collection_id'] ?>">
                            <button class="ch-badge" type="submit"
                                    title="<?= e(__t('Aus der Kollektion entfernen',
                                        'Remove from collection')) ?>">
                                <?= e((string)$fk['name']) ?> ×
                            </button>
                        </form>
                        <?php endforeach; ?>
                        <?php if ($kollektionen !== []) : ?>
                        <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="archiv_koll_add">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <select class="ch-input" style="width:auto;display:inline-block"
                                    name="id_kollektion"
                                    aria-label="<?= e(__t('Film-Kollektion wählen',
                                        'Choose film collection')) ?>">
                                <?php foreach ($kollektionen as $k) : ?>
                                    <option value="<?= (int)$k['collection_id'] ?>">
                                        <?= e((string)$k['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="ch-btn ch-btn--small" type="submit">
                                <?= e(__t('Zuordnen', 'Assign')) ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                    <td>
                        <!-- Rev. 11 (A7): endgültiges Löschen (serverseitig abgesichert) -->
                        <form method="post" action="<?= e(seite('admin_films_archive')) ?>" style="display:inline"
                              onsubmit="return confirm('<?= e((string)$f['title']) ?> <?= e(__t('wirklich ENDGÜLTIG löschen? Archivieren ist die sicherere Alternative.', 'really delete PERMANENTLY? Archiving is the safer alternative.')) ?>');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="film_loeschen">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"
                                    title="<?= e(__t('Nur möglich, wenn der Film in keiner Vorstellung mehr steht', 'Only possible if the film is no longer shown in any screening')) ?>">
                                <?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<!-- Rev. 66 (Slice 4): consolidated Film-Kollektionen management (the former
     standalone Film-Kollektionen page was merged into the Filmarchiv). -->
<details class="ch-card ch-mb">
    <summary class="ch-card__title"><?= e(__t('Film-Kollektionen verwalten', 'Manage film collections')) ?> (<?= count($kollektionen) ?>)</summary>
    <p class="ch-text-muted">
        <?= e(__t(
            'Kollektionen bündeln Filme zu Themenwochen, Regie-Specials oder Reihen. Ordne Filme oben direkt in der Tabellenspalte „Klassiker / Kollektionen“ zu.',
            'Collections bundle films into theme weeks, director spotlights or series. Assign films directly in the “Classics / Collections” table column above.'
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
</details>
