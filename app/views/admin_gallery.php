<?php

/**
 * View: admin_gallery (Rev. 48, M1 – Fotogalerie) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_gallery.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: Fotogalerie', 'Admin Interface: Photo gallery')) ?><?php
endif; ?>

<?php if ($gespeichertFlag) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(__t('Galerie gespeichert.', 'Gallery saved.')) ?></div>
<?php endif; ?>
<?= ch_page_feedback([], implode(' · ', $fehler), implode(' · ', $erfolg)) ?>

<?php if ($bearbeiten !== null) : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title">
            <?= e(__t('Bild bearbeiten', 'Edit photo')) ?>:
            <?= e($bearbeiten['titel_de'] !== '' ? $bearbeiten['titel_de'] : $bearbeiten['datei']) ?>
        </h2>
        <form class="ch-form" method="post" action="<?= e(seite('admin_gallery')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="speichern">
            <input type="hidden" name="id" value="<?= e($bearbeiten['id']) ?>">
            <div class="ch-field"><label class="ch-label" for="g-titel-de"><?= e(__t('Titel DE *', 'Title DE *')) ?></label>
                <input class="ch-input" id="g-titel-de" name="titel_de" maxlength="120" required
                       value="<?= e($bearbeiten['titel_de']) ?>"></div>
            <div class="ch-field"><label class="ch-label" for="g-titel-en"><?= e(__t('Titel EN (optional)', 'Title EN (optional)')) ?></label>
                <input class="ch-input" id="g-titel-en" name="titel_en" maxlength="120"
                       value="<?= e($bearbeiten['titel_en']) ?>"></div>
            <div class="ch-field"><label class="ch-label" for="g-text-de"><?= e(__t('Beschreibung DE (optional)', 'Description DE (optional)')) ?></label>
                <textarea class="ch-input" id="g-text-de" name="text_de" rows="2" maxlength="500"><?= e($bearbeiten['text_de']) ?></textarea></div>
            <div class="ch-field"><label class="ch-label" for="g-text-en"><?= e(__t('Beschreibung EN (optional)', 'Description EN (optional)')) ?></label>
                <textarea class="ch-input" id="g-text-en" name="text_en" rows="2" maxlength="500"><?= e($bearbeiten['text_en']) ?></textarea></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label" for="g-sortierung"><?= e(__t('Sortierung', 'Sort order')) ?></label>
                    <input class="ch-input" id="g-sortierung" name="sortierung" type="number" min="0" max="9999"
                           value="<?= (int)$bearbeiten['sortierung'] ?>"></div>
                <div class="ch-field">
                    <label class="ch-label" for="g-aktiv">
                        <input type="checkbox" id="g-aktiv" name="aktiv" <?= $bearbeiten['aktiv'] ? 'checked' : '' ?>>
                        <?= e(__t('aktiv (öffentlich sichtbar)', 'active (publicly visible)')) ?>
                    </label>
                </div>
            </div>
            <div class="ch-actionbar">
                <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t('Speichern', 'Save')) ?></button>
                <a class="ch-btn" href="<?= e(seite('admin_gallery')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
            </div>
        </form>
    </section>
<?php else : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title"><?= e(__t('Neues Bild hochladen', 'Upload new photo')) ?></h2>
        <form class="ch-form" method="post" enctype="multipart/form-data" action="<?= e(seite('admin_gallery')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="hinzufuegen">
            <div class="ch-field"><label class="ch-label" for="n-titel-de"><?= e(__t('Titel DE *', 'Title DE *')) ?></label>
                <input class="ch-input" id="n-titel-de" name="titel_de" maxlength="120" required></div>
            <div class="ch-field"><label class="ch-label" for="n-titel-en"><?= e(__t('Titel EN (optional)', 'Title EN (optional)')) ?></label>
                <input class="ch-input" id="n-titel-en" name="titel_en" maxlength="120"></div>
            <div class="ch-field"><label class="ch-label" for="n-text-de"><?= e(__t('Beschreibung DE (optional)', 'Description DE (optional)')) ?></label>
                <textarea class="ch-input" id="n-text-de" name="text_de" rows="2" maxlength="500"></textarea></div>
            <div class="ch-field"><label class="ch-label" for="n-text-en"><?= e(__t('Beschreibung EN (optional)', 'Description EN (optional)')) ?></label>
                <textarea class="ch-input" id="n-text-en" name="text_en" rows="2" maxlength="500"></textarea></div>
            <div class="ch-field">
                <label class="ch-label" for="n-bild"><?= e(__t('Bilddatei *', 'Image file *')) ?></label>
                <input class="ch-input" id="n-bild" name="bild_datei" type="file" required
                       accept="image/jpeg,image/png,image/webp,image/avif,image/svg+xml">
                <small class="ch-text-muted">JPG/PNG/WEBP/AVIF/SVG, max. 5 MB – <?= e(__t(
                    'wird lokal als',
                    'stored locally as'
                )) ?> media/gallery/&lt;slug&gt;_&lt;nnn&gt;.&lt;ext&gt; <?= e(__t('abgelegt.', 'saved.')) ?></small>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('Hochladen', 'Upload')) ?></button>
        </form>
    </section>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Galerie', 'Gallery')) ?> (<?= count($eintraege) ?>)</h2>
    <?php if ($eintraege === []) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('image') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Bilder in der Galerie', 'No photos in the gallery yet')) ?></span>
            <span class="ch-empty__text"><?= e(__t('Lade oben das erste Bild hoch.', 'Upload the first photo above.')) ?></span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Vorschau', 'Preview')) ?></th>
                    <th><?= e(__t('Titel DE', 'Title DE')) ?></th>
                    <th><?= e(__t('Titel EN', 'Title EN')) ?></th>
                    <th><?= e(__t('Sortierung', 'Sort order')) ?></th>
                    <th>Status</th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($eintraege as $e) : ?>
                    <tr>
                        <td>
                            <?php if (!empty($e['datei_vorhanden'])) : ?>
                                <img class="ch-photo__vorschau" src="<?= e(GALERIE_WEB . $e['datei']) ?>"
                                     alt="<?= e($e['titel_de'] !== '' ? $e['titel_de'] : $e['datei']) ?>" loading="lazy">
                            <?php else : ?>
                                <span class="ch-text-danger"><?= e(__t('Datei fehlt', 'file missing')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($e['titel_de'] !== '' ? $e['titel_de'] : '–') ?></td>
                        <td><?= e($e['titel_en'] !== '' ? $e['titel_en'] : '–') ?></td>
                        <td><?= (int)$e['sortierung'] ?></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_gallery')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="aktiv_toggle">
                                <input type="hidden" name="id" value="<?= e($e['id']) ?>">
                                <button class="ch-badge ch-badge--<?= $e['aktiv'] ? 'ok' : 'storniert' ?>" type="submit"
                                        title="<?= e(__t('Klicken zum Umschalten', 'Click to toggle')) ?>">
                                    <?= $e['aktiv'] ? 'aktiv' : 'inaktiv' ?>
                                </button>
                            </form>
                        </td>
                        <td class="ch-table__aktionen">
                            <a class="ch-btn ch-btn--small"
                               href="<?= e(seite('admin_gallery', ['edit' => $e['id']])) ?>"><?= icon('edit') ?><?= e(__t('Bearbeiten', 'Edit')) ?></a>
                            <form method="post" action="<?= e(seite('admin_gallery')) ?>"
                                  onsubmit="return confirm('<?= e(__t('Bild endgültig löschen (inkl. Datei)?', 'Delete photo permanently (incl. file)?')) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="loeschen">
                                <input type="hidden" name="id" value="<?= e($e['id']) ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="ch-text-muted"><small>
        <?= e(__t('Dateien liegen lokal unter', 'Files are stored locally under')) ?> <code>app/media/gallery/</code>
        (<?= e(__t('Namensschema', 'naming scheme')) ?> <code>&lt;slug&gt;_&lt;nnn&gt;.&lt;ext&gt;</code>).
        <?= e(__t('WebP-Sidecars erzeugt der bestehende Optimizer:', 'WebP sidecars are generated by the existing optimizer:')) ?>
        <code>php dev_and_test/tes_seed/optimize_images.php --apply</code>
    </small></p>
</section>

<?php // Phase II S2-009 (F-070): media pool browser — read-only listing of app/media. ?>
<details class="ch-card ch-mb" id="galerie-medienpool">
    <summary class="ch-card__title"><?= icon('image') ?> <?= e(__t(
        'Medienpool (app/media)',
        'Media pool (app/media)'
    )) ?> (<?= count($mediaPool ?? []) ?>)</summary>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Lese-Ansicht aller Medienordner mit Dateigröße – keine Uploads, keine Löschungen.',
            'Read-only view of all media folders with file sizes – no uploads, no deletes.'
        )) ?>
    </small></p>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Ordner', 'Folder')) ?></th>
                <th><?= e(__t('Dateien', 'Files')) ?></th>
                <th><?= e(__t('Größe', 'Size')) ?></th>
                <th><?= e(__t('Neueste Dateien', 'Newest files')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach (($mediaPool ?? []) as $mp) : ?>
                <tr>
                    <td><code>app/media/<?= e($mp['folder']) ?></code></td>
                    <td><?= (int)$mp['anzahl'] ?></td>
                    <td><?= e(media_pool_groesse((int)$mp['bytes'])) ?></td>
                    <td>
                        <?php foreach ($mp['dateien'] as $mf) : ?>
                            <small><code><?= e($mf['name']) ?></code>
                                (<?= e(media_pool_groesse((int)$mf['bytes'])) ?>)</small><br>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</details>
