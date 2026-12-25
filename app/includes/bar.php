<?php

/**
 * Rev. 84 (S3a): CineHouse luxury bar & lounge domain library.
 *
 * Read helpers (drinks, occupancy derivation), lounge slot booking and the
 * queue-free drink pre-order (server-side totals, never trusts client prices).
 * Degrades to empty results when the Rev. 84 bar tables are missing.
 */

declare(strict_types=1);

/** Categories in display order: key => [label, icon]. */
function bar_kategorien(): array
{
    return [
        'signature' => [__t('Signature Cocktails', 'Signature Cocktails'), 'cocktail'],
        'champagne' => [__t('Champagner', 'Champagne'), 'sparkle'],
        'wine'      => [__t('Weinkeller', 'Wine cellar'), 'gem'],
        'spirit'    => [__t('Spirituosen', 'Spirits'), 'crown'],
        'mocktail'  => [__t('Zero-Proof', 'Zero-Proof'), 'heart'],
        'snack'     => [__t('Bar Snacks', 'Bar Snacks'), 'popcorn'],
    ];
}

/** Active bar drinks grouped by category (locale-aware DE/EN with fallback). */
function bar_drinks(?string $category = null): array
{
    $sprache = i18n_sprache() === 'en' ? 'en' : 'de';
    $gruppen = [];
    try {
        $sql = 'SELECT id, category, name, name_en, tasting_notes, tasting_notes_en,
                       glass_icon, film_pairing, abv, price, sort_order
                  FROM bar_drinks WHERE is_active = 1';
        $params = [];
        if ($category !== null && $category !== '') {
            $sql .= ' AND Category = ?';
            $params[] = $category;
        }
        $sql .= ' ORDER BY category, sort_order, id';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $nameEn = trim((string)($zeile['name_en'] ?? ''));
            $noteEn = trim((string)($zeile['tasting_notes_en'] ?? ''));
            $gruppen[(string)$zeile['category']][] = [
                'id'      => (int)$zeile['id'],
                'category' => (string)$zeile['category'],
                'name'    => $sprache === 'en' && $nameEn !== '' ? $nameEn : (string)$zeile['name'],
                'notes'   => $sprache === 'en' && $noteEn !== '' ? $noteEn : (string)($zeile['tasting_notes'] ?? ''),
                'icon'    => (string)($zeile['glass_icon'] ?? 'drink'),
                'pairing' => (string)($zeile['film_pairing'] ?? ''),
                'abv'     => $zeile['abv'] !== null ? (float)$zeile['abv'] : null,
                'price'   => (float)$zeile['price'],
            ];
        }
    } catch (Throwable) {
        return [];
    }
    return $gruppen;
}

/**
 * Live bar occupancy meter (Quiet / Lively / Peak).
 * Manual override (config bar_occupancy_override) wins; otherwise derived from
 * active bar/lounge table reservations + open pre-orders of the last 3 hours.
 */
function bar_occupancy(): array
{
    $override = trim((string)konfiguration('bar_occupancy_override', ''));
    $ladung   = 0;
    try {
        $stmt = pdo()->query(
            "SELECT (SELECT COUNT(*) FROM table_reservations
                      WHERE area IN ('bar','lounge') AND status <> 'cancelled'
                        AND slot_start BETWEEN NOW() - INTERVAL 30 MINUTE
                                          AND NOW() + INTERVAL 3 HOUR)
                  + (SELECT COUNT(*) FROM bar_preorders
                      WHERE status IN ('requested','prepared')
                        AND created_at > NOW() - INTERVAL 3 HOUR)"
        );
        $ladung = (int)$stmt->fetchColumn();
    } catch (Throwable) {
        $ladung = 0;
    }
    if ($override !== '' && in_array($override, ['quiet', 'lively', 'peak'], true)) {
        $level = $override;
    } else {
        $lebhaft = max(1, (int)konfiguration('bar_occupancy_lively', '6'));
        $peak    = max($lebhaft, (int)konfiguration('bar_occupancy_peak', '12'));
        $level   = $ladung >= $peak ? 'peak' : ($ladung >= $lebhaft ? 'lively' : 'quiet');
    }
    $labels = [
        'quiet'  => __t('Ruhig', 'Quiet'),
        'lively' => __t('Lebendig', 'Lively'),
        'peak'   => __t('Peak', 'Peak'),
    ];
    return ['level' => $level, 'label' => $labels[$level], 'load' => $ladung];
}
// BAR-ANCHOR

/** Lounge booth slots for the next days (1-hour grid 18:00–23:00). */
function bar_lounge_slots(int $days = 3): array
{
    $slots = [];
    for ($d = 0; $d < max(1, $days); $d++) {
        $tag = date('Y-m-d', strtotime('+' . $d . ' day'));
        for ($h = 18; $h <= 22; $h++) {
            $start = strtotime($tag . ' ' . sprintf('%02d:00:00', $h));
            if ($start === false || $start <= time()) {
                continue;
            }
            $slots[] = [
                'key'   => $tag . '_' . $h,
                'label' => date('d.m.', $start) . ' · ' . sprintf('%02d:00–%02d:00', $h, $h + 1),
                'start' => date('Y-m-d H:i:s', $start),
                'end'   => date('Y-m-d H:i:s', $start + 3600),
            ];
        }
    }
    return $slots;
}

/**
 * Server-side pre-order total from posted drink ids.
 * Returns ['ok'=>bool,'total'=>float,'items'=>[[id,name,price]],'error'=>string].
 */
function bar_preorder_total(array $drinkIds): array
{
    $ids = array_values(array_unique(array_filter(
        array_map('intval', $drinkIds),
        static fn(int $id): bool => $id > 0
    )));
    if ($ids === []) {
        return ['ok' => false, 'total' => 0.0, 'items' => [], 'error' => __t(
            'Bitte mindestens ein Getränk wählen.',
            'Please choose at least one drink.'
        )];
    }
    try {
        $platzhalter = implode(',', array_fill(0, count($ids), '?'));
        $stmt = pdo()->prepare(
            "SELECT id, name, price FROM bar_drinks
              WHERE is_active = 1 AND id IN ($platzhalter)"
        );
        $stmt->execute($ids);
        $items = [];
        $total = 0.0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $items[] = [
                'id'    => (int)$zeile['id'],
                'name'  => (string)$zeile['name'],
                'price' => (float)$zeile['price'],
            ];
            $total += (float)$zeile['price'];
        }
    } catch (Throwable) {
        return ['ok' => false, 'total' => 0.0, 'items' => [], 'error' => 'bar unavailable'];
    }
    if ($items === []) {
        return ['ok' => false, 'total' => 0.0, 'items' => [], 'error' => __t(
            'Die gewählten Getränke sind nicht verfügbar.',
            'The selected drinks are not available.'
        )];
    }
    return ['ok' => true, 'total' => round($total, 2), 'items' => $items, 'error' => ''];
}
// BAR-ANCHOR2

/**
 * Validate + persist a queue-free bar pre-order.
 * Returns ['ok'=>bool,'id'=>int,'error'=>string]. Total is recomputed server-side.
 */
function bar_preorder_create(array $data, array $drinkIds): array
{
    $name  = trim((string)($data['name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $slot  = (string)($data['pickup_slot'] ?? 'preshow');
    $schid = (int)($data['screening_id'] ?? 0);
    if ($name === '' || mb_strlen($name) > 120) {
        return ['ok' => false, 'id' => 0, 'error' => __t('Bitte Namensangabe prüfen.', 'Please check the name.')];
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'id' => 0, 'error' => __t(
            'Bitte gültige E-Mail angeben.',
            'Please provide a valid email.'
        )];
    }
    if (!in_array($slot, ['preshow', 'intermission'], true)) {
        return ['ok' => false, 'id' => 0, 'error' => 'invalid slot'];
    }
    $summe = bar_preorder_total($drinkIds);
    if (!$summe['ok']) {
        return ['ok' => false, 'id' => 0, 'error' => (string)$summe['error']];
    }
    if ($schid > 0) {
        try {
            $stmt = pdo()->prepare('SELECT date, screening_time FROM screenings WHERE screening_id = ?');
            $stmt->execute([$schid]);
            $vorf = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($vorf)
                || strtotime((string)$vorf['date'] . ' ' . (string)$vorf['screening_time']) <= time()) {
                return ['ok' => false, 'id' => 0, 'error' => __t(
                    'Bitte eine kommende Vorstellung wählen.',
                    'Please choose an upcoming screening.'
                )];
            }
        } catch (Throwable) {
            return ['ok' => false, 'id' => 0, 'error' => 'screening unavailable'];
        }
    }
    $modus = function_exists('record_mode') ? record_mode() : 'prod';
    $itemsJson = json_encode(array_map(
        static fn(array $i): array => ['id' => $i['id'], 'qty' => 1],
        $summe['items']
    ));
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO bar_preorders
                (member_id, guest_name, guest_email, screening_id, pickup_slot,
                 items_json, total, record_mode)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            isset($_SESSION['benutzer']['member_id']) ? (int)$_SESSION['benutzer']['member_id'] : null,
            $name, $email, $schid > 0 ? $schid : null, $slot,
            (string)$itemsJson, $summe['total'], (string)$modus,
        ]);
        $id = (int)pdo()->lastInsertId();
        audit('bar_vorbestellung_angelegt', '#' . $id, $slot . ' · ' . $summe['total'] . ' EUR');
        return ['ok' => true, 'id' => $id, 'error' => ''];
    } catch (Throwable $e) {
        error_log('[bar] preorder: ' . $e->getMessage());
        return ['ok' => false, 'id' => 0, 'error' => __t(
            'Vorbestellung konnte nicht gespeichert werden.',
            'Pre-order could not be saved.'
        )];
    }
}

/**
 * VIP member-club bridge visibility (AGENT §9.4):
 * staff (mitarbeiter/mgmt) NEVER see membership offers/CTAs; non-members see
 * the CTA; active members see the benefits without a CTA.
 */
function bar_vip_banner(): array
{
    $b = function_exists('benutzer') ? benutzer() : null;
    $rolle = is_array($b) ? (string)($b['role'] ?? '') : '';
    if (in_array($rolle, ['mitarbeiter', 'mgmt'], true)) {
        return ['visible' => false, 'member' => false];
    }
    $mitglied = false;
    if (is_array($b) && function_exists('hat_aktive_mitgliedschaft')) {
        $mitglied = hat_aktive_mitgliedschaft((int)($b['member_id'] ?? 0));
    }
    return ['visible' => true, 'member' => $mitglied];
}