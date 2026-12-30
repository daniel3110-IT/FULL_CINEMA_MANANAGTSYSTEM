<?php

/**
 * Page "admin_device_registration" (Rev. 114): Management Center ->
 * System & Infrastruktur -> Geräte-Registrierung (Device Registration).
 * Delegates to controllers/admin_device_registration.php + views/.
 *
 * RBAC: route guard admin_device_registration => devices.manage (fail-closed).
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_device_registration.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_device_registration.php';
}
