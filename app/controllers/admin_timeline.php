<?php

/**
 * Controller: admin_timeline (G8-02 Phase 3 / Rev. 58 legacy redirect).
 *
 * Rev. 58: the screening schedule is merged into the cinema programme page
 * (`admin_schedule`, panel #zeitplan). This legacy route only redirects —
 * the Gantt logic lives in controllers/admin_schedule.php.
 * Route guard stays in auth.php (seiten_recht_map: admin_timeline → planner.gantt).
 */

declare(strict_types=1);

$woche = (string)($_GET['woche'] ?? '');
$ziel = seite('admin_schedule') . '&ansicht=zeitplan';
if ($woche !== '') {
    $ziel .= '&woche=' . rawurlencode($woche);
}
umleitung($ziel . '#zeitplan');
