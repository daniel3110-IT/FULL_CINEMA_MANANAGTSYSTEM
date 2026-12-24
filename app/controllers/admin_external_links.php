<?php

/**
 * Controller: admin_external_links — Admin-Interface CRUD for the external
 * SaaS link registry (Rev. 60B, T3.3). Permission links.manage via route_guard.
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/external_links.php';

$fehler = [];
$meldungen = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'speichern') {
        $id = (int)($_POST['id_externer_link'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $beschreibung = trim((string)($_POST['beschreibung'] ?? ''));
        $urlVorlage = trim((string)($_POST['url_vorlage'] ?? ''));
        $icon = trim((string)($_POST['icon'] ?? 'info'));
        $ldapGruppe = trim((string)($_POST['ldap_gruppe'] ?? ''));
        $sortierung = (int)($_POST['sortierung'] ?? 100);
        $aktiv = empty($_POST['aktiv']) ? 0 : 1;

        if ($name === '' || mb_strlen($name) > 100) {
            $fehler[] = __t('Name ist erforderlich (max. 100 Zeichen).', 'Name is required (max. 100 characters).');
        }
        if ($urlVorlage === '' || mb_strlen($urlVorlage) > 255) {
            $fehler[] = __t('URL-Vorlage ist erforderlich (max. 255 Zeichen).', 'URL template is required (max. 255 characters).');
        } elseif (
            preg_match('#^https?://#i', $urlVorlage) !== 1
            && preg_match('/\$\{[A-Z_][A-Z0-9_]*\}/', $urlVorlage) !== 1
        ) {
            $fehler[] = __t('URL-Vorlage muss mit http(s):// beginnen oder einen ${VAR}-Platzhalter enthalten.', 'URL template must start with http(s):// or contain a ${VAR} placeholder.');
        }
        if ($fehler === []) {
            if ($id > 0) {
                $stmt = pdo()->prepare(
                    'UPDATE ExternerLink SET Name = ?, Beschreibung = ?, UrlVorlage = ?, Icon = ?, LdapGruppe = ?, Sortierung = ?, Aktiv = ? WHERE ID_ExternerLink = ?'
                );
                $stmt->execute([$name, $beschreibung !== '' ? $beschreibung : null, $urlVorlage, $icon, $ldapGruppe !== '' ? $ldapGruppe : null, $sortierung, $aktiv, $id]);
                audit('externer_link_gespeichert', 'ExternerLink#' . $id, $name);
                $meldungen[] = __t('Externer Link gespeichert.', 'External link saved.');
            } else {
                $stmt = pdo()->prepare(
                    'INSERT INTO ExternerLink (Name, Beschreibung, UrlVorlage, Icon, LdapGruppe, Sortierung, Aktiv) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $beschreibung !== '' ? $beschreibung : null, $urlVorlage, $icon, $ldapGruppe !== '' ? $ldapGruppe : null, $sortierung, $aktiv]);
                audit('externer_link_gespeichert', 'ExternerLink#' . (int)pdo()->lastInsertId(), $name);
                $meldungen[] = __t('Externer Link angelegt.', 'External link created.');
            }
        }
    } elseif ($aktion === 'loeschen') {
        $id = (int)($_POST['id_externer_link'] ?? 0);
        if ($id > 0) {
            $stmt = pdo()->prepare('DELETE FROM ExternerLink WHERE ID_ExternerLink = ?');
            $stmt->execute([$id]);
            audit('externer_link_geloescht', 'ExternerLink#' . $id);
            $meldungen[] = __t('Externer Link gelöscht.', 'External link deleted.');
        }
    } elseif ($aktion === 'umschalten') {
        $id = (int)($_POST['id_externer_link'] ?? 0);
        if ($id > 0) {
            $stmt = pdo()->prepare('UPDATE ExternerLink SET Aktiv = 1 - Aktiv WHERE ID_ExternerLink = ?');
            $stmt->execute([$id]);
            audit('externer_link_umschaltet', 'ExternerLink#' . $id);
            $meldungen[] = __t('Status umgeschaltet.', 'Status toggled.');
        }
    }
}

// Rev. 66: defensive PDO handling — the ExternerLink table is created by
// app/sql/11_slice01_schema_sync.sql on legacy databases.
try {
    $links = pdo()->query(
        'SELECT * FROM ExternerLink ORDER BY Sortierung, ID_ExternerLink'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('[admin_external_links] ExternerLink degrade: ' . $e->getMessage());
    $links = [];
    $fehler[] = __t(
        'Die Tabelle „ExternerLink“ fehlt in der Datenbank — bitte die Migration app/sql/11_slice01_schema_sync.sql einspielen.',
        'The “ExternerLink” table is missing in the database — please apply migration app/sql/11_slice01_schema_sync.sql.'
    );
}

$bearbeiten = null;
$bearbeitenId = filter_var($_GET['bearbeiten'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($bearbeitenId !== false) {
    foreach ($links as $l) {
        if ((int)$l['ID_ExternerLink'] === $bearbeitenId) {
            $bearbeiten = $l;
            break;
        }
    }
}

$gruppenKatalog = externe_link_gruppen_katalog();
$iconKatalog = ['key', 'info', 'ticket', 'film', 'calendar', 'seat', 'gift', 'popcorn', 'mail', 'image', 'star', 'users', 'menu', 'check', 'lock'];

$renderView = true;
