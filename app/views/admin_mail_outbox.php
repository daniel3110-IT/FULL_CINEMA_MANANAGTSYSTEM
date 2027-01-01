<?php

/**
 * View: admin_mail_outbox (Rev. 122, F-116) — mail outbox inspector.
 * Variables: $outboxRows, $outboxFilter, $outboxMeldung, $outboxStatus.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Mail Outbox Inspector') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Outbox-Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Offen</th><td><?= (int)($outboxStatus['offen'] ?? 0) ?></td></tr>
            <tr><th>Gesendet</th><td><?= (int)($outboxStatus['gesendet'] ?? 0) ?></td></tr>
            <tr><th>Fehler</th><td><?= (int)($outboxStatus['fehler'] ?? 0) ?></td></tr>
        </tbody>
    </table>
    <?php if ($outboxMeldung !== '') : ?>
        <div class="ch-alert" role="status"><?= e($outboxMeldung) ?></div>
    <?php endif; ?>
    <nav class="ch-tabs" aria-label="Status-Filter">
        <a class="ch-btn ch-btn--small<?= $outboxFilter === '' ? ' ch-btn--primary' : '' ?>"
           href="<?= e(seite('admin_mail_outbox')) ?>">alle</a>
        <?php foreach (['offen', 'gesendet', 'fehler'] as $f) : ?>
            <a class="ch-btn ch-btn--small<?= $outboxFilter === $f ? ' ch-btn--primary' : '' ?>"
               href="<?= e(seite('admin_mail_outbox', ['status' => $f])) ?>"><?= e($f) ?></a>
        <?php endforeach; ?>
    </nav>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Outbox-Einträge (neueste zuerst)</h2>
    <?php if ($outboxRows === []) : ?>
        <p class="ch-text-muted">Keine Einträge vorhanden.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead>
                <tr><th>ID</th><th>Empfänger</th><th>Betreff</th><th>Status</th>
                    <th>Versuche</th><th>Letzter Fehler</th><th>Erstellt</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($outboxRows as $row) : ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= e((string)$row['recipient']) ?></td>
                        <td><?= e((string)$row['subject']) ?></td>
                        <td><code><?= e((string)$row['status']) ?></code></td>
                        <td><?= (int)$row['attempts'] ?></td>
                        <td title="<?= e((string)($row['last_error'] ?? '')) ?>">
                            <?= e(mb_substr((string)($row['last_error'] ?? ''), 0, 60)) ?></td>
                        <td><?= e((string)$row['created_at']) ?></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_mail_outbox', array_filter(['status' => $outboxFilter]))) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="resend">Resend</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
