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
                'name'          => trim((string)($_POST['name'] ?? '')),
                'film_id'       => $_POST['id_film'] ?? '',
                'hall_id'       => $_POST['id_saal'] ?? '',
                'weekday'     => $_POST['wochentag'] ?? '',
                'time_from'    => $_POST['uhrzeit_von'] ?? '',
                'time_to'    => $_POST['uhrzeit_bis'] ?? '',
                'multiplier' => $_POST['multiplikator'] ?? '1.00',
                'discount_amount'  => $_POST['rabatt_betrag'] ?? '',
                'is_active'         => isset($_POST['aktiv']) ? '1' : '',
            ];
            if ($daten['name'] === '' || mb_strlen($daten['name']) > 80) {
                $fehler[] = 'Name is required (max. 80 characters).';
            }
            $mult = (float)$daten['multiplier'];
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
                pdo()->prepare('UPDATE pricing_rules SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
                audit('pricing_rule_toggle', 'Preisregel#' . $id, 'Aktiv toggled');
                $okMeldung = 'Rule status toggled.';
            }
        }
    } catch (PDOException $e) {
        $fehler[] = 'Database error: ' . $e->getMessage();
    }
}

$regeln = preisregeln_laden();
$filme  = pdo()->query('SELECT film_id, title FROM films ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);
$saele  = pdo()->query('SELECT hall_id, name FROM halls ORDER BY hall_id')->fetchAll(PDO::FETCH_ASSOC);

$renderView = true;
