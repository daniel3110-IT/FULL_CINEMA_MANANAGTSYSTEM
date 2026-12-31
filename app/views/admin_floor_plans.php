<?php

/**
 * Rev. 108+: View admin_floor_plans — renders floor plan SVGs per level.
 * @var array<int,string> $plans
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Grundrisse', 'Floor Plans'));
}
?>
<div class="ch-container ch-stack">
    <?php if ($plans === []): ?>
        <p class="ch-err"><?= e(__t('Keine Grundrisse gefunden. Generator ausführen: app/tools/generate_floor_plans.php', 'No floor plans found. Run generator: app/tools/generate_floor_plans.php')) ?></p>
    <?php else: ?>
        <?php foreach ($plans as $p): ?>
            <section class="ch-card">
                <h2 class="ch-subtitle"><?= e($p) ?></h2>
                <img src="<?= e('maps/floor-plans/' . rawurlencode($p)) ?>"
                     alt="<?= e($p) ?>" style="max-width:100%;height:auto;background:#090A0F">
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
