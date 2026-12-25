<?php

/**
 * Controller: admin_loyalty (Rev. 53, P3-3) — loyalty points management.
 * Logic/state only; output: app/views/admin_loyalty.php.
 * Rights: mgmt OR permission `loyalty.manage` (route_guard in index.php).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/loyalty.php';

$fehler = [];
$okMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    try {
        if ($aktion === 'bonus') {
            $benutzerId = filter_var(
                $_POST['benutzer_id'] ?? 0,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $punkte = filter_var(
                $_POST['punkte'] ?? 0,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 1000000]]
            );
            $notiz = trim((string)($_POST['notiz'] ?? ''));

            if ($benutzerId === false || $punkte === false) {
                $fehler[] = 'Please select a user and enter positive points.';
            } else {
                punkte_gutschrift(
                    (int)$benutzerId, (int)$punkte, 'bonus', null,
                    $notiz !== '' ? $notiz : 'Manual bonus'
                );
                $okMeldung = 'Bonus points granted.';
            }
        } elseif ($aktion === 'config') {
            $proEuro = filter_var(
                $_POST['points_per_euro'] ?? 10,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 1000]]
            );
            $euroPer100 = (float)($_POST['euro_per_100_points'] ?? 5.00);
            if ($proEuro === false) {
                $fehler[] = 'Points per EUR must be a positive integer.';
            } elseif ($euroPer100 < 0 || $euroPer100 > 1000) {
                $fehler[] = 'EUR value per 100 points is out of range (0-1000).';
            } else {
                $stmt = pdo()->prepare(
                    'INSERT INTO `configurations` (`key_name`, `value`, `description`) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
                );
                $stmt->execute([
                    'loyalty_points_per_euro', (string)$proEuro,
                    'Rev. 53: loyalty points granted per EUR 1 spent',
                ]);
                $stmt->execute([
                    'loyalty_euro_per_100_points', number_format($euroPer100, 2, '.', ''),
                    'Rev. 53: EUR value per 100 loyalty points on redemption',
                ]);
                audit('loyalty_config', 'configurations', 'rates updated');
                $okMeldung = 'Loyalty rates saved.';
            }
        }
    } catch (PDOException $e) {
        $fehler[] = 'Database error: ' . $e->getMessage();
    }
}

$benutzerListe = pdo()->query(
    'SELECT member_id, email, name, customer_number, role, loyalty_points_balance
       FROM members
      ORDER BY loyalty_points_balance DESC, member_id
      LIMIT 100'
)->fetchAll(PDO::FETCH_ASSOC);

$historieBenutzer = (int)($_GET['benutzer'] ?? 0);
$historie = $historieBenutzer > 0 ? punkte_historie($historieBenutzer, 100) : [];

$renderView = true;
