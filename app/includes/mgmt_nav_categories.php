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
            'groups' => [
                [
                    'label' => ['Simulation & Test-Container', 'Simulation & test containers'],
                    'items' => [
                        'admin_sim_containers', 'admin_sim_marketing',
                    ],
                ],
                [
                    'label' => ['Infrastruktur & Status', 'Infrastructure & status'],
                    'items' => [
                        'admin_system', 'admin_sso', 'admin_nextcloud',
                        'admin_external_links', 'admin_api_view', 'admin_setup',
                        'admin_erp_sync', 'admin_accounting_config',
                    ],
                ],
                [
                    'label' => ['KI & Logs', 'AI & logs'],
                    'items' => [
                        'admin_ai', 'admin_ai_chat', 'admin_knowledge', 'admin_webhooks',
                        'admin_api', 'admin_talk',
                    ],
                ],
                [
                    'label' => ['Inhalte & Katalog', 'Content & catalog'],
                    'items' => [
                        'admin_pos_config', 'admin_templates', 'admin_floors',
                        'admin_restaurant', 'admin_bar', 'admin_guestbook',
                        'admin_news',
                    ],
                ],
                // Rev. 103: "Galerie" section with three clear subcategories
                // (Vector Map, VectorCraft, PhotoCraft) + photo gallery admin.
                [
                    'label' => ['Galerie', 'Gallery'],
                    'items' => [
                        'gallery_vector_map', 'gallery_vectorcraft',
                        'gallery_photocraft', 'admin_gallery',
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
function mgmt_meganav_meta(): array
{
    return [
        'admin_panel' => [
            'label'    => ['Website-Admin', 'Website Admin'],
            'icon'     => 'menu',
            'requires' => null,
        ],
    ];
}

/**
 * Build the rendered mega-menu model: resolves labels/icons from the canonical
 * registry and applies the same RBAC visibility rules the sidebar used
 * (mgmt short-circuit OR staff self-service OR granted right).
 *
 * @param list<array<string,mixed>> $categories
 * @return list<array<string,mixed>>
 */
function mgmt_meganav_build(array $categories, string $active): array
{
    global $managementNavConfig;
    $meta = mgmt_meganav_meta();
    foreach (($managementNavConfig ?? []) as $gruppe) {
        foreach (($gruppe['items'] ?? []) as $key => $item) {
            $meta[(string)$key] = $item;
        }
    }
    $rechtMap = seiten_recht_map();
    $istMgmt = hat_rolle('mgmt');
    $staffFrei = ['my_account', 'admin_launcher', 'employee_profile', 'facility_map', 'gallery_vector_map'];
    $personal = function_exists('ist_personal') && ist_personal();

    $out = [];
    foreach ($categories as $cat) {
        $groups = [];
        $aktiv = false;
        foreach ($cat['groups'] as $group) {
            $items = [];
            foreach ($group['items'] as $key) {
                $key = (string)$key;
                if (!isset($meta[$key])) {
                    continue;
                }
                $m = $meta[$key];
                $recht = $m['requires'] ?? ($rechtMap[$key] ?? null);
                $frei = in_array($key, $staffFrei, true) && $personal;
                if (!$istMgmt && !$frei && !($recht !== null && hat_recht((string)$recht))) {
                    continue;
                }
                $items[$key] = [
                    'label' => __t((string)$m['label'][0], (string)$m['label'][1]),
                    'icon'  => (string)$m['icon'],
                ];
                if ($key === $active) {
                    $aktiv = true;
                }
            }
            if ($items === []) {
                continue;
            }
            $groups[] = [
                'label' => isset($group['label'])
                    ? __t((string)$group['label'][0], (string)$group['label'][1])
                    : '',
                'items' => $items,
            ];
        }
        if ($groups === []) {
            continue;
        }
        $out[] = [
            'id'     => (string)$cat['id'],
            'label'  => __t((string)$cat['label'][0], (string)$cat['label'][1]),
            'icon'   => (string)$cat['icon'],
            'active' => $aktiv,
            'groups' => $groups,
        ];
    }
    return $out;
}
