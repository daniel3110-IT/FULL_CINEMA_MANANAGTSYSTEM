<?php

/**
 * View: admin_knowledge (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_knowledge.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t(
        'Admin-Interface: Wissen (Wissensbasis)',
        'Admin Interface: Knowledge (knowledge base)'
    )) ?></h1><?php
endif; ?>
<p class="ch-text-muted">
    <?= e(__t(
        'Geprüfte Artikel, aus denen der Kinobot',
        'Curated articles from which the Kinobot'
    )) ?> (<strong><?= e(__t(
        'Admin-Interface → KI',
        'Admin Interface → AI'
    )) ?></strong>) <?= e(__t(
        'bei Fragen antwortet.',
        'answers questions.'
    )) ?>
    <?= e(__t(
        'Nach jeder Inhaltsänderung „Jetzt indexieren“ – das erzeugt die Embeddings (RAG).',
        'After every content change, “Index now” – this creates the embeddings (RAG).'
    )) ?>
    <?= e(__t(
        'Indexierung verlangt eine erreichbare KI-Runtime und ein eigenes Embedding-Modell',
        'Indexing requires a reachable AI runtime and a dedicated embedding model'
    )) ?>
    (<?= e(__t(
        'Konfigurationsschlüssel',
        'configuration key'
    )) ?> <code>ki_embedding_modell</code>, <?= e(__t(
        'Admin-Interface → KI → „Embedding-Modell (RAG)“; Chat-Modelle liefern meist keine Embeddings).',
        'Admin Interface → AI → “Embedding model (RAG)”; chat models usually deliver no embeddings).'
    )) ?>)
</p>

<?php if ($gespeichertFlag) : ?>
    <div class="ch-alert ch-alert--success" role="status">
        <?= e(__t(
            'Artikel gespeichert',
            'Article saved'
        )) ?><?= $indexiertAnzahl !== null ? ' ' . e(__t(
            'und indexiert',
            'and indexed'
        )) . ' (' . $indexiertAnzahl . ' ' . e(__t(
            'Chunks',
            'chunks'
        )) . ')' : '' ?>.
    </div>
<?php endif; ?>
<?php if ($geloeschtFlag) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(__t(
        'Artikel gelöscht (inkl. Chunks).',
        'Article deleted (incl. chunks).'
    )) ?></div>
<?php endif; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>

<?php
$artikelTitel = $bearbeiten !== null
    ? __t('Artikel', 'Article') . ' #' . (int)$bearbeiten['wiki_id'] . ' ' . __t('bearbeiten', 'edit')
    : __t('Neuen Artikel anlegen', 'Create new article');
?>
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e($artikelTitel) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_knowledge')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="speichern">
        <input type="hidden" name="id" value="<?= (int)($bearbeiten['wiki_id'] ?? 0) ?>">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="wiki-titel"><?= e(__t(
                    'Titel (Deutsch, Pflicht)',
                    'Title (German, required)'
                )) ?></label>
                <input class="ch-input" id="wiki-titel" name="titel" required maxlength="200"
                       value="<?= e($bearbeiten['title'] ?? '') ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="wiki-titel-en"><?= e(__t(
                    'Titel (Englisch, optional)',
                    'Title (English, optional)'
                )) ?></label>
                <input class="ch-input" id="wiki-titel-en" name="titel_en" maxlength="200"
                       value="<?= e($bearbeiten['title_en'] ?? '') ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="wiki-sprache"><?= e(__t('Sprache', 'Language')) ?></label>
                <select class="ch-input" id="wiki-sprache" name="sprache">
                    <option value="de" <?= (($bearbeiten['language'] ?? 'de') === 'de') ? 'selected' : '' ?>><?= e(__t(
                        'Deutsch (de)',
                        'German (de)'
                    )) ?></option>
                    <option value="en" <?= (($bearbeiten['language'] ?? '') === 'en') ? 'selected' : '' ?>><?= e(__t(
                        'Englisch (en)',
                        'English (en)'
                    )) ?></option>
                    <option value="both" <?= (($bearbeiten['language'] ?? '') === 'both') ? 'selected' : '' ?>><?= e(__t(
                        'Beide (de + en)',
                        'Both (de + en)'
                    )) ?></option>
                </select>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="wiki-kategorie"><?= e(__t('Kategorie', 'Category')) ?></label>
                <input class="ch-input" id="wiki-kategorie" name="kategorie" maxlength="60"
                       placeholder="<?= e(__t(
                           'Allgemein',
                           'General'
                       )) ?>" value="<?= e($bearbeiten['category'] ?? '') ?>">
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="wiki-inhalt"><?= e(__t(
                    'Inhalt – Deutsch (Text/Markdown; Pflicht)',
                    'Content – German (Text/Markdown; required)'
                )) ?></label>
                <textarea class="ch-input" id="wiki-inhalt" name="inhalt" rows="10" required
                ><?= e($bearbeiten['content'] ?? '') ?></textarea>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="wiki-inhalt-en"><?= e(__t(
                    'Inhalt – Englisch (Text/Markdown; optional)',
                    'Content – English (Text/Markdown; optional)'
                )) ?></label>
                <textarea class="ch-input" id="wiki-inhalt-en" name="inhalt_en" rows="10"
                ><?= e($bearbeiten['content_en'] ?? '') ?></textarea>
            </div>
        </div>
        <p>
            <label><input type="checkbox" name="aktiv" value="1"
                <?= ($bearbeiten === null || (int)$bearbeiten['is_active'] === 1) ? 'checked' : '' ?>>
                <?= e(__t(
                    'Artikel aktiv (nur aktive Artikel werden indexiert und im Chat verwendet)',
                    'Article active (only active articles are indexed and used in chat)'
                )) ?></label><br>
            <label><input type="checkbox" name="indexieren" value="1" checked>
                <?= e(__t(
                    'Nach dem Speichern indexieren (Embeddings erzeugen)',
                    'Index after saving (create embeddings)'
                )) ?></label>
        </p>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t(
            'Speichern',
            'Save'
        )) ?></button>
        <?php if ($bearbeiten !== null) : ?>
            <a class="ch-btn" href="<?= e(seite('admin_knowledge')) ?>"><?= e(__t(
                'Stattdessen neuen Artikel anlegen',
                'Create a new article instead'
            )) ?></a>
        <?php endif; ?>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Artikel & Indexierungsstand', 'Articles & indexing status')) ?></h2>
    <?php if (!$artikelUebersicht) : ?>
        <div class="ch-alert ch-alert--info" role="status">
            <strong><?= e(__t('Wissensbasis ist leer.', 'Knowledge base is empty.')) ?></strong>
            <p><?= e(__t(
                'Legen Sie den ersten Artikel manuell an oder importieren Sie .md-Dateien (Markdown).',
                'Create the first article manually or import .md files (Markdown).'
            )) ?></p>
        </div>
        <form class="ch-form ch-mb" method="post" action="<?= e(seite('admin_knowledge')) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="md_import">
            <div class="ch-field">
                <label class="ch-label" for="md-upload"><?= e(__t(
                    '.md-Dateien hochladen (ein oder mehrere)',
                    'Upload .md files (one or more)'
                )) ?></label>
                <input class="ch-input" id="md-upload" type="file" name="md_dateien[]" accept=".md,.markdown" multiple>
                <p class="ch-text-muted"><?= e(__t(
                    'Dateiname wird als Titel verwendet. Inhalt wird als deutsches Artikel gespeichert.',
                    'File name is used as the title. Content is stored as a German article.'
                )) ?></p>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t(
                '.md-Dateien importieren',
                'Import .md files'
            )) ?></button>
        </form>
        <p class="ch-text-muted"><?= e(__t(
            'Seed-Daten stehen auch in',
            'Seed data is also in'
        )) ?> <code>app/sql/cinehausdb.sql</code>.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead>
                    <tr><th>#</th><th><?= e(__t(
                        'Titel',
                        'Title'
                    )) ?></th><th><?= e(__t(
                        'Kategorie',
                        'Category'
                    )) ?></th><th>Status</th>
                        <th>Chunks</th><th><?= e(__t('Embedding-Modell', 'Embedding model')) ?></th>
                        <th><?= e(__t('Aktualisiert', 'Updated')) ?></th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($artikelUebersicht as $w) : ?>
                    <tr>
                        <td><?= (int)$w['wiki_id'] ?></td>
                        <td><?= e($w['title']) ?></td>
                        <td><?= e($w['category']) ?></td>
                        <td><?= (int)$w['is_active'] === 1 ? e(__t(
                            'aktiv',
                            'active'
                        )) : e(__t(
                            'inaktiv',
                            'inactive'
                        )) ?></td>
                        <td><?= (int)$w['chunks'] ?></td>
                        <td><?= e($w['modell'] ?? __t('– nicht indexiert –', '– not indexed –')) ?></td>
                        <td><?= e($w['updated_at']) ?></td>
                        <td>
                            <a class="ch-btn ch-btn--small"
                               href="<?= e(seite('admin_knowledge', ['bearbeiten' => (int)$w['wiki_id']])) ?>"><?= e(__t(
                                   'Bearbeiten',
                                   'Edit'
                               )) ?></a>
                            <form method="post" action="<?= e(seite('admin_knowledge')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="indexieren">
                                <input type="hidden" name="id" value="<?= (int)$w['wiki_id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit"
                                    <?= (int)$w['is_active'] === 1 ? '' : 'disabled title="' . e(__t(
                                        'Nur aktive Artikel indexieren',
                                        'Only index active articles'
                                    )) . '"' ?>>
                                    <?= e(__t('Jetzt indexieren', 'Index now')) ?></button>
                            </form>
                            <form method="post" action="<?= e(seite('admin_knowledge')) ?>" style="display:inline"
                                  onsubmit="return confirm('<?= e(__t(
                                      'Artikel wirklich löschen?',
                                      'Really delete article?'
                                  )) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="loeschen">
                                <input type="hidden" name="id" value="<?= (int)$w['wiki_id'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?>
                                <?= e(__t(
                                    'Löschen',
                                    'Delete'
                                )) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p>
            <form method="post" action="<?= e(seite('admin_knowledge')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="indexieren_alle">
                <button class="ch-btn" type="submit"><?= e(__t(
                    'Alle aktiven Artikel neu indexieren',
                    'Re-index all active articles'
                )) ?></button>
            </form>
        </p>
    <?php endif; ?>
</section>
