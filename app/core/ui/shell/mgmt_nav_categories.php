<?php

/**
 * Phase II S2-001: Management Center mega-nav — the SAME 7-group hierarchy as
 * the canonical registry (management_nav.php). Route keys only: labels/icons
 * come from $managementNavConfig; RBAC visibility resolves in mgmt_meganav_build().
 */

declare(strict_types=1);

/**
 * The 7 categories (ordered). Rev. 124: EVERY category uses the tabbed mega-nav
 * shape (tabs → labelled groups ≤ 6 items), identical to System & Infrastructure.
 */
function mgmt_nav_categories(): array
{
    return [
        [
            'id' => 'start_live', 'label' => ['Start & Live', 'Start & Live'], 'icon' => 'menu',
            'tabs' => [
                ['id' => 'control', 'label' => ['Steuerung', 'Control'], 'groups' => [
                    ['label' => ['Zentrale', 'Hub'], 'items' => ['management', 'admin_launcher']],
                ]],
                ['id' => 'insights', 'label' => ['Karten & Kennzahlen', 'Maps & figures'], 'groups' => [
                    ['label' => ['Karten & Kennzahlen', 'Maps & figures'],
                     'items' => ['facility_map', 'admin_statistics']],
                ]],
            ],
        ],
        [
            'id' => 'programme', 'label' => ['Programm & Filme', 'Programme & Films'], 'icon' => 'film',
            'tabs' => [
                ['id' => 'catalog', 'label' => ['Filmkatalog', 'Film catalogue'], 'groups' => [
                    ['label' => ['Filme & Archiv', 'Films & archive'], 'items' => [
                        'admin_films', 'admin_films_archive', 'admin_collections', 'admin_imdb',
                    ]],
                ]],
                ['id' => 'planning', 'label' => ['Planung & Säle', 'Planning & venues'], 'groups' => [
                    ['label' => ['Spielplan', 'Schedule'], 'items' => ['admin_schedule', 'admin_timeline']],
                    ['label' => ['Säle & Technik', 'Venues & tech'], 'items' => ['admin_halls', 'admin_halltech']],
                ]],
            ],
        ],
        [
            'id' => 'sales_guests', 'label' => ['Vertrieb & Gäste', 'Sales & Guests'], 'icon' => 'ticket',
            'tabs' => [
                ['id' => 'tickets', 'label' => ['Tickets & Kasse', 'Tickets & box office'], 'groups' => [
                    ['label' => ['Reservierungen & Kasse', 'Reservations & box office'],
                     'items' => ['admin_reservations', 'admin_pos', 'admin_pos_config', 'admin_pos_registry']],
                    ['label' => ['Belege & Abrechnung', 'Receipts & accounting'],
                     'items' => ['admin_vouchers', 'admin_scan', 'admin_receipts', 'admin_accounting']],
                ]],
                ['id' => 'pricing', 'label' => ['Preise & Treue', 'Pricing & loyalty'], 'groups' => [
                    ['label' => ['Preise & Treue', 'Pricing & loyalty'],
                     'items' => ['admin_pricing_rules', 'admin_loyalty', 'admin_loyalty_tiers']],
                ]],
            ],
        ],
        [
            'id' => 'gastro_shop', 'label' => ['Gastronomie & Shop', 'Gastronomy & Shop'], 'icon' => 'popcorn',
            'tabs' => [
                ['id' => 'gastro', 'label' => ['Gastronomie', 'Gastronomy'], 'groups' => [
                    ['label' => ['Gastronomie', 'Gastronomy'],
                     'items' => ['admin_gastro_control', 'admin_restaurant', 'admin_bar', 'admin_snacks']],
                ]],
                ['id' => 'shop', 'label' => ['Shop & Flächen', 'Shop & areas'], 'groups' => [
                    ['label' => ['Shop & Flächen', 'Shop & areas'],
                     'items' => ['admin_specials', 'admin_fanshop', 'admin_floors']],
                ]],
            ],
        ],
        [
            // Rev. 124: renamed "Marketing" → "Marketing & Event" (client order 2026-12-31);
            // the id stays 'content_marketing' (tab ids / CSS hooks unchanged).
            'id' => 'content_marketing', 'label' => ['Marketing & Event', 'Marketing & Events'], 'icon' => 'image',
            'tabs' => [
                ['id' => 'content', 'label' => ['Inhalte', 'Content'], 'groups' => [
                    ['label' => ['News & Wissen', 'News & knowledge'], 'items' => ['admin_news', 'admin_knowledge']],
                    ['label' => ['Galerie & Signage', 'Gallery & signage'], 'items' => [
                        'admin_gallery', 'gallery_vector_map', 'gallery_vectorcraft', 'gallery_photocraft',
                        'admin_signage',
                    ]],
                ]],
                ['id' => 'marketing', 'label' => ['Marketing & Event', 'Marketing & Events'], 'groups' => [
                    ['label' => ['Kampagnen & Kanäle', 'Campaigns & channels'], 'items' => [
                        'admin_marketing', 'admin_campaigns', 'admin_ads', 'admin_social_posts',
                        'admin_email_campaigns', 'admin_messenger',
                    ]],
                    ['label' => ['Aktionen & Events', 'Promos & events'], 'items' => [
                        'admin_promo_codes', 'admin_event_marketing', 'admin_sim_marketing',
                    ]],
                ]],
                ['id' => 'design', 'label' => ['Vorlagen & Design', 'Templates & Design'], 'groups' => [
                    ['label' => ['Vorlagen & Design', 'Templates & design'],
                     'items' => ['admin_templates', 'admin_template_editor', 'admin_craft']],
                ]],
            ],
        ],
        [
            'id' => 'people', 'label' => ['Personal & Organisation', 'People & Organisation'], 'icon' => 'users',
            'tabs' => [
                ['id' => 'team', 'label' => ['Team & Rechte', 'Team & permissions'], 'groups' => [
                    ['label' => ['Team & Rechte', 'Team & permissions'], 'items' => [
                        'admin_users', 'admin_employees', 'admin_groups_roles', 'admin_iam', 'admin_organizations',
                    ]],
                ]],
                ['id' => 'operations', 'label' => ['Betrieb', 'Operations'], 'groups' => [
                    ['label' => ['Betrieb', 'Operations'], 'items' => [
                        'admin_guestbook', 'admin_time_tracking', 'admin_shifts', 'admin_panel',
                    ]],
                ]],
            ],
        ],
        [
            'id' => 'system', 'label' => ['System & Infrastruktur', 'System & Infrastructure'], 'icon' => 'key',
            'tabs' => [
                ['id' => 'ops', 'label' => ['Betrieb & Monitoring', 'Operations & monitoring'], 'groups' => [ ['items' => [
                    'admin_system', 'admin_sso', 'admin_nextcloud', 'admin_external_links',
                    'admin_erp_sync', 'admin_accounting_config', 'admin_setup', 'admin_module_config',
                    'admin_api_view', 'admin_saas_links', 'admin_portale', 'admin_services',
                ]] ]],
                ['id' => 'devices', 'label' => ['Geräte & Hardware', 'Devices & Hardware'], 'groups' => [
                    ['label' => ['Geräte-Registrierung', 'Device registration'], 'items' => mgmt_device_reg_items()],
                    // Rev. 122: admin_containers ("Container-Status") was merged into
                    // admin_sim_containers — no separate menu entry anymore.
                    ['label' => ['Display & Simulation', 'Display & simulation'], 'items' => [
                        'admin_display_config', 'admin_sim_containers',
                    ]],
                ]],
                ['id' => 'ai', 'label' => ['KI & Kommunikation', 'AI & Communication'], 'groups' => [ ['items' => [
                    'admin_ai', 'admin_ai_chat', 'admin_api', 'admin_webhooks', 'admin_talk',
                ]] ]],
                ['id' => 'facility', 'label' => ['Haustechnik', 'Facility'], 'groups' => [ ['items' => [
                    'admin_facility', 'admin_maintenance', 'admin_equipment', 'admin_parking', 'admin_site_map',
                ]] ]],
            ],
        ],
    ];
}

/** Rev. 114: mega-menu keys for the device-registration entries (one per type). */
function mgmt_device_reg_items(): array
{
    require_once __DIR__ . '/../../../includes/device_registry.php';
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
    require_once __DIR__ . '/../../../includes/device_registry.php';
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
