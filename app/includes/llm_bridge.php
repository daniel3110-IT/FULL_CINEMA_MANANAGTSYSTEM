<?php

/**
 * LLM Bridge – flexible provider abstraction for the CINEHAUS AI concierge.
 *
 * Extends the existing includes/ai.php runtime support with an automatic
 * provider chain and Docker-aware host resolution:
 *
 *   Priority (first reachable wins):
 *   1. KINO_LLM_BASE_URL env override (explicit endpoint, e.g. cloud or custom)
 *   2. LM Studio  – http://host.docker.internal:1234/v1 (container) or
 *                   http://127.0.0.1:1234/v1 / http://172.17.0.1:1234/v1 (host LAMP)
 *   3. Ollama     – http://host.docker.internal:11434/v1 / 127.0.0.1:11434/v1
 *   4. Cloud      – OPENAI_API_KEY present (OpenAI-compatible endpoint)
 *
 * Manual override: KINO_LLM_PROVIDER=lmstudio|ollama|openai|none (see
 * dev_and_test/docker_containers/.env.example). Secrets stay in env vars only – the DB config
 * table may store endpoint NAMES, never keys.
 *
 * Requires the curl extension; on failure every method returns a structured
 * error instead of throwing, so callers can degrade gracefully.
 */

declare(strict_types=1);

// Rev. 45 (G6-04): Konsolidierung – ai.php liefert ki_config(), ki_log(), ki_mock_aktiv().
require_once __DIR__ . '/ai.php';

final class LlmBridge
{
    public const PROVIDER_LMSTUDIO = 'lmstudio';
    public const PROVIDER_OLLAMA   = 'ollama';
    public const PROVIDER_OPENAI   = 'openai';
    public const PROVIDER_NONE     = 'none';

    /** @var list<array{provider:string,base_url:string}> */
    private array $chain = [];
    private int $timeout;
    private string $model;

    /** Short-lived health cache (perf: avoids probing 5+ URLs per request). */
    private const HEALTH_TTL_SECONDS = 30;
    /** @var array{result:array,at:float}|null */
    private static ?array $healthCache = null;

    public function __construct()
    {
        $this->timeout = (int)(getenv('KINO_LLM_TIMEOUT') ?: '60');
        // Rev. 45 (G6-04): model name from configuration (Admin interface → AI), env as fallback.
        // Rev. 48: DB-first (admin panel beats env); NO default model name preset anymore.
        $envModell = (string)(getenv('KINO_LLM_MODEL') ?: '');
        $dbModell  = function_exists('ki_config') ? trim(ki_config('ki_modell', '')) : '';
        $this->model   = $dbModell !== '' ? $dbModell : $envModell;
        $this->chain   = $this->buildChain();
    }

    /** Build the ordered provider candidate list from env configuration. */
    private function buildChain(): array
    {
        $provider = strtolower(trim((string)(getenv('KINO_LLM_PROVIDER') ?: 'auto')));
        $explicit = rtrim(trim((string)(getenv('KINO_LLM_BASE_URL') ?: '')), '/');

        if ($provider === self::PROVIDER_NONE) {
            return [];
        }
        // Rev. 35: admin-panel configuration wins (DB-first, .env fallback).
        // When an endpoint is stored in `Konfiguration` (Admin-Interface → KI), it
        // becomes the FIRST chain candidate; the env chain stays as fallback.
        $chain = [];
        if (function_exists('ki_config')) {
            try {
                $dbEndpoint = rtrim(trim((string)ki_config('ki_endpoint')), '/');
            } catch (Throwable) {
                $dbEndpoint = ''; // DB not ready → env chain only, never crash
            }
            if ($dbEndpoint !== '') {
                // Rev. 45: normalise localhost -> host.docker.internal when in Docker
                // (defined in ai.php; guarded in case this file is used standalone).
                if (function_exists('ki_normalize_endpoint')) {
                    $dbEndpoint = ki_normalize_endpoint($dbEndpoint);
                }
                $chain[] = ['provider' => 'admin-panel', 'base_url' => $dbEndpoint];
            }
        }
        if ($provider !== 'auto' && $explicit !== '') {
            $chain[] = ['provider' => $provider, 'base_url' => $explicit];
            return $chain;
        }
        // 'auto' or explicit provider without base URL: full fallback chain.
        if ($explicit !== '') {
            $chain[] = ['provider' => $provider !== 'auto' ? $provider : 'custom', 'base_url' => $explicit];
        }
        // LM Studio: Docker bridge name first, then host loopback / docker0.
        foreach (
            [
            'http://host.docker.internal:1234/v1',
            'http://127.0.0.1:1234/v1',
            'http://172.17.0.1:1234/v1',
            ] as $url
        ) {
            $chain[] = ['provider' => self::PROVIDER_LMSTUDIO, 'base_url' => $url];
        }
        // Ollama (OpenAI-compatible endpoint on :11434/v1).
        foreach (
            [
            'http://host.docker.internal:11434/v1',
            'http://127.0.0.1:11434/v1',
            ] as $url
        ) {
            $chain[] = ['provider' => self::PROVIDER_OLLAMA, 'base_url' => $url];
        }
        // Cloud fallback only when a key exists in the environment.
        if (trim((string)(getenv('OPENAI_API_KEY') ?: '')) !== '') {
            $chain[] = [
                'provider' => self::PROVIDER_OPENAI,
                'base_url' => rtrim((string)(getenv('OPENAI_BASE_URL') ?: 'https://api.openai.com/v1'), '/'),
            ];
        }
        return $chain;
    }

    /** @return array{provider:string,base_url:string}|null */
    public function resolve(): ?array
    {
        return $this->chain[0] ?? null;
    }

    /** Cheap reachability probe for connection-test UIs (admin panel, GUI).
     *  @return array{ok:bool,provider:string,base_url:string,latency_ms:int,detail:string}
     */
    public function health(): array
    {
        if (function_exists('ki_mock_aktiv') && ki_mock_aktiv()) {
            return ['ok' => true, 'provider' => 'mock', 'base_url' => 'mock://', 'latency_ms' => 0,
                    'detail' => 'mock active'];
        }
        // Serve from cache while fresh (connection-test UIs poll frequently).
        if (
            self::$healthCache !== null
            && (microtime(true) - self::$healthCache['at']) < self::HEALTH_TTL_SECONDS
        ) {
            return self::$healthCache['result'];
        }
        // Rev. 45 (G9-03): cross-request cache (file, TTL 30 s) – the health status
        // is not re-probed on every page render.
        $cacheDatei = sys_get_temp_dir() . '/cinehaus_llm_health_' . md5(json_encode($this->chain)) . '.json';
        if (is_file($cacheDatei)) {
            $roh = @file_get_contents($cacheDatei);
            $daten = is_string($roh) ? json_decode($roh, true) : null;
            if (
                is_array($daten) && isset($daten['at'], $daten['result']) && is_array($daten['result'])
                && (microtime(true) - (float)$daten['at']) < self::HEALTH_TTL_SECONDS
            ) {
                return $daten['result'];
            }
        }
        $result = $this->probeChain();
        self::$healthCache = ['result' => $result, 'at' => microtime(true)];
        @file_put_contents($cacheDatei, json_encode(['at' => microtime(true), 'result' => $result]));
        return $result;
    }

    /** Probe every chain candidate once (internal, uncached). */
    private function probeChain(): array
    {
        foreach ($this->chain as $candidate) {
            $start = hrtime(true);
            $code  = $this->httpStatus($candidate['base_url'] . '/models');
            $latency = (int)((hrtime(true) - $start) / 1_000_000);
            if ($code === 200) {
                return [
                    'ok' => true,
                    'provider' => $candidate['provider'],
                    'base_url' => $candidate['base_url'],
                    'latency_ms' => $latency,
                    'detail' => 'reachable',
                ];
            }
        }
        return [
            'ok' => false,
            'provider' => self::PROVIDER_NONE,
            'base_url' => '',
            'latency_ms' => 0,
            'detail' => 'no LLM provider reachable (LM Studio :1234, Ollama :11434, cloud)',
        ];
    }

    /**
     * Chat completion with fallback across the whole provider chain.
     *
     * @param list<array{role:string,content:string}> $messages
     * @return array{ok:bool,reply:string,provider:string,model:string,error:string}
     */
    public function chat(array $messages, string $model = ''): array
    {
        // Rev. 45 (G8-06): mock mode (KINO_KI_MOCK=1 or configuration ai_mock=1)
        // – deterministic response without LLM, for tests/endpoint check.
        if (function_exists('ki_mock_aktiv') && ki_mock_aktiv()) {
            $letzte = '';
            foreach ($messages as $m) {
                if (($m['role'] ?? '') === 'user') {
                    $letzte = (string)($m['content'] ?? '');
                }
            }
            if (function_exists('ki_log')) {
                ki_log('chat', 'mock', 0, 0, 0, null);
            }
            return ['ok' => true, 'reply' => 'MOCK-Antwort: ' . mb_substr($letzte, 0, 120),
                    'provider' => 'mock', 'model' => 'mock', 'error' => ''];
        }
        if (!function_exists('curl_init')) {
            return $this->fail('PHP curl extension missing');
        }
        $model = $model !== '' ? $model : $this->model;
        if ($model === '') {
            // Rev. 48: model is set by the operator (Admin interface → AI or KINO_LLM_MODEL).
            return $this->fail('Kein Chat-Modell konfiguriert (Admin-Interface → KI → Modell).');
        }
        $start = hrtime(true);

        foreach ($this->chain as $candidate) {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.7,
                'stream' => false,
            ];
            $result = $this->post(
                $candidate['base_url'] . '/chat/completions',
                $payload,
                $this->authHeaders($candidate)
            );
            if ($result['ok']) {
                $content = (string)($result['body']['choices'][0]['message']['content'] ?? '');
                if ($content !== '') {
                    $dauerMs   = (int)((hrtime(true) - $start) / 1_000_000);
                    $modellIst = (string)($result['body']['model'] ?? $model);
                    // Rev. 45 (G6-04): JEDER Bridge-Chat landet im KiLog (wie ki_chat()).
                    if (function_exists('ki_log')) {
                        ki_log(
                            'chat',
                            $modellIst,
                            (int)($result['body']['usage']['prompt_tokens'] ?? 0),
                            (int)($result['body']['usage']['completion_tokens'] ?? 0),
                            $dauerMs,
                            null
                        );
                    }
                    return [
                        'ok' => true,
                        'reply' => $content,
                        'provider' => $candidate['provider'],
                        'model' => $modellIst,
                        'error' => '',
                    ];
                }
            }
            // else: try next provider in chain (LM Studio off → Ollama → cloud).
        }
        $dauerMs = (int)((hrtime(true) - $start) / 1_000_000);
        if (function_exists('ki_log')) {
            ki_log('chat', 'kein-provider', 0, 0, $dauerMs, 'no LLM provider reachable');
        }
        return $this->fail('no LLM provider reachable or returned an empty reply');
    }

    /** @param array{provider:string,base_url:string} $candidate @return list<string> */
    private function authHeaders(array $candidate): array
    {
        $headers = ['Content-Type: application/json'];
        if ($candidate['provider'] === self::PROVIDER_OPENAI) {
            $headers[] = 'Authorization: Bearer ' . (string)getenv('OPENAI_API_KEY');
        } elseif ($candidate['provider'] === 'admin-panel') {
            // Rev. 35: encrypted API key from the admin panel config (DB),
            // with env fallback (ki_api_key_env / OPENAI_API_KEY).
            $key = '';
            if (function_exists('ki_api_key_klartext')) {
                $key = ki_api_key_klartext();
            }
            if ($key === '' && function_exists('konfiguration')) {
                $keyEnv = trim((string)konfiguration('ki_api_key_env'));
                if ($keyEnv !== '') {
                    $envWert = getenv($keyEnv);
                    $key = (is_string($envWert) && $envWert !== '') ? $envWert : '';
                }
            }
            $headers[] = 'Authorization: Bearer ' . ($key !== '' ? $key : 'lm-studio');
        } else {
            // Local runtimes accept a dummy key; some builds require one.
            $headers[] = 'Authorization: Bearer lm-studio';
        }
        return $headers;
    }

    /** @return array{ok:bool,code:int,body:array} */
    private function post(string $url, array $payload, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // Rev. 48: curl_close() entfernt (PHP 8.5 deprecated; seit PHP 8.0 wirkungslos).
        $body = is_string($raw) ? (array)json_decode($raw, true) : [];
        return ['ok' => $code === 200 && $raw !== false, 'code' => $code, 'body' => $body ?: []];
    }

    private function httpStatus(string $url): int
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        // Rev. 48: curl_close() entfernt (PHP 8.5 deprecated; seit PHP 8.0 wirkungslos).
        return $code;
    }

    /** @return array{ok:false,reply:string,provider:string,model:string,error:string} */
    private function fail(string $error): array
    {
        error_log('[LlmBridge] ' . $error); // details to server log only, never to visitors
        return ['ok' => false, 'reply' => '', 'provider' => self::PROVIDER_NONE, 'model' => '', 'error' => $error];
    }
}
