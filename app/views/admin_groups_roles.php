<?php

/**
 * View: admin_groups_roles (Rev. 94) — dark-mode Groups & Roles manager.
 * Variables from controllers/admin_groups_roles.php: $fehler, $meldungen,
 * $rollenListe (roles + counters), $mitglieder, $zuordnungen, $modulAktionen.
 * Dark token styling lives in assets/css/management_center.css (.ch-admin-container).
 */

declare(strict_types=1);

/** Map a role key to a badge class (super_admin / manager / mitarbeiter / technik). */
function gr_badge_klasse(string $keyName): string
{
    $key = strtolower($keyName);
    if (str_contains($key, 'super') || in_array($key, ['admin', 'mgmt'], true)) {
        return 'ch-badge--accent';
    }
    if (str_contains($key, 'manager')) {
        return 'ch-badge--info';
    }
    if (str_contains($key, 'technik') || str_contains($key, 'tech')) {
        return 'ch-badge--warn';
    }
    return 'ch-badge--ok';
}
?>
<div class="ch-admin-container ch-gr">
    <?php foreach ($fehler as $f) : ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php endforeach; ?>
    <?php foreach ($meldungen as $m) : ?><div class="ch-alert ch-alert--success" role="status"><?= e($m) ?></div><?php endforeach; ?>

    <div class="ch-gr__toolbar">
        <input class="ch-input ch-gr__suche" id="gr-suche" type="search"
               placeholder="<?= e(__t('Gruppen durchsuchen …', 'Search groups …')) ?>"
               aria-label="<?= e(__t('Gruppen durchsuchen', 'Search groups')) ?>"
               autocomplete="off">
        <select class="ch-input ch-gr__filter" id="gr-filter"
                aria-label="<?= e(__t('Nach Rolle filtern', 'Filter by role')) ?>">
            <option value=""><?= e(__t('Alle Rollen', 'All roles')) ?></option>
            <option value="super_admin">super_admin</option>
            <option value="manager">manager</option>
            <option value="mitarbeiter">mitarbeiter</option>
            <option value="technik">technik</option>
        </select>
        <details class="ch-gr__neu">
            <summary class="ch-btn-primary">+ <?= e(__t('Neue Gruppe', 'New group')) ?></summary>
            <form class="ch-gr__neuform" method="post" action="<?= e(seite('admin_groups_roles')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="gruppe_anlegen">
                <label class="ch-label" for="gr-key"><?= e(__t('Schlüssel', 'Key')) ?></label>
                <input class="ch-input" id="gr-key" name="key_name" maxlength="40"
                       pattern="[a-z0-9_]{2,40}" required placeholder="z. B. technik">
                <label class="ch-label" for="gr-label"><?= e(__t('Bezeichnung', 'Label')) ?></label>
                <input class="ch-input" id="gr-label" name="label" maxlength="120" required>
                <button class="ch-btn-primary" type="submit"><?= e(__t('Anlegen', 'Create')) ?></button>
            </form>
        </details>
    </div>

    <table class="ch-gr__table" id="gr-tabelle">
        <thead>
            <tr>
                <th><?= e(__t('Gruppe', 'Group')) ?></th>
                <th><?= e(__t('Schlüssel', 'Key')) ?></th>
                <th><?= e(__t('Mitglieder', 'Members')) ?></th>
                <th><?= e(__t('Rechte', 'Permissions')) ?></th>
                <th><?= e(__t('Aktion', 'Action')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rollenListe as $r) :
            $rId = (int)$r['role_id'];
            $key = (string)($r['key_name'] ?? '');
            ?>
            <tr data-role-key="<?= e(strtolower($key)) ?>">
                <td>
                    <span class="ch-badge <?= e(gr_badge_klasse($key)) ?>"><?= e($key) ?></span>
                    <span class="ch-gr__label"><?= e((string)($r['label'] ?? '')) ?></span>
                </td>
                <td><code><?= e($key) ?></code></td>
                <td><?= (int)($r['mitglieder'] ?? 0) ?></td>
                <td><?= (int)($r['rechte'] ?? 0) ?></td>
                <td>
                    <details class="ch-gr__editor">
                        <summary class="ch-btn-ghost"><?= e(__t('Bearbeiten', 'Edit')) ?></summary>
                        <div class="ch-gr__panel" role="dialog" aria-label="<?= e(__t('Gruppe bearbeiten', 'Edit group')) ?>">
                            <h3><?= e($key) ?> — <?= e(__t('Mitglieder zuordnen', 'Assign members')) ?></h3>
                            <form method="post" action="<?= e(seite('admin_groups_roles')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="mitglied_zuordnen">
                                <label class="ch-label" for="gr-mitglied-<?= $rId ?>">
                                    <?= e(__t('Mitglied', 'Member')) ?>
                                </label>
                                <select class="ch-input" id="gr-mitglied-<?= $rId ?>" name="member_id" required>
                                    <?php foreach ($mitglieder as $mi) : ?>
                                        <option value="<?= (int)$mi['member_id'] ?>">
                                            <?= e((string)$mi['name']) ?> (<?= e((string)($mi['email'] ?? '')) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <fieldset class="ch-gr__rollen">
                                    <legend class="ch-label"><?= e(__t('Gruppen', 'Groups')) ?></legend>
                                    <?php foreach ($rollenListe as $r2) : ?>
                                        <label>
                                            <input type="checkbox" name="rollen[]" value="<?= (int)$r2['role_id'] ?>"
                                                <?= (int)$r2['role_id'] === $rId ? 'checked' : '' ?>>
                                            <?= e((string)$r2['key_name']) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </fieldset>
                                <fieldset class="ch-gr__rechte">
                                    <legend class="ch-label"><?= e(__t('Modulrechte', 'Module permissions')) ?></legend>
                                    <?php foreach ($modulAktionen as $mKey => $mLabel) : ?>
                                        <label><input type="checkbox" disabled> <?= e($mLabel) ?></label>
                                    <?php endforeach; ?>
                                    <small class="ch-text-muted">
                                        <?= e(__t(
                                            'Granulare Rechte werden in der Berechtigungs-Matrix gepflegt.',
                                            'Granular permissions are maintained in the permission matrix.'
                                        )) ?>
                                    </small>
                                </fieldset>
                                <button class="ch-btn-primary" type="submit">
                                    <?= e(__t('Speichern', 'Save')) ?>
                                </button>
                            </form>
                        </div>
                    </details>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($rollenListe === []) : ?>
            <tr><td colspan="5"><?= e(__t('Keine Gruppen gefunden.', 'No groups found.')) ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script>
/* Rev. 94: client-side group search + role filter (no libraries). */
(function () {
    var suche = document.getElementById('gr-suche');
    var filter = document.getElementById('gr-filter');
    var zeilen = document.querySelectorAll('#gr-tabelle tbody tr[data-role-key]');
    function anwenden() {
        var q = (suche ? suche.value : '').toLowerCase();
        var f = filter ? filter.value : '';
        zeilen.forEach(function (tr) {
            var key = tr.getAttribute('data-role-key') || '';
            var text = tr.textContent.toLowerCase();
            var passt = (q === '' || text.indexOf(q) !== -1) && (f === '' || key.indexOf(f) !== -1);
            tr.hidden = !passt;
        });
    }
    if (suche) { suche.addEventListener('input', anwenden); }
    if (filter) { filter.addEventListener('change', anwenden); }
})();
</script>
