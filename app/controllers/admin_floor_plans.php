<?php

/**
 * Rev. 109: Controller admin_floor_plans — merged into the unified employee
 * facility view (admin_site_map "Geländeplan & Grundrisse"): the floor plans
 * are now the indoor levels of the single interactive map (floor switching
 * UG -3 … 3. OG). Route stays for old bookmarks and redirects there.
 * RBAC: maps.view.
 */

declare(strict_types=1);

requireRecht('maps.view');

umleitung(seite('admin_site_map'));
