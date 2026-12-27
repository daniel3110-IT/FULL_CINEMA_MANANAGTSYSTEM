<?php

/**
 * KI-Anbindung (Rev. 9, Phase P9 – Doku: docs/02_architecture_and_design/01_system_overview.md Kap. 4).
 *
 * Spricht JEDE OpenAI-kompatible Runtime gleichwertig an: Ollama, LM Studio,
 * llama.cpp-server, vLLM – optional Cloud (Base-URL + Key per Konfiguration).
 * Switching ONLY via "Admin interface → AI" (admin_ki), never by code change;
 * changes take effect from the next request (konfiguration() caches per request).
 *
 * Regeln:
 * - API keys only as the NAME of an env variable (ki_api_key_env); the value is never in the DB.
 * - Error details exclusively to the server log/KiLog, never to visitors.
 * - Requires the PHP curl extension; without it a clear message instead of a fatal error.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/secrets.php';   // Rev. 35: verschlüsselte API-Keys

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

/**
 * Build headers for requests. Rev. 35: API key first from the (encrypted)
 * DB configuration 'ki_api_key' – admin panel path. Fallback (older rule):
 * name of an env variable from 'ki_api_key_env'. Keys never land in plaintext
 * in the DB (see includes/secrets.php).
 */
function ki_headers(): array
{
    $header = ['Content-Type: application/json'];
    $key = secret_entschluesseln(ki_config('ki_api_key'));
    if ($key === '') {
        $keyEnv = trim(ki_config('ki_api_key_env'));
        if ($keyEnv !== '') {
            $envWert = getenv($keyEnv);
            $key = (is_string($envWert) && $envWert !== '') ? $envWert : '';
        }
    }
    if ($key !== '') {
        $header[] = 'Authorization: Bearer ' . $key;
    }
    return $header;
}

/** Rev. 35: plaintext key for tests/display logic (never output to visitors). */
function ki_api_key_klartext(): string
{
    return secret_entschluesseln(ki_config('ki_api_key'));
}

/** Roher POST gegen einen Endpunkt-Pfad (z. B. 'chat/completions'). @return array{0:int,1:array} */
function ki_post(string $pfad, array $payload): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP-Curl-Erweiterung fehlt (Paket php8.x-curl installieren).');
    }
    // Rev. 45: translate localhost -> host.docker.internal when running in Docker.
    $basis = rtrim(ki_normalize_endpoint(ki_config('ki_endpoint')), '/');
    if ($basis === '') {
        throw new RuntimeException('Kein KI-Endpoint konfiguriert (ki_endpoint leer).');
    }
    $ch = curl_init($basis . '/' . ltrim($pfad, '/'));
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ki_headers(),
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 120,
        // Rev. P2 (Q-7): Verbindungs-Timeout getrennt vom Gesamt-Timeout.
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $roh    = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $fehlerText = curl_error($ch);
    // Rev. 48: curl_close() entfernt (PHP 8.5 deprecated; seit PHP 8.0 wirkungslos).
    if ($roh === false) {
        error_log('KI-Verbindungsfehler (' . $basis . '): ' . $fehlerText);
        throw new RuntimeException('Die KI ist derzeit nicht erreichbar.');
    }
    $daten = json_decode($roh, true);
    return [$status, is_array($daten) ? $daten : []];
}
/** Write KiLog entry (must never break the main function). */
function ki_log(string $zweck, string $modell, int $tokensIn, int $tokensOut, int $dauerMs, ?string $fehler = null): void
{
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO ai_logs (purpose, model, tokens_in, tokens_out, duration_ms, error_message)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $zweckOk = in_array($zweck, ['chat', 'embed', 'playground'], true) ? $zweck : 'chat';
        $stmt->execute([$zweckOk, $modell, $tokensIn, $tokensOut, $dauerMs, $fehler]);
    } catch (PDOException) {
        error_log('KiLog-Eintrag fehlgeschlagen: ' . $zweck . ' / ' . $modell);
    }
}

/**
 * Chat completion (OpenAI standard); logging automatic to KiLog.
 * @param list<array{role:string,content:string}> $nachrichten
 * @return array{antwort:string,tokens_in:int,tokens_out:int,dauer_ms:int}
 */
function ki_chat(array $nachrichten, string $zweck = 'chat'): array
{
    $tStart = microtime(true);
    if (ki_mock_aktiv()) {
        // Rev. 45 (G8-06): mock response without HTTP – deterministic for tests.
        $letzte = '';
        foreach ($nachrichten as $n) {
            if (($n['role'] ?? '') === 'user') {
                $letzte = (string)($n['content'] ?? '');
            }
        }
        $antwort  = 'MOCK-Antwort: ' . mb_substr($letzte, 0, 120);
        $tokenIn  = (int)ceil(strlen($letzte) / 4);
        $tokenOut = (int)ceil(strlen($antwort) / 4);
        $dauer    = (int)((microtime(true) - $tStart) * 1000);
        ki_log($zweck, 'mock', $tokenIn, $tokenOut, $dauer, null);
        return ['antwort' => $antwort, 'tokens_in' => $tokenIn,
                'tokens_out' => $tokenOut, 'dauer_ms' => $dauer];
    }
    // Rev. 48: No preset default model anymore – provider and model
    // are entered by the operator themselves under Admin interface → AI.
    $chatModell = trim(ki_config('ki_modell'));
    if ($chatModell === '') {
        throw new RuntimeException(
            'Kein Chat-Modell konfiguriert (Admin-Interface → KI → „Modell“). '
            . 'Bitte zuerst ein Chat-Modell eintragen.'
        );
    }
    [$status, $daten] = ki_post('chat/completions', [
        'model'       => $chatModell,
        'messages'    => $nachrichten,
        'temperature' => (float)ki_config('ki_temperature', '0.7'),
        'max_tokens'  => (int)ki_config('ki_max_tokens', '1024'),
        'stream'      => false,
    ]);
    $dauer    = (int)((microtime(true) - $tStart) * 1000);
    $modell   = (string)($daten['model'] ?? ki_config('ki_modell'));
    $tokenIn  = (int)($daten['usage']['prompt_tokens'] ?? 0);
    $tokenOut = (int)($daten['usage']['completion_tokens'] ?? 0);

    $antwort = $daten['choices'][0]['message']['content'] ?? null;
    $fehler  = ($status >= 400 || !is_string($antwort) || $antwort === '') ? 'HTTP ' . $status : null;
    ki_log($zweck, $modell, $tokenIn, $tokenOut, $dauer, $fehler);

    if ($fehler !== null) {
        // Rev. 46 (H-6): same hardening as ki_embedding() — extract the runtime
        // error.message (e.g. LM Studio "No models loaded"), log it server-side
        // and carry it in the admin-reportable exception message (never shown
        // to visitors; the chat endpoint only reveals it to staff).
        $detail = '';
        $fehlerInfo = $daten['error'] ?? null;
        if (is_array($fehlerInfo)) {
            $detail = trim((string)($fehlerInfo['message'] ?? ''));
            if ($detail === '') {
                $detail = trim(json_encode($fehlerInfo, JSON_UNESCAPED_UNICODE) ?: '');
            }
        } elseif (is_string($fehlerInfo) && $fehlerInfo !== '') {
            $detail = $fehlerInfo;
        }
        error_log('Chat fehlgeschlagen (HTTP ' . $status . ', Zweck ' . $zweck . ', Modell "'
            . $modell . '", Endpoint ' . rtrim(ki_config('ki_endpoint'), '/') . '): '
            . ($detail !== '' ? $detail : 'keine Fehlerdetails'));
        $meldung = 'Chat-Antwort konnte nicht erzeugt werden (HTTP ' . $status
                 . ', Chat-Modell „' . $modell . '“).';
        if ($detail !== '') {
            $meldung .= ' Die Runtime meldet: „' . mb_substr($detail, 0, 200) . '“.';
        }
        $meldung .= ' Prüfung: 1) KI-Runtime erreichbar? 2) Modell in der Runtime geladen'
                  . ' (LM Studio: „No models loaded“ → Modell laden)? 3) Chat-Modell in'
                  . ' Admin-Interface → KI setzen?';
        throw new RuntimeException($meldung);
    }
    return ['antwort' => $antwort, 'tokens_in' => $tokenIn, 'tokens_out' => $tokenOut, 'dauer_ms' => $dauer];
}

/** Embedding of a text (list<float>); basis for RAG from Phase P11.
 *  Rev. 48: requires a configured embedding model (ki_embedding_modell) –
 *  no fallback to the chat model. Chat operation needs no embedding model.
 *  @return list<float> */
function ki_embedding(string $text): array
{
    $tStart = microtime(true);
    if (ki_mock_aktiv()) {
        // Rev. 45 (G8-06): deterministischer 8-dimensionaler Mock-Vektor.
        $vektor = [];
        $hash = hash('sha256', $text);
        for ($i = 0; $i < 8; $i++) {
            $vektor[] = round(hexdec(substr($hash, $i * 2, 2)) / 255, 4);
        }
        $dauer = (int)((microtime(true) - $tStart) * 1000);
        ki_log('embed', 'mock', 0, 0, $dauer, null);
        return $vektor;
    }
    // Rev. 48: An own embedding model is mandatory – there is NO fallback to the
    // chat model anymore (chat models usually deliver no embeddings → HTTP 400).
    // Normal chat operation needs no embedding model; only RAG/knowledge base.
    $embedModell = trim(ki_config('ki_embedding_modell'));
    if ($embedModell === '') {
        throw new RuntimeException(
            'Kein Embedding-Modell konfiguriert. Bitte unter Admin-Interface → KI → '
            . '„Embedding-Modell (RAG)“ eintragen (z. B. nomic-embed-text bzw. '
            . 'text-embedding-nomic-embed-text-v1.5) und anschließend erneut indexieren.'
        );
    }
    [$status, $daten] = ki_post('embeddings', [
        'model' => $embedModell,
        'input' => $text,
    ]);
    $dauer  = (int)((microtime(true) - $tStart) * 1000);
    $vektor = $daten['data'][0]['embedding'] ?? null;
    ki_log(
        'embed',
        (string)($daten['model'] ?? $embedModell),
        0,
        0,
        $dauer,
        $status >= 400 || !is_array($vektor) ? 'HTTP ' . $status : null
    );
    if (!is_array($vektor)) {
        // Rev. 11 (bug fix "embedding HTTP 400"): the runtime's error message
        // (e.g. LM Studio: "No models loaded. Please load a model ...") was
        // previously discarded – it is now included and written to the server log
        // so Admin interface → Knowledge shows the CAUSE instead of only the
        // HTTP-Codes.
        $detail = '';
        $fehlerInfo = $daten['error'] ?? null;
        if (is_array($fehlerInfo)) {
            $detail = trim((string)($fehlerInfo['message'] ?? ''));
            if ($detail === '') {
                $detail = trim(json_encode($fehlerInfo, JSON_UNESCAPED_UNICODE) ?: '');
            }
        } elseif (is_string($fehlerInfo) && $fehlerInfo !== '') {
            $detail = $fehlerInfo;
        }
        error_log('Embedding fehlgeschlagen (HTTP ' . $status . ', Modell "' . $embedModell . '", Endpoint '
            . rtrim(ki_config('ki_endpoint'), '/') . '): ' . ($detail !== '' ? $detail : 'keine Fehlerdetails'));
        $meldung = 'Embedding konnte nicht erzeugt werden (HTTP ' . $status
                 . ', Embedding-Modell „' . $embedModell . '“).';
        if ($detail !== '') {
            $meldung .= ' Die Runtime meldet: „' . mb_substr($detail, 0, 200) . '“.';
        }
        $meldung .= ' Prüfung: 1) KI-Runtime erreichbar? 2) Modell in der Runtime geladen'
                  . ' (LM Studio: „No models loaded“ → Modell laden)? 3) Eigenes Embedding-Modell in'
                  . ' Admin-Interface → KI setzen (z. B. text-embedding-nomic-embed-text-v1.5 bzw.'
                  . ' nomic-embed-text) – Chat-Modelle liefern meist keine Embeddings.';
        throw new RuntimeException($meldung);
    }
    return $vektor;
}

/** Connection test for admin_ki (GET /models). @return array{ok:bool,meldung:string,dauer_ms?:int} */
function ki_verbindung_testen(): array
{
    $tStart = microtime(true);
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'meldung' => 'PHP-Curl-Erweiterung fehlt.'];
    }
    // Rev. 45: normalise the endpoint (localhost -> host.docker.internal in Docker)
    // so a local runtime on the host passes the /models check without an API key.
    $basis = rtrim(ki_normalize_endpoint(ki_config('ki_endpoint')), '/');
    if ($basis === '') {
        return ['ok' => false, 'meldung' => 'Kein Endpoint konfiguriert.'];
    }
    $ch = curl_init($basis . '/models');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ki_headers(),
        CURLOPT_TIMEOUT        => 15,
        // Rev. P2 (Q-7): Verbindungs-Timeout getrennt vom Gesamt-Timeout.
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $roh         = curl_exec($ch);
    $status      = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $fehlerText  = curl_error($ch);
    // Rev. 48: curl_close() entfernt (PHP 8.5 deprecated; seit PHP 8.0 wirkungslos).
    $dauer = (int)((microtime(true) - $tStart) * 1000);
    if ($roh === false || $status >= 400) {
        error_log('KI-Verbindungstest fehlgeschlagen (HTTP ' . $status . ', ' . $basis . '/models): ' . $fehlerText);
        // Rev. 58: "HTTP 0" alone was not diagnosable (the most common cause is
        // a runtime that is not started or an unreachable host path). Therefore
        // the actually checked (normalized) URL plus curl message goes to the
        // admin – never to visitors (admin_ai is mgmt-only).
        $hinweis = $fehlerText !== '' ? ' Curl: „' . mb_substr($fehlerText, 0, 160) . '“.' : '';
        return [
            'ok' => false,
            'meldung' => 'Nicht erreichbar (HTTP ' . $status . ') unter ' . $basis . '/models.' . $hinweis
                . ' Prüfung: 1) Läuft die Runtime inkl. HTTP-Server (LM Studio: Developer →'
                . ' „Start Server“ bzw. `lms server start --port 1234`)? 2) Endpoint/Port korrekt?'
                . ' 3) Erreicht der Container den Host (host.docker.internal → Docker-Bridge)?',
            'dauer_ms' => $dauer,
        ];
    }
    $daten  = json_decode($roh, true);
    $anzahl = is_array($daten['data'] ?? null) ? count($daten['data']) : 0;
    return ['ok' => true, 'meldung' => $anzahl . ' Modell(e) am Endpoint verfügbar.', 'dauer_ms' => $dauer];
}
