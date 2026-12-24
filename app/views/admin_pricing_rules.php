<?php

/**
 * View: admin_pricing_rules (Rev. 53, P3-1) — pricing rule list + create form.
 * Variables come from the controller (app/controllers/admin_pricing_rules.php).
 */

declare(strict_types=1);

$wochentage = ['mo' => 'Mon', 'di' => 'Tue', 'mi' => 'Wed', 'do' => 'Thu', 'fr' => 'Fri', 'sa' => 'Sat', 'so' => 'Sun'];
?>
<?php if (empty($inAdminShell)): ?>
    <h1 class="ch-title">
        <?= e(__t('Preisregeln (Dynamische Preisgestaltung)', 'Pricing rules (dynamic pricing)')) ?>
    </h1>
<?php endif; ?>

<p class="ch-text-muted">
    <?= e(__t(
        'Regeln wirken auf den Sitzpreis: zuerst Multiplikator, danach Rabattbetrag. '
            . 'Die spezifischste Regel gilt zuerst.',
        'Rules apply to the seat price: multiplier first, then fixed discount. '
            . 'The most specific rule applies first.'
    )) ?>
</p>

<?php foreach ($fehler as $f): ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php if ($okMeldung !== ''): ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($okMeldung) ?></div>
<?php endif; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Neue Regel anlegen', 'Create new rule')) ?></h2>
    <form method="post" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="create">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pr-name">Name:</label>
                <input class="ch-input" type="text" id="pr-name" name="name" maxlength="80" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pr-film">Film (optional):</label>
                <select class="ch-select" id="pr-film" name="id_film">
                    <option value="">— <?= e(__t('alle Filme', 'all films')) ?> —</option>
                    <?php foreach ($filme as $f): ?>
                        <option value="<?= (int)$f['ID_Film'] ?>"><?= e($f['Titel']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pr-saal">Saal (optional):</label>
                <select class="ch-select" id="pr-saal" name="id_saal">
                    <option value="">— <?= e(__t('alle Säle', 'all halls')) ?> —</option>
                    <?php foreach ($saele as $s): ?>
                        <option value="<?= (int)$s['ID_Saal'] ?>"><?= e($s['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pr-tag">
                    <?= e(__t('Wochentag (optional)', 'Weekday (optional)')) ?>:
                </label>
                <select class="ch-select" id="pr-tag" name="wochentag">
                    <option value="">— <?= e(__t('alle Tage', 'all days')) ?> —</option>
                    <?php foreach ($wochentage as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pr-von">
                    <?= e(__t('Uhrzeit von (optional)', 'Time from (optional)')) ?>:
                </label>
                <input class="ch-input" type="time" id="pr-von" name="uhrzeit_von">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pr-bis">
                    <?= e(__t('Uhrzeit bis (optional)', 'Time to (optional)')) ?>:
                </label>
                <input class="ch-input" type="time" id="pr-bis" name="uhrzeit_bis">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pr-mult">
                    <?= e(__t('Multiplikator (0,50–3,00)', 'Multiplier (0.50–3.00)')) ?>:
                </label>
                <input class="ch-input" type="number" id="pr-mult" name="multiplikator"
                       min="0.5" max="3" step="0.05" value="1.00" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pr-rabatt">
                    <?= e(__t('Rabattbetrag in EUR (optional)', 'Fixed discount in EUR (optional)')) ?>:
                </label>
                <input class="ch-input" type="number" id="pr-rabatt" name="rabatt_betrag" min="0" step="0.01">
            </div>
        </div>
        <label class="ch-checkbox">
            <input type="checkbox" name="aktiv" value="1" checked> <?= e(__t('Regel aktiv', 'Rule active')) ?>
        </label>
        <div class="ch-form-row">
            <div class="ch-field ch-field--submit">
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= icon('check') ?> <?= e(__t('Regel speichern', 'Save rule')) ?>
                </button>
            </div>
        </div>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Alle Regeln', 'All rules')) ?></h2>
    <?php if (empty($regeln)): ?>
        <p class="ch-text-muted">
            <?= e(__t('Noch keine Preisregeln angelegt.', 'No pricing rules configured yet.')) ?>
        </p>
    <?php else: ?>
        <table class="ch-table">
            <thead>
                <tr>
                    <th><?= e(__t('Name', 'Name')) ?></th>
                    <th><?= e(__t('Film / Saal', 'Film / hall')) ?></th>
                    <th><?= e(__t('Tag / Zeit', 'Day / time')) ?></th>
                    <th><?= e(__t('Multiplikator', 'Multiplier')) ?></th>
                    <th><?= e(__t('Rabatt', 'Discount')) ?></th>
                    <th><?= e(__t('Aktiv', 'Active')) ?></th>
                    <th><?= e(__t('Aktionen', 'Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($regeln as $r): ?>
                <tr>
                    <td><?= e($r['Name']) ?></td>
                    <td><?= e((string)($r['FilmTitel'] ?? '—')) ?> / <?= e((string)($r['SaalName'] ?? '—')) ?></td>
                    <td>
                        <?= e((string)($r['Wochentag'] ?? '—')) ?>
                        <?= e(substr((string)($r['UhrzeitVon'] ?? ''), 0, 5)) ?>
                        <?= !empty($r['UhrzeitBis'])
                            ? '–' . e(substr((string)$r['UhrzeitBis'], 0, 5))
                            : '' ?>
                    </td>
                    <td><?= e(number_format((float)$r['Multiplikator'], 2, ',', '.')) ?></td>
                    <td>
                        <?= $r['RabattBetrag'] !== null
                            ? e(number_format((float)$r['RabattBetrag'], 2, ',', '.')) . ' €'
                            : '—' ?>
                    </td>
                    <td><?= (int)$r['Aktiv'] === 1 ? e(__t('ja', 'yes')) : e(__t('nein', 'no')) ?></td>
                    <td>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="toggle">
                            <input type="hidden" name="id_regel" value="<?= (int)$r['ID_Regel'] ?>">
                            <button class="ch-btn ch-btn--small" type="submit">
                                <?= e(__t('Umschalten', 'Toggle')) ?>
                            </button>
                        </form>
                        <?php $confirmDel = e(__t('Regel wirklich löschen?', 'Really delete this rule?')); ?>
                        <form method="post" style="display:inline"
                              onsubmit="return confirm('<?= $confirmDel ?>');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="delete">
                            <input type="hidden" name="id_regel" value="<?= (int)$r['ID_Regel'] ?>">
                            <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                <?= e(__t('Löschen', 'Delete')) ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

