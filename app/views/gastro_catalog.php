<?php

/**
 * View partial: gastro_catalog (Rev. 88) — unified accordion catalog with
 * filter pills, sort dropdown and live search. Included by the restaurant,
 * bar and snacks views. Expects $gastroKatalog + $gastroPills from the
 * controller (gastro_catalog_load() / gastro_scope_pills()).
 * Accordions are collapsed by default in gastronomie.js; without JS every
 * category renders expanded (progressive enhancement).
 */

declare(strict_types=1);

$gcatScope  = (string)($gastroKatalog['scope'] ?? 'restaurant');
$gcatGroups = (array)($gastroKatalog['categories'] ?? []);
$gcatTotal  = 0;
foreach ($gcatGroups as $gcatGroup) {
    $gcatTotal += count((array)($gcatGroup['items'] ?? []));
}
$gcatCountTpl = '%d ' . __t('Artikel', 'items');
?>
<section class="ch-stack ch-scope-lux" data-gastro-catalog="<?= e($gcatScope) ?>"
         data-count-template="<?= e($gcatCountTpl) ?>"
         aria-label="<?= e(__t('Artikelkatalog', 'Item catalog')) ?>">
    <div class="ch-gastro-toolbar">
        <div class="ch-gastro-pills" role="group" aria-label="<?= e(__t('Filter', 'Filters')) ?>">
            <?php foreach ($gastroPills as $i => $pill) : ?>
                <button type="button" class="ch-chip<?= $i === 0 ? ' ch-chip--active' : '' ?>"
                        data-gastro-filter="<?= e((string)$pill[0]) ?>"
                        aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
                    <?= icon(gastro_pill_icon($gcatScope, (string)$pill[0])) ?>
                    <?= e(__t((string)$pill[1], (string)$pill[2])) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="ch-gastro-tools">
            <label class="ch-visually-hidden" for="gastro-search-<?= e($gcatScope) ?>">
                <?= e(__t('Suche', 'Search')) ?>
            </label>
            <input class="ch-input ch-gastro-search" id="gastro-search-<?= e($gcatScope) ?>"
                   type="search" placeholder="<?= e(__t('Suchen …', 'Search …')) ?>" data-gastro-search>
            <label class="ch-visually-hidden" for="gastro-sort-<?= e($gcatScope) ?>">
                <?= e(__t('Sortierung', 'Sort')) ?>
            </label>
            <select class="ch-input ch-gastro-sort" id="gastro-sort-<?= e($gcatScope) ?>" data-gastro-sort>
                <option value="empfehlung"><?= e(__t('Empfehlung', 'Recommended')) ?></option>
                <option value="preis_auf"><?= e(__t('Preis aufsteigend', 'Price ascending')) ?></option>
                <option value="preis_ab"><?= e(__t('Preis absteigend', 'Price descending')) ?></option>
                <option value="name_az"><?= e(__t('Name A–Z', 'Name A–Z')) ?></option>
            </select>
        </div>
    </div>
    <p class="ch-text-muted ch-gastro-total" data-gastro-total>
        <?= e(sprintf($gcatCountTpl, $gcatTotal)) ?>
    </p>
    <div class="ch-acc-list" data-gastro-acc-list>
        <?php foreach ($gcatGroups as $gcatGroup) : ?>
            <?php $gcatKey = (string)($gcatGroup['key'] ?? ''); ?>
            <?php $gcatIcon = gastro_category_icon($gcatScope, $gcatKey); // Rev. 99: shared per-category icon ?>
            <section class="ch-acc" data-gastro-acc data-cat="<?= e($gcatKey) ?>">
                <button type="button" class="ch-acc__head" data-gastro-acc-toggle
                        aria-expanded="false" aria-controls="gastro-acc-<?= e($gcatScope . '-' . $gcatKey) ?>">
                    <span class="ch-acc__icon" aria-hidden="true"><?= icon($gcatIcon) ?></span>
                    <span class="ch-acc__title"><?= e((string)($gcatGroup['label'] ?? '')) ?></span>
                    <?php if (!empty($gcatGroup['shared'])) : ?>
                        <span class="ch-badge ch-badge--lux ch-acc__tag"><?= e(__t('Bar-Karte', 'Bar menu')) ?></span>
                    <?php endif; ?>
                    <span class="ch-acc__count" data-gastro-acc-count>
                        <?= e(sprintf($gcatCountTpl, count((array)($gcatGroup['items'] ?? [])))) ?>
                    </span>
                    <span class="ch-acc__chevron" aria-hidden="true">&#9662;</span>
                </button>
                <div class="ch-acc__body" id="gastro-acc-<?= e($gcatScope . '-' . $gcatKey) ?>"
                     data-gastro-acc-body>
                    <div class="ch-grid ch-gastro-grid">
                        <?php foreach ((array)($gcatGroup['items'] ?? []) as $item) : ?>
                            <?php $tags = array_values((array)($item['dietary'] ?? [])); ?>
                            <article class="ch-card ch-gastro-item" data-gastro-item
                                     data-dietary="<?= e(implode(',', $tags)) ?>"
                                     data-price="<?= e(number_format((float)$item['price'], 2, '.', '')) ?>"
                                     data-name="<?= e(mb_strtolower((string)$item['name'])) ?>">
                                <div class="ch-gastro-item__main">
                                    <h4 class="ch-gastro-item__name"><?= icon($gcatIcon) ?> <?= e((string)$item['name']) ?></h4>
                                    <?php if ((string)($item['description'] ?? '') !== '') : ?>
                                        <p class="ch-text-muted ch-gastro-item__desc">
                                            <?= e((string)$item['description']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($tags !== [] || (string)($item['allergens'] ?? '') !== '') : ?>
                                        <p class="ch-gastro-item__meta">
                                            <?php foreach ($tags as $tag) : ?>
                                                <span class="ch-badge"><?= e((string)$tag) ?></span>
                                            <?php endforeach; ?>
                                            <?php if ((string)($item['allergens'] ?? '') !== '') : ?>
                                                <small class="ch-text-muted">
                                                    <?= e(__t('Allergene', 'Allergens')) ?>:
                                                    <?= e((string)$item['allergens']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php // Rev. 98: technical product specifications (shop items). ?>
                                    <?php if (!empty($item['specs']) && is_array($item['specs'])) : ?>
                                        <dl class="ch-gastro-specs">
                                            <?php foreach ($item['specs'] as $specKey => $specVal) : ?>
                                                <div class="ch-gastro-specs__row">
                                                    <dt><?= e((string)$specKey) ?></dt>
                                                    <dd><?= e((string)$specVal) ?></dd>
                                                </div>
                                            <?php endforeach; ?>
                                        </dl>
                                    <?php endif; ?>
                                </div>
                                <div class="ch-gastro-item__side">
                                    <strong class="ch-gastro-price">
                                        <?= e(number_format((float)$item['price'], 2, ',', '.')) ?> €
                                    </strong>
                                    <?php // Rev. 98: stock availability indicator (shop items). ?>
                                    <?php if (isset($item['stock'])) : ?>
                                        <span class="ch-gastro-stock<?= (int)$item['stock'] > 0 ? '' : ' ch-gastro-stock--out' ?>">
                                            <?= e((int)$item['stock'] > 0
                                                ? sprintf(__t('Auf Lager: %d', 'In stock: %d'), (int)$item['stock'])
                                                : __t('Ausverkauft', 'Sold out')) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['combi'])) : ?>
                                        <a class="ch-btn ch-gastro-combi" href="<?= e(seite('combo')) ?>">
                                            <?= e(__t('+ Kombi', '+ Combo')) ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php // Rev. 98: shop add-to-cart action (client-side cart, shop_cart.js). ?>
                                    <?php if ($gcatScope === 'shop' && (int)($item['stock'] ?? 0) > 0) : ?>
                                        <button type="button" class="ch-btn ch-btn--small ch-gastro-add"
                                                data-shop-add="<?= (int)$item['id'] ?>"
                                                data-shop-name="<?= e((string)$item['name']) ?>"
                                                data-shop-price="<?= e(number_format((float)$item['price'], 2, '.', '')) ?>">
                                            <?= e(__t('In den Korb', 'Add to cart')) ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
        <?php if ($gcatGroups === []) : ?>
            <p class="ch-text-muted">
                <?= e(__t('Derzeit sind keine Artikel verfügbar.', 'No items available right now.')) ?>
            </p>
        <?php endif; ?>
    </div>
</section>
