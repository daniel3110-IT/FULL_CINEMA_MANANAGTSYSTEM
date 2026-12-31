<?php

/**
 * Partial: admin_gastro_control — interactive floor & table overview
 * (Rev. 120 F-035; Rev. 121 F-036 refinements: telemetry strip, area/state
 * quick-filters, elapsed time, guest count badge, notes, split preparation).
 * Variables: $gastroFloor, $gastroTelemetry, $gastroFilterArea, $gastroFilterState.
 */

declare(strict_types=1);
$areaLabels = gastro_control_area_labels();
$filterArea = isset($gastroFilterArea) ? (string)$gastroFilterArea : 'all';
$filterState = isset($gastroFilterState) ? (string)$gastroFilterState : 'all';
$tele = is_array($gastroTelemetry ?? null) ? $gastroTelemetry : [];
$filterUrl = static function (string $area, string $state): string {
    $params = [];
    if ($area !== 'all') {
        $params['area'] = $area;
    }
    if ($state !== 'all') {
        $params['state'] = $state;
    }
    return seite('admin_gastro_control', $params);
};
$stateOptions = ['all' => __t('Alle', 'All')] + [
    'free'     => gastro_table_state_label('free'),
    'reserved' => gastro_table_state_label('reserved'),
    'occupied' => gastro_table_state_label('occupied'),
    'billing'  => gastro_table_state_label('billing'),
];
?>
<section class="ch-card" data-gastro-panel="floor">
    <h2 class="ch-card__title"><?= e(__t('Tische & Belegung', 'Tables & floor')) ?></h2>

    <div class="gastro-telemetry" style="display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:.75rem">
        <span class="ch-badge ch-badge--ok"><?= e(__t('Frei', 'Free')) ?>: <?= (int)($tele['tables_free'] ?? 0) ?></span>
        <span class="ch-badge ch-badge--lux"><?= e(__t('Reserviert', 'Reserved')) ?>: <?= (int)($tele['tables_reserved'] ?? 0) ?></span>
        <span class="ch-badge ch-badge--warn"><?= e(__t('Belegt', 'Occupied')) ?>: <?= (int)($tele['tables_occupied'] ?? 0) ?></span>
        <span class="ch-badge ch-badge--warn"><?= e(__t('Abrechnung', 'Billing')) ?>: <?= (int)($tele['tables_billing'] ?? 0) ?></span>
        <span class="ch-badge"><?= e(__t('KDS offen', 'KDS open')) ?>: <?= (int)($tele['kds_open'] ?? 0) ?></span>
        <span class="ch-badge"><?= e(__t('KDS fertig', 'KDS ready')) ?>: <?= (int)($tele['kds_ready'] ?? 0) ?></span>
        <?php if (gastro_control_bar_active()) : ?>
        <span class="ch-badge"><?= e(__t('Bar-Abholung', 'Bar pickup')) ?>: <?= (int)($tele['preorders_pending'] ?? 0) ?></span>
        <?php endif; ?>
        <span class="ch-badge <?= (int)($tele['low_stock_count'] ?? 0) > 0 ? 'ch-badge--warn' : '' ?>">
            <?= e(__t('Low-Stock', 'Low stock')) ?>: <?= (int)($tele['low_stock_count'] ?? 0) ?>
        </span>
    </div>

    <nav class="ch-tabs ch-tabs--sm" aria-label="<?= e(__t('Bereichsfilter', 'Area filter')) ?>">
        <?php foreach (['all' => __t('Alle Bereiche', 'All areas')] + $areaLabels as $akey => $alabel) : ?>
        <a class="ch-tab<?= $filterArea === (string)$akey ? ' ch-tab--active' : '' ?>"
           href="<?= e($filterUrl((string)$akey, $filterState)) ?>"><?= e((string)$alabel) ?></a>
        <?php endforeach; ?>
    </nav>
    <nav class="ch-tabs ch-tabs--sm" aria-label="<?= e(__t('Statusfilter', 'State filter')) ?>">
        <?php foreach ($stateOptions as $skey => $slabel) : ?>
        <a class="ch-tab<?= $filterState === (string)$skey ? ' ch-tab--active' : '' ?>"
           href="<?= e($filterUrl($filterArea, (string)$skey)) ?>"><?= e((string)$slabel) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($gastroFloor === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t(
                'Keine Tische für diesen Filter (oder Rev.-84-Tabellen fehlen).',
                'No tables for this filter (or Rev. 84 tables are missing).'
            )) ?>
        </p>
    <?php else : ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:.75rem">
        <?php foreach ($gastroFloor as $t) : ?>
        <?php
        $tid = (int)$t['table_id'];
        $resId = (int)$t['reservation_id'];
        $elapsed = (int)($t['elapsed_minutes'] ?? 0);
        $openOrders = (int)($t['open_order_count'] ?? 0);
        $splitCount = (int)($t['split_count'] ?? 1);
        ?>
        <article class="ch-card" data-table-id="<?= $tid ?>" data-table-state="<?= e((string)$t['state']) ?>">
            <h3 class="ch-card__title">
                <?= e((string)$t['label']) ?>
                <span class="ch-badge <?= e(gastro_table_badge_class((string)$t['state'])) ?>">
                    <?= e(gastro_table_state_label((string)$t['state'])) ?>
                </span>
            </h3>
            <p class="ch-text-muted">
                <?= e((string)($areaLabels[(string)$t['area']] ?? (string)$t['area'])) ?>
                · <?= (int)$t['seats'] ?> <?= e(__t('Plätze', 'seats')) ?>
            </p>
            <?php if ($resId > 0) : ?>
                <p>
                    <?= e((string)$t['guest_name']) ?>
                    <span class="ch-badge"><?= (int)$t['party_size'] ?> <?= e(__t('Pers.', 'guests')) ?></span>
                    <?php if (in_array((string)$t['state'], ['occupied', 'billing'], true)) : ?>
                    <span class="ch-badge <?= $elapsed > 90 ? 'ch-badge--warn' : '' ?>">
                        ⏱ <?= e(gastro_format_elapsed($elapsed)) ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($openOrders > 0) : ?>
                    <span class="ch-badge"><?= $openOrders ?> <?= e(__t('Bestellungen', 'orders')) ?></span>
                    <?php endif; ?>
                    <?php if ($splitCount > 1) : ?>
                    <span class="ch-badge ch-badge--warn"><?= e(__t('Split', 'Split')) ?> ×<?= $splitCount ?></span>
                    <?php endif; ?>
                </p>
                <p class="ch-text-muted"><?= e((string)$t['slot_start']) ?></p>
                <form class="ch-form" method="post" action="<?= e(seite('admin_gastro_control')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="table_state">
                    <input type="hidden" name="reservation_id" value="<?= $resId ?>">
                    <label class="ch-label" for="gastro-state-<?= $tid ?>">
                        <?= e(__t('Tischstatus', 'Table state')) ?>
                    </label>
                    <select class="ch-input" id="gastro-state-<?= $tid ?>" name="state">
                        <?php foreach (['free', 'reserved', 'occupied', 'billing'] as $st) : ?>
                        <option value="<?= e($st) ?>" <?= (string)$t['state'] === $st ? 'selected' : '' ?>>
                            <?= e(gastro_table_state_label($st)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Status setzen', 'Set state')) ?>
                    </button>
                </form>
                <form class="ch-form" method="post" action="<?= e(seite('admin_gastro_control')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="table_split">
                    <input type="hidden" name="reservation_id" value="<?= $resId ?>">
                    <label class="ch-label" for="gastro-split-<?= $tid ?>">
                        <?= e(__t('Rechnungssplit', 'Bill split')) ?>
                    </label>
                    <select class="ch-input" id="gastro-split-<?= $tid ?>" name="split_count">
                        <?php for ($i = 1; $i <= 6; $i++) : ?>
                        <option value="<?= $i ?>" <?= $splitCount === $i ? 'selected' : '' ?>><?= $i ?>×</option>
                        <?php endfor; ?>
                    </select>
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Split setzen', 'Set split')) ?>
                    </button>
                </form>
                <form class="ch-form" method="post" action="<?= e(seite('admin_gastro_control')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="table_note">
                    <input type="hidden" name="reservation_id" value="<?= $resId ?>">
                    <label class="ch-label" for="gastro-note-<?= $tid ?>">
                        <?= e(__t('Tischnotiz', 'Table note')) ?>
                    </label>
                    <input class="ch-input" id="gastro-note-<?= $tid ?>" type="text" name="note"
                           maxlength="255" value="<?= e((string)($t['note'] ?? '')) ?>">
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Notiz speichern', 'Save note')) ?>
                    </button>
                </form>
                <?php if (in_array((string)$t['state'], ['occupied', 'billing'], true)) : ?>
                <button class="ch-btn ch-btn--small ch-btn--primary" type="button"
                        data-pos-handoff="<?= $resId ?>"
                        data-pos-split="<?= ((string)$t['state'] === 'billing' || $splitCount > 1) ? '1' : '0' ?>">
                    <?= e(__t('Zur Kasse (POS)', 'To POS checkout')) ?> ↗
                </button>
                <?php endif; ?>
            <?php else : ?>
                <p class="ch-text-muted"><?= e(__t('Heute keine Reservierung.', 'No reservation today.')) ?></p>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
