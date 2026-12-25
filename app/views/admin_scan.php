<?php

/**
 * View: admin_scan (Rev. 54) — QR e-ticket scan form and result.
 * Variables come from the controller (app/controllers/admin_scan.php).
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)): ?>
    <h1 class="ch-title"><?= e(__t('Ticket-Scan (QR)', 'QR ticket scan')) ?></h1>
<?php endif; ?>

<p class="ch-text-muted">
    <?= e(__t(
        'QR-Payload einfuegen und pruefen. Gueltige Tickets werden auf abgeholt gesetzt.',
        'Paste the QR payload. Valid tickets are switched to status abgeholt.'
    )) ?>
</p>

<?php foreach ($fehler as $f): ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>

<?php if (is_array($erfolg)): ?>
    <div class="ch-alert ch-alert--success" role="status">
        <?= e(__t('Ticket gueltig - als abgeholt markiert.', 'Ticket valid - marked as collected.')) ?>
        <br><?= e((string)($erfolg['title'] ?? '—')) ?>
        · <?= e((string)($erfolg['booking_number'] ?? '')) ?>
        · <?= e((string)($erfolg['name'] ?? '')) ?>
    </div>
<?php endif; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('QR-Code pruefen', 'Validate QR code')) ?></h2>
    <form method="post" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="ch-field">
            <label class="ch-label" for="qr-payload"><?= e(__t('QR-Payload', 'QR payload')) ?>:</label>
            <textarea class="ch-input" id="qr-payload" name="qr_payload" rows="4" required></textarea>
        </div>
        <div class="ch-form-row">
            <div class="ch-field ch-field--submit">
                <button class="ch-btn ch-btn--primary" type="submit">
                    <?= icon('check') ?> <?= e(__t('Pruefen', 'Validate')) ?>
                </button>
            </div>
        </div>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">
        <?= e(__t('Letzte Tickets mit QR-Code', 'Latest tickets with QR payload')) ?>
    </h2>
    <?php if (empty($letzte)): ?>
        <p class="ch-text-muted"><?= e(__t('Keine Tickets vorhanden.', 'No tickets available.')) ?></p>
    <?php else: ?>
        <table class="ch-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= e(__t('Buchung', 'Booking')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Payload', 'Payload')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($letzte as $z): ?>
                <tr>
                    <td><?= (int)$z['reservation_id'] ?></td>
                    <td><?= e((string)($z['booking_number'] ?? '')) ?></td>
                    <td><?= e((string)$z['status']) ?></td>
                    <td>
                        <details>
                            <summary><?= e(__t('anzeigen', 'show')) ?></summary>
                            <code><?= e((string)$z['qr_hash']) ?></code>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
