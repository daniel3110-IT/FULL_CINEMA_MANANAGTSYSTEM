<?php

/**
 * Rev. 102 (Slice 1): two-tier Management Center navigation — 6 scannable
 * categories replacing the left module sidebar.
 *
 * Route keys only: labels/icons come from the canonical management_nav.php
 * registry ($managementNavConfig), RBAC visibility is resolved in
 * mgmt_meganav_build() — single source of truth for both tiers.
 */

declare(strict_types=1);

/**
 * The 6 module categories (ordered). Each category holds one or more groups
 * (optional group label) with canonical route keys.
 *
 * @return list<array<string,mixed>>
 */
function mgmt_nav_categories(): array
{
    return [
        [
            'id'    => 'start',
            'label' => ['Start & Übersicht', 'Start & Overview'],
            'icon'  => 'menu',
            'groups' => [
                // Rev. 109: facility_map (Lageplan & Grundrisse) embedded in Start & Übersicht.
                ['items' => ['management', 'facility_map', 'admin_launcher', 'gallery_vector_map', 'admin_panel']],
            ],
        ],
        [
            'id'    => 'programm',
            'label' => ['Programm & Kinoplan', 'Program & Scheduling'],
            'icon'  => 'film',
            'groups' => [
                ['items' => ['admin_films', 'admin_films_archive', 'admin_schedule', 'admin_specials']],
            ],
        ],
        [
            'id'    => 'verkauf',
            'label' => ['Verkauf & Kasse', 'Sales & Box Office'],
            'icon'  => 'ticket',
            'groups' => [
                ['items' => [
                    'admin_reservations', 'admin_vouchers', 'admin_snacks', 'admin_scan',
                    'admin_pricing_rules', 'admin_loyalty', 'admin_loyalty_tiers',
                ]],
                // Rev. 114: the old Rev. 112 registries were superseded — Device
                // Registration lives under System & Infrastruktur, the Display
                // Configurator under Marketing & Events. This group keeps the POS
                // workspace entry only.
                [
                    'label' => ['POS & Display Integrationen', 'POS & display integrations'],
                    'items' => ['admin_pos'],
                ],
            ],
        ],
        [
            'id'    => 'finanzen',
            'label' => ['Finanzen & Belege', 'Finance & Receipts'],
            'icon'  => 'ticket',
            'groups' => [
                ['items' => ['admin_accounting', 'admin_receipts', 'admin_statistics']],
            ],
        ],
        [
            'id'    => 'benutzer',
            'label' => ['Benutzer & HR', 'Users & HR'],
            'icon'  => 'users',
            'groups' => [
                ['items' => [
                    'admin_users', 'admin_employees', 'admin_groups_roles', 'admin_iam',
                    'admin_shifts', 'admin_time_tracking',
                ]],
            ],
        ],
        [
            'id'    => 'system',
            'label' => ['System & Infrastruktur', 'System & Infrastructure'],
            'icon'  => 'key',
            // Rev. 115: 29 items / 5 groups -> 4 tabs (<= 11 items per tab,
            // <= 6 items per group) per the Management Center audit (report 02).
            'tabs'  => [
                [
                    'id'     => 'ops',
                    'label'  => ['Betrieb & Monitoring', 'Operations & monitoring'],
                    'groups' => [
                        [
                            'label' => ['System & Integration', 'System & integration'],
                            'items' => [
                                'admin_system', 'admin_sso', 'admin_nextcloud',
                                'admin_external_links', 'admin_erp_sync', 'admin_accounting_config',
                            ],
                        ],
                        [
                            'label' => ['Setup & Module', 'Setup & modules'],
                            'items' => ['admin_setup', 'admin_module_config', 'admin_api_view'],
                        ],
                        [
                            'label' => ['Test & Simulation', 'Test & simulation'],
                            'items' => ['admin_sim_containers', 'admin_sim_marketing'],
                        ],
                    ],
                ],
                [
                    'id'     => 'devices',
                    'label'  => ['Geräte & Hardware', 'Devices & Hardware'],
                    'groups' => [
                        // Rev. 114/115: one device-registration entry per device type
                        // (derived from the extensible device_type_definitions()).
                        [
                            'label' => ['Geräte-Registrierung', 'Device registration'],
                            'items' => mgmt_device_reg_items(),
                        ],
                        [
                            'label' => ['Display-Konfigurator', 'Display configurator'],
                            'items' => ['admin_display_config'],
                        ],
                        [
                            'label' => ['POS-Konfiguration', 'POS configuration'],
                            'items' => ['admin_pos_config', 'admin_templates'],
                        ],
                    ],
                ],
                [
                    'id'     => 'ai',
                    'label'  => ['KI & Kommunikation', 'AI & Communication'],
                    'groups' => [
                        [
                            'label' => ['KI-Dienste', 'AI services'],
                            'items' => ['admin_ai', 'admin_ai_chat', 'admin_knowledge'],
                        ],
                        [
                            'label' => ['API & Ereignisse', 'API & events'],
                            'items' => ['admin_api', 'admin_webhooks'],
                        ],
                        [
                            'label' => ['Team-Kommunikation', 'Team communication'],
                            'items' => ['admin_talk'],
                        ],
                    ],
                ],
                [
                    'id'     => 'content',
                    'label'  => ['Inhalte & Medien', 'Content & Media'],
                    'groups' => [
                        [
                            'label' => ['Raum & Betrieb', 'Space & operations'],
                            'items' => ['admin_floors', 'admin_restaurant', 'admin_bar'],
                        ],
                        [
                            'label' => ['Community', 'Community'],
                            'items' => ['admin_guestbook', 'admin_news'],
                        ],
                        // Rev. 103/115: Galerie subcategories — the duplicate
                        // gallery_vector_map entry was removed (kept in Start only).
                        [
                            'label' => ['Galerie', 'Gallery'],
                            'items' => ['admin_gallery', 'gallery_vectorcraft', 'gallery_photocraft'],
                        ],
                    ],
                ],
            ],
        ],
        // Rev. 108: Cinema Marketing System — category "Marketing & Events".
        [
            'id'    => 'marketing',
            'label' => ['Marketing & Events', 'Marketing & Events'],
            'icon'  => 'star',
            'groups' => [
                [
                    'label' => ['Kampagnen & Anzeigen', 'Campaigns & ads'],
                    'items' => [
                        'admin_marketing', 'admin_campaigns', 'admin_ads',
                        'admin_promo_codes',
                    ],
                ],
                [
                    'label' => ['Kanäle & Versand', 'Channels & delivery'],
                    'items' => [
                        'admin_social_posts', 'admin_email_campaigns', 'admin_messenger',
                    ],
                ],
                [
                    'label' => ['Events & Vorlagen', 'Events & templates'],
                    'items' => [
                        'admin_event_marketing', 'admin_template_editor',
                    ],
                ],
                // Rev. 115: Display Configurator moved to System & Infrastruktur
                // → tab "Geräte & Hardware" (same hardware workflow domain as
                // device registration).
            ],
        ],
        // Rev. 108+: Facility management — category "Haustechnik & Gelände".
        [
            'id'    => 'facility',
            'label' => ['Haustechnik & Gelände', 'Facility & Grounds'],
            'icon'  => 'key',
            'groups' => [
                [
                    'label' => ['Betrieb & Wartung', 'Operations & maintenance'],
                    'items' => [
                        'admin_facility', 'admin_maintenance', 'admin_equipment',
                        'admin_parking',
                    ],
                ],
                [
                    'label' => ['Geländeplan & Grundrisse', 'Site & floor plans'],
                    'items' => [
                        'admin_site_map',
                    ],
                ],
            ],
        ],
    ];
}

/**
 * Meta for routes outside $managementNavConfig (admin_panel lives in
 * admin_nav.php — kept here to avoid a second dependency).
 *
 * @return array<string,array{label:array{0:string,1:string},icon:string,requires:?string}>
 */
/** Rev. 114: mega-menu keys for the device-registration entries (one per type). */
function mgmt_device_reg_items(): array
{
    require_once __DIR__ . '/device_registry.php';
    $keys = [];
    foreach (device_type_definitions() as $type => $def) {
        if (($def['menu_entry'] ?? true) === false) {
            continue;   // Rev. 114: per-type menu visibility (e.g. POS hidden on client order)
        }
        $keys[] = 'device_reg_' . strtolower((string)$type);
    }
    return $keys;
}

function mgmt_meganav_meta(): array
{
    $meta = [
        'admin_panel' => [
            'label'    => ['Website-Admin', 'Website Admin'],
            'icon'     => 'menu',
            'requires' => null,
        ],
    ];
    // Rev. 114: one device-registration menu entry per registered device type
    // (tab deep-link). New types added to device_type_definitions() show up here
    // automatically — POS registration first, further types listed below it.
    require_once __DIR__ . '/device_registry.php';
    foreach (device_type_definitions() as $type => $def) {
        if (($def['menu_entry'] ?? true) === false) {
            continue;
        }
        $meta['device_reg_' . strtolower((string)$type)] = [
            'label'    => $def['menu_label'],
            'icon'     => (string)$def['icon'],
            'requires' => 'devices.manage',
            'url'      => 'index.php?seite=admin_device_registration&tab=' . $type,
        ];
    }
    return $meta;
}
