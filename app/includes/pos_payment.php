<?php

/**
 * Rev. 60A (T2.8): POS payment helpers — Bar (change calculation) and Karte
 * (terminal simulation for Dev/Test via dev_and_test/simulations/pos_terminal_state.json).
 * Server-side truth: amounts are validated in PHP; the browser never decides.
 */

declare(strict_types=1);

/** Dev/Test terminal state file (outside app/ — Production never ships it). */
function pos_sim_datei(): string
{
    return dirname(__DIR__, 2) . '/dev_and_test/simulations/pos_terminal_state.json';
}

/**
 * Current simulated outcome for a payment type.
 * Karte: ok | reject | timeout · Bar: ok | reject (default ok when no file exists).
 */
function pos_terminal_zustand(string $art = 'karte'): string
{
    $erlaubt = $art === 'bar' ? ['ok', 'reject'] : ['ok', 'reject', 'timeout'];
    $datei = pos_sim_datei();
    if (!is_file($datei)) {
        return 'ok';
    }
    $roh = @file_get_contents($datei);
    $daten = $roh !== false ? json_decode($roh, true) : null;
    $zustand = is_array($daten) ? (string)($daten[$art] ?? 'ok') : 'ok';
    return in_array($zustand, $erlaubt, true) ? $zustand : 'ok';
}

/**
 * Bar payment: validates the tendered amount and computes the change.
 * @return array{ok: bool, fehler: ?string, rueckgeld: float}
 */
function pos_zahlung_bar(float $summe, float $gegeben): array
{
    // Rev. 60C: Bar simulator outcome — reject simulates "no change in drawer".
    if (pos_terminal_zustand('bar') === 'reject') {
        return [
            'ok' => false,
            'fehler' => __t('Barzahlung abgelehnt (Simulation: kein Wechselgeld).', 'Cash payment declined (simulation: no change available).'),
            'rueckgeld' => 0.0,
        ];
    }
    if ($gegeben < $summe - 0.0001) {
        return [
            'ok' => false,
            'fehler' => __t('Gegebenes Bargeld reicht nicht aus.', 'Cash tendered is not sufficient.'),
            'rueckgeld' => 0.0,
        ];
    }
    return ['ok' => true, 'fehler' => null, 'rueckgeld' => round($gegeben - $summe, 2)];
}

/**
 * Karte payment (terminal simulation in Dev/Test).
 * @return array{ok: bool, fehler: ?string, terminal_ref: ?string}
 */
function pos_zahlung_karte(float $summe, ?string $zustand = null): array
{
    // Rev. 84 (S5c): simulation accounts are always forced onto the simulator
    // path (success only, SIM reference) — never a real terminal outcome.
    if (function_exists('ist_sim_konto') && ist_sim_konto()) {
        $zustand = 'simuliert';
    }
    $zustand = $zustand ?? pos_terminal_zustand();
    if ($zustand === 'reject') {
        return [
            'ok' => false,
            'fehler' => __t('Karte abgelehnt (Terminal-Simulation).', 'Card declined (terminal simulation).'),
            'terminal_ref' => null,
        ];
    }
    if ($zustand === 'timeout') {
        return [
            'ok' => false,
            'fehler' => __t('Kartenterminal: Zeitüberschreitung (Simulation).', 'Card terminal: timeout (simulation).'),
            'terminal_ref' => null,
        ];
    }
    return [
        'ok' => true,
        'fehler' => null,
        'terminal_ref' => 'SIM-' . date('YmdHis') . '-' . random_int(1000, 9999),
    ];
}
