<?php

/**
 * Rev. 115: simulator container health status — extracted from
 * controllers/admin_system.php and cached (60 s TTL) so the admin_system page
 * no longer blocks on five live network probes per render.
 */

declare(strict_types=1);

/** Probe a simulator base URL (short timeout); any HTTP response = online. */
function system_simulator_ping(string $url): array
{
    $ergebnis = ['url' => $url, 'status' => 'unbekannt', 'http' => 0, 'ms' => 0.0];
    if (trim($url) === '' || !function_exists('curl_init')) {
        return $ergebnis;
    }
    $start = microtime(true);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $roh = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $ergebnis['ms'] = round((microtime(true) - $start) * 1000, 1);
    $ergebnis['http'] = $code;
    $ergebnis['status'] = ($roh !== false && $code > 0) ? 'online' : 'offline';
    return $ergebnis;
}

/**
 * Status of all configured simulation services/containers.
 * Rev. 115: results cached in the session for 60 seconds.
 * @return list<array{name:string,detail:string,url:string,status:string,http:int,ms:float}>
 */
function system_simulatoren_status(): array
{
    $cacheKey = 'system_simulatoren_status';
    $cached = $_SESSION[$cacheKey] ?? null;
    if (is_array($cached) && (time() - (int)($cached['ts'] ?? 0)) <= 60) {
        return (array)($cached['rows'] ?? []);
    }

    require_once __DIR__ . '/payments.php';   // zahlung_sim_url() + integrations
    $zeilen = [];

    // POS payment simulator container (simulations/services/pos_payment_simulator, --profile sim)
    $posUrl = simulator_basis_url(
        trim((string)(getenv('POS_SIM_BASE_URL') ?: 'http://127.0.0.1:9090')),
        'cinehaus-pos-simulator',
        9090,
        'http://127.0.0.1:9090'
    );
    $zeilen[] = ['name' => __t(
        'Zahlungssimulator-Container — Test & Status',
        'Payment simulator container — test & status'
    ), 'detail' => __t(
        'POS-Kartenzahlung (simulations/services/pos_payment_simulator)',
        'POS card payment (simulations/services/pos_payment_simulator)'
    )] + system_simulator_ping($posUrl);

    // Payment provider simulators (mode "simulation")
    foreach (['paypal' => 'PayPal', 'stripe' => 'Stripe', 'kreditkarte' => 'Kreditkarte'] as $key => $label) {
        $zeilen[] = ['name' => __t(
            'Bezahlung – Zahlungsanbieter ' . $label . ' · Simulation',
            'Payment – provider ' . $label . ' · simulation'
        ), 'detail' => __t(
            'Zahlungs-Simulator (/api/zahlung)',
            'payment simulator (/api/zahlung)'
        )] + system_simulator_ping(zahlung_sim_url($key));
    }

    // E-mail dispatch simulation
    $mailUrl = simulator_basis_url(
        (string)konfiguration('mail_sim_url', 'http://localhost:8184'),
        'cinehaus-sim-mail',
        8084,
        'http://localhost:8184'
    );
    $zeilen[] = ['name' => __t(
        'E-Mail-Versand Simulation',
        'E-mail dispatch simulation'
    ), 'detail' => __t(
        'Mail-Simulator (/api/send)',
        'mail simulator (/api/send)'
    )] + system_simulator_ping($mailUrl);

    $_SESSION[$cacheKey] = ['ts' => time(), 'rows' => $zeilen];
    return $zeilen;
}
