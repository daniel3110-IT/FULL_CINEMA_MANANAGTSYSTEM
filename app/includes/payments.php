<?php

/**
 * Zahlungs-Abstraktion (Rev. 24).
 *
 * Modi:
 *   simulation → POST to the respective Docker simulator (dev_and_test/simulations/*), unified API /api/zahlung
 *   live       → Best-Effort-REST-Anbindung:
 *                  paypal:  Orders v2 (OAuth2 client credentials, create+capture)
 *                  stripe:  PaymentIntents (form-encoded POST with secret key)
 *                  kreditkarte: ALWAYS runs via a gateway (here alias stripe), since no
 *                           direkter Acquirer-Zugriff (PSD2/Compliance).
 * Live-Keys NUR als Env-Variablen (Muster ki_api_key_env):
 *   PAYPAL_CLIENT_ID / PAYPAL_CLIENT_SECRET (+ Base-URL-Konfig)
 *   STRIPE_SECRET_KEY  (Key-Werte nie in DB/Repo!)
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';   // Rev. 39: payment_sim flag (§5.1)

/**
 * Rev. 39 (§5.1/T-206): offline payment ("pay at the box office").
 * Chosen when the payment simulator is OFF via Control Center
 * OR the provider is explicitly 'offline'. The payment is booked as 'offen'
 * the checkout does NOT abort (core-only operation).
 */
function zahlung_offline_modus(string $anbieter): bool
{
    return $anbieter === 'offline'
        || !integration_enabled('payment_sim');
}

/** Shared JSON HTTP POST (timeout 6 s; null on network/format error). Also used by mail.php. */
function zahlung_http_post(string $url, array $payload): ?array
{
    $kontext = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content'       => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'timeout'       => 6,
            'ignore_errors' => true,
        ],
    ]);
    $roh = @file_get_contents($url, false, $kontext);
    if ($roh === false) {
        return null;
    }
    $daten = json_decode($roh, true);
    return is_array($daten) ? $daten : null;
}

/** Simulations-Basis-URL je Anbieter. */
function zahlung_sim_url(string $anbieter): string
{
    // Rev. 52 (B-07): The old default 'http://localhost:8081' pointed at the
    // Web-App selbst. Jetzt anbieterbezogen (8181/8182/8183) + Docker-Awareness
    // (in the container, localhost is the web container).
    // Container-Port (SIM_PORT im Image) != Host-Port (simctl.sh -p 818x:808x).
    $standard = [
        'paypal'      => ['cinehaus-sim-paypal', 8081, 8181],
        'stripe'      => ['cinehaus-sim-stripe', 8082, 8182],
        'kreditkarte' => ['cinehaus-sim-credit_card', 8083, 8183],
    ];
    [$dienst, $cport, $hport] = $standard[$anbieter] ?? ['cinehaus-sim-paypal', 8081, 8181];
    return simulator_basis_url(
        (string)konfiguration('sim_' . $anbieter . '_url', 'http://localhost:' . $hport),
        $dienst,
        $cport,
        'http://localhost:' . $hport
    );
}

/** Create payment row; returns ID. */
function zahlung_zeile_anlegen(int $resId, string $anbieter, string $modus, float $betrag): int
{
    $stmt = pdo()->prepare(
        'INSERT INTO Zahlung (ID_Reservierung, Anbieter, Modus, Betrag, Waehrung, Status)
         VALUES (?, ?, ?, ?, \'EUR\', \'ausstehend\')'
    );
    $stmt->execute([$resId, $anbieter, $modus, $betrag]);
    return (int)pdo()->lastInsertId();
}

/** Zeilen-Status aktualisieren. */
function zahlung_zeile_aktualisieren(int $zahlungId, string $status, ?string $txnId, ?string $grund): void
{
    $stmt = pdo()->prepare(
        'UPDATE Zahlung SET `Status` = ?, `TransaktionId` = ?, `Grund` = ? WHERE `ID_Zahlung` = ?'
    );
    $stmt->execute([$status, $txnId, $grund, $zahlungId]);
}

/** Live: PayPal orders-v2 (best effort; braucht echte Env-Credentials). */
function zahlung_live_paypal(float $betrag, string $waehrung = 'EUR'): array
{
    $clientId     = trim((string)getenv('PAYPAL_CLIENT_ID'));
    $clientSecret = trim((string)getenv('PAYPAL_CLIENT_SECRET'));
    $base         = rtrim(konfiguration('paypal_live_base_url', 'https://api-m.sandbox.paypal.com'), '/');
    if ($clientId === '' || $clientSecret === '') {
        return ['status' => 'fehlgeschlagen',
                'grund' => 'Live-PayPal nicht konfiguriert '
                           . '(Env PAYPAL_CLIENT_ID/_SECRET fehlen)'];
    }
    $tokenRoh = @file_get_contents($base . '/v1/oauth2/token', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\nAuthorization: Basic "
                . base64_encode($clientId . ':' . $clientSecret) . "\r\n",
            'content' => 'grant_type=client_credentials',
            'timeout' => 6, 'ignore_errors' => true,
        ],
    ]));
    $token = is_string($tokenRoh) ? (json_decode($tokenRoh, true)['access_token'] ?? null) : null;
    if (!is_string($token) || $token === '') {
        return ['status' => 'fehlgeschlagen', 'grund' => 'PayPal-OAuth fehlgeschlagen'];
    }
    $orderRoh = @file_get_contents($base . '/v2/checkout/orders', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\nAuthorization: Bearer $token\r\n",
            'content' => json_encode([
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'amount' => ['currency_code' => $waehrung,
                                 'value' => number_format($betrag, 2, '.', '')],
                ]],
            ]),
            'timeout' => 6, 'ignore_errors' => true,
        ],
    ]));
    $order   = is_string($orderRoh) ? json_decode($orderRoh, true) : null;
    $orderId = is_array($order) ? (string)($order['id'] ?? '') : '';
    if ($orderId === '') {
        return ['status' => 'fehlgeschlagen', 'grund' => 'PayPal-Order konnte nicht erstellt werden'];
    }
    // Immediate capture (in the real flow the buyer-approve redirect precedes it).
    $capRoh = @file_get_contents($base . "/v2/checkout/orders/$orderId/capture", false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\nAuthorization: Bearer $token\r\n",
            'content' => '{}',
            'timeout' => 6, 'ignore_errors' => true,
        ],
    ]));
    $cap    = is_string($capRoh) ? json_decode($capRoh, true) : null;
    $erlegt = is_array($cap) && ($cap['status'] ?? '') === 'COMPLETED';
    return [
        'status'         => $erlegt ? 'bestätigt' : 'fehlgeschlagen',
        'transaktion_id' => $orderId,
        'grund'          => $erlegt ? null : 'PayPal-Capture offen/abgelehnt',
    ];
}

/** Live: Stripe PaymentIntent (best effort; braucht STRIPE_SECRET_KEY in Env). */
function zahlung_live_stripe(float $betrag, string $währung = 'EUR'): array
{
    $key = trim((string)getenv('STRIPE_SECRET_KEY'));
    if ($key === '') {
        return ['status' => 'fehlgeschlagen',
                'grund' => 'Live-Stripe nicht konfiguriert '
                           . '(Env STRIPE_SECRET_KEY fehlt)'];
    }
    $felder = http_build_query([
        'amount'   => (int)round($betrag * 100),
        'currency' => strtolower($währung),
        'automatic_payment_methods[enabled]' => 'true',
    ]);
    $roh = @file_get_contents('https://api.stripe.com/v1/payment_intents', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Authorization: Bearer $key\r\nContent-Type: application/x-www-form-urlencoded\r\n",
            'content' => $felder,
            'timeout' => 6, 'ignore_errors' => true,
        ],
    ]));
    $antwort = is_string($roh) ? json_decode($roh, true) : null;
    if (!is_array($antwort) || empty($antwort['id'])) {
        return ['status' => 'fehlgeschlagen',
                'grund' => (string)($antwort['error']['message'] ?? 'Stripe-Antwort ungültig')];
    }
    $statusMap = ['succeeded' => 'bestätigt', 'requires_capture' => 'bestätigt',
                  'requires_payment_method' => 'fehlgeschlagen', 'canceled' => 'fehlgeschlagen'];
    return [
        'status'         => $statusMap[$antwort['status'] ?? ''] ?? 'ausstehend',
        'transaktion_id' => (string)$antwort['id'],
        'grund'          => null,
    ];
}

/**
 * Execute payment for a reservation (write access to the Zahlung table).
 * With provider 'keine' it ends without a provider run (legacy behaviour as before).
 *
 * @return array{id:int, status:string, transaktion_id:?string, grund:?string, uebersprungen:bool}
 */
function zahlung_ausfuehren(int $resId, float $betrag): array
{
    $anbieter = konfiguration('zahlung_anbieter', 'keine');
    $modus    = konfiguration('zahlung_modus', 'simulation') === 'live' ? 'live' : 'simulation';

    // Rev. 39 (§5.1/T-206): Offline-Zahlung im Core-only-Betrieb.
    if (zahlung_offline_modus($anbieter)) {
        $zahlungId = zahlung_zeile_anlegen($resId, 'offline', 'simulation', $betrag);
        zahlung_zeile_aktualisieren(
            $zahlungId,
            'offen',
            null,
            'Zahlung an der Kinokasse (kein Online-Provider aktiv)'
        );
        if (function_exists('audit')) {
            audit('zahlung_offline', 'Zahlung#' . $zahlungId, 'offline → offen');
        }
        return ['id' => $zahlungId, 'status' => 'offen', 'transaktion_id' => null,
                'grund' => 'Zahlung an der Kinokasse', 'uebersprungen' => false];
    }
    if (!in_array($anbieter, ['paypal', 'stripe', 'kreditkarte'], true)) {
        return ['id' => 0, 'status' => 'uebersprungen', 'transaktion_id' => null,
                'grund' => null, 'uebersprungen' => true];
    }
    $zahlungId = zahlung_zeile_anlegen($resId, $anbieter, $modus, $betrag);
    try {
        if ($modus === 'simulation') {
            // Credit card uses its own card simulator; otherwise the provider simulator.
            $ziel    = zahlung_sim_url($anbieter === 'kreditkarte' ? 'kreditkarte' : $anbieter);
            $antwort = zahlung_http_post($ziel . '/api/zahlung', [
                'betrag' => $betrag, 'waehrung' => 'EUR', 'anbieter' => $anbieter,
            ]);
            if ($antwort === null) {
                $ergebnis = ['status' => 'fehlgeschlagen', 'transaktion_id' => null,
                             'grund' => 'Simulator nicht erreichbar (' . $ziel . ')'];
            } else {
                $ergebnis = [
                    'status'         => (string)($antwort['status'] ?? 'fehlgeschlagen'),
                    'transaktion_id' => $antwort['transaktion_id'] ?? null,
                    'grund'          => $antwort['grund'] ?? null,
                ];
            }
        } elseif ($anbieter === 'paypal') {
            $ergebnis = zahlung_live_paypal($betrag);
        } else {
            // stripe AND kreditkarte (gateway-side) run via the Stripe live adapter.
            $ergebnis = zahlung_live_stripe($betrag);
        }
        $status = in_array(
            $ergebnis['status'],
            ['bestätigt', 'fehlgeschlagen', 'ausstehend', 'erstattet'],
            true
        )
            ? (string)$ergebnis['status'] : 'fehlgeschlagen';
        zahlung_zeile_aktualisieren(
            $zahlungId,
            $status,
            $ergebnis['transaktion_id'] ?? null,
            $ergebnis['grund'] ?? null
        );
        if (function_exists('audit')) {
            audit('zahlung_rev24', 'Zahlung#' . $zahlungId, $anbieter . '/' . $modus . ' → ' . $status);
        }
        return ['id' => $zahlungId, 'status' => $status,
                'transaktion_id' => $ergebnis['transaktion_id'] ?? null,
                'grund' => $ergebnis['grund'] ?? null, 'uebersprungen' => false];
    } catch (Throwable $t) {
        zahlung_zeile_aktualisieren($zahlungId, 'fehlgeschlagen', null, mb_substr($t->getMessage(), 0, 250));
        return ['id' => $zahlungId, 'status' => 'fehlgeschlagen', 'transaktion_id' => null,
                'grund' => $t->getMessage(), 'uebersprungen' => false];
    }
}
