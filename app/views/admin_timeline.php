<?php

/**
 * View: admin_timeline (G8-02 Phase 3 / Rev. 58 legacy stub).
 * The screening schedule is merged into admin_schedule (#zeitplan) and the
 * controller (controllers/admin_timeline.php) redirects before this view could
 * render. Kept as a minimal fallback stub only.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<p class="ch-text-muted">
    <?= e(__t(
        'Der Vorführungs-Zeitplan ist jetzt Teil des Kinoplans.',
        'The screening schedule is now part of the cinema schedule.'
    )) ?>
    <a href="<?= e(seite('admin_schedule')) ?>#zeitplan">
        <?= e(__t('Zum Kinoplan & Zeitplan', 'Go to cinema schedule & timeline')) ?>
    </a>
</p>