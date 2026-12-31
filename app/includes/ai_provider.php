<?php

/**
 * KI provider presets, registry and configuration helpers.
 * (extracted from includes/ai.php – Phase II S3-005 split; the facade
 * ai.php requires both parts).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/secrets.php';
/** Provider presets for the dropdown in admin_ki: [label, endpoint].
 *  Rev. 48: Pure selection aid – the form defaults to "Custom"
 *  preselected; endpoint and model are NOT preset. */
function ki_provider_voreinstellungen(): array
{
    return [
        'ollama'            => ['Ollama',             'http://localhost:11434/v1'],
        'lmstudio'          => ['LM Studio',          'http://localhost:1234/v1'],
        'llamacpp'          => ['llama.cpp (server)', 'http://localhost:8080/v1'],
        'vllm'              => ['vLLM',               'http://localhost:8000/v1'],
        'cloud_openai'      => ['OpenAI (Cloud)',     'https://api.openai.com/v1'],
        'benutzerdefiniert' => ['Benutzerdefiniert',  ''],
    ];
}

/**
 * Rev. 35: Provider types for the admin panel form:
 * lokal = instance on the host/dev system (Docker: host.docker.internal),
 * extern = Server im Netzwerk, cloud = Cloud-Dienst (mit API-Key).
 */
function ki_provider_typen(): array
{
    return [
        'lokal'  => 'Lokal (Host/Dev-System, z. B. host.docker.internal)',
        'extern' => 'Extern (Server im Netzwerk)',
        'cloud'  => 'Cloud-Dienst (inkl. API-Key)',
    ];
}

/**
 * Rev. 45: Docker-aware endpoint normalisation.
 * Rev. 48: `ki_provider_default_endpoint()` entfernt – es gibt KEINE
 * endpoint presets anymore; the operator enters provider/endpoint themselves.
 * Rev. 100: OpenAI-compatible runtimes (LM Studio, Ollama, llama.cpp, vLLM)
 * serve /chat/completions, /models and /embeddings ONLY under the /v1 prefix.
 * An endpoint entered without a path (e.g. http://192.168.178.71:1234) is
 * normalised to .../v1 automatically, so the runtime stops logging
 * "Unexpected endpoint or method" for /chat/completions and /models.
 *
 * Inside the web container, `localhost` / `127.0.0.1` / `0.0.0.0` resolve to
 * the container itself — NOT to the host where Ollama (:11434), LM Studio
 * (:1234), llama.cpp (:8080) or vLLM (:8000) usually run. The compose stack
 * maps the host as `host.docker.internal`, so rewrite loopback hostnames to
 * that gateway. Private LAN IPs (192.168.x.x, 10.x.x.x, 172.16-31.x.x) and an
 * already-correct `host.docker.internal` stay untouched.
 */
function ki_normalize_endpoint(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return $url;
    }
    // Rev. 100: append /v1 when no path is given (bare host:port endpoint).
    $teile = parse_url($url);
    if (is_array($teile)) {
        $pfad = trim((string)($teile['path'] ?? ''), '/');
        if ($pfad === '') {
            $url = rtrim($url, '/') . '/v1';
        }
    }
    // Only rewrite loopback hostnames when actually running inside a container.
    $inContainer = is_file('/.dockerenv') || getenv('CINEHAUS_INTEGRATIONS_FILE') !== false;
    if (!$inContainer) {
        return $url;
    }
    return preg_replace(
        '#^(https?://)(localhost|127\.0\.0\.1|0\.0\.0\.0)(:\d+)?(/|$)#i',
        '$1host.docker.internal$3$4',
        $url
    ) ?? $url;
}

/** Central AI configuration value (table Konfiguration). */
function ki_config(string $schluessel, string $default = ''): string
{
    return konfiguration($schluessel, $default);
}

/**
 * Rev. 45 (G8-06 / G6-09): mock provider for tests without a real model.
 * Active via env `KINO_KI_MOCK=1` or configuration `ai_mock` = '1'.
 * Returns deterministic answers/embeddings and writes normally to KiLog.
 */
function ki_mock_aktiv(): bool
{
    if (getenv('KINO_KI_MOCK') === '1') {
        return true;
    }
    return ki_config('ai_mock', '0') === '1';
}

/**
 * Rev. 45 (G6-01): provider registry – ONE place for chat, embedding and image providers.
 *
 * Source is the configuration `ai_provider` (JSON):
 *   { "chat": [...], "embeddings": [...], "image": [...] }
 * Jeder Eintrag: { "name": "...", "typ": "lokal|extern|cloud", "url": "...", "modell": "..." }
 *
 * If the key is missing (or the JSON is invalid), the registry is built from the
 * existing individual keys (backward compatibility):
 *   chat       ← ki_endpoint + ki_modell
 *   embeddings ← ki_endpoint + ki_embedding_modell
 *   image      ← comfyui_url + comfyui_provider
 *
 * @return array{chat:list<array<string,string>>,embeddings:list<array<string,string>>,
 *               image:list<array<string,string>>,quelle:string}
 */
function ki_provider_registry(): array
{
    static $registry = null;
    if ($registry !== null) {
        return $registry;
    }

    $roh = trim(ki_config('ai_provider', ''));
    $json = $roh !== '' ? json_decode($roh, true) : null;
    if (is_array($json)) {
        $registry = [
            'chat'       => is_array($json['chat'] ?? null) ? $json['chat'] : [],
            'embeddings' => is_array($json['embeddings'] ?? null) ? $json['embeddings'] : [],
            'image'      => is_array($json['image'] ?? null) ? $json['image'] : [],
            'quelle'     => 'ai_provider',
        ];
        return $registry;
    }

    // Fallback: registry from the previous individual keys (ki_* / comfyui_*).
    $kiUrl     = trim(ki_config('ki_endpoint', ''));
    $kiModell  = trim(ki_config('ki_modell', ''));
    $embModell = trim(ki_config('ki_embedding_modell', ''));
    $imgUrl    = trim(ki_config('comfyui_url', ''));

    $chat = $kiUrl !== ''
        ? [['name' => 'ki_endpoint', 'typ' => 'extern', 'url' => $kiUrl, 'modell' => $kiModell]]
        : [];
    $embeddings = ($kiUrl !== '' && $embModell !== '')
        ? [['name' => 'ki_endpoint', 'typ' => 'extern', 'url' => $kiUrl, 'modell' => $embModell]]
        : [];
    $image = $imgUrl !== ''
        ? [['name' => ki_config('comfyui_provider', 'auto'), 'typ' => 'lokal', 'url' => $imgUrl, 'modell' => '']]
        : [];

    $registry = [
        'chat'       => $chat,
        'embeddings' => $embeddings,
        'image'      => $image,
        'quelle'     => 'ki_* / comfyui_* (Fallback)',
    ];
    return $registry;
}

/** Globaler Schalter / Not-Aus. Rev. 11: Default AKTIV (Kundenauftrag) –
 *  Disabled deliberately via Admin interface → AI (kill switch remains available). */
function ki_aktiv(): bool
{
    return ki_config('ki_aktiv', '1') === '1';
}

