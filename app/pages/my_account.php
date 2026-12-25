<?php

/**
 * Page "my_account" (Rev. 89): Management Center → "Mein Konto" employee
 * self-service hub (Profile, Time Tracking, Shift Roster, Leave).
 * Delegates to controllers/my_account.php + views/my_account.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/my_account.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/my_account.php';
}
