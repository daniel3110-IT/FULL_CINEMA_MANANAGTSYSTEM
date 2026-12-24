<?php

/**
 * Page "reservation_ticket" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/reservation_ticket.php · Ausgabe: app/views/reservation_ticket.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/reservation_ticket.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/reservation_ticket.php';
}
