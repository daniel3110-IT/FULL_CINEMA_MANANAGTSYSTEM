<?php

/**
 * Controller: admin_pricing_rules (Rev. 53, P3-1) — dynamic pricing rules CRUD.
 * Logic/state only; output: app/views/admin_pricing_rules.php.
 * Rights: mgmt OR permission `pricing.manage` (route_guard in index.php).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/pricing_rules.php';

$fehler = [];
$okMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    try {
        if ($aktion === 'create' || $aktion === 'update') {
            $daten = [
                'Name'          => trim((string)($_POST['name'] ?? '')),
                'ID_Film'       => $_POST['id_film'] ?? '',
                'ID_Saal'       => $_POST['id_saal'] ?? '',
                'Wochentag'     => $_POST['wochentag'] ?? '',
                'UhrzeitVon'    => $_POST['uhrzeit_von'] ?? '',
                'UhrzeitBis'    => $_POST['uhrzeit_bis'] ?? '',
                'Multiplikator' => $_POST['multiplikator'] ?? '1.00',
                'RabattBetrag'  => $_POST['rabatt_betrag'] ?? '',
                'Aktiv'         => isset($_POST['aktiv']) ? '1' : '',
            ];
            if ($daten['Name'] === '' || mb_strlen($daten['Name']) > 80) {
                $fehler[] = 'Name is required (max. 80 characters).';
            }
            $mult = (float)$daten['Multiplikator'];
            if ($mult < 0.5 || $mult > 3.0) {
                $fehler[] = 'Multiplier must be between 0.50 and 3.00.';
            }
            if ($fehler === []) {
                if ($aktion === 'create') {
                    preisregel_erstellen($daten);
                    $okMeldung = 'Pricing rule created.';
                } else {
                    $id = (int)($_POST['id_regel'] ?? 0);
                    if ($id > 0) {
                        preisregel_aktualisieren($id, $daten);
                        $okMeldung = 'Pricing rule updated.';
                    }
                }
            }
        } elseif ($aktion === 'delete') {
            preisregel_loeschen((int)($_POST['id_regel'] ?? 0));
            $okMeldung = 'Pricing rule deleted.';
        } elseif ($aktion === 'toggle') {
            $id = (int)($_POST['id_regel'] ?? 0);
            if ($id > 0) {
                pdo()->prepare('UPDATE Preisregel SET Aktiv = 1 - Aktiv WHERE ID_Regel = ?')->execute([$id]);
                audit('pricing_rule_toggle', 'Preisregel#' . $id, 'Aktiv toggled');
                $okMeldung = 'Rule status toggled.';
            }
        }
    } catch (PDOException $e) {
        $fehler[] = 'Database error: ' . $e->getMessage();
    }
}

$regeln = preisregeln_laden();
$filme  = pdo()->query('SELECT ID_Film, Titel FROM Film ORDER BY Titel')->fetchAll(PDO::FETCH_ASSOC);
$saele  = pdo()->query('SELECT ID_Saal, Name FROM Saal ORDER BY ID_Saal')->fetchAll(PDO::FETCH_ASSOC);

$renderView = true;
