<?php

/**
 * View: admin_external_links (Rev. 60B, T3.3) — Admin-Interface CRUD for the
 * external SaaS link registry. Variables come from the controller.
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Externe Links', 'Admin Interface: External links')) ?></h1><?php
endif; ?>
<?php foreach ($fehler as $f) : ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php endforeach; ?>
<?php foreach ($meldungen as $m) : ?><div class="ch-alert ch-alert--success" role="status"><?= e($m) ?></div><?php endforeach; ?>

<p class="ch-text-muted ch-mb">
    <?= e(__t('Zentrale Registry externer Systeme (Nextcloud, Buchungssysteme …). URL-Vorlagen nutzen ${VAR}-Platzhalter aus der .env – keine fest verdrahteten Docker-Adressen.', 'Central registry of external systems (Nextcloud, booking systems …). URL templates use ${VAR} placeholders from .env – no hardcoded Docker addresses.')) ?>
</p>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= $bearbeiten !== null
        ? e(__t('Link bearbeiten', 'Edit link')) . ': ' . e((string)$bearbeiten['Name'])
        : e(__t('Neuen Link anlegen', 'Create new link')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_external_links')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="speichern">
        <input type="hidden" name="id_externer_link" value="<?= $bearbeiten !== null ? (int)$bearbeiten['ID_ExternerLink'] : 0 ?>">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="el-name"><?= e(__t('Name*', 'Name*')) ?></label>
                <input class="ch-input" id="el-name" name="name" maxlength="100" required
                       value="<?= e((string)($bearbeiten['Name'] ?? '')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="el-url"><?= e(__t('URL-Vorlage* (z. B. ${NEXTCLOUD_URL})', 'URL template* (e.g. ${NEXTCLOUD_URL})')) ?></label>
                <input class="ch-input" id="el-url" name="url_vorlage" maxlength="255" required
                       value="<?= e((string)($bearbeiten['UrlVorlage'] ?? '')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="el-icon"><?= e(__t('Icon', 'Icon')) ?></label>
                <select class="ch-input" id="el-icon" name="icon">
                    <?php foreach ($iconKatalog as $ic) : ?>
                        <option value="<?= e($ic) ?>" <?= (string)($bearbeiten['Icon'] ?? 'info') === $ic ? 'selected' : '' ?>><?= e($ic) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="el-beschr"><?= e(__t('Beschreibung', 'Description')) ?></label>
            <input class="ch-input" id="el-beschr" name="beschreibung" maxlength="255"
                   value="<?= e((string)($bearbeiten['Beschreibung'] ?? '')) ?>">
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="el-gruppe"><?= e(__t('Sichtbar für Gruppe/Rolle', 'Visible for group/role')) ?></label>
                <select class="ch-input" id="el-gruppe" name="ldap_gruppe">
                    <option value=""><?= e(__t('Alle Mitarbeitenden', 'All staff')) ?></option>
                    <?php foreach ($gruppenKatalog as $g) : ?>
                        <option value="<?= e($g) ?>" <?= (string)($bearbeiten['LdapGruppe'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="el-sort"><?= e(__t('Sortierung', 'Sort order')) ?></label>
                <input class="ch-input" id="el-sort" name="sortierung" type="number" min="0" max="9999"
                       value="<?= (int)($bearbeiten['Sortierung'] ?? 100) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label">
                    <input type="checkbox" name="aktiv" value="1" <?= ($bearbeiten === null || (int)$bearbeiten['Aktiv'] === 1) ? 'checked' : '' ?>>
                    <?= e(__t('Aktiv', 'Active')) ?>
                </label>
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        <?php if ($bearbeiten !== null) : ?>
            <a class="ch-btn" href="<?= e(seite('admin_external_links')) ?>"><?= e(__t('Abbrechen', 'Cancel')) ?></a>
        <?php endif; ?>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Vorhandene Links', 'Existing links')) ?> (<?= count($links) ?>)</h2>
    <?php if ($links === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine externen Links angelegt.', 'No external links yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th>#</th><th><?= e(__t('Name', 'Name')) ?></th><th><?= e(__t('URL-Vorlage', 'URL template')) ?></th>
                    <th><?= e(__t('Gruppe', 'Group')) ?></th><th><?= e(__t('Sort.', 'Sort')) ?></th>
                    <th>Status</th><th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($links as $l) : ?>
                    <tr>
                        <td><?= (int)$l['ID_ExternerLink'] ?></td>
                        <td><strong><?= e((string)$l['Name']) ?></strong></td>
                        <td><code><?= e((string)$l['UrlVorlage']) ?></code></td>
                        <td><?= e((string)($l['LdapGruppe'] ?? '–')) ?></td>
                        <td><?= (int)$l['Sortierung'] ?></td>
                        <td><?= (int)$l['Aktiv'] === 1 ? e(__t('aktiv', 'active')) : e(__t('inaktiv', 'inactive')) ?></td>
                        <td class="ch-table__aktionen">
                            <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_external_links', ['bearbeiten' => (int)$l['ID_ExternerLink']])) ?>"><?= e(__t('Bearbeiten', 'Edit')) ?></a>
                            <form method="post" action="<?= e(seite('admin_external_links')) ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="umschalten">
                                <input type="hidden" name="id_externer_link" value="<?= (int)$l['ID_ExternerLink'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit"><?= (int)$l['Aktiv'] === 1 ? e(__t('Deaktivieren', 'Deactivate')) : e(__t('Aktivieren', 'Activate')) ?></button>
                            </form>
                            <form method="post" action="<?= e(seite('admin_external_links')) ?>" style="display:inline;"
                                  onsubmit="return confirm('<?= e(__t('Link wirklich löschen?', 'Really delete link?')) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="loeschen">
                                <input type="hidden" name="id_externer_link" value="<?= (int)$l['ID_ExternerLink'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= e(__t('Löschen', 'Delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
