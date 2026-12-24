<?php

/**
 * Controller: reviews (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/reviews.php.
 * Guestbook: read reviews.
 * Change vs. original: all output is escaped (XSS protection),
 * newest-first sortiert. Rev. 5: Eigenbau-Designsystem (ch-*).
 */

// Rev. 46 (M4): public list shows only approved entries (status).
$ergebnisse = [];
try {
    $ergebnisse = pdo()->query(
        "SELECT id, name, mail, text, Bewertung, Status FROM gaestebuch
          WHERE Status = 'approved' ORDER BY id DESC LIMIT 200"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    // Sehr alte DB ohne Status-Spalte → alte Abfrage (ohne Moderation).
    $ergebnisse = pdo()->query(
        'SELECT id, name, mail, text FROM gaestebuch ORDER BY id DESC LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
