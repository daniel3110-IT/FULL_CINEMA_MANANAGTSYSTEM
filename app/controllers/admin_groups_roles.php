<?php

/**
 * Controller: admin_groups_roles (Rev. 94) — dark-mode Groups & Roles manager.
 *
 * RBAC: route_guard() (seiten_recht_map()['admin_groups_roles'] = 'iam.manage'
 * / mgmt short-circuit) plus requireRolle('mgmt') here. State changes are
 * audited (audit()) and CSRF-protected; every query is parameterised (pdo()).
 *
 * Data model (existing tables): roles (role_id, key_name, label, sort_order),
 * role_permissions (role_id, permission), member_roles (member_id, role_id,
 * source), members (member_id, name, email, role).
 *
 * Output: app/views/admin_groups_roles.php.
 */

declare(strict_types=1);

requireRolle('mgmt');

$fehler = [];
$meldungen = [];

/** Role rows with member + permission counters (best-effort). */
function gr_rollen_liste(): array
{
    try {
        $rollen = pdo()->query(
            'SELECT r.role_id, r.key_name, r.label, r.sort_order,
                    (SELECT COUNT(*) FROM member_roles mr WHERE mr.role_id = r.role_id) AS mitglieder,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.role_id) AS rechte
               FROM roles r
              ORDER BY r.sort_order, r.role_id'
        )->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rollen) ? $rollen : [];
    } catch (Throwable) {
        return [];
    }
}

/** Staff/member list for the member-assignment editor (max 150 rows). */
function gr_mitglieder_liste(): array
{
    try {
        $liste = pdo()->query(
            'SELECT member_id, name, email, role FROM members ORDER BY name LIMIT 150'
        )->fetchAll(PDO::FETCH_ASSOC);
        return is_array($liste) ? $liste : [];
    } catch (Throwable) {
        return [];
    }
}

/** member_id => [role_id => true] map for the assignment editor. */
function gr_zuordnungen(): array
{
    try {
        $map = [];
        foreach (pdo()->query('SELECT member_id, role_id FROM member_roles')
                     ->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $map[(int)$z['member_id']][(int)$z['role_id']] = true;
        }
        return $map;
    } catch (Throwable) {
        return [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'gruppe_anlegen') {
        $keyName = strtolower(trim((string)($_POST['key_name'] ?? '')));
        $label = trim((string)($_POST['label'] ?? ''));
        if ($keyName === '' || !preg_match('/^[a-z0-9_]{2,40}$/', $keyName) || $label === '') {
            $fehler[] = __t(
                'Gruppe: Schlüssel (a–z, 0–9, _) und Bezeichnung sind erforderlich.',
                'Group: key (a–z, 0–9, _) and label are required.'
            );
        } else {
            try {
                $next = (int)pdo()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM roles')->fetchColumn();
                pdo()->prepare(
                    'INSERT INTO roles (key_name, label, sort_order) VALUES (?, ?, ?)'
                )->execute([$keyName, $label, $next]);
                audit('gruppe_angelegt', 'roles', $keyName);
                $meldungen[] = __t('Gruppe angelegt: ', 'Group created: ') . $label;
            } catch (Throwable) {
                $fehler[] = __t('Gruppe konnte nicht angelegt werden.', 'Could not create the group.');
            }
        }
    } elseif ($aktion === 'mitglied_zuordnen') {
        $mitgliedId = (int)($_POST['member_id'] ?? 0);
        $rollenIds = array_values(array_filter(
            array_map('intval', (array)($_POST['rollen'] ?? [])),
            static fn(int $id): bool => $id > 0
        ));
        if ($mitgliedId < 1) {
            $fehler[] = __t('Kein Mitglied ausgewählt.', 'No member selected.');
        } else {
            try {
                pdo()->prepare('DELETE FROM member_roles WHERE member_id = ? AND source = ?')
                    ->execute([$mitgliedId, 'lokal']);
                $einfuegen = pdo()->prepare(
                    'INSERT IGNORE INTO member_roles (member_id, role_id, source) VALUES (?, ?, ?)'
                );
                foreach ($rollenIds as $rollenId) {
                    $einfuegen->execute([$mitgliedId, $rollenId, 'lokal']);
                }
                audit('gruppen_zuordnung', 'member#' . $mitgliedId, implode(',', $rollenIds));
                $meldungen[] = __t('Gruppen-Zuordnung gespeichert.', 'Group assignment saved.');
            } catch (Throwable) {
                $fehler[] = __t('Zuordnung konnte nicht gespeichert werden.', 'Could not save the assignment.');
            }
        }
    }
}

$rollenListe   = gr_rollen_liste();
$mitglieder    = gr_mitglieder_liste();
$zuordnungen   = gr_zuordnungen();

// Granular module action columns of the permission matrix editor (display).
$modulAktionen = [
    'view'   => __t('Ansehen', 'View'),
    'edit'   => __t('Bearbeiten', 'Edit'),
    'delete' => __t('Löschen', 'Delete'),
    'sell'   => __t('Verkaufen', 'Sell'),
    'cancel' => __t('Stornieren', 'Cancel'),
    'export' => __t('Exportieren', 'Export'),
];

$renderView = true;
