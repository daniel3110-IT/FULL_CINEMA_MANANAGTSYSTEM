<?php

/**
 * Rev. 122 (F-120): unified non-throwing integration contract helpers.
 *
 * Every external integration client/service wrapper MUST return:
 *   ['ok'=>bool, 'data'=>mixed, 'error'=>?string, 'disabled'=>bool]
 * and MUST never throw. When the integration flag is OFF the client returns
 * ['ok'=>false,'data'=>null,'error'=>'Integration disabled','disabled'=>true]
 * immediately, without any network call.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';

/** @return array{ok:bool,data:mixed,error:?string,disabled:bool} */
function integration_result_ok(mixed $data = null): array
{
    return ['ok' => true, 'data' => $data, 'error' => null, 'disabled' => false];
}

/** @return array{ok:bool,data:mixed,error:?string,disabled:bool} */
function integration_result_error(string $error, mixed $data = null): array
{
    return ['ok' => false, 'data' => $data, 'error' => $error, 'disabled' => false];
}

/** F-120 canonical disabled answer (no network call, never throws). */
function integration_result_disabled(): array
{
    return [
        'ok'       => false,
        'data'     => null,
        'error'    => 'Integration disabled',
        'disabled' => true,
    ];
}

/**
 * Normalise a legacy 3-key result into the 4-key contract.
 * @param array<string,mixed> $result
 * @return array{ok:bool,data:mixed,error:?string,disabled:bool}
 */
function integration_result_normalize(array $result, bool $disabled = false): array
{
    return [
        'ok'       => (bool)($result['ok'] ?? false),
        'data'     => $result['data'] ?? null,
        'error'    => array_key_exists('error', $result) ? (string)$result['error'] : null,
        'disabled' => (bool)($result['disabled'] ?? $disabled),
    ];
}

/**
 * Disabled-guard shortcut for client methods:
 *   if ($off = integration_contract_guard('dolibarr')) { return $off; }
 * @return array{ok:bool,data:mixed,error:?string,disabled:bool}|null
 */
function integration_contract_guard(string $name): ?array
{
    if (integration_enabled($name)) {
        return null;
    }
    return integration_result_disabled();
}

/** Does the contract array mark the integration as disabled? */
function integration_result_is_disabled(array $result): bool
{
    return (bool)($result['disabled'] ?? false);
}
