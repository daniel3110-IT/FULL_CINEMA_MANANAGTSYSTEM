<?php

/**
 * View: admin_news (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_news.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: News', 'Admin Interface: News')) ?></h1><?php
endif; ?>
<p class="ch-text-muted">
    <?= e(__t('Mini-CMS für die öffentliche News-Seite.', 'Mini CMS for the public news page.')) ?>
    <strong><?= e(__t('Ablaufdatum', 'Expiry date')) ?></strong> <?= e(__t('setzen, damit Einträge automatisch verschwinden;', 'set so entries disappear automatically;')) ?>
    <strong><?= e(__t('Aktiv', 'Active')) ?></strong> <?= e(__t('schaltet sofort.', 'toggles immediately.')) ?>
</p>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success"><?= e($f) ?></div><?php
endforeach; ?>

<?php if ($bearbeiten !== null) : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title"><?= e(__t('News bearbeiten:', 'Edit news:')) ?> <?= e($bearbeiten['title_de']) ?></h2>
        <form class="ch-form" method="post" action="<?= e(seite('admin_news')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="speichern">
            <input type="hidden" name="id" value="<?= (int)$bearbeiten['id'] ?>">
            <div class="ch-form-row">
                <div class="ch-field"><label class="ch-label"><?= e(__t('Kategorie', 'Category')) ?></label>
                    <input class="ch-input" name="kategorie" maxlength="40"
                           value="<?= e($bearbeiten['category']) ?>"></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Publiziert (JJJJ-MM-TT HH:MM)', 'Published (YYYY-MM-DD HH:MM)')) ?></label>
                    <input class="ch-input" name="publiziert"
                           value="<?= e(date('Y-m-d H:i', strtotime((string)$bearbeiten['published_at']))) ?>"></div>
                <div class="ch-field"><label class="ch-label"><?= e(__t('Ablaufdatum (leer = unbegrenzt)', 'Expiry date (empty = unlimited)')) ?></label>
                    <input class="ch-input" name="gueltig_bis" type="date"
                           value="<?= e((string)($bearbeiten['valid_until'] ?? '')) ?>"></div>
            </div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Titel DE *', 'Title DE *')) ?></label>
                <input class="ch-input" name="titel_de" maxlength="160" required
                       value="<?= e($bearbeiten['title_de']) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Text DE *', 'Text DE *')) ?></label>
                <textarea class="ch-input" name="text_de" rows="4" required><?= e($bearbeiten['text_de']) ?></textarea></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Titel EN (optional)', 'Title EN (optional)')) ?></label>
                <input class="ch-input" name="titel_en" maxlength="160"
                       value="<?= e((string)($bearbeiten['title_en'] ?? '')) ?>"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Text EN (optional)', 'Text EN (optional)')) ?></label>
                <textarea class="ch-input" name="text_en" rows="4"><?= e((string)($bearbeiten['text_en'] ?? '')) ?></textarea></div>
            <p><label><input type="checkbox" name="aktiv" <?= (int)$bearbeiten['is_active'] === 1 ? 'checked' : '' ?>>
                <?= e(__t('aktiv (öffentlich)', 'active (public)')) ?></label></p>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t('Speichern', 'Save')) ?></button>
            <a class="ch-btn" href="<?= e(seite('admin_news')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
        </form>
    </section>
<?php endif; ?>
<!-- Rev. 23: RSS-Konfiguration ist nach „Admin-Interface → System → Allgemein" gewandert. -->
<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('RSS-News (öffentliche Seite)', 'RSS news (public page)')) ?></h2>
    <p class="ch-text-muted">
        <?= e(__t('Die RSS-Einstellungen – Master-Schalter und die Pflege der Feed-Quellen (hinzufügen, ändern, umschalten, löschen) – liegen jetzt zentral unter', 'The RSS settings – master switch and feed source maintenance (add, edit, toggle, delete) – are now centrally located under')) ?>
        <strong><?= e(__t('Admin-Interface → System → Allgemein', 'Admin Interface → System → General')) ?></strong>.&nbsp;
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_system')) ?>"><?= icon('edit') ?><?= e(__t('Zur Allgemeinen Administration', 'To general administration')) ?></a>
    </p>
</section>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Neue News anlegen', 'Create new news')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_news')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="speichern">
        <div class="ch-form-row">
            <div class="ch-field"><label class="ch-label"><?= e(__t('Kategorie', 'Category')) ?></label>
                <input class="ch-input" name="kategorie" maxlength="40" value="Allgemein"></div>
            <div class="ch-field"><label class="ch-label"><?= e(__t('Ablaufdatum (leer = unbegrenzt)', 'Expiry date (empty = unlimited)')) ?></label>
                <input class="ch-input" name="gueltig_bis" type="date"></div>
        </div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Titel DE *', 'Title DE *')) ?></label>
            <input class="ch-input" name="titel_de" maxlength="160" required></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Text DE *', 'Text DE *')) ?></label>
            <textarea class="ch-input" name="text_de" rows="4" required></textarea></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Titel EN (optional)', 'Title EN (optional)')) ?></label>
            <input class="ch-input" name="titel_en" maxlength="160"></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Text EN (optional)', 'Text EN (optional)')) ?></label>
            <textarea class="ch-input" name="text_en" rows="4"></textarea></div>
        <p><label><input type="checkbox" name="aktiv" checked> <?= e(__t('aktiv (öffentlich)', 'active (public)')) ?></label></p>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('News anlegen', 'Create news')) ?></button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Vorhandene News', 'Existing news')) ?> (<?= count($eintraege) ?>)</h2>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t('Titel (DE)', 'Title (DE)')) ?></th><th><?= e(__t('Kategorie', 'Category')) ?></th><th><?= e(__t('Publiziert', 'Published')) ?></th><th><?= e(__t('Ablauf', 'Expiry')) ?></th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($eintraege as $n) :
                [$statusLabel, $statusKlasse] = news_status($n); ?>
                <tr>
                    <td><?= e($n['title_de']) ?><?php if (($n['title_en'] ?? '') !== '') : ?>
                        <br><small class="ch-text-muted">EN: <?= e($n['title_en']) ?></small><?php
                        endif; ?></td>
                    <td><span class="ch-badge"><?= e($n['category']) ?></span></td>
                    <td><?= e(date('d.m.Y H:i', strtotime((string)$n['published_at']))) ?></td>
                    <td><?= ($n['valid_until'] ?? null) !== null ? e(date('d.m.Y', strtotime((string)$n['valid_until']))) : '—' ?></td>
                    <td><span class="ch-badge ch-badge--<?= $statusKlasse ?>"><?= e($statusLabel) ?></span></td>
                    <td class="ch-table__aktionen">
                        <a class="ch-btn ch-btn--small"
                           href="<?= e(seite('admin_news', ['edit' => (int)$n['id']])) ?>"><?= icon('edit') ?><?= e(__t('Bearbeiten', 'Edit')) ?></a>
                        <form method="post" action="<?= e(seite('admin_news')) ?>" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                            <button class="ch-btn ch-btn--small <?= (int)$n['is_active'] === 1 ? 'ch-btn--danger' : 'ch-btn--primary' ?>" type="submit">
                                <?= (int)$n['is_active'] === 1 ? __t('Deaktivieren', 'Deactivate') : __t('Aktivieren', 'Activate') ?>
                            </button>
                        </form>
                        <form method="post" action="<?= e(seite('admin_news')) ?>" style="display:inline"
                              onsubmit="return confirm('News „<?= e($n['title_de']) ?>“ <?= e(__t('wirklich löschen?', 'really delete?')) ?>');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="loeschen">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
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
</section>