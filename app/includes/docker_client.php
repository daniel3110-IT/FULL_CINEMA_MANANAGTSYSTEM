<?php

/**
 * DockerProxyClient – PHP client for the secure local Docker proxy
 * (dev_and_test/tools_dev/docker_proxy.py). Rev. 32 / Phase 4.
 *
 * The web app NEVER touches the Docker socket. All container management
 * goes through the token-protected read-only proxy on the host:
 *
 *   - Host LAMP:      DOCKER_PROXY_URL=http://127.0.0.1:9736
 *   - Docker stack:   DOCKER_PROXY_URL=http://host.docker.internal:9736
 *   - Auth header:    X-Proxy-Token (env DOCKER_PROXY_TOKEN; the proxy
 *                     generates dev_and_test/tools_dev/.docker_proxy_token on first run)
 *
 * Every method returns a structured array instead of throwing, so admin
 * pages can degrade gracefully when the proxy is not running.
 */

declare(strict_types=1);

final class DockerProxyClient
{
    private string $baseUrl;
    private string $token;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string)(getenv('DOCKER_PROXY_URL') ?: 'http://host.docker.internal:9736'), '/');
        $this->token   = trim((string)(getenv('DOCKER_PROXY_TOKEN') ?: ''));
        $this->timeout = (int)(getenv('DOCKER_PROXY_TIMEOUT') ?: '30');
    }

    public function isConfigured(): bool
    {
        return $this->token !== '';
    }

    /** @return array{ok:bool,data:array|string,error:string} */
    public function status(): array
    {
        return $this->request('GET', '/status');
    }

    /** Rev. 41: read-only status of the eight dev/simulation targets. */
    public function containers(): array
    {
        return $this->request('GET', '/containers');
    }

    /** @return array{ok:bool,data:array|string,error:string} */
    public function logs(string $service, int $tail = 200): array
    {
        $service = preg_replace('/[^a-z0-9_]/', '', $service) ?? '';
        $tail = max(1, min(2000, $tail));
        return $this->request('GET', '/logs?service=' . $service . '&tail=' . $tail);
    }

    /** @return array{ok:bool,data:array|string,error:string} */
    public function connections(): array
    {
        return $this->request('GET', '/connections', timeout: 60);
    }

    /** @return array{ok:bool,data:array|string,error:string} */
    private function request(string $method, string $path, array $payload = [], int $timeout = 0): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'data' => [], 'error' => 'PHP curl extension missing'];
        }
        $ch = curl_init($this->baseUrl . $path);
        $headers = ['X-Proxy-Token: ' . $this->token, 'Content-Type: application/json'];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $timeout ?: $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 3,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($payload);
        }
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($ch);
        // Rev. P2 (Q-3): curl_close() fully removed (PHP 8.5 deprecated,
        // PHP 8.0+ closes the CurlHandle automatically).

        if ($raw === false) {
            return ['ok' => false, 'data' => [], 'error' => 'proxy unreachable (' . $curlError . ')'];
        }
        $decoded = json_decode((string)$raw, true);
        $data = is_array($decoded) ? $decoded : ['raw' => (string)$raw];
        return [
            'ok' => $code >= 200 && $code < 300,
            'data' => $data,
            'error' => $code >= 200 && $code < 300 ? '' : 'proxy returned HTTP ' . $code,
        ];
    }
}
