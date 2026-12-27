<?php

/**
 * Page "employee_profile" (Rev. 101): dedicated Employee Profile page.
 * Delegates to controllers/employee_profile.php + views/employee_profile.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/employee_profile.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/employee_profile.php';
}
