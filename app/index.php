<?php

/**
 * Front controller bootstrap: every request goes through index.php?seite=…
 *
 * Phase II F-137 (slice S1-A): shared initialization moved to
 * app/core/bootstrap.php; the route enum, title metadata and dispatch
 * live in app/core/router/{seite_enum,route_metadata,dispatch}.php
 * (Phase II S1-005). This file only wires bootstrap + router.
 */

declare(strict_types=1);

require __DIR__ . '/core/bootstrap.php';
require __DIR__ . '/core/router/seite_enum.php';
require __DIR__ . '/core/router/route_metadata.php';
require __DIR__ . '/core/router/dispatch.php';

