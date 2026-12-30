<?php

/**
 * CINEHAUS — extension-module route registration example (template).
 *
 * Copy into your module folder and adapt. Pure data: the registry and the
 * front-controller gate consume these names; the actual route handlers live
 * in app/pages/<route>.php and must also be added to the Seite enum when the
 * wiring slice P5 registers the module.
 */

declare(strict_types=1);

return [
    'module_key' => 'example_module',
    'routes' => [
        'example_route',
    ],
    'permissions' => [
        'example.manage',
    ],
    'menu' => [
        ['group' => 'extension', 'entry' => 'Example', 'route' => 'example_route'],
    ],
];
