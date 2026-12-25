<?php

/**
 * View: admin_specials (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_specials.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Specials & Deals', 'Admin Interface: Specials & Deals')) ?></h1><?php
endif; ?>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div><?php
endforeach; ?>

<?php if ($bearbeiten !== null) : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title"><?= e(__t('Bearbeiten:', 'Edit:')) ?> <?= e($bearbeiten['name']) ?></h2>
        <form class="ch-form" method="post" action="<?= e(seite('admin_specials')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="ändern">
            <input type="hidden" name="id_special" value="<?= (int)$bearbeiten['id'] ?>">
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Name', 'Name')) ?></label>
                    <input class="ch-input" name="name" maxlength="100" required
                           value="<?= e($bearbeiten['name']) ?>"></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Kategorie', 'Category')) ?></label>
                    <select class="ch-input" name="kategorie">
                        <option value="special" <?= $bearbeiten['category'] === 'special' ? 'selected' : '' ?>>Special</option>
                        <option value="deal" <?= $bearbeiten['category'] === 'deal' ? 'selected' : '' ?>>Deal</option>
                        <option value="event" <?= $bearbeiten['category'] === 'event' ? 'selected' : '' ?>><?= e(__t('Event (einmalige Vorführung)', 'Event (one-off screening)')) ?></option>
                    </select></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Verknüpfter Film (optional, z. B. bei Events)', 'Linked film (optional, e.g. for events)')) ?></label>
                <select class="ch-input" name="id_film">
                    <option value="0"><?= e(__t('– ohne –', '– none –')) ?></option>
                    <?php foreach ($filme as $f) : ?>
                        <option value="<?= (int)$f['film_id'] ?>"
                            <?= (int)($bearbeiten['film_id'] ?? 0) === (int)$f['film_id'] ? 'selected' : '' ?>><?= e($f['title']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Saison (optional, Rev. 25)', 'Season (optional, Rev. 25)')) ?></label>
                    <select class="ch-input" name="saison">
                        <option value=""><?= e(__t('— keine —', '— none —')) ?></option>
                        <?php foreach (SAISON_LABELS as $sk => $slabel) : ?>
                            <option value="<?= e($sk) ?>" <?= ($bearbeiten['season'] ?? '') === $sk ? 'selected' : '' ?>><?= e($slabel) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Zielgruppe', 'Target audience')) ?></label>
                    <select class="ch-input" name="zielgruppe">
                        <?php foreach (['alle' => __t('Für alle', 'For everyone'), 'kinder' => __t('Kinder', 'Children'), 'familie' => __t('Familie', 'Family'), 'erwachsene' => __t('Erwachsene', 'Adults')] as $zk => $zlabel) : ?>
                            <option value="<?= e($zk) ?>" <?= ($bearbeiten['target_group'] ?? 'alle') === $zk ? 'selected' : '' ?>><?= e($zlabel) ?></option>
                        <?php endforeach; ?>
                    </select></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung', 'Description')) ?></label>
                <textarea class="ch-input" name="beschreibung" rows="3"
                          maxlength="1000"><?= e($bearbeiten['description'] ?? '') ?></textarea></div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t('Speichern', 'Save')) ?></button>
            <a class="ch-btn" href="<?= e(seite('admin_specials')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
        </form>
    </section>
<?php else : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title"><?= e(__t('Neues Special / neuen Deal anlegen', 'Create new special / deal')) ?></h2>
        <form class="ch-form" method="post" action="<?= e(seite('admin_specials')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="anlegen">
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Name', 'Name')) ?></label>
                    <input class="ch-input" name="name" maxlength="100" required></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Kategorie', 'Category')) ?></label>
                    <select class="ch-input" name="kategorie">
                        <option value="special" selected>Special</option>
                        <option value="deal">Deal</option>
                        <option value="event"><?= e(__t('Event (einmalige Vorführung)', 'Event (one-off screening)')) ?></option>
                    </select></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Verknüpfter Film (optional, z. B. bei Events)', 'Linked film (optional, e.g. for events)')) ?></label>
                <select class="ch-input" name="id_film">
                    <option value="0"><?= e(__t('– ohne –', '– none –')) ?></option>
                    <?php foreach ($filme as $f) : ?>
                        <option value="<?= (int)$f['film_id'] ?>"><?= e($f['title']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Saison (optional, Rev. 25)', 'Season (optional, Rev. 25)')) ?></label>
                    <select class="ch-input" name="saison">
                        <option value=""><?= e(__t('— keine —', '— none —')) ?></option>
                        <?php foreach (SAISON_LABELS as $sk => $slabel) : ?>
                            <option value="<?= e($sk) ?>"><?= e($slabel) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Zielgruppe', 'Target audience')) ?></label>
                    <select class="ch-input" name="zielgruppe">
                        <option value="alle" selected><?= e(__t('Für alle', 'For everyone')) ?></option>
                        <option value="kinder"><?= e(__t('Kinder', 'Children')) ?></option>
                        <option value="familie"><?= e(__t('Familie', 'Family')) ?></option>
                        <option value="erwachsene"><?= e(__t('Erwachsene', 'Adults')) ?></option>
                    </select></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Beschreibung', 'Description')) ?></label>
                <textarea class="ch-input" name="beschreibung" rows="3" maxlength="1000"></textarea></div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('Anlegen', 'Create')) ?></button>
        </form>
    </section>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Vorhandene Specials & Deals', 'Existing specials & deals')) ?> (<?= count($specials) ?>)</h2>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t('Kategorie', 'Category')) ?></th><th>Name</th><th><?= e(__t('Beschreibung', 'Description')) ?></th><th><?= e(__t('Vorstellungen (kommend)', 'Screenings (upcoming)')) ?></th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($specials as $s) : ?>
                <tr>
                    <td><span class="ch-badge"><?= match ($s['category']) {
                        'deal' => 'Deal', 'event' => 'event', default => 'specials'
                                               } ?></span></td>
                    <td><?= e($s['name']) ?><?php if (($s['FilmTitel'] ?? '') !== '') : ?>
                        <br><small class="ch-text-muted">Film: <?= e($s['FilmTitel']) ?></small><?php
                        endif; ?></td>
                    <td><?= e($s['description'] ?? '') ?></td>
                    <td><?= (int)$s['Vorstellungen'] ?></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_specials')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="aktiv_toggle">
                            <input type="hidden" name="id_special" value="<?= (int)$s['id'] ?>">
                            <button class="ch-badge ch-badge--<?= (int)$s['is_active'] === 1 ? 'ok' : 'storniert' ?>"
                                    type="submit" title="<?= e(__t('Klicken zum Umschalten', 'Click to toggle')) ?>">
                                <?= (int)$s['is_active'] === 1 ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?>
                            </button>
                        </form>
                    </td>
                    <td><a class="ch-btn ch-btn--small"
                           href="<?= e(seite('admin_specials', ['edit' => (int)$s['id']])) ?>"><?= icon('edit') ?><?= e(__t('Bearbeiten', 'Edit')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="ch-text-muted">
        <?= e(__t('Hinweis: Vorstellungen werden einem Special/Deal im', 'Note: screenings are assigned to a special/deal in the')) ?> <a href="<?= e(seite('admin_schedule')) ?>"><?= e(__t('Kinoplan', 'Cinema schedule')) ?></a> <?= e(__t('zugeordnet.', 'assigned.')) ?>
    </p>
</section>