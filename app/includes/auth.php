<?php

/**
 * Compat shim — auth split into app/core/auth/* (Phase II, S1-006):
 * session.php · identity.php · rbac_map.php · route_guard.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../core/auth/session.php';
require_once __DIR__ . '/../core/auth/identity.php';
require_once __DIR__ . '/../core/auth/rbac_map.php';
require_once __DIR__ . '/../core/auth/route_guard.php';
