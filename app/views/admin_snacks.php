<?php

/**
 * View: admin_snacks (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_snacks.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Snacks, Getränke & Menüs', 'Admin Interface: Snacks, drinks & menus')) ?></h1><?php
endif; ?>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div><?php
endforeach; ?>

<?php if ($bearbeiten !== null) : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title"><?= e(__t('Artikel bearbeiten:', 'Edit item:')) ?> <?= e($bearbeiten['name']) ?></h2>
        <form class="ch-form" method="post" action="<?= e(seite('admin_snacks')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="ändern">
            <input type="hidden" name="id_snack" value="<?= (int)$bearbeiten['id'] ?>">
            <?php include __DIR__ . '/_snack_form_fields.php'; ?>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?><?= e(__t('Speichern', 'Save')) ?></button>
            <a class="ch-btn" href="<?= e(seite('admin_snacks')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
        </form>
    </section>
<?php else : ?>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title"><?= e(__t('Neuen Artikel anlegen', 'Create new item')) ?></h2>
        <form class="ch-form" method="post" action="<?= e(seite('admin_snacks')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="anlegen">
            <?php include __DIR__ . '/_snack_form_fields.php'; ?>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('Artikel anlegen', 'Create item')) ?></button>
        </form>
    </section>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Sortiment', 'Range')) ?> (<?= count($snacks) ?>)</h2>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t('Kategorie', 'Category')) ?></th><th><?= e(__t('Artikel', 'Item')) ?></th><th><?= e(__t('Größe/Menge', 'Size/Quantity')) ?></th><th><?= e(__t('Preis', 'Price')) ?></th><th><?= e(__t('Allergene', 'Allergens')) ?></th><th><?= e(__t('Kombi', 'Combo')) ?></th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($snacks as $s) : ?>
                <tr>
                    <td><span class="ch-badge"><?= e($kategorien[$s['category']] ?? $s['category']) ?></span></td>
                    <td><?= e($s['name']) ?></td>
                    <td><?= e(snack_groessen_text($s)) ?></td>
                    <td><?= number_format((float)$s['price'], 2, ',', '.') ?> €</td>
                    <td><?= ($s['allergens'] ?? '') !== '' ? e($s['allergens']) : '–' ?></td>
                    <td>
                        <?php if ((int)($s['combinable'] ?? 1) === 1) : ?>
                            <span class="ch-badge ch-badge--ok"><?= e(__t('kombifähig', 'combo eligible')) ?></span>
                        <?php else : ?>
                            <span class="ch-badge" title="<?= e(__t('Nicht im Kombi-Builder wählbar', 'Not selectable in combo builder')) ?>"><?= e(__t('nur einzeln', 'single only')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_snacks')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="aktiv_toggle">
                            <input type="hidden" name="id_snack" value="<?= (int)$s['id'] ?>">
                            <button class="ch-badge ch-badge--<?= (int)$s['is_active'] === 1 ? 'ok' : 'storniert' ?>"
                                    type="submit" title="<?= e(__t('Klicken zum Umschalten (Soft-Delete)', 'Click to toggle (soft delete)')) ?>">
                                <?= (int)$s['is_active'] === 1 ? 'aktiv' : 'inaktiv' ?>
                            </button>
                        </form>
                    </td>
                    <td class="ch-table__aktionen">
                        <a class="ch-btn ch-btn--small"
                           href="<?= e(seite('admin_snacks', ['edit' => (int)$s['id']])) ?>"><?= icon('edit') ?><?= e(__t('Bearbeiten', 'Edit')) ?></a>
                        <form method="post" action="<?= e(seite('admin_snacks')) ?>"
                              onsubmit="return confirm('<?= e(__t('Artikel endgültig löschen? (nur ohne Buchungen möglich)', 'Delete item permanently? (only possible without bookings)')) ?>');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="hart_loeschen">
                            <input type="hidden" name="id_snack" value="<?= (int)$s['id'] ?>">
                            <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>