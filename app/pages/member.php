<?php

/**
 * Page "member" (Rev. 63): delegiert an Controller + View.
 * Logik: app/controllers/member.php · Ausgabe: app/views/member.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/member.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/member.php';
}
