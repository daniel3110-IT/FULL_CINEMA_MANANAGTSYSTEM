<?php

/**
 * Controller: register (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/register.php.
 * Registration (Rev. 4, FR-2): public, role always "kunde".
 * - Email unique (DB UNIQUE + pre-check with prepared statement)
 * - Passwort mindestens 10 Zeichen (LOADSHEET Abschnitt 5), argon2id-Hash
 * - CSRF on every state-changing POST
 * - Nach Erfolg: sofort einloggen (session_regenerate_id) → weiter zu „konto"
 */

declare(strict_types=1);

$fehler = [];
$wertEmail = '';
$wertName  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    $wertEmail = trim((string)($_POST['email'] ?? ''));
    $wertName  = trim((string)($_POST['name'] ?? ''));
    $pass1     = (string)($_POST['passwort'] ?? '');
    $pass2     = (string)($_POST['passwort2'] ?? '');

    if (!filter_var($wertEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($wertEmail) > 254) {
        $fehler[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
    }
    if (mb_strlen($pass1) < 10) {
        $fehler[] = 'Das Passwort muss mindestens 10 Zeichen lang sein.';
    }
    if ($pass1 !== $pass2) {
        $fehler[] = 'Die Passwörter stimmen nicht überein.';
    }
    if ($wertName === '' || mb_strlen($wertName) > 150) {
        $fehler[] = 'Bitte einen Namen (max. 150 Zeichen) angeben.';
    }

    // Email already taken?
    if (!$fehler) {
        $stmt = pdo()->prepare('SELECT ID_Benutzer FROM Benutzer WHERE Email = ?');
        $stmt->execute([$wertEmail]);
        if (($stmt->fetch(PDO::FETCH_ASSOC) ?: null) !== null) {
            $fehler[] = 'Diese E-Mail-Adresse ist bereits registriert.';
        }
    }

    if (!$fehler) {
        $hash  = passwort_hashen($pass1);
        $rolle = 'kunde';   // öffentlich registriert => immer 'kunde'
        $stmt = pdo()->prepare(
            'INSERT INTO Benutzer (Email, Name, PassHash, Rolle) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$wertEmail, $wertName, $hash, $rolle]);

        benutzer_eingeloggt((int)pdo()->lastInsertId(), 'kunde');
        audit('registrierung', $wertEmail, 'Neues Kundenkonto');
        umleitung(seite('account'));
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
