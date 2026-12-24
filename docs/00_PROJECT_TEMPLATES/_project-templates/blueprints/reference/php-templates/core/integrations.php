<?php

/**
 * __PROJECT_NAME__ - integration switches (target: app/src/integrations.php).
 *
 * 1:1 pattern from AI_CINEHAUS_Cinemasystem kino/includes/integrations.php (Rev. 39):
 * CORE (web + db) always runs; every external integration is optional.
 *
 * Resolution order (first hit wins):
 *   1) JSON file  APP_INTEGRATIONS_FILE  {"version":1,"flags":{"llm":false,...}}
 *   2) env        APP_INTEGRATION_<NAME>=0|1
 *   3) default    false  (safe = core only)
 *
 * Every client starts with:   if ($off = integration_guard('llm')) { return $off; }
 * and therefore makes NO network call while the integration is switched off.
 */

declare(strict_types=1);

/** Known integration names - extend when adding a client. */
const APP_INTEGRATIONS = ['llm', 'mail', 'payment', 'ldap'];

/** @return array<string,bool> */
function integration_flags(): array
{
    static $flags = null;
    if ($flags !== null) {
        return $flags;
    }
    $flags = [];
    $file = (string)(getenv('APP_INTEGRATIONS_FILE') ?: '');
    if ($file !== '' && is_file($file) && is_readable($file)) {
        $json = json_decode((string)file_get_contents($file), true);
        if (is_array($json) && is_array($json['flags'] ?? null)) {
            foreach ($json['flags'] as $name => $value) {
                $flags[strtolower((string)$name)] = (bool)$value;
            }
        }
    }
    return $flags;
}

/** @return array{enabled:bool,source:string} */
function integration_source(string $name): array
{
    $name = strtolower(trim($name));
    $flags = integration_flags();
    if (array_key_exists($name, $flags)) {
        return ['enabled' => $flags[$name], 'source' => 'file'];
    }
    $env = getenv('APP_INTEGRATION_' . strtoupper($name));
    if ($env !== false && $env !== '') {
        return ['enabled' => filter_var($env, FILTER_VALIDATE_BOOL), 'source' => 'env'];
    }
    return ['enabled' => false, 'source' => 'default'];
}

function integration_enabled(string $name): bool
{
    return integration_source($name)['enabled'];
}

/**
 * Uniform guard for all clients: null = go ahead, otherwise the finished error result.
 * @return array{ok:false,data:null,error:string}|null
 */
function integration_guard(string $name): ?array
{
    if (integration_enabled($name)) {
        return null;
    }
    return ['ok' => false, 'data' => null, 'error' => "Integration '" . strtolower($name) . "' is switched off."];
}
