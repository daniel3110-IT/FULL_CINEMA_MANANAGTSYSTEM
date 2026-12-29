<?php

/**
 * Rev. 102 (Slice 1): Tier-2 categorized module navigation bar renderer
 * (replaces the left sidebar). Native <details> dropdowns — works without JS;
 * assets/js/mgmt_nav.js adds outside-click/Escape close + the mobile drawer.
 */

declare(strict_types=1);

/**
 * @param list<array{id:string,label:string,icon:string,active:bool,groups:list<array{label:string,items:array<string,array{label:string,icon:string}>}>}> $categories
 */
function mgmt_meganav_render(array $categories, string $active): void
{
    if ($categories === []) {
        return;
    }
    ?>
<nav class="ch-meganav" aria-label="<?= e(__t('Management Center Module', 'Management Center modules')) ?>">
    <button type="button" class="ch-meganav__burger" data-meganav-toggle
            aria-expanded="false" aria-controls="ch-meganav-list">
        <span aria-hidden="true">☰</span> <?= e(__t('Module', 'Modules')) ?>
    </button>
    <ul class="ch-meganav__list" id="ch-meganav-list">
        <?php foreach ($categories as $cat) : ?>
            <li class="ch-meganav__cat<?= $cat['active'] ? ' is-active' : '' ?>">
                <details class="ch-meganav__details"<?= $cat['active'] ? ' open' : '' ?>>
                    <summary class="ch-meganav__trigger">
                        <?= icon((string)$cat['icon']) ?>
                        <span class="ch-meganav__catlabel"><?= e((string)$cat['label']) ?></span>
                        <span class="ch-meganav__caret" aria-hidden="true">▾</span>
                    </summary>
                    <div class="ch-meganav__panel">
                        <?php foreach ($cat['groups'] as $group) : ?>
                            <div class="ch-meganav__group">
                                <?php if ($group['label'] !== '') : ?>
                                    <p class="ch-meganav__sublabel"><?= e((string)$group['label']) ?></p>
                                <?php endif; ?>
                                <ul class="ch-meganav__items">
                                    <?php foreach ($group['items'] as $key => $item) : ?>
                                        <li>
                                            <a class="ch-meganav__link<?= $key === $active ? ' is-active' : '' ?>"
                                               href="<?= e(seite((string)$key)) ?>"
                                               <?= $key === $active ? 'aria-current="page"' : '' ?>>
                                                <?= icon((string)$item['icon']) ?>
                                                <span><?= e((string)$item['label']) ?></span>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
    <?php
}
