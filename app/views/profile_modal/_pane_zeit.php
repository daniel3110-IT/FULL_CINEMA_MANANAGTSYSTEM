<?php

/**
 * Partial: "Mein Profil" modal — tab 3 "Zeit, Schichten & Urlaub" (Rev. 102).
 * Sub-cards: Zeiterfassung & Schichten · Dienstplan / Schichtplan ·
 *            Urlaub & Abwesenheiten · Meine Anträge.
 * Forms keep the exact POST actions of the my_account tab partials.
 */

declare(strict_types=1);

$pmKey = 'zeit';
?>
<div class="ch-pmodal__pane<?= $pmActive === $pmKey ? ' is-active' : '' ?>"
     id="ch-pmodal-pane-<?= e($pmKey) ?>" data-pmodal-pane="<?= e($pmKey) ?>"
     role="tabpanel" aria-labelledby="ch-pmodal-tab-<?= e($pmKey) ?>">

    <?php mc_accordion_start(
        'pm-zeit',
        __t('Zeiterfassung & Schichten', 'Time entries & shifts'),
        (string)count($profilZeitEintraege) . ' ' . __t('Einträge', 'entries'),
        'clock',
        true
    ); ?>
    <div class="ess-grid">
        <div class="ess-stat">
            <span><?= e(__t('Heute', 'Today')) ?></span>
            <span class="ess-stat__wert"><?= e(number_format((float)($zeitSumme['heute_stunden'] ?? 0), 2, ',', '.')) ?> h</span>
        </div>
        <div class="ess-stat">
            <span><?= e(__t('Dieser Monat', 'This month')) ?></span>
            <span class="ess-stat__wert"><?= e(number_format((float)($zeitSumme['monat_stunden'] ?? 0), 2, ',', '.')) ?> h</span>
        </div>
        <div class="ess-stat">
            <span><?= e(__t('Status', 'Status')) ?></span>
            <span class="ess-stat__wert">
                <?= $zeitOffen !== null
                    ? e(__t('Eingestempelt', 'Clocked in'))
                    : e(__t('Nicht eingestempelt', 'Not clocked in')) ?>
            </span>
        </div>
    </div>
    <form method="post" action="<?= e(seite('employee_profile')) ?>" class="ch-stack-inline">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($zeitOffen === null) : ?>
            <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="zeit_einstempeln">
                <?= e(__t('Einstempeln', 'Clock in')) ?>
            </button>
        <?php else : ?>
            <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="zeit_ausstempeln">
                <?= e(__t('Ausstempeln', 'Clock out')) ?>
            </button>
            <button class="ch-btn" type="submit" name="aktion" value="pause_start">
                <?= e(__t('Pause starten', 'Start break')) ?>
            </button>
            <button class="ch-btn" type="submit" name="aktion" value="pause_ende">
                <?= e(__t('Pause beenden', 'End break')) ?>
            </button>
        <?php endif; ?>
    </form>
    <h3 class="ch-subsubtitle"><?= e(__t('Letzte Zeiteinträge', 'Recent time entries')) ?></h3>
    <?php if ($profilZeitEintraege === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Zeiteinträge vorhanden.', 'No time entries recorded.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Ende', 'End')) ?></th>
                    <th><?= e(__t('Dauer', 'Duration')) ?></th>
                    <th><?= e(__t('Projekt', 'Project')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($profilZeitEintraege as $eintrag) : ?>
                    <tr>
                        <td><?= e((string)($eintrag['started_at'] ?? '—')) ?></td>
                        <td><?= e((string)($eintrag['ended_at'] ?? '—')) ?></td>
                        <td><?= e(number_format(time_tracking_net_hours($eintrag), 2, ',', '.')) ?> h</td>
                        <td><?= e((string)($eintrag['project'] ?? '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start(
        'pm-dienstplan',
        __t('Dienstplan / Schichtplan', 'Shift roster'),
        (string)count($schichten) . ' ' . __t('Schichten', 'shifts'),
        'calendar'
    ); ?>
    <?php if ($schichten === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Schichten eingetragen.', 'No shifts on file.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Ende', 'End')) ?></th>
                    <th><?= e(__t('Bereich', 'Area')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Notiz', 'Note')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($schichten as $schicht) : ?>
                    <tr>
                        <td><?= e((string)($schicht['start_time'] ?? '')) ?></td>
                        <td><?= e((string)($schicht['end_time'] ?? '')) ?></td>
                        <td><?= e((string)($schicht['zone'] ?? 'kino')) ?></td>
                        <td><?= e((string)($schicht['status'] ?? 'geplant')) ?></td>
                        <td><?= e((string)($schicht['note'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start(
        'pm-urlaub',
        __t('Urlaub & Abwesenheiten', 'Leave & absence'),
        (int)($urlaub['rest'] ?? 0) . ' ' . __t('Tage Rest', 'days remaining'),
        'calendar',
        true
    ); ?>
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
    <form method="post" action="<?= e(seite('employee_profile')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="urlaub_beantragen">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="pm-ess-typ"><?= e(__t('Art', 'Type')) ?></label>
                <select class="ch-input" id="pm-ess-typ" name="typ">
                    <option value="urlaub"><?= e(__t('Urlaub', 'Vacation')) ?></option>
                    <option value="krank"><?= e(__t('Krankmeldung', 'Sick leave')) ?></option>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pm-ess-von"><?= e(__t('Von', 'From')) ?></label>
                <input class="ch-input" id="pm-ess-von" type="date" name="von" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="pm-ess-bis"><?= e(__t('Bis', 'To')) ?></label>
                <input class="ch-input" id="pm-ess-bis" type="date" name="bis" required>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="pm-ess-notiz"><?= e(__t('Notiz (optional)', 'Note (optional)')) ?></label>
            <input class="ch-input" id="pm-ess-notiz" type="text" name="notiz" maxlength="255">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Antrag einreichen', 'Submit request')) ?>
        </button>
    </form>
    <?php mc_accordion_end(); ?>

    <?php mc_accordion_start(
        'pm-antraege',
        __t('Meine Anträge', 'My requests'),
        (string)count($antraege),
        'check'
    ); ?>
    <?php if ($antraege === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Anträge.', 'No requests yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Art', 'Type')) ?></th>
                    <th><?= e(__t('Von', 'From')) ?></th>
                    <th><?= e(__t('Bis', 'To')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Notiz', 'Note')) ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($antraege as $antrag) : ?>
                    <tr>
                        <td><?= e((string)($antrag['type'] ?? '')) ?></td>
                        <td><?= e((string)($antrag['date_from'] ?? '')) ?></td>
                        <td><?= e((string)($antrag['date_to'] ?? '')) ?></td>
                        <td><?= e((string)($antrag['status'] ?? '')) ?></td>
                        <td><?= e((string)($antrag['note'] ?? '')) ?></td>
                        <td>
                            <?php if ((string)($antrag['status'] ?? '') === 'beantragt') : ?>
                                <form method="post" action="<?= e(seite('employee_profile')) ?>"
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
        </div>
    <?php endif; ?>
    <?php mc_accordion_end(); ?>
</div>
