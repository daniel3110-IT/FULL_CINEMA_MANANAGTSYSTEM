<?php

/**
 * View: admin_shifts (Rev. 83 S20, ADR-04b) — shift schedule (internal mgmt).
 * Variables are provided by the controller (app/controllers/admin_shifts.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Schichtplan', 'Shift schedule')) ?>
<?php endif; ?>

<?php if ($shiftOk !== '') : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($shiftOk) ?></div>
<?php endif; ?>
<?php if ($shiftFehler !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e(implode(' ', $shiftFehler)) ?></div>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Neue Schicht anlegen', 'Create new shift')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_shifts')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="schicht_anlegen">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="shift-ma"><?= e(__t('Mitarbeiter:in', 'Staff member')) ?></label>
                <select class="ch-input" id="shift-ma" name="id_benutzer" required>
                    <?php foreach ($shiftMitarbeiter as $ma) : ?>
                        <option value="<?= (int)$ma['member_id'] ?>"><?= e((string)$ma['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="shift-beginn"><?= e(__t('Beginn', 'Start')) ?></label>
                <input class="ch-input" type="datetime-local" id="shift-beginn" name="beginn" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="shift-ende"><?= e(__t('Ende', 'End')) ?></label>
                <input class="ch-input" type="datetime-local" id="shift-ende" name="ende" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="shift-zone"><?= e(__t('Bereich', 'Zone')) ?></label>
                <select class="ch-input" id="shift-zone" name="zone">
                    <option value="kino"><?= e(__t('Kino (Halls 1–10)', 'Cinema (Halls 1–10)')) ?></option>
                    <option value="lounge"><?= e(__t('Luxury Lounges 11–14', 'Luxury Lounges 11–14')) ?></option>
                    <option value="club"><?= e(__t('Member Club 15', 'Member Club 15')) ?></option>
                    <option value="restaurant"><?= e(__t('Restaurant', 'Restaurant')) ?></option>
                    <option value="bar"><?= e(__t('Bar', 'Bar')) ?></option>
                </select>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="shift-notiz"><?= e(__t('Notiz (optional)', 'Note (optional)')) ?></label>
            <input class="ch-input" type="text" id="shift-notiz" name="notiz" maxlength="255">
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Schicht anlegen', 'Create shift')) ?></button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Geplante Schichten', 'Scheduled shifts')) ?></h2>
    <?php if ($schichten === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Schichten geplant.', 'No shifts scheduled yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th><?= e(__t('Mitarbeiter:in', 'Staff member')) ?></th>
                        <th><?= e(__t('Beginn', 'Start')) ?></th>
                        <th><?= e(__t('Ende', 'End')) ?></th>
                        <th><?= e(__t('Bereich', 'Zone')) ?></th>
                        <th><?= e(__t('Status', 'Status')) ?></th>
                        <th><?= e(__t('Notiz', 'Note')) ?></th>
                        <th><?= e(__t('Aktionen', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($schichten as $sch) : ?>
                    <tr>
                        <td><?= e((string)($sch['employees'] ?? '—')) ?></td>
                        <td><?= e((string)$sch['start_time']) ?></td>
                        <td><?= e((string)$sch['end_time']) ?></td>
                        <td><?= e((string)($sch['zone'] ?? 'kino')) ?></td>
                        <td><span class="ch-badge"><?= e((string)$sch['status']) ?></span></td>
                        <td><?= e((string)($sch['note'] ?? '')) ?></td>
                        <td class="ch-table__aktionen">
                            <?php if ((string)$sch['status'] !== 'abgesagt') : ?>
                            <form method="post" action="<?= e(seite('admin_shifts')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="schicht_abbrechen">
                                <input type="hidden" name="id" value="<?= (int)$sch['id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit"><?=
                                    e(__t('Absagen', 'Cancel')) ?></button>
                            </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(seite('admin_shifts')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="schicht_loeschen">
                                <input type="hidden" name="id" value="<?= (int)$sch['id'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?=
                                    e(__t('Löschen', 'Delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php // Rev. 84 (S4b): upcoming shift coverage per zone (planning grid). ?>
<section class="ch-card">
    <h2 class="ch-card__title">
        <?= e(__t('Abdeckung (kommende Schichten je Bereich)', 'Coverage (upcoming shifts per zone)')) ?>
    </h2>
    <?php if (($shiftAbdeckung ?? []) === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine kommenden Schichten geplant.', 'No upcoming shifts scheduled.')) ?>
        </p>
    <?php else : ?>
        <ul>
            <?php foreach ($shiftAbdeckung as $cov) : ?>
                <li><?= e((string)$cov['zone']) ?>: <?= (int)$cov['n'] ?>
                    <?= e(__t('Schichten', 'shifts')) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
