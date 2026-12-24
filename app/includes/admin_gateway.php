<?php

/**
 * Rev. 83 (S15): admin/POS data provider — POS showtime datasource on the
 * data gateway (strangler pattern, ADR-Rev83-01).
 *
 * direct  → pos_showtimes_filme() locally (unchanged datasource helper).
 * service → core-api internal REST (internal/v1/pos/showtimes?datum=…).
 * NEVER throws; degrades to an empty programme list on gateway failure.
 */

declare(strict_types=1);

require_once __DIR__ . '/data_gateway.php';
require_once __DIR__ . '/pos_showtimes.php';

/** POS movie cards incl. live occupancy for one date filter (heute|morgen|alle|YYYY-MM-DD). */
function pos_showtimes_gateway(string $datum): array
{
    if (gateway_aktiv()) {
        $r = gateway_request('GET', 'internal/v1/pos/showtimes?datum=' . rawurlencode($datum));
        if ($r['ok'] && is_array($r['data'])) {
            return $r['data'];
        }
        return ['datum' => pos_datum_normalisieren($datum), 'filme' => []];
    }
    return pos_showtimes_filme($datum);
}
