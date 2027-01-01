<?php

/**
 * View: admin_invoice_trigger (Rev. 122, F-113) — booking → invoice trigger.
 * Variables: $ivtAktiv, $ivtMeldung, $ivtBookings, $ivtKeys.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Rechnung aus Buchung (Invoice Ninja)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>erp_invoiceninja</code>)</th>
                <td><?= $ivtAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>Idempotenz-Schlüssel (invoice_ninja)</th><td><?= count($ivtKeys) ?></td></tr>
        </tbody>
    </table>
    <?php if (!$ivtAktiv) : ?>
        <div class="ch-alert" role="status">Invoice Ninja ist deaktiviert (Integration disabled) — Trigger gesperrt.</div>
    <?php endif; ?>
    <?php if ($ivtMeldung !== '') : ?>
        <div class="ch-alert" role="status"><?= e($ivtMeldung) ?></div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Abgeholte Buchungen (ohne Rechnung prüfen)</h2>
    <?php if ($ivtBookings === []) : ?>
        <p class="ch-text-muted">Keine abgeholten Buchungen vorhanden.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>ID</th><th>Name</th><th>Mail</th><th>Summe</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($ivtBookings as $b) : ?>
                    <tr>
                        <td><?= (int)$b['reservation_id'] ?></td>
                        <td><?= e((string)($b['name'] ?? '')) ?></td>
                        <td><?= e((string)($b['mail'] ?? '')) ?></td>
                        <td><?= e((string)($b['total_price'] ?? '')) ?></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_invoice_trigger')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="reservation_id" value="<?= (int)$b['reservation_id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="invoice_trigger"
                                    <?= $ivtAktiv ? '' : 'disabled' ?>>Rechnung erzeugen</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
