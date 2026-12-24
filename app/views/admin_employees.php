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
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ma-benutzername"><?= e(__t('Benutzername*', 'Username*')) ?></label>
                <input class="ch-input" id="ma-benutzername" type="text" name="benutzername" maxlength="150" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ma-passwort"><?= e(__t('Passwort* (min. 8 Zeichen)', 'Password* (min. 8 characters)')) ?></label>
                <input class="ch-input" id="ma-passwort" type="password" name="passwort" minlength="8" required>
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
            <div class="ch-field">
                <label class="ch-label" for="ma-abteilung"><?= e(__t('Abteilung', 'Department')) ?></label>
                <input class="ch-input" id="ma-abteilung" type="text" name="abteilung" maxlength="60" placeholder="<?= e(__t('z. B. Kasse, Betrieb, Service', 'e.g. Box office, Operations, Service')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ma-email"><?= e(__t('E-Mail (optional)', 'Email (optional)')) ?></label>
                <input class="ch-input" id="ma-email" type="email" name="email" maxlength="254">
            </div>
        </div>
        <div class="ch-field">
            <strong><?= e(__t('Rollen (1–8, Mehrfachauswahl):', 'Roles (1–8, multiple selection):')) ?></strong>
            <?php // Rev. 80: full-width responsive checkbox grid (was cramped inline list). ?>
            <div class="ch-grid ch-grid--roles">
                <?php foreach ($rollenKatalog as $r) : ?>
                    <label class="ch-role-item">
                        <input type="checkbox" name="rollen[]"
                               value="<?= (int)$r['ID_Rolle'] ?>">
                        <span><?= (int)$r['ID_Rolle'] ?>. <?= e($r['Bezeichnung']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <small class="ch-text-muted"><?= e(__t(
                'Administratoren (global admin) benötigen keine Rollen – sie haben automatisch alle Rechte.',
                'Administrators (global admin) need no roles – they automatically have all rights.'
            )) ?></small>
        </div>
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
                    <th class="ch-hide-sm"><?= e(__t('Erstellt von', 'Created by')) ?></th><th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($mitarbeiter as $m) :
                    $istIch = ((int)$m['ID_Benutzer'] === $meineId); ?>
                    <tr>
                        <td class="ch-hide-sm"><code><?= e($m['PersonalNummer']) ?></code></td>
                        <td><strong><?= e($m['Name'] ?? __t('(ohne Name)', '(no name)')) ?></strong>
                            <?= $istIch ? ' <em>' . e(__t('(Sie)', '(you)')) . '</em>' : '' ?></td>
                        <td><?= $m['Rolle'] === 'admin' ? e(__t(
                            'Administrator',
                            'Administrator'
                        )) : e(__t(
                            'Mitarbeiter',
                            'Employee'
                        )) ?></td>
                        <td>
                            <?php
                            $meineRollen = $rollenJeNutzer[(int)$m['ID_Benutzer']] ?? [];
                            $katalog = $rollenKatalog;
                            $labels = [];
                            foreach ($katalog as $r) {
                                if (in_array((int)$r['ID_Rolle'], $meineRollen, true)) {
                                    $labels[] = e($r['Bezeichnung']);
                                }
                            }
                            echo $m['Rolle'] === 'admin'
                                ? '<em>' . e(__t('alle (global admin)', 'all (global admin)')) . '</em>'
                                : ($labels === [] ? '–' : implode(', ', $labels));
                            ?>
                            <?php if ($m['Rolle'] !== 'admin') : ?>
                            <form method="post"
                                  action="<?= e(seite('admin_employees')) ?>"
                                  style="margin-top:4px">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion"
                                       value="rollen_setzen">
                                <input type="hidden" name="id_benutzer"
                                       value="<?= (int)$m['ID_Benutzer'] ?>">
                                <select name="rollen[]" multiple size="4">
                                    <?php foreach ($katalog as $r) : ?>
                                        <option value="<?= (int)$r['ID_Rolle'] ?>"
                                            <?= in_array((int)$r['ID_Rolle'], $meineRollen, true)
                                                ? 'selected' : '' ?>>
                                            <?= (int)$r['ID_Rolle'] ?>.
                                            <?= e($r['Bezeichnung']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="ch-btn ch-btn--small" type="submit">
                                    <?= e(__t('Rollen speichern', 'Save roles')) ?>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td class="ch-hide-sm"><?= e($m['Abteilung'] ?? '–') ?></td>
                        <td><?= (int)$m['Aktiv'] === 1 ? e(__t(
                            'aktiv',
                            'active'
                        )) : e(__t(
                            'deaktiviert',
                            'deactivated'
                        )) ?></td>
                        <td class="ch-hide-sm"><?= e($m['ErstelltVonName'] ?? '–') ?> (<?= e($m['Erstellt']) ?>)</td>
                        <td class="ch-table__aktionen">
                            <?php if (!$istIch) : ?>
                                <form method="post" action="<?= e(seite('admin_employees')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="rolle">
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$m['ID_Benutzer'] ?>">
                                    <input type="hidden" name="rolle"
                                           value="<?= $m['Rolle'] === 'admin' ? 'mitarbeiter' : 'admin' ?>">
                                    <button class="ch-btn ch-btn--small" type="submit">
                                        <?= $m['Rolle'] === 'admin' ? e(__t(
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
                                    <input type="hidden" name="id_benutzer" value="<?= (int)$m['ID_Benutzer'] ?>">
                                    <button class="ch-btn ch-btn--small <?=
                                        (int)$m['Aktiv'] === 1 ? 'ch-btn--danger' : 'ch-btn--primary' ?>"
                                            type="submit">
                                        <?= (int)$m['Aktiv'] === 1 ? e(__t(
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

<?php if ($ohneEintrag) : ?>
<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t(
        'Bestands-Konten ohne Verzeichnis-Eintrag',
        'Existing accounts without directory entry'
    )) ?> (<?= count($ohneEintrag) ?>)</h2>
    <p class="ch-text-muted"><small><?= e(__t(
        '„Administratoren sind auch Mitarbeiter“ – vorhandene Admin-/Mitarbeiter-Konten können hier mit '
            . 'Personalnummer aufgenommen werden.',
        '“Administrators are also staff” – existing admin/staff accounts can be added here with a staff number.'
    )) ?></small></p>
    <?php foreach ($ohneEintrag as $o) : ?>
        <form method="post" action="<?= e(seite('admin_employees')) ?>" class="ch-mb">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="sync">
            <input type="hidden" name="id_benutzer" value="<?= (int)$o['ID_Benutzer'] ?>">
            <button class="ch-btn ch-btn--small" type="submit">
                <?= e($o['Name'] ?? '#' . $o['ID_Benutzer']) ?> (<?= e($o['Rolle']) ?>) <?= e(__t(
                    'aufnehmen',
                    'add'
                )) ?>
            </button>
        </form>
    <?php endforeach; ?>
</section>

<?php // Rev. 73: time tracking per employee — collapsible profile blocks (data from controller). ?>
<?php if (!empty($zeitProfil)) : ?>
<section class="ch-mb" aria-labelledby="ma-zeit-titel">
    <h2 class="ch-card__title" id="ma-zeit-titel"><?= e(__t(
        'Zeiterfassung je Mitarbeiter (7 Tage)',
        'Time tracking per employee (7 days)'
    )) ?></h2>
    <?php foreach ($mitarbeiter as $m) :
        $uid = (int)$m['ID_Benutzer'];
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

<?php endif; ?>
