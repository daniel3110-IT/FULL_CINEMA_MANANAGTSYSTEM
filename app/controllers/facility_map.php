<?php

/**
 * Controller: facility_map — employee full view of site & floor plan.
 *
 * Rev. 108+: alias route that redirected to the single unified map.
 * Rev. 116: independent staff route again (Start & Live → "Lageplan &
 * Grundrisse"). It renders the unified employee map itself instead of
 * redirecting to gallery_vector_map — the gallery route belongs to
 * the "Marketing" category (gallery.manage) and stays a separate link there,
 * so the staff entry never opens the content/marketing menu category
 * (not every employee holds content & marketing permissions).
 * Access: every employee (role mitarbeiter).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

require_once __DIR__ . '/../includes/vector_map_component.php';

$renderView = true;
