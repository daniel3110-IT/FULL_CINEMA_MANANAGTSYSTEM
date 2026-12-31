<?php

/**
 * View: admin_collections (Rev. 63) — collections CRUD + film links.
 * Variables: $kollektionen, $bearbeiten, $bearbeitenFilme, $alleFilme, $typen,
 *            $meldung, $status. Rendered inside admin_panel_shell.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php $chMeldungOk = ($meldung !== null && $meldung !== '' && $status === 'ok'); ?>
<?php $chMeldungFehler = ($meldung !== null && $meldung !== '' && $status !== 'ok'); ?>
<?= ch_page_feedback([], $chMeldungFehler ? (string)$meldung : '', $chMeldungOk ? (string)$meldung : '') ?>

<section class="ch-card ch-mb" aria-labelledby="koll-neu-titel">
    <h2 class="ch-card__title" id="koll-neu-titel">Neue Kollektion</h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_collections')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="koll_erstellen">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="kn-name">Name</label>
                <input class="ch-input" type="text" id="kn-name" name="name" maxlength="120" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="kn-nameen">Name (EN, optional)</label>
                <input class="ch-input" type="text" id="kn-nameen" name="name_en" maxlength="120">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="kn-typ">Typ</label>
                <select class="ch-input" id="kn-typ" name="typ">
                    <?php foreach ($typen as $t) : ?>
                        <option value="<?= e($t) ?>"><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="kn-besch">Beschreibung (optional)</label>
            <textarea class="ch-input" id="kn-besch" name="beschreibung" rows="2"></textarea>
        </div>
        <label class="ch-label"><input type="checkbox" name="aktiv" value="1" checked> aktiv</label>
        <button class="ch-btn ch-btn--primary" type="submit">Kollektion anlegen</button>
    </form>
</section>

<section class="ch-card" aria-labelledby="koll-liste-titel">
    <h2 class="ch-card__title" id="koll-liste-titel">Alle Kollektionen (<?= count($kollektionen) ?>)</h2>
    <?php if ($kollektionen === []) : ?>
        <p class="ch-text-muted">Noch keine Kollektionen angelegt.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>ID</th><th>Name</th><th>Typ</th><th>Filme</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($kollektionen as $k) : ?>
                <tr>
                    <td><?= (int)$k['collection_id'] ?></td>
                    <td>
                        <a href="<?= e(seite('admin_collections') . '&bearbeiten=' . (int)$k['collection_id']) ?>">
                            <?= e((string)$k['name']) ?>
                        </a>
                    </td>
                    <td><?= e((string)$k['type']) ?></td>
                    <td><?= (int)$k['Filmanzahl'] ?></td>
                    <td>
                        <span class="ch-badge"><?= (int)$k['is_active'] === 1 ? 'aktiv' : 'inaktiv' ?></span>
                    </td>
                    <td style="white-space:nowrap;">
                        <form method="post" action="<?= e(seite('admin_collections')) ?>"
                              style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="koll_aktiv">
                            <input type="hidden" name="id_kollektion" value="<?= (int)$k['collection_id'] ?>">
                            <button class="ch-btn" type="submit">Umschalten</button>
                        </form>
                        <form method="post" action="<?= e(seite('admin_collections')) ?>"
                              style="display:inline;"
                              onsubmit="return confirm('Kollektion inkl. Verknüpfungen löschen?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="koll_loeschen">
                            <input type="hidden" name="id_kollektion" value="<?= (int)$k['collection_id'] ?>">
                            <button class="ch-btn" type="submit">Löschen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php if ($bearbeiten !== null) : ?>
<section class="ch-card ch-mb" style="margin-top:1.25rem;" aria-labelledby="koll-edit-titel">
    <h2 class="ch-card__title" id="koll-edit-titel">
        Kollektion bearbeiten: <?= e((string)$bearbeiten['name']) ?>
    </h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_collections')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="koll_speichern">
        <input type="hidden" name="id_kollektion" value="<?= (int)$bearbeiten['collection_id'] ?>">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ke-name">Name</label>
                <input class="ch-input" type="text" id="ke-name" name="name" maxlength="120" required
                       value="<?= e((string)$bearbeiten['name']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ke-nameen">Name (EN)</label>
                <input class="ch-input" type="text" id="ke-nameen" name="name_en" maxlength="120"
                       value="<?= e((string)($bearbeiten['name_en'] ?? '')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ke-typ">Typ</label>
                <select class="ch-input" id="ke-typ" name="typ">
                    <?php foreach ($typen as $t) : ?>
                        <option value="<?= e($t) ?>"
                            <?= (string)$bearbeiten['type'] === $t ? 'selected' : '' ?>>
                            <?= e($t) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ke-besch">Beschreibung</label>
            <textarea class="ch-input" id="ke-besch" name="beschreibung"
                      rows="2"><?= e((string)($bearbeiten['description'] ?? '')) ?></textarea>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="ke-beschen">Beschreibung (EN)</label>
            <textarea class="ch-input" id="ke-beschen" name="beschreibung_en"
                      rows="2"><?= e((string)($bearbeiten['description_en'] ?? '')) ?></textarea>
        </div>
        <label class="ch-label">
            <input type="checkbox" name="aktiv" value="1"
                <?= (int)$bearbeiten['is_active'] === 1 ? 'checked' : '' ?>> aktiv
        </label>
        <button class="ch-btn ch-btn--primary" type="submit">Kollektion speichern</button>
    </form>

    <h3 class="ch-card__title" style="font-size:1rem;margin-top:1rem;">
        Verknüpfte Filme (<?= count($bearbeitenFilme) ?>)
    </h3>
    <?php if ($bearbeitenFilme === []) : ?>
        <p class="ch-text-muted">Noch keine Filme verknüpft.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Sort</th><th>Film</th><th>Genre</th><th>Notiz</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bearbeitenFilme as $bf) : ?>
                <tr>
                    <td><?= (int)$bf['sort_order'] ?></td>
                    <td>
                        <?= e((string)$bf['title']) ?>
                        <span class="ch-text-muted">#<?= (int)$bf['film_id'] ?></span>
                    </td>
                    <td><?= e((string)$bf['genre']) ?></td>
                    <td><?= e((string)($bf['note'] ?? '')) ?></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_collections')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="koll_film_remove">
                            <input type="hidden" name="id_kollektion"
                                   value="<?= (int)$bearbeiten['collection_id'] ?>">
                            <input type="hidden" name="film" value="<?= (int)$bf['film_id'] ?>">
                            <button class="ch-btn" type="submit">Entfernen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h3 class="ch-card__title" style="font-size:1rem;margin-top:1rem;">Film verknüpfen</h3>
    <form class="ch-form" method="post" action="<?= e(seite('admin_collections')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="koll_film_add">
        <input type="hidden" name="id_kollektion" value="<?= (int)$bearbeiten['collection_id'] ?>">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="kf-film">Film</label>
                <select class="ch-input" id="kf-film" name="film" required>
                    <?php foreach ($alleFilme as $f) : ?>
                        <option value="<?= (int)$f['film_id'] ?>">
                            <?= e((string)$f['title']) ?> (#<?= (int)$f['film_id'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="kf-sort">Sortierung</label>
                <input class="ch-input" type="number" id="kf-sort" name="sortierung" value="0">
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="kf-notiz">Notiz (optional)</label>
            <input class="ch-input" type="text" id="kf-notiz" name="notiz" maxlength="200">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">Verknüpfen</button>
    </form>
</section>
<?php endif; ?>

