<?php

/**
 * View: admin_time_tracking (Rev. 73) — Zeiterfassung (Management-Interface).
 * Variables from app/controllers/admin_time_tracking.php:
 * $fehler, $meldungen, $eintraege, $offeneSessions, $mitarbeiterListe,
 * $meineOffene, $meinePause, $offenePausenJeSession, $summeStunden,
 * $canManage, $myId, $von, $bis, $projekt, $filterUserId.
 */

declare(strict_types=1);

$fmtZeit = static fn(?string $v): string => !empty($v)
    ? date('d.m.Y H:i', (int)strtotime($v)) : '–';
$fmtPause = static fn(int $sek): string => number_format($sek / 60, 0, ',', '.') . ' min';
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Zeiterfassung', 'Time tracking')) ?></h1>
<?php endif; ?>

<?php foreach ($fehler as $f) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php foreach ($meldungen as $m) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($m) ?></div>
<?php endforeach; ?>

<!-- Self-service: clock in/out + breaks for the logged-in user -->
<details class="ch-card ch-mb">
    <summary class="ch-card__title"><?= e(__t('Meine Zeiterfassung', 'My time tracking')) ?></summary>
    <?php if ($meineOffene === null) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Keine laufende Zeiterfassung. Jetzt einstempeln:',
            'No running session. Clock in now:'
        )) ?></p>
        <form class="ch-form" method="post" action="<?= e(seite('admin_time_tracking')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="clock_in">
            <input type="hidden" name="id_benutzer" value="<?= (int)$myId ?>">
            <div class="ch-form-row">
                <div class="ch-field">
                    <label class="ch-label" for="zt-projekt">
                        <?= e(__t('Projekt / Schicht (optional)', 'Project / shift (optional)')) ?>
                    </label>
                    <input class="ch-input" id="zt-projekt" type="text" name="projekt" maxlength="100"
                           placeholder="z. B. Kasse, Bar, Projektion">
                </div>
                <div class="ch-field">
                    <label class="ch-label" for="zt-notiz"><?= e(__t('Notiz (optional)', 'Note (optional)')) ?></label>
                    <input class="ch-input" id="zt-notiz" type="text" name="notiz" maxlength="500">
                </div>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Einstempeln', 'Clock in')) ?></button>
        </form>
    <?php else : ?>
        <p>
            <strong><?= e(__t('Läuft seit', 'Running since')) ?>:</strong>
            <?= e($fmtZeit((string)$meineOffene['GestartetAm'])) ?>
            <?php if (!empty($meineOffene['Projekt'])) : ?>
                · <?= e(__t('Projekt', 'Project')) ?>: <?= e((string)$meineOffene['Projekt']) ?>
            <?php endif; ?>
            <?php if ($meinePause !== null) : ?>
                · <strong><?= e(__t('Pause läuft seit', 'Break running since')) ?>
                    <?= e($fmtZeit((string)$meinePause['GestartetAm'])) ?></strong>
            <?php endif; ?>
        </p>
        <div class="ch-actionbar">
            <?php if ($meinePause === null) : ?>
                <form method="post" action="<?= e(seite('admin_time_tracking')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="break_start">
                    <input type="hidden" name="entry_id" value="<?= (int)$meineOffene['ID_Zeiterfassung'] ?>">
                    <button class="ch-btn" type="submit"><?= e(__t('Pause starten', 'Start break')) ?></button>
                </form>
            <?php else : ?>
                <form method="post" action="<?= e(seite('admin_time_tracking')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="break_end">
                    <input type="hidden" name="entry_id" value="<?= (int)$meineOffene['ID_Zeiterfassung'] ?>">
                    <input type="hidden" name="break_id" value="<?= (int)$meinePause['ID_Pause'] ?>">
                    <button class="ch-btn" type="submit"><?= e(__t('Pause beenden', 'End break')) ?></button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= e(seite('admin_time_tracking')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="clock_out">
                <input type="hidden" name="entry_id" value="<?= (int)$meineOffene['ID_Zeiterfassung'] ?>">
                <button class="ch-btn ch-btn--danger" type="submit"><?= e(__t('Ausstempeln', 'Clock out')) ?></button>
            </form>
        </div>
    <?php endif; ?>
</details>

<?php if ($canManage) : ?>
<section class="ch-grid--kpi ch-mb" aria-label="<?= e(__t('Kennzahlen', 'Key figures')) ?>">
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= count($offeneSessions) ?></span>
        <span class="ch-kpi__marke"><?= e(__t('Laufende Sitzungen', 'Open sessions')) ?></span>
    </div>
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= count($eintraege) ?></span>
        <span class="ch-kpi__marke"><?= e(__t('Zeiteinträge (gefiltert)', 'Entries (filtered)')) ?></span>
    </div>
    <div class="ch-kpi">
        <span class="ch-kpi__wert"><?= number_format((float)$summeStunden, 2, ',', '.') ?> h</span>
        <span class="ch-kpi__marke"><?= e(__t('Netto-Stunden (gefiltert)', 'Net hours (filtered)')) ?></span>
    </div>
</section>

<details class="ch-card ch-mb">
    <summary class="ch-card__title"><?= e(__t('Mitarbeiter einstempeln', 'Clock in an employee')) ?></summary>
    <form class="ch-form" method="post" action="<?= e(seite('admin_time_tracking')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="clock_in">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="zt-ma"><?= e(__t('Mitarbeiter', 'Employee')) ?></label>
                <select class="ch-input" id="zt-ma" name="id_benutzer" required>
                    <?php foreach ($mitarbeiterListe as $ma) : ?>
                        <option value="<?= (int)$ma['ID_Benutzer'] ?>">
                            <?= e((string)($ma['Name'] ?? '#' . $ma['ID_Benutzer'])) ?>
                            <?= !empty($ma['PersonalNummer']) ? ' (' . e((string)$ma['PersonalNummer']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="zt-ma-projekt">
                    <?= e(__t('Projekt / Schicht', 'Project / shift')) ?>
                </label>
                <input class="ch-input" id="zt-ma-projekt" type="text" name="projekt" maxlength="100">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Einstempeln', 'Clock in')) ?></button>
    </form>
</details>

<details class="ch-card ch-mb">
    <summary class="ch-card__title"><?= e(__t('Filter', 'Filters')) ?></summary>
    <form class="ch-filterbar" method="get" action="">
        <input type="hidden" name="seite" value="admin_time_tracking">
        <div class="ch-field">
            <label class="ch-label" for="zt-von"><?= e(__t('Von', 'From')) ?></label>
            <input class="ch-input" id="zt-von" type="date" name="von" value="<?= e($von) ?>">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="zt-bis"><?= e(__t('Bis', 'To')) ?></label>
            <input class="ch-input" id="zt-bis" type="date" name="bis" value="<?= e($bis) ?>">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="zt-user"><?= e(__t('Mitarbeiter', 'Employee')) ?></label>
            <select class="ch-input" id="zt-user" name="user_id">
                <option value="0"><?= e(__t('Alle', 'All')) ?></option>
                <?php foreach ($mitarbeiterListe as $ma) : ?>
                    <option value="<?= (int)$ma['ID_Benutzer'] ?>"
                        <?= (int)$ma['ID_Benutzer'] === $filterUserId ? 'selected' : '' ?>>
                        <?= e((string)($ma['Name'] ?? '#' . $ma['ID_Benutzer'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="zt-proj-f"><?= e(__t('Projekt', 'Project')) ?></label>
            <input class="ch-input" id="zt-proj-f" type="text" name="projekt"
                   value="<?= e($projekt) ?>" maxlength="100">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Filtern', 'Filter')) ?></button>
        <a class="ch-btn" href="<?= e(seite('admin_time_tracking')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
    </form>
</details>
<?php endif; ?>

<?php if ($canManage) : ?>
<details class="ch-card ch-mb">
    <summary class="ch-card__title">
        <?= e(__t('Laufende Sitzungen', 'Open sessions')) ?> (<?= count($offeneSessions) ?>)
    </summary>
    <?php if ($offeneSessions === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine laufenden Sitzungen.', 'No open sessions.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Mitarbeiter', 'Employee')) ?></th>
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Projekt', 'Project')) ?></th>
                    <th><?= e(__t('Pause', 'Break')) ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($offeneSessions as $os) :
                    $osId = (int)$os['ID_Zeiterfassung'];
                    $osPause = $offenePausenJeSession[$osId] ?? null; ?>
                    <tr>
                        <td><strong>
                            <?= e((string)($os['BenutzerName'] ?? ('#' . (int)$os['ID_Benutzer']))) ?>
                        </strong></td>
                        <td><?= e($fmtZeit((string)$os['GestartetAm'])) ?></td>
                        <td><?= e((string)($os['Projekt'] ?? '–')) ?></td>
                        <td><?= $osPause !== null
                            ? e(__t('läuft seit', 'running since')) . ' ' . e($fmtZeit((string)$osPause['GestartetAm']))
                            : '–' ?></td>
                        <td class="ch-table__aktionen">
                            <?php if ($osPause === null) : ?>
                                <form method="post" action="<?= e(seite('admin_time_tracking')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="break_start">
                                    <input type="hidden" name="entry_id" value="<?= $osId ?>">
                                    <button class="ch-btn ch-btn--small" type="submit">
                                        <?= e(__t('Pause', 'Break')) ?>
                                    </button>
                                </form>
                            <?php else : ?>
                                <form method="post" action="<?= e(seite('admin_time_tracking')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="break_end">
                                    <input type="hidden" name="entry_id" value="<?= $osId ?>">
                                    <input type="hidden" name="break_id" value="<?= (int)$osPause['ID_Pause'] ?>">
                                    <button class="ch-btn ch-btn--small" type="submit">
                                        <?= e(__t('Pause beenden', 'End break')) ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(seite('admin_time_tracking')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="clock_out">
                                <input type="hidden" name="entry_id" value="<?= $osId ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                    <?= e(__t('Ausstempeln', 'Clock out')) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>
<?php endif; ?>

<details class="ch-card ch-mb">
    <summary class="ch-card__title">
        <?= e(__t('Zeiteinträge', 'Time entries')) ?> (<?= count($eintraege) ?> ·
        <?= number_format((float)$summeStunden, 2, ',', '.') ?> h)
    </summary>
    <?php if ($eintraege === []) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('calendar') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Zeiteinträge', 'No time entries yet')) ?></span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Datum', 'Date')) ?></th>
                    <?php if ($canManage) : ?><th><?= e(__t('Mitarbeiter', 'Employee')) ?></th><?php endif; ?>
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Ende', 'End')) ?></th>
                    <th><?= e(__t('Pause', 'Break')) ?></th>
                    <th><?= e(__t('Netto', 'Net')) ?></th>
                    <th><?= e(__t('Projekt', 'Project')) ?></th>
                    <th class="ch-hide-sm"><?= e(__t('Quelle', 'Source')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($eintraege as $eintrag) : ?>
                    <tr>
                        <td><?= e(date('d.m.Y', (int)strtotime((string)$eintrag['GestartetAm']))) ?></td>
                        <?php if ($canManage) : ?>
                            <td><?= e((string)($eintrag['BenutzerName'] ?? ('#' . (int)$eintrag['ID_Benutzer']))) ?>
                                <?php if (!empty($eintrag['PersonalNummer'])) : ?>
                                    <small class="ch-text-muted">(<?= e((string)$eintrag['PersonalNummer']) ?>)</small>
                                <?php endif; ?></td>
                        <?php endif; ?>
                        <td><?= e($fmtZeit((string)$eintrag['GestartetAm'])) ?></td>
                        <td><?= !empty($eintrag['BeendetAm'])
                            ? e($fmtZeit((string)$eintrag['BeendetAm']))
                            : '<em>' . e(__t('läuft', 'running')) . '</em>' ?></td>
                        <td><?= e($fmtPause((int)($eintrag['PauseSekunden'] ?? 0))) ?></td>
                        <td><strong><?= number_format(time_tracking_net_hours($eintrag), 2, ',', '.') ?> h</strong></td>
                        <td><?= e((string)($eintrag['Projekt'] ?? '–')) ?></td>
                        <td class="ch-hide-sm"><?= e((string)($eintrag['Quelle'] ?? 'lokal')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>



