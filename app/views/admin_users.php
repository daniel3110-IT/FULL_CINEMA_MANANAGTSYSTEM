<?php

/**
 * View: admin_users (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_users.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Admin-Interface: Benutzer', 'Admin Interface: Users')) ?><?php
endif; ?>

<?= ch_page_feedback([], implode(' · ', $fehler), implode(' · ', $erfolg)) ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Administratoren / Management', 'Administrators / Management')) ?> (<?= count($admins) ?>)</h2>
    <p class="ch-text-muted"><small>Rev. 16: <?= e(__t(
        'administratorspezifische Ansicht ohne E-Mail-Spalte – Anzeige erfolgt ausschließlich über den Benutzernamen.',
        'administrator-specific view without email column – displayed solely by username.'
    )) ?></small></p>
    <?php if (!$admins) : ?>
        <div class="ch-empty">
            <span class="ch-empty__titel"><?= e(__t('Keine Administratorenkonten vorhanden.', 'No administrator accounts.')) ?></span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th><?= e(__t('Benutzername', 'Username')) ?></th><th><?= e(__t('Kunden-Nr.', 'Customer no.')) ?></th>
                    <th>Status</th><th><?= e(__t('Seit', 'Since')) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($admins as $b) :
                    $istIch = ((int)$b['member_id'] === $meineId); ?>
                    <tr>
                        <td><strong><?= e($b['name'] !== null && $b['name'] !== '' ? $b['name'] : __t('(ohne Benutzername)', '(no username)')) ?></strong><?= $istIch ? ' <em>' . e(__t('(Sie)', '(you)')) . '</em>' : '' ?></td>
                        <td><code><?= e($b['customer_number'] ?? '–') ?></code></td>
                        <td><?= (int)$b['is_active'] === 1 ? e(__t('aktiv', 'active')) : e(__t('deaktiviert', 'deactivated')) ?></td>
                        <td><?= e($b['created_at']) ?></td>
                        <td class="ch-table__aktionen">
                            <?php if (!$istIch) : ?>
                                <form method="post" action="<?= e(seite('admin_users')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rolle">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$b['member_id'] ?>">
                                    <input type="hidden" name="rolle" value="kunde">
                                    <button class="ch-btn ch-btn--small" type="submit"><?= e(__t('Zu Kunde machen', 'Make customer')) ?></button>
                                </form>
                                <form method="post" action="<?= e(seite('admin_users')) ?>"
                                      onsubmit="return confirm('<?= e(__t('Benutzer', 'User')) ?> <?= $b['is_active'] ? e(__t('deaktivieren', 'deactivate')) : e(__t('aktivieren', 'activate')) ?>?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="aktiv">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$b['member_id'] ?>">
                                    <button class="ch-btn ch-btn--small <?= $b['is_active'] ? 'ch-btn--danger' : 'ch-btn--primary' ?>" type="submit">
                                        <?= $b['is_active'] ? e(__t('Deaktivieren', 'Deactivate')) : e(__t('Aktivieren', 'Activate')) ?>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="ch-text-muted"><?= e(__t('eigenes Konto – geschützt', 'own account – protected')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Kunden', 'Customers')) ?> (<?= count($kunden) ?>)</h2>
    <?php if (!$kunden) : ?>
        <div class="ch-empty">
            <span class="ch-empty__titel"><?= e(__t('Noch keine Kundenkonten.', 'No customer accounts yet.')) ?></span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th><?= e(__t('E-Mail', 'Email')) ?></th><th><?= ch_table_sort_link('admin_users', __t('Name', 'Name'), 'name', $chSortSpalte, $chSortDir) ?></th><th class="ch-hide-sm"><?= ch_table_sort_link('admin_users', __t('Kunden-Nr.', 'Customer no.'), 'id', $chSortSpalte, $chSortDir) ?></th>
                    <th><?= e(__t('Telefon / Ort', 'Phone / City')) ?></th><th>Status</th><th class="ch-hide-sm"><?= ch_table_sort_link('admin_users', __t('Seit', 'Since'), 'created_at', $chSortSpalte, $chSortDir) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($kunden as $b) :
                    $istIch = ((int)$b['member_id'] === $meineId); ?>
                    <tr>
                        <td><?= e($b['email']) ?></td>
                        <td><?= e($b['name']) ?></td>
                        <td class="ch-hide-sm"><code><?= e($b['customer_number'] ?? '–') ?></code></td>
                        <td><?= e(trim(($b['phone'] ?? '') . ($b['city'] !== '' || $b['phone'] !== '' ? ' · ' . ($b['city'] ?? '') : ''))) ?: '–' ?></td>
                        <td><?= (int)$b['is_active'] === 1 ? e(__t('aktiv', 'active')) : e(__t('deaktiviert', 'deactivated')) ?></td>
                        <td class="ch-hide-sm"><?= e($b['created_at']) ?></td>
                        <td class="ch-table__aktionen">
                            <?php if (!$istIch) : ?>
                                <form method="post" action="<?= e(seite('admin_users')) ?>"
                                      onsubmit="return confirm('<?= e(__t('Benutzer', 'User')) ?> <?= $b['is_active'] ? e(__t('deaktivieren', 'deactivate')) : e(__t('aktivieren', 'activate')) ?>?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="aktiv">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$b['member_id'] ?>">
                                    <button class="ch-btn ch-btn--small <?= $b['is_active'] ? 'ch-btn--danger' : 'ch-btn--primary' ?>" type="submit">
                                        <?= $b['is_active'] ? e(__t('Deaktivieren', 'Deactivate')) : e(__t('Aktivieren', 'Activate')) ?>
                                    </button>
                                </form>
                                <?php // Rev. 57: delete a customer (confirmation + CSRF; controller re-checks the role). ?>
                                <form method="post" action="<?= e(seite('admin_users')) ?>"
                                      onsubmit="return confirm('<?= e(__t('Diesen Kunden wirklich löschen?', 'Really delete this customer?')) ?>');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="loeschen">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$b['member_id'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                        <?= e(__t('Kunde löschen', 'Delete customer')) ?>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="ch-text-muted">
                                    <?= e(__t('eigenes Konto – geschützt', 'own account – protected')) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= ch_table_pagination('admin_users', $chSeiteNr, $chKundenSeiten) ?>
    <?php endif; ?>
</section>
