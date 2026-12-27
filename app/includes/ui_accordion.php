<?php

/**
 * Rev. 95: reusable collapsible accordion card + workspace toolbar.
 *
 * Uniform accordion card used across every Management Center subpage
 * (management, admin_launcher, statistics, reservations, vouchers, …).
 * Cards render collapsed by default (no `open` attribute); the per-page
 * open/collapsed state is persisted in localStorage by assets/js/mc_accordion.js.
 *
 * Usage:
 *   mc_accordion_start('kpi', 'Title', '4 KPIs', 'star');
 *   … card body …
 *   mc_accordion_end();
 */

declare(strict_types=1);

/** Open one collapsible accordion card (default: collapsed). */
function mc_accordion_start(
    string $id,
    string $title,
    string $badge = '',
    string $icon = '',
    bool $open = false,
    string $preview = ''
): void {
    ?>
    <details class="mc-acc ch-card ch-mb" data-mc-acc="<?= e($id) ?>"<?= $open ? ' open' : '' ?>>
        <summary class="mc-acc__summary">
            <?php if ($icon !== '') : ?>
                <span class="mc-acc__icon" aria-hidden="true"><?= icon($icon) ?></span>
            <?php endif; ?>
            <span class="mc-acc__title"><?= e($title) ?></span>
            <?php if ($preview !== '') : ?>
                <span class="mc-acc__preview"><?= e($preview) ?></span>
            <?php endif; ?>
            <?php if ($badge !== '') : ?>
                <span class="mc-acc__badge"><?= e($badge) ?></span>
            <?php endif; ?>
        </summary>
        <div class="mc-acc__body">
    <?php
}

/** Close the accordion card opened by mc_accordion_start(). */
function mc_accordion_end(): void
{
    ?>
        </div>
    </details>
    <?php
}

/**
 * Global Expand All / Collapse All toggle for the workspace (top-right).
 * Rendered once per page by the panel shell; operates on all detail cards
 * with a `data-mc-acc` attribute via assets/js/mc_accordion.js.
 */
function mc_accordion_toolbar(): void
{
    $labelOpen = __t('Alle aufklappen', 'Expand all');
    $labelClose = __t('Alle zuklappen', 'Collapse all');
    ?>
    <div class="mc-acc-toolbar" role="group"
         aria-label="<?= e(__t('Alle Bereiche ein-/ausklappen', 'Expand/collapse all sections')) ?>">
        <button type="button" class="ch-btn ch-btn--small" data-mc-acc-all
                data-label-open="<?= e($labelOpen) ?>"
                data-label-close="<?= e($labelClose) ?>"><?= e($labelOpen) ?></button>
    </div>
    <?php
}
