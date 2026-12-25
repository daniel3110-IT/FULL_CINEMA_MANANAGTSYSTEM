<?php

/**
 * View: admin_films (Rev. 45, G8-02 Pilot-Split) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_films.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ui_accordion.php';
?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Filme', 'Admin Interface: Films')) ?></h1><?php
endif; ?>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success"><?= e($f) ?></div><?php
endforeach; ?>

<!-- Rev. 66 (Slice 4): "Filme" = create new films + view ACTIVE films only.
     The archive management (search, filter, categorise, collections) lives on
     the dedicated Filmarchiv page (admin_films_archive). -->
<div class="ch-actionbar">
    <a class="ch-btn" href="<?= e(seite('admin_films_archive')) ?>">
        <?= icon('film') ?><?= e(__t('Zum Filmarchiv', 'Go to film archive')) ?> (<?= (int)$anzArchiv ?>)
    </a>
</div>

<?php if ($bearbeiten !== null) : ?>
    <section class="ch-card">
        <h2 class="ch-card__title"><?= e(__t('Film bearbeiten:', 'Edit film:')) ?> <?= e($bearbeiten['title']) ?></h2>
        <form class="ch-form" method="post" enctype="multipart/form-data"
              action="<?= e(seite('admin_films')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="ändern">
            <input type="hidden" name="id_film" value="<?= (int)$bearbeiten['film_id'] ?>">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Titel', 'Title')) ?></label>
                <input class="ch-input" name="titel" maxlength="110" required
                       value="<?= e($bearbeiten['title']) ?>"></div>
            <div class="ch-field"><label class="ch-label">Genre</label>
                <input class="ch-input" name="genre" maxlength="25"
                       value="<?= e($bearbeiten['genre']) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('FSK (ab Jahren)', 'FSK (age rating)')) ?></label>
                <input class="ch-input" name="fsk" type="number" min="0" max="100"
                       value="<?= (int)$bearbeiten['age_rating'] ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Länge', 'Runtime')) ?></label>
                <input class="ch-input" name="laenge" maxlength="25"
                       value="<?= e($bearbeiten['duration']) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Ticket-Preis (€)', 'Ticket price (€)')) ?></label>
                <input class="ch-input" name="preis" type="number" step="0.5" min="0"
                       value="<?= e(number_format((float)$bearbeiten['price'], 2, '.', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Logen-Preis (€)', 'Box price (€)')) ?></label>
                <input class="ch-input" name="logen_preis" type="number" step="0.5" min="0"
                       value="<?= e(number_format((float)$bearbeiten['loge_price'], 2, '.', '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung', 'Description')) ?></label>
                <textarea class="ch-input" name="beschreibung" rows="3"
                          maxlength="1000"><?= e($bearbeiten['description'] ?? '') ?></textarea></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label">Format</label>
                    <?php // Rev. 66 (Slice 5): IMAX as assignable movie version. ?>
                    <select class="ch-input" name="format">
                        <?php foreach (['2D' => '2D', '3D' => '3D', 'IMAX' => 'IMAX',
                                        '2D+IMAX' => '2D + IMAX (beide Fassungen)', '3D+IMAX' => '3D + IMAX (beide Fassungen)'] as $fWert => $fLabel) : ?>
                            <option value="<?= e($fWert) ?>" <?= ($bearbeiten['format'] ?? '2D') === $fWert ? 'selected' : '' ?>>
                                <?= e($fLabel) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Sprache', 'Language')) ?></label>
                    <select class="ch-input" name="sprache">
                        <option value="DE" <?= ($bearbeiten['language'] ?? 'DE') === 'DE' ? 'selected' : '' ?>>DE (<?= e(__t('synchron', 'dubbed')) ?>)</option>
                        <option value="OV" <?= ($bearbeiten['language'] ?? '') === 'OV' ? 'selected' : '' ?>>OV (<?= e(__t('Original', 'original')) ?>)</option>
                    </select></div>
            </div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Premiere (optional)', 'Premiere (optional)')) ?></label>
                    <input class="ch-input" name="premiere" type="date"
                           value="<?= e($bearbeiten['premiere_date'] ?? '') ?>"></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Titel EN (optional, Rev. 24 i18n)', 'Title EN (optional, Rev. 24 i18n)')) ?></label>
                    <input class="ch-input" name="titel_en" maxlength="110"
                           value="<?= e($bearbeiten['title_en'] ?? '') ?>"></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung EN (optional; leer = DE wird angezeigt)', 'Description EN (optional; empty = DE is shown)')) ?></label>
                <textarea class="ch-input" name="beschreibung_en" rows="2"
                          maxlength="1000"><?= e($bearbeiten['description_en'] ?? '') ?></textarea></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Poster-URL (optional, A4/TMDB; leer = Generator-SVG)', 'Poster URL (optional, A4/TMDB; empty = generated SVG)')) ?></label>
                    <input class="ch-input" name="poster_url" type="url" maxlength="255"
                           value="<?= e($bearbeiten['poster_url'] ?? '') ?>"></div>
            </div>
            <div class="ch-field">
                <label class="ch-label"><?= e(__t('Poster-Datei hochladen (Rev. 12, optional – überschreibt die URL)', 'Upload poster file (Rev. 12, optional – overrides the URL)')) ?></label>
                <input class="ch-input" name="poster_datei" type="file"
                       accept="image/jpeg,image/png,image/webp,image/avif,image/svg+xml">
                <small class="ch-text-muted">JPG/PNG/WEBP/AVIF/SVG, max. 5 MB – <?= e(__t('wird lokal als', 'stored locally as')) ?>
                    media/movies/poster/<?= e(film_slug((string)$bearbeiten['title'])) ?>>_original.&lt;ext&gt; <?= e(__t('abgelegt.', 'saved.')) ?></small>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t('Speichern', 'Save')) ?></button>
            <a class="ch-btn" href="<?= e(seite('admin_films')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
        </form>
    </section>
<?php else : ?>
    <?php mc_accordion_start(
        'film-new',
        __t('Neuen Film anlegen', 'Create new film'),
        __t('Neu', 'New'),
        'plus'
    ); ?>
        <form class="ch-form" method="post" enctype="multipart/form-data"
              action="<?= e(seite('admin_films')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="anlegen">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Titel', 'Title')) ?></label>
                <input class="ch-input" name="titel" maxlength="110" required></div>
            <div class="ch-field"><label class="ch-label">Genre</label>
                <input class="ch-input" name="genre" maxlength="25"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('FSK (ab Jahren)', 'FSK (age rating)')) ?></label>
                <input class="ch-input" name="fsk" type="number" min="0" max="100" value="0"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Länge', 'Runtime')) ?></label>
                <input class="ch-input" name="laenge" maxlength="25" placeholder="<?= e(__t('z. B. 120 Minuten', 'e.g. 120 minutes')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Ticket-Preis (€)', 'Ticket price (€)')) ?></label>
                <input class="ch-input" name="preis" type="number" step="0.5" min="0" value="9"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Logen-Preis (€)', 'Box price (€)')) ?></label>
                <input class="ch-input" name="logen_preis" type="number" step="0.5" min="0" value="12"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung', 'Description')) ?></label>
                <textarea class="ch-input" name="beschreibung" rows="3" maxlength="1000"></textarea></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label">Format</label>
                    <?php // Rev. 66 (Slice 5): IMAX as assignable movie version. ?>
                    <select class="ch-input" name="format">
                        <option value="2D" selected>2D</option>
                        <option value="3D">3D</option>
                        <option value="IMAX">IMAX</option>
                        <option value="2D+IMAX">2D + IMAX (beide Fassungen)</option>
                        <option value="3D+IMAX">3D + IMAX (beide Fassungen)</option>
                    </select></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Sprache', 'Language')) ?></label>
                    <select class="ch-input" name="sprache">
                        <option value="DE" selected>DE (<?= e(__t('synchron', 'dubbed')) ?>)</option>
                        <option value="OV">OV (<?= e(__t('Original', 'original')) ?>)</option>
                    </select></div>
            </div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Premiere (optional)', 'Premiere (optional)')) ?></label>
                    <input class="ch-input" name="premiere" type="date"></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Titel EN (optional, Rev. 24 i18n)', 'Title EN (optional, Rev. 24 i18n)')) ?></label>
                    <input class="ch-input" name="titel_en" maxlength="110"></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung EN (optional; leer = DE wird angezeigt)', 'Description EN (optional; empty = DE is shown)')) ?></label>
                <textarea class="ch-input" name="beschreibung_en" rows="2" maxlength="1000"></textarea></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Poster-URL (optional, TMDB; leer = Generator-SVG)', 'Poster URL (optional, TMDB; empty = generated SVG)')) ?></label>
                    <input class="ch-input" name="poster_url" type="url" maxlength="255"
                           placeholder="https://image.tmdb.org/t/p/w400/…"></div>
            </div>
            <div class="ch-field">
                <label class="ch-label"><?= e(__t('Poster-Datei hochladen (Rev. 12, optional)', 'Upload poster file (Rev. 12, optional)')) ?></label>
                <input class="ch-input" name="poster_datei" type="file"
                       accept="image/jpeg,image/png,image/webp,image/avif,image/svg+xml">
                <small class="ch-text-muted">JPG/PNG/WEBP/AVIF/SVG, max. 5 MB – <?= e(__t('wird nach dem Anlegen als', 'is stored after creation as')) ?>
                    media/movies/poster/&lt;film-slug&gt;_original.&lt;ext&gt; <?= e(__t('abgelegt.', 'saved.')) ?></small>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('Film anlegen', 'Create film')) ?></button>
        </form>
    <?php mc_accordion_end(); ?>
<?php endif; ?>

<?php mc_accordion_start(
    'film-active',
    __t('Aktive Filme', 'Active films'),
    count($filme) . ' ' . __t('Filme', 'films'),
    'film'
); ?>
    <?php if ($filme === []) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('film') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Filme vorhanden.', 'No films yet.')) ?></span>
            <span class="ch-empty__text"><?= e(__t('Lege oben im Formular einen Film an.', 'Create a film with the form above.')) ?></span>
        </div>
    <?php else : ?>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t('Titel', 'Title')) ?></th><th>Genre</th><th><?= e(__t('Format/Sprache', 'Format/Language')) ?></th>
                <th>FSK</th><th class="ch-hide-sm"><?= e(__t('Preise', 'Prices')) ?></th><th><?= e(__t('Aktiv', 'Active')) ?></th>
                <th></th></tr></thead>
            <tbody>
            <?php foreach ($filme as $f) : ?>
                <tr>
                    <td><?= e($f['title']) ?></td>
                    <td><?= e($f['genre']) ?></td>
                    <td>
                        <span class="ch-badge"><?= e($f['format']) ?></span>
                        <span class="ch-badge"><?= e($f['language']) ?></span>
                        <?php if ($f['premiere_date'] !== null) : ?>
                            <br><small class="ch-text-muted">Premiere
                                <?= e(date('d.m.Y', strtotime((string)$f['premiere_date']))) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= e(__t('ab', 'from')) ?> <?= (int)$f['age_rating'] ?></td>
                    <td class="ch-hide-sm"><?= number_format((float)$f['price'], 2, ',', '.') ?> € /
                        <?= e(__t('Loge', 'Box')) ?> <?= number_format((float)$f['loge_price'], 2, ',', '.') ?> €</td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_films')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="aktiv_toggle">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <button class="ch-badge ch-badge--<?= $f['is_active'] ? 'ok' : 'storniert' ?>"
                                    type="submit"
                                    title="<?= $f['is_active'] ? e(__t('Klicken zum Archivieren', 'Click to archive')) : e(__t('Klicken zum Reaktivieren', 'Click to reactivate')) ?>">
                                <?= $f['is_active'] ? e(__t('im Programm', 'in program')) : e(__t('archiviert', 'archived')) ?>
                            </button>
                        </form>
                    </td>
                    <td>
                        <?php // Rev. 66 (Slice 4): "Filme" shows only active films — editing applies. ?>
                        <a class="ch-btn ch-btn--small"
                           href="<?= e(seite('admin_films', ['edit' => (int)$f['film_id']])) ?>"><?= icon('edit') ?><?= e(__t('Bearbeiten', 'Edit')) ?></a>
                        <!-- Rev. 11 (A7): endgültiges Löschen (serverseitig abgesichert) -->
                        <form method="post" action="<?= e(seite('admin_films')) ?>" style="display:inline"
                              onsubmit="return confirm('<?= e($f['title']) ?> <?= e(__t('wirklich ENDGÜLTIG löschen? Archivieren ist die sicherere Alternative.', 'really delete PERMANENTLY? Archiving is the safer alternative.')) ?>');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="film_loeschen">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"
                                    title="<?= e(__t('Nur möglich, wenn der Film in keiner Vorstellung mehr steht', 'Only possible if the film is no longer shown in any screening')) ?>">
                                <?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?>
                            </button>
                        </form>
                        <!-- Rev. 22 (Kundenwunsch): expliziter „Archivieren"-Button UNTERHALB
                             des Lösch-Buttons. Verschiebt den BESTEHENDEN Film (Aktiv 1→0) in
                             das Filmarchiv – es wird kein neuer Eintrag angelegt; das Poster
                             wandert mit nach archiveposter/ (Logic: aktiv_toggle). -->
                        <form method="post" action="<?= e(seite('admin_films')) ?>" style="margin-top:0.35rem"
                              onsubmit="return confirm('<?= e(__t('Diesen Film in das Archiv verschieben? Er ist danach im öffentlichen Programm nicht mehr sichtbar.', 'Move this film to the archive? It will then no longer be visible in the public program.')) ?>');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="aktiv_toggle">
                            <input type="hidden" name="id_film" value="<?= (int)$f['film_id'] ?>">
                            <button class="ch-btn ch-btn--small" type="submit"
                                    title="<?= e(__t('Verschiebt diesen Film ins Archiv (über das Status-Feld später wieder reaktivierbar)', 'Moves this film to the archive (can be reactivated later via the status field)')) ?>">
                                <?= e(__t('Archivieren', 'Archive')) ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
<?php mc_accordion_end(); ?>
