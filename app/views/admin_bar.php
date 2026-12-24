<?php

/**
 * View: admin_bar (Rev. 84 S3c) — bar & lounge management.
 * Variables are provided by the controller (app/controllers/admin_bar.php).
 */

declare(strict_types=1);

?>

<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Bar & Lounge', 'Bar & Lounge')) ?></h1>
<?php endif; ?>

<?php if ($barAdminOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($barAdminOk) ?></div>
<?php endif; ?>
<?php if ($barAdminFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $barAdminFehler)) ?></div>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Live-Auslastung', 'Live occupancy')) ?></h2>
    <p>
        <span class="ch-badge ch-badge--lux"><?= e((string)$barAdminAuslastung['label']) ?></span>
        <span class="ch-badge"><?= (int)$barAdminAuslastung['load'] ?> <?= e(__t('aktiv', 'active')) ?></span>
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_bar')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="auslastung_override">
        <div class="ch-field">
            <label class="ch-label" for="bar-override"><?= e(__t('Manueller Override', 'Manual override')) ?></label>
            <select class="ch-input" id="bar-override" name="override">
                <option value="" <?= $barAdminOverride === '' ? 'selected' : '' ?>>
                    <?= e(__t('Automatisch (abgeleitet)', 'Automatic (derived)')) ?>
                </option>
                <option value="quiet" <?= $barAdminOverride === 'quiet' ? 'selected' : '' ?>>Quiet</option>
                <option value="lively" <?= $barAdminOverride === 'lively' ? 'selected' : '' ?>>Lively</option>
                <option value="peak" <?= $barAdminOverride === 'peak' ? 'selected' : '' ?>>Peak</option>
            </select>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Getränke', 'Drinks')) ?></h2>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th>ID</th><th><?= e(__t('Kategorie', 'Category')) ?></th>
                <th><?= e(__t('Name', 'Name')) ?></th><th>% vol</th>
                <th><?= e(__t('Preis', 'Price')) ?></th><th><?= e(__t('Aktiv', 'Active')) ?></th>
                <th><?= e(__t('Aktion', 'Action')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($barAdminDrinks as $drink) : ?>
                <tr>
                    <td><?= (int)$drink['ID_BarDrink'] ?></td>
                    <td><?= e((string)$drink['Category']) ?></td>
                    <td><?= e((string)$drink['Name']) ?></td>
                    <td><?= $drink['Abv'] !== null ? e((string)$drink['Abv']) : '—' ?></td>
                    <td><?= e(number_format((float)$drink['Price'], 2, ',', '.')) ?> €</td>
                    <td><span class="ch-badge"><?= (int)$drink['Active'] === 1 ? 'aktiv' : 'inaktiv' ?></span></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_bar')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="getraenk_status">
                            <input type="hidden" name="ID_BarDrink" value="<?= (int)$drink['ID_BarDrink'] ?>">
                            <button class="ch-btn" type="submit"><?= e(__t('Umschalten', 'Toggle')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Vorbestell-Queue (Abholung)', 'Pre-order queue (pickup)')) ?></h2>
    <?php if ($barAdminPreorders === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Vorbestellungen.', 'No pre-orders.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th>#</th><th><?= e(__t('Gast', 'Guest')) ?></th>
                    <th><?= e(__t('Vorstellung', 'Screening')) ?></th>
                    <th><?= e(__t('Abholung', 'Pickup')) ?></th>
                    <th><?= e(__t('Summe', 'Total')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Aktionen', 'Actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($barAdminPreorders as $pre) : ?>
                    <tr>
                        <td><?= (int)$pre['ID_BarPreorder'] ?></td>
                        <td><?= e((string)$pre['GuestName']) ?>
                            <small class="ch-text-muted">(<?= e((string)$pre['GuestEmail']) ?>)</small></td>
                        <td><?= e((string)($pre['Datum'] ?? '—')) ?>
                            <?= e(substr((string)($pre['Uhrzeit'] ?? ''), 0, 5)) ?></td>
                        <td><?= e((string)$pre['PickupSlot']) ?></td>
                        <td><?= e(number_format((float)$pre['Total'], 2, ',', '.')) ?> €</td>
                        <td><?= e((string)$pre['Status']) ?>
                            <span class="ch-badge"><?= e((string)$pre['RecordMode']) ?></span></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_bar')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="vorbestellung_status">
                                <input type="hidden" name="ID_BarPreorder" value="<?= (int)$pre['ID_BarPreorder'] ?>">
                                <button class="ch-btn" type="submit" name="status" value="prepared">
                                    <?= e(__t('Vorbereitet', 'Prepared')) ?>
                                </button>
                                <button class="ch-btn" type="submit" name="status" value="delivered">
                                    <?= e(__t('Ausgegeben', 'Delivered')) ?>
                                </button>
                                <button class="ch-btn" type="submit" name="status" value="cancelled">
                                    <?= e(__t('Storno', 'Cancel')) ?>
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