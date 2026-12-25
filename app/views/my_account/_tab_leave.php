<?php

/**
 * Partial: my_account — Leave & Absence tab (Rev. 89).
 * Variables: $urlaub (anspruch / genommen / rest), $antraege
 * (UrlaubsAntrag rows) from controllers/my_account.php.
 */

declare(strict_types=1);
?>
<section class="ch-card ch-mb" aria-labelledby="ess-urlaub-title">
    <h2 class="ch-card__title" id="ess-urlaub-title">
        <?= e(__t('Urlaub & Abwesenheiten', 'Leave & absence')) ?>
    </h2>
    <div class="ess-grid">
        <div class="ess-stat">
            <span><?= e(__t('Urlaubsanspruch', 'Entitlement')) ?></span>
            <span class="ess-stat__wert"><?= (int)($urlaub['anspruch'] ?? 0) ?></span>
        </div>
        <div class="ess-stat">
            <span><?= e(__t('Genehmigt', 'Approved')) ?></span>
            <span class="ess-stat__wert"><?= (int)($urlaub['genommen'] ?? 0) ?></span>
        </div>
        <div class="ess-stat">
            <span><?= e(__t('Rest', 'Remaining')) ?></span>
            <span class="ess-stat__wert"><?= (int)($urlaub['rest'] ?? 0) ?></span>
        </div>
    </div>

    <form method="post" action="<?= e(seite('my_account') . '&tab=leave') ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="urlaub_beantragen">
        <label for="ess-typ"><?= e(__t('Art', 'Type')) ?></label>
        <select id="ess-typ" name="typ">
            <option value="urlaub"><?= e(__t('Urlaub', 'Vacation')) ?></option>
            <option value="krank"><?= e(__t('Krankmeldung', 'Sick leave')) ?></option>
        </select>
        <label for="ess-von"><?= e(__t('Von', 'From')) ?></label>
        <input id="ess-von" type="date" name="von" required>
        <label for="ess-bis"><?= e(__t('Bis', 'To')) ?></label>
        <input id="ess-bis" type="date" name="bis" required>
        <label for="ess-notiz"><?= e(__t('Notiz (optional)', 'Note (optional)')) ?></label>
        <input id="ess-notiz" type="text" name="notiz" maxlength="255">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Antrag einreichen', 'Submit request')) ?>
        </button>
    </form>
</section>

<section class="ch-card ch-mb" aria-labelledby="ess-antraege-title">
    <h2 class="ch-card__title" id="ess-antraege-title">
        <?= e(__t('Meine Anträge', 'My requests')) ?>
    </h2>
    <?php if ($antraege === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Anträge.', 'No requests yet.')) ?></p>
    <?php else : ?>
        <table class="sim-table">
            <thead>
            <tr>
                <th><?= e(__t('Art', 'Type')) ?></th>
                <th><?= e(__t('Von', 'From')) ?></th>
                <th><?= e(__t('Bis', 'To')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Notiz', 'Note')) ?></th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($antraege as $antrag) : ?>
                <tr>
                    <td><?= e((string)($antrag['type'] ?? '')) ?></td>
                    <td><?= e((string)($antrag['date_from'] ?? '')) ?></td>
                    <td><?= e((string)($antrag['date_to'] ?? '')) ?></td>
                    <td><?= e((string)($antrag['status'] ?? '')) ?></td>
                    <td><?= e((string)($antrag['note'] ?? '')) ?></td>
                    <td>
                        <?php // Rev. 89: own pending requests can be cancelled. ?>
                        <?php if ((string)($antrag['status'] ?? '') === 'beantragt') : ?>
                            <form method="post" action="<?= e(seite('my_account') . '&tab=leave') ?>"
                                  style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="urlaub_stornieren">
                                <input type="hidden" name="id_antrag"
                                       value="<?= (int)($antrag['id'] ?? 0) ?>">
                                <button class="ch-btn ch-btn--small" type="submit">
                                    <?= e(__t('Stornieren', 'Cancel')) ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
