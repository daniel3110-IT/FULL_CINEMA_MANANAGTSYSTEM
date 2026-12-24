<?php

/**
 * View: admin_loyalty (Rev. 53, P3-3) — loyalty balances, bonus grant, rates.
 * Variables come from the controller (app/controllers/admin_loyalty.php).
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)): ?>
    <h1 class="ch-title"><?= e(__t('Treuepunkte-Programm', 'Loyalty points program')) ?></h1>
<?php endif; ?>

<?php foreach ($fehler as $f): ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php if ($okMeldung !== ''): ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($okMeldung) ?></div>
<?php endif; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Sammel- und Einlöseraten', 'Earn and redeem rates')) ?></h2>
    <form method="post" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="config">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="lo-pro-euro">
                    <?= e(__t('Punkte je EUR 1 Umsatz', 'Points per EUR 1 spent')) ?>:
                </label>
                <input class="ch-input" type="number" id="lo-pro-euro" name="points_per_euro"
                       min="1" max="1000" value="<?= (int)loyalty_punkte_pro_euro() ?>" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="lo-euro-100">
                    <?= e(__t('EUR-Wert je 100 Punkte', 'EUR value per 100 points')) ?>:
                </label>
                <input class="ch-input" type="number" id="lo-euro-100" name="euro_per_100_points"
                       min="0" max="1000" step="0.01"
                       value="<?= e(number_format(
                           (float)konfiguration('loyalty_euro_per_100_points', '5.00'), 2, '.', ''
                       )) ?>" required>
            </div>
            <div class="ch-field ch-field--submit">
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= icon('check') ?> <?= e(__t('Raten speichern', 'Save rates')) ?>
                </button>
            </div>
        </div>
    </form>
</section>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Bonuspunkte vergeben', 'Grant bonus points')) ?></h2>
    <form method="post" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="bonus">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="lo-user"><?= e(__t('Benutzer', 'User')) ?>:</label>
                <select class="ch-select" id="lo-user" name="benutzer_id" required>
                    <option value="">— <?= e(__t('wählen', 'choose')) ?> —</option>
                    <?php foreach ($benutzerListe as $b): ?>
                        <option value="<?= (int)$b['ID_Benutzer'] ?>">
                            #<?= (int)$b['ID_Benutzer'] ?> ·
                            <?= e((string)($b['Email'] ?? $b['Name'] ?? 'Benutzer')) ?>
                            (<?= (int)$b['TreuePunkteGuthaben'] ?> <?= e(__t('Punkte', 'points')) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="lo-punkte"><?= e(__t('Punkte', 'Points')) ?>:</label>
                <input class="ch-input" type="number" id="lo-punkte" name="punkte"
                       min="1" max="1000000" value="100" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="lo-notiz"><?= e(__t('Notiz (optional)', 'Note (optional)')) ?>:</label>
                <input class="ch-input" type="text" id="lo-notiz" name="notiz" maxlength="200">
            </div>
            <div class="ch-field ch-field--submit">
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= icon('star') ?> <?= e(__t('Gutschreiben', 'Grant')) ?>
                </button>
            </div>
        </div>
    </form>
</section>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Punktestände (Top 100)', 'Point balances (top 100)')) ?></h2>
    <table class="ch-table">
        <thead>
            <tr>
                <th>#</th>
                <th><?= e(__t('Benutzer', 'User')) ?></th>
                <th><?= e(__t('Rolle', 'Role')) ?></th>
                <th><?= e(__t('Punkte', 'Points')) ?></th>
                <th><?= e(__t('Wert in EUR', 'Value in EUR')) ?></th>
                <th><?= e(__t('Historie', 'History')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($benutzerListe as $b): ?>
            <tr>
                <td><?= (int)$b['ID_Benutzer'] ?></td>
                <td><?= e((string)($b['Email'] ?? $b['Name'] ?? '—')) ?></td>
                <td><?= e((string)$b['Rolle']) ?></td>
                <td><?= (int)$b['TreuePunkteGuthaben'] ?></td>
                <td>
                    <?= e(number_format(
                        loyalty_punkte_wert_in_euro((int)$b['TreuePunkteGuthaben']), 2, ',', '.'
                    )) ?> €
                </td>
                <td>
                    <a class="ch-btn ch-btn--small"
                       href="<?= e(seite('admin_loyalty', ['benutzer' => (int)$b['ID_Benutzer']])) ?>">
                        <?= e(__t('Anzeigen', 'Show')) ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php if ($historieBenutzer > 0): ?>
<section class="ch-card">
    <h2 class="ch-card__title">
        <?= e(__t('Punktehistorie', 'Points history')) ?> ·
        <?= e(__t('Benutzer', 'User')) ?> #<?= (int)$historieBenutzer ?>
    </h2>
    <?php if (empty($historie)): ?>
        <p class="ch-text-muted"><?= e(__t('Keine Einträge.', 'No entries.')) ?></p>
    <?php else: ?>
        <table class="ch-table">
            <thead>
                <tr>
                    <th><?= e(__t('Datum', 'Date')) ?></th>
                    <th><?= e(__t('Punkte', 'Points')) ?></th>
                    <th><?= e(__t('Quelle', 'Source')) ?></th>
                    <th><?= e(__t('Reservierung', 'Reservation')) ?></th>
                    <th><?= e(__t('Notiz', 'Note')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($historie as $h): ?>
                <tr>
                    <td><?= e((string)$h['Erstellt']) ?></td>
                    <td><?= (int)$h['Punkte'] ?></td>
                    <td><?= e((string)$h['Quelle']) ?></td>
                    <td><?= $h['ID_Reservierung'] !== null ? '#' . (int)$h['ID_Reservierung'] : '—' ?></td>
                    <td><?= e((string)($h['Notiz'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php endif; ?>
