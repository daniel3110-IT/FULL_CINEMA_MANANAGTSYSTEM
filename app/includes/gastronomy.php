<?php

/**
 * Rev. 84 (S2a): CineHouse gastronomy & restaurant domain library.
 *
 * Server-side truth for the public gastronomy pages: menu queries, combo
 * pricing (never trusts client prices), in-seat hall eligibility by hall TYPE
 * (lounge/club ⇒ in-seat service) and showtime-synced table slots.
 * Read helpers degrade to empty results when the Rev. 84 tables are missing
 * (older databases → core stays usable, same contract as rechte_laden()).
 */

declare(strict_types=1);

/** Categories in display order: key => [label, short label, icon]. */
function gastro_kategorien(): array
{
    return [
        'starters' => [__t('Vorspeisen', 'Starters'), 'Starters', 'sparkle'],
        'mains'    => [__t('Hauptgänge', 'Mains'), 'Mains', 'crown'],
        'desserts' => [__t('Desserts', 'Desserts'), 'Desserts', 'gem'],
        'vegan'    => [__t('Vegan / Plant-Based', 'Vegan / Plant-Based'), 'Vegan', 'heart'],
        'kids'     => [__t('Kids', 'Kids'), 'Kids', 'star'],
    ];
}

/** Active menu items grouped by category (locale-aware DE/EN with fallback). */
function gastro_menu_items(?string $category = null): array
{
    $sprache = i18n_sprache() === 'en' ? 'en' : 'de';
    $gruppen = [];
    try {
        $sql = 'SELECT id, category, name, name_en, description, description_en,
                       dietary, allergens, price, in_seat, sort_order
                  FROM menu_items WHERE is_active = 1';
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
            $descEn = trim((string)($zeile['description_en'] ?? ''));
            $gruppen[(string)$zeile['category']][] = [
                'id'          => (int)$zeile['id'],
                'category'    => (string)$zeile['category'],
                'name'        => $sprache === 'en' && $nameEn !== '' ? $nameEn : (string)$zeile['name'],
                'description' => $sprache === 'en' && $descEn !== '' ? $descEn : (string)($zeile['description'] ?? ''),
                'dietary'     => json_decode((string)($zeile['dietary'] ?? '[]'), true) ?: [],
                'allergens'   => (string)($zeile['allergens'] ?? ''),
                'price'       => (float)$zeile['price'],
                'in_seat'     => (int)$zeile['in_seat'] === 1,
            ];
        }
    } catch (Throwable) {
        return [];
    }
    return $gruppen;
}

/** Active menu plans, optionally filtered by kind (dinner|premiere|seasonal). */
function gastro_menu_plans(?string $kind = null): array
{
    $sprache = i18n_sprache() === 'en' ? 'en' : 'de';
    $plaene = [];
    try {
        $sql = 'SELECT id, kind, title, title_en, description, description_en,
                       film_id, valid_from, valid_to, courses, price
                  FROM menu_plans WHERE is_active = 1';
        $params = [];
        if ($kind !== null && $kind !== '') {
            $sql .= ' AND Kind = ?';
            $params[] = $kind;
        }
        $sql .= ' ORDER BY kind, id';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $titelEn = trim((string)($zeile['title_en'] ?? ''));
            $descEn  = trim((string)($zeile['description_en'] ?? ''));
            $plaene[] = [
                'id'          => (int)$zeile['id'],
                'kind'        => (string)$zeile['kind'],
                'title'       => $sprache === 'en' && $titelEn !== '' ? $titelEn : (string)$zeile['title'],
                'description' => $sprache === 'en' && $descEn !== '' ? $descEn : (string)($zeile['description'] ?? ''),
                'courses'     => (int)$zeile['courses'],
                'price'       => (float)$zeile['price'],
                'valid_from'  => (string)($zeile['valid_from'] ?? ''),
                'valid_to'    => (string)($zeile['valid_to'] ?? ''),
            ];
        }
    } catch (Throwable) {
        return [];
    }
    return $plaene;
}
/** Live kitchen status (config toggle; default open). */
function gastro_kitchen_status(): array
{
    $offen = konfiguration('gastro_kitchen_open', '1') === '1';
    return [
        'open' => $offen,
        'text' => $offen
            ? __t('Küche geöffnet', 'Kitchen open')
            : __t('Küche derzeit geschlossen', 'Kitchen currently closed'),
    ];
}

/** Lounge/club upgrade surcharge per ticket (server-side truth). */
function gastro_lounge_upgrade(): float
{
    return max(0.0, (float)konfiguration('gastro_lounge_upgrade_price', '15.00'));
}

/** Is in-seat dining allowed for this hall? Resolved by hall TYPE (D2). */
function gastro_inservice_hall_allowed(int $hallId): bool
{
    try {
        $stmt = pdo()->prepare('SELECT type FROM halls WHERE hall_id = ?');
        $stmt->execute([$hallId]);
        $typ = (string)($stmt->fetchColumn() ?: '');
        return in_array($typ, ['lounge', 'club'], true);
    } catch (Throwable) {
        return false;
    }
}

/** Server-recomputed total for a cinema-dinner combo (menu + ticket + upgrade). */
function gastro_dinner_total(float $planPrice, float $ticketPrice, int $hallId): float
{
    $gesamt = $planPrice + max(0.0, $ticketPrice);
    if (gastro_inservice_hall_allowed($hallId)) {
        $gesamt += gastro_lounge_upgrade();
    }
    return round($gesamt, 2);
}

/** Upcoming screenings for the showtime-synced reservation widget. */
function gastro_screenings(int $limit = 12): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT a.screening_id, a.date, a.screening_time, s.name AS halls, s.type AS SaalTyp,
                    f.title
               FROM screenings a
               LEFT JOIN halls s ON s.hall_id = a.hall_id
               LEFT JOIN films f ON f.film_id = a.film_id
              WHERE a.date >= CURDATE()
              ORDER BY a.date, a.screening_time LIMIT ?'
        );
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/**
 * Pre/post-show table slots for a screening (server-side truth).
 *   pre  = start −90 min → start −30 min (kind 'pre')
 *   post = end → end +90 min           (kind 'post')
 * Returns [] when the screening is unknown or already started.
 */
function gastro_reservation_slots(array $screening, int $runtimeMin = 120): array
{
    $start = strtotime((string)($screening['date'] ?? '') . ' ' . (string)($screening['screening_time'] ?? ''));
    if ($start === false || $start <= time()) {
        return [];
    }
    $ende = $start + max(30, $runtimeMin) * 60;
    return [
        [
            'key'   => 'pre',
            'kind'  => 'pre',
            'label' => __t('Vor der Vorstellung', 'Before the show'),
            'start' => date('Y-m-d H:i:s', $start - 90 * 60),
            'end'   => date('Y-m-d H:i:s', $start - 30 * 60),
        ],
        [
            'key'   => 'post',
            'kind'  => 'post',
            'label' => __t('Nach der Vorstellung', 'After the show'),
            'start' => date('Y-m-d H:i:s', $ende),
            'end'   => date('Y-m-d H:i:s', $ende + 90 * 60),
        ],
    ];
}

/** Slots by screening id (loads Datum/Uhrzeit; [] if unknown/past). */
function gastro_time_slots_for(int $auffuehrungId): array
{
    if ($auffuehrungId < 1) {
        return [];
    }
    try {
        $stmt = pdo()->prepare('SELECT screening_id, date, screening_time FROM screenings WHERE screening_id = ?');
        $stmt->execute([$auffuehrungId]);
        $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($zeile) ? gastro_reservation_slots($zeile) : [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Validate + persist a table reservation.
 * Returns ['ok'=>bool,'id'=>int,'error'=>string]. The caller passes the
 * SERVER-computed slot (start/end) — client timestamps are never trusted.
 */
function gastro_reservation_create(array $data): array
{
    $name  = trim((string)($data['name'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $phone = trim((string)($data['phone'] ?? ''));
    $party = (int)($data['party'] ?? 0);
    $area  = (string)($data['area'] ?? 'restaurant');
    $kind  = (string)($data['kind'] ?? 'walkin');
    $start = (string)($data['slot_start'] ?? '');
    $end   = (string)($data['slot_end'] ?? '');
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
    if ($party < 1 || $party > 12) {
        return ['ok' => false, 'id' => 0, 'error' => __t('Personenzahl: 1–12.', 'Party size: 1–12.')];
    }
    if (!in_array($area, ['restaurant', 'bar', 'lounge'], true)) {
        return ['ok' => false, 'id' => 0, 'error' => 'invalid area'];
    }
    if (!in_array($kind, ['pre', 'post', 'walkin'], true)) {
        return ['ok' => false, 'id' => 0, 'error' => 'invalid kind'];
    }
    $ts = strtotime($start);
    $te = strtotime($end);
    if ($ts === false || $te === false || $te <= $ts) {
        return ['ok' => false, 'id' => 0, 'error' => __t('Zeitfenster ungültig.', 'Invalid time slot.')];
    }
    $modus = function_exists('record_mode') ? record_mode() : 'prod';
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO table_reservations
                (member_id, guest_name, guest_email, guest_phone, party_size, area,
                 slot_start, slot_end, screening_id, kind, note, record_mode)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            isset($_SESSION['benutzer']['member_id']) ? (int)$_SESSION['benutzer']['member_id'] : null,
            $name,
            $email,
            $phone !== '' ? mb_substr($phone, 0, 40) : null,
            $party,
            $area,
            date('Y-m-d H:i:s', $ts),
            date('Y-m-d H:i:s', $te),
            $schid > 0 ? $schid : null,
            $kind,
            mb_substr(trim((string)($data['note'] ?? '')), 0, 255) ?: null,
            (string)$modus,
        ]);
        $id = (int)pdo()->lastInsertId();
        audit('tischreservierung_angelegt', '#' . $id, $area . ' · ' . $start . ' · ' . $party . ' P.');
        return ['ok' => true, 'id' => $id, 'error' => ''];
    } catch (Throwable $e) {
        error_log('[gastronomy] reservation: ' . $e->getMessage());
        return ['ok' => false, 'id' => 0, 'error' => __t(
            'Reservierung konnte nicht gespeichert werden.',
            'Reservation could not be saved.'
        )];
    }
}