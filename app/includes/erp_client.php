<?php

/**
 * Shared ERP REST client contract (Rev. 71, Slice S10).
 *
 * Providers: Dolibarr (`erp_dolibarr`) and Invoice Ninja (`erp_invoiceninja`).
 * Inkvoice is intentionally NOT part of the stack (client decision, Rev. 71).
 * Contract: every function returns ['ok'=>bool,'data'=>mixed,'error'=>string]
 * and never throws (AGENT.md §6.4). Flags resolve file → env → OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';

/** Flag key for a provider name ('' when unknown). */
function erp_provider_flag(string $provider): string
{
    return match ($provider) {
        'dolibarr'     => 'erp_dolibarr',
        'invoiceninja' => 'erp_invoiceninja',
        default        => '',
    };
}

/** Base URL for a provider when its integration flag is ON (else ''). */
function erp_provider_base(string $provider): string
{
    $flag = erp_provider_flag($provider);
    if ($flag === '' || !integration_enabled($flag)) {
        return '';
    }
    return match ($provider) {
        'dolibarr'     => 'http://dolibarr:80',
        'invoiceninja' => 'http://invoice-ninja:9000',
        default        => '',
    };
}

/**
 * Auth headers per provider (Rev. 83 S17). Returns null when the provider is
 * known but its API key env is missing (fail-closed — never a keyless call).
 * @return list<string>|null
 */
function erp_provider_auth_headers(string $provider): ?array
{
    if ($provider === 'dolibarr') {
        $key = trim((string)(getenv('DOLIBARR_API_KEY') ?: ''));
        return $key !== '' ? ['DOLAPIKEY: ' . $key] : null;
    }
    if ($provider === 'invoiceninja') {
        $tok = trim((string)(getenv('INVOICE_NINJA_API_TOKEN') ?: ''));
        return $tok !== ''
            ? ['X-API-' . 'TOKEN: ' . $tok, 'X-Requested-With: XMLHttpRequest']
            : null;
    }
    return [];
}

/**
 * One ERP request — the only HTTP entry point (never throws).
 *
 * @param array<string,mixed> $payload
 * @return array{ok:bool,data:mixed,error:string}
 */
function erp_client_request(string $provider, string $method, string $path,
                            array $payload = [], int $timeout = 3): array
{
    $base = erp_provider_base($provider);
    if ($base === '') {
        // Rev. 122 (F-120): 4-key contract — disabled=true when the flag is OFF.
        $flag = erp_provider_flag($provider);
        $off = $flag !== '' && !integration_enabled($flag);
        return ['ok' => false, 'data' => null,
                'error' => "ERP provider '" . $provider . "' is switched off.",
                'disabled' => $off];
    }
    // Rev. 83 (S17): real provider auth — Dolibarr needs the DOLAPIKEY header
    // (Home > Setup > API/Web services), Invoice Ninja the X-API-TOKEN header.
    $authHeaders = erp_provider_auth_headers($provider);
    if ($authHeaders === null) {
        return ['ok' => false, 'data' => null,
                'error' => "API key for ERP provider '" . $provider . "' is not configured.",
                'disabled' => false];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'data' => null, 'error' => 'curl unavailable', 'disabled' => false];
    }
    $ch = curl_init($base . $path);
    if ($ch === false) {
        return ['ok' => false, 'data' => null, 'error' => 'curl init failed', 'disabled' => false];
    }
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => $timeout,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => array_merge(
            ['Content-Type: application/json', 'Accept: application/json'],
            $authHeaders
        ),
    ];
    if (strtoupper($method) !== 'GET') {
        $opts[CURLOPT_POSTFIELDS] = (string)json_encode($payload);
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($body === false) {
        return ['ok' => false, 'data' => null, 'error' => (string)curl_error($ch),
                'disabled' => false];
    }
    return [
        'ok'       => $code >= 200 && $code < 300,
        'data'     => json_decode((string)$body, true),
        'error'    => $code >= 200 && $code < 300 ? '' : ('HTTP ' . $code),
        'disabled' => false,
    ];
}
