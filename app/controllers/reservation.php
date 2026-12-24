<?php

/**
 * Controller: reservation (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/reservation.php.
 * Film choice for the reservation: list of all active films (Rev. 4: Aktiv=1).
 * Click leads to the "auffuehrung" page with a filtered film ID (prepared statement there).
 */

$ergebnisse = pdo()->query('SELECT ID_Film, Titel FROM Film WHERE Aktiv = 1 ORDER BY Titel')
    ->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
