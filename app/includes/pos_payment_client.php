<?php

/**
 * Rev. 61: POS payment gateway client — HTTP/JSON to the dedicated
 * cinemagsys-pos-simulator container (Dev/Test only).
 *
 * Server-side truth: the client only transports the backend's decision;
 * amounts are computed in pos_booking.php. When the pos_sim integration flag
 * is OFF or the container is unreachable, the caller falls back to the local
 * helpers (pos_payment.php) — the core app stays usable.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';
require_once __DIR__ . '/pos_payment.php';

final class PosPaymentClient
{
    private string $baseUrl;
    private int $timeoutMs;

    public function __construct(string $baseUrl, int $timeoutMs = 5000)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeoutMs = max(500, $timeoutMs);
    }

    /** @return array<string,mixed> */
    public function health(): array
    {
        return $this->request('GET', '/health');
    }

    /** @return array<string,mixed> */
    public function authorizeCard(string $transactionId, int $amountCents, string $currency = 'EUR',
                                  string $terminalId = 'TERM-01', ?string $simOutcome = null): array
    {
        return $this->request('POST', '/api/v1/payments/card/authorize', [
            'transaction_id' => $transactionId,
            'idempotency_key' => bin2hex(random_bytes(16)),
            'amount_cents' => max(0, $amountCents),
            'currency' => $currency,
            'terminal_id' => $terminalId,
            'simulated_outcome' => $simOutcome ?? 'auto',
            'delay_ms' => random_int(200, 1500),
        ]);
    }

    /** @return array<string,mixed> */
    public function settleCash(string $transactionId, int $amountDueCents, int $amountTenderedCents,
                               string $registerId = 'KASSE-01', bool $drawerJam = false): array
    {
        return $this->request('POST', '/api/v1/payments/cash/settle', [
            'transaction_id' => $transactionId,
            'idempotency_key' => bin2hex(random_bytes(16)),
            'amount_due_cents' => max(0, $amountDueCents),
            'amount_tendered_cents' => max(0, $amountTenderedCents),
            'register_id' => $registerId,
            'simulate_drawer_jam' => $drawerJam,
        ]);
    }

    /** @return array<string,mixed> */
    public function setPreset(string $preset): array
    {
        return $this->request('POST', '/api/v1/simulator/config', ['preset' => $preset]);
    }

    /** @return array<string,mixed> */
    public function getTransactions(): array
    {
        return $this->request('GET', '/api/v1/simulator/transactions');
    }

    /** @return array<string,mixed> */
    public function reset(): array
    {
        return $this->request('POST', '/api/v1/simulator/reset', []);
    }

    /**
     * @param array<string,mixed>|null $data
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, ?array $data = null): array
    {
        $opts = [
            'http' => [
                'method' => $method,
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'timeout' => $this->timeoutMs / 1000,
                'ignore_errors' => true,
            ],
        ];
        if ($data !== null) {
            $opts['http']['content'] = (string)json_encode($data, JSON_UNESCAPED_UNICODE);
        }
        $kontext = stream_context_create($opts);
        $roh = @file_get_contents($this->baseUrl . $path, false, $kontext);
        if ($roh === false || $roh === '') {
            return ['status' => 'terminal_offline', 'error_message' => 'Simulator unreachable'];
        }
        $antwort = json_decode($roh, true);
        return is_array($antwort) ? $antwort : ['status' => 'unknown', 'raw' => $roh];
    }
}

/**
 * Rev. 61: dispatch payment through the simulator container when enabled
 * (integration flag `pos_sim` + POS_SIM_BASE_URL), else the local helpers.
 *
 * @return array{ok: bool, fehler: ?string, rueckgeld?: float, terminal_ref?: ?string}
 */
function pos_zahlung_gateway(string $art, float $summe, float $gegeben): array
{
    $simUrl = trim((string)getenv('POS_SIM_BASE_URL'));
    if (!integration_enabled('pos_sim') || $simUrl === '') {
        return $art === 'bar' ? pos_zahlung_bar($summe, $gegeben) : pos_zahlung_karte($summe);
    }
    $client = new PosPaymentClient($simUrl, 5000);
    $txId = 'POS-' . date('YmdHis') . '-' . random_int(1000, 9999);
    if ($art === 'bar') {
        $antwort = $client->settleCash($txId, (int)round($summe * 100), (int)round($gegeben * 100));
        $status = (string)($antwort['status'] ?? '');
        if ($status === 'settled') {
            return ['ok' => true, 'fehler' => null, 'rueckgeld' => ((int)($antwort['change_cents'] ?? 0)) / 100];
        }
        if ($status === 'terminal_offline') {
            return pos_zahlung_bar($summe, $gegeben);   // core-first: still usable offline
        }
        return [
            'ok' => false,
            'fehler' => (string)($antwort['error_message'] ?? __t('Barzahlung abgelehnt.', 'Cash payment declined.')),
            'rueckgeld' => 0.0,
        ];
    }
    $antwort = $client->authorizeCard($txId, (int)round($summe * 100));
    $status = (string)($antwort['status'] ?? '');
    if ($status === 'approved') {
        return ['ok' => true, 'fehler' => null, 'terminal_ref' => (string)($antwort['auth_code'] ?? ('SIM-' . date('YmdHis')))];
    }
    if ($status === 'terminal_offline') {
        return pos_zahlung_karte($summe);
    }
    if ($status === 'timeout') {
        return ['ok' => false, 'fehler' => __t('Kartenterminal: Zeitüberschreitung.', 'Card terminal: timeout.'), 'terminal_ref' => null];
    }
    return [
        'ok' => false,
        'fehler' => (string)($antwort['error_message'] ?? __t('Karte abgelehnt.', 'Card declined.')),
        'terminal_ref' => null,
    ];
}
