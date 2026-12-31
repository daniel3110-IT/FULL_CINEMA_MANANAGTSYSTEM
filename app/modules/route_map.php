<?php

/**
 * CINEHAUS — extension-module route ownership map.
 *
 * Wave refactor_media_data_separation (Slice S7). Pure data file.
 * Maps a module key to the route names (Seite enum values / ?seite=...) that
 * belong to the extension module. Routes not listed here are CORE routes and
 * are always allowed. Consumed by app/modules/module_registry.php only.
 *
 * Toggling a module off hides its routes at the front controller gate
 * (module_route_allowed()) — database records stay untouched.
 */

declare(strict_types=1);

return [
    'cinema_club' => [
        'member',
        'admin_loyalty',
        'admin_loyalty_tiers',
        'admin_collections',
    ],
    'restaurant' => [
        'gastronomie',
        'admin_restaurant',
        'admin_floors',
        // Rev. 120 (F-035): Gastronomie Management Control Center extension.
        'admin_gastro_control',
        'gastro_kds_api',
        'gastro_inventory_api',
        'gastro_pos_handoff_api',
    ],
    'bar' => [
        'bar',
        'admin_bar',
    ],
    'kiosk_display' => [
        'display',
        'api_public_display',
        'admin_signage',
        'admin_display_registry',
    ],
    'shop' => [
        'shop',
        'fanshop',
        'admin_fanshop',
        'admin_vouchers',
    ],
    'interactive_map' => [
        'facility_map',
        'gallery_vector_map',
        'admin_floor_plans',
        'admin_site_map',
    ],
    'marketing' => [
        'admin_marketing',
        'admin_campaigns',
        'admin_ads',
        'admin_social_posts',
        'admin_email_campaigns',
        'admin_messenger',
        'admin_promo_codes',
        'admin_template_editor',
        'admin_sim_marketing',
        'admin_event_marketing',
    ],
];
