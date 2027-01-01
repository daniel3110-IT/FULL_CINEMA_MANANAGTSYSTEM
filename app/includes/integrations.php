<?php

/**
 * Integration switch resolution (Rev. 39, AUDIT_FIX_PLAN §5.2).
 *
 * CORE = Apache + PHP + MariaDB. The core ALWAYS runs – every external
 * Integration (LDAP, Nextcloud, Zahlungs-/Mail-Simulator, LLM)
 * is optional and centrally enabled/disabled here.
 *
 * Resolution order (first hit wins):
 *   1) dev_and_test/docker_containers/integrations.json – vom Control Center VOR
 *      `compose up` geschrieben, im Web-Container read-only gemountet
 *      (Rev. 46: symlink removal – legacy path dev_and_test/docker_containers only as fallback).
 *   2) Env variable CINEHAUS_INTEGRATION_<NAME>=0|1 – for production/LAMP
 *      without GUI (no proxy, no Docker access needed).
 *   3) Default: false (safe = core only).
 *
 * Additionally the webapp AND-combines the admin DB switch (e.g.
 * `nextcloud_aktiv`): both must be on.
 *
 * All clients return the standard form on "off"
 * ['ok'=>false,'data'=>null,'error'=>"Integration 'x' is switched off."]
 * and make NO network call.
 */

declare(strict_types=1);

/**
 * Flag-Datei einmalig laden (statisch gecacht, pro Request).
 * @return array<string,bool>
 */
function integration_flags(): array
{
    static $flags = null;
    if ($flags !== null) {
        return $flags;
    }
    $flags = [];
    $file = trim((string)(getenv('CINEHAUS_INTEGRATIONS_FILE') ?: ''));
    if ($file === '') {
        // Fallback for host LAMP installations without a compose mount.
        // Rev. 46: kanonischer Pfad zuerst (dev_and_test/), Legacy als Fallback.
        $kandidaten = [
            __DIR__ . '/../../dev_and_test/docker_containers/integrations.json',
            __DIR__ . '/../../docker/dev/integrations.json',
        ];
        foreach ($kandidaten as $kandidat) {
            if (is_file($kandidat)) {
                $file = $kandidat;
                break;
            }
        }
    }
    if ($file !== '' && is_file($file) && is_readable($file)) {
        $roh = (string)file_get_contents($file);
        $json = json_decode($roh, true);
        if (is_array($json) && is_array($json['flags'] ?? null)) {
            foreach ($json['flags'] as $name => $wert) {
                $flags[(string)$name] = (bool)$wert;
            }
        }
    }
    return $flags;
}

/**
 * Is integration 'name' enabled?
 * Namen (klein, snake_case): ldap, nextcloud, payment_sim, mail_sim,
 * llm, office, talk.
 */
function integration_enabled(string $name): bool
{
    $name = strtolower(trim($name));
    $flags = integration_flags();
    if (array_key_exists($name, $flags)) {
        return $flags[$name];
    }
    $env = getenv('CINEHAUS_INTEGRATION_' . strtoupper($name));
    if ($env !== false && $env !== '') {
        return filter_var($env, FILTER_VALIDATE_BOOL);
    }
    return false;   // sicherer Default: Core only
}

/**
 * Unified guard for all external clients:
 * null = Integration aktiv, sonst fertige Fehlerantwort.
 *
 * Nutzung am Methodenanfang:
 *   if ($off = integration_guard('ldap')) { return $off; }
 *
 * Rev. 122 (F-120): the guard result now carries the 4-key contract
 * ['ok'=>false,'data'=>null,'error'=>...,'disabled'=>true].
 *
 * @return array{ok:bool,data:mixed,error:string,disabled:bool}|null
 */
function integration_guard(string $name): ?array
{
    if (integration_enabled($name)) {
        return null;
    }
    return [
        'ok'       => false,
        'data'     => null,
        'error'    => "Integration '" . strtolower($name) . "' is switched off.",
        'disabled' => true,
    ];
}

/**
 * Where does the current flag value come from? For admin pages and diagnostics.
 * @return array{enabled:bool,source:string}
 */
function integration_source(string $name): array
{
    $name = strtolower(trim($name));
    $flags = integration_flags();
    if (array_key_exists($name, $flags)) {
        return ['enabled' => $flags[$name], 'source' => 'integrations.json'];
    }
    $env = getenv('CINEHAUS_INTEGRATION_' . strtoupper($name));
    if ($env !== false && $env !== '') {
        return ['enabled' => filter_var($env, FILTER_VALIDATE_BOOL), 'source' => 'env'];
    }
    return ['enabled' => false, 'source' => 'default'];
}

/**
 * Basis-URL eines Simulators (Rev. 52, B-07).
 *
 * In the Docker dev stack (CINEHAUS_ENV=docker-dev), "localhost" is the
 * web container itself – but the simulators run as separate containers in the
 * cinemagsys_integration network. Configured localhost/127.0.0.1 bases are
 * therefore rewritten to the service name; for host LAMP it stays
 * konfigurierte Wert unveraendert.
 */
function simulator_basis_url(string $wert, string $dienst, int $containerPort, string $fallback): string
{
    $wert = rtrim(trim($wert), '/');
    if ($wert === '') {
        $wert = $fallback;
    }
    if (getenv('CINEHAUS_ENV') === 'docker-dev'
        && preg_match('~^https?://(localhost|127\.0\.0\.1)(:\d+)?$~i', $wert) === 1
    ) {
        return 'http://' . $dienst . ':' . $containerPort;
    }
    return $wert;
}
