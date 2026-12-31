<?php

/**
 * View: admin_guestbook (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_guestbook.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: Gästebuch', 'Admin Interface: Guestbook')) ?><?php
endif; ?>

<?= ch_page_feedback([], '', implode(' · ', $erfolg)) ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Einträge (neueste zuerst, max. 200)', 'Entries (newest first, max. 200)')) ?></h2>
    <?php if (!$eintraege) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('mail') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Einträge.', 'No entries yet.')) ?></span>
            <span class="ch-empty__text">
                <?= e(__t('Neue Rezensionen erscheinen hier nach der Freigabe.', 'New reviews appear here once approved.')) ?>
            </span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>#</th><th>Name</th><th><?= e(__t('E-Mail', 'Email')) ?></th><th>Film</th><th><?= e(__t('Bewertung', 'Rating')) ?></th><th>Status</th><th><?= e(__t('Text', 'Text')) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($eintraege as $g) : ?>
                    <tr>
                        <td><?= (int)$g['id'] ?></td>
                        <td><?= e($g['name']) ?></td>
                        <td><?= e($g['mail']) ?></td>
                        <td><?= (int)($g['film_id'] ?? 0) ?: '–' ?></td>
                        <td><?= ($g['rating'] ?? null) !== null ? (int)$g['rating'] . '/5' : '–' ?></td>
                        <td><?= e((string)($g['status'] ?? 'approved')) ?></td>
                        <td><?= e(mb_strimwidth((string)$g['text'], 0, 160, '…')) ?></td>
                        <td>
                            <?php if (($g['status'] ?? '') === 'pending') : ?>
                                <form method="post" action="<?= e(seite('admin_guestbook')) ?>" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="bewertung_freigeben">
                                    <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                    <button class="ch-btn ch-btn--small" type="submit"><?= e(__t('Freigeben', 'Approve')) ?></button>
                                </form>
                                <form method="post" action="<?= e(seite('admin_guestbook')) ?>" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="bewertung_ablehnen">
                                    <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= e(__t('Ablehnen', 'Reject')) ?></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(seite('admin_guestbook')) ?>"
                                  onsubmit="return confirm('<?= e(__t('Eintrag löschen?', 'Delete entry?')) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="loeschen">
                                <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Kontaktanfragen aus dem Chat (neueste zuerst, max. 50)', 'Contact requests from the chat (newest first, max. 50)')) ?></h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Handover aus dem Kinobot-Widget („Mit einem Menschen sprechen“, Rev. 10) – Name, E-Mail und Nachricht gesendet über',
            'Handover from the Kinobot widget (“Talk to a human”, Rev. 10) – name, email and message sent via'
        )) ?> <code>chat_kontakt</code>.
    </p>
    <?php if (!$kontaktAnfragen) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('mail') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Kontaktanfragen.', 'No contact requests yet.')) ?></span>
            <span class="ch-empty__text">
                <?= e(__t('Handover-Anfragen aus dem Chat-Widget landen hier.', 'Chat widget handover requests appear here.')) ?>
            </span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>#</th><th><?= e(__t('Zeit', 'Time')) ?></th><th>Name</th><th><?= e(__t('E-Mail', 'Email')) ?></th>
                    <th><?= e(__t('Nachricht', 'Message')) ?></th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($kontaktAnfragen as $k) : ?>
                    <tr>
                        <td><?= (int)$k['id'] ?></td>
                        <td><?= e($k['created_at']) ?></td>
                        <td><?= e($k['name']) ?></td>
                        <td><?= e($k['email']) ?></td>
                        <td><?= e(mb_strimwidth((string)$k['message'], 0, 160, '…')) ?></td>
                        <td><?= e($k['status']) ?></td>
                        <td>
                            <?php if ($k['status'] === 'neu') : ?>
                                <form method="post" action="<?= e(seite('admin_guestbook')) ?>" style="display:inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="kontakt_bearbeitet">
                                    <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                    <button class="ch-btn ch-btn--small" type="submit"><?= e(__t('Erledigt', 'Done')) ?></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(seite('admin_guestbook')) ?>" style="display:inline"
                                  onsubmit="return confirm('<?= e(__t('Kontaktanfrage löschen?', 'Delete contact request?')) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="kontakt_loeschen">
                                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
