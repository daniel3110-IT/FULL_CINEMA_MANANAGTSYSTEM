<?php

/**
 * Rev. 108+: Controller facility_map — alias route; redirects to the single
 * unified map (gallery_vector_map). Kept for old bookmarks/links.
 * Access: every employee (role mitarbeiter).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');
umleitung(seite('gallery_vector_map'));
