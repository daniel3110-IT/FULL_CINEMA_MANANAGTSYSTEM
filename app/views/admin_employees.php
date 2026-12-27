<?php

/**
 * View: admin_employees (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_employees.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: Mitarbeiter', 'Admin Interface: Staff')) ?></h1><?php
endif; ?>
<p class="ch-text-muted"><small>
    Rev. 30: <?= e(__t(
        'Administratoren sind ebenfalls Mitarbeiter (Rolle „admin“).',
        'Administrators are also staff members (role “admin”).'
    )) ?>
    <?= e(__t(
        'Mitarbeiter-Konten werden',
        'Staff accounts are created'
    )) ?> <strong><?= e(__t(
        'nur von Administratoren',
        'only by administrators'
    )) ?></strong> <?= e(__t(
        'erstellt – Login mit Benutzername + Passwort, E-Mail ist optional.',
        '– login with username + password, email is optional.'
    )) ?>
</small></p>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success"><?= e($f) ?></div><?php
endforeach; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Neuen Mitarbeiter anlegen', 'Create new staff member')) ?></h2>
    <?php // Rev. 59 (T1.7): form modernised on the ch-form/ch-field/ch-input design-system classes. ?>
    <form class="ch-form" method="post" action="<?= e(seite('admin_employees')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="erstelle">
        <p class="ch-label"><strong><?= e(__t('Konto & Sync', 'Account & Sync')) ?></strong></p>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ma-benutzername"><?= e(__t('Benutzername* (Dolibarr-Login)', 'Username* (Dolibarr login)')) ?></label>
                <input class="ch-input" id="ma-benutzername" type="text" name="benutzername" maxlength="150" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ma-passwort"><?= e(__t('Passwort* (min. 8 Zeichen)', 'Password* (min. 8 characters)')) ?></label>
                <input class="ch-input" id="ma-passwort" type="password" name="passwort" minlength="8" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ma-refext"><?= e(__t('ref_ext (lokale Kino-ID)', 'ref_ext (local cinema ID)')) ?></label>
                <input class="ch-input" id="ma-refext" type="text" name="ref_ext" maxlength="64"
                       placeholder="<?= e(__t('leer = EMP-<ID>', 'empty = EMP-<ID>')) ?>">
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ma-rolle"><?= e(__t('Rolle', 'Role')) ?></label>
                <select class="ch-input" id="ma-rolle" name="rolle">
                    <option value="mitarbeiter" selected><?= e(__t('Mitarbeiter', 'Employee')) ?></option>
                    <option value="admin"><?= e(__t('Administrator', 'Administrator')) ?></option>
                </select>
            </div>
        </div>
        <div class="ch-field">
            <strong><?= e(__t('Rollen (1–8, Mehrfachauswahl):', 'Roles (1–8, multiple selection):')) ?></strong>
            <?php // Rev. 80: full-width responsive checkbox grid (was cramped inline list). ?>
            <div class="ch-grid ch-grid--roles">
                <?php foreach ($rollenKatalog as $r) : ?>
                    <label class="ch-role-item">
                        <input type="checkbox" name="rollen[]"
                               value="<?= (int)$r['role_id'] ?>">
                        <span><?= (int)$r['role_id'] ?>. <?= e($r['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <small class="ch-text-muted"><?= e(__t(
                'Administratoren (global admin) benötigen keine Rollen – sie haben automatisch alle Rechte.',
                'Administrators (global admin) need no roles – they automatically have all rights.'
            )) ?></small>
        </div>
        <?php // Rev. 99: grouped Dolibarr profile sections (Personal · Standort · HR). ?>
        <?php require __DIR__ . '/_employee_form_profile.php'; ?>
        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Anlegen', 'Create')) ?></button>
    </form>
</section>

<!-- Rev. 59 (T1.7): Mitarbeiter-Verzeichnis ist einklappbar (<details>). -->
<?php // Rev. 73: default COLLAPSED (eingeklappt) per collapsible-UI requirement. ?>
<details class="ch-card ch-mb">
    <summary class="ch-card__title"><?= e(__t(
        'Mitarbeiter-Verzeichnis',
        'Staff directory'
    )) ?> (<?= count($mitarbeiter) ?>)</summary>
    <?php if (!$mitarbeiter) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('users') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Einträge', 'No entries yet')) ?></span>
            <span class="ch-empty__text"><?= e(__t(
                'Oben einen Mitarbeiter anlegen oder unten ein Bestandskonto aufnehmen.',
                'Create a staff member above or add an existing account below.'
            )) ?></span>
        </div>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th class="ch-hide-sm"><?= e(__t('P-Nr.', 'P-no.')) ?></th><th><?= e(__t('Benutzername', 'Username')) ?></th>
                    <th><?= e(__t('Rolle', 'Role')) ?></th><th><?= e(__t('Rollen (1–8)', 'Roles (1–8)')) ?></th>
                    <th class="ch-hide-sm"><?= e(__t('Abteilung', 'Department')) ?></th><th>Status</th>
                    <th>Dolibarr</th>
                    <th class="ch-hide-sm"><?= e(__t('Angelegt', 'Created')) ?></th><th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($mitarbeiter as $m) :
                    $istIch = ((int)$m['member_id'] === $meineId);
                    // Rev. 99: LDAP entry for this member (OpenLDAP is the employee master).
                    $maLdapUid = strtolower((string)($m['ldap_uid'] ?? ''));
                    $maLdap = $maLdapUid !== '' ? ($ldapNachUid[$maLdapUid] ?? null) : null; ?>
                    <tr>
                        <td class="ch-hide-sm"><code><?= e((string)($maLdap['employeenumber'] ?? '–')) ?></code></td>
                        <td><strong><?= e($m['name'] ?? __t('(ohne Name)', '(no name)')) ?></strong>
                            <?= $istIch ? ' <em>' . e(__t('(Sie)', '(you)')) . '</em>' : '' ?></td>
                        <td><?= $m['role'] === 'mgmt' ? e(__t(
                            'Administrator',
                            'Administrator'
                        )) : e(__t(
                            'Mitarbeiter',
                            'Employee'
                        )) ?></td>
                        <td>
                            <?php
                            $meineRollen = $rollenJeNutzer[(int)$m['member_id']] ?? [];
                            $katalog = $rollenKatalog;
                            $labels = [];
                            foreach ($katalog as $r) {
                                if (in_array((int)$r['role_id'], $meineRollen, true)) {
                                    $labels[] = e($r['label']);
                                }
                            }
                            echo $m['role'] === 'mgmt'
                                ? '<em>' . e(__t('alle (global admin)', 'all (global admin)')) . '</em>'
                                : ($labels === [] ? '–' : implode(', ', $labels));
                            ?>
                            <?php if ($m['role'] !== 'mgmt') : ?>
                            <form method="post"
                                  action="<?= e(seite('admin_employees')) ?>"
                                  style="margin-top:4px">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion"
                                       value="rollen_setzen">
                                <input type="hidden" name="id_benutzer"
                                       value="<?= (int)$m['member_id'] ?>">
                                <select name="rollen[]" multiple size="4">
                                    <?php foreach ($katalog as $r) : ?>
                                        <option value="<?= (int)$r['role_id'] ?>"
                                            <?= in_array((int)$r['role_id'], $meineRollen, true)
                                                ? 'selected' : '' ?>>
                                            <?= (int)$r['role_id'] ?>.
                                            <?= e($r['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="ch-btn ch-btn--small" type="submit">
                                    <?= e(__t('Rollen speichern', 'Save roles')) ?>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td class="ch-hide-sm"><?= e((string)($maLdap['departmentnumber'] ?? '–')) ?></td>
                        <td><?= (int)$m['is_active'] === 1 ? e(__t(
                            'aktiv',
                            'active'
                        )) : e(__t(
                            'deaktiviert',
                            'deactivated'
                        )) ?></td>
                        <td>
                            <?php
                            // Rev. 99: sync state comes from the LDAP entry (computed at row start).
                            $maSync = (string)($maLdap['chsyncstatus'] ?? '');
                            $maSyncLabel = $maSync === 'synced'
                                ? '✅ ' . __t('synchronisiert', 'synced')
                                : ($maSync === 'error'
                                    ? '⚠️ ' . __t('Fehler', 'error')
                                    : ($maSync === 'pending'
                                        ? '⏳ ' . __t('ausstehend', 'pending')
                                        : '– ' . __t('kein LDAP', 'not in LDAP')));
                            ?>
                            <span class="ch-badge"><?= e($maSyncLabel) ?></span>
                            <?php if (!empty($maLdap['chdolibarruserid'])) : ?>
                                <small class="ch-text-muted">#<?= e((string)$maLdap['chdolibarruserid']) ?></small>
                            <?php endif; ?>
                            <?php if ($maLdap !== null && $maSync !== 'synced') : ?>
                            <form method="post" action="<?= e(seite('admin_employees')) ?>" style="margin-top:4px">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="dolibarr_retry">
                                <input type="hidden" name="id_benutzer" value="<?= (int)$m['member_id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit">
                                    <?= e(__t('Dolibarr-Retry', 'Dolibarr retry')) ?>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td class="ch-hide-sm"><?= e($m['created_at'] ?? '–') ?></td>
                        <td class="ch-table__aktionen">
                            <?php if (!$istIch) : ?>
                                <form method="post" action="<?= e(seite('admin_employees')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rolle">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$m['member_id'] ?>">
                                    <input type="hidden" name="rolle"
                                           value="<?= $m['role'] === 'mgmt' ? 'mitarbeiter' : 'admin' ?>">
                                    <button class="ch-btn ch-btn--small" type="submit">
                                        <?= $m['role'] === 'mgmt' ? e(__t(
                                            'Zu Mitarbeiter machen',
                                            'Make employee'
                                        )) : e(__t(
                                            'Zu Admin befördern',
                                            'Promote to admin'
                                        )) ?>
                                    </button>
                                </form>
                                <?php $kontoPrompt = __t(
                                    'Konto aktivieren/deaktivieren?',
                                    'Activate/deactivate account?'
                                ); ?>
                                <form method="post" action="<?= e(seite('admin_employees')) ?>"
                                      onsubmit="return confirm('<?= e($kontoPrompt) ?>');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="aktiv">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$m['member_id'] ?>">
                                    <button class="ch-btn ch-btn--small <?=
                                        (int)$m['is_active'] === 1 ? 'ch-btn--danger' : 'ch-btn--primary' ?>"
                                            type="submit">
                                        <?= (int)$m['is_active'] === 1 ? e(__t(
                                            'Deaktivieren',
                                            'Deactivate'
                                        )) : e(__t(
                                            'Aktivieren',
                                            'Activate'
                                        )) ?>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="ch-text-muted"><?= e(__t(
                                    'eigenes Konto – geschützt',
                                    'own account – protected'
                                )) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>

<?php // Rev. 73: time tracking per employee — collapsible profile blocks (data from controller). ?>
<?php if (!empty($zeitProfil)) : ?>
<section class="ch-mb" aria-labelledby="ma-zeit-titel">
    <h2 class="ch-card__title" id="ma-zeit-titel"><?= e(__t(
        'Zeiterfassung je Mitarbeiter (7 Tage)',
        'Time tracking per employee (7 days)'
    )) ?></h2>
    <?php foreach ($mitarbeiter as $m) :
        $uid = (int)$m['member_id'];
        $zp = $zeitProfil[$uid] ?? null;
        if ($zp === null) {
            continue;
        }
        $ztUserId = $uid;
        $ztOffen = $zp['offen'];
        $ztEintraege = $zp['eintraege'];
        $ztWochenStunden = $zp['wochen_stunden'];
        $ztName = $zp['name'];
        require __DIR__ . '/_timetracking_profile.php';
    endforeach; ?>
</section>
<?php endif; ?>
