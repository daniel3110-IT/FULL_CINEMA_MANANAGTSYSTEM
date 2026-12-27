<?php

/**
 * Page "employee_profile_modal" (Rev. 102, Slice 3): AJAX fragment of the
 * "Mein Profil" self-service modal (index.php?seite=employee_profile&modal=1).
 *
 * Dispatched BEFORE the layout by the front controller (pure HTML, no shell).
 * Runs the same controller + validation as the full profile page, so POST
 * form submissions inside the modal keep 100% of the server-side logic.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/employee_profile.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/employee_profile_modal.php';
}
