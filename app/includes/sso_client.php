<?php

/**
 * Rev. 82: Authentik OIDC client (PHP stdlib only — curl + openssl, no library).
 *
 * Authorization-code flow with PKCE (S256):
 *   1) authorizeUrl(state, challenge)  → redirect the user to Authentik
 *   2) exchangeCode(code, verifier)    → token endpoint (id_token + access_token)
 *   3) userInfo(access_token)          → claim set incl. `groups`
 *   4) mapRole(groups)                 → CINEHAUS RBAC role
 *
 * Every method returns ['ok'=>bool,'data'=>mixed,'error'=>string] and NEVER throws
 * (project contract: AGENTS.md §6.4). Degrades cleanly when curl/openssl is absent
 * or the IdP is unreachable — the local login stays fully functional.
 */

declare(strict_types=1);

require_once __DIR__ . '/sso_config.php';
require_once __DIR__ . '/sso_endpoints.php';   // Rev. 101: discovery/browser endpoint helpers

final class AuthentikSsoClient
{
    /** @var array<string,mixed> */
    private array $konfig;
    /** @var array<string,mixed>|null */
    private static ?array $discovery = null;

    /** @param array<string,mixed>|null $konfig */
    public function __construct(?array $konfig = null)
    {
        $this->konfig = $konfig ?? authentik_konfig();
    }

    // ---- base64url helpers -------------------------------------------------

    public static function b64url_encode(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64url_decode(string $txt): string
    {
        $pad = strlen($txt) % 4;
        $txt = strtr($txt, '-_', '+/') . ($pad > 0 ? str_repeat('=', 4 - $pad) : '');
        $out = base64_decode($txt, true);
        return $out === false ? '' : $out;
    }

    // ---- HTTP (curl) -------------------------------------------------------

    /**
     * @param array<string,string> $form
     * @return array{ok:bool,data:mixed,error:string,code:int}
     */
    private function http(string $url, string $method = 'GET', array $form = [], array $headers = []): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'data' => null, 'error' => 'curl extension missing.', 'code' => 0];
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            // Rev. 101: fail-fast timeouts — an unreachable IdP must never stall
            // the login page or the admin SSO panel (core login stays decoupled).
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => $headers,
        ];
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = http_build_query($form);
        }
        curl_setopt_array($ch, $opts);
        $roh = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        // Rev. 82: curl_close() is deprecated in PHP 8.5 — the handle is freed automatically.
        if ($roh === false) {
            return ['ok' => false, 'data' => null, 'error' => $err ?: 'Request failed.', 'code' => $code];
        }
        $json = json_decode((string)$roh, true);
        if (is_array($json)) {
            return ['ok' => $code >= 200 && $code < 300, 'data' => $json, 'error' => '', 'code' => $code];
        }
        return ['ok' => $code >= 200 && $code < 300, 'data' => $roh, 'error' => '', 'code' => $code];
    }

    // ---- discovery ---------------------------------------------------------

    /** Fetch + cache the OIDC discovery document.
     *  Rev. 100: the error now names the exact URL that returned the status —
     *  a 404 almost always means the Authentik application/provider slug is
     *  missing (apply the blueprints, see bin/authentik-provision.sh).
     *  Rev. 101: candidate hosts (Docker DNS <-> loopback) + curl error detail. */
    public function discover(): array
    {
        if (self::$discovery !== null) {
            return ['ok' => true, 'data' => self::$discovery, 'error' => ''];
        }
        $issuer = rtrim((string)($this->konfig['issuer'] ?? ''), '/');
        if ($issuer === '') {
            return ['ok' => false, 'data' => null, 'error' => 'Issuer URL not configured.'];
        }
        $kandidaten = sso_discover_kandidaten($issuer);
        $letzteUrl = '';
        $letzterCode = 0;
        $letzterFehler = '';
        foreach ($kandidaten as $basis) {
            $discoveryUrl = $basis . '/.well-known/openid-configuration';
            $res = $this->http($discoveryUrl);
            if ($res['ok'] && is_array($res['data'])) {
                self::$discovery = $res['data'];
                return ['ok' => true, 'data' => self::$discovery, 'error' => ''];
            }
            $letzteUrl = $discoveryUrl;
            $letzterCode = (int)$res['code'];
            $letzterFehler = (string)$res['error'];
        }
        $detail = ($letzterCode === 0 && $letzterFehler !== '') ? ' — ' . $letzterFehler : '';
        $versucht = count($kandidaten) > 1
            ? ' Tried: ' . implode(', ', $kandidaten) . '.' : '';
        return [
            'ok'    => false,
            'data'  => null,
            'error' => 'OIDC discovery failed (' . $letzterCode . ') at ' . $letzteUrl . $detail
                . ($letzterCode === 404
                    ? ' Authentik application/provider missing — apply the blueprints'
                      . ' (/blueprints/01_oidc_cinehaus.yaml).'
                    : '')
                . $versucht,
        ];
    }

    // ---- authorization code + PKCE ----------------------------------------

    public static function pkce_verifier(): string
    {
        return self::b64url_encode(random_bytes(32));   // 43 chars
    }

    public static function pkce_challenge(string $verifier): string
    {
        return self::b64url_encode(hash('sha256', $verifier, true));
    }

    /** Build the Authentik authorization URL (PKCE S256). */
    public function authorizeUrl(string $state, string $codeChallenge): array
    {
        $d = $this->discover();
        if (!$d['ok']) {
            return ['ok' => false, 'data' => '', 'error' => $d['error']];
        }
        $authEndpoint = (string)($d['data']['authorization_endpoint'] ?? '');
        if ($authEndpoint === '') {
            return ['ok' => false, 'data' => '', 'error' => 'No authorization_endpoint.'];
        }
        // Rev. 101: redirect the browser to the browser-facing issuer origin —
        // the internal Docker hostname from the discovery document cannot be
        // resolved by the user's browser.
        $authEndpoint = sso_browser_endpoint(
            $authEndpoint,
            (string)($this->konfig['public_issuer'] ?? '')
        );
        $params = [
            'response_type'         => 'code',
            'client_id'             => (string)$this->konfig['client_id'],
            'redirect_uri'          => (string)$this->konfig['redirect_uri'],
            'scope'                 => (string)$this->konfig['scopes'],
            'state'                 => $state,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];
        return ['ok' => true, 'data' => $authEndpoint . '?' . http_build_query($params), 'error' => ''];
    }

    /** Exchange an authorization code for tokens. */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        $d = $this->discover();
        if (!$d['ok']) {
            return ['ok' => false, 'data' => null, 'error' => $d['error']];
        }
        $tokenEndpoint = (string)($d['data']['token_endpoint'] ?? '');
        if ($tokenEndpoint === '') {
            return ['ok' => false, 'data' => null, 'error' => 'No token_endpoint.'];
        }
        $res = $this->http($tokenEndpoint, 'POST', [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => (string)$this->konfig['redirect_uri'],
            'client_id'     => (string)$this->konfig['client_id'],
            'client_secret' => (string)$this->konfig['client_secret'],
            'code_verifier' => $codeVerifier,
        ], ['Accept: application/json']);
        if (!$res['ok'] || !is_array($res['data'])) {
            return ['ok' => false, 'data' => null, 'error' => 'Token exchange failed (' . $res['code'] . ').'];
        }
        return ['ok' => true, 'data' => $res['data'], 'error' => ''];
    }

    /**
     * Rev. 97: Silent token refresh — swap a refresh token for a fresh access
     * token so the SSO session survives page reloads (4-hour lifetime).
     * @return array{ok:bool,data:mixed,error:string}
     */
    public function refreshToken(string $refreshToken): array
    {
        $d = $this->discover();
        if (!$d['ok']) {
            return ['ok' => false, 'data' => null, 'error' => $d['error']];
        }
        $tokenEndpoint = (string)($d['data']['token_endpoint'] ?? '');
        if ($tokenEndpoint === '') {
            return ['ok' => false, 'data' => null, 'error' => 'No token_endpoint.'];
        }
        $res = $this->http($tokenEndpoint, 'POST', [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id'     => (string)$this->konfig['client_id'],
            'client_secret' => (string)$this->konfig['client_secret'],
        ], ['Accept: application/json']);
        if (!$res['ok'] || !is_array($res['data'])) {
            return ['ok' => false, 'data' => null, 'error' => 'Token refresh failed (' . $res['code'] . ').'];
        }
        return ['ok' => true, 'data' => $res['data'], 'error' => ''];
    }

    /** Fetch userinfo claims (incl. groups) for an access token. */
    public function userInfo(string $accessToken): array
    {
        $d = $this->discover();
        if (!$d['ok']) {
            return ['ok' => false, 'data' => null, 'error' => $d['error']];
        }
        $endpoint = (string)($d['data']['userinfo_endpoint'] ?? '');
        if ($endpoint === '') {
            return ['ok' => false, 'data' => null, 'error' => 'No userinfo_endpoint.'];
        }
        $res = $this->http($endpoint, 'GET', [], [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
        ]);
        if (!$res['ok'] || !is_array($res['data'])) {
            return ['ok' => false, 'data' => null, 'error' => 'userinfo failed (' . $res['code'] . ').'];
        }
        return ['ok' => true, 'data' => $res['data'], 'error' => ''];
    }

    /** Decode the id_token payload (claims) with basic iss/exp/aud sanity. */
    public function idTokenClaims(string $idToken): array
    {
        $teile = explode('.', $idToken);
        if (count($teile) < 2) {
            return ['ok' => false, 'data' => null, 'error' => 'Malformed id_token.'];
        }
        $claims = json_decode(self::b64url_decode($teile[1]), true);
        if (!is_array($claims)) {
            return ['ok' => false, 'data' => null, 'error' => 'Invalid id_token payload.'];
        }
        $iss = (string)($claims['iss'] ?? '');
        $erwartet = rtrim((string)($this->konfig['issuer'] ?? ''), '/');
        if ($iss !== '' && rtrim($iss, '/') !== $erwartet) {
            return ['ok' => false, 'data' => null, 'error' => 'id_token issuer mismatch.'];
        }
        if (isset($claims['exp']) && (int)$claims['exp'] < time()) {
            return ['ok' => false, 'data' => null, 'error' => 'id_token expired.'];
        }
        $aud = $claims['aud'] ?? '';
        $audOk = (is_array($aud) && in_array($this->konfig['client_id'], $aud, true))
            || $aud === $this->konfig['client_id'];
        if (!$audOk) {
            return ['ok' => false, 'data' => null, 'error' => 'id_token audience mismatch.'];
        }
        return ['ok' => true, 'data' => $claims, 'error' => ''];
    }

    /**
     * Map Authentik groups to a CINEHAUS RBAC role (mgmt > mitarbeiter > kunde).
     * @param list<string> $groups
     */
    public function mapRole(array $groups): string
    {
        $map = $this->konfig['role_map'] ?? authentik_default_role_map();
        $rang = ['kunde' => 0, 'mitarbeiter' => 1, 'mgmt' => 2];
        $best = 'kunde';
        foreach ($groups as $g) {
            $rolle = $map[$g] ?? null;
            if (is_string($rolle) && ($rang[$rolle] ?? -1) > $rang[$best]) {
                $best = $rolle;
            }
        }
        return $best;
    }

    /**
     * Live readiness probe for the admin panel.
     * @return array{ok:bool,issuer:bool,discovery:bool,authorize:bool,error:string}
     */
    public function testConnection(): array
    {
        $out = ['ok' => false, 'issuer' => false, 'discovery' => false, 'authorize' => false, 'error' => ''];
        $out['issuer'] = authentik_issuer_gueltig((string)($this->konfig['issuer'] ?? ''));
        if (!$out['issuer']) {
            $out['error'] = 'Issuer URL invalid.';
            return $out;
        }
        $d = $this->discover();
        $out['discovery'] = $d['ok'];
        if ($d['ok']) {
            $out['authorize'] = (string)($d['data']['authorization_endpoint'] ?? '') !== ''
                && (string)($d['data']['token_endpoint'] ?? '') !== '';
        } else {
            $out['error'] = (string)$d['error'];
        }
        $out['ok'] = $out['issuer'] && $out['discovery'] && $out['authorize'];
        return $out;
    }
}
