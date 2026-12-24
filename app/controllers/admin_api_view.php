<?php

/**
 * Controller: admin_api_view (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_api_view.php.
 * Admin: live API view (Rev. 31, client order).
 *
 * Read-only embedded view of the interactive API documentation
 * (app/api/docs/, Rev. 25 "swagger-like" with try-it) INSIDE the admin
 * portal – switch back and forth between portal and API view:
 *   - iframe embed (same origin) +
 *   - "open in new tab" button +
 *   - back links (API & Sync / Admin-Interface / Management).
 * Only for role 'mgmt' (the docs contain the full endpoint surface).
 */

declare(strict_types=1);

requireRolle('mgmt');

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
